<?php

namespace wpautoterms\option;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Tag_Option extends Option {

	const TYPE_GENERIC = 'tag-option';
	protected $_tags;

	protected static function _default_template() {
		return static::TYPE_GENERIC;
	}

	public function tags() {
		if ( empty( $this->_tags ) ) {
			$tags = get_terms( array(
				'taxonomy' => 'post_tag',
				'hide_empty' => false
			) );
			if ( is_array( $tags ) && count( $tags ) ) {
				$this->_tags = array_combine(
					array_map( function ( $x ) {
						return $x->term_id;
					}, $tags ),
					array_map( function ( $x ) {
						return $x->name;
					}, $tags ) );
			}
		}

		return is_array( $this->_tags ) ? $this->_tags : array();
	}

	protected function _template_args() {
		$args = parent::_template_args();
		$args['values'] = $this->tags();

		return $args;
	}

	function sanitize( $input ) {
		// NOTE: add_option() sanitizes the value update_option() already sanitized to a tag id.
		if ( is_int( $input ) || ( is_string( $input ) && preg_match( '/^\d+$/', $input ) ) ) {
			$input = intval( $input );
			$tags = $this->tags();

			return isset( $tags[ $input ] ) ? $input : 0;
		}
		if ( ! is_array( $input ) || ! isset( $input[0] ) ) {
			return 0;
		}
		$input[0] = intval( $input[0] );
		if ( isset( $input[1] ) && ! empty( $input[1] ) && ( $input[0] == 0 ) ) {
			$input = $input[1];
			$idx = array_search( $input, $this->tags() );
			if ( $idx !== false ) {
				$input = $idx;
			} else {
				$term = wp_insert_term( $input, 'post_tag' );
				if ( is_array( $term ) ) {
					$input = (int) $term['term_id'];
					// NOTE: the cached tags miss the new one, add_option() sanitizes the id a second time.
					$this->_tags = null;
				} else {
					$input = 0;
				}
			}
		} else {
			if ( isset( $input[0] ) ) {
				$input = $input[0];
				$tags = $this->tags();
				if ( ! isset( $tags[ $input ] ) ) {
					$input = 0;
				}
			} else {
				$input = 0;
			}
		}

		return $input;
	}
}
