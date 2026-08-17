<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SR_SMM_Order_Handler {
    private static ?self $instance = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'woocommerce_payment_complete', array( $this, 'handle_paid_order' ), 20 );
    }

    public function handle_paid_order( int $order_id ): void {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return;
        }

        foreach ( $order->get_items( 'line_item' ) as $item_id => $item ) {
            $this->process_item( $order, $item_id, $item );
        }
    }

    private function process_item( WC_Order $order, int $item_id, WC_Order_Item_Product $item ): void {
        $product = $item->get_product();
        if ( ! $product ) {
            return;
        }

        $provider_slug = (string) $product->get_meta( '_sr_smm_provider', true );
        $service_id    = (string) $product->get_meta( '_sr_smm_service_id', true );
        $multiplier    = (int) $product->get_meta( '_sr_smm_qty_multiplier', true );
        $target_key    = (string) $product->get_meta( '_sr_smm_target_key', true );

        if ( '' === $provider_slug || '' === $service_id || $multiplier < 1 ) {
            return;
        }

        if ( 'yes' === $item->get_meta( '_sr_smm_submitted', true ) ) {
            return;
        }

        $target = $this->resolve_target( $item, $target_key );
        if ( '' === $target ) {
            $this->mark_error( $item, 'Target/link could not be found in the order item.' );
            return;
        }

        $quantity = max( 1, (int) $item->get_quantity() ) * $multiplier;

        $manager  = SR_SMM_API_Manager::instance();
        $provider = $manager->get_provider( $provider_slug );

        if ( ! $provider ) {
            $this->mark_error( $item, 'Configured SMM provider is unavailable.' );
            return;
        }

        $test_mode = (bool) get_option( 'sr_smm_api_test_mode', true );

        if ( $test_mode && 'yes' === $item->get_meta( '_sr_smm_test_mode', true ) ) {
            return;
        }

        if ( $test_mode ) {
            $item->update_meta_data( '_sr_smm_test_mode', 'yes' );
            $item->update_meta_data( '_sr_smm_submitted', 'no' );
            $item->update_meta_data( '_sr_smm_provider', $provider_slug );
            $item->update_meta_data( '_sr_smm_service_id', $service_id );
            $item->update_meta_data( '_sr_smm_quantity_sent', (string) $quantity );
            $item->update_meta_data( '_sr_smm_target', $target );
            $item->delete_meta_data( '_sr_smm_error' );
            $item->save();

            $order->add_order_note(
                sprintf(
                    'SMM API SAFE TEST: No provider order was sent. Provider: %s | Service ID: %s | Quantity: %d | Target: %s',
                    $provider_slug,
                    $service_id,
                    $quantity,
                    $target
                )
            );
            return;
        }

        $result = $provider->add_order( $service_id, $target, $quantity );

        if ( ! $result['success'] ) {
            $this->mark_error( $item, (string) ( $result['message'] ?? 'Unknown API error.' ) );
            $order->add_order_note(
                sprintf(
                    'SMM API order failed. Provider: %s | Service ID: %s | Error: %s',
                    $provider_slug,
                    $service_id,
                    (string) ( $result['message'] ?? 'Unknown API error.' )
                )
            );
            return;
        }

        $item->update_meta_data( '_sr_smm_submitted', 'yes' );
        $item->update_meta_data( '_sr_smm_provider', $provider_slug );
        $item->update_meta_data( '_sr_smm_service_id', $service_id );
        $item->update_meta_data( '_sr_smm_provider_order_id', (string) $result['provider_order_id'] );
        $item->update_meta_data( '_sr_smm_quantity_sent', (string) $quantity );
        $item->update_meta_data( '_sr_smm_target', $target );
        $item->update_meta_data( '_sr_smm_submitted_at', current_time( 'mysql' ) );
        $item->delete_meta_data( '_sr_smm_test_mode' );
        $item->delete_meta_data( '_sr_smm_error' );
        $item->save();

        $order->add_order_note(
            sprintf(
                'SMM API order submitted. Provider: %s | Provider Order ID: %s | Quantity: %d',
                $provider_slug,
                (string) $result['provider_order_id'],
                $quantity
            )
        );
    }

    private function resolve_target( WC_Order_Item_Product $item, string $target_key ): string {
        if ( '' !== $target_key ) {
            $value = $item->get_meta( $target_key, true );
            if ( is_string( $value ) && filter_var( trim( $value ), FILTER_VALIDATE_URL ) ) {
                return esc_url_raw( trim( $value ) );
            }
        }

        foreach ( $item->get_meta_data() as $meta ) {
            $value = $meta->get_data()['value'] ?? '';
            if ( is_string( $value ) && filter_var( trim( $value ), FILTER_VALIDATE_URL ) ) {
                return esc_url_raw( trim( $value ) );
            }
        }

        return '';
    }

    private function mark_error( WC_Order_Item_Product $item, string $message ): void {
        $item->update_meta_data( '_sr_smm_submitted', 'no' );
        $item->update_meta_data( '_sr_smm_error', wp_strip_all_tags( $message ) );
        $item->save();
    }
}
