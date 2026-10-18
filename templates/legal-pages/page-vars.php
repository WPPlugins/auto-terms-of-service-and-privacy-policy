<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Shared by templates/legal-pages/pages/*: resolves the wizard values used in the Definitions section.
// Wizard values that match the site options keep the dynamic shortcodes, changed ones are written as entered.
$wpautoterms_escape_value = function ( $value ) {
    // Brackets are encoded so user input can't be expanded as a shortcode when the page renders.
    return str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), $value );
};

// WordPress stores the blog name HTML-escaped ("Joe&#039;s &amp; Co") while the wizard posts the decoded text,
// so both sides are compared as decoded, whitespace-normalised plain text.
$wpautoterms_normalize_text = function ( $value ) {
    $charset = get_bloginfo( 'charset' );
    // NOTE: decoded before sanitizing too, so tags are stripped the same way as from the posted value.
    $value = sanitize_text_field( html_entity_decode( (string) $value, ENT_QUOTES, $charset ) );
    $value = html_entity_decode( $value, ENT_QUOTES, $charset );

    return trim( preg_replace( '/\s+/', ' ', $value ) );
};
// URLs are compared without the scheme, letter case and trailing slashes.
$wpautoterms_normalize_url = function ( $value ) use ( $wpautoterms_normalize_text ) {
    $value = preg_replace( '#^[a-z][a-z0-9+.\-]*:(?=//)#i', '', $wpautoterms_normalize_text( $value ) );

    return strtolower( untrailingslashit( ltrim( $value, '/' ) ) );
};

$website_name_output = '[wpautoterms site_name]';
if ( isset( $website_name ) && is_string( $website_name ) && '' !== trim( $website_name ) &&
     $wpautoterms_normalize_text( $website_name ) !== $wpautoterms_normalize_text( \wpautoterms\admin\Options::get_option( \wpautoterms\admin\Options::SITE_NAME ) ) ) {
    $website_name_output = $wpautoterms_escape_value( esc_html( trim( $website_name ) ) );
}

$website_url_link = '<a href="[wpautoterms site_url]">[wpautoterms site_url]</a>';
if ( isset( $website_url ) && is_string( $website_url ) && '' !== trim( $website_url ) &&
     $wpautoterms_normalize_url( $website_url ) !== $wpautoterms_normalize_url( \wpautoterms\admin\Options::get_option( \wpautoterms\admin\Options::SITE_URL ) ) ) {
    $website_url_link = '<a href="' . $wpautoterms_escape_value( esc_url( trim( $website_url ) ) ) . '">' .
                        $wpautoterms_escape_value( esc_html( trim( $website_url ) ) ) . '</a>';
}

if ( isset( $entity_type ) && 'individual' === $entity_type ) {
    $company_definition = 'the individual who owns and operates ' . $website_name_output;
} elseif ( isset( $company_name ) && is_string( $company_name ) && '' !== trim( $company_name ) ) {
    // The address is optional in the wizard.
    $company_definition = esc_html( trim( $company_name ) );
    if ( isset( $company_address ) && is_string( $company_address ) && '' !== trim( $company_address ) ) {
        $company_definition .= ', ' . esc_html( trim( $company_address ) );
    }
    $company_definition = $wpautoterms_escape_value( $company_definition );
} else {
    $company_definition = $website_name_output;
}

// Country and state names come from the country data (Legal_Page::save_post()); a few state names contain brackets.
$country_definition = isset( $country_name ) && is_string( $country_name ) ? esc_html( $country_name ) : '';
if ( isset( $state_name ) && is_string( $state_name ) && '' !== $state_name ) {
    $country_definition = esc_html( $state_name ) . ( '' !== $country_definition ? ', ' . $country_definition : '' );
}
$country_definition = $wpautoterms_escape_value( $country_definition );

// Contact details are only published for the contact methods that are ticked: the wizard posts the hidden fields too.
$wpautoterms_contact_methods = isset( $company_contact ) && is_array( $company_contact ) ? $company_contact : array();
foreach ( array( 'email' => 'Email', 'link' => 'Link', 'phone' => 'Phone', 'address' => 'Address' ) as $wpautoterms_suffix => $wpautoterms_method ) {
    $wpautoterms_var = 'company_contact_' . $wpautoterms_suffix;
    if ( ! in_array( $wpautoterms_method, $wpautoterms_contact_methods, true ) || ! isset( $$wpautoterms_var ) || ! is_string( $$wpautoterms_var ) ) {
        $$wpautoterms_var = '';
    }
    // The templates print these with esc_html(), which keeps the entities: a typed [shortcode] is not expanded.
    $$wpautoterms_var = $wpautoterms_escape_value( trim( $$wpautoterms_var ) );
}
$copyright_policy_agent_email = isset( $copyright_policy_agent_email ) && is_string( $copyright_policy_agent_email ) ?
    $wpautoterms_escape_value( trim( $copyright_policy_agent_email ) ) : '';
