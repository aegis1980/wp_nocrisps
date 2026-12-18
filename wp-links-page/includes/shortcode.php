<?php
/**
 * The [wp_links_page] shortcode.
 *
 * @package WP Links Page
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the front-end stylesheet. It is only enqueued where the shortcode
 * or the block is used. Registered on init so the block editor can load it too.
 */
function wplf_enqueue_shortcode_scripts() {
	if ( ! wp_style_is( 'wplf-display-style', 'registered' ) ) {
		wp_register_style( 'wplf-display-style', plugins_url( 'css/wp-links-display.css', WPLF_PLUGIN_FILE ), array(), WPLF_VERSION );
	}
}
add_action( 'init', 'wplf_enqueue_shortcode_scripts' );

/**
 * The address a link points to, ready for an href attribute.
 *
 * @param WP_Post $post Link post.
 * @return string
 */
function wplf_get_link_href( $post ) {
	$raw        = trim( (string) $post->post_title );
	$normalized = wplf_normalize_url( $raw );
	return esc_url( '' !== $normalized ? $normalized : $raw );
}

/**
 * Renders a link's description.
 *
 * Descriptions go through `the_content` like any other post content, but
 * without automatic paragraphs because they are printed inside a `<p>`.
 * wpautop is only switched off for this one call.
 *
 * @return string
 */
function wplf_render_description() {
	$autop_priority = has_filter( 'the_content', 'wpautop' );
	if ( false !== $autop_priority ) {
		remove_filter( 'the_content', 'wpautop', $autop_priority );
	}

	// Core hook, applied to post content as intended.
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	$description = apply_filters( 'the_content', get_the_content() );

	if ( false !== $autop_priority ) {
		add_filter( 'the_content', 'wpautop', $autop_priority );
	}
	return str_replace( ']]>', ']]&gt;', $description );
}

/**
 * Runs the links query.
 *
 * Other plugins' `posts_orderby` filters are set aside for this one query so
 * the order asked for in the shortcode is the order used (gallery plugins are
 * known to rewrite it), then put back.
 *
 * @param array $query_args WP_Query arguments.
 * @return WP_Query
 */
function wplf_query_links( $query_args ) {
	global $wp_filter;

	$orderby_filters = isset( $wp_filter['posts_orderby'] ) ? $wp_filter['posts_orderby'] : null;
	unset( $wp_filter['posts_orderby'] );

	$query = new WP_Query( $query_args );

	if ( null !== $orderby_filters ) {
		$wp_filter['posts_orderby'] = $orderby_filters; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}
	return $query;
}

/**
 * [wp_links_page] and [wp_links_page_free].
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function wplf_shortcode( $atts ) {
	static $rendering = false;

	// A description that itself contains the shortcode would otherwise recurse forever.
	if ( $rendering ) {
		return '';
	}

	$vars = shortcode_atts(
		array(
			'ids'              => '',
			'category'         => '',
			'type'             => '',
			'display'          => 'grid',
			'cols'             => '3',
			'order'            => 'DESC',
			'orderby'          => 'ID',
			'sort'             => '',
			'img_size'         => 'medium',
			'img_style'        => '',
			'title_style'      => '',
			'desc'             => '',
			'description'      => '',
			'description_link' => 'yes',
			'desc_style'       => '',
		),
		$atts,
		'wp_links_page'
	);

	$display = strtolower( trim( $vars['display'] ) );
	$type    = strtolower( trim( $vars['type'] ) );
	if ( '' !== $type && 'grid' === $display ) {
		$display = $type;
	}
	if ( ! in_array( $display, array( 'grid', 'list' ), true ) ) {
		$display = 'grid';
	}

	$cols = absint( $vars['cols'] );
	$cols = $cols ? min( 20, $cols ) : 3;

	$order   = 'ASC' === strtoupper( trim( $vars['order'] ) ) ? 'ASC' : 'DESC';
	$orderby = trim( $vars['orderby'] );
	if ( 'random' === strtolower( trim( $vars['sort'] ) ) && 'ID' === $orderby ) {
		$orderby = 'rand';
	}

	$desc = strtolower( trim( $vars['desc'] ) );
	if ( '' === $desc && 'yes' === strtolower( trim( $vars['description'] ) ) ) {
		$desc = 'content';
	}
	$description_link = strtolower( trim( $vars['description_link'] ) );

	$img_size    = trim( $vars['img_size'] );
	$img_style   = trim( $vars['img_style'] );
	$title_style = trim( $vars['title_style'] );
	$desc_style  = trim( $vars['desc_style'] );

	wplf_enqueue_shortcode_scripts();
	wp_enqueue_style( 'wplf-display-style' );

	$query_args = array(
		'post_type'      => 'wplp_link',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'order'          => $order,
		'orderby'        => $orderby,
		'no_found_rows'  => true,
	);
	if ( 'title' === strtolower( $orderby ) ) {
		// "Title" means the name shown to visitors, which is stored as meta; the post title holds the URL.
		$query_args['orderby']  = 'meta_value';
		$query_args['meta_key'] = 'wplp_display'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
	}
	$ids = wp_parse_id_list( $vars['ids'] );
	if ( $ids ) {
		$query_args['post__in'] = $ids;
	}

	// category="news,tools" (slugs, names or IDs). Links in sub-categories are included.
	$category_ids = wplf_parse_category_list( $vars['category'] );
	if ( null !== $category_ids ) {
		if ( $category_ids ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			$query_args['tax_query'] = array(
				array(
					'taxonomy'         => 'wplp_category',
					'field'            => 'term_id',
					'terms'            => $category_ids,
					'include_children' => true,
				),
			);
		} else {
			// None of the categories asked for exist: show nothing rather than everything.
			$query_args['post__in'] = array( 0 );
		}
	}

	$links = wplf_query_links( $query_args );
	update_post_thumbnail_cache( $links );

	$items     = '';
	$i         = 0;
	$rendering = true;

	while ( $links->have_posts() ) {
		$links->the_post();
		$link = get_post();

		$href  = wplf_get_link_href( $link );
		$title = (string) get_post_meta( $link->ID, 'wplp_display', true );
		if ( '' === $title ) {
			$title = $link->post_title;
		}

		$img = wp_get_attachment_image(
			get_post_thumbnail_id( $link->ID ),
			$img_size,
			false,
			'' !== $img_style ? array( 'style' => $img_style ) : array()
		);

		$description = '';
		if ( 'content' === $desc ) {
			$description = '<p class="wplf_desc" style="' . esc_attr( $desc_style ) . '">' . wplf_render_description() . '</p>';
		}
		// The description sits inside the link unless description_link="no".
		$description = 'yes' === $description_link ? $description . '</a>' : '</a>' . $description;

		$title_html = '<p class="wplf_display" style="' . esc_attr( $title_style ) . '" >' . esc_html( $title ) . '</p>';
		$anchor     = '<a class="wplf_link" href="' . $href . '" target="_blank" rel="noopener">';

		// A class per category (wplf-cat-{slug}) so themes can style groups of links.
		$category_classes = '';
		$terms            = get_the_terms( $link, 'wplp_category' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$category_classes .= ' wplf-cat-' . sanitize_html_class( $term->slug );
			}
		}

		if ( 'grid' === $display ) {
			$items .= '<figure id="gallery-item-' . $i . '" class="gallery-item wplf-item' . $category_classes . '">
				<div class="gallery-icon landscape">
				' . $anchor . '
				' . $img . '
				' . $title_html . '
				' . $description . '
				</div>
				</figure>';
		} else {
			$items .= '<div id="wplf_list-item-' . $i . '" class="list-item wplf-item' . $category_classes . '">
				' . $anchor . '
				<div class="list-img">' . $img . '</div>
				' . $title_html . '
				' . $description . '
				</div>
				<hr>';
		}
		++$i;
	}

	$rendering = false;
	wp_reset_postdata();

	if ( 'grid' === $display ) {
		$open = '<div id="gallery-wplf" class="galleryid-wplf gallery-columns-' . $cols . ' wplf-display">';
	} else {
		$open = '<div id="list-wplf" class="listid-wplf wplf-display">';
	}

	return '<div style="clear:both;"></div>' . $open . $items . '</div><div style="clear:both;"></div>';
}
add_shortcode( 'wp_links_page', 'wplf_shortcode' );
add_shortcode( 'wp_links_page_free', 'wplf_shortcode' );
