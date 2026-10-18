<?php

namespace wpautoterms\shortcode;

use wpautoterms\cpt\CPT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Post_Content extends Post_Base {

	protected static $_lock = false;

	/**
	 * Whether a legal page is being rendered into another post, see Endorsements::append_disclaimer().
	 */
	public static function is_rendering() {
		return static::$_lock;
	}

	protected function handle_post( $post, $values, $content ) {
		if ( static::$_lock ) {
			return '';
		}
		// NOTE: without a page slug the fallback is the current post, which may be the post this shortcode is in.
		$current = get_post();
		if ( $post->post_type !== CPT::type() || ( ! empty( $current ) && $current->ID === $post->ID ) ) {
			return '';
		}
		if ( post_password_required( $post ) ) {
			return __( 'Password required.', WPAUTOTERMS_SLUG );
		}
		static::$_lock = true;
		// NOTE: shortcodes inside the embedded page (e.g. last_updated_date) refer to that page, not the host post.
		global $wpautoterms_post;
		$prev_post = $wpautoterms_post;
		$wpautoterms_post = $post;
		// NOTE: "the_content" runs the shortcodes, a second pass would run the escaped ones, e.g. [[wpautoterms page_title]].
		$ret = apply_filters( 'the_content', $post->post_content );
		$wpautoterms_post = $prev_post;

		static::$_lock = false;

		return $ret;
	}
}
