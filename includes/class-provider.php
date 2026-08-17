<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class SR_SMM_Provider {
    abstract public function get_slug(): string;
    abstract public function get_name(): string;
    abstract public function test_connection(): array;
    abstract public function add_order( string $service_id, string $link, int $quantity ): array;

    protected function normalize_error( string $message ): array {
        return array(
            'success' => false,
            'message' => $message,
        );
    }

    protected function decode_json_response( $response ): array {
        if ( is_wp_error( $response ) ) {
            return $this->normalize_error( 'API request failed: ' . wp_strip_all_tags( $response->get_error_message() ) );
        }

        $http_code = (int) wp_remote_retrieve_response_code( $response );
        $body      = wp_remote_retrieve_body( $response );
        $data      = json_decode( $body, true );

        if ( $http_code < 200 || $http_code >= 300 ) {
            return $this->normalize_error( 'API returned HTTP ' . $http_code . '.' );
        }

        if ( JSON_ERROR_NONE !== json_last_error() || null === $data ) {
            return $this->normalize_error( 'API returned invalid JSON.' );
        }

        if ( is_array( $data ) && isset( $data['error'] ) && '' !== (string) $data['error'] ) {
            $status = isset( $data['status'] ) ? ' (status ' . sanitize_text_field( (string) $data['status'] ) . ')' : '';
            return $this->normalize_error( sanitize_text_field( (string) $data['error'] ) . $status );
        }

        return array(
            'success' => true,
            'data'    => $data,
        );
    }

    protected function post_form_request( string $url, array $payload ): array {
        if ( ! $this->is_allowed_api_url( $url ) ) {
            return $this->normalize_error( 'API URL must use HTTPS and a valid hostname.' );
        }

        $response = wp_safe_remote_post(
            $url,
            array(
                'timeout'     => 20,
                'redirection' => 0,
                'headers'     => array(
                    'Accept' => 'application/json',
                ),
                'body'        => $payload,
            )
        );

        return $this->decode_json_response( $response );
    }

    protected function post_json_request( string $url, array $payload ): array {
        if ( ! $this->is_allowed_api_url( $url ) ) {
            return $this->normalize_error( 'API URL must use HTTPS and a valid hostname.' );
        }

        $response = wp_safe_remote_post(
            $url,
            array(
                'timeout'     => 20,
                'redirection' => 0,
                'headers'     => array(
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ),
                'body'        => wp_json_encode( $payload ),
            )
        );

        return $this->decode_json_response( $response );
    }

    private function is_allowed_api_url( string $url ): bool {
        $parts = wp_parse_url( trim( $url ) );
        if ( ! is_array( $parts ) ) {
            return false;
        }

        if ( 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) ) ) {
            return false;
        }

        $host = strtolower( (string) ( $parts['host'] ?? '' ) );
        if ( '' === $host ) {
            return false;
        }

        if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
            return (bool) filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
        }

        // Hostnames must be fully-qualified enough to avoid local pseudo-hosts.
        return false !== strpos( $host, '.' ) && 0 !== strpos( $host, '.' ) && false === strpos( $host, '..' );
    }
}
