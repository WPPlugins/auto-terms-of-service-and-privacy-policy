<?php

namespace wpautoterms\admin\page;


use wpautoterms\admin\action\Send_Message;

class Help extends Base {
	/**
	 * @var Send_Message
	 */
	public $action;

	public function enqueue_scripts() {
		parent::enqueue_scripts();
		wp_enqueue_script( 'jquery-ui-accordion' );
		wp_enqueue_style( 'wpautoterms-page-help', WPAUTOTERMS_PLUGIN_URL . 'css/page-help.css', array(), WPAUTOTERMS_VERSION );
		wp_enqueue_style( WPAUTOTERMS_SLUG . '_jquery_ui_structure', WPAUTOTERMS_PLUGIN_URL . 'css/jquery-ui.structure.css', array(), WPAUTOTERMS_VERSION );
		wp_enqueue_style( WPAUTOTERMS_SLUG . '_jquery_ui_theme', WPAUTOTERMS_PLUGIN_URL . 'css/jquery-ui-themes/base/theme.css', array(), WPAUTOTERMS_VERSION );
		wp_enqueue_style( WPAUTOTERMS_SLUG . '_jquery_ui_accordion', WPAUTOTERMS_PLUGIN_URL . 'css/jquery-ui-accordion.css', array( 'wp-jquery-ui-dialog' ), WPAUTOTERMS_VERSION );
		wp_enqueue_script( WPAUTOTERMS_SLUG . '_contact_form', WPAUTOTERMS_PLUGIN_URL . 'js/contact-form.js',
			array( 'underscore', 'wp-util', WPAUTOTERMS_JS_BASE ), WPAUTOTERMS_VERSION, true );
		$site_info = $this->action->site_info();
		// NOTE: the page is open to legal page editors, only administrators may see the active plugins and PHP extensions.
		if ( ! current_user_can( 'manage_options' ) ) {
			$site_info[ Send_Message::SITE_INFO_EXTENDED ] = $site_info[ Send_Message::SITE_INFO_SHORT ];
		}
		wp_localize_script( WPAUTOTERMS_SLUG . '_contact_form', 'wpautotermsContact', array(
			'siteInfo' => $site_info
		) );
	}
}
