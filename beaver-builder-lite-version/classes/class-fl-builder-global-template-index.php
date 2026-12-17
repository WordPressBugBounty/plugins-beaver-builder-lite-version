<?php

/**
 * Keeps one small meta row per (post, global template ID) so publishing a
 * global template can find the posts that use it without a LIKE scan over
 * every layout on the site. See FLBuilderGlobalTemplateBackfill for how
 * existing sites are indexed.
 *
 * @since 2.12
 */
class FLBuilderGlobalTemplateIndex {

	/**
	 * Layout meta keys mapped to the index meta key that mirrors them.
	 *
	 * @since 2.12
	 * @var array $index_keys
	 */
	static private $index_keys = array(
		'_fl_builder_data'  => '_fl_builder_global_template_ref',
		'_fl_builder_draft' => '_fl_builder_global_template_ref_draft',
	);

	/**
	 * @since 2.12
	 * @return void
	 */
	static public function init() {
		add_action( 'added_post_meta', __CLASS__ . '::on_meta_write', 10, 4 );
		add_action( 'updated_post_meta', __CLASS__ . '::on_meta_write', 10, 4 );
		add_action( 'deleted_post_meta', __CLASS__ . '::on_meta_delete', 10, 3 );
	}

	/**
	 * Returns the layout meta keys that the index mirrors.
	 *
	 * @since 2.12
	 * @return array
	 */
	static public function layout_keys(): array {
		return array_keys( self::$index_keys );
	}

	/**
	 * Re-indexes a post when its layout meta is added or updated. Core meta
	 * hooks cover every write path (save, revision restore, import, history).
	 *
	 * @since 2.12
	 * @param int    $meta_id    The meta row ID.
	 * @param int    $post_id    The post ID.
	 * @param string $meta_key   The meta key being written.
	 * @param mixed  $meta_value The value written.
	 * @return void
	 */
	static public function on_meta_write( $meta_id, $post_id, $meta_key, $meta_value ) {
		if ( isset( self::$index_keys[ $meta_key ] ) ) {
			self::reindex( (int) $post_id, $meta_key, $meta_value );
		}
	}

	/**
	 * Clears a post's index rows when its layout meta is deleted.
	 *
	 * @since 2.12
	 * @param array  $meta_ids  The deleted meta row IDs.
	 * @param int    $post_id   The post ID.
	 * @param string $meta_key  The meta key deleted.
	 * @return void
	 */
	static public function on_meta_delete( $meta_ids, $post_id, $meta_key ) {
		if ( isset( self::$index_keys[ $meta_key ] ) ) {
			self::reindex( (int) $post_id, $meta_key, array() );
		}
	}

	/**
	 * Re-indexes both layout statuses of one post from its stored layouts,
	 * then drops its meta from the object cache so large layouts do not pile
	 * up in memory during a backfill.
	 *
	 * @since 2.12
	 * @param int $post_id The post ID.
	 * @return void
	 */
	static public function reindex_post( int $post_id ) {
		foreach ( self::layout_keys() as $meta_key ) {
			self::reindex( $post_id, $meta_key, get_post_meta( $post_id, $meta_key, true ) );
		}

		wp_cache_delete( $post_id, 'post_meta' );
	}

	/**
	 * Returns the unique global template IDs referenced by a layout.
	 *
	 * @since 2.12
	 * @param mixed $data Layout data.
	 * @return array
	 */
	static private function extract_template_ids( $data ): array {
		$ids = array();

		foreach ( (array) $data as $node ) {
			$id = is_object( $node ) ? ( $node->template_id ?? '' ) : '';

			if ( is_scalar( $id ) && '' !== (string) $id ) {
				$ids[ (string) $id ] = true;
			}
		}

		return array_map( 'strval', array_keys( $ids ) );
	}

	/**
	 * Makes a post's index rows for one layout status match its layout data,
	 * writing only the difference. Reads the rows with a scoped query because
	 * get_post_meta() would prime the post's whole meta cache, layouts included.
	 *
	 * @since 2.12
	 * @param int    $post_id  The post ID.
	 * @param string $meta_key The layout meta key (published or draft).
	 * @param mixed  $data     The layout data.
	 * @return void
	 */
	static private function reindex( int $post_id, string $meta_key, $data ) {
		global $wpdb;

		$index_key = self::$index_keys[ $meta_key ];
		$wanted    = self::extract_template_ids( $data );
		$existing  = $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s", $post_id, $index_key ) );

		// Not add_post_meta()/delete_post_meta(): those redirect a revision ID to its parent, which would duplicate or delete the parent's rows.
		foreach ( array_diff( $existing, $wanted ) as $template_id ) {
			delete_metadata( 'post', $post_id, $index_key, $template_id );
		}
		foreach ( array_diff( $wanted, $existing ) as $template_id ) {
			add_metadata( 'post', $post_id, $index_key, $template_id );
		}
	}

	/**
	 * Returns the posts that contain the global node template with the
	 * supplied post ID. Uses the index once the backfill is complete and
	 * the legacy LIKE search until then.
	 *
	 * @since 2.12
	 * @param int $template_post_id The post ID of the global node template.
	 * @return array
	 */
	static public function get_posts( int $template_post_id ): array {
		$template_id = (string) get_post_meta( $template_post_id, '_fl_builder_template_id', true );

		// An empty ID would make the LIKE match every layout.
		if ( '' === $template_id ) {
			return array();
		}

		if ( FLBuilderGlobalTemplateBackfill::is_complete() ) {
			return self::query( $template_post_id, $template_id, '=', array_values( self::$index_keys ) );
		}

		FLBuilderGlobalTemplateBackfill::schedule();

		return self::query( $template_post_id, $template_id, 'LIKE', self::layout_keys() );
	}

	/**
	 * Runs the posts query shared by the indexed and legacy lookups.
	 *
	 * @since 2.12
	 * @param int    $template_post_id The post ID of the global node template.
	 * @param string $template_id      The template ID stored in the template's meta.
	 * @param string $compare          Meta comparison, '=' for the index or 'LIKE' for layout data.
	 * @param array  $keys             Meta keys to search, one clause each.
	 * @return array
	 */
	static private function query( int $template_post_id, string $template_id, string $compare, array $keys ): array {
		$meta_query = array( 'relation' => 'OR' );

		foreach ( $keys as $key ) {
			$meta_query[] = array(
				'key'     => $key,
				'value'   => $template_id,
				'compare' => $compare,
			);
		}

		$query = new WP_Query( array(
			'meta_query'     => $meta_query,
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'post_type'      => array_keys( get_post_types( array(), 'names' ) ),
			'post__not_in'   => array( $template_post_id ),
		) );

		return $query->posts;
	}
}

FLBuilderGlobalTemplateIndex::init();
