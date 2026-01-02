<?php
/**
 * Clio Grow API Wrapper for WordPress
 * * API Documentation: https://docs.developers.clio.com/grow-api/api-reference/
 */

if ( ! class_exists( 'WP_Clio_Grow_API' ) ) {

    class WP_Clio_Grow_API {

        /**
         * The API Token provided by Clio Grow.
         */
        private $api_token;

        /**
         * The Base URL for the Clio Grow API.
         * Regions: grow.clio.com (US), eu.grow.clio.com (EU), ca.grow.clio.com (CA), au.grow.clio.com (AU)
         */
        private $base_url;

        /**
         * Initialize the class with your API token and region.
         *
         * @param string $token  Your Clio Grow API Token.
         * @param string $region The region (us, eu, ca, au). Defaults to 'us'.
         */
        public function __construct( $token, $region = 'us' ) {
            $this->api_token = $token;
            
            $subdomain = ( $region === 'us' ) ? 'grow' : $region . '.grow';
            $this->base_url  = "https://{$subdomain}.clio.com/api/v1/";
        }

        /**
         * Helper method to handle API requests.
         */
        private function request( $endpoint, $method = 'GET', $body = null ) {
            $url = $this->base_url . ltrim( $endpoint, '/' );

            $args = array(
                'method'  => $method,
                'timeout' => 30,
                'headers' => array(
                    'Authorization' => 'Token ' . $this->api_token,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                ),
            );

            if ( $body ) {
                $args['body'] = json_encode( $body );
            }

            $response = wp_remote_request( $url, $args );

            if ( is_wp_error( $response ) ) {
                return $response;
            }

            $code = wp_remote_retrieve_response_code( $response );
            $data = json_decode( wp_remote_retrieve_body( $response ), true );

            if ( $code >= 400 ) {
                return new WP_Error( 'clio_grow_api_error', $data['error'] ?? 'Unknown API Error', $data );
            }

            return $data;
        }

        /**
         * Fetch a list of contacts.
         */
        public function get_contacts( $params = [] ) {
            $query = ! empty( $params ) ? '?' . http_build_query( $params ) : '';
            return $this->request( "contacts{$query}" );
        }

        /**
         * Create a new contact.
         */
        public function create_contact( $contact_data ) {
            return $this->request( "contacts", 'POST', $contact_data );
        }

        /**
         * Fetch a list of matters.
         */
        public function get_matters( $params = [] ) {
            $query = ! empty( $params ) ? '?' . http_build_query( $params ) : '';
            return $this->request( "matters{$query}" );
        }

        /**
         * Submit a lead to the Lead Inbox.
         * Note: This endpoint is often used for web-to-lead forms.
         */
        public function create_lead_inbox_entry( $lead_data ) {
            // The Lead Inbox endpoint usually resides at /inbox_leads
            return $this->request( "inbox_leads", 'POST', $lead_data );
        }

        /**
         * Get specific Contact by ID.
         */
        public function get_contact( $id ) {
            return $this->request( "contacts/{$id}" );
        }
    }
}
