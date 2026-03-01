<?php
/**
 * AJAX handleri za Betting Markets tab
 */

if (!defined('ABSPATH')) {
    exit;
}

class Handicapper_AJAX_Markets {
    
    public function __construct() {
        add_action('wp_ajax_handicapper_get_all_markets', [$this, 'get_all_markets']);
        add_action('wp_ajax_handicapper_get_markets_by_ids', [$this, 'get_markets_by_ids']);
    }
    
    /**
     * Dohvatanje svih mogućih betting markets (vrsta opklada)
     */
    public function get_all_markets() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $api_key = get_option('handicapper_api_key', '');
        
        if (empty($api_key)) {
            wp_send_json_error('API key not set');
        }
        
        // Prvo proverimo da li API uopšte radi
        $status_check = wp_remote_get('https://v3.football.api-sports.io/status', [
            'headers' => [
                'x-apisports-key' => $api_key
            ]
        ]);
        
        if (is_wp_error($status_check)) {
            wp_send_json_error('API connection failed: ' . $status_check->get_error_message());
        }
        
        // Pokušavamo sa trenutnim i prošlim vremenom
        $dates = [
            date('Y-m-d'),
            date('Y-m-d', strtotime('-1 day')),
            date('Y-m-d', strtotime('+1 day')),
            date('Y-m-d', strtotime('-7 days')),
        ];
        
        $all_markets_map = [];
        $all_submarkets = [];
        $fixtures_found = false;
        
        foreach ($dates as $date) {
            $url = 'https://v3.football.api-sports.io/fixtures?date=' . $date;
            
            $response = wp_remote_get($url, [
                'headers' => [
                    'x-apisports-key' => $api_key
                ],
                'timeout' => 20
            ]);
            
            if (is_wp_error($response)) {
                continue;
            }
            
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if (isset($data['response']) && !empty($data['response'])) {
                $fixtures_found = true;
                
                $fixtures = array_slice($data['response'], 0, 5);
                
                foreach ($fixtures as $fixture) {
                    $fixture_id = $fixture['fixture']['id'];
                    
                    $odds_url = 'https://v3.football.api-sports.io/odds?fixture=' . $fixture_id;
                    
                    $odds_response = wp_remote_get($odds_url, [
                        'headers' => [
                            'x-apisports-key' => $api_key
                        ],
                        'timeout' => 15
                    ]);
                    
                    if (is_wp_error($odds_response)) {
                        continue;
                    }
                    
                    $odds_body = wp_remote_retrieve_body($odds_response);
                    $odds_data = json_decode($odds_body, true);
                    
                    if (isset($odds_data['response']) && !empty($odds_data['response'])) {
                        foreach ($odds_data['response'] as $fixture_odds) {
                            if (isset($fixture_odds['bookmakers'])) {
                                foreach ($fixture_odds['bookmakers'] as $bookmaker) {
                                    if (isset($bookmaker['bets'])) {
                                        foreach ($bookmaker['bets'] as $bet) {
                                            // Glavni market
                                            if (!isset($all_markets_map[$bet['id']])) {
                                                $all_markets_map[$bet['id']] = [
                                                    'id' => $bet['id'],
                                                    'name' => $bet['name']
                                                ];
                                            }
                                            
                                            // Sub-markets (values)
                                            if (isset($bet['values']) && is_array($bet['values'])) {
                                                foreach ($bet['values'] as $value) {
                                                    $sub_id = $bet['id'] . '_' . $value['value'];
                                                    $all_submarkets[] = [
                                                        'id' => $sub_id,
                                                        'main_id' => $bet['id'],
                                                        'name' => $value['value'],
                                                        'value' => $value['value']
                                                    ];
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                    
                    if (count($all_markets_map) > 50) {
                        break;
                    }
                }
            }
            if (count($all_markets_map) > 50) {
                break;
            }
        }
        
        if (!$fixtures_found) {
            $last_year = date('Y') - 1;
            $url = 'https://v3.football.api-sports.io/fixtures?league=39&season=' . $last_year . '&last=10';
            
            $response = wp_remote_get($url, [
                'headers' => [
                    'x-apisports-key' => $api_key
                ],
                'timeout' => 20
            ]);
            
            if (!is_wp_error($response)) {
                $body = wp_remote_retrieve_body($response);
                $data = json_decode($body, true);
                
                if (isset($data['response']) && !empty($data['response'])) {
                    foreach (array_slice($data['response'], 0, 3) as $fixture) {
                        $fixture_id = $fixture['fixture']['id'];
                        
                        $odds_url = 'https://v3.football.api-sports.io/odds?fixture=' . $fixture_id;
                        $odds_response = wp_remote_get($odds_url, [
                            'headers' => [
                                'x-apisports-key' => $api_key
                            ],
                            'timeout' => 15
                        ]);
                        
                        if (!is_wp_error($odds_response)) {
                            $odds_body = wp_remote_retrieve_body($odds_response);
                            $odds_data = json_decode($odds_body, true);
                            
                            if (isset($odds_data['response']) && !empty($odds_data['response'])) {
                                foreach ($odds_data['response'] as $fixture_odds) {
                                    if (isset($fixture_odds['bookmakers'])) {
                                        foreach ($fixture_odds['bookmakers'] as $bookmaker) {
                                            if (isset($bookmaker['bets'])) {
                                                foreach ($bookmaker['bets'] as $bet) {
                                                    if (!isset($all_markets_map[$bet['id']])) {
                                                        $all_markets_map[$bet['id']] = [
                                                            'id' => $bet['id'],
                                                            'name' => $bet['name']
                                                        ];
                                                    }
                                                    
                                                    if (isset($bet['values']) && is_array($bet['values'])) {
                                                        foreach ($bet['values'] as $value) {
                                                            $sub_id = $bet['id'] . '_' . $value['value'];
                                                            $all_submarkets[] = [
                                                                'id' => $sub_id,
                                                                'main_id' => $bet['id'],
                                                                'name' => $value['value'],
                                                                'value' => $value['value']
                                                            ];
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        
        // Ukloni duplikate sub-markets
        $unique_submarkets = [];
        foreach ($all_submarkets as $sub) {
            $key = $sub['main_id'] . '_' . $sub['value'];
            if (!isset($unique_submarkets[$key])) {
                $unique_submarkets[$key] = $sub;
            }
        }
        $all_submarkets = array_values($unique_submarkets);
        
        $all_markets = array_values($all_markets_map);
        
        if (empty($all_markets)) {
            wp_send_json_error('No markets found. This could be because there are no fixtures with odds available at the moment.');
        }
        
        wp_send_json_success([
            'markets' => $all_markets,
            'submarkets' => $all_submarkets
        ]);
    }
    
    /**
     * Dohvatanje markets po ID-jevima (za Debug tab)
     */
    public function get_markets_by_ids() {
        check_ajax_referer('handicapper_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        $market_ids = isset($_POST['market_ids']) ? $_POST['market_ids'] : [];
        
        if (empty($market_ids) || !is_array($market_ids)) {
            wp_send_json_success([]);
        }
        
        $api_key = get_option('handicapper_api_key', '');
        
        if (empty($api_key)) {
            wp_send_json_success([]);
        }
        
        $markets = [];
        
        $url = 'https://v3.football.api-sports.io/odds?league=39&season=' . date('Y') . '&date=' . date('Y-m-d');
        
        $response = wp_remote_get($url, [
            'headers' => [
                'x-apisports-key' => $api_key
            ],
            'timeout' => 20
        ]);
        
        if (!is_wp_error($response)) {
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if (isset($data['response']) && !empty($data['response'])) {
                foreach ($data['response'] as $fixture_odds) {
                    if (isset($fixture_odds['bookmakers'])) {
                        foreach ($fixture_odds['bookmakers'] as $bookmaker) {
                            if (isset($bookmaker['bets'])) {
                                foreach ($bookmaker['bets'] as $bet) {
                                    if (in_array($bet['id'], $market_ids)) {
                                        $markets[] = [
                                            'id' => $bet['id'],
                                            'name' => $bet['name']
                                        ];
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        
        wp_send_json_success($markets);
    }
}

new Handicapper_AJAX_Markets();