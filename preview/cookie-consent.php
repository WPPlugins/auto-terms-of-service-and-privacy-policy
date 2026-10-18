<?php
// Printed by CookieConsent_Customization::render_preview() for logged-in users who can edit the plugin pages

use wpautoterms\frontend\cookie_consent\Cookie_Consent;
use wpautoterms\frontend\cookie_consent\Cookie_Consent_Main;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$custom_css = get_option( WPAUTOTERMS_OPTION_PREFIX . 'cc_custom_css' );
$preview_data = array(
	'custom_css'               => is_string( $custom_css ) ? \wpautoterms\frontend\Styles::custom_css( $custom_css ) : '',
	'cookie_consent_url'       => Cookie_Consent::get_cc_url(),
	'configuration_parameters' => Cookie_Consent_Main::_get_configuration_parameters( array( 'demo' => 'true' ) ),
);
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport"
	      content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
	<meta http-equiv="X-UA-Compatible" content="ie=edge">
	<title>Cookie Consent preview</title>
	<style type="text/css">
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";
            background-color: #fff;
        }
	</style>
	<script src="<?php echo esc_url( $preview_data['cookie_consent_url'] ); ?>" id='wpautoterms_js_cookie_consent-js'></script>
	<?php if ( ! empty( $preview_data['configuration_parameters'] ) && ( $callbacks_script = Cookie_Consent_Main::callbacks_script( $preview_data['configuration_parameters'] ) ) !== '' ) { ?>
	<script type="text/javascript">
<?php echo $callbacks_script; ?>

	</script>
	<?php } ?>
	<script type="text/javascript">
        // The saved configuration; the Customization page posts its unsaved form fields, which are applied over it
        var savedConfig = <?php echo empty( $preview_data['configuration_parameters'] ) ? '{"demo": "true"}' : $preview_data['configuration_parameters']['config']; ?>;
        <?php echo Cookie_Consent_Main::apply_callbacks_script( 'savedConfig' ); ?>


        document.addEventListener('DOMContentLoaded', function () {
            cookieconsent.run(Object.assign({}, savedConfig));
        });

        var clearData = () => {
            return new Promise((resolve, reject) => {
                // Clone the container
                var container = document.getElementById("container");
                var cloned_container = container.cloneNode(true);

                // Remove all DOM data & append the container again
                document.body.innerHTML = '';
                document.body.appendChild(cloned_container);

                // Clear the preferencesCenterContainer to avoid having multiple preferences center tags
                if (window.cookieconsent && window.cookieconsent.cookieConsentObject) {
                    window.cookieconsent.cookieConsentObject.preferencesCenterContainer = null;
                }

                resolve(true);
            })

        }

        // The Callbacks field holds JavaScript code, run here as on the website; invalid code is left out as there
        var parseCallbacks = (code) => {
            try {
                var callbacks = new Function('var callbacks = ' + code + '\n;return callbacks;')();
                return callbacks && typeof callbacks === 'object' ? callbacks : undefined;
            } catch (e) {
                return undefined;
            }
        }

        var previewConfig = (fields) => {
            var config = Object.assign({}, savedConfig);
            Object.keys(fields).forEach((key) => {
                if (key !== 'callbacks') {
                    config[key] = fields[key];
                }
            });
            // As on save, the page load consent levels follow a changed consent type
            if (fields.consent_type && fields.consent_type !== savedConfig.consent_type) {
                config.page_load_consent_levels = fields.consent_type === 'implied' ?
                    ["strictly-necessary", "functionality", "tracking", "targeting"] : ["strictly-necessary"];
            }
            if (typeof fields.callbacks === 'string') {
                delete config.callbacks;
                if (fields.callbacks.trim() !== '') {
                    var callbacks = parseCallbacks(fields.callbacks);
                    if (callbacks) {
                        config.callbacks = callbacks;
                    }
                }
            }
            config.demo = 'true';
            return config;
        }

        var initialize = (data) => {
            clearData().then((result) => {
                cookieconsent.run(previewConfig(data))
            })
        }

        window.onmessage = function (e) {
            // Only the Customization page that frames this preview; it has the same origin, see preview_url()
            if (e.source === window.parent && e.origin === window.location.origin && e.data && e.data.demo) {
                initialize(e.data)
            }
        }

	</script>
	<?php if ( ! empty( $preview_data['custom_css'] ) ): ?>
	<style>
<?php echo $preview_data['custom_css']; ?>
	</style>
	<?php endif; ?>
</head>
<body>
<div id="container">
	<h2>This is a preview page.</h2>
	<p>
		You can click "OK" or "I agree". Change your cookies preferences through the Preferences Center:
	</p>
	<p>
		<button id="open_preferences_center" class="btn-outline">Open Preferences Center</button>
	</p>
</div>

</body>
</html>