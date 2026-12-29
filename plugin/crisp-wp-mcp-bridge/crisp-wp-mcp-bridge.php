<?php
/**
 * Plugin Name:       Crisp WP MCP Bridge (Free)
 * Plugin URI:        https://crisp-studio-hub.pages.dev/
 * Description:       Read-only edition: lets Claude Desktop, Cursor, Claude Code and Codex CLI inspect your WordPress posts and pages through a local MCP server and a scoped bearer token. The Pro edition adds a staging queue where AI edits wait for your Preview → Approve → One-click Undo.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Crisp Studio
 * Author URI:        https://crisp-studio-hub.pages.dev/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       crisp-wp-mcp-bridge
 *
 * @package CrispWPMCPBridge
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

define( 'CWMB_VERSION', '1.0.0' );
define( 'CWMB_EDITION', 'free' );
define( 'CWMB_FILE', __FILE__ );
define( 'CWMB_DIR', plugin_dir_path( __FILE__ ) );
define( 'CWMB_URL', plugin_dir_url( __FILE__ ) );
define( 'CWMB_API_NAMESPACE', 'crisp-mcp/v1' );

require_once CWMB_DIR . 'includes/class-cwmb-lite-install.php';
require_once CWMB_DIR . 'includes/class-cwmb-lite-tokens.php';
require_once CWMB_DIR . 'includes/class-cwmb-lite-rest.php';
require_once CWMB_DIR . 'includes/class-cwmb-lite-admin.php';

register_activation_hook( __FILE__, array( 'CWMB_Lite_Install', 'activate' ) );

/**
 * Boot the free edition.
 */
function cwmb_lite_boot(): void {
	load_plugin_textdomain( 'crisp-wp-mcp-bridge', false, dirname( plugin_basename( CWMB_FILE ) ) . '/languages' );
	CWMB_Lite_Install::maybe_upgrade();
	CWMB_Lite_Rest::init();
	CWMB_Lite_Admin::init();
}
add_action( 'plugins_loaded', 'cwmb_lite_boot' );
