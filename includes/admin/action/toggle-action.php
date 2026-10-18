<?php

namespace wpautoterms\admin\action;

use wpautoterms\Action_Base;
use wpautoterms\admin\Menu;

class Toggle_Action extends Action_Base {
	protected $_option_name;

	public function set_option_name( $name ) {
		$this->_option_name = $name;
	}

	/**
	 * Kits are enabled from the Compliance Kits settings page, require the same capability as the page.
	 *
	 * @return string
	 */
	public function capability() {
		return Menu::settings_capability();
	}

	protected function _handle( $admin_post ) {
		$option = ! (bool) get_option( $this->_option_name, false );
		update_option( $this->_option_name, $option );
		wp_send_json( array(
				'enabled' => $option ? 1 : 0
			)
		);
	}
}