<?php
/**
 * Bulk generation queue using Action Scheduler (with WP-Cron fallback).
 *
 * @package WP_Programmatic_SEO
 */

declare(strict_types=1);

namespace WP_Programmatic_SEO\Queue;

/**
 * Class Generation_Queue
 */
class Generation_Queue {

	public const HOOK_PROCESS_BATCH = 'wp_pseo_process_generation_batch';
	public const HOOK_RECURRING     = 'wp_pseo_generation_queue_tick';
	public const BATCH_SIZE         = 25;
	public const ACTION_GROUP       = 'wp-pseo-generation';

	/**
	 * Register Action Scheduler / cron hooks.
	 */
	public static function register_hooks(): void {
		add_action( self::HOOK_PROCESS_BATCH, array( Generation_Worker::class, 'process_batch' ), 10, 1 );
		add_action( self::HOOK_RECURRING, array( self::class, 'tick' ) );
	}

	/**
	 * Schedule recurring queue processor.
	 */
	public static function schedule_recurring(): void {
		if ( ! wp_next_scheduled( self::HOOK_RECURRING ) ) {
			wp_schedule_event( time(), 'every_minute', self::HOOK_RECURRING );
		}
	}

	/**
	 * Unschedule recurring processor.
	 */
	public static function unschedule_recurring(): void {
		$timestamp = wp_next_scheduled( self::HOOK_RECURRING );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::HOOK_RECURRING );
		}
	}

	/**
	 * Cron tick: pick up queued jobs and dispatch batches.
	 */
	public static function tick(): void {
		global $wpdb;

		$table = $wpdb->prefix . 'pseo_generation_jobs';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$job = $wpdb->get_row(
			"SELECT * FROM {$table} WHERE status IN ('queued', 'processing') ORDER BY created_at ASC LIMIT 1",
			ARRAY_A
		);

		if ( ! $job ) {
			return;
		}

		if ( 'queued' === $job['status'] ) {
			$wpdb->update(
				$table,
				array(
					'status'     => 'processing',
					'started_at' => current_time( 'mysql' ),
				),
				array( 'id' => $job['id'] ),
				array( '%s', '%s' ),
				array( '%d' )
			);
		}

		self::dispatch_batch( (int) $job['id'] );
	}

	/**
	 * Enqueue a new bulk generation job.
	 *
	 * @param int                  $template_id    Template ID.
	 * @param int                  $data_source_id Data source ID.
	 * @param array<string, mixed> $options        Job options.
	 * @return int Job ID.
	 */
	public function enqueue( int $template_id, int $data_source_id, array $options = array() ): int {
		global $wpdb;

		$table = $wpdb->prefix . 'pseo_generation_jobs';

		$wpdb->insert(
			$table,
			array(
				'template_id'    => $template_id,
				'data_source_id' => $data_source_id,
				'status'         => 'queued',
				'total_rows'     => (int) ( $options['total_rows'] ?? 0 ),
				'options'        => wp_json_encode( $options ),
			),
			array( '%d', '%d', '%s', '%d', '%s' )
		);

		$job_id = (int) $wpdb->insert_id;

		Audit_Log::record( 'enqueue', 'generation_job', $job_id, array(
			'template_id'    => $template_id,
			'data_source_id' => $data_source_id,
		) );

		// Trigger immediate tick if Action Scheduler available.
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::HOOK_PROCESS_BATCH, array( $job_id ), self::ACTION_GROUP );
		} else {
			wp_schedule_single_event( time() + 5, self::HOOK_PROCESS_BATCH, array( $job_id ) );
		}

		return $job_id;
	}

	/**
	 * Dispatch a batch processing action.
	 *
	 * @param int $job_id Job ID.
	 */
	public static function dispatch_batch( int $job_id ): void {
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::HOOK_PROCESS_BATCH, array( $job_id ), self::ACTION_GROUP );
		} else {
			wp_schedule_single_event( time(), self::HOOK_PROCESS_BATCH, array( $job_id ) );
		}
	}

	/**
	 * Get job status.
	 *
	 * @param int $job_id Job ID.
	 * @return array<string, mixed>|null
	 */
	public function get_job( int $job_id ): ?array {
		global $wpdb;

		$table = $wpdb->prefix . 'pseo_generation_jobs';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$job = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $job_id ),
			ARRAY_A
		);

		if ( $job && ! empty( $job['options'] ) ) {
			$job['options'] = json_decode( $job['options'], true );
		}

		return $job ?: null;
	}

	/**
	 * Mark job complete.
	 *
	 * @param int $job_id Job ID.
	 */
	public function complete_job( int $job_id ): void {
		global $wpdb;

		$table = $wpdb->prefix . 'pseo_generation_jobs';

		$wpdb->update(
			$table,
			array(
				'status'       => 'completed',
				'completed_at' => current_time( 'mysql' ),
			),
			array( 'id' => $job_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		Audit_Log::record( 'complete', 'generation_job', $job_id );
	}

	/**
	 * Record a failed row on a job.
	 *
	 * @param int    $job_id Job ID.
	 * @param string $error  Error message.
	 */
	public function record_failure( int $job_id, string $error ): void {
		global $wpdb;

		$table = $wpdb->prefix . 'pseo_generation_jobs';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$job = $wpdb->get_row(
			$wpdb->prepare( "SELECT failed_rows, error_log FROM {$table} WHERE id = %d", $job_id ),
			ARRAY_A
		);

		if ( ! $job ) {
			return;
		}

		$log   = json_decode( $job['error_log'] ?: '[]', true ) ?: array();
		$log[] = array(
			'time'    => current_time( 'mysql' ),
			'message' => $error,
		);

		$wpdb->update(
			$table,
			array(
				'failed_rows' => (int) $job['failed_rows'] + 1,
				'error_log'   => wp_json_encode( array_slice( $log, -100 ) ),
			),
			array( 'id' => $job_id ),
			array( '%d', '%s' ),
			array( '%d' )
		);
	}
}
