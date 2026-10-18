<?php

namespace wpautoterms\shortcode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Post_Titles extends Sub_Shortcode {

	public function handle( $values, $content ) {
		global $wpautoterms_posts;
		if ( empty( $wpautoterms_posts ) ) {
			return '';
		}

		$titles = array();
		foreach ( $wpautoterms_posts as $post ) {
			$titles[] = esc_html( $post->post_title );
		}

		if ( count( $titles ) > 1 ) {
			$last = array_pop( $titles );

			/* translators: %1$s is a comma-separated list of page titles, %2$s is the last page title */
			return sprintf( __( '%1$s and %2$s', WPAUTOTERMS_SLUG ), join( ', ', $titles ), $last );
		}

		return join( ', ', $titles );
	}

}
