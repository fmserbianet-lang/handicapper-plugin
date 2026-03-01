<?php
/**
 * AJAX handleri za praćenje (follow) - čuvanje u bazi
 */

if (!defined('ABSPATH')) {
    exit;
}

class Handicapper_AJAX_Follow {
    
    public function __construct() {
        add_action('wp_ajax_handicapper_save_followed', [$this, 'save_followed']);
        add_action('wp_ajax_handicapper_load_followed', [$this, 'load_followed']);
        add_action('wp_ajax_handicapper_clear_followed', [$this, 'clear_followed']);
        add_action('wp_ajax_handicapper_sync_all', [$this, 'sync_all']);
    }
    
    /**
     * Sinhronizacija svega odjednom
     */
    public function sync_all() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $user_id = get_current_user_id();
        $data = isset($_POST['data']) ? json_decode(stripslashes($_POST['data']), true) : [];
        
        if (empty($data)) {
            wp_send_json_error('No data to save');
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'handicapper_followed';
        
        // Obriši sve za korisnika
        $wpdb->delete($table_name, ['user_id' => $user_id]);
        
        // Ubaci sve novo
        $saved_count = 0;
        
        foreach ($data as $type => $items) {
            foreach ($items as $item) {
                $wpdb->insert(
                    $table_name,
                    [
                        'user_id' => $user_id,
                        'item_type' => $type,
                        'item_id' => $item['id'],
                        'item_name' => $item['name'],
                        'item_data' => json_encode($item['data']),
                        'followed_at' => current_time('mysql')
                    ]
                );
                $saved_count++;
            }
        }
        
        wp_send_json_success([
            'message' => "Saved $saved_count items",
            'count' => $saved_count
        ]);
    }
    
    /**
     * Čuvanje praćenih stavki
     */
    public function save_followed() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $user_id = get_current_user_id();
        $followed_data = isset($_POST['followed']) ? json_decode(stripslashes($_POST['followed']), true) : [];
        
        if (empty($followed_data)) {
            wp_send_json_error('No data to save');
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'handicapper_followed';
        
        $this->create_table();
        
        // Grupiši po tipu
        $by_type = [];
        foreach ($followed_data as $item) {
            $type = $item['type'];
            if (!isset($by_type[$type])) {
                $by_type[$type] = [];
            }
            $by_type[$type][] = $item;
        }
        
        $saved_count = 0;
        
        foreach ($by_type as $type => $items) {
            // Obriši sve ovog tipa
            $wpdb->delete($table_name, [
                'user_id' => $user_id,
                'item_type' => $type
            ]);
            
            // Ubaci nove
            foreach ($items as $item) {
                $wpdb->insert(
                    $table_name,
                    [
                        'user_id' => $user_id,
                        'item_type' => $type,
                        'item_id' => $item['id'],
                        'item_name' => $item['name'],
                        'item_data' => json_encode($item['data']),
                        'followed_at' => current_time('mysql')
                    ]
                );
                $saved_count++;
            }
        }
        
        wp_send_json_success([
            'message' => "Saved $saved_count items",
            'count' => $saved_count
        ]);
    }
    
    /**
     * Učitavanje praćenih stavki
     */
    public function load_followed() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $user_id = get_current_user_id();
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'handicapper_followed';
        
        $this->create_table();
        
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table_name WHERE user_id = %d ORDER BY item_type, item_name",
                $user_id
            )
        );
        
        // Grupiši po tipu
        $grouped = [
            'league' => [],
            'bookmaker' => [],
            'market' => [],
            'submarket' => []
        ];
        
        foreach ($results as $row) {
            $item_data = json_decode($row->item_data, true);
            
            $grouped[$row->item_type][] = [
                'id' => $row->item_id,
                'name' => $row->item_name,
                'data' => $item_data
            ];
        }
        
        wp_send_json_success($grouped);
    }
    
    /**
     * Brisanje praćenih stavki
     */
    public function clear_followed() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $user_id = get_current_user_id();
        $type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'handicapper_followed';
        
        $where = ['user_id' => $user_id];
        if (!empty($type)) {
            $where['item_type'] = $type;
        }
        
        $wpdb->delete($table_name, $where);
        
        wp_send_json_success('Cleared');
    }
    
    /**
     * Kreiranje tabele
     */
    private function create_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'handicapper_followed';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            $charset_collate = $wpdb->get_charset_collate();
            
            $sql = "CREATE TABLE $table_name (
                id bigint(20) NOT NULL AUTO_INCREMENT,
                user_id bigint(20) NOT NULL,
                item_type varchar(50) NOT NULL,
                item_id varchar(100) NOT NULL,
                item_name text,
                item_data longtext,
                followed_at datetime DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY unique_follow (user_id, item_type, item_id),
                KEY user_id (user_id),
                KEY item_type (item_type)
            ) $charset_collate;";
            
            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            dbDelta($sql);
        }
    }
}