<?php
/**
 * Plugin Name: Shohelrana SMM API Manager
 * Plugin URI: https://shohelranaweb.com
 * Description: Provider-agnostic WooCommerce SMM API automation with Master SMM, SMMX Spark, and SMM HID adapters.
 * Version: 0.4.0
 * Author: Shohel Rana
 * Author URI: https://shohelrana.top/
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SR_SMM_API_VERSION', '0.4.0' );
define( 'SR_SMM_API_FILE', __FILE__ );
define( 'SR_SMM_API_PATH', plugin_dir_path( __FILE__ ) );
define( 'SR_SMM_API_URL', plugin_dir_url( __FILE__ ) );

require_once SR_SMM_API_PATH . 'includes/class-provider.php';
require_once SR_SMM_API_PATH . 'providers/class-master-smm.php';
require_once SR_SMM_API_PATH . 'providers/class-smmx-spark.php';
require_once SR_SMM_API_PATH . 'providers/class-smmhid.php';
require_once SR_SMM_API_PATH . 'includes/class-api-manager.php';
require_once SR_SMM_API_PATH . 'includes/class-order-handler.php';
require_once SR_SMM_API_PATH . 'admin/class-settings.php';

function sr_smm_api_default_settings(): array {
    return array(
        'providers' => array(
            'master_smm' => array(
                'enabled' => false,
                'name'    => 'Master SMM',
                'url'     => 'https://api.mastersmmprovider.com',
                'api_key' => '',
            ),
            'smmx_spark' => array(
                'enabled' => false,
                'name'    => 'SMMX Spark',
                'url'     => 'https://smmxspark.com/api/v2',
                'api_key' => '',
            ),
            'smmhid' => array(
                'enabled' => false,
                'name'    => 'SMM HID',
                'url'     => 'https://smmhid.com/api/v2',
                'api_key' => '',
            ),
        ),
    );
}

register_activation_hook( __FILE__, function () {
    $defaults = sr_smm_api_default_settings();
    $existing = get_option( 'sr_smm_api_settings', array() );

    if ( ! is_array( $existing ) ) {
        $existing = array();
    }

    $merged = array_replace_recursive( $defaults, $existing );
    update_option( 'sr_smm_api_settings', $merged );

    if ( false === get_option( 'sr_smm_api_test_mode', null ) ) {
        add_option( 'sr_smm_api_test_mode', true );
    }
} );

add_action( 'plugins_loaded', function () {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }

    SR_SMM_API_Manager::instance();
    SR_SMM_Order_Handler::instance();
    SR_SMM_API_Settings::instance();
} );
