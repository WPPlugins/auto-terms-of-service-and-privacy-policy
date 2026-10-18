<?php

namespace wpautoterms\frontend\notice;

use wpautoterms\admin\Options;
use wpautoterms\Updated_Posts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Update_Notice extends Base_Notice {
	const ID = 'update_notice';
	const COOKIE_PREFIX = 'wpautoterms-update-notice-';
	const BLOCK_CLASS = 'wpautoterms-update-notice';
	const CLOSE_CLASS = 'wpautoterms-notice-close';
	const ACTION_NAME = '_check_updates';

	public $message_multiple;
	protected $compat;

	public static function create() {
		$a = new Update_Notice( static::ID, WPAUTOTERMS_TAG . '-update-notice-container', static::BLOCK_CLASS );
		$a->message_multiple = get_option( WPAUTOTERMS_OPTION_PREFIX . $a->id() . '_message_multiple' );

		return $a;
	}

	public static function cookie_name() {
		return WPAUTOTERMS_SLUG . '_cache_detector';
	}

	protected function _print_box() {
		\wpautoterms\print_template( 'update-notice', array(
			'class_escaped' => esc_attr( static::BLOCK_CLASS ),
			'close'         => $this->_get_close_message(),
		) );
	}

	protected function _localize_args() {
		$ret = parent::_localize_args();
		$posts = new Updated_Posts( intval( get_option( WPAUTOTERMS_OPTION_PREFIX . 'update_notice_duration' ) ),
			static::COOKIE_PREFIX, $this->_message, $this->message_multiple );
		$posts->fetch_posts();
		$ret['data'] = $posts->transform();
		$ret['ajaxurl'] = admin_url( 'admin-ajax.php' );
		$ret['action'] = WPAUTOTERMS_SLUG . static::ACTION_NAME;
		// NOTE: no Set-Cookie header here, page caches do not store responses that set cookies.
		// JS writes a random token to the cache detector cookie on every page load; the token this request carried is
		// echoed back, a page served from a cache has the token of another request.
		$ret['cache_detector_cookie'] = static::cookie_name();
		$ret['cache_detector_path'] = COOKIEPATH;
		$ret['cache_detector_domain'] = COOKIE_DOMAIN ? COOKIE_DOMAIN : '';
		$ret['cache_detector_value'] = isset( $_COOKIE[ static::cookie_name() ] ) && is_string( $_COOKIE[ static::cookie_name() ] ) ?
			sanitize_key( wp_unslash( $_COOKIE[ static::cookie_name() ] ) ) : '';

		return $ret;
	}
}
