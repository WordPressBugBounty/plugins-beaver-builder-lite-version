<?php
namespace FLCacheClear;
class Hummingbird {

	public $name = 'Hummingbird Page Speed Optimization';
	public $url  = 'https://wordpress.org/plugins/hummingbird-performance/';

	/**
	 * Clear the Hummingbird page cache, using the namespaced classes of current releases and the global ones of older installs.
	 *
	 * @since 2.12
	 * @return void
	 */
	public static function run() {
		$has_legacy = class_exists( '\WP_Hummingbird_Utils' ) && class_exists( '\WP_Hummingbird' );
		$utils      = class_exists( '\Hummingbird\Core\Utils' ) ? '\Hummingbird\Core\Utils' : ( $has_legacy ? '\WP_Hummingbird_Utils' : null );

		if ( ! $utils ) {
			return;
		}

		$module = $utils::get_module( 'page_cache' );
		if ( ! $module || ! $module->is_active() ) {
			return;
		}

		$module->clear_cache();
		if ( method_exists( $module, 'log_msg' ) ) {
			$module::log_msg( 'Cache cleared by Beaver Builder.' );
		}
	}
}
