<?php
namespace MET;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class DB {
	public static $table_properties;
	public static $table_price_history;
	public static $db_version = '1.0.0';

	public static function init_names() {
		global $wpdb;
		self::$table_properties   = $wpdb->prefix . 'met_properties';
		self::$table_price_history = $wpdb->prefix . 'met_price_history';
	}

	public static function activate() {
		self::init_names();
		self::create_tables();
		add_option( 'met_db_version', self::$db_version );
	}

	public static function create_tables() {
		global $wpdb;
		self::init_names();

		$charset_collate = $wpdb->get_charset_collate();

		$sql1 = "CREATE TABLE " . self::$table_properties . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			house_number VARCHAR(100) NOT NULL,
			area DECIMAL(10,2) NOT NULL DEFAULT 0,
			balcony_area DECIMAL(10,2) NOT NULL DEFAULT 0,
			garden_area DECIMAL(10,2) NOT NULL DEFAULT 0,
			rooms INT UNSIGNED NOT NULL DEFAULT 0,
			price DECIMAL(15,2) NOT NULL DEFAULT 0,
			price_per_m2 DECIMAL(15,2) NOT NULL DEFAULT 0,
			offer_info LONGTEXT NULL,
			status ENUM('Dostepna','Zarezerwowana') NOT NULL DEFAULT 'Dostepna',
			card_url TEXT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			UNIQUE KEY uniq_house (house_number),
			PRIMARY KEY  (id),
			KEY status_idx (status)
		) $charset_collate;";

		$sql2 = "CREATE TABLE " . self::$table_price_history . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			property_id BIGINT UNSIGNED NOT NULL,
			price DECIMAL(15,2) NOT NULL,
			changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY prop_idx (property_id),
			KEY changed_idx (changed_at)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql1 );
		dbDelta( $sql2 );
	}
}
