<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SR_SMM_API_Settings {
    private static ?self $instance = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_notices', array( $this, 'admin_notice' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_product_box' ) );
        add_action( 'save_post_product', array( $this, 'save_product_mapping' ), 10, 2 );
        add_action( 'admin_post_sr_smm_test_master_api', array( $this, 'test_master_api' ) );
        add_action( 'admin_post_sr_smm_test_smmx_spark_api', array( $this, 'test_smmx_spark_api' ) );
        add_action( 'admin_post_sr_smm_test_smmhid_api', array( $this, 'test_smmhid_api' ) );
    }

    public function menu(): void {
        add_menu_page(
            'SMM API Manager',
            'SMM API Manager',
            'manage_woocommerce',
            'sr-smm-api',
            array( $this, 'render_settings' ),
            'dashicons-share-alt2',
            56
        );
    }

    public function register_settings(): void {
        register_setting(
            'sr_smm_api_group',
            'sr_smm_api_settings',
            array(
                'sanitize_callback' => array( $this, 'sanitize_settings' ),
                'default'           => sr_smm_api_default_settings(),
            )
        );

        register_setting(
            'sr_smm_api_group',
            'sr_smm_api_test_mode',
            array(
                'type'              => 'boolean',
                'sanitize_callback' => function ( $value ) { return ! empty( $value ); },
                'default'           => true,
            )
        );
    }

    public function sanitize_settings( $input ): array {
        $input = is_array( $input ) ? $input : array();
        $existing = get_option( 'sr_smm_api_settings', sr_smm_api_default_settings() );
        $existing = is_array( $existing ) ? $existing : sr_smm_api_default_settings();

        $providers = isset( $input['providers'] ) && is_array( $input['providers'] ) ? $input['providers'] : array();

        $master_existing = $existing['providers']['master_smm'] ?? array();
        $master_input    = $providers['master_smm'] ?? array();
        $spark_existing  = $existing['providers']['smmx_spark'] ?? array();
        $spark_input     = $providers['smmx_spark'] ?? array();
        $hid_existing    = $existing['providers']['smmhid'] ?? array();
        $hid_input       = $providers['smmhid'] ?? array();

        $master_key = trim( (string) ( $master_input['api_key'] ?? '' ) );
        $master_key = '' !== $master_key ? sanitize_text_field( $master_key ) : (string) ( $master_existing['api_key'] ?? '' );
        $spark_key  = trim( (string) ( $spark_input['api_key'] ?? '' ) );
        $spark_key  = '' !== $spark_key ? sanitize_text_field( $spark_key ) : (string) ( $spark_existing['api_key'] ?? '' );
        $hid_key    = trim( (string) ( $hid_input['api_key'] ?? '' ) );
        $hid_key    = '' !== $hid_key ? sanitize_text_field( $hid_key ) : (string) ( $hid_existing['api_key'] ?? '' );

        return array(
            'providers' => array(
                'master_smm' => array(
                    'enabled' => ! empty( $master_input['enabled'] ),
                    'name'    => 'Master SMM',
                    'url'     => esc_url_raw( $master_input['url'] ?? ( $master_existing['url'] ?? 'https://api.mastersmmprovider.com' ) ),
                    'api_key' => $master_key,
                ),
                'smmx_spark' => array(
                    'enabled' => ! empty( $spark_input['enabled'] ),
                    'name'    => 'SMMX Spark',
                    'url'     => esc_url_raw( $spark_input['url'] ?? ( $spark_existing['url'] ?? 'https://smmxspark.com/api/v2' ) ),
                    'api_key' => $spark_key,
                ),
                'smmhid' => array(
                    'enabled' => ! empty( $hid_input['enabled'] ),
                    'name'    => 'SMM HID',
                    'url'     => esc_url_raw( $hid_input['url'] ?? ( $hid_existing['url'] ?? 'https://smmhid.com/api/v2' ) ),
                    'api_key' => $hid_key,
                ),
            ),
        );
    }

    public function render_settings(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        $settings = get_option( 'sr_smm_api_settings', sr_smm_api_default_settings() );
        $providers = is_array( $settings['providers'] ?? null ) ? $settings['providers'] : array();
        $master = $providers['master_smm'] ?? sr_smm_api_default_settings()['providers']['master_smm'];
        $spark  = $providers['smmx_spark'] ?? sr_smm_api_default_settings()['providers']['smmx_spark'];
        $hid    = $providers['smmhid'] ?? sr_smm_api_default_settings()['providers']['smmhid'];
        $safe_test = (bool) get_option( 'sr_smm_api_test_mode', true );

        $result  = isset( $_GET['sr_result'] ) ? sanitize_key( wp_unslash( $_GET['sr_result'] ) ) : '';
        $message = isset( $_GET['sr_message'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['sr_message'] ) ) ) : '';
        ?>
        <div class="wrap">
            <h1>Shohelrana SMM API Manager</h1>
            <p>Three-provider build: Master SMM + SMMX Spark + SMM HID. Existing product mappings use the same provider/service/multiplier fields.</p>

            <?php if ( $message ) : ?>
                <div class="notice <?php echo 'success' === $result ? 'notice-success' : 'notice-error'; ?> is-dismissible"><p><?php echo esc_html( $message ); ?></p></div>
            <?php endif; ?>

            <form method="post" action="options.php">
                <?php settings_fields( 'sr_smm_api_group' ); ?>

                <h2>Master SMM</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Enable Master SMM</th>
                        <td><label><input type="checkbox" name="sr_smm_api_settings[providers][master_smm][enabled]" value="1" <?php checked( ! empty( $master['enabled'] ) ); ?>> Enable</label></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="sr-master-url">API URL</label></th>
                        <td><input id="sr-master-url" class="regular-text" type="url" name="sr_smm_api_settings[providers][master_smm][url]" value="<?php echo esc_attr( $master['url'] ?? '' ); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="sr-master-key">API Key</label></th>
                        <td><input id="sr-master-key" class="regular-text" type="password" autocomplete="new-password" name="sr_smm_api_settings[providers][master_smm][api_key]" value=""><p class="description">Stored server-side in WordPress options.</p></td>
                    </tr>
                </table>
                <p><a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sr_smm_test_master_api' ), 'sr_smm_test_master_api' ) ); ?>">Test Master SMM Connection</a></p>

                <hr>

                <h2>SMMX Spark</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Enable SMMX Spark</th>
                        <td><label><input type="checkbox" name="sr_smm_api_settings[providers][smmx_spark][enabled]" value="1" <?php checked( ! empty( $spark['enabled'] ) ); ?>> Enable</label></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="sr-spark-url">API URL</label></th>
                        <td><input id="sr-spark-url" class="regular-text" type="url" name="sr_smm_api_settings[providers][smmx_spark][url]" value="<?php echo esc_attr( $spark['url'] ?? 'https://smmxspark.com/api/v2' ); ?>"><p class="description">Default: https://smmxspark.com/api/v2</p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="sr-spark-key">API Key</label></th>
                        <td><input id="sr-spark-key" class="regular-text" type="password" autocomplete="new-password" name="sr_smm_api_settings[providers][smmx_spark][api_key]" value=""><p class="description">Stored server-side in WordPress options.</p></td>
                    </tr>
                </table>
                <p><a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sr_smm_test_smmx_spark_api' ), 'sr_smm_test_smmx_spark_api' ) ); ?>">Test SMMX Spark Connection</a></p>

                <hr>

                <h2>SMM HID</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Enable SMM HID</th>
                        <td><label><input type="checkbox" name="sr_smm_api_settings[providers][smmhid][enabled]" value="1" <?php checked( ! empty( $hid['enabled'] ) ); ?>> Enable</label></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="sr-hid-url">API URL</label></th>
                        <td><input id="sr-hid-url" class="regular-text" type="url" name="sr_smm_api_settings[providers][smmhid][url]" value="<?php echo esc_attr( $hid['url'] ?? 'https://smmhid.com/api/v2' ); ?>"><p class="description">Default: https://smmhid.com/api/v2</p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="sr-hid-key">API Key</label></th>
                        <td><input id="sr-hid-key" class="regular-text" type="password" autocomplete="new-password" name="sr_smm_api_settings[providers][smmhid][api_key]" value=""><p class="description">Leave blank to keep the stored key. The key is never printed back into the page source.</p></td>
                    </tr>
                </table>
                <p><a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sr_smm_test_smmhid_api' ), 'sr_smm_test_smmhid_api' ) ); ?>">Test SMM HID Connection</a></p>

                <hr>
                <h2>Order Safety</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Safe Test Mode</th>
                        <td>
                            <input type="hidden" name="sr_smm_api_test_mode" value="0">
                            <label><input type="checkbox" name="sr_smm_api_test_mode" value="1" <?php checked( $safe_test ); ?>> Keep API ordering in SAFE TEST mode</label>
                            <p class="description">When ON, paid WooCommerce orders are inspected and logged, but no real provider order is sent. Keep this ON while configuring or testing a new provider.</p>
                        </td>
                    </tr>
                </table>

                <?php submit_button( 'Save Settings' ); ?>
            </form>
        </div>
        <?php
    }

    public function add_product_box(): void {
        add_meta_box(
            'sr_smm_mapping',
            'SMM API Mapping',
            array( $this, 'render_product_box' ),
            'product',
            'normal',
            'default'
        );
    }

    public function render_product_box( WP_Post $post ): void {
        wp_nonce_field( 'sr_smm_product_mapping', 'sr_smm_product_mapping_nonce' );
        $provider = get_post_meta( $post->ID, '_sr_smm_provider', true );
        $service  = get_post_meta( $post->ID, '_sr_smm_service_id', true );
        $mult     = get_post_meta( $post->ID, '_sr_smm_qty_multiplier', true );
        $target   = get_post_meta( $post->ID, '_sr_smm_target_key', true );
        $mult     = $mult ? (int) $mult : 1000;
        ?>
        <p><strong>Provider</strong></p>
        <select name="_sr_smm_provider">
            <option value="">Disable API automation for this product</option>
            <option value="master_smm" <?php selected( $provider, 'master_smm' ); ?>>Master SMM</option>
            <option value="smmx_spark" <?php selected( $provider, 'smmx_spark' ); ?>>SMMX Spark</option>
            <option value="smmhid" <?php selected( $provider, 'smmhid' ); ?>>SMM HID</option>
        </select>

        <p><strong>Provider Service ID</strong></p>
        <input type="text" class="widefat" name="_sr_smm_service_id" value="<?php echo esc_attr( $service ); ?>" placeholder="Provider-specific service ID">

        <p><strong>Quantity Multiplier</strong></p>
        <input type="number" min="1" step="1" name="_sr_smm_qty_multiplier" value="<?php echo esc_attr( $mult ); ?>" class="small-text">
        <span>Example: WooCommerce Qty 1 × 1000 = API Qty 1000.</span>

        <p><strong>Target Field Meta Key (optional)</strong></p>
        <input type="text" class="widefat" name="_sr_smm_target_key" value="<?php echo esc_attr( $target ); ?>" placeholder="Leave blank to auto-detect a URL in the order item.">

        <p class="description">Safe Test Mode is controlled globally from SMM API Manager.</p>
        <?php
    }

    public function save_product_mapping( int $post_id, WP_Post $post ): void {
        if ( ! isset( $_POST['sr_smm_product_mapping_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sr_smm_product_mapping_nonce'] ) ), 'sr_smm_product_mapping' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        update_post_meta( $post_id, '_sr_smm_provider', sanitize_key( $_POST['_sr_smm_provider'] ?? '' ) );
        update_post_meta( $post_id, '_sr_smm_service_id', sanitize_text_field( $_POST['_sr_smm_service_id'] ?? '' ) );
        update_post_meta( $post_id, '_sr_smm_qty_multiplier', max( 1, absint( $_POST['_sr_smm_qty_multiplier'] ?? 1000 ) ) );
        update_post_meta( $post_id, '_sr_smm_target_key', sanitize_text_field( $_POST['_sr_smm_target_key'] ?? '' ) );
    }

    public function admin_notice(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        if ( (bool) get_option( 'sr_smm_api_test_mode', true ) ) {
            echo '<div class="notice notice-warning"><p><strong>SMM API Safe Test Mode is ON.</strong> No real provider orders will be sent until you turn it off.</p></div>';
        }
    }

    private function handle_provider_test( string $slug, string $nonce, string $success_message ): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( 'Unauthorized.' );
        }
        check_admin_referer( $nonce );

        $manager = SR_SMM_API_Manager::instance();
        $provider = $manager->get_provider( $slug );
        $result = $provider ? $provider->test_connection() : array( 'success' => false, 'message' => 'Provider not available.' );

        if ( $result['success'] ) {
            $count = isset( $result['data']['service_count'] ) ? ' Services: ' . (int) $result['data']['service_count'] . '.' : '';
            $message = $success_message . $count;
        } else {
            $message = (string) ( $result['message'] ?? 'Connection test failed.' );
        }

        $url = add_query_arg(
            array(
                'page'       => 'sr-smm-api',
                'sr_result'  => $result['success'] ? 'success' : 'error',
                'sr_message' => rawurlencode( $message ),
            ),
            admin_url( 'admin.php' )
        );
        wp_safe_redirect( $url );
        exit;
    }

    public function test_master_api(): void {
        $this->handle_provider_test( 'master_smm', 'sr_smm_test_master_api', 'Master SMM API connection successful.' );
    }

    public function test_smmx_spark_api(): void {
        $this->handle_provider_test( 'smmx_spark', 'sr_smm_test_smmx_spark_api', 'SMMX Spark API connection successful.' );
    }

    public function test_smmhid_api(): void {
        $this->handle_provider_test( 'smmhid', 'sr_smm_test_smmhid_api', 'SMM HID API connection successful.' );
    }
}
