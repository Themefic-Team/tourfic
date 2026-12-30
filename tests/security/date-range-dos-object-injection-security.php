<?php
/**
 * Regression checks for two Patchstack reports against Tourfic <= 3.0.7 and their siblings:
 *
 * 1. Denial of Service: a visitor date such as "2030-01-12 +999999999 days" (or a huge plain range)
 *    reached strtotime()/DateTime and was walked one day at a time.
 * 2. PHP Object Injection: stored listing meta was passed to unserialize() without allowed_classes.
 *
 * Run from the Tourfic Free plugin root (Tourfic Pro checks run when it sits next to it):
 * php tests/security/date-range-dos-object-injection-security.php
 */

if ( 'cli' === PHP_SAPI && ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
}
defined( 'ABSPATH' ) || exit;

$root     = dirname( __DIR__, 2 );
$pro_root = dirname( $root ) . '/tourfic-pro';

function tf_dos_poi_assert( $condition, $message ) {
	if ( ! $condition ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI-only test diagnostics.
		echo "FAIL: {$message}\n";
		exit( 1 );
	}
}

function tf_dos_poi_read( $file ) {
	tf_dos_poi_assert( is_readable( $file ), "Missing fixture: {$file}" );

	return str_replace( "\r\n", "\n", file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
}

/** Return the source of a function or method (first match), braces balanced. */
function tf_dos_poi_function_source( $source, $name ) {
	$matched = preg_match( '/((public|private|protected)\s+)?(static\s+)?function\s+' . preg_quote( $name, '/' ) . '\s*\(/', $source, $matches, PREG_OFFSET_CAPTURE );
	tf_dos_poi_assert( 1 === $matched, "Function {$name} not found." );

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
	tf_dos_poi_assert( false, "Function {$name} is not closed." );
}

// Minimal WordPress stand-ins so the helpers can run in the CLI.
if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook, $value ) {
		return $value;
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $value ) {
		return trim( preg_replace( '/[\r\n\t ]+/', ' ', wp_strip_all_tags( (string) $value ) ) );
	}
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $value ) {
		return strip_tags( (string) $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
	}
}
if ( ! function_exists( 'tourfic_tour_get_user_date_format' ) ) {
	function tourfic_tour_get_user_date_format() {
		return $GLOBALS['tf_dos_poi_user_format'] ?? 'Y/m/d';
	}
}

/*
 * ---------------------------------------------------------------------------
 * 1. Denial of Service: shared date helpers (inc/functions.php).
 * ---------------------------------------------------------------------------
 */
$functions = tf_dos_poi_read( $root . '/inc/functions.php' );
$helpers   = array(
	'tourfic_max_date_range_days',
	'tourfic_max_date_years_ahead',
	'tourfic_extract_date_token',
	'tourfic_date_token_timestamp',
	'tourfic_is_safe_date_range',
	'tourfic_split_date_range',
	'tourfic_split_date_range_parts',
);
$code = '';
foreach ( $helpers as $helper ) {
	$code .= tf_dos_poi_function_source( $functions, $helper ) . "\n";
}
eval( $code ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test loads the plugin's own helper source.

// The reported payload: the relative offset is dropped and the request finishes at once.
$started = microtime( true );
$parts   = tourfic_split_date_range( '2030-01-10 - 2030-01-12 +999999999 days' );
tf_dos_poi_assert( array( '2030-01-10', '2030-01-12' ) === $parts, 'Relative offset must be stripped from the end date.' );
tf_dos_poi_assert( microtime( true ) - $started < 0.5, 'Splitting a hostile range must be instant.' );
tf_dos_poi_assert( array( '2030-01-10', '2030-01-12' ) === tourfic_split_date_range( '2030-01-10 +999999999 days - 2030-01-12' ), 'Relative offset must be stripped from the start date.' );

// Huge plain ranges and far-future dates are refused for visitor input.
tf_dos_poi_assert( array( '', '' ) === tourfic_split_date_range( '0001/01/01 - 9999/12/31' ), 'Huge visitor range must be refused.' );
tf_dos_poi_assert( array( '', '' ) === tourfic_split_date_range( '2030/01/01 - 2033/01/01' ), 'Range over the 730-day limit must be refused.' );
tf_dos_poi_assert( array( '', '' ) === tourfic_split_date_range( '9999/12/30 - 9999/12/31' ), 'Date far in the future must be refused.' );
tf_dos_poi_assert( array( '', '' ) === tourfic_split_date_range( 'tomorrow +5 days' ), 'Text without a calendar date must be refused.' );
tf_dos_poi_assert( array( '', '' ) === tourfic_split_date_range( '2030/02/30 - 2030/03/02' ), 'Impossible calendar date must be refused.' );

// Existing behaviour for real dates is unchanged.
$near = gmdate( 'Y' ) + 1;
tf_dos_poi_assert( array( "{$near}/01/10", "{$near}/01/12" ) === tourfic_split_date_range( "{$near}/01/10 - {$near}/01/12" ), 'Canonical range must be unchanged.' );
tf_dos_poi_assert( array( "10.01.{$near}", "12.01.{$near}" ) === tourfic_split_date_range( "10.01.{$near} - 12.01.{$near}" ), 'd.m.Y range must be unchanged.' );
tf_dos_poi_assert( array( "{$near}/01/10", "{$near}/01/12" ) === tourfic_split_date_range( "{$near}/01/10 — {$near}/01/12" ), 'Locale separator must still work.' );
tf_dos_poi_assert( array( "{$near}/01/10", "{$near}/01/10" ) === tourfic_split_date_range( "{$near}/01/10" ), 'Single date as range must be unchanged.' );
tf_dos_poi_assert( array( "{$near}/01/10", '' ) === tourfic_split_date_range( "{$near}/01/10", false ), 'Single date without range must be unchanged.' );
tf_dos_poi_assert( array( "January 10, {$near}", "January 12, {$near}" ) === tourfic_split_date_range( "January 10, {$near} - January 12, {$near}" ), 'Textual dates must still be accepted.' );
tf_dos_poi_assert( array( '', '' ) === tourfic_split_date_range( '' ), 'Empty input must give empty dates.' );

// d/m/Y sites: day-first reading is used for the span check.
$GLOBALS['tf_dos_poi_user_format'] = 'd/m/Y';
tf_dos_poi_assert( array( "01/02/{$near}", "05/02/{$near}" ) === tourfic_split_date_range( "01/02/{$near} - 05/02/{$near}" ), 'd/m/Y range must be accepted.' );
$GLOBALS['tf_dos_poi_user_format'] = 'Y/m/d';

// Administrator-saved ranges (tour availability) may opt out of the length limit.
tf_dos_poi_assert( array( '2030/01/01', '2035/12/31' ) === tourfic_split_date_range( '2030/01/01 - 2035/12/31', true, false ), 'Owner ranges must keep their full length.' );

// The night count that replaced iterator_count() matches the old DatePeriod walk.
foreach ( array( array( '2030/01/10', '2030/01/12' ), array( '2030/01/10', '2030/01/10' ), array( '2030/01/10', '2030/01/11' ), array( '2030/03/25', '2030/04/02' ), array( '2030/10/20', '2030/11/05' ) ) as $pair ) {
	list( $in, $out ) = $pair;
	$old    = iterator_count( new DatePeriod( new DateTime( gmdate( 'Y/m/d', strtotime( $in . ' +1 day' ) ) . ' 00:00' ), new DateInterval( 'P1D' ), new DateTime( $out . ' 23:59' ) ) );
	$nights = max( 0, (int) round( ( strtotime( $out ) - strtotime( $in ) ) / DAY_IN_SECONDS ) );
	tf_dos_poi_assert( $old === $nights, "Night count mismatch for {$in} - {$out}: {$old} vs {$nights}." );
}

/*
 * ---------------------------------------------------------------------------
 * 1b. Denial of Service: every entry point that walks a visitor range is bounded.
 * ---------------------------------------------------------------------------
 */
$hotel    = tf_dos_poi_read( $root . '/inc/Classes/Hotel/Hotel.php' );
$callback = tf_dos_poi_function_source( $hotel, 'tf_room_availability_callback' );
tf_dos_poi_assert( false === strpos( $callback, 'iterator_count' ), 'Room availability must not count nights with iterator_count().' );
tf_dos_poi_assert( false !== strpos( $callback, 'tourfic_max_date_range_days()' ), 'Room availability must cap the stay length.' );
tf_dos_poi_assert( strpos( $callback, 'wp_send_json_error' ) < strpos( $callback, 'new \\DatePeriod' ), 'Room availability must reject bad dates before any DatePeriod.' );
$airport = tf_dos_poi_function_source( $hotel, 'tf_hotel_airport_service_callback' );
tf_dos_poi_assert( false !== strpos( $airport, 'Booking_Validation::dates( $check_in, $check_out )' ), 'Airport service must validate the stay.' );

$validation = tf_dos_poi_read( $root . '/inc/Classes/Woocommerce/Booking_Validation.php' );
tf_dos_poi_assert( false !== strpos( tf_dos_poi_function_source( $validation, 'dates' ), 'tourfic_max_date_range_days()' ), 'Cart date validation must cap the range.' );
tf_dos_poi_assert( false !== strpos( tf_dos_poi_read( $root . '/inc/Classes/Woocommerce/Booking_Context.php' ), "\$rule['check_out'] ?? null, true, 0 )" ), 'Owner rate rules must keep their full length.' );

$offline = tf_dos_poi_read( $root . '/inc/App/Without_Payment/Hotel_Offline_Booking.php' );
tf_dos_poi_assert( strpos( $offline, 'Booking_Validation::dates( $check_in, $check_out )' ) < strpos( $offline, 'new \\DatePeriod' ), 'Offline booking must validate before walking the stay.' );

$car = tf_dos_poi_function_source( tf_dos_poi_read( $root . '/inc/Classes/Car_Rental/Pricing.php' ), 'get_duration_data' );
tf_dos_poi_assert( false !== strpos( $car, 'tourfic_max_date_range_days()' ), 'Car rental duration must be capped.' );

$backend = tf_dos_poi_read( $root . '/inc/Core/TF_Backend_Booking.php' );
tf_dos_poi_assert( false !== strpos( tf_dos_poi_function_source( $backend, 'validate_date_range' ), 'date_range_too_long' ), 'Backend booking must cap the range.' );
tf_dos_poi_assert( false !== strpos( tf_dos_poi_function_source( $backend, 'sanitize_request_value' ), 'date_range_too_long' ), 'Backend booking date_range fields must be capped.' );

$options = tf_dos_poi_read( $root . '/inc/Admin/TF_Options/TF_Options.php' );
tf_dos_poi_assert( false !== strpos( tf_dos_poi_function_source( $options, 'tf_add_hotel_room_availability' ), 'tf_availability_range_too_long' ), 'Room availability editor must cap the range.' );
tf_dos_poi_assert( false !== strpos( tf_dos_poi_function_source( $options, 'tf_add_apartment_availability' ), 'tf_availability_range_too_long' ), 'Apartment availability editor must cap the range.' );

tf_dos_poi_assert( false !== strpos( tf_dos_poi_read( $root . '/inc/Classes/Tour/Tour.php' ), 'tourfic_split_date_range( $range, true, false )' ), 'Tour availability ranges must be read without the visitor limit.' );

/*
 * ---------------------------------------------------------------------------
 * 2. PHP Object Injection: Helper::tf_data_types() never creates objects.
 * ---------------------------------------------------------------------------
 */
class Tf_Dos_Poi_Wakeup_Probe {
	public static $woke = false;
	public function __wakeup() {
		self::$woke = true;
	}
}

$helper_source = tf_dos_poi_read( $root . '/inc/Classes/Helper.php' );
eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test loads the plugin's own helper source.
	'class Tf_Dos_Poi_Helper {' . "\n"
	. str_replace( 'static function tf_data_types', 'public static function tf_data_types', tf_dos_poi_function_source( $helper_source, 'tf_data_types' ) ) . "\n"
	. tf_dos_poi_function_source( $helper_source, 'tf_strip_objects' ) . "\n"
	. tf_dos_poi_function_source( $helper_source, 'tf_protect_listing_meta' ) . "\n}"
);
// tf_data_types() calls self::tf_strip_objects(), which resolves inside the test class.

$probe = serialize( new Tf_Dos_Poi_Wakeup_Probe() ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
tf_dos_poi_assert( array() === Tf_Dos_Poi_Helper::tf_data_types( $probe ), 'A serialized object must decode to an empty array.' );
tf_dos_poi_assert( false === Tf_Dos_Poi_Wakeup_Probe::$woke, '__wakeup() must never run.' );

$nested = Tf_Dos_Poi_Helper::tf_data_types( 'a:2:{s:4:"type";s:4:"free";s:1:"o";' . $probe . '}' );
tf_dos_poi_assert( array( 'type' => 'free' ) === $nested, 'Objects nested in arrays must be removed.' );
tf_dos_poi_assert( false === Tf_Dos_Poi_Wakeup_Probe::$woke, '__wakeup() must never run for nested objects.' );

$report_payload = 'O:11:"ArrayObject":4:{i:0;i:0;i:1;a:1:{s:25:"airport_pickup_price_type";s:4:"free";}i:2;a:0:{}i:3;N;}';
tf_dos_poi_assert( array() === Tf_Dos_Poi_Helper::tf_data_types( $report_payload ), 'The reported ArrayObject payload must not be honoured.' );

// Normal option data still decodes.
$plain = array( 'airport_pickup_price_type' => 'by_person', 'airport_service_fee_adult' => '10' );
tf_dos_poi_assert( $plain === Tf_Dos_Poi_Helper::tf_data_types( serialize( $plain ) ), 'Plain serialized arrays must still decode.' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
tf_dos_poi_assert( $plain === Tf_Dos_Poi_Helper::tf_data_types( $plain ), 'Arrays must pass through unchanged.' );

// Listing option meta keys are protected from the core Custom Fields form.
$protect = new Tf_Dos_Poi_Helper();
foreach ( array( 'tf_hotels_opt', 'tf_room_opt', 'tf_tours_opt', 'tf_apartment_opt', 'tf_carrental_opt' ) as $key ) {
	tf_dos_poi_assert( true === $protect->tf_protect_listing_meta( false, $key, 'post' ), "{$key} must be protected meta." );
}
tf_dos_poi_assert( false === $protect->tf_protect_listing_meta( false, 'my_custom_field', 'post' ), 'Other keys must keep their protection state.' );
tf_dos_poi_assert( false !== strpos( $helper_source, "add_filter( 'is_protected_meta', array( \$this, 'tf_protect_listing_meta' ), 10, 3 );" ), 'The protected meta filter must be registered.' );

// Airport handler accepts only a viewable hotel and its own room.
tf_dos_poi_assert( false !== strpos( $airport, "Helper::tf_can_view_listing( \$hotel_id, 'tf_hotel' )" ), 'Airport handler must require a tf_hotel the visitor may view.' );

/*
 * ---------------------------------------------------------------------------
 * 2b. PHP Object Injection: no unserialize() without allowed_classes anywhere.
 * ---------------------------------------------------------------------------
 */
function tf_dos_poi_php_files( $dir ) {
	$files = array();
	$iter  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $iter as $file ) {
		$path = str_replace( '\\', '/', $file->getPathname() );
		if ( '.php' !== substr( $path, -4 ) || preg_match( '#/(vendor|node_modules|tests)/#', $path ) ) {
			continue;
		}
		$files[] = $path;
	}

	return $files;
}

$scan_roots = array( $root );
if ( is_dir( $pro_root ) ) {
	$scan_roots[] = $pro_root;
}
foreach ( $scan_roots as $scan_root ) {
	foreach ( tf_dos_poi_php_files( $scan_root ) as $file ) {
		$source = tf_dos_poi_read( $file );
		tf_dos_poi_assert( 0 === preg_match( '/(?<![\w>:])maybe_unserialize\s*\(/', $source ), "maybe_unserialize() can create objects: {$file}" );
		if ( preg_match_all( '/(?<![\w>:$])unserialize\s*\(/', $source, $calls, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $calls[0] as $call ) {
				$statement = substr( $source, $call[1], strpos( $source, ';', strpos( $source, ')', $call[1] ) ) - $call[1] );
				tf_dos_poi_assert( false !== strpos( $statement, 'allowed_classes' ), "unserialize() without allowed_classes in {$file}" );
			}
		}
	}
}

/*
 * ---------------------------------------------------------------------------
 * 3. Tourfic Pro.
 * ---------------------------------------------------------------------------
 */
if ( is_dir( $pro_root ) ) {
	foreach ( array( 'TF_FD_Apartment_Rest_API.php', 'TF_FD_Hotel_Rest_API.php', 'TF_FD_Room_Rest_API.php' ) as $file ) {
		$source = tf_dos_poi_read( $pro_root . '/inc/frontend-dashboard/classes/' . $file );
		tf_dos_poi_assert( false !== strpos( $source, 'tourfic_extract_date_token( $check_in )' ), "{$file} must strip relative date offsets." );
		tf_dos_poi_assert( false !== strpos( $source, 'tourfic_max_availability_range_days' ), "{$file} must cap the availability range." );
	}

	$hotel_booking = tf_dos_poi_read( $pro_root . '/inc/frontend-dashboard/classes/TF_FD_Hotel_Backend_Booking_Rest_API.php' );
	foreach ( array( 'tf_fd_available_hotel', 'tf_fd_available_hotel_room_and_service_type', 'tf_fd_available_hotel_room_number', 'tf_fd_hotel_add_booking' ) as $method ) {
		tf_dos_poi_assert( false !== strpos( tf_dos_poi_function_source( $hotel_booking, $method ), 'tf_fd_bounded_dates' ), "{$method} must validate its dates." );
	}

	$pro_functions = tf_dos_poi_read( $pro_root . '/inc/functions.php' );
	tf_dos_poi_assert( false !== strpos( tf_dos_poi_function_source( $pro_functions, 'tf_pro_data_types' ), 'Helper::tf_data_types( $var )' ), 'tf_pro_data_types() must use the hardened decoder.' );
}

echo "PASS: date range DoS and PHP object injection regression checks\n";
