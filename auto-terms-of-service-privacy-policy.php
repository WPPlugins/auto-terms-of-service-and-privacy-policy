<?php
/*
Plugin Name: TermsFeed AutoTerms
Plugin URI: https://www.termsfeed.com
Description: Privacy Policy Generator, Cookie Consent, GDPR, CCPA, Terms & Conditions, Disclaimer, Cookies Policy, EULA
Author: TermsFeed
Author URI: https://www.termsfeed.com
Version: 3.0.8
Requires at least: 5.0
Requires PHP: 7.0
License: GPLv2 or later
Text Domain: auto-terms-of-service-and-privacy-policy
Domain Path: /languages
*/

/*

DISCLAIMER: TermsFeed AutoTerms is provided with the purpose of helping you with compliance. While we do our best to provide you useful information to use as a starting point, nothing can substitute professional legal advice in drafting your legal agreements and/or assisting you with compliance. We cannot guarantee any conformity with the law, which only a lawyer can do. We are not attorneys. We are not liable for any content, code, or other errors or omissions or inaccuracies. This plugin provides no warranties or guarantees. Nothing in this plugin, therefore, shall be considered legal advice and no attorney-client relationship is established. Please note that in some cases, depending on your legislation, further actions may be required to make your WordPress website compliant with the law.

*/

/*

This program is free software; you can redistribute it and/or
modify it under the terms of the GNU General Public License
as published by the Free Software Foundation; either version 2
of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, write to the Free Software
Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301, USA.

*/

namespace wpautoterms;

use wpautoterms\admin\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	return;
}

require_once __DIR__ . DIRECTORY_SEPARATOR . 'defines.php';

function get_version( $file_name ) {
	// get_file_data() reads the header with plain PHP; WP_Filesystem() fails on hosts without the direct method.
	$data = get_file_data( $file_name, array( 'version' => 'Version' ) );

	return $data['version'];
}

define( 'WPAUTOTERMS_VERSION', get_version( __FILE__ ) );

// Load core files that don't use translations
require_once WPAUTOTERMS_PLUGIN_DIR . 'deactivate.php';
require_once WPAUTOTERMS_PLUGIN_DIR . 'includes' . DIRECTORY_SEPARATOR . 'autoload.php';

// Initialize the plugin
Wpautoterms::init();

if (is_admin()) {
    Admin::init();
} else {
    Frontend::init();
}

// Load translations at init
add_action('init', function() {
    load_plugin_textdomain('wpautoterms', false, dirname(plugin_basename(__FILE__)) . '/languages/');
    // NOTE: the strings use the "wpautoterms" domain, WordPress.org language packs are installed under the plugin
    // slug (the Text Domain header): they are loaded into the "wpautoterms" domain too.
    $locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
    load_textdomain( 'wpautoterms', WP_LANG_DIR . '/plugins/auto-terms-of-service-and-privacy-policy-' . $locale . '.mo' );
}, -999999);

// Targeted PHP 8 compatibility - only for our plugin pages
add_action('admin_init', function() {
    if (isset($_GET['page']) && is_string($_GET['page'])) {
        $page = sanitize_text_field($_GET['page']);
        if (!empty($page) && strpos($page, 'wpautoterms_') === 0) {
            // Only protect our plugin's admin pages
            global $title;
            if ($title === null) {
                $title = '';
            }
        }
    }
}, 1);

register_deactivation_hook( __FILE__, '\wpautoterms\deactivate' );

function template_exists($__template) {
	$__path = WPAUTOTERMS_PLUGIN_DIR . 'templates/' . $__template . '.php';
	if(file_exists($__path)) {
		return true;
	}
	return false;
}

function print_template( $__template, $args = array(), $__to_buffer = false ) {
	if ( ! $__template ) {
		return false;
	}
	if ( ! is_string( $__template ) || false !== strpos( $__template, '..' ) ) {
		return false;
	}
	$__path = WPAUTOTERMS_PLUGIN_DIR . 'templates/' . $__template . '.php';

	// Convert null scalar values to empty strings to prevent PHP 8 deprecation warnings
	$args = array_map( function( $value ) {
		// Only convert null values to empty strings, preserve other types
		return $value === null ? '' : $value;
	}, (array) $args );

	// NOTE: template variables must not override the internals of this function.
	foreach ( array_keys( $args ) as $__key ) {
		if ( ! is_string( $__key ) || strncmp( $__key, '__', 2 ) === 0 || in_array( $__key, array( 'args', 'this', 'GLOBALS' ), true ) ) {
			unset( $args[ $__key ] );
		}
	}
	unset( $__key );
	extract( $args, EXTR_SKIP );
	if ( $__to_buffer ) {
		ob_start();
	}
	include $__path;
	if ( $__to_buffer ) {
		$ret = ob_get_contents();
		ob_end_clean();
		return $ret ? $ret : '';
	}
	return true;
}

// Additional safety wrapper for WordPress translation functions
function safe_translate($text, $domain = 'default') {
	if ($text === null || $text === false) {
		return '';
	}
	return __($text, $domain);
}

// Wrapper functions to prevent null values from reaching WordPress core functions
function safe_settings_fields($option_group) {
	if (empty($option_group) || $option_group === null) {
		return;
	}
	settings_fields($option_group);
}

function safe_do_settings_sections($page) {
	if (empty($page) || $page === null) {
		return;
	}
	do_settings_sections($page);
}

function safe_esc_attr($text) {
	if ($text === null) {
		return '';
	}
	return esc_attr($text);
}

function safe_esc_html($text) {
	if ($text === null) {
		return '';
	}
	return esc_html($text);
}
