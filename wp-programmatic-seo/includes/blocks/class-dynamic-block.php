<?php
/**
 * Gutenberg dynamic block for live template preview.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Blocks;

/**
 * Class Dynamic_Block
 */
class Dynamic_Block {

	/**
	 * Register block.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Register the pSEO Dynamic Block.
	 */
	public function register_block(): void {
		register_block_type(
			WP_PSEO_PLUGIN_DIR . 'assets/blocks/dynamic-block',
			array(
				'render_callback' => array( $this, 'render' ),
			)
		);
	}

	/**
	 * Server-side render callback.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	public function render( array $attributes ): string {
		$template = $attributes['template'] ?? '';
		$context  = $attributes['previewData'] ?? array();

		if ( empty( $template ) ) {
			return '<p class="wp-pseo-block-placeholder">' . esc_html__( 'Configure template tokens in the block sidebar.', 'wp-programmatic-seo' ) . '</p>';
		}

		$engine  = new \WP_Programmatic_SEO\Template\Template_Engine();
		$content = $engine->render( $template, $context );

		return '<div class="wp-pseo-dynamic-block">' . wp_kses_post( $content ) . '</div>';
	}
}
