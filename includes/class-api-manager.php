<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SR_SMM_API_Manager {
    private static ?self $instance = null;
    private array $providers = array();

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->register_provider( new SR_Master_SMM_Provider( 'https://api.mastersmmprovider.com', '' ) );
        $this->register_provider( new SR_SMMX_Spark_Provider( 'https://smmxspark.com/api/v2', '' ) );
        $this->register_provider( new SR_SMMHID_Provider( 'https://smmhid.com/api/v2', '' ) );
    }

    public function register_provider( SR_SMM_Provider $provider ): void {
        $this->providers[ $provider->get_slug() ] = $provider;
    }

    public function refresh_configured_providers(): void {
        $settings = get_option( 'sr_smm_api_settings', array() );
        $providers = isset( $settings['providers'] ) && is_array( $settings['providers'] ) ? $settings['providers'] : array();

        $master = isset( $providers['master_smm'] ) && is_array( $providers['master_smm'] ) ? $providers['master_smm'] : array();
        $this->register_provider(
            new SR_Master_SMM_Provider(
                isset( $master['url'] ) ? (string) $master['url'] : 'https://api.mastersmmprovider.com',
                isset( $master['api_key'] ) ? (string) $master['api_key'] : ''
            )
        );

        $spark = isset( $providers['smmx_spark'] ) && is_array( $providers['smmx_spark'] ) ? $providers['smmx_spark'] : array();
        $this->register_provider(
            new SR_SMMX_Spark_Provider(
                isset( $spark['url'] ) ? (string) $spark['url'] : 'https://smmxspark.com/api/v2',
                isset( $spark['api_key'] ) ? (string) $spark['api_key'] : ''
            )
        );

        $hid = isset( $providers['smmhid'] ) && is_array( $providers['smmhid'] ) ? $providers['smmhid'] : array();
        $this->register_provider(
            new SR_SMMHID_Provider(
                isset( $hid['url'] ) ? (string) $hid['url'] : 'https://smmhid.com/api/v2',
                isset( $hid['api_key'] ) ? (string) $hid['api_key'] : ''
            )
        );
    }

    public function get_provider( string $slug ): ?SR_SMM_Provider {
        $this->refresh_configured_providers();

        $settings  = get_option( 'sr_smm_api_settings', array() );
        $providers = isset( $settings['providers'] ) && is_array( $settings['providers'] ) ? $settings['providers'] : array();
        $cfg       = isset( $providers[ $slug ] ) && is_array( $providers[ $slug ] ) ? $providers[ $slug ] : array();

        if ( isset( $cfg['enabled'] ) && ! $cfg['enabled'] ) {
            return null;
        }

        return $this->providers[ $slug ] ?? null;
    }

    public function get_providers(): array {
        return $this->providers;
    }
}
