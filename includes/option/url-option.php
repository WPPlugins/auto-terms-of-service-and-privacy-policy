<?php

namespace wpautoterms\option;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Url_Option extends Text_Option {

	/**
	 * The value is printed in links, so only http(s) URLs are kept. A URL without a scheme gets "http://".
	 */
	public function sanitize( $input ) {
		$input = parent::sanitize( $input );

		return $input === '' ? '' : esc_url_raw( $input, array( 'http', 'https' ) );
	}
}
