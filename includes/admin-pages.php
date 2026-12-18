<?php
/**
 * The Shortcode builder and Help pages.
 *
 * @package WP Links Page
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints one tile (a styled radio button or checkbox) of the shortcode builder.
 *
 * @param string $type  radio or checkbox.
 * @param string $name  Input name.
 * @param string $value Input value.
 * @param string $label Visible label.
 * @param string $icon  Optional Themify icon class.
 */
function wplf_builder_option( $type, $name, $value, $label, $icon = '' ) {
	printf(
		'<label><input type="%1$s" name="%2$s" value="%3$s">%4$s<span>%5$s</span></label> ',
		esc_attr( $type ),
		esc_attr( $name ),
		esc_attr( $value ),
		$icon ? '<i class="ti-size-xxl ' . esc_attr( $icon ) . '" aria-hidden="true"></i>' : '',
		esc_html( $label )
	);
}

/**
 * Shortcode builder page. js/wp-links-shortcode.js turns the choices into a shortcode.
 */
function wplf_shortcode_page() {
	$text_styles = array(
		'bold'      => __( 'Bold', 'wp-links-page' ),
		'italic'    => __( 'Italic', 'wp-links-page' ),
		'underline' => __( 'Underline', 'wp-links-page' ),
	);
	$alignments  = array(
		'left'   => __( 'Left', 'wp-links-page' ),
		'right'  => __( 'Right', 'wp-links-page' ),
		'center' => __( 'Center', 'wp-links-page' ),
	);
	?>
	<div class="wrap">
	<h1><?php esc_html_e( 'Shortcodes', 'wp-links-page' ); ?></h1>
	<p class="description"><?php esc_html_e( 'Here you can generate shortcode based on the options you choose.', 'wp-links-page' ); ?></p>

	<div id="wplf-sb">
		<div id="tabs-1">
			<h3><?php esc_html_e( 'Display', 'wp-links-page' ); ?></h3>
			<hr class="wplf-rule">
			<div class="radio-i">
				<p><?php esc_html_e( 'Which display would you like to use?', 'wp-links-page' ); ?></p>
				<?php
				wplf_builder_option( 'radio', 'wplf-display', 'grid', __( 'Grid', 'wp-links-page' ), 'ti-layout-grid3-alt' );
				wplf_builder_option( 'radio', 'wplf-display', 'list', __( 'List', 'wp-links-page' ), 'ti-layout-list-thumb-alt' );
				?>
			</div>
		</div>

		<div id="tabs-2">
			<h3><?php esc_html_e( 'Display Settings', 'wp-links-page' ); ?></h3>
			<hr class="wplf-rule">
			<p class="description"><?php esc_html_e( 'Choose a display above to see the settings available for that display.', 'wp-links-page' ); ?></p>
			<div class="grid radio-no-i">
				<p><?php esc_html_e( 'How many columns should your grid have?', 'wp-links-page' ); ?></p>
				<?php
				foreach ( array( 2, 3, 4, 5, 6 ) as $columns ) {
					/* translators: %d: number of columns. */
					wplf_builder_option( 'radio', 'wplf-columns', (string) $columns, sprintf( __( '%d Columns', 'wp-links-page' ), $columns ) );
				}
				?>
			</div>
		</div>

		<div id="tabs-categories">
			<h3><?php esc_html_e( 'Categories', 'wp-links-page' ); ?></h3>
			<hr class="wplf-rule">
			<?php $categories = wplf_get_category_tree(); ?>
			<?php if ( $categories ) : ?>
				<div class="checks wplf-category-choices">
					<p><?php esc_html_e( 'Only show links from these categories (leave all unticked to show every link):', 'wp-links-page' ); ?></p>
					<?php
					foreach ( $categories as $category ) {
						wplf_builder_option(
							'checkbox',
							'wplf-category',
							$category['slug'],
							str_repeat( '— ', $category['depth'] ) . $category['name'] . ' (' . number_format_i18n( $category['count'] ) . ')'
						);
					}
					?>
				</div>
			<?php else : ?>
				<p class="description">
					<?php
					printf(
						/* translators: %s: link to the Categories screen. */
						esc_html__( 'You have no link categories yet. %s to group your links, then choose which groups a display shows.', 'wp-links-page' ),
						'<a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=wplp_category&post_type=wplp_link' ) ) . '">' . esc_html__( 'Add categories', 'wp-links-page' ) . '</a>'
					);
					?>
				</p>
			<?php endif; ?>
		</div>

		<div id="tabs-3">
			<h3><?php esc_html_e( 'Link Ordering', 'wp-links-page' ); ?></h3>
			<hr class="wplf-rule">
			<div class="radio-no-i">
				<p><?php esc_html_e( 'How do you want to sort your links?', 'wp-links-page' ); ?></p>
				<?php
				wplf_builder_option( 'radio', 'wplf-orderby', 'title', __( 'By Title (Link Display)', 'wp-links-page' ) );
				wplf_builder_option( 'radio', 'wplf-orderby', 'ID', __( 'By Link ID', 'wp-links-page' ) );
				wplf_builder_option( 'radio', 'wplf-orderby', 'date', __( 'By Date', 'wp-links-page' ) );
				wplf_builder_option( 'radio', 'wplf-orderby', 'rand', __( 'Random', 'wp-links-page' ) );
				?>
			</div>
			<div class="radio-no-i">
				<p><?php esc_html_e( 'Should they be descending or ascending?', 'wp-links-page' ); ?></p>
				<?php
				wplf_builder_option( 'radio', 'wplf-order', 'ASC', __( 'Ascending', 'wp-links-page' ) );
				wplf_builder_option( 'radio', 'wplf-order', 'DESC', __( 'Descending', 'wp-links-page' ) );
				?>
			</div>
		</div>

		<div id="tabs-4">
			<h3><?php esc_html_e( 'Image', 'wp-links-page' ); ?></h3>
			<hr class="wplf-rule">
			<div class="radio-no-i">
				<p><?php esc_html_e( 'What size of image should this display use?', 'wp-links-page' ); ?></p>
				<?php
				foreach ( get_intermediate_image_sizes() as $size ) {
					wplf_builder_option( 'radio', 'wplf-image-size', $size, ucwords( $size ) );
				}
				wplf_builder_option( 'radio', 'wplf-image-size', 'full', __( 'Original', 'wp-links-page' ) );
				?>
			</div>
			<div class="checks">
				<p><?php esc_html_e( 'Should the image be styled?', 'wp-links-page' ); ?></p>
				<?php
				wplf_builder_option( 'checkbox', 'wplf-image-style', 'border', __( 'Border', 'wp-links-page' ) );
				wplf_builder_option( 'checkbox', 'wplf-image-style', 'shadow', __( 'Shadow', 'wp-links-page' ) );
				?>
			</div>
		</div>

		<div id="tabs-5">
			<h3><?php esc_html_e( 'Title', 'wp-links-page' ); ?></h3>
			<hr class="wplf-rule">
			<div class="checks">
				<p><?php esc_html_e( 'Should the title be styled?', 'wp-links-page' ); ?></p>
				<?php
				foreach ( $text_styles as $value => $label ) {
					wplf_builder_option( 'checkbox', 'wplf-title-style', $value, $label );
				}
				?>
			</div>
			<div class="radio-no-i">
				<p><?php esc_html_e( 'How should the title be aligned?', 'wp-links-page' ); ?></p>
				<?php
				foreach ( $alignments as $value => $label ) {
					wplf_builder_option( 'radio', 'wplf-title-align', $value, $label );
				}
				?>
			</div>
			<p><?php esc_html_e( 'Do you want to change the font-size?', 'wp-links-page' ); ?></p>
			<label for="wplf-title-size"><?php esc_html_e( 'Font size:', 'wp-links-page' ); ?></label>
			<input id="wplf-title-size" name="wplf-title-size" type="number" min="1" max="200" step="1" class="small-text"> px
		</div>

		<div id="tabs-6">
			<h3><?php esc_html_e( 'Description', 'wp-links-page' ); ?></h3>
			<hr class="wplf-rule">
			<div class="radio-no-i">
				<p><?php esc_html_e( 'What description should this display use?', 'wp-links-page' ); ?></p>
				<?php
				wplf_builder_option( 'radio', 'wplf-desc', 'content', __( 'Link Description', 'wp-links-page' ) );
				wplf_builder_option( 'radio', 'wplf-desc', 'none', __( 'None', 'wp-links-page' ) );
				?>
			</div>
			<div class="checks">
				<p><?php esc_html_e( 'Should the description be styled?', 'wp-links-page' ); ?></p>
				<?php
				foreach ( $text_styles as $value => $label ) {
					wplf_builder_option( 'checkbox', 'wplf-desc-style', $value, $label );
				}
				?>
			</div>
			<div class="radio-no-i">
				<p><?php esc_html_e( 'How should the description be aligned?', 'wp-links-page' ); ?></p>
				<?php
				foreach ( $alignments as $value => $label ) {
					wplf_builder_option( 'radio', 'wplf-desc-align', $value, $label );
				}
				?>
			</div>
			<div class="radio-no-i">
				<p><?php esc_html_e( 'Would you like the description to be part of the link?', 'wp-links-page' ); ?></p>
				<?php
				wplf_builder_option( 'radio', 'wplf-description_link', 'no', __( 'No', 'wp-links-page' ) );
				wplf_builder_option( 'radio', 'wplf-description_link', 'yes', __( 'Yes', 'wp-links-page' ) );
				?>
			</div>
			<p><?php esc_html_e( 'Do you want to change the font-size?', 'wp-links-page' ); ?></p>
			<label for="wplf-desc-size"><?php esc_html_e( 'Font size:', 'wp-links-page' ); ?></label>
			<input id="wplf-desc-size" name="wplf-desc-size" type="number" min="1" max="200" step="1" class="small-text"> px
		</div>

		<div class="wplf-shortcode">
			<label for="final-shortcode"><?php esc_html_e( 'Your Shortcode', 'wp-links-page' ); ?></label>
			<textarea id="final-shortcode" rows="2" readonly>[wp_links_page]</textarea>
		</div>
	</div>
	</div>
	<?php
}

/**
 * Help page.
 */
function wplf_help_page() {
	?>
	<div class="wrap wplf-help">
    <h1>Documentation</h1>
	<div class="fusion-one-half fusion-layout-column fusion-spacing-yes" style="margin-top:0px;margin-bottom:20px;"><div class="fusion-column-wrapper"><h3><strong>Installation</strong></h3>
	<h4>Uploading via WordPress Dashboard</h4>
	<ol>
	<li>Navigate to the &#8216;Add New&#8217; in the plugins dashboard</li>
	<li>Navigate to the &#8216;Upload&#8217; area</li>
	<li>Select wp-links-page.zip from your computer</li>
	<li>Click &#8216;Install Now&#8217;</li>
	<li>Activate the plugin in the Plugin dashboard</li>
	</ol>
	<h4>Using FTP</h4>
	<ol>
	<li>Download wp-links-page.zip</li>
	<li>Extract the wp-links-page.zip directory to your computer</li>
	<li>Upload the wp-links-page.zip directory to the <code>/wp-content/plugins/</code> directory</li>
	<li>Activate the plugin in the Plugin dashboard</li>
	</ol>
	</div></div><div class="fusion-one-half fusion-layout-column fusion-column-last fusion-spacing-yes" style="margin-top:0px;margin-bottom:20px;"><div class="fusion-column-wrapper"><p><img class="alignnone size-full wp-image-126" src="<?php echo esc_url(plugins_url( "images/Install-Plugin.jpg", WPLF_PLUGIN_FILE )); ?>" alt="Install Plugin" /></p>
	</div></div><div class="fusion-clearfix"></div><div class="fusion-sep-clear"></div><div class="fusion-separator fusion-full-width-sep sep-single" style="border-color:#e0dede;border-top-width:1px;margin-left: auto;margin-right: auto;margin-bottom:30px;"></div>
	<div class="fusion-one-half fusion-layout-column fusion-spacing-yes" style="margin-top:0px;margin-bottom:20px;"><div class="fusion-column-wrapper"><h3><strong>Adding and Editing Links</strong></h3>
	<p >Visit the WP Links Page section of the dashboard to add and edit the links.</p>
	<p >Click the Add New Link button or menu item to get started.</p>
	<p >Adding a link is much like adding a Post.</p>
    <p >When adding a link, as soon as you finish entering the Link Url and then move out of that field, the screenshot will populate automatically for you. You can enter the description  as well.</p>
    <p>The screenshot services render pages in the background, so a new screenshot can take up to a minute to arrive. If a link is saved before its screenshot is ready, the screenshot is added in the background a little later. If a screenshot cannot be retrieved, the reason is shown under the preview.</p>
    <p>If you wish to pull the screenshot from one url but have the link go to a different address, as is the case with most affiliate links, enter the url you wish the screenshot to come from in the 'Screenshot Url' field and click 'Generate Screenshot'.</p>
    <p>Sometimes WP Links Page cannot retrieve a screenshot because a website is built with flash, has a slow loading time, or for other reasons. If you should need to use your own image instead of the automatic screenshot WP Links Page generates, simply click 'Choose Image' in the Screenshot box on the add/edit link screen and choose a new image from the media library. Should you wish to return to using a screenshot simply click 'Generate New Screenshot' which is next to 'Choose Image'.</p>
    <p >To edit your links simply click the edit link inside the "All Links" page as you would with regular posts. You will be brought to the same form you used when adding your link originally. Make any changes and then click Update to save them.</p>
   </div></div><div class="fusion-one-half fusion-layout-column fusion-column-last fusion-spacing-yes" style="margin-top:0px;margin-bottom:20px;"><div class="fusion-column-wrapper"><p><img class="alignnone size-full wp-image-205" src="<?php echo esc_url(plugins_url( "images/Add-New-Link.jpg", WPLF_PLUGIN_FILE )); ?>" alt="add edit links" /></p>
	</div></div><div class="fusion-clearfix"></div><div class="fusion-sep-clear"></div><div class="fusion-separator fusion-full-width-sep sep-single" style="border-color:#e0dede;border-top-width:1px;margin-left: auto;margin-right: auto;margin-bottom:30px;"></div>
    <div class="fusion-one-half fusion-layout-column fusion-spacing-yes" style="margin-top:0px;margin-bottom:20px;"><div class="fusion-column-wrapper"><h3><strong>All Links</strong></h3>
    <p>On the 'All Links' page you can view all of the links you have on your site.</p>
    <p>The links are sorted by their ID and should appear with the newest links first going to the oldest links.</p>
    <p>You can change the sort with filters at the top of this page, and even search for a particlular link that you need to edit.</p>
	<p>With the quick edit you can change the link url, link display, description, categories and status of each link easily.</p>
	<p>Use the category filter above the list to see only the links in one category.</p>
    <p >Clicking the ‘Update Screenshots’ button on the 'All Links' page can take several minutes depending on your connection and the amount of links you have. Please be patient while it retrieves new images. A progress bar will display to show you how much longer you may need to wait.</p>
    </div></div><div class="fusion-one-half fusion-layout-column fusion-column-last fusion-spacing-yes" style="margin-top:0px;margin-bottom:20px;"><div class="fusion-column-wrapper"><p><img class="alignnone size-full wp-image-205" src="<?php echo esc_url(plugins_url( "images/Links-List.jpg", WPLF_PLUGIN_FILE )); ?>" alt="add edit links" /></p>
	</div></div><div class="fusion-clearfix"></div><div class="fusion-sep-clear"></div><div class="fusion-separator fusion-full-width-sep sep-single" style="border-color:#e0dede;border-top-width:1px;margin-left: auto;margin-right: auto;margin-bottom:30px;"></div>
	<div class="wplf-help-section">
	<h3><strong>Link Categories</strong></h3>
	<p>Use <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=wplp_category&post_type=wplp_link' ) ); ?>">Categories</a> in the WP Links Page menu to group your links, for example "Tools", "Friends" or "Resources". Categories can have sub-categories.</p>
	<p>Tick a link's categories in the Link Categories box on the add/edit link screen, or in Quick Edit. You can also change the categories of many links at once with Bulk Edit on the 'All Links' page.</p>
	<p>Then choose which categories a display shows, in the block settings, on the 'Shortcode' page, or with the shortcode's 'category' option. To show each category under its own heading, add a heading and a WP Links Page block (or shortcode) for each category.</p>
	<p>Every link on the page also carries a class for each of its categories (wplf-cat- followed by the category slug), which you can use to style categories differently in your theme.</p>
	</div>
	<div class="fusion-separator fusion-full-width-sep sep-single" style="border-color:#e0dede;border-top-width:1px;margin-left: auto;margin-right: auto;margin-bottom:30px;"></div>
	<div class="wplf-help-section">
	<h3><strong>WP Links Page Block</strong></h3>
	<p>In the block editor, add the <b>WP Links Page</b> block (search for "links") to any post or page. Its settings in the sidebar match the shortcode options: grid or list, columns, categories, order, image size and style, and how the title and description look. The editor shows a live preview of your links.</p>
	<p>The block and the shortcode produce exactly the same display, so you can use whichever you prefer. Existing shortcodes keep working.</p>
	</div>
	<div class="fusion-separator fusion-full-width-sep sep-single" style="border-color:#e0dede;border-top-width:1px;margin-left: auto;margin-right: auto;margin-bottom:30px;"></div>
	<div class="fusion-one-half fusion-layout-column fusion-spacing-yes" style="margin-top:0px;margin-bottom:20px;"><div class="fusion-column-wrapper"><h3><strong>Shortcode Builder</strong></h3>
	<p >Visit the 'Shortcode' page in the WP Links Page section to create the right shortcode for your desired display.</p>
    <p>You do not need to select all options, only the options you desire. The shortcode will display using default options for all the choices you do not select.</p>
	<p>In the Display section you will choose which kind of display your links should have: Grid or List.</p>
    <p>The Display Settings section will not show up until you have chosen a display, since each display has its own set of options such as the number of columns for the grid.</p>
    <p>In the Link Ordering section you will choose how to sort your links.</p>
    <p>In the Image, Title, and Description sections you can decide which data to use, and how to display it. The images sizes are automatically pulled from your version of wordpress, and often your theme will create extra image sizes to use. The shortcode will automatically default to 'Medium', but you may prefer a different size. Again, you do not need to choose any options here, the display will use it's defaults.</p>
    <br />
    <p style="font-weight:bold">As you choose options on this page your shortcode will appear at the bottom of the page. This shortcode will not remain after you leave the page. Please copy and paste your shortcode before you exit the page to avoid having to build your display again.</p>
    <br />
    <p>These are the available options for the WP Links Page shortcode:</p>
    <ul>
    <li><b>'ids'</b> - You can enter any ID or comma separated list of IDs here to only display specific links. The ids are listed on the 'All Links' page in the last column of each link. The default for this field is blank. Ex: ids="1,2,3"</li>

	<li><b>'category'</b> - Only display links from these link categories. Enter a category slug, name or ID, or a comma separated list of them. Links in sub-categories are included. The default for this field is blank, which displays every link. Ex: category="tools,news"</li>

	<li><b>'display'</b> - This is used for each display type. The options are 'grid' or 'list'. The default for this field is 'grid'. Ex: display="grid"</li>

	<li><b>'cols'</b> - This is the number of columns your grid should have. You can enter any number into this field, but 2, 3, 4, 5, and 6 are recommended. The default for this field is '3'. Ex: cols="3"</li>

	<li><b>'orderby'</b> - This is used to sort the links differently. This accepts most common WP_Query orderby arguments ('title' sorts by Link Display, 'rand' is random, 'post__in' keeps the order of 'ids'). This field defaults to 'ID'. Ex: orderby="ID"</li>

    <li><b>'order'</b> - This is whether to sort ascending 'ASC' or descending 'DESC'. The default is 'DESC'. Ex: order="DESC"</li>

	<li><b>'img_size'</b> - This is what size of image to use in your display. The options vary from site to site, but the default, 'medium', is one of the standard wordpress sizes. For a full list of your image sizes available visit the 'Shortcode' page. Ex: img_size="medium"</li>

	<li><b>'img_style'</b> - This field will add css to the images. You can place any valid CSS here and it will be applied to your image. This is blank by default. Ex: img_style="box-shadow: 0 5px 10px 0 rgba(0,0,0,0.2),0 5px 15px 0 rgba(0,0,0,0.19);"</li>

	<li><b>'title_style'</b> - This field will add css to the titles. You can place any valid CSS here and it will be applied to your title. This is blank by default. Ex: title_style="color: #ccc;"</li>

	<li><b>'desc'</b> - This lets you choose which description to use in your display. Your options are either 'content' which is the Description, or 'meta' which is the Meta Description. You can also use 'none' or simply leave this field blank to display no description. This defaults to 'none'. Ex: desc="content"</li>

	<li><b>'desc_style'</b> - This field will add css to the descriptions. You can place any valid CSS here and it will be applied to your description. This is blank by default. Ex: desc_style="font-style: italic;"</li>
	<li><b>'description_link'</b> - Whether the description is part of the link. This is 'yes' by default. Ex: description_link="no"</li>
    </ul>
	<br/>
		<p style="font-weight:bold">Copy and paste your shortcode in a post or page to display your links before you exit the page to avoid having to build your display again.</p>
	<br/>
	<p><img class="alignnone size-full wp-image-110" src="<?php echo esc_url(plugins_url( "images/Page-Post-Gut.jpg", WPLF_PLUGIN_FILE )); ?>" alt="page post" /></p>
	</div></div><div class="fusion-one-half fusion-layout-column fusion-column-last fusion-spacing-yes" style="margin-top:0px;margin-bottom:20px;"><div class="fusion-column-wrapper"><p><img class="alignnone size-full wp-image-110" src="<?php echo esc_url(plugins_url( "images/Shortcodes.jpg", WPLF_PLUGIN_FILE )); ?>" alt="settings page" /></p>
	</div></div><div class="fusion-clearfix"></div><div class="fusion-sep-clear"></div><div class="fusion-separator fusion-full-width-sep sep-single" style="border-color:#e0dede;border-top-width:1px;margin-left: auto;margin-right: auto;margin-bottom:30px;"></div>
	<div class="fusion-one-half fusion-layout-column fusion-spacing-yes" style="margin-top:0px;margin-bottom:20px;"><div class="fusion-column-wrapper"><h3><strong>Settings</strong></h3>
	<p >On the 'Settings' page you have various options for your Links.</p>

    <p>The Screenshot size option allows you to choose which size of screenshot to retrieve. This is actually a choice between two different screenshot API’s to use. The 500px Width uses a Google API and has better quality screenshots. However, the images are smaller and it usually requires an API key to work properly. The 1200px Width uses a WordPress API that does not require an API key, but sometimes doesn’t fetch screenshots properly for every website.</p>
	<p>Input field for a Google PageSpeed Insights API Key. If you are having trouble updating we suggest using this feature. This API Key is only for use with the 500px width images.</p>
    <p>The screenshot refresh rate is how often to generate new screenshots. The options are: Never, Daily, Weekly, Every two Weeks, Monthly.</p>
	<p>NOTE: If you have 100's of links or limited server resources consider using a monthly refresh rate or not refreshing automatically. </p>
	</div></div><div class="fusion-one-half fusion-layout-column fusion-column-last fusion-spacing-yes" style="margin-top:0px;margin-bottom:20px;"><div class="fusion-column-wrapper"><p><img class="alignnone wp-image-184 size-full" src="<?php echo esc_url(plugins_url( "images/Settings-1200.jpg", WPLF_PLUGIN_FILE )); ?>" alt="Shortcode Example" /></p><p><img class="alignnone wp-image-184 size-full" src="<?php echo esc_url(plugins_url( "images/Settings-500.jpg", WPLF_PLUGIN_FILE )); ?>" alt="Shortcode Example" /></p>

	</div></div><div class="fusion-clearfix"></div><div class="fusion-sep-clear"></div><div class="fusion-separator fusion-full-width-sep sep-single" style="border-color:#e0dede;border-top-width:1px;margin-left: auto;margin-right: auto;margin-bottom:30px;"></div>

	<div class="fusion-one-half fusion-layout-column fusion-spacing-yes" style="margin-top:0px;margin-bottom:20px;"><div class="fusion-column-wrapper"><h1><strong>WP Links Page Pro Features</strong></h1>
	<strong>Multiple Displays to Choose From</strong>
    <p>We have included several different displays including Grid, List, Compact List and Carousel. When combined with the ability to add title and description this makes a variety of displays to choose from.</p>
    <strong>Display Your Links by Categories and Tags</strong>
    <p>You can now display your links by category or tag which provides a helpful way to group related links together, and quickly show your viewers exactly what they are looking for.</p>
	<strong>Pagination</strong>
	<p>Pager – This selects the type of pager to use for your links if you have too many to show on one page. This option uses standard page numbers as in WordPress. </p>
	<p>View More - This will add a View More button at the end of your links which will load more links. The text in the view more button is also customizable.</p>
	<p>Infinite - This will automatically load more links as soon as the visitor scrolls to the bottom of the page. </p>
	<strong>Metadata</strong>
	<p>Besides the main function of retrieving and updating screenshots, we have included the ability to retrieve favicons and meta information from websites which adds to your display choices.  Favicon, meta title and meta description can be used instead of the default screenshot, title and description.</p>
	<strong>Admin Sort/Edit </strong>
	<p>You can change the sort with filters at the top of this page, and even search for a particlular link that you need to edit. With the quick edit you can change the link url, link display, description, categories, order, tags, and status or each link easily.</p>
	<strong>Import Links </strong>
	<p>The Import Links feature allows you to import links from any comma separated list of urls. Simply paste your list of links into the ‘Links’ textarea, add a category if you want, and then press ‘Import’ at the bottom of the page. A progress bar will display, and when finished import it will notify you of any errors or if all links were imported successfully</p>
	<br><br>
	<h1>For More Information and Demo</h1><h3><a href="http://www.wplinkspage.com/" target="_blank">  Please Visit us at wplinkspage.com</a></h3>
	</div></div><div class="fusion-one-half fusion-layout-column fusion-column-last fusion-spacing-yes" style="margin-top:0px;margin-bottom:20px;"><div class="fusion-column-wrapper"><p><img class="alignnone wp-image-184 size-full" src="<?php echo esc_url(plugins_url( "images/WP-Links-Page-Pro.jpg", WPLF_PLUGIN_FILE )); ?>" alt="WP Links Page Pro" /></p>
	</div></div><div class="fusion-clearfix"></div><div class="fusion-sep-clear"></div><div class="fusion-separator fusion-full-width-sep sep-single" style="border-color:#e0dede;border-top-width:1px;margin-left: auto;margin-right: auto;margin-bottom:30px;"></div>


	<a href="http://www.wplinkspage.com/" target="_blank">To Upgrade to WP Links Page Pro, or for further assistance please visit us at wplinkspage.com</a>
	</div>
	<?php
}
