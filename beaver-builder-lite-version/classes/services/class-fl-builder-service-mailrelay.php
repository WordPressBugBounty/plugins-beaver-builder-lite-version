<?php

require_once FL_BUILDER_DIR . 'classes/services/class-fl-builder-mailrelay-api.php';

/**
 * Helper class for the Mailrelay API.
 *
 * @since 1.5.4
 */
final class FLBuilderServiceMailrelay extends FLBuilderService {

	/**
	 * The ID for this service.
	 *
	 * @since 1.5.4
	 * @var string $id
	 */
	public $id = 'mailrelay';

	/**
	 * The most groups Mailrelay returns in one request.
	 *
	 * @since TBD
	 * @var int $groups_per_page
	 */
	private $groups_per_page = 1000;

	/**
	 * Test the API connection.
	 *
	 * @since 1.5.4
	 * @param array $fields {
	 *      @type string $api_host A valid Host.
	 *      @type string $api_key A valid API key.
	 * }
	 * @return array{
	 *      @type bool|string $error The error message or false if no error.
	 *      @type array $data An array of data used to make the connection.
	 * }
	 */
	public function connect( $fields = array() ) {
		$response = array(
			'error' => false,
			'data'  => array(),
		);
		$host     = FLBuilderMailrelayAPI::normalize_host( (string) ( $fields['api_host'] ?? '' ) );

		if ( '' === $host ) {
			$response['error'] = __( 'Error: You must provide a Host.', 'fl-builder' );
			return $response;
		}

		if ( empty( $fields['api_key'] ) ) {
			$response['error'] = __( 'Error: You must provide an API key.', 'fl-builder' );
			return $response;
		}

		$api    = new FLBuilderMailrelayAPI( $host, $fields['api_key'] );
		$result = $api->request( 'GET', 'groups?per_page=1' );

		if ( isset( $result['error'] ) ) {
			/* translators: %s: error */
			$response['error'] = sprintf( __( 'Error: Could not connect to Mailrelay. %s', 'fl-builder' ), $result['error'] );
			return $response;
		}

		$response['data'] = array(
			'api_host' => $host,
			'api_key'  => $fields['api_key'],
		);

		return $response;
	}

	/**
	 * Renders the markup for the connection settings.
	 *
	 * @since 1.5.4
	 * @return string The connection settings markup.
	 */
	public function render_connect_settings() {
		ob_start();

		FLBuilder::render_settings_field( 'api_host', array(
			'row_class' => 'fl-builder-service-connect-row',
			'class'     => 'fl-builder-service-connect-input',
			'type'      => 'text',
			'label'     => __( 'Host', 'fl-builder' ),
			'help'      => __( 'The address you use to log in to your Mailrelay account, without the initial https:// (e.g. demo.ipzmarketing.com).', 'fl-builder' ),
			'preview'   => array(
				'type' => 'none',
			),
		));

		FLBuilder::render_settings_field( 'api_key', array(
			'row_class' => 'fl-builder-service-connect-row',
			'class'     => 'fl-builder-service-connect-input',
			'type'      => 'text',
			'label'     => __( 'API Key', 'fl-builder' ),
			'help'      => __( 'Your API key can be created in your Mailrelay account under Settings > API keys.', 'fl-builder' ),
			'preview'   => array(
				'type' => 'none',
			),
		));

		return ob_get_clean();
	}

	/**
	 * Render the markup for service specific fields.
	 *
	 * @since 1.5.4
	 * @param string $account The name of the saved account.
	 * @param object $settings Saved module settings.
	 * @return array {
	 *      @type bool|string $error The error message or false if no error.
	 *      @type string $html The field markup.
	 * }
	 */
	public function render_fields( $account, $settings ) {
		$account_data = $this->get_account_data( $account );
		$response     = array(
			'error' => false,
			'html'  => '',
		);

		if ( ! $account_data ) {
			$response['error'] = __( 'Error: The account is no longer connected.', 'fl-builder' );
			return $response;
		}

		$api    = new FLBuilderMailrelayAPI( $account_data['api_host'], $account_data['api_key'] );
		$result = $api->request( 'GET', 'groups?per_page=' . $this->groups_per_page );

		if ( isset( $result['error'] ) ) {
			/* translators: %s: error */
			$response['error'] = sprintf( __( 'Error: Could not load your Mailrelay groups. %s', 'fl-builder' ), $result['error'] );
			return $response;
		}

		$response['html'] = $this->render_list_field( $result['data'], $settings );

		return $response;
	}

	/**
	 * Render markup for the list field.
	 *
	 * @since 1.5.4
	 * @param array $groups Group data from the API.
	 * @param object $settings Saved module settings.
	 * @return string The markup for the list field.
	 */
	private function render_list_field( array $groups, $settings ): string {
		ob_start();

		$options = array(
			'' => __( 'Choose...', 'fl-builder' ),
		);

		foreach ( $groups as $group ) {
			$options[ $group['id'] ] = esc_attr( $group['name'] );
		}

		FLBuilder::render_settings_field( 'list_id', array(
			'row_class'    => 'fl-builder-service-field-row',
			'class'        => 'fl-builder-service-list-select',
			'type'         => 'select',
			'multi-select' => true,
			'label'        => _x( 'Group', 'A list of subscribers group from a Mailrelay account.', 'fl-builder' ),
			'options'      => $options,
			'preview'      => array(
				'type' => 'none',
			),
		), $settings);

		return ob_get_clean();
	}

	/**
	 * Subscribe an email address to Mailrelay.
	 *
	 * @since 1.5.4
	 * @param object $settings A module settings object.
	 * @param string $email The email to subscribe.
	 * @param string $name Optional. The full name of the person subscribing.
	 * @return array {
	 *      @type bool|string $error The error message or false if no error.
	 * }
	 */
	public function subscribe( $settings, $email, $name = '' ) {
		$account_data = $this->get_account_data( $settings->service_account );
		$response     = array(
			'error' => false,
		);

		if ( ! $account_data ) {
			$response['error'] = __( 'There was an error subscribing to Mailrelay. The account is no longer connected.', 'fl-builder' );
			return $response;
		}

		// The multi-select saves an array, older layouts a single ID; the empty "Choose..." option is dropped.
		$group_ids = array_values( array_filter( array_map( 'absint', (array) $settings->list_id ) ) );

		$api    = new FLBuilderMailrelayAPI( $account_data['api_host'], $account_data['api_key'] );
		$result = $api->request( 'POST', 'subscribers/sync', array(
			'email'     => $email,
			'name'      => $name,
			'status'    => 'active',
			'group_ids' => $group_ids,
		) );

		if ( isset( $result['error'] ) ) {
			/* translators: %s: error */
			$response['error'] = sprintf( __( 'There was an error subscribing to Mailrelay. %s', 'fl-builder' ), $result['error'] );
		}

		return $response;
	}
}
