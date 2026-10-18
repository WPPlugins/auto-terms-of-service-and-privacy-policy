<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

include __DIR__ . DIRECTORY_SEPARATOR . 'select-option.php';
// NOTE: not $classes, the select may be hidden until its script fills it (wpautoterms-hidden), the hint is not.
echo '<p class="wpautoterms-shortcode-option"><small>' . __( 'Shortcode:', WPAUTOTERMS_SLUG ) . '' .
     ' [wpautoterms ' . esc_html( substr( $name, strlen( WPAUTOTERMS_OPTION_PREFIX ) ) ) . ']</small></p>';