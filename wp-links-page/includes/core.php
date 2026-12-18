<?php
/**
 * Post type, settings helpers and the scheduled screenshot refresh.
 *
 * @package WP Links Page
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Settings helpers.
 */

/**
 * Which screenshot service to use: 'large' (mshots, 1280px) or 'small' (PageSpeed, ~500px).
 *
 * @return string
 */
function wplf_get_screenshot_size() {
	$size = get_option( 'wplp_screenshot_size', 'large' );
	return in_array( $size, array( 'small', 'large' ), true ) ? $size : 'large';
}

/**
 * How often screenshots are refreshed automatically.
 *
 * @return string One of never, daily, threedays, weekly, biweekly, monthly.
 */
function wplf_get_refresh_rate() {
	$rate = get_option( 'wplp_screenshot_refresh', 'weekly' );
	return in_array( $rate, array( 'never', 'daily', 'threedays', 'weekly', 'biweekly', 'monthly' ), true ) ? $rate : 'weekly';
}

/*
 * Post type.
 */

/**
 * Registers the Links post type.
 *
 * The edit screen is built from classic meta boxes, so the type deliberately
 * stays out of the REST API / block editor.
 */
function wplf_custom_post_type() {
	$labels = array(
		'name'               => _x( 'Links', 'post type general name', 'wp-links-page' ),
		'singular_name'      => _x( 'Link', 'post type singular name', 'wp-links-page' ),
		'add_new'            => _x( 'Add New', 'Link', 'wp-links-page' ),
		'add_new_item'       => __( 'Add New Link', 'wp-links-page' ),
		'edit_item'          => __( 'Edit Link', 'wp-links-page' ),
		'new_item'           => __( 'New Link', 'wp-links-page' ),
		'all_items'          => __( 'All Links', 'wp-links-page' ),
		'view_item'          => __( 'View Link', 'wp-links-page' ),
		'search_items'       => __( 'Search Links', 'wp-links-page' ),
		'not_found'          => __( 'No Links found', 'wp-links-page' ),
		'not_found_in_trash' => __( 'No Links found in the Trash', 'wp-links-page' ),
		'parent_item_colon'  => '',
		'menu_name'          => 'WP Links Page',
	);
	$args   = array(
		'labels'        => $labels,
		'description'   => 'Holds our links and link specific data',
		'public'        => false,
		'menu_position' => 5,
		'supports'      => array( 'title', 'editor', 'thumbnail' ),
		'has_archive'   => true,
		'show_in_menu'  => true,
		'show_ui'       => true,
		'show_in_rest'  => false,
		'menu_icon'     => 'dashicons-admin-links',
		'capabilities'  => array(
			'edit_post'          => 'manage_options',
			'read_post'          => 'manage_options',
			'delete_post'        => 'manage_options',
			'edit_posts'         => 'manage_options',
			'edit_others_posts'  => 'manage_options',
			'delete_posts'       => 'manage_options',
			'publish_posts'      => 'manage_options',
			'read_private_posts' => 'manage_options',
		),
	);
	register_post_type( 'wplp_link', $args );
}
add_action( 'init', 'wplf_custom_post_type' );

/**
 * Registers Link Categories.
 *
 * Categories are a dashboard tool for grouping links and choosing which ones
 * a display shows; they have no public archive pages of their own.
 */
function wplf_register_taxonomy() {
	$labels = array(
		'name'              => _x( 'Link Categories', 'taxonomy general name', 'wp-links-page' ),
		'singular_name'     => _x( 'Link Category', 'taxonomy singular name', 'wp-links-page' ),
		'menu_name'         => __( 'Categories', 'wp-links-page' ),
		'all_items'         => __( 'All Categories', 'wp-links-page' ),
		'edit_item'         => __( 'Edit Category', 'wp-links-page' ),
		'view_item'         => __( 'View Category', 'wp-links-page' ),
		'update_item'       => __( 'Update Category', 'wp-links-page' ),
		'add_new_item'      => __( 'Add New Category', 'wp-links-page' ),
		'new_item_name'     => __( 'New Category Name', 'wp-links-page' ),
		'parent_item'       => __( 'Parent Category', 'wp-links-page' ),
		'parent_item_colon' => __( 'Parent Category:', 'wp-links-page' ),
		'search_items'      => __( 'Search Categories', 'wp-links-page' ),
		'not_found'         => __( 'No categories found.', 'wp-links-page' ),
		'no_terms'          => __( 'No categories', 'wp-links-page' ),
		'filter_by_item'    => __( 'Filter by category', 'wp-links-page' ),
		'back_to_items'     => __( '&larr; Go to Categories', 'wp-links-page' ),
	);
	register_taxonomy(
		'wplp_category',
		'wplp_link',
		array(
			'labels'             => $labels,
			'hierarchical'       => true,
			'public'             => false,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_nav_menus'  => false,
			'show_tagcloud'      => false,
			'show_in_quick_edit' => true,
			'show_admin_column'  => true,
			'show_in_rest'       => false,
			'rewrite'            => false,
			'query_var'          => 'wplp_category',
			'capabilities'       => array(
				'manage_terms' => 'manage_options',
				'edit_terms'   => 'manage_options',
				'delete_terms' => 'manage_options',
				'assign_terms' => 'manage_options',
			),
		)
	);
}
add_action( 'init', 'wplf_register_taxonomy' );

/**
 * Link categories in tree order (each parent followed by its children).
 *
 * @return array[] Each item: id, slug, name, count, depth.
 */
function wplf_get_category_tree() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'wplp_category',
			'hide_empty' => false,
			'orderby'    => 'name',
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return array();
	}

	$children = array();
	foreach ( $terms as $term ) {
		$children[ (int) $term->parent ][] = $term;
	}

	$out = array();
	$add = function ( $parent, $depth ) use ( &$add, &$out, $children ) {
		if ( empty( $children[ $parent ] ) ) {
			return;
		}
		foreach ( $children[ $parent ] as $term ) {
			$out[] = array(
				'id'    => (int) $term->term_id,
				'slug'  => $term->slug,
				'name'  => $term->name,
				'count' => (int) $term->count,
				'depth' => $depth,
			);
			$add( (int) $term->term_id, $depth + 1 );
		}
	};
	$add( 0, 0 );
	return $out;
}

/**
 * Turns a comma-separated list of category slugs, names or IDs into term IDs.
 *
 * @param string $list The shortcode's category attribute.
 * @return int[]|null Null when no categories were asked for; otherwise the IDs
 *                    that exist (possibly none).
 */
function wplf_parse_category_list( $list ) {
	$list = trim( (string) $list );
	if ( '' === $list ) {
		return null;
	}

	$ids = array();
	foreach ( preg_split( '/\s*,\s*/', $list, -1, PREG_SPLIT_NO_EMPTY ) as $token ) {
		if ( ctype_digit( $token ) ) {
			$term = get_term( (int) $token, 'wplp_category' );
		} else {
			$term = get_term_by( 'slug', sanitize_title( $token ), 'wplp_category' );
			if ( ! $term ) {
				$term = get_term_by( 'name', $token, 'wplp_category' );
			}
		}
		if ( $term instanceof WP_Term ) {
			$ids[] = (int) $term->term_id;
		}
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Default ordering for the post type archive query.
 *
 * @param WP_Query $query Query being prepared.
 */
function wplf_query_filter( $query ) {
	if ( ! is_admin() && $query->is_main_query() && is_post_type_archive( 'wplp_link' ) ) {
		$query->set( 'orderby', 'ID' );
		$query->set( 'order', 'DESC' );
	}
}
add_action( 'pre_get_posts', 'wplf_query_filter' );

/**
 * IDs of every published link.
 *
 * @return int[]
 */
function wplf_get_published_link_ids() {
	return array_map(
		'intval',
		get_posts(
			array(
				'post_type'      => 'wplp_link',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		)
	);
}

/*
 * Generated screenshot files.
 */

/**
 * Whether an attachment is a screenshot this plugin generated (as opposed to an
 * image the user picked from the media library). Only generated files are ever
 * deleted automatically, and they all live in uploads/wp-links-page/.
 *
 * @param int $attachment_id Attachment ID.
 * @param int $link_id       The link that is letting go of the attachment.
 * @return bool
 */
function wplf_is_generated_attachment( $attachment_id, $link_id = 0 ) {
	$attachment_id = (int) $attachment_id;
	if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) ) {
		return false;
	}
	$file = (string) get_post_meta( $attachment_id, '_wp_attached_file', true );
	if ( 0 !== strpos( ltrim( $file, '/' ), 'wp-links-page/' ) ) {
		return false;
	}

	// Leave it alone if any other post (of any type or status) still uses it as its image.
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$other_users = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %s AND post_id <> %d",
			(string) $attachment_id,
			(int) $link_id
		)
	);
	return 0 === $other_users;
}

/**
 * Removes a link's generated screenshot when the link is deleted for good.
 *
 * @param int $post_id Post being deleted.
 */
function wplf_delete_func( $post_id ) {
	if ( 'wplp_link' !== get_post_type( $post_id ) ) {
		return;
	}
	$thumbnail_id = (int) get_post_thumbnail_id( $post_id );
	if ( $thumbnail_id && wplf_is_generated_attachment( $thumbnail_id, $post_id ) ) {
		wp_delete_attachment( $thumbnail_id, true );
	}
}
add_action( 'before_delete_post', 'wplf_delete_func' );

/*
 * Scheduled refresh.
 */

/**
 * Adds the refresh intervals WordPress does not ship with.
 *
 * @param array $schedules Registered cron schedules.
 * @return array
 */
function wp_links_page_free_add_intervals( $schedules ) {
	// Translating before `init` would load the text domain too early.
	$translate = did_action( 'init' );
	$custom    = array(
		'threedays' => array(
			'interval' => 3 * DAY_IN_SECONDS,
			'display'  => $translate ? __( 'Every Three Days', 'wp-links-page' ) : 'Every Three Days',
		),
		'biweekly'  => array(
			'interval' => 2 * WEEK_IN_SECONDS,
			'display'  => $translate ? __( 'Every Two Weeks', 'wp-links-page' ) : 'Every Two Weeks',
		),
		'monthly'   => array(
			'interval' => 2635200,
			'display'  => $translate ? __( 'Monthly', 'wp-links-page' ) : 'Monthly',
		),
	);
	foreach ( $custom as $name => $schedule ) {
		if ( ! isset( $schedules[ $name ] ) ) {
			$schedules[ $name ] = $schedule;
		}
	}
	return $schedules;
}
add_filter( 'cron_schedules', 'wp_links_page_free_add_intervals' ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval

/**
 * Makes the recurring event match the "Screenshot Refresh Rate" setting.
 *
 * @param bool $reset Drop the existing event and start the interval again from now.
 */
function wplf_schedule_refresh_event( $reset = false ) {
	$rate = wplf_get_refresh_rate();
	$hook = 'wp_links_page_free_event';

	if ( $reset || 'never' === $rate || wp_get_schedule( $hook ) !== $rate ) {
		wp_clear_scheduled_hook( $hook );
	}
	if ( 'never' === $rate ) {
		return;
	}

	$schedules = wp_get_schedules();
	if ( isset( $schedules[ $rate ] ) && ! wp_next_scheduled( $hook ) ) {
		wp_schedule_event( time() + (int) $schedules[ $rate ]['interval'], $rate, $hook );
	}
}

/**
 * Recurring event: queue one refresh per published link.
 *
 * Each link gets its own single event, spaced out so a large list is not
 * fetched in one request.
 */
function wp_links_page_free_event_hook() {
	/**
	 * Seconds between two queued screenshot refreshes.
	 *
	 * @param int $seconds Default 30.
	 */
	$stagger = max( 0, (int) apply_filters( 'wplf_cron_stagger_seconds', 30 ) );
	$when    = time();

	foreach ( wplf_get_published_link_ids() as $link_id ) {
		wp_schedule_single_event( $when, 'wplf_refresh_screenshot_event', array( $link_id, 0 ) );
		$when += $stagger;
	}
}
add_action( 'wp_links_page_free_event', 'wp_links_page_free_event_hook' );

/**
 * Single event: refresh one link's screenshot.
 *
 * @param int $link_id Link post ID.
 * @param int $attempt How many times this link was already retried.
 */
function wplf_cron_refresh_screenshot( $link_id, $attempt = 0 ) {
	$result = wplf_refresh_screenshot( (int) $link_id );

	// The service is still rendering the page: look again in a few minutes.
	if ( is_wp_error( $result ) && 'wplf_screenshot_pending' === $result->get_error_code() && (int) $attempt < 3 ) {
		wp_schedule_single_event(
			time() + 5 * MINUTE_IN_SECONDS,
			'wplf_refresh_screenshot_event',
			array( (int) $link_id, (int) $attempt + 1 )
		);
	}
}
add_action( 'wplf_refresh_screenshot_event', 'wplf_cron_refresh_screenshot', 10, 2 );

/**
 * Re-schedules when the refresh rate setting changes.
 */
function wplpf_update_screenshot_refresh() {
	wplf_schedule_refresh_event( true );
}
add_action( 'update_option_wplp_screenshot_refresh', 'wplpf_update_screenshot_refresh' );
add_action( 'add_option_wplp_screenshot_refresh', 'wplpf_update_screenshot_refresh' );

/*
 * Activation, deactivation, upgrades.
 */

/**
 * Creates the default settings.
 */
function wplf_add_default_options() {
	add_option( 'wplp_screenshot_size', 'large' );
	add_option( 'wplp_screenshot_refresh', 'weekly' );
	add_option( 'wplp_apikey', '' );
}

/**
 * Removes events left behind by older versions.
 *
 * Up to 5.0 the per-link refresh was queued on the admin-ajax hook, where the
 * nonce check made every run die before doing anything.
 */
function wplf_clear_legacy_events() {
	wp_clear_scheduled_hook( 'wp_links_page_event' );
	wp_unschedule_hook( 'wp_ajax_wplf_ajax_update_screenshots' );
}

/**
 * Activation.
 */
function wp_links_page_free_setup_schedule() {
	wplf_add_default_options();
	wplf_clear_legacy_events();
	wplf_schedule_refresh_event( true );
	update_option( 'wplp_free_version', WPLF_VERSION );
}

/**
 * Deactivation.
 */
function wp_links_page_free_deactivation() {
	wp_clear_scheduled_hook( 'wp_links_page_free_event' );
	wp_unschedule_hook( 'wplf_refresh_screenshot_event' );
}

/**
 * Runs once after the plugin files are replaced with a newer version
 * (updating does not fire the activation hook).
 */
function wplf_maybe_upgrade() {
	if ( WPLF_VERSION === get_option( 'wplp_free_version' ) ) {
		return;
	}
	wplf_add_default_options();
	wplf_clear_legacy_events();
	wplf_schedule_refresh_event();
	update_option( 'wplp_free_version', WPLF_VERSION );
}
add_action( 'admin_init', 'wplf_maybe_upgrade' );
