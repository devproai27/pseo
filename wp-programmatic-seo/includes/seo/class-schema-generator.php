<?php
/**
 * Schema.org JSON-LD generator.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\SEO;

use WP_Programmatic_SEO\Database\Row_Repository;
use WP_Programmatic_SEO\Template\Template_Engine;

/**
 * Class Schema_Generator
 */
class Schema_Generator {

	/**
	 * Register hooks.
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'output_schema' ), 10 );
	}

	/**
	 * Output JSON-LD schema for pSEO pages.
	 */
	public function output_schema(): void {
		if ( ! is_singular( 'pseo_page' ) ) {
			return;
		}

		$schema = $this->build_schema( get_the_ID() );
		if ( empty( $schema ) ) {
			return;
		}

		printf(
			'<script type="application/ld+json">%s</script>' . "\n",
			wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE )
		);
	}

	/**
	 * Build schema array for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	public function build_schema( int $post_id ): array {
		$repo = new Row_Repository();
		$row  = $repo->find_by_post_id( $post_id );

		if ( ! $row ) {
			return array();
		}

		global $wpdb;
		$template = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}pseo_templates WHERE id = %d", $row['template_id'] ),
			ARRAY_A
		);

		if ( ! $template ) {
			return array();
		}

		$field_data = is_array( $row['field_data'] )
			? $row['field_data']
			: json_decode( $row['field_data'], true );

		$mapping = json_decode( $template['schema_mapping'] ?: '{}', true ) ?: array();
		$engine  = new Template_Engine();
		$type    = $template['schema_type'] ?? 'Article';

		$schema = array(
			'@context' => 'https://schema.org',
			'@type'    => $type,
		);

		foreach ( $mapping as $schema_field => $token ) {
			$schema[ $schema_field ] = $engine->render( '{{' . $token . '}}', $field_data );
		}

		$schema['url'] = get_permalink( $post_id );

		if ( in_array( $type, array( 'FAQPage', 'faq' ), true ) ) {
			$schema = $this->build_faq_schema( $field_data, $engine );
		}

		return $schema;
	}

	/**
	 * @param array<string, mixed> $field_data Field data.
	 * @param Template_Engine      $engine     Engine.
	 * @return array<string, mixed>
	 */
	private function build_faq_schema( array $field_data, Template_Engine $engine ): array {
		$faqs = $field_data['faqs'] ?? array();
		$items = array();

		if ( is_array( $faqs ) ) {
			foreach ( $faqs as $faq ) {
				if ( ! is_array( $faq ) ) {
					continue;
				}
				$items[] = array(
					'@type'          => 'Question',
					'name'           => $faq['question'] ?? '',
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => $faq['answer'] ?? '',
					),
				);
			}
		}

		return array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $items,
		);
	}
}
