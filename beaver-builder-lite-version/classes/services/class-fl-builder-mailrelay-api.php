<?php

/**
 * Client for the Mailrelay v1 REST API, used by FLBuilderServiceMailrelay.
 *
 * @since TBD
 */
final class FLBuilderMailrelayAPI {

	/**
	 * The path of the REST API on an account's host.
	 *
	 * @since TBD
	 * @var string $api_path
	 */
	private $api_path = '/api/v1/';

	/**
	 * The bare account host, e.g. demo.ipzmarketing.com.
	 *
	 * @since TBD
	 * @var string $host
	 */
	private $host;

	/**
	 * The account API key.
	 *
	 * @since TBD
	 * @var string $api_key
	 */
	private $api_key;

	/**
	 * Create a client for one Mailrelay account.
	 *
	 * @since TBD
	 * @param string $host The account host, with or without a scheme or trailing slash.
	 * @param string $api_key The account API key.
	 */
	public function __construct( string $host, string $api_key ) {
		$this->host    = self::normalize_host( $host );
		$this->api_key = $api_key;
	}

	/**
	 * Strip the scheme and trailing slash so a host pasted as a URL still works.
	 *
	 * @since TBD
	 * @param string $host The host as the user entered it.
	 * @return string The bare host.
	 */
	public static function normalize_host( string $host ): string {
		$host = preg_replace( '#^https?://#i', '', trim( $host ) );

		return untrailingslashit( $host );
	}

	/**
	 * Send a request to the API.
	 *
	 * @since TBD
	 * @param string $method The HTTP method.
	 * @param string $endpoint The endpoint relative to the API path, with any query string.
	 * @param array|null $body Data to send as JSON, or null for none.
	 * @return array The decoded response under `data`, or a message under `error`.
	 */
	public function request( string $method, string $endpoint, ?array $body = null ): array {
		$response = wp_remote_request( 'https://' . $this->host . $this->api_path . $endpoint, array(
			'method'  => $method,
			'timeout' => 60,
			'headers' => array(
				'X-AUTH-TOKEN' => $this->api_key,
				'Content-Type' => 'application/json',
			),
			'body'    => null === $body ? null : wp_json_encode( $body ),
		) );

		if ( is_wp_error( $response ) ) {
			return array( 'error' => $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		// A 404 without a JSON body means the host has no v1 API, which is what a retired-API host returns.
		if ( 404 === $code && ! is_array( $data ) ) {
			return array( 'error' => $this->get_missing_api_message() );
		}

		if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
			return array( 'error' => $this->get_error_message( $code, $data ) );
		}

		return array( 'data' => $data );
	}

	/**
	 * Explain that the host has no Mailrelay API and how to reconnect.
	 *
	 * @since TBD
	 * @return string The error message.
	 */
	private function get_missing_api_message(): string {
		$is_retired_host = (bool) preg_match( '/(^|\.)ip-zone\.com$/i', $this->host );

		/* translators: %s: the Mailrelay host, e.g. demo.ipzmarketing.com */
		$message = sprintf( __( 'Mailrelay has no API at %s.', 'fl-builder' ), $this->host );

		if ( ! $is_retired_host ) {
			return $message . ' ' . __( 'Check that the Host is the address you log in to Mailrelay with (e.g. demo.ipzmarketing.com).', 'fl-builder' );
		}

		return $message . ' ' . __( 'Hosts ending in ip-zone.com use Mailrelay\'s retired API and will not work. Connect a new account using the address you log in to Mailrelay with (e.g. demo.ipzmarketing.com) and a new API key from Settings > API keys.', 'fl-builder' );
	}

	/**
	 * Build a readable message from a failed response.
	 *
	 * Mailrelay sends either `{"error":"..."}` or field errors as `{"errors":{"field":["..."]}}`.
	 *
	 * @since TBD
	 * @param int $code The HTTP status code.
	 * @param mixed $data The decoded response body.
	 * @return string The error message.
	 */
	private function get_error_message( int $code, $data ): string {
		if ( isset( $data['error'] ) && is_string( $data['error'] ) ) {
			return $data['error'];
		}

		if ( isset( $data['errors'] ) && is_array( $data['errors'] ) ) {
			$messages = array();

			foreach ( $data['errors'] as $field => $errors ) {
				$messages[] = $field . ': ' . implode( ', ', $this->flatten_messages( $errors ) );
			}

			return implode( '; ', $messages );
		}

		/* translators: %d: HTTP status code */
		return sprintf( __( 'Unexpected response from Mailrelay (HTTP %d). Check that the Host is correct.', 'fl-builder' ), $code );
	}

	/**
	 * Collect the message strings from a field's errors, which Mailrelay may nest, e.g. per index of `group_ids`.
	 *
	 * @since TBD
	 * @param mixed $errors A message, or an array of messages or nested arrays.
	 * @return array The messages.
	 */
	private function flatten_messages( $errors ): array {
		$messages = array();

		array_walk_recursive( $errors, function ( $message ) use ( &$messages ) {
			$messages[] = (string) $message;
		} );

		return $messages;
	}
}
