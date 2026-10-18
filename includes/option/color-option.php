<?php

namespace wpautoterms\option;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Color_Option extends Option {
	const TYPE_GENERIC = 'color-option';

	protected static function _default_template() {
		return static::TYPE_GENERIC;
	}

	function sanitize( $input ) {
		if ( ! is_string( $input ) ) {
			return '';
		}
		// NOTE: #rgb or #rrggbb, as the color picker saves it.
		$color = sanitize_hex_color( trim( $input ) );

		return is_string( $color ) ? $color : '';
	}
}
