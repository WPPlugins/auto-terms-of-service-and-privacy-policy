<?php

namespace wpautoterms\option;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Editor_Option extends Option {

	protected $_settings;

	public function set_settings( $settings ) {
		$this->_settings = $settings;
	}

	function sanitize( $input ) {
		$input = is_scalar( $input ) ? trim( strval( $input ) ) : '';
		// NOTE: the message is printed as HTML on the frontend.
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			$input = trim( wp_kses_post( $input ) );
		}

		return $input;
	}

	function render() {
		if ( isset( $this->_settings['filters'] ) ) {
			foreach ( $this->_settings['filters'] as $v ) {
				add_filter( $v[0], $v[1] );
			}
		}
		do_action( "wpautoterms_pre_editor", $this );
		wp_editor( $this->get_value(), $this->_name, $this->_settings );
		do_action( "wpautoterms_post_editor", $this );
		if ( isset( $this->_settings['filters'] ) ) {
			foreach ( $this->_settings['filters'] as $v ) {
				remove_filter( $v[0], $v[1] );
			}
		}
	}
}
