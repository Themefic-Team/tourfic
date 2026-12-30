<?php
/**
 * Regression checks for the guest checkout stored XSS class (CVE-2026-129330) and its siblings.
 *
 * sanitize_text_field() keeps "< span class=… data-…>", and wp_kses_post() rebuilds it into a
 * live element. These checks make sure guest/customer values are escaped as text wherever they
 * are printed, and that the JS gadgets only act on the plugin's own elements.
 *
 * Run from the Tourfic Free plugin root (Tourfic Pro checks run when it sits next to it):
 * php tests/security/guest-input-stored-xss-security.php
 */

if ( 'cli' === PHP_SAPI && ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
}
defined( 'ABSPATH' ) || exit;

$root     = dirname( __DIR__, 2 );
$pro_root = dirname( $root ) . '/tourfic-pro';

function tf_guest_xss_assert( $condition, $message ) {
	if ( ! $condition ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI-only test diagnostics.
		echo "FAIL: {$message}\n";
		exit( 1 );
	}
}

function tf_guest_xss_read( $file ) {
	tf_guest_xss_assert( is_readable( $file ), "Missing fixture: {$file}" );

	return file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
}

function tf_guest_xss_method_source( $source, $method ) {
	$matched = preg_match( '/(public|private|protected)?\s*static\s+function\s+' . preg_quote( $method, '/' ) . '\s*\(/', $source, $matches, PREG_OFFSET_CAPTURE );
	tf_guest_xss_assert( 1 === $matched, "Method {$method} not found." );

	$start = $matches[0][1];
	$brace = strpos( $source, '{', $start );
	$depth = 0;
	for ( $i = $brace, $length = strlen( $source ); $i < $length; $i++ ) {
		if ( '{' === $source[ $i ] ) {
			$depth++;
		} elseif ( '}' === $source[ $i ] ) {
			$depth--;
			if ( 0 === $depth ) {
				return substr( $source, $start, $i - $start + 1 );
			}
		}
	}
	tf_guest_xss_assert( false, "Method {$method} is not closed." );
}

// Minimal stand-ins so the helper methods can run without WordPress.
if ( ! function_exists( 'absint' ) ) {
	function absint( $value ) {
		return abs( (int) $value );
	}
}

/* ---------------------------------------------------------------------------------------------
 * Helper behaviour.
 * ------------------------------------------------------------------------------------------- */
$helper = tf_guest_xss_read( $root . '/inc/Classes/Helper.php' );
eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- CLI test: runs the real helper bodies in isolation.
	'class TF_Guest_XSS_Helper_Under_Test {'
	. tf_guest_xss_method_source( $helper, 'tf_clean_contact_details' )
	. tf_guest_xss_method_source( $helper, 'tf_sanitize_age_list' )
	. '}'
);

$payload = '< span class="tf-date-picker" data-prev-arrow="&lt;img src=x onerror=alert(1)&gt;" >Wren';
$cleaned = TF_Guest_XSS_Helper_Under_Test::tf_clean_contact_details( $payload );
tf_guest_xss_assert( false === strpos( $cleaned, '<' ), 'tf_clean_contact_details() must drop "< span" constructs.' );
tf_guest_xss_assert( 'a < 5' === TF_Guest_XSS_Helper_Under_Test::tf_clean_contact_details( 'a < 5' ), 'Plain "<" in text must be kept.' );

tf_guest_xss_assert( '5,7' === TF_Guest_XSS_Helper_Under_Test::tf_sanitize_age_list( '5,7' ), 'Valid ages must be kept.' );
tf_guest_xss_assert( '0' === TF_Guest_XSS_Helper_Under_Test::tf_sanitize_age_list( '0' ), 'Age 0 must be kept.' );
tf_guest_xss_assert( '3,9' === TF_Guest_XSS_Helper_Under_Test::tf_sanitize_age_list( array( '3', '9' ) ), 'Array ages must be joined.' );
tf_guest_xss_assert( '' === TF_Guest_XSS_Helper_Under_Test::tf_sanitize_age_list( $payload ), 'Markup in children ages must be dropped.' );
tf_guest_xss_assert( '4' === TF_Guest_XSS_Helper_Under_Test::tf_sanitize_age_list( '4,< span class="tips" data-tip="x">' ), 'Only numeric ages survive.' );

tf_guest_xss_assert( false !== strpos( $helper, 'function tf_untrusted_html_kses' ), 'Strict allow-list helper is missing.' );
$allow_list = tf_guest_xss_method_source( $helper, 'tf_untrusted_html_kses' );
foreach ( array( "'class'", "'id'", "'style'", "'data-" ) as $forbidden_attribute ) {
	tf_guest_xss_assert( false === strpos( $allow_list, $forbidden_attribute ), "Strict allow-list must not allow {$forbidden_attribute}." );
}

/* ---------------------------------------------------------------------------------------------
 * children_ages is digits-only on every hotel entry point.
 * ------------------------------------------------------------------------------------------- */
foreach ( array(
	'/inc/functions/woocommerce/wc-hotel.php',
	'/inc/Classes/Hotel/Hotel.php',
	'/inc/App/Without_Payment/Hotel_Offline_Booking.php',
) as $file ) {
	$source = tf_guest_xss_read( $root . $file );
	tf_guest_xss_assert( 0 === preg_match( "/\\\$children_ages\s*=.*sanitize_text_field\(\s*wp_unslash\(\s*\\\$_POST\['children_ages'\]/", $source ), "{$file}: children_ages must not be free text." );
	tf_guest_xss_assert( false !== strpos( $source, "tf_sanitize_age_list( wp_unslash( \$_POST['children_ages'] )" ), "{$file}: children_ages must use tf_sanitize_age_list()." );
}

/* ---------------------------------------------------------------------------------------------
 * Admin booking list and e-mails print booking values as text.
 * ------------------------------------------------------------------------------------------- */
$booking_details = tf_guest_xss_read( $root . '/inc/Core/TF_Booking_Details.php' );
tf_guest_xss_assert( false !== strpos( $booking_details, "esc_html( \$customer_name ) . '<br>'" ), 'Booking list customer name must be escaped.' );
tf_guest_xss_assert( false !== strpos( $booking_details, "esc_html_e( 'Guest', 'tourfic' )" ), 'Guest orders must not be labelled Administrator.' );

$emails = tf_guest_xss_read( $root . '/inc/Admin/Emails/TF_Handle_Emails.php' );
tf_guest_xss_assert( false !== strpos( $emails, 'private function email_text(' ), 'E-mail text escaper is missing.' );
tf_guest_xss_assert( 0 === preg_match( "/<\/strong> ' \. \\\$order_items\['[a-z_]+'\];/", $emails ), 'Offline e-mail booking values must be escaped.' );
tf_guest_xss_assert( false === strpos( $emails, "'</strong>: ' . \$meta_data['value']" ), 'E-mail item meta values must be escaped.' );

/* ---------------------------------------------------------------------------------------------
 * Enquiries.
 * ------------------------------------------------------------------------------------------- */
$enquiry = tf_guest_xss_read( $root . '/inc/Core/Enquiry.php' );
tf_guest_xss_assert( false === strpos( $enquiry, 'wp_kses_post( $body )' ), 'Vendor enquiry mail body must be escaped text.' );
tf_guest_xss_assert( false !== strpos( $enquiry, "'tf_kses_untrusted_html'" ), 'Customer enquiry responses must use the strict allow-list.' );

/* ---------------------------------------------------------------------------------------------
 * REST: dashboard HTML fields.
 * ------------------------------------------------------------------------------------------- */
$rest = tf_guest_xss_read( $root . '/inc/Classes/REST_API/TF_Booking_Rest_API.php' );
tf_guest_xss_assert( false !== strpos( $rest, 'esc_url( get_the_permalink( $order[\'post_id\'] ) )' ), 'REST post_name URL must be escaped.' );
tf_guest_xss_assert( false !== strpos( $rest, 'esc_html( get_the_title( $order[\'post_id\'] ) )' ), 'REST post_name title must be escaped.' );

/* ---------------------------------------------------------------------------------------------
 * JS gadgets (source and built files).
 * ------------------------------------------------------------------------------------------- */
foreach ( array(
	'/sass/app/js/free/hotel.js',
	'/sass/app/js/free/tourfic.js',
	'/assets/app/js/tourfic-scripts.js',
	'/assets/app/js/tourfic-scripts.min.js',
	'/sass/admin/js/free/booking-details.js',
	'/assets/admin/js/tourfic-admin-scripts.js',
	'/assets/admin/js/tourfic-admin-scripts.min.js',
) as $file ) {
	$js = tf_guest_xss_read( $root . $file );
	tf_guest_xss_assert( 0 === preg_match( '/[\'"]\.tf-date-picker[\'"]\)\.each\(/', $js ), "{$file}: flatpickr must only target input.tf-date-picker." );
}

foreach ( array( '/sass/admin/js/free/enquiry-details.js', '/assets/admin/js/tourfic-admin-scripts.js', '/assets/admin/js/tourfic-admin-scripts.min.js' ) as $file ) {
	$js = tf_guest_xss_read( $root . $file );
	tf_guest_xss_assert( false === strpos( $js, 'window.location.href = viewUrl;' ) && false === strpos( $js, 'a&&(window.location.href=a)' ), "{$file}: view-url must be origin checked." );
	tf_guest_xss_assert( false !== strpos( $js, 'window.location.origin' ), "{$file}: view-url origin check missing." );
}

foreach ( array( '/sass/admin/js/free/booking-details.js', '/assets/admin/js/tourfic-admin-scripts.js', '/assets/admin/js/tourfic-admin-scripts.min.js' ) as $file ) {
	$js = tf_guest_xss_read( $root . $file );
	tf_guest_xss_assert( 0 === preg_match( '/\(([\'"])\.tf-order-payment-status[^\'"]*\1\)\.select2\(/', $js ), "{$file}: select2 must target select elements only." );
	tf_guest_xss_assert( false !== strpos( $js, 'select.tf-order-payment-status' ), "{$file}: select2 select-only selector missing." );
}

/* ---------------------------------------------------------------------------------------------
 * Tourfic Pro (optional).
 * ------------------------------------------------------------------------------------------- */
if ( is_dir( $pro_root ) ) {
	$qr = tf_guest_xss_read( $pro_root . '/inc/functions/functions_qr_code.php' );
	tf_guest_xss_assert( false === strpos( $qr, '$tf_result_val = implode(",", $visitor->$keys );' ), 'Pro QR PDF traveler arrays must be escaped.' );
	tf_guest_xss_assert( false !== strpos( $qr, 'esc_html( $visitor->tf_full_name )' ), 'Pro QR PDF traveler name must be escaped.' );

	$register = tf_guest_xss_read( $pro_root . '/inc/classes/class-register.php' );
	tf_guest_xss_assert( false === strpos( $register, 'implode( "|", $_POST[' ), 'Pro registration checkbox values must be sanitized.' );

	$users = tf_guest_xss_read( $pro_root . '/inc/frontend-dashboard/classes/TF_FD_User_Rest_API.php' );
	tf_guest_xss_assert( false === strpos( $users, 'implode( "|", $request[ $field[\'reg-field-name\'] ] )' ), 'Pro dashboard checkbox values must be sanitized.' );

	$pro_booking = tf_guest_xss_read( $pro_root . '/inc/frontend-dashboard/classes/TF_FD_Booking_Rest_API.php' );
	tf_guest_xss_assert( false !== strpos( $pro_booking, 'tf_fd_sanitize_visitor_details( $visitorDetails )' ), 'Pro visitor details update must be sanitized.' );
	tf_guest_xss_assert( false !== strpos( $pro_booking, 'esc_html( get_the_title( $order[\'post_id\'] ) )' ), 'Pro post_name title must be escaped.' );

	$pro_enquiry = tf_guest_xss_read( $pro_root . '/inc/frontend-dashboard/classes/TF_FD_Enquiry_Rest_API.php' );
	tf_guest_xss_assert( false !== strpos( $pro_enquiry, 'tf_fd_sanitize_enquiry_reply( $reply )' ), 'Pro enquiry replies must be sanitized before dangerouslySetInnerHTML.' );
}

echo "PASS: guest input stored XSS regression checks\n";
