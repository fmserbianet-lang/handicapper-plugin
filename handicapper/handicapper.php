<?php
/**
 * Plugin Name: Handicapper
 * Description: Admin panel za API Football sa tabovima
 * Version: 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

define('HANDICAPPER_VERSION', '1.0.0');
define('HANDICAPPER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('HANDICAPPER_PLUGIN_URL', plugin_dir_url(__FILE__));

// Aktivacija
register_activation_hook(__FILE__, 'handicapper_activate');
function handicapper_activate() {
    add_option('handicapper_api_key', '');
}

// Deaktivacija
register_deactivation_hook(__FILE__, 'handicapper_deactivate');
function handicapper_deactivate() {
    delete_option('handicapper_api_key');
}

// Učitaj HANDLER
require_once HANDICAPPER_PLUGIN_DIR . 'handicapper-handler.php';

// POKRENI HANDLER - OVO JE JEDINA LINIJA KOJU DODAJEŠ
new Handicapper_Handler();