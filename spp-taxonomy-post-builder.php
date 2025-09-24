<?php
/**
 * Plugin Name:       SPP Taxonomy & Post Builder 
 * Plugin URI:        https://webbuggs.com/plugins/spp-taxonomy-post-builder
 * Description:       Easily create custom post types and taxonomies with a clean admin interface. Manage your content structure effortlessly and improve workflow without writing any code.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Webbuggs
 * Author URI:        https://webbuggs.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
  * Text Domain:      spp-taxonomy-post-builder
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'SPP_PLUGIN_PATH' ) ) {
	define( 'SPP_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'SPP_PLUGIN_URL' ) ) {
	define( 'SPP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

/* Includes */
require_once SPP_PLUGIN_PATH . 'includes/class-spp_plugin.php';
require_once SPP_PLUGIN_PATH . 'includes/class-spp_admin.php';
require_once SPP_PLUGIN_PATH . 'includes/class-spp_cpt.php';
require_once SPP_PLUGIN_PATH . 'includes/class-spp_taxonomy.php';
require_once SPP_PLUGIN_PATH . 'includes/helpers.php';

/* Boot plugin */
add_action( 'plugins_loaded', [ 'SPP_Plugin', 'get_instance' ] );

/* Activation / Deactivation */
register_activation_hook( __FILE__, function() {
	if ( false === get_option( SPP_Plugin::OPTION_KEY ) ) {
		add_option( SPP_Plugin::OPTION_KEY, [] );
	}
} );
register_deactivation_hook( __FILE__, function() {
	// keep data intact
} );
