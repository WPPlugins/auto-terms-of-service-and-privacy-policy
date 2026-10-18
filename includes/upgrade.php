<?php

namespace wpautoterms;

use wpautoterms\admin\Menu;
use wpautoterms\admin\Options;
use wpautoterms\admin\page\CookieConsent_Customization;
use wpautoterms\admin\page\CookieConsent_Init;
use wpautoterms\admin\page\Legacy_Settings;
use wpautoterms\admin\page\Settings_Base;
use wpautoterms\cpt\CPT;
use wpautoterms\frontend\cookie_consent\Cookie_Consent;

class Upgrade {
	// Set until the defaults are added, since admin_init may not run in the request that activates or updates the plugin
	const DEFAULTS_PENDING = 'defaults_pending';

	protected $_activate = false;
	protected $_update_legacy = false;

	public function __construct() {
		add_action( 'init', array( $this, 'run' ), 0 );
	}

	public function run() {
		if ( ! get_option( WPAUTOTERMS_OPTION_PREFIX . WPAUTOTERMS_OPTION_ACTIVATED ) ) {
			flush_rewrite_rules();
			update_option( WPAUTOTERMS_OPTION_PREFIX . WPAUTOTERMS_OPTION_ACTIVATED, true );
			CPT::register_roles();
			$activated = true;
			$this->_activate = true;
		} else {
			$activated = false;
		}
		$version = get_option( WPAUTOTERMS_OPTION_PREFIX . Menu::VERSION, false );
		if ( $version !== WPAUTOTERMS_VERSION ) {
			if ( $version === false ) {
				$this->_update_legacy = true;
			}
			$this->_add_slug_option();
			if ( ! $activated ) {
				CPT::register_roles();
			}
			if ( $version !== false && version_compare( $version, '3.0.6', '<' ) ) {
				$this->_upgrade_to_3_0_6();
			}
			if ( $version !== false && version_compare( $version, '3.0.8', '<' ) ) {
				$this->_upgrade_to_3_0_8();
			}
			update_option( WPAUTOTERMS_OPTION_PREFIX . Menu::VERSION, WPAUTOTERMS_VERSION );
		}
		if ( $this->_activate || $version !== WPAUTOTERMS_VERSION ) {
			update_option( WPAUTOTERMS_OPTION_PREFIX . static::DEFAULTS_PENDING, true );
		}
		if ( did_action( 'admin_init' ) ) {
			$this->run_translated();
		} else {
			add_action( 'admin_init', array( $this, 'run_translated' ) );
		}
	}

	public function run_translated() {
		// Adds only the missing options, so sites that never ran the activation (e.g. updated from 2.x) get the new defaults too
		if ( get_option( WPAUTOTERMS_OPTION_PREFIX . static::DEFAULTS_PENDING ) && is_array( Menu::$pages ) ) {
			/**
			 * @var $page \wpautoterms\admin\page\Base
			 */
			foreach ( Menu::$pages as $page ) {
				if ( $page instanceof Settings_Base || $page instanceof CookieConsent_Init) {
					$d = $page->defaults();
					if ( ! empty( $d ) ) {
						foreach ( $d as $k => $v ) {
							add_option( WPAUTOTERMS_OPTION_PREFIX . $k, $v );
						}
					}
				}
			}
			delete_option( WPAUTOTERMS_OPTION_PREFIX . static::DEFAULTS_PENDING );
		}
		if ( $this->_update_legacy ) {
			$this->_upgrade_from_tos_pp();
		}
	}

	protected function _upgrade_from_tos_pp() {
		$options = get_option( Menu::AUTO_TOS_OPTIONS, false );
		update_option( WPAUTOTERMS_OPTION_PREFIX . Menu::LEGACY_OPTIONS, $options !== false );
		if ( $options === false ) {
			return;
		}
		$transform = array_keys( Legacy_Settings::all_options() );
		foreach ( $transform as $k ) {
			if ( isset( $options[ $k ] ) ) {
				$v = $options[ $k ];
			} else {
				$v = '';
			}
			update_option( WPAUTOTERMS_OPTION_PREFIX . $k, $v );
		}
	}

	protected function _upgrade_to_3_0_6() {
		// The Update Notices "Font" field saved under a name the stylesheet never read.
		$old_font = get_option( WPAUTOTERMS_OPTION_PREFIX . 'update_notice_notice_font', false );
		if ( $old_font !== false ) {
			if ( $old_font !== '' && get_option( WPAUTOTERMS_OPTION_PREFIX . 'update_notice_font', '' ) === '' ) {
				update_option( WPAUTOTERMS_OPTION_PREFIX . 'update_notice_font', $old_font );
			}
			delete_option( WPAUTOTERMS_OPTION_PREFIX . 'update_notice_notice_font' );
		}

		// Replace the unchanged 3.0.5 default Callbacks, which threw on sites without gtag().
		$callbacks = get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_callbacks', false );
		if ( $callbacks !== CookieConsent_Customization::LEGACY_CALLBACKS ) {
			return;
		}
		update_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_callbacks', CookieConsent_Customization::DEFAULT_CALLBACKS );
		$legacy = CookieConsent_Customization::LEGACY_CALLBACKS;
		foreach ( $this->_configuration_parameters_names() as $name ) {
			$parameters = Cookie_Consent::decode_parameters( get_option( $name ) );
			if ( isset( $parameters['callbacks'] ) &&
			     in_array( $parameters['callbacks'], array( $legacy, CookieConsent_Init::compact_callbacks( $legacy ) ), true ) ) {
				$parameters['callbacks'] = CookieConsent_Customization::DEFAULT_CALLBACKS;
				$encoded = CookieConsent_Init::encode_parameters( $parameters );
				if ( $encoded !== false ) {
					update_option( $name, $encoded );
				}
			}
		}
	}

	protected function _upgrade_to_3_0_8() {
		// The caching plugins detection was inverted and flagged sites without caching plugins: detect again.
		// The compatibility mode setting itself is left as the user chose it.
		Options::set_option( Options::CACHE_PLUGINS_DETECTED, false );
		Options::set_option( Options::CACHE_PLUGINS_DETECTION, true );
		Options::set_option( Options::OB_TOTAL, 0 );
		Options::set_option( Options::OB_NOT_INTERCEPTED, 0 );

		// Leftovers of the license key and its status from versions before 3.0
		delete_option( WPAUTOTERMS_OPTION_PREFIX . 'license' );
		delete_option( WPAUTOTERMS_OPTION_PREFIX . 'license_info' );

		// The Configuration Parameters kept the Callbacks with quotes replaced and line breaks removed, which broke comments and strings.
		$callbacks = get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_callbacks', false );
		if ( ! is_string( $callbacks ) ) {
			return;
		}
		$compact = CookieConsent_Init::compact_callbacks( $callbacks );
		if ( $compact === $callbacks ) {
			return;
		}
		foreach ( $this->_configuration_parameters_names() as $name ) {
			$parameters = Cookie_Consent::decode_parameters( get_option( $name ) );
			if ( isset( $parameters['callbacks'] ) && $parameters['callbacks'] === $compact ) {
				$parameters['callbacks'] = $callbacks;
				$encoded = CookieConsent_Init::encode_parameters( $parameters );
				if ( $encoded !== false ) {
					update_option( $name, $encoded );
				}
			}
		}
	}

	protected function _configuration_parameters_names() {
		global $wpdb;

		return $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM $wpdb->options WHERE option_name LIKE %s",
			$wpdb->esc_like( WPAUTOTERMS_OPTION_PREFIX . 'cc_configuration_parameters_' ) . '%' ) );
	}

	protected function _add_slug_option() {
		$slug = Options::get_option( Options::LEGAL_PAGES_SLUG, true );
		if ( empty( $slug ) ) {
			Options::set_option( Options::LEGAL_PAGES_SLUG, Options::default_value( Options::LEGAL_PAGES_SLUG ) );
		}
	}
}
