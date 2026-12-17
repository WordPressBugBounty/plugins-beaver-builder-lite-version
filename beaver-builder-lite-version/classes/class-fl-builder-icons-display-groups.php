<?php

/**
 * Groups the registered icon sets for the admin settings screen's
 * enable/disable UI.
 *
 * Split out of FLBuilderIcons for the same reason as FLBuilderIconsPicker: this
 * is presentation for one admin screen, not part of set registration.
 *
 * @since 2.9
 */
final class FLBuilderIconsDisplayGroups {

	/**
	 * Groups the current site's icon sets for the settings UI: the Font Awesome
	 * weights (including an active custom FA kit), the Sharp families, and finally
	 * everything non-FA (uploaded sets, Foundation, Dashicons) under "Other". Only
	 * non-empty groups are returned, in display order. Purely presentational --
	 * does not affect the picker.
	 *
	 * @since 2.11
	 * @return array<string,array{label:string,badge:string,sets:array}>
	 */
	static public function get_display_groups_for_current_site() {
		$groups = self::display_group_scaffold();

		// The Sharp families collapse to a single toggle each -- their per-weight
		// sets are derived from the enabled base weights, so we only track that the
		// family is available (registered) rather than listing every weight.
		$sharp_available = array(
			'fa-sharp'     => false,
			'fa-sharp-duo' => false,
		);

		foreach ( FLBuilderIcons::get_sets_for_current_site() as $key => $set ) {
			$id = self::display_group_for_set( $key, $set );
			if ( isset( $sharp_available[ $id ] ) ) {
				$sharp_available[ $id ] = true;
				continue;
			}
			$groups[ $id ]['sets'][ $key ] = array(
				'name'  => $set['name'],
				'label' => self::short_set_label( $key, $set['name'], $groups[ $id ]['label'] ),
				'type'  => isset( $set['type'] ) ? $set['type'] : '',
			);
		}

		self::add_sharp_toggles( $groups, $sharp_available );

		return array_filter( $groups, function ( $group ) {
			return ! empty( $group['sets'] );
		} );
	}

	/**
	 * Ordered, empty display-group scaffold for the settings UI (labels + Pro
	 * badges, sets to be filled by the caller).
	 *
	 * @since 2.11
	 * @access private
	 * @return array<string,array{label:string,badge:string,sets:array}>
	 */
	static private function display_group_scaffold() {
		$groups = array(
			'fa'           => array(
				'label' => __( 'Font Awesome', 'fl-builder' ),
				'badge' => '',
			),
			'fa-sharp'     => array(
				'label' => __( 'Font Awesome Sharp', 'fl-builder' ),
				'badge' => 'Pro',
			),
			'fa-sharp-duo' => array(
				'label' => __( 'Font Awesome Sharp Duotone', 'fl-builder' ),
				'badge' => 'Pro',
			),
			'other'        => array(
				'label' => __( 'Other', 'fl-builder' ),
				'badge' => '',
			),
		);
		foreach ( $groups as &$group ) {
			$group['sets'] = array();
		}
		unset( $group );
		return $groups;
	}

	/**
	 * Add one synthetic toggle per available Sharp family. Its checkbox value is the
	 * flag key stored in enabled-icons; get_effective_enabled_icons() expands it into
	 * the per-weight sets at picker/registration time.
	 *
	 * @since 2.11
	 * @access private
	 * @param array $groups          Display groups, modified in place.
	 * @param array $sharp_available Map of sharp group id => bool availability.
	 * @return void
	 */
	static private function add_sharp_toggles( &$groups, $sharp_available ) {
		$sharp_flags = array(
			'fa-sharp'     => 'font-awesome-5-sharp',
			'fa-sharp-duo' => 'font-awesome-5-sharp-duotone',
		);
		foreach ( $sharp_flags as $gid => $flag ) {
			if ( $sharp_available[ $gid ] ) {
				$groups[ $gid ]['sets'][ $flag ] = array(
					'name'  => $groups[ $gid ]['label'],
					'label' => __( 'Enable', 'fl-builder' ),
					'type'  => 'core',
				);
			}
		}
	}

	/**
	 * Bucket an icon set into a display group. An active FA custom kit groups with
	 * Font Awesome; anything non-FA (uploaded sets, Foundation, Dashicons) falls to
	 * "Other". Sharp Duotone must be tested before Sharp since its key extends the
	 * Sharp prefix.
	 *
	 * @since 2.11
	 * @param string $key The set key.
	 * @param array  $set The registered set data.
	 * @return string Group id.
	 */
	static private function display_group_for_set( $key, $set ) {
		if ( 0 === strpos( $key, 'font-awesome-5-sharp-duotone-' ) ) {
			return 'fa-sharp-duo';
		}
		if ( 0 === strpos( $key, 'font-awesome-5-sharp-' ) ) {
			return 'fa-sharp';
		}
		if ( 'font-awesome-kit' === $key || 0 === strpos( $key, 'font-awesome-5-' ) ) {
			return 'fa';
		}
		return 'other';
	}

	/**
	 * Shorten an FA set's label for grouped display by dropping the group prefix
	 * and the "(pro only)" suffix (e.g. "Font Awesome Sharp Solid (pro only)" ->
	 * "Solid"). Non-FA sets keep their full name.
	 *
	 * @since 2.11
	 * @param string $key         The set key.
	 * @param string $name        The full set name.
	 * @param string $group_label The display label of the set's group.
	 * @return string
	 */
	static private function short_set_label( $key, $name, $group_label ) {
		if ( 0 !== strpos( $key, 'font-awesome-5-' ) ) {
			return $name;
		}
		$short = preg_replace( '/\s*\(pro only\)\s*$/i', '', $name );
		if ( 0 === strpos( $short, $group_label . ' ' ) ) {
			$short = substr( $short, strlen( $group_label ) + 1 );
		}
		return '' !== $short ? $short : $name;
	}
}
