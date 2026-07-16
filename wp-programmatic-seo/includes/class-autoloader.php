<?php
/**
 * PSR-4 style autoloader for the plugin.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO;

/**
 * Class Autoloader
 */
class Autoloader {

	/**
	 * Register the autoloader.
	 */
	public static function register(): void {
		spl_autoload_register( array( self::class, 'autoload' ) );
	}

	/**
	 * Autoload classes.
	 *
	 * @param string $class Fully qualified class name.
	 */
	public static function autoload( string $class ): void {
		$prefix = 'WP_Programmatic_SEO\\';

		if ( strncmp( $prefix, $class, strlen( $prefix ) ) !== 0 ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );
		$relative = str_replace( '\\', '/', $relative );
		$relative = strtolower( str_replace( '_', '-', $relative ) );

		$parts = explode( '/', $relative );
		$class_file = 'class-' . array_pop( $parts ) . '.php';

		if ( ! empty( $parts ) ) {
			$path = WP_PSEO_PLUGIN_DIR . 'includes/' . implode( '/', $parts ) . '/' . $class_file;
		} else {
			$path = WP_PSEO_PLUGIN_DIR . 'includes/' . $class_file;
		}

		if ( file_exists( $path ) ) {
			require_once $path;
		}
	}
}
