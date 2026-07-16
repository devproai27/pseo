<?php
/**
 * Plugin activation handler.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO;

use WP_Programmatic_SEO\Database\Schema;
use WP_Programmatic_SEO\Post_Types\PSEO_Page;
use WP_Programmatic_SEO\Queue\Generation_Queue;

/**
 * Class Activator
 */
class Activator {

	/**
	 * Run on plugin activation.
	 */
	public static function activate(): void {
		Schema::create_tables();
		update_option( 'wp_pseo_db_version', WP_PSEO_DB_VERSION );

		PSEO_Page::register();
		flush_rewrite_rules();

		Generation_Queue::schedule_recurring();
	}
}
