<?php
/**
 * Dashboard side: menus, the link edit screen, the links list, AJAX and settings.
 *
 * @package WP Links Page
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Menu and assets.
 */

/**
 * Adds the Shortcode, Settings and Help pages under the Links menu.
 */
function wplf_menu() {
	global $wplf_admin_pages;

	$parent           = 'edit.php?post_type=wplp_link';
	$wplf_admin_pages = array(
		'shortcode' => add_submenu_page( $parent, __( 'WP Links Page | Shortcode', 'wp-links-page' ), __( 'Shortcode', 'wp-links-page' ), 'manage_options', 'wplf_subpage3-menu', 'wplf_shortcode_page' ),
		'settings'  => add_submenu_page( $parent, __( 'WP Links Page | Settings', 'wp-links-page' ), __( 'Settings', 'wp-links-page' ), 'manage_options', 'wplf_subpage-menu', 'wplf_subpage_options' ),
		'help'      => add_submenu_page( $parent, __( 'WP Links Page | Help', 'wp-links-page' ), __( 'Help', 'wp-links-page' ), 'manage_options', 'wplf_subpage2-menu', 'wplf_help_page' ),
	);
}
add_action( 'admin_menu', 'wplf_menu' );

/**
 * Loads scripts and styles on this plugin's screens only.
 *
 * @param string $hook Current admin page hook suffix.
 */
function wplf_admin_enqueue_scripts( $hook ) {
	global $typenow, $wplf_admin_pages;

	$base  = plugin_dir_url( WPLF_PLUGIN_FILE );
	$pages = is_array( $wplf_admin_pages ) ? $wplf_admin_pages : array();

	if ( 'wplp_link' === $typenow && in_array( $hook, array( 'post-new.php', 'post.php', 'edit.php' ), true ) ) {
		wp_enqueue_style( 'wplf-style', $base . 'css/wp-links-page.css', array(), WPLF_VERSION );
		wp_enqueue_script( 'wplf-js', $base . 'js/wp-links-page.js', array( 'jquery' ), WPLF_VERSION, true );
		wp_localize_script(
			'wplf-js',
			'wplfAdmin',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'wplf_admin' ),
				'retryDelay'  => 4000,
				'maxAttempts' => 15,
				'i18n'        => array(
					'generating'  => __( 'Generating screenshot…', 'wp-links-page' ),
					/* translators: %d: attempt number. */
					'waiting'     => __( 'The screenshot service is still rendering the page… (check %d)', 'wp-links-page' ),
					'done'        => __( 'Screenshot saved.', 'wp-links-page' ),
					'timeout'     => __( 'The screenshot is still being generated. Click “Generate New Screenshot” again in a minute.', 'wp-links-page' ),
					'error'       => __( 'The screenshot could not be retrieved.', 'wp-links-page' ),
					'enterUrl'    => __( 'Enter a link URL first.', 'wp-links-page' ),
					'generate'    => __( 'Generate New Screenshot', 'wp-links-page' ),
					'pleaseWait'  => __( 'Please wait…', 'wp-links-page' ),
					'mediaTitle'  => __( 'Replace Screenshot', 'wp-links-page' ),
					'mediaButton' => __( 'Set Screenshot', 'wp-links-page' ),
					'imageChosen' => __( 'Image selected. It is saved when you publish or update the link.', 'wp-links-page' ),
					'update'      => __( 'Update Screenshots', 'wp-links-page' ),
					/* translators: 1: links processed so far, 2: total number of links. */
					'progress'    => __( '%1$d of %2$d', 'wp-links-page' ),
					/* translators: 1: updated, 2: kept as they were, 3: failed. */
					'summary'     => __( 'Finished: %1$d updated, %2$d kept, %3$d failed.', 'wp-links-page' ),
					'linkUrl'     => __( 'Link URL', 'wp-links-page' ),
				),
			)
		);

		if ( 'edit.php' === $hook ) {
			wp_enqueue_script( 'wplf-qe-js', $base . 'js/wp-links-page-quick-edit.js', array( 'jquery', 'inline-edit-post', 'wplf-js' ), WPLF_VERSION, true );
		} else {
			wp_enqueue_media();
		}
	} elseif ( isset( $pages['shortcode'] ) && $hook === $pages['shortcode'] ) {
		wp_enqueue_style( 'wplf-style', $base . 'css/wp-links-page.css', array(), WPLF_VERSION );
		wp_enqueue_style( 'ti-style', $base . 'css/themify-icons.css', array(), WPLF_VERSION );
		wp_enqueue_script( 'wplf-shortcode-js', $base . 'js/wp-links-shortcode.js', array(), WPLF_VERSION, true );
	} elseif ( in_array( $hook, array_intersect_key( $pages, array_flip( array( 'settings', 'help' ) ) ), true ) ) {
		wp_enqueue_style( 'wplf-style', $base . 'css/wp-links-page.css', array(), WPLF_VERSION );
	}
}
add_action( 'admin_enqueue_scripts', 'wplf_admin_enqueue_scripts' );

/*
 * Link edit screen.
 */

/**
 * The link URL is the post title, and its input is drawn inside the Screenshot
 * box. Dropping title support just before the form is printed keeps WordPress
 * from adding a second title field above it.
 *
 * @param WP_Post $post Post being edited.
 */
function wplf_hide_core_title_field( $post ) {
	if ( 'wplp_link' === $post->post_type ) {
		remove_post_type_support( 'wplp_link', 'title' );
	}
}
add_action( 'edit_form_top', 'wplf_hide_core_title_field' );

/**
 * Registers the meta boxes.
 */
function wplf_links_metaboxes() {
	add_meta_box( 'wplp_screenshot', __( 'Screenshot', 'wp-links-page' ), 'wplf_post_thumbnail_meta_box', 'wplp_link', 'advanced', 'default' );
	add_meta_box( 'wplp_display_box', __( 'Link Display', 'wp-links-page' ), 'wplf_display_func', 'wplp_link', 'advanced', 'default' );

	// The Screenshot box manages the image; the core box would fight with it.
	remove_meta_box( 'postimagediv', 'wplp_link', 'side' );
}
add_action( 'add_meta_boxes_wplp_link', 'wplf_links_metaboxes' );

/**
 * Prints the meta boxes above the description editor.
 *
 * @param WP_Post $post Post being edited.
 */
function wplf_meta_boxes_after_title( $post ) {
	global $wp_meta_boxes;

	if ( 'wplp_link' !== $post->post_type ) {
		return;
	}
	do_meta_boxes( get_current_screen(), 'advanced', $post );
	unset( $wp_meta_boxes['wplp_link']['advanced'] );
}
add_action( 'edit_form_after_title', 'wplf_meta_boxes_after_title' );

/**
 * Screenshot box: link URL, image preview and the screenshot controls.
 *
 * @param WP_Post $post Post being edited.
 */
function wplf_post_thumbnail_meta_box( $post ) {
	$thumb_id       = (int) get_post_thumbnail_id( $post->ID );
	$thumb          = $thumb_id ? (string) wp_get_attachment_url( $thumb_id ) : '';
	$media          = 'true' === get_post_meta( $post->ID, 'wplp_media_image', true ) ? 'true' : 'false';
	$screenshot_url = (string) get_post_meta( $post->ID, 'wplp_screenshot_url', true );
	$no_update      = 'no' === get_post_meta( $post->ID, 'wplp_no_update', true );
	?>
	<div id="titlewrap" class="wplf-url-wrap">
		<label class="screen-reader-text" for="title"><?php esc_html_e( 'Link URL', 'wp-links-page' ); ?></label>
		<input type="text" name="post_title" size="30" value="<?php echo esc_attr( $post->post_title ); ?>" placeholder="<?php esc_attr_e( 'Link URL', 'wp-links-page' ); ?>" class="ss" id="title" inputmode="url" spellcheck="false" autocomplete="off">
	</div>
	<p class="description"><?php esc_html_e( 'Enter the link URL in this field. The screenshot is generated automatically as soon as you leave the field. If it does not come out right, use the full URL including "http://" or "https://".', 'wp-links-page' ); ?></p>

	<div class="wplf-preview">
		<img class="wplp_featured" src="<?php echo esc_url( $thumb ); ?>" alt="" <?php echo $thumb ? '' : 'hidden'; ?>>
		<div class="wplp_loading" hidden>
			<span class="spinner is-active"></span>
		</div>
	</div>
	<p class="wplf-screenshot-status" role="status" aria-live="polite"></p>

	<p>
		<label for="wplp_screenshot_url"><strong><?php esc_html_e( 'Screenshot URL:', 'wp-links-page' ); ?></strong></label>
		<input id="wplp_screenshot_url" type="text" name="wplp_screenshot_url" value="<?php echo esc_attr( $screenshot_url ); ?>" inputmode="url" spellcheck="false" autocomplete="off">
	</p>
	<p class="description"><?php esc_html_e( 'This field is useful for affiliate links. Your affiliate link goes in the link URL field above, and the direct URL goes here so the expected page is captured. Click "Generate New Screenshot" after entering it.', 'wp-links-page' ); ?></p>

	<input id="wplp_media_image" type="hidden" name="wplp_media_image" value="<?php echo esc_attr( $media ); ?>">
	<input id="wplp_featured_image" type="hidden" name="wplp_featured_image" value="<?php echo esc_attr( $thumb_id ? $thumb_id : '' ); ?>">
	<?php
	// Normally printed with the core title field (see wplf_hide_core_title_field());
	// the autosave script sends it when a new link is first saved as a draft.
	wp_nonce_field( 'samplepermalink', 'samplepermalinknonce', false );
	?>

	<p class="hide-if-no-js wplf-screenshot-actions">
		<button type="button" class="set-featured-thumbnail setfeatured button"><?php esc_html_e( 'Choose Image', 'wp-links-page' ); ?></button>
		<button type="button" class="set-featured-screenshot generate button button-primary"><?php esc_html_e( 'Generate New Screenshot', 'wp-links-page' ); ?></button>
	</p>
	<p class="description hide-if-no-js"><?php esc_html_e( 'A generated screenshot replaces the current one right away. An image picked with "Choose Image" is applied when you publish or update the link.', 'wp-links-page' ); ?></p>

	<p>
		<label for="wplp_no_update">
			<input id="wplp_no_update" type="checkbox" name="wplp_no_update" value="no" <?php checked( $no_update ); ?>>
			<?php esc_html_e( 'Don\'t update this screenshot. Keep the current image.', 'wp-links-page' ); ?>
		</label>
	</p>
	<?php
}

/**
 * Link Display box: the name shown to visitors.
 *
 * @param WP_Post $post Post being edited.
 */
function wplf_display_func( $post ) {
	wp_nonce_field( 'wplf_save_link', 'wplf_fields' );

	$display = (string) get_post_meta( $post->ID, 'wplp_display', true );
	if ( 'Auto Draft' === $display ) {
		$display = '';
	}
	?>
	<label for="wplp_display"><?php esc_html_e( 'Link Display', 'wp-links-page' ); ?></label>
	<p class="description"><?php esc_html_e( 'The name shown to visitors. Defaults to the link URL.', 'wp-links-page' ); ?></p>
	<input id="wplp_display" name="wplp_display" maxlength="255" type="text" value="<?php echo esc_attr( $display ); ?>">
	<?php
}

/**
 * Saves the link fields from the edit screen and from Quick Edit.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 */
function wplf_display_save( $post_id, $post ) {
	if ( 'wplp_link' !== $post->post_type || 'auto-draft' === $post->post_status ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$from_edit_screen = isset( $_POST['wplf_fields'] ) && wp_verify_nonce( sanitize_key( $_POST['wplf_fields'] ), 'wplf_save_link' );
	$from_quick_edit  = isset( $_POST['action'], $_POST['_inline_edit'] ) && 'inline-save' === $_POST['action'] && wp_verify_nonce( sanitize_key( $_POST['_inline_edit'] ), 'inlineeditnonce' );
	if ( ! $from_edit_screen && ! $from_quick_edit ) {
		return;
	}

	if ( isset( $_POST['wplp_display'] ) ) {
		$display = sanitize_text_field( wp_unslash( $_POST['wplp_display'] ) );
		update_post_meta( $post_id, 'wplp_display', '' !== $display ? $display : $post->post_title );
	} elseif ( '' === (string) get_post_meta( $post_id, 'wplp_display', true ) ) {
		update_post_meta( $post_id, 'wplp_display', $post->post_title );
	}

	if ( ! $from_edit_screen ) {
		return;
	}

	if ( isset( $_POST['wplp_screenshot_url'] ) ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wplf_normalize_url() sanitizes.
		update_post_meta( $post_id, 'wplp_screenshot_url', wplf_normalize_url( wp_unslash( $_POST['wplp_screenshot_url'] ) ) );
	}

	$keep_image = isset( $_POST['wplp_no_update'] );
	update_post_meta( $post_id, 'wplp_no_update', $keep_image ? 'no' : 'false' );

	// The hidden field carries the attachment the user ended up with: a
	// generated screenshot (already attached over AJAX) or a media library pick.
	$chosen_id  = isset( $_POST['wplp_featured_image'] ) ? absint( $_POST['wplp_featured_image'] ) : 0;
	$is_media   = isset( $_POST['wplp_media_image'] ) && 'true' === $_POST['wplp_media_image'];
	$current_id = (int) get_post_thumbnail_id( $post_id );

	if ( $chosen_id && $chosen_id !== $current_id && wp_attachment_is_image( $chosen_id ) ) {
		set_post_thumbnail( $post_id, $chosen_id );
		update_post_meta( $post_id, 'wplp_media_image', $is_media ? 'true' : 'false' );
		if ( $current_id && wplf_is_generated_attachment( $current_id, $post_id ) ) {
			wp_delete_attachment( $current_id, true );
		}
	} elseif ( $chosen_id && $chosen_id === $current_id && isset( $_POST['wplp_media_image'] ) ) {
		update_post_meta( $post_id, 'wplp_media_image', $is_media ? 'true' : 'false' );
	}

	// Still no image (JavaScript off, or the link was saved before the
	// screenshot arrived): try once now and otherwise leave it to WP-Cron.
	if ( ! get_post_thumbnail_id( $post_id ) && ! $keep_image ) {
		$result = wplf_refresh_screenshot( $post_id );
		if ( is_wp_error( $result ) ) {
			if ( 'wplf_screenshot_pending' === $result->get_error_code() ) {
				wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'wplf_refresh_screenshot_event', array( (int) $post_id, 0 ) );
				$message = __( 'The link was saved. Its screenshot is still being generated and will be added in the background.', 'wp-links-page' );
			} else {
				/* translators: %s: reason the screenshot could not be retrieved. */
				$message = sprintf( __( 'The link was saved, but its screenshot could not be retrieved: %s', 'wp-links-page' ), $result->get_error_message() );
			}
			set_transient( 'wplf_notice_' . get_current_user_id(), $message, MINUTE_IN_SECONDS );
		}
	}
}
add_action( 'save_post', 'wplf_display_save', 20, 2 );

/**
 * Shows the message left by the last save, if any.
 */
function wplf_admin_notices() {
	$screen = get_current_screen();
	if ( ! $screen || 'wplp_link' !== $screen->post_type ) {
		return;
	}
	$key     = 'wplf_notice_' . get_current_user_id();
	$message = get_transient( $key );
	if ( $message ) {
		delete_transient( $key );
		echo '<div class="notice notice-warning is-dismissible wplf-notice"><p>' . esc_html( $message ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'wplf_admin_notices' );

/*
 * Links list.
 */

/**
 * Columns of the links list.
 *
 * @param array $columns Default columns.
 * @return array
 */
function wplf_set_custom_edit_wplf_link_columns( $columns ) {
	$custom = array(
		'cb'          => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox" />',
		'screenshot'  => __( 'Screenshot', 'wp-links-page' ),
		'title'       => __( 'Link Display', 'wp-links-page' ),
		'description' => __( 'Description', 'wp-links-page' ),
	);
	if ( isset( $columns['taxonomy-wplp_category'] ) ) {
		$custom['taxonomy-wplp_category'] = __( 'Categories', 'wp-links-page' );
	}
	$custom['id'] = __( 'ID', 'wp-links-page' );
	return $custom;
}
add_filter( 'manage_wplp_link_posts_columns', 'wplf_set_custom_edit_wplf_link_columns' );

/**
 * Category filter above the links list.
 *
 * @param string $post_type List table post type.
 */
function wplf_category_filter( $post_type ) {
	if ( 'wplp_link' !== $post_type || ! wp_count_terms( array( 'taxonomy' => 'wplp_category', 'hide_empty' => false ) ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
	$selected = isset( $_GET['wplp_category'] ) ? sanitize_title( wp_unslash( $_GET['wplp_category'] ) ) : '';
	echo '<label class="screen-reader-text" for="wplf-filter-category">' . esc_html__( 'Filter by category', 'wp-links-page' ) . '</label>';
	wp_dropdown_categories(
		array(
			'taxonomy'        => 'wplp_category',
			'name'            => 'wplp_category',
			'id'              => 'wplf-filter-category',
			'value_field'     => 'slug',
			'selected'        => $selected,
			'show_option_all' => __( 'All categories', 'wp-links-page' ),
			'hierarchical'    => true,
			'hide_empty'      => false,
			'show_count'      => true,
			'orderby'         => 'name',
		)
	);
}
add_action( 'restrict_manage_posts', 'wplf_category_filter' );

/**
 * "All categories" in the filter submits 0, which is not a category: ignore it.
 *
 * @param array $query_vars Request query variables.
 * @return array
 */
function wplf_ignore_empty_category_filter( $query_vars ) {
	if ( isset( $query_vars['wplp_category'] ) && in_array( (string) $query_vars['wplp_category'], array( '', '0' ), true ) ) {
		unset( $query_vars['wplp_category'] );
	}
	return $query_vars;
}
add_filter( 'request', 'wplf_ignore_empty_category_filter' );

/**
 * Column contents.
 *
 * @param string $column  Column name.
 * @param int    $post_id Post ID.
 */
function wplf_custom_columns( $column, $post_id ) {
	switch ( $column ) {
		case 'id':
			echo (int) $post_id;
			break;

		case 'screenshot':
			echo get_the_post_thumbnail( $post_id, 'thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
			break;

		case 'description':
			echo wp_kses_post( wpautop( (string) get_post_field( 'post_content', $post_id ) ) );
			break;
	}
}
add_action( 'manage_wplp_link_posts_custom_column', 'wplf_custom_columns', 10, 2 );

/**
 * In the dashboard a link is listed by its display name; the title itself holds the URL.
 *
 * @param string   $title Post title.
 * @param int|null $id    Post ID.
 * @return string
 */
function wplf_link_display_title( $title, $id = null ) {
	if ( $id && 'wplp_link' === get_post_type( $id ) ) {
		$display = (string) get_post_meta( $id, 'wplp_display', true );
		if ( '' !== $display ) {
			return $display;
		}
	}
	return $title;
}
add_filter( 'the_title', 'wplf_link_display_title', 10, 2 );

/**
 * "Update Screenshots" button above the list.
 *
 * @param array $views List table views.
 * @return array
 */
function wplf_link_edit( $views ) {
	$ids = wplf_get_published_link_ids();
	if ( $ids ) {
		printf(
			'<div class="wplf-bulk-update"><button type="button" id="update-screenshots" class="button button-primary" data-total="%1$s">%2$s</button> <progress id="wplf-progress" max="100" value="0" hidden></progress> <span class="wplf-progress-label" role="status" aria-live="polite"></span></div>',
			esc_attr( implode( ',', $ids ) ),
			esc_html__( 'Update Screenshots', 'wp-links-page' )
		);
	}
	return $views;
}
add_filter( 'views_edit-wplp_link', 'wplf_link_edit' );

/**
 * Raw values Quick Edit needs, printed with the rest of each row's inline data.
 *
 * @param WP_Post $post Row post.
 */
function wplf_add_inline_data( $post ) {
	if ( 'wplp_link' !== $post->post_type ) {
		return;
	}
	echo '<div class="wplp_display">' . esc_html( (string) get_post_meta( $post->ID, 'wplp_display', true ) ) . '</div>';
	echo '<div class="wplf_description">' . esc_textarea( $post->post_content ) . '</div>';
}
add_action( 'add_inline_data', 'wplf_add_inline_data' );

/**
 * Quick Edit fields for the display name and description.
 *
 * @param string $column_name Custom column being processed.
 * @param string $post_type   List table post type.
 */
function wplf_quick_edit_fields( $column_name, $post_type ) {
	static $printed = false;

	// The hook fires once per custom column; the fields are needed once.
	if ( 'wplp_link' !== $post_type || $printed ) {
		return;
	}
	$printed = true;
	?>
	<fieldset class="inline-edit-col-left wplf-quick-edit">
		<div class="inline-edit-col">
			<label>
				<span class="title"><?php esc_html_e( 'Link Display', 'wp-links-page' ); ?></span>
				<span class="input-text-wrap"><input type="text" name="wplp_display" value=""></span>
			</label>
			<label>
				<span class="title"><?php esc_html_e( 'Description', 'wp-links-page' ); ?></span>
				<span class="input-text-wrap"><textarea name="wplf_description" rows="3"></textarea></span>
			</label>
		</div>
	</fieldset>
	<?php
}
add_action( 'quick_edit_custom_box', 'wplf_quick_edit_fields', 10, 2 );

/**
 * Stores the Quick Edit description as the post content.
 *
 * @param array $data    Slashed post data about to be saved.
 * @param array $postarr Slashed raw post array.
 * @return array
 */
function wplf_filter_post_data( $data, $postarr ) {
	$action = isset( $postarr['action'] ) ? $postarr['action'] : '';

	if ( isset( $data['post_type'], $postarr['wplf_description'] ) && 'wplp_link' === $data['post_type'] && 'inline-save' === $action ) {
		$data['post_content'] = current_user_can( 'unfiltered_html' )
			? $postarr['wplf_description']
			: wp_filter_post_kses( $postarr['wplf_description'] );
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'wplf_filter_post_data', 99, 2 );

/*
 * AJAX.
 */

/**
 * Checks the nonce and that the current user may edit the given link.
 *
 * @param int $post_id Link post ID.
 */
function wplf_ajax_authorize( $post_id ) {
	if ( ! check_ajax_referer( 'wplf_admin', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Your session has expired. Reload the page and try again.', 'wp-links-page' ) ), 403 );
	}
	if ( ! $post_id || 'wplp_link' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to do that.', 'wp-links-page' ) ), 403 );
	}
}

/**
 * Sends the outcome of a screenshot refresh.
 *
 * @param int|false|WP_Error $result Return value of wplf_refresh_screenshot().
 */
function wplf_ajax_send_result( $result ) {
	if ( is_wp_error( $result ) ) {
		if ( 'wplf_screenshot_pending' === $result->get_error_code() ) {
			wp_send_json_success( array( 'status' => 'pending' ) );
		}
		wp_send_json_error( array( 'message' => $result->get_error_message() ) );
	}
	if ( false === $result ) {
		wp_send_json_success( array( 'status' => 'skipped' ) );
	}
	wp_send_json_success(
		array(
			'status' => 'ok',
			'id'     => (int) $result,
			'src'    => wp_get_attachment_url( $result ),
		)
	);
}

/**
 * Edit screen: take a screenshot for the link being edited.
 */
function wplf_ajax_generate_screenshot() {
	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in wplf_ajax_authorize().
	wplf_ajax_authorize( $post_id );

	// The form may hold addresses that are not saved yet, so they are sent along.
	// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wplf_normalize_url() sanitizes.
	$url = isset( $_POST['screenshot_url'] ) ? wplf_normalize_url( wp_unslash( $_POST['screenshot_url'] ) ) : '';
	if ( '' === $url && isset( $_POST['url'] ) ) {
		$url = wplf_normalize_url( wp_unslash( $_POST['url'] ) );
	}
	// phpcs:enable
	if ( '' === $url ) {
		wp_send_json_error( array( 'message' => __( 'Enter a valid link URL first.', 'wp-links-page' ) ) );
	}

	wplf_ajax_send_result(
		wplf_refresh_screenshot(
			$post_id,
			array(
				'force' => true,
				'url'   => $url,
			)
		)
	);
}
add_action( 'wp_ajax_wplf_generate_screenshot', 'wplf_ajax_generate_screenshot' );

/**
 * Links list: refresh one link's screenshot ("Update Screenshots" calls this per link).
 */
function wplf_ajax_update_screenshots() {
	$post_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in wplf_ajax_authorize().
	wplf_ajax_authorize( $post_id );

	wplf_ajax_send_result( wplf_refresh_screenshot( $post_id ) );
}
add_action( 'wp_ajax_wplf_ajax_update_screenshots', 'wplf_ajax_update_screenshots' );

/*
 * Settings.
 */

/**
 * Sanitizes the screenshot size setting.
 *
 * @param mixed $value Submitted value.
 * @return string
 */
function wplp_sanitize_ss( $value ) {
	$value = sanitize_text_field( $value );
	return in_array( $value, array( 'small', 'large' ), true ) ? $value : 'large';
}

/**
 * Sanitizes the refresh rate setting.
 *
 * @param mixed $value Submitted value.
 * @return string
 */
function wplp_sanitize_sr( $value ) {
	$value = sanitize_text_field( $value );
	return in_array( $value, array( 'never', 'daily', 'threedays', 'weekly', 'biweekly', 'monthly' ), true ) ? $value : 'weekly';
}

/**
 * Sanitizes the API key setting.
 *
 * @param mixed $value Submitted value.
 * @return string
 */
function wplp_sanitize_api( $value ) {
	return sanitize_text_field( $value );
}

/**
 * Registers the settings.
 */
function wp_links_page_free_settings() {
	register_setting(
		'wp-links-page-option-group',
		'wplp_screenshot_size',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wplp_sanitize_ss',
			'default'           => 'large',
		)
	);
	register_setting(
		'wp-links-page-option-group',
		'wplp_screenshot_refresh',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wplp_sanitize_sr',
			'default'           => 'weekly',
		)
	);
	register_setting(
		'wp-links-page-option-group',
		'wplp_apikey',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wplp_sanitize_api',
			'default'           => '',
		)
	);
}
add_action( 'admin_init', 'wp_links_page_free_settings' );

/**
 * Settings page.
 */
function wplf_subpage_options() {
	$size    = wplf_get_screenshot_size();
	$refresh = wplf_get_refresh_rate();
	$apikey  = (string) get_option( 'wplp_apikey', '' );
	$rates   = array(
		'never'     => __( 'Never', 'wp-links-page' ),
		'daily'     => __( 'Daily', 'wp-links-page' ),
		'threedays' => __( 'Every Three Days', 'wp-links-page' ),
		'weekly'    => __( 'Weekly', 'wp-links-page' ),
		'biweekly'  => __( 'Every Two Weeks', 'wp-links-page' ),
		'monthly'   => __( 'Monthly', 'wp-links-page' ),
	);
	$next    = wp_next_scheduled( 'wp_links_page_free_event' );
	?>
	<div class="wrap wplf-settings">
		<h1><?php esc_html_e( 'WP Links Page Settings', 'wp-links-page' ); ?></h1>
		<?php settings_errors(); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'wp-links-page-option-group' ); ?>
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Screenshot Size', 'wp-links-page' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Screenshot Size', 'wp-links-page' ); ?></legend>
							<label><input type="radio" name="wplp_screenshot_size" value="small" <?php checked( $size, 'small' ); ?>> <?php esc_html_e( '500px Width', 'wp-links-page' ); ?></label><br>
							<label><input type="radio" name="wplp_screenshot_size" value="large" <?php checked( $size, 'large' ); ?>> <?php esc_html_e( '1200px Width', 'wp-links-page' ); ?></label>
						</fieldset>
						<p class="description"><?php esc_html_e( 'What size of screenshots should WP Links Page retrieve? 1200px uses the WordPress.com screenshot service; 500px uses Google PageSpeed Insights.', 'wp-links-page' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wplp_apikey"><?php esc_html_e( 'Optional: Google PageSpeed Insights API key', 'wp-links-page' ); ?></label></th>
					<td>
						<input id="wplp_apikey" type="text" class="regular-text" name="wplp_apikey" value="<?php echo esc_attr( $apikey ); ?>" autocomplete="off" spellcheck="false">
						<p class="description">
							<?php esc_html_e( 'If you are having trouble updating your links while on the 500px Width screenshot size, enter a Google PageSpeed Insights API key here.', 'wp-links-page' ); ?>
							<a href="https://developers.google.com/speed/docs/insights/v5/get-started" target="_blank" rel="noopener"><?php esc_html_e( 'Get an API key here.', 'wp-links-page' ); ?></a>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Screenshot Refresh Rate', 'wp-links-page' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Screenshot Refresh Rate', 'wp-links-page' ); ?></legend>
							<?php foreach ( $rates as $value => $label ) : ?>
								<label><input type="radio" name="wplp_screenshot_refresh" value="<?php echo esc_attr( $value ); ?>" <?php checked( $refresh, $value ); ?>> <?php echo esc_html( $label ); ?></label><br>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'How often should WP Links Page get new screenshots for your links?', 'wp-links-page' ); ?>
							<br>
							<?php
							if ( $next ) {
								/* translators: %s: date and time. */
								printf( esc_html__( 'Next automatic refresh: %s.', 'wp-links-page' ), esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next ) ) );
							} else {
								esc_html_e( 'No automatic refresh is scheduled.', 'wp-links-page' );
							}
							?>
						</p>
					</td>
				</tr>
			</tbody></table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
