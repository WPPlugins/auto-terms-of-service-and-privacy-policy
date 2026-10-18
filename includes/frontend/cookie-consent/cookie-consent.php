<?php

namespace wpautoterms\frontend\cookie_consent;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Cookie_Consent {
	protected $_where;
	protected $_type;
	protected $_message;
	protected $_close_message;
	protected $_id;
	protected $_tag;
	protected $_container;
	protected $_element;

	public function __construct( $id, $container_class, $element_class ) {
		$this->_id        = $id;
		$this->_tag       = str_replace( '_', '-', $this->_id );
		$this->_container = $container_class;
		$this->_element   = $element_class;
	}

	public function init() {
		if ( ! $this->_is_enabled() ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( WPAUTOTERMS_SLUG . '_container', array( $this, 'container' ), 10, 2 );

		$this->_type  = 'static';
		$this->_where = 'bottom';

	}

	public function id() {
		return $this->_id;
	}

	public static function is_amp() {
		return function_exists( 'is_amp_endpoint' ) && is_amp_endpoint();
	}

	/**
	 * Decodes the Configuration Parameters JSON, returns null unless it is a JSON object.
	 * Only the top level becomes an array: nested objects stay objects, so that {} is not encoded back as [].
	 */
	public static function decode_parameters( $json ) {
		if ( ! is_string( $json ) ) {
			return null;
		}
		$parameters = json_decode( $json );
		if ( ! is_object( $parameters ) ) {
			return null;
		}

		return get_object_vars( $parameters );
	}

	/**
	 * Returns the Callbacks as the object literal cookieconsent.run() takes, without the semicolons and comments
	 * around it; '' when there are no Callbacks, null when they are not an object literal.
	 * Only comments that cannot be part of the object are removed: before it, and after its last "}".
	 */
	public static function normalize_callbacks( $callbacks ) {
		if ( ! is_string( $callbacks ) ) {
			return null;
		}
		$code = $callbacks;
		do {
			$previous = $code;
			$code     = trim( $code );
			if ( substr( $code, 0, 2 ) === '//' ) {
				$eol  = strpos( $code, "\n" );
				$code = $eol === false ? '' : substr( $code, $eol + 1 );
			} elseif ( substr( $code, 0, 2 ) === '/*' && ( $end = strpos( $code, '*/', 2 ) ) !== false ) {
				$code = substr( $code, $end + 2 );
			}
			$code = rtrim( $code, " \t\n\r\0\x0B;" );
			if ( substr( $code, - 2 ) === '*/' ) {
				// One block comment at the end
				$start = strrpos( substr( $code, 0, - 2 ), '/*' );
				if ( $start !== false && strpos( substr( $code, $start + 2, - 2 ), '*/' ) === false ) {
					$code = substr( $code, 0, $start );
					continue;
				}
			}
			// A line comment on the last line: after the last "}", or after a "}" with no string or regular expression before it on the line
			$eol        = strrpos( $code, "\n" );
			$line_start = $eol === false ? 0 : $eol + 1;
			$brace      = strrpos( $code, '}' );
			if ( preg_match( '#^[^\'"`/]*}[\s;]*//#', substr( $code, $line_start ), $match ) ) {
				$code = substr( $code, 0, $line_start + strlen( $match[0] ) - 2 );
			} elseif ( $brace !== false && ( $comment = strpos( $code, '//', max( $brace + 1, $line_start ) ) ) !== false ) {
				$code = substr( $code, 0, $comment );
			}
		} while ( $code !== $previous );

		if ( $code === '' ) {
			return '';
		}

		return $code[0] === '{' && substr( $code, - 1 ) === '}' ? $code : null;
	}

	protected function _is_enabled() {
		return get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_enabled' );
	}

	public static function get_selected_cc_version($with_dash = false) {
		try {
			$version = get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_selected_version' );
			if ( ! $version ) {
				throw new \Exception('No version defined');
			}

			// If version pattern is wrong, just use the latest version
			if (!preg_match('/^([0-9]+\.){2}[0-9]+$/', $version)) {
				throw new \Exception('Invalid version');
			}
		} catch (\Exception $e) {
			update_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_selected_version', WPAUTOTERMS_COOKIE_CONSENT_VERSION );
			$version = WPAUTOTERMS_COOKIE_CONSENT_VERSION;
		}

		if($with_dash) {
			return str_replace('.', '_', $version);
		}
		return $version;
	}

	public static function get_cc_url() {
		$selected_version = self::get_selected_cc_version();
		$cc_url = 'https://www.termsfeed.com/public/cookie-consent/' . $selected_version . '/cookie-consent.js';

		return $cc_url;
	}

	public function enqueue_scripts() {
		if ( static::is_amp() ) {
			return;
		}
		wp_enqueue_script( WPAUTOTERMS_SLUG . '_js_' . $this->id(), self::get_cc_url());
	}

	public function container( $where, $type ) {
		if ( ! static::is_amp() && ( $this->_where == $where ) && ( $this->_type == $type ) ) {
			$this->_print_box();
		}
	}

	abstract protected function _print_box();

}