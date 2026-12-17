<?php

/**
 * Handles working with CSS variables. Use the `:root` registry (`register()`)
 * when a var has one value per page, and the node scope (`register_node_var()`)
 * when each node instance, duplicate, or loop render needs its own value.
 *
 * @since 2.9
 */
final class FLBuilderCSSVars {

	/**
	 * An array of registered CSS vars to output.
	 *
	 * @since 2.9
	 * @var array $registry
	 */
	static private $registry = [];

	/**
	 * Initialize hooks.
	 *
	 * @since 2.9
	 * @return void
	 */
	static public function init() {
		add_action( 'wp_head', __CLASS__ . '::render' );

		// Type-specific filters run after custom wrapper attributes, which would otherwise replace our style.
		add_filter( 'fl_builder_row_attributes', __CLASS__ . '::filter_node_attributes', 10, 2 );
		add_filter( 'fl_builder_column_group_attributes', __CLASS__ . '::filter_node_attributes', 10, 2 );
		add_filter( 'fl_builder_column_attributes', __CLASS__ . '::filter_node_attributes', 10, 2 );
		add_filter( 'fl_builder_module_attributes', __CLASS__ . '::filter_node_attributes', 10, 2 );
	}

	/**
	 * Render CSS vars into the head tag.
	 *
	 * @since 2.9
	 * @return void
	 */
	static public function render() {
		$output = '';

		if ( empty( self::$registry ) ) {
			return;
		}

		foreach ( self::$registry as $key => $value ) {
			$output .= "\t$key: $value;\n";
		}

		echo "<style>\n:root {\n{$output}}\n</style>";
	}

	/**
	 * Add a CSS var to the `:root` registry. The first value registered
	 * for a key wins, so use this only for vars with one value per page.
	 *
	 * @since 2.9
	 * @param string $key
	 * @param string $value
	 * @return void
	 */
	static public function register( $key, $value ) {
		if ( ! isset( self::$registry[ $key ] ) ) {
			self::$registry[ $key ] = $value;
		}
	}

	/**
	 * Store a CSS var on a node's runtime settings so it prints in that node's
	 * style attribute. Use this when the value differs per node instance or render.
	 *
	 * @since TBD
	 * @param object $settings The connected settings object for a node.
	 * @param string $key The var name, including the `--` prefix.
	 * @param string $value The var value. Unsafe values are stored as `initial`.
	 * @return void
	 */
	static public function register_node_var( object $settings, string $key, string $value ): void {
		if ( ! preg_match( '/^--[a-z0-9_-]+$/', $key ) ) {
			_doing_it_wrong( __METHOD__, esc_html( "Invalid CSS var name: $key" ), 'TBD' );
			return;
		}

		$is_unsafe = '' === trim( $value ) || preg_match( '/[;{}<]/', $value );
		$vars      = isset( $settings->_fl_css_vars ) ? (array) $settings->_fl_css_vars : [];

		$vars[ $key ]           = $is_unsafe ? 'initial' : trim( $value );
		$settings->_fl_css_vars = $vars;
	}

	/**
	 * Merge a node's registered CSS vars into its style attribute.
	 *
	 * @since TBD
	 * @param array  $attrs The node's HTML attributes.
	 * @param object $node The node being rendered.
	 * @return array
	 */
	static public function filter_node_attributes( array $attrs, object $node ): array {
		$vars = isset( $node->settings->_fl_css_vars ) ? (array) $node->settings->_fl_css_vars : [];

		if ( empty( $vars ) ) {
			return $attrs;
		}

		$declarations = [];

		foreach ( $vars as $key => $value ) {
			$declarations[] = esc_attr( "$key: $value;" );
		}

		$declarations = implode( ' ', $declarations );
		$style        = isset( $attrs['style'] ) ? $attrs['style'] : '';

		if ( is_array( $style ) ) {
			$style[] = $declarations;
		} elseif ( '' !== trim( (string) $style ) ) {
			$style = rtrim( $style, "; \t\n" ) . '; ' . $declarations;
		} else {
			$style = $declarations;
		}

		$attrs['style'] = $style;

		return $attrs;
	}
}

FLBuilderCSSVars::init();
