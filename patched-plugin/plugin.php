<?php
/**
 * Plugin Name: Damn Vulnerable WordPress Plugin - Hardened Lab Patch
 * Description: Hardened reference implementation for the WordPress Plugins Team security exercise.
 * Version: 0.2.0-lab
 * Author: WordPressSecurityLab
 * License: GPLv2 or later
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
function dvp_admin_safety_notice() {
	echo '<div class="notice notice-warning"><p><strong>Training lab:</strong> hardened reference implementation. Keep this installation local and isolated.</p></div>';
}
add_action( 'all_admin_notices', 'dvp_admin_safety_notice' );
function dvp_install() {
	global $wpdb;
	$table_name      = $wpdb->prefix . 'login_audit';
	$charset_collate = $wpdb->get_charset_collate();
	$sql = "CREATE TABLE $table_name (
		ID bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		login varchar(200) NOT NULL DEFAULT '',
		ip varchar(45) NOT NULL DEFAULT '',
		time datetime NOT NULL,
		PRIMARY KEY  (ID)
	) $charset_collate;";
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
	update_option( 'dvp_unknown_logins', 1 );
}
register_activation_hook( __FILE__, 'dvp_install' );
require_once __DIR__ . '/vulnerable.php';
