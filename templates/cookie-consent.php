<?php

use \wpautoterms\frontend\cookie_consent\Cookie_Consent_Main;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>

<?php if ( ! empty( $custom_css ) ) {
	echo <<<EOT
<style id="termsfeed-autoterms-cookie-consent-style">
/* TermsFeed AutoTerms (WP AutoTerms) plugin */
$custom_css
</style>
EOT;
} ?>

<!-- Cookie Consent by TermsFeed https://www.TermsFeed.com -->
<?php if ( ! empty( $configuration_parameters ) && ( $callbacks_script = Cookie_Consent_Main::callbacks_script( $configuration_parameters ) ) !== '' ) { ?>
<script type="text/javascript" charset="UTF-8" id="termsfeed-autoterms-cookie-consent-callbacks">
<?php echo $callbacks_script; ?>

</script>
<?php } ?>
<script type="text/javascript" charset="UTF-8" id="termsfeed-autoterms-cookie-consent-script">
(function () {
	function wpautotermsRunCookieConsent() {
	<?php if ( ! empty( $configuration_parameters ) ) {
		echo "\t" . 'var config = ' . $configuration_parameters['config'] . ";\n\t\t";
		echo Cookie_Consent_Main::apply_callbacks_script( 'config' ) . "\n\t\t";
		echo "cookieconsent.run(config);\n";
	} ?>
	}
	// NOTE: delay / defer JS plugins may run this script after DOMContentLoaded has already fired.
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', wpautotermsRunCookieConsent);
	} else {
		wpautotermsRunCookieConsent();
	}
})();
</script>

<noscript>Free cookie consent management tool by <a href="https://www.termsfeed.com/">TermsFeed</a></noscript>
<!-- End Cookie Consent by TermsFeed https://www.TermsFeed.com -->

<?php Cookie_Consent_Main::show_vendor_scripts(); ?>
