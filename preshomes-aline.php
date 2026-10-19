<?php
/**
 * Plugin Name: Presbyterian Homes - Gravity Forms to Aline CRM
 * Plugin URI: https://github.com/SageageDev/preshomes-aline
 * Author: SageAge
 * Author URI: https://github.com/SageageDev/preshomes-aline
 * Description: Sends Presbyterian Homes Gravity Forms submissions to the Aline CRM. Captures UTM attribution and works out the community, care level and market source itself, so forms need no script or hidden mapping fields.
 * Version: 0.2.0
 * Requires PHP: 7.4
 * License: GPL2
 * License URL: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: preshomes-aline
 */

defined( 'ABSPATH' ) || exit;

define( 'PRESHOMES_ALINE_VERSION', '0.2.0' );
define( 'PRESHOMES_ALINE_FILE', __FILE__ );
define( 'PRESHOMES_ALINE_COOKIE', 'pha_attr' );

add_action( 'gform_loaded', 'preshomes_aline_load', 5 );

function preshomes_aline_load() {
    if ( ! method_exists( 'GFForms', 'include_feed_addon_framework' ) ) {
        return;
    }

    require_once __DIR__ . '/includes/class-preshomes-aline-client.php';
    require_once __DIR__ . '/class-preshomes-aline.php';

    GFAddOn::register( 'PresHomesAlineFeed' );
}

function preshomes_aline() {
    return PresHomesAlineFeed::get_instance();
}

// Attribution script on every front-end page: remembers the visit's UTMs, click IDs and
// external referrer in a first-party cookie, which the add-on reads when a form is submitted.
// It has to run in the browser because WP Engine's page cache never passes utm_* to PHP.
add_action( 'wp_enqueue_scripts', 'preshomes_aline_enqueue_attribution' );

function preshomes_aline_enqueue_attribution() {
    $file = 'js/attribution.js';

    wp_enqueue_script(
        'preshomes-aline-attribution',
        plugins_url( $file, __FILE__ ),
        array(),
        PRESHOMES_ALINE_VERSION . '.' . filemtime( __DIR__ . '/' . $file ),
        array( 'in_footer' => true, 'strategy' => 'defer' )
    );

    wp_add_inline_script(
        'preshomes-aline-attribution',
        'window.preshomesAline = ' . wp_json_encode( array( 'cookie' => PRESHOMES_ALINE_COOKIE, 'days' => 90 ) ) . ';',
        'before'
    );
}
