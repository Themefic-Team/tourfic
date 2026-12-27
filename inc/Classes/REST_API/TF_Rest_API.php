<?php
// don't load directly
defined( 'ABSPATH' ) || exit;

use Tourfic\App\TF_Review;
use Tourfic\Classes\Helper;

if ( ! class_exists( 'Tourfic_Rest_API' ) ) {
	class Tourfic_Rest_API {

		/*
		 * instance
		 */
		private static $instance = null;

		public static function get_instance() {
			if ( null == self::$instance ) {
				self::$instance = new self;
			}

			return self::$instance;
		}

		public function __construct() {
			// Route registration is handled by the route manager.
		}

		/*
		 * Get TF Settings data
		 * @author Foysal
		 */
		public function tf_get_tf_settings( $request ) {
			$permission = $this->tf_settings_permission_callback( $request );
			if ( is_wp_error( $permission ) ) {
				return $permission;
			}

			$options           = get_option( 'tourfic_settings' );
			$unserialize_array = array( 'itinerary-builder-setings', 'amenities_cats' );
			foreach ( $unserialize_array as $item ) {
				if ( ! empty( $options[ $item ] ) && is_serialized( $options[ $item ] ) ) {
					$options[ $item ] = unserialize( $options[ $item ], array( 'allowed_classes' => false ) );
				}
			}

			return $options;
		}

		function tf_get_post_review( $post_id ) {
			$tf_overall_rate = '';
			$ratting         = 0;
			$review_text     = '';
			$comments        = get_comments( [ 'post_id' => $post_id, 'status' => 'approve' ] );
			$total_rate      = 0;
			TF_Review::tf_calculate_comments_rating( $comments, $tf_overall_rate, $total_rate );
			if ( $comments ) {
				$ratting = TF_Review::tf_average_ratings( array_values( $tf_overall_rate ?? [] ) );
				/* translators: %1$s: Number of approved reviews. */
				$review_label = _nx( '%1$s review', '%1$s reviews', count( $comments ), 'comments title', 'tourfic' );
				$review_text  = sprintf( esc_html( $review_label ), number_format_i18n( count( $comments ) ) );
			}

			return array( 'post_reviews' => $ratting, 'review_text' => $review_text );
		}

		function user_has_role( $user_id, $role_name ) {
			if(empty($user_id)){
				return false;
			}
			$user_meta  = get_userdata( $user_id );
			if ( empty( $user_meta ) || empty( $user_meta->roles ) ) {
				return false;
			}
			$user_roles = $user_meta->roles;

			return in_array( $role_name, $user_roles );
		}

		function tf_get_post_author_id( $post_id ) {
			$author_id = get_post_field( 'post_author', $post_id );

			return $author_id;
		}

		function tf_get_post_author_name( $post_id ) {
			$author_id   = get_post_field( 'post_author', $post_id );
			$author_name = get_the_author_meta( 'display_name', $author_id );

			return $author_name;
		}

		/*
		 * Get post terms by post id separated by comma
		 * */
		function tf_get_post_terms( $post_id, $taxonomy ) {
			$terms      = get_the_terms( $post_id, $taxonomy );
			$term_names = [];
			if ( $terms ) {
				foreach ( $terms as $term ) {
					$term_names[] = !empty( $term->name ) ? $term->name : '';
				}
			}

			return implode( ', ', $term_names );
		}

		/*
		 * Permission Callback
		 * @auther Foysal
		 */
		public function tf_permission_callback( WP_REST_Request $request ) {
			if ( is_user_logged_in() ) {
				return true;
			} else {
				return new WP_Error( 'rest_forbidden', esc_html__( 'You are not authorized to access this endpoint.', 'tourfic' ), array( 'status' => 403 ) );
			}
		}

		/**
		 * Check access to a Tourfic management collection or object.
		 *
		 * @param WP_REST_Request $request         REST request.
		 * @param string          $edit_capability Collection edit capability.
		 * @param string          $others_capability Edit-others capability.
		 * @param string          $post_type       Expected post type for object requests.
		 * @param string          $id_param        Optional object ID parameter.
		 * @return true|WP_Error
		 */
		protected function tf_management_permission_callback( WP_REST_Request $request, $edit_capability, $others_capability, $post_type, $id_param = '' ) {
			if ( ! current_user_can( $edit_capability ) ) {
				return new WP_Error( 'rest_forbidden', esc_html__( 'You are not authorized to access this endpoint.', 'tourfic' ), array( 'status' => 403 ) );
			}

			if ( empty( $id_param ) ) {
				return true;
			}

			$post_id = $request->get_param( $id_param );
			if ( empty( $post_id ) || 'undefined' === $post_id ) {
				return true;
			}

			$post = get_post( absint( $post_id ) );
			if ( ! $post || $post_type !== $post->post_type ) {
				return new WP_Error( 'rest_not_found', esc_html__( 'The requested record was not found.', 'tourfic' ), array( 'status' => 404 ) );
			}

			if ( get_current_user_id() === (int) $post->post_author || current_user_can( $others_capability ) ) {
				return true;
			}

			return new WP_Error( 'rest_forbidden', esc_html__( 'You are not authorized to access this record.', 'tourfic' ), array( 'status' => 403 ) );
		}

		/**
		 * Resolve the author scope for a management collection.
		 *
		 * @param WP_REST_Request $request           REST request.
		 * @param string          $author_param      Author parameter name.
		 * @param string          $others_capability Edit-others capability.
		 * @return int
		 */
		protected function tf_management_author( WP_REST_Request $request, $author_param, $others_capability ) {
			if ( current_user_can( $others_capability ) ) {
				return absint( $request->get_param( $author_param ) );
			}

			return get_current_user_id();
		}

		/**
		 * Check whether the current user can read Tourfic settings.
		 *
		 * @param WP_REST_Request $request REST request.
		 * @return true|WP_Error
		 */
		public function tf_settings_permission_callback( WP_REST_Request $request ) {
			if ( current_user_can( 'manage_options' ) ) {
				return true;
			}

			return new WP_Error(
				'rest_forbidden',
				esc_html__( 'You are not authorized to access this endpoint.', 'tourfic' ),
				array( 'status' => 403 )
			);
		}

		/*
		 * Permission Callback for admin
		 * @auther Foysal
		 */
		public function tf_admin_permission_callback( WP_REST_Request $request ) {
			if ( is_user_logged_in() && ( current_user_can( 'list_users' ) || $this->tf_current_user_can_view_vendors() ) ) {
				return true;
			} else {
				return new WP_Error( 'rest_forbidden', esc_html__( 'You are not authorized to access this endpoint.', 'tourfic' ), array( 'status' => 403 ) );
			}
		}

		public function tf_user_permission_callback( WP_REST_Request $request ) {
			if ( ! is_user_logged_in() ) {
				return new WP_Error( 'rest_forbidden', esc_html__( 'You are not authorized to access this endpoint.', 'tourfic' ), array( 'status' => 403 ) );
			}

			if ( $this->tf_current_user_can_access_user( $request->get_param( 'id' ) ) ) {
				return true;
			}

			return new WP_Error( 'rest_forbidden', esc_html__( 'You are not authorized to access this user.', 'tourfic' ), array( 'status' => 403 ) );
		}

		public function tf_order_permission_callback( WP_REST_Request $request ) {
			return $this->tf_record_permission_callback( $request, 'booking' );
		}

		public function tf_enquiry_permission_callback( WP_REST_Request $request ) {
			return $this->tf_record_permission_callback( $request, 'enquiry' );
		}

		protected function tf_record_capabilities() {
			return array(
				'hotel'     => array( 'tf_hotel', 'edit_tf_hotels', 'edit_others_tf_hotels', 'hotel' ),
				'tour'      => array( 'tf_tours', 'edit_tf_tourss', 'edit_others_tf_tourss', 'tour' ),
				'apartment' => array( 'tf_apartment', 'edit_tf_apartments', 'edit_others_tf_apartments', 'apartment' ),
				'car'       => array( 'tf_carrental', 'edit_tf_carrentals', 'edit_others_tf_carrentals', 'car_rental' ),
			);
		}

		protected function tf_record_permission_callback( WP_REST_Request $request, $kind ) {
			if ( ! is_user_logged_in() ) {
				return new WP_Error( 'rest_not_logged_in', esc_html__( 'Authentication is required.', 'tourfic' ), array( 'status' => 401 ) );
			}
			$validation = $this->tf_validate_record_request( $request, $kind );
			if ( is_wp_error( $validation ) ) {
				return $validation;
			}
			$post_type = $request->get_param( 'post_type' );
			if ( is_string( $post_type ) && $this->tf_current_user_can_read_records( $post_type, $kind ) ) {
				return true;
			}

			// Detail handlers authorize the stored record type and owner before returning data.
			if ( null === $post_type && $request->get_param( 'id' ) ) {
				foreach ( array_keys( $this->tf_record_capabilities() ) as $record_type ) {
					if ( $this->tf_current_user_can_read_records( $record_type, $kind ) ) {
						return true;
					}
				}
			}

			return new WP_Error( 'rest_forbidden', esc_html__( 'You are not authorized to access this endpoint.', 'tourfic' ), array( 'status' => 403 ) );
		}

		protected function tf_view_permission_allows( $permission ) {
			if ( current_user_can( 'manage_options' ) ) {
				return true;
			}
			$group = current_user_can( 'tf_manager_options' ) ? 'manager_can_manage' : '';
			if ( ! $group && current_user_can( 'tf_vendor_options' ) ) {
				$group = 'vendor_can_manage';
			}
			if ( ! $group ) {
				return true;
			}
			$permissions = Helper::tf_data_types( Helper::tfopt( 'tf_user_permission' ) );
			// Unconfigured sites keep their defaults; a saved empty list grants no views.
			if ( ! is_array( $permissions ) || ! array_key_exists( $group, $permissions ) ) {
				return true;
			}
			return is_array( $permissions[ $group ] ) && in_array( $permission, $permissions[ $group ], true );
		}

		protected function tf_current_user_can_read_records( $post_type, $kind ) {
			$post_type    = is_string( $post_type ) ? $this->tf_normalize_order_post_type( $post_type ) : '';
			$capabilities = $this->tf_record_capabilities();
			if ( ! is_user_logged_in() || ! isset( $capabilities[ $post_type ] )
				|| ! in_array( $kind, array( 'booking', 'enquiry' ), true )
				|| ( 'enquiry' === $kind && 'car' === $post_type ) ) {
				return false;
			}
			return current_user_can( $capabilities[ $post_type ][1] )
				&& $this->tf_view_permission_allows( 'view_' . $capabilities[ $post_type ][3] . '_' . $kind );
		}

		protected function tf_current_user_can_manage_records( $post_type, $kind ) {
			if ( ! $this->tf_current_user_can_read_records( $post_type, $kind ) ) {
				return false;
			}
			$capabilities = $this->tf_record_capabilities();
			$post_type    = $this->tf_normalize_order_post_type( $post_type );
			return current_user_can( 'manage_options' ) || current_user_can( 'tf_manager_options' )
				|| current_user_can( $capabilities[ $post_type ][2] );
		}

		protected function tf_current_user_can_view_vendors() {
			return current_user_can( 'manage_vendors' ) && $this->tf_view_permission_allows( 'view_vendors' );
		}

		protected function tf_current_user_can_access_user( $user_id ) {
			$user_id         = absint( $user_id );
			$current_user_id = get_current_user_id();

			if ( empty( $user_id ) || empty( $current_user_id ) ) {
				return false;
			}

			if ( $user_id === $current_user_id ) {
				return true;
			}

			return current_user_can( 'list_users' ) || current_user_can( 'edit_user', $user_id )
				|| ( $this->tf_current_user_can_view_vendors() && $this->user_has_role( $user_id, 'tf_vendor' ) );
		}

		protected function tf_current_user_owns_record( $post_id, $post_type, $author_id = 0 ) {
			$current_user_id = get_current_user_id();

			if ( ! $current_user_id ) {
				return false;
			}

			if ( ! empty( $author_id ) && absint( $author_id ) === $current_user_id ) {
				return true;
			}

			$post = $post_id ? get_post( absint( $post_id ) ) : null;
			return $post && $post_type === $post->post_type && (int) $post->post_author === $current_user_id;
		}

		protected function tf_current_user_can_access_order( $order ) {
			$post_type = isset( $order['post_type'] ) ? $order['post_type'] : '';
			if ( ! $this->tf_current_user_can_read_records( $post_type, 'booking' ) ) {
				return false;
			}
			if ( $this->tf_current_user_can_manage_records( $post_type, 'booking' ) ) {
				return true;
			}

			$capabilities = $this->tf_record_capabilities();
			$post_type    = $this->tf_normalize_order_post_type( $post_type );
			return ! empty( $order['post_id'] ) && $this->tf_current_user_owns_record( $order['post_id'], $capabilities[ $post_type ][0] );
		}

		protected function tf_current_user_can_access_enquiry( $enquiry ) {
			$post_type = isset( $enquiry['post_type'] ) ? $enquiry['post_type'] : '';
			if ( ! in_array( $post_type, $this->tf_enquiry_post_types(), true )
				|| ! $this->tf_current_user_can_read_records( $post_type, 'enquiry' ) ) {
				return false;
			}
			if ( $this->tf_current_user_can_manage_records( $post_type, 'enquiry' ) ) {
				return true;
			}

			$post_id   = ! empty( $enquiry['post_id'] ) ? $enquiry['post_id'] : 0;
			$author_id = ! empty( $enquiry['author_id'] ) ? $enquiry['author_id'] : 0;

			return $this->tf_current_user_owns_record( $post_id, $post_type, $author_id );
		}

		protected function tf_order_post_types() {
			return array_keys( $this->tf_order_post_type_map() );
		}

		protected function tf_order_post_type_map() {
			return array(
				'hotel'        => 'hotel',
				'tf_hotel'     => 'hotel',
				'tour'         => 'tour',
				'tf_tours'     => 'tour',
				'apartment'    => 'apartment',
				'tf_apartment' => 'apartment',
				'car'          => 'car',
				'tf_carrental' => 'car',
			);
		}

		protected function tf_normalize_order_post_type( $post_type ) {
			$post_type = sanitize_key( $post_type );
			$post_map  = $this->tf_order_post_type_map();

			return ! empty( $post_map[ $post_type ] ) ? $post_map[ $post_type ] : $post_type;
		}

		protected function tf_enquiry_post_types() {
			return array( 'tf_hotel', 'tf_tours', 'tf_apartment' );
		}

		protected function tf_checkinout_statuses() {
			return array( 'in', 'out', 'not' );
		}

		protected function tf_order_statuses() {
			return array( 'pending', 'processing', 'on-hold', 'completed', 'cancelled', 'refunded', 'failed', 'trash' );
		}

		protected function tf_enquiry_status_filters() {
			return array( 'read', 'unread', 'replied', 'responded', 'not-replied', 'not-responded' );
		}

		/**
		 * Validate decimal identifiers without coercing signs, fractions or overflow.
		 */
		public function tf_validate_rest_id( $value ) {
			return '' === $value || null === $value || (
				( is_int( $value ) || is_string( $value ) )
				&& 1 === preg_match( '/^[1-9][0-9]*$/D', (string) $value )
				&& (string) (int) $value === (string) $value
			);
		}

		protected function tf_validate_record_request( WP_REST_Request $request, $kind ) {
			$ids = array( 'post_id', 'user_id', 'id' );
			foreach ( $ids as $param ) {
				$value = $this->tf_get_rest_absint_param( $request, $param );
				if ( is_wp_error( $value ) ) {
					return $value;
				}
			}
			$allowed = array( 'post_type' => 'booking' === $kind ? $this->tf_order_post_types() : $this->tf_enquiry_post_types() );
			if ( 'booking' === $kind ) {
				$allowed['checkinout'] = $this->tf_checkinout_statuses();
				$allowed['order_status'] = $this->tf_order_statuses();
			} else {
				$allowed['filters'] = $this->tf_enquiry_status_filters();
			}
			foreach ( $allowed as $param => $values ) {
				$required = 'post_type' === $param && null === $request->get_param( 'id' );
				$value = $this->tf_validate_allowed_param( $request, $param, $values, $required );
				if ( is_wp_error( $value ) ) {
					return $value;
				}
			}
			return $this->tf_validate_record_sources( $request, array_merge( $ids, array_keys( $allowed ) ) );
		}

		protected function tf_validate_record_sources( WP_REST_Request $request, $params ) {
			$sources = array( $request->get_url_params(), $request->get_query_params(), $request->get_body_params(), $request->get_json_params() );
			$seen = array();
			foreach ( $sources as $source ) {
				foreach ( array_intersect_key( (array) $source, array_flip( $params ) ) as $param => $value ) {
					if ( array_key_exists( $param, $seen ) && $seen[ $param ] !== $value
						&& ( ! is_scalar( $value ) || ! is_scalar( $seen[ $param ] ) || (string) $seen[ $param ] !== (string) $value ) ) {
						return new WP_Error( 'rest_invalid_param', esc_html__( 'Conflicting request parameters.', 'tourfic' ), array( 'status' => 400 ) );
					}
					$seen[ $param ] = $value;
				}
			}
			return true;
		}

		/**
		 * Keep database diagnostics out of private REST responses, even with WP_DEBUG.
		 */
		protected function tf_read_record_data( callable $read ) {
			global $wpdb;
			$suppressed = $wpdb->suppress_errors();
			try {
				$result = $read();
				if ( $wpdb->last_error ) {
					return new WP_Error( 'tourfic_rest_database_error', esc_html__( 'Unable to retrieve records.', 'tourfic' ), array( 'status' => 500 ) );
				}
				return $result;
			} finally {
				$wpdb->suppress_errors( $suppressed );
			}
		}

		protected function tf_validate_allowed_param( WP_REST_Request $request, $param, $allowed, $required = false ) {
			$value = $request->get_param( $param );

			if ( '' === $value || null === $value ) {
				if ( $required ) {
						return new WP_Error(
							'tf_rest_invalid_param',
							/* translators: %s: REST API parameter name. */
							sprintf( esc_html__( '%s is required.', 'tourfic' ), esc_html( $param ) ),
						array( 'status' => 400 )
					);
				}

				return '';
			}

			if ( ! is_scalar( $value ) ) {
					return new WP_Error(
						'tf_rest_invalid_param',
						/* translators: %s: REST API parameter name. */
						sprintf( esc_html__( 'Invalid %s value.', 'tourfic' ), esc_html( $param ) ),
					array( 'status' => 400 )
				);
			}

			if ( ! is_string( $value ) || ! in_array( $value, $allowed, true ) ) {
					return new WP_Error(
						'tf_rest_invalid_param',
						/* translators: %s: REST API parameter name. */
						sprintf( esc_html__( 'Invalid %s value.', 'tourfic' ), esc_html( $param ) ),
					array( 'status' => 400 )
				);
			}

			return $value;
		}

		protected function tf_get_rest_absint_param( WP_REST_Request $request, $param ) {
			$value = $request->get_param( $param );

			if ( '' === $value || null === $value ) {
				return 0;
			}

			if ( ! $this->tf_validate_rest_id( $value ) ) {
					return new WP_Error(
						'tf_rest_invalid_param',
						/* translators: %s: REST API parameter name. */
						sprintf( esc_html__( 'Invalid %s value.', 'tourfic' ), esc_html( $param ) ),
					array( 'status' => 400 )
				);
			}

			$value = absint( $value );
			if ( empty( $value ) ) {
					return new WP_Error(
						'tf_rest_invalid_param',
						/* translators: %s: REST API parameter name. */
						sprintf( esc_html__( 'Invalid %s value.', 'tourfic' ), esc_html( $param ) ),
					array( 'status' => 400 )
				);
			}

			return $value;
		}


		static function convert_to_wp_timezone($date_string, $format = 'Y-m-d H:i:s') {
			$timezone = wp_timezone();
			
			try {
				$date = new \DateTime($date_string, new \DateTimeZone('UTC'));
		
				$date->setTimezone($timezone);
				
				return $date->format($format);
			} catch (\Exception $e) {
				return 'Invalid date';
			}
		}

		static function time_elapsed_string($datetime) {

			$timezone = wp_timezone();
			
			$now = new \DateTime('now', $timezone);
			
			$ago = new \DateTime($datetime, $timezone);
			
			$diff = $now->diff($ago);
		
			if ($diff->h == 0 && $diff->d == 0) {
				$minutes = $diff->i;
				if ($minutes == 0) {
					return esc_html__('Just now', 'tourfic');
				} elseif ($minutes == 1) {
					return '1 minute ago';
				} else {
					/* translators: %s: Number of minutes elapsed. */
					return sprintf(esc_html__('%s minutes ago', 'tourfic'), $minutes);
				}
			}
		
			if ($diff->d == 0) {
				return 'Today ' . $ago->format('h:i A');
			}
		
			if ($diff->d == 1) {
				return 'Yesterday ' . $ago->format('h:i A');
			}
	
			if ($diff->d > 1) {
				return $ago->format('M d, Y h:i A');
			}
		}
	}
}

Tourfic_Rest_API::get_instance();
