<?php
/**
 * Plugin deactivation handler.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO;

use WP_Programmatic_SEO\Queue\Generation_Queue;

/**
 * Class Deactivator
 */
class Deactivator {

	/**
	 * Run on plugin deactivation.
	 */
	public static function deactivate(): void {
		Generation_Queue::unschedule_recurring();
		flush_rewrite_rules();
	}
}
