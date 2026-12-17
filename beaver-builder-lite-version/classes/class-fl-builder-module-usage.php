<?php

/**
 * Counts how often each module is used across every published builder layout,
 * for the usage labels on the Modules settings tab.
 *
 * The scan has to unserialize every layout on the site, so the result is cached
 * in a transient and cleared by the events that can actually change it.
 *
 * @since 2.12
 */
class FLBuilderModuleUsage {

	/**
	 * Transient holding the last scan result.
	 *
	 * @since 2.12
	 * @var string
	 */
	const TRANSIENT = '_fl_builder_module_usage';

	/**
	 * Rows pulled per batch by the scan. Layout data runs to tens of KB per post,
	 * so the rows are streamed and released rather than held all at once.
	 *
	 * @since 2.12
	 * @var int
	 */
	const BATCH = 100;

	/**
	 * How long a scan result survives without an explicit clear. This is only a
	 * backstop — every event that changes the counts clears the transient.
	 *
	 * @since 2.12
	 * @var int
	 */
	const TTL = WEEK_IN_SECONDS;

	/**
	 * Initialize hooks.
	 *
	 * Registered unconditionally, not behind is_module_disable_enabled(). That
	 * filter is opt-in, and gating registration on it would let the cache rot
	 * while the feature is switched off.
	 *
	 * @since 2.12
	 * @return void
	 */
	static public function init() {
		add_action( 'added_post_meta', __CLASS__ . '::on_meta_change', 10, 3 );
		add_action( 'updated_post_meta', __CLASS__ . '::on_meta_change', 10, 3 );
		add_action( 'deleted_post_meta', __CLASS__ . '::on_meta_change', 10, 3 );
		add_action( 'transition_post_status', __CLASS__ . '::on_status_change', 10, 3 );
		add_action( 'deleted_post', __CLASS__ . '::clear' );
		add_action( 'fl_builder_cache_cleared', __CLASS__ . '::clear' );
	}

	/**
	 * Return the module usage counts, scanning only on a cache miss.
	 *
	 * @since 2.12
	 * @return array {
	 *     @type int   $enabled Number of published posts with the builder enabled.
	 *     @type array $modules Counts keyed by module slug, then post type, each
	 *                          holding a 'total' instance count and a 'posts' count.
	 * }
	 */
	static public function get() {
		$cached = get_transient( self::TRANSIENT );

		if ( is_array( $cached ) && isset( $cached['enabled'], $cached['modules'] ) ) {
			return $cached;
		}

		$usage = array(
			'enabled' => self::count_enabled(),
			'modules' => self::scan(),
		);

		set_transient( self::TRANSIENT, $usage, self::TTL );

		return $usage;
	}

	/**
	 * Discard the cached counts.
	 *
	 * @since 2.12
	 * @return void
	 */
	static public function clear() {
		delete_transient( self::TRANSIENT );
	}

	/**
	 * Clear when layout data or the builder-enabled flag is written.
	 *
	 * These fire for every write path — builder publish, revision restore, the
	 * history manager, template application and import — because the model writes
	 * through add_metadata()/update_metadata(). Draft data is ignored since the
	 * scan only reads published layouts.
	 *
	 * @since 2.12
	 * @param int|array $meta_id Unused.
	 * @param int $object_id Unused.
	 * @param string $meta_key The meta key that changed.
	 * @return void
	 */
	static public function on_meta_change( $meta_id, $object_id, $meta_key ) {
		if ( '_fl_builder_data' === $meta_key || '_fl_builder_enabled' === $meta_key ) {
			self::clear();
		}
	}

	/**
	 * Clear when a builder post enters or leaves the published state, which no
	 * meta write accompanies.
	 *
	 * @since 2.12
	 * @param string $new_status The status being moved to.
	 * @param string $old_status The status being moved from.
	 * @param WP_Post $post The post being transitioned.
	 * @return void
	 */
	static public function on_status_change( $new_status, $old_status, $post ) {
		if ( $new_status === $old_status || ! is_object( $post ) ) {
			return;
		}

		if ( 'publish' !== $new_status && 'publish' !== $old_status ) {
			return;
		}

		if ( in_array( $post->post_type, FLBuilderModel::get_post_types(), true ) ) {
			self::clear();
		}
	}

	/**
	 * Count published posts with the builder enabled.
	 *
	 * @since 2.12
	 * @return int
	 */
	static private function count_enabled() {
		global $wpdb;

		$post_types = FLBuilderModel::get_post_types();

		if ( empty( $post_types ) ) {
			return 0;
		}

		$type_list = implode( ',', array_fill( 0, count( $post_types ), '%s' ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $type_list is a generated list of %s placeholders.
		// phpcs:disable WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- as above.
		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts} p
			 WHERE p.post_status = 'publish' AND p.post_type IN ($type_list)
			 AND EXISTS ( SELECT 1 FROM {$wpdb->postmeta} e WHERE e.post_id = p.ID AND e.meta_key = '_fl_builder_enabled' AND e.meta_value = '1' )",
			$post_types
		) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
	}

	/**
	 * Walk every published builder layout and tally module use.
	 *
	 * @since 2.12
	 * @return array Counts keyed by module slug, then post type.
	 */
	static private function scan() {
		global $wpdb;

		$modules = array();

		// Descending so the post types appear in each label in the same order the
		// old WP_Query pass produced, which was date descending.
		$before = PHP_INT_MAX;

		do {
			$rows = self::fetch_batch( $before );

			foreach ( $rows as $row ) {
				$before = (int) $row->ID;
				self::count_layout( $row->layout, $row->post_type, $modules );
				unset( $row->layout );
			}

			$fetched = count( $rows );
			unset( $rows );
			$wpdb->flush();
		} while ( self::BATCH === $fetched );

		return $modules;
	}

	/**
	 * Fetch the next batch of published layouts, keyset paged on post ID.
	 *
	 * @since 2.12
	 * @param int $before Return posts with an ID lower than this.
	 * @return array Rows of ID, post_type and serialized layout.
	 */
	static private function fetch_batch( $before ) {
		global $wpdb;

		$post_types = FLBuilderModel::get_post_types();

		if ( empty( $post_types ) ) {
			return array();
		}

		$type_list = implode( ',', array_fill( 0, count( $post_types ), '%s' ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $type_list is a generated list of %s placeholders.
		// phpcs:disable WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- as above.
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT p.ID, p.post_type, d.meta_value AS layout
			 FROM {$wpdb->posts} p
			 INNER JOIN {$wpdb->postmeta} d ON d.post_id = p.ID AND d.meta_key = '_fl_builder_data'
			 WHERE p.post_status = 'publish' AND p.post_type IN ($type_list) AND p.ID < %d
			 AND EXISTS ( SELECT 1 FROM {$wpdb->postmeta} e WHERE e.post_id = p.ID AND e.meta_key = '_fl_builder_enabled' AND e.meta_value = '1' )
			 ORDER BY p.ID DESC
			 LIMIT %d",
			array_merge( $post_types, array( $before, self::BATCH ) )
		) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
	}

	/**
	 * Tally the modules in one layout into the running counts.
	 *
	 * @since 2.12
	 * @param string $layout Serialized layout data.
	 * @param string $post_type Post type of the post the layout belongs to.
	 * @param array $modules Running counts, modified in place.
	 * @return void
	 */
	static private function count_layout( $layout, $post_type, &$modules ) {
		$nodes = maybe_unserialize( $layout );

		if ( ! is_array( $nodes ) ) {
			return;
		}

		// Slugs this post has already been counted for, so 'posts' stays a count of
		// posts rather than of module instances.
		$counted = array();

		foreach ( $nodes as $node ) {
			if ( ! isset( $node->type, $node->settings->type ) || 'module' !== $node->type ) {
				continue;
			}

			$slug = $node->settings->type;

			if ( ! isset( $modules[ $slug ][ $post_type ] ) ) {
				$modules[ $slug ][ $post_type ] = array(
					'total' => 0,
					'posts' => 0,
				);
			}

			$modules[ $slug ][ $post_type ]['total']++;

			if ( ! isset( $counted[ $slug ] ) ) {
				$counted[ $slug ] = true;
				$modules[ $slug ][ $post_type ]['posts']++;
			}
		}
	}
}

FLBuilderModuleUsage::init();
