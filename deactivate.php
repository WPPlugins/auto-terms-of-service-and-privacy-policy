<?php

namespace wpautoterms;

/**
 * @param bool $network_wide true when the plugin is deactivated for the whole network: core runs this hook once,
 *                           on the main site, so every site is reset here.
 */
function deactivate( $network_wide = false ) {
	if ( is_multisite() && $network_wide ) {
		foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
			switch_to_blog( $site_id );
			deactivate_site();
			restore_current_blog();
		}

		return;
	}
	deactivate_site();
}

function deactivate_site() {
	update_option( WPAUTOTERMS_OPTION_PREFIX . WPAUTOTERMS_OPTION_ACTIVATED, false );
	// NOTE: not flush_rewrite_rules(): the legal pages post type is still registered in this request, its rules would be kept.
	// The rules are generated again on the next request, without the plugin.
	delete_option( 'rewrite_rules' );
}
