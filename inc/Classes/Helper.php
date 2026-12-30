<?php

namespace Tourfic\Classes;
defined( 'ABSPATH' ) || exit;

use \Tourfic\Admin\Emails\TF_Handle_Emails;
use \Tourfic\Classes\Car_Rental\Availability;
use \Tourfic\Classes\Hotel\Hotel;

class Helper {
	use \Tourfic\Traits\Singleton;
	use \Tourfic\Traits\TF_Fonts;
	use \Tourfic\Traits\Action_Helper;

	/** flatpickr v4.6.13 default month-navigation arrows. */
	const TF_FLATPICKR_PREV_ARROW = "<svg version='1.1' xmlns='http://www.w3.org/2000/svg' xmlns:xlink='http://www.w3.org/1999/xlink' viewBox='0 0 17 17'><g></g><path d='M5.207 8.471l7.146 7.147-0.707 0.707-7.853-7.854 7.854-7.853 0.707 0.707-7.147 7.146z' /></svg>";
	const TF_FLATPICKR_NEXT_ARROW = "<svg version='1.1' xmlns='http://www.w3.org/2000/svg' xmlns:xlink='http://www.w3.org/1999/xlink' viewBox='0 0 17 17'><g></g><path d='M13.207 8.472l-7.854 7.854-0.707-0.707 7.146-7.146-7.146-7.148 0.707-0.707 7.854 7.854z' /></svg>";

	public function __construct() {
        add_action( 'admin_bar_menu', array( $this, 'tf_add_admin_bar_links'), 100 );
		add_action( 'admin_footer', array( $this, 'tf_admin_footer' ) );
		add_action( 'wp_footer', array($this, 'tf_ask_question_modal') );
		add_filter( 'rest_prepare_taxonomy', array( $this, 'tf_remove_metabox_gutenburg' ), 10, 3 );
		add_filter( 'rest_user_query', array( $this, 'tf_gutenberg_author_dropdown_roles' ), 10, 2 );
		add_action( "wp_ajax_tourfic_shortcode_type_to_location", array( $this, 'tf_shortcode_type_to_location_callback' ) );
		add_action( 'admin_init', array( $this, 'tf_update_email_template_default_content' ) );
		add_action( 'wp_ajax_tourfic_checkout_cart_item_remove', array( $this, 'tf_checkout_cart_item_remove' ) );
		add_action( 'wp_ajax_nopriv_tourfic_checkout_cart_item_remove', array( $this, 'tf_checkout_cart_item_remove' ) );
		add_filter( 'woocommerce_cart_item_subtotal', array( $this, 'tf_remove_icon_add_to_order_item' ), 10, 3 );
		add_action( 'wp_ajax_tourfic_month_reports', array( $this, 'tf_month_chart_filter_callback' ) );

		// Keep listing option meta out of the core Custom Fields form.
		add_filter( 'is_protected_meta', array( $this, 'tf_protect_listing_meta' ), 10, 3 );

		// tax filter
		add_action( 'wp_ajax_nopriv_tourfic_trigger_filter', array( $this, 'tf_search_result_ajax_sidebar' ) );
		add_action( 'wp_ajax_tourfic_trigger_filter', array( $this, 'tf_search_result_ajax_sidebar' ) );

		add_action( 'wp_ajax_nopriv_tourfic_get_car_time_slots', array( $this, 'tf_car_time_slots_callback' ) );
		add_action( 'wp_ajax_tourfic_get_car_time_slots', array( $this, 'tf_car_time_slots_callback' ) );


		add_action( 'admin_init', array( $this, 'tf_admin_role_caps' ), 999 );
		add_action( 'admin_init', array( $this, 'tf_revoke_customer_unfiltered_html_cap' ) );
		add_filter( 'template_include', array( $this, 'taxonomy_template' ) );
		add_filter( 'comments_template', array( $this, 'load_comment_template' ) );
		add_filter( 'template_include', array( $this, 'tourfic_archive_page_template' ) );
		add_filter( 'single_template', array( $this, 'tf_single_page_template' ) );
		add_filter( 'after_setup_theme', array( $this, 'tf_image_sizes' ) );
        add_filter( 'tourfic_booking_search_action', array( $this, 'tourfic_booking_set_search_result') );
        add_filter( 'wp_dropdown_cats', array( $this, 'tourfic_wp_dropdown_cats_multiple' ), 10, 2 );
        add_filter( 'excerpt_more', array( $this, 'tf_tours_excerpt_more' ) );

		is_admin() ? add_filter( 'plugin_action_links_' . 'tourfic/tourfic.php', array( $this, 'tf_plugin_action_links' ) ) : '';
		add_action( 'admin_menu', array( $this, 'tf_documentation_page_integration' ), 999 );
		add_action( 'add_meta_boxes', array( $this, 'tf_hotel_tour_docs' ) );
		add_action( 'admin_menu', array( $this, 'tf_documentation_page_integration' ), 999 );
		add_action( 'add_meta_boxes', array( $this, 'tf_hotel_tour_docs' ) );
		add_action( 'show_user_profile', array( $this, 'tf_extra_user_profile_fields' ) );
		add_action( 'edit_user_profile', array( $this, 'tf_extra_user_profile_fields' ) );
		add_action( 'personal_options_update', array( $this, 'tf_save_extra_user_profile_fields' ) );
		add_action( 'edit_user_profile_update', array( $this, 'tf_save_extra_user_profile_fields' ) );

		add_action( 'admin_menu', array( $this, 'tourfic_admin_menu_seperator' ) );
		add_filter( 'menu_order', array( $this, 'tourfic_admin_menu_order_change' ) );
		add_filter( 'custom_menu_order', '__return_true' );

		// redirect non admin user
		// add_action( 'admin_init', array( $this, 'redirect_non_admin_users' ), 9 );
		add_action( 'admin_init', array( $this, 'tourfic_check_instantio_active' ), 9 );
        add_action( 'tourfic_before_container', array( $this, 'tourfic_notice_wrapper' ), 10 );
        // add_action('wp_head', array( $this, 'tf_no_idex_search_page'), 1);
        // add_filter( 'wp_robots', array( $this, 'tf_no_idex_search_page') );

        add_filter('upload_mimes', array($this, 'tf_upload_mimes_support'));
        add_filter( 'wp_check_filetype_and_ext', array($this, 'tf_filetype_and_ext_check_support'), 10, 5 );

        add_action( 'wp_ajax_tourfic_get_min_max_price', array( $this, 'tf_get_min_max_price_callback' ) );
		add_action( 'wp_ajax_nopriv_tourfic_get_min_max_price', array( $this, 'tf_get_min_max_price_callback' ) );

        // archive gallery popup
        add_action( 'wp_ajax_tourfic_archive_gallery_popup_qv', array( $this, 'tf_archive_gallery_popup_qv_callback' ) );
		add_action( 'wp_ajax_nopriv_tourfic_archive_gallery_popup_qv', array( $this, 'tf_archive_gallery_popup_qv_callback' ) );

        add_action( 'wp_head', function() {
            if ( is_page_template( 'tf-search' ) ) {
                echo '<meta name="robots" content="noindex,follow">';
            }
        });

		add_action( 'init', array( $this, 'tourfic_maybe_revoke_customer_unfiltered_html' ), 1 );

	}

    function tf_add_admin_bar_links( $admin_bar ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Parent item
        $admin_bar->add_menu( array(
            'id'    => 'tf-quick-links',
            'title' => esc_html__( 'Tourfic', 'tourfic' ),
            'href'  => admin_url( 'admin.php?page=tourfic_dashboard' ),
            'meta'  => array(
                'title' => esc_html__( 'Tourfic Dashboard', 'tourfic' ),
            ),
        ) );

        // Dashboard
        $admin_bar->add_menu( array(
            'id'     => 'tf-quick-dashboard',
            'parent' => 'tf-quick-links',
            'title'  => esc_html__( 'Dashboard', 'tourfic' ),
            'href'   => admin_url( 'admin.php?page=tourfic_dashboard' ),
        ) );

        // Settings
        $admin_bar->add_menu( array(
            'id'     => 'tf-quick-settings',
            'parent' => 'tf-quick-links',
            'title'  => esc_html__( 'Settings', 'tourfic' ),
            'href'   => admin_url( 'admin.php?page=tourfic_settings#tab=general' ),
        ) );

        // Get Help
        $admin_bar->add_menu( array(
            'id'     => 'tf-quick-get-help',
            'parent' => 'tf-quick-links',
            'title'  => esc_html__( 'Get Help', 'tourfic' ),
            'href'   => admin_url( 'admin.php?page=tourfic_get_help' ),
        ) );

        // Shortcodes
        $admin_bar->add_menu( array(
            'id'     => 'tf-quick-shortcodes',
            'parent' => 'tf-quick-links',
            'title'  => esc_html__( 'Shortcodes', 'tourfic' ),
            'href'   => admin_url( 'admin.php?page=tourfic_shortcodes' ),
        ) );

        // Template Library (if plugin active)
        if ( is_plugin_active( 'travelfic-toolkit/travelfic-toolkit.php' ) ) {
            $admin_bar->add_menu( array(
                'id'     => 'tf-quick-library',
                'parent' => 'tf-quick-links',
                'title'  => esc_html__( 'Template Library', 'tourfic' ),
                'href'   => admin_url( 'admin.php?page=travelfic-template-list' ),
            ) );
        }

		do_action( 'tourfic_admin_bar_quick_links', $admin_bar );
    }

	static function tfopt( $option = '', $default = null ) {
		$options = get_option( 'tourfic_settings' );

		return ( isset( $options[ $option ] ) ) ? $options[ $option ] : $default;
	}

	/**
	 * Validate a booking unique ID stored in tour order metadata.
	 *
	 * @param mixed $unique_id Stored booking unique ID.
	 * @return string
	 */
	static function tourfic_booking_unique_id( $unique_id ) {
		if ( ! is_int( $unique_id ) && ! is_string( $unique_id ) ) {
			return '';
		}

		$unique_id = trim( (string) $unique_id );

		return preg_match( '/^[0-9]+$/', $unique_id ) ? $unique_id : '';
	}

	/**
	 * Return the option name that maps a booking unique ID to an order ID.
	 *
	 * @param mixed $unique_id Stored booking unique ID.
	 * @return string
	 */
	static function tourfic_booking_order_id_option_name( $unique_id ) {
		$unique_id = self::tourfic_booking_unique_id( $unique_id );

		return '' !== $unique_id ? 'tourfic_booking_order_id_' . $unique_id : '';
	}

	/**
	 * Return the option name that stores the check-in state of a tour booking.
	 *
	 * @param mixed $unique_id Stored booking unique ID.
	 * @return string
	 */
	static function tourfic_booking_checkin_status_option_name( $unique_id ) {
		$unique_id = self::tourfic_booking_unique_id( $unique_id );

		return '' !== $unique_id ? 'tourfic_booking_checkin_status_' . $unique_id : '';
	}

	/**
	 * Check that an order owns the supplied tour booking unique ID.
	 *
	 * @param int    $order_id  WooCommerce order ID.
	 * @param string $unique_id Stored booking unique ID.
	 * @param int    $tour_id   Optional tour post ID.
	 * @return bool
	 */
	static function tourfic_booking_order_matches_unique_id( $order_id, $unique_id, $tour_id = 0 ) {
		$unique_id = self::tourfic_booking_unique_id( $unique_id );
		if ( '' === $unique_id ) {
			return false;
		}

		if ( ! function_exists( 'wc_get_order' ) ) {
			return false;
		}

		$order = wc_get_order( absint( $order_id ) );
		if ( ! $order ) {
			return false;
		}

		$matched_items = 0;
		foreach ( $order->get_items() as $item ) {
			if (
				'tour' === $item->get_meta( '_order_type', true )
				&& $unique_id === self::tourfic_booking_unique_id( $item->get_meta( '_tour_unique_id', true ) )
				&& ( ! $tour_id || absint( $tour_id ) === absint( $item->get_meta( '_tour_id', true ) ) )
			) {
				++$matched_items;
			}
		}

		return 1 === $matched_items;
	}

	/**
	 * Resolve an order ID from authoritative WooCommerce line-item metadata.
	 *
	 * Legacy options may contain either an order ID or a check-in state because
	 * earlier releases used overlapping dynamic keys. The exact line item also
	 * supports multi-tour orders and lets duplicate IDs fail closed. A valid
	 * result is cached under the canonical key without rewriting legacy data.
	 *
	 * @param mixed $unique_id Stored booking unique ID.
	 * @return int
	 */
	static function tourfic_get_booking_order_id_by_unique_id( $unique_id ) {
		$unique_id = self::tourfic_booking_unique_id( $unique_id );
		if ( '' === $unique_id ) {
			return 0;
		}

		$option_name = self::tourfic_booking_order_id_option_name( $unique_id );
		global $wpdb;
		$candidate_order_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Validate the ticket-to-order relation against authoritative WooCommerce line-item metadata.
			$wpdb->prepare(
				"SELECT order_items.order_id
				FROM {$wpdb->prefix}woocommerce_order_items AS order_items
				INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta AS itemmeta
					ON itemmeta.order_item_id = order_items.order_item_id
				WHERE itemmeta.meta_key = %s AND itemmeta.meta_value = %s
				ORDER BY order_items.order_item_id DESC
				LIMIT 2", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				'_tour_unique_id',
				$unique_id
			)
		);
		$candidate_order_ids = array_values( array_filter( array_map( 'absint', (array) $candidate_order_ids ) ) );

		if ( 1 !== count( $candidate_order_ids ) || ! self::tourfic_booking_order_matches_unique_id( $candidate_order_ids[0], $unique_id ) ) {
			return 0;
		}

		$order_id = $candidate_order_ids[0];
		update_option( $option_name, $order_id, false );

		return $order_id;
	}

	/**
	 * Return a booking unique ID only when one tour item matches the order row.
	 *
	 * @param int $order_id WooCommerce order ID.
	 * @param int $tour_id  Tour post ID.
	 * @return string
	 */
	static function tourfic_get_single_tour_booking_unique_id( $order_id, $tour_id ) {
		$order_id = absint( $order_id );
		$tour_id  = absint( $tour_id );
		if ( ! $order_id || ! $tour_id || ! function_exists( 'wc_get_order' ) ) {
			return '';
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return '';
		}

		$unique_ids = array();
		foreach ( $order->get_items() as $item ) {
			if (
				'tour' !== $item->get_meta( '_order_type', true )
				|| $tour_id !== absint( $item->get_meta( '_tour_id', true ) )
			) {
				continue;
			}

			$unique_id = self::tourfic_booking_unique_id( $item->get_meta( '_tour_unique_id', true ) );
			if ( '' !== $unique_id ) {
				$unique_ids[] = $unique_id;
			}
		}

		if ( 1 !== count( $unique_ids ) ) {
			return '';
		}

		return $order_id === self::tourfic_get_booking_order_id_by_unique_id( $unique_ids[0] )
			? $unique_ids[0]
			: '';
	}

	/**
	 * Return the normalized check-in state for a tour booking.
	 *
	 * @param mixed $unique_id Stored booking unique ID.
	 * @return string
	 */
	static function tourfic_get_booking_checkin_status( $unique_id ) {
		$unique_id = self::tourfic_booking_unique_id( $unique_id );
		if ( '' === $unique_id ) {
			return '';
		}

		$option_name = self::tourfic_booking_checkin_status_option_name( $unique_id );
		$status      = get_option( $option_name, null );
		if ( null !== $status ) {
			return in_array( $status, array( 'in', 'check in' ), true ) ? 'in' : '';
		}

		foreach ( array( 'tf_' . $unique_id, 'tourfic_' . $unique_id ) as $legacy_option_name ) {
			$legacy_status = get_option( $legacy_option_name, null );
			if ( in_array( $legacy_status, array( 'in', 'check in' ), true ) ) {
				update_option( $option_name, 'in', false );

				return 'in';
			}
		}

		return '';
	}

	/**
	 * Update the normalized check-in state for a tour booking.
	 *
	 * @param mixed  $unique_id Stored booking unique ID.
	 * @param string $status    Booking check-in state.
	 * @return bool
	 */
	static function tourfic_update_booking_checkin_status( $unique_id, $status ) {
		$option_name = self::tourfic_booking_checkin_status_option_name( $unique_id );
		if ( '' === $option_name ) {
			return false;
		}

		return update_option( $option_name, 'in' === $status ? 'in' : '', false );
	}

    /**
     * Return normalized switcher value for listing components and builders.
     *
     * @param array  $settings Settings array (usually widget settings).
     * @param string $key      The key to read from settings.
     * @param string $default  Default value when key not present (default: 'yes').
     * @param string $builder  Optional builder identifier (e.g., 'bricks').
     * @return string 'yes' or 'no'
     */
    static function get_switcher_value( $settings, $key, $default = 'yes', $builder = '' ) {
        if ( 'bricks' === $builder ) {
            return ! empty( $settings[ $key ] ) ? 'yes' : 'no';
        }

        $value = isset( $settings[ $key ] ) ? $settings[ $key ] : $default;

        return 'yes' === $value ? 'yes' : 'no';
    }

	static function tf_data_types( $var ) {
		if ( ! empty( $var ) && gettype( $var ) == "string" ) {
			$tf_serialize_date = preg_replace_callback( '!s:(\d+):"(.*?)";!', function ( $match ) {
				return ( $match[1] == strlen( $match[2] ) ) ? $match[0] : 's:' . strlen( $match[2] ) . ':"' . $match[2] . '";';
			}, $var );

			// Never instantiate objects from stored data (PHP Object Injection).
			$data = @unserialize( $tf_serialize_date, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged

			if ( is_object( $data ) ) {
				return array();
			}

			return is_array( $data ) ? self::tf_strip_objects( $data ) : $data;
		} else {
			return $var;
		}
	}

	/**
	 * Mark Tourfic listing option meta keys as protected, so users cannot
	 * add or edit them through the core Custom Fields form (post.php / add-meta).
	 * Tourfic saves these keys through its own meta boxes with update_post_meta(),
	 * which is not affected by this filter.
	 *
	 * @param bool   $protected Whether the key is protected.
	 * @param string $meta_key  Meta key.
	 * @param string $meta_type Object type.
	 * @return bool
	 */
	public function tf_protect_listing_meta( $protected, $meta_key, $meta_type = '' ) {
		$keys = array(
			'tf_hotels_opt',
			'tf_room_opt',
			'tf_rooms_opt',
			'tf_tours_opt',
			'tf_apartment_opt',
			'tf_apartments_opt',
			'tf_carrental_opt',
			// Other plugin-managed keys (saved in code, never through Custom Fields).
			'tf_faqs',
			'tf_email_templates_metabox',
			'tf_template_type',
			'tf_template_service',
			'tf_template_active',
			'tf_taxonomy_type',
			'tf_taxonomy_term',
			'tf_builder_type',
		);

		if ( ( '' === $meta_type || 'post' === $meta_type ) && in_array( $meta_key, $keys, true ) ) {
			return true;
		}

		return $protected;
	}

	/**
	 * Recursively remove objects (e.g. __PHP_Incomplete_Class) from an array.
	 *
	 * @param array $data Data to clean.
	 * @return array
	 */
	static function tf_strip_objects( $data ) {
		foreach ( $data as $key => $value ) {
			if ( is_object( $value ) ) {
				unset( $data[ $key ] );
			} elseif ( is_array( $value ) ) {
				$data[ $key ] = self::tf_strip_objects( $value );
			}
		}

		return $data;
	}

	static function is_all_unavailable( $tour_availability ) {
		if ( empty( $tour_availability ) || ! is_iterable( $tour_availability ) ) {
			return false;
		}

		foreach ( $tour_availability as $availability ) {
			$status = '';

			if ( is_array( $availability ) && isset( $availability['status'] ) ) {
				$status = $availability['status'];
			} elseif ( is_object( $availability ) && isset( $availability->status ) ) {
				$status = $availability->status;
			}

			if ( 'unavailable' !== $status ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Resolve the per-booking traveler limit for a group-priced tour package.
	 *
	 * Package limits count every traveler. Schedule capacity is intentionally
	 * excluded because Pro inventory counts Adults and Children only.
	 *
	 * @param array      $meta             Tour metadata.
	 * @param int|string $package_key      Selected package index.
	 * @param int        $adults           Requested Adults.
	 * @param int        $children         Requested Children.
	 * @param int        $infants          Requested Infants.
	 * @return array
	 */
	public static function tourfic_resolve_tour_package_group_limit(
		$meta,
		$package_key,
		$adults = 0,
		$children = 0,
		$infants = 0
	) {
		$meta         = is_array( $meta ) ? $meta : array();
		$package_key  = is_int( $package_key ) || is_string( $package_key ) ? (string) $package_key : '';
		$packages     = ! empty( $meta['package_pricing'] ) && is_array( $meta['package_pricing'] )
			? $meta['package_pricing']
			: array();
		$package      = '' !== $package_key && isset( $packages[ $package_key ] ) && is_array( $packages[ $package_key ] )
			? $packages[ $package_key ]
			: array();
		$pricing_type = sanitize_key( $package['pricing_type'] ?? '' );
		$is_group     = 'package' === sanitize_key( $meta['pricing'] ?? '' ) && 'group' === $pricing_type;
		$minimum      = $is_group ? absint( $package['group_tabs'][2]['min_person'] ?? 0 ) : 0;
		$maximum      = $is_group ? absint( $package['group_tabs'][3]['max_person'] ?? 0 ) : 0;
		$requested    = max( 0, (int) $adults ) + max( 0, (int) $children ) + max( 0, (int) $infants );

		return array(
			'package_key'  => $package_key,
			'pricing_type' => $pricing_type,
			'is_group'    => $is_group,
			'minimum'     => $minimum,
			'maximum'     => $maximum,
			'requested'   => $requested,
			'is_exceeded' => $is_group && 0 < $maximum && $requested > $maximum,
		);
	}

	/**
	 * Return the most specific tour availability item for a date.
	 *
	 * Matching priority:
	 * 1) Shorter date range wins (more specific rule)
	 * 2) If same range, newer/later-starting rule wins
	 *
	 * @param array  $tour_availability Tour availability data.
	 * @param string $tour_date         Selected tour date (Y/m/d).
	 * @param string $status            Optional status filter.
	 * @return array|null
	 */
	static function tf_get_tour_matched_availability( $tour_availability, $tour_date, $status = 'available' ) {
		if ( is_object( $tour_availability ) ) {
			$tour_availability = (array) $tour_availability;
		}

		if ( empty( $tour_availability ) || ! is_array( $tour_availability ) || empty( $tour_date ) ) {
			return null;
		}

		$input_date = strtotime( trim( (string) $tour_date ) );
		if ( false === $input_date ) {
			return null;
		}

		$matched                 = null;
		$matched_range_days      = null;
		$matched_start_timestamp = null;
		$matched_index           = -1;
		$index                   = 0;

		foreach ( $tour_availability as $details ) {
			$availability = is_array( $details ) ? $details : (array) $details;
			if ( empty( $availability['check_in'] ) || empty( $availability['check_out'] ) || ! isset( $availability['status'] ) ) {
				$index++;
				continue;
			}

			$check_in  = strtotime( trim( (string) $availability['check_in'] ) );
			$check_out = strtotime( trim( (string) $availability['check_out'] ) );
			if ( false === $check_in || false === $check_out || $check_in > $check_out ) {
				$index++;
				continue;
			}

			if ( $input_date < $check_in || $input_date > $check_out ) {
				$index++;
				continue;
			}

			if ( '' !== $status && $status !== $availability['status'] ) {
				$index++;
				continue;
			}

			$range_days = (int) floor( ( $check_out - $check_in ) / DAY_IN_SECONDS );

			$should_replace = false;
			if ( null === $matched ) {
				$should_replace = true;
			} elseif ( $range_days < $matched_range_days ) {
				$should_replace = true;
			} elseif ( $range_days === $matched_range_days && $check_in > $matched_start_timestamp ) {
				$should_replace = true;
			} elseif ( $range_days === $matched_range_days && $check_in === $matched_start_timestamp && $index > $matched_index ) {
				$should_replace = true;
			}

			if ( $should_replace ) {
				$matched                 = $availability;
				$matched_range_days      = $range_days;
				$matched_start_timestamp = $check_in;
				$matched_index           = $index;
			}

			$index++;
		}

		return $matched;
	}

	/**
	 * Return the most specific tour availability item for a date and package.
	 *
	 * If an availability row contains selected_packages, that row applies only to
	 * those package indexes. Rows that do not apply to the requested package are
	 * skipped so broader rules can still be used as fallback.
	 *
	 * @param array  $tour_availability Tour availability data.
	 * @param string $tour_date         Selected tour date (Y/m/d).
	 * @param string $package_key       Selected package index.
	 * @return array|null
	 */
	static function tf_get_tour_matched_availability_for_package( $tour_availability, $tour_date, $package_key ) {
		if ( is_object( $tour_availability ) ) {
			$tour_availability = (array) $tour_availability;
		}

		if ( empty( $tour_availability ) || ! is_array( $tour_availability ) || empty( $tour_date ) ) {
			return null;
		}

		$package_key = (string) $package_key;
		if ( '' === $package_key ) {
			return self::tf_get_tour_matched_availability( $tour_availability, $tour_date, '' );
		}

		$input_date = strtotime( trim( (string) $tour_date ) );
		if ( false === $input_date ) {
			return null;
		}

		$matched                 = null;
		$matched_range_days      = null;
		$matched_start_timestamp = null;
		$matched_index           = -1;
		$index                   = 0;

		foreach ( $tour_availability as $details ) {
			$availability = is_array( $details ) ? $details : (array) $details;
			if ( empty( $availability['check_in'] ) || empty( $availability['check_out'] ) ) {
				$index++;
				continue;
			}

			$check_in  = strtotime( trim( (string) $availability['check_in'] ) );
			$check_out = strtotime( trim( (string) $availability['check_out'] ) );
			if ( false === $check_in || false === $check_out || $check_in > $check_out ) {
				$index++;
				continue;
			}

			if ( $input_date < $check_in || $input_date > $check_out ) {
				$index++;
				continue;
			}

			$selected_packages = ! empty( $availability['selected_packages'] ) && is_array( $availability['selected_packages'] ) ? array_map( 'strval', $availability['selected_packages'] ) : array();
			if ( ! empty( $selected_packages ) && ! in_array( $package_key, $selected_packages, true ) && ! self::tf_tour_availability_has_explicit_package_data( $availability, $package_key ) ) {
				$index++;
				continue;
			}

			$range_days = (int) floor( ( $check_out - $check_in ) / DAY_IN_SECONDS );

			$should_replace = false;
			if ( null === $matched ) {
				$should_replace = true;
			} elseif ( $range_days < $matched_range_days ) {
				$should_replace = true;
			} elseif ( $range_days === $matched_range_days && $check_in > $matched_start_timestamp ) {
				$should_replace = true;
			} elseif ( $range_days === $matched_range_days && $check_in === $matched_start_timestamp && $index > $matched_index ) {
				$should_replace = true;
			}

			if ( $should_replace ) {
				$matched                 = $availability;
				$matched_range_days      = $range_days;
				$matched_start_timestamp = $check_in;
				$matched_index           = $index;
			}

			$index++;
		}

		return $matched;
	}

	/**
	 * Check whether an availability row contains explicit data for a package.
	 *
	 * This keeps package matching resilient for pre-fix rows where same-date
	 * package saves preserved package-specific fields but overwrote
	 * `selected_packages` with only the latest package.
	 *
	 * @param array  $availability Availability row.
	 * @param string $package_key  Package index.
	 * @return bool
	 */
	private static function tf_tour_availability_has_explicit_package_data( $availability, $package_key ) {
		$package_key = (string) $package_key;
		$field_keys  = array(
			'tf_option_title_' . $package_key,
			'tf_option_pricing_type_' . $package_key,
			'tf_option_group_price_' . $package_key,
			'tf_option_adult_price_' . $package_key,
			'tf_option_child_price_' . $package_key,
			'tf_option_infant_price_' . $package_key,
			'tf_option_times_' . $package_key,
		);

		foreach ( $field_keys as $field_key ) {
			if ( ! array_key_exists( $field_key, $availability ) ) {
				continue;
			}

			if ( self::tf_tour_availability_has_meaningful_value( $availability[ $field_key ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Determine whether a nested availability field contains meaningful data.
	 *
	 * @param mixed $value Field value.
	 * @return bool
	 */
	private static function tf_tour_availability_has_meaningful_value( $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $nested_value ) {
				if ( self::tf_tour_availability_has_meaningful_value( $nested_value ) ) {
					return true;
				}
			}

			return false;
		}

		if ( is_scalar( $value ) ) {
			return '' !== trim( (string) $value );
		}

		return false;
	}


	static function tf_hotel_extras_title_price( $post_id, $adult, $child, $key, $quantity = 1 ) {
		$meta = get_post_meta( $post_id, 'tf_hotels_opt', true );
		$hotel_extras     = apply_filters( 'tourfic_hotel_extra_meta', null, $post_id, $meta );

		if ( ! empty( $hotel_extras[$key] ) ) {
			if ( !empty($hotel_extras[$key]['price']) ) {
				$extra_price = $hotel_extras[$key]['price'];
				$extra_quantity = 0 < intval( $quantity ) ? intval( $quantity ) : 1;
				$extra_price_type = ! empty( $hotel_extras[$key]['price_type'] ) ? $hotel_extras[$key]['price_type'] : 'fixed';
				
				if ( "fixed" == $extra_price_type ) {
					$airport_service_arr = array(
						'title' => __( 'Fixed Price', 'tourfic' ),
						'price' => $extra_price
					);
				}
				if ( "person" == $extra_price_type ) {
					$airport_service_arr = array(
                        /* translators: %1$s: number of adult and %2$s: extra price */
						'title' => sprintf( __( 'Adult ( %1$s × %2$s )', 'tourfic' ),
							$adult,
							wp_strip_all_tags( wc_price( $extra_price ) )
						),
						'price' => $extra_price * (int) $adult
					);
				}
				if ( "quantity" == $extra_price_type ) {
					$airport_service_arr = array(
						/* translators: %1$s: extra quantity and %2$s: extra price */
						'title' => sprintf( __( 'Quantity ( %1$s × %2$s )', 'tourfic' ),
							$extra_quantity,
							wp_strip_all_tags( wc_price( $extra_price ) )
						),
						'price' => $extra_price * $extra_quantity
					);
				}
			}
		}

		return !empty( $airport_service_arr ) ? $airport_service_arr : array( 'title' => '', 'price' => 0 );
	}

	/**
	 * Translate a saved widget value only when it still matches the default text.
	 *
	 * @param string $text                    Saved widget text.
	 * @param string $default_text            Original default text.
	 * @param string $translated_default_text Translated default text.
	 * @return string
	 */
	static function tf_translate_default_widget_text( $text, $default_text, $translated_default_text ) {
		if ( $default_text === $text ) {
			return $translated_default_text;
		}

		return $text;
	}

	/**
	 * Sanitize every key and scalar value in a nested input array.
	 *
	 * Numeric indexes are retained so repeater ordering remains stable.
	 *
	 * @param mixed    $value          Raw input value.
	 * @param callable $value_callback Scalar value sanitizer.
	 * @return mixed
	 */
	static function tf_sanitize_recursive_input( $value, $value_callback = 'sanitize_text_field' ) {
		if ( is_array( $value ) ) {
			$sanitized = array();

			foreach ( $value as $key => $item ) {
				$sanitized_key = is_int( $key ) ? $key : sanitize_key( $key );
				if ( '' === $sanitized_key && ! is_int( $key ) ) {
					continue;
				}

				$sanitized[ $sanitized_key ] = self::tf_sanitize_recursive_input( $item, $value_callback );
			}

			return $sanitized;
		}

		if ( is_object( $value ) || is_resource( $value ) ) {
			return '';
		}

		$value = is_scalar( $value ) ? (string) $value : '';

		return is_callable( $value_callback ) ? call_user_func( $value_callback, $value ) : sanitize_text_field( $value );
	}

	static function tf_sanitize_extra_quantities( $quantities ) {
		if ( is_string( $quantities ) ) {
			$quantities = explode( ',', sanitize_text_field( $quantities ) );
		}

		if ( ! is_array( $quantities ) ) {
			return [];
		}

		return array_map(
			function( $quantity ) {
				return 0 < intval( $quantity ) ? intval( $quantity ) : 1;
			},
			$quantities
		);
	}

	/**
	 * Sanitize selected tour extra IDs and aligned quantities.
	 *
	 * @param string|array $extras     Selected extra IDs.
	 * @param string|array $quantities Selected extra quantities.
	 * @return array
	 */
	static function tf_sanitize_tour_extra_selection( $extras, $quantities = [] ) {
		if ( is_string( $extras ) ) {
			$extras = explode( ',', sanitize_text_field( $extras ) );
		}

		if ( is_string( $quantities ) ) {
			$quantities = explode( ',', sanitize_text_field( $quantities ) );
		}

		if ( ! is_array( $extras ) ) {
			return [
				'extras'     => [],
				'quantities' => [],
			];
		}

		$sanitized_extras     = [];
		$sanitized_quantities = [];

		foreach ( $extras as $key => $extra ) {
			if ( is_array( $extra ) || is_object( $extra ) ) {
				continue;
			}

			$extra = trim( sanitize_text_field( (string) $extra ) );
			if ( '' === $extra ) {
				continue;
			}

			$quantity = is_array( $quantities ) && isset( $quantities[ $key ] ) ? intval( $quantities[ $key ] ) : 1;

			$sanitized_extras[]     = $extra;
			$sanitized_quantities[] = 0 < $quantity ? $quantity : 1;
		}

		return [
			'extras'     => $sanitized_extras,
			'quantities' => $sanitized_quantities,
		];
	}

	/**
	 * Template 3 Compatible to others Themes
	 *
	 * @since 2.10.8
	 */
	static function tf_templates_body_class() {
		$classes = [];
        global $post;
		$post_id   = ! empty( $post->ID ) ? $post->ID : '';
		$post_type = ! empty( $post->post_type ) ? $post->post_type : '';

		$tf_tour_arc_selected_template      = ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['tour-archive'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['tour-archive'] : 'design-1';
		$tf_hotel_arc_selected_template     = ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['hotel-archive'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['hotel-archive'] : 'design-1';
		$tf_apartment_arc_selected_template = ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['apartment-archive'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['apartment-archive'] : 'default';
		$tf_hotel_global_template           = ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['single-hotel'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['single-hotel'] : 'design-1';
		$tf_tour_global_template            = ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['single-tour'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['single-tour'] : 'design-1';
		$tf_apartment_global_template       = ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['single-apartment'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['single-apartment'] : 'default';

		if ( is_post_type_archive( 'tf_tours' ) || is_tax( 'tour_destination' ) ) {
            $classes[] = 'post-type-archive-tf_tours';
			if ( 'design-2' == $tf_tour_arc_selected_template ) {
				$classes[] = 'tf_template_3_global_layouts';
			}
            if ( 'design-3' == $tf_tour_arc_selected_template ) {
				$classes[] = 'tf_template_4_tour_archive';
			}
		}

		if ( is_post_type_archive( 'tf_hotel' ) || is_tax( 'hotel_location' ) ) {
            $classes[] = 'post-type-archive-tf_hotel';
			if ( 'design-2' == $tf_hotel_arc_selected_template ) {
				$classes[] = 'tf_template_3_global_layouts';
				$classes[] = 'tf_template_3_hotel_archive';
			}
            if ( 'design-3' == $tf_hotel_arc_selected_template ) {
                $classes[] = 'tf_template_4_hotel_archive';
            }
		}

		if ( is_post_type_archive( 'tf_apartment' ) || is_tax( 'apartment_location' ) ) {
            $classes[] = 'post-type-archive-tf_apartment';
			if ( 'design-1' == $tf_apartment_arc_selected_template ) {
				$classes[] = 'tf_template_3_global_layouts';
			}
            if ( 'design-2' == $tf_apartment_arc_selected_template ) {
				$classes[] = 'tf_template_4_apartment_archive';
			}
		}
        if ( is_post_type_archive( 'tf_carrental' ) ) {
            $classes[] = 'post-type-archive-tf_carrental';
        }

		if ( is_singular( 'tf_hotel' ) ) {
            $classes[] = 'single-tf_hotel';
			$meta                       = get_post_meta( $post_id, 'tf_hotels_opt', true );
			$tf_hotel_layout_conditions = ! empty( $meta['tf_single_hotel_layout_opt'] ) ? $meta['tf_single_hotel_layout_opt'] : 'global';
			if ( "single" == $tf_hotel_layout_conditions ) {
				$tf_hotel_single_template = ! empty( $meta['tf_single_hotel_template'] ) ? $meta['tf_single_hotel_template'] : 'design-1';
			}
			$tf_hotel_selected_check = ! empty( $tf_hotel_single_template ) ? $tf_hotel_single_template : $tf_hotel_global_template;
			if ( 'design-2' == $tf_hotel_selected_check ) {
				$classes[] = 'tf_template_3_global_layouts';
				$classes[] = 'tf_template_3_single_hotel';
			}
			if ( 'design-3' == $tf_hotel_selected_check ) {
				$classes[] = 'tf_template_4_single_hotel';
			}
		}

		if ( is_singular( 'tf_tours' ) ) {
            $classes[] = 'single-tf_tours';
			$meta                      = get_post_meta( $post_id, 'tf_tours_opt', true );
			$tf_tour_layout_conditions = ! empty( $meta['tf_single_tour_layout_opt'] ) ? $meta['tf_single_tour_layout_opt'] : 'global';
			if ( "single" == $tf_tour_layout_conditions ) {
				$tf_tour_single_template = ! empty( $meta['tf_single_tour_template'] ) ? $meta['tf_single_tour_template'] : 'design-1';
			}
			$tf_tour_selected_check = ! empty( $tf_tour_single_template ) ? $tf_tour_single_template : $tf_tour_global_template;
			if ( 'design-2' == $tf_tour_selected_check ) {
				$classes[] = 'tf_template_3_global_layouts';
			}
            if ( 'design-3' == $tf_tour_selected_check ) {
				$classes[] = 'tf_template_4_single_tour';
			}
		}

		if ( is_singular( 'tf_apartment' ) ) {
            $classes[] = 'single-tf_apartment';
			$meta                          = get_post_meta( $post_id, 'tf_apartment_opt', true );
			$tf_aprtment_layout_conditions = ! empty( $meta['tf_single_apartment_layout_opt'] ) ? $meta['tf_single_apartment_layout_opt'] : 'global';
			if ( "single" == $tf_aprtment_layout_conditions ) {
				$tf_apartment_single_template = ! empty( $meta['tf_single_apartment_template'] ) ? $meta['tf_single_apartment_template'] : 'default';
			}
			$tf_apartment_selected_check = ! empty( $tf_apartment_single_template ) ? $tf_apartment_single_template : $tf_apartment_global_template;
			if ( 'design-1' == $tf_apartment_selected_check ) {
				$classes[] = 'tf_template_3_global_layouts';
			}
			if ( 'design-3' == $tf_apartment_selected_check ) {
				$classes[] = 'tf_template_4_single_apartment';
			}
		}
        if ( is_singular( 'tf_carrental' ) ) {
            $classes[] = 'single-tf_carrental';
        }

		$tf_search_result_page_id = ! empty( self::tfopt( 'search-result-page' ) ) ? self::tfopt( 'search-result-page' ) : '';
		if ( ! empty( $tf_search_result_page_id ) ) {
			$tf_search_result_page_slug = get_post_field( 'post_name', $tf_search_result_page_id );
		}
		if ( ! empty( $tf_search_result_page_slug ) ) {
			$tf_current_page_id = get_post_field( 'post_name', $post_id );
			if ( $tf_search_result_page_slug == $tf_current_page_id ) {
				$classes[] = 'tf_template_3_global_layouts';
			}
		}

		return $classes;
	}

	static function get_terms_dropdown( $taxonomy, $args = array() ) {
		$defaults         = array(
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		);
		$args  = wp_parse_args( $args, $defaults );

        $args = apply_filters( 'tourfic_get_terms_dropdown_args', $args, $taxonomy );
		$args['taxonomy'] = $taxonomy;

		$terms = get_terms( $args );

		$term_dropdown = array();
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$term_dropdown[ $term->slug ] = $term->name;
			}
		}

		return $term_dropdown;
	}

	static function tf_is_gutenberg_active() {
		if ( function_exists( 'is_gutenberg_page' ) ) {
			return true;
		}

		$current_screen = get_current_screen();

		if ( method_exists( $current_screen, 'is_block_editor' ) && $current_screen->is_block_editor() ) {
			return true;
		}

		return false;
	}

	static function tf_dashboard_header() {
		?>
        <!-- dashboard-top-section -->
        <div class="tf-setting-top-bar">
            <div class="version">
                <img src="<?php echo esc_url( TOURFIC_ASSETS_APP_URL ); ?>images/tourfic-logo.webp" alt="logo">
                <span>v<?php echo esc_html( TOURFIC_VERSION ); ?></span>
            </div>
        </div>
        <!-- dashboard-top-section -->
		<?php
	}

	function tf_remove_metabox_gutenburg( $response, $taxonomy, $request ) {

		$context = ! empty( $request['context'] ) ? $request['context'] : 'view';

		if ( $context === 'edit' && $taxonomy->meta_box_cb === false ) {

			$data_response = $response->get_data();

			$data_response['visibility']['show_ui'] = false;

			$response->set_data( $data_response );
		}

		return $response;
	}

	static function tf_custom_wp_kses_allow_tags() {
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

	static function tourfic_character_limit_callback( $str, $limit, $dots = true ) {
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

    /**
     * Get status by label from template layout
     *
     * @param string $label The label to search for (e.g., 'FAQs').
     * @param array  $data  The template layout
     *
     * @return string|null  Returns the status if found, otherwise null.
     */
    static function get_status_by_label( $label, $type ) {
        if ( empty( $label ) || empty( $type ) ) {
            return null;
        }
        if($type=='car'){
            $data = ! empty(self::tf_data_types( self::tfopt( 'tf-template' ) )['single-car-layout']) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['single-car-layout'] : [];
        }
        if($type=='tour'){
            $part_1 = ! empty(self::tf_data_types( self::tfopt( 'tf-template' ) )['single-tour-layout-part-1']) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['single-tour-layout-part-1'] : [];
            $part_2 = ! empty(self::tf_data_types( self::tfopt( 'tf-template' ) )['single-tour-layout-part-2']) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['single-tour-layout-part-2'] : [];
            $data = array_merge( $part_1, $part_2 );
        }

        if($type=='apartment'){
            $part_1 = ! empty(self::tf_data_types( self::tfopt( 'tf-template' ) )['single-aprtment-layout-part-1']) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['single-aprtment-layout-part-1'] : [];
            $part_2 = ! empty(self::tf_data_types( self::tfopt( 'tf-template' ) )['single-aprtment-layout-part-2']) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['single-aprtment-layout-part-2'] : [];
            $data = array_merge( $part_1, $part_2 );
        }
        if($type=='hotel'){
            $part_1 = ! empty(self::tf_data_types( self::tfopt( 'tf-template' ) )['single-hotel-layout-part-1']) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['single-hotel-layout-part-1'] : [];
            $part_2 = ! empty(self::tf_data_types( self::tfopt( 'tf-template' ) )['single-hotel-layout-part-2']) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['single-hotel-layout-part-2'] : [];
            $data = array_merge( $part_1, $part_2 );
        }
        if(!empty($data)){
            foreach ( $data as $item ) {
                if ( isset( $item['label'], $item['status'] ) && $item['label'] === $label ) {
                    return $item['status'];
                }
            }
        }

        return null; // Not found
    }

    /**
     * Get status by label from template layout
     *
     * @param string $label The label to search for (e.g., 'FAQs').
     *
     * @return string|null  Returns the status if found, otherwise null.
     */
    static function label_exists_or_not( $label, $type ) {
        if ( empty( $label ) || empty( $type ) ) {
            return null;
        }
        if($type=='car'){
            $data = ! empty(self::tf_data_types( self::tfopt( 'tf-template' ) )['single-car-layout']) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['single-car-layout'] : [];
        }
        if(!empty($data)){
            foreach ( $data as $item ) {
                if ( $item['label'] === $label ) {
                    return '1';
                }
            }
        }

        return null; // Not found
    }


    function get_current_url() {
        $protocol = is_ssl() ? 'https://' : 'http://';
        $host     = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
        $uri      = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
    
        return $protocol . $host . $uri;
    }    

	/**
	 * Hotel gallery video content initialize by this hook
	 * can be filtered the video url by "tourfic_hotel_gallery_video_url" Filter
	 * @since 2.9.7
	 * @author Abu Hena
	 */
	static function tf_hotel_gallery_video( $meta ) {

		//Hotel video section in the hero
		$url = ! empty( $meta['video'] ) ? $meta['video'] : '';
		if ( ! empty( $url ) ) {
			?>
            <div class="tf-hotel-video">
                <div class="tf-hero-btm-icon tf-hotel-video" data-fancybox="hotel-video" href="<?php echo esc_url( apply_filters( 'tourfic_hotel_gallery_video_url', $url ) ); ?>">
                    <i class="fab fa-youtube"></i>
                </div>
            </div>
			<?php
		}
	}

	/**
	 * Generate custom taxonomies select dropdown
	 * @author Abu Hena
	 * @since 2.9.4
	 */
	static function tf_terms_dropdown( $term, $attribute, $id, $class, $multiple = false ) {

		//get the terms
		$terms = get_terms( array(
			'taxonomy'   => $term,
			'hide_empty' => false,
		) );

		//define if select field would be multiple or not
		if ( $multiple == true ) {
			$multiple = 'multiple';
		} else {
			$multiple = "";
		}
		$select = '';
		//output the select field
		if ( ! empty( $terms ) && is_array( $terms ) ) {
			$select .= '<select  data-placeholder="' . esc_attr__( 'Select from Dropdown', 'tourfic' ) . '" id="' . $id . '" data-term="' . $attribute . '" name="' . $term . '" class="tf-shortcode-select2 ' . $class . '" ' . $multiple . '>';
			$select .= '<option value="\'all\'">' . esc_html__( 'All', 'tourfic' ) . '</option>';
			foreach ( $terms as $term ) {
				$select .= '<option value="' . $term->term_id . '">' . $term->name . '</option>';
			}
			$select .= "</select>";
		} else {
			$select .= esc_html__( "Invalid taxonomy!!", 'tourfic' );
		}
		echo wp_kses( $select, Helper::tf_custom_wp_kses_allow_tags() );
	}

	/*
     * Search form tab type check
     * @author: Foysal
     * return: boolean
     */
	static function tf_is_search_form_tab_type( $type, $type_arr ) {
		if ( in_array( $type, $type_arr ) || in_array( 'all', $type_arr ) ) {
			return true;
		}

		return false;
	}

	/*
	 * Search form tab type check
	 * @author: Foysal
	 * return: boolean
	 */
	static function tf_is_search_form_single_tab( $type_arr ) {
		if ( count( $type_arr ) === 1 && $type_arr[0] !== 'all' ) {
			return true;
		}

		return false;
	}

	static function tourfic_template_settings() {
		$tf_plugin_installed = get_option( 'tourfic_template_installed' );
		if ( ! empty( $tf_plugin_installed ) ) {
			$template = 'design-1';
		} else {
			$template = 'default';
		}

		return $template;
	}

	private static function tf_order_table_select_sql( $select ) {
		$select          = '*' === trim( $select ) ? '*' : $select;
		$allowed_columns = array(
			'id',
			'order_id',
			'post_id',
			'post_type',
			'room_number',
			'room_id',
			'check_in',
			'check_out',
			'billing_details',
			'shipping_details',
			'order_details',
			'customer_id',
			'payment_method',
			'ostatus',
			'order_date',
			'checkinout',
			'checkinout_by',
		);

		if ( '*' === $select ) {
			return '*';
		}

		$columns = array_map( 'trim', explode( ',', $select ) );
		$columns = array_values( array_intersect( $columns, $allowed_columns ) );

		return ! empty( $columns ) ? implode( ', ', $columns ) : '*';
	}

	private static function tf_order_table_structured_sql( $query, &$values ) {
		global $wpdb;
		$sql             = '';
		$allowed_columns = array(
			'order_id'    => '%d',
			'post_id'     => '%d',
			'customer_id' => '%d',
			'room_id'     => '%s',
			'ostatus'     => '%s',
			'checkinout'  => '%s',
		);

		if ( ! empty( $query['where'] ) && is_array( $query['where'] ) ) {
			foreach ( $query['where'] as $column => $value ) {
				if ( ! isset( $allowed_columns[ $column ] ) || '' === $value || null === $value ) {
					continue;
				}

				$sql     .= " AND {$column} = {$allowed_columns[ $column ]}";
				$values[] = '%d' === $allowed_columns[ $column ] ? absint( $value ) : sanitize_text_field( $value );
			}
		}

		if ( array_key_exists( 'post_author', $query ) ) {
			$sql     .= " AND post_id IN (SELECT ID FROM {$wpdb->posts} WHERE post_author = %d AND post_type = %s)";
			$values[] = absint( $query['post_author'] );
			$values[] = isset( $query['author_post_type'] ) ? sanitize_key( $query['author_post_type'] ) : '';
		}

		if ( ! empty( $query['orderby'] ) ) {
			$allowed_orderby = array( 'id', 'order_id', 'order_date', 'check_in', 'check_out' );
			$orderby         = sanitize_key( $query['orderby'] );
			if ( in_array( $orderby, $allowed_orderby, true ) ) {
				$order = ! empty( $query['order'] ) && 'ASC' === strtoupper( $query['order'] ) ? 'ASC' : 'DESC';
				$sql  .= " ORDER BY {$orderby} {$order}";
			}
		}

		if ( ! empty( $query['limit'] ) && is_array( $query['limit'] ) ) {
			$offset   = ! empty( $query['limit']['offset'] ) ? absint( $query['limit']['offset'] ) : 0;
			$per_page = ! empty( $query['limit']['per_page'] ) ? absint( $query['limit']['per_page'] ) : 0;
			if ( ! empty( $per_page ) ) {
				$sql     .= ' LIMIT %d, %d';
				$values[] = $offset;
				$values[] = $per_page;
			}
		}

		return $sql;
	}

	/*
     * Retrive Orders Data
     *
     * @return void
     *
     * @since 2.9.26
     * @author Jahid
     */
	static function tourfic_order_table_data( $query ) {
		global $wpdb;
		$query_type             = ! empty( $query['post_type'] ) ? sanitize_key( $query['post_type'] ) : '';
		$query_select           = self::tf_order_table_select_sql( $query['select'] );
		$values                 = array( $query_type );
		$query_where            = self::tf_order_table_structured_sql( $query, $values );

			// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Identifiers and clauses come only from the private allowlists above.
			$tf_tour_book_orders = $wpdb->get_results( $wpdb->prepare( "SELECT $query_select FROM {$wpdb->prefix}tf_order_data WHERE post_type = %s $query_where", $values ), ARRAY_A );

		return $tf_tour_book_orders;
	}

	/**
	 * Search Result Sidebar form
	 */
	static function tf_search_result_sidebar_form( $placement = 'single' ) {

		// Get post type
		$search_request                = tourfic_get_public_search_request();
		$post_type                     = ! empty( $search_request['type'] ) ? $search_request['type'] : '';
		$place_title                   = '';
		$date_format_for_users         = ! empty( self::tfopt( "tf-date-format-for-users" ) ) ? self::tfopt( "tf-date-format-for-users" ) : "Y/m/d";
		$hotel_location_field_required = ! empty( self::tfopt( "required_location_hotel_search" ) ) ? self::tfopt( "required_location_hotel_search" ) : 0;
		$tour_location_field_required  = ! empty( self::tfopt( "required_location_tour_search" ) ) ? self::tfopt( "required_location_tour_search" ) : 0;
		$place_input_id                = '';

		if ( ! empty( $post_type ) ) {

			$place_input_id = $post_type == 'tf_hotel' ? 'tf-location' : 'tf-destination';
			if ( $post_type == 'tf_apartment' ) {
				$place_input_id = 'tf-apartment-location';
			}
			$place_placeholder = ( $post_type == 'tf_hotel' || $post_type == 'tf_apartment' ) ? esc_html__( 'Enter Location', 'tourfic' ) : esc_html__( 'Enter Destination', 'tourfic' );

			$place_key   = 'place';
			$place_value = ! empty( $search_request[ $place_key ] ) ? $search_request[ $place_key ] : '';
			$place_title = ! empty( $search_request['place-name'] ) ? $search_request['place-name'] : '';

			$taxonomy = $post_type == 'tf_hotel' ? 'hotel_location' : ( $post_type == 'tf_tour' ? 'tour_destination' : 'apartment_location' );
			// $place_name = ! empty( $place_value ) ? get_term_by( 'slug', $place_value, $taxonomy )->name : '';
			$place_name = ! empty( $place_value ) ? esc_attr( $place_value ) : '';

			$room = ! empty( $search_request['room'] ) ? $search_request['room'] : 0;
		}

		$adult      = ! empty( $search_request['adults'] ) ? $search_request['adults'] : 0;
		$children   = ! empty( $search_request['children'] ) ? $search_request['children'] : 0;
		$infant     = ! empty( $search_request['infant'] ) ? $search_request['infant'] : 0;
		$date       = ! empty( $search_request['check-in-out-date'] ) ? $search_request['check-in-out-date'] : '';
		$startprice = ! empty( $search_request['from'] ) ? $search_request['from'] : '';
		$endprice   = ! empty( $search_request['to'] ) ? $search_request['to'] : '';

		$search_current_timestamp = current_time( 'timestamp' );
		$search_default_check_in  = wp_date( 'Y/m/d', $search_current_timestamp );
		$search_default_check_out = wp_date( 'Y/m/d', strtotime( '+1 day', $search_current_timestamp ) );
		$date                     = ! empty( $date ) ? $date : $search_default_check_in . ' - ' . $search_default_check_out;
		$check_in_out             = $date;

		$search_check_in_out_parts = tourfic_split_date_range( $date );
		$search_check_in_date      = ! empty( $search_check_in_out_parts[0] ) ? $search_check_in_out_parts[0] : $search_default_check_in;
		$search_check_out_date     = ! empty( $search_check_in_out_parts[1] ) ? $search_check_in_out_parts[1] : $search_default_check_out;

		$search_check_in_timestamp  = strtotime( $search_check_in_date );
		$search_check_out_timestamp = strtotime( $search_check_out_date );

		$search_check_in_day = false !== $search_check_in_timestamp ? wp_date( 'd', $search_check_in_timestamp ) : wp_date( 'd', $search_current_timestamp );
		$search_check_in_mon = false !== $search_check_in_timestamp ? wp_date( 'M', $search_check_in_timestamp ) : wp_date( 'M', $search_current_timestamp );

		$search_check_out_day = false !== $search_check_out_timestamp ? wp_date( 'd', $search_check_out_timestamp ) : wp_date( 'd', strtotime( '+1 day', $search_current_timestamp ) );
		$search_check_out_mon = false !== $search_check_out_timestamp ? wp_date( 'M', $search_check_out_timestamp ) : wp_date( 'M', strtotime( '+1 day', $search_current_timestamp ) );

		$search_check_in_display  = false !== $search_check_in_timestamp ? wp_date( $date_format_for_users, $search_check_in_timestamp ) : wp_date( $date_format_for_users, $search_current_timestamp );
		$search_check_out_display = false !== $search_check_out_timestamp ? wp_date( $date_format_for_users, $search_check_out_timestamp ) : wp_date( $date_format_for_users, strtotime( '+1 day', $search_current_timestamp ) );

		$tf_tour_arc_selected_template      = ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['tour-archive'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['tour-archive'] : 'design-1';
		$tf_hotel_arc_selected_template     = ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['hotel-archive'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['hotel-archive'] : 'design-1';
		$tf_apartment_arc_selected_template = ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['apartment-archive'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['apartment-archive'] : 'default';

		$disable_child_search            = ! empty( self::tfopt( 'disable_child_search' ) ) ? self::tfopt( 'disable_child_search' ) : '';
		$disable_infant_search           = ! empty( self::tfopt( 'disable_infant_search' ) ) ? self::tfopt( 'disable_infant_search' ) : '';
		$disable_hotel_child_search      = ! empty( self::tfopt( 'disable_hotel_child_search' ) ) ? self::tfopt( 'disable_hotel_child_search' ) : '';
		$disable_apartment_child_search  = ! empty( self::tfopt( 'disable_apartment_child_search' ) ) ? self::tfopt( 'disable_apartment_child_search' ) : '';
		$disable_apartment_infant_search = ! empty( self::tfopt( 'disable_apartment_infant_search' ) ) ? self::tfopt( 'disable_apartment_infant_search' ) : '';
        $adults_name = apply_filters( 'tourfic_hotel_adults_title_change', esc_html__( 'Adult', 'tourfic' ) );

		if ( ( $post_type == "tf_tours" && $tf_tour_arc_selected_template == "design-1" ) ||
             ( $post_type == "tf_hotel" && $tf_hotel_arc_selected_template == "design-1" ) ) {
			?>
            <div class="tf-archive-booking-form__style-1 tf-box-wrapper tf-box">
                <form class="widget tf-hotel-side-booking" method="get" autocomplete="off"
                      action="<?php echo esc_url( self::tf_booking_search_action() ); ?>" id="tf-widget-booking-search">
					<?php wp_nonce_field( 'tourfic_public_search', 'tourfic_search_nonce', false ); ?>

                    <div class="tf-field-group tf-destination-box" <?php echo ( $post_type == 'tf_hotel' && self::tfopt( "hide_hotel_location_search" ) == 1 & self::tfopt( "required_location_hotel_search" ) != 1 ) || ( $post_type == 'tf_tours' && self::tfopt( "hide_tour_location_search" ) == 1 && self::tfopt( "required_location_tour_search" ) != 1 ) ? 'style="display:none"' : '' ?>>
                        <i class="fa-solid fa-location-dot"></i>

						<?php if ( $post_type == "tf_hotel" ) { ?>
                            <input type="text" id="<?php echo esc_attr( $place_input_id ) ?? ''; ?>" <?php echo $hotel_location_field_required == 1 ? 'required=""' : '' ?> class="tf-field"
                                   placeholder="<?php echo esc_attr( $place_placeholder ) ?? esc_html__( 'Location/Destination', 'tourfic' ); ?>"
                                   value="<?php echo ! empty( $place_title ) ? esc_attr( $place_title ) : ''; ?>">
						<?php } elseif ( $post_type == "tf_tours" ) { ?>
                            <input type="text" id="<?php echo esc_attr( $place_input_id ) ?? ''; ?>" <?php echo $tour_location_field_required == 1 ? 'required=""' : '' ?> class="tf-field"
                                   placeholder="<?php echo esc_attr( $place_placeholder ) ?? esc_html__( 'Location/Destination', 'tourfic' ); ?>"
                                   value="<?php echo ! empty( $place_title ) ? esc_attr( $place_title ) : ''; ?>">
						<?php } else { ?>
                            <input type="text" id="<?php echo esc_attr( $place_input_id ) ?? ''; ?>" required class="tf-field"
                                   placeholder="<?php echo esc_attr( $place_placeholder ) ?? esc_html__( 'Location/Destination', 'tourfic' ); ?>"
                                   value="<?php echo ! empty( $place_title ) ? esc_attr( $place_title ) : ''; ?>">
						<?php } ?>

                        <input type="hidden" name="place" id="tf-place" value="<?php echo esc_attr( $place_value ) ?? ''; ?> "/>
                    </div>
                    <div class="tf-field-group tf-mt-16 tf_acrselection">
                        <div class="tf-field tf-flex">
                            <div class="acr-label tf-flex">
                                <i class="fa-regular fa-user"></i>
								<?php echo $post_type == "tf_hotel" ? esc_html( $adults_name . 's' ) : esc_html__( 'Adults', 'tourfic' ); ?>
                            </div>
                            <div class="acr-select">
                                <div class="acr-dec">-</div>
                                <input type="number" name="adults" id="adults" min="1" value="<?php echo ! empty( $adult ) ? esc_attr( $adult ) : 1; ?>">
                                <div class="acr-inc">+</div>
                            </div>
                        </div>
                    </div>

	                <?php if ( ( $post_type == 'tf_hotel' && empty( $disable_hotel_child_search ) ) ||
	                           ($post_type == 'tf_tours' && empty( $disable_child_search )) ||
	                           ( $post_type == 'tf_apartment' && empty( $disable_apartment_child_search ) )
	                ) { ?>
                    <div class="tf-field-group tf-mt-16 tf_acrselection">
                        <div class="tf-field tf-flex">
                            <div class="acr-label tf-flex">
                                <i class="fa-solid fa-child"></i>
								<?php esc_html_e( 'Children', 'tourfic' ); ?>
                            </div>
                            <div class="acr-select">
                                <div class="acr-dec">-</div>
                                <input type="number" name="childrens" id="children" min="0" value="<?php echo ! empty( $children ) ? esc_attr( $children ) : 0; ?>">
                                <div class="acr-inc">+</div>
                            </div>
                        </div>
                    </div>
	                <?php } ?>

					<?php if ( $post_type == 'tf_hotel' ) { ?>
                        <div class="tf-field-group tf-mt-16 tf_acrselection">
                            <div class="tf-field tf-flex">
                                <div class="acr-label tf-flex">
                                    <i class="fa fa-building"></i>
									<?php esc_html_e( 'Rooms', 'tourfic' ); ?>
                                </div>
                                <div class="acr-select">
                                    <div class="acr-dec">-</div>
                                    <input type="number" name="room" id="room" min="1" value="<?php echo ! empty( $room ) ? esc_attr( $room ) : 1; ?>">
                                    <div class="acr-inc">+</div>
                                </div>
                            </div>
                        </div>
					<?php } ?>

                    <div class="tf-field-group tf-mt-8">
                        <i class="fa-solid fa-calendar-days"></i>
                        <input type="text" class="tf-field time" name="check-in-out-date" id="check-in-out-date" onkeypress="return false;"
                               placeholder="<?php esc_html_e( 'Select Date', 'tourfic' ); ?>" required value="<?php echo esc_attr( $date ) ?>">
                    </div>

                    <div class="tf-booking-bttns tf-mt-24">
						<?php
						$ptype = ! empty( $search_request['type'] ) ? $search_request['type'] : get_post_type();
						?>
                        <input type="hidden" name="type" value="<?php echo esc_attr( $ptype ); ?>" class="tf-post-type"/>
                        <button class="tf_btn tf_btn_full tf-submit"
                                type="submit"><?php esc_html_e( 'Check Availability', 'tourfic' ); ?></button>
                    </div>
                </form>
            </div>
            <script>
                (function ($) {
                    $(document).ready(function () {

                        const regexMap = {
                            'Y/m/d': /(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/,
                            'd/m/Y': /(\d{2}\/\d{2}\/\d{4}).*(\d{2}\/\d{2}\/\d{4})/,
                            'm/d/Y': /(\d{2}\/\d{2}\/\d{4}).*(\d{2}\/\d{2}\/\d{4})/,
                            'Y-m-d': /(\d{4}-\d{2}-\d{2}).*(\d{4}-\d{2}-\d{2})/,
                            'd-m-Y': /(\d{2}-\d{2}-\d{4}).*(\d{2}-\d{2}-\d{4})/,
                            'm-d-Y': /(\d{2}-\d{2}-\d{4}).*(\d{2}-\d{2}-\d{4})/,
                            'Y.m.d': /(\d{4}\.\d{2}\.\d{2}).*(\d{4}\.\d{2}\.\d{2})/,
                            'd.m.Y': /(\d{2}\.\d{2}\.\d{4}).*(\d{2}\.\d{2}\.\d{4})/,
                            'm.d.Y': /(\d{2}\.\d{2}\.\d{4}).*(\d{2}\.\d{2}\.\d{4})/
                        };
                        const dateRegex = regexMap['<?php echo esc_attr($date_format_for_users); ?>'];

                        $(".tf-hotel-side-booking #check-in-out-date").flatpickr({
                            enableTime: false,
                            <?php self::tf_flatpickr_arrows(); ?>
                            minDate: "today",
                            altInput: true,
                            altFormat: '<?php echo esc_html( $date_format_for_users ); ?>',
                            mode: "range",
                            dateFormat: "Y/m/d",
                            onReady: function (selectedDates, dateStr, instance) {
                                instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
									return `${date1} - ${date2}`;
								});
                                instance.altInput.value = instance.altInput.value.replace( dateRegex, function (match, d1, d2) {
                                    return `${d1} - ${d2}`;
                                })
                            },
                            onChange: function (selectedDates, dateStr, instance) {
                                instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
									return `${date1} - ${date2}`;
								});
                                instance.altInput.value = instance.altInput.value.replace( dateRegex, function (match, d1, d2) {
                                    return `${d1} - ${d2}`;
                                })
                            },
							defaultDate: <?php echo wp_json_encode( tourfic_split_date_range( $date ) ); ?>,
                        });

                    });
                })(jQuery);
            </script>

			<?php if ( is_active_sidebar( 'tf_search_result' ) ) { ?>
                <div id="tf__booking_sidebar">
					<?php dynamic_sidebar( 'tf_search_result' ); ?>
                </div>
			<?php } ?>

		<?php } elseif ( ( $post_type == "tf_tours" && $tf_tour_arc_selected_template == "design-2" ) ||
                         ( $post_type == "tf_hotel" && $tf_hotel_arc_selected_template == "design-2" ) ||
                         ( $post_type == "tf_apartment" && $tf_apartment_arc_selected_template == "design-1" ) ) { ?>
            <div class="tf-booking-form-fields <?php echo $post_type == 'tf_tours' ? esc_attr( 'tf-tour-archive-block' ) : ''; ?>">
                <div class="tf-booking-form-location" <?php echo ( $post_type == 'tf_hotel' && self::tfopt( "hide_hotel_location_search" ) == 1 && self::tfopt( "required_location_hotel_search" ) != 1 ) || ( $post_type == 'tf_tours' && self::tfopt( "hide_tour_location_search" ) == 1 && self::tfopt( "required_location_tour_search" ) != 1 ) ? 'style="display:none"' : '' ?>>
                    <span class="tf-booking-form-title"><?php esc_html_e( "Location", "tourfic" ); ?></span>
                    <label for="tf-search-location" class="tf-booking-location-wrap">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="16" viewBox="0 0 17 16" fill="none">
                            <path d="M8.5 13.9317L11.7998 10.6318C13.6223 8.80943 13.6223 5.85464 11.7998 4.0322C9.9774 2.20975 7.02261 2.20975 5.20017 4.0322C3.37772 5.85464 3.37772 8.80943 5.20017 10.6318L8.5 13.9317ZM8.5 15.8173L4.25736 11.5747C1.91421 9.2315 1.91421 5.43254 4.25736 3.08939C6.60051 0.746245 10.3995 0.746245 12.7427 3.08939C15.0858 5.43254 15.0858 9.2315 12.7427 11.5747L8.5 15.8173ZM8.5 8.66536C9.2364 8.66536 9.83333 8.06843 9.83333 7.33203C9.83333 6.59565 9.2364 5.9987 8.5 5.9987C7.7636 5.9987 7.16667 6.59565 7.16667 7.33203C7.16667 8.06843 7.7636 8.66536 8.5 8.66536ZM8.5 9.9987C7.02724 9.9987 5.83333 8.80476 5.83333 7.33203C5.83333 5.85927 7.02724 4.66536 8.5 4.66536C9.97273 4.66536 11.1667 5.85927 11.1667 7.33203C11.1667 8.80476 9.97273 9.9987 8.5 9.9987Z"
                                  fill="#595349"/>
                        </svg>

						<?php if ( $post_type == "tf_hotel" ) { ?>
                            <input type="text" id="<?php echo esc_attr( $place_input_id ) ?? ''; ?>" <?php echo $hotel_location_field_required == 1 ? 'required=""' : '' ?> class="tf-field"
                                   placeholder="<?php echo esc_attr( $place_placeholder ) ?? esc_html__( 'Location/Destination', 'tourfic' ); ?>"
                                   value="<?php echo ! empty( $place_title ) ? esc_attr( $place_title ) : ''; ?>">
						<?php } elseif ( $post_type == "tf_tours" ) { ?>
                            <input type="text" id="<?php echo esc_attr( $place_input_id ) ?? ''; ?>" <?php echo $tour_location_field_required == 1 ? 'required=""' : '' ?> class="tf-field"
                                   placeholder="<?php echo esc_attr( $place_placeholder ) ?? esc_html__( 'Location/Destination', 'tourfic' ); ?>"
                                   value="<?php echo ! empty( $place_title ) ? esc_attr( $place_title ) : ''; ?>">
						<?php } else { ?>
                            <input type="text" id="<?php echo esc_attr( $place_input_id ) ?? ''; ?>" required class="tf-field"
                                   placeholder="<?php echo esc_attr( $place_placeholder ) ?? esc_html__( 'Location/Destination', 'tourfic' ); ?>"
                                   value="<?php echo ! empty( $place_title ) ? esc_attr( $place_title ) : ''; ?>">
						<?php } ?>

                        <input type="hidden" name="place" id="tf-place" value="<?php echo esc_attr( $place_value ) ?? ''; ?>"/>
                    </label>
                </div>
				<?php if ( $post_type == 'tf_hotel' || $post_type == "tf_apartment" ) { ?>
                    <div class="tf-booking-form-checkin">
                        <span class="tf-booking-form-title"><?php esc_html_e( "Check in", "tourfic" ); ?></span>
                        <div class="tf-booking-date-wrap">
                            <span class="tf-booking-date"><?php echo esc_html( $search_check_in_day ); ?></span>
                            <span class="tf-booking-month">
                                <span><?php echo esc_html( $search_check_in_mon ); ?></span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="17" viewBox="0 0 16 17" fill="none">
                                <path d="M8 11.1641L4 7.16406H12L8 11.1641Z" fill="#595349"/>
                                </svg>
                            </span>
                        </div>
                        <div class="tf_booking-dates">
                            <div class="tf_label-row"></div>
                        </div>
                        <input type="text" name="check-in-out-date" id="check-in-out-date" onkeypress="return false;" placeholder="<?php esc_html_e( 'Select Date', 'tourfic' ); ?>" value="<?php echo esc_attr( $date ) ?>"
                               required>
                    </div>
                    <div class="tf-booking-form-checkout">
                        <span class="tf-booking-form-title"><?php esc_html_e( "Check out", "tourfic" ); ?></span>
                        <div class="tf-booking-date-wrap">
                            <span class="tf-booking-date"><?php echo esc_html( $search_check_out_day ); ?></span>
                            <span class="tf-booking-month">
                                <span><?php echo esc_html( $search_check_out_mon ); ?></span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="17" viewBox="0 0 16 17" fill="none">
                                <path d="M8 11.1641L4 7.16406H12L8 11.1641Z" fill="#595349"/>
                                </svg>
                            </span>
                        </div>
                    </div>
				<?php } ?>

				<?php if ( $post_type == 'tf_tours' ) { ?>
                    <div class="tf-booking-form-checkin">
                        <span class="tf-booking-form-title"><?php esc_html_e( "Date", "tourfic" ); ?></span>
                        <div class="tf-tour-searching-date-block">
                            <div class="tf-booking-date-wrap tf-tour-start-date">
                                <span class="tf-booking-date"><?php echo esc_html( $search_check_in_day ); ?></span>
                                <span class="tf-booking-month">
								<span><?php echo esc_html( $search_check_in_mon ); ?></span>
							</span>
                            </div>
                            <div class="tf-duration">
                                <span>-</span>
                            </div>
                            <div class="tf-booking-date-wrap tf-tour-end-date">
                                <span class="tf-booking-date"><?php echo esc_html( $search_check_out_day ); ?></span>
                                <span class="tf-booking-month">
								<span><?php echo esc_html( $search_check_out_mon ); ?></span>
								<svg xmlns="http://www.w3.org/2000/svg" width="16" height="17" viewBox="0 0 16 17" fill="none">
								<path d="M8 11.1641L4 7.16406H12L8 11.1641Z" fill="#595349"/>
								</svg>
							</span>
                            </div>
                            <input type="text" name="check-in-out-date" id="check-in-out-date" onkeypress="return false;"
                                   placeholder="<?php esc_html_e( 'Select Date', 'tourfic' ); ?>" value="<?php echo esc_attr( $date ); ?>" required>
                        </div>
                    </div>
				<?php } ?>

                <div class="tf-booking-form-guest-and-room">
					<?php if ( $post_type == 'tf_hotel' ) { ?>
                        <div class="tf-booking-form-guest-and-room-inner">
                            <span class="tf-booking-form-title"><?php echo $post_type == "tf_hotel" ? esc_html( apply_filters("tourfic_hotel_guest_name_change", "Guest") . "s & rooms" ) : esc_html_e( "Guests & rooms", "tourfic" ); ?></span>
                            <div class="tf-booking-guest-and-room-wrap tf-archive-guest-info">
                                <span class="tf-guest"><?php echo esc_html( $adult + $children ) ?> </span> <?php echo esc_html( apply_filters("tourfic_hotel_guest_name_change", "guest")); ?> <span
                                        class="tf-room"><?php echo esc_html( $room ); ?></span> <?php esc_html_e( "Rooms", "tourfic" ); ?>
                            </div>
                            <div class="tf-arrow-icons">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="17" viewBox="0 0 16 17" fill="none">
                                    <path d="M8 11.1641L4 7.16406H12L8 11.1641Z" fill="#595349"/>
                                </svg>
                            </div>
                        </div>
					<?php }
					if ( $post_type == 'tf_tours' || $post_type == 'tf_apartment' ) { ?>
                        <div class="tf-booking-form-guest-and-room-inner">
                            <span class="tf-booking-form-title"><?php echo $post_type == "tf_hotel" ? esc_html( $adults_name . 's' ) : esc_html__( "Guests", "tourfic" ); ?></span>
                            <div class="tf-booking-guest-and-room-wrap">
						<span class="tf-guest tf-booking-date">
							0<?php echo esc_html( $adult + $children ) ?>
						</span>
                                <span class="tf-booking-month">
							<span><?php echo $post_type == "tf_hotels" ? esc_html( $adults_name . 's' ) : esc_html__( "Guest", "tourfic" ); ?></span>
							<svg xmlns="http://www.w3.org/2000/svg" width="16" height="17" viewBox="0 0 16 17" fill="none">
							<path d="M8 11.1641L4 7.16406H12L8 11.1641Z" fill="#595349"/>
							</svg>
						</span>
                            </div>
                        </div>
					<?php } ?>

                    <div class="tf_acrselection-wrap">
                        <div class="tf_acrselection-inner">
                            <div class="tf_acrselection">
                                <div class="acr-label"><?php echo $post_type == "tf_hotel" ?  esc_html( $adults_name . 's' ) : esc_html__( 'Adults', 'tourfic' ); ?></div>
                                <div class="acr-select">
                                    <div class="acr-dec">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                            <g clip-path="url(#clip0_3229_13094)">
                                                <rect x="4.16602" y="9.16675" width="11.6667" height="1.66667" fill="#595349"></rect>
                                            </g>
                                            <defs>
                                                <clipPath id="clip0_3229_13094">
                                                    <rect width="20" height="20" fill="white"></rect>
                                                </clipPath>
                                            </defs>
                                        </svg>
                                    </div>
                                    <input type="tel" name="adults" id="adults" min="1" value="<?php echo ! empty( $adult ) ? esc_attr( $adult ) : 1; ?>" readonly>
                                    <div class="acr-inc">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                            <g clip-path="url(#clip0_3229_13100)">
                                                <path d="M9.16602 9.16675V4.16675H10.8327V9.16675H15.8327V10.8334H10.8327V15.8334H9.16602V10.8334H4.16602V9.16675H9.16602Z" fill="#595349"></path>
                                            </g>
                                            <defs>
                                                <clipPath id="clip0_3229_13100">
                                                    <rect width="20" height="20" fill="white"></rect>
                                                </clipPath>
                                            </defs>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                            <?php if ( ( $post_type == 'tf_hotel' && empty( $disable_hotel_child_search ) ) ||
                            ($post_type == 'tf_tours' && empty( $disable_child_search )) ||
                            ( $post_type == 'tf_apartment' && empty( $disable_apartment_child_search ) )
                            ) { ?>
                            <div class="tf_acrselection">
                                <div class="acr-label"><?php esc_html_e( "Children", "tourfic" ); ?></div>
                                <div class="acr-select">
                                    <div class="acr-dec">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                            <g clip-path="url(#clip0_3229_13094)">
                                                <rect x="4.16602" y="9.16675" width="11.6667" height="1.66667" fill="#595349"></rect>
                                            </g>
                                            <defs>
                                                <clipPath id="clip0_3229_13094">
                                                    <rect width="20" height="20" fill="white"></rect>
                                                </clipPath>
                                            </defs>
                                        </svg>
                                    </div>
                                    <input type="tel" name="childrens" id="children" min="0" value="<?php echo ! empty( $children ) ? esc_attr( $children ) : 0; ?>" readonly>
                                    <div class="acr-inc">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                            <g clip-path="url(#clip0_3229_13100)">
                                                <path d="M9.16602 9.16675V4.16675H10.8327V9.16675H15.8327V10.8334H10.8327V15.8334H9.16602V10.8334H4.16602V9.16675H9.16602Z" fill="#595349"></path>
                                            </g>
                                            <defs>
                                                <clipPath id="clip0_3229_13100">
                                                    <rect width="20" height="20" fill="white"></rect>
                                                </clipPath>
                                            </defs>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                            <?php } ?>
							<?php if ( $post_type == 'tf_hotel' ) { ?>
                                <div class="tf_acrselection">
                                    <div class="acr-label"><?php esc_html_e( "Rooms", "tourfic" ); ?></div>
                                    <div class="acr-select">
                                        <div class="acr-dec">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                <g clip-path="url(#clip0_3229_13094)">
                                                    <rect x="4.16602" y="9.16675" width="11.6667" height="1.66667" fill="#595349"></rect>
                                                </g>
                                                <defs>
                                                    <clipPath id="clip0_3229_13094">
                                                        <rect width="20" height="20" fill="white"></rect>
                                                    </clipPath>
                                                </defs>
                                            </svg>
                                        </div>
                                        <input type="tel" name="room" id="room" min="1" value="<?php echo ! empty( $room ) ? esc_attr( $room ) : 1; ?>" readonly>
                                        <div class="acr-inc">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                <g clip-path="url(#clip0_3229_13100)">
                                                    <path d="M9.16602 9.16675V4.16675H10.8327V9.16675H15.8327V10.8334H10.8327V15.8334H9.16602V10.8334H4.16602V9.16675H9.16602Z" fill="#595349"></path>
                                                </g>
                                                <defs>
                                                    <clipPath id="clip0_3229_13100">
                                                        <rect width="20" height="20" fill="white"></rect>
                                                    </clipPath>
                                                </defs>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
							<?php } ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tf-booking-form-submit">
				<?php
				$ptype = ! empty( $search_request['type'] ) ? $search_request['type'] : get_post_type();
				?>
                <input type="hidden" name="type" value="<?php echo esc_attr( $ptype ); ?>" class="tf-post-type"/>
                <button class="tf_btn tf_btn_large tf_btn_sharp tf-submit"><?php esc_html_e( 'Check Availability', 'tourfic' ); ?></button>
            </div>
			<?php if ( $post_type == 'tf_tours' ) { ?>
                <script>
                    (function ($) {
                        $(document).ready(function () {
                            // flatpickr locale first day of Week
							<?php self::tf_flatpickr_locale( "root" ); ?>

                            $(".tf-archive-template__two .tf-booking-date-wrap").on("click", function () {
                                $("#check-in-out-date").trigger("click");
                            });
                            $("#check-in-out-date").flatpickr({
                                enableTime: false,
                                mode: "range",
                                dateFormat: "Y/m/d",
                                minDate: "today",

                                // flatpickr locale
								<?php self::tf_flatpickr_locale(); ?>

                                onReady: function (selectedDates, dateStr, instance) {
                                    instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
                                        return `${date1} - ${date2}`;
                                    });
                                    dateSetToFields(selectedDates, instance);
                                },
                                onChange: function (selectedDates, dateStr, instance) {
                                    instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
                                        return `${date1} - ${date2}`;
                                    });
                                    dateSetToFields(selectedDates, instance);
                                },
								defaultDate: <?php echo wp_json_encode( tourfic_split_date_range( $date ) ); ?>,
                            });

                            function dateSetToFields(selectedDates, instance) {
                                if (selectedDates.length >= 1) {
                                    const monthNames = [
                                        "Jan", "Feb", "Mar", "Apr", "May", "Jun",
                                        "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"
                                    ];
                                    if (selectedDates[0]) {
                                        const startDate = selectedDates[0];
                                        $(".tf-archive-template__two .tf-booking-form-checkin .tf-tour-start-date span.tf-booking-date").html(startDate.getDate());
                                        $(".tf-archive-template__two .tf-booking-form-checkin .tf-tour-start-date span.tf-booking-month span").html(monthNames[startDate.getMonth()]);
                                    }
                                    const endDate = selectedDates.length === 2 ? selectedDates[1] : selectedDates[0];
                                    if (endDate) {
                                        $(".tf-archive-template__two .tf-booking-form-checkin .tf-tour-end-date span.tf-booking-date").html(endDate.getDate());
                                        $(".tf-archive-template__two .tf-booking-form-checkin .tf-tour-end-date span.tf-booking-month span").html(monthNames[endDate.getMonth()]);
                                    }
                                }
                            }

                        });
                    })(jQuery);
                </script>
			<?php } ?>

			<?php if ( $post_type == 'tf_hotel' || $post_type == 'tf_apartment' ) { ?>

                <script>
                    (function ($) {
                        $(document).ready(function () {

                            const regexMap = {
                                'Y/m/d': /(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/,
                                'd/m/Y': /(\d{2}\/\d{2}\/\d{4}).*(\d{2}\/\d{2}\/\d{4})/,
                                'm/d/Y': /(\d{2}\/\d{2}\/\d{4}).*(\d{2}\/\d{2}\/\d{4})/,
                                'Y-m-d': /(\d{4}-\d{2}-\d{2}).*(\d{4}-\d{2}-\d{2})/,
                                'd-m-Y': /(\d{2}-\d{2}-\d{4}).*(\d{2}-\d{2}-\d{4})/,
                                'm-d-Y': /(\d{2}-\d{2}-\d{4}).*(\d{2}-\d{2}-\d{4})/,
                                'Y.m.d': /(\d{4}\.\d{2}\.\d{2}).*(\d{4}\.\d{2}\.\d{2})/,
                                'd.m.Y': /(\d{2}\.\d{2}\.\d{4}).*(\d{2}\.\d{2}\.\d{4})/,
                                'm.d.Y': /(\d{2}\.\d{2}\.\d{4}).*(\d{2}\.\d{2}\.\d{4})/
                            };
                            const dateRegex = regexMap['<?php echo esc_attr($date_format_for_users); ?>'];

                            // flatpickr locale
							<?php self::tf_flatpickr_locale( "root" ); ?>

                            $(".tf-archive-template__two .tf-booking-date-wrap").on("click", function () {
                                $("#check-in-out-date").trigger("click");
                            });
                            $("#check-in-out-date").flatpickr({
                                enableTime: false,
                                mode: "range",
                                dateFormat: "Y/m/d",
                                minDate: "today",

                                // flatpickr locale
								<?php self::tf_flatpickr_locale(); ?>


                                onReady: function (selectedDates, dateStr, instance) {
                                    instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
                                        return `${date1} - ${date2}`;
                                    });
                                    dateSetToFields(selectedDates, instance);
                                },
                                onChange: function (selectedDates, dateStr, instance) {
                                    instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
                                        return `${date1} - ${date2}`;
                                    });
                                    dateSetToFields(selectedDates, instance);
                                },
								defaultDate: <?php echo wp_json_encode( tourfic_split_date_range( $date ) ); ?>,
                            });

                            function dateSetToFields(selectedDates, instance) {
                                if (selectedDates.length >= 1) {
                                    const monthNames = [
                                        "Jan", "Feb", "Mar", "Apr", "May", "Jun",
                                        "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"
                                    ];
                                    if (selectedDates[0]) {
                                        const startDate = selectedDates[0];
                                        $(".tf-archive-template__two .tf-booking-form-checkin span.tf-booking-date").html(startDate.getDate());
                                        $(".tf-archive-template__two .tf-booking-form-checkin span.tf-booking-month span").html(monthNames[startDate.getMonth()]);
                                    }
                                    const endDate = selectedDates.length === 2 ? selectedDates[1] : selectedDates[0];
                                    if (endDate) {
                                        $(".tf-archive-template__two .tf-booking-form-checkout span.tf-booking-date").html(endDate.getDate());
                                        $(".tf-archive-template__two .tf-booking-form-checkout span.tf-booking-month span").html(monthNames[endDate.getMonth()]);
                                    }
                                }
                            }

                        });
                    })(jQuery);
                </script>
			<?php } ?>
		<?php } elseif ( ( $post_type == "tf_tours" && $tf_tour_arc_selected_template == "design-3") ||
		                 ( $post_type == "tf_hotel" && $tf_hotel_arc_selected_template == "design-3") ||
		                 ( $post_type == "tf_apartment" && $tf_apartment_arc_selected_template == "design-2") ) { ?>
            <div class="tf-search-fields <?php echo $post_type == 'tf_tours' ? esc_attr( 'tf-tour-archive-block' ) : ''; ?>">
                <div class="tf-search-field">
                    <div class="tf-search-field-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 21 21" fill="none">
                            <g clip-path="url(#clip0_1327_100053)">
                                <path d="M15.8033 14.97L10.5 20.2733L5.1967 14.97C2.26777 12.041 2.26777 7.29232 5.1967 4.36339C8.12563 1.43445 12.8743 1.43445 15.8033 4.36339C18.7323 7.29232 18.7323 12.041 15.8033 14.97ZM10.5 13C12.3409 13 13.8333 11.5076 13.8333 9.66669C13.8333 7.82574 12.3409 6.33335 10.5 6.33335C8.65905 6.33335 7.16667 7.82574 7.16667 9.66669C7.16667 11.5076 8.65905 13 10.5 13ZM10.5 11.3334C9.5795 11.3334 8.83333 10.5872 8.83333 9.66669C8.83333 8.74621 9.5795 8.00002 10.5 8.00002C11.4205 8.00002 12.1667 8.74621 12.1667 9.66669C12.1667 10.5872 11.4205 11.3334 10.5 11.3334Z"
                                      fill="#6E655E"/>
                            </g>
                            <defs>
                                <clipPath id="clip0_1327_100053">
                                    <rect width="20" height="20" fill="white" transform="translate(0.5 0.5)"/>
                                </clipPath>
                            </defs>
                        </svg>
                    </div>
                    <label for="<?php echo esc_attr( $place_input_id ) ?? ''; ?>" class="tf-search-field-content">
                        <span class="tf-search-field-label"><?php echo $post_type == 'tf_hotel' || $post_type == 'tf_apartment' ? esc_html__( 'Location', 'tourfic' ) : esc_html__( 'Destination', 'tourfic' ); ?></span>

                        <input type="text" id="<?php echo esc_attr( $place_input_id ) ?? ''; ?>" <?php echo $hotel_location_field_required == 1 ? 'required=""' : '' ?> class="tf-search-input" placeholder="<?php echo $post_type == 'tf_hotel' || $post_type == 'tf_apartment' ? esc_html__( 'Enter Location', 'tourfic' ) : esc_html__( 'Where are you going?', 'tourfic' ); ?>" value="<?php echo ! empty( $place_title ) ? esc_attr( $place_title ) : ''; ?>">
                        <input type="hidden" name="place" id="tf-place" value="<?php echo esc_attr( $place_value ) ?? ''; ?>"/>
                    </label>
                </div>
                <div class="tf-search-field-divider"></div>
				<?php if ( $post_type == 'tf_hotel' || $post_type == 'tf_apartment' ) { ?>
                    <div class="tf-search-field-checkinout">
                        <div class="tf-search-field tf-search-field-checkin">
                            <div class="tf-search-field-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 21 21" fill="none">
                                    <path d="M14.668 2.99992H18.0013C18.4616 2.99992 18.8346 3.37302 18.8346 3.83325V17.1666C18.8346 17.6268 18.4616 17.9999 18.0013 17.9999H3.0013C2.54107 17.9999 2.16797 17.6268 2.16797 17.1666V3.83325C2.16797 3.37302 2.54107 2.99992 3.0013 2.99992H6.33464V1.33325H8.0013V2.99992H13.0013V1.33325H14.668V2.99992ZM3.83464 7.99992V16.3333H17.168V7.99992H3.83464ZM5.5013 9.66658H7.16797V11.3333H5.5013V9.66658ZM5.5013 12.9999H7.16797V14.6666H5.5013V12.9999ZM8.83464 9.66658H15.5013V11.3333H8.83464V9.66658ZM8.83464 12.9999H13.0013V14.6666H8.83464V12.9999Z"
                                          fill="#6E655E"/>
                                </svg>
                            </div>
                            <div class="tf-search-field-content">
                                <span class="tf-search-field-label"><?php esc_html_e( "Check in", "tourfic" ); ?></span>
                                <input type="text" class="tf-search-input" name="tf-check-in" id="tf-check-in" onkeypress="return false;" placeholder="<?php esc_attr_e( 'Select Date', 'tourfic' ); ?>" value="<?php echo esc_attr( $search_check_in_display ); ?>" readonly>
                                <input type="text" class="tf-search-input" name="check-in-out-date" id="check-in-out-date" onkeypress="return false;" placeholder="<?php esc_attr_e( 'Select Date', 'tourfic' ); ?>" value="<?php echo esc_attr( $date ) ?>">
                            </div>
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 17 17" fill="none">
                            <path d="M11.2824 7.83327L7.70637 4.25726L8.64917 3.31445L13.8346 8.49993L8.64917 13.6853L7.70637 12.7425L11.2824 9.1666H3.16797V7.83327H11.2824Z" fill="#6E655E"/>
                        </svg>
                        <div class="tf-search-field tf-search-field-checkout">
                            <div class="tf-search-field-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 21 21" fill="none">
                                    <path d="M14.668 2.99992H18.0013C18.4616 2.99992 18.8346 3.37302 18.8346 3.83325V17.1666C18.8346 17.6268 18.4616 17.9999 18.0013 17.9999H3.0013C2.54107 17.9999 2.16797 17.6268 2.16797 17.1666V3.83325C2.16797 3.37302 2.54107 2.99992 3.0013 2.99992H6.33464V1.33325H8.0013V2.99992H13.0013V1.33325H14.668V2.99992ZM3.83464 7.99992V16.3333H17.168V7.99992H3.83464ZM5.5013 9.66658H7.16797V11.3333H5.5013V9.66658ZM5.5013 12.9999H7.16797V14.6666H5.5013V12.9999ZM8.83464 9.66658H15.5013V11.3333H8.83464V9.66658ZM8.83464 12.9999H13.0013V14.6666H8.83464V12.9999Z"
                                          fill="#6E655E"/>
                                </svg>
                            </div>
                            <div class="tf-search-field-content">
                                <span class="tf-search-field-label"><?php esc_html_e( "Check out", "tourfic" ); ?></span>
                                <input type="text" class="tf-search-input" name="tf-check-out" id="tf-check-out" onkeypress="return false;" placeholder="<?php esc_attr_e( 'Select Date', 'tourfic' ); ?>" value="<?php echo esc_attr( $search_check_out_display ); ?>">
                            </div>
                        </div>
                    </div>
				<?php } ?>

				<?php if ( $post_type == 'tf_tours' ) { ?>
                    <div class="tf-search-field-checkinout">
                        <div class="tf-search-field">
                            <div class="tf-search-field-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 21 21" fill="none">
                                    <path d="M14.668 2.99992H18.0013C18.4616 2.99992 18.8346 3.37302 18.8346 3.83325V17.1666C18.8346 17.6268 18.4616 17.9999 18.0013 17.9999H3.0013C2.54107 17.9999 2.16797 17.6268 2.16797 17.1666V3.83325C2.16797 3.37302 2.54107 2.99992 3.0013 2.99992H6.33464V1.33325H8.0013V2.99992H13.0013V1.33325H14.668V2.99992ZM3.83464 7.99992V16.3333H17.168V7.99992H3.83464ZM5.5013 9.66658H7.16797V11.3333H5.5013V9.66658ZM5.5013 12.9999H7.16797V14.6666H5.5013V12.9999ZM8.83464 9.66658H15.5013V11.3333H8.83464V9.66658ZM8.83464 12.9999H13.0013V14.6666H8.83464V12.9999Z"
                                          fill="#6E655E"/>
                                </svg>
                            </div>
                            <label class="tf-search-field-content" for="check-in-out-date">
                                <span class="tf-search-field-label"><?php esc_html_e( "Select Date", "tourfic" ); ?></span>
                                <input type="text" class="tf-search-input" name="check-in-out-date" id="check-in-out-date" onkeypress="return false;" placeholder="<?php esc_attr_e( 'Select Date', 'tourfic' ); ?>" value="<?php echo esc_attr( $date ); ?>">
                            </label>
                        </div>
                    </div>
				<?php } ?>
                <div class="tf-search-field-divider"></div>
                <div class="tf-search-guest-and-room">
					<?php if ( $post_type == 'tf_hotel' ) { ?>
                        <div class="tf-search-field">
                            <div class="tf-search-field-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 21 21" fill="none">
                                    <path d="M10.5013 8.83341C12.3422 8.83341 13.8346 7.34103 13.8346 5.50008C13.8346 3.65913 12.3422 2.16675 10.5013 2.16675C8.66035 2.16675 7.16797 3.65913 7.16797 5.50008C7.16797 7.34103 8.66035 8.83341 10.5013 8.83341ZM5.08464 11.3334C6.23523 11.3334 7.16797 10.4007 7.16797 9.25008C7.16797 8.09949 6.23523 7.16675 5.08464 7.16675C3.93404 7.16675 3.0013 8.09949 3.0013 9.25008C3.0013 10.4007 3.93404 11.3334 5.08464 11.3334ZM18.0013 9.25008C18.0013 10.4007 17.0686 11.3334 15.918 11.3334C14.7674 11.3334 13.8346 10.4007 13.8346 9.25008C13.8346 8.09949 14.7674 7.16675 15.918 7.16675C17.0686 7.16675 18.0013 8.09949 18.0013 9.25008ZM10.5013 9.66675C12.8025 9.66675 14.668 11.5322 14.668 13.8334V18.8334H6.33464V13.8334C6.33464 11.5322 8.20012 9.66675 10.5013 9.66675ZM4.66797 13.8333C4.66797 13.2559 4.75186 12.6981 4.90812 12.1714L4.76684 12.1837C3.30549 12.3421 2.16797 13.5799 2.16797 15.0833V18.8333H4.66797V13.8333ZM18.8346 18.8333V15.0833C18.8346 13.5316 17.6229 12.2628 16.0945 12.1714C16.2507 12.6981 16.3346 13.2559 16.3346 13.8333V18.8333H18.8346Z"
                                          fill="#6E655E"/>
                                </svg>
                            </div>
                            <div class="tf-search-field-content">
                                <span class="tf-search-field-label"><?php echo $post_type == "tf_hotel" ? esc_html( $adults_name . "s & rooms" ) : esc_html__( "Guests & rooms", "tourfic" ); ?></span>
                                <div class="tf-archive-guest-info">
                                    <span class="tf-guest"><?php echo esc_html( (int) $adult + (int) $children ) ?> </span> <?php echo $post_type == "tf_hotel" ? esc_html( apply_filters("tourfic_hotel_guest_name_change", "guest") . 's' ) : esc_html__( "guest", "tourfic" ); ?>
                                    <span class="tf-room"><?php echo esc_html( $room ); ?></span> <?php esc_html_e( "Rooms", "tourfic" ); ?>
                                </div>
                            </div>
                        </div>
					<?php } else { ?>
                        <div class="tf-search-field">
                            <div class="tf-search-field-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 21 21" fill="none">
                                    <path d="M10.5013 8.83341C12.3422 8.83341 13.8346 7.34103 13.8346 5.50008C13.8346 3.65913 12.3422 2.16675 10.5013 2.16675C8.66035 2.16675 7.16797 3.65913 7.16797 5.50008C7.16797 7.34103 8.66035 8.83341 10.5013 8.83341ZM5.08464 11.3334C6.23523 11.3334 7.16797 10.4007 7.16797 9.25008C7.16797 8.09949 6.23523 7.16675 5.08464 7.16675C3.93404 7.16675 3.0013 8.09949 3.0013 9.25008C3.0013 10.4007 3.93404 11.3334 5.08464 11.3334ZM18.0013 9.25008C18.0013 10.4007 17.0686 11.3334 15.918 11.3334C14.7674 11.3334 13.8346 10.4007 13.8346 9.25008C13.8346 8.09949 14.7674 7.16675 15.918 7.16675C17.0686 7.16675 18.0013 8.09949 18.0013 9.25008ZM10.5013 9.66675C12.8025 9.66675 14.668 11.5322 14.668 13.8334V18.8334H6.33464V13.8334C6.33464 11.5322 8.20012 9.66675 10.5013 9.66675ZM4.66797 13.8333C4.66797 13.2559 4.75186 12.6981 4.90812 12.1714L4.76684 12.1837C3.30549 12.3421 2.16797 13.5799 2.16797 15.0833V18.8333H4.66797V13.8333ZM18.8346 18.8333V15.0833C18.8346 13.5316 17.6229 12.2628 16.0945 12.1714C16.2507 12.6981 16.3346 13.2559 16.3346 13.8333V18.8333H18.8346Z"
                                          fill="#6E655E"/>
                                </svg>
                            </div>

                            <div class="tf-search-field-content">
                                <span class="tf-search-field-label"><?php esc_html_e( "Persons", "tourfic" ); ?></span>
                                <div class="tf-archive-guest-info">
                                    <span class="tf-adult"><?php echo esc_html( $adult ) ?></span> <?php esc_html_e( "adult", "tourfic" ); ?>
	                                <?php if ( ($post_type == 'tf_tours' && empty( $disable_child_search )) ||
	                                           ( $post_type == 'tf_apartment' && empty( $disable_apartment_child_search ) )
	                                ) { ?>
                                        , <span class="tf-children"><?php echo esc_html( $children ) ?></span> <?php esc_html_e( "children", "tourfic" ); ?>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
					<?php } ?>

                    <div class="tf_acrselection-wrap">
                        <div class="tf_acrselection-inner">
                            <div class="tf_acrselection">
                                <div class="acr-label"><?php echo $post_type == "tf_hotel" ?  esc_html( $adults_name . 's') : esc_html__( 'Adults', 'tourfic' ); ?></div>
                                <div class="acr-select">
                                    <div class="acr-dec">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                            <g clip-path="url(#clip0_3229_13094)">
                                                <rect x="4.16602" y="9.16675" width="11.6667" height="1.66667" fill="#595349"></rect>
                                            </g>
                                            <defs>
                                                <clipPath id="clip0_3229_13094">
                                                    <rect width="20" height="20" fill="white"></rect>
                                                </clipPath>
                                            </defs>
                                        </svg>
                                    </div>
                                    <input type="tel" name="adults" id="adults" min="1" value="<?php echo ! empty( $adult ) ? esc_attr( $adult ) : 1; ?>" readonly>
                                    <div class="acr-inc">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                            <g clip-path="url(#clip0_3229_13100)">
                                                <path d="M9.16602 9.16675V4.16675H10.8327V9.16675H15.8327V10.8334H10.8327V15.8334H9.16602V10.8334H4.16602V9.16675H9.16602Z" fill="#595349"/>
                                            </g>
                                            <defs>
                                                <clipPath id="clip0_3229_13100">
                                                    <rect width="20" height="20" fill="white"/>
                                                </clipPath>
                                            </defs>
                                        </svg>
                                    </div>
                                </div>
                            </div>
	                        <?php if ( ( $post_type == 'tf_hotel' && empty( $disable_hotel_child_search ) ) ||
	                                   ($post_type == 'tf_tours' && empty( $disable_child_search )) ||
	                                   ( $post_type == 'tf_apartment' && empty( $disable_apartment_child_search ) )
	                        ) { ?>
                            <div class="tf_acrselection">
                                <div class="acr-label"><?php esc_html_e( "Children", "tourfic" ); ?></div>
                                <div class="acr-select">
                                    <div class="acr-dec">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                            <g clip-path="url(#clip0_3229_13094)">
                                                <rect x="4.16602" y="9.16675" width="11.6667" height="1.66667" fill="#595349"></rect>
                                            </g>
                                            <defs>
                                                <clipPath id="clip0_3229_13094">
                                                    <rect width="20" height="20" fill="white"></rect>
                                                </clipPath>
                                            </defs>
                                        </svg>
                                    </div>
                                    <input type="tel" name="childrens" id="children" min="0" value="<?php echo ! empty( $children ) ? esc_attr( $children ) : 0; ?>" readonly>
                                    <div class="acr-inc">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                            <g clip-path="url(#clip0_3229_13100)">
                                                <path d="M9.16602 9.16675V4.16675H10.8327V9.16675H15.8327V10.8334H10.8327V15.8334H9.16602V10.8334H4.16602V9.16675H9.16602Z" fill="#595349"/>
                                            </g>
                                            <defs>
                                                <clipPath id="clip0_3229_13100">
                                                    <rect width="20" height="20" fill="white"/>
                                                </clipPath>
                                            </defs>
                                        </svg>
                                    </div>
                                </div>
                            </div>
	                        <?php } ?>
	                        <?php if ( $post_type == 'tf_hotel' ) { ?>
                                <div class="tf_acrselection">
                                    <div class="acr-label"><?php esc_html_e( "Rooms", "tourfic" ); ?></div>
                                    <div class="acr-select">
                                        <div class="acr-dec">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                <g clip-path="url(#clip0_3229_13094)">
                                                    <rect x="4.16602" y="9.16675" width="11.6667" height="1.66667" fill="#595349"></rect>
                                                </g>
                                                <defs>
                                                    <clipPath id="clip0_3229_13094">
                                                        <rect width="20" height="20" fill="white"></rect>
                                                    </clipPath>
                                                </defs>
                                            </svg>
                                        </div>
                                        <input type="tel" name="room" id="room" min="1" value="<?php echo ! empty( $room ) ? esc_attr( $room ) : 1; ?>" readonly>
                                        <div class="acr-inc">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                <g clip-path="url(#clip0_3229_13100)">
                                                    <path d="M9.16602 9.16675V4.16675H10.8327V9.16675H15.8327V10.8334H10.8327V15.8334H9.16602V10.8334H4.16602V9.16675H9.16602Z" fill="#595349"/>
                                                </g>
                                                <defs>
                                                    <clipPath id="clip0_3229_13100">
                                                        <rect width="20" height="20" fill="white"/>
                                                    </clipPath>
                                                </defs>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
							<?php } ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tf-booking-form-submit">
	            <?php $ptype = ! empty( $search_request['type'] ) ? $search_request['type'] : get_post_type(); ?>
                <input type="hidden" name="type" value="<?php echo esc_attr($ptype); ?>" class="tf-post-type"/>
                <button class="tf_btn tf-submit"><?php esc_html_e( 'Search Now', 'tourfic' ); ?></button>
            </div>

			<?php if ( $post_type == 'tf_hotel' || $post_type == 'tf_tours' || $post_type == 'tf_apartment' ) : ?>
                <script>
                    (function ($) {
                        $(document).ready(function () {
                            // flatpickr locale first day of Week
							<?php self::tf_flatpickr_locale( "root" ); ?>

                            $(".tf-archive-template__three #tf-check-out").on('click', function () {
                                $(".tf-search-input.form-control").click();
                            });

                            $("#check-in-out-date").flatpickr({
                                enableTime: false,
                                mode: "range",
                                dateFormat: "Y/m/d",
                                minDate: "today",
                                altInput: true,
                                altFormat: '<?php echo esc_html( $date_format_for_users ); ?>',
                                showMonths: $(window).width() >= 1240 ? 2 : 1,

                                // flatpickr locale
								<?php self::tf_flatpickr_locale(); ?>

                                onReady: function (selectedDates, dateStr, instance) {
                                    instance.element.value = dateStr.replace(/[a-z]+/g, '-');
                                    instance.altInput.value = instance.altInput.value.replace(/[a-z]+/g, '-');
                                    dateSetToFields(selectedDates, instance);
                                },
                                onChange: function (selectedDates, dateStr, instance) {
                                    instance.element.value = dateStr.replace(/[a-z]+/g, '-');
                                    instance.altInput.value = instance.altInput.value.replace(/[a-z]+/g, '-');
                                    dateSetToFields(selectedDates, instance);
                                },
								defaultDate: <?php echo wp_json_encode( tourfic_split_date_range( $date ) ); ?>,
                            });

                            function dateSetToFields(selectedDates, instance) {
                                const format = '<?php echo esc_html( $date_format_for_users ); ?>';
                                if (selectedDates.length >= 1) {
                                    if (selectedDates[0]) {
                                        let checkInDate = instance.formatDate(selectedDates[0], format);
                                        $(".tf-archive-template__three #tf-check-in").val(checkInDate);
                                    }

                                    const endDate = selectedDates.length === 2 ? selectedDates[1] : selectedDates[0];
                                    if (endDate) {
                                        let checkOutDate = instance.formatDate(endDate, format);
                                        $(".tf-archive-template__three #tf-check-out").val(checkOutDate);
                                    }
                                }
                            }

                        });
                    })(jQuery);
                </script>
			<?php endif; ?>
		<?php } else { ?>
            <!-- Start Booking widget -->
            <form class="tf_booking-widget widget tf-hotel-side-booking" method="get" autocomplete="off"
                  action="<?php echo esc_url( self::tf_booking_search_action() ); ?>" id="tf-widget-booking-search">
				<?php wp_nonce_field( 'tourfic_public_search', 'tourfic_search_nonce', false ); ?>
                <div class="tf_form-row">
                    <label class="tf_label-row">
                        <div class="tf_form-inner" <?php echo ( $post_type == 'tf_hotel' && self::tfopt( "hide_hotel_location_search" ) == 1 && self::tfopt( "required_location_hotel_search" ) != 1 ) || ( $post_type == 'tf_tours' && self::tfopt( "hide_tour_location_search" ) == 1 && self::tfopt( "required_location_tour_search" ) != 1 ) ? 'style="display:none"' : '' ?>>
                            <i class="fas fa-map-marker-alt"></i>

							<?php if ( $post_type == "tf_hotel" ) { ?>
                                <input type="text" id="<?php echo isset( $place_input_id ) ? esc_attr( $place_input_id ) : ''; ?>" <?php echo $hotel_location_field_required == 1 ? 'required=""' : '' ?> class=""
                                       placeholder="<?php echo isset( $place_placeholder ) ? esc_attr( $place_placeholder ) : esc_html__( 'Location/Destination', 'tourfic' ); ?>"
                                       value="<?php echo ! empty( $place_title ) ? esc_attr( $place_title ) : ''; ?>">
							<?php } elseif ( $post_type == "tf_tours" ) { ?>
                                <input type="text" id="<?php echo isset( $place_input_id ) ? esc_attr( $place_input_id ) : ''; ?>" <?php echo $tour_location_field_required == 1 ? 'required=""' : '' ?> class=""
                                       placeholder="<?php echo isset( $place_placeholder ) ? esc_attr( $place_placeholder ) : esc_html__( 'Location/Destination', 'tourfic' ); ?>"
                                       value="<?php echo ! empty( $place_title ) ? esc_attr( $place_title ) : ''; ?>">
							<?php } else { ?>
                                <input type="text" id="<?php echo isset( $place_input_id ) ? esc_attr( $place_input_id ) : ''; ?>" required class=""
                                       placeholder="<?php echo isset( $place_placeholder ) ? esc_attr( $place_placeholder ) : esc_html__( 'Location/Destination', 'tourfic' ); ?>"
                                       value="<?php echo ! empty( $place_title ) ? esc_attr( $place_title ) : ''; ?>">
							<?php } ?>
                            <input type="hidden" name="place" id="tf-place" value="<?php echo isset( $place_value ) ? esc_attr( $place_value ) : ''; ?>"/>
                        </div>
                    </label>
                </div>

                <div class="tf_form-row">
                    <label class="tf_label-row">
                        <div class="tf_form-inner">
                            <i class="fas fa-user-friends"></i>
                            <select name="adults" id="adults" class="">
                                <option <?php echo 1 == $adult ? 'selected' : null ?> value="1">1 <?php echo $post_type == "tf_hotel" ? esc_html( $adults_name ) : esc_html__( 'Adult', 'tourfic' ); ?></option>
								<?php foreach ( range( 2, 8 ) as $value ) {
									$selected = $value == $adult ? 'selected' : null;
									echo '<option ' . esc_attr( $selected ) . ' value="' . esc_attr( $value ) . '">' . esc_html( $value ) . ' ' . esc_html( $adults_name . 's') . '</option>';
								} ?>
                            </select>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                    </label>
                </div>
				<?php if ( $post_type == 'tf_tours' && empty( $disable_child_search ) ) : ?>
                    <div class="tf_form-row">
                        <label class="tf_label-row">
                            <div class="tf_form-inner">
                                <i class="fas fa-child"></i>
                                <select name="children" id="children" class="">
                                    <option value="0">0 <?php esc_html_e( 'Children', 'tourfic' ); ?></option>
                                    <option <?php echo 1 == $children ? 'selected' : null ?> value="1">1 <?php esc_html_e( 'Children', 'tourfic' ); ?></option>
									<?php foreach ( range( 2, 8 ) as $value ) {
										$selected = $value == $children ? 'selected' : null;
										echo '<option ' . esc_attr( $selected ) . ' value="' . esc_attr( $value ) . '">' . esc_html( $value ) . ' ' . esc_html__( "Children", "tourfic" ) . '</option>';
									} ?>

                                </select>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </label>
                    </div>
				<?php endif; ?>
				<?php if ( ( $post_type == 'tf_hotel' && empty( $disable_hotel_child_search ) ) ||
				           ( $post_type == 'tf_apartment' && empty( $disable_apartment_child_search ) )
				) { ?>
                    <div class="tf_form-row">
                        <label class="tf_label-row">
                            <div class="tf_form-inner">
                                <i class="fas fa-child"></i>
                                <select name="children" id="children" class="">
                                    <option value="0">0 <?php esc_html_e( 'Children', 'tourfic' ); ?></option>
                                    <option <?php echo 1 == $children ? 'selected' : null ?> value="1">1 <?php esc_html_e( 'Children', 'tourfic' ); ?></option>
									<?php foreach ( range( 2, 8 ) as $value ) {
										$selected = $value == $children ? 'selected' : null;
										echo '<option ' . esc_attr( $selected ) . ' value="' . esc_attr( $value ) . '">' . esc_html( $value ) . ' ' . esc_html__( "Children", "tourfic" ) . '</option>';
									} ?>

                                </select>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </label>
                    </div>
				<?php } ?>
				<?php if ( ( $post_type == 'tf_tours' && empty( $disable_infant_search ) ) ||
				           ( $post_type == 'tf_apartment' && empty( $disable_apartment_infant_search ) )
				): ?>
                    <div class="tf_form-row">
                        <label class="tf_label-row">
                            <div class="tf_form-inner">
                                <i class="fas fa-child"></i>
                                <select name="infant" id="infant" class="">
                                    <option value="0">0 <?php esc_html_e( 'Infant', 'tourfic' ); ?></option>
                                    <option <?php echo 1 == $infant ? 'selected' : null ?> value="1">1 <?php esc_html_e( 'Infant', 'tourfic' ); ?></option>
									<?php foreach ( range( 2, 8 ) as $value ) {
										$selected = $value == $infant ? 'selected' : null;
										echo '<option ' . esc_attr( $selected ) . ' value="' . esc_attr( $value ) . '">' . esc_html( $value ) . ' ' . esc_html__( "Infant", "tourfic" ) . '</option>';
									} ?>

                                </select>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </label>
                    </div>
				<?php endif; ?>
				<?php if ( $post_type == 'tf_hotel' ) { ?>
                    <div class="tf_form-row">
                        <label class="tf_label-row">
                            <div class="tf_form-inner">
                                <i class="fas fa-couch"></i>
                                <select name="room" id="room" class="">
                                    <option <?php echo 1 == $room ? 'selected' : null ?> value="1">1 <?php esc_html_e( 'Room', 'tourfic' ); ?></option>
									<?php foreach ( range( 2, 8 ) as $value ) {
										$selected = $value == $room ? 'selected' : null;
										echo '<option ' . esc_attr( $selected ) . ' value="' . esc_attr( $value ) . '">' . esc_html( $value ) . ' ' . esc_html__( "Rooms", "tourfic" ) . '</option>';
									} ?>
                                </select>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </label>
                    </div>
				<?php } ?>
                <div class="tf_booking-dates">
                    <div class="tf_form-row">
                        <label class="tf_label-row">
                            <div class="tf_form-inner">
                                <i class="far fa-calendar-alt"></i>
                                <input type="text" name="check-in-out-date" id="check-in-out-date" onkeypress="return false;"
                                       placeholder="<?php esc_html_e( 'Select Date', 'tourfic' ); ?>" required value="<?php echo esc_attr( $date ) ?>">
                            </div>
                        </label>
                    </div>
                </div>

                <div class="tf_form-row">
					<?php
					if ( ! empty( $startprice ) && ! empty( $endprice ) ) { ?>
                        <input type="hidden" id="startprice" value="<?php echo esc_attr( $startprice ); ?>">
                        <input type="hidden" id="endprice" value="<?php echo esc_attr( $endprice ); ?>">
					<?php } ?>
					<?php
					if ( ! empty( $search_request['tf-author'] ) ) { ?>
                        <input type="hidden" id="tf_author" value="<?php echo esc_html( $search_request['tf-author'] ); ?>">
					<?php } ?>
					<?php
					$ptype = ! empty( $search_request['type'] ) ? $search_request['type'] : get_post_type();
					?>
                    <input type="hidden" name="type" value="<?php echo esc_attr( $ptype ); ?>" class="tf-post-type"/>
                    <button class="tf_btn tf_btn_full tf-submit"
                            type="submit"><?php esc_html_e( 'Check Availability', 'tourfic' ); ?></button>
                </div>

            </form>
            <script>
                (function ($) {
                    $(document).ready(function () {

                        // flatpickr locale first day of Week
						<?php self::tf_flatpickr_locale( "root" ); ?>

                        const regexMap = {
                            'Y/m/d': /(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/,
                            'd/m/Y': /(\d{2}\/\d{2}\/\d{4}).*(\d{2}\/\d{2}\/\d{4})/,
                            'm/d/Y': /(\d{2}\/\d{2}\/\d{4}).*(\d{2}\/\d{2}\/\d{4})/,
                            'Y-m-d': /(\d{4}-\d{2}-\d{2}).*(\d{4}-\d{2}-\d{2})/,
                            'd-m-Y': /(\d{2}-\d{2}-\d{4}).*(\d{2}-\d{2}-\d{4})/,
                            'm-d-Y': /(\d{2}-\d{2}-\d{4}).*(\d{2}-\d{2}-\d{4})/,
                            'Y.m.d': /(\d{4}\.\d{2}\.\d{2}).*(\d{4}\.\d{2}\.\d{2})/,
                            'd.m.Y': /(\d{2}\.\d{2}\.\d{4}).*(\d{2}\.\d{2}\.\d{4})/,
                            'm.d.Y': /(\d{2}\.\d{2}\.\d{4}).*(\d{2}\.\d{2}\.\d{4})/
                        };
                        const dateRegex = regexMap['<?php echo esc_attr($date_format_for_users); ?>'];

                        $(".tf-hotel-side-booking #check-in-out-date").flatpickr({
                            enableTime: false,
                            minDate: "today",
                            altInput: true,
                            altFormat: '<?php echo esc_html( $date_format_for_users ); ?>',
                            mode: "range",
                            dateFormat: "Y/m/d",

                            // flatpickr locale
							<?php self::tf_flatpickr_locale(); ?>

                            onReady: function (selectedDates, dateStr, instance) {
                                instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
                                    return `${date1} - ${date2}`;
                                });
                                instance.altInput.value = instance.altInput.value.replace( dateRegex, function (match, d1, d2) {
                                    return `${d1} - ${d2}`;
                                });
                            },
                            onChange: function (selectedDates, dateStr, instance) {
                                instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
                                    return `${date1} - ${date2}`;
                                });
                                instance.altInput.value = instance.altInput.value.replace( dateRegex, function (match, d1, d2) {
                                    return `${d1} - ${d2}`;
                                });
                            },
							defaultDate: <?php echo wp_json_encode( tourfic_split_date_range( $date ) ); ?>,
                        });

                    });
                })(jQuery);
            </script>

			<?php if ( is_active_sidebar( 'tf_search_result' ) ) { ?>
                <div id="tf__booking_sidebar">
					<?php dynamic_sidebar( 'tf_search_result' ); ?>
                </div>
			<?php } ?>

		<?php } ?>

		<?php
	}

	/**
	 * Render icon HTML based on builder and icon settings
	 * Global method for all icon rendering across builders
	 *
	 * @param array  $settings      Settings array (usually widget settings)
	 * @param string $icon_key      Settings key for the icon (e.g., 'location_icon', 'adult_icon')
	 * @param string $fallback_icon Fallback icon HTML if no settings found
	 * @param string $builder       Builder identifier (e.g., 'elementor', 'bricks')
	 * @return string Icon HTML
	 */
	static function tf_render_builder_icon_html( $settings = array(), $icon_key = '', $fallback_icon = '<i class="fa-solid fa-location-dot"></i>', $builder = 'elementor' ) {
		$icon_html = $fallback_icon;

		if ( empty( $settings ) || empty( $icon_key ) ) {
			return $icon_html;
		}

		if ( 'elementor' === $builder && class_exists( '\Elementor\Icons_Manager' ) ) {
			$icon_migrated = isset( $settings['__fa4_migrated'][ $icon_key ] );
			$icon_is_new   = empty( $settings[ $icon_key . '_comp' ] );

			if ( $icon_is_new || $icon_migrated ) {
				ob_start();
				\Elementor\Icons_Manager::render_icon( $settings[ $icon_key ], [ 'aria-hidden' => 'true' ] );
				$icon_html = ob_get_clean();
			} elseif ( ! empty( $settings[ $icon_key . '_comp' ] ) ) {
				$icon_html = '<i class="' . esc_attr( $settings[ $icon_key . '_comp' ] ) . '"></i>';
			}
		} elseif ( 'bricks' === $builder ) {
			if ( ! empty( $settings[ $icon_key ]['library'] ) && ! empty( $settings[ $icon_key ]['icon'] ) ) {
				$icon_html = '<i class="' . esc_attr( $settings[ $icon_key ]['icon'] ) . '" aria-hidden="true"></i>';
			} elseif ( ! empty( $settings[ $icon_key ]['class'] ) ) {
				$icon_html = '<i class="' . esc_attr( $settings[ $icon_key ]['class'] ) . '" aria-hidden="true"></i>';
			} elseif ( ! empty( $settings[ $icon_key ] ) && is_string( $settings[ $icon_key ] ) ) {
				$icon_html = '<i class="' . esc_attr( $settings[ $icon_key ] ) . '" aria-hidden="true"></i>';
			}
		}

		return $icon_html;
	}

	/**
	 * Archive Sidebar Search Form
	 */
	static function tf_archive_sidebar_search_form( $post_type, $taxonomy = '', $taxonomy_name = '', $taxonomy_slug = '', $settings = array() ) {
		$search_request = tourfic_get_public_search_request();

		// Set builder from settings or default to elementor
		$builder = isset( $settings['builder'] ) ? $settings['builder'] : 'elementor';

		$place = $post_type == 'tf_hotel' ? 'tf-location' : 'tf-destination';
		if ( $post_type == 'tf_apartment' ) {
			$place = 'tf-apartment-location';
		}
		$adults_name = apply_filters( 'tourfic_hotel_adults_title_change', esc_html__( 'Adult', 'tourfic' ) );
		// Extract widget settings for customizable labels and placeholders
		$place_text  = ! empty( $settings['loc_placeholder_text'] ) ? $settings['loc_placeholder_text'] : ( $post_type == 'tf_hotel' ? esc_html__( 'Enter Location', 'tourfic' ) : esc_html__( 'Enter Destination', 'tourfic' ) );
		$loc_label             = ! empty( $settings['loc_label'] ) ? $settings['loc_label'] : esc_html__( 'Location', 'tourfic' );
		$adult_label           = ! empty( $settings['adult_label'] ) ? $settings['adult_label'] : esc_html( $adults_name . 's' );
		$children_label        = ! empty( $settings['children_label'] ) ? $settings['children_label'] : esc_html__( 'Children', 'tourfic' );
		$infant_label          = ! empty( $settings['infant_label'] ) ? $settings['infant_label'] : esc_html__( 'Infant', 'tourfic' );
		$room_label            = ! empty( $settings['room_label'] ) ? $settings['room_label'] : esc_html__( 'Room', 'tourfic' );
		$checkin_label         = ! empty( $settings['checkin_label'] ) ? $settings['checkin_label'] : esc_html__( 'Check in', 'tourfic' );
		$checkout_label        = ! empty( $settings['checkout_label'] ) ? $settings['checkout_label'] : esc_html__( 'Check out', 'tourfic' );
		$date_label            = ! empty( $settings['date_label'] ) ? $settings['date_label'] : esc_html__( 'Select Date', 'tourfic' );
		$date_placeholder      = !empty($settings['date_placeholder_text']) ? esc_attr($settings['date_placeholder_text']) : esc_html__( 'Select Date', 'tourfic' );
		$selector_label        = ! empty( $settings['selector_label'] ) ? $settings['selector_label'] : esc_html__( 'Guests & rooms', 'tourfic' );
		$pickup_location_placeholder = ! empty( $settings['pickup_location_placeholder'] ) ? $settings['pickup_location_placeholder'] : esc_html__( 'Pick Up Location', 'tourfic' );
		$dropoff_location_placeholder = ! empty( $settings['dropoff_location_placeholder'] ) ? $settings['dropoff_location_placeholder'] : esc_html__( 'Drop Off Location', 'tourfic' );
		$pickup_date_placeholder     = ! empty( $settings['pickup_date_placeholder'] ) ? $settings['pickup_date_placeholder'] : esc_html__( 'Pick Up Date', 'tourfic' );
		$dropoff_date_placeholder    = ! empty( $settings['dropoff_date_placeholder'] ) ? $settings['dropoff_date_placeholder'] : esc_html__( 'Drop Off Date', 'tourfic' );
		$pickup_label                = ! empty( $settings['pickup_loc_label'] ) ? $settings['pickup_loc_label'] : esc_html__( 'Pick-up', 'tourfic' );
		$dropoff_label               = ! empty( $settings['dropoff_loc_label'] ) ? $settings['dropoff_loc_label'] : esc_html__( 'Drop-off', 'tourfic' );
		$pickup_date_label           = ! empty( $settings['pickup_date_label'] ) ? $settings['pickup_date_label'] : esc_html__( 'Pick-up date', 'tourfic' );
		$pickup_time_label           = ! empty( $settings['pickup_time_label'] ) ? $settings['pickup_time_label'] : esc_html__( 'Time', 'tourfic' );
		$dropoff_time_label          = ! empty( $settings['dropoff_time_label'] ) ? $settings['dropoff_time_label'] : esc_html__( 'Time', 'tourfic' );
		$dropoff_date_label          = ! empty( $settings['dropoff_date_label'] ) ? $settings['dropoff_date_label'] : esc_html__( 'Drop-off date', 'tourfic' );
		$date_format_for_users = ! empty( self::tfopt( "tf-date-format-for-users" ) ) ? self::tfopt( "tf-date-format-for-users" ) : "Y/m/d";

		// Get design from settings or fallback to global template options
		$design_hotel     = ! empty( $settings['design_hotel'] ) ? $settings['design_hotel'] : ( ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['hotel-archive'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['hotel-archive'] : 'design-1' );
		$design_tours     = ! empty( $settings['design_tours'] ) ? $settings['design_tours'] : ( ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['tour-archive'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['tour-archive'] : 'design-1' );
		$design_apartment = ! empty( $settings['design_apartment'] ) ? $settings['design_apartment'] : ( ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['apartment-archive'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['apartment-archive'] : 'default' );
		$design_car       = ! empty( $settings['design_carrental'] ) ? $settings['design_carrental'] : ( ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['car-archive'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['car-archive'] : 'design-1' );
		$design_room      = ! empty( $settings['design_room'] ) ? $settings['design_room'] : ( ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['room-archive'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['room-archive'] : 'design-1' );

		$hotel_location_field_required      = ! empty( self::tfopt( "required_location_hotel_search" ) ) ? self::tfopt( "required_location_hotel_search" ) : 0;
		$tour_location_field_required       = ! empty( self::tfopt( "required_location_tour_search" ) ) ? self::tfopt( "required_location_tour_search" ) : 0;

		$hotel_location_field_required = ! empty( self::tfopt( "required_location_hotel_search" ) ) ? self::tfopt( "required_location_hotel_search" ) : 0;
		$tour_location_field_required  = ! empty( self::tfopt( "required_location_tour_search" ) ) ? self::tfopt( "required_location_tour_search" ) : 0;
		$disable_child_search            = ! empty( self::tfopt( 'disable_child_search' ) ) ? self::tfopt( 'disable_child_search' ) : '';
		$disable_infant_search           = ! empty( self::tfopt( 'disable_infant_search' ) ) ? self::tfopt( 'disable_infant_search' ) : '';
		$disable_hotel_child_search      = ! empty( self::tfopt( 'disable_hotel_child_search' ) ) ? self::tfopt( 'disable_hotel_child_search' ) : '';
		$disable_apartment_child_search  = ! empty( self::tfopt( 'disable_apartment_child_search' ) ) ? self::tfopt( 'disable_apartment_child_search' ) : '';
		$disable_apartment_infant_search = ! empty( self::tfopt( 'disable_apartment_infant_search' ) ) ? self::tfopt( 'disable_apartment_infant_search' ) : '';

		$check_in_out = ! empty( $search_request['check-in-out-date'] ) ? $search_request['check-in-out-date'] : '';

		$archive_current_timestamp = current_time( 'timestamp' );
		$archive_default_check_in  = wp_date( 'Y/m/d', $archive_current_timestamp );
		$archive_default_check_out = wp_date( 'Y/m/d', strtotime( '+1 day', $archive_current_timestamp ) );
		$archive_check_in_out      = ! empty( $check_in_out ) ? $check_in_out : $archive_default_check_in . ' - ' . $archive_default_check_out;

		$archive_check_in_out_parts = tourfic_split_date_range( $archive_check_in_out );
		$archive_check_in_date      = ! empty( $archive_check_in_out_parts[0] ) ? $archive_check_in_out_parts[0] : $archive_default_check_in;
		$archive_check_out_date     = ! empty( $archive_check_in_out_parts[1] ) ? $archive_check_in_out_parts[1] : $archive_default_check_out;

		$archive_check_in_timestamp  = strtotime( $archive_check_in_date );
		$archive_check_out_timestamp = strtotime( $archive_check_out_date );

		$archive_check_in_day = false !== $archive_check_in_timestamp ? wp_date( 'd', $archive_check_in_timestamp ) : wp_date( 'd', $archive_current_timestamp );
		$archive_check_in_mon = false !== $archive_check_in_timestamp ? wp_date( 'M', $archive_check_in_timestamp ) : wp_date( 'M', $archive_current_timestamp );

		$archive_check_out_day = false !== $archive_check_out_timestamp ? wp_date( 'd', $archive_check_out_timestamp ) : wp_date( 'd', strtotime( '+1 day', $archive_current_timestamp ) );
		$archive_check_out_mon = false !== $archive_check_out_timestamp ? wp_date( 'M', $archive_check_out_timestamp ) : wp_date( 'M', strtotime( '+1 day', $archive_current_timestamp ) );

		$archive_check_in_display  = false !== $archive_check_in_timestamp ? wp_date( $date_format_for_users, $archive_check_in_timestamp ) : wp_date( $date_format_for_users, $archive_current_timestamp );
		$archive_check_out_display = false !== $archive_check_out_timestamp ? wp_date( $date_format_for_users, $archive_check_out_timestamp ) : wp_date( $date_format_for_users, strtotime( '+1 day', $archive_current_timestamp ) );

        // Pull options from settings or set fallback values
        $disable_car_time_slot = !empty(Helper::tfopt('disable-car-time-slots')) ? boolval(Helper::tfopt('disable-car-time-slots')) : false;
        $time_interval = 30;
        $start_time_str = '00:00';
        $end_time_str   = '23:30';
        $default_time_str = '10:00';
        if($disable_car_time_slot){
            $time_interval = !empty(Helper::tfopt('car_time_interval')) ? intval(Helper::tfopt('car_time_interval')) : 30;
            $start_time_str = !empty(Helper::tfopt('car_start_time')) ? Helper::tfopt('car_start_time') : '00:00';
            $end_time_str   = !empty(Helper::tfopt('car_end_time')) ? Helper::tfopt('car_end_time') : '23:30';
        }

        if ( strtotime($start_time_str) >= strtotime('10:00') ) {
            $default_time_str = $start_time_str;
        }
        // Convert string times to timestamps
        $start_time = strtotime($start_time_str);
        $end_time   = strtotime($end_time_str);
        $default_time = gmdate('g:i A', strtotime($default_time_str));

        // Use selected time from GET or fall back to default
        $selected_pickup_time = ! empty( $search_request['pickup-time'] ) ? $search_request['pickup-time'] : $default_time;
        $selected_dropoff_time = ! empty( $search_request['dropoff-time'] ) ? $search_request['dropoff-time'] : $default_time;

		if ( ( is_post_type_archive( 'tf_hotel' ) && $design_hotel == "design-1" ) ||
             ( is_post_type_archive( 'tf_tours' ) && $design_tours == "design-1" ) ||
             ( $post_type == 'tf_hotel' && $design_hotel == "design-1" ) ||
             ( $post_type == 'tf_tours' && $design_tours == "design-1" ) ) {
			?>
            <div class="tf-archive-booking-form__style-1 tf-box-wrapper tf-box">
                <form action="<?php echo esc_url( self::tf_booking_search_action() ); ?>" method="get" autocomplete="off" class="tf_archive_search_result tf-hotel-side-booking">
					<?php wp_nonce_field( 'tourfic_public_search', 'tourfic_search_nonce', false ); ?>
                    <div class="tf-field-group tf-destination-box" <?php echo ( $post_type == 'tf_hotel' && self::tfopt( "hide_hotel_location_search" ) == 1 && self::tfopt( "required_location_hotel_search" ) != 1 ) || ( $post_type == 'tf_tours' && self::tfopt( "hide_tour_location_search" ) == 1 && self::tfopt( "required_location_tour_search" ) != 1 ) ? 'style="display:none"' : '' ?>>
                        <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_location_icon', '<i class="fa-solid fa-location-dot"></i>', $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>

						<?php if ( is_post_type_archive( "tf_hotel" ) ) { ?>
                            <input type="text" <?php echo $hotel_location_field_required == 1 ? 'required=""' : '' ?> id="<?php echo esc_attr( $place ); ?>" class="tf-field"
                                   placeholder="<?php echo esc_attr( $place_text ); ?>" value="<?php echo ! empty( $taxonomy_name ) ? esc_attr( $taxonomy_name ) : ''; ?>">
						<?php } elseif ( is_post_type_archive( "tf_tours" ) ) { ?>
                            <input type="text" <?php echo $tour_location_field_required == 1 ? 'required=""' : '' ?> id="<?php echo esc_attr( $place ); ?>" class="tf-field"
                                   placeholder="<?php echo esc_attr( $place_text ); ?>" value="<?php echo ! empty( $taxonomy_name ) ? esc_attr( $taxonomy_name ) : ''; ?>">
						<?php } else { ?>
                            <input type="text" required="" id="<?php echo esc_attr( $place ); ?>" class="tf-field" placeholder="<?php echo esc_attr( $place_text ); ?>"
                                   value="<?php echo ! empty( $taxonomy_name ) ? esc_attr( $taxonomy_name ) : ''; ?>">
						<?php } ?>
                        <input type="hidden" id="tf-place" name="place" value="<?php echo ! empty( $taxonomy_slug ) ? esc_attr( $taxonomy_slug ) : ''; ?>"/>

                    </div>
                    <div class="tf-field-group tf-mt-16 tf_acrselection">
                        <div class="tf-field tf-flex">
                            <div class="acr-label tf-flex">
                                <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_adult_icon', '<i class="fa-solid fa-person"></i>', $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
								<?php echo esc_html( $adult_label ); ?>
                            </div>
                            <div class="acr-select">
                                <div class="acr-dec">-</div>
                                <input type="number" name="adults" id="adults" min="0" value="0">
                                <div class="acr-inc">+</div>
                            </div>
                        </div>
                    </div>
	                <?php if ( ( $post_type == 'tf_hotel' && empty( $disable_hotel_child_search ) ) ||
	                           ($post_type == 'tf_tours' && empty( $disable_child_search ))
	                ) { ?>
                    <div class="tf-field-group tf-mt-16 tf_acrselection">
                        <div class="tf-field tf-flex">
                            <div class="acr-label tf-flex">
                                <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_children_icon', '<i class="fa-solid fa-child"></i>', $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
								<?php echo esc_html( $children_label ); ?>
                            </div>
                            <div class="acr-select">
                                <div class="acr-dec">-</div>
                                <input type="number" name="childrens" id="children" min="0" value="0">
                                <div class="acr-inc">+</div>
                            </div>
                        </div>
                    </div>
                    <?php } ?>

					<?php if ( $post_type !== 'tf_tours' ) { ?>

                        <div class="tf-field-group tf-mt-16 tf_acrselection">
                            <div class="tf-field tf-flex">
                                <div class="acr-label tf-flex">
                                    <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_room_icon', '<i class="fa-solid fa-door-open"></i>', $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
									<?php echo esc_html( $room_label ); ?>
                                </div>
                                <div class="acr-select">
                                    <div class="acr-dec">-</div>
                                    <input type="number" name="room" id="room" min="0" value="0">
                                    <div class="acr-inc">+</div>
                                </div>
                            </div>
                        </div>
					<?php } ?>

                    <div class="tf-field-group tf-mt-8">
                        <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_date_icon', '<i class="fa-solid fa-calendar-days"></i>', $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                        <input type="text" class="tf-field time" name="check-in-out-date" id="check-in-out-date" onkeypress="return false;"
                               placeholder="<?php echo esc_attr( $date_placeholder ); ?>" required value="<?php echo esc_attr( $archive_check_in_out ); ?>">
                    </div>
                    <div class="tf_booking-dates">
                        <div class="tf_label-row"></div>
                    </div>
                    <div class="tf-booking-bttns tf-mt-24">
                        <input type="hidden" name="type" value="<?php echo esc_attr( $post_type ); ?>" class="tf-post-type"/>
                        <button class="tf_btn tf_btn_full tf-submit"><?php echo !empty($settings['btn_text']) ? esc_html($settings['btn_text']) : esc_html__( 'Check Availability', 'tourfic' ); ?></button>
                    </div>
                </form>
            </div>
            <script>
                (function ($) {
                    $(document).ready(function () {
						<?php self::tf_flatpickr_locale( 'root' ); ?>

                        $(document).on("focus", ".tf-hotel-side-booking #check-in-out-date", function (e) {
                            const regexMap = {
                                'Y/m/d': /(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/,
                                'd/m/Y': /(\d{2}\/\d{2}\/\d{4}).*(\d{2}\/\d{2}\/\d{4})/,
                                'm/d/Y': /(\d{2}\/\d{2}\/\d{4}).*(\d{2}\/\d{2}\/\d{4})/,
                                'Y-m-d': /(\d{4}-\d{2}-\d{2}).*(\d{4}-\d{2}-\d{2})/,
                                'd-m-Y': /(\d{2}-\d{2}-\d{4}).*(\d{2}-\d{2}-\d{4})/,
                                'm-d-Y': /(\d{2}-\d{2}-\d{4}).*(\d{2}-\d{2}-\d{4})/,
                                'Y.m.d': /(\d{4}\.\d{2}\.\d{2}).*(\d{4}\.\d{2}\.\d{2})/,
                                'd.m.Y': /(\d{2}\.\d{2}\.\d{4}).*(\d{2}\.\d{2}\.\d{4})/,
                                'm.d.Y': /(\d{2}\.\d{2}\.\d{4}).*(\d{2}\.\d{2}\.\d{4})/
                            };
                            const dateRegex = regexMap['<?php echo esc_attr($date_format_for_users); ?>'];
                            let calander = flatpickr(this, {
                                enableTime: false,
                                minDate: "today",
                                mode: "range",
                                dateFormat: "Y/m/d",
                                altInput: true,
                                altFormat: '<?php echo esc_html( $date_format_for_users ); ?>',

                                // flatpickr locale
								<?php self::tf_flatpickr_locale(); ?>

                                onChange: function (selectedDates, dateStr, instance) {
                                    instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
                                        return `${date1} - ${date2}`;
                                    });
                                    instance.altInput.value = instance.altInput.value.replace( dateRegex, function (match, d1, d2) {
                                        return `${d1} - ${d2}`;
                                    });
                                },
                                defaultDate: <?php echo wp_json_encode( tourfic_split_date_range( $archive_check_in_out ) ); ?>,
                            });

                            // open flatpickr on focus
                            calander.open();
                        })
                    });
                })(jQuery);
            </script>
			<?php
		} elseif ( ( is_post_type_archive( 'tf_hotel' ) && $design_hotel == "design-2" ) ||
                   ( is_post_type_archive( 'tf_tours' ) && $design_tours == "design-2" ) ||
                   ( is_post_type_archive( 'tf_apartment' ) && $design_apartment == "design-1" ) ||
                   ( $post_type == 'tf_hotel' && $design_hotel == "design-2" ) ||
                   ( $post_type == 'tf_tours' && $design_tours == "design-2" ) ||
                   ( $post_type == 'tf_apartment' && $design_apartment == "design-1" )
        ) { ?>
        <div class="tf-archive-template__two" style="padding: 0;">
            <span class="tf-modify-search-btn">
                <?php esc_html_e("Modify search", "tourfic"); ?>
            </span>
            <div class="tf-archive-booking-form__style-2 tf-archive-search-form tf-booking-form-wrapper">
                <form action="<?php echo esc_url( Helper::tf_booking_search_action() ); ?>" method="get" autocomplete="off" class="tf_archive_search_result tf-hotel-side-booking tf-booking-form">
					<?php wp_nonce_field( 'tourfic_public_search', 'tourfic_search_nonce', false ); ?>
                    <div class="tf-booking-form-fields <?php echo $post_type == 'tf_tours' ? esc_attr( 'tf-tour-archive-block' ) : ''; ?>">
                        <div class="tf-booking-form-location" <?php echo ( $post_type == 'tf_hotel' && self::tfopt( "hide_hotel_location_search" ) == 1 && self::tfopt( "required_location_hotel_search" ) != 1 ) || ( $post_type == 'tf_tours' && self::tfopt( "hide_tour_location_search" ) == 1 && self::tfopt( "required_location_tour_search" ) != 1 ) ? 'style="display:none"' : '' ?>>
                            <span class="tf-booking-form-title"><?php echo esc_html( $loc_label ); ?></span>
                            <label for="tf-search-location" class="tf-booking-location-wrap">
                                <?php $localtion_svg = '<svg xmlns="http://www.w3.org/2000/svg" width="17" height="16" viewBox="0 0 17 16" fill="none">
                                    <path d="M8.5 13.9317L11.7998 10.6318C13.6223 8.80943 13.6223 5.85464 11.7998 4.0322C9.9774 2.20975 7.02261 2.20975 5.20017 4.0322C3.37772 5.85464 3.37772 8.80943 5.20017 10.6318L8.5 13.9317ZM8.5 15.8173L4.25736 11.5747C1.91421 9.2315 1.91421 5.43254 4.25736 3.08939C6.60051 0.746245 10.3995 0.746245 12.7427 3.08939C15.0858 5.43254 15.0858 9.2315 12.7427 11.5747L8.5 15.8173ZM8.5 8.66536C9.2364 8.66536 9.83333 8.06843 9.83333 7.33203C9.83333 6.59565 9.2364 5.9987 8.5 5.9987C7.7636 5.9987 7.16667 6.59565 7.16667 7.33203C7.16667 8.06843 7.7636 8.66536 8.5 8.66536ZM8.5 9.9987C7.02724 9.9987 5.83333 8.80476 5.83333 7.33203C5.83333 5.85927 7.02724 4.66536 8.5 4.66536C9.97273 4.66536 11.1667 5.85927 11.1667 7.33203C11.1667 8.80476 9.97273 9.9987 8.5 9.9987Z"
                                        fill="#595349"/>
                                </svg>'; ?>
                                <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_location_icon', $localtion_svg, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                                <?php if ( is_post_type_archive( "tf_hotel" ) ) { ?>
                                    <input type="text" <?php echo $hotel_location_field_required == 1 ? 'required=""' : '' ?> id="<?php echo esc_attr( $place ); ?>" class="tf-field"
                                        placeholder="<?php echo esc_attr( $place_text ); ?>" value="<?php echo ! empty( $taxonomy_name ) ? esc_attr( $taxonomy_name ) : ''; ?>">
                                <?php } elseif ( is_post_type_archive( "tf_tours" ) ) { ?>
                                    <input type="text" <?php echo $tour_location_field_required == 1 ? 'required=""' : '' ?> id="<?php echo esc_attr( $place ); ?>" class="tf-field"
                                        placeholder="<?php echo esc_attr( $place_text ); ?>" value="<?php echo ! empty( $taxonomy_name ) ? esc_attr( $taxonomy_name ) : ''; ?>">
                                <?php } else { ?>
                                    <input type="text" required="" id="<?php echo esc_attr( $place ); ?>" class="tf-field" placeholder="<?php echo esc_attr( $place_text ); ?>"
                                        value="<?php echo ! empty( $taxonomy_name ) ? esc_attr( $taxonomy_name ) : ''; ?>">
                                <?php } ?>
                                <input type="hidden" id="tf-place" name="place" value="<?php echo ! empty( $taxonomy_slug ) ? esc_attr( $taxonomy_slug ) : ''; ?>"/>
                            </label>
                        </div>

                        <?php if ( $post_type == 'tf_hotel' || $post_type == 'tf_apartment' ) { ?>
                            <div class="tf-booking-form-checkin">
                                <span class="tf-booking-form-title"><?php echo !empty($settings['checkin_label']) ? esc_html($settings['checkin_label']) : esc_html__( "Check in", "tourfic" ); ?></span>
                                <div class="tf-booking-date-wrap">
                                    <span class="tf-booking-date"><?php echo esc_html( $archive_check_in_day ); ?></span>
                                    <span class="tf-booking-month">
                                        <span><?php echo esc_html( $archive_check_in_mon ); ?></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="17" viewBox="0 0 16 17" fill="none">
                                        <path d="M8 11.1641L4 7.16406H12L8 11.1641Z" fill="#595349"/>
                                        </svg>
                                    </span>
                                </div>
                                <input type="text" name="check-in-out-date" id="check-in-out-date" onkeypress="return false;"
                                    placeholder="<?php echo esc_attr( $date_placeholder ); ?>" <?php echo ! empty( $archive_check_in_out ) ? 'value="' . esc_attr( $archive_check_in_out ) . '"' : '' ?> required>
                            </div>
                            <div class="tf-booking-form-checkout">
                                <span class="tf-booking-form-title"><?php echo !empty($settings['checkout_label']) ? esc_html($settings['checkout_label']) : esc_html__( "Check out", "tourfic" ); ?></span>
                                <div class="tf-booking-date-wrap">
                                    <span class="tf-booking-date"><?php echo esc_html( $archive_check_out_day ); ?></span>
                                    <span class="tf-booking-month">
                                        <span><?php echo esc_html( $archive_check_out_mon ); ?></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="17" viewBox="0 0 16 17" fill="none">
                                        <path d="M8 11.1641L4 7.16406H12L8 11.1641Z" fill="#595349"/>
                                        </svg>
                                    </span>
                                </div>

                            </div>
                        <?php } ?>

                        <?php if ( $post_type == 'tf_tours' ) { ?>
                            <div class="tf-booking-form-checkin">
                                <span class="tf-booking-form-title"><?php echo !empty($settings['date_label']) ? esc_html($settings['date_label']) : esc_html__( "Date", "tourfic" ); ?></span>
                                <div class="tf-tour-searching-date-block">
                                    <div class="tf-booking-date-wrap tf-tour-start-date">
                                        <span class="tf-booking-date"><?php echo esc_html( $archive_check_in_day ); ?></span>
                                        <span class="tf-booking-month">
                                        <span><?php echo esc_html( $archive_check_in_mon ); ?></span>
                                    </span>
                                    </div>
                                    <div class="tf-duration">
                                        <span>-</span>
                                    </div>
                                    <div class="tf-booking-date-wrap tf-tour-end-date">
                                        <span class="tf-booking-date"><?php echo esc_html( $archive_check_out_day ); ?></span>
                                        <span class="tf-booking-month">
                                        <span><?php echo esc_html( $archive_check_out_mon ); ?></span>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="17" viewBox="0 0 16 17" fill="none">
                                        <path d="M8 11.1641L4 7.16406H12L8 11.1641Z" fill="#595349"/>
                                        </svg>
                                    </span>
                                    </div>
                                    <input type="text" name="check-in-out-date" id="check-in-out-date" onkeypress="return false;"
                                        placeholder="<?php echo esc_attr( $date_placeholder ); ?>" <?php echo ! empty( $archive_check_in_out ) ? 'value="' . esc_attr( $archive_check_in_out ) . '"' : '' ?> required>
                                </div>
                            </div>
                        <?php } ?>
                        <div class="tf-booking-form-guest-and-room">
                            <?php if ( $post_type == 'tf_hotel' ) { ?>
                                <div class="tf-booking-form-guest-and-room-inner">
                                    <span class="tf-booking-form-title"><?php echo esc_html($selector_label); ?></span>
                                    <div class="tf-booking-guest-and-room-wrap tf-archive-guest-info">
                                        <span class="tf-guest"><?php esc_html_e( "00", "tourfic" ); ?></span> 
                                        <?php 
                                        if ( $post_type == "tf_hotel" ) {
                                            /* translators: %s: Guest label, e.g. "guest" */
                                            echo sprintf( esc_html__( '%ss', 'tourfic' ), esc_html( apply_filters( 'tourfic_hotel_guest_name_change', 'guest' ) ) );
                                        } else {
                                            echo esc_html__( 'guest', 'tourfic' );
                                        }
                                        ?>
                                        <span class="tf-room"><?php esc_html_e( "00", "tourfic" ); ?></span> <?php esc_html_e( "rooms", "tourfic" ); ?>
                                    </div>
                                    <div class="tf-arrow-icons">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="17" viewBox="0 0 16 17" fill="none">
                                            <path d="M8 11.1641L4 7.16406H12L8 11.1641Z" fill="#595349"/>
                                        </svg>
                                    </div>
                                </div>
                            <?php } else { ?>
                                <div class="tf-booking-form-guest-and-room-inner">
                                    <span class="tf-booking-form-title"><?php echo !empty($settings['selector_label']) ? esc_html($settings['selector_label']) : esc_html__('Guests', 'tourfic'); ?></span>
                                    <div class="tf-booking-guest-and-room-wrap">
                                        <span class="tf-guest tf-booking-date">
                                            <?php esc_html_e( "00", "tourfic" ); ?>
                                        </span>
                                        <span class="tf-booking-month">
                                            <span><?php echo $post_type == "tf_hotel" ? esc_html( $adults_name . 's') : esc_html__( "guest", "tourfic" ); ?></span>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="17" viewBox="0 0 16 17" fill="none">
                                            <path d="M8 11.1641L4 7.16406H12L8 11.1641Z" fill="#595349"/>
                                            </svg>
                                        </span>
                                    </div>
                                </div>
                            <?php } ?>

                            <div class="tf_acrselection-wrap">
                                <div class="tf_acrselection-inner">
                                    <div class="tf_acrselection">
                                        <div class="acr-label"><?php echo esc_html( $adult_label ); ?></div>
                                        <div class="acr-select">
                                            <div class="acr-dec">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                    <g clip-path="url(#clip0_3229_13094)">
                                                        <rect x="4.16602" y="9.16675" width="11.6667" height="1.66667" fill="#595349"/>
                                                    </g>
                                                    <defs>
                                                        <clipPath id="clip0_3229_13094">
                                                            <rect width="20" height="20" fill="white"/>
                                                        </clipPath>
                                                    </defs>
                                                </svg>
                                            </div>
                                            <input type="tel" name="adults" id="adults" min="0" value="0" readonly>
                                            <div class="acr-inc">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                    <g clip-path="url(#clip0_3229_13100)">
                                                        <path d="M9.16602 9.16675V4.16675H10.8327V9.16675H15.8327V10.8334H10.8327V15.8334H9.16602V10.8334H4.16602V9.16675H9.16602Z" fill="#595349"/>
                                                    </g>
                                                    <defs>
                                                        <clipPath id="clip0_3229_13100">
                                                            <rect width="20" height="20" fill="white"/>
                                                        </clipPath>
                                                    </defs>
                                                </svg>
                                            </div>
                                        </div>
                                    </div>
                                    <?php if ( ( $post_type == 'tf_hotel' && empty( $disable_hotel_child_search ) ) ||
                                            ($post_type == 'tf_tours' && empty( $disable_child_search )) ||
                                            ( $post_type == 'tf_apartment' && empty( $disable_apartment_child_search ) )
                                    ) { ?>
                                    <div class="tf_acrselection">
                                        <div class="acr-label"><?php echo esc_html( $children_label ); ?></div>
                                        <div class="acr-select">
                                            <div class="acr-dec">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                    <g clip-path="url(#clip0_3229_13094)">
                                                        <rect x="4.16602" y="9.16675" width="11.6667" height="1.66667" fill="#595349"/>
                                                    </g>
                                                    <defs>
                                                        <clipPath id="clip0_3229_13094">
                                                            <rect width="20" height="20" fill="white"/>
                                                        </clipPath>
                                                    </defs>
                                                </svg>
                                            </div>
                                            <input type="tel" name="childrens" id="children" min="0" value="0" readonly>
                                            <div class="acr-inc">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                    <g clip-path="url(#clip0_3229_13100)">
                                                        <path d="M9.16602 9.16675V4.16675H10.8327V9.16675H15.8327V10.8334H10.8327V15.8334H9.16602V10.8334H4.16602V9.16675H9.16602Z" fill="#595349"/>
                                                    </g>
                                                    <defs>
                                                        <clipPath id="clip0_3229_13100">
                                                            <rect width="20" height="20" fill="white"/>
                                                        </clipPath>
                                                    </defs>
                                                </svg>
                                            </div>
                                        </div>
                                    </div>
                                    <?php } ?>
                                    <?php if ( $post_type == 'tf_hotel' ) { ?>
                                        <div class="tf_acrselection">
                                            <div class="acr-label"><?php echo esc_html( $room_label ); ?></div>
                                            <div class="acr-select">
                                                <div class="acr-dec">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                        <g clip-path="url(#clip0_3229_13094)">
                                                            <rect x="4.16602" y="9.16675" width="11.6667" height="1.66667" fill="#595349"/>
                                                        </g>
                                                        <defs>
                                                            <clipPath id="clip0_3229_13094">
                                                                <rect width="20" height="20" fill="white"/>
                                                            </clipPath>
                                                        </defs>
                                                    </svg>
                                                </div>
                                                <input type="tel" name="room" id="room" min="0" value="0" readonly>
                                                <div class="acr-inc">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                        <g clip-path="url(#clip0_3229_13100)">
                                                            <path d="M9.16602 9.16675V4.16675H10.8327V9.16675H15.8327V10.8334H10.8327V15.8334H9.16602V10.8334H4.16602V9.16675H9.16602Z" fill="#595349"/>
                                                        </g>
                                                        <defs>
                                                            <clipPath id="clip0_3229_13100">
                                                                <rect width="20" height="20" fill="white"/>
                                                            </clipPath>
                                                        </defs>
                                                    </svg>
                                                </div>
                                            </div>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tf-booking-form-submit">
                        <input type="hidden" name="type" value="<?php echo esc_attr( $post_type ); ?>" class="tf-post-type"/>
                        <button class="tf_btn tf_btn_large tf_btn_sharp tf-submit"><?php echo !empty($settings['btn_text']) ? esc_html($settings['btn_text']) : esc_html__( 'Check Availability', 'tourfic' ); ?></button>
                    </div>

                    <?php if ( $post_type == 'tf_tours' ) { ?>
                        <script>
                            (function ($) {
                                $(document).ready(function () {
                                    // flatpickr locale first day of Week
                                    <?php self::tf_flatpickr_locale( "root" ); ?>

                                    $(".tf-archive-booking-form__style-2 .tf-booking-date-wrap").on("click", function () {

                                        $("#check-in-out-date").trigger("click");
                                    });
                                    $("#check-in-out-date").flatpickr({
                                        enableTime: false,
                                        mode: "range",
                                        dateFormat: "Y/m/d",
                                        minDate: "today",

                                        // flatpickr locale
                                        <?php self::tf_flatpickr_locale(); ?>

                                        onReady: function (selectedDates, dateStr, instance) {
                                            instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
                                                return `${date1} - ${date2}`;
                                            });
                                            dateSetToFields(selectedDates, instance);
                                        },
                                        onChange: function (selectedDates, dateStr, instance) {
                                            instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
                                                return `${date1} - ${date2}`;
                                            });
                                            dateSetToFields(selectedDates, instance);
                                        },
                                        defaultDate: <?php echo wp_json_encode( tourfic_split_date_range( $archive_check_in_out ) ); ?>,
                                    });

                                    function dateSetToFields(selectedDates, instance) {
                                        if (selectedDates.length >= 1) {
                                            const monthNames = [
                                                "Jan", "Feb", "Mar", "Apr", "May", "Jun",
                                                "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"
                                            ];
                                            if (selectedDates[0]) {
                                                const startDate = selectedDates[0];
                                                $(".tf-archive-booking-form__style-2 .tf-booking-form-checkin .tf-tour-start-date span.tf-booking-date").html(startDate.getDate());
                                                $(".tf-archive-booking-form__style-2 .tf-booking-form-checkin .tf-tour-start-date span.tf-booking-month span").html(monthNames[startDate.getMonth()]);
                                            }
                                            const endDate = selectedDates.length === 2 ? selectedDates[1] : selectedDates[0];
                                            if (endDate) {
                                                $(".tf-archive-booking-form__style-2 .tf-booking-form-checkin .tf-tour-end-date span.tf-booking-date").html(endDate.getDate());
                                                $(".tf-archive-booking-form__style-2 .tf-booking-form-checkin .tf-tour-end-date span.tf-booking-month span").html(monthNames[endDate.getMonth()]);
                                            }
                                        }
                                    }

                                });
                            })(jQuery);
                        </script>
                    <?php } ?>

                    <?php if ( $post_type == 'tf_hotel' || $post_type == 'tf_apartment' ) { ?>
                        <script>
                            (function ($) {
                                $(document).ready(function () {
                                    const regexMap = {
                                        'Y/m/d': /(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/,
                                        'd/m/Y': /(\d{2}\/\d{2}\/\d{4}).*(\d{2}\/\d{2}\/\d{4})/,
                                        'm/d/Y': /(\d{2}\/\d{2}\/\d{4}).*(\d{2}\/\d{2}\/\d{4})/,
                                        'Y-m-d': /(\d{4}-\d{2}-\d{2}).*(\d{4}-\d{2}-\d{2})/,
                                        'd-m-Y': /(\d{2}-\d{2}-\d{4}).*(\d{2}-\d{2}-\d{4})/,
                                        'm-d-Y': /(\d{2}-\d{2}-\d{4}).*(\d{2}-\d{2}-\d{4})/,
                                        'Y.m.d': /(\d{4}\.\d{2}\.\d{2}).*(\d{4}\.\d{2}\.\d{2})/,
                                        'd.m.Y': /(\d{2}\.\d{2}\.\d{4}).*(\d{2}\.\d{2}\.\d{4})/,
                                        'm.d.Y': /(\d{2}\.\d{2}\.\d{4}).*(\d{2}\.\d{2}\.\d{4})/
                                    };
                                    const dateRegex = regexMap['<?php echo esc_attr($date_format_for_users); ?>'];

                                    // flatpickr locale first day of Week
                                    <?php self::tf_flatpickr_locale( "root" ); ?>

                                    $(".tf-archive-booking-form__style-2 .tf-booking-date-wrap").on("click", function () {

                                        $("#check-in-out-date").trigger("click");
                                    });
                                    $("#check-in-out-date").flatpickr({
                                        enableTime: false,
                                        mode: "range",
                                        dateFormat: "Y/m/d",
                                        minDate: "today",

                                        // flatpickr locale
                                        <?php self::tf_flatpickr_locale(); ?>

                                        onReady: function (selectedDates, dateStr, instance) {
                                                instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
                                                return `${date1} - ${date2}`;
                                            });
                                            dateSetToFields(selectedDates, instance);
                                        },
                                        onChange: function (selectedDates, dateStr, instance) {
                                            instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
                                                return `${date1} - ${date2}`;
                                            });
                                            dateSetToFields(selectedDates, instance);
                                        },
                                        defaultDate: <?php echo wp_json_encode( tourfic_split_date_range( $archive_check_in_out ) ); ?>,
                                    });

                                    function dateSetToFields(selectedDates, instance) {
                                        if (selectedDates.length >= 1) {
                                            const monthNames = [
                                                "Jan", "Feb", "Mar", "Apr", "May", "Jun",
                                                "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"
                                            ];
                                            if (selectedDates[0]) {
                                                const startDate = selectedDates[0];
                                                $(".tf-archive-booking-form__style-2 .tf-booking-form-checkin span.tf-booking-date").html(startDate.getDate());
                                                $(".tf-archive-booking-form__style-2 .tf-booking-form-checkin span.tf-booking-month span").html(monthNames[startDate.getMonth()]);
                                            }
                                            const endDate = selectedDates.length === 2 ? selectedDates[1] : selectedDates[0];
                                            if (endDate) {
                                                $(".tf-archive-booking-form__style-2 .tf-booking-form-checkout span.tf-booking-date").html(endDate.getDate());
                                                $(".tf-archive-booking-form__style-2 .tf-booking-form-checkout span.tf-booking-month span").html(monthNames[endDate.getMonth()]);
                                            }
                                        }
                                    }

                                });
                            })(jQuery);
                        </script>
                    <?php } ?>
                </form>
            </div>
        </div>
		<?php
		} elseif ( $post_type == 'tf_carrental' && $design_car == "design-1" ) {
            $pickup_location_icon_html = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <g clip-path="url(#clip0_257_3711)">
                                            <path d="M7.36246 11.6666H4.16663C3.99707 11.6759 3.83438 11.7367 3.70034 11.8409C3.56631 11.9452 3.46732 12.0879 3.41663 12.25L1.74996 17.25C1.66663 17.3333 1.66663 17.4166 1.66663 17.5C1.66663 18 1.99996 18.3333 2.49996 18.3333H17.5C18 18.3333 18.3333 18 18.3333 17.5C18.3333 17.4166 18.3333 17.3333 18.25 17.25L16.5833 12.25C16.5326 12.0879 16.4336 11.9452 16.2996 11.8409C16.1655 11.7367 16.0028 11.6759 15.8333 11.6666H12.6375M15 6.66663C15 10.4166 9.99996 14.1666 9.99996 14.1666C9.99996 14.1666 4.99996 10.4166 4.99996 6.66663C4.99996 5.34054 5.52674 4.06877 6.46442 3.13109C7.40211 2.19341 8.67388 1.66663 9.99996 1.66663C11.326 1.66663 12.5978 2.19341 13.5355 3.13109C14.4732 4.06877 15 5.34054 15 6.66663ZM11.6666 6.66663C11.6666 7.5871 10.9204 8.33329 9.99996 8.33329C9.07948 8.33329 8.33329 7.5871 8.33329 6.66663C8.33329 5.74615 9.07948 4.99996 9.99996 4.99996C10.9204 4.99996 11.6666 5.74615 11.6666 6.66663Z" stroke="#566676" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        </g>
                                        <defs>
                                            <clipPath id="clip0_257_3711">
                                            <rect width="20" height="20" fill="white"/>
                                            </clipPath>
                                        </defs>
                                        </svg>';

            $dropoff_location_icon_html = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <g clip-path="url(#clip0_257_3711)">
                                            <path d="M7.36246 11.6666H4.16663C3.99707 11.6759 3.83438 11.7367 3.70034 11.8409C3.56631 11.9452 3.46732 12.0879 3.41663 12.25L1.74996 17.25C1.66663 17.3333 1.66663 17.4166 1.66663 17.5C1.66663 18 1.99996 18.3333 2.49996 18.3333H17.5C18 18.3333 18.3333 18 18.3333 17.5C18.3333 17.4166 18.3333 17.3333 18.25 17.25L16.5833 12.25C16.5326 12.0879 16.4336 11.9452 16.2996 11.8409C16.1655 11.7367 16.0028 11.6759 15.8333 11.6666H12.6375M15 6.66663C15 10.4166 9.99996 14.1666 9.99996 14.1666C9.99996 14.1666 4.99996 10.4166 4.99996 6.66663C4.99996 5.34054 5.52674 4.06877 6.46442 3.13109C7.40211 2.19341 8.67388 1.66663 9.99996 1.66663C11.326 1.66663 12.5978 2.19341 13.5355 3.13109C14.4732 4.06877 15 5.34054 15 6.66663ZM11.6666 6.66663C11.6666 7.5871 10.9204 8.33329 9.99996 8.33329C9.07948 8.33329 8.33329 7.5871 8.33329 6.66663C8.33329 5.74615 9.07948 4.99996 9.99996 4.99996C10.9204 4.99996 11.6666 5.74615 11.6666 6.66663Z" stroke="#566676" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        </g>
                                        <defs>
                                            <clipPath id="clip0_257_3711">
                                            <rect width="20" height="20" fill="white"/>
                                            </clipPath>
                                        </defs>
                                        </svg>';

            $pickup_date_icon_html = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M6.66667 1.66663V4.99996M13.3333 1.66663V4.99996M2.5 8.33329H17.5M6.66667 11.6666H6.675M10 11.6666H10.0083M13.3333 11.6666H13.3417M6.66667 15H6.675M10 15H10.0083M13.3333 15H13.3417M4.16667 3.33329H15.8333C16.7538 3.33329 17.5 4.07948 17.5 4.99996V16.6666C17.5 17.5871 16.7538 18.3333 15.8333 18.3333H4.16667C3.24619 18.3333 2.5 17.5871 2.5 16.6666V4.99996C2.5 4.07948 3.24619 3.33329 4.16667 3.33329Z" stroke="#566676" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>';

            $pickup_time_icon_html = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <g clip-path="url(#clip0_257_3728)">
                                                <path d="M9.99996 4.99996V9.99996L13.3333 11.6666M18.3333 9.99996C18.3333 14.6023 14.6023 18.3333 9.99996 18.3333C5.39759 18.3333 1.66663 14.6023 1.66663 9.99996C1.66663 5.39759 5.39759 1.66663 9.99996 1.66663C14.6023 1.66663 18.3333 5.39759 18.3333 9.99996Z" stroke="#566676" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                            </g>
                                            <defs>
                                                <clipPath id="clip0_257_3728">
                                                <rect width="20" height="20" fill="white"/>
                                                </clipPath>
                                            </defs>
                                            </svg>';

            $dropoff_date_icon_html = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M6.66667 1.66663V4.99996M13.3333 1.66663V4.99996M2.5 8.33329H17.5M6.66667 11.6666H6.675M10 11.6666H10.0083M13.3333 11.6666H13.3417M6.66667 15H6.675M10 15H10.0083M13.3333 15H13.3417M4.16667 3.33329H15.8333C16.7538 3.33329 17.5 4.07948 17.5 4.99996V16.6666C17.5 17.5871 16.7538 18.3333 15.8333 18.3333H4.16667C3.24619 18.3333 2.5 17.5871 2.5 16.6666V4.99996C2.5 4.07948 3.24619 3.33329 4.16667 3.33329Z" stroke="#566676" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>';

            $dropoff_time_icon_html = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <g clip-path="url(#clip0_257_3728)">
                                            <path d="M9.99996 4.99996V9.99996L13.3333 11.6666M18.3333 9.99996C18.3333 14.6023 14.6023 18.3333 9.99996 18.3333C5.39759 18.3333 1.66663 14.6023 1.66663 9.99996C1.66663 5.39759 5.39759 1.66663 9.99996 1.66663C14.6023 1.66663 18.3333 5.39759 18.3333 9.99996Z" stroke="#566676" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        </g>
                                        <defs>
                                            <clipPath id="clip0_257_3728">
                                            <rect width="20" height="20" fill="white"/>
                                            </clipPath>
                                        </defs>
                                        </svg>';
            ?>
		<div class="tf-archive-search-box">
			<div class="tf-archive-search-box-wrapper">
				<div class="tf-date-select-box tf-flex tf-flex-gap-8">
					<div class="tf-date-single-select tf-flex tf-flex-gap-8 tf-flex-space-bttn tf-pick-drop-location <?php echo ! isset( $search_request['same_location'] ) || 'on' === $search_request['same_location'] ? esc_attr('active') : ''; ?>">
						<div class="tf-select-date">
							<div class="tf-flex tf-flex-gap-4">
								<div class="icon">
                                    <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_pickup_location_icon', $pickup_location_icon_html, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
								</div>
								<div class="info-select">
									<h5><?php echo esc_html( $pickup_label ); ?></h5>
									<input type="text" placeholder="<?php echo esc_attr( $pickup_location_placeholder ); ?>" id="tf_pickup_location" value="<?php echo ! empty( $search_request['pickup-name'] ) ? esc_html( $search_request['pickup-name'] ) : ''; ?>" />
									<input type="hidden" id="tf_pickup_location_id" value="<?php echo ! empty( $search_request['pickup'] ) ? esc_html( $search_request['pickup'] ) : ''; ?>" />
								</div>
							</div>
						</div>
						<div class="tf-select-date">
							<div class="tf-flex tf-flex-gap-4">
								<div class="icon">
                                    <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_dropoff_location_icon', $dropoff_location_icon_html, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
								</div>
								<div class="info-select">
									<h5><?php echo esc_html( $dropoff_label ); ?></h5>
									<input type="text" placeholder="<?php echo esc_attr( $dropoff_location_placeholder ); ?>" id="tf_dropoff_location" value="<?php echo ! empty( $search_request['dropoff-name'] ) ? esc_html( $search_request['dropoff-name'] ) : ''; ?>" />
									<input type="hidden" id="tf_dropoff_location_id" value="<?php echo ! empty( $search_request['dropoff'] ) ? esc_html( $search_request['dropoff'] ) : ''; ?>" />
								</div>
							</div>
						</div>
					</div>

					<div class="tf-date-single-select tf-flex tf-flex-gap-8 tf-flex-space-bttn">
						<div class="tf-select-date">
							<div class="tf-flex tf-flex-gap-4">
								<div class="icon">
                                    <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_pickup_date_icon', $pickup_date_icon_html, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
								</div>
								<div class="info-select">
									<h5><?php echo esc_html( $pickup_date_label ); ?></h5>
									<input type="text" placeholder="<?php echo esc_attr( $pickup_date_placeholder ); ?>" id="tf_pickup_date" class="tf_pickup_date" value="<?php echo ! empty( $search_request['pickup-date'] ) ? esc_html( $search_request['pickup-date'] ) : esc_attr(gmdate($date_format_for_users, strtotime('+1 day'))); ?>" />
								</div>
							</div>
						</div>

						<div class="tf-select-date">
							<div class="tf-flex tf-flex-gap-4">
                                <div class="icon">
                                    <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_pickup_time_icon', $pickup_time_icon_html, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                                </div>
								<div class="info-select">
                                    <h5><?php echo esc_html( $pickup_time_label ); ?></h5>
                                    <div class="selected-pickup-time">
                                        <div class="text">
                                            <?php echo esc_html($selected_pickup_time); ?>
                                        </div>
                                        <div class="icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                <path d="M5 7.5L10 12.5L15 7.5" stroke="#566676" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </div>
                                    </div>
                                    <input type="hidden" name="tf_pickup_time" class="tf_pickup_time" id="tf_pickup_time" value="<?php echo esc_attr($selected_pickup_time); ?>">
                                    <div class="tf-select-time">
                                        <ul class="time-options-list tf-pickup-time">
                                            <?php
                                                for ($time = $start_time; $time <= $end_time; $time += $time_interval * 60) {
                                                    $time_label = gmdate("g:i A", $time);
                                                    $selected = ($selected_pickup_time === $time_label) ? 'selected' : '';
                                                    echo '<li value="' . esc_attr($time_label) . '" ' . esc_attr($selected) . '>' . esc_html($time_label) . '</li>';
                                                }
                                            ?>
                                        </ul>
                                    </div>
                                </div>
							</div>
						</div>
					</div>

					<div class="tf-date-single-select tf-flex tf-flex-gap-8 tf-flex-space-bttn">
						<div class="tf-select-date">
							<div class="tf-flex tf-flex-gap-4">
								<div class="icon">
                                    <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_dropoff_date_icon', $dropoff_date_icon_html, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
								</div>
								<div class="info-select">
									<h5><?php echo esc_html( $dropoff_date_label ); ?></h5>
									<input type="text" placeholder="<?php echo esc_attr( $dropoff_date_placeholder ); ?>" id="tf_dropoff_date" class="tf_dropoff_date" value="<?php echo ! empty( $search_request['dropoff-date'] ) ? esc_html( $search_request['dropoff-date'] ) : esc_attr(gmdate($date_format_for_users, strtotime('+2 day'))); ?>" readonly='' />
								</div>
							</div>
						</div>

						<div class="tf-select-date">
                            <div class="tf-flex tf-flex-gap-4">
                                <div class="icon">
                                    <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_dropoff_time_icon', $dropoff_time_icon_html, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                                </div>
								<div class="info-select">
                                    <h5><?php echo esc_html( $dropoff_time_label ); ?></h5>
                                    <div class="selected-dropoff-time">
                                        <div class="text">
                                            <?php echo esc_html($selected_dropoff_time); ?>
                                        </div>
                                        <div class="icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                <path d="M5 7.5L10 12.5L15 7.5" stroke="#566676" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </div>
                                    </div>
                                    <input type="hidden" name="tf_dropoff_time" class="tf_dropoff_time" id="tf_dropoff_time" value="<?php echo esc_attr($selected_dropoff_time); ?>">
                                    <div class="tf-select-time">
                                        <ul class="time-options-list tf-dropoff-time">
                                            <?php
                                                for ($time = $start_time; $time <= $end_time; $time += $time_interval * 60) {
                                                    $time_label = gmdate("g:i A", $time);
                                                    $selected = ($selected_dropoff_time === $time_label) ? 'selected' : '';
                                                    echo '<li value="' . esc_attr($time_label) . '" ' . esc_attr($selected) . '>' . esc_html($time_label) . '</li>';
                                                }
                                            ?>
                                        </ul>
                                    </div>
                                </div>
							</div>
						</div>
					</div>
				</div>

				<div class="tf-driver-location-box tf-flex tf-flex-space-bttn tf-flex-align-center">
					<div class="tf-driver-location">
                        <?php
                        $car_driver_min_age      = ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['car_archive_driver_min_age'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['car_archive_driver_min_age'] : 18;
                        $car_driver_max_age      = ! empty( self::tf_data_types( self::tfopt( 'tf-template' ) )['car_archive_driver_max_age'] ) ? self::tf_data_types( self::tfopt( 'tf-template' ) )['car_archive_driver_max_age'] : 40;
                        ?>
						<ul>
							<li>
								<label>
                                    <?php echo !empty($settings['return_same_location_text']) ? esc_attr($settings['return_same_location_text']) : esc_html__( 'Return in the same location', 'tourfic' ); ?>
                                    <input type="checkbox" name="same_location" <?php echo ! isset( $search_request['same_location'] ) || 'on' === $search_request['same_location'] ? esc_attr('checked') : ''; ?>>
                                    <span class="tf-checkmark"></span>
                                </label>

							</li>
							<li>
								<label><?php esc_html_e("Age of driver ", "tourfic"); ?>
                                <?php echo esc_attr($car_driver_min_age); ?>-<?php echo esc_attr($car_driver_max_age); ?>?
									<input type="checkbox" name="driver_age" <?php echo ! isset( $search_request['driver_age'] ) || 'on' === $search_request['driver_age'] ? esc_attr('checked') : ''; ?>>
									<span class="tf-checkmark"></span>
								</label>
							</li>
						</ul>
					</div>
					<div class="tf-submit-button">
						<input type="hidden" class="tf-post-type" value="<?php echo esc_attr("tf_carrental"); ?>">
						<button class="tf-filter-cars"><?php echo !empty($settings['btn_text']) ? esc_html($settings['btn_text']) : esc_html__( 'Search', 'tourfic' ); ?> <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'tf_search_icon', '<i class="ri-search-line"></i>', $builder ), self::tf_custom_wp_kses_allow_tags() ); ?></button>
					</div>

					<script>
						(function ($) {
							$(document).ready(function () {
                                let today = new Date();
                                let tomorrow = new Date();
                                tomorrow.setDate(today.getDate() + 1);
                                let dayAfter = new Date();
                                dayAfter.setDate(today.getDate() + 2);

								 // flatpickr locale first day of Week
                                <?php self::tf_flatpickr_locale( "root" ); ?>

                                $(".tf-archive-template__one .tf_dropoff_date").on("click", function () {
                                    $(".tf_pickup_date").trigger("click");
                                });
                                $(".tf-archive-template__one #tf_pickup_date").flatpickr({
                                    enableTime: false,
                                    mode: "range",
                                    dateFormat: "Y/m/d",
                                    minDate: "today", 
                                    altInput: true,
                                    altFormat: '<?php echo esc_html( $date_format_for_users ); ?>',
                                    showMonths: $(window).width() >= 1240 ? 2 : 1,
                                    // flatpickr locale
                                    <?php self::tf_flatpickr_locale(); ?>

                                    onReady: function (selectedDates, dateStr, instance) {
                                        dateSetToFields(selectedDates, instance);
                                    },

                                    onChange: function (selectedDates, dateStr, instance) {
                                        instance.element.value = dateStr.replace(/[a-z]+/g, '-');
                                        instance.altInput.value = instance.altInput.value.replace(/[a-z]+/g, '-');
                                        dateSetToFields(selectedDates, instance);
                                    },
                                    <?php
                                    $pickup_date  = ! empty( $search_request['pickup-date'] ) ? gmdate( 'Y-m-d', strtotime( $search_request['pickup-date'] ) ) : '';
                                    $dropoff_date = ! empty( $search_request['dropoff-date'] ) ? gmdate( 'Y-m-d', strtotime( $search_request['dropoff-date'] ) ) : '';
                                    ?>

                                    <?php if ( $pickup_date && $dropoff_date ) : ?>
                                        defaultDate: <?php echo wp_json_encode( [ $pickup_date, $dropoff_date ] ); ?>,
                                    <?php elseif ( ! empty( $check_in_out ) ) : ?>
                                        defaultDate: <?php echo wp_json_encode( tourfic_split_date_range( $check_in_out ) ); ?>,
                                    <?php else : ?>
                                        defaultDate: [tomorrow, dayAfter],
                                    <?php endif; ?>
                                });

                                function dateSetToFields(selectedDates, instance) {
                                    const format = '<?php echo esc_html( $date_format_for_users ); ?>';
                                    if (selectedDates.length >= 1) {
                                        if (selectedDates[0]) {
                                            const startDate = flatpickr.formatDate(selectedDates[0], format);
                                            $(".tf-archive-template__one .tf_pickup_date").val(startDate);
                                        }
                                        const endDate = selectedDates.length === 2 ? selectedDates[1] : selectedDates[0];
                                        if (endDate) {
                                            const formattedEndDate = flatpickr.formatDate(endDate, format);
                                            $(".tf-archive-template__one .tf-select-date #tf_dropoff_date").val(formattedEndDate);
                                        }
                                    }
                                }

							});
						})(jQuery);

					</script>
				</div>
			</div>
		</div>
        <?php } elseif ( $post_type == 'tf_room' && $design_room == "design-1" ) {
            
			$adults = ! empty( $search_request['adults'] ) ? $search_request['adults'] : '1';
			$child = ! empty( $search_request['children'] ) ? $search_request['children'] : '0';
			$room = ! empty( $search_request['room'] ) ? $search_request['room'] : '1';
			$check_in_out = ! empty( $search_request['check-in-out-date'] ) ? $search_request['check-in-out-date'] : '';
            $check_in_out_arr = tourfic_split_date_range( $check_in_out );
            $check_in = !empty($check_in_out_arr[0]) ? $check_in_out_arr[0] : ''; 
            $check_out = !empty($check_in_out_arr[1]) ? $check_in_out_arr[1] : '';

            $term = is_tax() ? get_queried_object() : null;
            $taxonomy_name = $term ? $term->name : '';
            $tf_room_arc_banner = ! empty(Helper::tf_data_types(Helper::tfopt('tf-template'))['room_archive_design_1_bannar']) ?  Helper::tf_data_types(Helper::tfopt('tf-template'))['room_archive_design_1_bannar'] : '';
            $tf_room_arc_banner = !empty($tf_room_arc_banner) ? $tf_room_arc_banner : TOURFIC_ASSETS_APP_URL . '/images/room-hero-banner.png';
            $room_banner_title = !empty($taxonomy_name) ? $taxonomy_name : ( !empty($settings['room_banner_title']) ? esc_html($settings['room_banner_title']) : esc_html__( 'Rooms', 'tourfic' ) );

            $room_date_svg = '<svg width="24" height="24" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M6.66667 1.66663V4.99996M13.3333 1.66663V4.99996M2.5 8.33329H17.5M6.66667 11.6666H6.675M10 11.6666H10.0083M13.3333 11.6666H13.3417M6.66667 15H6.675M10 15H10.0083M13.3333 15H13.3417M4.16667 3.33329H15.8333C16.7538 3.33329 17.5 4.07948 17.5 4.99996V16.6666C17.5 17.5871 16.7538 18.3333 15.8333 18.3333H4.16667C3.24619 18.3333 2.5 17.5871 2.5 16.6666V4.99996C2.5 4.07948 3.24619 3.33329 4.16667 3.33329Z" stroke="#566676" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>';
            ?>
            <div class="tf-archive-template__one sp-0">
            <div class="tf-archive-room-banner" style="<?php echo !empty($tf_room_arc_banner) ? 'background-image: url(' . esc_url($tf_room_arc_banner) . ')' : ''; ?>">
                <div class="tf-container">
                    <div class="tf-banner-content tf-flex tf-flex-justify-center tf-flex-direction-column">
                        <h1><?php echo esc_html($room_banner_title); ?></h1>
                        <div class="tf-archive-search-box">
                            <form action="<?php echo esc_url( Helper::tf_booking_search_action() ); ?>" method="get" autocomplete="off" class="tf_archive_search_result tf-hotel-side-booking tf-booking-form">
								<?php wp_nonce_field( 'tourfic_public_search', 'tourfic_search_nonce', false ); ?>
                                <div class="tf-archive-search-box-wrapper tf-flex tf-flex-space-bttn tf-flex-align-center">
                                    <div class="tf-select-date">
                                        <div class="tf-flex tf-flex-gap-4 tf-flex-direction-column">
                                            <label for="tf-checkin-date"><?php echo esc_html( $checkin_label ); ?></label>
                                            <div class="info-select tf-booking-date-wrap tf-search-field tf-flex tf-flex-space-bttn tf-flex-align-center">
                                                <input type="text" class="tf-search-input" name="tf-check-in" id="tf-check-in" onkeypress="return false;" placeholder="<?php echo esc_attr( $date_placeholder ); ?>" value="<?php echo !empty($check_in) ? esc_html(sanitize_text_field( wp_unslash($check_in) )) : esc_attr(gmdate($date_format_for_users, strtotime('+1 day'))) ?>" readonly>
                                                <input type="text" class="tf-search-input" name="check-in-out-date" id="check-in-out-date" onkeypress="return false;" placeholder="<?php echo esc_attr( $date_placeholder ); ?>" value="<?php echo !empty($check_in_out) ? esc_html(sanitize_text_field( wp_unslash($check_in_out) )) : esc_attr(gmdate('Y/m/d', strtotime('+1 day')) . ' - ' . gmdate('Y/m/d', strtotime('+2 day'))); ?>" style="display: none;">
                                                <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_date_icon', $room_date_svg, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tf-select-date">
                                        <div class="tf-flex tf-flex-gap-4 tf-flex-direction-column">
                                            <label for="tf-checkout-date"><?php echo esc_html( $checkout_label ); ?></label>
                                            <div class="info-select tf-booking-date-wrap tf-search-field tf-flex tf-flex-space-bttn tf-flex-align-center">
                                                <input type="text" class="tf-search-input" name="tf-check-out" id="tf-check-out" onkeypress="return false;" placeholder="<?php echo esc_attr( $date_placeholder ); ?>" value="<?php echo !empty($check_out) ? esc_html(sanitize_text_field( wp_unslash($check_out) )) : esc_attr(gmdate($date_format_for_users, strtotime('+2 day'))); ?>">
                                                <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_date_icon', $room_date_svg, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tf-form-bottom-left">
                                        <div class="tf-select-room">
                                            <div class="tf-flex tf-flex-gap-4 tf-flex-direction-column">
                                                <label for="tf-rooms-number"><?php echo esc_html( $room_label ); ?></label>

                                                <div class="tf_acrselection tf-search-field">
                                                    <div class="acr-select">
                                                        <div class="acr-dec">
                                                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                <path d="M4.16602 10H15.8327" stroke="#F8FDFD" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                                            </svg>
                                                        </div>
                                                        <input type="tel" name="room" id="room" min="1" value="<?php echo esc_attr($room); ?>" readonly="">
                                                        <div class="acr-inc">
                                                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                <path d="M4.16699 10.0001H15.8337M10.0003 4.16675V15.8334" stroke="#F8FDFD" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                                            </svg>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="tf-select-guests">
                                            <div class="tf-flex tf-flex-gap-4 tf-flex-direction-column">
                                                <label for="guests"><?php echo !empty($settings['selector_label']) ? esc_html($settings['selector_label']) : esc_html__('Guests', 'tourfic'); ?></label>
                                                <div class="tf_acrselection tf-search-field tf-booking-adult-child-infant">
                                                    <div class="acr-select">
                                                        <span class="tf-guest"><?php esc_html_e( "1", "tourfic" ); ?></span>
                                                        <div class="tf-archive-guest-info">
                                                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                <path d="M5 7.5L10 12.5L15 7.5" stroke="#F8FDFD" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                                            </svg>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="tf_acrselection-wrap">
                                                <div class="tf_acrselection-inner">
                                                    <div class="tf_acrselection">
                                                        <div class="acr-label"><?php echo esc_html( $adult_label ); ?></div>
                                                        <div class="acr-select">
                                                            <div class="acr-dec">
                                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                                    <path d="M4.16666 10H15.8333" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                                                </svg>
                                                            </div>
                                                            <input type="tel" name="adults" id="adults" min="1" value="<?php echo esc_attr($adults); ?>" readonly>
                                                            <div class="acr-inc">
                                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                                    <path d="M4.16666 9.99996H15.8333M9.99999 4.16663V15.8333" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                                                </svg>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="tf_acrselection">
                                                        <div class="acr-label"><?php echo esc_html( $children_label ); ?></div>
                                                        <div class="acr-select">
                                                            <div class="acr-dec">
                                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                                    <path d="M4.16666 10H15.8333" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                                                </svg>
                                                            </div>
                                                            <input type="tel" name="childrens" id="children" min="0" value="<?php echo esc_attr($child); ?>" readonly>
                                                            <div class="acr-inc">
                                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                                    <path d="M4.16666 9.99996H15.8333M9.99999 4.16663V15.8333" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                                                </svg>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="tf-submit-button">
                                        <input type="hidden" name="type" value="<?php echo esc_attr( $post_type ); ?>" class="tf-post-type"/>
                                        <button class="tf-filter-rooms tf_btn tf_btn_rounded tf-flex-align-center"><?php echo !empty($settings['btn_text']) ? esc_html($settings['btn_text']) : esc_html__( 'Modify search', 'tourfic' ); ?></button>
                                    </div>

                                    <script>
                                        (function ($) {
                                            $(document).ready(function () {

                                                // flatpickr locale first day of Week
                                                <?php self::tf_flatpickr_locale( "root" ); ?>

                                                $(".tf-archive-template__one #tf-check-out, .tf-archive-template__one .tf-booking-date-wrap svg").on('click', function () {
                                                    $(".tf-search-input.form-control").click();
                                                });
                                                $("#check-in-out-date").flatpickr({
                                                    enableTime: false,
                                                    mode: "range",
                                                    dateFormat: "Y/m/d",
                                                    minDate: "today",
                                                    altInput: true,
                                                    altFormat: '<?php echo esc_html( $date_format_for_users ); ?>',
                                                    showMonths: $(window).width() >= 1240 ? 2 : 1,

                                                    // flatpickr locale
                                                    <?php self::tf_flatpickr_locale(); ?>

                                                    onReady: function (selectedDates, dateStr, instance) {
                                                        instance.element.value = dateStr.replace(/[a-z]+/g, '-');
                                                        instance.altInput.value = instance.altInput.value.replace(/[a-z]+/g, '-');
                                                        dateSetToFields(selectedDates, instance);
                                                    },
                                                    onChange: function (selectedDates, dateStr, instance) {
                                                        instance.element.value = dateStr.replace(/[a-z]+/g, '-');
                                                        instance.altInput.value = instance.altInput.value.replace(/[a-z]+/g, '-');
                                                        dateSetToFields(selectedDates, instance);
                                                    },
                                                    defaultDate: <?php echo ! empty( $check_in_out ) ? wp_json_encode( tourfic_split_date_range( $check_in_out ) ) : '[' . wp_json_encode( gmdate( 'Y/m/d', strtotime( '+1 day' ) ) ) . ', ' . wp_json_encode( gmdate( 'Y/m/d', strtotime( '+2 day' ) ) ) . ']' ; ?>,
                                                });

                                                function dateSetToFields(selectedDates, instance) {
                                                    const format = '<?php echo esc_html( $date_format_for_users ); ?>';
                                                    if (selectedDates.length >= 1) {
                                                        if (selectedDates[0]) {
                                                            let checkInDate = instance.formatDate(selectedDates[0], format);
                                                            $(".tf-archive-template__one #tf-check-in").val(checkInDate);
                                                        }

                                                        const endDate = selectedDates.length === 2 ? selectedDates[1] : selectedDates[0];
                                                        if (endDate) {
                                                            let checkOutDate = instance.formatDate(endDate, format);
                                                            $(".tf-archive-template__one #tf-check-out").val(checkOutDate);
                                                        }
                                                    }
                                                }
                                            });
                                        })(jQuery);

                                    </script>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        <?php } elseif (
            ( is_post_type_archive( 'tf_hotel' ) && $design_hotel == "design-3") ||
            ( is_post_type_archive( 'tf_tours' ) && $design_tours == "design-3") ||
            ( is_post_type_archive( 'tf_apartment' ) && $design_apartment == "design-2") ||
            ( $post_type == 'tf_hotel' && $design_hotel == "design-3") ||
            ( $post_type == 'tf_tours' && $design_tours == "design-3") ||
            ( $post_type == 'tf_apartment' && $design_apartment == "design-2")
        ){

            $design3_location_svg = '<svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 21 21" fill="none">
                                <g clip-path="url(#clip0_1327_100053)">
                                    <path d="M15.8033 14.97L10.5 20.2733L5.1967 14.97C2.26777 12.041 2.26777 7.29232 5.1967 4.36339C8.12563 1.43445 12.8743 1.43445 15.8033 4.36339C18.7323 7.29232 18.7323 12.041 15.8033 14.97ZM10.5 13C12.3409 13 13.8333 11.5076 13.8333 9.66669C13.8333 7.82574 12.3409 6.33335 10.5 6.33335C8.65905 6.33335 7.16667 7.82574 7.16667 9.66669C7.16667 11.5076 8.65905 13 10.5 13ZM10.5 11.3334C9.5795 11.3334 8.83333 10.5872 8.83333 9.66669C8.83333 8.74621 9.5795 8.00002 10.5 8.00002C11.4205 8.00002 12.1667 8.74621 12.1667 9.66669C12.1667 10.5872 11.4205 11.3334 10.5 11.3334Z"
                                        fill="#6E655E"/>
                                </g>
                                <defs>
                                    <clipPath id="clip0_1327_100053">
                                        <rect width="20" height="20" fill="white" transform="translate(0.5 0.5)"/>
                                    </clipPath>
                                </defs>
                            </svg>';

            $design3_date_svg = '<svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 21 21" fill="none">
                                        <path d="M14.668 2.99992H18.0013C18.4616 2.99992 18.8346 3.37302 18.8346 3.83325V17.1666C18.8346 17.6268 18.4616 17.9999 18.0013 17.9999H3.0013C2.54107 17.9999 2.16797 17.6268 2.16797 17.1666V3.83325C2.16797 3.37302 2.54107 2.99992 3.0013 2.99992H6.33464V1.33325H8.0013V2.99992H13.0013V1.33325H14.668V2.99992ZM3.83464 7.99992V16.3333H17.168V7.99992H3.83464ZM5.5013 9.66658H7.16797V11.3333H5.5013V9.66658ZM5.5013 12.9999H7.16797V14.6666H5.5013V12.9999ZM8.83464 9.66658H15.5013V11.3333H8.83464V9.66658ZM8.83464 12.9999H13.0013V14.6666H8.83464V12.9999Z"
                                            fill="#6E655E"/>
                                    </svg>';

            $design3_selector_svg = '<svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 21 21" fill="none">
                                        <path d="M10.5013 8.83341C12.3422 8.83341 13.8346 7.34103 13.8346 5.50008C13.8346 3.65913 12.3422 2.16675 10.5013 2.16675C8.66035 2.16675 7.16797 3.65913 7.16797 5.50008C7.16797 7.34103 8.66035 8.83341 10.5013 8.83341ZM5.08464 11.3334C6.23523 11.3334 7.16797 10.4007 7.16797 9.25008C7.16797 8.09949 6.23523 7.16675 5.08464 7.16675C3.93404 7.16675 3.0013 8.09949 3.0013 9.25008C3.0013 10.4007 3.93404 11.3334 5.08464 11.3334ZM18.0013 9.25008C18.0013 10.4007 17.0686 11.3334 15.918 11.3334C14.7674 11.3334 13.8346 10.4007 13.8346 9.25008C13.8346 8.09949 14.7674 7.16675 15.918 7.16675C17.0686 7.16675 18.0013 8.09949 18.0013 9.25008ZM10.5013 9.66675C12.8025 9.66675 14.668 11.5322 14.668 13.8334V18.8334H6.33464V13.8334C6.33464 11.5322 8.20012 9.66675 10.5013 9.66675ZM4.66797 13.8333C4.66797 13.2559 4.75186 12.6981 4.90812 12.1714L4.76684 12.1837C3.30549 12.3421 2.16797 13.5799 2.16797 15.0833V18.8333H4.66797V13.8333ZM18.8346 18.8333V15.0833C18.8346 13.5316 17.6229 12.2628 16.0945 12.1714C16.2507 12.6981 16.3346 13.2559 16.3346 13.8333V18.8333H18.8346Z"
                                            fill="#6E655E"/>
                                    </svg>';
            ?>
            <form class="tf-archive-booking-form__style-3 tf_archive_search_result tf-hotel-side-booking tf-booking-form" action="<?php echo esc_url( Helper::tf_booking_search_action() ); ?>" method="get" autocomplete="off">
				<?php wp_nonce_field( 'tourfic_public_search', 'tourfic_search_nonce', false ); ?>
                <div class="tf-search-fields <?php echo $post_type == 'tf_tours' ? esc_attr( 'tf-tour-archive-block' ) : ''; ?>">
                    <div class="tf-search-field">
                        <div class="tf-search-field-icon">
                            <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_location_icon', $design3_location_svg, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                        </div>
                        <label for="<?php echo esc_attr($place); ?>" class="tf-search-field-content">
                            <span class="tf-search-field-label"><?php echo esc_html( $loc_label ); ?></span>

                            <input type="text" required="" id="<?php echo esc_attr($place); ?>" class="tf-search-input" placeholder="<?php echo esc_attr( $place_text ); ?>" value="<?php echo ! empty( $taxonomy_name ) ? esc_attr($taxonomy_name) : ''; ?>">
                            <input type="hidden" id="tf-place" name="place" value="<?php echo ! empty( $taxonomy_slug ) ? esc_attr($taxonomy_slug) : ''; ?>"/>
                        </label>
                    </div>
                    <div class="tf-search-field-divider"></div>
                    <?php if ( $post_type == 'tf_hotel' || $post_type == 'tf_apartment' ) { ?>
                        <div class="tf-search-field-checkinout">
                            <div class="tf-search-field tf-search-field-checkin">
                                <div class="tf-search-field-icon">
                                    <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_date_icon', $design3_date_svg, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                                </div>
                                <label class="tf-search-field-content" for='tf-check-out'>
                                    <span class="tf-search-field-label"><?php echo esc_html( $checkin_label ); ?></span>
                                    <input type="text" class="tf-search-input" name="tf-check-in" id="tf-check-in" onkeypress="return false;" placeholder="<?php echo esc_attr( $date_placeholder ); ?>" value="<?php echo esc_attr( $archive_check_in_display ); ?>" readonly>
                                    <input type="text" class="tf-search-input" name="check-in-out-date" id="check-in-out-date" onkeypress="return false;" placeholder="<?php echo esc_attr( $date_placeholder ); ?>" value="<?php echo esc_attr( $archive_check_in_out ); ?>">
                                </label>
                            </div>
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 17 17" fill="none">
                                <path d="M11.2824 7.83327L7.70637 4.25726L8.64917 3.31445L13.8346 8.49993L8.64917 13.6853L7.70637 12.7425L11.2824 9.1666H3.16797V7.83327H11.2824Z" fill="#6E655E"/>
                            </svg>
                            <div class="tf-search-field tf-search-field-checkout">
                                <div class="tf-search-field-icon">
                                    <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_date_icon', $design3_date_svg, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                                </div>
                                <label class="tf-search-field-content" for='tf-check-out'>
                                    <span class="tf-search-field-label"><?php echo esc_html( $checkout_label ); ?></span>
                                    <input type="text" class="tf-search-input" name="tf-check-out" id="tf-check-out" onkeypress="return false;" placeholder="<?php echo esc_attr( $date_placeholder ); ?>" value="<?php echo esc_attr( $archive_check_out_display ); ?>" readonly>
                                </label>
                            </div>
                        </div>
                    <?php } ?>

                    <?php if ( $post_type == 'tf_tours' ) { ?>
                        <div class="tf-search-field-checkinout">
                            <div class="tf-search-field">
                                <div class="tf-search-field-icon">
                                    <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_date_icon', $design3_date_svg, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                                </div>
                                <label class="tf-search-field-content" for="check-in-out-date">
                                    <span class="tf-search-field-label"><?php echo esc_html( $date_label ); ?></span>
                                    <input type="text" class="tf-search-input" name="check-in-out-date" id="check-in-out-date" onkeypress="return false;" placeholder="<?php echo esc_attr( $date_placeholder ); ?>" <?php echo ! empty( $archive_check_in_out ) ? 'value="' . esc_attr($archive_check_in_out) . '"' : '' ?>>
                                </label>
                            </div>
                        </div>
                    <?php } ?>
                    <div class="tf-search-field-divider"></div>
                    <div class="tf-search-guest-and-room">
                        <?php if ( $post_type == 'tf_hotel' ) { ?>
                            <div class="tf-search-field">
                                <div class="tf-search-field-icon">
                                    <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_selector_icon', $design3_selector_svg, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                                </div>
                                <div class="tf-search-field-content">
                                    <span class="tf-search-field-label"><?php echo esc_html( $selector_label ); ?></span>
                                    <div class="tf-archive-guest-info">
                                        <span class="tf-guest"><?php esc_html_e( "00", "tourfic" ); ?></span> <?php echo esc_html( apply_filters("tourfic_hotel_guest_name_change", "guest") ); ?>
                                        <span class="tf-room"><?php esc_html_e( "00", "tourfic" ); ?></span> <?php esc_html_e( "rooms", "tourfic" ); ?>
                                    </div>
                                </div>
                            </div>
                        <?php } else { ?>
                            <div class="tf-search-field">
                                <div class="tf-search-field-icon">
                                    <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_selector_icon', $design3_selector_svg, $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                                </div>

                                <div class="tf-search-field-content">
                                    <span class="tf-search-field-label"><?php echo !empty($settings['selector_label']) ? esc_html($settings['selector_label']) : esc_html__('Persons', 'tourfic'); ?></span>
                                    <div class="tf-archive-guest-info">
                                        <span class="tf-adult"><?php esc_html_e( "0", "tourfic" ); ?></span> <?php echo $post_type == "tf_hotels" ? esc_html( $adults_name ) : esc_html__( "adult", "tourfic" ) ; ?>
                                        <?php if ( ($post_type == 'tf_tours' && empty( $disable_child_search )) ||
                                                ( $post_type == 'tf_apartment' && empty( $disable_apartment_child_search ) )
                                        ) { ?>
                                        , <span class="tf-children"><?php esc_html_e( "0", "tourfic" ); ?></span> <?php esc_html_e( "children", "tourfic" ); ?>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>

                        <div class="tf_acrselection-wrap">
                            <div class="tf_acrselection-inner">
                                <div class="tf_acrselection">
                                    <div class="acr-label"><?php echo esc_html( $adult_label ); ?></div>
                                    <div class="acr-select">
                                        <div class="acr-dec">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                <g clip-path="url(#clip0_3229_13094)">
                                                    <rect x="4.16602" y="9.16675" width="11.6667" height="1.66667" fill="#595349"></rect>
                                                </g>
                                                <defs>
                                                    <clipPath id="clip0_3229_13094">
                                                        <rect width="20" height="20" fill="white"></rect>
                                                    </clipPath>
                                                </defs>
                                            </svg>
                                        </div>
                                        <input type="tel" name="adults" id="adults" min="0" value="0" readonly>
                                        <div class="acr-inc">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                <g clip-path="url(#clip0_3229_13100)">
                                                    <path d="M9.16602 9.16675V4.16675H10.8327V9.16675H15.8327V10.8334H10.8327V15.8334H9.16602V10.8334H4.16602V9.16675H9.16602Z" fill="#595349"/>
                                                </g>
                                                <defs>
                                                    <clipPath id="clip0_3229_13100">
                                                        <rect width="20" height="20" fill="white"/>
                                                    </clipPath>
                                                </defs>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                                <?php if ( ( $post_type == 'tf_hotel' && empty( $disable_hotel_child_search ) ) ||
                                        ($post_type == 'tf_tours' && empty( $disable_child_search )) ||
                                        ( $post_type == 'tf_apartment' && empty( $disable_apartment_child_search ) )
                                ) { ?>
                                <div class="tf_acrselection">
                                    <div class="acr-label"><?php echo esc_html( $children_label ); ?></div>
                                    <div class="acr-select">
                                        <div class="acr-dec">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                <g clip-path="url(#clip0_3229_13094)">
                                                    <rect x="4.16602" y="9.16675" width="11.6667" height="1.66667" fill="#595349"></rect>
                                                </g>
                                                <defs>
                                                    <clipPath id="clip0_3229_13094">
                                                        <rect width="20" height="20" fill="white"></rect>
                                                    </clipPath>
                                                </defs>
                                            </svg>
                                        </div>
                                        <input type="tel" name="childrens" id="children" min="0" value="0" readonly>
                                        <div class="acr-inc">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                <g clip-path="url(#clip0_3229_13100)">
                                                    <path d="M9.16602 9.16675V4.16675H10.8327V9.16675H15.8327V10.8334H10.8327V15.8334H9.16602V10.8334H4.16602V9.16675H9.16602Z" fill="#595349"/>
                                                </g>
                                                <defs>
                                                    <clipPath id="clip0_3229_13100">
                                                        <rect width="20" height="20" fill="white"/>
                                                    </clipPath>
                                                </defs>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                                <?php } ?>
                                <?php if ( $post_type == 'tf_hotel' ) { ?>
                                    <div class="tf_acrselection">
                                        <div class="acr-label"><?php echo esc_html( $room_label ); ?></div>
                                        <div class="acr-select">
                                            <div class="acr-dec">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                    <g clip-path="url(#clip0_3229_13094)">
                                                        <rect x="4.16602" y="9.16675" width="11.6667" height="1.66667" fill="#595349"></rect>
                                                    </g>
                                                    <defs>
                                                        <clipPath id="clip0_3229_13094">
                                                            <rect width="20" height="20" fill="white"></rect>
                                                        </clipPath>
                                                    </defs>
                                                </svg>
                                            </div>
                                            <input type="tel" name="room" id="room" min="0" value="0" readonly>
                                            <div class="acr-inc">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                                    <g clip-path="url(#clip0_3229_13100)">
                                                        <path d="M9.16602 9.16675V4.16675H10.8327V9.16675H15.8327V10.8334H10.8327V15.8334H9.16602V10.8334H4.16602V9.16675H9.16602Z" fill="#595349"/>
                                                    </g>
                                                    <defs>
                                                        <clipPath id="clip0_3229_13100">
                                                            <rect width="20" height="20" fill="white"/>
                                                        </clipPath>
                                                    </defs>
                                                </svg>
                                            </div>
                                        </div>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="tf-booking-form-submit">
                    <input type="hidden" name="type" value="<?php echo esc_attr($post_type); ?>" class="tf-post-type"/>
                    <button class="tf_btn tf-submit"><?php echo !empty($settings['btn_text']) ? esc_html($settings['btn_text']) : esc_html__( 'Search Now', 'tourfic' ); ?></button>
                </div>

                <?php if ( $post_type == 'tf_hotel' || $post_type == 'tf_tours' || $post_type == 'tf_apartment' ) : ?>
                    <script>
                        (function ($) {
                            $(document).ready(function () {
                                // flatpickr locale first day of Week
                                <?php self::tf_flatpickr_locale( "root" ); ?>

                                $(".tf-archive-booking-form__style-3 #tf-check-out").on('click', function () {
                                    $(".tf-search-input.form-control").click();
                                });

                                $("#check-in-out-date").flatpickr({
                                    enableTime: false,
                                    mode: "range",
                                    dateFormat: "Y/m/d",
                                    minDate: "today",
                                    altInput: true,
                                    altFormat: '<?php echo esc_html( $date_format_for_users ); ?>',
                                    showMonths: $(window).width() >= 1240 ? 2 : 1,

                                    // flatpickr locale
                                    <?php self::tf_flatpickr_locale(); ?>

                                    onReady: function (selectedDates, dateStr, instance) {
                                        instance.element.value = dateStr.replace(/[a-z]+/g, '-');
                                        dateSetToFields(selectedDates, instance);
                                    },
                                    onChange: function (selectedDates, dateStr, instance) {
                                        instance.element.value = dateStr.replace(/[a-z]+/g, '-');
                                        instance.altInput.value = instance.altInput.value.replace(/[a-z]+/g, '-');
                                        dateSetToFields(selectedDates, instance);
                                    },
                                    defaultDate: <?php echo wp_json_encode( tourfic_split_date_range( $archive_check_in_out ) ); ?>,
                                });

                                function dateSetToFields(selectedDates, instance) {
                                    const format = '<?php echo esc_html( $date_format_for_users ); ?>';
                                    if (selectedDates.length >= 1) {
                                        if (selectedDates[0]) {
                                            let checkInDate = instance.formatDate(selectedDates[0], format);
                                            $(".tf-archive-booking-form__style-3 #tf-check-in").val(checkInDate);
                                        }

                                        const endDate = selectedDates.length === 2 ? selectedDates[1] : selectedDates[0];
                                        if (endDate) {
                                            let checkOutDate = instance.formatDate(endDate, format);
                                            $(".tf-archive-booking-form__style-3 #tf-check-out").val(checkOutDate);
                                        }
                                    }
                                }

                            });
                        })(jQuery);
                    </script>
                <?php endif; ?>
            </form>
		<?php } else { ?>
            <form class="tf_archive_search_result tf_booking-widget widget tf-hotel-side-booking" method="get" autocomplete="off"
                  action="<?php echo esc_url( self::tf_booking_search_action() ); ?>">
				<?php wp_nonce_field( 'tourfic_public_search', 'tourfic_search_nonce', false ); ?>

                <div class="tf_form-row">
                    <label class="tf_label-row">
                        <div class="tf_form-inner" <?php echo ( $post_type == 'tf_hotel' && self::tfopt( "hide_hotel_location_search" ) == 1 && self::tfopt( "required_location_hotel_search" ) != 1 ) || ( $post_type == 'tf_tours' && self::tfopt( "hide_tour_location_search" ) == 1 && self::tfopt( "required_location_tour_search" ) != 1 ) ? 'style="display:none"' : '' ?>>
                            <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_location_icon', '<i class="fas fa-map-marker-alt"></i>', $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>

							<?php if ( is_post_type_archive( "tf_hotel" ) ) { ?>
                                <input type="text" <?php echo $hotel_location_field_required == 1 ? 'required=""' : '' ?> id="<?php echo esc_attr( $place ); ?>" class=""
                                       placeholder="<?php echo esc_attr( $place_text ); ?>" value="<?php echo ! empty( $taxonomy_name ) ? esc_attr( $taxonomy_name ) : ''; ?>">
							<?php } elseif ( is_post_type_archive( "tf_tours" ) ) { ?>
                                <input type="text" <?php echo $tour_location_field_required == 1 ? 'required=""' : '' ?> id="<?php echo esc_attr( $place ); ?>" class=""
                                       placeholder="<?php echo esc_attr( $place_text ); ?>" value="<?php echo ! empty( $taxonomy_name ) ? esc_attr( $taxonomy_name ) : ''; ?>">
							<?php } else { ?>
                                <input type="text" required="" id="<?php echo esc_attr( $place ); ?>" class="" placeholder="<?php echo esc_attr( $place_text ); ?>"
                                       value="<?php echo ! empty( $taxonomy_name ) ? esc_attr( $taxonomy_name ) : ''; ?>">
							<?php } ?>

                            <input type="hidden" id="tf-place" name="place" value="<?php echo ! empty( $taxonomy_slug ) ? esc_attr( $taxonomy_slug ) : ''; ?>"/>
                        </div>
                    </label>
                </div>

                <div class="tf_form-row">
                    <label class="tf_label-row">
                        <div class="tf_form-inner">
                            <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_adult_icon', '<i class="fas fa-user-friends"></i>', $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                            <select name="adults" id="adults" class="">
								<?php
								echo '<option value="0">0 ' .  esc_html($adult_label) . '</option>';
								echo '<option value="1">1 ' .  esc_html($adult_label) . '</option>';
								foreach ( range( 2, 8 ) as $value ) {
									echo '<option value="' . esc_attr( $value ) . '">' . esc_html( $value ) . ' ' . esc_html( $adult_label ) . '</option>';
								}
								?>
                            </select>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                    </label>
                </div>

	            <?php if ( ( $post_type == 'tf_hotel' && empty( $disable_hotel_child_search ) ) ||
	                       ($post_type == 'tf_tours' && empty( $disable_child_search )) ||
	                       ( $post_type == 'tf_apartment' && empty( $disable_apartment_child_search ) )
	            ) { ?>
                <div class="tf_form-row">
                    <label class="tf_label-row">
                        <div class="tf_form-inner">
                            <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_children_icon', '<i class="fas fa-child"></i>', $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                            <select name="children" id="children" class="">
								<?php
								echo '<option value="0">0 ' . esc_html( $children_label ) . '</option>';
								foreach ( range( 1, 8 ) as $value ) {
									echo '<option value="' . esc_attr( $value ) . '">' . esc_html( $value ) . ' ' . esc_html( $children_label ) . '</option>';
								}
								?>
                            </select>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                    </label>
                </div>
                <?php } ?>

				<?php if ( $post_type == 'tf_apartment' ): ?>
                    <div class="tf_form-row">
                        <label class="tf_label-row">
                            <div class="tf_form-inner">
                                <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_infant_icon', '<i class="fas fa-child"></i>', $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                                <select name="infant" id="infant" class="">
                                    <option value="0">0 <?php echo esc_html( $infant_label ); ?></option>
									<?php foreach ( range( 1, 8 ) as $value ) {
										echo '<option value="' . esc_attr( $value ) . '">' . esc_html( $value ) . ' ' . esc_html( $infant_label ) . '</option>';
									} ?>

                                </select>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </label>
                    </div>
				<?php endif; ?>

				<?php if ( $post_type == 'tf_hotel' ) { ?>
                    <div class="tf_form-row">
                        <label class="tf_label-row">
                            <div class="tf_form-inner">
                                <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_room_icon', '<i class="fas fa-couch"></i>', $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                                <select name="room" id="room" class="">
									<?php
									echo '<option value="0">0 ' . esc_html( $room_label ) . '</option>';
									echo '<option value="1">1 ' . esc_html( $room_label ) . '</option>';
									foreach ( range( 2, 8 ) as $value ) {
										echo '<option value="' . esc_attr( $value ) . '">' . esc_html( $value ) . ' ' . esc_html( $room_label ) . '</option>';
									}
									?>
                                </select>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </label>
                    </div>
				<?php } ?>
                <div class="tf_booking-dates">
                    <div class="tf_form-row">
                        <label class="tf_label-row">
                            <div class="tf_form-inner">
                                <?php echo wp_kses( self::tf_render_builder_icon_html( $settings, 'search_date_icon', '<i class="far fa-calendar-alt"></i>', $builder ), self::tf_custom_wp_kses_allow_tags() ); ?>
                                <input type="text" name="check-in-out-date" id="check-in-out-date" onkeypress="return false;"
                                       placeholder="<?php echo esc_attr( $date_placeholder ); ?>" required value="<?php echo esc_attr( $archive_check_in_out ); ?>">
                            </div>
                        </label>
                    </div>
                </div>

                <div class="tf_form-row">
                    <input type="hidden" name="type" value="<?php echo esc_attr( $post_type ); ?>" class="tf-post-type"/>
                    <button class="tf_btn tf_btn_full tf-submit" type="submit"><?php echo !empty($settings['btn_text']) ? esc_html($settings['btn_text']) : esc_html__( 'Check Availability', 'tourfic' ); ?></button>
                </div>
            </form>

            <script>
                (function ($) {
                    $(document).ready(function () {
						<?php self::tf_flatpickr_locale( 'root' ); ?>

                        $(document).on("focus", ".tf-hotel-side-booking #check-in-out-date", function (e) {
                            const regexMap = {
                                'Y/m/d': /(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/,
                                'd/m/Y': /(\d{2}\/\d{2}\/\d{4}).*(\d{2}\/\d{2}\/\d{4})/,
                                'm/d/Y': /(\d{2}\/\d{2}\/\d{4}).*(\d{2}\/\d{2}\/\d{4})/,
                                'Y-m-d': /(\d{4}-\d{2}-\d{2}).*(\d{4}-\d{2}-\d{2})/,
                                'd-m-Y': /(\d{2}-\d{2}-\d{4}).*(\d{2}-\d{2}-\d{4})/,
                                'm-d-Y': /(\d{2}-\d{2}-\d{4}).*(\d{2}-\d{2}-\d{4})/,
                                'Y.m.d': /(\d{4}\.\d{2}\.\d{2}).*(\d{4}\.\d{2}\.\d{2})/,
                                'd.m.Y': /(\d{2}\.\d{2}\.\d{4}).*(\d{2}\.\d{2}\.\d{4})/,
                                'm.d.Y': /(\d{2}\.\d{2}\.\d{4}).*(\d{2}\.\d{2}\.\d{4})/
                            };
                            const dateRegex = regexMap['<?php echo esc_attr($date_format_for_users); ?>'];
                            let calander = flatpickr(this, {
                                enableTime: false,
                                minDate: "today",
                                mode: "range",
                                dateFormat: "Y/m/d",
                                altInput: true,
                                altFormat: '<?php echo esc_html( $date_format_for_users ); ?>',

                                // flatpickr locale
								<?php self::tf_flatpickr_locale(); ?>

                                onChange: function (selectedDates, dateStr, instance) {
                                    instance.element.value = dateStr.replace(/(\d{4}\/\d{2}\/\d{2}).*(\d{4}\/\d{2}\/\d{2})/g, function (match, date1, date2) {
                                        return `${date1} - ${date2}`;
                                    })
                                    instance.altInput.value = instance.altInput.value.replace( dateRegex, function (match, d1, d2) {
                                        return `${d1} - ${d2}`;
                                    })
                                },
                                defaultDate: <?php echo wp_json_encode( tourfic_split_date_range( $archive_check_in_out ) ); ?>,
                            });
                        });
                    });
                })(jQuery);
            </script>
		<?php }
	}

	static function tf_is_woo_active() {
		return is_plugin_active( 'woocommerce/woocommerce.php' );
	}

	static function tf_set_order( $order_data ) {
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
            'room_id'          => null,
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
				( order_id, post_id, post_type, room_number, room_id, check_in, check_out, billing_details, shipping_details, order_details, customer_id, payment_method, ostatus, order_date )
				VALUES ( %d, %d, %s, %d, %s, %s, %s, %s, %s, %s, %d, %s, %s, %s )",
				array(
					$order_data['order_id'],
					sanitize_key( $order_data['post_id'] ),
					$order_data['post_type'],
					$order_data['room_number'],
                    $order_data['room_id'] ? $order_data['room_id'] : null,
					$order_data['check_in'],
					$order_data['check_out'],
					wp_json_encode( self::tf_clean_contact_details( $order_data['billing_details'] ) ),
					wp_json_encode( self::tf_clean_contact_details( $order_data['shipping_details'] ) ),
					wp_json_encode( $order_data['order_details'] ),
					$order_data['customer_id'],
					$order_data['payment_method'],
					$order_data['status'],
					$order_data['order_date']
				)
			)
		);

        $lastid = $wpdb->insert_id;

        if($lastid > 0) {
            Hotel::tf_hotel_without_payment_inventory_data($order_id);
        }

		return $order_id;
	}

    static function tf_booking_search_action() {

        // get data from global settings else default
        $search_result_action = !empty( Helper::tfopt( 'search-result-page' ) ) ? get_permalink( Helper::tfopt( 'search-result-page' ) ) : home_url( '/search-result/' );

        // can be override by filter
        return apply_filters( 'tourfic_booking_search_action', $search_result_action );

    }

    static function tourfic_posts_navigation( $wp_query = '', $prev_text = '', $next_text = '' ) {
        if ( empty( $wp_query ) ) {
            global $wp_query;
        }
        $prev_text = empty( $prev_text ) ? esc_html__( '&laquo; Previous', 'tourfic' ) : $prev_text;
        $next_text = empty( $next_text ) ? esc_html__( 'Next &raquo;', 'tourfic' ) : $next_text;

        $max_num_pages = $wp_query->max_num_pages;
        $paged = ( get_query_var( 'paged' ) ) ? absint( get_query_var( 'paged' ) ) : 1;
        if ( $max_num_pages > 1 ) {
            echo "<div id='tf_posts_navigation_bar'>";
            echo wp_kses_post(
                paginate_links( array(
                    'current'   => $paged,
                    'total'     => $max_num_pages,
                    'mid_size'  => 2,
                    'prev_next' => true,
                    'prev_text' => $prev_text,
                    'next_text' => $next_text,
                ) )
            );
            echo "</div>";
        }
    }

    static function tf_flatpickr_locale( $placement = 0 ) {

		$flatpickr_locale     = ! empty( get_locale() ) ? get_locale() : 'en_US';
		$allowed_locale       = array( 'ar', 'bn_BD', 'de_DE', 'es_ES', 'fr_FR', 'hi_IN', 'it_IT', 'nl_NL', 'ru_RU', 'zh_CN' );
		$tf_first_day_of_week = ! empty( self::tfopt( "tf-week-day-flatpickr" ) ) ? self::tfopt( "tf-week-day-flatpickr" ) : 0;

		if ( in_array( $flatpickr_locale, $allowed_locale ) ) {

			switch ( $flatpickr_locale ) {
				case "bn_BD":
					$flatpickr_locale = 'bn';
					break;
				case "de_DE":
					$flatpickr_locale = 'de';
					break;
				case "es_ES":
					$flatpickr_locale = 'es';
					break;
				case "fr_FR":
					$flatpickr_locale = 'fr';
					break;
				case "hi_IN":
					$flatpickr_locale = 'hi';
					break;
				case "it_IT":
					$flatpickr_locale = 'it';
					break;
				case "nl_NL":
					$flatpickr_locale = 'nl';
					break;
				case "ru_RU":
					$flatpickr_locale = 'ru';
					break;
				case "zh_CN":
					$flatpickr_locale = 'zh';
					break;
			}
		} else {
			$flatpickr_locale = 'default';
		}

		if ( ! empty( $placement ) && ! empty( $flatpickr_locale ) && $placement == "root" ) {

			echo 'window.flatpickr.l10ns.' . esc_js( $flatpickr_locale ) . '.firstDayOfWeek = ' . absint( $tf_first_day_of_week ) . ';';
			echo 'window.flatpickr.l10ns.' . esc_js( $flatpickr_locale ) . ".rangeSeparator = ' - ';";

		} else {
			echo 'locale: Object.assign({}, window.flatpickr.l10ns["' . esc_js( $flatpickr_locale ) . '"], { rangeSeparator: " - " }),';
			self::tf_flatpickr_arrows();
		}
	}

	/**
	 * Print fixed flatpickr month-navigation arrows for a flatpickr config object.
	 *
	 * prevArrow/nextArrow are written with innerHTML, so they must always come from
	 * Tourfic and never from data-prev-arrow/data-next-arrow on a matched element.
	 */
	static function tf_flatpickr_arrows() {
		echo 'prevArrow: ' . wp_json_encode( self::TF_FLATPICKR_PREV_ARROW ) . ',';
		echo 'nextArrow: ' . wp_json_encode( self::TF_FLATPICKR_NEXT_ARROW ) . ',';
	}

	/**
	 * Clean customer contact details (billing/shipping) before they are stored in tf_order_data.
	 *
	 * These values are plain text. sanitize_text_field()/wc_clean() keep "< span …>" because
	 * strip_tags() does not treat "<" followed by a space as a tag, and wp_kses_post() later
	 * rebuilds it into a real element. So every "<" that opens a tag-like construct
	 * ("<span", "< span", "</b", "<!--") is removed. Text such as "a < 5" or "<3" stays.
	 * Output must still be escaped; this only keeps markup out of stored data.
	 *
	 * @param mixed $details Array, object or scalar (nested values are cleaned too).
	 *
	 * @return mixed
	 */
	public static function tf_clean_contact_details( $details ) {
		if ( is_array( $details ) ) {
			foreach ( $details as $key => $value ) {
				$details[ $key ] = self::tf_clean_contact_details( $value );
			}

			return $details;
		}
		if ( is_object( $details ) ) {
			foreach ( get_object_vars( $details ) as $key => $value ) {
				$details->$key = self::tf_clean_contact_details( $value );
			}

			return $details;
		}
		if ( ! is_string( $details ) || false === strpos( $details, '<' ) ) {
			return $details;
		}

		return preg_replace( '/<(?=\s*[A-Za-z\/!?])/', '', $details );
	}

	/**
	 * Normalise a "children ages" value to a comma separated list of whole numbers.
	 *
	 * The booking forms post the ages picked from a numeric <select> ("5,7"). The raw value is
	 * request data from logged-out visitors and ends up in WooCommerce order item meta, which
	 * WooCommerce prints through wp_kses_post(), so anything that is not a number is dropped.
	 *
	 * @param mixed    $value     String ("5,7") or array of ages.
	 * @param int|null $max_count Optional maximum number of ages to keep (e.g. the child count).
	 *
	 * @return string
	 */
	public static function tf_sanitize_age_list( $value, $max_count = null ) {
		if ( is_array( $value ) ) {
			$value = implode( ',', array_map( 'strval', array_filter( $value, 'is_scalar' ) ) );
		}
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		$ages = array();
		foreach ( explode( ',', (string) $value ) as $age ) {
			$age = trim( $age );
			if ( '' !== $age && preg_match( '/^\d{1,3}$/', $age ) ) {
				$ages[] = absint( $age );
			}
		}

		if ( null !== $max_count && $max_count >= 0 ) {
			$ages = array_slice( $ages, 0, absint( $max_count ) );
		}

		return implode( ',', $ages );
	}

	/**
	 * Allowed HTML for markup that comes from outside the site (e.g. customer e-mail replies).
	 *
	 * Unlike wp_kses_post() no class, id, style or data-* attributes are allowed, so stored
	 * markup can never match a selector used by Tourfic/WooCommerce scripts (flatpickr,
	 * select2, tooltips) and feed them attacker controlled options.
	 *
	 * @return array
	 */
	public static function tf_untrusted_html_kses() {
		$cell = array(
			'colspan' => true,
			'rowspan' => true,
			'align'   => true,
		);

		return array(
			'a'          => array( 'href' => true, 'title' => true ),
			'b'          => array(),
			'blockquote' => array(),
			'br'         => array(),
			'code'       => array(),
			'div'        => array(),
			'em'         => array(),
			'h1'         => array(),
			'h2'         => array(),
			'h3'         => array(),
			'h4'         => array(),
			'h5'         => array(),
			'h6'         => array(),
			'hr'         => array(),
			'i'          => array(),
			'img'        => array( 'src' => true, 'alt' => true, 'width' => true, 'height' => true ),
			'li'         => array(),
			'ol'         => array(),
			'p'          => array(),
			'pre'        => array(),
			'small'      => array(),
			'span'       => array(),
			'strong'     => array(),
			'table'      => array(),
			'tbody'      => array(),
			'td'         => $cell,
			'tfoot'      => array(),
			'th'         => $cell,
			'thead'      => array(),
			'tr'         => array(),
			'u'          => array(),
			'ul'         => array(),
		);
	}

	/**
	 * Print markup that comes from outside the site with the strict allow-list above.
	 *
	 * @param string $html Untrusted HTML.
	 *
	 * @return string
	 */
	public static function tf_kses_untrusted_html( $html ) {
		return wp_kses( (string) $html, self::tf_untrusted_html_kses() );
	}

    static function tf_get_deposit_amount( $room, $price, &$deposit_amount, &$has_deposit, $discount = 0 ) {
		$deposit_amount = null;
		if ( $discount > 0 ) {
			$price = $discount;
		}
		$has_deposit = apply_filters( 'tourfic_allow_deposit_feature', false, $room );
		if ( $has_deposit == true ) {
			if ( $room['deposit_type'] == 'percent' ) {
				$deposit_amount = $price * ( floatval( $room['deposit_amount'] ) / 100 );
			} else {
				$deposit_amount = $room['deposit_amount'];
			}
		}
	}

    static function tf_array_flatten( $array, $depth = INF ) {

		$result = [];

		foreach ( $array as $item ) {
			if ( ! is_array( $item ) ) {
				$result[] = $item;
			} else {
				$values = $depth === 1
					? array_values( $item )
					: tf_array_flatten( $item, $depth - 1 );

				foreach ( $values as $value ) {
					$result[] = $value;
				}
			}
		}

		return $result;

	}

	function tf_filetype_and_ext_check_support($data, $file, $filename, $mimes, $real_mime) {
        if (!empty($data['ext']) && !empty($data['type'])) {
            return $data;
        }

        $wp_file_type = wp_check_filetype($filename, $mimes);

        // Add support for specific font file types
        if ('ttf' === $wp_file_type['ext']) {
            $data['ext'] = 'ttf';
            $data['type'] = 'font/ttf';
        }

        if ('otf' === $wp_file_type['ext']) {
            $data['ext'] = 'otf';
            $data['type'] = 'font/otf';
        }

        if ('woff' === $wp_file_type['ext']) {
            $data['ext'] = 'woff';
            $data['type'] = 'font/woff';
        }

        if ('woff2' === $wp_file_type['ext']) {
            $data['ext'] = 'woff2';
            $data['type'] = 'font/woff2';
        }

        if ('eot' === $wp_file_type['ext']) {
            $data['ext'] = 'eot';
            $data['type'] = 'application/vnd.ms-fontobject';
        }

        return $data;
    }

    function tf_upload_mimes_support($mimes) {
        $mimes['ttf'] = 'font/ttf';
        $mimes['otf'] = 'font/otf';
        $mimes['woff'] = 'font/woff';
        $mimes['woff2'] = 'font/woff2';
        $mimes['eot'] = 'application/vnd.ms-fontobject';
        return $mimes;
    }

    static function get_all_taxonomies( $post_type = 'tf_hotel' ){
        $taxonomies = get_object_taxonomies( $post_type, 'objects' );
        $taxonomies = array_filter( $taxonomies, function ( $taxonomy ) {
            return ! in_array( $taxonomy->name, array( 'post_tag', 'category' ) );
        } );

        return $taxonomies;
    }

    static function tf_utm_generator( $url, $utm_params = array() ) {
        $host_url = wp_parse_url( get_site_url(), PHP_URL_HOST );
        $utm_params = array_merge( array(
            'utm_source'   => 'tourfic_' . $host_url,
            'utm_medium'   => 'plugin',
            'utm_campaign' => 'tourfic_plugin_installation',
        ), $utm_params );

        $query_string = http_build_query( $utm_params );
        return esc_url( $url . ( strpos( $url, '?' ) === false ? '?' : '&' ) . $query_string );
    }

    /**
	 * Archive Gallery Popup
    */
    function tf_archive_gallery_popup_qv_callback() {
			// Check nonce security
			if ( ! isset( $_POST['_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_nonce'] ) ), 'tf_ajax_nonce' ) ) {
				wp_die();
			}

			$post_id   = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
			$post_type = isset( $_POST['post_type'] ) ? sanitize_key( wp_unslash( $_POST['post_type'] ) ) : '';

			$allowed_post_types = array(
				'tf_hotel'     => array(
					'meta_key'    => 'tf_hotels_opt',
					'gallery_key' => 'gallery',
				),
				'tf_tours'     => array(
					'meta_key'    => 'tf_tours_opt',
					'gallery_key' => 'tour_gallery',
				),
				'tf_apartment' => array(
					'meta_key'    => 'tf_apartment_opt',
					'gallery_key' => 'apartment_gallery',
				),
			);

			if ( empty( $post_id ) || empty( $post_type ) || ! isset( $allowed_post_types[ $post_type ] ) ) {
				wp_die();
			}

			$post = get_post( $post_id );
			if ( empty( $post ) || $post_type !== $post->post_type ) {
				wp_die();
			}

			// Allow public access only to publicly readable published posts.
			if ( ! $this->tf_is_publicly_readable_archive_gallery_post( $post ) && ! current_user_can( 'read_post', $post_id ) ) {
				wp_die();
			}

			$meta_key    = $allowed_post_types[ $post_type ]['meta_key'];
			$gallery_key = $allowed_post_types[ $post_type ]['gallery_key'];
			$meta        = get_post_meta( $post_id, $meta_key, true );
			$gallery     = ( is_array( $meta ) && ! empty( $meta[ $gallery_key ] ) ) ? $meta[ $gallery_key ] : '';
			$gallery_ids = array_filter( array_map( 'absint', explode( ',', (string) $gallery ) ) );

			if ( empty( $gallery_ids ) ) {
				wp_die();
			}

			foreach ( $gallery_ids as $gallery_item_id ) {
				$image_url = wp_get_attachment_url( $gallery_item_id );
				if ( empty( $image_url ) ) {
					continue;
				}
				?>
				<img src="<?php echo esc_url( $image_url ); ?>" alt="" class="tf-popup-image">
			<?php
			}
			wp_die();
		}

	/**
	 * Validate whether post content can be shown to unauthenticated archive popup requests.
	 *
	 * @param WP_Post $post Post object.
	 * @return bool
	 */
	private function tf_is_publicly_readable_archive_gallery_post( $post ) {
		if ( empty( $post ) || 'publish' !== $post->post_status || post_password_required( $post ) ) {
			return false;
		}

		$post_type_object = get_post_type_object( $post->post_type );
		if ( empty( $post_type_object ) || empty( $post_type_object->publicly_queryable ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Whether the current visitor may see front-end data of a Tourfic listing.
	 *
	 * Public AJAX endpoints accept a post ID from the request; without this check they
	 * would render data of draft, private, scheduled or password-protected listings.
	 *
	 * @param int    $post_id   Listing ID from the request.
	 * @param string $post_type Expected Tourfic post type.
	 *
	 * @return bool
	 */
	public static function tf_can_view_listing( $post_id, $post_type ) {
		$post_id = absint( $post_id );
		$post    = $post_id ? get_post( $post_id ) : null;
		if ( empty( $post ) || $post_type !== $post->post_type ) {
			return false;
		}
		if ( 'publish' === $post->post_status && ! post_password_required( $post )
			&& ( ! function_exists( 'is_post_publicly_viewable' ) || is_post_publicly_viewable( $post ) ) ) {
			return true;
		}

		return current_user_can( 'read_post', $post_id );
	}


}
