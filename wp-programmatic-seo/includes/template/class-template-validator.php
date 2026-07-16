<?php
/**
 * Template syntax validation before save/publish.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Template;

/**
 * Class Template_Validator
 */
class Template_Validator {

	/**
	 * Validate template syntax.
	 *
	 * @param string $template Template string.
	 * @return array{valid: bool, errors: array<int, string>}
	 */
	public function validate( string $template ): array {
		$errors = array();

		$block_pairs = array(
			'if'     => array( 'open' => '/\{\{#if\s+/', 'close' => '/\{\{\/if\}\}/' ),
			'each'   => array( 'open' => '/\{\{#each\s+/', 'close' => '/\{\{\/each\}\}/' ),
			'unless' => array( 'open' => '/\{\{#unless\s+/', 'close' => '/\{\{\/unless\}\}/' ),
		);

		foreach ( $block_pairs as $name => $patterns ) {
			$opens  = preg_match_all( $patterns['open'], $template );
			$closes = preg_match_all( $patterns['close'], $template );

			if ( $opens !== $closes ) {
				$errors[] = sprintf(
					/* translators: %s: block type name */
					__( 'Mismatched %s block tags.', 'wp-programmatic-seo' ),
					$name
				);
			}
		}

		// Detect nested {{else}} outside conditionals.
		if ( preg_match( '/\{\{else\}\}/', $template ) ) {
			$without_if = preg_replace( '/\{\{#if\s+[^}]+\}\}.*?\{\{\/if\}\}/s', '', $template );
			if ( $without_if && preg_match( '/\{\{else\}\}/', $without_if ) ) {
				$errors[] = __( '{{else}} found outside of an {{#if}} block.', 'wp-programmatic-seo' );
			}
		}

		return array(
			'valid'  => empty( $errors ),
			'errors' => $errors,
		);
	}

	/**
	 * Extract all token field names referenced in a template.
	 *
	 * @param string $template Template string.
	 * @return array<int, string>
	 */
	public function extract_fields( string $template ): array {
		$fields = array();

		preg_match_all( '/\{\{(?:#if|#unless|#each)\s+([a-zA-Z0-9_.]+)/', $template, $block_matches );
		preg_match_all( '/\{\{([a-zA-Z0-9_.]+)(?:\|[^}]*)?\}\}/', $template, $token_matches );

		foreach ( array_merge( $block_matches[1] ?? array(), $token_matches[1] ?? array() ) as $field ) {
			$field = strtolower( trim( $field ) );
			if ( ! in_array( $field, array( 'else', 'this' ), true ) ) {
				$fields[ $field ] = $field;
			}
		}

		return array_values( $fields );
	}
}
