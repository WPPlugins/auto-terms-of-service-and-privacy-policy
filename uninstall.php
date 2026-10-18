<?php

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	die;
}

require_once __DIR__ . DIRECTORY_SEPARATOR . 'defines.php';
require_once join( DIRECTORY_SEPARATOR, array( __DIR__, 'includes', 'cpt', 'cpt.php' ) );

/**
 * Removes the plugin data of the current site. Legal pages are the site owner's content and are kept,
 * unless wp-config.php defines WPAUTOTERMS_UNINSTALL_DELETE_PAGES as true.
 */
function wpautoterms_uninstall_site() {
	global $wpdb;

	wpautoterms\cpt\CPT::unregister_roles();

	$like = array(
		$wpdb->esc_like( WPAUTOTERMS_OPTION_PREFIX ) . '%',
		$wpdb->esc_like( '_transient_' . WPAUTOTERMS_OPTION_PREFIX ) . '%',
		$wpdb->esc_like( '_transient_timeout_' . WPAUTOTERMS_OPTION_PREFIX ) . '%',
	);
	// NOTE: delete_option() also clears the object cache, a persistent cache would otherwise keep the deleted options.
	foreach ( $like as $pattern ) {
		$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM $wpdb->options WHERE option_name LIKE %s", $pattern ) );
		foreach ( $names as $name ) {
			delete_option( $name );
		}
	}
	// NOTE: with a persistent object cache, transients are not in the options table, the query above misses them.
	// Names from Notices (Wpautoterms::init()) and Slug_Helper::_transient_name().
	foreach ( array( 'notices', 'notices_persistent', 'slug_helper' ) as $transient ) {
		delete_transient( WPAUTOTERMS_OPTION_PREFIX . $transient );
	}
	// Settings of the 1.x plugin, kept for the legacy shortcodes.
	delete_option( 'atospp_plugin_options' );

	// Legal Pages widget instances and their sidebar placements.
	$widget_id_base = WPAUTOTERMS_SLUG . '_widget';
	delete_option( 'widget_' . $widget_id_base );
	$sidebars = get_option( 'sidebars_widgets' );
	if ( is_array( $sidebars ) ) {
		$changed = false;
		foreach ( $sidebars as $sidebar_id => $widgets ) {
			if ( ! is_array( $widgets ) ) {
				continue;
			}
			$kept = array_values( array_filter( $widgets, function ( $widget ) use ( $widget_id_base ) {
				return ! preg_match( '/^' . preg_quote( $widget_id_base, '/' ) . '-\d+$/', $widget );
			} ) );
			if ( count( $kept ) !== count( $widgets ) ) {
				$sidebars[ $sidebar_id ] = $kept;
				$changed = true;
			}
		}
		if ( $changed ) {
			update_option( 'sidebars_widgets', $sidebars );
		}
	}

	if ( defined( 'WPAUTOTERMS_UNINSTALL_DELETE_PAGES' ) && WPAUTOTERMS_UNINSTALL_DELETE_PAGES ) {
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_type = %s",
			wpautoterms\cpt\CPT::type() ) );
		foreach ( $ids as $id ) {
			// NOTE: wp_delete_post() removes only the terms of the taxonomies registered for the post type, and the
			// post type is not registered during uninstall: the category links (and term counts) would be kept.
			wp_delete_object_term_relationships( $id, get_taxonomies() );
			// Deletes the revisions and meta of the page too.
			wp_delete_post( $id, true );
		}
	}

	// NOTE: not flush_rewrite_rules(): switch_to_blog() keeps the rewrite rules of the current site, the rules
	// are generated again for each site on its next request.
	delete_option( 'rewrite_rules' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
		switch_to_blog( $site_id );
		wpautoterms_uninstall_site();
		restore_current_blog();
	}
} else {
	wpautoterms_uninstall_site();
}
