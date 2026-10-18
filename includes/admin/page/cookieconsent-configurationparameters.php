<?php

namespace wpautoterms\admin\page;

use wpautoterms\admin\Options;
use wpautoterms\frontend\cookie_consent\Cookie_Consent;
use wpautoterms\option;
use function wpautoterms\print_template;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CookieConsent_ConfigurationParameters extends CookieConsent_Init {
	const PAGE_ID = 'cc_configuration_parameters';
	const SECTION_ID = 'section';

	protected $_options;
	protected $_section_title = '';

	public function defaults() {
		$selected_version = Cookie_Consent::get_selected_cc_version(true);
		return [
			'cc_configuration_parameters_' . $selected_version => $this->_computed_parameters()
		];
	}

	protected function _render_args() {
		$current_tab = self::PAGE_ID ? self::PAGE_ID : '';
		$tabs_html = '';
		try {
			$tabs_html = print_template( 'pages/_shared/cookie-consent-tabs', [ 
				'tabs'        => $this->_tabs ? $this->_tabs : [],
				'current_tab' => $current_tab
			], true );
		} catch ( \Exception $e ) {
			$tabs_html = '';
		}
		
		return array_merge( parent::_render_args(), [
			'current_tab' => $current_tab,
			'tabs_html'   => $tabs_html ? $tabs_html : '',
		] );
	}


	public function define_options() {
		parent::define_options();
		$selected_version = Cookie_Consent::get_selected_cc_version(true);
		$a = new option\Textarea_Option( 'cc_configuration_parameters_' . $selected_version, __( 'Configuration Parameters', WPAUTOTERMS_SLUG ),
			'Please visit <a href="https://www.termsfeed.com/documentation/?utm_source=TermsFeedAutoTerms3_0&utm_medium=CCConfigParams&utm_campaign=TermsFeedAutoTermsPlugin" target="_blank">TermsFeed Documentation pages</a> for more information on available options.', $this->id(), static::SECTION_ID );

		// Sync the Customization options while options.php saves the parameters; that request is already nonce-checked by WordPress
		$option_name = WPAUTOTERMS_OPTION_PREFIX . 'cc_configuration_parameters_' . $selected_version;
		add_filter( 'sanitize_option_' . $option_name, array( $this, 'sanitize_parameters' ), 11, 2 );
		add_action( 'add_option_' . $option_name, array( $this, 'on_parameters_added' ) );
		add_action( 'update_option_' . $option_name, array( $this, 'on_parameters_updated' ) );
	}

	/**
	 * Keeps the stored parameters when the new ones are not a JSON object. When the user cannot post unfiltered HTML,
	 * keeps the stored callbacks and removes the HTML from the changed text values.
	 */
	public function sanitize_parameters( $value, $option ) {
		if ( static::$_internal_write || ! is_string( $value ) || trim( $value ) === '' ) {
			// Empty parameters are generated again from the Customization options
			return $value;
		}
		$old_value = get_option( $option, '' );
		$parameters = Cookie_Consent::decode_parameters( $value );
		if ( $parameters === null ) {
			static::add_error( $option, 'invalid_json',
				__( 'Configuration Parameters must be a valid JSON object, for example {"website_name": "My website"}. Your changes were not saved.', WPAUTOTERMS_SLUG ) );

			return $old_value;
		}
		if ( ! static::_is_user_save() ) {
			return $value;
		}
		if ( current_user_can( 'unfiltered_html' ) ) {
			if ( isset( $parameters['callbacks'] ) ) {
				static::check_callbacks( $parameters['callbacks'], $option );
			}

			return $value;
		}
		$old_parameters = Cookie_Consent::decode_parameters( $old_value );
		$old_callbacks = isset( $old_parameters['callbacks'] ) ? $old_parameters['callbacks'] : null;
		$callbacks = isset( $parameters['callbacks'] ) ? $parameters['callbacks'] : null;
		$filtered = $parameters;
		if ( $callbacks === $old_callbacks ) {
			if ( $callbacks !== null ) {
				static::check_callbacks( $callbacks, $option );
			}
		} else {
			if ( $old_callbacks === null ) {
				unset( $filtered['callbacks'] );
			} else {
				$filtered['callbacks'] = $old_callbacks;
			}
			static::add_unfiltered_html_error( $option );
		}
		// NOTE: the callbacks are the stored ones now, so they are kept as they are.
		$stripped = static::strip_html_values( $filtered, $old_parameters );
		if ( wp_json_encode( $stripped ) !== wp_json_encode( $filtered ) ) {
			static::add_html_removed_error( $option );
		}
		if ( wp_json_encode( $stripped ) === wp_json_encode( $parameters ) ) {
			// Keeps the user's formatting
			return $value;
		}
		$encoded = static::encode_parameters( $stripped );

		return $encoded === false ? $old_value : $encoded;
	}

	public function on_parameters_added() {
		$this->_on_parameters_saved( null );
	}

	public function on_parameters_updated( $old_value ) {
		$this->_on_parameters_saved( Cookie_Consent::decode_parameters( $old_value ) );
	}

	/**
	 * @param array|null $old_parameters the parameters before the save, null when there were none
	 */
	protected function _on_parameters_saved( $old_parameters ) {
		static $syncing = false;
		// Only react to this page's form; update_customization_fields() writes the same option again
		if ( $syncing || static::$_internal_write || ! $this->_is_saving_page() ) {
			return;
		}
		$syncing = true;
		$this->update_customization_fields( $old_parameters );
		$syncing = false;
	}

	public function enqueue_scripts() {
		parent::enqueue_scripts();

		wp_enqueue_script( WPAUTOTERMS_SLUG . 'cc_configuration_parameters', WPAUTOTERMS_PLUGIN_URL . 'js/cookie-consent-configuration-parameters.js',
			array( WPAUTOTERMS_JS_BASE ), WPAUTOTERMS_VERSION, true );
	}

	public function render() {
		\wpautoterms\print_template( 'pages/' . self::PAGE_ID, $this->_render_args() );
	}
}
