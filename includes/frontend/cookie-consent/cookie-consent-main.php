<?php

namespace wpautoterms\frontend\cookie_consent;

use DOMDocument;
use wpautoterms\frontend\notice\Cookies_Notice;

class Cookie_Consent_Main extends Cookie_Consent {
	const CLASS_COOKIE_CONSENT = 'wpautoterms-cookie-consent';

	public static function create() {
		$a = new Cookie_Consent_Main( 'cookie_consent', 'wpautoterms-cookie-consent-container', self::CLASS_COOKIE_CONSENT );
		return $a;
	}

	/**
	 * Global variable the Callbacks script assigns, see run_config_scripts().
	 */
	const CALLBACKS_VAR = 'wpautotermsCookieConsentCallbacks';

	/**
	 * Returns the cookieconsent.run() argument, see build_run_config(), or null when the Configuration Parameters are not a valid JSON object.
	 */
	public static function _get_configuration_parameters( $extra = array() ) {
		$selected_version = Cookie_Consent::get_selected_cc_version( true );

		return self::build_run_config( get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_configuration_parameters_' . $selected_version ), $extra );
	}

	/**
	 * "callbacks" is kept in the JSON as a string of JavaScript code: it is returned apart from the JSON of everything else,
	 * array( 'config' => JSON, 'callbacks' => JavaScript object literal or '' ).
	 */
	public static function build_run_config( $configuration_parameters, $extra = array() ) {
		$parameters = self::decode_parameters( $configuration_parameters );
		if ( $parameters === null ) {
			return null;
		}
		$callbacks = isset( $parameters['callbacks'] ) ? self::normalize_callbacks( $parameters['callbacks'] ) : '';
		unset( $parameters['callbacks'] );

		$config = wp_json_encode( (object) array_replace( $parameters, $extra ), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG );
		if ( ! is_string( $config ) ) {
			return null;
		}
		// The library expects an object literal; anything else is left out.
		if ( ! is_string( $callbacks ) ) {
			$callbacks = '';
		}

		return array(
			'config'    => $config,
			'callbacks' => preg_replace( '#</(script)#i', '<\\/$1', $callbacks ),
		);
	}

	/**
	 * Returns the code of a <script> that assigns the Callbacks to CALLBACKS_VAR, '' when there are none.
	 * The Callbacks are code pasted by the admin: in a script of their own, a syntax error in them only leaves them out,
	 * the script that runs cookieconsent.run() still works.
	 * The line break keeps a comment at the end of the callbacks from hiding the end of the statement.
	 */
	public static function callbacks_script( $run_config ) {
		// NOTE: an unclosed "<!--<script" in the code would make the browser read the following scripts as part of this one
		if ( empty( $run_config['callbacks'] ) || ! self::script_text_closes( $run_config['callbacks'] ) ) {
			return '';
		}

		return 'window.' . self::CALLBACKS_VAR . ' = ' . $run_config['callbacks'] . "\n;";
	}

	/**
	 * Returns JavaScript that sets the Callbacks, when their script ran, on the configuration object in $config_var.
	 */
	public static function apply_callbacks_script( $config_var ) {
		return 'if (window.' . self::CALLBACKS_VAR . ' && typeof window.' . self::CALLBACKS_VAR . " === 'object') {" .
		       $config_var . '.callbacks = window.' . self::CALLBACKS_VAR . ';}';
	}

	protected function _print_box() {

		$class_escaped = esc_attr( Cookie_Consent_Main::CLASS_COOKIE_CONSENT );
		$custom_css = get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_custom_css' );
		if ( $custom_css === null || !is_string( $custom_css ) ) {
			$custom_css = '';
		}
		$custom_css = \wpautoterms\frontend\Styles::custom_css( $custom_css );
		\wpautoterms\print_template( 'cookie-consent', [
			'class_escaped' => $class_escaped,
			'configuration_parameters' => $this->_get_configuration_parameters(),
			'custom_css' => $custom_css
		] );
	}

	/**
	 * Turns the pasted vendor code into scripts the Cookie Consent library releases after consent.
	 * Every <script> is kept with its attributes (src included) and its code byte for byte;
	 * other markup, such as a <noscript> fallback, is dropped because it would run without consent.
	 * Code with no <script> tag is used whole as one inline script, unless it is markup.
	 */
	public static function prepare_user_vendor_script( $vendor_script ) {
		$code = isset( $vendor_script['script_code'] ) ? $vendor_script['script_code'] : '';
		if ( ! is_string( $code ) || trim( $code ) === '' ) {
			return '';
		}
		$type    = isset( $vendor_script['script_type'] ) ? (string) $vendor_script['script_type'] : '';
		$name    = isset( $vendor_script['script_name'] ) ? (string) $vendor_script['script_name'] : '';
		$base_id = 'termsfeed-autoterms-cookie-consent-vendor-script-' . strtolower( preg_replace( '/[^a-zA-Z0-9]/', '', $name ) );

		$scripts = array();
		if ( stripos( $code, '<script' ) === false ) {
			// Leading HTML comments (e.g. "<!-- Hotjar -->") may precede inline code. They are removed: in JavaScript
			// "<!--" comments out the rest of its line, so code after "-->" on the same line would never run.
			$stripped = preg_replace( '/^(?:\s*<!--.*?-->)+/s', '', $code );
			if ( ! is_string( $stripped ) ) {
				$stripped = $code;
			}
			// Markup such as <noscript><img ...></noscript> is not JavaScript and would load without consent.
			if ( trim( $stripped ) === '' || substr( ltrim( $stripped ), 0, 1 ) === '<' ) {
				return '';
			}
			$scripts[] = array( 'attrs' => array(), 'text' => $stripped );
		} else {
			$scripts = self::parse_scripts( $code );
		}

		$out = '';
		$n   = 0;
		foreach ( $scripts as $script ) {
			$attrs       = $script['attrs'];
			$text        = $script['text'];
			$script_type = isset( $attrs['type'] ) ? strtolower( trim( $attrs['type'] ) ) : '';

			if ( self::is_data_block_type( $script_type, $attrs ) ) {
				// Data blocks (JSON-LD, import maps, templates) never run, so they are printed as they are
				$out .= '<script' . self::attributes_html( $attrs ) . '>' . $text . "</script>\n";
				continue;
			}
			unset( $attrs['type'], $attrs['data-cookie-consent'] );
			if ( $script_type === 'module' ) {
				// The library releases scripts as classic scripts, so a module is released as a loader that adds it back as a module
				$text  = self::module_loader( $attrs, $text );
				$attrs = array();
			}

			// The library copies every attribute to the released script: the vendor's own id (e.g. id="ze-snippet") is kept
			$id_attr = '';
			if ( ! isset( $attrs['id'] ) || $attrs['id'] === '' ) {
				unset( $attrs['id'] );
				$id_attr = ' id="' . esc_attr( $n ? $base_id . '-' . ( $n + 1 ) : $base_id ) . '"';
			}
			$text = preg_replace( '#</(script)#i', '<\/$1', $text );
			if ( ! self::script_text_closes( $text ) ) {
				continue;
			}
			$out .= '<script type="text/plain"' . $id_attr . ' data-cookie-consent="' . esc_attr( $type ) . '"' .
			        self::attributes_html( $attrs ) . '>' . $text . "</script>\n";
			++ $n;
		}

		return $out;
	}

	/**
	 * True when the vendor code has a <script> tag but nothing of it is added to the website (e.g. no "</script>").
	 */
	public static function vendor_script_is_dropped( $vendor_script ) {
		$code = isset( $vendor_script['script_code'] ) ? $vendor_script['script_code'] : '';

		return is_string( $code ) && stripos( $code, '<script' ) !== false && self::prepare_user_vendor_script( $vendor_script ) === '';
	}

	/**
	 * True when the browser would not run the script: its type is not JavaScript, e.g. JSON-LD, an import map or a template.
	 */
	protected static function is_data_block_type( $script_type, $attrs ) {
		if ( $script_type === '' ) {
			// NOTE: as in the HTML standard, an old language="..." attribute sets the type when there is none
			if ( ! isset( $attrs['language'] ) || trim( $attrs['language'] ) === '' ) {
				return false;
			}
			$script_type = 'text/' . strtolower( trim( $attrs['language'] ) );
		}
		// type="text/plain" is not a data block: consent tools use it to hold scripts back (e.g. data-cookieconsent="statistics"),
		// so it is released as JavaScript like the other scripts, as in 3.0.7
		if ( $script_type === 'module' || $script_type === 'text/plain' ) {
			return false;
		}
		// NOTE: parameters such as "; charset=utf-8" are ignored, the vendor meant JavaScript
		$essence = trim( strtok( $script_type, ';' ) );

		return ! in_array( $essence, array(
			'application/ecmascript',
			'application/javascript',
			'application/x-ecmascript',
			'application/x-javascript',
			'text/ecmascript',
			'text/javascript',
			'text/javascript1.0',
			'text/javascript1.1',
			'text/javascript1.2',
			'text/javascript1.3',
			'text/javascript1.4',
			'text/javascript1.5',
			'text/jscript',
			'text/livescript',
			'text/x-ecmascript',
			'text/x-javascript',
		), true );
	}

	/**
	 * Finds the <script> elements of the pasted code as the HTML parser does. HTML comments are skipped, and a script
	 * ends at the first "</script" end tag (e.g. "</script >" or "</script x>"), except inside "<!--<script" … "-->".
	 *
	 * @return array list of array( 'attrs' => array, 'text' => string ), without the scripts that are not closed
	 */
	protected static function parse_scripts( $code ) {
		$scripts = array();
		$offset  = 0;
		// As in the HTML parser, a quote starts a quoted value (which may contain ">") only right after "=";
		// unquoted values and names may contain quotes. The groups are atomic, so a tag without ">" fails fast.
		$start_tag = '#<!--(?:-?>|.*?--!?>|.*\z)|<script(?=[\s/>])((?>[^>=]+|=\s*+(?>"[^"]*+"|\'[^\']*+\'|))*+)>#is';
		while ( preg_match( $start_tag, $code, $m, PREG_OFFSET_CAPTURE, $offset ) ) {
			$offset = $m[0][1] + strlen( $m[0][0] );
			if ( ! isset( $m[1] ) ) {
				// An HTML comment, e.g. a commented out script
				continue;
			}
			$end = self::script_text_end( $code, $offset );
			if ( $end === null ) {
				break;
			}
			$scripts[] = array(
				'attrs' => self::parse_script_attributes( $m[1][0] ),
				'text'  => (string) substr( $code, $offset, $end[0] - $offset ),
			);
			$offset = $end[1];
		}

		return $scripts;
	}

	/**
	 * Follows the HTML parser through the text of a script, from $offset.
	 *
	 * @return array|null array( where the text ends, where the end tag ends ), or null when the script is not closed
	 */
	protected static function script_text_end( $code, $offset ) {
		$len = strlen( $code );
		// 0: script data, 1: inside "<!--", 2: inside "<!--<script"
		$state        = 0;
		$escape_start = 0;
		for ( $i = $offset; $i < $len; $i ++ ) {
			$c = $code[ $i ];
			if ( $c === '>' && $state !== 0 && $i - 2 >= $escape_start && $code[ $i - 1 ] === '-' && $code[ $i - 2 ] === '-' ) {
				$state = 0;
				continue;
			}
			if ( $c !== '<' ) {
				continue;
			}
			if ( $state === 0 && substr_compare( $code, '<!--', $i, 4 ) === 0 ) {
				$state        = 1;
				$escape_start = $i + 2;
				$i += 3;
				continue;
			}
			$is_end = $i + 1 < $len && $code[ $i + 1 ] === '/';
			$tag    = $is_end ? $i + 2 : $i + 1;
			if ( $tag + 6 >= $len || strcasecmp( substr( $code, $tag, 6 ), 'script' ) !== 0 ||
			     strpos( " \t\n\r\f/>", $code[ $tag + 6 ] ) === false ) {
				continue;
			}
			if ( $is_end && $state === 2 ) {
				$state = 1;
			} elseif ( $is_end ) {
				$close = strpos( $code, '>', $tag + 6 );
				if ( $close === false ) {
					return null;
				}

				return array( $i, $close + 1 );
			} elseif ( $state === 1 ) {
				$state = 2;
			}
			$i = $tag + 6;
		}

		return null;
	}

	/**
	 * True when "</script>" printed after the text ends the script, i.e. the text does not leave the parser inside "<!--<script".
	 */
	public static function script_text_closes( $text ) {
		$end = self::script_text_end( $text . '</script>', 0 );

		return $end !== null && $end[0] === strlen( $text );
	}

	protected static function module_loader( $attrs, $text ) {
		$flags = JSON_HEX_TAG | JSON_UNESCAPED_SLASHES;

		return '(function () {var s = document.createElement("script"), a = ' . wp_json_encode( (object) $attrs, $flags ) . ';' .
		       's.type = "module";for (var k in a) {s.setAttribute(k, a[k]);}' .
		       's.text = ' . wp_json_encode( $text, $flags ) . ';document.head.appendChild(s);})();';
	}

	protected static function attributes_html( $attrs ) {
		$html = '';
		foreach ( $attrs as $attr_name => $attr_value ) {
			// NOTE: not esc_attr(): libxml has decoded the value already, esc_attr() keeps entities such as "&amp;" as
			// they are, so the browser would decode them a second time.
			$html .= ' ' . $attr_name . ( $attr_value === '' ? '' : '="' . htmlspecialchars( $attr_value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) . '"' );
		}

		return $html;
	}

	/**
	 * Reads the attributes of one <script> start tag.
	 */
	protected static function parse_script_attributes( $attributes ) {
		$attrs = array();
		if ( trim( $attributes ) === '' ) {
			return $attrs;
		}
		// NOTE: a "/" between attributes is ignored by browsers (e.g. <script/src="x.js">), libxml would drop the attribute after it
		$attributes = preg_replace_callback( '#=\s*+(?:"[^"]*+"|\'[^\']*+\'|[^\s"\'>][^\s>]*+)|/#', function ( $m ) {
			return $m[0] === '/' ? ' ' : $m[0];
		}, $attributes );
		$doc  = new DOMDocument( '1.0', 'UTF-8' );
		$prev = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="UTF-8"?><html><body><script' . $attributes . '></script></body></html>' );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$el = $doc->getElementsByTagName( 'script' )->item( 0 );
		if ( ! $el ) {
			return $attrs;
		}
		foreach ( $el->attributes as $attr ) {
			$attrs[ strtolower( $attr->nodeName ) ] = $attr->nodeValue;
		}

		return $attrs;
	}

	public static function show_vendor_scripts() {
		$vendor_scripts_b64 = get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_vendor_scripts_b64' );
		if ( $vendor_scripts_b64 === null || !is_string( $vendor_scripts_b64 ) ) {
			$vendor_scripts_b64 = '';
		}
		$vendor_scripts = json_decode( base64_decode( $vendor_scripts_b64 ), true );
		if ( ! is_array( $vendor_scripts ) ) {
			$vendor_scripts = [];
		}

		foreach ( $vendor_scripts as $vendor_script ) {
			$script_code = isset( $vendor_script['script_code'] ) ? $vendor_script['script_code'] : '';
			if ( ! is_string( $script_code ) || trim( $script_code ) === '' ) {
				continue;
			}
			$script_name = isset( $vendor_script['script_name'] ) && is_string( $vendor_script['script_name'] ) ? $vendor_script['script_name'] : '';

			\wpautoterms\print_template( 'cookie-consent-vendor-script', [
				'vendor_script_name'  => strtoupper( $script_name ) . ' Vendor Script',
				'vendor_script_type'  => isset( $vendor_script['script_type'] ) ? $vendor_script['script_type'] : '',
				'vendor_script_code'  => self::prepare_user_vendor_script( $vendor_script ),
			] );
		}

	}

}
