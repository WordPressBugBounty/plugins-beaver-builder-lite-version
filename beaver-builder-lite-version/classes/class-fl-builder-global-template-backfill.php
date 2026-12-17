<?php

/**
 * Indexes the layouts that existed before FLBuilderGlobalTemplateIndex, in
 * batches over WP-Cron. Until it finishes, lookups use the legacy LIKE query.
 *
 * @since 2.12
 */
class FLBuilderGlobalTemplateBackfill {

	/**
	 * Option holding { version, cursor, complete }. Bump VERSION to make
	 * every site rebuild the index.
	 *
	 * @since 2.12
	 * @var string OPTION
	 */
	const OPTION = '_fl_builder_global_template_index';

	/**
	 * @since 2.12
	 * @var string CRON_HOOK
	 */
	const CRON_HOOK = 'fl_builder_global_template_index_backfill';

	/**
	 * @since 2.12
	 * @var int VERSION
	 */
	const VERSION = 1;

	/**
	 * Layout posts indexed per cursor query.
	 *
	 * @since 2.12
	 * @var int BATCH_SIZE
	 */
	const BATCH_SIZE = 25;

	/**
	 * Seconds one cron run may spend before it reschedules itself.
	 *
	 * @since 2.12
	 * @var int TIME_BUDGET
	 */
	const TIME_BUDGET = 5;

	/**
	 * @since 2.12
	 * @return void
	 */
	static public function init() {
		add_action( self::CRON_HOOK, __CLASS__ . '::run' );
	}

	/**
	 * Whether every layout is indexed under the current VERSION.
	 *
	 * @since 2.12
	 * @return bool
	 */
	static public function is_complete(): bool {
		$state = get_option( self::OPTION );

		return is_array( $state ) && ! empty( $state['complete'] ) && self::VERSION === ( $state['version'] ?? 0 );
	}

	/**
	 * Queues the backfill unless it is finished or already queued.
	 *
	 * @since 2.12
	 * @return void
	 */
	static public function schedule() {
		if ( ! self::is_complete() && ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_single_event( time() + 1, self::CRON_HOOK );
		}
	}

	/**
	 * Removes the stored state and any queued run.
	 *
	 * @since 2.12
	 * @return void
	 */
	static public function reset() {
		delete_option( self::OPTION );
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Cron callback. Indexes layout posts after the cursor until the time
	 * budget runs out, then queues itself again, or marks the index complete.
	 *
	 * @since 2.12
	 * @return void
	 */
	static public function run() {
		if ( self::is_complete() ) {
			return;
		}

		$deadline = microtime( true ) + self::TIME_BUDGET;
		$cursor   = self::cursor();

		$post_ids = self::next_post_ids( $cursor );

		while ( ! empty( $post_ids ) ) {
			foreach ( $post_ids as $post_id ) {
				$cursor = $post_id;

				// Saved first, so a fatal on one huge layout skips that post instead of retrying it forever.
				self::save_state( $cursor, false );
				FLBuilderGlobalTemplateIndex::reindex_post( $post_id );

				if ( microtime( true ) >= $deadline ) {
					self::schedule();
					return;
				}
			}

			$post_ids = self::next_post_ids( $cursor );
		}

		self::save_state( $cursor, true );
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Returns the last post ID indexed, or 0 when starting or when the stored
	 * state is from another VERSION.
	 *
	 * @since 2.12
	 * @return int
	 */
	static private function cursor(): int {
		$state = get_option( self::OPTION );

		return is_array( $state ) && self::VERSION === ( $state['version'] ?? 0 ) ? (int) $state['cursor'] : 0;
	}

	/**
	 * @since 2.12
	 * @param int  $cursor   The last post ID indexed.
	 * @param bool $complete Whether no layout posts remain after the cursor.
	 * @return void
	 */
	static private function save_state( int $cursor, bool $complete ) {
		update_option( self::OPTION, array(
			'version'  => self::VERSION,
			'cursor'   => $cursor,
			'complete' => $complete,
		), false );
	}

	/**
	 * Returns the next IDs, after the cursor, of posts that have layout meta.
	 *
	 * @since 2.12
	 * @param int $cursor The last post ID indexed.
	 * @return array
	 */
	static private function next_post_ids( int $cursor ): array {
		global $wpdb;

		$keys = FLBuilderGlobalTemplateIndex::layout_keys();
		$in   = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
		$sql  = "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ({$in}) AND post_id > %d ORDER BY post_id LIMIT %d";
		$ids  = $wpdb->get_col( $wpdb->prepare( $sql, array_merge( $keys, array( $cursor, self::BATCH_SIZE ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- placeholders are built from counts only.

		return array_map( 'intval', $ids );
	}
}

FLBuilderGlobalTemplateBackfill::init();
