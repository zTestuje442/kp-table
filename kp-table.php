<?php
/**
 * Plugin Name: kp-table
 * Description: Tabela ofert domów/mieszkań z historią cen i panelem administracyjnym.
 * Version: 1.0.0
 * Author: Alek
 * Text Domain: kp-table
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

// Stałe
define( 'MET_VERSION', '1.0.0' );
define( 'MET_PLUGIN_FILE', __FILE__ );
define( 'MET_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MET_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Autoload (proste require)
require_once MET_PLUGIN_DIR . 'includes/class-met-db.php';
require_once MET_PLUGIN_DIR . 'includes/class-met-admin.php';
require_once MET_PLUGIN_DIR . 'includes/class-met-frontend.php';

// Aktywacja: tworzenie tabel
register_activation_hook( __FILE__, ['MET\\DB', 'activate'] );

// I18n
add_action( 'init', function () {
	load_plugin_textdomain( 'kp-table', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
} );

// Uruchomienie modułów
add_action( 'plugins_loaded', function () {
	new MET\Admin();
	new MET\Frontend();
} );
