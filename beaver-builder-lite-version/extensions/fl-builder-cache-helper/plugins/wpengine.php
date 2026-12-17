<?php
namespace FLCacheClear;
class Wpengine {

	public $name = 'WPEngine Hosting';
	public $url  = 'https://wpengine.com/';

	public static function run() {
		if ( class_exists( '\WpeCommon' ) ) {
			\WpeCommon::purge_memcached();
			\WpeCommon::clear_maxcdn_cache();
			self::purge_varnish_for_site_domains();
		}
	}

	/**
	 * Purge Varnish for the site's own domains as well as the ones WP Engine lists, because its full purge skips a domain missing from its platform list.
	 *
	 * @since 2.12
	 * @return void
	 */
	private static function purge_varnish_for_site_domains() {
		global $wpengine_platform_config;

		$had_list   = isset( $wpengine_platform_config['all_domains'] );
		$original   = $had_list ? $wpengine_platform_config['all_domains'] : null;
		$listed     = is_array( $original ) ? $original : array();
		$site_hosts = array( wp_parse_url( home_url(), PHP_URL_HOST ), wp_parse_url( site_url(), PHP_URL_HOST ) );

		$wpengine_platform_config['all_domains'] = array_values( array_unique( array_filter( array_map( 'strtolower', array_merge( $listed, $site_hosts ) ) ) ) );

		\WpeCommon::purge_varnish_cache();

		if ( $had_list ) {
			$wpengine_platform_config['all_domains'] = $original;
		} else {
			unset( $wpengine_platform_config['all_domains'] );
		}
	}
}
