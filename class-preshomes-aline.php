<?php
/**
 * Gravity Forms feed add-on that sends Presbyterian Homes leads to Aline.
 *
 * The forms only need the visible fields (name, email, phone, message, "I'm Interested In").
 * Everything the old forms did with script blocks and hidden mapping fields happens here:
 * - attribution (UTMs, click IDs, referrer) comes from the pha_attr cookie, see js/attribution.js;
 * - the community comes from a Community field, the event's category, the page URL, or the default;
 * - care level and expansion status come from the Interested In answer via a lookup table;
 * - the Market Source is worked out from the attribution;
 * - "don't send" cases use the feed's own condition instead of a NOTrigger field.
 */

defined( 'ABSPATH' ) || exit;

GFForms::include_feed_addon_framework();

class PresHomesAlineFeed extends GFFeedAddOn {

    protected $_version                  = PRESHOMES_ALINE_VERSION;
    protected $_min_gravityforms_version = '2.8';
    protected $_slug                     = 'preshomes-aline';
    protected $_path                     = 'preshomes-aline/preshomes-aline.php';
    protected $_full_path                = PRESHOMES_ALINE_FILE;
    protected $_title                    = 'Presbyterian Homes - Aline CRM';
    protected $_short_title              = 'Aline CRM';

    // Attribution values stored on each entry (entry meta key => cookie key).
    const ATTRIBUTION = array(
        'pha_utm_source'   => 'utm_source',
        'pha_utm_medium'   => 'utm_medium',
        'pha_utm_campaign' => 'utm_campaign',
        'pha_utm_id'       => 'utm_id',
        'pha_utm_term'     => 'utm_term',
        'pha_utm_content'  => 'utm_content',
        'pha_gclid'        => 'gclid',
        'pha_fbclid'       => 'fbclid',
        'pha_msclkid'      => 'msclkid',
        'pha_referrer'     => 'referrer',
        'pha_landing'      => 'landing',
    );

    // Market Source values from Presbyterian's Aline list (PHIMarketSources.csv).
    const MS_PPC            = 'PPC Form Fills';
    const MS_PAID_SOCIAL    = 'Paid Social Media';
    const MS_SOCIAL         = 'Social Media/Facebook';
    const MS_PROGRAMMATIC   = 'Web: Programmatic Ads';
    const MS_EMAIL          = 'EMAIL BLAST';
    const MS_ORGANIC_SEARCH = 'Web: Organic Search';
    const MS_WEBSITE        = 'WEBSITE';
    const MS_REFERRAL       = 'Referral: Resident';

    const DEFAULT_COMMUNITIES = "westminster-place | WestminsterPlace\nlake-forest-place | LakeForestPlacePH\nthe-moorings | TheMooringsPH\nthe-moorings-of-arlington-heights | TheMooringsPH\nten-twenty-grove | PresHomesTenTwentyGrove";

    const DEFAULT_INTERESTS = "Independent Living | Independent Living\nAssisted Living | Assisted Living\nMemory Care | Memory Care\nMemory Support | Memory Care\nSkilled Nursing | Skilled Nursing\nRehab | Rehab\nRehabilitation & Therapy | Rehab\nRespite Care | Respite\nExpansion | Independent Living | 1. Active Interest\nClub 1904 | Independent Living";

    const DEFAULT_SOURCE_OVERRIDES = "aplaceformom | A Place for Mom\ncaring | Caring.com\nconversionlogix | Conversion Logix";

    private static $_instance = null;

    public static function get_instance() {
        if ( null === self::$_instance ) {
            self::$_instance = new self();
        }

        return self::$_instance;
    }

    // ---------------------------------------------------------------- Settings

    public function plugin_settings_fields() {
        return array(
            array(
                'title'  => esc_html__( 'Aline API', 'preshomes-aline' ),
                'fields' => array(
                    array( 'name' => 'endpoint_url', 'label' => esc_html__( 'Endpoint URL', 'preshomes-aline' ), 'type' => 'text', 'class' => 'large', 'required' => true ),
                    array( 'name' => 'portal_id', 'label' => esc_html__( 'Portal ID', 'preshomes-aline' ), 'type' => 'text', 'required' => true ),
                    array( 'name' => 'primary_key', 'label' => esc_html__( 'Primary API Key', 'preshomes-aline' ), 'type' => 'text', 'input_type' => 'password', 'class' => 'medium', 'required' => true ),
                    array( 'name' => 'secondary_key', 'label' => esc_html__( 'Secondary API Key', 'preshomes-aline' ), 'type' => 'text', 'input_type' => 'password', 'class' => 'medium', 'tooltip' => esc_html__( 'Used only if Aline refuses the primary key or cannot be reached.', 'preshomes-aline' ) ),
                ),
            ),
            array(
                'title'       => esc_html__( 'Lead mapping', 'preshomes-aline' ),
                'description' => esc_html__( 'One rule per line, columns separated by |. Matching ignores capitals and spacing.', 'preshomes-aline' ),
                'fields'      => array(
                    array(
                        'name'          => 'default_community',
                        'label'         => esc_html__( 'Default community', 'preshomes-aline' ),
                        'type'          => 'text',
                        'default_value' => 'PresbyterianHomesCorporate',
                        'tooltip'       => esc_html__( 'Aline NameUnique used when no community can be found from the form, event or page.', 'preshomes-aline' ),
                    ),
                    array(
                        'name'          => 'communities',
                        'label'         => esc_html__( 'Communities', 'preshomes-aline' ),
                        'type'          => 'textarea',
                        'class'         => 'medium',
                        'default_value' => self::DEFAULT_COMMUNITIES,
                        'description'   => esc_html__( 'page slug, event category slug or community name | Aline NameUnique', 'preshomes-aline' ),
                    ),
                    array(
                        'name'          => 'interests',
                        'label'         => esc_html__( 'Interested In', 'preshomes-aline' ),
                        'type'          => 'textarea',
                        'class'         => 'medium',
                        'default_value' => self::DEFAULT_INTERESTS,
                        'description'   => esc_html__( 'form answer | Aline Care Level | Aline Expansion Status (optional)', 'preshomes-aline' ),
                    ),
                    array(
                        'name'          => 'default_care_level',
                        'label'         => esc_html__( 'Default care level', 'preshomes-aline' ),
                        'type'          => 'text',
                        'default_value' => 'Independent Living',
                        'tooltip'       => esc_html__( 'Sent when the form has no Interested In answer, or an answer not in the list above.', 'preshomes-aline' ),
                    ),
                    array(
                        'name'          => 'source_overrides',
                        'label'         => esc_html__( 'Market Source by utm_source', 'preshomes-aline' ),
                        'type'          => 'textarea',
                        'class'         => 'medium',
                        'default_value' => self::DEFAULT_SOURCE_OVERRIDES,
                        'description'   => esc_html__( 'text found in utm_source | Aline Market Source. Checked before the built-in rules.', 'preshomes-aline' ),
                    ),
                ),
            ),
        );
    }

    public function feed_settings_fields() {
        return array(
            array(
                'title'  => esc_html__( 'Aline CRM feed', 'preshomes-aline' ),
                'fields' => array(
                    array(
                        'name'     => 'feedName',
                        'label'    => esc_html__( 'Name', 'preshomes-aline' ),
                        'type'     => 'text',
                        'required' => true,
                        'class'    => 'medium',
                    ),
                    array(
                        'name'          => 'feedType',
                        'label'         => esc_html__( 'Who is the prospect?', 'preshomes-aline' ),
                        'type'          => 'radio',
                        'horizontal'    => true,
                        'default_value' => 'standard',
                        'choices'       => array(
                            array( 'label' => esc_html__( 'The person filling in the form', 'preshomes-aline' ), 'value' => 'standard' ),
                            array( 'label' => esc_html__( 'The person they are referring', 'preshomes-aline' ), 'value' => 'referral' ),
                        ),
                    ),
                    array(
                        'name'      => 'fieldMap',
                        'label'     => esc_html__( 'Form fields', 'preshomes-aline' ),
                        'type'      => 'field_map',
                        'field_map' => array(
                            array( 'name' => 'first', 'label' => esc_html__( 'First Name', 'preshomes-aline' ), 'required' => true ),
                            array( 'name' => 'last', 'label' => esc_html__( 'Last Name', 'preshomes-aline' ), 'required' => true ),
                            array( 'name' => 'email', 'label' => esc_html__( 'Email', 'preshomes-aline' ), 'required' => true, 'field_type' => array( 'email', 'hidden', 'text' ) ),
                            array( 'name' => 'phone', 'label' => esc_html__( 'Phone', 'preshomes-aline' ) ),
                            array( 'name' => 'message', 'label' => esc_html__( 'Message', 'preshomes-aline' ) ),
                            array( 'name' => 'interest', 'label' => esc_html__( 'Interested In', 'preshomes-aline' ), 'tooltip' => esc_html__( 'If this field is hidden by conditional logic, the visible field with the same label is used instead.', 'preshomes-aline' ) ),
                            array( 'name' => 'community', 'label' => esc_html__( 'Community', 'preshomes-aline' ), 'tooltip' => esc_html__( 'Optional. Without it, the community comes from the event category or the page the form is on.', 'preshomes-aline' ) ),
                        ),
                    ),
                    array(
                        'name'       => 'referralMap',
                        'label'      => esc_html__( 'Person being referred', 'preshomes-aline' ),
                        'type'       => 'field_map',
                        'dependency' => array( 'live' => true, 'fields' => array( array( 'field' => 'feedType', 'values' => array( 'referral' ) ) ) ),
                        'field_map'  => array(
                            array( 'name' => 'first', 'label' => esc_html__( 'First Name', 'preshomes-aline' ), 'required' => true ),
                            array( 'name' => 'last', 'label' => esc_html__( 'Last Name', 'preshomes-aline' ), 'required' => true ),
                            array( 'name' => 'email', 'label' => esc_html__( 'Email', 'preshomes-aline' ) ),
                            array( 'name' => 'phone', 'label' => esc_html__( 'Phone', 'preshomes-aline' ) ),
                        ),
                    ),
                    array(
                        'name'    => 'marketSource',
                        'label'   => esc_html__( 'Market Source', 'preshomes-aline' ),
                        'type'    => 'text',
                        'class'   => 'medium',
                        'tooltip' => esc_html__( 'Leave blank to work it out from how the visitor arrived (referral feeds default to "Referral: Resident"). Fill in to always send this value.', 'preshomes-aline' ),
                    ),
                    array(
                        'name'           => 'condition',
                        'label'          => esc_html__( 'Condition', 'preshomes-aline' ),
                        'type'           => 'feed_condition',
                        'checkbox_label' => esc_html__( 'Only send to Aline if', 'preshomes-aline' ),
                        'instructions'   => esc_html__( 'Send to Aline if', 'preshomes-aline' ),
                        'tooltip'        => esc_html__( 'For example, skip career, volunteer and vendor inquiries.', 'preshomes-aline' ),
                    ),
                ),
            ),
        );
    }

    public function feed_list_columns() {
        return array(
            'feedName' => esc_html__( 'Name', 'preshomes-aline' ),
            'feedType' => esc_html__( 'Prospect', 'preshomes-aline' ),
        );
    }

    public function get_column_value_feedType( $feed ) {
        return 'referral' === rgars( $feed, 'meta/feedType' ) ? esc_html__( 'Person referred', 'preshomes-aline' ) : esc_html__( 'Form submitter', 'preshomes-aline' );
    }

    // ---------------------------------------------------------------- Attribution on entries

    /**
     * Registered on every form, not just forms with a feed: Gravity Forms caches this list per
     * request, and attribution is worth having on all entries anyway.
     */
    public function get_entry_meta( $entry_meta, $form_id ) {
        foreach ( self::ATTRIBUTION as $meta_key => $cookie_key ) {
            $entry_meta[ $meta_key ] = array(
                'label'                      => 'Aline: ' . $cookie_key,
                'is_numeric'                 => false,
                'is_default_column'          => false,
                'update_entry_meta_callback' => array( $this, 'attribution_meta_value' ),
            );
        }

        return $entry_meta;
    }

    /**
     * Called by Gravity Forms while the entry is saved, in the visitor's request, so the
     * attribution cookie is available. Keeps an existing value when an entry is edited later.
     */
    public function attribution_meta_value( $key, $entry, $form ) {
        $existing = gform_get_meta( rgar( $entry, 'id' ), $key );
        if ( false !== $existing && null !== $existing && '' !== $existing ) {
            return $existing;
        }

        $cookie = $this->read_attribution_cookie();
        $field  = self::ATTRIBUTION[ $key ];

        return isset( $cookie[ $field ] ) ? sanitize_text_field( $cookie[ $field ] ) : '';
    }

    private function read_attribution_cookie() {
        $raw  = isset( $_COOKIE[ PRESHOMES_ALINE_COOKIE ] ) ? wp_unslash( $_COOKIE[ PRESHOMES_ALINE_COOKIE ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded and sanitized per value.
        $data = json_decode( $raw, true );

        return is_array( $data ) ? $data : array();
    }

    private function get_entry_attribution( $entry ) {
        $attribution = array();

        foreach ( self::ATTRIBUTION as $meta_key => $cookie_key ) {
            $value = rgar( $entry, $meta_key );
            if ( '' === (string) $value ) {
                $value = gform_get_meta( rgar( $entry, 'id' ), $meta_key );
            }
            $attribution[ $cookie_key ] = trim( (string) $value );
        }

        return $attribution;
    }

    // ---------------------------------------------------------------- Processing

    public function process_feed( $feed, $entry, $form ) {
        $endpoint = trim( (string) $this->get_plugin_setting( 'endpoint_url' ) );
        $portal   = trim( (string) $this->get_plugin_setting( 'portal_id' ) );
        $primary  = trim( (string) $this->get_plugin_setting( 'primary_key' ) );

        if ( '' === $endpoint || '' === $portal || '' === $primary ) {
            $this->add_feed_error( 'Not sent: the Aline endpoint, portal ID or API key is missing (Forms > Settings > Aline CRM).', $feed, $entry, $form );
            return $entry;
        }

        $map         = $this->get_field_map_fields( $feed, 'fieldMap' );
        $is_referral = 'referral' === rgars( $feed, 'meta/feedType' );
        $submitter   = $this->person( $form, $entry, $map );
        $prospect    = $is_referral ? $this->person( $form, $entry, $this->get_field_map_fields( $feed, 'referralMap' ) ) : $submitter;

        if ( '' === $prospect['first'] && '' === $prospect['last'] ) {
            $this->add_feed_error( 'Not sent: the prospect has no name.', $feed, $entry, $form );
            return $entry;
        }
        if ( ! $is_referral && '' === $prospect['email'] ) {
            $this->add_feed_error( 'Not sent: no email address.', $feed, $entry, $form );
            return $entry;
        }

        $source_url = (string) rgar( $entry, 'source_url' );
        $post       = $this->post_from_url( $source_url );
        $event      = $this->event_details( $post );

        $community_value = $this->mapped_value( $form, $entry, $map, 'community' );
        $community       = $this->resolve_community( $community_value, $post, $source_url );

        $interest = $this->interest_value( $form, $entry, $map );
        list( $care_level, $expansion ) = $this->resolve_interest( $interest );

        $attribution   = $this->get_entry_attribution( $entry );
        $market_source = trim( (string) rgars( $feed, 'meta/marketSource' ) );
        if ( '' === $market_source ) {
            $market_source = $is_referral ? self::MS_REFERRAL : $this->derive_market_source( $attribution );
        }

        $note = $this->build_note( $form, $entry, $feed, $map, compact( 'submitter', 'is_referral', 'source_url', 'event', 'interest', 'care_level', 'community', 'market_source', 'attribution' ) );

        $client = new PresHomesAlineClient(
            $endpoint,
            $portal,
            $primary,
            trim( (string) $this->get_plugin_setting( 'secondary_key' ) ),
            array( $this, 'log' )
        );

        $result = $client->create_prospect(
            array(
                'first'      => $prospect['first'],
                'last'       => $prospect['last'],
                'email'      => $prospect['email'],
                'phone'      => $prospect['phone'],
                'community'  => $community,
                'note'       => $note,
                'properties' => array(
                    'Care Level'       => $care_level,
                    'Expansion Status' => $expansion,
                    'UTM Source'       => $attribution['utm_source'],
                    'UTM Medium'       => $attribution['utm_medium'],
                    'UTM Campaign'     => $attribution['utm_campaign'],
                    'UTM Id'           => $attribution['utm_id'],
                    'GCLID'            => $attribution['gclid'],
                    'Market Source'    => $market_source,
                ),
            )
        );

        if ( is_wp_error( $result ) ) {
            $this->add_feed_error( 'Not sent to Aline: ' . $result->get_error_message(), $feed, $entry, $form );
            return $entry;
        }

        $this->add_note(
            $entry['id'],
            sprintf(
                'Sent to Aline (%s, %s, %s)%s%s.',
                $community,
                $care_level,
                $market_source,
                $result['id'] ? ': individual #' . $result['id'] : '',
                $result['duplicate'] ? ', matched an existing person' : ''
            ),
            'success'
        );
        $this->log_debug( __METHOD__ . "(): Entry #{$entry['id']} sent to Aline, community {$community}." );

        return $entry;
    }

    /** Logger passed to the client; writes to Gravity Forms logging (Forms > Settings > Logging). */
    public function log( $message, $level = 'debug' ) {
        if ( 'error' === $level ) {
            $this->log_error( $message );
        } else {
            $this->log_debug( $message );
        }
    }

    private function mapped_value( $form, $entry, $map, $key ) {
        if ( empty( $map[ $key ] ) ) {
            return '';
        }

        return trim( (string) $this->get_field_value( $form, $entry, $map[ $key ] ) );
    }

    private function person( $form, $entry, $map ) {
        return array(
            'first' => $this->mapped_value( $form, $entry, $map, 'first' ),
            'last'  => $this->mapped_value( $form, $entry, $map, 'last' ),
            'email' => $this->mapped_value( $form, $entry, $map, 'email' ),
            'phone' => preg_replace( '/\D/', '', $this->mapped_value( $form, $entry, $map, 'phone' ) ),
        );
    }

    /**
     * The Interested In answer. Forms can have several "I'm Interested In" dropdowns shown by
     * conditional logic (one per page type); if the mapped one is hidden or empty, use the
     * visible one with the same label.
     */
    private function interest_value( $form, $entry, $map ) {
        $value = $this->mapped_value( $form, $entry, $map, 'interest' );
        if ( '' !== $value || empty( $map['interest'] ) ) {
            return $value;
        }

        $mapped = GFAPI::get_field( $form, $map['interest'] );
        if ( ! $mapped ) {
            return '';
        }

        foreach ( $form['fields'] as $field ) {
            if ( $field->id == $mapped->id || $field->label !== $mapped->label ) {
                continue;
            }
            if ( GFFormsModel::is_field_hidden( $form, $field, array(), $entry ) ) {
                continue;
            }
            $value = trim( (string) $field->get_value_export( $entry, $field->id, true ) );
            if ( '' !== $value ) {
                return $value;
            }
        }

        return '';
    }

    // ---------------------------------------------------------------- Lookups

    /** Parses a settings textarea into rows of trimmed columns, skipping blank and # lines. */
    private function rules( $setting, $default ) {
        $text = $this->get_plugin_setting( $setting );
        if ( null === $text || false === $text ) {
            $text = $default;
        }

        $rows = array();
        foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
            $line = trim( $line );
            if ( '' === $line || '#' === $line[0] ) {
                continue;
            }
            $rows[] = array_map( 'trim', explode( '|', $line ) );
        }

        return $rows;
    }

    private function community_map() {
        $map = array();
        foreach ( $this->rules( 'communities', self::DEFAULT_COMMUNITIES ) as $row ) {
            if ( ! empty( $row[0] ) && ! empty( $row[1] ) ) {
                $map[ sanitize_title( $row[0] ) ] = $row[1];
            }
        }

        return $map;
    }

    /**
     * Community, in order: the form's Community field (a name, slug or NameUnique), the event's
     * category, the community page the form sits under, then the default community.
     */
    private function resolve_community( $value, $post, $url ) {
        $map = $this->community_map();

        if ( '' !== $value ) {
            if ( in_array( $value, $map, true ) ) {
                return $value;
            }
            $slug = sanitize_title( $value );
            if ( isset( $map[ $slug ] ) ) {
                return $map[ $slug ];
            }
            $this->log_debug( __METHOD__ . "(): Community field value '{$value}' is not in the Communities list; trying the page." );
        }

        if ( $post && taxonomy_exists( 'event-categories' ) ) {
            $terms = get_the_terms( $post, 'event-categories' );
            foreach ( is_array( $terms ) ? $terms : array() as $term ) {
                if ( isset( $map[ $term->slug ] ) ) {
                    return $map[ $term->slug ];
                }
            }
        }

        $path = (string) wp_parse_url( $url, PHP_URL_PATH );
        foreach ( array_filter( explode( '/', $path ) ) as $segment ) {
            $segment = sanitize_title( rawurldecode( $segment ) );
            if ( isset( $map[ $segment ] ) ) {
                return $map[ $segment ];
            }
        }

        if ( $post ) {
            foreach ( get_post_ancestors( $post ) as $ancestor_id ) {
                $slug = get_post_field( 'post_name', $ancestor_id );
                if ( isset( $map[ $slug ] ) ) {
                    return $map[ $slug ];
                }
            }
        }

        $default = trim( (string) $this->get_plugin_setting( 'default_community' ) );

        return '' !== $default ? $default : 'PresbyterianHomesCorporate';
    }

    /** @return array( care level, expansion status ) */
    private function resolve_interest( $answer ) {
        $default = trim( (string) $this->get_plugin_setting( 'default_care_level' ) );
        if ( '' === $default ) {
            $default = 'Independent Living';
        }

        if ( '' === $answer ) {
            return array( $default, '' );
        }

        $key = sanitize_title( $answer );
        foreach ( $this->rules( 'interests', self::DEFAULT_INTERESTS ) as $row ) {
            if ( sanitize_title( $row[0] ) === $key ) {
                return array( ! empty( $row[1] ) ? $row[1] : $default, isset( $row[2] ) ? $row[2] : '' );
            }
        }

        $this->log_debug( __METHOD__ . "(): Interested In answer '{$answer}' is not in the list; sending the default care level." );

        return array( $default, '' );
    }

    /**
     * Picks a value from Presbyterian's Aline Market Source list based on how the visitor
     * arrived. Filter: preshomes_aline_market_source( $value, $attribution ).
     */
    public function derive_market_source( array $a ) {
        $source   = strtolower( $a['utm_source'] );
        $medium   = strtolower( $a['utm_medium'] );
        $referrer = strtolower( (string) wp_parse_url( $a['referrer'], PHP_URL_HOST ) );
        $value    = self::MS_WEBSITE;

        $has = function ( $haystack, $needles ) {
            foreach ( $needles as $needle ) {
                if ( '' !== $haystack && false !== strpos( $haystack, $needle ) ) {
                    return true;
                }
            }
            return false;
        };

        $social_sources = array( 'facebook', 'fb', 'instagram', 'ig', 'meta', 'linkedin', 'twitter', 'x.com', 'tiktok', 'pinterest', 'youtube', 'nextdoor' );
        $is_social      = $has( $source, $social_sources ) || $has( $referrer, array( 'facebook.', 'instagram.', 'linkedin.', 't.co', 'twitter.', 'x.com', 'tiktok.', 'pinterest.', 'youtube.', 'nextdoor.' ) );
        $is_paid        = $has( $medium, array( 'cpc', 'ppc', 'sem', 'paid', 'cpm', 'ads' ) );
        $override       = null;

        foreach ( $this->rules( 'source_overrides', self::DEFAULT_SOURCE_OVERRIDES ) as $row ) {
            if ( ! empty( $row[0] ) && ! empty( $row[1] ) && $has( $source, array( strtolower( $row[0] ) ) ) ) {
                $override = $row[1];
                break;
            }
        }

        if ( $override ) {
            $value = $override;
        } elseif ( $has( $medium, array( 'email', 'newsletter' ) ) || $has( $source, array( 'email', 'newsletter', 'mailchimp', 'constant' ) ) ) {
            $value = self::MS_EMAIL;
        } elseif ( $has( $medium, array( 'display', 'programmatic', 'banner', 'cpm', 'ctv', 'ott' ) ) ) {
            $value = self::MS_PROGRAMMATIC;
        } elseif ( ( $is_social || '' !== $a['fbclid'] || $has( $medium, array( 'social' ) ) ) && $is_paid ) {
            $value = self::MS_PAID_SOCIAL;
        } elseif ( '' !== $a['gclid'] || '' !== $a['msclkid'] || $is_paid ) {
            $value = self::MS_PPC;
        } elseif ( $is_social || '' !== $a['fbclid'] || $has( $medium, array( 'social' ) ) ) {
            $value = self::MS_SOCIAL;
        } elseif ( 'organic' === $medium || ( '' === $source && $has( $referrer, array( 'google.', 'bing.', 'yahoo.', 'duckduckgo.', 'ecosia.', 'baidu.', 'search.' ) ) ) ) {
            $value = self::MS_ORGANIC_SEARCH;
        }

        return apply_filters( 'preshomes_aline_market_source', $value, $a );
    }

    private function post_from_url( $url ) {
        if ( '' === $url ) {
            return null;
        }

        $post_id = url_to_postid( $url );

        return $post_id ? get_post( $post_id ) : null;
    }

    /** Name and start of the Events Manager event the form was submitted from, if any. */
    private function event_details( $post ) {
        if ( ! $post || 'event' !== $post->post_type ) {
            return array();
        }

        $date = trim( get_post_meta( $post->ID, '_event_start_date', true ) . ' ' . get_post_meta( $post->ID, '_event_start_time', true ) );
        if ( '' !== $date && false !== strtotime( $date ) ) {
            $all_day = get_post_meta( $post->ID, '_event_all_day', true );
            $date    = wp_date( $all_day ? 'l, F j, Y' : 'l, F j, Y g:i a', strtotime( $date ), new DateTimeZone( 'UTC' ) );
        }

        return array(
            'name' => get_the_title( $post ),
            'date' => $date,
        );
    }

    // ---------------------------------------------------------------- Note

    /**
     * The Aline note: what the person wrote, then everything else they answered (fields not
     * already sent as Aline properties), then where the lead came from.
     */
    private function build_note( $form, $entry, $feed, $map, $c ) {
        $lines   = array();
        $message = $this->mapped_value( $form, $entry, $map, 'message' );

        if ( '' !== $message ) {
            $lines[] = $message;
            $lines[] = '';
        }

        if ( $c['is_referral'] ) {
            $s       = $c['submitter'];
            $lines[] = 'Referred by: ' . trim( $s['first'] . ' ' . $s['last'] ) . ( $s['email'] ? ', ' . $s['email'] : '' ) . ( $s['phone'] ? ', ' . $s['phone'] : '' );
        }

        if ( ! empty( $c['event'] ) ) {
            $lines[] = 'Event: ' . $c['event']['name'] . ( $c['event']['date'] ? ' (' . $c['event']['date'] . ')' : '' );
        }

        if ( '' !== $c['interest'] ) {
            $lines[] = 'Interested In: ' . $c['interest'];
        }

        $skip = array_filter( array_merge( array_values( $map ), array_values( $this->get_field_map_fields( $feed, 'referralMap' ) ) ) );
        foreach ( $form['fields'] as $field ) {
            if ( in_array( $field->type, array( 'html', 'section', 'page', 'captcha', 'honeypot' ), true ) ) {
                continue;
            }
            if ( in_array( (string) $field->id, array_map( 'strval', $skip ), true ) || $field->label === 'source_url' ) {
                continue;
            }
            if ( GFFormsModel::is_field_hidden( $form, $field, array(), $entry ) ) {
                continue;
            }
            $value = trim( (string) $field->get_value_export( $entry, $field->id, true ) );
            if ( '' === $value || ( '' !== $c['interest'] && $value === $c['interest'] ) ) {
                continue;
            }
            $lines[] = wp_strip_all_tags( $field->label ) . ': ' . $value;
        }

        $lines[] = '';
        $lines[] = 'Form: ' . $form['title'] . ' (entry #' . $entry['id'] . ')';
        $lines[] = 'Page: ' . $c['source_url'];
        $lines[] = 'Community: ' . $c['community'] . ' | Care Level: ' . $c['care_level'] . ' | Market Source: ' . $c['market_source'];

        $a        = $c['attribution'];
        $tracking = array();
        foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_id', 'utm_term', 'utm_content', 'gclid', 'fbclid', 'msclkid', 'referrer', 'landing' ) as $key ) {
            if ( '' !== $a[ $key ] ) {
                $tracking[] = $key . '=' . $a[ $key ];
            }
        }
        if ( $tracking ) {
            $lines[] = 'Tracking: ' . implode( ' | ', $tracking );
        }

        return implode( "\n", $lines );
    }
}
