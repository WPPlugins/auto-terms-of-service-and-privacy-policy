<?php

namespace wpautoterms\shortcode;

use wpautoterms\cpt\CPT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Post_Base extends Sub_Shortcode {

	public function handle( $values, $content ) {
		$ex_values = Shortcode::expand_keys( $values );
		$k = array_keys( $ex_values );

		if ( ! empty( $k ) && is_array( $values ) && is_string( $k[0] ) && isset( $values[ $k[0] ] ) ) {
			// NOTE: WP_Query ignores an empty name and would return the newest page
			if ( ! is_scalar( $ex_values[ $k[0] ] ) || trim( (string) $ex_values[ $k[0] ] ) === '' ) {
				return '';
			}
			$post = static::find_published( (string) $ex_values[ $k[0] ] );
			if ( empty( $post ) ) {
				return '';
			}

			return $this->handle_post( $post, $values, $content );
		}
		global $wpautoterms_post;
		if ( ! empty( $wpautoterms_post ) ) {
			return $this->handle_post( $wpautoterms_post, $values, $content );
		}
		global $post;
		if ( empty( $post ) ) {
			return '';
		}

		return $this->handle_post( $post, $values, $content );
	}

	/**
	 * Finds a published legal page by its slug, or by its path ("parent/child") for a child page.
	 * NOTE: legal pages are hierarchical, so pages with different parents may share a slug: a top-level page is
	 * preferred, then the newest one.
	 *
	 * @param string $slug
	 *
	 * @return \WP_Post|null
	 */
	public static function find_published( $slug ) {
		$slug = trim( $slug, " \t\n\r\0\x0B/" );
		if ( $slug === '' ) {
			return null;
		}
		if ( strpos( $slug, '/' ) !== false ) {
			$post = get_page_by_path( $slug, OBJECT, CPT::type() );

			return ( $post instanceof \WP_Post && $post->post_status === 'publish' ) ? $post : null;
		}
		$posts = get_posts( array(
			'name'        => $slug,
			'post_status' => 'publish',
			'numberposts' => 1,
			'post_type'   => CPT::type(),
			'orderby'     => array( 'parent' => 'ASC', 'date' => 'DESC' ),
		) );

		return empty( $posts ) ? null : $posts[0];
	}

	/**
	 * @param \WP_Post $post
	 * @param array $values
	 * @param $content
	 *
	 * @return string
	 */
	abstract protected function handle_post( $post, $values, $content );
}
