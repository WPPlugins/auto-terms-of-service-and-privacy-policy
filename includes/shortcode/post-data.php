<?php

namespace wpautoterms\shortcode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Post_Data extends Post_Base {
	protected $_data;
	/**
	 * Post fields being rendered, e.g. a title containing [wpautoterms page_title] refers to itself.
	 */
	protected static $_rendering = array();

	public function __construct( $name, $data ) {
		parent::__construct( $name );
		$this->_data = $data;
	}

	protected function handle_post( $post, $values, $content ) {
		$name = $this->_data;
		if ( ! isset( $post->$name ) ) {
			return '';
		}

		$key = $post->ID . ':' . $name;
		if ( isset( static::$_rendering[ $key ] ) ) {
			return '';
		}
		static::$_rendering[ $key ] = true;
		$ret = do_shortcode( $post->$name );
		unset( static::$_rendering[ $key ] );

		return $ret;
	}

}
