<?php

namespace wpautoterms\option;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Choices_Option extends Option {
	protected $_values;
	protected $_allow_empty = false;

	const TYPE_SELECT = 'select-option';

	protected static function _default_template() {
		return static::TYPE_SELECT;
	}

	public function set_values( $values ) {
		$this->_values = $values;
	}

	/**
	 * Whether no value may be saved, e.g. no state for a country without states.
	 */
	public function set_allow_empty( $allow_empty ) {
		$this->_allow_empty = $allow_empty;
	}

	protected function _template_args() {
		$args = parent::_template_args();
		$args['values'] = $this->_values;

		return $args;
	}

	function sanitize( $input ) {
		if ( $this->_allow_empty && ( $input === null || $input === '' ) ) {
			return '';
		}
		if ( ! is_scalar( $input ) || ! isset( $this->_values[ $input ] ) ) {
			$k = array_keys( $this->_values );

			return trim( reset( $k ) );
		}

		return $input;
	}
}
