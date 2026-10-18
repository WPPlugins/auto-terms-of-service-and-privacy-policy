<?php

namespace wpautoterms;

use wpautoterms\cpt\CPT;

class Updated_Posts {
	/**
	 * Seconds after the publish date in which a change is part of publishing, not an edit: the questionnaire saves a
	 * new page a second time from "save_post" (Legal_Page::save_post()), which can move the modified date a second on.
	 */
	const NEW_POST_SECONDS = 60;

	protected $_duration;
	protected $_posts;
	protected $_cookie_prefix;
	protected $_message;
	protected $_message_multiple;

	public function __construct( $duration, $cookie_prefix, $message, $message_multiple ) {
		$this->_duration = $duration;
		$this->_cookie_prefix = $cookie_prefix;
		$this->_message = $message;
		$this->_message_multiple = $message_multiple;
	}

	public function fetch_posts() {
		$args = array(
			'post_type' => CPT::type(),
			'post_status' => 'publish',
			'orderby' => 'post_modified',
			'numberposts' => -1,
			'date_query' => array(
				'column' => 'post_modified',
				'after' => '-' . $this->_duration . ' days',
			),
		);

		$posts = get_posts( $args );
		$this->_posts = array();
		if ( count( $posts ) ) {
			foreach ( $posts as $post ) {
				// NOTE: a scheduled page keeps the modified date of its last edit before its publish date when it is
				// published, so it is skipped too.
				if ( strtotime( $post->post_modified ) - strtotime( $post->post_date ) <= static::NEW_POST_SECONDS ) {
					continue;
				}
				$t = get_post_modified_time( get_option( 'date_format' ), false, $post, true );
				if ( ! isset( $this->_posts[ $t ] ) ) {
					$this->_posts[ $t ] = array();
				}
				$this->_posts[ $t ][] = $post;
			}
		}
	}

	public function transform() {
		$post_data = array();
		if ( empty( $this->_posts ) ) {
			return $post_data;
		}
		global $wpautoterms_post;
		global $wpautoterms_posts;
		$prev_post = $wpautoterms_post;
		$prev_posts = $wpautoterms_posts;
		foreach ( $this->_posts as $posts ) {
			$updated = array();
			$cookies = array();
			$values = array();
			foreach ( $posts as $post ) {
				$cookie_name = $this->_cookie_prefix . $post->ID;
				$modified = strtotime( $post->post_modified );
				if ( ! isset( $_COOKIE[ $cookie_name ] ) || $_COOKIE[ $cookie_name ] != $modified ) {
					$updated[] = $post;
					$cookies[] = $cookie_name;
					$values[] = $modified;
				}
			}
			if ( count( $updated ) > 0 ) {
				$wpautoterms_post = $updated[0];
				$wpautoterms_posts = $updated;
				$post_data[] = array(
					'message' => count( $updated ) > 1 ? do_shortcode( $this->_message_multiple ) :
						do_shortcode( $this->_message ),
					'cookies' => $cookies,
					'values' => $values
				);
			}
		}
		$wpautoterms_post = $prev_post;
		$wpautoterms_posts = $prev_posts;

		return $post_data;
	}

	public function posts() {
		return $this->_posts;
	}

}