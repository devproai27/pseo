<?php
/**
 * Detect and defer to Yoast SEO / Rank Math when active.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\SEO;

/**
 * Class SEO_Plugin_Integration
 */
class SEO_Plugin_Integration {

	/**
	 * Whether pSEO should defer meta output to another SEO plugin.
	 */
	public static function should_defer(): bool {
		return self::is_yoast_active() || self::is_rankmath_active();
	}

	/**
	 * Check if Yoast SEO is active.
	 */
	public static function is_yoast_active(): bool {
		return defined( 'WPSEO_VERSION' );
	}

	/**
	 * Check if Rank Math is active.
	 */
	public static function is_rankmath_active(): bool {
		return defined( 'RANK_MATH_VERSION' );
	}

	/**
	 * Get active SEO plugin name.
	 */
	public static function get_active_plugin(): string {
		if ( self::is_yoast_active() ) {
			return 'yoast';
		}
		if ( self::is_rankmath_active() ) {
			return 'rankmath';
		}
		return 'none';
	}
}
