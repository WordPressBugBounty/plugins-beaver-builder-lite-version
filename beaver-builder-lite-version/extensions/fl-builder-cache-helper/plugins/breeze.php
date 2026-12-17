<?php
namespace FLCacheClear;
class Breeze {

	public $name = 'Breeze';
	public $url  = 'https://wordpress.org/plugins/breeze/';

	/**
	 * Flush Breeze, including its HTML page cache folder, which the third argument turns on and which defaults to off.
	 *
	 * @since 2.12
	 * @return void
	 */
	public static function run() {
		if ( class_exists( '\Breeze_PurgeCache' ) && method_exists( '\Breeze_PurgeCache', 'breeze_cache_flush' ) ) {
			\Breeze_PurgeCache::breeze_cache_flush( true, true, true );
		}
	}
}
