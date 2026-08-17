<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * SMM HID v2 provider adapter.
 * API docs: https://smmhid.com/api
 */
class SR_SMMHID_Provider extends SR_SMM_Provider {
    private string $api_url;
    private string $api_key;

    public function __construct( string $api_url, string $api_key ) {
        $this->api_url = untrailingslashit( trim( $api_url ) );
        $this->api_key = trim( $api_key );
    }

    public function get_slug(): string {
        return 'smmhid';
    }

    public function get_name(): string {
        return 'SMM HID';
    }

    public function test_connection(): array {
        $response = $this->request( array(
            'key'    => $this->api_key,
            'action' => 'services',
        ) );

        if ( ! $response['success'] ) {
            return $response;
        }

        if ( ! is_array( $response['data'] ) ) {
            return $this->normalize_error( 'Unexpected API response from SMM HID.' );
        }

        return array(
            'success' => true,
            'message' => 'SMM HID API connection successful.',
            'data'    => array( 'service_count' => count( $response['data'] ) ),
        );
    }

    public function add_order( string $service_id, string $link, int $quantity ): array {
        if ( '' === $service_id ) {
            return $this->normalize_error( 'Service ID is missing.' );
        }
        if ( '' === $link ) {
            return $this->normalize_error( 'Target link is missing.' );
        }
        if ( $quantity < 1 ) {
            return $this->normalize_error( 'Quantity must be greater than zero.' );
        }

        $response = $this->request( array(
            'key'      => $this->api_key,
            'action'   => 'add',
            'service'  => $service_id,
            'link'     => $link,
            'quantity' => $quantity,
        ) );

        if ( ! $response['success'] ) {
            return $response;
        }

        $data = $response['data'];
        $provider_order_id = is_array( $data ) && isset( $data['order'] ) ? (string) $data['order'] : '';

        if ( '' === $provider_order_id ) {
            return $this->normalize_error( 'SMM HID did not return an order ID.' );
        }

        return array(
            'success'           => true,
            'provider_order_id' => $provider_order_id,
            'raw'               => $data,
        );
    }

    private function request( array $payload ): array {
        if ( '' === $this->api_key ) {
            return $this->normalize_error( 'SMM HID API key is not configured.' );
        }

        return $this->post_form_request( $this->api_url, $payload );
    }
}
