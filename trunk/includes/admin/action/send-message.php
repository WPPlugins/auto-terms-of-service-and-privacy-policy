<?php

namespace wpautoterms\admin\action;


use wpautoterms\Action_Base;
use wpautoterms\api\Contact;

class Send_Message extends Action_Base {
	const SITE_INFO_NONE = 0;
	const SITE_INFO_SHORT = 1;
	const SITE_INFO_EXTENDED = 2;

	const DEFAULT_SITE_INFO = 1;

	const MAX_TEXT_LENGTH = 2500;

	const TRANSIENT_EXPIRATION = 90;
	protected $_data = null;

	/**
	 * @var Contact
	 */
	protected $_contact;

	public function site_info_options() {
		return array(
			static::SITE_INFO_NONE => __( 'none', WPAUTOTERMS_SLUG ),
			static::SITE_INFO_SHORT => __( 'short', WPAUTOTERMS_SLUG ),
			static::SITE_INFO_EXTENDED => __( 'extended', WPAUTOTERMS_SLUG ),
		);
	}

	public function site_info() {
		global $wp_version;
		global $wp_db_version;
		$ext = array_map( function ( $x ) {
			return $x . ': ' . phpversion( $x );
		}, get_loaded_extensions() );
		$plugins = array_map( function ( $x ) {
			return $x['Name'] . ': ' . $x['Version'] . ' (' . $x['PluginURI'] . ')';
		}, get_plugins() );

		return array(
			static::SITE_INFO_NONE => '',
			static::SITE_INFO_SHORT => 'PHP version: ' . phpversion() . "\nWP version: " . $wp_version . "\nWPDB version: " . $wp_db_version,
			static::SITE_INFO_EXTENDED => 'PHP version: ' . phpversion() .
			                              "\nPHP extensions:\n" . join( "\n", $ext ) .
			                              "\nWP version: " . $wp_version . "\nWPDB version: " . $wp_db_version .
			                              "\nWP plugins:\n" . join( "\n", $plugins ),
		);
	}

	public function max_text_length() {
		return static::MAX_TEXT_LENGTH;
	}

	public function set_contact( Contact $contact ) {
		$this->_contact = $contact;
	}

	protected function _handle( $admin_post ) {
		$message = '';
		$site_name = static::_request_var( 'site_name' );
		$site_url = static::_request_var( 'site_url' );
		$email = static::_request_var( 'email' );
		$text = static::_request_var( 'text' );
		$site_info = static::_request_var( 'site_info' );
		$site_info_text = static::_request_var( 'site_info_text' );
		if ( empty( $site_name ) || empty( $site_url ) || empty( $email ) || empty( $text ) ) {
			$message = __( 'Please, fill all form fields to submit.', WPAUTOTERMS_SLUG );
		} else if ( count( explode( '@', $email ) ) != 2 ) {
			$message = __( 'Wrong email address', WPAUTOTERMS_SLUG );
		} else if ( count( explode( '.', $site_url ) ) < 2 || count( explode( '..', $site_url ) ) > 1 ) {
			$message = __( 'Wrong URL', WPAUTOTERMS_SLUG );
		}

		if ( empty( $message ) ) {
			if ( empty( $site_info_text ) ) {
				$info = $this->site_info();
				if ( isset( $info[ $site_info ] ) ) {
					$site_info_text = $info[ $site_info ];
				} else {
					$site_info_text = 'Wrong site info option: ' . $site_info;
				}
			}
			$fn = function_exists( 'mb_substr' ) ? 'mb_substr' : 'substr';
			$site_info_text = $fn( $site_info_text, 0, $this->max_text_length() );
			$this->_contact->send( $site_name, $site_url, $email, $text, $site_info_text );
			if ( ! $this->_contact->success() ) {
				$message = sprintf( __( 'Message was not sent: %s', WPAUTOTERMS_SLUG ), $this->_contact->error_message() );
			}
		}
		$result = empty( $message );
		if ( $result ) {
			$message = __( 'Message was sent.', WPAUTOTERMS_SLUG );
		}
		$ret = array(
			'message' => $message,
			'sent' => $result,
		);
		if ( $admin_post ) {
			if ( ! $result ) {
				$ret['site_name'] = $site_name;
				$ret['site_url'] = $site_url;
				$ret['email'] = $email;
				$ret['text'] = $text;
				$ret['site_info'] = $site_info;
			}
			set_transient( $this->_transient_name(), $ret, static::TRANSIENT_EXPIRATION );
			wp_redirect( wp_get_referer() );
		} else {
			wp_send_json( $ret );
		}
	}

	protected function _transient_name() {
		return 'wpautoterms_send_message_' . $this->name();
	}

	public function get_data() {
		if ( empty( $this->_data ) ) {
			$this->_data = get_transient( $this->_transient_name() );
			if ( ! empty( $this->_data ) ) {
				delete_transient( $this->_transient_name() );
			}
		}

		return $this->_data;
	}
}
