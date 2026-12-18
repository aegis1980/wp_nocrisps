<?php
/**
 * Plugin Name:       WP Links Page
 * Plugin URI:        http://www.wplinkspage.com/
 * Description:       This plugin provides an easy way to add links to your site.
 * Version:           5.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Robert Macchi
 * License:           GPLv2 or later
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-links-page
 * Domain Path:       /languages/
 * Update URI:        https://github.com/aegis1980/wp_nocrisps
 * GitHub Plugin URI: https://github.com/aegis1980/wp_nocrisps
 * Primary Branch:    main
 *
 * This copy has local changes on top of the upstream 5.0 release and is
 * updated from GitHub with the Git Updater plugin, not from WordPress.org
 * (the Update URI header keeps WordPress.org from offering upstream updates,
 * which would overwrite the changes). Git Updater installs it in a folder
 * named after the repository: wp_nocrisps. To release an update, raise the
 * Version header above (and WPLF_VERSION below) and push to main.
 *
 * @package WP Links Page
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPLF_VERSION', '5.1.0' );
define( 'WPLF_PLUGIN_FILE', __FILE__ );
define( 'WPLF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

if ( ! defined( 'WPLP_VERSION' ) ) {
	define( 'WPLP_VERSION', WPLF_VERSION );
}

if ( ! function_exists( 'is_plugin_active' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

/**
 * The free and Pro versions cannot run side by side.
 *
 * @return bool
 */
function wplpf_is_requirements_met() {
	if ( is_plugin_active( 'wp-links-page-pro/wp-links-page-pro.php' ) && 'true' !== get_option( 'wplp_free_passes_req' ) ) {
		return false;
	}
	return true;
}

/**
 * Deactivates this plugin when the Pro version is active.
 */
function wplpf_disable_plugin() {
	if ( current_user_can( 'activate_plugins' ) && is_plugin_active( plugin_basename( __FILE__ ) ) ) {
		if ( isset( $_GET['activate'] ) ) {
			check_admin_referer( 'activate-plugin_' . plugin_basename( __FILE__ ) );
		}
		deactivate_plugins( plugin_basename( __FILE__ ) );
	}
}

/**
 * Explains why the plugin was deactivated.
 */
function wplpf_show_notice() {
	echo '<div class="notice notice-error"><p>' . esc_html__( 'WP Links Page shouldn\'t be activated while WP Links Page Pro is active. Use WP Links Page Pro instead.', 'wp-links-page' ) . '</p></div>';
}

if ( ! wplpf_is_requirements_met() ) {
	add_action( 'admin_init', 'wplpf_disable_plugin' );
	add_action( 'admin_notices', 'wplpf_show_notice' );
	return;
}

// Loaded only past the check above, so nothing here can collide with the Pro plugin.
require_once WPLF_PLUGIN_DIR . 'includes/core.php';
require_once WPLF_PLUGIN_DIR . 'includes/screenshots.php';
require_once WPLF_PLUGIN_DIR . 'includes/shortcode.php';
require_once WPLF_PLUGIN_DIR . 'includes/block.php';

if ( is_admin() ) {
	require_once WPLF_PLUGIN_DIR . 'includes/admin.php';
	require_once WPLF_PLUGIN_DIR . 'includes/admin-pages.php';
}

register_activation_hook( __FILE__, 'wp_links_page_free_setup_schedule' );
register_deactivation_hook( __FILE__, 'wp_links_page_free_deactivation' );
