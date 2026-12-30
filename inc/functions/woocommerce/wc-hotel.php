<?php
defined( 'ABSPATH' ) || exit;

use Tourfic\Classes\Room\Room;
use Tourfic\Classes\Room\Availability;
use Tourfic\Classes\Hotel\Pricing;
use Tourfic\Classes\Helper;
use Tourfic\Classes\Woocommerce\Booking_Validation;
use Tourfic\Classes\Woocommerce\Booking_Context;

/**
 * Hotel booking ajax function
 *
 * @since 2.2.0
 */
add_action( 'wp_ajax_tourfic_hotel_booking', 'tourfic_hotel_booking_callback' );
add_action( 'wp_ajax_nopriv_tourfic_hotel_booking', 'tourfic_hotel_booking_callback' );

function tourfic_hotel_booking_callback() {

	// Check nonce security
	if ( ! isset( $_POST['tf_room_booking_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tf_room_booking_nonce'] ) ), 'check_room_booking_nonce' ) ) {
		return;
	}

	// Declaring errors & hotel data array
	$response     = [];
	$tf_room_data = [];
	/**
	 * Data from booking form
	 *
	 * With errors
	 */
	$post_id   = Booking_Context::request( 'post_id' );
	$room_id   = Booking_Context::request( 'room_id' );
	$unique_id = isset( $_POST['unique_id'] ) ? sanitize_text_field( wp_unslash($_POST['unique_id']) ) : null;
	$option_id = isset( $_POST['option_id'] ) ? sanitize_text_field( wp_unslash($_POST['option_id']) ) : null;
	$location  = isset( $_POST['location'] ) ? sanitize_text_field( wp_unslash($_POST['location']) ) : '';
	// People number
	$adult           = isset( $_POST['adult'] ) ? intval( sanitize_text_field( wp_unslash($_POST['adult']) ) ) : '0';
	$child           = isset( $_POST['child'] ) ? intval( sanitize_text_field( wp_unslash($_POST['child']) ) ) : '0';
	// Digits only: the value is stored as WooCommerce order item meta, which is printed with wp_kses_post().
	$children_ages   = isset( $_POST['children_ages'] ) ? Helper::tf_sanitize_age_list( wp_unslash( $_POST['children_ages'] ) ) : '0'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$room_selected   = isset( $_POST['room'] ) ? intval( sanitize_text_field( wp_unslash($_POST['room']) ) ) : ( (isset($_POST["hotel_room_selected"]) && !empty($_POST["hotel_room_selected"])) ? intval( sanitize_text_field( wp_unslash($_POST['hotel_room_selected']) ) ) : 1 );
	$check_in        = isset( $_POST['check_in_date'] ) ? sanitize_text_field( wp_unslash($_POST['check_in_date']) ) : '';
	$check_out       = isset( $_POST['check_out_date'] ) ? sanitize_text_field( wp_unslash($_POST['check_out_date']) ) : '';
	$deposit         = isset( $_POST['deposit'] ) ? sanitize_text_field( wp_unslash($_POST['deposit']) ) : false;
	$airport_service = isset( $_POST['airport_service'] ) ? sanitize_text_field( wp_unslash($_POST['airport_service']) ) : '';
	$extras = isset( $_POST['extra_service'] ) ? map_deep( wp_unslash( $_POST['extra_service'] ), 'sanitize_text_field' ) : [];
	$hotel_extra_quantities = isset( $_POST['hotel_extra_quantity'] ) ? Helper::tf_sanitize_extra_quantities( map_deep( wp_unslash( $_POST['hotel_extra_quantity'] ), 'sanitize_text_field' ) ) : [];
	$booking_selection = Booking_Context::hotel( $post_id, array(
		'room_id' => $room_id, 'check_in' => $check_in, 'check_out' => $check_out, 'option_id' => $option_id,
		'adult' => Booking_Context::request( 'adult', 0 ),
		'child' => Booking_Context::request( 'child', 0 ),
		'room' => Booking_Context::request( 'room', Booking_Context::request( 'hotel_room_selected', 1 ) ),
	) );
	Booking_Context::reject( $booking_selection );
	$check_in = Booking_Validation::date( $check_in )->format( 'Y/m/d' );
	$check_out = Booking_Validation::date( $check_out )->format( 'Y/m/d' );
	$quick_checkout = !empty(Helper::tfopt( 'tf-quick-checkout' )) ? Helper::tfopt( 'tf-quick-checkout' ) : 0;
	$instantio_is_active = 0;

	if( is_plugin_active('instantio/instantio.php') ){
		$instantio_is_active = 1;
	}

	if(!empty($_POST['extras'])){
		$extras = map_deep( wp_unslash( $_POST['extras'] ), 'sanitize_text_field' );
	}

	if ( is_string( $extras ) ) {
		$extras = explode( ',', sanitize_text_field( $extras ) );
	}

	if ( is_array( $extras ) ) {
		$extras = array_map( 'sanitize_text_field', $extras );
	} else {
		$extras = [];
	}


	// Without Payment Booking Data
	$tf_without_payment_guest_info = ! empty( $_POST['guest'] ) && is_array( $_POST['guest'] ) ? map_deep( wp_unslash( $_POST['guest'] ), 'sanitize_text_field' ) : [];

	$tf_without_payment_confirmation_details = ! empty( $_POST['booking_confirm'] ) && is_array( $_POST['booking_confirm'] ) ? map_deep( wp_unslash( $_POST['booking_confirm'] ), 'sanitize_text_field' ) : array();

	$tf_without_payment_booking_fields = !empty( Helper::tfopt( 'hotel-book-confirm-field' ) ) ? Helper::tf_data_types( Helper::tfopt( 'hotel-book-confirm-field' ) ) : '';

	// Check errors
	if ( ! $check_in ) {
		$response['errors'][] = esc_html__( 'Check-in date missing.', 'tourfic' );
	}
	if ( ! $check_out ) {
		$response['errors'][] = esc_html__( 'Check-out date missing.', 'tourfic' );
	}
	if ( ! $adult ) {
		$response['errors'][] = esc_html__( 'Select Adult(s).', 'tourfic' );
	}
	if ( 0 > $adult || 0 > $child ) {
		$response['errors'][] = esc_html__( 'Guest count cannot be negative.', 'tourfic' );
	}
	if ( ! $room_selected ) {
		$response['errors'][] = esc_html__( 'Select Room(s).', 'tourfic' );
	}
	if ( 0 > $room_selected ) {
		$response['errors'][] = esc_html__( 'Room count cannot be negative.', 'tourfic' );
	}
	if ( ! $post_id ) {
		$response['errors'][] = esc_html__( 'Unknown Error! Please try again.', 'tourfic' );
	}

	/**
	 * Backend options panel data
	 *
	 * @since 2.2.0
	 */
	$product_id    = get_post_meta( $post_id, 'product_id', true );
	$post_author   = get_post_field( 'post_author', Booking_Validation::canonical( $post_id, 'tf_hotel' ) );
	$meta = Booking_Validation::product( $post_id, 'hotel' );
	Booking_Context::reject( $meta );
	$tf_booking_type = !empty($meta['booking-by']) ? $meta['booking-by'] : '1';


	$room_meta     = get_post_meta( $room_id, 'tf_room_opt', true );
	$avail_by_date = ! empty( $room_meta['avil_by_date'] ) && $room_meta['avil_by_date'];
	if ( $avail_by_date ) {
		$avail_date = ! empty( $room_meta['avail_date'] ) ? json_decode( $room_meta['avail_date'], true ) : [];
	}
	$use_explicit_availability_pricing = false;
	if ( $avail_by_date ) {
		$use_explicit_availability_pricing = Availability::has_explicit_available_rules( $avail_date );
	}
	$room_name       = get_the_title( $room_id );
	$pricing_by      = apply_filters( 'tourfic_room_pricing_mode', 1, $room_meta );
	$price_multi_day = ! empty( $room_meta['price_multi_day'] ) ? $room_meta['price_multi_day'] : false;
	$adults_per_room = empty( $adult ) ? 0 : ceil( intval( $adult ) / max( 1, intval( $room_selected ) ) );
	$childs_per_room = empty( $child ) ? 0 : ceil( intval( $child ) / max( 1, intval( $room_selected ) ) );

	if ( ! empty( $adult ) && ( empty( $room_meta['adult'] ) || intval( $room_meta['adult'] ) < $adults_per_room ) ) {
		$response['errors'][] = esc_html__( 'Total person number exceeds the selected room capacity.', 'tourfic' );
	}

	if ( ! empty( $child ) && ( empty( $room_meta['child'] ) || intval( $room_meta['child'] ) < $childs_per_room ) ) {
		$response['errors'][] = esc_html__( 'Total child number exceeds the selected room capacity.', 'tourfic' );
	}

	# Calculate night number
	if ( ! $price_multi_day ) {
		if ( $check_in && $check_out ) {
			$check_in_stt   = strtotime( $check_in );
			$check_out_stt  = strtotime( $check_out );
			$day_difference = round( ( ( $check_out_stt - $check_in_stt ) / ( 60 * 60 * 24 ) ) + 1 );
		}
	} else {
		if ( $check_in && $check_out ) {
			$check_in_stt   = strtotime( $check_in . ' +1 day' );
			$check_out_stt  = strtotime( $check_out );
			$day_difference = round( ( ( $check_out_stt - $check_in_stt ) / ( 60 * 60 * 24 ) ) + 1 );
		}
	}

	$min_stay = ! empty( $room_meta["minimum_stay_requirement"] ) ? $room_meta["minimum_stay_requirement"] : 0;
	$max_stay = ! empty( $room_meta["maximum_stay_requirement"] ) ? $room_meta["maximum_stay_requirement"] : 0;

	if ( $day_difference < $min_stay && $min_stay > 0 ) {
		if ( $max_stay == 0 ) {
			/* translators: %1$s Minimum Stay Requirement */
			$response['errors'][] = sprintf( esc_html__( 'Your Stay Requirement is Minimum %1$s Days', 'tourfic' ), $min_stay );
		} else {
			/* translators: %1$s Minimum Stay Requirement, %2$s Maximum Stay Requirement */
			$response['errors'][] = sprintf( esc_html__( 'Your Stay Requirement is Minimum %1$s Days to Maximum %2$s Days', 'tourfic' ),
				$min_stay,
				$max_stay
			);
		}
	} else if ( $day_difference > $max_stay && $max_stay > 0 ) {
		/* translators: %1$s Maximum Stay Requirement */
		$response['errors'][] = sprintf( esc_html__( 'Your Maximum Stay Requirement is %1$s Days', 'tourfic' ), $max_stay );
	}

	// Hotel Room Discount Data
	$hotel_discount_type   = ! empty( $room_meta["discount_hotel_type"] ) ? $room_meta["discount_hotel_type"] : "none";
	$hotel_discount_amount = ! empty( $room_meta["discount_hotel_price"] ) ? $room_meta["discount_hotel_price"] : 0;

	if( $pricing_by == 3 && ! $option_id ) {
		$response['errors'][] = esc_html__( 'Select Room Option.', 'tourfic' );
	}

	/**
	 * Set room availability
	 */
	$unique_id          = ! empty( $room_meta['unique_id'] ) ? $room_meta['unique_id'] : '';
	$order_ids          = ! empty( $room_meta['order_id'] ) ? $room_meta['order_id'] : '';
	$num_room_available = ! empty( $room_meta['num-room'] ) ? $room_meta['num-room'] : '1';
	$multi_by_date_ck = ! empty( $room_meta['price_multi_day'] ) ? ! empty( $room_meta['price_multi_day'] ) : false;
	$reduce_num_room    = ! empty( $room_meta['reduce_num_room'] ) ? $room_meta['reduce_num_room'] : false;
	$number_orders      = '0';
	$avil_by_date       = ! empty( $room_meta['avil_by_date'] ) ? $room_meta['avil_by_date'] : false;      // Room Available by date enabled or  not ?
	if ( $avil_by_date ) {
		$avail_date = ! empty( $room_meta['avail_date'] ) ? json_decode($room_meta['avail_date'], true) : [];
	}

	// Check availability by date option
	$tfperiod = new \DatePeriod(
		new \DateTime( $check_in . ' 00:00' ),
		new \DateInterval( 'P1D' ),
		(new \DateTime( $check_out . ' 23:59' ))
	);

	$avail_durationdate = [];
	$is_first = true;
	foreach ( $tfperiod as $date ) {
		if($multi_by_date_ck){
			if ($is_first) {
				$is_first = false;
				continue;
			}
		}
		$avail_durationdate[ $date->format( 'Y/m/d' ) ] = $date->format( 'Y/m/d' );
	}

	$original_hotel_id = Booking_Validation::canonical( $room_meta['tf_hotel'], 'tf_hotel' );
	//room inventory manage
	if ( ! empty( $order_ids ) && $reduce_num_room == true ) {

		# Get backend available date range as an array
		if ( !empty( $avil_by_date ) ) {

			$order_date_ranges = array();

			$backend_date_ranges = array();
			foreach ( $avail_date as $single_date_range ) {

				if(is_array($single_date_range) && !empty( $single_date_range["availability"] )){
					array_push( $backend_date_ranges, array( strtotime( $single_date_range["availability"]["from"] ), strtotime( $single_date_range["availability"]["to"] ) ) );
				}
			}
		}

		# Convert order ids to array
		$order_ids = explode( ',', $order_ids );
		$room_bookings_per_day = array();

		foreach ($avail_durationdate as $available_date) {
			$available_timestamp = strtotime($available_date);

			$room_booked_today = 0;

				foreach ($order_ids as $order_id) {
					$order_id = absint( $order_id );
					if ( empty( $order_id ) ) {
						continue;
					}

					# Get completed orders
					$tf_orders_select = array(
						'select' => "post_id,order_details",
						'post_type' => 'hotel',
						'where' => array(
							'ostatus'  => 'completed',
							'order_id' => $order_id,
							'post_id'  => $original_hotel_id,
						),
					);
				$tf_hotel_book_orders = Helper::tourfic_order_table_data($tf_orders_select);

				foreach ($tf_hotel_book_orders as $item) {
					$order_details = json_decode($item['order_details']);
					$order_check_in_date  = strtotime($order_details->check_in);
					$order_check_out_date = strtotime($order_details->check_out);
					$ordered_number_of_room = !empty($order_details->room) ? $order_details->room : 0;

					# Check if the order's date range overlaps with the current available date
					if($multi_by_date_ck){
						if ($order_check_in_date < $available_timestamp && $order_check_out_date >= $available_timestamp) {
							$room_booked_today += $ordered_number_of_room;
						}
					} else {
						if ($order_check_in_date <= $available_timestamp && $order_check_out_date >= $available_timestamp) {
							$room_booked_today += $ordered_number_of_room;
						}
					}
				}
			}

			# Track room availability for this specific date
			$room_bookings_per_day[$available_date] = $room_booked_today;
		}

		# Find the maximum number of rooms booked on any day within the date range
		$number_orders = !empty($room_bookings_per_day) ? max($room_bookings_per_day) : 0;

		# Calculate available rooms
		$num_room_available = $num_room_available - $number_orders;
		$num_room_available = max($num_room_available, 0);
	}

	if ( $room_selected > $num_room_available ) {

		if ( $num_room_available > 0 ) {
			$response['errors'][] = sprintf(
				/* translators: %1$s: Number of available rooms. */
				esc_html__( 'Only %1$s room(s) available for the selected date.', 'tourfic' ),
				$num_room_available
			);
		} else {
			$response['errors'][] = esc_html__( 'No rooms available for the selected date.', 'tourfic' );
		}
	}

	if ( ! Availability::check_availability( $room_id, $check_in, $check_out ) ) {
		$response['errors'][] = esc_html__( 'This room is unavailable for the selected date.', 'tourfic' );
	}

	/**
	 * If no errors then process
	 */
	if ( ! array_key_exists( 'errors', $response ) || count( $response['errors'] ) == 0 ) {

		/**
		 * Hook: tourfic_hotel_booking_after_validation
		 * Fires after validation passes and before processing the booking.
		 *
		 * @since 2.3.0
		 * @hook tourfic_hotel_booking_after_validation
		 * @param int $post_id The hotel post ID.
		 * @param int $room_id The room post ID.
		 * @param string $check_in Check-in date.
		 * @param string $check_out Check-out date.
		 * @param int $adult Number of adults.
		 * @param int $child Number of children.
		 * @param int $room_selected Number of rooms selected.
		 */
		do_action( 'tourfic_hotel_booking_after_validation', $post_id, $room_id, $check_in, $check_out, $adult, $child, $room_selected );

		if (3 == $tf_booking_type) {
			$tf_hotel_booking_fields = !empty(Helper::tfopt( 'hotel-book-confirm-field' )) ? Helper::tf_data_types(Helper::tfopt( 'hotel-book-confirm-field' )) : '';

			if(empty($tf_booking_fields)){
				$billing_details  = array(
					'billing_first_name' => isset( $tf_without_payment_confirmation_details['tf_first_name'] ) ? sanitize_text_field($tf_without_payment_confirmation_details['tf_first_name']) : '',
					'billing_last_name'  => isset( $tf_without_payment_confirmation_details['tf_last_name'] ) ? sanitize_text_field($tf_without_payment_confirmation_details['tf_last_name']) : '',
					'billing_company'    => '',
					'billing_address_1'  => isset( $tf_without_payment_confirmation_details['tf_street_address'] ) ? sanitize_text_field($tf_without_payment_confirmation_details['tf_street_address']) : '',
					'billing_address_2'  => "",
					'billing_city'       => isset( $tf_without_payment_confirmation_details['tf_town_city'] ) ? sanitize_text_field($tf_without_payment_confirmation_details['tf_town_city']) : '',
					'billing_state'      => isset( $tf_without_payment_confirmation_details['tf_state_country'] ) ? sanitize_text_field( $tf_without_payment_confirmation_details['tf_state_country'] ) : '',
					'billing_postcode'   => isset( $tf_without_payment_confirmation_details['tf_postcode'] ) ? sanitize_text_field( $tf_without_payment_confirmation_details['tf_postcode'] ) : '',
					'billing_country'    => isset( $tf_without_payment_confirmation_details['tf_country'] ) ? sanitize_text_field($tf_without_payment_confirmation_details['tf_country']) : '',
					'billing_email'      => isset( $tf_without_payment_confirmation_details['tf_email'] ) ? sanitize_email($tf_without_payment_confirmation_details['tf_email']) : '',
					'billing_phone'      => isset( $tf_without_payment_confirmation_details['tf_phone'] ) ? sanitize_text_field($tf_without_payment_confirmation_details['tf_phone']) : '',
				);
				$shipping_details  = array(
					'tf_first_name' 		=> isset( $tf_without_payment_confirmation_details['tf_first_name'] ) ? sanitize_text_field($tf_without_payment_confirmation_details['tf_first_name']) : '',
					'tf_last_name'  		=> isset( $tf_without_payment_confirmation_details['tf_last_name'] ) ? sanitize_text_field($tf_without_payment_confirmation_details['tf_last_name']) : '',
					'shipping_company'    	=> '',
					'tf_street_address'  	=> isset( $tf_without_payment_confirmation_details['tf_street_address'] ) ? sanitize_text_field($tf_without_payment_confirmation_details['tf_street_address']) : '',
					'shipping_address_2'  	=> "",
					'tf_town_city'       	=> isset( $tf_without_payment_confirmation_details['tf_town_city'] ) ? sanitize_text_field($tf_without_payment_confirmation_details['tf_town_city']) : '',
					'tf_state_country'      => isset( $tf_without_payment_confirmation_details['tf_state_country'] ) ? sanitize_text_field( $tf_without_payment_confirmation_details['tf_state_country'] ) : '',
					'tf_postcode'   		=> isset( $tf_without_payment_confirmation_details['tf_postcode'] ) ? sanitize_text_field( $tf_without_payment_confirmation_details['tf_postcode'] ) : '',
					'tf_country'    		=> isset( $tf_without_payment_confirmation_details['tf_country'] ) ? sanitize_text_field($tf_without_payment_confirmation_details['tf_country']) : '',
					'tf_email'      		=> isset( $tf_without_payment_confirmation_details['tf_email'] ) ? sanitize_email($tf_without_payment_confirmation_details['tf_email']) : '',
					'tf_phone'      		=> isset( $tf_without_payment_confirmation_details['tf_phone'] ) ? sanitize_text_field($tf_without_payment_confirmation_details['tf_phone']) : '',
				);
			} else {
				$billing_details = [];
				$shipping_details = [];

				if(!empty($tf_without_payment_confirmation_details)) {
					foreach( $tf_without_payment_confirmation_details as $key => $details ){
						if("tf_first_name"==$key){
							$billing_details['billing_first_name'] = sanitize_text_field($details);
							$shipping_details[$key] = sanitize_text_field($details);
						}else if("tf_last_name"==$key){
							$billing_details['billing_last_name'] = sanitize_text_field($details);
							$shipping_details[$key] = sanitize_text_field($details);
						}else if("tf_street_address"==$key){
							$billing_details['billing_address_1'] = sanitize_text_field($details);
							$shipping_details[$key] = sanitize_text_field($details);
						}else if("tf_town_city"==$key){
							$billing_details['billing_city'] = sanitize_text_field($details);
							$shipping_details[$key] = sanitize_text_field($details);
						}else if("tf_state_country"==$key){
							$billing_details['billing_state'] = sanitize_text_field($details);
							$shipping_details[$key] = sanitize_text_field($details);
						}else if("tf_postcode"==$key){
							$billing_details['billing_postcode'] = sanitize_text_field($details);
							$shipping_details[$key] = sanitize_text_field($details);
						}else if("tf_country"==$key){
							$billing_details['billing_country'] = sanitize_text_field($details);
							$shipping_details[$key] = sanitize_text_field($details);
						}else if("tf_email"==$key){
							$billing_details['billing_email'] = sanitize_email($details);
							$shipping_details[$key] = sanitize_email($details);
						}else if("tf_phone"==$key){
							$billing_details['billing_phone'] = sanitize_text_field($details);
							$shipping_details[$key] = sanitize_text_field($details);
						}else{
							$billing_details[$key] = $details;
							$shipping_details[$key] = $details;
						}
					}
				}
			}
		}

		// Hotel Extra
		$total_extras_title = [];
		$total_extras_price = 0;
		$hotel_extras       = apply_filters( 'tourfic_hotel_extra_meta', null, $post_id, $meta );
		if ( ! empty( $hotel_extras ) ) {
			foreach ( $extras as $key => $extra ) {
				if ( empty( $hotel_extras[ $extra ] ) ) {
					continue;
				}
				$extra_quantity = ! empty( $hotel_extra_quantities[ $key ] ) ? $hotel_extra_quantities[ $key ] : 1;
				$extra_service = Helper::tf_hotel_extras_title_price( $post_id, $adult, $child, $extra, $extra_quantity );
				$extra_price_type = ! empty( $hotel_extras[ $extra ]['price_type'] ) ? $hotel_extras[ $extra ]['price_type'] : 'fixed';
				$total_extras_title[] = 'quantity' === $extra_price_type && ! empty( $extra_service['title'] ) ? $hotel_extras[$extra]['title'] . ' (' . wp_strip_all_tags( $extra_service['title'] ) . ')' : $hotel_extras[$extra]['title'];
				$total_extras_price += $extra_service['price'];
			}
		}
		$total_extras_titles = implode(',', $total_extras_title);

		$tf_room_data['tf_hotel_data']['tourfic_booking_selection'] = $booking_selection;
		$tf_room_data['tf_hotel_data']['order_type']         = 'hotel';
		$tf_room_data['tf_hotel_data']['post_id']            = $post_id;
		$inventory_room = get_post_meta( Booking_Validation::canonical( $room_id, 'tf_room' ), 'tf_room_opt', true );
		$tf_room_data['tf_hotel_data']['unique_id'] = $inventory_room['unique_id'];
		$tf_room_data['tf_hotel_data']['option_id']          = $option_id;
		$tf_room_data['tf_hotel_data']['post_permalink']     = get_permalink( $post_id );
		$tf_room_data['tf_hotel_data']['post_author']        = $post_author;
		$tf_room_data['tf_hotel_data']['post_id']            = $post_id;
		$tf_room_data['tf_hotel_data']['location']           = $location;
		$tf_room_data['tf_hotel_data']['check_in']           = $check_in;
		$tf_room_data['tf_hotel_data']['check_out']          = $check_out;
		$tf_room_data['tf_hotel_data']['room']               = $room_selected;
		$tf_room_data['tf_hotel_data']['room_id']            = $room_id;
		$tf_room_data['tf_hotel_data']['room_name']          = $room_name;
		$tf_room_data['tf_hotel_data']['air_serivicetype']   = $airport_service;
		$tf_room_data['tf_hotel_data']['air_serivice_avail'] = $meta['airport_service'] ?? null;
		$tf_room_data['tf_hotel_data']['hotel_extra'] = $total_extras_titles;
		$tf_room_data['tf_hotel_data']['hotel_extra_price'] = $total_extras_price;

		/**
		 * Calculate Pricing
		 */
		if ( $use_explicit_availability_pricing ) {

			if ( ! $price_multi_day ) {
				if ( $check_in && $check_out ) {
					// Check availability by date option
					$period = new DatePeriod(
						new DateTime( $check_in . ' 00:00' ),
						new DateInterval( 'P1D' ),
						new DateTime( $check_out . ' 23:59' )
					);
				}
			} else {
				if ( $check_in && $check_out ) {
					$period = new DatePeriod(
						new DateTime( $check_in . ' 00:00' ),
						new DateInterval( 'P1D' ),
						new DateTime( $check_out . ' 00:00' )
					);
				}
			}

			$total_price = 0;
			foreach ( $period as $date ) {

				$available_rooms = array_values( array_filter( $avail_date, function ( $date_availability ) use ( $date ) {
					$date_availability_from = strtotime( $date_availability['check_in'] . ' 00:00' );
					$date_availability_to   = strtotime( $date_availability['check_out'] . ' 23:59' );

					return strtotime( $date->format( 'd-M-Y' ) ) >= $date_availability_from && strtotime( $date->format( 'd-M-Y' ) ) <= $date_availability_to;
				} ) );

				if ( is_iterable( $available_rooms ) && count( $available_rooms ) >= 1 ) {
					$room_price  = ! empty( $available_rooms[0]['price'] ) ? $available_rooms[0]['price'] : $room_meta['price'];
					$adult_price = ! empty( $available_rooms ) ? $available_rooms[0]['adult_price'] : $room_meta['adult_price'];
					$child_price = ! empty( $available_rooms ) ? $available_rooms[0]['child_price'] : $room_meta['child_price'];

					if ( $hotel_discount_type == "percent" ) {
						$room_price = max( 0, Pricing::apply_discount( (float) $room_price, $hotel_discount_type, (float) $hotel_discount_amount ) );
						$adult_price = max( 0, Pricing::apply_discount( (float) $adult_price, $hotel_discount_type, (float) $hotel_discount_amount ) );
						$child_price = max( 0, Pricing::apply_discount( (float) $child_price, $hotel_discount_type, (float) $hotel_discount_amount ) );
					}
					if ( $hotel_discount_type == "fixed" ) {
						$room_price = max( 0, Pricing::apply_discount( (float) $room_price, $hotel_discount_type, (float) $hotel_discount_amount ) );
						$adult_price = max( 0, Pricing::apply_discount( (float) $adult_price, $hotel_discount_type, (float) $hotel_discount_amount ) );
						$child_price = max( 0, Pricing::apply_discount( (float) $child_price, $hotel_discount_type, (float) $hotel_discount_amount ) );
					}

					if ( $pricing_by == '1' ) {
						$total_price += $room_price;

						$tf_room_data['tf_hotel_data']['adult'] = $adult;
						$tf_room_data['tf_hotel_data']['child'] = $child;
					} elseif ( $pricing_by == '2' ) {
						$total_price += ( $adult_price * $adult ) + ( $child_price * $child );

						$tf_room_data['tf_hotel_data']['adult'] = $adult . " × " . wp_strip_all_tags( wc_price( $adult_price ) );
						$tf_room_data['tf_hotel_data']['child'] = $child . " × " . wp_strip_all_tags( wc_price( $child_price ) );
					} elseif ( $pricing_by == '3' ) {
						$data          = $available_rooms[0];
						$options_count = $data['options_count'] ?? 0;
						$unique_id     = ! empty( $room_meta['unique_id'] ) ? $room_meta['unique_id'] : '';

						for ( $i = 0; $i <= $options_count - 1; $i ++ ) {
							$_option_id = $unique_id . '_' . $i;
							if ( $_option_id == $option_id ) {
								if ( $data[ 'tf_room_option_' . $i ] == '1' && $data[ 'tf_option_pricing_type_' . $i ] == 'per_room' ) {
									$room_price  = ! empty( $data[ 'tf_option_room_price_' . $i ] ) ? $data[ 'tf_option_room_price_' . $i ] : 0;
									$room_price  = Pricing::apply_discount($room_price, $hotel_discount_type, $hotel_discount_amount);
									$total_price += $room_price;
								} else if ( $data[ 'tf_room_option_' . $i ] == '1' && $data[ 'tf_option_pricing_type_' . $i ] == 'per_person' ) {
									$adult_price = ! empty( $data[ 'tf_option_adult_price_' . $i ] ) ? $data[ 'tf_option_adult_price_' . $i ] : 0;
									$child_price = ! empty( $data[ 'tf_option_child_price_' . $i ] ) ? $data[ 'tf_option_child_price_' . $i ] : 0;
									$adult_price = Pricing::apply_discount($adult_price, $hotel_discount_type, $hotel_discount_amount);
									$child_price = Pricing::apply_discount($child_price, $hotel_discount_type, $hotel_discount_amount);

									$total_price += ( $adult_price * $adult ) + ( $child_price * $child );
								}

								$tf_room_data['tf_hotel_data']['option'] = $data[ 'tf_option_title_' . $i ];
							}
						}
					}
				};

			}

			$price_total = $total_price * $room_selected;

		} else {

			if ( $pricing_by == '1' ) {

				$total_price = $room_meta['price'];

				if ( $hotel_discount_type == "percent" ) {
					$total_price = max( 0, Pricing::apply_discount( (float) $total_price, $hotel_discount_type, (float) $hotel_discount_amount ) );
				} else if ( $hotel_discount_type == "fixed" ) {
					$total_price = max( 0, Pricing::apply_discount( (float) $total_price, $hotel_discount_type, (float) $hotel_discount_amount ) );
				}

				$tf_room_data['tf_hotel_data']['adult']         = $adult;
				$tf_room_data['tf_hotel_data']['child']         = $child;
				$tf_room_data['tf_hotel_data']['children_ages'] = $children_ages;
			} elseif ( $pricing_by == '2' ) {
				$adult_price = $room_meta['adult_price'];
				$child_price = $room_meta['child_price'];

				if ( $hotel_discount_type == "percent" ) {
					$adult_price = max( 0, Pricing::apply_discount( (float) $adult_price, $hotel_discount_type, (float) $hotel_discount_amount ) );
					$child_price = max( 0, Pricing::apply_discount( (float) $child_price, $hotel_discount_type, (float) $hotel_discount_amount ) );
				} else if ( $hotel_discount_type == "fixed" ) {
					$adult_price = max( 0, Pricing::apply_discount( (float) $adult_price, $hotel_discount_type, (float) $hotel_discount_amount ) );
					$child_price = max( 0, Pricing::apply_discount( (float) $child_price, $hotel_discount_type, (float) $hotel_discount_amount ) );
				}
				$adult_price = (float) $adult_price * (int) $adult;
				$child_price = (float) $child_price * (int) $child;
				$total_price = (float) $adult_price + (float) $child_price;

				$tf_room_data['tf_hotel_data']['adult'] = $adult . " × " . wp_strip_all_tags( wc_price( $adult_price ) );
				$tf_room_data['tf_hotel_data']['child'] = $child . " × " . wp_strip_all_tags( wc_price( $child_price ) );
			} elseif ( $pricing_by == '3' ) {
				$room_options = ! empty( $room_meta['room-options'] ) ? $room_meta['room-options'] : [];
				$unique_id    = ! empty( $room_meta['unique_id'] ) ? $room_meta['unique_id'] : '';

				if ( ! empty( $room_options ) ) {
					foreach ( $room_options as $room_option_key => $room_option ) {
						$_option_id = $unique_id . '_' . $room_option_key;
						if ( $_option_id == $option_id ) {
							$option_price_type = ! empty( $room_option['option_pricing_type'] ) ? $room_option['option_pricing_type'] : 'per_room';
							if ( $option_price_type == 'per_room' ) {
								$total_price = ! empty( $room_option['option_price'] ) ? floatval( $room_option['option_price'] ) : 0;
								$total_price = Pricing::apply_discount($total_price, $hotel_discount_type, $hotel_discount_amount);
							} elseif ( $option_price_type == 'per_person' ) {
								$option_adult_price = ! empty( $room_option['option_adult_price'] ) ? floatval( $room_option['option_adult_price'] ) : 0;
								$option_child_price = ! empty( $room_option['option_child_price'] ) ? floatval( $room_option['option_child_price'] ) : 0;

								$option_adult_price = Pricing::apply_discount($option_adult_price, $hotel_discount_type, $hotel_discount_amount);
								$option_child_price = Pricing::apply_discount($option_child_price, $hotel_discount_type, $hotel_discount_amount);
								$total_price        = ( $option_adult_price * $adult ) + ( $option_child_price * $child );
							}

							$tf_room_data['tf_hotel_data']['option'] = $room_option['option_title'];
						}
					}
				}

				$tf_room_data['tf_hotel_data']['adult'] = $adult;
				$tf_room_data['tf_hotel_data']['child'] = $child;
			}

			# Multiply pricing by night number
			$price_total = $total_price * ( $room_selected * $day_difference );

		}

		# Set pricing
		$tf_room_data['tf_hotel_data']['price_total'] = $price_total;

		if ( is_user_logged_in() ) {
			$current_user = wp_get_current_user();
			// get user id
			$tf_offline_user_id = $current_user->ID;
		} else {
			$tf_offline_user_id = 0;
		}


		// Set Extra Price
		if(!empty($total_extras_price) && !empty($hotel_extra_option)){
			$tf_room_data['tf_hotel_data']['price_total'] += $total_extras_price;
		}

		# Airport Service Fee
		if ( ! empty( $tf_room_data['tf_hotel_data']['air_serivice_avail'] ) && 1 == $tf_room_data['tf_hotel_data']['air_serivice_avail'] ) {
			if ( "pickup" == $airport_service ) {
				$airport_pickup_price = ! empty( $meta['airport_pickup_price'] ) ? $meta['airport_pickup_price'] : '';
				if ( ! empty( $airport_pickup_price ) && gettype( $airport_pickup_price ) == "string" ) {
					$tf_hotel_airport_pickup_price_value = preg_replace_callback( '!s:(\d+):"(.*?)";!', function ( $match ) {
						return ( $match[1] == strlen( $match[2] ) ) ? $match[0] : 's:' . strlen( $match[2] ) . ':"' . $match[2] . '";';
					}, $airport_pickup_price );
					$airport_pickup_price                = unserialize( $tf_hotel_airport_pickup_price_value, array( 'allowed_classes' => false ) );
				}
				$tf_room_data['tf_hotel_data']['price_type'] = $airport_pickup_price['airport_pickup_price_type'];
				if ( "per_person" == $tf_room_data['tf_hotel_data']['price_type'] ) {
					$service_adult_fee           = ! empty( $airport_pickup_price['airport_service_fee_adult'] ) ? $airport_pickup_price['airport_service_fee_adult'] : 0;
					$service_child_fee           = ! empty( $airport_pickup_price['airport_service_fee_children'] ) ? $airport_pickup_price['airport_service_fee_children'] : 0;
					$airport_service_price_total = ( $adult * $service_adult_fee ) + ( $child * $service_child_fee );

					$tf_room_data['tf_hotel_data']['air_service_price'] = $airport_service_price_total;
					$tf_room_data['tf_hotel_data']['price_total']       += $airport_service_price_total;
					if ( $child != 0 ) {

						/* translators: %1$s Adult Count, %2$s Adult Fee, %3$s Child Count, %4$s Child Fee, %5$s Service Fee  */
						$tf_room_data['tf_hotel_data']['air_service_info'] = sprintf( esc_html__( 'Adult ( %1$s × %2$s ) + Child ( %3$s × %4$s ) = %5$s', 'tourfic' ),
							$adult,
							wp_strip_all_tags( wc_price( $service_adult_fee ) ),
							$child,
							wp_strip_all_tags( wc_price( $service_child_fee ) ),
							wp_strip_all_tags( wc_price( $airport_service_price_total ) )
						);

					} else {
						/* translators: %1$s Adult Count, %2$s Adult Fee, %3$s Service Fee  */
						$tf_room_data['tf_hotel_data']['air_service_info'] = sprintf( esc_html__( 'Adult ( %1$s × %2$s ) = %3$s', 'tourfic' ),
							$adult,
							wp_strip_all_tags( wc_price( $service_adult_fee ) ),
							wp_strip_all_tags( wc_price( $airport_service_price_total ) )
						);

					}
				}
				if ( "fixed" == $tf_room_data['tf_hotel_data']['price_type'] ) {
					$airport_service_price_total                        = ! empty( $airport_pickup_price['airport_service_fee_fixed'] ) ? $airport_pickup_price['airport_service_fee_fixed'] : 0;
					$tf_room_data['tf_hotel_data']['air_service_price'] = $airport_service_price_total;
					$tf_room_data['tf_hotel_data']['price_total']       += $airport_service_price_total;
					/* translators: %1$s Service Fee  */
					$tf_room_data['tf_hotel_data']['air_service_info'] = sprintf( esc_html__( '( Fixed ) = %1$s', 'tourfic' ),
						wp_strip_all_tags( wc_price( $airport_service_price_total ) )
					);
				}
				if ( "free" == $tf_room_data['tf_hotel_data']['price_type'] ) {
					$tf_room_data['tf_hotel_data']['air_service_price'] = 0;
					$tf_room_data['tf_hotel_data']['price_total']       += 0;
					$tf_room_data['tf_hotel_data']['air_service_info']  = wp_strip_all_tags( wc_price( 0 ) );
				}
			}
			if ( "dropoff" == $airport_service ) {
				$airport_pickup_price = ! empty( $meta['airport_dropoff_price'] ) ? $meta['airport_dropoff_price'] : '';
				if ( ! empty( $airport_pickup_price ) && gettype( $airport_pickup_price ) == "string" ) {
					$tf_hotel_airport_pickup_price_value = preg_replace_callback( '!s:(\d+):"(.*?)";!', function ( $match ) {
						return ( $match[1] == strlen( $match[2] ) ) ? $match[0] : 's:' . strlen( $match[2] ) . ':"' . $match[2] . '";';
					}, $airport_pickup_price );
					$airport_pickup_price                = unserialize( $tf_hotel_airport_pickup_price_value, array( 'allowed_classes' => false ) );
				}
				$tf_room_data['tf_hotel_data']['price_type'] = $airport_pickup_price['airport_pickup_price_type'];
				if ( "per_person" == $tf_room_data['tf_hotel_data']['price_type'] ) {
					$service_adult_fee           = ! empty( $airport_pickup_price['airport_service_fee_adult'] ) ? $airport_pickup_price['airport_service_fee_adult'] : 0;
					$service_child_fee           = ! empty( $airport_pickup_price['airport_service_fee_children'] ) ? $airport_pickup_price['airport_service_fee_children'] : 0;
					$airport_service_price_total = ( $adult * $service_adult_fee ) + ( $child * $service_child_fee );

					$tf_room_data['tf_hotel_data']['air_service_price'] = $airport_service_price_total;
					$tf_room_data['tf_hotel_data']['price_total']       += $airport_service_price_total;
					if ( $child != 0 ) {
						/* translators: %1$s Adult Count, %2$s Adult Fee, %3$s Child Count, %4$s Child Fee, %5$s Service Fee  */
						$tf_room_data['tf_hotel_data']['air_service_info'] = sprintf( esc_html__( 'Adult ( %1$s × %2$s ) + Child ( %3$s × %4$s ) = %5$s', 'tourfic' ),
							$adult,
							wp_strip_all_tags( wc_price( $service_adult_fee ) ),
							$child,
							wp_strip_all_tags( wc_price( $service_child_fee ) ),
							wp_strip_all_tags( wc_price( $airport_service_price_total ) )
						);

					} else {
						/* translators: %1$s Adult Count, %2$s Adult Fee, %3$s Service Fee  */
						$tf_room_data['tf_hotel_data']['air_service_info'] = sprintf( esc_html__( 'Adult ( %1$s × %2$s ) = %3$s', 'tourfic' ),
							$adult,
							wp_strip_all_tags( wc_price( $service_adult_fee ) ),
							wp_strip_all_tags( wc_price( $airport_service_price_total ) )
						);

					}
				}
				if ( "fixed" == $tf_room_data['tf_hotel_data']['price_type'] ) {
					$airport_service_price_total                        = ! empty( $airport_pickup_price['airport_service_fee_fixed'] ) ? $airport_pickup_price['airport_service_fee_fixed'] : 0;
					$tf_room_data['tf_hotel_data']['air_service_price'] = $airport_service_price_total;
					$tf_room_data['tf_hotel_data']['price_total']       += $airport_service_price_total;
					/* translators: %1$s Service Fee  */
					$tf_room_data['tf_hotel_data']['air_service_info'] = sprintf( esc_html__( '( Fixed ) = %1$s', 'tourfic' ),
						wp_strip_all_tags( wc_price( $airport_service_price_total ) )
					);
				}
				if ( "free" == $tf_room_data['tf_hotel_data']['price_type'] ) {
					$tf_room_data['tf_hotel_data']['air_service_price'] = 0;
					$tf_room_data['tf_hotel_data']['price_total']       += 0;
					$tf_room_data['tf_hotel_data']['air_service_info']  = wp_strip_all_tags( wc_price( 0 ) );
				}
			}
			if ( "both" == $airport_service ) {
				$airport_pickup_price = ! empty( $meta['airport_pickup_dropoff_price'] ) ? $meta['airport_pickup_dropoff_price'] : '';
				if ( ! empty( $airport_pickup_price ) && gettype( $airport_pickup_price ) == "string" ) {
					$tf_hotel_airport_pickup_price_value = preg_replace_callback( '!s:(\d+):"(.*?)";!', function ( $match ) {
						return ( $match[1] == strlen( $match[2] ) ) ? $match[0] : 's:' . strlen( $match[2] ) . ':"' . $match[2] . '";';
					}, $airport_pickup_price );
					$airport_pickup_price                = unserialize( $tf_hotel_airport_pickup_price_value, array( 'allowed_classes' => false ) );
				}
				$tf_room_data['tf_hotel_data']['price_type'] = $airport_pickup_price['airport_pickup_price_type'];
				if ( "per_person" == $tf_room_data['tf_hotel_data']['price_type'] ) {
					$service_adult_fee           = ! empty( $airport_pickup_price['airport_service_fee_adult'] ) ? $airport_pickup_price['airport_service_fee_adult'] : 0;
					$service_child_fee           = ! empty( $airport_pickup_price['airport_service_fee_children'] ) ? $airport_pickup_price['airport_service_fee_children'] : 0;
					$airport_service_price_total = ( $adult * $service_adult_fee ) + ( $child * $service_child_fee );

					$tf_room_data['tf_hotel_data']['air_service_price'] = $airport_service_price_total;
					$tf_room_data['tf_hotel_data']['price_total']       += $airport_service_price_total;
					if ( $child != 0 ) {
						/* translators: %1$s Adult Count, %2$s Adult Fee, %3$s Child Count, %4$s Child Fee, %5$s Service Fee  */
						$tf_room_data['tf_hotel_data']['air_service_info'] = sprintf( esc_html__( 'Adult ( %1$s × %2$s ) + Child ( %3$s × %4$s ) = %5$s', 'tourfic' ),
							$adult,
							wp_strip_all_tags( wc_price( $service_adult_fee ) ),
							$child,
							wp_strip_all_tags( wc_price( $service_child_fee ) ),
							wp_strip_all_tags( wc_price( $airport_service_price_total ) )
						);

					} else {
						/* translators: %1$s Adult Count, %2$s Adult Fee, %3$s Service Fee  */
						$tf_room_data['tf_hotel_data']['air_service_info'] = sprintf( esc_html__( 'Adult ( %1$s × %2$s ) = %3$s', 'tourfic' ),
							$adult,
							wp_strip_all_tags( wc_price( $service_adult_fee ) ),
							wp_strip_all_tags( wc_price( $airport_service_price_total ) )
						);

					}
				}
				if ( "fixed" == $tf_room_data['tf_hotel_data']['price_type'] ) {
					$airport_service_price_total                        = ! empty( $airport_pickup_price['airport_service_fee_fixed'] ) ? $airport_pickup_price['airport_service_fee_fixed'] : 0;
					$tf_room_data['tf_hotel_data']['air_service_price'] = $airport_service_price_total;
					$tf_room_data['tf_hotel_data']['price_total']       += $airport_service_price_total;
					/* translators: %1$s Service Fee  */
					$tf_room_data['tf_hotel_data']['air_service_info'] = sprintf( esc_html__( '( Fixed ) = %1$s', 'tourfic' ),
						wp_strip_all_tags( wc_price( $airport_service_price_total ) )
					);
				}
				if ( "free" == $tf_room_data['tf_hotel_data']['price_type'] ) {
					$tf_room_data['tf_hotel_data']['air_service_price'] = 0;
					$tf_room_data['tf_hotel_data']['price_total']       += 0;
					$tf_room_data['tf_hotel_data']['air_service_info']  = wp_strip_all_tags( wc_price( 0 ) );
				}
			}
		}

		# check for deposit
		if ( $deposit == "true" ) {

			Helper::tf_get_deposit_amount( $room_meta, $price_total, $deposit_amount, $has_deposit );
			if ( $has_deposit == true && ! empty( $deposit_amount ) ) {
				$tf_room_data['tf_hotel_data']['price_total'] = $deposit_amount;
				if ( ! empty( $airport_service ) || !empty($total_extras_price) ) {
					$tf_room_data['tf_hotel_data']['due'] = ( $price_total + $airport_service_price_total + $total_extras_price ) - $deposit_amount;
				} else {
					$tf_room_data['tf_hotel_data']['due'] = $price_total - $deposit_amount;
				}

			}
		}

		if (!empty( $tf_without_payment_guest_info )) {
			$tf_room_data['tf_hotel_data']['visitor_details']	=	wp_json_encode($tf_without_payment_guest_info);
		}
		$verified_total = Booking_Context::total( $tf_room_data['tf_hotel_data']['price_total'] ?? null );
		Booking_Context::reject( $verified_total );
		$tf_room_data['tf_hotel_data']['price_total'] = $verified_total;
		// Booking Type
		$tf_booking_type      = ! empty( $meta['booking-by'] ) ? $meta['booking-by'] : 1;
		$tf_booking_url       = ! empty( $meta['booking-url'] ) ? esc_url( $meta['booking-url'] ) : '';
		$tf_booking_query_url = ! empty( $meta['booking-query'] ) ? $meta['booking-query'] : 'adult={adult}&child={child}&room={room}';
		$tf_booking_attribute = ! empty( $meta['booking-attribute'] ) ? $meta['booking-attribute'] : '';
		if ( 2 == $tf_booking_type && ! empty( $tf_booking_url ) ) {
			$external_search_info = array(
				'{adult}'    => $adult,
				'{child}'    => $child,
				'{checkin}'  => $check_in,
				'{checkout}' => $check_out,
				'{room}'     => $room_selected
			);
			if ( ! empty( $tf_booking_attribute ) ) {
				$tf_booking_query_url = str_replace( array_keys( $external_search_info ), array_values( $external_search_info ), $tf_booking_query_url );
				if ( ! empty( $tf_booking_query_url ) ) {
					$tf_booking_url = $tf_booking_url . '/?' . $tf_booking_query_url;
				}
			}

			$response['product_id']  = $product_id;
			$response['add_to_cart'] = 'true';
			$response['redirect_to'] = $tf_booking_url;
		} else if( $tf_booking_type == 3 ) {
			$without_payment_order_details    = [
				'order_by'             => '',
				'room'                 => !empty( $tf_room_data['tf_hotel_data']['room'] ) ? $tf_room_data['tf_hotel_data']['room'] : 1,
				'check_in'             => !empty($tf_room_data['tf_hotel_data']['check_in']) ? $tf_room_data['tf_hotel_data']['check_in'] : '',
				'check_out'            => !empty($tf_room_data['tf_hotel_data']['check_out']) ? $tf_room_data['tf_hotel_data']['check_out'] : '',
				'room_name'            => !empty($tf_room_data['tf_hotel_data']['room_name']) ? $tf_room_data['tf_hotel_data']['room_name'] : '',
				'adult'                => $adult,
				'child'                => $child,
				'children_ages'        => $children_ages,
				'airport_service_type' => $airport_service,
				'airport_service_fee'  => isset($airport_service_price_total) ? wc_price( $airport_service_price_total ) : '',
				'hotel_extra' => $total_extras_titles,
				'hotel_extra_fee'  => isset($total_extras_price) ? wc_price( $total_extras_price ) : '',
				'total_price'          => !empty($tf_room_data['tf_hotel_data']['price_total']) ? $tf_room_data['tf_hotel_data']['price_total'] : 0,
				'due_price'            => !empty($tf_room_data['tf_hotel_data']['due']) ? $tf_room_data['tf_hotel_data']['due'] : '',
				'visitor_details' => wp_json_encode($tf_without_payment_guest_info),
			];
	
			$without_payment_order_data = array(
				'post_id'          => !empty( $tf_room_data['tf_hotel_data']['post_id'] ) ? $tf_room_data['tf_hotel_data']['post_id'] : '',
				'post_type'        => 'hotel',
				'room_number'      => !empty( $tf_room_data['tf_hotel_data']['room'] ) ? $tf_room_data['tf_hotel_data']['room'] : 1,
				'room_id'          => !empty( $tf_room_data['tf_hotel_data']['unique_id'] ) ? $tf_room_data['tf_hotel_data']['unique_id'] : null,
				'check_in'         => !empty( $tf_room_data['tf_hotel_data']['check_in'] ) ? $tf_room_data['tf_hotel_data']['check_in'] : '',
				'check_out'        => !empty( $tf_room_data['tf_hotel_data']['check_out'] ) ? $tf_room_data['tf_hotel_data']['check_out'] : '',
				'billing_details'  => $billing_details,
				'shipping_details' => $shipping_details,
				'order_details'    => $without_payment_order_details,
				'payment_method'   => "offline",
				'customer_id'	   => $tf_offline_user_id,
				'status'           => 'processing',
				'order_date'       => gmdate( 'Y-m-d H:i:s' ),
			);

			$response['without_payment'] = 'true';
			$order_id = Helper::tf_set_order( $without_payment_order_data );
			if ( ! empty( $order_id ) ) {
				do_action( 'tourfic_offline_payment_booking_confirmation', $order_id, $without_payment_order_data );

				if ( ! empty( Helper::tf_data_types( Helper::tfopt( 'tf-integration' ) )['tf-new-order-google-calendar'] ) && Helper::tf_data_types( Helper::tfopt( 'tf-integration' ) )['tf-new-order-google-calendar'] == "1" ) {
					
					/**
					 * Filters the data passed to the Google Calendar integration.
					 *
					 * @param int    $order_id   The order ID.
					 * @param array  $order_data The items in the order.
					 * @param string $type Order type
					 */
					apply_filters( 'tourfic_after_booking_completed_calendar_data', $order_id, $without_payment_order_data, '' );
				}
			}
		} else {
			/**
			 * Hook: tourfic_hotel_before_booking_added_to_cart
			 * Fires before a hotel booking is added to the WooCommerce cart.
			 *
			 * @since 2.3.0
			 * @hook tourfic_hotel_before_booking_added_to_cart
			 * @param int $post_id The hotel post ID.
			 * @param array $tf_room_data The room booking data array.
			 * @param int $product_id The WooCommerce product ID.
			 */
			do_action( 'tourfic_hotel_before_booking_added_to_cart', $post_id, $tf_room_data, $product_id );

			# Add product to cart with the custom cart item data
			$tf_room_data = Booking_Validation::seal( 'hotel', $tf_room_data );
			Booking_Context::reject( $tf_room_data );
			$added_to_cart = WC()->cart->add_to_cart( $post_id, 1, '0', array(), $tf_room_data );
			if ( ! $added_to_cart ) {
				$response['status']   = 'error';
				$response['errors'][] = esc_html__( 'Unable to add this hotel booking to cart. Please try again.', 'tourfic' );
			} else {
				/**
				 * Hook: tourfic_hotel_after_booking_added_to_cart
				 * Fires after a hotel booking is successfully added to the WooCommerce cart.
				 *
				 * @since 2.3.0
				 * @hook tourfic_hotel_after_booking_added_to_cart
				 * @param int $post_id The hotel post ID.
				 * @param array $tf_room_data The room booking data array.
				 * @param int $product_id The WooCommerce product ID.
				 * @param string $added_to_cart The cart item key or false.
				 */
				do_action( 'tourfic_hotel_after_booking_added_to_cart', $post_id, $tf_room_data, $product_id, $added_to_cart );

				$response['product_id']  = $product_id;
				$response['add_to_cart'] = 'true';
				$response['redirect_to'] = $instantio_is_active == 1 ? ( $quick_checkout == 0 ? wc_get_checkout_url() : '' ) : wc_get_checkout_url();
			}
		}
	} else {
		$response['status'] = 'error';
	}

	// Json Response
	echo wp_json_encode( $response );

	die();
}

/**
 * Over write WooCommerce Price
 */
function tourfic_hotel_set_order_price( $cart ) {
	if ( is_admin() && ! defined( 'DOING_AJAX' ) ) { return; }
	Booking_Validation::set_prices( $cart, 'hotel' );
}

add_action( 'woocommerce_before_calculate_totals', 'tourfic_hotel_set_order_price', 30, 1 );

// Display custom cart item meta data (in cart and checkout)
function tourfic_display_cart_item_custom_meta_data( $item_data, $cart_item ) {

	if ( isset( $cart_item['tf_hotel_data']['room_name'] ) ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Room', 'tourfic' ),
			'value' => $cart_item['tf_hotel_data']['room_name'],
		);
	}
	if ( isset( $cart_item['tf_hotel_data']['option'] ) ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Option', 'tourfic' ),
			'value' => $cart_item['tf_hotel_data']['option'],
		);
	}

	if ( isset( $cart_item['tf_hotel_data']['room'] ) && $cart_item['tf_hotel_data']['room'] > 0 ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Number of Room Booked', 'tourfic' ),
			'value' => $cart_item['tf_hotel_data']['room'],
		);
	}

	if ( isset( $cart_item['tf_hotel_data']['adult'] ) && $cart_item['tf_hotel_data']['adult'] >= 1 ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Adult Number', 'tourfic' ),
			'value' => $cart_item['tf_hotel_data']['adult'],
		);
	}

	if ( isset( $cart_item['tf_hotel_data']['child'] ) && $cart_item['tf_hotel_data']['child'] >= 1 ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Child Number', 'tourfic' ),
			'value' => $cart_item['tf_hotel_data']['child'],
		);
	}
	//Add children ages data to the cart item
	if ( isset( $cart_item['tf_hotel_data']['children_ages'] ) && $cart_item['tf_hotel_data']['children_ages'] != '' ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Children Ages', 'tourfic' ),
			'value' => Helper::tf_sanitize_age_list( $cart_item['tf_hotel_data']['children_ages'] ),
		);
	}

	if ( isset( $cart_item['tf_hotel_data']['check_in'] ) ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Check-in', 'tourfic' ),
			'value' => $cart_item['tf_hotel_data']['check_in'],
		);
	}

	if ( isset( $cart_item['tf_hotel_data']['check_out'] ) ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Check-out', 'tourfic' ),
			'value' => $cart_item['tf_hotel_data']['check_out'],
		);
	}

	// airport service type

	if ( ! empty( $cart_item['tf_hotel_data']['air_serivice_avail'] ) && 1 == $cart_item['tf_hotel_data']['air_serivice_avail'] && ! empty( $cart_item['tf_hotel_data']['air_serivicetype'] ) && "pickup" == $cart_item['tf_hotel_data']['air_serivicetype'] ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Airport Service', 'tourfic' ),
			'value' => esc_html__( 'Airport Pickup', 'tourfic' ),
		);
	}
	if ( ! empty( $cart_item['tf_hotel_data']['air_serivice_avail'] ) && 1 == $cart_item['tf_hotel_data']['air_serivice_avail'] && ! empty( $cart_item['tf_hotel_data']['air_serivicetype'] ) && "dropoff" == $cart_item['tf_hotel_data']['air_serivicetype'] ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Airport Service', 'tourfic' ),
			'value' => esc_html__( 'Airport Dropoff', 'tourfic' ),
		);
	}
	if ( ! empty( $cart_item['tf_hotel_data']['air_serivice_avail'] ) && 1 == $cart_item['tf_hotel_data']['air_serivice_avail'] && ! empty( $cart_item['tf_hotel_data']['air_serivicetype'] ) && "both" == $cart_item['tf_hotel_data']['air_serivicetype'] ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Airport Service', 'tourfic' ),
			'value' => esc_html__( 'Airport Pickup & Dropoff', 'tourfic' ),
		);
	}

	// airport price type

	if ( ! empty( $cart_item['tf_hotel_data']['air_serivice_avail'] ) && ! empty( $cart_item['tf_hotel_data']['air_service_info'] ) && 1 == $cart_item['tf_hotel_data']['air_serivice_avail'] && ! empty( $cart_item['tf_hotel_data']['air_serivicetype'] ) ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Airport Service Fee', 'tourfic' ),
			'value' => $cart_item['tf_hotel_data']['air_service_info'],
		);
	}

	// Hotel Extra
	if ( ! empty( $cart_item['tf_hotel_data']['hotel_extra'] ) ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Hotel Extra Service', 'tourfic' ),
			'value' =>  $cart_item['tf_hotel_data']['hotel_extra'],
		);
	}
	if ( ! empty( $cart_item['tf_hotel_data']['hotel_extra_price'] ) ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Hotel Extra Service Fee', 'tourfic' ),
			'value' =>  wp_strip_all_tags( wc_price($cart_item['tf_hotel_data']['hotel_extra_price'])),
		);
	}

	if ( isset( $cart_item['tf_hotel_data']['due'] ) ) {
		$item_data[] = array(
			'key'   => esc_html__( 'Due', 'tourfic' ),
			'value' => wp_strip_all_tags( wc_price( $cart_item['tf_hotel_data']['due'] ) ),
		);
	}

	return $item_data;

}

add_filter( 'woocommerce_get_item_data', 'tourfic_display_cart_item_custom_meta_data', 10, 2 );

/**
 * Change cart item permalink
 */
function tourfic_hotel_cart_item_permalink( $permalink, $cart_item, $cart_item_key ) {

	$type = ! empty( $cart_item['tf_hotel_data']['order_type'] ) ? $cart_item['tf_hotel_data']['order_type'] : '';
	if ( is_cart() && $type == 'hotel' ) {
		$permalink = $cart_item['tf_hotel_data']['post_permalink'];
	}

	return $permalink;

}

add_filter( 'woocommerce_cart_item_permalink', 'tourfic_hotel_cart_item_permalink', 10, 3 );

/**
 * Show custom data in order details
 */
function tourfic_hotel_custom_order_data( $item, $cart_item_key, $values, $order ) {

	// Assigning data into variables
	$order_type           = ! empty( $values['tf_hotel_data']['order_type'] ) ? $values['tf_hotel_data']['order_type'] : '';
	$post_author          = ! empty( $values['tf_hotel_data']['post_author'] ) ? $values['tf_hotel_data']['post_author'] : '';
	$post_id              = ! empty( $values['tf_hotel_data']['post_id'] ) ? $values['tf_hotel_data']['post_id'] : '';
	$unique_id            = ! empty( $values['tf_hotel_data']['unique_id'] ) ? $values['tf_hotel_data']['unique_id'] : '';
	$room_name            = ! empty( $values['tf_hotel_data']['room_name'] ) ? $values['tf_hotel_data']['room_name'] : '';
	$option               = ! empty( $values['tf_hotel_data']['option'] ) ? $values['tf_hotel_data']['option'] : '';
	$room_selected        = ! empty( $values['tf_hotel_data']['room'] ) ? $values['tf_hotel_data']['room'] : '';
	$adult                = ! empty( $values['tf_hotel_data']['adult'] ) ? $values['tf_hotel_data']['adult'] : '';
	$child                = ! empty( $values['tf_hotel_data']['child'] ) ? $values['tf_hotel_data']['child'] : '';
	$children_ages        = ! empty( $values['tf_hotel_data']['children_ages'] ) ? Helper::tf_sanitize_age_list( $values['tf_hotel_data']['children_ages'] ) : '';
	$check_in             = ! empty( $values['tf_hotel_data']['check_in'] ) ? $values['tf_hotel_data']['check_in'] : '';
	$check_out            = ! empty( $values['tf_hotel_data']['check_out'] ) ? $values['tf_hotel_data']['check_out'] : '';
	$due                  = ! empty( $values['tf_hotel_data']['due'] ) ? $values['tf_hotel_data']['due'] : '';
	$airport_service_type = ! empty( $values['tf_hotel_data']['air_serivicetype'] ) ? $values['tf_hotel_data']['air_serivicetype'] : null;
	$airport_fees         = ! empty( $values['tf_hotel_data']['air_service_info'] ) ? $values['tf_hotel_data']['air_service_info'] : null;
	$extra_service 		  = ! empty( $values['tf_hotel_data']['hotel_extra'] ) ? $values['tf_hotel_data']['hotel_extra'] : null;
	$extra_service_free   = ! empty( $values['tf_hotel_data']['hotel_extra_price'] ) ? $values['tf_hotel_data']['hotel_extra_price'] : null;
	$guest_details = !empty($values['tf_hotel_data']['visitor_details']) ? $values['tf_hotel_data']['visitor_details'] : null;

	/**
	 * Show data in order meta & email
	 *
	 */
	if ( $order_type ) {
		$item->update_meta_data( '_order_type', $order_type );
	}

	if ( $post_author ) {
		$item->update_meta_data( '_post_author', $post_author );
	}

	if ( $post_id ) {
		$item->update_meta_data( '_post_id', $post_id );
	}

	if ( $unique_id ) {
		$item->update_meta_data( '_unique_id', $unique_id );
	}

	if ( $room_name ) {
		$item->update_meta_data( 'room_name', $room_name );
	}

	if ( $option ) {
		$item->update_meta_data( 'option', $option );
	}

	if ( $room_selected && $room_selected > 0 ) {
		$item->update_meta_data( 'number_room_booked', $room_selected );
	}

	if ( $adult && $adult > 0 ) {
		$item->update_meta_data( 'adult', $adult );
	}

	if ( $child && $child > 0 ) {
		$item->update_meta_data( 'child', $child );
	}

	if ( $children_ages && $children_ages != '' ) {
		$item->update_meta_data( 'Children Ages', $children_ages );
	}

	if ( $check_in ) {
		$item->update_meta_data( 'check_in', $check_in );
	}

	if ( $check_out ) {
		$item->update_meta_data( 'check_out', $check_out );
	}

	if ( ! empty( $airport_service_type ) && $airport_service_type === 'pickup' ) {
		$item->update_meta_data( 'Airport Service', esc_html__( 'Airport Pickup', 'tourfic' ) );
	}
	if ( ! empty( $airport_service_type ) && $airport_service_type === 'dropoff' ) {
		$item->update_meta_data( 'Airport Service', esc_html__( 'Airport Dropoff', 'tourfic' ) );
	}
	if ( ! empty( $airport_service_type ) && $airport_service_type === 'both' ) {
		$item->update_meta_data( 'Airport Service', esc_html__( 'Airport Pickup & Dropoff', 'tourfic' ) );
	}
	if ( ! empty( $airport_fees ) ) {
		$item->update_meta_data( 'Airport Service Fee', $values['tf_hotel_data']['air_service_info'] );
	}

	if ( ! empty( $extra_service ) ) {
		$item->update_meta_data( 'Hotel Extra Service', $extra_service );
	}
	if ( ! empty( $extra_service_free ) ) {
		$item->update_meta_data( 'Hotel Extra Service Fee', wc_price($extra_service_free) );
	}

	if ( ! empty( $due ) ) {
		$item->update_meta_data( 'due', wp_strip_all_tags( wc_price( $due ) ) );
	}

	if ( ! empty( $guest_details ) ) {
		$item->update_meta_data( '_visitor_details', $guest_details );
	}


}

add_action( 'woocommerce_checkout_create_order_line_item', 'tourfic_hotel_custom_order_data', 10, 4 );

/**
 * Add order id to the hotel room meta field
 *
 * runs during WooCommerce checkout process
 *
 * @author fida
 */
function tourfic_add_order_id_room_checkout_order_processed( $order_id, $posted_data, $order ) {

	$tf_integration_order_data   = array(
		'order_id' => $order_id
	);
	$tf_integration_order_status = [];
	# Get and Loop Over Order Line Items
	foreach ( $order->get_items() as $item_id => $item ) {

		$order_type = $item->get_meta( '_order_type', true );
		if ( "hotel" == $order_type ) {
			$post_id   = $item->get_meta( '_post_id', true );
			// Get the original (default language) post ID using WPML
			if (function_exists('wpml_get_default_language')) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML-owned hook.
				$original_post_id = apply_filters('wpml_object_id', $post_id, 'tf_hotel', false, wpml_get_default_language());
			} else {
				$original_post_id = $post_id;
			}
			$unique_id = $item->get_meta( '_unique_id', true );
			$meta      = get_post_meta( $original_post_id, 'tf_hotels_opt', true );
			$rooms     = Room::get_hotel_rooms( $original_post_id );

			if ( ! empty( $rooms ) ) {
				foreach ( $rooms as $_room ) {
					$room = get_post_meta( $_room->ID, 'tf_room_opt', true );
					# Check if order is for this room
					if ( $room['unique_id'] == $unique_id ) {

						$old_order_id = $room['order_id'];

						$old_order_id != "" && $old_order_id .= ",";
						$old_order_id .= $order_id;

						# set old + new data to the oder_id meta
						$room['order_id'] = $old_order_id;
						update_post_meta( $_room->ID, 'tf_room_opt', $room );
					}
				}
			}
		}

		// Hotel Item Data Insert
		if ( "hotel" == $order_type ) {

			//Tax Calculation
			$tax_labels = array();
			if ( ! empty( $meta['is_taxable'] ) ) {
				$single_price     = $item->get_subtotal();
				$finding_location = array(
					'country'   => ! empty( $order->get_billing_country() ) ? $order->get_billing_country() : '',
					'state'     => ! empty( $order->get_billing_state() ) ? $order->get_billing_state() : '',
					'postcode'  => ! empty( $order->get_billing_postcode() ) ? $order->get_billing_postcode() : '',
					'city'      => ! empty( $order->get_billing_city() ) ? $order->get_billing_city() : '',
					'tax_class' => ! empty( $meta['taxable_class'] ) && "standard" != $meta['taxable_class'] ? $meta['taxable_class'] : ''
				);

				$tax_rate = WC_Tax::find_rates( $finding_location );
				if ( ! empty( $tax_rate ) ) {
					foreach ( $tax_rate as $rate ) {
						$tf_vat        = (float) $single_price * $rate['rate'] / 100;
						$tax_labels [] = array(
							'label' => $rate['label'],
							'price' => $tf_vat
						);
					}

				}
			}

			$fee_sums = array();
			// Sum the prices for each label
			foreach ( $tax_labels as $fee ) {
				$label = $fee["label"];
				$price = $fee["price"];
				if ( isset( $fee_sums[ $label ] ) ) {
					$fee_sums[ $label ] += $price;
				} else {
					$fee_sums[ $label ] = $price;
				}
			}

			//Order Data Insert
			$billinginfo = [
				'billing_first_name' => $order->get_billing_first_name(),
				'billing_last_name'  => $order->get_billing_last_name(),
				'billing_company'    => $order->get_billing_company(),
				'billing_address_1'  => $order->get_billing_address_1(),
				'billing_address_2'  => $order->get_billing_address_2(),
				'billing_city'       => $order->get_billing_city(),
				'billing_state'      => $order->get_billing_state(),
				'billing_postcode'   => $order->get_billing_postcode(),
				'billing_country'    => $order->get_billing_country(),
				'billing_email'      => $order->get_billing_email(),
				'billing_phone'      => $order->get_billing_phone()
			];

			$shippinginfo = [
				'shipping_first_name' => $order->get_shipping_first_name(),
				'shipping_last_name'  => $order->get_shipping_last_name(),
				'shipping_company'    => $order->get_shipping_company(),
				'shipping_address_1'  => $order->get_shipping_address_1(),
				'shipping_address_2'  => $order->get_shipping_address_2(),
				'shipping_city'       => $order->get_shipping_city(),
				'shipping_state'      => $order->get_shipping_state(),
				'shipping_postcode'   => $order->get_shipping_postcode(),
				'shipping_country'    => $order->get_shipping_country(),
				'shipping_phone'      => $order->get_shipping_phone()
			];

			$unique_id            = $item->get_meta( '_unique_id', true ); // Unique id of rooms
			$room_selected        = $item->get_meta( 'number_room_booked', true );
			$check_in             = $item->get_meta( 'check_in', true );
			$check_out            = $item->get_meta( 'check_out', true );
			$price                = $item->get_subtotal();
			$due                  = $item->get_meta( 'due', true );
			$room_name            = $item->get_meta( 'room_name', true );
			$option               = $item->get_meta( 'option', true );
			$adult                = $item->get_meta( 'adult', true );
			$child                = $item->get_meta( 'child', true );
			$children_ages        = $item->get_meta( 'Children Ages', true );
			$airport_service_type = $item->get_meta( 'Airport Service', true );
			$airport_service_fee  = $item->get_meta( 'Airport Service Fee', true );
			$total_extras_titles  = $item->get_meta( 'Hotel Extra Service', true );
			$total_extras_price  = $item->get_meta( 'Hotel Extra Service Fee', true );
			$guest_details = $item->get_meta( '_visitor_details', true );

			$iteminfo = [
				'room'                 => $room_selected,
				'room_unique_id'       => $unique_id,
				'check_in'             => $check_in,
				'check_out'            => $check_out,
				'room_name'            => $room_name,
				'option'               => $option,
				'adult'                => $adult,
				'child'                => $child,
				'children_ages'        => $children_ages,
				'airport_service_type' => $airport_service_type,
				'airport_service_fee'  => $airport_service_fee,
				'hotel_extra' => $total_extras_titles,
				'hotel_extra_fee'  => $total_extras_price,
				'total_price'          => $price,
				'due_price'            => $due,
				'tax_info'             => wp_json_encode( $fee_sums ),
				'visitor_details' => $guest_details
			];

			$tf_integration_order_data[] = [
				'room'                 => $room_selected,
				'check_in'             => $check_in,
				'check_out'            => $check_out,
				'room_name'            => $room_name,
				'option'               => $option,
				'adult'                => $adult,
				'child'                => $child,
				'children_ages'        => $children_ages,
				'airport_service_type' => $airport_service_type,
				'airport_service_fee'  => $airport_service_fee,
				'hotel_extra' => $total_extras_titles,
				'hotel_extra_fee'  => $total_extras_price,
				'total_price'          => $price,
				'due_price'            => $due,
				'customer_id'          => $order->get_customer_id(),
				'payment_method'       => $order->get_payment_method(),
				'order_status'         => $order->get_status(),
				'order_date'           => gmdate( 'Y-m-d H:i:s' )
			];

			$tf_integration_order_status = [
				'customer_id'    => $order->get_customer_id(),
				'payment_method' => $order->get_payment_method(),
				'order_status'   => $order->get_status(),
				'order_date'     => gmdate( 'Y-m-d H:i:s' )
			];

			$iteminfo_keys = array_keys( $iteminfo );
			$iteminfo_keys = array_map( 'sanitize_key', $iteminfo_keys );

			$iteminfo_values = array_values( $iteminfo );
			$iteminfo_values = array_map( 'sanitize_text_field', $iteminfo_values );

			$iteminfo = array_combine( $iteminfo_keys, $iteminfo_values );

			// Get the original (default language) post ID using WPML
			if (function_exists('wpml_get_default_language')) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML-owned hook.
				$original_post_id = apply_filters('wpml_object_id', $post_id, 'tf_hotel', false, wpml_get_default_language());
			} else {
				$original_post_id = $post_id;
			}

			global $wpdb;
			$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}tf_order_data
				( order_id, post_id, post_type, room_number, room_id, check_in, check_out, billing_details, shipping_details, order_details, customer_id, payment_method, ostatus, order_date )
				VALUES ( %d, %d, %s, %d, %s, %s, %s, %s, %s, %s, %d, %s, %s, %s )",
					array(
						$order_id,
						sanitize_key( $original_post_id ),
						$order_type,
						$room_selected,
						$unique_id,
						$check_in,
						$check_out,
						wp_json_encode( \Tourfic\Classes\Helper::tf_clean_contact_details( $billinginfo ) ),
						wp_json_encode( \Tourfic\Classes\Helper::tf_clean_contact_details( $shippinginfo ) ),
						wp_json_encode( $iteminfo ),
						$order->get_customer_id(),
						$order->get_payment_method(),
						$order->get_status(),
						gmdate( 'Y-m-d H:i:s' )
					)
				)
			);

			/**
			 * Hook: tourfic_hotel_booking_processed
			 * Fires when a hotel booking is processed (WooCommerce order is placed).
			 *
			 * @since 2.3.0
			 * @hook tourfic_hotel_booking_processed
			 * @param int $order_id The WooCommerce order ID.
			 * @param WC_Order $order The WooCommerce order object.
			 * @param int $item_id The item ID.
			 * @param array $item The item data.
			 * @param array $billinginfo The billing information.
			 * @param array $shippinginfo The shipping information.
			 * @param array $iteminfo The item information.
			 */
			do_action( 'tourfic_hotel_booking_processed', $order_id, $order, $item_id, $item, $billinginfo, $shippinginfo, $iteminfo );
		}

	}

	/**
	 * New Order Pabbly Integration
	 * @author Jahid
	 */
	if ( ! empty( $tf_integration_order_status ) ) {
		do_action( 'tourfic_new_order_pabbly_form_trigger', $tf_integration_order_data, $billinginfo, $shippinginfo, $tf_integration_order_status );
		do_action( 'tourfic_new_order_zapier_form_trigger', $tf_integration_order_data, $billinginfo, $shippinginfo, $tf_integration_order_status );
	}
}

add_action( 'woocommerce_checkout_order_processed', 'tourfic_add_order_id_room_checkout_order_processed', 10, 4 );

/**
 * Add order id to the hotel room meta field
 * runs during WooCommerce checkout process for block checkout
 *
 * @param $order
 *
 * @return void
 * @since 2.11.10
 * @author Foysal
 */
function tourfic_add_order_id_room_checkout_order_processed_block_checkout( $order ) {

	$order_id                    = $order->get_id();
	$tf_integration_order_data   = array(
		'order_id' => $order_id
	);
	$tf_integration_order_status = [];
	# Get and Loop Over Order Line Items
	foreach ( $order->get_items() as $item_id => $item ) {

		$order_type = $item->get_meta( '_order_type', true );
		if ( "hotel" == $order_type ) {
			$post_id   = $item->get_meta( '_post_id', true );
			// Get the original (default language) post ID using WPML
			if (function_exists('wpml_get_default_language')) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML-owned hook.
				$original_post_id = apply_filters('wpml_object_id', $post_id, 'tf_hotel', false, wpml_get_default_language());
			} else {
				$original_post_id = $post_id;
			}
			$unique_id = $item->get_meta( '_unique_id', true );
			$meta      = get_post_meta( $original_post_id, 'tf_hotels_opt', true );
			$rooms     = Room::get_hotel_rooms( $original_post_id );

			# Get and Loop Over Room Meta
			if ( ! empty( $rooms ) ) {
				foreach ( $rooms as $_room ) {
					$room = get_post_meta( $_room->ID, 'tf_room_opt', true );
					# Check if order is for this room
					if ( $room['unique_id'] == $unique_id ) {

						$old_order_id = $room['order_id'];

						$old_order_id != "" && $old_order_id .= ",";
						$old_order_id .= $order_id;

						# set old + new data to the oder_id meta
						$room['order_id'] = $old_order_id;
						update_post_meta( $_room->ID, 'tf_room_opt', $room );
					}
				}
			}
		}

		// Hotel Item Data Insert
		if ( "hotel" == $order_type ) {

			//Tax Calculation
			$tax_labels = array();
			if ( ! empty( $meta['is_taxable'] ) ) {
				$single_price     = $item->get_subtotal();
				$finding_location = array(
					'country'   => ! empty( $order->get_billing_country() ) ? $order->get_billing_country() : '',
					'state'     => ! empty( $order->get_billing_state() ) ? $order->get_billing_state() : '',
					'postcode'  => ! empty( $order->get_billing_postcode() ) ? $order->get_billing_postcode() : '',
					'city'      => ! empty( $order->get_billing_city() ) ? $order->get_billing_city() : '',
					'tax_class' => ! empty( $meta['taxable_class'] ) && "standard" != $meta['taxable_class'] ? $meta['taxable_class'] : ''
				);

				$tax_rate = WC_Tax::find_rates( $finding_location );
				if ( ! empty( $tax_rate ) ) {
					foreach ( $tax_rate as $rate ) {
						$tf_vat        = (float) $single_price * $rate['rate'] / 100;
						$tax_labels [] = array(
							'label' => $rate['label'],
							'price' => $tf_vat
						);
					}

				}
			}

			$fee_sums = array();
			// Sum the prices for each label
			foreach ( $tax_labels as $fee ) {
				$label = $fee["label"];
				$price = $fee["price"];
				if ( isset( $fee_sums[ $label ] ) ) {
					$fee_sums[ $label ] += $price;
				} else {
					$fee_sums[ $label ] = $price;
				}
			}

			//Order Data Insert
			$billinginfo = [
				'billing_first_name' => $order->get_billing_first_name(),
				'billing_last_name'  => $order->get_billing_last_name(),
				'billing_company'    => $order->get_billing_company(),
				'billing_address_1'  => $order->get_billing_address_1(),
				'billing_address_2'  => $order->get_billing_address_2(),
				'billing_city'       => $order->get_billing_city(),
				'billing_state'      => $order->get_billing_state(),
				'billing_postcode'   => $order->get_billing_postcode(),
				'billing_country'    => $order->get_billing_country(),
				'billing_email'      => $order->get_billing_email(),
				'billing_phone'      => $order->get_billing_phone()
			];

			$shippinginfo = [
				'shipping_first_name' => $order->get_shipping_first_name(),
				'shipping_last_name'  => $order->get_shipping_last_name(),
				'shipping_company'    => $order->get_shipping_company(),
				'shipping_address_1'  => $order->get_shipping_address_1(),
				'shipping_address_2'  => $order->get_shipping_address_2(),
				'shipping_city'       => $order->get_shipping_city(),
				'shipping_state'      => $order->get_shipping_state(),
				'shipping_postcode'   => $order->get_shipping_postcode(),
				'shipping_country'    => $order->get_shipping_country(),
				'shipping_phone'      => $order->get_shipping_phone()
			];

			$unique_id            = $item->get_meta( '_unique_id', true ); // Unique id of rooms
			$room_selected        = $item->get_meta( 'number_room_booked', true );
			$check_in             = $item->get_meta( 'check_in', true );
			$check_out            = $item->get_meta( 'check_out', true );
			$price                = $item->get_subtotal();
			$due                  = $item->get_meta( 'due', true );
			$room_name            = $item->get_meta( 'room_name', true );
			$option               = $item->get_meta( 'option', true );
			$adult                = $item->get_meta( 'adult', true );
			$child                = $item->get_meta( 'child', true );
			$children_ages        = $item->get_meta( 'Children Ages', true );
			$airport_service_type = $item->get_meta( 'Airport Service', true );
			$airport_service_fee  = $item->get_meta( 'Airport Service Fee', true );
			$guest_details = $item->get_meta( '_visitor_details', true );

			$iteminfo = [
				'room'                 => $room_selected,
				'room_unique_id'       => $unique_id,
				'check_in'             => $check_in,
				'check_out'            => $check_out,
				'room_name'            => $room_name,
				'option'               => $option,
				'adult'                => $adult,
				'child'                => $child,
				'children_ages'        => $children_ages,
				'airport_service_type' => $airport_service_type,
				'airport_service_fee'  => $airport_service_fee,
				'total_price'          => $price,
				'due_price'            => $due,
				'tax_info'             => wp_json_encode( $fee_sums ),
				'visitor_details' => $guest_details
			];

			$tf_integration_order_data[] = [
				'room'                 => $room_selected,
				'check_in'             => $check_in,
				'check_out'            => $check_out,
				'room_name'            => $room_name,
				'option'               => $option,
				'adult'                => $adult,
				'child'                => $child,
				'children_ages'        => $children_ages,
				'airport_service_type' => $airport_service_type,
				'airport_service_fee'  => $airport_service_fee,
				'total_price'          => $price,
				'due_price'            => $due,
				'customer_id'          => $order->get_customer_id(),
				'payment_method'       => $order->get_payment_method(),
				'order_status'         => $order->get_status(),
				'order_date'           => gmdate( 'Y-m-d H:i:s' )
			];

			$tf_integration_order_status = [
				'customer_id'    => $order->get_customer_id(),
				'payment_method' => $order->get_payment_method(),
				'order_status'   => $order->get_status(),
				'order_date'     => gmdate( 'Y-m-d H:i:s' )
			];

			$iteminfo_keys = array_keys( $iteminfo );
			$iteminfo_keys = array_map( 'sanitize_key', $iteminfo_keys );

			$iteminfo_values = array_values( $iteminfo );
			$iteminfo_values = array_map( 'sanitize_text_field', $iteminfo_values );

			$iteminfo = array_combine( $iteminfo_keys, $iteminfo_values );

			// Get the original (default language) post ID using WPML
			if (function_exists('wpml_get_default_language')) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML-owned hook.
				$original_post_id = apply_filters('wpml_object_id', $post_id, 'tf_hotel', false, wpml_get_default_language());
			} else {
				$original_post_id = $post_id;
			}

			global $wpdb;
			$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}tf_order_data
				( order_id, post_id, post_type, room_number, room_id, check_in, check_out, billing_details, shipping_details, order_details, customer_id, payment_method, ostatus, order_date )
				VALUES ( %d, %d, %s, %d, %s, %s, %s, %s, %s, %s, %d, %s, %s, %s )",
					array(
						$order_id,
						sanitize_key( $original_post_id ),
						$order_type,
						$room_selected,
						$unique_id,
						$check_in,
						$check_out,
						wp_json_encode( \Tourfic\Classes\Helper::tf_clean_contact_details( $billinginfo ) ),
						wp_json_encode( \Tourfic\Classes\Helper::tf_clean_contact_details( $shippinginfo ) ),
						wp_json_encode( $iteminfo ),
						$order->get_customer_id(),
						$order->get_payment_method(),
						$order->get_status(),
						gmdate( 'Y-m-d H:i:s' )
					)
				)
			);

			/**
			 * Hook: tourfic_hotel_booking_processed
			 * Fires when a hotel booking is processed (WooCommerce order is placed).
			 *
			 * @since 2.3.0
			 * @hook tourfic_hotel_booking_processed
			 * @param int $order_id The WooCommerce order ID.
			 * @param WC_Order $order The WooCommerce order object.
			 * @param int $item_id The item ID.
			 * @param array $item The item data.
			 * @param array $billinginfo The billing information.
			 * @param array $shippinginfo The shipping information.
			 * @param array $iteminfo The item information.
			 */
			do_action( 'tourfic_hotel_booking_processed', $order_id, $order, $item_id, $item, $billinginfo, $shippinginfo, $iteminfo );
		}

	}

	/**
	 * New Order Pabbly Integration
	 * @author Jahid
	 */
	if ( ! empty( $tf_integration_order_status ) ) {
		do_action( 'tourfic_new_order_pabbly_form_trigger', $tf_integration_order_data, $billinginfo, $shippinginfo, $tf_integration_order_status );
		do_action( 'tourfic_new_order_zapier_form_trigger', $tf_integration_order_data, $billinginfo, $shippinginfo, $tf_integration_order_status );
	}
}

add_action( 'woocommerce_store_api_checkout_order_processed', 'tourfic_add_order_id_room_checkout_order_processed_block_checkout' );
