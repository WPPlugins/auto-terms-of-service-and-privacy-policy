<?php

namespace wpautoterms\admin\action;

use wpautoterms\Action_Base;
use wpautoterms\frontend\notice\Update_Notice;
use wpautoterms\Updated_Posts;

class Check_Updates extends Action_Base {
	public $message;
	public $message_multiple;
	public $cookie_prefix;
	public $duration;

	protected function _handle( $admin_post ) {
		if ( $admin_post ) {
			wp_die( 'Not supported.' );
		}
		// A cached page may have been generated while the kit was enabled, or for a logged-out visitor, so the page's
		// own "disable" flag does not apply the kit's settings here (D7).
		$option = WPAUTOTERMS_OPTION_PREFIX . Update_Notice::ID;
		if ( ! get_option( $option ) || ( is_user_logged_in() && get_option( $option . '_disable_logged' ) == 'yes' ) ) {
			wp_send_json( array( 'data' => array() ) );
		}
		$posts = new Updated_Posts( $this->duration, $this->cookie_prefix, $this->message, $this->message_multiple );
		$posts->fetch_posts();
		$ret = array( 'data' => $posts->transform() );
		wp_send_json( $ret );
	}
}
