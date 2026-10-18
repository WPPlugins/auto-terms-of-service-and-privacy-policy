<?php

namespace wpautoterms\frontend;

use wpautoterms\shortcode\Post_Content;

class Endorsements {
	const ID = 'endorsements';

	public function __construct( ) {

		// NOTE: priority 11, after core's do_shortcode() (added earlier at 11): the message is expanded here once,
		// a second pass would run an escaped shortcode such as [[wpautoterms site_name]].
		add_action( 'the_content', array( $this, 'append_disclaimer' ), 11 );
	}

	public function append_disclaimer( $content ) {
		if ( ! is_singular( 'post' ) ) {
			return $content;
		}
		// NOTE: a legal page embedded with [wpautoterms page="..."] is filtered with "the_content" too.
		if ( Post_Content::is_rendering() ) {
			return $content;
		}
		// NOTE: excerpts (related posts, meta descriptions) and other posts shown on the page are filtered with "the_content" too
		if ( doing_filter( 'get_the_excerpt' ) || doing_filter( 'wp_trim_excerpt' ) ) {
			return $content;
		}
		$post = get_post();
		if ( empty( $post ) || (int) $post->ID !== (int) get_queried_object_id() ) {
			return $content;
		}
		if ( ! get_option( WPAUTOTERMS_OPTION_PREFIX . static::ID )) {
			return $content;
		}
		$when = get_option( WPAUTOTERMS_OPTION_PREFIX . static::ID . '_when' );
		if ( $when == 'never' ) {
			return $content;
		}
		$where = get_option( WPAUTOTERMS_OPTION_PREFIX . static::ID . '_where' );
		if ( $when == 'if_tag' ) {
			$tag = get_option( WPAUTOTERMS_OPTION_PREFIX . static::ID . '_tag' );
			$tags = wp_get_object_terms( $post->ID, 'post_tag' );
			if ( is_wp_error( $tags ) ) {
				return $content;
			}
			$tags = array_map( function ( $x ) {
				return $x->term_id;
			}, $tags );
			if ( ! in_array( $tag, $tags ) ) {
				return $content;
			}
		}
		$message = get_option( WPAUTOTERMS_OPTION_PREFIX . static::ID . '_message' );
		$message = \wpautoterms\print_template( static::ID, array(
			'message' => do_shortcode( $message )
		), true );
		$message = Styles::print_styles( static::ID, static::css_class_id(), true ) . $message;
		if ( $where == Container_Constants::LOCATION_BOTTOM ) {
			return $content . $message;
		}

		return $message . $content;
	}

	public static function css_class_id() {
		return 'wpautoterms-' . static::ID;
	}
}