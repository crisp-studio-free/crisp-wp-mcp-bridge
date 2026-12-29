<?php
/**
 * Free edition install: tokens table + settings option.
 *
 * @package CrispWPMCPBridge
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

final class CWMB_Lite_Install {

	const DB_VERSION = '1.0.0';

	/**
	 * Table name helper.
	 *
	 * @param string $name Short name (tokens).
	 */
	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'crisp_mcp_' . $name;
	}

	/**
	 * Default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		return array(
			'allowed_post_types'    => array( 'post', 'page' ),
			'rate_limit_per_minute' => 60,
		);
	}

	/**
	 * Stored settings merged over defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function settings(): array {
		$stored = get_option( 'cwmb_lite_settings', array() );
		return array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
	}

	/**
	 * Activation.
	 */
	public static function activate(): void {
		self::create_tables();
		if ( false === get_option( 'cwmb_lite_settings', false ) ) {
			add_option( 'cwmb_lite_settings', self::defaults() );
		}
		update_option( 'cwmb_lite_db_version', self::DB_VERSION );
	}

	/**
	 * Upgrade tables when the stored version is behind.
	 */
	public static function maybe_upgrade(): void {
		if ( get_option( 'cwmb_lite_db_version' ) === self::DB_VERSION ) {
			return;
		}
		self::activate();
	}

	/**
	 * Create tables.
	 */
	public static function create_tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$tokens  = self::table( 'tokens' );

		dbDelta(
			"CREATE TABLE {$tokens} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(120) NOT NULL DEFAULT '',
				token_hash CHAR(64) NOT NULL DEFAULT '',
				token_hint VARCHAR(32) NOT NULL DEFAULT '',
				created_at DATETIME NOT NULL,
				created_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
				last_used_at DATETIME NULL,
				revoked_at DATETIME NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY token_hash (token_hash)
			) {$charset};"
		);
	}
}
