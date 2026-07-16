<?php
/**
 * Plugin Name:       Programmatic SEO
 * Plugin URI:        https://github.com/example/wp-programmatic-seo
 * Description:       Generate thousands of high-quality, unique, search-optimized pages from structured data sources.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Programmatic SEO Team
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-programmatic-seo
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WP_PSEO_VERSION', '1.0.0' );
define( 'WP_PSEO_PLUGIN_FILE', __FILE__ );
define( 'WP_PSEO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_PSEO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WP_PSEO_DB_VERSION', '1.0.0' );

require_once WP_PSEO_PLUGIN_DIR . 'includes/class-autoloader.php';

WP_Programmatic_SEO\Autoloader::register();

register_activation_hook( __FILE__, array( 'WP_Programmatic_SEO\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WP_Programmatic_SEO\Deactivator', 'deactivate' ) );

/**
 * Bootstrap the plugin.
 */
function wp_pseo_init(): void {
	$plugin = WP_Programmatic_SEO\Plugin::instance();
	$plugin->run();
}
add_action( 'plugins_loaded', 'wp_pseo_init' );
