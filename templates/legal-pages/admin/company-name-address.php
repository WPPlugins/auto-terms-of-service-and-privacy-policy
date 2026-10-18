<?php

use wpautoterms\admin\form\Section;
use wpautoterms\admin\Options;

// Company name and address default to the blog name, so only other values count as configured company details.
$wpautoterms_plain = function ( $value ) {
    $charset = get_bloginfo( 'charset' );
    $value = sanitize_text_field( html_entity_decode( (string) $value, ENT_QUOTES, $charset ) );

    return trim( html_entity_decode( $value, ENT_QUOTES, $charset ) );
};
$wpautoterms_not_company = array(
    $wpautoterms_plain( get_option( 'blogname' ) ),
    $wpautoterms_plain( Options::get_option( Options::SITE_NAME ) ),
);
$wpautoterms_is_business = false;
foreach ( array( Options::COMPANY_NAME, Options::COMPANY_ADDRESS ) as $wpautoterms_option ) {
    $wpautoterms_value = $wpautoterms_plain( Options::get_option( $wpautoterms_option, true ) );
    if ( '' !== $wpautoterms_value && ! in_array( $wpautoterms_value, $wpautoterms_not_company, true ) ) {
        $wpautoterms_is_business = true;
        break;
    }
}
$wpautoterms_entity_types = array(
    'business' => __('I\'m a business', WPAUTOTERMS_SLUG),
    'individual' => __('I\'m an individual', WPAUTOTERMS_SLUG),
);
$wpautoterms_entity_type = $wpautoterms_is_business ? 'business' : 'individual';
// The address defaults to the blog name, which is never an address: the field starts blank then.
$wpautoterms_company_address = $wpautoterms_plain( Options::get_option( Options::COMPANY_ADDRESS, true ) );
if ( in_array( $wpautoterms_company_address, $wpautoterms_not_company, true ) ) {
    $wpautoterms_company_address = '';
}
?>

<?php Section::begin('entity_type_section', __('Entity type', WPAUTOTERMS_SLUG)); ?>
<ul class="legal-pages-form-radio">
    <?php foreach ( $wpautoterms_entity_types as $wpautoterms_type => $wpautoterms_label ) { ?>
        <li><input type="radio" name="entity_type" id="<?php echo esc_attr( 'entity_type_' . $wpautoterms_type ); ?>"
                   value="<?php echo esc_attr( $wpautoterms_type ); ?>"<?php checked( $wpautoterms_entity_type, $wpautoterms_type ); ?> />
            <label for="<?php echo esc_attr( 'entity_type_' . $wpautoterms_type ); ?>"><?php echo esc_html( $wpautoterms_label ); ?></label></li>
    <?php } ?>
</ul>
<?php Section::end(); ?>

<?php Section::begin('company_name_section', __('What is the name of the business?', WPAUTOTERMS_SLUG)); ?>
    <p class="text-muted text-small text-note">Leave blank if website is not operated by a registered entity (i.e. Corporation, Limited Liability Company, Non-profit, Partnership, Sole Proprietor)</p>
    <input type="text" name="company_name" class="regular-text" value="<?php echo do_shortcode('[wpautoterms company_name]'); ?>" placeholder="Enter your company name" />
<?php Section::end(); ?>

<?php Section::begin('company_address_section', __('What is the address of the business? ', WPAUTOTERMS_SLUG)); ?>
    <p class="text-muted text-small text-note">Leave blank if website is not operated by a registered entity (i.e. Corporation, Limited Liability Company, Non-profit, Partnership, Sole Proprietor)</p>
    <input type="text" name="company_address" class="regular-text" value="<?php echo esc_attr( $wpautoterms_company_address ); ?>" placeholder="Enter your company address" />
<?php Section::end(); ?>

<script>
wpAutoTermsDomReady(function() {
    // Handle entity type selection
    var entityTypeRadios = document.getElementsByName('entity_type');
    var companyNameSection = document.getElementById('company_name_section');
    var companyAddressSection = document.getElementById('company_address_section');

    function updateCompanySections() {
        var selectedValue = '';
        for (var i = 0; i < entityTypeRadios.length; i++) {
            if (entityTypeRadios[i].checked) {
                selectedValue = entityTypeRadios[i].value;
                break;
            }
        }

        if (companyNameSection && companyAddressSection) {
            if (selectedValue === 'business') {
                companyNameSection.style.display = 'block';
                companyAddressSection.style.display = 'block';
            } else {
                companyNameSection.style.display = 'none';
                companyAddressSection.style.display = 'none';
            }
        }
    }

    // Add change event listeners to radio buttons
    for (var i = 0; i < entityTypeRadios.length; i++) {
        entityTypeRadios[i].addEventListener('change', updateCompanySections);
    }

    // Set initial state, the default entity type is checked on the server
    updateCompanySections();
});
</script>