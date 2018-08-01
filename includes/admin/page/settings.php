<?php

namespace wpautoterms\admin\page;

use wpautoterms\Countries;
use wpautoterms\option\Choices_Option;
use wpautoterms\option\Text_Option;
use wpautoterms\Util;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Settings extends Settings_Base {
	const SHORTCODE_OPTION_TEMPLATE = 'shortcode-entry-option';
	const SHORTCODE_SELECT_TEMPLATE = 'shortcode-select-option';


	public function define_options() {
		parent::define_options();
		new Text_Option( 'site_name',
			__( 'Website name', WPAUTOTERMS_SLUG ),
			'',
			$this->id(), static::SECTION_ID,
			static::SHORTCODE_OPTION_TEMPLATE );
		new Text_Option( 'site_url',
			__( 'Website URL', WPAUTOTERMS_SLUG ),
			'',
			$this->id(), static::SECTION_ID,
			static::SHORTCODE_OPTION_TEMPLATE );
		new Text_Option( 'company_name',
			__( 'Company name', WPAUTOTERMS_SLUG ),
			'',
			$this->id(), static::SECTION_ID,
			static::SHORTCODE_OPTION_TEMPLATE );
		$country = new Choices_Option( 'country',
			__( 'Country', WPAUTOTERMS_SLUG ),
			'',
			$this->id(), static::SECTION_ID,
			static::SHORTCODE_SELECT_TEMPLATE, array(
				'data-type' => 'country-selector',
				'data-locale' => get_locale()
			) );
		$countries = array();
		$current_locale = get_locale();
		$loc = setlocale( LC_COLLATE, $current_locale . '.UTF-8' );
		foreach ( Countries::get() as $country_code ) {
			$countries[ $country_code ] = Countries::translate( $country_code, $current_locale );
		}
		uasort( $countries, 'strcoll' );
		setlocale( LC_COLLATE, $loc );
		$country->set_values( $countries );

		new Text_Option( 'state', __( 'State', WPAUTOTERMS_SLUG ), '', $this->id(), static::SECTION_ID,
			static::SHORTCODE_OPTION_TEMPLATE, array(
				'data-type' => 'state-selector',
			) );
	}

	public function defaults() {
		return array(
			'site_name' => get_option( 'blogname' ),
			'site_url' => get_option( 'siteurl' ),
			'company_name' => get_option( 'blogname' ),
			'country' => '',
		);
	}

	public function enqueue_scripts() {
		parent::enqueue_scripts();
		wp_enqueue_script( WPAUTOTERMS_SLUG . '_settings', WPAUTOTERMS_PLUGIN_URL . 'js/settings.js',
			array( 'underscore', 'wp-util' ), false, true );
		$locale = Countries::select_locale( Countries::LOCALE_PATH );
		if ( $locale !== false ) {
			$locale = $locale[0];
			$locale = WPAUTOTERMS_PLUGIN_URL . substr( $locale, strlen( WPAUTOTERMS_PLUGIN_DIR ) );
			wp_enqueue_script( WPAUTOTERMS_SLUG . '_countries_locale', $locale, false, false, true );
		}
		wp_enqueue_script( WPAUTOTERMS_SLUG . '_countries_js', WPAUTOTERMS_PLUGIN_URL . 'js/data/states.js',
			false, false, true );
	}
}
