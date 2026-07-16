<?php
/**
 * Custom post type for programmatic SEO pages.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Post_Types;

/**
 * Class PSEO_Page
 */
class PSEO_Page {

	public const POST_TYPE = 'pseo_page';

	/**
	 * Register the custom post type.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'register_post_type' ) );
	}

	/**
	 * Register pseo_page CPT.
	 */
	public static function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'pSEO Pages', 'wp-programmatic-seo' ),
					'singular_name' => __( 'pSEO Page', 'wp-programmatic-seo' ),
				),
				'public'              => true,
				'publicly_queryable'  => true,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_rest'        => true,
				'rewrite'             => array( 'slug' => 'p' ),
				'has_archive'         => false,
				'hierarchical'        => true,
				'supports'            => array( 'title', 'editor', 'thumbnail', 'custom-fields', 'page-attributes' ),
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
			)
		);
	}

	/**
	 * Create or update a pSEO page post from generated content.
	 *
	 * @param array<string, mixed> $args Post arguments.
	 * @return int Post ID.
	 */
	public static function upsert_post( array $args ): int {
		$post_data = array(
			'post_type'    => self::POST_TYPE,
			'post_title'   => sanitize_text_field( (string) $args['title'] ),
			'post_content' => wp_kses_post( (string) $args['content'] ),
			'post_name'    => sanitize_title( (string) $args['slug'] ),
			'post_status'  => sanitize_key( (string) ( $args['status'] ?? 'draft' ) ),
			'post_parent'  => (int) ( $args['parent_id'] ?? 0 ),
		);

		if ( ! empty( $args['post_id'] ) ) {
			$post_data['ID'] = (int) $args['post_id'];
			$post_id         = wp_update_post( $post_data, true );
		} else {
			$post_id = wp_insert_post( $post_data, true );
		}

		if ( is_wp_error( $post_id ) ) {
			return 0;
		}

		return (int) $post_id;
	}
}
