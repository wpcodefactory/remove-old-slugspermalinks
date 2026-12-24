<?php
/**
 * Plugin Name: Slugs Manager: Delete Old Permalinks from WordPress Database
 * Plugin URI: https://wpfactory.com/item/slugs-manager-wordpress-plugin/
 * Description: Plugin helps you manage slugs (permalinks) in WordPress, for example, remove old slugs from database.
 * Version: 2.10.0
 * Author: WPFactory
 * Author URI: https://wpfactory.com
 * Requires at least: 3.9
 * Requires PHP: 7.4
 * Text Domain: remove-old-slugspermalinks
 * Domain Path: /langs
 * License: GNU General Public License v3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package WPFactory\Slugs_Manager
 */

defined( 'ABSPATH' ) || exit;

if ( 'remove-old-slugs.php' === basename( __FILE__ ) ) {
	if ( ! function_exists( 'alg_slugs_manager_is_pro_activated' ) ) {
		/**
		 * Check if Pro plugin version is activated.
		 *
		 * @version 2.9.0
		 * @since   2.6.0
		 */
		function alg_slugs_manager_is_pro_activated() {
			$plugin = 'remove-old-slugs-pro/remove-old-slugs-pro.php';
			return (
				in_array( $plugin, (array) get_option( 'active_plugins', array() ), true ) ||
				(
					is_multisite() &&
					array_key_exists( $plugin, (array) get_site_option( 'active_sitewide_plugins', array() ) )
				)
			);
		}
	}

	if ( alg_slugs_manager_is_pro_activated() ) {
		return;
	}
}

/**
 * Plugin version.
 */
defined( 'ALG_SLUGS_MANAGER_VERSION' ) || define( 'ALG_SLUGS_MANAGER_VERSION', '2.10.0' );

/**
 * Plugin file.
 */
defined( 'ALG_SLUGS_MANAGER_FILE' ) || define( 'ALG_SLUGS_MANAGER_FILE', __FILE__ );

/**
 * Include main class.
 */
require_once plugin_dir_path( __FILE__ ) . 'includes/class-alg-slugs-manager.php';

if ( ! function_exists( 'alg_slugs_manager' ) ) {
	/**
	 * Returns the main instance of Alg_Slugs_Manager to prevent the need to use globals.
	 *
	 * @version 2.4.0
	 * @since   2.4.0
	 */
	function alg_slugs_manager() {
		return Alg_Slugs_Manager::instance();
	}
}

if ( 'remove-old-slugs-pro.php' === basename( __FILE__ ) ) {
	if ( ! function_exists( 'alg_slugs_manager_pro_activated' ) ) {
		/**
		 * Remember that Pro was just activated, so the saved clean up schedule is started again on the next page load.
		 *
		 * `plugins_loaded` has already run when a plugin is being activated, so the plugin itself is not loaded here.
		 *
		 * @version 2.10.0
		 * @since   2.10.0
		 */
		function alg_slugs_manager_pro_activated() {
			update_option( 'alg_slugs_manager_pro_activated', 'yes' );
		}
	}
	register_activation_hook( __FILE__, 'alg_slugs_manager_pro_activated' );
}

/**
 * Initialize the plugin.
 */
add_action( 'plugins_loaded', 'alg_slugs_manager' );
