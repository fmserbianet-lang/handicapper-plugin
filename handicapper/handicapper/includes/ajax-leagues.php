<?php
/**
 * AJAX handleri za Leagues tab
 */

if (!defined('ABSPATH')) {
    exit;
}

class Handicapper_AJAX_Leagues {
    
    public function __construct() {
        add_action('wp_ajax_handicapper_get_all_leagues', [$this, 'get_all_leagues']);
        add_action('wp_ajax_handicapper_get_leagues_by_ids', [$this, 'get_leagues_by_ids']);
        add_action('wp_ajax_handicapper_get_league_names', [$this, 'get_league_names']);
    }
    
    /**
     * Dohvatanje svih liga
     */
    public function get_all_leagues() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $api_key = get_option('handicapper_api_key', '');
        
        if (empty($api_key)) {
            wp_send_json_error('API key not set');
        }
        
        $response = wp_remote_get('https://v3.football.api-sports.io/leagues', [
            'headers' => [
                'x-rapidapi-key' => $api_key,
                'x-rapidapi-host' => 'v3.football.api-sports.io'
            ],
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            wp_send_json_error('Connection failed: ' . $response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['errors']) && !empty($data['errors'])) {
            wp_send_json_error($data['errors']);
        }
        
        wp_send_json_success($data['response']);
    }
    
    /**
     * Dohvatanje liga po ID-jevima
     */
    public function get_leagues_by_ids() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $league_ids = isset($_POST['league_ids']) ? $_POST['league_ids'] : [];
        
        if (empty($league_ids) || !is_array($league_ids)) {
            wp_send_json_error('No league IDs provided');
        }
        
        $api_key = get_option('handicapper_api_key', '');
        
        if (empty($api_key)) {
            wp_send_json_error('API key not set');
        }
        
        $all_leagues = [];
        
        // Dohvati svaku ligu pojedinačno (API nema batch endpoint)
        foreach ($league_ids as $league_id) {
            $response = wp_remote_get('https://v3.football.api-sports.io/leagues?id=' . $league_id, [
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
                    $all_leagues[] = $data['response'][0];
                }
            }
        }
        
        wp_send_json_success($all_leagues);
    }

    /**
     * Dohvatanje imena liga iz keša
     */
    public function get_league_names() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $league_ids = isset($_POST['league_ids']) ? $_POST['league_ids'] : [];
        
        if (empty($league_ids) || !is_array($league_ids)) {
            wp_send_json_error('No league IDs provided');
        }
        
        // Uzmi iz keša
        $all_leagues = get_transient('handicapper_league_names');
        
        if (false === $all_leagues) {
            wp_send_json_error('League names not found in cache');
        }
        
        // Filtriraj samo tražene ID-jeve
        $result = [];
        foreach ($league_ids as $id) {
            if (isset($all_leagues[$id])) {
                $result[$id] = $all_leagues[$id];
            } else {
                $result[$id] = [
                    'name' => 'League ' . $id,
                    'country' => 'Unknown',
                    'logo' => null
                ];
            }
        }
        
        wp_send_json_success($result);
    }
}