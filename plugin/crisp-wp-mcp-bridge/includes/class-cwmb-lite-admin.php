<?php
/**
 * Free edition admin screens: Content Access, Tokens, Settings, Upgrade.
 *
 * @package CrispWPMCPBridge
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

final class CWMB_Lite_Admin {

	const CAP = 'manage_options';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_post_cwmb_lite_create_token', array( __CLASS__, 'handle_create_token' ) );
		add_action( 'admin_post_cwmb_lite_revoke_token', array( __CLASS__, 'handle_revoke_token' ) );
		add_action( 'admin_post_cwmb_lite_delete_token', array( __CLASS__, 'handle_delete_token' ) );
		add_action( 'admin_post_cwmb_lite_save_settings', array( __CLASS__, 'handle_save_settings' ) );
	}

	/**
	 * Menu.
	 */
	public static function menu(): void {
		add_menu_page( __( 'Crisp MCP Bridge', 'crisp-wp-mcp-bridge' ), __( 'Crisp MCP Bridge', 'crisp-wp-mcp-bridge' ), self::CAP, 'cwmb-bridge', array( __CLASS__, 'render_access_page' ), 'dashicons-rest-api', 81 );
		add_submenu_page( 'cwmb-bridge', __( 'Content Access', 'crisp-wp-mcp-bridge' ), __( 'Content Access', 'crisp-wp-mcp-bridge' ), self::CAP, 'cwmb-bridge', array( __CLASS__, 'render_access_page' ) );
		add_submenu_page( 'cwmb-bridge', __( 'Tokens', 'crisp-wp-mcp-bridge' ), __( 'Tokens', 'crisp-wp-mcp-bridge' ), self::CAP, 'cwmb-tokens', array( __CLASS__, 'render_tokens_page' ) );
		add_submenu_page( 'cwmb-bridge', __( 'Settings', 'crisp-wp-mcp-bridge' ), __( 'Settings', 'crisp-wp-mcp-bridge' ), self::CAP, 'cwmb-settings', array( __CLASS__, 'render_settings_page' ) );
		add_submenu_page( 'cwmb-bridge', __( 'Upgrade to Pro', 'crisp-wp-mcp-bridge' ), __( 'Upgrade to Pro', 'crisp-wp-mcp-bridge' ), self::CAP, 'cwmb-upgrade', array( __CLASS__, 'render_upgrade_page' ) );
	}

	/**
	 * Assets on plugin screens only.
	 *
	 * @param string $hook Hook.
	 */
	public static function assets( $hook ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';
		if ( ! str_starts_with( $page, 'cwmb' ) ) {
			return;
		}
		wp_enqueue_style( 'cwmb-admin', CWMB_URL . 'assets/css/admin.css', array(), CWMB_VERSION );
	}

	/**
	 * Notices.
	 */
	public static function notices(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';
		if ( ! str_starts_with( $page, 'cwmb' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$code = isset( $_GET['cwmb_msg'] ) ? sanitize_key( wp_unslash( (string) $_GET['cwmb_msg'] ) ) : '';
		$map  = array(
			'token_created'  => array( 'success', __( 'Token created. Copy it now — it will not be shown again.', 'crisp-wp-mcp-bridge' ) ),
			'token_revoked'  => array( 'success', __( 'Token revoked.', 'crisp-wp-mcp-bridge' ) ),
			'token_deleted'  => array( 'success', __( 'Revoked token deleted.', 'crisp-wp-mcp-bridge' ) ),
			'settings_saved' => array( 'success', __( 'Settings saved.', 'crisp-wp-mcp-bridge' ) ),
		);
		if ( isset( $map[ $code ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $map[ $code ][0] ), esc_html( $map[ $code ][1] ) );
		}
	}

	/**
	 * Verify capability + nonce.
	 *
	 * @param string $action Nonce action.
	 */
	private static function guard( string $action ): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Crisp WP MCP Bridge.', 'crisp-wp-mcp-bridge' ), 403 );
		}
		check_admin_referer( $action );
	}

	/**
	 * Redirect back to a screen.
	 *
	 * @param string              $page Page slug.
	 * @param array<string,mixed> $args Query args.
	 */
	private static function back( string $page, array $args = array() ): void {
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/** Create token. */
	public static function handle_create_token(): void {
		self::guard( 'cwmb_lite_create_token' );
		$name   = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name'] ) ) : '';
		$result = CWMB_Lite_Tokens::create( $name, get_current_user_id() );
		if ( is_wp_error( $result ) ) {
			self::back( 'cwmb-tokens' );
		}
		set_transient( 'cwmb_lite_new_token_' . get_current_user_id(), array( 'token' => $result['token'], 'name' => $result['name'] ), 300 );
		self::back( 'cwmb-tokens', array( 'cwmb_msg' => 'token_created' ) );
	}

	/** Revoke token. */
	public static function handle_revoke_token(): void {
		self::guard( 'cwmb_lite_revoke_token' );
		$id = isset( $_POST['token_id'] ) ? absint( $_POST['token_id'] ) : 0;
		CWMB_Lite_Tokens::revoke( $id, get_current_user_id() );
		self::back( 'cwmb-tokens', array( 'cwmb_msg' => 'token_revoked' ) );
	}

	/** Delete revoked token. */
	public static function handle_delete_token(): void {
		self::guard( 'cwmb_lite_delete_token' );
		$id = isset( $_POST['token_id'] ) ? absint( $_POST['token_id'] ) : 0;
		if ( CWMB_Lite_Tokens::delete( $id ) ) {
			self::back( 'cwmb-tokens', array( 'cwmb_msg' => 'token_deleted' ) );
		}
		self::back( 'cwmb-tokens' );
	}

	/** Save settings. */
	public static function handle_save_settings(): void {
		self::guard( 'cwmb_lite_save_settings' );
		$public = array_keys( get_post_types( array( 'public' => true ), 'names' ) );
		$types  = array();
		$raw    = isset( $_POST['allowed_post_types'] ) ? (array) wp_unslash( $_POST['allowed_post_types'] ) : array();
		foreach ( $raw as $type ) {
			$type = sanitize_key( (string) $type );
			if ( in_array( $type, $public, true ) && 'attachment' !== $type ) {
				$types[] = $type;
			}
		}
		if ( empty( $types ) ) {
			$types = CWMB_Lite_Install::defaults()['allowed_post_types'];
		}
		$rate = isset( $_POST['rate_limit_per_minute'] ) ? absint( $_POST['rate_limit_per_minute'] ) : 60;
		update_option(
			'cwmb_lite_settings',
			array(
				'allowed_post_types'    => array_values( array_unique( $types ) ),
				'rate_limit_per_minute' => max( 5, min( 600, $rate ) ),
			)
		);
		self::back( 'cwmb-settings', array( 'cwmb_msg' => 'settings_saved' ) );
	}

	/**
	 * Shared screen header.
	 *
	 * @param string $title Title.
	 */
	private static function header( string $title ): void {
		echo '<div class="cwmb-head"><div><h1>' . esc_html( $title ) . '</h1></div><div class="cwmb-head-meta">';
		echo '<span class="cwmb-pill cwmb-pill-warn">' . esc_html__( 'Read-only edition', 'crisp-wp-mcp-bridge' ) . '</span>';
		echo '<code class="cwmb-rest-url">' . esc_html( rest_url( CWMB_API_NAMESPACE ) ) . '</code>';
		echo '</div></div>';
	}

	/** Content access overview. */
	public static function render_access_page(): void {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$active = CWMB_Lite_Tokens::active_count();
		echo '<div class="wrap cwmb-wrap">';
		self::header( __( 'Crisp MCP Bridge', 'crisp-wp-mcp-bridge' ) );

		echo '<div class="cwmb-card"><h2>' . esc_html__( 'Read-only access for AI assistants', 'crisp-wp-mcp-bridge' ) . '</h2>';
		echo '<p>' . esc_html__( 'This free edition lets an MCP client (Claude Desktop, Cursor, Claude Code, Codex CLI) browse and read your posts and pages. It cannot change anything — no write routes exist in this edition.', 'crisp-wp-mcp-bridge' ) . '</p>';
		echo '<table class="cwmb-kv">';
		echo '<tr><th>' . esc_html__( 'MCP tools', 'crisp-wp-mcp-bridge' ) . '</th><td><code>wp_list_content</code> · <code>wp_get_content</code></td></tr>';
		echo '<tr><th>' . esc_html__( 'REST routes', 'crisp-wp-mcp-bridge' ) . '</th><td><code>GET /health</code> · <code>GET /content</code> · <code>GET /content/{id}</code></td></tr>';
		echo '<tr><th>' . esc_html__( 'Active tokens', 'crisp-wp-mcp-bridge' ) . '</th><td>' . (int) $active . '</td></tr>';
		echo '</table></div>';

		if ( 0 === $active ) {
			echo '<div class="cwmb-card cwmb-onboard"><h2>' . esc_html__( 'Connect in three steps', 'crisp-wp-mcp-bridge' ) . '</h2><ol>';
			echo '<li><a href="' . esc_url( admin_url( 'admin.php?page=cwmb-tokens' ) ) . '">' . esc_html__( 'Create a read-only token', 'crisp-wp-mcp-bridge' ) . '</a> — ' . esc_html__( 'it is shown once and can be revoked at any time.', 'crisp-wp-mcp-bridge' ) . '</li>';
			echo '<li>' . esc_html__( 'Run the bundled MCP server (Node.js 18+, zero dependencies) with two environment variables:', 'crisp-wp-mcp-bridge' ) . '</li>';
			echo '</ol>';
			echo '<pre class="cwmb-code">' . esc_html( wp_json_encode( array( 'mcpServers' => array( 'crisp-wp-mcp-bridge' => array( 'command' => 'node', 'args' => array( '/path/to/mcp/server.mjs' ), 'env' => array( 'CWMB_WP_URL' => home_url( '/' ), 'CWMB_WP_TOKEN' => 'cwmb_…your token…' ) ) ) ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) . '</pre>';
			echo '<li>' . esc_html__( 'Ask your assistant to list or read your posts and pages.', 'crisp-wp-mcp-bridge' ) . '</li></ol></div>';
		}

		echo '<div class="cwmb-card"><h2>' . esc_html__( 'Want AI edits with a safety net?', 'crisp-wp-mcp-bridge' ) . '</h2>';
		echo '<p>' . esc_html__( 'The Pro edition adds a staging queue: AI proposals never touch the live site — you preview a before/after diff, approve with one click (a snapshot is saved first), or undo with one click.', 'crisp-wp-mcp-bridge' ) . '</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=cwmb-upgrade' ) ) . '">' . esc_html__( 'See what Pro adds', 'crisp-wp-mcp-bridge' ) . '</a></p></div>';
		echo '</div>';
	}

	/** Tokens screen. */
	public static function render_tokens_page(): void {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$key = 'cwmb_lite_new_token_' . get_current_user_id();
		$new = get_transient( $key );

		echo '<div class="wrap cwmb-wrap">';
		self::header( __( 'Tokens', 'crisp-wp-mcp-bridge' ) );

		if ( is_array( $new ) && ! empty( $new['token'] ) ) {
			delete_transient( $key );
			echo '<div class="cwmb-card cwmb-token-reveal"><h2>' . esc_html__( 'Your new token — shown once', 'crisp-wp-mcp-bridge' ) . '</h2>';
			echo '<p>' . esc_html__( 'Copy it now and paste it into your MCP client config (CWMB_WP_TOKEN). Only a hash is stored.', 'crisp-wp-mcp-bridge' ) . '</p>';
			echo '<div class="cwmb-token-box"><code>' . esc_html( (string) $new['token'] ) . '</code></div></div>';
		}

		echo '<div class="cwmb-card"><h2>' . esc_html__( 'Create a read-only token', 'crisp-wp-mcp-bridge' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="cwmb_lite_create_token">';
		echo wp_nonce_field( 'cwmb_lite_create_token', '_wpnonce', true, false );
		echo '<p><label for="cwmb-token-name">' . esc_html__( 'Name', 'crisp-wp-mcp-bridge' ) . '</label><br><input id="cwmb-token-name" type="text" name="name" class="regular-text" maxlength="120" placeholder="' . esc_attr__( 'e.g. Claude Desktop — laptop', 'crisp-wp-mcp-bridge' ) . '"></p>';
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Create token', 'crisp-wp-mcp-bridge' ) . '</button></p></form></div>';

		$tokens = CWMB_Lite_Tokens::all();
		echo '<div class="cwmb-card"><h2>' . esc_html__( 'Tokens', 'crisp-wp-mcp-bridge' ) . '</h2>';
		if ( empty( $tokens ) ) {
			echo '<p>' . esc_html__( 'No tokens yet.', 'crisp-wp-mcp-bridge' ) . '</p>';
		} else {
			echo '<table class="wp-list-table widefat fixed striped cwmb-table"><thead><tr><th>' . esc_html__( 'Name', 'crisp-wp-mcp-bridge' ) . '</th><th>' . esc_html__( 'Token', 'crisp-wp-mcp-bridge' ) . '</th><th>' . esc_html__( 'Created', 'crisp-wp-mcp-bridge' ) . '</th><th>' . esc_html__( 'Last used', 'crisp-wp-mcp-bridge' ) . '</th><th>' . esc_html__( 'Action', 'crisp-wp-mcp-bridge' ) . '</th></tr></thead><tbody>';
			foreach ( $tokens as $row ) {
				$tid     = (int) $row['id'];
				$revoked = ! empty( $row['revoked_at'] );
				echo '<tr><td><strong>' . esc_html( (string) $row['name'] ) . '</strong>' . ( $revoked ? ' <span class="cwmb-status cwmb-status-rejected">' . esc_html__( 'Revoked', 'crisp-wp-mcp-bridge' ) . '</span>' : '' ) . '</td>';
				echo '<td><code>' . esc_html( (string) $row['token_hint'] ) . '</code></td>';
				echo '<td>' . esc_html( get_date_from_gmt( (string) $row['created_at'], 'M j, Y' ) ) . '</td>';
				echo '<td>' . ( ! empty( $row['last_used_at'] ) ? esc_html( get_date_from_gmt( (string) $row['last_used_at'], 'M j, Y H:i' ) ) : '—' ) . '</td>';
				echo '<td>';
				$action = $revoked ? 'cwmb_lite_delete_token' : 'cwmb_lite_revoke_token';
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="cwmb-inline-form">';
				echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '"><input type="hidden" name="token_id" value="' . $tid . '">';
				echo wp_nonce_field( $action, '_wpnonce', true, false );
				echo '<button type="submit" class="button">' . ( $revoked ? esc_html__( 'Delete', 'crisp-wp-mcp-bridge' ) : esc_html__( 'Revoke', 'crisp-wp-mcp-bridge' ) ) . '</button></form>';
				echo '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div></div>';
	}

	/** Settings screen. */
	public static function render_settings_page(): void {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$settings = CWMB_Lite_Install::settings();
		$types    = get_post_types( array( 'public' => true ), 'objects' );

		echo '<div class="wrap cwmb-wrap">';
		self::header( __( 'Settings', 'crisp-wp-mcp-bridge' ) );
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="cwmb_lite_save_settings">';
		echo wp_nonce_field( 'cwmb_lite_save_settings', '_wpnonce', true, false );
		echo '<div class="cwmb-card"><table class="form-table" role="presentation"><tbody>';
		echo '<tr><th scope="row">' . esc_html__( 'Content types', 'crisp-wp-mcp-bridge' ) . '</th><td>';
		foreach ( $types as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}
			printf(
				'<label class="cwmb-check"><input type="checkbox" name="allowed_post_types[]" value="%1$s" %2$s> %3$s <code>%1$s</code></label> ',
				esc_attr( $type->name ),
				checked( in_array( $type->name, (array) $settings['allowed_post_types'], true ), true, false ),
				esc_html( (string) $type->labels->name )
			);
		}
		echo '</td></tr>';
		echo '<tr><th scope="row"><label for="cwmb-rate">' . esc_html__( 'Rate limit', 'crisp-wp-mcp-bridge' ) . '</label></th><td><input id="cwmb-rate" type="number" name="rate_limit_per_minute" min="5" max="600" value="' . esc_attr( (string) $settings['rate_limit_per_minute'] ) . '" class="small-text"> ' . esc_html__( 'requests per minute per token', 'crisp-wp-mcp-bridge' ) . '</td></tr>';
		echo '</tbody></table>';
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Save settings', 'crisp-wp-mcp-bridge' ) . '</button></p></div></form></div>';
	}

	/** Upgrade info screen (text only). */
	public static function render_upgrade_page(): void {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		echo '<div class="wrap cwmb-wrap">';
		self::header( __( 'Upgrade to Pro', 'crisp-wp-mcp-bridge' ) );
		echo '<div class="cwmb-card"><h2>' . esc_html__( 'What the Pro edition adds', 'crisp-wp-mcp-bridge' ) . '</h2><ul class="cwmb-notes">';
		$items = array(
			__( 'A staging queue: AI proposals never change the live site until you approve them.', 'crisp-wp-mcp-bridge' ),
			__( 'Before/after diff preview for every proposal (post title, content, excerpt, slug).', 'crisp-wp-mcp-bridge' ),
			__( 'Approve with one click — a snapshot of the live item is saved first — and Undo with one click.', 'crisp-wp-mcp-bridge' ),
			__( 'SEO meta proposals: SEO title, meta description, focus keyword, Open Graph, noindex.', 'crisp-wp-mcp-bridge' ),
			__( 'JSON-LD structured data proposals (Article, FAQPage, HowTo, Product and more) with type allow-listing.', 'crisp-wp-mcp-bridge' ),
			__( 'Redirect proposals: 301, 302, 307 and 410 with loop and reserved-path protection.', 'crisp-wp-mcp-bridge' ),
			__( 'A complete audit log of every AI read, proposal and human decision.', 'crisp-wp-mcp-bridge' ),
			__( 'Six more MCP tools for proposing edits, listing pending drafts and reading the audit log.', 'crisp-wp-mcp-bridge' ),
		);
		foreach ( $items as $item ) {
			echo '<li>' . esc_html( $item ) . '</li>';
		}
		echo '</ul>';
		echo '<p>' . esc_html__( 'Upgrade from the Crisp Studio store: ', 'crisp-wp-mcp-bridge' ) . '<a href="https://crisp-studio-hub.pages.dev/" target="_blank" rel="noopener">crisp-studio-hub.pages.dev</a></p></div></div>';
	}
}
