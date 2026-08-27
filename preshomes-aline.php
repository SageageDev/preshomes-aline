<?php
/**
 * Plugin Name: Presbyterian Homes - Gravity Forms to Aline CRM
 * Plugin URI: https://github.com/SageageDev/preshomes-aline
 * Author: Aaron DeMent
 * Author URI: https://github.com/SageageDev/preshomes-aline
 * Description: Sends Presbyterian Homes Gravity Forms submissions to the Enquire/Aline CRM
 * Version: 0.1.3
 * License: GPL2
 * License URL: http://www.gnu.org/licenses/gpl-2.0.txt
 * text-domain: preshomes-aline
*/

///die if not in true wordpress environment
defined( 'ABSPATH' ) || die( 'No entry' );

define( 'PRESHOMES_ALINE_VERSION', '1.0' );

add_action( 'gform_loaded', array( 'PresHomes_Aline_Bootstrap', 'load' ), 5 );

class PresHomes_Aline_Bootstrap {

    public static function load() {

        if ( ! method_exists( 'GFForms', 'include_addon_framework' ) ) {
            return;
        }

        require_once( 'class-preshomes-aline.php' );

        GFAddOn::register( 'PresHomesAlineFeed' );
    }

}

function preshomes_aline() {
    return PresHomesAlineFeed::get_instance();
}

// Add settings page
// Note: the gravity_api_trap_* option names below are intentionally unchanged from
// the plugin's original naming — this plugin has been live in production, and renaming
// them would orphan the already-configured Portal ID/API keys on deployment.
add_action( 'admin_menu', 'preshomes_aline_settings_page' );

function preshomes_aline_settings_page() {
    add_options_page(
        'Presbyterian Homes Aline Settings',
        'Presbyterian Homes Aline',
        'manage_options',
        'preshomes-aline',
        'preshomes_aline_settings'
    );
}

// settings page
function preshomes_aline_settings() {
    ?>
    <div class="wrap">
        <h1>Presbyterian Homes Aline Settings</h1>

        <form method="post" action="options.php">
            <?php settings_fields( 'preshomes-aline' ); ?>
            <table class="form-table">
                <tr>
                    <th scope="row">Portal ID:</th>
                    <td><input type="text" name="gravity_api_trap_portal_id" value="<?php echo esc_attr( get_option( 'gravity_api_trap_portal_id' ) ); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row">Primary API Key:</th>
                    <td><input type="text" name="gravity_api_trap_primary_api_key" value="<?php echo esc_attr( get_option( 'gravity_api_trap_primary_api_key' ) ); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row">Secondary API Key:</th>
                    <td><input type="text" name="gravity_api_trap_secondary_api_key" value="<?php echo esc_attr( get_option( 'gravity_api_trap_secondary_api_key' ) ); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row">Endpoint URL:</th>
                    <td><input type="text" name="gravity_api_trap_endpoint_url" value="<?php echo esc_attr( get_option( 'gravity_api_trap_endpoint_url' ) ); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row">Timezone ID:</th>
                    <td><input type="text" name="gravity_api_trap_timezone_id" value="<?php echo esc_attr( get_option( 'gravity_api_trap_timezone_id' ) ); ?>" /></td>
                    <td>Time is an integer (need definition from Enquire on this)</td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

// Register settings
add_action( 'admin_init', 'preshomes_aline_register_settings' );

function preshomes_aline_register_settings() {
    register_setting( 'preshomes-aline', 'gravity_api_trap_portal_id' );
    register_setting( 'preshomes-aline', 'gravity_api_trap_primary_api_key' );
    register_setting( 'preshomes-aline', 'gravity_api_trap_secondary_api_key' );
    register_setting( 'preshomes-aline', 'gravity_api_trap_endpoint_url' );
    register_setting( 'preshomes-aline', 'gravity_api_trap_timezone_id' );
}
