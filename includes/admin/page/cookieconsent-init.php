<?php

namespace wpautoterms\admin\page;

use wpautoterms\admin\Menu;
use wpautoterms\frontend\cookie_consent\Cookie_Consent;
use function wpautoterms\print_template;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class CookieConsent_Init extends Base {
	const SECTION_ID = 'section';

	protected $_options;
	protected $_section_title = '';
	protected $_tabs = [
		'cc_customization'            => [ 'name' => 'Customization' ],
		'cc_vendor_scripts'           => [ 'name' => 'Vendor Scripts' ],
		'cc_configuration_parameters' => [ 'name' => 'Configuration Parameters' ],
	];
	protected $_fields_accepted_values = [
		'cc_notice_banner_type'                   => [ 'simple', 'headline', 'interstitial', 'standalone' ],
		'cc_consent_type'                         => [ 'express', 'implied' ],
		'cc_color_palette'                        => [ 'light', 'dark' ],
		'cc_language'                             => [
			'en',
			'en_gb',
			'de',
			'fr',
			'es',
			'ca_es',
			'it',
			'sv',
			'no',
			'nl',
			'pt',
			'fi',
			'hu',
			'cs',
			'hr',
			'da',
			'sk',
			'sl',
			'pl',
			'el',
			'he',
			'uk',
			'mk',
			'ro',
			'sr',
			'lt',
			'lv',
			'ru',
			'bg',
			'cy',
			'et',
			'ja',
			'ar',
			'tr',
			'zh_tw',
			'oc'
		]
	];
	// Set while the plugin writes the Configuration Parameters itself, so only the user's value is checked
	protected static $_internal_write = false;
	protected $_boolean_fields = [
		'cc_notice_banner_reject_button_hide',
		'cc_preferences_center_close_button_hide',
		'cc_page_refresh_confirmation_buttons',
	];

	abstract public function defaults();

	protected function _render_args() {
		$footer = '';
		try {
			$footer = print_template( 'pages/_shared/cookie-consent-footer', [], true );
		} catch ( \Exception $e ) {
			$footer = '';
		}
		
		return array_merge( parent::_render_args(), [
			'page'   => $this,
			'tabs'   => $this->_tabs ? $this->_tabs : [],
			'footer' => $footer ? $footer : ''
		] );
	}

	public function register_menu() {
		$page_title = $this->title();
		$menu_title = '';
		$page_id = $this->id();
		
		// Ensure all parameters are valid strings
		$page_title = is_string($page_title) && !empty($page_title) ? $page_title : 'Cookie Consent';
		$page_id = is_string($page_id) && !empty($page_id) ? $page_id : '';
		
		if (empty($page_id)) {
			return;
		}
		
		$hook = add_submenu_page( '',
			$page_title,
			$menu_title,
			Menu::settings_capability(),
			$page_id,
			array( $this, 'render' )
		);
		Menu::redirect_hidden_screen( $hook, $page_id );
	}

	public function define_options() {
		// NOTE: PHP<5.5 compliance
		$value = static::SECTION_ID;
		if ( empty( $value ) ) {
			return;
		}
		add_settings_section( static::SECTION_ID,
			$this->_section_title,
			false,
			$this->id() );
	}

	public function enqueue_scripts() {
		parent::enqueue_scripts();

		wp_enqueue_script( WPAUTOTERMS_SLUG . 'cc_admin', WPAUTOTERMS_PLUGIN_URL . 'js/cookie-consent-admin.js',
			array( WPAUTOTERMS_JS_BASE ), WPAUTOTERMS_VERSION, true );
	}


	/**
	 * Returns true when the request is this page's form being saved through options.php.
	 */
	protected function _is_saving_page() {
		return isset( $_POST['option_page'] ) && sanitize_text_field( wp_unslash( $_POST['option_page'] ) ) === $this->id();
	}

	/**
	 * Returns true when a user saves a form through options.php: this page, or WordPress's "All Settings" screen
	 * (option_page=options), which saves the plugin's options as well.
	 */
	protected static function _is_user_save() {
		return isset( $_POST['option_page'] );
	}

	/**
	 * Keeps the stored value of an option holding JavaScript or CSS when the user saving this page cannot post unfiltered HTML.
	 */
	protected function _require_unfiltered_html( $name ) {
		add_filter( 'sanitize_option_' . WPAUTOTERMS_OPTION_PREFIX . $name, array( $this, 'keep_filtered_value' ), 11, 2 );
	}

	public function keep_filtered_value( $value, $option ) {
		if ( ! static::_is_user_save() || current_user_can( 'unfiltered_html' ) ) {
			return $value;
		}
		$old_value = get_option( $option, '' );
		// Browsers submit textarea line breaks as "\r\n"
		if ( static::normalize_line_breaks( $value ) === static::normalize_line_breaks( $old_value ) ) {
			return $old_value;
		}
		static::add_unfiltered_html_error( $option );

		return $old_value;
	}

	public static function normalize_line_breaks( $value ) {
		return str_replace( array( "\r\n", "\r" ), "\n", is_scalar( $value ) ? (string) $value : '' );
	}

	/**
	 * Adds an error when the Callbacks are not an object literal, since they are then left out of the website.
	 *
	 * @return bool false when the error was added
	 */
	public static function check_callbacks( $callbacks, $setting ) {
		if ( Cookie_Consent::normalize_callbacks( $callbacks ) !== null ) {
			return true;
		}
		static::add_error( $setting, 'invalid_callbacks',
			__( 'Callbacks must be a JavaScript object enclosed in { and }, for example: { \'notice_banner_loaded\': () => {} }. They are not used on your website until they are corrected.', WPAUTOTERMS_SLUG ) );

		return false;
	}

	/**
	 * Adds a settings error once: add_option() sanitizes the value a second time.
	 */
	public static function add_error( $setting, $code, $message ) {
		foreach ( get_settings_errors( $setting ) as $error ) {
			if ( $error['code'] === $code ) {
				return;
			}
		}
		add_settings_error( $setting, $code, $message );
	}

	public static function add_unfiltered_html_error( $option ) {
		static::add_error( $option, 'unfiltered_html',
			__( 'Your account is not allowed to add JavaScript or CSS code (the "unfiltered_html" capability is required), so the previous code was kept.', WPAUTOTERMS_SLUG ) );
	}

	public static function add_html_removed_error( $option ) {
		static::add_error( $option, 'html_removed',
			__( 'Your account is not allowed to add HTML (the "unfiltered_html" capability is required), so it was removed from the changed text.', WPAUTOTERMS_SLUG ) );
	}

	/**
	 * Removes the HTML from a text option shown by the Cookie Consent library when the user cannot post unfiltered HTML.
	 */
	protected function _strip_html( $name ) {
		add_filter( 'sanitize_option_' . WPAUTOTERMS_OPTION_PREFIX . $name, array( $this, 'strip_html_value' ), 11, 2 );
	}

	public function strip_html_value( $value, $option ) {
		if ( current_user_can( 'unfiltered_html' ) ) {
			return $value;
		}
		$stripped = static::strip_html_values( $value, get_option( $option, null ) );
		if ( $stripped !== $value ) {
			static::add_html_removed_error( $option );
		}

		return $stripped;
	}

	/**
	 * Removes the HTML from the text values that differ from the stored ones, the Cookie Consent library may insert
	 * them into the page. Values under a "*_url" key must be http(s) URLs.
	 *
	 * @param mixed $value a scalar, or an array / object of the decoded Configuration Parameters
	 * @param mixed $old_value the stored value, kept when unchanged
	 * @param string $key
	 *
	 * @return mixed
	 */
	public static function strip_html_values( $value, $old_value = null, $key = '' ) {
		if ( wp_json_encode( $value ) === wp_json_encode( $old_value ) ) {
			return $value;
		}
		if ( is_string( $value ) ) {
			if ( is_string( $key ) && substr( $key, - 4 ) === '_url' ) {
				return esc_url_raw( $value, array( 'http', 'https' ) );
			}

			return static::strip_markup( $value );
		}
		if ( is_array( $value ) || is_object( $value ) ) {
			$is_object = is_object( $value );
			$items = $is_object ? get_object_vars( $value ) : $value;
			if ( is_object( $old_value ) ) {
				$old_items = get_object_vars( $old_value );
			} else {
				$old_items = is_array( $old_value ) ? $old_value : array();
			}
			foreach ( $items as $k => $v ) {
				$items[ $k ] = static::strip_html_values( $v, array_key_exists( $k, $old_items ) ? $old_items[ $k ] : null, $k );
			}

			return $is_object ? (object) $items : $items;
		}

		return $value;
	}

	/**
	 * Removes the HTML markup from a text. Only a "<" followed by a letter, "/", "!" or "?" starts markup,
	 * so a text such as "I <3 cookies" or "a < b" is kept.
	 */
	public static function strip_markup( $value ) {
		do {
			$prev = $value;
			$value = preg_replace( '#<(script|style)\b[^>]*>.*?</\1\s*>#is', '', $value );
			$value = preg_replace( '#<[a-z/!?][^>]*>?#i', '', $value );
		} while ( is_string( $value ) && $value !== $prev );

		return is_string( $value ) ? trim( $value ) : '';
	}

	public static function parameters_option_name() {
		return WPAUTOTERMS_OPTION_PREFIX . 'cc_configuration_parameters_' . Cookie_Consent::get_selected_cc_version( true );
	}

	/**
	 * @return string|false false when the parameters cannot be encoded
	 */
	public static function encode_parameters( $parameters ) {
		// NOTE: JSON_UNESCAPED_UNICODE keeps the user's text readable in the textarea (e.g. "Café", not "Caf\u00e9")
		$flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
		// wp_json_encode() converts text that is not UTF-8 (e.g. a site title on an ISO-8859-1 blog), json_encode() fails on it
		$json = wp_json_encode( (object) $parameters, $flags );
		if ( ! is_string( $json ) && defined( 'JSON_INVALID_UTF8_SUBSTITUTE' ) ) {
			$json = json_encode( (object) $parameters, $flags | JSON_INVALID_UTF8_SUBSTITUTE );
		}

		return is_string( $json ) ? $json : false;
	}

	/**
	 * The form in which versions before 3.0.8 stored the Callbacks in the Configuration Parameters.
	 */
	public static function compact_callbacks( $callbacks ) {
		return str_replace( array( "\r", "\n", "\t" ), '', str_replace( '"', "'", $callbacks ) );
	}

	/**
	 * @return bool|null null when the value is not a boolean
	 */
	public static function to_bool( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( ! is_scalar( $value ) ) {
			return null;
		}

		return filter_var( $value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
	}

	protected static function _consent_levels( $consent_type ) {
		if ( $consent_type === 'implied' ) {
			return [ "strictly-necessary", "functionality", "tracking", "targeting" ];
		}

		return [ "strictly-necessary" ];
	}

	protected function _computed_parameters() {
		$callbacks = get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_callbacks' );
		if ( ! is_string( $callbacks ) ) {
			$callbacks = '';
		}
		$consent_type = get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_consent_type' );

		return static::encode_parameters(
			[
				"website_name"                         => get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_website_name' ),
				"notice_banner_type"                   => get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_notice_banner_type' ),
				"consent_type"                         => $consent_type,
				"palette"                              => get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_color_palette' ),
				"language"                             => get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_language' ),
				"page_load_consent_levels"             => static::_consent_levels( $consent_type ),
				"notice_banner_reject_button_hide"     => static::to_bool( get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_notice_banner_reject_button_hide' ) ) === true,
				"preferences_center_close_button_hide" => static::to_bool( get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_preferences_center_close_button_hide' ) ) === true,
				"page_refresh_confirmation_buttons"    => static::to_bool( get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_page_refresh_confirmation_buttons' ) ) === true,
				"callbacks"                            => $callbacks
			]
		);
	}

	/**
	 * Writes the Customization options into the Configuration Parameters, keeping the user's other keys.
	 *
	 * @param bool|null $keep_levels whether the stored page_load_consent_levels are kept; by default only while
	 *                               the consent type stays the same, otherwise they follow the consent type
	 *
	 * @return bool false when the stored parameters are not a valid JSON object and were left for the user to fix
	 */
	protected function update_computed_parameters( $keep_levels = null ) {
		$option_name = static::parameters_option_name();
		$stored = get_option( $option_name );
		$current_parameters = [];
		// Empty, "[]" and "null" are regenerated from the Customization options, as before 3.0.8
		if ( is_string( $stored ) && ! in_array( trim( $stored ), array( '', '[]', 'null' ), true ) ) {
			$current_parameters = Cookie_Consent::decode_parameters( $stored );
			if ( $current_parameters === null ) {
				return false;
			}
		}
		$computed_parameters = Cookie_Consent::decode_parameters( $this->_computed_parameters() );
		if ( $computed_parameters === null ) {
			$computed_parameters = [];
		}

		if ( $keep_levels === null ) {
			$keep_levels = isset( $current_parameters['consent_type'], $computed_parameters['consent_type'] ) &&
			               $current_parameters['consent_type'] === $computed_parameters['consent_type'];
		}
		if ( $keep_levels && isset( $current_parameters['page_load_consent_levels'] ) && is_array( $current_parameters['page_load_consent_levels'] ) ) {
			unset( $computed_parameters['page_load_consent_levels'] );
		}

		// NOTE: not array_merge(): it renumbers integer keys, a user's key such as "2024" would become "0"
		$encoded = static::encode_parameters( array_replace( $current_parameters, $computed_parameters ) );
		if ( $encoded === false ) {
			return false;
		}
		static::$_internal_write = true;
		update_option( $option_name, $encoded );
		static::$_internal_write = false;

		return true;
	}

	/**
	 * Update the Customization page options with the ones specified by the user in 'Configuration Parameters' page
	 *
	 * @param array|null $old_parameters the parameters before the user saved, null when there were none
	 *
	 * @return void
	 */
	protected function update_customization_fields( $old_parameters = null ) {
		$customization_fields = [
			'cc_website_name'                         => 'website_name',
			'cc_notice_banner_type'                   => 'notice_banner_type',
			'cc_consent_type'                         => 'consent_type',
			'cc_color_palette'                        => 'palette',
			'cc_language'                             => 'language',
			'cc_notice_banner_reject_button_hide'     => 'notice_banner_reject_button_hide',
			'cc_preferences_center_close_button_hide' => 'preferences_center_close_button_hide',
			'cc_page_refresh_confirmation_buttons'    => 'page_refresh_confirmation_buttons',
		];
		$current_parameters = Cookie_Consent::decode_parameters( get_option( static::parameters_option_name() ) );

		// When current parameters are not defined, just generate them automatically
		if ( empty( $current_parameters ) ) {
			$this->update_computed_parameters();
			return;
		}

		$previous_consent_type = get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_consent_type' );
		if ( isset( $old_parameters['consent_type'] ) ) {
			$previous_consent_type = $old_parameters['consent_type'];
		}
		$levels = isset( $current_parameters['page_load_consent_levels'] ) ? $current_parameters['page_load_consent_levels'] : null;
		$levels_edited = is_array( $old_parameters ) &&
		                 $levels !== ( isset( $old_parameters['page_load_consent_levels'] ) ? $old_parameters['page_load_consent_levels'] : null );

		foreach ( $customization_fields as $option_key => $configuration_parameter ) {
			if ( ! isset( $current_parameters[ $configuration_parameter ] ) ) {
				continue;
			}
			$value = $current_parameters[ $configuration_parameter ];

			// Allow only accepted values for specific fields, invalid values keep the current option
			if ( in_array( $option_key, $this->_boolean_fields, true ) ) {
				$value = static::to_bool( $value );
				if ( $value === null ) {
					$this->_add_invalid_value_error( $configuration_parameter, [ 'true', 'false' ] );
					continue;
				}
			} elseif ( isset( $this->_fields_accepted_values[ $option_key ] ) ) {
				if ( ! in_array( $value, $this->_fields_accepted_values[ $option_key ], true ) ) {
					$this->_add_invalid_value_error( $configuration_parameter, $this->_fields_accepted_values[ $option_key ] );
					continue;
				}
			} elseif ( ! is_string( $value ) ) {
				continue;
			}
			update_option( WPAUTOTERMS_OPTION_PREFIX . $option_key, $value );
		}

		// Callbacks still in the pre-3.0.8 compacted form are the stored ones, not an edit
		if ( isset( $current_parameters['callbacks'] ) && is_string( $current_parameters['callbacks'] ) ) {
			$callbacks = get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_callbacks' );
			$callbacks = is_string( $callbacks ) ? $callbacks : '';
			if ( $current_parameters['callbacks'] !== $callbacks && $current_parameters['callbacks'] !== static::compact_callbacks( $callbacks ) ) {
				update_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_callbacks', $current_parameters['callbacks'] );
			}
		}

		// The levels follow a changed consent type, unless the user also changed the levels: implied consent levels
		// kept with "express" would load tracking scripts before the visitor agrees
		$consent_type_changed = get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_consent_type' ) !== $previous_consent_type;
		$this->update_computed_parameters( $levels_edited || ! $consent_type_changed );
	}

	protected function _add_invalid_value_error( $parameter, $accepted_values ) {
		static::add_error( static::parameters_option_name(), 'invalid_' . $parameter,
			sprintf( __( 'Configuration Parameters: "%1$s" must be one of: %2$s. The previous value was kept.', WPAUTOTERMS_SLUG ),
				$parameter, implode( ', ', $accepted_values ) ) );
	}
}
