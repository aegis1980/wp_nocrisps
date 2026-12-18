<?php
/**
 * Fetching screenshots and storing them as a link's image.
 *
 * Everything that talks to a screenshot service runs here, on the server, so
 * the edit screen, the "Update Screenshots" button and the scheduled refresh
 * all share one code path.
 *
 * @package WP Links Page
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns what the user typed into an absolute http(s) URL.
 *
 * @param string $url Raw URL, with or without a scheme.
 * @return string Clean URL, or '' when it cannot be used.
 */
function wplf_normalize_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	if ( ! preg_match( '#^https?://#i', $url ) ) {
		if ( preg_match( '#^[a-z][a-z0-9+.\-]*:#i', $url ) && ! preg_match( '#^[^/:]+:\d#', $url ) ) {
			return ''; // Some other scheme (mailto:, ftp://, javascript: ...). "host:8080" is fine.
		}
		$url = 'https://' . ltrim( $url, '/' );
	}
	return esc_url_raw( $url, array( 'http', 'https' ) );
}

/**
 * The address a link's screenshot is taken of: the "Screenshot URL" when one is
 * set (useful for affiliate links), otherwise the link itself.
 *
 * @param WP_Post $post Link post.
 * @return string
 */
function wplf_get_screenshot_target( $post ) {
	$custom = wplf_normalize_url( get_post_meta( $post->ID, 'wplp_screenshot_url', true ) );
	return '' !== $custom ? $custom : wplf_normalize_url( $post->post_title );
}

/**
 * Whether automatic refreshes should leave this link's image alone.
 *
 * @param int $post_id Link post ID.
 * @return bool
 */
function wplf_screenshot_is_locked( $post_id ) {
	return 'no' === get_post_meta( $post_id, 'wplp_no_update', true )
		|| 'true' === get_post_meta( $post_id, 'wplp_media_image', true );
}

/**
 * Directory generated screenshots are written to (uploads/wp-links-page/).
 *
 * @return string Path with trailing slash, or '' when it is not writable.
 */
function wplf_upload_dir() {
	$uploads = wp_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		return '';
	}
	$dir = trailingslashit( $uploads['basedir'] ) . 'wp-links-page/';
	return wp_mkdir_p( $dir ) ? $dir : '';
}

/**
 * File name (without extension) for a link's screenshot.
 *
 * Named after the link's display name; for a link that has none yet (a new,
 * unsaved link) after the host being captured.
 *
 * @param int    $post_id Link post ID.
 * @param string $url     Page being captured.
 * @return string
 */
function wplf_image_basename( $post_id, $url = '' ) {
	$source = (string) get_post_meta( $post_id, 'wplp_display', true );
	if ( '' === $source && '' !== $url ) {
		$source = (string) wp_parse_url( $url, PHP_URL_HOST );
	}
	$name = substr( (string) preg_replace( '/[^a-zA-Z0-9]+/', '', remove_accents( $source ) ), 0, 60 );
	return '' !== $name ? $name : 'link-' . (int) $post_id;
}

/**
 * Checks that a blob really is an image we are willing to store.
 *
 * @param string $bytes Raw file contents.
 * @return array|false { mime, ext, width, height } or false.
 */
function wplf_inspect_image( $bytes ) {
	if ( ! is_string( $bytes ) || strlen( $bytes ) < 100 ) {
		return false;
	}
	$size = @getimagesizefromstring( $bytes ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	if ( ! $size ) {
		return false;
	}
	$types = array(
		IMAGETYPE_JPEG => array( 'image/jpeg', 'jpg' ),
		IMAGETYPE_PNG  => array( 'image/png', 'png' ),
		IMAGETYPE_WEBP => array( 'image/webp', 'webp' ),
	);
	if ( ! isset( $types[ $size[2] ] ) ) {
		return false;
	}
	return array(
		'mime'   => $types[ $size[2] ][0],
		'ext'    => $types[ $size[2] ][1],
		'width'  => (int) $size[0],
		'height' => (int) $size[1],
	);
}

/**
 * "Large" screenshots: WordPress.com mshots.
 *
 * mshots renders pages in the background. Until a render is ready it answers
 * with a redirect to a small placeholder image; that is reported as
 * `wplf_screenshot_pending` so callers can try again a little later instead of
 * saving the placeholder.
 *
 * @param string $url Page to capture.
 * @return string|WP_Error Image bytes.
 */
function wplf_fetch_mshots_screenshot( $url ) {
	/**
	 * Width of the requested screenshot in pixels.
	 *
	 * @param int $width Default 1280.
	 */
	$width   = max( 320, (int) apply_filters( 'wplf_mshots_width', 1280 ) );
	$request = 'https://s0.wp.com/mshots/v1/' . rawurlencode( $url ) . '?w=' . $width;

	$response = wp_safe_remote_get(
		$request,
		array(
			'timeout'             => 30,
			'redirection'         => 0,
			'limit_response_size' => 10 * MB_IN_BYTES,
		)
	);
	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$pending = new WP_Error( 'wplf_screenshot_pending', __( 'The screenshot is still being generated.', 'wp-links-page' ) );
	$code    = (int) wp_remote_retrieve_response_code( $response );
	if ( $code >= 300 && $code < 400 ) {
		return $pending;
	}
	if ( 200 !== $code ) {
		return new WP_Error(
			'wplf_screenshot_http',
			/* translators: %d: HTTP status code. */
			sprintf( __( 'The screenshot service refused the request (HTTP %d).', 'wp-links-page' ), $code )
		);
	}

	$body = wp_remote_retrieve_body( $response );
	$info = wplf_inspect_image( $body );
	if ( ! $info || 'image/jpeg' !== $info['mime'] || $info['width'] < min( 600, $width ) ) {
		return $pending; // A placeholder served directly rather than through a redirect.
	}
	return $body;
}

/**
 * "Small" screenshots: the final frame of a Google PageSpeed Insights run.
 *
 * @param string $url Page to capture.
 * @return string|WP_Error Image bytes.
 */
function wplf_fetch_pagespeed_screenshot( $url ) {
	$query = array( 'url' => $url );
	$key   = trim( (string) get_option( 'wplp_apikey', '' ) );
	if ( '' !== $key ) {
		$query['key'] = $key;
	}

	$response = wp_safe_remote_get(
		'https://pagespeedonline.googleapis.com/pagespeedonline/v5/runPagespeed?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 ),
		array( 'timeout' => 60 )
	);
	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( isset( $data['error'] ) ) {
		$detail = isset( $data['error']['message'] ) ? sanitize_text_field( $data['error']['message'] ) : '';
		return new WP_Error(
			'wplf_screenshot_http',
			/* translators: %s: error message returned by Google. */
			sprintf( __( 'Google PageSpeed Insights returned an error: %s', 'wp-links-page' ), '' !== $detail ? $detail : (int) wp_remote_retrieve_response_code( $response ) )
		);
	}
	if ( empty( $data['lighthouseResult']['audits']['final-screenshot']['details']['data'] ) ) {
		return new WP_Error( 'wplf_screenshot_missing', __( 'Google PageSpeed Insights did not return a screenshot for this URL.', 'wp-links-page' ) );
	}

	$encoded = preg_replace( '#^data:image/[a-z0-9.+\-]+;base64,#i', '', (string) $data['lighthouseResult']['audits']['final-screenshot']['details']['data'] );
	$bytes   = base64_decode( strtr( $encoded, '-_', '+/' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
	if ( ! wplf_inspect_image( $bytes ) ) {
		return new WP_Error( 'wplf_invalid_image', __( 'The screenshot service did not return a valid image.', 'wp-links-page' ) );
	}
	return $bytes;
}

/**
 * Gets a screenshot of a page from the service chosen in the settings.
 *
 * @param string $url Page to capture.
 * @return string|WP_Error Image bytes. Error code `wplf_screenshot_pending` means "not ready yet, ask again".
 */
function wplf_fetch_screenshot( $url ) {
	$size = wplf_get_screenshot_size();

	/**
	 * Lets another screenshot provider take over.
	 *
	 * Return image bytes (JPEG, PNG or WebP) or a WP_Error to skip the built-in
	 * services; return null to use them.
	 *
	 * @param null|string|WP_Error $image Null by default.
	 * @param string               $url   Page to capture.
	 * @param string               $size  'large' or 'small', from the settings.
	 */
	$image = apply_filters( 'wplf_pre_fetch_screenshot', null, $url, $size );
	if ( null !== $image ) {
		return $image;
	}

	return 'small' === $size ? wplf_fetch_pagespeed_screenshot( $url ) : wplf_fetch_mshots_screenshot( $url );
}

/**
 * Saves image bytes to the media library and makes them the link's image.
 *
 * The screenshot it replaces is deleted, unless that was an image the user
 * chose from the media library.
 *
 * @param int    $post_id Link post ID.
 * @param string $bytes   Image file contents.
 * @param string $url     Page the screenshot was taken of (used to name the file).
 * @return int|WP_Error New attachment ID.
 */
function wplf_attach_screenshot( $post_id, $bytes, $url = '' ) {
	$info = wplf_inspect_image( $bytes );
	if ( ! $info ) {
		return new WP_Error( 'wplf_invalid_image', __( 'The screenshot service did not return a valid image.', 'wp-links-page' ) );
	}

	$dir = wplf_upload_dir();
	if ( '' === $dir ) {
		return new WP_Error( 'wplf_upload_dir', __( 'The uploads folder is not writable, so the screenshot could not be saved.', 'wp-links-page' ) );
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';

	$filename = wp_unique_filename( $dir, wplf_image_basename( $post_id, $url ) . '.' . $info['ext'] );
	$file     = $dir . $filename;

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- uploads dir, must also work from WP-Cron.
	if ( false === file_put_contents( $file, $bytes ) ) {
		return new WP_Error( 'wplf_upload_dir', __( 'The uploads folder is not writable, so the screenshot could not be saved.', 'wp-links-page' ) );
	}
	$stat = stat( $dir );
	if ( $stat ) {
		chmod( $file, $stat['mode'] & 0000666 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod
	}

	$attachment_id = wp_insert_attachment(
		array(
			'post_mime_type' => $info['mime'],
			'post_title'     => preg_replace( '/\.[^.]+$/', '', $filename ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$file,
		$post_id,
		true
	);
	if ( is_wp_error( $attachment_id ) ) {
		wp_delete_file( $file );
		return $attachment_id;
	}
	wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $file ) );

	$previous_id = (int) get_post_thumbnail_id( $post_id );
	set_post_thumbnail( $post_id, $attachment_id );
	update_post_meta( $post_id, 'wplp_media_image', 'false' );

	if ( $previous_id && $previous_id !== (int) $attachment_id && wplf_is_generated_attachment( $previous_id, $post_id ) ) {
		wp_delete_attachment( $previous_id, true );
	}

	return (int) $attachment_id;
}

/**
 * Takes a fresh screenshot for a link and stores it.
 *
 * @param int   $post_id Link post ID.
 * @param array $args    {
 *     Optional.
 *
 *     @type bool   $force Refresh even if the link is set to keep its current image. Default false.
 *     @type string $url   Capture this address instead of the one saved on the link.
 * }
 * @return int|false|WP_Error Attachment ID, false when the link keeps its current image, or an error.
 */
function wplf_refresh_screenshot( $post_id, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'force' => false,
			'url'   => '',
		)
	);

	$post = get_post( $post_id );
	if ( ! $post || 'wplp_link' !== $post->post_type ) {
		return new WP_Error( 'wplf_invalid_link', __( 'That link does not exist.', 'wp-links-page' ) );
	}
	if ( ! $args['force'] && wplf_screenshot_is_locked( $post->ID ) ) {
		return false;
	}

	$url = '' !== (string) $args['url'] ? wplf_normalize_url( $args['url'] ) : wplf_get_screenshot_target( $post );
	if ( '' === $url ) {
		return new WP_Error( 'wplf_no_url', __( 'Enter a valid link URL first.', 'wp-links-page' ) );
	}

	$image = wplf_fetch_screenshot( $url );
	if ( is_wp_error( $image ) ) {
		return $image;
	}
	return wplf_attach_screenshot( $post->ID, $image, $url );
}
