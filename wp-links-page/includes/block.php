<?php
/**
 * The "WP Links Page" block.
 *
 * A dynamic block: its settings are saved in the post, and the links are
 * rendered on the server by the same code as the [wp_links_page] shortcode,
 * so the block and the shortcode always look the same.
 *
 * @package WP Links Page
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the block and its editor script.
 */
function wplf_register_block() {
	wp_register_script(
		'wplf-block-editor',
		plugins_url( 'js/wp-links-block.js', WPLF_PLUGIN_FILE ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
		WPLF_VERSION,
		true
	);
	wp_set_script_translations( 'wplf-block-editor', 'wp-links-page' );

	register_block_type(
		WPLF_PLUGIN_DIR . 'blocks/links',
		array( 'render_callback' => 'wplf_render_block' )
	);
}
add_action( 'init', 'wplf_register_block', 20 );

/**
 * Data the block's settings panel needs: categories, image sizes and whether
 * there are any links yet.
 */
function wplf_block_editor_data() {
	$sizes = array();
	foreach ( get_intermediate_image_sizes() as $size ) {
		$sizes[] = array(
			'value' => $size,
			'label' => ucwords( str_replace( array( '_', '-' ), ' ', $size ) ),
		);
	}
	$sizes[] = array(
		'value' => 'full',
		'label' => __( 'Original', 'wp-links-page' ),
	);

	$counts = wp_count_posts( 'wplp_link' );
	$data   = array(
		'categories'    => wplf_get_category_tree(),
		'imageSizes'    => $sizes,
		'linkCount'     => isset( $counts->publish ) ? (int) $counts->publish : 0,
		'canManage'     => current_user_can( 'manage_options' ),
		'addLinkUrl'    => admin_url( 'post-new.php?post_type=wplp_link' ),
		'categoriesUrl' => admin_url( 'edit-tags.php?taxonomy=wplp_category&post_type=wplp_link' ),
	);
	wp_add_inline_script( 'wplf-block-editor', 'window.wplfBlock = ' . wp_json_encode( $data ) . ';', 'before' );
}
add_action( 'enqueue_block_editor_assets', 'wplf_block_editor_data' );

/**
 * CSS for a title or description from the block's style settings.
 *
 * @param mixed $style Saved style object: bold, italic, underline, align, size.
 * @return string
 */
function wplf_block_text_css( $style ) {
	$style = is_array( $style ) ? $style : array();
	$css   = '';
	if ( ! empty( $style['bold'] ) ) {
		$css .= 'font-weight: bold; ';
	}
	if ( ! empty( $style['italic'] ) ) {
		$css .= 'font-style: italic; ';
	}
	if ( ! empty( $style['underline'] ) ) {
		$css .= 'text-decoration: underline; ';
	}
	$size = isset( $style['size'] ) ? absint( $style['size'] ) : 0;
	if ( $size ) {
		$css .= 'font-size: ' . min( 200, $size ) . 'px; ';
	}
	if ( isset( $style['align'] ) && in_array( $style['align'], array( 'left', 'center', 'right' ), true ) ) {
		$css .= 'text-align: ' . $style['align'];
	}
	return trim( $css );
}

/**
 * Whether this is the block editor asking for a preview.
 *
 * @return bool
 */
function wplf_is_block_preview() {
	if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
		return false;
	}
	global $wp;
	$route = isset( $wp->query_vars['rest_route'] ) ? (string) $wp->query_vars['rest_route'] : '';
	return false !== strpos( $route, '/block-renderer/' );
}

/**
 * Renders the block.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function wplf_render_block( $attributes ) {
	$a = wp_parse_args(
		is_array( $attributes ) ? $attributes : array(),
		array(
			'display'         => 'grid',
			'columns'         => 3,
			'categories'      => array(),
			'ids'             => '',
			'orderby'         => 'ID',
			'order'           => 'DESC',
			'imageSize'       => 'medium',
			'imageBorder'     => false,
			'imageShadow'     => false,
			'titleStyle'      => array(),
			'showDescription' => false,
			'descriptionLink' => true,
			'descStyle'       => array(),
		)
	);

	$image_sizes = array_merge( get_intermediate_image_sizes(), array( 'full' ) );
	$image_css   = '';
	if ( $a['imageBorder'] ) {
		$image_css .= 'border: 3px solid black; ';
	}
	if ( $a['imageShadow'] ) {
		$image_css .= 'box-shadow: 0 5px 10px 0 rgba(0,0,0,0.2),0 5px 15px 0 rgba(0,0,0,0.19);';
	}

	$shortcode_atts = array(
		'display'          => 'list' === $a['display'] ? 'list' : 'grid',
		'cols'             => (string) max( 1, min( 20, (int) $a['columns'] ) ),
		'category'         => implode( ',', wp_parse_id_list( $a['categories'] ) ),
		'ids'              => implode( ',', wp_parse_id_list( $a['ids'] ) ),
		'orderby'          => in_array( $a['orderby'], array( 'ID', 'title', 'date', 'modified', 'rand' ), true ) ? $a['orderby'] : 'ID',
		'order'            => 'ASC' === $a['order'] ? 'ASC' : 'DESC',
		'img_size'         => in_array( $a['imageSize'], $image_sizes, true ) ? $a['imageSize'] : 'medium',
		'img_style'        => trim( $image_css ),
		'title_style'      => wplf_block_text_css( $a['titleStyle'] ),
		'desc'             => $a['showDescription'] ? 'content' : '',
		'description_link' => $a['descriptionLink'] ? 'yes' : 'no',
		'desc_style'       => wplf_block_text_css( $a['descStyle'] ),
	);

	// Categories that were deleted after the block was set up: drop them.
	if ( '' !== $shortcode_atts['category'] && ! wplf_parse_category_list( $shortcode_atts['category'] ) ) {
		$shortcode_atts['category'] = '';
	}

	$html = wplf_shortcode( $shortcode_atts );

	if ( false === strpos( $html, 'wplf-item' ) && wplf_is_block_preview() ) {
		$html = '<p class="wplf-block-empty">' . esc_html__( 'No published links match these settings yet.', 'wp-links-page' ) . '</p>';
	}

	return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
}
