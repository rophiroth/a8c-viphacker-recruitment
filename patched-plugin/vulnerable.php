<?php
/**
 * Hardened reference implementation.
 * Never store attempted passwords. Never trust arbitrary forwarded-IP headers.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Record a failed authentication attempt without retaining the password.
 * @param WP_User|WP_Error $user User being authenticated.
 * @param string $pass Submitted password (intentionally not stored).
 * @return WP_User|WP_Error
 */
function dvp_check_login( $user, $pass ) {
	if ( $user instanceof WP_User && ! wp_check_password( $pass, $user->user_pass, $user->ID ) ) {
		dvp_log_failed_login( $user );
	}
	return $user;
}
add_filter( 'wp_authenticate_user', 'dvp_check_login', 10, 2 );
/**
 * Store only the minimum audit data needed.
 * @param WP_User $user User being authenticated.
 */
function dvp_log_failed_login( $user ) {
	global $wpdb;
	$wpdb->insert(
		$wpdb->prefix . 'login_audit',
		array(
			'login' => $user->user_login,
			'ip'    => dvp_get_ip(),
			'time'  => current_time( 'mysql' ),
		),
		array( '%s', '%s', '%s' )
	);
}
function dvp_menu() {
	add_submenu_page( 'tools.php', 'Failed Logins', 'Failed Logins', 'manage_options', 'failed-logins', 'dvp_admin' );
}
add_action( 'admin_menu', 'dvp_menu' );
function dvp_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to view this page.', 'dvp' ), '', array( 'response' => 403 ) );
	}
	if ( isset( $_GET['id'] ) ) {
		dvp_view_log( absint( wp_unslash( $_GET['id'] ) ) );
	} else {
		dvp_view_all_logs();
	}
}
function dvp_view_all_logs() {
	global $wpdb;
	$table_name = $wpdb->prefix . 'login_audit';
	$logs = $wpdb->get_results( "SELECT ID, login, ip, time FROM $table_name ORDER BY ID DESC", ARRAY_A );
	echo '<div class="wrap">';
	echo '<h2>' . esc_html__( 'Failed logins', 'dvp' ) . '</h2>';
	if ( empty( $logs ) ) {
		echo '<p>' . esc_html__( 'None yet.', 'dvp' ) . '</p>';
	} else {
		echo '<table class="widefat"><thead><tr><th>Username</th><th>IP address</th><th>Time</th></tr></thead><tbody>';
		foreach ( $logs as $log ) {
			$url = add_query_arg( 'id', absint( $log['ID'] ), menu_page_url( 'failed-logins', false ) );
			echo '<tr>';
			echo '<td>' . esc_html( $log['login'] ) . '</td>';
			echo '<td>' . esc_html( $log['ip'] ) . '</td>';
			echo '<td><a href="' . esc_url( $url ) . '">' . esc_html( $log['time'] ) . '</a></td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
	}
	echo '<hr />';
	echo '<h3>' . esc_html__( 'Settings', 'dvp' ) . '</h3>';
	echo '<form action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post">';
	echo '<input type="hidden" name="action" value="dvp_settings" />';
	wp_nonce_field( 'dvp_settings', 'dvp_settings_nonce' );
	echo '<label>';
	echo '<input type="checkbox" name="option[dvp_unknown_logins]" value="1" ' . checked( 1, get_option( 'dvp_unknown_logins' ), false ) . ' />';
	echo esc_html__( 'Should login attempts for unknown usernames be logged?', 'dvp' );
	echo '</label>';
	submit_button( __( 'Update', 'dvp' ), 'secondary' );
	echo '</form>';
	echo '</div>';
}
function dvp_view_log( $id ) {
	global $wpdb;
	$table_name = $wpdb->prefix . 'login_audit';
	$log = $wpdb->get_row(
		$wpdb->prepare( "SELECT ID, login, ip, time FROM $table_name WHERE ID = %d", $id ),
		ARRAY_A
	);
	echo '<div class="wrap">';
	if ( ! $log ) {
		echo '<h2>' . esc_html__( 'Log entry not found.', 'dvp' ) . '</h2>';
		echo '</div>';
		return;
	}
	echo '<h2>' . esc_html( sprintf( __( 'Failed login #%d', 'dvp' ), $id ) ) . '</h2>';
	echo '<div>';
	echo '<strong>' . esc_html__( 'Username:', 'dvp' ) . '</strong> ' . esc_html( $log['login'] );
	echo '<br /><strong>' . esc_html__( 'IP address:', 'dvp' ) . '</strong> ' . esc_html( $log['ip'] );
	echo '<br /><strong>' . esc_html__( 'Time of event:', 'dvp' ) . '</strong> ' . esc_html( $log['time'] );
	echo '</div>';
	echo '<form action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post">';
	echo '<input type="hidden" name="action" value="dvp_delete_log" />';
	wp_nonce_field( 'dvp_delete_log', 'dvp_delete_nonce' );
	echo '<input type="hidden" name="id" value="' . esc_attr( $id ) . '" />';
	submit_button( __( 'Delete entry', 'dvp' ), 'delete' );
	echo '</form>';
	echo '</div>';
}
function dvp_delete_log() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to delete log entries.', 'dvp' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'dvp_delete_log', 'dvp_delete_nonce' );
	$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
	if ( $id ) {
		global $wpdb;
		$wpdb->delete( $wpdb->prefix . 'login_audit', array( 'ID' => $id ), array( '%d' ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=failed-logins' ) );
	exit;
}
add_action( 'admin_post_dvp_delete_log', 'dvp_delete_log' );
function dvp_change_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change plugin settings.', 'dvp' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'dvp_settings', 'dvp_settings_nonce' );
	$unknown_logins = (
		isset( $_POST['option']['dvp_unknown_logins'] )
		&& '1' === (string) wp_unslash( $_POST['option']['dvp_unknown_logins'] )
	) ? 1 : 0;
	// Explicit allowlist: this handler owns only this single option.
	update_option( 'dvp_unknown_logins', $unknown_logins );
	wp_safe_redirect( admin_url( 'tools.php?page=failed-logins' ) );
	exit;
}
add_action( 'admin_post_dvp_settings', 'dvp_change_settings' );
/**
 * Use the direct peer address. Only trust X-Forwarded-For when a known,
 * explicitly configured reverse proxy has been verified.
 * @return string
 */
function dvp_get_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		return $ip;
	}
	return '0.0.0.0';
}
