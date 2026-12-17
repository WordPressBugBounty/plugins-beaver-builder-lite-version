<?php

/**
 * Builds the icon-picker browse payload for the builder UI.
 *
 * Split out of FLBuilderIcons, which owns icon-set registration: this class only
 * derives a view of those sets for the picker, and the metadata index it reads
 * is used nowhere else.
 *
 * @since 2.9
 */
final class FLBuilderIconsPicker {

	/**
	 * Cached Font Awesome metadata index (categories + per-icon labels/styles).
	 *
	 * @since 2.9
	 * @access private
	 * @var array|null $fa_metadata
	 */
	static private $fa_metadata = null;

	/**
	 * Maps a core Font Awesome set key to its metadata style name.
	 *
	 * @since 2.9
	 * @access private
	 * @var array $fa_set_styles
	 */
	static private $fa_set_styles = array(
		'font-awesome-5-solid'                 => 'solid',
		'font-awesome-5-regular'               => 'regular',
		'font-awesome-5-light'                 => 'light',
		'font-awesome-5-duotone'               => 'duotone',
		'font-awesome-5-thin'                  => 'thin',
		'font-awesome-5-brands'                => 'brands',
		'font-awesome-5-sharp-solid'           => 'sharp-solid',
		'font-awesome-5-sharp-regular'         => 'sharp-regular',
		'font-awesome-5-sharp-light'           => 'sharp-light',
		'font-awesome-5-sharp-thin'            => 'sharp-thin',
		'font-awesome-5-sharp-duotone-solid'   => 'sharp-duotone-solid',
		'font-awesome-5-sharp-duotone-regular' => 'sharp-duotone-regular',
		'font-awesome-5-sharp-duotone-light'   => 'sharp-duotone-light',
		'font-awesome-5-sharp-duotone-thin'    => 'sharp-duotone-thin',
	);

	/**
	 * Gets the Font Awesome metadata index generated at build time by
	 * scripts/build-icons.js. The pro index is used when FA Pro is enabled,
	 * otherwise the free index.
	 *
	 * @since 2.9
	 * @return array {
	 *     version:    string,
	 *     categories: array<string,array{label:string,count:int}>,
	 *     icons:      array<string,array{label:string,styles:string[],categories:string[]}>
	 * } Empty array if the index file is missing.
	 */
	static public function get_fa_metadata() {
		if ( null !== self::$fa_metadata ) {
			return self::$fa_metadata;
		}

		$file = FLBuilder::fa5_pro_enabled()
			? FL_BUILDER_DIR . 'json/font-awesome-metadata-pro.json'
			: FL_BUILDER_DIR . 'json/font-awesome-metadata.json';

		if ( ! file_exists( $file ) ) {
			self::$fa_metadata = array();
			return self::$fa_metadata;
		}

		$data              = json_decode( file_get_contents( $file ), true );
		self::$fa_metadata = is_array( $data ) ? $data : array();

		return self::$fa_metadata;
	}

	/**
	 * Assembles the icon-picker browse payload for the builder UI: enabled icon
	 * sets plus the FA category tree and per-icon labels.
	 *
	 * Core FA sets are returned as descriptors only (their icon list, labels and
	 * category membership come from the metadata index, keyed by icon id). Custom
	 * uploaded sets and FA kits are returned with their flat icon-class lists and
	 * carry no category data.
	 *
	 * @since 2.9
	 * @return array {
	 *     sets:       array<int,array>,
	 *     categories: array<string,array>,
	 *     icons:      array<string,array>
	 * }
	 */
	static public function get_picker_data() {
		$metadata      = self::get_fa_metadata();
		$enabled_icons = FLBuilderIcons::get_effective_enabled_icons();
		$out_sets      = array();

		foreach ( FLBuilderIcons::get_sets() as $key => $set ) {
			// get_sets() registers every set unconditionally in admin/Themer
			// contexts (is_admin() bypasses the enabled check in register_*_sets),
			// so re-apply the enabled filter here — otherwise the picker lists sets
			// the admin disabled. On the front-end builder this is a no-op since
			// only enabled sets were registered. The picker shows every enabled
			// set, including FA core alongside an active kit (no legacy kit swap).
			if ( ! in_array( $key, $enabled_icons, true ) ) {
				continue;
			}

			$out_sets[] = self::build_set_descriptor( $key, $set );
		}

		$data = array(
			'sets'        => $out_sets,
			'categories'  => isset( $metadata['categories'] ) ? $metadata['categories'] : array(),
			'icons'       => isset( $metadata['icons'] ) ? $metadata['icons'] : array(),
			// Real signal for whether the FA plugin is active (drives version-aware
			// live search vs the bundled offline index). Not the error_text string.
			'faInstalled' => FLBuilderFontAwesome::is_installed(),
		);

		/**
		 * Filter the icon-picker browse payload. Applied here (the single source)
		 * so the value is consistent whether read inline or fetched over AJAX.
		 * @see fl_builder_icon_picker_data
		 */
		return apply_filters( 'fl_builder_icon_picker_data', $data );
	}

	/**
	 * Pro-only Sharp and Sharp Duotone icon sets.
	 *
	 * Each is a weight of the FA family/style matrix. Icons are not shipped
	 * inline -- membership comes from the metadata index client-side (see
	 * build_set_descriptor and the get_sets json-loading skip), same as Thin.
	 *
	 * Public because FLBuilderIcons::register_core_sets() merges these into the
	 * core set list on the Pro branch.
	 *
	 * @since 2.11
	 * @return array Map of set key => { name, prefix }.
	 */
	static public function get_fa_sharp_sets() {
		return array(
			'font-awesome-5-sharp-solid'           => array(
				'name'   => 'Font Awesome Sharp Solid (pro only)',
				'prefix' => 'fass',
			),
			'font-awesome-5-sharp-regular'         => array(
				'name'   => 'Font Awesome Sharp Regular (pro only)',
				'prefix' => 'fasr',
			),
			'font-awesome-5-sharp-light'           => array(
				'name'   => 'Font Awesome Sharp Light (pro only)',
				'prefix' => 'fasl',
			),
			'font-awesome-5-sharp-thin'            => array(
				'name'   => 'Font Awesome Sharp Thin (pro only)',
				'prefix' => 'fast',
			),
			'font-awesome-5-sharp-duotone-solid'   => array(
				'name'   => 'Font Awesome Sharp Duotone Solid (pro only)',
				'prefix' => 'fasds',
			),
			'font-awesome-5-sharp-duotone-regular' => array(
				'name'   => 'Font Awesome Sharp Duotone Regular (pro only)',
				'prefix' => 'fasdr',
			),
			'font-awesome-5-sharp-duotone-light'   => array(
				'name'   => 'Font Awesome Sharp Duotone Light (pro only)',
				'prefix' => 'fasdl',
			),
			'font-awesome-5-sharp-duotone-thin'    => array(
				'name'   => 'Font Awesome Sharp Duotone Thin (pro only)',
				'prefix' => 'fasdt',
			),
		);
	}

	/**
	 * Builds the picker descriptor for a single icon set. Core FA icon lists come
	 * from the metadata index, so icons ship inline only for non-FA sets.
	 *
	 * @since 2.9
	 * @param string $key The set key.
	 * @param array  $set The registered set data.
	 * @return array
	 */
	static private function build_set_descriptor( $key, $set ) {
		$style = isset( self::$fa_set_styles[ $key ] ) ? self::$fa_set_styles[ $key ] : null;

		return array(
			'key'    => $key,
			'name'   => $set['name'],
			'prefix' => isset( $set['prefix'] ) ? $set['prefix'] : '',
			'type'   => isset( $set['type'] ) ? $set['type'] : '',
			'style'  => $style,
			'icons'  => null === $style && isset( $set['icons'] ) ? array_values( (array) $set['icons'] ) : array(),
		);
	}
}
