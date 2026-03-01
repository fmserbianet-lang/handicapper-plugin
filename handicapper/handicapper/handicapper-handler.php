<?php
/**
 * Handicapper Handler - OVAJ FAJL PRAVI MENI
 */

if (!defined('ABSPATH')) {
    exit;
}

// Učitavamo AJAX handlere
require_once plugin_dir_path(__FILE__) . 'includes/ajax-handlers.php';

class Handicapper_Handler {
    
    public function __construct() {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
        
        new Handicapper_AJAX_Handlers();
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Handicapper',
            'Handicapper',
            'manage_options',
            'handicapper',
            [$this, 'render_admin_page'],
            'dashicons-chart-line',
            30
        );
    }
    
    public function enqueue_scripts($hook) {
        if ('toplevel_page_handicapper' !== $hook) {
            return;
        }
        
        wp_enqueue_style('handicapper-admin-css', plugin_dir_url(__FILE__) . 'admin/css/admin-style.css', [], '1.0.0');
        wp_enqueue_script('handicapper-admin-js', plugin_dir_url(__FILE__) . 'admin/js/admin-script.js', ['jquery'], '1.0.0', true);
        
        wp_localize_script('handicapper-admin-js', 'handicapper_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('handicapper_nonce')
        ]);
        
        $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'status';
        $tab_scripts = [
            'status' => 'tab-status.js',
            'leagues' => 'tab-leagues.js',
            'bookmakers' => 'tab-bookmakers.js',
            'markets' => 'tab-markets.js',
            'odds' => 'tab-odds.js',
            'debug' => 'tab-debug.js'
        ];
        
        if (isset($tab_scripts[$active_tab])) {
            wp_enqueue_script(
                'handicapper-' . $active_tab . '-js',
                plugin_dir_url(__FILE__) . 'admin/js/' . $tab_scripts[$active_tab],
                ['jquery', 'handicapper-admin-js'],
                '1.0.0',
                true
            );
        }
    }
    
    public function render_admin_page() {
        $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'status';
        ?>
        <div class="wrap">
            <h1>Handicapper</h1>
            
            <h2 class="nav-tab-wrapper">
                <a href="?page=handicapper&tab=status" class="nav-tab <?php echo $active_tab == 'status' ? 'nav-tab-active' : ''; ?>">Status</a>
                <a href="?page=handicapper&tab=leagues" class="nav-tab <?php echo $active_tab == 'leagues' ? 'nav-tab-active' : ''; ?>">Leagues</a>
                <a href="?page=handicapper&tab=bookmakers" class="nav-tab <?php echo $active_tab == 'bookmakers' ? 'nav-tab-active' : ''; ?>">Bookmakers</a>
                <a href="?page=handicapper&tab=markets" class="nav-tab <?php echo $active_tab == 'markets' ? 'nav-tab-active' : ''; ?>">Betting Markets</a>
                <a href="?page=handicapper&tab=odds" class="nav-tab <?php echo $active_tab == 'odds' ? 'nav-tab-active' : ''; ?>">Odds</a>
                <a href="?page=handicapper&tab=debug" class="nav-tab <?php echo $active_tab == 'debug' ? 'nav-tab-active' : ''; ?>">Debug</a>
            </h2>
            
            <div class="tab-content">
                <?php 
                $tab_file = plugin_dir_path(__FILE__) . 'admin/partials/tab-' . $active_tab . '.php';
                if (file_exists($tab_file)) {
                    include $tab_file;
                }
                ?>
            </div>
        </div>
        <?php
    }
}