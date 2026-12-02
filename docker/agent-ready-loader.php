<?php
/**
 * Plugin Name: Agent Ready loader
 * Description: Keeps the MCP Adapter, Enable Abilities for MCP and Agent Ready always on in this image, so a redeploy can't leave them off.
 *
 * The image ships them in wp-content/plugins; this must-use file loads them before regular plugins, in the order the
 * tests activate them (tests/run.sh). They show in Plugins as inactive (WordPress doesn't know they were loaded here);
 * activating them there is harmless, because each main file below is loaded once.
 *
 * Loaded this way, no activation hook runs. Nothing is lost: Enable Abilities creates its table and records its version
 * on plugins_loaded, its OAuth layer persists its own rewrite rules on init, and Agent Ready supplies the abilities a
 * fresh site starts with (includes/abilities.php).
 *
 * @package AgentReady
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'mcp-adapter/mcp-adapter.php', 'enable-abilities-for-mcp/enable-abilities-for-mcp.php', 'agent-ready/agent-ready.php' ) as $agent_ready_plugin ) {
	$agent_ready_file = WP_PLUGIN_DIR . '/' . $agent_ready_plugin;
	if ( is_readable( $agent_ready_file ) ) {
		require_once $agent_ready_file;
	}
}
unset( $agent_ready_plugin, $agent_ready_file );

/*
 * The OAuth addresses are rewrite rules, so they need pretty permalinks. WordPress turns those on at install only if a
 * loopback request to the new site works, which inside a container it often doesn't, though Apache here has mod_rewrite
 * and the entrypoint writes the .htaccess. So a site installed in this image that WordPress left on Plain gets
 * /%postname%/. Only at install: a structure the owner picks later, Plain included, stands.
 */
add_action(
	'wp_install',
	static function (): void {
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			global $wp_rewrite;
			$wp_rewrite->set_permalink_structure( '/%postname%/' );
			flush_rewrite_rules( false );
		}
	}
);
