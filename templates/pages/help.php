<?php

use wpautoterms\admin\Options;
use wpautoterms\cpt\CPT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * @var $page \wpautoterms\admin\page\Help
 */
$current_user = wp_get_current_user();
// NOTE: stored site names may be HTML-escaped (e.g. the default blogname), decode them for attributes and mailto.
$site_name = wp_specialchars_decode( (string) Options::get_option( Options::SITE_NAME ), ENT_QUOTES );
$site_url = wp_specialchars_decode( (string) Options::get_option( Options::SITE_URL ), ENT_QUOTES );
$email = $current_user->user_email;
?>
<div class="wrap">
    <h2><?php echo esc_html( $page->title() ); ?></h2>

    <div id="wpautoterms_notice"></div>

    <div id="poststuff">
        <div class="wpautoterms-help-page-container">
            <div data-type="accordion" class="wpautoterms-help-page-help">
				<?php
				include "help-q-a.php";
				?>
            </div>

            <div class="wpautoterms-help-page-form-button">
                <span class="wpautoterms-help-page-no-answer-text"><?php _e( 'Couldn\'t find your answer?', WPAUTOTERMS_SLUG ); ?></span>
                <input type="button" id="wpautoterms_contact_button" class="button button-primary"
                       value="<?php _e( 'Send us a message', WPAUTOTERMS_SLUG ); ?>">
            </div>

            <div id="wpautoterms_form_container" class="wpautoterms-help-page-form">
                <h3>
                    <?php _e( 'Send Us a Message', WPAUTOTERMS_SLUG ); ?>
                    <a href="#" id="wpautoterms_form_container_hide">
                        <small class="wpautoterms-small"><?php esc_html_e( 'hide', WPAUTOTERMS_SLUG ); ?></small>
                    </a>
                </h3>

                <p>In order to troubleshoot any issues you may have with the plugin <strong>please help us by sending us the following information in an email.</strong><br />The more information we have the better we can help.</p>
                <ul>
                    <li>
                        <p>&#x25fb; If it's a server error, please send us the <strong>error_log</strong> file.</p>
                    </li>
                    <li>
                        <p>&#x25fb; Attach full-page screenshots showing the error. Please send full-page screenshots.</p>
                    </li>
                    <li>
                        <p>&#x25fb; Copy-paste the <strong>"Site information"</strong> from below. Add it in a .txt file and attach it or copy-paste it in the email.</p>
                        <div class="ui-accordion">
                            <textarea name="wpautoterms_site_information" id="wpautoterms_site_information"
                                      cols="30" rows="10" data-site-name="<?php echo esc_attr( $site_name ); ?>" data-site-url="<?php echo esc_attr( $site_url ); ?>" data-email="<?php echo esc_attr( $email ); ?>">
                            </textarea>
                            <small><span id="wpautoterms_copy_site_information">Copy to clipboard</span></small>
                        </div>
                    </li>
                </ul>
                <p><strong>Send your bug report and the above information to <a href="<?php echo esc_url( 'mailto:office@termsfeed.com?subject=' . rawurlencode( 'Issue report from ' . $site_name . ' (' . $site_url . ')' ) ); ?>">office@termsfeed.com</a></strong></p>

            </div>
        </div>
    </div>

</div>
