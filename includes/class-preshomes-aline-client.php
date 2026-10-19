<?php
/**
 * Minimal Aline API client: creates a prospect with its webform activity and note.
 *
 * Every lead is sent as a create. Aline matches repeat people itself (its response marks
 * them "isduplicate"), and in the old plugin the look-up-by-email-then-update path never
 * matched in 232 logged submissions, so it is gone.
 */

defined( 'ABSPATH' ) || exit;

class PresHomesAlineClient {

    // WordPress defaults to 5 seconds; Aline often takes longer, which used to show up
    // as false failures followed by duplicate retries.
    const TIMEOUT = 30;

    private $endpoint;
    private $portal_id;
    private $keys;
    private $logger;

    /**
     * @param callable $logger function( string $message, string $level )
     */
    public function __construct( $endpoint, $portal_id, $primary_key, $secondary_key, $logger ) {
        $this->endpoint  = $endpoint;
        $this->portal_id = $portal_id;
        $this->keys      = array_values( array_filter( array( $primary_key, $secondary_key ) ) );
        $this->logger    = $logger;
    }

    /**
     * @param array $prospect first, last, email, phone, community, properties (name => value), note
     * @return array|WP_Error array( 'id' => int|null, 'duplicate' => bool ) on success
     */
    public function create_prospect( array $prospect ) {
        $properties = array(
            array( 'property' => 'FirstName', 'value' => $prospect['first'] ),
            array( 'property' => 'LastName', 'value' => $prospect['last'] ),
            array( 'property' => 'Home Phone', 'value' => $prospect['phone'] ),
            array( 'property' => 'Email', 'value' => $prospect['email'] ),
            array( 'property' => 'type', 'value' => 'prospect' ),
            array( 'property' => 'Status Code', 'value' => 'Not Yet Classified' ),
        );

        // Only send properties that have a value, so blanks never overwrite what sales entered.
        foreach ( $prospect['properties'] as $name => $value ) {
            if ( '' !== (string) $value ) {
                $properties[] = array( 'property' => $name, 'value' => (string) $value );
            }
        }

        $body = array(
            'individuals' => array(
                array(
                    'communities' => array( array( 'NameUnique' => $prospect['community'] ) ),
                    'properties'  => $properties,
                    'activities'  => array(
                        array(
                            'reInquiry'              => true,
                            'description'            => 'Webform',
                            'activityStatusMasterId' => 3,
                            'activityResultMasterId' => 3,
                            'activityTypeMasterId'   => 17,
                        ),
                    ),
                    'notes'       => array( array( 'Message' => (string) $prospect['note'] ) ),
                ),
            ),
        );

        $response = $this->post( $body );
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code    = wp_remote_retrieve_response_code( $response );
        $raw     = wp_remote_retrieve_body( $response );
        $decoded = json_decode( $raw, true );

        if ( 200 !== $code ) {
            return new WP_Error( 'aline_http_' . $code, sprintf( 'Aline returned HTTP %d: %s', $code, $this->excerpt( $raw ) ) );
        }

        $individual = isset( $decoded['Individuals'][0] ) ? $decoded['Individuals'][0] : array();

        return array(
            'id'        => isset( $individual['id'] ) ? (int) $individual['id'] : null,
            'duplicate' => ! empty( $individual['isduplicate'] ),
        );
    }

    /**
     * POSTs with the primary key, falling back to the secondary key only when the request
     * was refused or never reached Aline. A timeout is not retried: Aline may already have
     * created the lead, and a blind retry would add it twice.
     */
    private function post( array $body ) {
        $error = new WP_Error( 'aline_no_key', 'No Aline API key is set.' );

        foreach ( $this->keys as $index => $key ) {
            $response = wp_remote_post(
                $this->endpoint,
                array(
                    'timeout' => self::TIMEOUT,
                    'headers' => array(
                        'Ocp-Apim-Subscription-Key' => $key,
                        'Content-Type'              => 'application/json',
                        'PortalId'                  => $this->portal_id,
                    ),
                    'body'    => wp_json_encode( $body ),
                )
            );

            $label = 0 === $index ? 'primary' : 'secondary';

            if ( is_wp_error( $response ) ) {
                $message = $response->get_error_message();
                if ( false !== stripos( $message, 'timed out' ) || false !== stripos( $message, 'timeout' ) ) {
                    return new WP_Error( 'aline_timeout', 'Aline did not answer within ' . self::TIMEOUT . ' seconds. The lead may still have been created: check Aline before resending. (' . $message . ')' );
                }
                call_user_func( $this->logger, "Aline request with the {$label} key failed: {$message}", 'error' );
                $error = $response;
                continue;
            }

            $code = wp_remote_retrieve_response_code( $response );
            if ( in_array( $code, array( 401, 403 ), true ) ) {
                call_user_func( $this->logger, "Aline refused the {$label} key (HTTP {$code}).", 'error' );
                $error = new WP_Error( 'aline_auth', "Aline refused the API key (HTTP {$code})." );
                continue;
            }

            return $response;
        }

        return $error;
    }

    private function excerpt( $text ) {
        $text = trim( preg_replace( '/\s+/', ' ', (string) $text ) );
        return strlen( $text ) > 300 ? substr( $text, 0, 300 ) . '…' : $text;
    }
}
