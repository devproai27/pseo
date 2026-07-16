<?php
/**
 * Token-based template engine with conditionals, loops, and fallbacks.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Template;

/**
 * Class Template_Engine
 *
 * Syntax reference: docs/template-syntax.md
 */
class Template_Engine {

	/**
	 * Render a template string with the given context data.
	 *
	 * @param string               $template Template string.
	 * @param array<string, mixed> $context  Data context (flat or nested).
	 * @param array<string, mixed> $options  Render options.
	 * @return string Rendered output.
	 */
	public function render( string $template, array $context, array $options = array() ): string {
		$context = $this->normalize_context( $context );
		$output  = $template;

		// Process in order: loops, conditionals, then simple tokens.
		$output = $this->process_loops( $output, $context );
		$output = $this->process_conditionals( $output, $context );
		$output = $this->process_tokens( $output, $context );

		if ( ! empty( $options['strip_unresolved'] ) ) {
			$output = $this->strip_unresolved_tokens( $output );
		}

		return $output;
	}

	/**
	 * Render and return metadata about the output.
	 *
	 * @param string               $template Template string.
	 * @param array<string, mixed> $context  Data context.
	 * @return array{content: string, tokens_used: int, unresolved: array<int, string>}
	 */
	public function render_with_meta( string $template, array $context ): array {
		$context  = $this->normalize_context( $context );
		$original = $template;

		$content = $this->render( $template, $context );

		preg_match_all( '/\{\{[^}]+\}\}/', $original, $all_tokens );
		preg_match_all( '/\{\{[^}]+\}\}/', $content, $remaining );

		return array(
			'content'      => $content,
			'tokens_used'  => count( $all_tokens[0] ?? array() ),
			'unresolved'   => array_values( array_unique( $remaining[0] ?? array() ) ),
		);
	}

	/**
	 * Count words in rendered content (strips HTML).
	 *
	 * @param string $content HTML or text content.
	 */
	public function word_count( string $content ): int {
		$text = wp_strip_all_tags( $content );
		$text = preg_replace( '/\s+/', ' ', trim( $text ) ) ?? '';
		if ( '' === $text ) {
			return 0;
		}
		return count( preg_split( '/\s+/', $text ) ?: array() );
	}

	/**
	 * Count unique dynamic blocks used in rendered output vs a baseline.
	 *
	 * @param string               $template Template with tokens.
	 * @param array<string, mixed> $context  Row data.
	 */
	public function count_unique_blocks( string $template, array $context ): int {
		$token_pattern = '/\{\{(?:#|\/)?(?:if|each|unless)\s+)?([a-zA-Z0-9_.|:"\'\-\s]+)?\}\}/';
		preg_match_all( $token_pattern, $template, $matches );

		$unique_keys = array();
		foreach ( $matches[1] ?? array() as $key ) {
			$key = trim( (string) $key );
			if ( '' === $key || str_starts_with( $key, '#' ) ) {
				continue;
			}
			$field = explode( '|', $key )[0];
			if ( $this->resolve_value( $context, trim( $field ) ) !== null ) {
				$unique_keys[ $field ] = true;
			}
		}

		return count( $unique_keys );
	}

	/**
	 * Normalize context keys to lowercase for case-insensitive access.
	 *
	 * @param array<string, mixed> $context Input context.
	 * @return array<string, mixed>
	 */
	private function normalize_context( array $context ): array {
		$normalized = array();
		foreach ( $context as $key => $value ) {
			$normalized_key = is_string( $key ) ? strtolower( $key ) : $key;
			if ( is_array( $value ) && $this->is_assoc( $value ) ) {
				$normalized[ $normalized_key ] = $this->normalize_context( $value );
			} else {
				$normalized[ $normalized_key ] = $value;
			}
		}
		return $normalized;
	}

	/**
	 * Process {{#each items}}...{{/each}} blocks.
	 */
	private function process_loops( string $template, array $context ): string {
		$pattern = '/\{\{#each\s+([a-zA-Z0-9_.]+)\s*\}\}(.*?)\{\{\/each\}\}/s';

		while ( preg_match( $pattern, $template, $matches ) ) {
			$list_key = strtolower( $matches[1] );
			$block    = $matches[2];
			$items    = $this->resolve_value( $context, $list_key );

			$rendered = '';
			if ( is_array( $items ) && ! empty( $items ) ) {
				foreach ( $items as $index => $item ) {
					$loop_context = $context;
					$loop_context['@index'] = $index;
					$loop_context['@first'] = 0 === $index;
					$loop_context['@last']  = $index === count( $items ) - 1;

					if ( is_array( $item ) ) {
						$loop_context = array_merge( $loop_context, $this->normalize_context( $item ) );
					} else {
						$loop_context['this'] = $item;
					}

					$iteration = $this->process_loops( $block, $loop_context );
					$iteration = $this->process_conditionals( $iteration, $loop_context );
					$iteration = $this->process_tokens( $iteration, $loop_context );
					$rendered .= $iteration;
				}
			}

			$template = str_replace( $matches[0], $rendered, $template );
		}

		return $template;
	}

	/**
	 * Process {{#if field}}...{{/if}} and {{#unless field}}...{{/unless}} blocks.
	 */
	private function process_conditionals( string $template, array $context ): string {
		$patterns = array(
			'if'     => '/\{\{#if\s+([^}]+)\}\}(.*?)\{\{\/if\}\}/s',
			'unless' => '/\{\{#unless\s+([^}]+)\}\}(.*?)\{\{\/unless\}\}/s',
		);

		foreach ( $patterns as $type => $pattern ) {
			while ( preg_match( $pattern, $template, $matches ) ) {
				$condition = trim( $matches[1] );
				$block     = $matches[2];
				$truthy    = $this->evaluate_condition( $condition, $context );

				if ( 'unless' === $type ) {
					$truthy = ! $truthy;
				}

				// Handle {{else}} within conditional blocks.
				$parts    = preg_split( '/\{\{else\}\}/', $block, 2 );
				$if_part  = $parts[0] ?? '';
				$else_part = $parts[1] ?? '';

				$replacement = $truthy ? $if_part : $else_part;
				$template    = str_replace( $matches[0], $replacement, $template );
			}
		}

		return $template;
	}

	/**
	 * Process simple {{token}} replacements with filters/fallbacks.
	 */
	private function process_tokens( string $template, array $context ): string {
		return preg_replace_callback(
			'/\{\{([^#\/][^}]*)\}\}/',
			function ( array $matches ) use ( $context ): string {
				$expression = trim( $matches[1] );

				// Skip block helpers that weren't processed.
				if ( preg_match( '/^(if|each|unless)\s/', $expression ) ) {
					return $matches[0];
				}

				return $this->resolve_token( $expression, $context );
			},
			$template
		) ?? $template;
	}

	/**
	 * Resolve a single token expression with optional filters.
	 *
	 * Supports:
	 *   {{city}}
	 *   {{city|default:"N/A"}}
	 *   {{price|currency}}
	 *   {{name|upper}}
	 *   {{description|truncate:160}}
	 */
	private function resolve_token( string $expression, array $context ): string {
		$parts = array_map( 'trim', explode( '|', $expression ) );
		$field = array_shift( $parts );

		if ( null === $field || '' === $field ) {
			return '';
		}

		$value = $this->resolve_value( $context, strtolower( $field ) );

		foreach ( $parts as $filter ) {
			$value = $this->apply_filter( $filter, $value );
		}

		if ( null === $value || '' === $value ) {
			return '';
		}

		if ( is_bool( $value ) ) {
			return $value ? 'true' : 'false';
		}

		if ( is_array( $value ) ) {
			return wp_json_encode( $value ) ?: '';
		}

		return (string) $value;
	}

	/**
	 * Resolve a dot-notation field from context.
	 *
	 * @param array<string, mixed> $context Context.
	 * @param string               $field   Field path (e.g. "location.city").
	 * @return mixed
	 */
	private function resolve_value( array $context, string $field ) {
		$field = strtolower( $field );

		if ( array_key_exists( $field, $context ) ) {
			return $context[ $field ];
		}

		if ( str_contains( $field, '.' ) ) {
			$parts  = explode( '.', $field );
			$cursor = $context;
			foreach ( $parts as $part ) {
				if ( ! is_array( $cursor ) || ! array_key_exists( $part, $cursor ) ) {
					return null;
				}
				$cursor = $cursor[ $part ];
			}
			return $cursor;
		}

		return null;
	}

	/**
	 * Apply a filter to a value.
	 *
	 * @param string $filter Filter expression.
	 * @param mixed  $value  Input value.
	 * @return mixed
	 */
	private function apply_filter( string $filter, mixed $value ) {
		if ( preg_match( '/^default:(.+)$/', $filter, $m ) ) {
			$default = trim( $m[1], "\"'" );
			if ( null === $value || '' === $value ) {
				return $default;
			}
			return $value;
		}

		if ( preg_match( '/^truncate:(\d+)$/', $filter, $m ) ) {
			$max = (int) $m[1];
			$str = (string) ( $value ?? '' );
			if ( strlen( $str ) <= $max ) {
				return $str;
			}
			return substr( $str, 0, $max - 3 ) . '...';
		}

		switch ( $filter ) {
			case 'upper':
				return strtoupper( (string) ( $value ?? '' ) );
			case 'lower':
				return strtolower( (string) ( $value ?? '' ) );
			case 'title':
				return ucwords( strtolower( (string) ( $value ?? '' ) ) );
			case 'slug':
				return sanitize_title( (string) ( $value ?? '' ) );
			case 'currency':
				return is_numeric( $value ) ? '$' . number_format( (float) $value, 2 ) : (string) ( $value ?? '' );
			case 'number':
				return is_numeric( $value ) ? number_format( (float) $value ) : (string) ( $value ?? '' );
			case 'strip':
				return wp_strip_all_tags( (string) ( $value ?? '' ) );
			default:
				return $value;
		}
	}

	/**
	 * Evaluate a conditional expression.
	 *
	 * Supports:
	 *   field_name (truthy check)
	 *   field_name == "value"
	 *   field_name != "value"
	 *   field_name > 100
	 */
	private function evaluate_condition( string $condition, array $context ): bool {
		$condition = trim( $condition );

		if ( preg_match( '/^([a-zA-Z0-9_.]+)\s*(==|!=|>=|<=|>|<)\s*(.+)$/', $condition, $m ) ) {
			$left  = $this->resolve_value( $context, strtolower( $m[1] ) );
			$op    = $m[2];
			$right = trim( $m[3], "\"'" );

			if ( is_numeric( $right ) && is_numeric( $left ) ) {
				$left  = (float) $left;
				$right = (float) $right;
			}

			return match ( $op ) {
				'=='    => $left == $right,
				'!='    => $left != $right,
				'>'     => $left > $right,
				'<'     => $left < $right,
				'>='    => $left >= $right,
				'<='    => $left <= $right,
				default => false,
			};
		}

		$value = $this->resolve_value( $context, strtolower( $condition ) );
		return $this->is_truthy( $value );
	}

	/**
	 * @param mixed $value Value to check.
	 */
	private function is_truthy( mixed $value ): bool {
		if ( null === $value ) {
			return false;
		}
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_numeric( $value ) ) {
			return 0.0 !== (float) $value;
		}
		if ( is_array( $value ) ) {
			return ! empty( $value );
		}
		$str = trim( (string) $value );
		return '' !== $str && '0' !== $str && 'false' !== strtolower( $str );
	}

	/**
	 * Remove any remaining unresolved tokens.
	 */
	private function strip_unresolved_tokens( string $content ): string {
		return preg_replace( '/\{\{[^}]+\}\}/', '', $content ) ?? $content;
	}

	/**
	 * @param array<mixed> $array Array to check.
	 */
	private function is_assoc( array $array ): bool {
		if ( array() === $array ) {
			return false;
		}
		return array_keys( $array ) !== range( 0, count( $array ) - 1 );
	}
}
