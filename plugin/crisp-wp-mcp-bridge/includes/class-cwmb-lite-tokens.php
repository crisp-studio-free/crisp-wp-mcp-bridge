<?php
/**
 * Free edition tokens: read-only scope, shown once, stored as a keyed hash.
 *
 * @package CrispWPMCPBridge
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

final class CWMB_Lite_Tokens {

	const TOKEN_PREFIX = 'cwmb_';
	const SCOPE        = 'content:read';

	/**
	 * Hash a raw token with the site salt.
	 *
	 * @param string $raw Raw token.
	 */
	public static function hash( string $raw ): string {
		return hash_hmac( 'sha256', $raw, wp_salt( 'auth' ) );
	}

	/**
	 * Masked display hint.
	 *
	 * @param string $raw Raw token.
	 */
	public static function hint( string $raw ): string {
		return substr( $raw, 0, 10 ) . '…' . substr( $raw, -4 );
	}

	/**
	 * Create a read-only token.
	 *
	 * @param string $name    Label.
	 * @param int    $user_id Creating user.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function create( string $name, int $user_id = 0 ) {
		global $wpdb;

		$name = trim( sanitize_text_field( $name ) );
		if ( $name === '' ) {
			$name = __( 'MCP client', 'crisp-wp-mcp-bridge' );
		}
		$name = substr( $name, 0, 120 );

		$raw  = self::TOKEN_PREFIX . bin2hex( random_bytes( 24 ) );
		$hash = self::hash( $raw );

		$ok = $wpdb->insert(
			CWMB_Lite_Install::table( 'tokens' ),
			array(
				'name'       => $name,
				'token_hash' => $hash,
				'token_hint' => self::hint( $raw ),
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
				'created_by' => absint( $user_id ),
			),
			array( '%s', '%s', '%s', '%s', '%d' )
		);
		if ( ! $ok ) {
			return new WP_Error( 'cwmb_token_insert_failed', __( 'The token could not be saved.', 'crisp-wp-mcp-bridge' ) );
		}

		return array(
			'id'    => (int) $wpdb->insert_id,
			'token' => $raw,
			'hint'  => self::hint( $raw ),
			'name'  => $name,
		);
	}

	/**
	 * Fetch a token row.
	 *
	 * @param int $id Token id.
	 * @return array<string,mixed>|null
	 */
	public static function get( int $id ): ?array {
		global $wpdb;
		$table = CWMB_Lite_Install::table( 'tokens' );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
		return is_array( $row ) ? $row : null;
	}

	/**
	 * All tokens, newest first.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function all(): array {
		global $wpdb;
		$table = CWMB_Lite_Install::table( 'tokens' );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC", ARRAY_A );
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Authenticate a bearer token.
	 *
	 * @param string $raw Raw token.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function authenticate( string $raw ) {
		global $wpdb;

		if ( strlen( $raw ) < 24 || strlen( $raw ) > 160 || ! str_starts_with( $raw, self::TOKEN_PREFIX ) ) {
			return new WP_Error( 'cwmb_invalid_token', __( 'The bearer token is not valid.', 'crisp-wp-mcp-bridge' ), array( 'status' => 401 ) );
		}
		$hash  = self::hash( $raw );
		$table = CWMB_Lite_Install::table( 'tokens' );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE token_hash = %s LIMIT 1", $hash ), ARRAY_A );
		if ( ! is_array( $row ) || ! hash_equals( (string) $row['token_hash'], $hash ) ) {
			return new WP_Error( 'cwmb_invalid_token', __( 'The bearer token is not valid.', 'crisp-wp-mcp-bridge' ), array( 'status' => 401 ) );
		}
		if ( ! empty( $row['revoked_at'] ) ) {
			return new WP_Error( 'cwmb_token_revoked', __( 'This token has been revoked.', 'crisp-wp-mcp-bridge' ), array( 'status' => 401 ) );
		}
		return $row;
	}

	/**
	 * Revoke a token.
	 *
	 * @param int $id      Token id.
	 * @param int $user_id Acting user.
	 */
	public static function revoke( int $id, int $user_id ): bool {
		global $wpdb;
		$row = self::get( $id );
		if ( ! $row || ! empty( $row['revoked_at'] ) ) {
			return (bool) $row;
		}
		$res = $wpdb->update(
			CWMB_Lite_Install::table( 'tokens' ),
			array(
				'revoked_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);
		return false !== $res;
	}

	/**
	 * Delete a revoked token row.
	 *
	 * @param int $id Token id.
	 */
	public static function delete( int $id ): bool {
		global $wpdb;
		$row = self::get( $id );
		if ( ! $row || empty( $row['revoked_at'] ) ) {
			return false;
		}
		return false !== $wpdb->delete( CWMB_Lite_Install::table( 'tokens' ), array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Record last use (once per minute).
	 *
	 * @param array<string,mixed> $row Token row.
	 */
	public static function touch( array $row ): void {
		global $wpdb;
		$last = ! empty( $row['last_used_at'] ) ? strtotime( $row['last_used_at'] . ' UTC' ) : 0;
		if ( $last > ( time() - 60 ) ) {
			return;
		}
		$wpdb->update(
			CWMB_Lite_Install::table( 'tokens' ),
			array( 'last_used_at' => gmdate( 'Y-m-d H:i:s' ) ),
			array( 'id' => (int) $row['id'] ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Active token count.
	 */
	public static function active_count(): int {
		$count = 0;
		foreach ( self::all() as $row ) {
			if ( empty( $row['revoked_at'] ) ) {
				++$count;
			}
		}
		return $count;
	}
}
