<?php
/**
 * Main plugin orchestrator.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO;

use WP_Programmatic_SEO\Admin\Admin;
use WP_Programmatic_SEO\Api\REST_Controller;
use WP_Programmatic_SEO\Blocks\Dynamic_Block;
use WP_Programmatic_SEO\Database\Schema;
use WP_Programmatic_SEO\Post_Types\PSEO_Page;
use WP_Programmatic_SEO\Queue\Generation_Queue;
use WP_Programmatic_SEO\SEO\Schema_Generator;
use WP_Programmatic_SEO\SEO\Meta_Manager;
use WP_Programmatic_SEO\SEO\Sitemap_Generator;

/**
 * Class Plugin
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Get singleton instance.
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize hooks.
	 */
	public function run(): void {
		$this->maybe_upgrade_db();

		PSEO_Page::register();
		Generation_Queue::register_hooks();

		if ( is_admin() ) {
			( new Admin() )->register();
		}

		( new REST_Controller() )->register();
		( new Dynamic_Block() )->register();
		( new Meta_Manager() )->register();
		( new Schema_Generator() )->register();
		( new Sitemap_Generator() )->register();

		load_plugin_textdomain( 'wp-programmatic-seo', false, dirname( plugin_basename( WP_PSEO_PLUGIN_FILE ) ) . '/languages' );
	}

	/**
	 * Run database migrations when version changes.
	 */
	private function maybe_upgrade_db(): void {
		$installed = get_option( 'wp_pseo_db_version', '' );
		if ( $installed !== WP_PSEO_DB_VERSION ) {
			Schema::create_tables();
			update_option( 'wp_pseo_db_version', WP_PSEO_DB_VERSION );
		}
	}
}
