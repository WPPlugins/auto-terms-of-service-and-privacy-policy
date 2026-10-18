<?php

namespace wpautoterms\shortcode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Url_Option extends Option {

	/**
	 * Printed in href attributes of the legal pages, a value stored before it was sanitized as a URL may be any text.
	 */
	public function handle( $values, $content ) {
		return esc_url( call_user_func( $this->_options, $this->name() ), array( 'http', 'https' ) );
	}
}
