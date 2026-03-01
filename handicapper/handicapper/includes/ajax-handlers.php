<?php
/**
 * Glavni AJAX handler - učitava sve ostale
 */

if (!defined('ABSPATH')) {
    exit;
}

// Učitavamo sve AJAX handler-e
require_once plugin_dir_path(__FILE__) . 'ajax-status.php';
require_once plugin_dir_path(__FILE__) . 'ajax-leagues.php';
require_once plugin_dir_path(__FILE__) . 'ajax-bookmakers.php';
require_once plugin_dir_path(__FILE__) . 'ajax-markets.php';
require_once plugin_dir_path(__FILE__) . 'ajax-follow.php';
require_once plugin_dir_path(__FILE__) . 'ajax-odds.php'; // NOVO

class Handicapper_AJAX_Handlers {
    
    public function __construct() {
        new Handicapper_AJAX_Status();
        new Handicapper_AJAX_Leagues();
        new Handicapper_AJAX_Bookmakers();
        new Handicapper_AJAX_Markets();
        new Handicapper_AJAX_Follow();
        new Handicapper_AJAX_Odds(); // NOVO
        
        add_action('wp_ajax_handicapper_test_ajax', [$this, 'test_ajax']);
        add_action('wp_ajax_handicapper_check_api_key', [$this, 'check_api_key']);
    }
    
    public function test_ajax() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        wp_send_json_success('AJAX handler radi!');
    }
    
    public function check_api_key() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        $api_key = get_option('handicapper_api_key', '');
        wp_send_json_success(['has_key' => !empty($api_key)]);
    }
}

