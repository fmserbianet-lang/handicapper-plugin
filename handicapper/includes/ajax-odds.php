<?php
/**
 * AJAX handleri za Odds tab
 */

if (!defined('ABSPATH')) {
    exit;
}

class Handicapper_AJAX_Odds {
    
    public function __construct() {
        add_action('wp_ajax_handicapper_get_matches_by_date', [$this, 'get_matches_by_date']);
        add_action('wp_ajax_handicapper_get_odds_by_fixture', [$this, 'get_odds_by_fixture']);
        
        // Kreiraj tabelu pri inicijalizaciji
        $this->create_snapshots_table();
    }
    
    /**
     * Dohvatanje praćenih liga iz baze
     */
    private function get_followed_leagues() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'handicapper_followed';
        $user_id = get_current_user_id();
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT item_id FROM $table_name WHERE user_id = %d AND item_type = 'league'",
            $user_id
        ));
        
        $leagues = [];
        foreach ($results as $row) {
            $leagues[] = intval($row->item_id);
        }
        
        return $leagues;
    }
    
    /**
     * Dohvatanje praćenih kladionica iz baze
     */
    private function get_followed_bookmakers() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'handicapper_followed';
        $user_id = get_current_user_id();
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT item_id FROM $table_name WHERE user_id = %d AND item_type = 'bookmaker'",
            $user_id
        ));
        
        $bookmakers = [];
        foreach ($results as $row) {
            $bookmakers[] = intval($row->item_id);
        }
        
        return $bookmakers;
    }
    
    /**
     * Dohvatanje praćenih marketa iz baze
     */
    private function get_followed_markets() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'handicapper_followed';
        $user_id = get_current_user_id();
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT item_id FROM $table_name WHERE user_id = %d AND item_type = 'market'",
            $user_id
        ));
        
        $markets = [];
        foreach ($results as $row) {
            $markets[] = intval($row->item_id);
        }
        
        return $markets;
    }
    
    /**
     * Dohvatanje utakmica za određeni datum
     */
    /**
     * Dohvatanje utakmica za određeni datum
     */
    public function get_matches_by_date() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $date = isset($_POST['date']) ? sanitize_text_field($_POST['date']) : '';
        
        // Ako nema datuma, koristi današnji
        if (empty($date)) {
            $date = date('Y-m-d');
        }
        
        $api_key = get_option('handicapper_api_key', '');
        
        if (empty($api_key)) {
            wp_send_json_error('API key not set');
        }
        
        // Provera keša
        $cache_key = 'handicapper_fixtures_' . $date;
        $cached = get_transient($cache_key);
        
        if (false !== $cached) {
            wp_send_json_success($cached);
        }
        
        // Dohvatanje sa API-ja - SA DATUMOM
        $response = wp_remote_get('https://v3.football.api-sports.io/fixtures?date=' . $date, [
            'headers' => [
                'x-apisports-key' => $api_key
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
        
        // --- OVDE DODAJEMO ČUVANJE IMENA LIGA ---
        $league_names = [];
        foreach ($data['response'] as $match) {
            $league_id = $match['league']['id'];
            $league_names[$league_id] = [
                'name' => $match['league']['name'],
                'country' => $match['league']['country'],
                'logo' => $match['league']['logo'],
                'flag' => isset($match['country']['flag']) ? $match['country']['flag'] : null
            ];
        }
        set_transient('handicapper_league_names', $league_names, WEEK_IN_SECONDS);
        // --- KRAJ DODAVANJA ---
        
        // Filtriraj samo praćene lige
        $followed_leagues = $this->get_followed_leagues();
        
        $filtered_matches = [];
        
        foreach ($data['response'] as $match) {
            if (in_array($match['league']['id'], $followed_leagues)) {
                $filtered_matches[] = $match;
            }
        }
        
        // Keširaj
        $cache_duration = $this->get_cache_duration($date);
        set_transient($cache_key, $filtered_matches, $cache_duration);
        
        wp_send_json_success($filtered_matches);
    }
    
    /**
     * Dohvatanje kvota za utakmicu
     */
    public function get_odds_by_fixture() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $fixture_id = isset($_POST['fixture_id']) ? intval($_POST['fixture_id']) : 0;
        
        if (!$fixture_id) {
            wp_send_json_error('Invalid fixture ID');
        }
        
        $api_key = get_option('handicapper_api_key', '');
        
        if (empty($api_key)) {
            wp_send_json_error('API key not set');
        }
        
        // Provera keša
        $cache_key = 'handicapper_odds_' . $fixture_id;
        $cached = get_transient($cache_key);
        
        if (false !== $cached) {
            wp_send_json_success($cached);
        }
        
        // Provera rate limita
        if (!$this->check_rate_limit()) {
            wp_send_json_error('Rate limit reached. Please try again later.');
        }
        
        // Dohvatanje sa API-ja
        $response = wp_remote_get('https://v3.football.api-sports.io/odds?fixture=' . $fixture_id, [
            'headers' => [
                'x-apisports-key' => $api_key
            ],
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            wp_send_json_error('Connection failed: ' . $response->get_error_message());
        }
        
        // Ažuriraj rate limit info
        $this->update_rate_limit($response);
        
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
        
        if (!isset($data['response']) || empty($data['response'])) {
            wp_send_json_error('No odds data');
        }
        
        $odds_data = $data['response'][0];
        
        // --- OVDE DODAJEMO ČUVANJE IMENA KLADIONICA ---
        $bookmaker_names = [];
        if (isset($odds_data['bookmakers']) && is_array($odds_data['bookmakers'])) {
            foreach ($odds_data['bookmakers'] as $bookmaker) {
                $bookmaker_names[$bookmaker['id']] = $bookmaker['name'];
            }
            // Spajamo sa postojećim imenima (ako ih već ima)
            $existing = get_transient('handicapper_bookmaker_names');
            if (false !== $existing) {
                $bookmaker_names = array_merge($existing, $bookmaker_names);
            }
            set_transient('handicapper_bookmaker_names', $bookmaker_names, WEEK_IN_SECONDS);
        }
        // --- KRAJ DODAVANJA ---
        
        // Filtriraj samo praćene kladionice
        $followed_bookmakers = $this->get_followed_bookmakers();
        $followed_markets = $this->get_followed_markets();
        
        $filtered_bookmakers = [];
        
        if (!empty($followed_bookmakers) && isset($odds_data['bookmakers'])) {
            foreach ($odds_data['bookmakers'] as $bookmaker) {
                if (in_array($bookmaker['id'], $followed_bookmakers)) {
                    // Filtriraj samo praćene markete
                    if (!empty($followed_markets) && isset($bookmaker['bets'])) {
                        $filtered_bets = [];
                        foreach ($bookmaker['bets'] as $bet) {
                            if (in_array($bet['id'], $followed_markets)) {
                                $filtered_bets[] = $bet;
                            }
                        }
                        $bookmaker['bets'] = $filtered_bets;
                    }
                    $filtered_bookmakers[] = $bookmaker;
                }
            }
        }
        
        $odds_data['bookmakers'] = $filtered_bookmakers;
        
        // Izračunaj prosek
        $odds_data['average'] = $this->calculate_average($filtered_bookmakers);
        
        // Izračunaj kretanje kvota
        $odds_data['movement'] = $this->calculate_movement($fixture_id, $filtered_bookmakers);
        
        // Keširaj
        $cache_duration = $this->get_cache_duration_for_fixture($fixture_id);
        set_transient($cache_key, $odds_data, $cache_duration);
        
        // Sačuvaj trenutne vrednosti za kasnije poređenje
        $this->save_odds_snapshot($fixture_id, $filtered_bookmakers);
        
        wp_send_json_success($odds_data);
    }
        
    /**
     * Računanje proseka za svaki market
     */
    private function calculate_average($bookmakers) {
        if (empty($bookmakers)) {
            return [];
        }
        
        $averages = [];
        $bet_counts = [];
        
        // Sakupi sve kvote
        foreach ($bookmakers as $bookmaker) {
            if (!isset($bookmaker['bets'])) {
                continue;
            }
            
            foreach ($bookmaker['bets'] as $bet) {
                $bet_id = $bet['id'];
                
                if (!isset($averages[$bet_id])) {
                    $averages[$bet_id] = [];
                }
                
                if (isset($bet['values'])) {
                    foreach ($bet['values'] as $value) {
                        $key = $bet_id . '_' . $value['value'];
                        if (!isset($averages[$bet_id][$key])) {
                            $averages[$bet_id][$key] = [];
                        }
                        $averages[$bet_id][$key][] = floatval($value['odd']);
                    }
                }
            }
        }
        
        // Izračunaj prosek
        $result = [];
        foreach ($averages as $bet_id => $values) {
            foreach ($values as $key => $odds) {
                if (!empty($odds)) {
                    $result[$key] = round(array_sum($odds) / count($odds), 2);
                }
            }
        }
        
        return $result;
    }
    
    /**
     * Računanje kretanja kvota
     */
    private function calculate_movement($fixture_id, $current_bookmakers) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'handicapper_odds_snapshots';
        
        // Dohvati prethodni snapshot
        $previous = $wpdb->get_row($wpdb->prepare(
            "SELECT odds_data FROM $table_name WHERE fixture_id = %d ORDER BY created_at ASC LIMIT 1",
            $fixture_id
        ));
                
        if (!$previous) {
            return [];
        }
        
        $previous_data = json_decode($previous->odds_data, true);
        $current_averages = $this->calculate_average($current_bookmakers);
        $previous_averages = isset($previous_data['average']) ? $previous_data['average'] : [];
        
        $movement = [];
        
        foreach ($current_averages as $key => $current_value) {
            if (isset($previous_averages[$key])) {
                $diff = $current_value - $previous_averages[$key];
                $movement[$key] = [
                    'direction' => $diff > 0.01 ? 'up' : ($diff < -0.01 ? 'down' : 'neutral'),
                    'value' => round($diff, 2)
                ];
            }
        }
        
        return $movement;
    }
    
    /**
     * Čuvanje snapshot-a za kasnije poređenje
     */
    private function save_odds_snapshot($fixture_id, $bookmakers) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'handicapper_odds_snapshots';
        
        $data = [
            'fixture_id' => $fixture_id,
            'odds_data' => json_encode([
                'bookmakers' => $bookmakers,
                'average' => $this->calculate_average($bookmakers),
                'timestamp' => current_time('mysql')
            ]),
            'created_at' => current_time('mysql')
        ];
        
        $wpdb->insert($table_name, $data);
        
        // Obriši stare snapshot-e (starije od 7 dana)
        $wpdb->query(
            "DELETE FROM $table_name WHERE created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)"
        );
    }
    
    /**
     * Kreiranje tabele za snapshots
     */
    private function create_snapshots_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'handicapper_odds_snapshots';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name) {
            return;
        }
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            fixture_id bigint(20) NOT NULL,
            odds_data longtext NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY fixture_id (fixture_id),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Provera rate limita
     */
    private function check_rate_limit() {
        $remaining = get_transient('handicapper_rate_limit_remaining');
        if (false === $remaining) {
            return true;
        }
        return $remaining > 10; // Ostalo bar 10 poziva
    }
    
    /**
     * Ažuriranje rate limita iz header-a
     */
    private function update_rate_limit($response) {
        $remaining = wp_remote_retrieve_header($response, 'x-ratelimit-requests-remaining');
        if ($remaining) {
            set_transient('handicapper_rate_limit_remaining', intval($remaining), 60);
        }
    }
    
    /**
     * Određivanje dužine keša na osnovu datuma
     */
    private function get_cache_duration($date) {
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $day_after = date('Y-m-d', strtotime('+2 days'));
        
        if ($date === $today) {
            return HOUR_IN_SECONDS; // 1 sat
        } elseif ($date === $tomorrow || $date === $day_after) {
            return 6 * HOUR_IN_SECONDS; // 6 sati
        } else {
            return DAY_IN_SECONDS; // 24 sata
        }
    }
    
    /**
     * Određivanje dužine keša za utakmicu na osnovu vremena do početka
     */
    private function get_cache_duration_for_fixture($fixture_id) {
        // TODO: Implementirati logiku na osnovu vremena do meča
        // Za sada vraćamo 1 sat
        return HOUR_IN_SECONDS;
    }
}
