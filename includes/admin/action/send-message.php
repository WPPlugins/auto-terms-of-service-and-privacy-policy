<?php

namespace wpautoterms\admin\action;


/**
 * Site information for the Help page. The Help page asks users to email the report, so no message is sent
 * or stored by the plugin and no AJAX / admin-post endpoint is registered.
 */
class Send_Message {
	const SITE_INFO_NONE = 0;
	const SITE_INFO_SHORT = 1;
	const SITE_INFO_EXTENDED = 2;

	const DEFAULT_SITE_INFO = 2;

	public function site_info() {
		global $wp_version;
		global $wp_db_version;
		$ext = array_map( function ( $x ) {
			return $x . ': ' . phpversion( $x );
		}, get_loaded_extensions() );
		$plugins = get_plugins();
		$plugins = array_map( function ( $k, $x ) {
			if ( ! is_plugin_active( $k ) ) {
				return false;
			}

			return $x['Name'] . ': ' . $x['Version'] . ' (' . $x['PluginURI'] . ') ';
		}, array_keys( $plugins ), array_values( $plugins ) );

		$prefix = 'Plugin version: ' . WPAUTOTERMS_VERSION . "\nPHP version: " . phpversion();

		return array(
			static::SITE_INFO_NONE => '',
			static::SITE_INFO_SHORT => $prefix . "\nWP version: " . $wp_version . "\nWPDB version: " . $wp_db_version,
			static::SITE_INFO_EXTENDED => $prefix . "\nPHP extensions:\n" . join( "\n", $ext ) .
			                              "\nWP version: " . $wp_version . "\nWPDB version: " . $wp_db_version .
			                              "\nWP plugins:\n" . join( "\n", array_filter( $plugins ) ),
		);
	}
}
