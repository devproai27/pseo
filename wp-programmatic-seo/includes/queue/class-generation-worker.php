<?php
/**
 * Processes generation job batches.
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Queue;

use WP_Programmatic_SEO\Connectors\Connector_Factory;
use WP_Programmatic_SEO\Database\Row_Repository;
use WP_Programmatic_SEO\Post_Types\PSEO_Page;
use WP_Programmatic_SEO\SEO\Duplicate_Detector;
use WP_Programmatic_SEO\SEO\Thin_Content_Detector;
use WP_Programmatic_SEO\Template\Template_Engine;

/**
 * Class Generation_Worker
 */
class Generation_Worker {

	/**
	 * Process one batch of rows for a generation job.
	 *
	 * @param int $job_id Job ID.
	 */
	public static function process_batch( int $job_id ): void {
		global $wpdb;

		$queue = new Generation_Queue();
		$job   = $queue->get_job( $job_id );

		if ( ! $job || in_array( $job['status'], array( 'completed', 'cancelled' ), true ) ) {
			return;
		}

		$template    = self::get_template( (int) $job['template_id'] );
		$data_source = self::get_data_source( (int) $job['data_source_id'] );

		if ( ! $template || ! $data_source ) {
			$queue->record_failure( $job_id, 'Template or data source not found.' );
			return;
		}

		$connector = Connector_Factory::create( $data_source );
		if ( ! $connector ) {
			$queue->record_failure( $job_id, 'Could not initialize data source connector.' );
			return;
		}

		$offset   = (int) $job['processed_rows'];
		$batch    = $connector->fetch_batch( $offset, Generation_Queue::BATCH_SIZE );
		$engine   = new Template_Engine();
		$thin     = new Thin_Content_Detector();
		$dupes    = new Duplicate_Detector();
		$rows_repo = new Row_Repository();

		if ( empty( $batch ) ) {
			$queue->complete_job( $job_id );
			return;
		}

		$jobs_table = $wpdb->prefix . 'pseo_generation_jobs';
		$processed  = 0;

		foreach ( $batch as $row_data ) {
			try {
				$result = self::generate_page( $template, $row_data, $engine, $thin, $dupes, $rows_repo, $job );
				if ( $result ) {
					++$processed;
				}
			} catch ( \Throwable $e ) {
				$queue->record_failure( $job_id, $e->getMessage() );
			}
		}

		$new_processed = $offset + $processed;
		$wpdb->update(
			$jobs_table,
			array( 'processed_rows' => $new_processed ),
			array( 'id' => $job_id ),
			array( '%d' ),
			array( '%d' )
		);

		$total = (int) $job['total_rows'];
		if ( $total > 0 && $new_processed >= $total ) {
			$queue->complete_job( $job_id );
		} else {
			Generation_Queue::dispatch_batch( $job_id );
		}
	}

	/**
	 * Generate a single page from a data row.
	 *
	 * @param array<string, mixed> $template  Template record.
	 * @param array<string, mixed> $row_data  Row field data.
	 * @param Template_Engine      $engine    Template engine.
	 * @param Thin_Content_Detector $thin     Thin content detector.
	 * @param Duplicate_Detector   $dupes     Duplicate detector.
	 * @param Row_Repository       $rows_repo Row repository.
	 * @param array<string, mixed> $job       Job record.
	 * @return bool Success.
	 */
	private static function generate_page(
		array $template,
		array $row_data,
		Template_Engine $engine,
		Thin_Content_Detector $thin,
		Duplicate_Detector $dupes,
		Row_Repository $rows_repo,
		array $job
	): bool {
		$row_hash = hash( 'sha256', wp_json_encode( $row_data ) . $template['id'] );

		$title   = $engine->render( $template['title_template'], $row_data );
		$content = $engine->render( $template['body_template'], $row_data );
		$slug    = $engine->render( $template['slug_template'] ?: '{{slug}}', $row_data );

		if ( empty( $slug ) || '{{slug}}' === $template['slug_template'] ) {
			$slug = sanitize_title( $title );
		}

		$word_count        = $engine->word_count( $content );
		$unique_blocks     = $engine->count_unique_blocks( $template['body_template'], $row_data );
		$min_words         = (int) $template['min_word_count'];
		$min_unique_blocks = (int) $template['min_unique_blocks'];

		$thin_result = $thin->evaluate( $word_count, $unique_blocks, $min_words, $min_unique_blocks );
		$dupe_result = $dupes->check( $content, (int) $template['id'] );

		$seo_status = 'approved';
		$robots     = $template['robots_default'];

		if ( $thin_result['is_thin'] ) {
			$seo_status = 'thin';
			$robots     = 'noindex,follow';
		}

		if ( $dupe_result['is_duplicate'] ) {
			$seo_status = 'duplicate';
			$robots     = 'noindex,follow';
		}

		$options   = is_array( $job['options'] ) ? $job['options'] : array();
		$auto_pub  = ! empty( $options['auto_publish'] ) && 'approved' === $seo_status;
		$post_status = $auto_pub ? 'publish' : 'draft';

		$existing = $rows_repo->find_by_hash( $row_hash );
		$post_id  = $existing['post_id'] ?? 0;

		$post_id = PSEO_Page::upsert_post( array(
			'post_id' => (int) $post_id,
			'title'   => $title,
			'content' => $content,
			'slug'    => $slug,
			'status'  => $post_status,
		) );

		if ( ! $post_id ) {
			return false;
		}

		$rows_repo->upsert( array(
			'post_id'          => $post_id,
			'template_id'      => (int) $template['id'],
			'data_source_id'   => (int) $job['data_source_id'],
			'row_hash'         => $row_hash,
			'slug'             => $slug,
			'field_data'       => $row_data,
			'word_count'       => $word_count,
			'uniqueness_score' => $unique_blocks / max( 1, $min_unique_blocks ),
			'seo_status'       => $seo_status,
			'robots'           => $robots,
			'canonical_url'    => get_permalink( $post_id ) ?: '',
			'lastmod'          => current_time( 'mysql' ),
		) );

		$dupes->register( $content, (int) $template['id'], $post_id );

		return true;
	}

	/**
	 * @param int $template_id Template ID.
	 * @return array<string, mixed>|null
	 */
	private static function get_template( int $template_id ): ?array {
		global $wpdb;
		$table = $wpdb->prefix . 'pseo_templates';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $template_id ), ARRAY_A );
		return $row ?: null;
	}

	/**
	 * @param int $source_id Data source ID.
	 * @return array<string, mixed>|null
	 */
	private static function get_data_source( int $source_id ): ?array {
		global $wpdb;
		$table = $wpdb->prefix . 'pseo_data_sources';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $source_id ), ARRAY_A );
		if ( $row && ! empty( $row['config'] ) ) {
			$row['config'] = json_decode( $row['config'], true );
		}
		return $row ?: null;
	}
}
