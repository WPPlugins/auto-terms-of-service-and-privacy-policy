<?php

use wpautoterms\admin\form\Section;
use wpautoterms\admin\form\Controls;
?>

<?php Section::begin( 'country_name_section', __( 'Your country', WPAUTOTERMS_SLUG ) ); ?>
<select name="country" data-type="country-selector" class="wpautoterms-hidden"></select>
<?php Section::end(); ?>

<div data-type="state-row">
	<?php Section::begin( 'state_name_section', __( 'Your state', WPAUTOTERMS_SLUG ) ); ?>
    <select name="state" data-type="state-selector" class="wpautoterms-hidden"></select>
	<?php Section::end(); ?>
</div>

<script>
wpAutoTermsDomReady(function() {
    // Default to US / California only when no (or an unknown) country is set in General Settings.
    // An empty or invalid state of a valid country is replaced with the country's first state by countries.js.
    if (typeof wpautotermsCountry !== 'undefined' && (!wpautotermsCountry.country ||
        (typeof wpautotermsStates !== 'undefined' && wpautotermsStates.states &&
            !wpautotermsStates.states.hasOwnProperty(wpautotermsCountry.country)))) {
        wpautotermsCountry.country = 'US';
        wpautotermsCountry.state = 'US-CA';
    }
});
</script>