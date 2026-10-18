<?php

namespace wpautoterms\admin\form;

use wpautoterms\Countries;
use wpautoterms\cpt\CPT;

class Legal_Page {
	protected $_id;
	protected $_title;
	protected $_page_title;
	protected $_description;

	protected $_wizard;
	protected $_hidden;
	protected $_dependencies;

	/**
	 * Legal_Page constructor.
	 *
	 * @param $id
	 * @param $title string: wizard and listing title.
	 * @param $description
	 * @param $page_title string: generated page title.
	 */
	public function __construct( $id, $title, $description, $page_title ) {
		$this->_id = $id;
		$this->_title = $title;
		$this->_page_title = $page_title;
		$this->_description = $description;
		add_action( 'save_post', array( $this, 'save_post' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	public function id() {
		return $this->_id;
	}

	public function page_title() {
		return $this->_page_title;
	}

	public function title() {
		return $this->_title;
	}

	public function description() {
		return $this->_description;
	}

	protected function _generate_wizard() {
		if ( $this->_wizard !== null ) {
			return;
		}
		Section::init();
		$this->_wizard = $this->_wizard_text() . \wpautoterms\print_template( WPAUTOTERMS_LEGAL_PAGES_DIR . 'common',
				array( 'page' => $this ), true );
		$this->_hidden = Section::get_start_hidden();
		$this->_dependencies = Section::get_dependencies();
	}

	protected function _wizard_text() {
		return \wpautoterms\print_template( WPAUTOTERMS_LEGAL_PAGES_DIR . 'admin/' . $this->id(),
			array( 'page' => $this ), true );
	}

	public function wizard() {
		$this->_generate_wizard();

		return $this->_wizard;
	}

	public function hidden() {
		$this->_generate_wizard();

		return $this->_hidden;
	}

	public function dependencies() {
		$this->_generate_wizard();

		return $this->_dependencies;
	}

	public static function sanitize( $s ) {
		if ( ! is_array( $s ) ) {
			return sanitize_text_field( $s );
		}
		$r = array();
		if ( ! empty( $s ) ) {
			foreach ( $s as $k => $v ) {
				// NOTE: forbid nested arrays
				if ( is_array( $v ) ) {
					$r[ $k ] = '';
				} else {
					$r[ $k ] = sanitize_text_field( $v );
				}
			}
		}

		return $r;
	}

	public function save_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ( CPT::type() != $post->post_type ) || ! isset( $_POST['legal_page'] ) ) {
			return;
		}
		
		// Verify nonce for security
		if ( ! isset( $_POST['legal_page_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['legal_page_nonce'] ) ), 'legal_page_' . $post_id ) ) {
			return;
		}
		
		$legal_page = sanitize_text_field( wp_unslash( $_POST['legal_page'] ) );
		if ( $this->id() !== $legal_page ) {
			return;
		}
		$cls = get_class( $this );
		$fields = array();
		foreach ( wp_unslash( $_POST ) as $k => $v ) {
			if ( is_string( $k ) && strncmp( $k, '__', 2 ) !== 0 ) {
				$fields[ $k ] = $v;
			}
		}
		$args = array_map( function ( $v ) use ( $cls ) {
			if ( $v == 'legal-page-radio-yes' ) {
				return true;
			} else {
				if ( $v == 'legal-page-radio-no' ) {
					return false;
				}
			}

			return $cls::sanitize( $v );
		}, $fields );
		// The Country definition takes names from the English country data only: posted names and unknown codes
		// are dropped, so typed text (and shortcodes) never reach it. A state must belong to the country.
		unset( $args['country_name'], $args['state_name'] );
		$names = Countries::translations( Countries::DEFAULT_LOCALE );
		if ( isset( $args['country'] ) && is_string( $args['country'] ) && isset( $names[ $args['country'] ] ) ) {
			$args['country_name'] = $names[ $args['country'] ];
			if ( isset( $args['state'] ) && is_string( $args['state'] ) && isset( $names[ $args['state'] ] ) &&
			     strpos( $args['state'], $args['country'] . '-' ) === 0 ) {
				$args['state_name'] = $names[ $args['state'] ];
			}
		}
		$content = $this->_get_content( $args );
		remove_action( 'save_post', array( $this, 'save_post' ) );
		if ( empty( $content ) ) {
			wp_delete_post( $post_id );
			wp_redirect( wp_get_referer() );
			die;
		}
		// NOTE: wp_update_post() expects slashed data, as in $_POST.
		wp_update_post( wp_slash( array(
			'ID' => $post_id,
			'post_content' => $content,
			'post_title' => $this->page_title(),
			'post_name' => $this->id(),
		) ) );
	}

	public function availability() {
		return true;
	}

	protected function _get_content( $args ) {
		return \wpautoterms\print_template( 'legal-pages/pages/' . $this->id(), $args, true );
	}

	public function enqueue_scripts( $page = '' ) {
		// NOTE: the country selector is only in the legal page wizard; every legal page adds this hook.
		if ( ! in_array( $page, array( 'post-new.php', 'post.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( empty( $screen ) || $screen->post_type !== CPT::type() ) {
			return;
		}
		Countries::enqueue_scripts();
	}
}