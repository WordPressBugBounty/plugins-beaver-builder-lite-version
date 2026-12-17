<?php
namespace FLCacheClear;
class Cloudflare {

	public $name = 'Cloudflare';
	public $url  = 'https://wordpress.org/plugins/cloudflare/';

	/**
	 * Purge Cloudflare through its own hooks class.
	 *
	 * The plugin reads its purge-action filters while it loads, before any filter we could add,
	 * so we call it directly: everything when the builder cache is cleared, the saved post's URLs otherwise.
	 *
	 * @since 2.12
	 * @param int|false $post_id The saved post ID, when the action passes one.
	 * @return void
	 */
	public static function run( $post_id = false ) {
		$class      = '\Cloudflare\APO\WordPress\Hooks';
		$everything = 'fl_builder_cache_cleared' === current_action();
		$method     = $everything ? 'purgeCacheEverything' : 'purgeCacheByRelevantURLs';

		if ( ! class_exists( $class ) || ! method_exists( $class, $method ) ) {
			return;
		}

		$hooks = new $class();
		if ( $everything ) {
			$hooks->purgeCacheEverything();
			return;
		}
		$hooks->purgeCacheByRelevantURLs( $post_id );
	}
}
