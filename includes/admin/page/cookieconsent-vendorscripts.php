<?php

namespace wpautoterms\admin\page;

use wpautoterms\admin\Options;
use wpautoterms\frontend\cookie_consent\Cookie_Consent_Main;
use wpautoterms\option;
use function wpautoterms\print_template;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CookieConsent_VendorScripts extends CookieConsent_Init {
	const PAGE_ID = 'cc_vendor_scripts';
	const SECTION_ID = 'section';

	protected $_options;
	protected $_section_title = '';

	public function defaults() {
		return [
			'cc_vendor_scripts_b64' => null,

		];
	}

	protected function _render_args() {
		$current_tab = self::PAGE_ID ? self::PAGE_ID : '';
		$tabs_html = '';
		try {
			$tabs_html = print_template('pages/_shared/cookie-consent-tabs', [
				'tabs' => $this->_tabs ? $this->_tabs : [], 
				'current_tab' => $current_tab
			], true);
		} catch ( \Exception $e ) {
			$tabs_html = '';
		}
		
		return array_merge(parent::_render_args(), [
			'current_tab' => $current_tab,
			'tabs_html' => $tabs_html ? $tabs_html : ''
		]);
	}



	public function define_options()
	{
		parent::define_options();
		$a = new option\Hidden_Option( 'cc_vendor_scripts_b64', '', '', $this->id(), static::SECTION_ID );
		add_filter( 'sanitize_option_' . $a->name(), array( $this, 'keep_filtered_scripts' ), 11, 2 );
	}

	protected static function _script_codes( $vendor_scripts_b64 ) {
		$vendor_scripts = is_string( $vendor_scripts_b64 ) ? json_decode( base64_decode( $vendor_scripts_b64 ), true ) : null;
		$codes = [];
		if ( is_array( $vendor_scripts ) ) {
			foreach ( $vendor_scripts as $vendor_script ) {
				$codes[] = isset( $vendor_script['script_code'] ) ? $vendor_script['script_code'] : '';
			}
		}

		return $codes;
	}

	/**
	 * Without unfiltered HTML the user may reorder, retype or delete the stored scripts, but not add or change code.
	 */
	public function keep_filtered_scripts( $value, $option ) {
		if ( ! static::_is_user_save() || current_user_can( 'unfiltered_html' ) ) {
			return $value;
		}
		$old_value = get_option( $option, '' );
		$old_codes = static::_script_codes( $old_value );
		foreach ( static::_script_codes( $value ) as $code ) {
			if ( ! in_array( $code, $old_codes, true ) ) {
				static::add_unfiltered_html_error( $option );

				return $old_value;
			}
		}

		return $value;
	}

	public function enqueue_scripts() {
		parent::enqueue_scripts();

		wp_enqueue_script( WPAUTOTERMS_SLUG . 'cc_vendor_scripts', WPAUTOTERMS_PLUGIN_URL . 'js/cookie-consent-vendor-scripts.js',
			array( WPAUTOTERMS_JS_BASE ), WPAUTOTERMS_VERSION, true );
		// The code of stored scripts that are not added to the website at all, flagged in the list
		$dropped = [];
		foreach ( static::_script_codes( get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_vendor_scripts_b64' ) ) as $code ) {
			if ( Cookie_Consent_Main::vendor_script_is_dropped( [ 'script_code' => $code ] ) ) {
				$dropped[] = $code;
			}
		}
		wp_add_inline_script( WPAUTOTERMS_SLUG . 'cc_vendor_scripts',
			'var wpautotermsDroppedVendorScripts = ' . wp_json_encode( $dropped, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}
}
