<?php

namespace wpautoterms\api;

class Contact {
	const _EP_MESSAGE = 'contact/v1/message';
	const _RESP_SUCCESS = 'success';
	const _RESP_MESSAGE = 'message';

	protected $_query;
	protected $_error;

	public function __construct( Query $query ) {
		$this->_query = $query;
		$this->_error = '';
	}

	public function send( $site_name, $site_url, $email, $text, $site_info ) {
		$this->_error = '';
		$resp = $this->_query->post_json( static::_EP_MESSAGE, array(
			'site' => $site_name,
			'url' => $site_url,
			'email' => $email,
			'text' => $text,
			'site_info' => $site_info,
		) );
		$json = $resp->json();
		if ( ! $resp->has_error() && isset( $json[ static::_RESP_SUCCESS ] ) ) {
			if ( ! $json[ static::_RESP_SUCCESS ] ) {
				if ( isset( $json[ static::_RESP_MESSAGE ] ) ) {
					$this->_error = $json[ static::_RESP_MESSAGE ];
				} else {
					$this->_error = __( 'Network error', WPAUTOTERMS_SLUG );
				}
			}
		}
		$this->_error = $resp->format_error( WP_DEBUG );
	}

	public function success() {
		return empty( $this->_error );
	}

	public function error_message() {
		return $this->_error;
	}
}
