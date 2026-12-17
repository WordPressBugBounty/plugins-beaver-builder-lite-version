<?php

/**
 * Handles logic for the admin settings page.
 *
 * @since 1.0
 */
final class FLBuilderAdminSettings {

	/**
	 * Holds any errors that may arise from
	 * saving admin settings.
	 *
	 * @since 1.0
	 * @var array $errors
	 */
	static public $errors = array();

	private static $registered_settings = array();

	private static $global_settings = array(
		'_fl_builder_post_types',
		'_fl_builder_enabled_modules',
		'_fl_builder_enabled_blocks',
		'_fl_builder_enabled_templates',
		'_fl_builder_enabled_icons',
		'_fl_builder_user_access',
		'_fl_builder_enable_fa_pro',
		'_fl_builder_kit_fa_pro',
		'_fl_builder_cache_plugins',
		'_fl_builder_branding',
		'_fl_builder_branding_icon',
		'_fl_builder_theme_branding',
		'_fl_builder_help_button',
	);

	/**
	 * Initializes the admin settings.
	 *
	 * @since 1.0
	 * @return void
	 */
	static public function init() {
		add_action( 'init', __CLASS__ . '::init_hooks', 11 );
		add_action( 'wp_ajax_fl_welcome_submit', array( 'FLBuilderAdminSettings', 'welcome_submit' ) );
		add_action( 'wp_ajax_fl_module_toggle', array( __CLASS__, 'ajax_module_toggle' ) );
		add_action( 'wp_ajax_fl_block_toggle', array( __CLASS__, 'ajax_block_toggle' ) );
		add_action( 'wp_ajax_fl_post_type_toggle', array( __CLASS__, 'ajax_post_type_toggle' ) );
		add_action( 'wp_ajax_fl_post_types_save', array( __CLASS__, 'ajax_post_types_save' ) );
		add_action( 'wp_ajax_fl_icon_set_toggle', array( __CLASS__, 'ajax_icon_set_toggle' ) );
		add_action( 'wp_ajax_fl_fa_pro_toggle', array( __CLASS__, 'ajax_fa_pro_toggle' ) );
		add_action( 'wp_ajax_fl_debug_toggle', array( __CLASS__, 'ajax_debug_toggle' ) );
		add_action( 'wp_ajax_fl_release_channel', array( __CLASS__, 'ajax_release_channel' ) );
		add_action( 'wp_ajax_fl_clear_cache', array( __CLASS__, 'ajax_clear_cache' ) );
		add_action( 'wp_ajax_fl_user_access_save', array( __CLASS__, 'ajax_user_access_save' ) );
		// register global settings
		self::register_settings();
	}

	/**
	 * @since 2.6
	 */
	private static function register_settings() {
		foreach ( self::$global_settings as $setting ) {
			self::register_setting( $setting );
		}
	}

	/**
	 * @since 2.6
	 */
	public static function register_setting( $key ) {
		self::$registered_settings[] = $key;
	}

	/**
	 * @since 2.6
	 */
	public static function registered_settings() {
		return self::$registered_settings;
	}

	/**
	 * AJAX callback for welcome email subscription form.
	 * @since 2.2.2
	 */
	static public function welcome_submit() {

		if ( ! empty( $_POST ) && wp_verify_nonce( $_POST['_wpnonce'], 'welcome_submit' ) ) {

			$url = 'http://services.wpbeaverbuilder.com/drip/subscribe.php';

			$url = add_query_arg( array(
				'name'  => $_POST['name'],
				'email' => $_POST['email'],
			), $url );

			$response = wp_remote_get( $url );
			$body     = $response['body'];
			if ( '1' === $body ) {
				$args = array(
					'message' => __( 'Thank you!', 'fl-builder' ),
				);
				update_user_meta( get_current_user_id(), '_fl_welcome_subscribed', '1' );
				wp_send_json_success( $args );
			}
		} else {
			$args = array(
				'message' => __( 'Error submitting.', 'fl-builder' ),
			);
			wp_send_json_error( $args );
		}
	}

	/**
	 * AJAX handler to toggle a single module on or off.
	 *
	 * @since 2.11
	 */
	static public function ajax_module_toggle() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'modules' ) ) {
			wp_send_json_error();
		}

		if ( ! current_user_can( FLBuilderAdmin::admin_settings_capability() ) ) {
			wp_send_json_error();
		}

		$module  = sanitize_text_field( $_POST['module'] );
		$enabled = 'true' === $_POST['enabled'];

		// Validate module against known modules.
		if ( 'all' !== $module && ! array_key_exists( $module, FLBuilderModel::$modules ) ) {
			wp_send_json_error();
		}

		$current = FLBuilderModel::get_admin_settings_option( '_fl_builder_enabled_modules', true );

		if ( ! is_array( $current ) ) {
			$current = FLBuilderModel::get_default_enabled_modules();
		}

		// Handle "all" toggle
		if ( 'all' === $module ) {
			if ( $enabled ) {
				$current   = array_keys( FLBuilderModel::$modules );
				$current[] = 'all';
			} else {
				// Disable all modules. An empty array is a valid, explicit state (#5604).
				$current = array();
			}
		} else {
			// Remove "all" from array since we're toggling individually
			$current = array_diff( $current, array( 'all' ) );

			if ( $enabled && ! in_array( $module, $current ) ) {
				$current[] = $module;
			} elseif ( ! $enabled ) {
				$current = array_diff( $current, array( $module ) );
			}

			// Check if all modules are now enabled — re-add "all"
			$all_modules = array_keys( FLBuilderModel::$modules );
			if ( ! array_diff( $all_modules, $current ) ) {
				$current[] = 'all';
			}
		}

		$current = array_values( $current );
		FLBuilderModel::update_admin_settings_option( '_fl_builder_enabled_modules', $current, true, false, self::is_network_admin_ajax_request() );

		wp_send_json_success();
	}

	/**
	 * AJAX handler for toggling a block on or off.
	 *
	 * @since 2.11
	 * @return void
	 */
	static public function ajax_block_toggle() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'blocks' ) ) {
			wp_send_json_error();
		}

		if ( ! current_user_can( FLBuilderAdmin::admin_settings_capability() ) ) {
			wp_send_json_error();
		}

		$block   = sanitize_text_field( $_POST['module'] );
		$enabled = 'true' === $_POST['enabled'];

		// Validate block against known block editor modules.
		if ( 'all' !== $block && ! array_key_exists( $block, FLBuilderModuleBlocks::get_block_editor_modules() ) ) {
			wp_send_json_error();
		}

		$current = FLBuilderModel::get_admin_settings_option( '_fl_builder_enabled_blocks', true );

		// Unset means no blocks enabled, matching get_enabled_block_editor_modules(),
		// and a saved empty array is an explicit "all off" that must not reseed (#5604).
		if ( ! is_array( $current ) ) {
			$current = array();
		}

		// Handle "all" toggle
		if ( 'all' === $block ) {
			if ( $enabled ) {
				$current   = array_keys( FLBuilderModuleBlocks::get_block_editor_modules() );
				$current[] = 'all';
			} else {
				$current = array();
			}
		} else {
			// Remove "all" from array since we're toggling individually
			$current = array_diff( $current, array( 'all' ) );

			if ( $enabled && ! in_array( $block, $current ) ) {
				$current[] = $block;
			} elseif ( ! $enabled ) {
				$current = array_diff( $current, array( $block ) );
			}

			// Check if all blocks are now enabled — re-add "all"
			$all_blocks = array_keys( FLBuilderModuleBlocks::get_block_editor_modules() );
			if ( ! array_diff( $all_blocks, $current ) ) {
				$current[] = 'all';
			}
		}

		$current = array_values( $current );
		FLBuilderModel::update_admin_settings_option( '_fl_builder_enabled_blocks', $current, true, false, self::is_network_admin_ajax_request() );

		wp_send_json_success();
	}

	/**
	 * AJAX handler for toggling a post type on or off.
	 *
	 * @since 2.11
	 * @return void
	 */
	static public function ajax_post_type_toggle() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'post-types' ) ) {
			wp_send_json_error();
		}

		if ( ! current_user_can( FLBuilderAdmin::admin_settings_capability() ) ) {
			wp_send_json_error();
		}

		$post_type = sanitize_text_field( $_POST['module'] );
		$enabled   = 'true' === $_POST['enabled'];

		// Validate post type exists.
		if ( ! post_type_exists( $post_type ) ) {
			wp_send_json_error();
		}

		$current = FLBuilderModel::get_admin_settings_option( '_fl_builder_post_types', true );

		if ( ! $current || ! is_array( $current ) ) {
			$current = array( 'page', 'post' );
		}

		if ( $enabled && ! in_array( $post_type, $current ) ) {
			$current[] = $post_type;
		} elseif ( ! $enabled ) {
			$current = array_diff( $current, array( $post_type ) );
		}

		$current = array_values( $current );
		FLBuilderModel::update_admin_settings_option( '_fl_builder_post_types', $current, true, true, self::is_network_admin_ajax_request() );

		wp_send_json_success();
	}

	/**
	 * AJAX handler for saving the Network Admin post types list.
	 *
	 * The Network Admin screen is a comma separated text field rather than the
	 * per-site toggle grid, so it saves the whole list in one call.
	 *
	 * @since 2.12
	 * @return void
	 */
	static public function ajax_post_types_save() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'post-types' ) ) {
			wp_send_json_error();
		}

		if ( ! current_user_can( FLBuilderAdmin::admin_settings_capability() ) ) {
			wp_send_json_error();
		}

		// The text field only renders in the Network Admin, so a request that
		// can't prove it came from there has nothing to save here.
		if ( ! self::is_network_admin_ajax_request() ) {
			wp_send_json_error();
		}

		$value      = isset( $_POST['value'] ) && is_string( $_POST['value'] ) ? $_POST['value'] : '';
		$post_types = self::parse_post_types_list( $value );

		FLBuilderModel::update_admin_settings_option( '_fl_builder_post_types', $post_types, true, true, true );

		wp_send_json_success();
	}

	/**
	 * AJAX handler for toggling an icon set on or off.
	 *
	 * @since 2.11
	 * @return void
	 */
	static public function ajax_icon_set_toggle() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'icons' ) ) {
			wp_send_json_error();
		}

		if ( ! current_user_can( FLBuilderAdmin::admin_settings_capability() ) ) {
			wp_send_json_error();
		}

		$icon_set = sanitize_text_field( $_POST['icon_set'] );
		$enabled  = 'true' === $_POST['enabled'];

		// Validate against the toggles the settings UI actually renders. The Sharp
		// families appear as single flag keys (not their per-weight sets), so the
		// display groups -- not get_sets() -- are the source of valid toggle keys.
		$valid_sets = array();
		foreach ( FLBuilderIconsDisplayGroups::get_display_groups_for_current_site() as $group ) {
			$valid_sets = array_merge( $valid_sets, array_keys( $group['sets'] ) );
		}
		if ( ! in_array( $icon_set, $valid_sets, true ) ) {
			wp_send_json_error();
		}

		$current = FLBuilderModel::get_enabled_icons();

		if ( $enabled && ! in_array( $icon_set, $current ) ) {
			$current[] = $icon_set;
		} elseif ( ! $enabled ) {
			$current = array_diff( $current, array( $icon_set ) );
		}

		$current = array_values( $current );
		self::update_enabled_icons( $current, self::is_network_admin_ajax_request() );

		wp_send_json_success();
	}

	/**
	 * AJAX handler for toggling Font Awesome Pro on or off.
	 *
	 * @since 2.11
	 * @return void
	 */
	static public function ajax_fa_pro_toggle() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'icons' ) ) {
			wp_send_json_error();
		}

		if ( ! current_user_can( FLBuilderAdmin::admin_settings_capability() ) ) {
			wp_send_json_error();
		}

		$enabled = 'true' === $_POST['enabled'];
		FLBuilderUtils::update_option( '_fl_builder_enable_fa_pro', $enabled, true );
		do_action( 'fl_builder_fa_pro_save', $enabled );

		wp_send_json_success();
	}

	/**
	 * AJAX handler for toggling debug mode on or off.
	 *
	 * @since 2.11
	 * @return void
	 */
	static public function ajax_debug_toggle() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'debug' ) ) {
			wp_send_json_error();
		}

		if ( ! current_user_can( FLBuilderAdmin::admin_settings_capability() ) ) {
			wp_send_json_error();
		}

		$enabled   = 'true' === $_POST['enabled'];
		$is_active = get_transient( 'fl_debug_mode' );

		if ( $enabled && ! $is_active ) {
			set_transient( 'fl_debug_mode', wp_generate_password( 32, false ), 172800 );
			update_option( 'fl_debug_mode', true );
		} elseif ( ! $enabled && $is_active ) {
			delete_transient( 'fl_debug_mode' );
			update_option( 'fl_debug_mode', false );
		}

		$data = array( 'debug_active' => $enabled );

		if ( $enabled ) {
			$token      = get_transient( 'fl_debug_mode' );
			$expire_opt = get_option( '_transient_timeout_fl_debug_mode' );
			$datetime1  = new \DateTime( 'now' );
			$datetime2  = new \DateTime( gmdate( 'Y-m-d H:i:s', $expire_opt ) );
			$interval   = $datetime1->diff( $datetime2 );

			$data['debug_url']    = add_query_arg( array( 'fldebug' => $token ), site_url() );
			$data['debug_expiry'] = $interval->format( '%d days %h hours %i minutes' );
		}

		wp_send_json_success( $data );
	}

	/**
	 * AJAX handler for changing the release channel.
	 *
	 * @since 2.11
	 * @return void
	 */
	static public function ajax_release_channel() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'beta' ) ) {
			wp_send_json_error();
		}

		if ( ! current_user_can( FLBuilderAdmin::admin_settings_capability() ) ) {
			wp_send_json_error();
		}

		$channel = isset( $_POST['channel'] ) ? sanitize_text_field( $_POST['channel'] ) : 'stable';

		FLBuilderUtils::update_option( 'fl_beta_updates', in_array( $channel, array( 'beta', 'alpha' ), true ), true );
		FLBuilderUtils::update_option( 'fl_alpha_updates', 'alpha' === $channel, true );

		wp_send_json_success( array( 'channel' => $channel ) );
	}

	/**
	 * Adds the admin menu and enqueues CSS/JS if we are on
	 * the builder admin settings page.
	 *
	 * @since 1.0
	 * @return void
	 */
	static public function init_hooks() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_menu', __CLASS__ . '::menu' );

		if ( isset( $_REQUEST['page'] ) && 'fl-builder-settings' == $_REQUEST['page'] ) {
			add_action( 'admin_enqueue_scripts', __CLASS__ . '::styles_scripts' );
			add_filter( 'admin_footer_text', array( __CLASS__, '_filter_admin_footer_text' ) );
			self::save();
		}
	}

	/**
	 * Enqueues the needed CSS/JS for the builder's admin settings page.
	 *
	 * @since 1.0
	 * @return void
	 */
	static public function styles_scripts() {
		// Styles
		wp_enqueue_style( 'fl-builder-admin-settings', FLBuilder::plugin_url() . 'css/fl-builder-admin-settings.css', array(), FL_BUILDER_VERSION );
		wp_enqueue_style( 'jquery-multiselect', FLBuilder::plugin_url() . 'css/jquery.multiselect.css', array(), FL_BUILDER_VERSION );
		wp_enqueue_style( 'fl-jquery-tiptip', FLBuilder::plugin_url() . 'css/jquery.tiptip.css', array(), FL_BUILDER_VERSION );
		wp_enqueue_style( 'fl-admin-notify', FLBuilder::plugin_url() . 'css/simple-notify.min.css', array(), FL_BUILDER_VERSION );

		if ( FLBuilder::fa5_pro_enabled() ) {
			if ( '' !== get_option( '_fl_builder_kit_fa_pro' ) ) {
				wp_enqueue_script( 'fa5-kit', get_option( '_fl_builder_kit_fa_pro' ) );
			} else {
				wp_register_style( 'font-awesome-5', FLBuilder::get_fa5_url() );
				wp_enqueue_style( 'font-awesome-5' );
			}
		}
		// Scripts
		wp_enqueue_script( 'fl-builder-admin-settings', FLBuilder::plugin_url() . 'js/fl-builder-admin-settings.js', array( 'fl-jquery-tiptip' ), FL_BUILDER_VERSION );
		wp_enqueue_script( 'jquery-actual', FLBuilder::plugin_url() . 'js/libs/jquery.actual.min.js', array( 'jquery' ), FL_BUILDER_VERSION );
		wp_enqueue_script( 'jquery-multiselect', FLBuilder::plugin_url() . 'js/libs/jquery.multiselect.js', array( 'jquery' ), FL_BUILDER_VERSION );
		wp_enqueue_script( 'fl-jquery-tiptip', FLBuilder::plugin_url() . 'js/libs/jquery.tiptip.min.js', array( 'jquery' ), FL_BUILDER_VERSION, true );
		wp_enqueue_script( 'fl-admin-notify', FLBuilder::plugin_url() . 'js/libs/simple-notify.min.js', array(), FL_BUILDER_VERSION );
		// Media Uploader
		wp_enqueue_media();
	}

	/**
	 * Renders the admin settings menu.
	 *
	 * @since 1.0
	 * @return void
	 */
	static public function menu() {
		if ( FLBuilderAdmin::current_user_can_access_settings() ) {

			$title = FLBuilderModel::get_branding();
			$cap   = FLBuilderAdmin::admin_settings_capability();
			$slug  = 'fl-builder-settings';
			$func  = __CLASS__ . '::render';

			add_submenu_page( 'options-general.php', $title, $title, $cap, $slug, $func );
		}
	}

	/**
	 * Renders the admin settings.
	 *
	 * @since 1.0
	 * @return void
	 */
	static public function render() {
		include FL_BUILDER_DIR . 'includes/admin-settings-js-config.php';
		include FL_BUILDER_DIR . 'includes/admin-settings.php';
	}

	/**
	 * Renders the page class for network installs and single site installs.
	 *
	 * @since 1.0
	 * @return void
	 */
	static public function render_page_class() {
		if ( self::multisite_support() ) {
			echo 'fl-settings-network-admin';
		} else {
			echo 'fl-settings-single-install';
		}
	}

	/**
	 * Renders the admin settings page heading.
	 *
	 * @since 1.0
	 * @return void
	 */
	static public function render_page_heading() {
		$icon = FLBuilderModel::get_branding_icon();
		$name = FLBuilderModel::get_branding();

		if ( ! empty( $icon ) ) {
			echo '<img role="presentation" src="' . $icon . '" />';
		}
		/* translators: %s: label of the item whose settings are being shown */
		echo '<span>' . sprintf( __( '%s Settings', 'fl-builder' ), FLBuilderModel::get_branding() ) . '</span>';
	}

	/**
	 * Renders the update message.
	 *
	 * @since 1.0
	 * @return void
	 */
	static public function render_update_message() {
		if ( ! empty( self::$errors ) ) {
			foreach ( self::$errors as $message ) {
				echo '<div class="error"><p>' . $message . '</p></div>';
			}
		} elseif ( ! empty( $_POST ) && ! isset( $_POST['email'] ) ) {
			echo '<div class="updated"><p>' . __( 'Settings updated!', 'fl-builder' ) . '</p></div>';
		}
	}

	/**
	 * Renders the nav items for the admin settings menu.
	 *
	 * @since 1.0
	 * @return void
	 */
	static public function render_nav_items() {
		/**
		 * Builder admin nav items
		 * @see fl_builder_admin_settings_nav_items
		 */
		$item_data = apply_filters( 'fl_builder_admin_settings_nav_items', array(
			'welcome'       => array(
				'title'    => __( 'Welcome', 'fl-builder' ),
				'show'     => ! FLBuilderModel::is_white_labeled() && ( is_network_admin() || ! self::multisite_support() ),
				'priority' => 50,
			),
			'license'       => array(
				'title'    => __( 'License', 'fl-builder' ),
				'show'     => ( is_network_admin() || ! self::multisite_support() ),
				'priority' => 100,
			),
			'upgrade'       => array(
				'title'    => __( 'Upgrade', 'fl-builder' ),
				'show'     => FL_BUILDER_LITE === true,
				'priority' => 200,
			),
			'modules'       => array(
				'title'    => __( 'Modules', 'fl-builder' ),
				'show'     => true,
				'priority' => 300,
			),
			'blocks'        => array(
				'title'    => __( 'Blocks', 'fl-builder' ),
				'show'     => true,
				'priority' => 310,
			),
			'post-types'    => array(
				'title'    => __( 'Post Types', 'fl-builder' ),
				'show'     => true,
				'priority' => 400,
			),
			'user-access'   => array(
				'title'    => __( 'User Access', 'fl-builder' ),
				'show'     => true,
				'priority' => 500,
			),
			'icons'         => array(
				'title'    => __( 'Icons', 'fl-builder' ),
				'show'     => FL_BUILDER_LITE !== true,
				'priority' => 600,
			),
			'tools'         => array(
				'title'    => __( 'Tools', 'fl-builder' ),
				'show'     => true,
				'priority' => 700,
			),
			'advanced'      => array(
				'title'    => __( 'Advanced', 'fl-builder' ),
				'show'     => true,
				'priority' => 750,
			),
			'import-export' => array(
				'title'    => __( 'Import / Export', 'fl-builder' ),
				'show'     => true,
				'priority' => 800,
			),
		) );

		$sorted_data = array();

		if ( is_network_admin() ) {
			unset( $item_data['advanced'] );
		}

		foreach ( $item_data as $key => $data ) {
			$priority                 = self::check_priority( $data['priority'], $sorted_data );
			$data['key']              = $key;
			$sorted_data[ $priority ] = $data;
		}

		ksort( $sorted_data );

		foreach ( $sorted_data as $data ) {
			if ( $data['show'] ) {
				echo '<li><a href="#' . $data['key'] . '">' . $data['title'] . '</a></li>';
			}
		}
	}

	/**
	 * @since 2.7
	 */
	static public function check_priority( $priority, $sorted_data ) {
		if ( isset( $sorted_data[ $priority ] ) ) {
			$priority = self::check_priority( $priority + 1, $sorted_data );
		}
		return $priority;
	}

	/**
	 * Renders the admin settings forms.
	 *
	 * @since 1.0
	 * @return void
	 */
	static public function render_forms() {
		// Welcome
		if ( ! FLBuilderModel::is_white_labeled() && ( is_network_admin() || ! self::multisite_support() ) ) {
			self::render_form( 'welcome' );
		}

		// License
		if ( is_network_admin() || ! self::multisite_support() ) {
			self::render_form( 'license' );
		}

		// Upgrade
		if ( FL_BUILDER_LITE === true ) {
			self::render_form( 'upgrade' );
		}

		// Modules
		self::render_form( 'modules' );

		// Blocks
		self::render_form( 'blocks' );

		// Post Types
		self::render_form( 'post-types' );

		// Icons
		self::render_form( 'icons' );

		// User Access
		self::render_form( 'user-access' );

		// Tools
		self::render_form( 'tools' );

		self::render_form( 'advanced' );

		self::render_form( 'import-export' );

		/**
		 * Let extensions hook into form rendering.
		 * @see fl_builder_admin_settings_render_forms
		 */
		do_action( 'fl_builder_admin_settings_render_forms' );
	}

	/**
	 * Renders an admin settings form based on the type specified.
	 *
	 * @since 1.0
	 * @param string $type The type of form to render.
	 * @return void
	 */
	static public function render_form( $type ) {
		if ( self::has_support( $type ) ) {
			include FL_BUILDER_DIR . 'includes/admin-settings-' . $type . '.php';
		}
	}

	/**
	 * Renders the action for a form.
	 *
	 * @since 1.0
	 * @param string $type The type of form being rendered.
	 * @return void
	 */
	static public function render_form_action( $type = '' ) {
		if ( is_network_admin() ) {
			echo network_admin_url( '/settings.php?page=fl-builder-multisite-settings#' . $type );
		} else {
			echo admin_url( '/options-general.php?page=fl-builder-settings#' . $type );
		}
	}

	/**
	 * Returns the action for a form.
	 *
	 * @since 1.0
	 * @param string $type The type of form being rendered.
	 * @return string The URL for the form action.
	 */
	static public function get_form_action( $type = '' ) {
		if ( is_network_admin() ) {
			return network_admin_url( '/settings.php?page=fl-builder-multisite-settings#' . $type );
		} else {
			return admin_url( '/options-general.php?page=fl-builder-settings#' . $type );
		}
	}

	/**
	 * Checks to see if a settings form is supported.
	 *
	 * @since 1.0
	 * @param string $type The type of form to check.
	 * @return bool
	 */
	static public function has_support( $type ) {
		return file_exists( FL_BUILDER_DIR . 'includes/admin-settings-' . $type . '.php' );
	}

	/**
	 * Checks to see if multisite is supported.
	 *
	 * @since 1.0
	 * @return bool
	 */
	static public function multisite_support() {
		return is_multisite() && class_exists( 'FLBuilderMultisiteSettings' );
	}

	/**
	 * Whether an admin-ajax request originated from the Network Admin settings screen.
	 *
	 * is_network_admin() is always false inside admin-ajax.php (WP_NETWORK_ADMIN is only
	 * set by wp-admin/network/admin.php's bootstrap, which ajax requests never go through),
	 * so callers that need to route a save to the network-wide site option must rely on a
	 * client-sent flag instead. That flag is only honored when the current user actually
	 * holds the network-level capability, so a subsite admin can't spoof it to overwrite
	 * the network-wide option.
	 *
	 * @since 2.11
	 * @return bool
	 */
	static public function is_network_admin_ajax_request() {
		return ! empty( $_POST['fl_network_admin'] ) && current_user_can( 'manage_network_options' );
	}

	/**
	 * Returns module slugs that fl_builder_enabled_modules filters force on even when nothing is saved, so the settings UI can show them as locked.
	 *
	 * @since 2.11.2
	 * @return array
	 */
	static public function get_locked_modules(): array {
		return array_values( (array) apply_filters( 'fl_builder_enabled_modules', array() ) );
	}

	/**
	 * Adds an error message to be rendered.
	 *
	 * @since 1.0
	 * @param string $message The error message to add.
	 * @return void
	 */
	static public function add_error( $message ) {
		self::$errors[] = $message;
	}

	/**
	 * Saves the admin settings.
	 *
	 * @since 1.0
	 * @return void
	 */
	static public function save() {
		// Only admins can save settings.
		if ( ! FLBuilderAdmin::current_user_can_access_settings() ) {
			return;
		}

		self::save_enabled_modules();
		self::save_enabled_blocks();
		self::save_enabled_post_types();
		self::save_enabled_icons();
		self::save_user_access();
		self::clear_cache();
		self::debug();
		self::global_edit();
		self::theme_code_edit();
		self::beta();
		self::uninstall();

		/**
		 * Let extensions hook into saving.
		 * @see fl_builder_admin_settings_save
		 */
		do_action( 'fl_builder_admin_settings_save' );
	}

	/**
	 * Saves the enabled modules.
	 *
	 * @since 1.0
	 * @access private
	 * @return void
	 */
	static private function save_enabled_modules() {
		if ( isset( $_POST['fl-modules-nonce'] ) && wp_verify_nonce( $_POST['fl-modules-nonce'], 'modules' ) ) {

			$modules = array();

			if ( isset( $_POST['fl-modules'] ) && is_array( $_POST['fl-modules'] ) ) {
				$modules = array_map( 'sanitize_text_field', $_POST['fl-modules'] );
			}

			FLBuilderModel::update_admin_settings_option( '_fl_builder_enabled_modules', $modules, true );
		}
	}

	/**
	 * Saves the enabled blocks.
	 *
	 * @since 2.9
	 * @access private
	 * @return void
	 */
	static private function save_enabled_blocks() {
		if ( isset( $_POST['fl-blocks-nonce'] ) && wp_verify_nonce( $_POST['fl-blocks-nonce'], 'blocks' ) ) {

			$blocks = array();

			if ( isset( $_POST['fl-blocks'] ) && is_array( $_POST['fl-blocks'] ) ) {
				$blocks = array_map( 'sanitize_text_field', $_POST['fl-blocks'] );
			}

			FLBuilderModel::update_admin_settings_option( '_fl_builder_enabled_blocks', $blocks, true );
		}
	}

	/**
	 * Saves the enabled post types.
	 *
	 * @since 1.0
	 * @access private
	 * @return void
	 */
	static private function save_enabled_post_types() {
		if ( isset( $_POST['fl-post-types-nonce'] ) && wp_verify_nonce( $_POST['fl-post-types-nonce'], 'post-types' ) ) {

			if ( is_network_admin() ) {
				$value      = isset( $_POST['fl-post-types'] ) && is_string( $_POST['fl-post-types'] ) ? $_POST['fl-post-types'] : '';
				$post_types = self::parse_post_types_list( $value );
			} else {

				$post_types = array();

				if ( isset( $_POST['fl-post-types'] ) && is_array( $_POST['fl-post-types'] ) ) {
					$post_types = array_map( 'sanitize_text_field', $_POST['fl-post-types'] );
				}
			}

			FLBuilderModel::update_admin_settings_option( '_fl_builder_post_types', $post_types, true, true );
		}
	}

	/**
	 * Parses the Network Admin post types text field into an array of slugs.
	 *
	 * Empties and duplicates are dropped so a trailing comma or a type the
	 * fl_builder_post_types filter also adds can't accumulate in the option.
	 *
	 * @since 2.12
	 * @param string $value A comma separated list of post type slugs.
	 * @return array
	 */
	static private function parse_post_types_list( string $value ): array {
		$value      = sanitize_text_field( $value );
		$value      = str_replace( ' ', '', $value );
		$post_types = array_filter( explode( ',', $value ), 'strlen' );

		return array_values( array_unique( $post_types ) );
	}

	/**
	 * Saves the enabled icons.
	 *
	 * @since 1.0
	 * @access private
	 * @return void
	 */
	static private function save_enabled_icons() {
		if ( isset( $_POST['fl-icons-nonce'] ) && wp_verify_nonce( $_POST['fl-icons-nonce'], 'icons' ) ) {

			$enabled_icons = array();

			// Sanitize the enabled icons.
			if ( isset( $_POST['fl-enabled-icons'] ) && is_array( $_POST['fl-enabled-icons'] ) ) {
				$enabled_icons = array_map( 'sanitize_text_field', $_POST['fl-enabled-icons'] );
			}

			// Update the enabled sets.
			self::update_enabled_icons( $enabled_icons );

			// Enable pro?
			$enable_fa_pro = isset( $_POST['fl-enable-fa-pro'] ) ? true : false;
			FLBuilderUtils::update_option( '_fl_builder_enable_fa_pro', $enable_fa_pro, true );
			/**
			 * Fires after Font Awesome Pro settings are saved in the admin.
			 */
			do_action( 'fl_builder_fa_pro_save', $enable_fa_pro );
			// Update KIT url
			$kit_url = isset( $_POST['fl-fa-pro-kit'] ) ? $_POST['fl-fa-pro-kit'] : '';

			preg_match( '#https:\/\/.+\.js#', $kit_url, $match );

			if ( $kit_url && isset( $match[0] ) ) {
				FLBuilderUtils::update_option( '_fl_builder_kit_fa_pro', $match[0], true );
			} else {
				if ( ! $kit_url ) {
					delete_option( '_fl_builder_kit_fa_pro' );
					update_option( '_fl_builder_kit_fa_pro', '', true );
				} else {
					/* translators: %s: KIT url */
					self::add_error( sprintf( __( 'Invalid Kit Url: we were unable to determine the URL, code entered was %s', 'fl-builder' ), '<code>' . esc_html( $kit_url ) . '</code>' ) );
				}
			}

			// Delete a set?
			if ( ! empty( $_POST['fl-delete-icon-set'] ) ) {

				$sets  = FLBuilderIcons::get_sets();
				$key   = sanitize_text_field( $_POST['fl-delete-icon-set'] );
				$index = array_search( $key, $enabled_icons );

				if ( false !== $index ) {
					unset( $enabled_icons[ $index ] );
				}
				if ( isset( $sets[ $key ] ) ) {
					fl_builder_filesystem()->rmdir( $sets[ $key ]['path'], true );
					FLBuilderIcons::remove_set( $key );
				}
				/**
				 * After set is deleted.
				 * @see fl_builder_admin_settings_remove_icon_set
				 */
				do_action( 'fl_builder_admin_settings_remove_icon_set', $key );
			}

			// Upload a new set?
			if ( ! empty( $_POST['fl-new-icon-set'] ) ) {

				$dir = FLBuilderModel::get_cache_dir( 'icons' );
				$id  = (int) $_POST['fl-new-icon-set'];
				/**
				 * Icon upload path
				 * @see fl_builder_icon_set_upload_path
				 */
				$path = apply_filters( 'fl_builder_icon_set_upload_path', get_attached_file( $id ) );
				/**
				 * @see fl_builder_icon_set_new_path
				 */
				$new_path = apply_filters( 'fl_builder_icon_set_new_path', $dir['path'] . 'icon-' . time() . '/' );

				fl_builder_filesystem()->get_filesystem();

				/**
				 * Before set is unzipped.
				 * @see fl_builder_before_unzip_icon_set
				 */
				do_action( 'fl_builder_before_unzip_icon_set', $id, $path, $new_path );

				$unzipped = unzip_file( $path, $new_path );

				// unzip returned a WP_Error
				if ( is_wp_error( $unzipped ) ) {
					/* translators: %s: unzip error message */
					self::add_error( sprintf( __( 'Unzip Error: %s', 'fl-builder' ), $unzipped->get_error_message() ) );
					return;
				}

				// Unzip failed.
				if ( ! $unzipped ) {
					self::add_error( __( 'Error! Could not unzip file.', 'fl-builder' ) );
					return;
				}

				// Move files if unzipped into a subfolder.
				$files = fl_builder_filesystem()->dirlist( $new_path );

				if ( 1 == count( $files ) ) {

					$values         = array_values( $files );
					$subfolder_info = array_shift( $values );
					$subfolder      = $new_path . $subfolder_info['name'] . '/';

					if ( fl_builder_filesystem()->file_exists( $subfolder ) && fl_builder_filesystem()->is_dir( $subfolder ) ) {

						$files = fl_builder_filesystem()->dirlist( $subfolder );

						if ( $files ) {
							foreach ( $files as $file ) {
								fl_builder_filesystem()->move( $subfolder . $file['name'], $new_path . $file['name'] );
							}
						}

						fl_builder_filesystem()->rmdir( $subfolder );
					}
				}

				/**
				 * After set is unzipped.
				 * @see fl_builder_after_unzip_icon_set
				 */
				do_action( 'fl_builder_after_unzip_icon_set', $new_path );

				/**
				 * Delete any files you accidentally added to the zipfile
				 */
				$it   = new RecursiveDirectoryIterator( $new_path );
				$good = array( 'json', 'css', 'scss', 'eot', 'svg', 'ttf', 'woff', 'woff2' );
				foreach ( new RecursiveIteratorIterator( $it ) as $file ) {
					$ext = pathinfo( $file, PATHINFO_EXTENSION );
					if ( $ext && ! in_array( $ext, $good ) ) {
						fl_builder_filesystem()->unlink( $file );
					}
				}

				/**
				 * @see fl_builder_icon_set_check_path
				 */
				$check_path = apply_filters( 'fl_builder_icon_set_check_path', $new_path );

				// Check for supported sets.
				$is_icomoon        = fl_builder_filesystem()->file_exists( $check_path . 'selection.json' );
				$icomoon_new_files = glob( $check_path . '*.icomoon.json' );
				$is_icomoon_new    = ! empty( $icomoon_new_files );
				$is_fontello       = fl_builder_filesystem()->file_exists( $check_path . 'config.json' );
				$is_awesome        = fl_builder_filesystem()->file_exists( $check_path . '/metadata/icons.json' );

				// Show an error if we don't have a supported icon set.
				if ( ! $is_icomoon && ! $is_icomoon_new && ! $is_fontello && ! $is_awesome ) {
					fl_builder_filesystem()->rmdir( $new_path, true );
					self::add_error( __( 'Error! Please upload an icon set from either Icomoon, Fontello or Font Awesome Pro Subset.', 'fl-builder' ) );
					return;
				}

				// Validate old-format IcoMoon (selection.json must have metadata).
				if ( $is_icomoon && ! $is_icomoon_new ) {
					$data = json_decode( fl_builder_filesystem()->file_get_contents( $check_path . 'selection.json' ) );
					if ( ! isset( $data->metadata ) ) {
						fl_builder_filesystem()->rmdir( $new_path, true );
						self::add_error( __( 'Error! When downloading from Icomoon, be sure to click the Download Font button and not Generate SVG.', 'fl-builder' ) );
						return;
					}
				}

				// we need to patch the all.css file because _reasons_
				if ( $is_awesome ) {
					$search  = array( '.fa,.fas{font-family:', '.fad{', '.fal,.far{font-family' );
					$replace = array( '.subset.fa,.subset.fas{font-family:', '.subset.fad{', '.subset.fal,.subset.far{font-family' );
					$css     = str_replace( $search, $replace, fl_builder_filesystem()->file_get_contents( $check_path . 'css/all.min.css' ) );
					fl_builder_filesystem()->file_put_contents( $check_path . 'css/all.min.css', $css );
				}

				// Enable the new set.
				if ( is_array( $enabled_icons ) ) {
					$key             = FLBuilderIcons::get_key_from_path( $check_path );
					$enabled_icons[] = $key;
				}
			}

			// Update the enabled sets again in case they have changed.
			self::update_enabled_icons( $enabled_icons );
		}
	}

	/**
	 * Updates the enabled icons in the database.
	 *
	 * @since 1.0
	 * @access private
	 * @return void
	 */
	static private function update_enabled_icons( $enabled_icons = array(), $is_network_admin_request = null ) {
		FLBuilderModel::update_admin_settings_option( '_fl_builder_enabled_icons', $enabled_icons, true, true, $is_network_admin_request );
	}

	/**
	 * Saves the user access settings
	 *
	 * @since 1.10
	 * @access private
	 * @return void
	 */
	static private function save_user_access() {
		if ( isset( $_POST['fl-user-access-nonce'] ) && wp_verify_nonce( $_POST['fl-user-access-nonce'], 'user-access' ) ) {
			FLBuilderUserAccess::save_settings( isset( $_POST['fl_user_access'] ) ? $_POST['fl_user_access'] : array() );
		}
	}

	/**
	 * AJAX handler for saving a single user access capability.
	 *
	 * @since 2.11
	 * @return void
	 */
	static public function ajax_user_access_save() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'user-access' ) ) {
			wp_send_json_error();
		}

		if ( ! current_user_can( FLBuilderAdmin::admin_settings_capability() ) ) {
			wp_send_json_error();
		}

		$capability = sanitize_text_field( $_POST['capability'] );
		$roles      = isset( $_POST['roles'] ) ? array_map( 'sanitize_text_field', $_POST['roles'] ) : array();

		// Validate capability against registered settings.
		$registered = FLBuilderUserAccess::get_registered_settings();
		if ( ! array_key_exists( $capability, $registered ) ) {
			wp_send_json_error();
		}

		// Validate roles against known roles.
		$all_roles = FLBuilderUserAccess::get_all_roles();
		$settings  = FLBuilderModel::get_admin_settings_option( '_fl_builder_user_access', true );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$settings[ $capability ] = array();
		foreach ( $all_roles as $role_key => $role_name ) {
			$settings[ $capability ][ $role_key ] = in_array( $role_key, $roles, true );
		}

		FLBuilderModel::update_admin_settings_option( '_fl_builder_user_access', $settings, false, true );

		wp_send_json_success();
	}

	/**
	 * Clears the builder cache.
	 *
	 * @since 1.5.3
	 * @access private
	 * @return void
	 */
	static private function clear_cache() {
		if ( ! FLBuilderAdmin::current_user_can_access_settings() ) {
			return;
		} elseif ( isset( $_POST['fl-cache-nonce'] ) && wp_verify_nonce( $_POST['fl-cache-nonce'], 'cache' ) ) {
			if ( is_network_admin() ) {
				self::clear_cache_for_all_sites();
			} else {

				// Clear builder cache.
				FLBuilderModel::delete_asset_cache_for_all_posts();

				// Clear theme cache.
				if ( class_exists( 'FLCustomizer' ) && method_exists( 'FLCustomizer', 'clear_all_css_cache' ) ) {
					FLCustomizer::clear_all_css_cache();
				}
			}
			/**
			 * Fires after cache is cleared.
			 * @see fl_builder_cache_cleared
			 */
			do_action( 'fl_builder_cache_cleared' );
		}
	}

	/**
	 * AJAX handler for clearing the cache.
	 *
	 * @since 2.11
	 * @return void
	 */
	static public function ajax_clear_cache() {
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'cache' ) ) {
			wp_send_json_error();
		}

		if ( ! FLBuilderAdmin::current_user_can_access_settings() ) {
			wp_send_json_error();
		}

		if ( is_network_admin() ) {
			self::clear_cache_for_all_sites();
		} else {
			// Clear builder cache.
			FLBuilderModel::delete_asset_cache_for_all_posts();

			// Clear theme cache.
			if ( class_exists( 'FLCustomizer' ) && method_exists( 'FLCustomizer', 'clear_all_css_cache' ) ) {
				FLCustomizer::clear_all_css_cache();
			}
		}

		/** @see fl_builder_cache_cleared */
		do_action( 'fl_builder_cache_cleared' );

		wp_send_json_success();
	}

	/**
	 * Enable/disable debug
	 *
	 * @since 1.10.7
	 * @access private
	 * @return void
	 */
	static private function debug() {
		if ( ! FLBuilderAdmin::current_user_can_access_settings() ) {
			return;
		} elseif ( isset( $_POST['fl-debug-nonce'] ) && wp_verify_nonce( $_POST['fl-debug-nonce'], 'debug' ) ) {
			$debugmode = get_transient( 'fl_debug_mode' );

			if ( ! $debugmode ) {
				set_transient( 'fl_debug_mode', wp_generate_password( 32, false ), 172800 ); // 48 hours 172800
				update_option( 'fl_debug_mode', true );
			} else {
				delete_transient( 'fl_debug_mode' );
				update_option( 'fl_debug_mode', false );
			}
		}
	}

	/**
	 * Update global js/css
	 *
	 * @since 2.4
	 * @access private
	 * @return void
	 */
	static private function global_edit() {
		if ( ! FLBuilderAdmin::current_user_can_access_settings() ) {
			return;
		} elseif ( isset( $_POST['fl-css-js-nonce'] ) && wp_verify_nonce( $_POST['fl-css-js-nonce'], 'debug' ) ) {
			if ( get_transient( 'fl_debug_mode' ) || ( defined( 'FL_ENABLE_META_CSS_EDIT' ) && FL_ENABLE_META_CSS_EDIT ) ) {
				$css          = stripslashes( $_POST['css'] );
				$js           = stripslashes( $_POST['js'] );
				$options      = get_option( '_fl_builder_settings', (object) array() );
				$options->css = $css;
				$options->js  = $js;
				FLBuilderUtils::update_option( '_fl_builder_settings', $options, true );
			}
		}
	}

	/**
	 * Update Theme Code
	 *
	 * @since 2.6
	 * @access private
	 * @return void
	 */
	static private function theme_code_edit() {
		if ( ! FLBuilderAdmin::current_user_can_access_settings() ) {
			return;
		} elseif ( isset( $_POST['fl-theme-opts-nonce'] ) && wp_verify_nonce( $_POST['fl-theme-opts-nonce'], 'debug' ) ) {
			if ( get_transient( 'fl_debug_mode' ) || ( defined( 'FL_ENABLE_META_CSS_EDIT' ) && FL_ENABLE_META_CSS_EDIT ) ) {
				$theme_codes = array(
					'fl-js-code',
					'fl-head-code',
					'fl-header-code',
					'fl-footer-code',
				);
				foreach ( $theme_codes as $key ) {
					set_theme_mod( $key, stripslashes( $_POST[ $key ] ) );
				}
			}
		}
	}

	/**
	 * Clears the builder cache for all sites on a network.
	 *
	 * @since 1.5.3
	 * @access private
	 * @return void
	 */
	static private function clear_cache_for_all_sites() {
		global $blog_id;
		global $wpdb;

		// Save the original blog id.
		$original_blog_id = $blog_id;

		// Get all blog ids.
		$blog_ids = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );

		// Loop through the blog ids and clear the cache.
		foreach ( $blog_ids as $id ) {

			// Switch to the blog.
			switch_to_blog( $id );

			// Clear builder cache.
			FLBuilderModel::delete_asset_cache_for_all_posts();

			// Clear theme cache.
			if ( class_exists( 'FLCustomizer' ) && method_exists( 'FLCustomizer', 'clear_all_css_cache' ) ) {
				FLCustomizer::clear_all_css_cache();
			}
		}

		// Revert to the original blog.
		switch_to_blog( $original_blog_id );
	}

	/**
	 * Uninstalls the builder and all of its data.
	 *
	 * @since 1.0
	 * @access private
	 * @return void
	 */
	static private function uninstall() {
		if ( ! current_user_can( 'delete_plugins' ) ) {
			return;
		} elseif ( isset( $_POST['fl-uninstall'] ) && wp_verify_nonce( $_POST['fl-uninstall'], 'uninstall' ) ) {

			/**
			 * Disable Uninstall ( default true )
			 * @see fl_builder_uninstall
			 */
			$uninstall = apply_filters( 'fl_builder_uninstall', true );

			if ( $uninstall ) {
				FLBuilderAdmin::uninstall();
			}
		}
	}

	/**
	 * Enable/disable beta updates
	 *
	 * @since 2.4
	 * @access private
	 * @return void
	 */
	static private function beta() {

		if ( ! current_user_can( 'delete_users' ) ) {
			return;
		} elseif ( isset( $_POST['fl-beta-nonce'] ) && wp_verify_nonce( $_POST['fl-beta-nonce'], 'beta' ) ) {

			$channel = isset( $_POST['release-channel'] ) ? sanitize_text_field( $_POST['release-channel'] ) : 'stable';

			FLBuilderUtils::update_option( 'fl_beta_updates', in_array( $channel, array( 'beta', 'alpha' ), true ), true );
			FLBuilderUtils::update_option( 'fl_alpha_updates', 'alpha' === $channel, true );
		}
	}


	/**
	 * @since 1.0
	 * @deprecated 1.8
	 */
	static private function save_help_button() {
		_deprecated_function( __METHOD__, '1.8', 'FLBuilderWhiteLabel::save_help_button_settings()' );
	}

	/**
	 * @since 1.0
	 * @deprecated 1.8
	 */
	static private function save_branding() {
		_deprecated_function( __METHOD__, '1.8', 'FLBuilderWhiteLabel::save_branding_settings()' );
	}

	/**
	 * @since 1.0
	 * @deprecated 1.8
	 */
	static private function save_enabled_templates() {
		_deprecated_function( __METHOD__, '1.8', 'FLBuilderUserTemplatesAdmin::save_settings()' );
	}

	/**
	 * @since 1.10.6
	 */
	public static function _filter_admin_footer_text( $text ) {

		$stars = '<a target="_blank" href="https://wordpress.org/support/plugin/beaver-builder-lite-version/reviews/#new-post" >&#9733;&#9733;&#9733;&#9733;&#9733;</a>';

		$wporg = '<a target="_blank" href="https://wordpress.org/plugins/beaver-builder-lite-version/">wordpress.org</a>';

		/* translators: 1: stars link: 2: link to wporg page */
		return sprintf( __( 'Add your %1$s on %2$s to spread the love.', 'fl-builder' ), $stars, $wporg );
	}
}

FLBuilderAdminSettings::init();
