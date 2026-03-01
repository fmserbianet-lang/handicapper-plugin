<?php
/**
 * AJAX handleri za Bookmakers tab
 */

if (!defined('ABSPATH')) {
    exit;
}

class Handicapper_AJAX_Bookmakers {
    
    public function __construct() {
        add_action('wp_ajax_handicapper_get_all_bookmakers', [$this, 'get_all_bookmakers']);
        add_action('wp_ajax_handicapper_get_bookmakers_by_ids', [$this, 'get_bookmakers_by_ids']);
    }
    
    /**
     * Dohvatanje svih bookmakers
     */
    public function get_all_bookmakers() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $api_key = get_option('handicapper_api_key', '');
        
        if (empty($api_key)) {
            wp_send_json_error('API key not set');
        }
        
        $response = wp_remote_get('https://v3.football.api-sports.io/odds/bookmakers', [
            'headers' => [
                'x-rapidapi-key' => $api_key,
                'x-rapidapi-host' => 'v3.football.api-sports.io'
            ],
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            wp_send_json_error('Connection failed: ' . $response->get_error_message());
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        
        if ($response_code !== 200) {
            wp_send_json_error('API returned error code: ' . $response_code);
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['errors']) && !empty($data['errors'])) {
            $error_msg = is_array($data['errors']) ? implode(', ', $data['errors']) : $data['errors'];
            wp_send_json_error('API error: ' . $error_msg);
        }
        
        if (!isset($data['response'])) {
            wp_send_json_error('Invalid API response');
        }
        
        wp_send_json_success($data['response']);
    }
    
    /**
     * Dohvatanje bookmakers po ID-jevima (za Debug tab)
     */
    public function get_bookmakers_by_ids() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $bookmaker_ids = isset($_POST['bookmaker_ids']) ? $_POST['bookmaker_ids'] : [];
        
        if (empty($bookmaker_ids) || !is_array($bookmaker_ids)) {
            wp_send_json_error('No bookmaker IDs provided');
        }
        
        $api_key = get_option('handicapper_api_key', '');
        
        if (empty($api_key)) {
            wp_send_json_error('API key not set');
        }
        
        $all_bookmakers = [];
        
        foreach ($bookmaker_ids as $bookmaker_id) {
            $response = wp_remote_get('https://v3.football.api-sports.io/odds/bookmakers?id=' . intval($bookmaker_id), [
                'headers' => [
                    'x-rapidapi-key' => $api_key,
                    'x-rapidapi-host' => 'v3.football.api-sports.io'
                ],
                'timeout' => 15
            ]);
            
            if (!is_wp_error($response)) {
                $body = wp_remote_retrieve_body($response);
                $data = json_decode($body, true);
                
                if (isset($data['response']) && !empty($data['response'])) {
                    $all_bookmakers[] = $data['response'][0];
                }
            }
        }
        
        wp_send_json_success($all_bookmakers);
    }
}

new Handicapper_AJAX_Bookmakers();