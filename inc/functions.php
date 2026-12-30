<?php
// don't load directly
defined( 'ABSPATH' ) || exit;

use Tourfic\Classes\Helper;
use Tourfic\Classes\Room\Availability;
use Tourfic\Classes\Room\Room;

if ( ! function_exists( 'tourfic_get_public_search_request' ) ) {
	/**
	 * Return the verified and sanitized public search request.
	 *
	 * Companion plugins may add owned fields by extending the schema with one of
	 * the supported types: text, key, post_type, absint, decimal, toggle,
	 * key_list, absint_list, or binary_list.
	 *
	 * @return array<string, mixed>
	 */
	function tourfic_get_public_search_request() {
		$nonce = isset( $_GET['tourfic_search_nonce'] )
			? sanitize_text_field( wp_unslash( $_GET['tourfic_search_nonce'] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, 'tourfic_public_search' ) ) {
			return array();
		}

		$schema = array(
			'type'                     => 'post_type',
			'place'                    => 'text',
			'place-name'               => 'text',
			'destination'              => 'text',
			'pickup'                   => 'text',
			'pickup-name'              => 'text',
			'dropoff'                  => 'text',
			'dropoff-name'             => 'text',
			'check-in-out-date'        => 'text',
			'check-in-date'            => 'text',
			'check-out-date'           => 'text',
			'tour_date'                => 'text',
			'pickup-date'              => 'text',
			'pickup_date'              => 'text',
			'dropoff-date'             => 'text',
			'dropoff_date'             => 'text',
			'pickup-time'              => 'text',
			'pickup_time'              => 'text',
			'dropoff-time'             => 'text',
			'dropoff_time'             => 'text',
			'room-option'              => 'text',
			'adults'                   => 'absint',
			'children'                 => 'absint',
			'infant'                   => 'absint',
			'room'                     => 'absint',
			'min_seat'                 => 'absint',
			'max_seat'                 => 'absint',
			'tf-author'                => 'absint',
			'from'                     => 'decimal',
			'to'                       => 'decimal',
			'driver_age'               => 'toggle',
			'same_location'            => 'toggle',
			'features'                 => 'key_list',
			'types'                    => 'key_list',
			'room_types'               => 'key_list',
			'car_brand'                => 'absint_list',
			'children_ages'            => 'absint_list',
			'car_transmission'         => 'binary_list',
			'carplay_android_auto'     => 'binary_list',
			'car_category'             => 'key_list',
			'car_fueltype'             => 'key_list',
			'car_engine_year'          => 'key_list',
		);

		/**
		 * Filter the allowlisted public search request schema.
		 *
		 * @param array<string, string> $schema Field names mapped to sanitizer types.
		 */
		$schema = apply_filters( 'tourfic_public_search_request_schema', $schema );
		if ( ! is_array( $schema ) ) {
			return array();
		}

		$supported_types = array(
			'text',
			'key',
			'post_type',
			'absint',
			'decimal',
			'toggle',
			'key_list',
			'absint_list',
			'binary_list',
		);
		$request         = array();

		foreach ( $schema as $field => $type ) {
			if (
				! is_string( $field ) ||
				! preg_match( '/^[a-z0-9_-]+$/', $field ) ||
				! in_array( $type, $supported_types, true ) ||
				! isset( $_GET[ $field ] )
			) {
				continue;
			}

			$value = map_deep( wp_unslash( $_GET[ $field ] ), 'sanitize_text_field' );

			switch ( $type ) {
				case 'text':
					if ( is_scalar( $value ) ) {
						$request[ $field ] = sanitize_text_field( (string) $value );
					}
					break;

				case 'key':
					if ( is_scalar( $value ) ) {
						$request[ $field ] = sanitize_key( (string) $value );
					}
					break;

				case 'post_type':
					if ( is_scalar( $value ) ) {
						$post_type = sanitize_key( (string) $value );
						if ( in_array( $post_type, array( 'tf_tours', 'tf_hotel', 'tf_room', 'tf_apartment', 'tf_carrental' ), true ) ) {
							$request[ $field ] = $post_type;
						}
					}
					break;

				case 'absint':
					if ( is_scalar( $value ) ) {
						$request[ $field ] = absint( $value );
					}
					break;

				case 'decimal':
					if ( is_scalar( $value ) ) {
						$decimal = sanitize_text_field( (string) $value );
						if ( preg_match( '/^\d+(?:\.\d+)?$/', $decimal ) ) {
							$request[ $field ] = $decimal;
						}
					}
					break;

				case 'toggle':
					if ( is_scalar( $value ) ) {
						$request[ $field ] = 'on' === sanitize_key( (string) $value ) ? 'on' : '';
					}
					break;

				case 'key_list':
					$items             = is_array( $value ) ? $value : explode( ',', (string) $value );
					$request[ $field ] = array_values(
						array_filter(
							array_map(
								static function ( $item ) {
									return is_scalar( $item ) ? sanitize_key( (string) $item ) : '';
								},
								$items
							)
						)
					);
					break;

				case 'absint_list':
					$items             = is_array( $value ) ? $value : explode( ',', (string) $value );
					$request[ $field ] = array_values(
						array_filter(
							array_map(
								static function ( $item ) {
									return is_scalar( $item ) ? absint( $item ) : 0;
								},
								$items
							)
						)
					);
					break;

				case 'binary_list':
					$items             = is_array( $value ) ? $value : explode( ',', (string) $value );
					$request[ $field ] = array_values(
						array_filter(
							array_map(
								static function ( $item ) {
									$item = is_scalar( $item ) ? sanitize_key( (string) $item ) : '';

									return in_array( $item, array( '0', '1' ), true ) ? $item : null;
								},
								$items
							),
							static function ( $item ) {
								return null !== $item;
							}
						)
					);
					break;
			}
		}

		return $request;
	}
}

if ( ! function_exists( 'tourfic_is_block_theme' ) ) {
	/**
	 * Check for a block theme without breaking WordPress versions before 5.9.
	 *
	 * @return bool
	 */
	function tourfic_is_block_theme() {
		$block_theme_check = 'wp_is_block_theme';

		return function_exists( $block_theme_check ) && $block_theme_check();
	}
}

if ( ! function_exists( 'tourfic_render_block_header_area' ) ) {
	/**
	 * Render the block-theme header area when the API is available.
	 *
	 * @return void
	 */
	function tourfic_render_block_header_area() {
		$header_renderer = 'block_header_area';
		if ( function_exists( $header_renderer ) ) {
			$header_renderer();
		}
	}
}

if ( ! function_exists( 'tourfic_render_block_footer_area' ) ) {
	/**
	 * Render the block-theme footer area when the API is available.
	 *
	 * @return void
	 */
	function tourfic_render_block_footer_area() {
		$footer_renderer = 'block_footer_area';
		if ( function_exists( $footer_renderer ) ) {
			$footer_renderer();
		}
	}
}

/**
 * Show admin warning if a required file is missing
 */
function tourfic_file_missing( $files = '' ) {

	if ( is_admin() ) {
		if ( ! empty( $files ) ) {
			$class   = 'notice notice-error';
			$message = '<strong>' . $files . '</strong>' . esc_html__( ' file is missing! It is required to function Tourfic properly!', 'tourfic' );

			printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), wp_kses_post( $message ) );
		}
	}

}

add_action( 'admin_notices', 'tourfic_file_missing' );

if ( ! function_exists( 'tourfic_tour_traveler_info_mode_settings' ) ) {
	/**
	 * Inject tour traveler info collection mode under Tour Options -> Extras.
	 *
	 * @param array $sections Settings sections.
	 * @return array
	 */
	function tourfic_tour_traveler_info_mode_settings( $sections ) {
		if ( empty( $sections['tour_booking_settings']['fields'] ) || ! is_array( $sections['tour_booking_settings']['fields'] ) ) {
			return $sections;
		}

		foreach ( $sections['tour_booking_settings']['fields'] as $field ) {
			if ( ! empty( $field['id'] ) && 'tour_traveler_info_collection_mode' === $field['id'] ) {
				return $sections;
			}
		}

		$mode_field = array(
			'id'         => 'tour_traveler_info_collection_mode',
			'type'       => 'select',
			'label'      => esc_html__( 'Traveler Info Collection Mode', 'tourfic' ),
			'subtitle'   => esc_html__( 'Choose whether to collect traveler details for all travelers or only one traveler.', 'tourfic' ),
			'options'    => array(
				'all'    => esc_html__( 'All Travelers', 'tourfic' ),
				'single' => esc_html__( 'One Traveler', 'tourfic' ),
			),
			'default'    => 'all',
			'dependency' => array(
				array( 'disable_traveller_info', '==', 'true' ),
			),
		);

		$insert_index = null;
		foreach ( $sections['tour_booking_settings']['fields'] as $index => $field ) {
			if ( ! empty( $field['id'] ) && 'disable_traveller_info' === $field['id'] ) {
				$insert_index = $index + 1;
				break;
			}
		}

		if ( null === $insert_index ) {
			$sections['tour_booking_settings']['fields'][] = $mode_field;
		} else {
			array_splice( $sections['tour_booking_settings']['fields'], $insert_index, 0, array( $mode_field ) );
		}

		return $sections;
	}
}
add_filter( 'tourfic_settings_sections', 'tourfic_tour_traveler_info_mode_settings', 30 );

if ( ! function_exists( 'tourfic_tour_traveler_compliance_settings' ) ) {
	/**
	 * Inject traveler compliance settings into Tour options.
	 *
	 * @param array $sections Settings sections.
	 * @return array
	 */
	function tourfic_tour_traveler_compliance_settings( $sections ) {
		if ( empty( $sections['tour_booking_settings']['fields'] ) || ! is_array( $sections['tour_booking_settings']['fields'] ) ) {
			return $sections;
		}

		$fields = $sections['tour_booking_settings']['fields'];

		$has_age_validation_setting = false;
		foreach ( $fields as $field ) {
			if ( ! empty( $field['id'] ) && 'tour_traveler_age_validation' === $field['id'] ) {
				$has_age_validation_setting = true;
				break;
			}
		}

		if ( ! $has_age_validation_setting ) {
			$age_validation_fields = array(
				array(
					'id'         => 'tour_traveler_age_validation',
					'type'       => 'switch',
					'label'      => esc_html__( 'Enable Traveler Age Validation', 'tourfic' ),
					'subtitle'   => esc_html__( 'Validate configured traveler date fields against adult, child, and infant age limits during booking.', 'tourfic' ),
					'label_on'   => esc_html__( 'Yes', 'tourfic' ),
					'label_off'  => esc_html__( 'No', 'tourfic' ),
					'default'    => '0',
					'dependency' => array(
						array( 'disable_traveller_info', '==', 'true' ),
					),
				),
				array(
					'id'         => 'tour_traveler_adult_min_age',
					'type'       => 'number',
					'label'      => esc_html__( 'Adult Minimum Age', 'tourfic' ),
					'subtitle'   => esc_html__( 'Travelers at or above this age are treated as adults.', 'tourfic' ),
					'default'    => 12,
					'dependency' => array(
						array( 'disable_traveller_info', '==', 'true' ),
						array( 'tour_traveler_age_validation', '==', 'true' ),
					),
				),
				array(
					'id'         => 'tour_traveler_child_min_age',
					'type'       => 'number',
					'label'      => esc_html__( 'Child Minimum Age', 'tourfic' ),
					'subtitle'   => esc_html__( 'Travelers from this age up to the adult minimum age are treated as children.', 'tourfic' ),
					'default'    => 2,
					'dependency' => array(
						array( 'disable_traveller_info', '==', 'true' ),
						array( 'tour_traveler_age_validation', '==', 'true' ),
					),
				),
				array(
					'id'         => 'tour_traveler_infant_max_age',
					'type'       => 'number',
					'label'      => esc_html__( 'Infant Maximum Age', 'tourfic' ),
					'subtitle'   => esc_html__( 'Travelers below this age are treated as infants.', 'tourfic' ),
					'default'    => 2,
					'dependency' => array(
						array( 'disable_traveller_info', '==', 'true' ),
						array( 'tour_traveler_age_validation', '==', 'true' ),
					),
				),
			);

			$insert_index = null;
			foreach ( $fields as $index => $field ) {
				if ( ! empty( $field['id'] ) && 'tour_traveler_info_collection_mode' === $field['id'] ) {
					$insert_index = $index + 1;
					break;
				}
			}

			if ( null === $insert_index ) {
				$fields = array_merge( $fields, $age_validation_fields );
			} else {
				array_splice( $fields, $insert_index, 0, $age_validation_fields );
			}
		}

		foreach ( $fields as &$field ) {
			if ( empty( $field['id'] ) || 'without-payment-field' !== $field['id'] || empty( $field['fields'] ) || ! is_array( $field['fields'] ) ) {
				continue;
			}

			$has_age_validation_toggle = false;
			foreach ( $field['fields'] as $sub_field ) {
				if ( ! empty( $sub_field['id'] ) && 'reg-field-age-validation' === $sub_field['id'] ) {
					$has_age_validation_toggle = true;
					break;
				}
			}

			foreach ( $field['fields'] as $sub_index => &$sub_field ) {
				if ( ! empty( $sub_field['id'] ) && 'reg-fields-type' === $sub_field['id'] && ! empty( $sub_field['options'] ) && is_array( $sub_field['options'] ) ) {
					if ( ! array_key_exists( 'file', $sub_field['options'] ) ) {
						$sub_field['options']['file'] = esc_html__( 'File Upload', 'tourfic' );
					}
				}

				if ( ! $has_age_validation_toggle && ! empty( $sub_field['id'] ) && 'reg-field-required' === $sub_field['id'] ) {
					array_splice(
						$field['fields'],
						$sub_index + 1,
						0,
						array(
							array(
								'id'         => 'reg-field-age-validation',
								'type'       => 'switch',
								'label'      => esc_html__( 'Validate Age Limit?', 'tourfic' ),
								'label_on'   => esc_html__( 'Yes', 'tourfic' ),
								'label_off'  => esc_html__( 'No', 'tourfic' ),
								'default'    => '0',
								'dependency' => array(
									array( 'reg-fields-type', '==', 'date' ),
								),
								'class'      => 'tf_hidden_fields',
							),
						)
					);
					$has_age_validation_toggle = true;
				}
			}
			unset( $sub_field );
		}
		unset( $field );

		$sections['tour_booking_settings']['fields'] = $fields;

		return $sections;
	}
}
add_filter( 'tourfic_settings_sections', 'tourfic_tour_traveler_compliance_settings', 35 );

if ( ! function_exists( 'tourfic_tour_is_global_traveler_info_enabled' ) ) {
	/**
	 * Check whether global tour traveler info is enabled.
	 *
	 * @return bool
	 */
	function tourfic_tour_is_global_traveler_info_enabled() {
		return ! empty( Helper::tfopt( 'disable_traveller_info' ) );
	}
}

if ( ! function_exists( 'tourfic_tour_is_traveler_info_enabled' ) ) {
	/**
	 * Check whether traveler info should be collected for a tour.
	 *
	 * @param array $tour_meta Tour meta settings.
	 * @return bool
	 */
	function tourfic_tour_is_traveler_info_enabled( $tour_meta = array() ) {
		if ( ! tourfic_tour_is_global_traveler_info_enabled() ) {
			return false;
		}

		if ( ! is_array( $tour_meta ) ) {
			return false;
		}

		return ! empty( $tour_meta['tour-traveler-info'] );
	}
}

if ( ! function_exists( 'tourfic_tour_get_traveler_info_fields' ) ) {
	/**
	 * Get configured tour traveler info fields.
	 *
	 * @return array
	 */
	function tourfic_tour_get_traveler_info_fields() {
		$fields = Helper::tfopt( 'without-payment-field' );
		$fields = ! empty( $fields ) ? Helper::tf_data_types( $fields ) : array();

		return is_array( $fields ) ? $fields : array();
	}
}

if ( ! function_exists( 'tourfic_tour_get_age_validation_settings' ) ) {
	/**
	 * Get traveler age validation settings.
	 *
	 * @return array
	 */
	function tourfic_tour_get_age_validation_settings() {
		$adult_min_age  = Helper::tfopt( 'tour_traveler_adult_min_age' );
		$child_min_age  = Helper::tfopt( 'tour_traveler_child_min_age' );
		$infant_max_age = Helper::tfopt( 'tour_traveler_infant_max_age' );

		return array(
			'enabled'         => ! empty( Helper::tfopt( 'tour_traveler_age_validation' ) ),
			'adult_min_age'   => '' !== (string) $adult_min_age ? max( 1, absint( $adult_min_age ) ) : 12,
			'child_min_age'   => '' !== (string) $child_min_age ? absint( $child_min_age ) : 2,
			'infant_max_age'  => '' !== (string) $infant_max_age ? max( 1, absint( $infant_max_age ) ) : 2,
			'date_format'     => tourfic_tour_get_user_date_format(),
			'collection_mode' => ! empty( Helper::tfopt( 'tour_traveler_info_collection_mode' ) ) ? sanitize_key( Helper::tfopt( 'tour_traveler_info_collection_mode' ) ) : 'all',
		);
	}
}

if ( ! function_exists( 'tourfic_tour_get_user_date_format' ) ) {
	/**
	 * Get configured user-facing date format.
	 *
	 * @return string
	 */
	function tourfic_tour_get_user_date_format() {
		$date_format = ! empty( Helper::tfopt( 'tf-date-format-for-users' ) ) ? sanitize_text_field( Helper::tfopt( 'tf-date-format-for-users' ) ) : 'Y/m/d';
		$allowed     = array( 'Y/m/d', 'd/m/Y', 'm/d/Y', 'Y-m-d', 'd-m-Y', 'm-d-Y', 'Y.m.d', 'd.m.Y', 'm.d.Y' );

		return in_array( $date_format, $allowed, true ) ? $date_format : 'Y/m/d';
	}
}

if ( ! function_exists( 'tourfic_tour_get_supported_date_formats' ) ) {
	/**
	 * Get date formats supported by traveler age validation.
	 *
	 * @return array
	 */
	function tourfic_tour_get_supported_date_formats() {
		return array(
			'Y/m/d',
			'Y-m-d',
			'Y.m.d',
			'd/m/Y',
			'd-m-Y',
			'd.m.Y',
			'm/d/Y',
			'm-d-Y',
			'm.d.Y',
		);
	}
}

if ( ! function_exists( 'tourfic_tour_get_age_validation_field_names' ) ) {
	/**
	 * Get traveler date field names that should be age-validated.
	 *
	 * @return array
	 */
	function tourfic_tour_get_age_validation_field_names() {
		$settings = tourfic_tour_get_age_validation_settings();
		if ( empty( $settings['enabled'] ) ) {
			return array();
		}

		$field_names = array();
		$fields      = tourfic_tour_get_traveler_info_fields();

		if ( empty( $fields ) ) {
			return array( 'tf_dob' );
		}

		foreach ( $fields as $field ) {
			if ( empty( $field['reg-fields-type'] ) || 'date' !== $field['reg-fields-type'] || empty( $field['reg-field-age-validation'] ) || empty( $field['reg-field-name'] ) ) {
				continue;
			}

			$field_names[] = sanitize_key( $field['reg-field-name'] );
		}

		return array_values( array_unique( array_filter( $field_names ) ) );
	}
}

if ( ! function_exists( 'tourfic_tour_get_file_upload_fields' ) ) {
	/**
	 * Get configured traveler file upload fields.
	 *
	 * @return array
	 */
	function tourfic_tour_get_file_upload_fields() {
		$file_fields = array();

		foreach ( tourfic_tour_get_traveler_info_fields() as $field ) {
			if ( empty( $field['reg-fields-type'] ) || 'file' !== $field['reg-fields-type'] || empty( $field['reg-field-name'] ) ) {
				continue;
			}

			$field_name = sanitize_key( $field['reg-field-name'] );
			$file_fields[ $field_name ] = array(
				'name'     => $field_name,
				'label'    => ! empty( $field['reg-field-label'] ) ? sanitize_text_field( $field['reg-field-label'] ) : $field_name,
				'required' => ! empty( $field['reg-field-required'] ),
			);
		}

		return $file_fields;
	}
}

if ( ! function_exists( 'tourfic_tour_get_frontend_compliance_config' ) ) {
	/**
	 * Get traveler compliance config for localized frontend JS.
	 *
	 * @return array
	 */
	function tourfic_tour_get_frontend_compliance_config() {
		$settings = tourfic_tour_get_age_validation_settings();

		return array(
			'enabled'         => ! empty( $settings['enabled'] ),
			'field_names'     => tourfic_tour_get_age_validation_field_names(),
			'adult_min_age'   => max( 1, absint( $settings['adult_min_age'] ) ),
			'child_min_age'   => absint( $settings['child_min_age'] ),
			'infant_max_age'  => max( 1, absint( $settings['infant_max_age'] ) ),
			'date_format'     => $settings['date_format'],
			'collection_mode' => $settings['collection_mode'],
		);
	}
}

if ( ! function_exists( 'tourfic_tour_parse_date_by_format' ) ) {
	/**
	 * Parse a date string by a strict Tourfic date format.
	 *
	 * @param string $date_string Date string.
	 * @param string $date_format Date format.
	 * @return DateTimeImmutable|null
	 */
	function tourfic_tour_parse_date_by_format( $date_string, $date_format ) {
		$date_string = trim( (string) $date_string );
		$date_format = trim( (string) $date_format );
		if ( '' === $date_string || '' === $date_format ) {
			return null;
		}

		if ( ! preg_match( '/[^A-Za-z]/', $date_format, $separator_match ) ) {
			return null;
		}

		$separator    = $separator_match[0];
		$format_parts = explode( $separator, $date_format );
		if ( 3 !== count( $format_parts ) ) {
			return null;
		}

		$pattern_parts = array();
		foreach ( $format_parts as $part ) {
			if ( 'Y' === $part ) {
				$pattern_parts[] = '(?P<Y>\d{4})';
			} elseif ( 'm' === $part ) {
				$pattern_parts[] = '(?P<m>\d{1,2})';
			} elseif ( 'd' === $part ) {
				$pattern_parts[] = '(?P<d>\d{1,2})';
			} else {
				return null;
			}
		}

		$pattern = '/^' . implode( preg_quote( $separator, '/' ), $pattern_parts ) . '$/';
		if ( ! preg_match( $pattern, $date_string, $matches ) ) {
			return null;
		}

		$year  = absint( $matches['Y'] );
		$month = absint( $matches['m'] );
		$day   = absint( $matches['d'] );
		if ( ! checkdate( $month, $day, $year ) ) {
			return null;
		}

		return new DateTimeImmutable( sprintf( '%04d-%02d-%02d 00:00:00', $year, $month, $day ), wp_timezone() );
	}
}

if ( ! function_exists( 'tourfic_tour_parse_user_date' ) ) {
	/**
	 * Parse a date using Tourfic's configured date format and canonical fallbacks.
	 *
	 * @param string $date_string Date string.
	 * @return DateTimeImmutable|null
	 */
	function tourfic_tour_parse_user_date( $date_string ) {
		$date_string = sanitize_text_field( (string) $date_string );
		if ( '' === $date_string ) {
			return null;
		}

		$date_parts = tourfic_split_date_range( $date_string, false );
		if ( ! empty( $date_parts[0] ) ) {
			$date_string = $date_parts[0];
		}

		$date_formats = array_values(
			array_unique(
				array_merge(
					array( tourfic_tour_get_user_date_format() ),
					tourfic_tour_get_supported_date_formats()
				)
			)
		);
		foreach ( $date_formats as $date_format ) {
			$date = tourfic_tour_parse_date_by_format( $date_string, $date_format );

			if ( $date instanceof DateTimeImmutable ) {
				return $date;
			}
		}

		return null;
	}
}

if ( ! function_exists( 'tourfic_tour_get_reference_timestamp' ) ) {
	/**
	 * Get booking reference timestamp from selected tour date.
	 *
	 * @param string $tour_date Tour date.
	 * @return int
	 */
	function tourfic_tour_get_reference_timestamp( $tour_date ) {
		$date = tourfic_tour_parse_user_date( $tour_date );

		return $date instanceof DateTimeImmutable ? $date->getTimestamp() : current_time( 'timestamp' );
	}
}

if ( ! function_exists( 'tourfic_tour_calculate_age' ) ) {
	/**
	 * Calculate traveler age.
	 *
	 * @param string   $date_string    Date string.
	 * @param int|null $reference_time Reference timestamp.
	 * @return int|null
	 */
	function tourfic_tour_calculate_age( $date_string, $reference_time = null ) {
		$dob_date = tourfic_tour_parse_user_date( $date_string );
		if ( ! $dob_date instanceof DateTimeImmutable ) {
			return null;
		}

		if ( is_numeric( $reference_time ) ) {
			$reference_date = ( new DateTimeImmutable( '@' . (int) $reference_time ) )->setTimezone( wp_timezone() );
		} else {
			$reference_date = new DateTimeImmutable( 'now', wp_timezone() );
		}

		if ( $reference_date < $dob_date ) {
			return null;
		}

		return (int) $dob_date->diff( $reference_date )->y;
	}
}

if ( ! function_exists( 'tourfic_tour_get_passenger_type_map' ) ) {
	/**
	 * Get traveler index to passenger type map.
	 *
	 * @param int $adults   Adults.
	 * @param int $children Children.
	 * @param int $infants  Infants.
	 * @return array
	 */
	function tourfic_tour_get_passenger_type_map( $adults, $children, $infants ) {
		$map   = array();
		$index = 1;

		for ( $count = 0; $count < $adults; $count++, $index++ ) {
			$map[ $index ] = 'adult';
		}

		for ( $count = 0; $count < $children; $count++, $index++ ) {
			$map[ $index ] = 'child';
		}

		for ( $count = 0; $count < $infants; $count++, $index++ ) {
			$map[ $index ] = 'infant';
		}

		return $map;
	}
}

if ( ! function_exists( 'tourfic_tour_age_matches_passenger_type' ) ) {
	/**
	 * Check if age matches passenger type.
	 *
	 * @param string $passenger_type Passenger type.
	 * @param int    $age            Traveler age.
	 * @return bool
	 */
	function tourfic_tour_age_matches_passenger_type( $passenger_type, $age ) {
		$settings      = tourfic_tour_get_age_validation_settings();
		$adult_min_age = max( 1, absint( $settings['adult_min_age'] ) );
		$child_min_age = absint( $settings['child_min_age'] );
		$infant_max_age = max( 1, absint( $settings['infant_max_age'] ) );

		if ( 'adult' === $passenger_type ) {
			return $age >= $adult_min_age;
		}

		if ( 'child' === $passenger_type ) {
			return $age >= $child_min_age && $age < $adult_min_age;
		}

		if ( 'infant' === $passenger_type ) {
			return $age < $infant_max_age;
		}

		return true;
	}
}

if ( ! function_exists( 'tourfic_tour_sanitize_traveler_details' ) ) {
	/**
	 * Sanitize nested traveler form values.
	 *
	 * @param mixed $value Raw traveler value.
	 * @return mixed
	 */
	function tourfic_tour_sanitize_traveler_details( $value ) {
		if ( is_array( $value ) ) {
			$sanitized = array();
			foreach ( $value as $key => $item ) {
				$sanitized_key               = is_int( $key ) || ctype_digit( (string) $key ) ? absint( $key ) : sanitize_key( $key );
				$sanitized[ $sanitized_key ] = tourfic_tour_sanitize_traveler_details( $item );
			}

			return $sanitized;
		}

		if ( ! is_scalar( $value ) ) {
			return '';
		}

		// sanitize_text_field() keeps "< span …>"; traveler values are plain text, so tag-like
		// "<" constructs are removed too (see Helper::tf_clean_contact_details()).
		return \Tourfic\Classes\Helper::tf_clean_contact_details( sanitize_text_field( (string) $value ) );
	}
}

if ( ! function_exists( 'tourfic_tour_normalize_file_field_value' ) ) {
	/**
	 * Normalize stored file field value.
	 *
	 * @param mixed $value Raw value.
	 * @return array
	 */
	function tourfic_tour_normalize_file_field_value( $value ) {
		if ( is_object( $value ) ) {
			$value = (array) $value;
		}

		if ( ! is_array( $value ) ) {
			return array();
		}

		return array(
			'attachment_id' => ! empty( $value['attachment_id'] ) ? absint( $value['attachment_id'] ) : 0,
			'filename'      => ! empty( $value['filename'] ) ? sanitize_file_name( $value['filename'] ) : '',
		);
	}
}

if ( ! function_exists( 'tourfic_tour_get_uploaded_traveler_file' ) ) {
	/**
	 * Get nested traveler file upload from request.
	 *
	 * @param int    $traveler_index Traveler index.
	 * @param string $field_name     Field name.
	 * @param array  $files          Files array.
	 * @return array|null
	 */
	function tourfic_tour_get_uploaded_traveler_file( $traveler_index, $field_name, $files = array() ) {
		if ( empty( $files ) || ! is_array( $files ) || empty( $files['traveller']['name'][ $traveler_index ][ $field_name ] ) ) {
			return null;
		}

		return array(
			'name'     => sanitize_file_name( wp_unslash( $files['traveller']['name'][ $traveler_index ][ $field_name ] ) ),
			'type'     => isset( $files['traveller']['type'][ $traveler_index ][ $field_name ] )
				? sanitize_mime_type( wp_unslash( $files['traveller']['type'][ $traveler_index ][ $field_name ] ) )
				: '',
			'tmp_name' => isset( $files['traveller']['tmp_name'][ $traveler_index ][ $field_name ] )
				? sanitize_text_field( wp_unslash( $files['traveller']['tmp_name'][ $traveler_index ][ $field_name ] ) )
				: '',
			'error'    => isset( $files['traveller']['error'][ $traveler_index ][ $field_name ] )
				? absint( $files['traveller']['error'][ $traveler_index ][ $field_name ] )
				: UPLOAD_ERR_NO_FILE,
			'size'     => isset( $files['traveller']['size'][ $traveler_index ][ $field_name ] )
				? absint( $files['traveller']['size'][ $traveler_index ][ $field_name ] )
				: 0,
		);
	}
}

if ( ! function_exists( 'tourfic_tour_validate_traveler_document_upload' ) ) {
	/**
	 * Validate uploaded traveler document.
	 *
	 * @param array $file Uploaded file.
	 * @return true|WP_Error
	 */
	function tourfic_tour_validate_traveler_document_upload( $file ) {
		if ( empty( $file['name'] ) || empty( $file['tmp_name'] ) || ! empty( $file['error'] ) ) {
			return new WP_Error( 'tf_traveler_file_upload_error', esc_html__( 'The traveler document upload failed. Please try again.', 'tourfic' ) );
		}

		$check     = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
		$extension = ! empty( $check['ext'] ) ? strtolower( $check['ext'] ) : '';

		if ( ! in_array( $extension, array( 'pdf', 'jpg', 'jpeg', 'png' ), true ) ) {
			return new WP_Error( 'tf_traveler_invalid_file_type', esc_html__( 'Only PDF, JPG, JPEG, and PNG files are allowed.', 'tourfic' ) );
		}

		if ( ! empty( $file['size'] ) && (int) $file['size'] > wp_max_upload_size() ) {
			return new WP_Error( 'tf_traveler_file_too_large', esc_html__( 'The uploaded traveler document exceeds the allowed file size.', 'tourfic' ) );
		}

		return true;
	}
}

if ( ! function_exists( 'tourfic_tour_unique_traveler_document_filename' ) ) {
	/**
	 * Generate a unique traveler document filename.
	 *
	 * @param string $dir  Upload dir.
	 * @param string $name Original name.
	 * @param string $ext  Extension.
	 * @return string
	 */
	function tourfic_tour_unique_traveler_document_filename( $dir, $name, $ext ) {
		unset( $dir, $name );

		return 'tf-traveler-' . wp_generate_password( 16, false, false ) . $ext;
	}
}

if ( ! function_exists( 'tourfic_tour_store_traveler_document_upload' ) ) {
	/**
	 * Upload and attach a traveler document.
	 *
	 * @param array  $file           Uploaded file.
	 * @param int    $post_id        Tour post ID.
	 * @param string $field_name     Field name.
	 * @param int    $traveler_index Traveler index.
	 * @return array|WP_Error
	 */
	function tourfic_tour_store_traveler_document_upload( $file, $post_id, $field_name, $traveler_index ) {
		$validation = tourfic_tour_validate_traveler_document_upload( $file );
		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		$upload = wp_handle_upload(
			$file,
			array(
				'test_form'                => false,
				'mimes'                    => array(
					'pdf'  => 'application/pdf',
					'jpg'  => 'image/jpeg',
					'jpeg' => 'image/jpeg',
					'png'  => 'image/png',
				),
				'unique_filename_callback' => 'tourfic_tour_unique_traveler_document_filename',
			)
		);

		if ( ! empty( $upload['error'] ) ) {
			return new WP_Error( 'tf_traveler_upload_error', sanitize_text_field( $upload['error'] ) );
		}

		$attachment = array(
			'post_mime_type' => $upload['type'],
			'post_title'     => sanitize_file_name( wp_basename( $file['name'] ) ),
			'post_content'   => '',
			'post_status'    => 'private',
		);

		$attachment_id = wp_insert_attachment( $attachment, $upload['file'], $post_id );
		if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
			return new WP_Error( 'tf_traveler_attachment_error', esc_html__( 'Unable to save the uploaded traveler document.', 'tourfic' ) );
		}

		$attachment_data = wp_generate_attachment_metadata( $attachment_id, $upload['file'] );
		wp_update_attachment_metadata( $attachment_id, $attachment_data );

		update_post_meta( $attachment_id, '_tf_traveler_document_original_filename', sanitize_file_name( $file['name'] ) );
		update_post_meta( $attachment_id, '_tf_traveler_document_field_name', sanitize_key( $field_name ) );
		update_post_meta( $attachment_id, '_tf_traveler_document_index', absint( $traveler_index ) );
		update_post_meta( $attachment_id, '_tf_traveler_document_post_id', absint( $post_id ) );

		return array(
			'attachment_id' => absint( $attachment_id ),
			'filename'      => sanitize_file_name( $file['name'] ),
		);
	}
}

if ( ! function_exists( 'tourfic_tour_process_traveler_document_fields' ) ) {
	/**
	 * Process traveler document uploads and preserve existing values.
	 *
	 * @param array $traveler_details          Traveler details.
	 * @param int   $post_id                   Tour post ID.
	 * @param array $files                     Files array.
	 * @param array $expected_traveler_indexes Traveler indexes expected to have upload fields.
	 * @return array|WP_Error
	 */
	function tourfic_tour_process_traveler_document_fields(
		$traveler_details,
		$post_id,
		$files = array(),
		$expected_traveler_indexes = array()
	) {
		$file_fields = tourfic_tour_get_file_upload_fields();
		if ( empty( $file_fields ) ) {
			return $traveler_details;
		}

		$traveler_details = is_array( $traveler_details ) ? $traveler_details : array();
		$files            = is_array( $files ) ? $files : array();
		$file_indexes     = ! empty( $files['traveller']['name'] ) && is_array( $files['traveller']['name'] )
			? array_keys( $files['traveller']['name'] )
			: array();
		$traveler_indexes = array_values(
			array_filter(
				array_unique(
					array_map(
						'absint',
						array_merge( array_keys( $traveler_details ), $file_indexes, $expected_traveler_indexes )
					)
				)
			)
		);

		foreach ( $traveler_indexes as $traveler_index ) {
			$traveler_data = ! empty( $traveler_details[ $traveler_index ] ) && is_array( $traveler_details[ $traveler_index ] )
				? $traveler_details[ $traveler_index ]
				: array();
			if ( empty( $traveler_details[ $traveler_index ] ) || ! is_array( $traveler_details[ $traveler_index ] ) ) {
				$traveler_details[ $traveler_index ] = array();
			}

			foreach ( $file_fields as $field_name => $field ) {
				$uploaded_file = tourfic_tour_get_uploaded_traveler_file( $traveler_index, $field_name, $files );
				$existing_file = ! empty( $traveler_data[ $field_name ] ) ? tourfic_tour_normalize_file_field_value( $traveler_data[ $field_name ] ) : array();

				if ( ! empty( $uploaded_file ) ) {
					$stored_file = tourfic_tour_store_traveler_document_upload( $uploaded_file, $post_id, $field_name, $traveler_index );
					if ( is_wp_error( $stored_file ) ) {
						return $stored_file;
					}

					$traveler_details[ $traveler_index ][ $field_name ] = $stored_file;
					continue;
				}

				if ( ! empty( $existing_file ) ) {
					$traveler_details[ $traveler_index ][ $field_name ] = $existing_file;
					continue;
				}

				if ( ! empty( $field['required'] ) ) {
					return new WP_Error( 'tf_traveler_required_file_missing', esc_html__( 'Please upload the required traveler document before continuing.', 'tourfic' ) );
				}
			}
		}

		return $traveler_details;
	}
}

if ( ! function_exists( 'tourfic_tour_get_traveler_field_value' ) ) {
	/**
	 * Get a traveler field value by normalized field name.
	 *
	 * @param array  $traveler_data Traveler data.
	 * @param string $field_name     Normalized field name.
	 * @return mixed|null
	 */
	function tourfic_tour_get_traveler_field_value( $traveler_data, $field_name ) {
		if ( ! is_array( $traveler_data ) ) {
			return null;
		}

		if ( array_key_exists( $field_name, $traveler_data ) ) {
			return $traveler_data[ $field_name ];
		}

		foreach ( $traveler_data as $posted_field_name => $posted_value ) {
			if ( sanitize_key( $posted_field_name ) === $field_name ) {
				return $posted_value;
			}
		}

		return null;
	}
}

if ( ! function_exists( 'tourfic_tour_validate_traveler_age_limits' ) ) {
	/**
	 * Validate traveler ages against passenger types.
	 *
	 * @param array  $traveler_details        Traveler details.
	 * @param int    $adults                  Adult count.
	 * @param int    $children                Child count.
	 * @param int    $infants                 Infant count.
	 * @param string $tour_date               Tour date.
	 * @param bool   $require_traveler_fields Whether expected traveler fields must be present.
	 * @return true|WP_Error
	 */
	function tourfic_tour_validate_traveler_age_limits( $traveler_details, $adults, $children, $infants, $tour_date, $require_traveler_fields = false ) {
		$settings    = tourfic_tour_get_age_validation_settings();
		$field_names = tourfic_tour_get_age_validation_field_names();

		if ( empty( $settings['enabled'] ) || empty( $field_names ) ) {
			return true;
		}

		$total_people = $adults + $children + $infants;
		if ( 'single' === $settings['collection_mode'] && $total_people > 1 ) {
			return true;
		}

		$type_map       = tourfic_tour_get_passenger_type_map( $adults, $children, $infants );
		$traveler_details = is_array( $traveler_details ) ? $traveler_details : array();

		if ( empty( $traveler_details ) && ! $require_traveler_fields ) {
			return true;
		}

		$reference_date = tourfic_tour_parse_user_date( $tour_date );
		if ( ! $reference_date instanceof DateTimeImmutable ) {
			return new WP_Error( 'tf_traveler_booking_date_required', esc_html__( 'You must select booking date', 'tourfic' ) );
		}

		$reference_time = $reference_date->getTimestamp();

		$traveler_indexes = $require_traveler_fields ? array_keys( $type_map ) : array_keys( $traveler_details );
		foreach ( $traveler_indexes as $traveler_index ) {
			$traveler_data = ! empty( $traveler_details[ $traveler_index ] ) ? $traveler_details[ $traveler_index ] : array();
			if ( ! is_array( $traveler_data ) ) {
				if ( $require_traveler_fields ) {
					return new WP_Error( 'tf_traveler_age_mismatch', esc_html__( 'The entered date of birth does not match the selected passenger type.', 'tourfic' ) );
				}

				continue;
			}

			$traveler_index = absint( $traveler_index );
			$passenger_type = ! empty( $type_map[ $traveler_index ] ) ? $type_map[ $traveler_index ] : '';
			if ( '' === $passenger_type ) {
				continue;
			}

			foreach ( $field_names as $field_name ) {
				$field_value = tourfic_tour_get_traveler_field_value( $traveler_data, $field_name );
				if ( empty( $field_value ) || is_array( $field_value ) ) {
					if ( $require_traveler_fields ) {
						return new WP_Error( 'tf_traveler_age_mismatch', esc_html__( 'The entered date of birth does not match the selected passenger type.', 'tourfic' ) );
					}

					continue;
				}

				$age = tourfic_tour_calculate_age( $field_value, $reference_time );
				if ( null === $age || ! tourfic_tour_age_matches_passenger_type( $passenger_type, $age ) ) {
					return new WP_Error( 'tf_traveler_age_mismatch', esc_html__( 'The entered date of birth does not match the selected passenger type.', 'tourfic' ) );
				}
			}
		}

		return true;
	}
}

if ( ! function_exists( 'tourfic_tour_user_can_manage_traveler_documents' ) ) {
	/**
	 * Check if the current user can access a traveler document attachment.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	function tourfic_tour_user_can_manage_traveler_documents( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		$attachment     = $attachment_id ? get_post( $attachment_id ) : null;
		if ( ! $attachment || 'attachment' !== $attachment->post_type || 'private' !== $attachment->post_status ) {
			return false;
		}

		$tour_id = absint( get_post_meta( $attachment_id, '_tf_traveler_document_post_id', true ) );
		if ( ! $tour_id || 'tf_tours' !== get_post_type( $tour_id ) ) {
			return false;
		}

		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}

		if ( ! current_user_can( 'edit_post', $tour_id ) ) {
			return false;
		}

		$user = wp_get_current_user();
		if ( in_array( 'tf_vendor', (array) $user->roles, true ) ) {
			return absint( get_post_field( 'post_author', $tour_id ) ) === get_current_user_id();
		}

		return current_user_can( 'tf_manager_options' ) || current_user_can( 'edit_tf_tourss' );
	}
}

if ( ! function_exists( 'tourfic_tour_get_traveler_document_download_url' ) ) {
	/**
	 * Get secure download URL for traveler document.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string
	 */
	function tourfic_tour_get_traveler_document_download_url( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( $attachment_id <= 0 || ! tourfic_tour_user_can_manage_traveler_documents( $attachment_id ) ) {
			return '';
		}

		return wp_nonce_url(
			admin_url( 'admin-post.php?action=tourfic_download_traveler_document&attachment_id=' . $attachment_id ),
			'tourfic_download_traveler_document_' . $attachment_id
		);
	}
}

if ( ! function_exists( 'tourfic_download_traveler_document' ) ) {
	/**
	 * Download a traveler document.
	 *
	 * @return void
	 */
	function tourfic_download_traveler_document() {
		$attachment_id = isset( $_GET['attachment_id'] ) ? absint( wp_unslash( $_GET['attachment_id'] ) ) : 0;
		$nonce         = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( $attachment_id <= 0 || ! wp_verify_nonce( $nonce, 'tourfic_download_traveler_document_' . $attachment_id ) ) {
			wp_die( esc_html__( 'Invalid download request.', 'tourfic' ) );
		}

		if ( ! tourfic_tour_user_can_manage_traveler_documents( $attachment_id ) ) {
			wp_die( esc_html__( 'You do not have permission to download this file.', 'tourfic' ) );
		}

		$file_path = get_attached_file( $attachment_id );
		if ( empty( $file_path ) || ! file_exists( $file_path ) ) {
			wp_die( esc_html__( 'The requested file is no longer available.', 'tourfic' ) );
		}

		WP_Filesystem();

		global $wp_filesystem;
		$file_contents = $wp_filesystem->get_contents( $file_path );
		if ( false === $file_contents ) {
			wp_die( esc_html__( 'The requested file could not be read.', 'tourfic' ) );
		}

		$file_name = get_post_meta( $attachment_id, '_tf_traveler_document_original_filename', true );
		$file_name = $file_name ? sanitize_file_name( $file_name ) : sanitize_file_name( wp_basename( $file_path ) );
		$file_type = wp_check_filetype( $file_path );
		$mime_type = ! empty( $file_type['type'] ) ? $file_type['type'] : 'application/octet-stream';

		nocache_headers();
		header( 'Content-Description: File Transfer' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Type: ' . $mime_type );
		header( 'Content-Disposition: attachment; filename="' . $file_name . '"' );
		header( 'Content-Length: ' . strlen( $file_contents ) );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary file contents must be sent unchanged.
		echo $file_contents;
		exit;
	}
}
add_action( 'admin_post_tourfic_download_traveler_document', 'tourfic_download_traveler_document' );

/**
 * Car Functions
 */
if ( file_exists( TOURFIC_INC_PATH . 'functions/functions-car.php' ) ) {
	require_once TOURFIC_INC_PATH . 'functions/functions-car.php';
} else {
	tourfic_file_missing( TOURFIC_INC_PATH . 'functions/functions-car.php' );
}

/*
 * Temporary functions
 */
if(!function_exists('tourfic_data_types')){
	function tourfic_data_types( $var ) {
		// Same hardened decoder as Helper::tf_data_types(): no objects are ever created (PHP Object Injection).
		if ( is_callable( array( '\\Tourfic\\Classes\\Helper', 'tf_strip_objects' ) ) ) {
			return \Tourfic\Classes\Helper::tf_data_types( $var );
		}
		if ( ! empty( $var ) && gettype( $var ) == "string" ) {
			$tf_serialize_date = preg_replace_callback( '!s:(\d+):"(.*?)";!', function ( $match ) {
				return ( $match[1] == strlen( $match[2] ) ) ? $match[0] : 's:' . strlen( $match[2] ) . ':"' . $match[2] . '";';
			}, $var );

			return unserialize( $tf_serialize_date, array( 'allowed_classes' => false ) );
		} else {
			return $var;
		}
	}
}

if(!function_exists('tourfic_character_limit_callback')){
	function tourfic_character_limit_callback( $str, $limit, $dots = true ) {
		if ( strlen( $str ) > $limit ) {
			if ( $dots == true ) {
				return substr( $str, 0, $limit ) . '...';
			} else {
				return substr( $str, 0, $limit );
			}
		} else {
			return $str;
		}
	}
}

if(!function_exists('tourfic_is_search_form_tab_type')){
	function tourfic_is_search_form_tab_type( $type, $type_arr ) {
		if ( in_array( $type, $type_arr ) || in_array( 'all', $type_arr ) ) {
			return true;
		}

		return false;
	}
}

if(!function_exists('tourfic_is_search_form_single_tab')){
	function tourfic_is_search_form_single_tab( $type_arr ) {
		if ( count( $type_arr ) === 1 && $type_arr[0] !== 'all' ) {
			return true;
		}

		return false;
	}
}

function tourfic_template_settings() {
	$tf_plugin_installed = get_option( 'tourfic_template_installed' );
	if ( ! empty( $tf_plugin_installed ) ) {
		$template = 'design-1';
	} else {
		$template = 'default';
	}

	return $template;
}

if(!function_exists('tourfic_order_table_data')){
	function tourfic_order_table_data( $query ) {
		if ( class_exists( '\Tourfic\Classes\Helper' ) && is_callable( array( '\Tourfic\Classes\Helper', 'tourfic_order_table_data' ) ) ) {
			return \Tourfic\Classes\Helper::tourfic_order_table_data( $query );
		}

		return array();
	}
}

if ( ! function_exists( 'tourfic_get_user_order_table_data' ) ) {
	function tourfic_get_user_order_table_data( $query ) {
		global $wpdb;
		$allowed_post_types = array( 'hotel', 'tour', 'apartment', 'car', 'room' );
		$query_types        = array_map( 'sanitize_key', (array) ( $query['post_type'] ?? array() ) );
		$query_types        = array_values( array_intersect( $query_types, $allowed_post_types ) );
		$query_customer     = absint( $query['customer_id'] ?? 0 );
		$orders_result      = array();

		if ( empty( $query_types ) || empty( $query_customer ) ) {
			return $orders_result;
		}

		foreach ( $query_types as $query_type ) {
			$type_orders   = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}tf_order_data WHERE post_type = %s AND customer_id = %d ORDER BY order_id DESC",
					$query_type,
					$query_customer
				),
				ARRAY_A
			);
			$orders_result = array_merge( $orders_result, $type_orders );
		}

		usort(
			$orders_result,
			function ( $first_order, $second_order ) {
				return absint( $second_order['order_id'] ) <=> absint( $first_order['order_id'] );
			}
		);

		return $orders_result;
	}
}

if(!function_exists('tourfic_set_order')){
	function tourfic_set_order( $order_data ) {
		global $wpdb;
		$all_order_ids = $wpdb->get_col( "SELECT order_id FROM {$wpdb->prefix}tf_order_data" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		do {
			$order_id = wp_rand( 10000000, 99999999 );
		} while ( in_array( $order_id, $all_order_ids ) );

		$defaults = array(
			'order_id'         => $order_id,
			'post_id'          => 0,
			'post_type'        => '',
			'room_number'      => 0,
			'check_in'         => '',
			'check_out'        => '',
			'billing_details'  => '',
			'shipping_details' => '',
			'order_details'    => '',
			'customer_id'      => 1,
			'payment_method'   => 'cod',
			'status'           => 'processing',
			'order_date'       => gmdate( 'Y-m-d H:i:s' ),
		);

		$order_data = wp_parse_args( $order_data, $defaults );

		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"INSERT INTO {$wpdb->prefix}tf_order_data
				( order_id, post_id, post_type, room_number, check_in, check_out, billing_details, shipping_details, order_details, customer_id, payment_method, ostatus, order_date )
				VALUES ( %d, %d, %s, %d, %s, %s, %s, %s, %s, %d, %s, %s, %s )",
				array(
					$order_data['order_id'],
					sanitize_key( $order_data['post_id'] ),
					$order_data['post_type'],
					$order_data['room_number'],
					$order_data['check_in'],
					$order_data['check_out'],
					wp_json_encode( \Tourfic\Classes\Helper::tf_clean_contact_details( $order_data['billing_details'] ) ),
					wp_json_encode( \Tourfic\Classes\Helper::tf_clean_contact_details( $order_data['shipping_details'] ) ),
					wp_json_encode( $order_data['order_details'] ),
					$order_data['customer_id'],
					$order_data['payment_method'],
					$order_data['status'],
					$order_data['order_date']
				)
			)
		);

		return $order_id;
	}
}

if(!function_exists('tourfic_custom_wp_kses_allow_tags')){
	function tourfic_custom_wp_kses_allow_tags() {
		// Extend post HTML for Tourfic-generated form controls and SVG icons.
		$allowed_tags = wp_kses_allowed_html( 'post' );

		// Add form-related tags to the allowed tags
		$allowed_tags['form'] = array(
			'action'  => true,
			'method'  => true,
			'enctype' => true,
			'class'   => true,
			'id'      => true,
			'data-*'  => true,
		);

		$allowed_tags['input'] = array(
			'type'        => true,
			'name'        => true,
			'value'       => true,
			'placeholder' => true,
			'class'       => true,
			'id'          => true,
			'checked'     => true,
			'data-*'      => true,
		);

		$allowed_tags['select'] = array(
			'name'     => true,
			'class'    => true,
			'id'       => true,
			'data-*'   => true,
			'multiple' => true,
		);

		$allowed_tags['option'] = array(
			'value'  => true,
			'class'  => true,
			'id'     => true,
			'data-*' => true,
		);

		$allowed_tags['textarea'] = array(
			'name'   => true,
			'rows'   => true,
			'cols'   => true,
			'class'  => true,
			'id'     => true,
			'data-*' => true,
		);

		$allowed_tags['label'] = array(
			'for'    => true,
			'class'  => true,
			'id'     => true,
			'data-*' => true,
		);

		$allowed_tags['fieldset'] = array(
			'name'  => true,
			'class' => true,
			'id'    => true,
		);

		$allowed_tags['legend'] = array(
			'name'  => true,
			'class' => true,
			'id'    => true,
		);

		$allowed_tags['optgroup'] = array(
			'label' => true,
			'class' => true,
			'id'    => true,
		);

		$allowed_tags['button'] = array(
			'class'    => true,
			'id'       => true,
			'disabled' => true,
			'data-*'   => true,

		);
		$allowed_tags["svg"] = array(
			'class'           => true,
			'aria-hidden'     => true,
			'aria-labelledby' => true,
			'role'            => true,
			'xmlns'           => true,
			'width'           => true,
			'height'          => true,
			'viewbox'         => true,
			'fill'            => true,
			'data-*'          => true,
		);

		$allowed_tags['g']        = array( 'fill' => true, "clip-path" => true );
		$allowed_tags['title']    = array( 'title' => true );
		$allowed_tags['rect']     = array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'fill' => true );
		$allowed_tags['path']     = array(
			'd'               => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			"stroke-linejoin" => true,
		);
		$allowed_tags['polygon']  = array(
			'points'       => true,
			'fill'         => true,
			'stroke'       => true,
			'stroke-width' => true,
		);
		$allowed_tags['circle']   = array(
			'cx'           => true,
			'cy'           => true,
			'r'            => true,
			'fill'         => true,
			'stroke'       => true,
			'stroke-width' => true,
		);
		$allowed_tags['line']     = array(
			'x1'           => true,
			'y1'           => true,
			'x2'           => true,
			'y2'           => true,
			'stroke'       => true,
			'stroke-width' => true,
		);
		$allowed_tags['text']     = array(
			'x'           => true,
			'y'           => true,
			'fill'        => true,
			'font-size'   => true,
			'font-family' => true,
			'text-anchor' => true,
		);
		$allowed_tags['defs']     = array(
			'd' => true
		);
		$allowed_tags['clipPath'] = array(
			'd' => true
		);
		$allowed_tags['code']     = true;

		return $allowed_tags;
	}
}

if ( ! function_exists( 'tourfic_max_date_range_days' ) ) {
	/**
	 * Longest date range (in days) Tourfic accepts from a visitor request.
	 *
	 * Booking and search code walks a range one day at a time, so an unbounded
	 * range lets a single request keep a PHP worker busy (Denial of Service).
	 *
	 * @return int
	 */
	function tourfic_max_date_range_days() {
		$days = (int) apply_filters( 'tourfic_max_date_range_days', 730 );

		return $days > 0 ? $days : 730;
	}
}

if ( ! function_exists( 'tourfic_max_date_years_ahead' ) ) {
	/**
	 * How many years ahead a visitor-supplied date may be.
	 *
	 * @return int
	 */
	function tourfic_max_date_years_ahead() {
		$years = (int) apply_filters( 'tourfic_max_date_years_ahead', 10 );

		return $years > 0 ? $years : 10;
	}
}

if ( ! function_exists( 'tourfic_extract_date_token' ) ) {
	/**
	 * Return the calendar date contained in a value, or '' when there is none.
	 *
	 * Only plain calendar dates are kept (numeric formats such as 2030/01/12,
	 * 12.01.2030, or "January 12, 2030"). Anything PHP would read as a relative
	 * offset (for example "2030-01-12 +999999999 days") is dropped, so callers
	 * that pass the result to strtotime() or DateTime cannot be pushed far away.
	 *
	 * @param string $value Raw date value.
	 * @return string
	 */
	function tourfic_extract_date_token( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}

		if ( preg_match( '/(?<!\d)(\d{4}[\/.-]\d{1,2}[\/.-]\d{1,2}|\d{1,2}[\/.-]\d{1,2}[\/.-]\d{4})(?!\d)/u', $value, $match ) ) {
			return $match[1];
		}

		// Textual dates such as "January 12, 2030" or "12 January 2030" (no offsets possible).
		if ( preg_match( '/^(\p{L}{3,}\.?\s+\d{1,2}(?:st|nd|rd|th)?,?\s+\d{4}|\d{1,2}\.?\s+\p{L}{3,}\.?,?\s+\d{4})$/u', $value ) ) {
			return $value;
		}

		return '';
	}
}

if ( ! function_exists( 'tourfic_date_token_timestamp' ) ) {
	/**
	 * Convert a date token from tourfic_extract_date_token() to a UTC timestamp.
	 *
	 * @param string $token Date token.
	 * @return int|false|null Timestamp, false for an impossible date, null when it cannot be measured.
	 */
	function tourfic_date_token_timestamp( $token ) {
		$token = (string) $token;

		if ( preg_match( '/^(\d{4})[\/.-](\d{1,2})[\/.-](\d{1,2})$/', $token, $m ) ) {
			return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? gmmktime( 0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1] ) : false;
		}

		if ( preg_match( '/^(\d{1,2})([\/.-])(\d{1,2})[\/.-](\d{4})$/', $token, $m ) ) {
			$format = function_exists( 'tourfic_tour_get_user_date_format' ) ? tourfic_tour_get_user_date_format() : 'Y/m/d';
			if ( 0 === strpos( $format, 'd' ) ) {
				$day_first = true;
			} elseif ( 0 === strpos( $format, 'm' ) ) {
				$day_first = false;
			} else {
				// Same reading as strtotime(): "/" is m/d/Y, "-" and "." are d-m-Y.
				$day_first = '/' !== $m[2];
			}

			$day   = $day_first ? (int) $m[1] : (int) $m[3];
			$month = $day_first ? (int) $m[3] : (int) $m[1];
			if ( ! checkdate( $month, $day, (int) $m[4] ) ) {
				list( $day, $month ) = array( $month, $day );
			}

			return checkdate( $month, $day, (int) $m[4] ) ? gmmktime( 0, 0, 0, $month, $day, (int) $m[4] ) : false;
		}

		if ( '' !== $token ) {
			$timestamp = strtotime( $token );

			return false === $timestamp ? null : $timestamp;
		}

		return false;
	}
}

if ( ! function_exists( 'tourfic_is_safe_date_range' ) ) {
	/**
	 * Whether a visitor-supplied date range is small enough to walk day by day.
	 *
	 * @param string   $start    Start date token.
	 * @param string   $end      End date token ('' for a single date).
	 * @param int|null $max_days Maximum range length in days (default tourfic_max_date_range_days()).
	 * @return bool
	 */
	function tourfic_is_safe_date_range( $start, $end = '', $max_days = null ) {
		$start_ts = tourfic_date_token_timestamp( $start );
		$end_ts   = '' === (string) $end ? $start_ts : tourfic_date_token_timestamp( $end );

		if ( false === $start_ts || false === $end_ts ) {
			return false;
		}

		$latest = strtotime( '+' . tourfic_max_date_years_ahead() . ' years' );
		foreach ( array( $start_ts, $end_ts ) as $timestamp ) {
			if ( null !== $timestamp && $timestamp > $latest ) {
				return false;
			}
		}

		if ( null === $start_ts || null === $end_ts ) {
			return true;
		}

		$max_days = null === $max_days ? tourfic_max_date_range_days() : (int) $max_days;

		return $max_days <= 0 || ( $end_ts - $start_ts ) <= $max_days * DAY_IN_SECONDS;
	}
}

if ( ! function_exists( 'tourfic_split_date_range' ) ) {
	/**
	 * Split a Tourfic date range into start and end dates.
	 *
	 * Flatpickr uses locale-specific range separators unless overridden. Older
	 * orders/search URLs may therefore contain separators such as em dash, t/m,
	 * 至, or إلى instead of Tourfic's canonical ` - ` separator.
	 *
	 * Each part is reduced to a plain calendar date, and a range longer than
	 * tourfic_max_date_range_days() (or further ahead than
	 * tourfic_max_date_years_ahead()) is returned as empty dates. Pass
	 * $limit_range = false only for ranges an administrator saved (for example
	 * tour availability), never for visitor input.
	 *
	 * @param string $date_range           Date range string.
	 * @param bool   $single_date_as_range Whether a single date should be returned as both start and end.
	 * @param bool   $limit_range          Whether to enforce the range length limit.
	 * @return array{0:string,1:string}
	 */
	function tourfic_split_date_range( $date_range, $single_date_as_range = true, $limit_range = true ) {
		$parts = tourfic_split_date_range_parts( $date_range, $single_date_as_range );

		$start = tourfic_extract_date_token( $parts[0] );
		$end   = '' === $parts[1] ? '' : tourfic_extract_date_token( $parts[1] );

		if ( '' === $start ) {
			return array( '', '' );
		}

		if ( $limit_range && ! tourfic_is_safe_date_range( $start, $end ) ) {
			return array( '', '' );
		}

		return array( $start, $end );
	}
}

if ( ! function_exists( 'tourfic_split_date_range_parts' ) ) {
	/**
	 * Split a date range string on its separator, without validating the parts.
	 *
	 * Use tourfic_split_date_range(); this helper only finds the separator.
	 *
	 * @param string $date_range           Date range string.
	 * @param bool   $single_date_as_range Whether a single date should be returned as both start and end.
	 * @return array{0:string,1:string}
	 */
	function tourfic_split_date_range_parts( $date_range, $single_date_as_range = true ) {
		$date_range = sanitize_text_field( (string) $date_range );
		$date_range = trim( preg_replace( '/\s+/u', ' ', $date_range ) );

		if ( '' === $date_range ) {
			return array( '', '' );
		}

		$separator_patterns = array(
			'/\s+-\/-\s+/u',
			'/\s+-\s+/u',
			'/\s+[–—]\s+/u',
			'/\s+t\/m\s+/iu',
			'/\s+to\s+/iu',
			'/\s+bis\s+/iu',
			'/\s+au\s+/iu',
			'/\s+a\s+/iu',
			'/\s+al\s+/iu',
			'/\s+至\s+/u',
			'/\s+إلى\s+/u',
		);

		foreach ( $separator_patterns as $pattern ) {
			$date_parts = preg_split( $pattern, $date_range, 2 );
			if ( is_array( $date_parts ) && 2 === count( $date_parts ) ) {
				return array(
					trim( $date_parts[0] ),
					trim( $date_parts[1] ),
				);
			}
		}

		if ( preg_match_all( '/\d{4}[\/.-]\d{1,2}[\/.-]\d{1,2}|\d{1,2}[\/.-]\d{1,2}[\/.-]\d{4}/u', $date_range, $matches ) ) {
			$dates = array_values( array_filter( array_map( 'trim', $matches[0] ) ) );
			if ( 2 <= count( $dates ) ) {
				return array( $dates[0], $dates[1] );
			}
			if ( 1 === count( $dates ) ) {
				return array( $dates[0], $single_date_as_range ? $dates[0] : '' );
			}
		}

		return array( $date_range, $single_date_as_range ? $date_range : '' );
	}
}

if(!function_exists('tourfic_convert_date_format')) {
	function tourfic_convert_date_format( $date, $currentFormat ) {
		$dateTime = DateTime::createFromFormat( $currentFormat, $date );

		if ( $dateTime === false ) {
			return false;
		}

		return $dateTime->format( 'Y/m/d' );
	}
}

if(!function_exists('tourfic_tour_date_format_changer')) {
	function tourfic_tour_date_format_changer($date, $format) {
		if(!empty($date) && !empty($format)) {
			$date = new DateTime($date);
			$formattedDate = $date->format($format);

			return $formattedDate;

		} else return;
	}
}
function tourfic_normalize_date( $date ) {
    $date = sanitize_text_field( $date );
    if ( empty( $date ) ) {
        return '';
    }

    // List of supported formats
    $formats = [
        'Y/m/d', 'd/m/Y', 'm/d/Y',
        'Y-m-d', 'd-m-Y', 'm-d-Y',
        'Y.m.d', 'd.m.Y', 'm.d.Y'
    ];

    foreach ( $formats as $format ) {
        $dt = DateTime::createFromFormat( $format, $date );
        if ( $dt && $dt->format($format) === $date ) {
            return $dt->format( 'Y/m/d' ); // normalize
        }
    }

    return ''; // return empty if no match
}
/**
 * Remove room order ids
 */
function tourfic_remove_order_ids_from_room() {
	$title = esc_html__( 'Reset Room Availability', 'tourfic' );
    $subtitle = wp_kses_post(
        sprintf(
            __( 'Remove order ids linked with this room.<br><b style="color: red;">Be aware! It is irreversible!</b>', 'tourfic' ),
        )
    );

	$button_text = esc_html__( 'Reset', 'tourfic' );
	?>
	<div class="csf-title">
		<h4><?php echo esc_html( $title ); ?></h4>
		<div class="csf-subtitle-text"><?php echo wp_kses_post( $subtitle ); ?></div>
	</div>
	<div class="csf-fieldset">
		<button type="button" class="button button-large tf-order-remove remove-order-ids"><?php echo esc_html( $button_text ); ?></button>
	</div>
	<div class="clear"></div>
	<?php
}


if ( ! function_exists( 'tourfic_get_room_unit_capacity_values' ) ) {
	function tourfic_get_room_unit_capacity_values( array $rooms_meta, $capacity_key ) {
		$capacity_values = array();

		foreach ( $rooms_meta as $room_meta ) {
			if ( empty( $room_meta[ $capacity_key ] ) ) {
				continue;
			}

			$room_units = ! empty( $room_meta['num-room'] ) ? max( 1, intval( $room_meta['num-room'] ) ) : 1;
			for ( $i = 0; $i < $room_units; $i ++ ) {
				$capacity_values[] = intval( $room_meta[ $capacity_key ] );
			}
		}

		return $capacity_values;
	}
}

if ( ! function_exists( 'tourfic_get_total_room_units' ) ) {
	function tourfic_get_total_room_units( array $rooms_meta ) {
		$total_room_units = 0;

		foreach ( $rooms_meta as $room_meta ) {
			$total_room_units += ! empty( $room_meta['num-room'] ) ? max( 1, intval( $room_meta['num-room'] ) ) : 1;
		}

		return $total_room_units;
	}
}

if ( ! function_exists( 'tourfic_room_unit_capacity_passes' ) ) {
	function tourfic_room_unit_capacity_passes( array $capacity_values, $requested_people, $requested_rooms ) {
		if ( empty( $requested_people ) ) {
			return true;
		}

		if ( empty( $capacity_values ) ) {
			return false;
		}

		rsort( $capacity_values, SORT_NUMERIC );

		return array_sum( array_slice( $capacity_values, 0, max( 1, intval( $requested_rooms ) ) ) ) >= intval( $requested_people );
	}
}

if ( ! function_exists( 'tourfic_filter_room_metas_available_for_period' ) ) {
	function tourfic_filter_room_metas_available_for_period( array $rooms_meta, array $date_strings ) {
		if ( empty( $date_strings ) ) {
			return $rooms_meta;
		}

		return array_filter( $rooms_meta, function( $room_meta ) use ( $date_strings ) {
			if ( empty( $room_meta['avil_by_date'] ) || empty( $room_meta['avail_date'] ) ) {
				return true;
			}

			return Availability::are_dates_available_for_rules( $room_meta['avail_date'], $date_strings );
		} );
	}
}

if(!function_exists('tourfic_filter_hotel_by_date')) {
	function tourfic_filter_hotel_by_date( $period, array &$not_found, array $data = [] ): void {

		// Form Data
		if ( isset( $data[4] ) && isset( $data[5] ) ) {
			[ $adults, $child, $room, $check_in_out, $startprice, $endprice ] = $data;
		} else {
			[ $adults, $child, $room, $check_in_out ] = $data;
		}

		// Get hotel Room meta options
		$rooms = Room::get_hotel_rooms( get_the_ID() );

		//all rooms meta
		$rooms_meta = [];
		if ( ! empty( $rooms ) ) {
			foreach ( $rooms as $single_room ) {
				$rooms_meta[ $single_room->ID ] = get_post_meta( $single_room->ID, 'tf_room_opt', true );
			}
		}

		// Remove disabled rooms

		if ( ! empty( $rooms_meta ) ):
			$rooms_meta = array_filter( $rooms_meta, function ( $value ) {
				return ! empty( $value ) && empty( $value['enable'] ) ? $value['enable'] : '' != '0';
			} );
		endif;

		// If no room return
		if ( empty( $rooms_meta ) ) {
			return;
		}

		// Set initial room availability status
		$has_hotel = false;

		$requested_rooms = max( 1, intval( $room ) );
		$searching_period = [];
		if ( ! empty( $period ) ) {
			foreach ( $period as $date ) {
				$searching_period[] = $date->format( 'Y/m/d' );
			}
		}

		$capacity_rooms_meta = tourfic_filter_room_metas_available_for_period( $rooms_meta, $searching_period );
		$adult_capacities = tourfic_get_room_unit_capacity_values( $capacity_rooms_meta, 'adult' );
		$adult_capacity_pass = tourfic_room_unit_capacity_passes( $adult_capacities, $adults, $requested_rooms );
		$adult_result = ! empty( $adult_capacities );

		$child_capacities = tourfic_get_room_unit_capacity_values( $capacity_rooms_meta, 'child' );
		$child_capacity_pass = tourfic_room_unit_capacity_passes( $child_capacities, $child, $requested_rooms );
		$childs_result = ! empty( $child_capacities );

		$total_room_units = tourfic_get_total_room_units( $capacity_rooms_meta );
		$room_validation = $total_room_units >= $requested_rooms;

		// If adult and child number validation is true proceed
		if ( $adult_result && $adult_capacity_pass && $childs_result && $child_capacity_pass && $room_validation ) {

			// Check custom date range status of room
			$avil_by_date = array_column( $rooms_meta, 'avil_by_date' );

			// Check if any room available without custom date range
			if ( in_array( 0, $avil_by_date ) || empty( $avil_by_date ) || empty( $avil_by_date[0] ) ) {

				if ( ! empty( $rooms ) && ! empty( $startprice ) && ! empty( $endprice ) ) {
					foreach ( $rooms as $_room ) {
						$room = get_post_meta( $_room->ID, 'tf_room_opt', true );

						if ( '2' == $room['pricing-by'] ) {
							if ( ! empty( $room['adult_price'] ) ) {
								if ( $startprice <= $room['adult_price'] && $room['adult_price'] <= $endprice ) {
									$has_hotel = true;
								}
							}
							if ( ! empty( $room['child_price'] ) ) {
								if ( $startprice <= $room['child_price'] && $room['child_price'] <= $endprice ) {
									$has_hotel = true;
								}
							}
						}
						if ( '1' == $room['pricing-by'] ) {
							if ( ! empty( $room['price'] ) ) {
								if ( $startprice <= $room['price'] && $room['price'] <= $endprice ) {
									$has_hotel = true;
								}
							}
						}
					}
				} else {
					$has_hotel = true; // Show that hotel
				}

			} else {
				// If all the room has custom date range then filter the rooms by date

				// Get custom date range repeater
				$dates = array_column( $rooms_meta, 'avail_date' );
				// If no date range return
				if ( empty( $dates ) ) {
					return;
				}

				$tf_check_in_date = 0;
				$searching_period = [];
				// Check if any date range match with search form date range and set them on array
				if ( ! empty( $period ) ) {
					foreach ( $period as $datekey => $date ) {
						if ( 0 == $datekey ) {
							$tf_check_in_date = $date->format( 'Y/m/d' );
						}
						$searching_period[ $date->format( 'Y/m/d' ) ] = $date->format( 'Y/m/d' );
					}
				}

				// Initial available dates array
				$availability_dates     = [];
				$tf_check_in_date_price = [];
				// Run loop through custom date range repeater and filter out only the dates
				foreach ( $dates as $date ) {
					if ( ! empty( $date ) && gettype( $date ) == "string" ) {
						$date = json_decode( $date, true );
						foreach ( $date as $sdate ) {
							if ( $tf_check_in_date == $sdate['check_in'] ) {
								$tf_check_in_date_price['price']       = $sdate['price'];
								$tf_check_in_date_price['adult_price'] = $sdate['adult_price'];
								$tf_check_in_date_price['child_price'] = $sdate['child_price'];
							}
							$availability_dates[ $sdate['check_in'] ] = $sdate['check_in'];
						}
					}
				}

				foreach ( $rooms as $_room ) {
					$room = get_post_meta( $_room->ID, 'tf_room_opt', true );

					if ( empty( $room['avail_date'] ) || ! Availability::are_dates_available_for_rules( $room['avail_date'], array_values( $searching_period ) ) ) {
						continue;
					}

					if ( ! empty( $rooms ) && ! empty( $startprice ) && ! empty( $endprice ) ) {
						if ( Room::room_matches_price_range( $room, $startprice, $endprice, $tf_check_in_date_price ) ) {
							$has_hotel = true;
							break;
						}
					} else {
						$has_hotel = true;
						break;
					}
				}
			}

		}

		// If adult and child number validation is true proceed
		if ( $adult_result && $adult_capacity_pass && empty( $childs_result ) && $room_validation ) {

			// Check custom date range status of room
			$avil_by_date = array_column( $rooms_meta, 'avil_by_date' );

			// Check if any room available without custom date range
			if ( in_array( 0, $avil_by_date ) || empty( $avil_by_date ) || empty( $avil_by_date[0] ) ) {

				if ( ! empty( $rooms ) && ! empty( $startprice ) && ! empty( $endprice ) ) {
					foreach ( $rooms as $_room ) {
						$room = get_post_meta( $_room->ID, 'tf_room_opt', true );

						if ( '2' == $room['pricing-by'] ) {
							if ( ! empty( $room['adult_price'] ) ) {
								if ( $startprice <= $room['adult_price'] && $room['adult_price'] <= $endprice ) {
									$has_hotel = true;
								}
							}
							if ( ! empty( $room['child_price'] ) ) {
								if ( $startprice <= $room['child_price'] && $room['child_price'] <= $endprice ) {
									$has_hotel = true;
								}
							}
						}
						if ( '1' == $room['pricing-by'] ) {
							if ( ! empty( $room['price'] ) ) {
								if ( $startprice <= $room['price'] && $room['price'] <= $endprice ) {
									$has_hotel = true;
								}
							}
						}
					}
				} else {
					$has_hotel = true; // Show that hotel
				}

			} else {
				// If all the room has custom date range then filter the rooms by date

				// Get custom date range repeater
				$dates = array_column( $rooms_meta, 'avail_date' );

				// If no date range return
				if ( empty( $dates ) ) {
					return;
				}

				$tf_check_in_date = 0;
				$searching_period = [];
				// Check if any date range match with search form date range and set them on array
				if ( ! empty( $period ) ) {
					foreach ( $period as $datekey => $date ) {
						if ( 0 == $datekey ) {
							$tf_check_in_date = $date->format( 'Y/m/d' );
						}
						$searching_period[ $date->format( 'Y/m/d' ) ] = $date->format( 'Y/m/d' );
					}
				}

				// Initial available dates array
				$availability_dates     = [];
				$tf_check_in_date_price = [];
				// Run loop through custom date range repeater and filter out only the dates
				foreach ( $dates as $date ) {
					if ( ! empty( $date ) && gettype( $date ) == "string" ) {
						$date = json_decode( $date, true );
						foreach ( $date as $sdate ) {
							if ( $tf_check_in_date == $sdate['check_in'] ) {
								$tf_check_in_date_price['price']       = $sdate['price'];
								$tf_check_in_date_price['adult_price'] = $sdate['adult_price'];
								$tf_check_in_date_price['child_price'] = $sdate['child_price'];
							}
							$availability_dates[ $sdate['check_in'] ] = $sdate['check_in'];
						}
					}
				}

				foreach ( $rooms as $_room ) {
					$room = get_post_meta( $_room->ID, 'tf_room_opt', true );

					if ( empty( $room['avail_date'] ) || ! Availability::are_dates_available_for_rules( $room['avail_date'], array_values( $searching_period ) ) ) {
						continue;
					}

					if ( ! empty( $rooms ) && ! empty( $startprice ) && ! empty( $endprice ) ) {
						if ( Room::room_matches_price_range( $room, $startprice, $endprice, $tf_check_in_date_price ) ) {
							$has_hotel = true;
							break;
						}
					} else {
						$has_hotel = true;
						break;
					}
				}

			}

		}

		// Conditional hotel showing
		if ( $has_hotel ) {

			$not_found[] = array(
				'post_id' => get_the_ID(),
				'found'   => 0,
			);

		} else {

			$not_found[] = array(
				'post_id' => get_the_ID(),
				'found'   => 1,
			);
		}

	}
}

//review temp functions
if(!function_exists('tourfic_calculate_comments_rating')){
	function tourfic_calculate_comments_rating( $comments, &$tf_overall_rate, &$total_rating ) {

        $tf_overall_rate = [];
        foreach ( $comments as $comment ) {
            tourfic_calculate_user_ratings( $comment, $tf_overall_rate, $total_rating );
    
        }
        $total_rating = tourfic_average_ratings( $total_rating );
    
    }
}

if(!function_exists('tourfic_calculate_user_ratings')){
	function tourfic_calculate_user_ratings( $comment, &$overall_rating, &$total_rate ) {
        if ( ! is_array( $total_rate ) ) {
            $total_rate = array();
        }
        $tf_comment_meta = get_comment_meta( $comment->comment_ID, TOURFIC_COMMENT_META, true );
        $tf_base_rate    = get_comment_meta( $comment->comment_ID, TOURFIC_BASE_RATE, true );
    
        if ( $tf_comment_meta ) {
            $total_rate[] = tourfic_average_rating_change_on_base( tourfic_average_ratings( $tf_comment_meta ), $tf_base_rate );
    
            foreach ( $tf_comment_meta as $key => $ratings ) {
                // calculate rate
                $ratings = tourfic_average_rating_change_on_base( $ratings, $tf_base_rate );
    
                if ( is_array( $ratings ) ) {
                    $overall_rating[ $key ][] = tourfic_average_ratings( $ratings );
                } else {
                    $overall_rating[ $key ][] = $ratings;
                }
    
            }
        }
    }
}

if(!function_exists('tourfic_average_ratings')){
	function tourfic_average_ratings( $ratings = [] ) {

        if ( ! $ratings ) {
            return 0;
        }
    
        // No sub collection of ratings
        if ( count( $ratings ) == count( $ratings, COUNT_RECURSIVE ) ) {
            $average = array_sum( $ratings ) / count( $ratings );
        } else {
            $average = 0;
            foreach ( $ratings as $rating ) {
                $average += array_sum( $rating ) / count( $rating );
            }
            $average = $average / count( $ratings );
        }
    
        return sprintf( '%.1f', $average );
    }
}

if(!function_exists('tourfic_average_rating_change_on_base')){
	function tourfic_average_rating_change_on_base( $rating, $base_rate = 5 ) {

        $settings_base = ! empty ( Helper::tfopt( 'r-base' ) ) ? Helper::tfopt( 'r-base' ) : 5;
        $base_rate     = ! empty ( $base_rate ) ? $base_rate : 5;
    
        if ( $settings_base != $base_rate ) {
            if ( $settings_base > 5 ) {
                $rating = $rating * 2;
            } else {
                $rating = $rating / 2;
            }
        }
    
        return $rating;
    }
}

// Admin Color Palette

if(!function_exists('tourfic_custom_color_palette_values')){
	function tourfic_custom_color_palette_values(){
		$tf_brand_data = ! empty( Helper::tf_data_types( Helper::tfopt( "tf-custom-brand" ) ) ) ? Helper::tf_data_types( Helper::tfopt( "tf-custom-brand" ) ) : [];
		$tf_text_data = ! empty( Helper::tf_data_types( Helper::tfopt( "tf-custom-text" ) ) ) ? Helper::tf_data_types( Helper::tfopt( "tf-custom-text" ) ) : [];
		
		$tf_brand_default = ! empty( $tf_brand_data['default'] ) ? $tf_brand_data['default'] : '#ddd';
		$tf_brand_dark = ! empty( $tf_brand_data['dark'] ) ? $tf_brand_data['dark'] : '#ccc';
		$tf_text_heading = ! empty( $tf_text_data['heading'] ) ? $tf_text_data['heading'] : '#ddd';
		$tf_text_paragraph = ! empty( $tf_text_data['paragraph'] ) ? $tf_text_data['paragraph'] : '#ccc';

		return [
			$tf_brand_default,
			$tf_brand_dark,
			$tf_text_heading,
			$tf_text_paragraph
		];
	}
}

function tourfic_get_main_post_meta($translated_post_id, $meta_key) {
	if (function_exists('wpml_get_default_language')) {
		$default_lang = wpml_get_default_language();
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML-owned hook.
		$main_post_id = apply_filters('wpml_object_id', $translated_post_id, 'tf_hotel', false, $default_lang);
	} else {
		$main_post_id = $translated_post_id;
	}

	return get_post_meta($main_post_id, $meta_key, true);
}

function tourfic_update_main_post_meta($translated_post_id, $meta_key, $value) {
	if (function_exists('wpml_get_default_language')) {
		$default_lang = wpml_get_default_language();
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML-owned hook.
		$main_post_id = apply_filters('wpml_object_id', $translated_post_id, 'tf_hotel', false, $default_lang);
	} else {
		$main_post_id = $translated_post_id;
	}

	update_post_meta($main_post_id, $meta_key, $value);
}
