<?php
/**
 * REST API controller for headless integrations.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Api;

use WP_Programmatic_SEO\Queue\Generation_Queue;
use WP_Programmatic_SEO\Template\Template_Engine;
use WP_Programmatic_SEO\Template\Template_Validator;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Class REST_Controller
 */
class REST_Controller {

	public const NAMESPACE = 'wp-pseo/v1';

	/**
	 * Register REST routes.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register all routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/templates',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_templates' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_template' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/templates/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_template' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/render-preview',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'render_preview' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/generate',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'start_generation' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/jobs/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_job' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/pages',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'create_page' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);
	}

	/**
	 * Permission check.
	 */
	public function check_permission(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Get all templates.
	 */
	public function get_templates(): WP_REST_Response {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$templates = $wpdb->get_results( "SELECT id, name, slug, status, version, template_type FROM {$wpdb->prefix}pseo_templates ORDER BY name ASC", ARRAY_A );
		return new WP_REST_Response( $templates ?: array() );
	}

	/**
	 * Get single template.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function get_template( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;
		$id = (int) $request['id'];
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$template = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}pseo_templates WHERE id = %d", $id ), ARRAY_A );
		return new WP_REST_Response( $template ?: array() );
	}

	/**
	 * Create a template.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function create_template( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$body = $request->get_json_params();
		$validator = new Template_Validator();
		$validation = $validator->validate( $body['body_template'] ?? '' );

		if ( ! $validation['valid'] ) {
			return new WP_REST_Response( array( 'errors' => $validation['errors'] ), 400 );
		}

		$wpdb->insert(
			$wpdb->prefix . 'pseo_templates',
			array(
				'name'                      => sanitize_text_field( $body['name'] ?? '' ),
				'slug'                      => sanitize_title( $body['slug'] ?? '' ),
				'title_template'            => wp_kses_post( $body['title_template'] ?? '' ),
				'meta_description_template' => wp_kses_post( $body['meta_description_template'] ?? '' ),
				'body_template'             => wp_kses_post( $body['body_template'] ?? '' ),
				'slug_template'             => sanitize_text_field( $body['slug_template'] ?? '' ),
				'schema_type'               => sanitize_key( $body['schema_type'] ?? 'Article' ),
				'schema_mapping'            => wp_json_encode( $body['schema_mapping'] ?? array() ),
				'settings'                  => wp_json_encode( $body['settings'] ?? array() ),
				'status'                    => 'draft',
			)
		);

		return new WP_REST_Response( array( 'id' => $wpdb->insert_id ), 201 );
	}

	/**
	 * Render template preview.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function render_preview( WP_REST_Request $request ): WP_REST_Response {
		$body    = $request->get_json_params();
		$engine  = new Template_Engine();
		$meta    = new \WP_Programmatic_SEO\SEO\Meta_Manager();

		$template = $body['template'] ?? '';
		$context  = $body['context'] ?? array();

		$rendered = $engine->render_with_meta( $template, $context );
		$title    = $engine->render( $body['title_template'] ?? $template, $context );

		return new WP_REST_Response( array(
			'content'           => $rendered['content'],
			'unresolved_tokens' => $rendered['unresolved'],
			'word_count'        => $engine->word_count( $rendered['content'] ),
			'title'             => $title,
			'title_pixel_width' => $meta->estimate_pixel_width( $title ),
			'title_truncated'   => $meta->truncate_to_pixels( $title, Meta_Manager::TITLE_MAX_PIXELS ),
		) );
	}

	/**
	 * Start bulk generation.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function start_generation( WP_REST_Request $request ): WP_REST_Response {
		$body  = $request->get_json_params();
		$queue = new Generation_Queue();

		$job_id = $queue->enqueue(
			(int) ( $body['template_id'] ?? 0 ),
			(int) ( $body['data_source_id'] ?? 0 ),
			array(
				'total_rows'    => (int) ( $body['total_rows'] ?? 0 ),
				'auto_publish'  => ! empty( $body['auto_publish'] ),
			)
		);

		return new WP_REST_Response( array( 'job_id' => $job_id ), 202 );
	}

	/**
	 * Get job status.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function get_job( WP_REST_Request $request ): WP_REST_Response {
		$queue = new Generation_Queue();
		$job   = $queue->get_job( (int) $request['id'] );
		return new WP_REST_Response( $job ?: array() );
	}

	/**
	 * Create a single page programmatically.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function create_page( WP_REST_Request $request ): WP_REST_Response {
		$body   = $request->get_json_params();
		$engine = new Template_Engine();

		$context = $body['data'] ?? array();
		$title   = $engine->render( $body['title_template'] ?? '{{title}}', $context );
		$content = $engine->render( $body['body_template'] ?? '', $context );

		$post_id = \WP_Programmatic_SEO\Post_Types\PSEO_Page::upsert_post( array(
			'title'   => $title,
			'content' => $content,
			'slug'    => sanitize_title( $body['slug'] ?? $title ),
			'status'  => $body['status'] ?? 'draft',
		) );

		return new WP_REST_Response( array(
			'post_id' => $post_id,
			'url'     => get_permalink( $post_id ),
		), 201 );
	}
}
