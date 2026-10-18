<?php

namespace wpautoterms;

class Action_Base {
	const NAME = '';

	protected $_capability;
	protected $_name;
	protected $_args;
	protected $_admin_post;
	/**
	 * @var callable|string|null
	 */
	protected $_fail_handler;
	/**
	 * @var callable|null
	 */
	protected $_handler;

	protected static $_actions = array();
	protected $_skip_nonce;

	public function __construct(
		$capability, $name = '', $handler = null, $args = null, $fail_handler = null, $admin_post = false,
		$nopriv = false, $skip_nonce = false
	) {
		$this->_name = empty( $name ) ? static::NAME : $name;
		$this->_args = $args;
		$this->_handler = $handler;
		$this->_fail_handler = $fail_handler;
		$this->_capability = $capability;
		$this->_skip_nonce = $skip_nonce;
		if ( $admin_post ) {
			add_action( 'admin_post_' . $this->name(), array( $this, 'handle_post' ) );
		}
		add_action( 'wp_ajax_' . $this->name(), array( $this, 'handle' ) );
		if ( $nopriv ) {
			add_action( 'wp_ajax_nopriv_' . $this->name(), array( $this, 'handle_nopriv' ) );
		}
		static::$_actions[] = $this;
	}

	public static function actions() {
		return self::$_actions;
	}

	public function name() {
		return $this->_name;
	}

	public function capability() {
		return $this->_capability;
	}

	public function nonce() {
		return wp_create_nonce( $this->name() );
	}

	protected function _fail() {
		if ( $this->_fail_handler ) {
			if ( is_callable( $this->_fail_handler ) ) {
				$fn = $this->_fail_handler;
				$fn( $this->_args );

				return;
			}
			$msg = $this->_fail_handler;
		} else {
			$msg = '';
		}
		wp_die( $msg );
	}

	protected function _handle( $admin_post ) {
		if ( $this->_handler !== false ) {
			$fn = $this->_handler;
			$fn( $admin_post, $this->_args );
		}
	}

	public function handle_post() {
		$this->handle( true );
	}

	public function handle( $admin_post = false ) {
		$cap = $this->capability();
		if ( ! empty( $cap ) && ! current_user_can( $cap ) ) {
			$this->_fail();

			return;
		}
		if ( ! $this->_skip_nonce && ! $this->_verify_nonce( $admin_post ) ) {
			$this->_fail();

			return;
		}
		$this->_handle( $admin_post );
	}

	/**
	 * NOTE: check_admin_referer() dies on an invalid nonce, the nonce is verified directly so _fail() responds.
	 */
	protected function _verify_nonce( $admin_post ) {
		if ( ! $admin_post ) {
			return false !== check_ajax_referer( $this->name(), 'nonce', false );
		}
		$nonce = isset( $_REQUEST['nonce'] ) && is_string( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : '';

		return false !== wp_verify_nonce( $nonce, $this->name() );
	}

	public function handle_nopriv() {
		$cap = $this->capability();
		if ( ! empty( $cap ) && ! current_user_can( $cap ) ) {
			$this->_fail();

			return;
		}
		if ( ! $this->_skip_nonce && ! check_ajax_referer( $this->name(), 'nonce', false ) ) {
			$this->_fail();

			return;
		}
		$this->_handle( false );
	}

	protected static function _request_var( $name ) {
		if ( isset( $_REQUEST[ $name ] ) ) {
			return wp_slash( sanitize_text_field( wp_unslash( $_REQUEST[ $name ] ) ) );
		}

		return false;
	}
}
