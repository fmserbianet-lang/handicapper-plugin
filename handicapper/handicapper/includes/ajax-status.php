<?php
/**
 * AJAX handleri za Status tab
 */

if (!defined('ABSPATH')) {
    exit;
}

class Handicapper_AJAX_Status {
    
    public function __construct() {
        add_action('wp_ajax_handicapper_save_api_key', [$this, 'save_api_key']);
        add_action('wp_ajax_handicapper_get_api_status', [$this, 'get_api_status']);
    }
    
    /**
     * Čuvanje API ključa
     */
    public function save_api_key() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $api_key = sanitize_text_field($_POST['api_key']);
        
        if (empty($api_key)) {
            wp_send_json_error('API key cannot be empty');
        }
        
        update_option('handicapper_api_key', $api_key);
        
        wp_send_json_success('API key saved successfully');
    }
    
    /**
     * Status tab - API connection, subscription, usage
     */
    public function get_api_status() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $api_key = get_option('handicapper_api_key', '');
        
        if (empty($api_key)) {
            wp_send_json_error('API key not set. Please enter your API key.');
        }
        
        $response = wp_remote_get('https://v3.football.api-sports.io/status', [
            'headers' => [
                'x-rapidapi-key' => $api_key,
                'x-rapidapi-host' => 'v3.football.api-sports.io'
            ],
            'timeout' => 15
        ]);
        
        if (is_wp_error($response)) {
            wp_send_json_error('Connection failed: ' . $response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['errors']) && !empty($data['errors'])) {
            wp_send_json_error($data['errors']);
        }
        
        $subscription = isset($data['response']['subscription']['plan']) ? $data['response']['subscription']['plan'] : 'Unknown';
        $requests = isset($data['response']['requests']['current']) ? $data['response']['requests']['current'] : 'N/A';
        $limit = isset($data['response']['requests']['limit_day']) ? $data['response']['requests']['limit_day'] : 'N/A';
        
        wp_send_json_success([
            'connection' => 'Connected successfully',
            'subscription' => ucfirst($subscription),
            'usage' => $requests . ' / ' . $limit
        ]);
    }
}