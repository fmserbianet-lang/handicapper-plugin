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
add_action('wp_ajax_handicapper_bulk_save', 'handicapper_bulk_save');

function handicapper_bulk_save() {

    if (!current_user_can('manage_options')) {
        wp_send_json_error('Unauthorized');
    }

    $user_id = get_current_user_id();

    if (!isset($_POST['items']) || !is_array($_POST['items'])) {
        wp_send_json_error('Invalid data');
    }

    $items = $_POST['items'];

    $followed = get_user_meta($user_id, 'handicapper_followed', true);

    if (!is_array($followed)) {
        $followed = [];
    }

    foreach ($items as $item_id => $checked) {

        $item_id = sanitize_text_field($item_id);
        $checked = filter_var($checked, FILTER_VALIDATE_BOOLEAN);

        if ($checked) {
            $followed[$item_id] = true;
        } else {
            unset($followed[$item_id]);
        }
    }

    update_user_meta($user_id, 'handicapper_followed', $followed);

    wp_send_json_success();
}
