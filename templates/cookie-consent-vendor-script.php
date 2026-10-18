<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The name is printed inside HTML comments: escape it and keep "--" out of it
$vendor_script_name = empty( $vendor_script_name ) ? '' : preg_replace( '/-(?=-)/', '- ', esc_html( $vendor_script_name ) );

?>

<?php if ( ! empty( $vendor_script_name ) ) {
	echo "<!-- Cookie Consent by TermsFeed https://www.TermsFeed.com - $vendor_script_name -->\n";
} ?>
<?php if ( ! empty( $vendor_script_code ) ) {
	echo "$vendor_script_code";
} ?>
<?php if ( ! empty( $vendor_script_name ) ) {
	echo "<!-- End of Cookie Consent by TermsFeed https://www.TermsFeed.com - $vendor_script_name -->\n";
} ?>