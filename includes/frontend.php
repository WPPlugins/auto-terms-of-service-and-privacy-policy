<?php

namespace wpautoterms;

use wpautoterms\admin\Menu;
use wpautoterms\admin\Notices;
use wpautoterms\admin\Options;
use wpautoterms\cpt\CPT;
use wpautoterms\frontend\Container_Constants;
use wpautoterms\frontend\cookie_consent\Cookie_Consent_Main;
use wpautoterms\frontend\Endorsements;
use wpautoterms\frontend\Links;
use wpautoterms\frontend\notice\Cookies_Notice;
use wpautoterms\frontend\notice\Update_Notice;
use wpautoterms\frontend\Pages_Widget_Extend;

abstract class Frontend {
	const OB_TEST_TOTAL = 5;
	const OB_PASSED_LIMIT = 0.2;
	const CACHE_PLUGIN_NOTICE_ID = 'cache_plugin_usage';
	protected static $_body_top = '';
	/**
	 * @var Links
	 */
	protected static $_links;
	protected static $_body_applied = false;
	/**
	 * Whether a part of the page flushed before contained "</head>".
	 */
	protected static $_head_passed = false;
	protected static $_compat;
	/**
	 * Whether _count_request() counted this request as a page request.
	 */
	protected static $_counted = false;

	public static function init() {
		global $pagenow;
		if ( in_array( $pagenow, array( 'wp-login.php', 'wp-register.php' ) ) ) {
			return;
		}
		static::$_compat = Options::get_option( Options::CACHE_PLUGINS_COMPAT );
		if ( ! static::$_compat ) {
			// NOTE: modify buffer on teardown.
			$detection_mode = ! Options::get_option( Options::CACHE_PLUGINS_SUPPRESS_WARNING ) &&
			                  Options::get_option( Options::CACHE_PLUGINS_DETECTION );
			if ( $detection_mode ) {
				add_action( 'init', array( __CLASS__, '_init' ) );
				add_action( 'template_redirect', array( __CLASS__, '_count_request' ), 0 );
				$body_handler = array( __CLASS__, '_out_head_supported' );
			} else {
				$body_handler = array( __CLASS__, '_out_head' );
			}
			add_filter( 'wp_cache_ob_callback_filter', $body_handler );
			add_filter( 'cache_enabler_before_store', $body_handler );
			ob_start( array( __CLASS__, '_out_head' ) );
		}
		add_action( 'wp', array( __CLASS__, 'action_wp' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ), 100002 );
		$a = Update_Notice::create();
		$a->init();
		$a = Cookies_Notice::create();
		$a->init();
		$a = Cookie_Consent_Main::create();
		$a->init();
		new Endorsements();
		static::$_links = new Links();
		new Pages_Widget_Extend();
	}

	public static function _init() {
		if ( ! \is_user_logged_in() && static::_is_page_request() ) {
			$total = (int) Options::get_option( Options::OB_TOTAL );
			if ( $total > static::OB_TEST_TOTAL ) {
				$passed = (int) Options::get_option( Options::OB_NOT_INTERCEPTED );
				// NOTE: the buffer callback counts requests it processed; when most counted requests never reach it,
				// something else (a cache plugin) takes over the output. Detection ends after one sample either way.
				$detected = $passed < $total * static::OB_PASSED_LIMIT;
				Options::set_option( Options::CACHE_PLUGINS_DETECTION, false );
				Options::set_option( Options::CACHE_PLUGINS_DETECTED, $detected );
				Options::set_option( Options::OB_NOT_INTERCEPTED, 0 );
				Options::set_option( Options::OB_TOTAL, 0 );
//				if ( $detected ) {
//					Notices::$instance->add(
//						__( 'Cache plugins detected. Please review ' .
//						    '<a href="' . admin_url( 'edit.php?post_type=' . CPT::type() . '&page=' . WPAUTOTERMS_SLUG .
//						                             '_' . Menu::PAGE_SETTINGS_ADVANCED ) .
//						    '">WPAutoTerms settings</a> and enable the Caching Plugins compatibility mode.',
//							WPAUTOTERMS_SLUG ), Notices::CLASS_ERROR, true, static::CACHE_PLUGIN_NOTICE_ID );
//				}
			}
		}
	}

	/**
	 * Counts the requests that render an HTML page, the buffer callback counts the ones it processed.
	 * NOTE: counted once the query is parsed: on "init" a feed, sitemap or robots.txt request can not be told apart,
	 * and the buffer callback skips them since they are not HTML.
	 */
	public static function _count_request() {
		if ( \is_user_logged_in() || ! static::_is_page_request() || ! static::_is_html_content() ) {
			return;
		}
		if ( is_feed() || is_robots() || is_trackback() ||
		     ( function_exists( 'is_favicon' ) && is_favicon() ) || get_query_var( 'sitemap' ) ) {
			return;
		}
		static::$_counted = true;
		$total = (int) Options::get_option( Options::OB_TOTAL );
		if ( $total <= static::OB_TEST_TOTAL ) {
			Options::set_option( Options::OB_TOTAL, $total + 1 );
			add_action( 'shutdown', array( __CLASS__, '_uncount_non_html' ), 0 );
		}
	}

	/**
	 * Takes back the count of a request that sent no HTML page after all: a later "template_redirect" handler may
	 * change the content type and exit (e.g. an iCal or CSV export), the buffer callback then skips it.
	 * NOTE: not counted later instead, a cache plugin may serve a stored page and exit in "template_redirect" too.
	 */
	public static function _uncount_non_html() {
		if ( ! static::$_counted || static::_is_html_content() ) {
			return;
		}
		static::$_counted = false;
		$total = (int) Options::get_option( Options::OB_TOTAL );
		if ( $total > 0 ) {
			Options::set_option( Options::OB_TOTAL, $total - 1 );
		}
	}

	/**
	 * Whether the request may render a page. Cron, AJAX, REST and XML-RPC requests never reach the page output,
	 * so counting them would look like intercepted output.
	 *
	 * @return bool
	 */
	protected static function _is_page_request() {
		if ( ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) ||
		     ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ||
		     ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ||
		     ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return false;
		}
		if ( isset( $_GET['rest_route'] ) ) {
			return false;
		}
		if ( function_exists( 'rest_get_url_prefix' ) && isset( $_SERVER['REQUEST_URI'] ) ) {
			$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH );
			$prefix = '/' . trim( rest_get_url_prefix(), '/' ) . '/';
			if ( false !== strpos( trailingslashit( $path ), $prefix ) ) {
				return false;
			}
		}

		return true;
	}

	public static function action_wp() {
		if ( function_exists( 'is_amp_endpoint' ) && is_amp_endpoint() ) {
			static::$_compat = true;
		}
		if ( ! static::$_compat ) {
			static::$_body_top = static::top_container( true );
		}
	}

	public static function enqueue_scripts() {
		wp_register_style( WPAUTOTERMS_SLUG . '_css', WPAUTOTERMS_PLUGIN_URL . 'css/wpautoterms.css', array(), WPAUTOTERMS_VERSION );
		wp_enqueue_style( WPAUTOTERMS_SLUG . '_css' );
	}

	protected static function _is_html_content() {
		$ct = 'content-type';
		$ct_len = strlen( $ct );
		foreach ( headers_list() as $h ) {
			$h = ltrim( $h );
			if ( strncasecmp( $h, $ct, $ct_len ) === 0 ) {
				if ( 1 !== preg_match( '/^content-type:\s*(text\/html|application\/xhtml\+xml)([^[:alnum:]]+.*|)$/i', $h ) ) {
					return false;
				}
			}
		}

		return true;
	}

	public static function _out_head_supported( $buf ) {
		Options::set_option( Options::CACHE_PLUGINS_DETECTION, false );
		Options::set_option( Options::CACHE_PLUGINS_DETECTED, false );
		Options::set_option( Options::OB_NOT_INTERCEPTED, 0 );
		Options::set_option( Options::OB_TOTAL, 0 );

		return static::_out_head( $buf );
	}

	/**
	 * Whether the output is compressed, e.g. by a theme's ob_start( 'ob_gzhandler' ) started after this buffer.
	 */
	protected static function _is_encoded( $buf ) {
		if ( strncmp( $buf, "\x1f\x8b", 2 ) === 0 ) {
			return true;
		}
		foreach ( headers_list() as $h ) {
			if ( preg_match( '/^\s*content-encoding:\s*(.*)$/i', $h, $m ) && strtolower( trim( $m[1] ) ) !== 'identity' ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Output buffer callback, also called by the cache plugins' hooks with the whole page.
	 *
	 * @param string $buf
	 * @param int $phase the output handler phase: a theme may flush a part of the page early with ob_flush()
	 *
	 * @return string
	 */
	public static function _out_head( $buf, $phase = PHP_OUTPUT_HANDLER_FINAL ) {
		if ( static::$_body_applied || ! is_string( $buf ) || ! static::_is_html_content() ) {
			return $buf;
		}
		if ( ( $phase & PHP_OUTPUT_HANDLER_CLEAN ) !== 0 ) {
			// NOTE: the output is discarded
			return $buf;
		}
		// NOTE: counted once per request and only while the detection runs, see _init().
		// NOTE: only requests counted by _count_request() may count as not intercepted, otherwise cron,
		// comment or other headerless requests would inflate the passed count.
		if ( static::$_counted &&
		     function_exists( '\is_user_logged_in' ) && ! \is_user_logged_in() &&
		     ! Options::get_option( Options::CACHE_PLUGINS_SUPPRESS_WARNING ) &&
		     Options::get_option( Options::CACHE_PLUGINS_DETECTION ) ) {
			static::$_counted = false;
			Options::set_option( Options::OB_NOT_INTERCEPTED, (int) Options::get_option( Options::OB_NOT_INTERCEPTED ) + 1 );
		}
		if ( empty( static::$_body_top ) || static::_is_encoded( $buf ) ) {
			static::$_body_applied = true;

			return $buf;
		}
		$final = ( $phase & PHP_OUTPUT_HANDLER_FINAL ) !== 0;
		// NOTE: skip the head, scripts or JSON-LD there may contain a "<body" string.
		// "</head" alone would also match "</header" when a minifier dropped the optional "</head>".
		$offset = 0;
		if ( ! static::$_head_passed ) {
			if ( preg_match( '#</head\s*>#i', $buf, $m, PREG_OFFSET_CAPTURE ) ) {
				$offset = $m[0][1];
				static::$_head_passed = true;
			} elseif ( ! $final ) {
				// NOTE: a part of the head flushed early, wait for the body
				return $buf;
			}
		}
		$m = array();
		// NOTE: quoted attribute values may contain ">", e.g. Alpine.js x-data="{ s: scrollY > 10 }"
		if ( preg_match( '/<\s*body(?:\s(?:[^>"\']|"[^"]*"|\'[^\']*\')*)?>/i', $buf, $m, PREG_OFFSET_CAPTURE, $offset ) ) {
			$pos = $m[0][1] + strlen( $m[0][0] );
		} elseif ( ! $final ) {
			return $buf;
		} else {
			// NOTE: HTML is not well formed, try to place the container before the closing tags
			$pos = strripos( $buf, '</body' );
			if ( false === $pos ) {
				$pos = strripos( $buf, '</html' );
			}
			if ( false === $pos ) {
				$pos = strlen( $buf );
			}
		}
		static::$_body_applied = true;

		return substr( $buf, 0, $pos ) . static::$_body_top . substr( $buf, $pos );
	}

	public static function footer() {
		static::$_links->links_box();
		
		// Check if preferences center link should be inserted
		// Only show if both Cookie Consent Kit is enabled AND the preference center link option is enabled
		// NOTE: Cookie Consent is not loaded on AMP pages, the link would do nothing there.
		if ( get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_enabled' ) &&
		     get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_allow_open_prf_center' ) &&
		     ! Cookie_Consent_Main::is_amp() && Cookie_Consent_Main::_get_configuration_parameters() !== null ) {
			echo '<a href="#" id="open_preferences_center">Update cookies preferences</a>';
		}
		
		static::bottom_container();
	}

	public static function container_id(
		$where = Container_Constants::LOCATION_TOP,
		$type = Container_Constants::TYPE_STATIC
	) {
		return 'wpautoterms-' . $where . '-' . $type . '-container';
	}

	protected static function container( $where, $type, $return = false ) {
		ob_start();
		do_action( WPAUTOTERMS_SLUG . '_container', $where, $type );
		$c = ob_get_contents();
		ob_end_clean();
		if ( ! empty( $c ) ) {
			$c = '<div id="' . static::container_id( $where, $type ) . '">' . $c . '</div>';
		}
		if ( $return ) {
			return $c;
		}
		echo $c;

		return '';
	}

	protected static function top_container( $return = false ) {
		$c = static::container( Container_Constants::LOCATION_TOP, Container_Constants::TYPE_STATIC, $return );
		$c .= static::container( Container_Constants::LOCATION_TOP, Container_Constants::TYPE_FIXED, $return );
		if ( $return ) {
			return $c;
		}
		echo $c;

		return '';
	}

	protected static function bottom_container() {
		if ( static::$_compat ) {
			self::top_container();
		}
		static::container( Container_Constants::LOCATION_BOTTOM, Container_Constants::TYPE_FIXED );
		static::container( Container_Constants::LOCATION_BOTTOM, Container_Constants::TYPE_STATIC );
	}
}
