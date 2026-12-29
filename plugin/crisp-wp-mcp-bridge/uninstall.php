<?php
/**
 * Free edition uninstall: removes the tokens table, the settings option and transients.
 *
 * @package CrispWPMCPBridge
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is built from $wpdb->prefix.
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'crisp_mcp_tokens' );
delete_option( 'cwmb_lite_settings' );
delete_option( 'cwmb_lite_db_version' );
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_cwmb_lite_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_cwmb_lite_' ) . '%'
	)
);
