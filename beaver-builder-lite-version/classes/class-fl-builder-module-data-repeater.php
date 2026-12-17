<?php

/**
 * Helper class for module data repeater.
 *
 * @since 2.9
 */
final class FLBuilderModuleDataRepeater {

	/**
	 * The data source for retrieving information
	 *
	 * @since 2.9
	 * @access private
	 * @var string
	 */
	private $data_source;

	/**
	 * Module Settings.
	 *
	 * @since 2.9
	 * @access private
	 * @var array $settings
	 */
	private $settings;

	/**
	 * Query data associated with data source
	 *
	 * @since 2.9
	 * @access private
	 * @var object $query
	 */
	private $query;

	/**
	 * The initial global post for this page before the
	 * query is run. Used to reset the post on cleanup.
	 *
	 * @since 2.9
	 * @access private
	 * @var object $initial_post
	 */
	private $initial_post;

	/**
	 * Whether before_posts has fired without a matching cleanup yet.
	 *
	 * @since 2.12
	 * @var bool
	 */
	private $posts_open = false;

	/**
	 * Repeater constructor for initializing the class instance with settings.
	 *
	 * @since 2.9
	 * @param array $settings An array of settings for this instance.
	 * @return void
	 */
	public function __construct( $settings ) {

		$this->settings = $settings;
		$this->_set_data_source();
		$this->_load_data();
	}

	/**
	 * Set the data source based on selected settings and ACF availability.
	 *
	 * @since 2.9
	 * @return void
	 */
	private function _set_data_source() {

		if ( ! isset( $this->settings->data_source ) ) {
			$this->data_source = 'custom_query';
		} elseif ( 'acf_repeater' === $this->settings->data_source && ! function_exists( 'the_field' ) ) {
			$this->data_source = 'custom_query';
		} elseif ( 'acf_relationship' === $this->settings->data_source ) {
			$this->data_source = 'custom_query';
		} else {
			$this->data_source = $this->settings->data_source;
		}
		/**
		 * @see fl_builder_module_data_repeater_data_source
		 */
		$this->data_source = apply_filters( 'fl_builder_module_data_repeater_data_source', $this->data_source, $this->settings );
	}

	/**
	 * Load data based on the specified data source.
	 *
	 * @since 2.9
	 * @access private
	 * @return void
	 */
	private function _load_data() {
		global $post;
		switch ( $this->data_source ) {
			case 'custom_query':
			case 'main_query':
				$this->initial_post = $post;
				$this->query        = FLBuilderLoop::query( $this->settings );
				/**
				 * Fires before the data repeater iterates over a post query result.
				 */
				do_action( 'fl_builder_module_data_repeater_before_posts', $this );
				$this->posts_open = true;
				break;
			case 'taxonomy_query':
				$this->query = FLBuilderLoop::query( $this->settings );
				break;
			default:
				/**
				 * Custom query object used by the data repeater when the data source is not a built-in query type.
				 */
				$this->query = apply_filters( 'fl_builder_module_data_repeater_query', $this->query, $this->settings );
				break;
		}
	}

	/**
	 * Check if the current data source has items.
	 *
	 * @since 2.9
	 * @return bool True if items exist, false otherwise.
	 */
	public function has_items() {

		$has_items = false;

		switch ( $this->data_source ) {
			case 'custom_query':
			case 'main_query':
				$has_items = $this->query->have_posts();
				break;

			case 'taxonomy_query':
				$has_items = $this->query->have_terms();
				break;

			case 'acf_repeater':
				$repeater_key = $this->settings->acf_repeater_key;
				if ( $this->is_acf_option_field( $repeater_key ) ) {
					$has_items = have_rows( $repeater_key, 'option' );
				} else {
					$has_items = have_rows( $repeater_key );
				}
				break;
		}
		/**
		 * @see fl_builder_module_data_repeater_has_items
		 */
		return apply_filters( 'fl_builder_module_data_repeater_has_items', $has_items, $this );
	}

	/**
	 * Setup the current item based on the data source.
	 *
	 * @since 2.9
	 * @return void
	 */
	public function setup_item() {
		/**
		 * @see fl_builder_module_data_repeater_setup_item_before
		 */
		do_action( 'fl_builder_module_data_repeater_setup_item_before', $this );

		switch ( $this->data_source ) {

			case 'custom_query':
			case 'main_query':
				$this->query->the_post();
				break;

			case 'taxonomy_query':
				$this->query->the_term();
				break;

			case 'acf_repeater':
				the_row();
				break;
		}
		/**
		 * @see fl_builder_module_data_repeater_setup_item_after
		 */
		do_action( 'fl_builder_module_data_repeater_setup_item_after', $this );
	}

	/**
	 * Checks if the current data source supports pagination.
	 *
	 * @since 2.9
	 * @return bool Whether pagination is supported for the current data source.
	 */
	public function can_paginate() {

		$can_paginate = false;

		switch ( $this->data_source ) {
			case 'custom_query':
			case 'main_query':
				$can_paginate = $this->has_pages();
				break;
		}
		/**
		 * @see fl_builder_module_data_repeater_can_paginate
		 */
		return apply_filters( 'fl_builder_module_data_repeater_can_paginate', $can_paginate, $this );
	}

	/**
	 * Handle pagination based on the selected data source.
	 *
	 * @since 2.9
	 * @return void
	 */
	public function pagination() {

		switch ( $this->data_source ) {
			case 'custom_query':
			case 'main_query':
				FLBuilderLoop::pagination( $this->query );
				break;
		}
	}

	/**
	 * Checks if the query has more than one page.
	 *
	 * @since 2.10
	 * @return bool
	 */
	public function has_pages() {

		return isset( $this->query->max_num_pages ) && $this->query->max_num_pages > 1;
	}

	/**
	 * Cleanup function to reset post data after custom or main query.
	 *
	 * @since 2.9
	 * @return void
	 */
	public function cleanup() {
		global $post;

		/**
		 * @see fl_builder_module_data_repeater_before_cleanup
		 */
		do_action( 'fl_builder_module_data_repeater_before_cleanup', $this );

		switch ( $this->data_source ) {
			case 'custom_query':
			case 'main_query':
				wp_reset_postdata();
				// setup_postdata() doesn't assign $post, and wp_reset_postdata() points it at the main query, which is wrong inside a nested loop.
				if ( $this->initial_post ) {
					$post = $this->initial_post;
					setup_postdata( $this->initial_post );
				}
				/**
				 * Fires after the data repeater has finished iterating over a post query result.
				 */
				do_action( 'fl_builder_module_data_repeater_after_posts', $this );
				$this->posts_open = false;
				break;
			case 'taxonomy_query':
				$this->query->reset_term_data();
				break;
		}
		/**
		 * @see fl_builder_module_data_repeater_after_cleanup
		 */
		do_action( 'fl_builder_module_data_repeater_after_cleanup', $this );
	}

	/**
	 * Fires after_posts for a repeater discarded without cleanup(), so listeners don't treat its loop as still running.
	 *
	 * @since 2.12
	 * @return void
	 */
	public function __destruct() {
		if ( ! $this->posts_open ) {
			return;
		}

		$this->posts_open = false;

		/** This action is documented in cleanup(). */
		do_action( 'fl_builder_module_data_repeater_after_posts', $this );
	}

	/**
	 * Get the settings for this repeater instance.
	 *
	 * @since 2.10
	 * @return object The settings object.
	 */
	public function get_settings() {
		return $this->settings;
	}

	/**
	 * Get the underlying query object for this repeater.
	 *
	 * @since 2.10
	 * @return object The query instance used by the repeater.
	 */
	public function get_query() {
		return $this->query;
	}

	/**
	 * Check whether an ACF field value is stored in the options page
	 * rather than the current post.
	 *
	 * @param string $key ACF field name or key.
	 * @return bool True if the field exists in options and not in the current post.
	 */
	public function is_acf_option_field( $key ) {
		global $post;
		$post_id = ( isset( $post ) && isset( $post->ID ) ) ? $post->ID : 0;
		if ( $post_id && ! empty( get_field( $key, $post_id ) ) ) {
			return false;
		}
		return ! empty( get_field( $key, 'option' ) );
	}
}
