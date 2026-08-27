<?php

defined( 'ABSPATH' ) || die();

// Load Feed Add-On Framework.
GFForms::include_feed_addon_framework();

class PresHomesAlineFeed extends GFFeedAddOn {

    protected $_version = '1.0.0';
    protected $_min_gravityforms_version = '2.8';
    // Intentionally unchanged: this plugin has been live in production, and Gravity
    // Forms ties each form's saved feed configuration to this slug in the database.
    // Renaming it would orphan the existing feed mapping on deployment.
    protected $_slug = 'gravity-api-trap';
    protected $_path = 'preshomes-aline/preshomes-aline.php';
    protected $_full_path = __FILE__;
    protected $_title = 'Presbyterian Homes - Enquire/Aline Integration';
    protected $_short_title = 'PresHomes Aline API';

    private static $_instance = null;

    public static function get_instance() {
        if ( self::$_instance == null ) {
            self::$_instance = new PresHomesAlineFeed();
        }

        return self::$_instance;
    }

    public function plugin_page() {
    }
// Per-form feed settings (populates edit form > Settings > Enquire/Aline API tab).
public function feed_settings_fields() {
    return array(
        array(
            'title' => esc_html__('Enquire/Aline Feed Settings', 'preshomes-aline'),
            'description' => esc_html__('Configure how this form sends data to the API.', 'preshomes-aline'),
            'fields' => array(
                array(
                    'name' => 'feedName',
                    'label' => esc_html__('Feed Name', 'preshomes-aline'),
                    'type' => 'text',
                    'required' => true,
                    'tooltip' => esc_html__('A unique name for this feed.', 'preshomes-aline'),
                ),
                array(
                    'name' => 'formFieldMap',
                    'label' => esc_html__('Map API Fields to Form Fields', 'preshomes-aline'),
                    'type' => 'generic_map',
                    'direction' => 'form_to_api', // Form fields to API keys.
                    'tooltip' => esc_html__('Select form fields to map to Enquire/Aline API properties.', 'preshomes-aline'),
                    'key_choices' => array( // Fixed: Use 'key_choices' for generic_map, with 'label' and 'value'.
                        array('label' => 'Email', 'value' => 'email'),
                        array('label' => 'First Name', 'value' => 'firstname'),
                        array('label' => 'Last Name', 'value' => 'lastname'),
                        array('label' => 'Phone', 'value' => 'phone'),
                        array('label' => 'Comments', 'value' => 'Message'),
                        array('label' => 'Community Unique', 'value' => 'communityunique'),
                        array('label' => 'Inquiring For', 'value' => 'inquiringfor'),
                        array('label' => 'Loved One First', 'value' => 'lovedfirst'),
                        array('label' => 'Loved One Last', 'value' => 'lovedlast'),
                        array('label' => 'UTM Source', 'value' => 'utmsource'),
                        array('label' => 'UTM Medium', 'value' => 'utmmedium'),
                        array('label' => 'UTM Campaign', 'value' => 'utmcampaign'),
                        array('label' => 'UTM ID', 'value' => 'utmid'),
                        array('label' => 'GCLID', 'value' => 'gclid'),
                        array('label' => 'Care Level - AL', 'value' => 'careLevelAL'),
                        array('label' => 'Care Level - IL', 'value' => 'careLevelIL'),
                        array('label' => 'Care Level - MS', 'value' => 'careLevelMS'),
                        array('label' => 'Care Level - SN', 'value' => 'careLevelSN'),
                        array('label' => 'Care Level - RT', 'value' => 'careLevelRT'),
                        array('label' => 'Care Level - RC', 'value' => 'careLevelRC'),
                        array('label' => 'Cottage', 'value' => 'Cottage'),
                        array('label' => 'Apartments', 'value' => 'Apartments'),
                        array('label' => 'Townhouse', 'value' => 'Townhouse'),
                        array('label' => 'Expansion Status', 'value' => 'expansionstatus'),
                        array('label' => 'Market Source', 'value' => 'marketsource'),
                        array('label' => 'Number Attending', 'value' => 'NumberAttending'),
                        array('label' => 'Dietary Restrictions', 'value' => 'DietRestrictions'),
                        array('label' => 'Guest 1', 'value' => 'Guest1'),
                        array('label' => 'Guest 2', 'value' => 'Guest2'),
                        array('label' => 'Guest 3', 'value' => 'Guest3'),
                        array('label' => 'Event Name', 'value' => 'eventname'),
                        array('label' => 'Event Date', 'value' => 'eventdate'),
                        array('label' => 'No Trigger', 'value' => 'notrigger'),
                    ),
                ),
                array(
                    'name' => 'conditional_logic',
                    'label' => esc_html__('Conditional Logic', 'preshomes-aline'),
                    'type' => 'feed_condition',
                    'checkbox_label' => esc_html__('Process this feed if', 'preshomes-aline'),
                    'instructions' => esc_html__('Only send data to API if these conditions are met.', 'preshomes-aline'),
                    'tooltip' => esc_html__('E.g., send only if "Inquiring For" is "Myself".', 'preshomes-aline'),
                ),
            ),
        ),
    );
}


    public function feed_list_columns() {
        return array(
            'feedName' => __( 'Name', 'preshomes-aline' ),
        );
    }

    public function process_feed( $feed, $entry, $form ) {

        //logs values not just id's of inputs
        $feedData = array();
        foreach ($feed as $key => $value) {
            if (is_array($value)) {
                foreach ($value as $subKey => $subValue) {
                    $feedData[$key . '_' . $subKey] = $subValue;
                }
            } else {
                $feedData[$key] = $value;
            }
        }
        $this->logDebug('Feed data: ' . print_r($feedData, true));
        //end logs values not just id's of inputs

        var_dump($feed);
        $this->logDebug('this is the feed:');
        $this->logDebug(print_r($feed, true));
        $metaData = $this->get_generic_map_fields( $feed, 'formFieldMap' );

        // Check the value of No API
        $stoptrigger = isset($metaData['notrigger']) ? $this->get_field_value($form, $entry, $metaData['notrigger']) : null;

        // If the field is visible and has a value of "True"
        if ($stoptrigger === 'True') {
            $this->logDebug('Stop Trigger value indicates not to send API request VCV: ' . $stoptrigger);
            return; // Exit the method to prevent sending the API request
        }

        // Mapping Arrays (Make these complete!)
        $communityUniqueMap = [
            'LakeForestPlacePH' => 'LakeForestPlacePH', // Lake Forest Place
            'PresHomesTenTwentyGrove' => 'PresHomesTenTwentyGrove', // Ten Twenty Grove
            'TheMooringsPH' => 'TheMooringsPH', // The Moorings
            'WestminsterPlace' => 'WestminsterPlace', // Westminster Place
            'PresbyterianHomesCorporate' => 'PresbyterianHomesCorporate', // Presbyterian Homes Corporate
        ];

        //CareLevels stay ID's these are the values not the Labels
        $careLevelMap = [
            'Assisted Living' => 'Assisted Living',
            'Independent Living' => 'Independent Living',
            'Memory Support' => 'Memory Care',
            'Skilled Nursing' => 'Skilled Nursing',
            'Rehab' => 'Rehab',
            'Respite' => 'Respite',
        ];

        //Apartment Preference stay ID's these are the values not the Labels
        $apartmentPreferenceMap = [
            'Apartments' => 'Apartments',
            'Cottage' => 'Cottage',
            'Townhouse' => 'Townhouse',
        ];

        //Expansion Status stay ID's these are the values not the Labels
        $expansionStatusMap = [
            '1. Active Interest' => '1. Active Interest',
        ];

        //Market Source stay ID's these are the values not the Labels
        $marketSourceMap = [
            'Referral from friend' => 'Referral: FAM/FRIEND',
            'Referral from family' => 'Referral: FAM/FRIEND',
            'Referral from resident' => 'Referral: Resident',
            'Referral from a professional' => 'Referral: Professional',
            'Newspaper' => 'Adv.Newspaper',
            'Internet search' => 'Web: Organic Search',
            'Direct Mail' => 'DM Invitations',
            'Community website' => 'WEBSITE',
            'Other' => 'Referral: Other',
        ];

        $communityunique = isset($metaData['communityunique']) ? $this->get_field_value($form, $entry, $metaData['communityunique']) : null;
        if ($communityunique) {
            $communityunique = isset($communityUniqueMap[$communityunique]) ? $communityUniqueMap[$communityunique] : $communityunique;
        } else {
            //error_log('Community unique value is null', 3, plugin_dir_path(__FILE__) . 'debug.log');
            // You can set a default value for $communityunique
            $communityunique = 'Presbyterian Homes Corporate'; // default if empty
        }

        $careLevelFields = array('careLevelAL', 'careLevelIL', 'careLevelMS', 'careLevelSN', 'careLevelRT', 'careLevelRC');
        $CareLevelValue = null;
        foreach ($careLevelFields as $field) {
            if (isset($metaData[$field])) {
                $careLevelValueRaw = $this->get_field_value($form, $entry, $metaData[$field]);
                if (isset($careLevelMap[$careLevelValueRaw])) {
                    $CareLevelValue = $careLevelMap[$careLevelValueRaw];
                    break;
                } else {
                    $this->logDebug('Invalid care level value: ' . $careLevelValueRaw);
                }
            }
        }

        // Check if $CareLevelValue is still null
        if ($CareLevelValue === null) {
            $this->logDebug('Care level value is null');
            // You can set a default value for $CareLevelValue
            $CareLevelValue = 'Independent Living'; // default if empty
        }



        $apartmentPreferenceFields = array('Apartments', 'Cottage', 'Townhouse');
        $apartmentpreference = null;
        foreach ($apartmentPreferenceFields as $field) {
            if (isset($metaData[$field])) {
                $APValueRaw = $this->get_field_value($form, $entry, $metaData[$field]);
                if (isset($apartmentPreferenceMap[$APValueRaw])) {
                    $apartmentpreference = $apartmentPreferenceMap[$APValueRaw];
                    break;
                }else {
                    $this->logDebug('Apartment Preference: ' . $APValueRaw);
                }
            }
        }

        // Check if $apartmentpreference is still null
        if ($apartmentpreference === null) {
            $this->logDebug('Apartment Preference value is null');
                // You can set a default value for $apartmentpreference
            $apartmentpreference = 'Apartments'; // default if empty
        }

        $expansionstatus = isset($metaData['expansionstatus']) ? $this->get_field_value($form, $entry, $metaData['expansionstatus']) : null;
        $expansionstatus = isset($expansionStatusMap[$expansionstatus]) ? $expansionStatusMap[$expansionstatus] : null;

        $marketsource = isset($metaData['marketsource']) ? $this->get_field_value($form, $entry, $metaData['marketsource']) : null;
        $marketsource = isset($marketSourceMap[$marketsource]) ? $marketSourceMap[$marketsource] : null;

        $email = isset($metaData['email']) ? $this->get_field_value($form, $entry, $metaData['email']) : null;
        $first = isset($metaData['firstname']) ? $this->get_field_value($form, $entry, $metaData['firstname']) : null;
        $last = isset($metaData['lastname']) ? $this->get_field_value($form, $entry, $metaData['lastname']) : null;
        $phone  = isset($metaData['phone']) ? preg_replace('/\D/', '', $this->get_field_value($form, $entry, $metaData['phone'])) : null;

        $inquiringfor = isset($metaData['inquiringfor']) ? $this->get_field_value($form, $entry, $metaData['inquiringfor']) : null;
        $lovedfirst = isset($metaData['lovedfirst']) ? $this->get_field_value($form, $entry, $metaData['lovedfirst']) : null;
        $lovedlast = isset($metaData['lovedlast']) ? $this->get_field_value($form, $entry, $metaData['lovedlast']) : null;

        $utmsource = isset($metaData['utmsource']) ? $this->get_field_value($form, $entry, $metaData['utmsource']) : null;
        $utmcampaign = isset($metaData['utmcampaign']) ? $this->get_field_value($form, $entry, $metaData['utmcampaign']) : null;
        $utmmedium = isset($metaData['utmmedium']) ? $this->get_field_value($form, $entry, $metaData['utmmedium']) : null;
        $utmid = isset($metaData['utmid']) ? $this->get_field_value($form, $entry, $metaData['utmid']) : null;
        $gclid = isset($metaData['gclid']) ? $this->get_field_value($form, $entry, $metaData['gclid']) : null;

        $eventname = isset($metaData['eventname']) ? $this->get_field_value($form, $entry, $metaData['eventname']) : null;
        $eventdate = isset($metaData['eventdate']) ? $this->get_field_value($form, $entry, $metaData['eventdate']) : null;
        $numberattending = isset($metaData['NumberAttending']) ? $this->get_field_value($form, $entry, $metaData['NumberAttending']) : null;
        $guest1 = isset($metaData['Guest1']) ? $this->get_field_value($form, $entry, $metaData['Guest1']) : null;
        $guest2 = isset($metaData['Guest2']) ? $this->get_field_value($form, $entry, $metaData['Guest2']) : null;
        $guest3 = isset($metaData['Guest3']) ? $this->get_field_value($form, $entry, $metaData['Guest3']) : null;
        $diet = isset($metaData['DietRestrictions']) ? $this->get_field_value($form, $entry, $metaData['DietRestrictions']) : null;

             // Combine all fields into comments
             $originalComments = isset($metaData['Message']) ? $this->get_field_value($form, $entry, $metaData['Message']) : '';
             $comments =
                     "Original Comments: " . $originalComments . "\n" .
                     "Event Name: " . $eventname . "\n" .
                     "Event Date: " . $eventdate . "\n" .
                     "Community: " . $communityunique . "\n" .
                     "Email: " . $email . "\n" .
                     "Name: " . $first . " " . $last . "\n" .
                     "Phone: " . $phone . "\n" .
                     "Inquiring For: " . $inquiringfor . "\n" .
                     "Loved One: " . $lovedfirst . " " . $lovedlast . "\n" .
                     "UTM Source: " . $utmsource . "\n" .
                     "UTM Campaign: " . $utmcampaign . "\n" .
                     "UTM Medium: " . $utmmedium . "\n" .
                     "UTM ID: " . $utmid . "\n" .
                     "GCLID: " . $gclid . "\n" .
                     "Apartment Preference: " . $apartmentpreference . "\n" .
                     "Expansion Status: " . $expansionstatus . "\n" .
                     "Market Source: " . $marketsource . "\n" .
                     "Care Level: " . $CareLevelValue . "\n" .
                     "Primary Contact ID: " . $primaryContactId . "\n" .
                     "Number Attending: " . $numberattending . "\n" .
                     "Guest 1: " . $guest1 . "\n" .
                     "Guest 2: " . $guest2 . "\n" .
                     "Guest 3: " . $guest3 . "\n".
                     "Dietary Restrictions: " . $diet . "\n";

        $this->logDebug('Inquiring for: ' . $inquiringfor);
        $primaryContactId = ($inquiringfor == 'Myself') ? 'prospect' : 'contact';
        $this->logDebug('Primary contact ID: ' . $primaryContactId);

        $data = array(
            'communityunique' => $communityunique,
            'email' => $email,
            'FirstName' => $first,
            'LastName' => $last,
            'Phone' => $phone,
            'Message' => $comments,
            'lovedfirst' => $lovedfirst,
            'lovedlast' => $lovedlast,
            'utmsource' => $utmsource,
            'utmcampaign' => $utmcampaign,
            'utmmedium' => $utmmedium,
            'utmid' => $utmid,
            'gclid' => $gclid,
            'apartmentpreference' => $apartmentpreference,
            'expansionstatus' => $expansionstatus,
            'marketsource' => $marketsource,
            'carelevel' => $CareLevelValue,
            'primarycontactid' => $primaryContactId
        );

        $this->logDebug('this is the data: ' . print_r($data, true));
        $response = $this->sendApiRequest($data, $inquiringfor);
        $this->logDebug('this is the response: ' . print_r($response, true));
    }

    // Shared HTTP timeout (seconds) for all Enquire/Aline API calls.
    // The default WP timeout is only 5s, but this API routinely takes longer
    // than that to respond, which was causing false "failures" and duplicate retries.
    const API_TIMEOUT = 30;

    // debug.log was left to grow unbounded (it reached 27MB). Once it crosses this
    // size, the current log is rotated to debug.log.1 (overwriting any prior backup)
    // and a fresh debug.log is started.
    const DEBUG_LOG_MAX_BYTES = 5242880; // 5MB

    /**
     * Writes a timestamped line to this plugin's debug.log.
     * error_log(..., 3, $file) writes raw text with no timestamp, which made
     * past incidents (e.g. duplicate CRM entries) hard to correlate to a submission time.
     */
    private function logDebug($message) {
        $logFile = plugin_dir_path(__FILE__) . 'debug.log';
        $this->rotateDebugLogIfNeeded($logFile);
        error_log('[' . current_time('mysql') . '] ' . $message . PHP_EOL, 3, $logFile);
    }

    private function rotateDebugLogIfNeeded($logFile) {
        if (file_exists($logFile) && filesize($logFile) > self::DEBUG_LOG_MAX_BYTES) {
            $backupFile = $logFile . '.1';
            if (file_exists($backupFile)) {
                unlink($backupFile);
            }
            rename($logFile, $backupFile);
        }
    }

    /**
     * Looks up an existing individual by email, retrying with the secondary key on error.
     * Also used to re-check after a POST times out, since a client-side timeout does not
     * mean the server didn't process the request.
     */
    private function findIndividualByEmail($url, $email, $primaryApiKey, $secondaryApiKey, $portalId) {
        $args = [
            'method'  => 'GET',
            'timeout' => self::API_TIMEOUT,
            'headers' => [
                'Ocp-Apim-Subscription-Key' => $primaryApiKey,
                'Content-Type' => 'application/json',
                'PortalId'     => $portalId,
            ],
        ];

        $getResponse = wp_remote_get($url . '?email=' . $email, $args);

        if (is_wp_error($getResponse)) {
            $args['headers']['Ocp-Apim-Subscription-Key'] = $secondaryApiKey;
            $getResponse = wp_remote_get($url . '?email=' . $email, $args);
        }

        if (is_wp_error($getResponse)) {
            $this->logDebug('API request failed: ' . $getResponse->get_error_message());
            return null;
        }

        $existingIndividuals = json_decode(wp_remote_retrieve_body($getResponse), true);

        if (!is_array($existingIndividuals)) {
            return null;
        }

        foreach ($existingIndividuals as $individual) {
            if (isset($individual['properties'][0]['value']) && $individual['properties'][0]['value'] === $email) {
                return $individual;
            }
        }

        return null;
    }

    public function sendApiRequest(array $data, $inquiringfor) {
        $this->logDebug('API request data: ' . print_r($data, true));

        $primaryApiKey = get_option('gravity_api_trap_primary_api_key');
        $secondaryApiKey = get_option('gravity_api_trap_secondary_api_key');
        $url = get_option('gravity_api_trap_endpoint_url');
        $portalId = get_option('gravity_api_trap_portal_id');

        $existingIndividual = $this->findIndividualByEmail($url, $data['email'], $primaryApiKey, $secondaryApiKey, $portalId);

        if ($existingIndividual) {
            // Update existing individual
            if ($data['primarycontactid'] === 'prospect') {
                $individual = [
                    "id" => $existingIndividual['id'],
                    "IndividualID" => $existingIndividual['id'],
                    "communities" => [
                        ["NameUnique" => $data['communityunique']]
                    ],
                    "properties" => [
                        ["property" => "FirstName", "value" => $data['FirstName']],
                        ["property" => "LastName", "value" => $data['LastName']],
                        ["property" => "Home Phone", "value" => $data['Phone']],
                        ["property" => "Email", "value" => $data['email']],
                        ["property" => "type", "value" => $data['primarycontactid']]
                    ],
                    "activities" => [
                        [
                            "reInquiry" => true,
                            "description" => "Webform",
                            "activityStatusMasterId" => 3,
                            "activityResultMasterId" => 3,
                            "activityTypeMasterId" => 17
                        ]
                    ]
                ];

                // Conditionally add properties if primaryContactId is 'prospect'
                $additionalProperties = [
                    ["property" => "Status Code", "value" => "Not Yet Classified"],
                    ["property" => "Care Level", "value" => $data['carelevel']],
                    ["property" => "Apartment Preference", "value" => $data['apartmentpreference']],
                    ["property" => "Expansion Status", "value" => $data['expansionstatus']],
                    ["property" => "UTM Source", "value" => $data['utmsource']],
                    ["property" => "UTM Medium", "value" => $data['utmmedium']],
                    ["property" => "UTM Campaign", "value" => $data['utmcampaign']],
                    ["property" => "UTM Id", "value" => $data['utmid']],
                    ["property" => "GCLID", "value" => $data['gclid']],
                    ["property" => "Market Source", "value" => $data['marketsource']],
                ];
                $individual['properties'] = array_merge($individual['properties'], $additionalProperties);
            } else {
                $individual = [
                    "id" => $existingIndividual['id'],
                    "IndividualID" => $existingIndividual['id'],
                    "communities" => [
                        ["NameUnique" => $data['communityunique']]
                    ],
                    "properties" => [
                        ["property" => "FirstName", "value" => $data['FirstName']],
                        ["property" => "LastName", "value" => $data['LastName']],
                        ["property" => "Home Phone", "value" => $data['Phone']],
                        ["property" => "Email", "value" => $data['email']],
                        ["property" => "type", "value" => $data['primarycontactid']]
                    ]
                ];
            }

            $args = [
                'method' => 'POST',
                'timeout' => self::API_TIMEOUT,
                'headers' => [
                    'Ocp-Apim-Subscription-Key' => $primaryApiKey,
                    'Content-Type' => 'application/json',
                    'PortalId'     => get_option('gravity_api_trap_portal_id'),
                ],
                'body' => json_encode($individual, JSON_PRETTY_PRINT)
            ];

            $this->logDebug('API request JSON data: ' . json_encode($individual, JSON_PRETTY_PRINT));

        } else {
            // Create new individual
            if ($data['primarycontactid'] === 'prospect') {
                $individual = [
                    "communities" => [
                        ["NameUnique" => $data['communityunique']]
                    ],
                    "properties" => [
                        ["property" => "FirstName", "value" => $data['FirstName']],
                        ["property" => "LastName", "value" => $data['LastName']],
                        ["property" => "Home Phone", "value" => $data['Phone']],
                        ["property" => "Email", "value" => $data['email']],
                        ["property" => "type", "value" => $data['primarycontactid']]
                    ],
                    "activities" => [
                        [
                            "reInquiry" => true,
                            "description" => "Webform",
                            "activityStatusMasterId" => 3,
                            "activityResultMasterId" => 3,
                            "activityTypeMasterId" => 17
                        ]
                    ],
                    "notes" => [
                        ["Message" => (string)$data['Message']] // Cast to string
                    ]
                ];

                // Conditionally add properties if primaryContactId is 'prospect'
                $additionalProperties = [
                    ["property" => "Status Code", "value" => "Not Yet Classified"],
                    ["property" => "Care Level", "value" => $data['carelevel']],
                    ["property" => "Apartment Preference", "value" => $data['apartmentpreference']],
                    ["property" => "Expansion Status", "value" => $data['expansionstatus']],
                    ["property" => "UTM Source", "value" => $data['utmsource']],
                    ["property" => "UTM Medium", "value" => $data['utmmedium']],
                    ["property" => "UTM Campaign", "value" => $data['utmcampaign']],
                    ["property" => "UTM Id", "value" => $data['utmid']],
                    ["property" => "GCLID", "value" => $data['gclid']],
                    ["property" => "Market Source", "value" => $data['marketsource']],
                ];
                $individual['properties'] = array_merge($individual['properties'], $additionalProperties);

                if ($inquiringfor !== 'Myself') {
                    $sendData = [
                        "individuals" => [
                            $individual,
                            [
                                "relationship" => "Family Member",
                                "communities" => [
                                    ["NameUnique" => $data['communityunique']]
                                ],
                                "properties" => [
                                    ["property" => "FirstName", "value" => $data['lovedfirst']],
                                    ["property" => "LastName", "value" => $data['lovedlast']],
                                    ["property" => "type", "value" => 'contact']
                                ]
                            ]
                        ]
                    ];
                } else {
                    $sendData = [
                        "individuals" => [
                            $individual
                        ]
                    ];
                }

                $args = [
                    'method' => 'POST',
                    'timeout' => self::API_TIMEOUT,
                    'headers' => [
                        'Ocp-Apim-Subscription-Key' => $primaryApiKey,
                        'Content-Type' => 'application/json',
                        'PortalId'     => get_option('gravity_api_trap_portal_id'),
                    ],
                    'body' => json_encode($sendData, JSON_PRETTY_PRINT)
                ];

                $this->logDebug('API request JSON data: ' . json_encode($sendData, JSON_PRETTY_PRINT));
            } else {
                $contact = [
                    "communities" => [
                        ["NameUnique" => $data['communityunique']]
                    ],
                    "properties" => [
                        ["property" => "FirstName", "value" => $data['FirstName']],
                        ["property" => "LastName", "value" => $data['LastName']],
                        ["property" => "Home Phone", "value" => $data['Phone']],
                        ["property" => "Email", "value" => $data['email']],
                        ["property" => "type", "value" => 'contact']
                    ],
                    "activities" => [
                        [
                            "reInquiry" => true,
                            "description" => "Webform",
                            "activityStatusMasterId" => 3,
                            "activityResultMasterId" => 3,
                            "activityTypeMasterId" => 17
                        ]
                    ]
                ];

                $prospect = [
                    "communities" => [
                        ["NameUnique" => $data['communityunique']]
                    ],
                    "properties" => [
                        ["property" => "FirstName", "value" => $data['lovedfirst']],
                        ["property" => "LastName", "value" => $data['lovedlast']],
                        ["property" => "Home Phone", "value" => ''],
                        ["property" => "Email", "value" => ''],
                        ["property" => "type", "value" => 'prospect']
                    ],
                    "activities" => [
                        [
                            "reInquiry" => true,
                            "description" => "Webform",
                            "activityStatusMasterId" => 3,
                            "activityResultMasterId" => 3,
                            "activityTypeMasterId" => 17
                        ]
                    ],
                    "notes" => [
                        ["Message" => (string)$data['Message']] // Cast to string
                    ]
                ];

                $additionalProperties = [
                    ["property" => "Status Code", "value" => "Not Yet Classified"],
                    ["property" => "Care Level", "value" => $data['carelevel']],
                    ["property" => "Apartment Preference", "value" => $data['apartmentpreference']],
                    ["property" => "Expansion Status", "value" => $data['expansionstatus']],
                    ["property" => "UTM Source", "value" => $data['utmsource']],
                    ["property" => "UTM Medium", "value" => $data['utmmedium']],
                    ["property" => "UTM Campaign", "value" => $data['utmcampaign']],
                    ["property" => "UTM Id", "value" => $data['utmid']],
                    ["property" => "GCLID", "value" => $data['gclid']],
                    ["property" => "Market Source", "value" => $data['marketsource']],
                ];
                $prospect['properties'] = array_merge($prospect['properties'], $additionalProperties);

                $sendData = [
                    "individuals" => [
                        $prospect
                    ]
                ];

                $args = [
                    'method' => 'POST',
                    'timeout' => self::API_TIMEOUT,
                    'headers' => [
                        'Ocp-Apim-Subscription-Key' => $primaryApiKey,
                        'Content-Type' => 'application/json',
                        'PortalId'     => get_option('gravity_api_trap_portal_id'),
                    ],
                    'body' => json_encode($sendData, JSON_PRETTY_PRINT)
                ];

                $this->logDebug('API request JSON data: ' . json_encode($sendData, JSON_PRETTY_PRINT));
            }
        }

        $response = wp_remote_post($url, $args);

        if (is_wp_error($response)) {
            $this->logDebug('API POST failed (' . $response->get_error_message() . '); re-checking before retry to avoid creating a duplicate.');

            if (!$existingIndividual) {
                // This was a "create" request. A client-side timeout doesn't mean the
                // server never processed it, so re-check before blindly resending —
                // otherwise a slow-but-successful create gets duplicated.
                $recheck = $this->findIndividualByEmail($url, $data['email'], $primaryApiKey, $secondaryApiKey, $portalId);
                if ($recheck) {
                    $this->logDebug('Individual already exists after timeout; skipping retry to avoid duplicate: ' . print_r($recheck, true));
                    return $recheck;
                }
            }

            $args['headers']['Ocp-Apim-Subscription-Key'] = $secondaryApiKey;
            $response = wp_remote_post($url, $args);
        }

        if (is_wp_error($response)) {
            $this->logDebug('API request failed: ' . $response->get_error_message());
            return;
        }

        $responseCode = wp_remote_retrieve_response_code($response);
        $responseBody = wp_remote_retrieve_body($response);

        if ($responseCode === 200) {
            $this->logDebug('API request successful: ' . $responseCode . ' - ' . $responseBody);
        } else {
            $this->logDebug('API request failed: ' . $responseCode . ' - ' . $responseBody);
        }

        return $response;
    }

}
