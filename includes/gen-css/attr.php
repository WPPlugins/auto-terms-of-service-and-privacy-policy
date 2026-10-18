<?php

namespace wpautoterms\gen_css;

class Attr {
	const TYPE_BG_COLOR = 'bg_color';
	const TYPE_FONT = 'font';
	const TYPE_FONT_SIZE = 'font_size';
	const TYPE_LINKS_COLOR = 'links_color';
	const TYPE_TEXT_ALIGN = 'text_align';
	const TYPE_TEXT_COLOR = 'text_color';

	protected static $_attrs = array(
		Attr::TYPE_BG_COLOR => 'background-color',
		Attr::TYPE_FONT => 'font-family',
		Attr::TYPE_FONT_SIZE => 'font-size',
		Attr::TYPE_LINKS_COLOR => 'color',
		Attr::TYPE_TEXT_ALIGN => 'text-align',
		Attr::TYPE_TEXT_COLOR => 'color',
	);

	protected $_important;
	protected $_prefix;
	protected $_type;

	public function __construct( $prefix, $type, $important = false ) {
		$this->_prefix = $prefix;
		$this->_type = $type;
		$this->_important = $important;
	}

	public function text() {
		$value = get_option( $this->_prefix . '_' . $this->_type );
		// NOTE: empty values, "0" included, mean the default style.
		if ( empty( $value ) ) {
			return '';
		}
		$value = static::sanitize_value( $value );
		if ( '' === $value ) {
			return '';
		}

		return static::$_attrs[ $this->_type ] . ':' . $value . ( $this->_important ? ' !important' : '' ) . ';';
	}

	/**
	 * Keeps a single declaration value, dropping anything that could end the declaration, rule or style tag.
	 *
	 * @param mixed $value
	 *
	 * @return string
	 */
	public static function sanitize_value( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = (string) $value;
		do {
			$prev = $value;
			$value = str_replace( array( '<', '>', '{', '}', ';', '/*', '*/' ), '', $value );
		} while ( $prev !== $value );

		$value = trim( preg_replace( '/[\x00-\x1f\x7f]+/', ' ', $value ) );

		return static::_balance( $value );
	}

	/**
	 * Drops a dangling escape and closes an unterminated string, "(" or "[": each would swallow the declaration end,
	 * and with it the rest of the style element (e.g. a font size "calc(12px + .5vw").
	 *
	 * @param string $value
	 *
	 * @return string
	 */
	protected static function _balance( $value ) {
		$ret = '';
		$quote = '';
		$closers = array();
		$len = strlen( $value );
		for ( $i = 0; $i < $len; ++ $i ) {
			$c = $value[ $i ];
			if ( '\\' === $c ) {
				if ( $i + 1 < $len ) {
					$ret .= $c . $value[ ++ $i ];
				}
				continue;
			}
			if ( '' !== $quote ) {
				if ( $quote === $c ) {
					$quote = '';
				}
			} elseif ( '"' === $c || "'" === $c ) {
				$quote = $c;
			} elseif ( '(' === $c ) {
				$closers[] = ')';
			} elseif ( '[' === $c ) {
				$closers[] = ']';
			} elseif ( ')' === $c || ']' === $c ) {
				if ( empty( $closers ) ) {
					// NOTE: a closer without its opener is dropped.
					continue;
				}
				// NOTE: as in CSS, a closer of another kind inside a block does not end it.
				if ( end( $closers ) === $c ) {
					array_pop( $closers );
				}
			}
			$ret .= $c;
		}

		return $ret . $quote . implode( '', array_reverse( $closers ) );
	}
}
