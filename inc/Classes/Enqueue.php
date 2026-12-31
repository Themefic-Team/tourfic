<?php

namespace Tourfic\Classes;
defined( 'ABSPATH' ) || exit;

use Tourfic\Classes\Apartment\Apartment;
use Tourfic\Classes\Apartment\Pricing as ApartmentPricing;
use Tourfic\Classes\Helper;
use Tourfic\Classes\Hotel\Hotel;
use Tourfic\Classes\Hotel\Pricing as HotelPricing;
use Tourfic\Classes\Tour\Pricing as TourPricing;
use Tourfic\Classes\Car_Rental\Pricing as CarPricing;
use Tourfic\Classes\Tour\Tour;
use Tourfic\Classes\Room\Room;

class Enqueue {
	use \Tourfic\Traits\Singleton;

	protected $css_min;
	protected $js_min;

	public function __construct() {
		$this->css_min = ! empty( Helper::tfopt( 'css_min' ) ) ? '.min' : '';
		$this->js_min  = ! empty( Helper::tfopt( 'js_min' ) ) ? '.min' : '';	

		add_filter( 'wp_enqueue_scripts', array( $this, 'tf_dequeue_scripts' ), 9999 );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_dependencies' ), 1 );
		add_action( 'wp_enqueue_scripts', array( $this, 'tf_enqueue_scripts' ) );
		add_filter( 'pre_do_shortcode_tag', array( $this, 'shortcode_assets' ), 10, 2 );
		add_action( 'elementor/frontend/widget/before_render', array( $this, 'widget_assets' ) );
		add_action( 'elementor/editor/before_enqueue_scripts', array( $this, 'elementor_editor_scripts' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'register_admin_dependencies' ), 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'tf_enqueue_admin_scripts' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'tf_dequeue_theplus_script_on_settings_page' ), 9999 );
		add_action( 'enqueue_block_assets', array( $this, 'tf_enqueue_block_editor_iframe_styles' ) );

		add_action( 'admin_enqueue_scripts', array( $this, 'tf_options_admin_enqueue_scripts' ), 9 );
		add_action( 'wp_enqueue_scripts', array( $this, 'tf_options_wp_enqueue_scripts' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'tf_global_custom_css' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'tf_custom_css_conflicts_resolve' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'tf_required_taxonomies' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'tf_enqueue_upgrade_menu_style' ), 100 );
	}

	/**
	 * Register shared admin assets before companion plugins enqueue scripts.
	 *
	 * Registration keeps Free-only admin requests lightweight while allowing
	 * extensions to declare the dependency they consume.
	 *
	 * @return void
	 */
	public function register_admin_dependencies() {
		wp_register_style( 'notyf', TOURFIC_ASSETS_URL . 'app/libs/notyf/notyf.min.css', array(), TOURFIC_VERSION );
		wp_register_script( 'notyf', TOURFIC_ASSETS_URL . 'app/libs/notyf/notyf.min.js', array( 'jquery' ), TOURFIC_VERSION, true );
	}


	public function register_frontend_dependencies() {
		wp_register_style( 'tf-slick', TOURFIC_ASSETS_URL . 'app/libs/slick/slick.css', array(), TOURFIC_VERSION );
		wp_register_script( 'tf-slick', TOURFIC_ASSETS_URL . 'app/libs/slick/slick.min.js', array( 'jquery' ),
			(string) filemtime( TOURFIC_PATH . 'assets/app/libs/slick/slick.min.js' ), true );
	}

	public function shortcode_assets( $result, $tag ) {
		if ( 0 === strpos( $tag, 'tourfic_' ) ) { $this->tf_enqueue_scripts( true ); }
		return $result;
	}

	public function widget_assets( $widget ) {
		if ( preg_match( '/^(tf[-_]|tourfic|tft[-_]|travelfic)/', $widget->get_name() ) ) {
			$this->tf_enqueue_scripts( true );
		}
	}

	public function needs_frontend_assets() {
		$types = array( 'tf_hotel', 'tf_room', 'tf_tours', 'tf_apartment', 'tf_carrental' );
		$required = is_singular( $types ) || is_post_type_archive( $types )
			|| ( is_page() && in_array( get_page_template_slug( get_queried_object_id() ), array( 'tf-search', 'tf-wishlist' ), true ) );
		$object = get_queried_object();
		if ( is_tax() && $object && ! is_wp_error( $object ) ) {
			$taxonomy = get_taxonomy( $object->taxonomy );
			$required = $required || ( $taxonomy && array_intersect( $types, $taxonomy->object_type ) );
		}
		if ( is_singular() && ! $required ) {
			$post = get_queried_object();
			$required = $post instanceof \WP_Post && $this->content_uses_tourfic( $post->post_content );
			foreach ( array( '_elementor_data', '_bricks_page_content_2' ) as $key ) {
				$data = get_post_meta( get_queried_object_id(), $key, true );
				$data = is_string( $data ) ? json_decode( $data, true ) : $data;
				$required = $required || $this->builder_uses_tourfic( $data );
			}
		}
		return (bool) apply_filters( 'tourfic_frontend_assets_required', (bool) $required );
	}

	private function builder_uses_tourfic( $nodes ) {
		if ( ! is_array( $nodes ) ) { return false; }
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) { continue; }
			$name = $node['widgetType'] ?? $node['name'] ?? '';
			if ( is_string( $name ) && preg_match( '/^(tf[-_]|tourfic|tft[-_]|travelfic)/', $name ) ) { return true; }
			if ( $this->builder_uses_tourfic( $node['elements'] ?? array() ) ) { return true; }
		}
		return false;
	}

	private function content_uses_tourfic( $content, $depth = 0 ) {
		if ( $depth > 10 ) { return false; }
		if ( preg_match( '/\[tourfic_[a-z_]+(?:[\s\]\/])/', $content ) || has_block( 'tourfic', $content ) ) { return true; }
		foreach ( parse_blocks( $content ) as $block ) {
			if ( 0 === strpos( (string) $block['blockName'], 'tourfic/' ) ) { return true; }
			if ( 'core/block' === $block['blockName'] && ! empty( $block['attrs']['ref'] ) ) {
				$reusable = get_post( $block['attrs']['ref'] );
				if ( $reusable && $this->content_uses_tourfic( $reusable->post_content, $depth + 1 ) ) { return true; }
			}
			if ( ! empty( $block['innerBlocks'] ) && $this->content_uses_tourfic( serialize_blocks( $block['innerBlocks'] ), $depth + 1 ) ) { return true; }
		}
		return false;
	}

	/**
	 * Style the upgrade menu link and open it in a new tab.
	 *
	 * @return void
	 */
	public function tf_enqueue_upgrade_menu_style() {
		if ( defined( 'TF_PRO' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// WordPress trims the trailing slash from submenu URLs during registration.
		$selector = '#adminmenu #toplevel_page_tourfic_settings .wp-submenu a:is([href="https://tourfic.com/pricing"], [href="https://tourfic.com/pricing/"])';
		$css = $selector . ' {
			border-radius: 6px;
			background: #0e3dd8;
			color: #fff;
			text-align: center;
			font-size: 13px;
			font-weight: 600;
			line-height: 20px;
			margin: 8px;
		}
		' . $selector . ':hover,
		' . $selector . ':focus {
			background: #0a2b99;
			color: #fff;
			box-shadow: none;
		}
		' . $selector . ':focus-visible {
			outline: 2px solid #c9d4f7;
			outline-offset: 2px;
		}';

		wp_register_style( 'tourfic-upgrade-menu', false, array(), TOURFIC_VERSION );
		wp_enqueue_style( 'tourfic-upgrade-menu' );
		wp_add_inline_style( 'tourfic-upgrade-menu', $css );

		wp_enqueue_script( 'common' );
		wp_add_inline_script(
			'common',
			'document.addEventListener("DOMContentLoaded", function () {
				const link = document.querySelector(' . wp_json_encode( $selector ) . ');
				if (link) {
					link.href = "https://tourfic.com/pricing/";
					link.target = "_blank";
					link.rel = "noopener";
				}
			});'
		);
	}

	/**
	 * Ensure Tourfic admin styles are enqueued for the block editor iframe using
	 * the supported mechanism.
	 *
	 * WordPress' iframe-based editor warns when styles are injected into the
	 * iframe from the wrong context. Enqueueing the stylesheet on
	 * `enqueue_block_assets` allows WordPress to load it correctly.
	 */
	public function tf_enqueue_block_editor_iframe_styles() {
		if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || empty( $screen->post_type ) ) {
			return;
		}

		if ( method_exists( $screen, 'is_block_editor' ) && ! $screen->is_block_editor() ) {
			return;
		}

		$tourfic_post_types = array( 'tf_tours', 'tf_hotel', 'tf_room', 'tf_apartment', 'tf_carrental', 'tf_email_templates' );
		if ( ! in_array( $screen->post_type, $tourfic_post_types, true ) ) {
			return;
		}

		wp_enqueue_style( 'tf-admin', TOURFIC_ASSETS_ADMIN_URL . 'css/tourfic-admin.min.css', array(), TOURFIC_VERSION );
	}

	/**
	 * Dequeue frontend scripts to avoid conflict
	 * @since 1.0
	 */
	function tf_dequeue_scripts() {
		if ( ! wp_script_is( 'tourfic', 'enqueued' ) ) { return; }

		// Flatpickr
		wp_deregister_script( 'flatpickr' );
		wp_dequeue_script( 'flatpickr' );
		wp_deregister_style( 'flatpickr' );
		wp_dequeue_style( 'flatpickr' );
		// Fancybox
		wp_deregister_script( 'fancyBox' );
		wp_dequeue_script( 'fancyBox' );
		// Slick
		wp_deregister_style( 'slick' );
		wp_dequeue_style( 'slick' );
		wp_deregister_script( 'slick' );
		wp_dequeue_script( 'slick' );
	}

	/**
	 * Enqueue Frontend scripts
	 * @since 1.0
	 */
	function tf_enqueue_scripts( $required = false ) {
		if ( wp_script_is( 'tourfic', 'enqueued' ) || ( true !== $required && ! $this->needs_frontend_assets() ) ) { return; }
		$this->register_frontend_dependencies();
		$flatpickr_locale = ! empty( get_locale() ) ? get_locale() : 'en_US';
		$allowed_locale   = array( 'ar', 'bn_BD', 'de_DE', 'es_ES', 'fr_FR', 'hi_IN', 'it_IT', 'nl_NL', 'ru_RU', 'zh_CN' );	
		$tf_disable_services = ! empty( Helper::tfopt( 'disable-services' ) ) ? Helper::tfopt( 'disable-services' ) : [];
		$tf_services = [
			'apartment' => 'tf_apartment',
			'carrentals' => 'tf_carrental',
			'tour' => 'tf_tours',
			'hotel' => 'tf_hotel',
			'room' => 'tf_room'
		];

		$tax_post_type = '';
        if (is_tax()) {
            $taxonomy = get_queried_object();

            if ($taxonomy && !is_wp_error($taxonomy)) {
                $taxonomy_name = $taxonomy->taxonomy;

                // Retrieve the taxonomy object
                $taxonomy_obj = get_taxonomy($taxonomy_name);

                // Get the post types associated with the taxonomy
                if (!empty($taxonomy_obj->object_type)) {
                    $tax_post_type = $taxonomy_obj->object_type[0];
                }
            }
        }
	
		//Updated CSS
		wp_enqueue_style( 'tf-app-style', TOURFIC_ASSETS_URL . 'app/css/tourfic-style' . $this->css_min . '.css', null, TOURFIC_VERSION );
	
		foreach ($tf_services as $key => $post_type) {
			if (!in_array($key, $tf_disable_services) && (is_singular($post_type) || is_post_type_archive($post_type) || $post_type == $tax_post_type)) {
				wp_enqueue_style("tf-app-{$key}", TOURFIC_ASSETS_URL . "app/css/tourfic-{$key}" . $this->css_min . ".css", null, TOURFIC_VERSION);
			}
		}
		//is page template tf-search then enqueue room css
		if ( is_page() && get_page_template_slug( get_queried_object_id() ) == 'tf-search' ) {
			wp_enqueue_style( 'tf-app-room', TOURFIC_ASSETS_URL . 'app/css/tourfic-room' . $this->css_min . '.css', null, TOURFIC_VERSION );
		}

		/**
		 * Flatpickr
		 * v4.6.13
		 */
		wp_enqueue_style( 'tf-flatpickr', TOURFIC_ASSETS_URL . 'app/libs/flatpickr/flatpickr.min.css', '', TOURFIC_VERSION );
		// Bundled copy ignores element data-* configuration (see the header of flatpickr.min.js).
		wp_enqueue_script( 'tf-flatpickr', TOURFIC_ASSETS_URL . 'app/libs/flatpickr/flatpickr.min.js', array( 'jquery' ),
			(string) filemtime( TOURFIC_PATH . 'assets/app/libs/flatpickr/flatpickr.min.js' ), true );
		if ( in_array( $flatpickr_locale, $allowed_locale ) ) {
			wp_enqueue_script( 'tf-flatpickr-locale', TOURFIC_ASSETS_URL . 'app/libs/flatpickr/l10n/' . $flatpickr_locale . '.min.js', array( 'jquery' ), TOURFIC_VERSION, true );
		}

		/**
		 * Range Slider
		 */
		wp_enqueue_style( 'al-range-slider', TOURFIC_ASSETS_URL . 'app/libs/range-slider/al-range-slider.css', '', TOURFIC_VERSION );
		wp_enqueue_script( 'al-range-slider', TOURFIC_ASSETS_URL . 'app/libs/range-slider/al-range-slider.js', array( 'jquery' ), TOURFIC_VERSION, true );
		wp_enqueue_script( 'jquery-ui-autocomplete' );

		/**
		 * Fancybox
		 * v3.5.7
		 */
		wp_enqueue_style( 'tf-fancybox', TOURFIC_ASSETS_URL . 'app/libs/fancybox/jquery.fancybox.min.css', '', TOURFIC_VERSION );
		// Bundled copy only accepts data-src/data-type/data-fancybox and has hash off by default.
		wp_enqueue_script( 'tf-fancybox', TOURFIC_ASSETS_URL . 'app/libs/fancybox/jquery.fancybox.min.js', array( 'jquery' ),
			(string) filemtime( TOURFIC_PATH . 'assets/app/libs/fancybox/jquery.fancybox.min.js' ), true );
		// No hash auto-open and no document-wide [data-fancybox] handler: markup from post content
		// must not start a lightbox. Tourfic binds fancyBox to its own gallery elements instead.
		wp_add_inline_script(
			'tf-fancybox',
			'if(window.jQuery&&jQuery.fancybox){jQuery.fancybox.defaults.hash=false;jQuery(document).off("click.fb-start","[data-fancybox]").off("click.fb-start","[data-fancybox-trigger]");}'
		);
		
		/**
		 * Slick
		 * v1.8.1
		 */
		wp_enqueue_style( 'tf-slick', TOURFIC_ASSETS_URL . 'app/libs/slick/slick.css', '', TOURFIC_VERSION );
		wp_enqueue_script( 'tf-slick' );
		

		/**
		 * Font Awesome Free
		 * v5.15.4
		 */
		wp_enqueue_style( 'tf-fontawesome-4', TOURFIC_ASSETS_APP_URL . 'libs/font-awesome/fontawesome4/css/font-awesome.min.css', array(), TOURFIC_VERSION );
		wp_enqueue_style( 'tf-fontawesome-5', TOURFIC_ASSETS_APP_URL . 'libs/font-awesome/fontawesome5/css/all.min.css', array(), TOURFIC_VERSION );
		wp_enqueue_style( 'tf-fontawesome-6', TOURFIC_ASSETS_APP_URL . 'libs/font-awesome/fontawesome6/css/all.min.css', array(), TOURFIC_VERSION );

		/**
		 * Notyf
		 * v3.0
		 */
		wp_enqueue_style( 'notyf', TOURFIC_ASSETS_URL . 'app/libs/notyf/notyf.min.css', '', TOURFIC_VERSION );
		wp_enqueue_script( 'notyf', TOURFIC_ASSETS_URL . 'app/libs/notyf/notyf.min.js', array( 'jquery' ), TOURFIC_VERSION, true );

		/**
		 * Openstreet Map
		 * v1.9
		 */

		$tf_openstreet_map = ! empty( Helper::tfopt( 'google-page-option' ) ) ? Helper::tfopt( 'google-page-option' ) : "default";
		if ( $tf_openstreet_map == "default" ) {
			wp_enqueue_style( 'tf-leaflet', TOURFIC_ASSETS_APP_URL . 'libs/leaflet/leaflet.css', array(), '1.9' );
			wp_enqueue_script( 'tf-leaflet',  TOURFIC_ASSETS_APP_URL . 'libs/leaflet/leaflet.js', array( 'jquery' ), '1.9', true );
		}

		/**
		 * Google Map
		 */
		$tf_should_enqueue_google_map = 'googlemap' === $tf_openstreet_map;
		if ( is_singular( array( 'tf_hotel', 'tf_tours', 'tf_apartment', 'tf_carrental' ) ) ) {
			$tf_should_enqueue_google_map = false;
		}

		if ( $tf_should_enqueue_google_map ) {
			$tf_map_api_key = ! empty( Helper::tfopt( 'tf-googlemapapi' ) ) ? Helper::tfopt( 'tf-googlemapapi' ) : '';
			$tf_google_map_url = add_query_arg(
				array(
					'key'       => $tf_map_api_key,
					'libraries' => 'places',
					'loading'   => 'async',
				),
				'https://maps.googleapis.com/maps/api/js'
			);

			wp_enqueue_script( 'googleapis', $tf_google_map_url, array(), TOURFIC, true );
			wp_enqueue_script( 'markerclusterer', TOURFIC_ASSETS_URL . 'app/libs/markerclusterer.min.js', array(), TOURFIC, true );
			wp_enqueue_script('map-marker-label', TOURFIC_ASSETS_URL . 'app/libs/markerwithlabel.js', array(), TOURFIC, true);
		}

		/**
		 * Hotel Min and Max Price
		 */
		$hotel_min_max_price = HotelPricing::get_min_max_price_from_all_hotel();

		/**
		 * Tour Min and Max Price
		 */
		$tour_min_max_price = TourPricing::get_min_max_price_from_all_tour();

		/*
		 * Apartment Min and Max Price
		 */
		$tf_apartment_min_max_price = ApartmentPricing::get_min_max_price_from_all_apartment();

		/**
		 * Cars Min and Max Price
		 */
		$tf_car_min_max_price = tourfic_get_cars_min_max_price();
		
		/**
		 * Tour booking form
		 */
		global $post;
		$post_id   = ! empty( $post->ID ) ? $post->ID : '';
		$post_type = ! empty( $post->post_type ) ? $post->post_type : '';
		if ( $post_type == 'tf_hotel' && ! empty( $post_id ) && ! is_post_type_archive( 'tf_hotel' ) ) {
			$single_hotel_data = array();
			$meta = get_post_meta( $post_id, 'tf_hotels_opt', true );
			if( !empty($meta['map']) && Helper::tf_data_types($meta['map'])){
				$single_hotel_data['address'] = !empty( Helper::tf_data_types($meta['map'])['address'] ) ? Helper::tf_data_types($meta['map'])['address'] : '';
				$single_hotel_data['address_latitude'] = !empty( Helper::tf_data_types($meta['map'])['latitude'] ) ? Helper::tf_data_types($meta['map'])['latitude'] : '';
				$single_hotel_data['address_longitude'] = !empty( Helper::tf_data_types($meta['map'])['longitude'] ) ? Helper::tf_data_types($meta['map'])['longitude'] : '';
				$single_hotel_data['address_zoom'] = !empty( Helper::tf_data_types($meta['map'])['zoom'] ) ? Helper::tf_data_types($meta['map'])['zoom'] : '';
			}
		}

		if ( $post_type == 'tf_apartment' && ! empty( $post_id ) && ! is_post_type_archive( 'tf_apartment' ) ) {
			$single_apartment_data = array();
			$meta = get_post_meta( $post_id, 'tf_apartment_opt', true );

			if( !empty($meta['map']) && Helper::tf_data_types($meta['map'])){
				$single_apartment_data['address'] = !empty( Helper::tf_data_types($meta['map'])['address'] ) ? Helper::tf_data_types($meta['map'])['address'] : '';
				$single_apartment_data['address_latitude'] = !empty( Helper::tf_data_types($meta['map'])['latitude'] ) ? Helper::tf_data_types($meta['map'])['latitude'] : '';
				$single_apartment_data['address_longitude'] = !empty( Helper::tf_data_types($meta['map'])['longitude'] ) ? Helper::tf_data_types($meta['map'])['longitude'] : '';
				$single_apartment_data['address_zoom'] = !empty( Helper::tf_data_types($meta['map'])['zoom'] ) ? Helper::tf_data_types($meta['map'])['zoom'] : '';
			}
		}

		if ( $post_type == 'tf_carrental' && ! empty( $post_id ) && ! is_post_type_archive( 'tf_carrental' ) ) {
			$single_car_data = array();
			$meta = get_post_meta( $post_id, 'tf_carrental_opt', true );
			if( !empty($meta['map']) && Helper::tf_data_types($meta['map'])){
				$single_car_data['address'] = !empty( Helper::tf_data_types($meta['map'])['address'] ) ? Helper::tf_data_types($meta['map'])['address'] : '';

				$single_car_data['address_latitude'] = !empty( Helper::tf_data_types($meta['map'])['latitude'] ) ? Helper::tf_data_types($meta['map'])['latitude'] : '';
				$single_car_data['address_longitude'] = !empty( Helper::tf_data_types($meta['map'])['longitude'] ) ? Helper::tf_data_types($meta['map'])['longitude'] : '';
				$single_car_data['address_zoom'] = !empty( Helper::tf_data_types($meta['map'])['zoom'] ) ? Helper::tf_data_types($meta['map'])['zoom'] : '';

			}
		}
		if ( $post_type == 'tf_tours' && ! empty( $post_id ) && ! is_post_type_archive( 'tf_tours' ) ) {
			$single_tour_form_data = array();

			$meta                      = get_post_meta( $post_id, 'tf_tours_opt', true );
			if( !empty($meta['location']) && Helper::tf_data_types($meta['location'])){
				$single_tour_form_data['location'] = !empty( Helper::tf_data_types($meta['location'])['address'] ) ? Helper::tf_data_types($meta['location'])['address'] : '';

				$single_tour_form_data['location_latitude'] = !empty( Helper::tf_data_types($meta['location'])['latitude'] ) ? Helper::tf_data_types($meta['location'])['latitude'] : '';
				$single_tour_form_data['location_longitude'] = !empty( Helper::tf_data_types($meta['location'])['longitude'] ) ? Helper::tf_data_types($meta['location'])['longitude'] : '';
				$single_tour_form_data['location_zoom'] = !empty( Helper::tf_data_types($meta['location'])['zoom'] ) ? Helper::tf_data_types($meta['location'])['zoom'] : '';

			}

			$tf_tour_layout_conditions = ! empty( $meta['tf_single_tour_layout_opt'] ) ? $meta['tf_single_tour_layout_opt'] : 'global';
			if ( "single" == $tf_tour_layout_conditions ) {
				$tf_tour_single_template = ! empty( $meta['tf_single_tour_template'] ) ? $meta['tf_single_tour_template'] : 'design-1';
			}
			$tf_tour_global_template    = ! empty( Helper::tf_data_types( Helper::tfopt( 'tf-template' ) )['single-tour'] ) ? Helper::tf_data_types( Helper::tfopt( 'tf-template' ) )['single-tour'] : 'design-1';
			$tf_tour_selected_template  = ! empty( $tf_tour_single_template ) ? $tf_tour_single_template : $tf_tour_global_template;
			$pricing_rule               = ! empty( $meta['pricing'] ) ? $meta['pricing'] : '';
			$tour_date_format_for_users = ! empty( Helper::tfopt( "tf-date-format-for-users" ) ) ? Helper::tfopt( "tf-date-format-for-users" ) : "Y/m/d";

			$raw_tour_availability = $meta['tour_availability'] ?? '';
			if ( is_array( $raw_tour_availability ) ) {
				$tour_availability = $raw_tour_availability;
			} elseif ( is_string( $raw_tour_availability ) && $raw_tour_availability !== '' ) {
				$decoded = json_decode( $raw_tour_availability, true );
				$tour_availability = is_array( $decoded ) ? $decoded : [];
			} else {
				$tour_availability = [];
			}
			$core_tour_availability = array();
			$core_rule_keys          = array_flip( array( 'check_in', 'check_out', 'status' ) );
			foreach ( $tour_availability as $availability_key => $availability_rule ) {
				if ( is_array( $availability_rule ) ) {
					$core_tour_availability[ $availability_key ] = array_intersect_key( $availability_rule, $core_rule_keys );
				}
			}

			// Same Day Booking
			$disable_same_day = ! empty( $meta['disable_same_day'] ) ? $meta['disable_same_day'] : '';

			$tour_extras = apply_filters( 'tourfic_tour_extras_for_script', null, $post_id, $meta );

			$single_tour_form_data['tf_tour_selected_template'] = $tf_tour_selected_template;
			$single_tour_form_data['pricing_rule']              = $pricing_rule;
			$single_tour_form_data['first_day_of_week']         = ! empty( Helper::tfopt( "tf-week-day-flatpickr" ) ) ? Helper::tfopt( "tf-week-day-flatpickr" ) : 0;
			$single_tour_form_data['date_format']               = esc_html( $tour_date_format_for_users );
			$single_tour_form_data['flatpickr_locale']          = ! empty( get_locale() ) ? get_locale() : 'en_US';
			$single_tour_form_data['disable_same_day']          = $disable_same_day;
			$single_tour_form_data['tour_availability']         = $core_tour_availability;
			$single_tour_form_data['is_all_unavailable']        = Helper::is_all_unavailable( $core_tour_availability );
			$single_tour_form_data = apply_filters( 'tourfic_tour_form_data', $single_tour_form_data, $post_id, $meta );

		}

		$hotel_min_max_price = HotelPricing::instance($post_id)->get_min_max_price_from_all_hotel();
		$tour_min_max_price = TourPricing::instance($post_id)->get_min_max_price_from_all_tour();
		$tf_apartment_min_max_price = ApartmentPricing::instance($post_id)->get_min_max_price_from_all_apartment();
		// $tf_car_min_max_price = CarPricing::instance($post_id)->get_total_trips($post_id);

		/**
		 * Custom
		 */
		$tourfic_script_dependencies = array( 'jquery', 'tf-flatpickr', 'tf-slick', 'notyf' );
		if ( 'default' === $tf_openstreet_map ) {
			$tourfic_script_dependencies[] = 'tf-leaflet';
		}

		wp_enqueue_script(
			'tourfic',
			TOURFIC_ASSETS_APP_URL . 'js/tourfic-scripts' . $this->js_min . '.js',
			$tourfic_script_dependencies,
			(string) filemtime( TOURFIC_PATH . 'assets/app/js/tourfic-scripts' . $this->js_min . '.js' ),
			true
		);
		wp_localize_script( 'tourfic', 'tourficParams',
			array(
				'nonce'                  => wp_create_nonce( 'tf_ajax_nonce' ),
				'search_nonce'           => wp_create_nonce( 'tourfic_public_search' ),
				'ajax_url'               => admin_url( 'admin-ajax.php' ),
				'single'                 => is_single(),
				'body_classes'           => Helper::tf_templates_body_class(),
				'locations'              => Helper::get_terms_dropdown('hotel_location'),
				'apartment_locations'    => Helper::get_terms_dropdown('apartment_location'),
				'tour_destinations'      => Helper::get_terms_dropdown('tour_destination'),
				'car_locations'      	 => Helper::get_terms_dropdown('carrental_location'),
				'ajax_result_success'    => esc_html__( 'Refreshed Successfully!', 'tourfic' ),
				'wishlist_add'           => esc_html__( 'Adding to wishlist...', 'tourfic' ),
				'wishlist_added'         => esc_html__( 'Item added to wishlist.', 'tourfic' ),
				'wishlist_add_error'     => esc_html__( 'Failed to add in wishlist!', 'tourfic' ),
				'wishlist_removed'       => esc_html__( 'Item removed from wishlist', 'tourfic' ),
				'wishlist_remove_error'  => esc_html__( 'Failed to remove from wishlist!', 'tourfic' ),
				'booking_error' => esc_html__( 'Unable to complete this booking. Please check your selection and try again.', 'tourfic' ),
				'field_required'         => esc_html__( 'This field is required!', 'tourfic' ),
				'traveler_age_mismatch'  => esc_html__( 'The entered date of birth does not match the selected passenger type.', 'tourfic' ),
				'adult'                  => apply_filters( 'tourfic_hotel_adults_title_change', esc_html__( 'Adult', 'tourfic' ) ),
				'children'               => esc_html__( 'Children', 'tourfic' ),
				'infant'                 => esc_html__( 'Infant', 'tourfic' ),
				'room'                   => esc_html__( 'Room', 'tourfic' ),
				'sending_ques'           => esc_html__( 'Sending your question...', 'tourfic' ),
				'no_found'               => esc_html__( 'Not Found', 'tourfic' ),
				'no_room_found'  		 => esc_html__("No Room is selected from the backend, for this Hotel!", "tourfic"),
				'select_room'            => esc_html__( 'Please select a room.', 'tourfic' ),
				'tf_hotel_max_price'     => isset( $hotel_min_max_price ) ? $hotel_min_max_price['max'] : 0,
				'tf_hotel_min_price'     => isset( $hotel_min_max_price ) ? $hotel_min_max_price['min'] : 0,
				'tf_tour_max_price'      => isset( $tour_min_max_price ) ? $tour_min_max_price['max'] : '',
				'tf_tour_min_price'      => isset( $tour_min_max_price ) ? $tour_min_max_price['min'] : '',
				'itinerarayday'          => isset( $itinerarayday ) ? $itinerarayday : '',
				'itineraraymeter'        => isset( $itineraraymeter ) ? $itineraraymeter : '',
				'showxaxis'              => isset( $showxaxis ) ? $showxaxis : '',
				'showyaxis'              => isset( $showyaxis ) ? $showyaxis : '',
				'showlinegraph'          => isset( $showlinegraph ) ? $showlinegraph : '',
				'elevvationmode'         => isset( $elevvationmode ) ? $elevvationmode : '',
				'showitinerarychart'     => isset( $showitinerarychart ) ? $showitinerarychart : '',
				'showitinerarystatus'    => isset( $showitinerarystatus ) ? $showitinerarystatus : '',
				'date_hotel_search'      => Helper::tfopt( 'date_hotel_search' ),
				'date_tour_search'       => Helper::tfopt( 'date_tour_search' ),
				'date_apartment_search'  => Helper::tfopt( 'date_apartment_search' ),
				'location_car_search'  => Helper::tfopt( 'pick_drop_car_search' ),
				'date_car_search'  => Helper::tfopt( 'pick_drop_date_car_search' ),
				'tf_apartment_max_price' => isset( $tf_apartment_min_max_price ) ? $tf_apartment_min_max_price['max'] : 0,
				'tf_apartment_min_price' => isset( $tf_apartment_min_max_price ) ? $tf_apartment_min_max_price['min'] : 0,
				// first_day_of_week is read on every page by the shared flatpickr setup, not only on single tours.
				'tour_form_data'         => array_merge(
					array( 'first_day_of_week' => absint( Helper::tfopt( 'tf-week-day-flatpickr' ) ) ),
					isset( $single_tour_form_data ) ? $single_tour_form_data : array()
				),
				'traveler_compliance'   => function_exists( 'tourfic_tour_get_frontend_compliance_config' ) ? tourfic_tour_get_frontend_compliance_config() : array(),
				'hotel_archive_template' => Hotel::template(),
				'hotel_single_template' => $post_type == 'tf_hotel' ? Hotel::template('single', $post_id) : '',
				'tour_archive_template' => Tour::template(),
				'tour_single_template' => $post_type == 'tf_tours' ? Tour::template('single', $post_id) : '',
				'apartment_archive_template' => Apartment::template(),
				'apartment_single_template' => $post_type == 'tf_apartment' ? Apartment::template('single', $post_id) : '',
				'tf_hotel_date_required_msg' => esc_html__('Please select check in and check out date', 'tourfic'),
				'tf_tour_date_required_msg' => esc_html__('Please select a date', 'tourfic'),
				'tf_car_max_price' => isset( $tf_car_min_max_price['max'] ) ? $tf_car_min_max_price['max'] : 0,
				'tf_car_min_price' => isset( $tf_car_min_max_price['min'] ) ? $tf_car_min_max_price['min'] : 0,
				'tf_car_min_seat' =>  isset( $tf_car_min_max_price['min_seat'] ) ? $tf_car_min_max_price['min_seat'] : 0,
				'tf_car_max_seat' =>  isset( $tf_car_min_max_price['max_seat'] ) ? $tf_car_min_max_price['max_seat'] : 0,
				'map_marker_width' => !empty(Helper::tfopt( 'map_marker_width' )) ? Helper::tfopt( 'map_marker_width' ) : '35',
				'map_marker_height' => !empty(Helper::tfopt( 'map_marker_height' )) ? Helper::tfopt( 'map_marker_height' ) : '45',
				'single_hotel_data' => isset( $single_hotel_data ) ? $single_hotel_data : array(),
				'single_apartment_data' => isset( $single_apartment_data ) ? $single_apartment_data : array(),
				'single_car_data' => isset( $single_car_data ) ? $single_car_data : array(),
				'wc_currency_symbol' => function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol() ) : '',
				'wc_currency_pos' => get_option( 'woocommerce_currency_pos', 'left' ),
				'wc_price_num_decimals' => function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2,
				'wc_price_decimal_sep' => function_exists( 'wc_get_price_decimal_separator' ) ? wc_get_price_decimal_separator() : '.',
				'wc_price_thousand_sep' => function_exists( 'wc_get_price_thousand_separator' ) ? wc_get_price_thousand_separator() : ',',
				'car_mobile_button_hide' => esc_html__( 'Hide', 'tourfic' ),
				'car_mobile_button_book_now' => esc_html__( 'Book Now', 'tourfic' ),
				'car_location_required_msg' => esc_html__( 'Select Pickup & Dropoff Location', 'tourfic' ),
				'car_location_invalid_msg' => esc_html__(
					'Please select supported Pick-up and Drop-off locations from the suggestions.',
					'tourfic'
				),
				'car_pickup_location_invalid_msg' => esc_html__(
					'Please select a supported Pick-up location from the suggestions.',
					'tourfic'
				),
				'car_dropoff_location_invalid_msg' => esc_html__(
					'Please select a supported Drop-off location from the suggestions.',
					'tourfic'
				),
				'car_date_required_msg' => esc_html__( 'Select Pickup & Dropoff Date', 'tourfic' ),
				'open_street_map_text' => esc_html__( 'OpenStreetMap', 'tourfic' ),
				'required' => esc_html__( 'This field is required.', 'tourfic'),
				'fields_required_msg' => esc_html__( 'Fill up the all fields', 'tourfic'),
				'no_camera_msg' => esc_html__( 'No camera found', 'tourfic'),
				'package_unavailable_msg' => esc_html__( 'Selected package is unavailable for this date.', 'tourfic' ),
			)
		);


		/**
		 * Inline scripts
		 */
		// Get single tour meta data
		global $post;
		if ( ! is_404() && ! empty( $post ) && is_single() ) {
			$meta = ! empty( get_post_meta( $post->ID, 'tf_tours_opt', true ) ) ? get_post_meta( $post->ID, 'tf_tours_opt', true ) : '';
		}
		# Inline scripts
		$inline_scripts = '';
		// JS Start
		$inline_scripts .= '(function ($) { $(document).ready(function () {';

		// JS end
		$inline_scripts .= '}); })(jQuery);';

		// wp_add_inline_script( 'tourfic', $inline_scripts );

	}

	/**
	 * Enqueue Admin scripts
	 * @since 1.0
	 */
	function tf_enqueue_admin_scripts( $screen ) {
		/**
		 * Admin Dashboard CSS
		 */
		if ( $screen == 'index.php' ) {
			wp_enqueue_style( 'tf-admin-dashboard', TOURFIC_ASSETS_ADMIN_URL . 'css/tourfic-admin-dashboard.min.css', '', TOURFIC_VERSION );
		}

		/**
		 * Admin API CSS
		 */
		if ( is_string( $screen ) && false !== strpos( $screen, 'tourfic_api_docs' ) ) {
			wp_enqueue_style( 'tf-admin-api', TOURFIC_ASSETS_ADMIN_URL . 'css/tourfic-admin-api' . $this->css_min . '.css', '', TOURFIC_VERSION );

			wp_enqueue_script( 'tf-admin-api', TOURFIC_ASSETS_ADMIN_URL . 'js/tourfic-admin-api' . $this->js_min . '.js', array( 'jquery' ), TOURFIC_VERSION, true );

			wp_localize_script(
				'tf-admin-api',
				'tourficApiDocs',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'tf_api_nonce' ),
					'i18n'    => array(
						'noApiKeys'           => esc_html__( 'No API keys found for this user.', 'tourfic' ),
						'untitledKey'         => esc_html__( 'Untitled Key', 'tourfic' ),
						'unknown'             => esc_html__( 'unknown', 'tourfic' ),
						'apiKey'              => esc_html__( 'API Key:', 'tourfic' ),
						'saveApiKey'          => esc_html__( 'Copy this key now. It will not be shown again.', 'tourfic' ),
						'permissions'         => esc_html__( 'Permissions:', 'tourfic' ),
						'none'                => esc_html__( 'None', 'tourfic' ),
						'lastUsed'            => esc_html__( 'Last Used:', 'tourfic' ),
						'never'               => esc_html__( 'Never', 'tourfic' ),
						'created'             => esc_html__( 'Created:', 'tourfic' ),
						'unknownDate'         => esc_html__( 'Unknown', 'tourfic' ),
						'revoke'              => esc_html__( 'Revoke', 'tourfic' ),
						'unableGenerateKey'   => esc_html__( 'Unable to generate API key.', 'tourfic' ),
						'confirmRevoke'       => esc_html__( 'Revoke this API key?', 'tourfic' ),
						'unableRevokeKey'     => esc_html__( 'Unable to revoke API key.', 'tourfic' ),
						'copied'              => esc_html__( 'Copied!', 'tourfic' ),
						'copy'                => esc_html__( 'Copy', 'tourfic' ),
						'copyFailed'          => esc_html__( 'Failed to copy URL to clipboard.', 'tourfic' ),
						'expandGroup'         => esc_html__( 'Expand', 'tourfic' ),
						'collapseGroup'       => esc_html__( 'Collapse', 'tourfic' ),
						'expandGroupLabel'    => esc_html__( 'Expand endpoint group', 'tourfic' ),
						'collapseGroupLabel'  => esc_html__( 'Collapse endpoint group', 'tourfic' ),
					),
				)
			);
		}

		if ( ($screen == "widgets.php" && function_exists( 'is_woocommerce' )) || 
			$screen == 'tf_hotel_page_tf_export_hotels' ||
			$screen == 'tf_tours_page_tf_export_tours' ||
			$screen == 'tf_apartment_page_tf_export_apartments' ||
			$screen == 'tf_carrental_page_tf_export_cars') {

			$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ?: '.min';

			$assets_path = str_replace( array( 'http:', 'https:' ), '', WC()->plugin_url() ) . '/assets/';
			wp_register_script( 'select2', WC()->plugin_url() . '/assets/js/select2/select2.full' . $suffix . '.js', array( 'jquery' ), '4.0.3', true );
			wp_register_style( 'select2', WC()->plugin_url() . '/assets/css/select2.css', array(), WC_VERSION );

			wp_enqueue_script( 'select2' );
			wp_enqueue_style( 'select2' );

			$output = "
            (function($) {
                'use strict';
                jQuery(document).ready(function() { ";

			$output .= "$(document).on('tf_select2 widget-added widget-updated', function() {
                        jQuery('.tf-select2').each(function(){
                            if( !$(this).hasClass('select2-hidden-accessible') ){
                                $(this).select2({ width: '100%' });
                            }
                        });

                    });";

			$output .= "
                });
            })(jQuery);";

			wp_add_inline_script( 'select2', $output );

		}


	}

	/**
	 * Others Theme & Plugin Compatibility
	 *
	 * @since 2.9.27
	 */
	function tf_dequeue_theplus_script_on_settings_page( $screen ) {

		// The Plus Addons for Elementor Compatibility
		if ( "toplevel_page_tourfic_settings" == $screen && wp_script_is( 'theplus-admin-js-pro', 'enqueued' ) ) {
			wp_dequeue_script( 'theplus-admin-js-pro' );
			wp_deregister_script( 'theplus-admin-js-pro' );
		}

		//The Guido theme WP Listings Directory Compatibility
		if ( "toplevel_page_tourfic_settings" == $screen && wp_script_is( 'wp-listings-directory-custom-field', 'enqueued' ) ) {
			wp_dequeue_script( 'wp-listings-directory-custom-field' );
			wp_deregister_script( 'wp-listings-directory-custom-field' );
		}
		//The Easy Table of Contents Compatibility
		if ( "toplevel_page_tourfic_settings" == $screen && wp_script_is( 'cn_toc_admin_script', 'enqueued' ) ) {
			wp_dequeue_script( 'cn_toc_admin_script' );
			wp_deregister_script( 'cn_toc_admin_script' );
		}

		$get_screen = get_current_screen();
		global $wp_scripts;

		if ( ! empty( $get_screen ) ) {

			if ( $get_screen->base == "post" && ( $get_screen->id == "tf_hotel" || $get_screen->id == "tf_apartment" || $get_screen->id == "tf_tours" || $get_screen->id == "tf_carrental" || $get_screen->id == "tf_room" ) ) {

				if ( wp_script_is( 'give-admin-scripts', 'enqueued' ) ) {
					wp_dequeue_script( 'give-admin-scripts' );
					wp_deregister_script( 'give-admin-scripts' );
				}

				if ( wp_script_is( 'select2', 'enqueued' ) ) {

					wp_dequeue_script( 'select2' );
					wp_deregister_script( 'select2' );
				}

				if ( wp_script_is( 'acf-color-picker-alpha', 'enqueued' ) ) {

					$acf_script_handle = 'acf-color-picker-alpha';
					$acf_script_data   = $wp_scripts->registered[ $acf_script_handle ];

					wp_dequeue_script( $acf_script_handle );

					if ( isset( $acf_script_data ) ) {
						wp_enqueue_script( $acf_script_handle, $acf_script_data->src, $acf_script_data->deps, $acf_script_data->ver, true );
					}
				}

				if ( wp_script_is( 'revbuilder-utils', 'enqueued' ) ) {

					$rev_script_handle = 'revbuilder-utils';
					$rev_slider_script = $wp_scripts->registered[ $rev_script_handle ];

					wp_dequeue_script( $rev_script_handle );

					if ( isset( $rev_slider_script ) ) {

						wp_enqueue_script( $rev_script_handle, $rev_slider_script->src, $rev_slider_script->deps, $rev_slider_script->ver, true );
					}
				}

				if ( wp_script_is( 'wp-color-picker-alpha', 'enqueued' ) ) {

					$divi_script_handle = 'wp-color-picker-alpha';
					$divi_slider_script = $wp_scripts->registered[ $divi_script_handle ];

					wp_dequeue_script( $divi_script_handle );

					if ( isset( $divi_slider_script ) ) {

						wp_enqueue_script( $divi_script_handle, $divi_slider_script->src, $divi_slider_script->deps, $divi_slider_script->ver, true );
					}
				}
				
				if ( wp_script_is( 'cn_toc_admin_script', 'enqueued' ) ) {

					$easy_toc_script_handle = 'cn_toc_admin_script';
					$easy_toc_slider_script = $wp_scripts->registered[ $easy_toc_script_handle ];

					wp_dequeue_script( $easy_toc_script_handle );
					wp_deregister_script( $easy_toc_script_handle );

					if ( isset( $easy_toc_slider_script ) ) {

						wp_enqueue_script( $easy_toc_script_handle, $easy_toc_slider_script->src, $easy_toc_slider_script->deps, $easy_toc_slider_script->ver, true );
					}
				}
			}
		}
	}

	/**
	 * Admin Enqueue scripts
	 * @author Foysal
	 */
	public function tf_options_admin_enqueue_scripts( $screen ) {
		global $post_type;
		$tf_options_screens          = array(
			'toplevel_page_tourfic_settings',
			'tourfic-settings_page_tourfic_get_help',
			'tourfic-settings_page_tourfic_dashboard',
			'tourfic-settings_page_tourfic_shortcodes',
			'tourfic-vendor_page_tf_vendor_reports',
			'tourfic-vendor_page_tf_vendor_list',
			'tourfic-vendor_page_tf_vendor_commissions',
			'tourfic-vendor_page_tf_vendor_withdraw',
			'tf_hotel_page_tourfic-hotel-backend-booking',
			'tf_hotel_page_tourfic_hotel_enquiry',
			'tf_tours_page_tourfic-tour-backend-booking',
			'tf_tours_page_tourfic_tours_enquiry',
			'tf_tours_page_tourfic_tours_booking',
			'tf_hotel_page_tourfic_hotel_booking',
			'tf_apartment_page_tourfic_apartment_booking',
			'tf_carrental_page_tourfic_carrental_booking',
			'tf_apartment_page_tourfic-apartment-backend-booking',
			'tf_apartment_page_tourfic_apartment_enquiry',
			'tourfic-settings_page_tourfic-setup-wizard'
		);
		$tf_options_screens          = apply_filters( 'tourfic_admin_screen_ids', $tf_options_screens );
		$tf_options_post_type        = array( 'tf_hotel', 'tf_tours', 'tf_apartment', 'tf_email_templates', 'tf_carrental', 'tf_room' );
		$admin_date_format_for_users = ! empty( Helper::tfopt( "tf-date-format-for-users" ) ) ? Helper::tfopt( "tf-date-format-for-users" ) : "Y/m/d";

		if ( Helper::tf_is_woo_active() ) {
			if ( "tourfic-settings_page_tourfic_dashboard" == $screen ) {
				//Order Data Retrive
				$tf_old_order_limit = new \WC_Order_Query( array(
					'limit'   => - 1,
					'orderby' => 'date',
					'order'   => 'ASC',
					'return'  => 'ids',
				) );
				$order              = $tf_old_order_limit->get_orders();
				// Booking Month
				$tf_co1  = 0;
				$tf_co2  = 0;
				$tf_co3  = 0;
				$tf_co4  = 0;
				$tf_co5  = 0;
				$tf_co6  = 0;
				$tf_co7  = 0;
				$tf_co8  = 0;
				$tf_co9  = 0;
				$tf_co10 = 0;
				$tf_co11 = 0;
				$tf_co12 = 0;
				// Booking Cancel Month
				$tf_cr1  = 0;
				$tf_cr2  = 0;
				$tf_cr3  = 0;
				$tf_cr4  = 0;
				$tf_cr5  = 0;
				$tf_cr6  = 0;
				$tf_cr7  = 0;
				$tf_cr8  = 0;
				$tf_cr9  = 0;
				$tf_cr10 = 0;
				$tf_cr11 = 0;
				$tf_cr12 = 0;
				foreach ( $order as $item_id => $item ) {
					$itemmeta         = wc_get_order( $item );
					$tf_ordering_date = $itemmeta->get_date_created();
					if ( $tf_ordering_date->date( 'n-y' ) == '1-' . gmdate( 'y' ) ) {
						if ( "completed" == $itemmeta->get_status() ) {
							$tf_co1 += 1;
						}
						if ( "cancelled" == $itemmeta->get_status() || "refunded" == $itemmeta->get_status() ) {
							$tf_cr1 += 1;
						}
					}
					if ( $tf_ordering_date->date( 'n-y' ) == '2-' . gmdate( 'y' ) ) {
						if ( "completed" == $itemmeta->get_status() ) {
							$tf_co2 += 1;
						}
						if ( "cancelled" == $itemmeta->get_status() || "refunded" == $itemmeta->get_status() ) {
							$tf_cr2 += 1;
						}
					}
					if ( $tf_ordering_date->date( 'n-y' ) == '3-' . gmdate( 'y' ) ) {
						if ( "completed" == $itemmeta->get_status() ) {
							$tf_co3 += 1;
						}
						if ( "cancelled" == $itemmeta->get_status() || "refunded" == $itemmeta->get_status() ) {
							$tf_cr3 += 1;
						}
					}
					if ( $tf_ordering_date->date( 'n-y' ) == '4-' . gmdate( 'y' ) ) {
						if ( "completed" == $itemmeta->get_status() ) {
							$tf_co4 += 1;
						}
						if ( "cancelled" == $itemmeta->get_status() || "refunded" == $itemmeta->get_status() ) {
							$tf_cr4 += 1;
						}
					}
					if ( $tf_ordering_date->date( 'n-y' ) == '5-' . gmdate( 'y' ) ) {
						if ( "completed" == $itemmeta->get_status() ) {
							$tf_co5 += 1;
						}
						if ( "cancelled" == $itemmeta->get_status() || "refunded" == $itemmeta->get_status() ) {
							$tf_cr5 += 1;
						}
					}
					if ( $tf_ordering_date->date( 'n-y' ) == '6-' . gmdate( 'y' ) ) {
						if ( "completed" == $itemmeta->get_status() ) {
							$tf_co6 += 1;
						}
						if ( "cancelled" == $itemmeta->get_status() || "refunded" == $itemmeta->get_status() ) {
							$tf_cr6 += 1;
						}
					}
					if ( $tf_ordering_date->date( 'n-y' ) == '7-' . gmdate( 'y' ) ) {
						if ( "completed" == $itemmeta->get_status() ) {
							$tf_co7 += 1;
						}
						if ( "cancelled" == $itemmeta->get_status() || "refunded" == $itemmeta->get_status() ) {
							$tf_cr7 += 1;
						}
					}
					if ( $tf_ordering_date->date( 'n-y' ) == '8-' . gmdate( 'y' ) ) {
						if ( "completed" == $itemmeta->get_status() ) {
							$tf_co8 += 1;
						}
						if ( "cancelled" == $itemmeta->get_status() || "refunded" == $itemmeta->get_status() ) {
							$tf_cr8 += 1;
						}
					}
					if ( $tf_ordering_date->date( 'n-y' ) == '9-' . gmdate( 'y' ) ) {
						if ( "completed" == $itemmeta->get_status() ) {
							$tf_co9 += 1;
						}
						if ( "cancelled" == $itemmeta->get_status() || "refunded" == $itemmeta->get_status() ) {
							$tf_cr9 += 1;
						}
					}
					if ( $tf_ordering_date->date( 'n-y' ) == '10-' . gmdate( 'y' ) ) {
						if ( "completed" == $itemmeta->get_status() ) {
							$tf_co10 += 1;
						}
						if ( "cancelled" == $itemmeta->get_status() || "refunded" == $itemmeta->get_status() ) {
							$tf_cr10 += 1;
						}
					}
					if ( $tf_ordering_date->date( 'n-y' ) == '11-' . gmdate( 'y' ) ) {
						if ( "completed" == $itemmeta->get_status() ) {
							$tf_co11 += 1;
						}
						if ( "cancelled" == $itemmeta->get_status() || "refunded" == $itemmeta->get_status() ) {
							$tf_cr11 += 1;
						}
					}
					if ( $tf_ordering_date->date( 'n-y' ) == '12-' . gmdate( 'y' ) ) {
						if ( "completed" == $itemmeta->get_status() ) {
							$tf_co12 += 1;
						}
						if ( "cancelled" == $itemmeta->get_status() || "refunded" == $itemmeta->get_status() ) {
							$tf_cr12 += 1;
						}
					}
				}
				$tf_complete_orders = [ $tf_co1, $tf_co2, $tf_co3, $tf_co4, $tf_co5, $tf_co6, $tf_co7, $tf_co8, $tf_co9, $tf_co10, $tf_co11, $tf_co12 ];
				$tf_cancel_orders   = [ $tf_cr1, $tf_cr2, $tf_cr3, $tf_cr4, $tf_cr5, $tf_cr6, $tf_cr7, $tf_cr8, $tf_cr9, $tf_cr10, $tf_cr11, $tf_cr12 ];
				$tf_chart_enable    = 1;
			}
		}

		$travelfic_toolkit_active_plugins = [];
		if ( ! is_plugin_active( 'travelfic-toolkit/travelfic-toolkit.php' ) ) {
			$travelfic_toolkit_active_plugins[] = "travelfic-toolkit";
		}

		$current_active_theme = ! empty( get_option( 'stylesheet' ) ) ? get_option( 'stylesheet' ) : '';


		//Color-Picker Css
		if ( in_array( $screen, $tf_options_screens ) || in_array( $post_type, $tf_options_post_type ) ) {
			wp_enqueue_style( 'notyf' );
			wp_enqueue_script( 'notyf' );

			wp_enqueue_style( 'tf-admin', TOURFIC_ASSETS_ADMIN_URL . 'css/tourfic-admin.min.css', '', TOURFIC_VERSION );

			wp_enqueue_style( 'tf-admin-jquery-confirm', TOURFIC_ASSETS_APP_URL . 'libs/jq-confirm/jquery-confirm.min.css', '', TOURFIC_VERSION );
			wp_enqueue_script( 'tf-admin-jquery-confirm', TOURFIC_ASSETS_APP_URL . 'libs/jq-confirm/jquery-confirm.min.js', array( 'jquery' ), TOURFIC_VERSION, true );
			
			wp_enqueue_style( 'tf-fontawesome-4', TOURFIC_ASSETS_APP_URL . 'libs/font-awesome/fontawesome4/css/font-awesome.min.css', array(), TOURFIC_VERSION );
			wp_enqueue_style( 'tf-fontawesome-5', TOURFIC_ASSETS_APP_URL . 'libs/font-awesome/fontawesome5/css/all.min.css', array(), TOURFIC_VERSION );
			wp_enqueue_style( 'tf-fontawesome-6', TOURFIC_ASSETS_APP_URL . 'libs/font-awesome/fontawesome6/css/all.min.css', array(), TOURFIC_VERSION );
			wp_enqueue_style( 'tf-remixicon', TOURFIC_ASSETS_APP_URL . 'libs/remixicon/remixicon.css', array(), TOURFIC_VERSION );

			wp_enqueue_style( 'tf-select2', TOURFIC_ASSETS_APP_URL . 'libs/select2/select2.min.css', array(), TOURFIC_VERSION );
			wp_enqueue_script( 'tf-select2', TOURFIC_ASSETS_APP_URL . 'libs/select2/select2.min.js', array( 'jquery' ), TOURFIC_VERSION, true );

			wp_enqueue_style( 'tf-flatpickr', TOURFIC_ASSETS_APP_URL . 'libs/flatpickr/flatpickr.min.css', array(), TOURFIC_VERSION );

			wp_enqueue_style( 'wp-color-picker' );
		}

		//Js
		if ( in_array( $screen, $tf_options_screens ) || in_array( $post_type, $tf_options_post_type ) ) {

			//date format
			$date_format_change = ! empty( Helper::tfopt( "tf-date-format-for-users" ) ) ? Helper::tfopt( "tf-date-format-for-users" ) : "Y/m/d";

			wp_enqueue_script( 'tf-fullcalender', TOURFIC_ASSETS_ADMIN_URL . 'js/lib/fullcalender.min.js', array( 'jquery' ), TOURFIC_VERSION, true );

			wp_enqueue_script( 'tf-admin', TOURFIC_ASSETS_ADMIN_URL . 'js/tourfic-admin-scripts'. $this->js_min .'.js', array( 'jquery', 'wp-data', 'wp-editor', 'wp-edit-post', 'notyf' ),
				(string) filemtime( TOURFIC_PATH . 'assets/admin/js/tourfic-admin-scripts' . $this->js_min . '.js' ), true );
			wp_localize_script( 'tf-admin', 'tourficAdminParams',
				array(
					'tf_nonce'                         => wp_create_nonce( 'updates' ),
					'month_reports_nonce'              => wp_create_nonce( 'tourfic_month_reports' ),
					'insert_category_nonce'            => wp_create_nonce( 'tourfic_insert_category_data' ),
					'delete_category_nonce'            => wp_create_nonce( 'tourfic_delete_category_data' ),
					'insert_post_nonce'                => wp_create_nonce( 'tourfic_insert_post_data' ),
					'ajax_url'                         => admin_url( 'admin-ajax.php' ),
					'toolkit_page_url'                 => admin_url( 'admin.php?page=travelfic-template-list&tourfic_setup=1' ),
					'is_travelfic_toolkit_active'      => $travelfic_toolkit_active_plugins,
					'current_active_theme'             => $current_active_theme,
					'deleting_old_review_fields'       => esc_html__( 'Deleting old review fields...', 'tourfic' ),
					'deleting_room_order_ids'          => esc_html__( 'Deleting order ids...', 'tourfic' ),
					'tour_location_required'           => esc_html__( 'Tour Location is a required field!', 'tourfic' ),
					'hotel_location_required'          => esc_html__( 'Hotel Location is a required field!', 'tourfic' ),
					'apartment_location_required'      => esc_html__( 'Apartment Location is a required field!', 'tourfic' ),
					'installing'                       => esc_html__( 'Installing...', 'tourfic' ),
					'activating'                       => esc_html__( 'Activating...', 'tourfic' ),
					'installed'                        => esc_html__( 'Installed', 'tourfic' ),
					'activated'                        => esc_html__( 'Activated', 'tourfic' ),
					'install_failed'                   => esc_html__( 'Install failed', 'tourfic' ),
					'setting_search_no_result'         => esc_html__( 'No result found!', 'tourfic' ),
					'setting_exporting_text'           => esc_html__('Exporting...', 'tourfic'),
					'setting_export_text'              => esc_html__('Export','tourfic'),
					/* translators: %s: strong tag */
					'max_input_vars_notice'            => sprintf( esc_html__( 'WARNING: If you are having trouble saving your settings, please increase the %1$s "PHP Max Input Vars" %2$s value to save all settings.', 'tourfic' ), '<strong>', '</strong>' ),
					'is_woo_not_active'                => ( ! file_exists( WP_PLUGIN_DIR . '/woocommerce/woocommerce.php' ) || ! is_plugin_active( 'woocommerce/woocommerce.php' ) ),
					'date_format_change_backend'       => $date_format_change,
					'no_data_found_with_id'            => esc_html__( 'No results found, with this ID', 'tourfic' ),
					'i18n'                             => array(
						'no_services_selected' => esc_html__( 'Please select at least one service.', 'tourfic' ),
					),
				)
			);

			wp_enqueue_script( 'Chart-js',  TOURFIC_ASSETS_APP_URL . 'libs/chart/chart.js', array( 'jquery' ), '2.6.0', true );
			wp_enqueue_script( 'tf-flatpickr', TOURFIC_ASSETS_APP_URL . 'libs/flatpickr/flatpickr.min.js', array( 'jquery' ), (string) filemtime( TOURFIC_PATH . 'assets/app/libs/flatpickr/flatpickr.min.js' ), true );

			$tf_google_map = apply_filters( 'tourfic_map_provider', 'default' );
			if ( $tf_google_map != "googlemap" ) {
				wp_enqueue_script( 'tf-leaflet',  TOURFIC_ASSETS_APP_URL . 'libs/leaflet/leaflet.js', array( 'jquery' ), '1.9', true );
				wp_enqueue_style( 'tf-leaflet', TOURFIC_ASSETS_APP_URL . 'libs/leaflet/leaflet.css', array(), '1.9' );
			}
			wp_enqueue_script( 'jquery-ui-autocomplete' );

			if ( ! wp_script_is( 'jquery-ui-sortable' ) ) {
				wp_enqueue_script( 'jquery-ui-sortable' );
			}
			wp_enqueue_media();
			wp_enqueue_editor();

			wp_dequeue_script('wp-color-picker');
			wp_enqueue_script( 'wp-color-picker' );
		}

		$tf_google_map = apply_filters( 'tourfic_map_provider', 'default' );
		wp_localize_script( 'tf-admin', 'tourficOptions', array(
			'ajax_url'             => admin_url( 'admin-ajax.php' ),
			'nonce'                => wp_create_nonce( 'tf_options_nonce' ),
			'gmaps'                => $tf_google_map,
			'tf_complete_order'    => isset( $tf_complete_orders ) ? $tf_complete_orders : '',
			'tf_cancel_orders'     => isset( $tf_cancel_orders ) ? $tf_cancel_orders : '',
			'tf_chart_enable'      => isset( $tf_chart_enable ) ? $tf_chart_enable : '',
			'tf_admin_date_format' => $admin_date_format_for_users,
			'swal_reset_title_text'			   => esc_html__( 'Are you sure you want to reset all settings?', 'tourfic' ),
			'swal_reset_other_text'			   => esc_html__( 'You won\'t be able to retrive this settings, again!', 'tourfic' ),
			'swal_reset_btn_text'			   => esc_html__( 'Confirm', 'tourfic' ),
			'tf_export_import_msg' => array(
				'imported'       => esc_html__( 'Imported successfully!', 'tourfic' ),
				'import_confirm' => esc_html__( 'Are you sure you want to import this data?', 'tourfic' ),
				'import_empty'   => esc_html__( 'Import Data cannot be empty!', 'tourfic' ),
			),
			'months' => [
				__( 'January', 'tourfic' ),
				__( 'February', 'tourfic' ),
				__( 'March', 'tourfic' ),
				__( 'April', 'tourfic' ),
				__( 'May', 'tourfic' ),
				__( 'June', 'tourfic' ),
				__( 'July', 'tourfic' ),
				__( 'August', 'tourfic' ),
				__( 'September', 'tourfic' ),
				__( 'October', 'tourfic' ),
				__( 'November', 'tourfic' ),
				__( 'December', 'tourfic' ),
			],
			'completed' => __( 'Completed Booking', 'tourfic' ),
			'cancelled' => __( 'Cancelled Booking', 'tourfic' ),
		));
	}

	/**
	 * Dequeue scripts
	 */
	public function tf_options_admin_dequeue_scripts( $screen ) {
		global $post_type;
		$tf_options_post_type = array( 'tf_hotel', 'tf_tours', 'tf_apartment' );

		if ( $screen == 'toplevel_page_tourfic_settings' || in_array( $post_type, $tf_options_post_type ) ) {
			wp_dequeue_script( 'theplus-admin-js-pro' );
		}
	}

	/**
	 * Enqueue scripts
	 * @author Foysal
	 */
	public function tf_options_wp_enqueue_scripts() {
		wp_enqueue_style( 'tf-fontawesome-4', TOURFIC_ASSETS_APP_URL . 'libs/font-awesome/fontawesome4/css/font-awesome.min.css', array(), TOURFIC_VERSION );
		wp_enqueue_style( 'tf-fontawesome-5', TOURFIC_ASSETS_APP_URL . 'libs/font-awesome/fontawesome5/css/all.min.css', array(), TOURFIC_VERSION );
		wp_enqueue_style( 'tf-fontawesome-6', TOURFIC_ASSETS_APP_URL . 'libs/font-awesome/fontawesome6/css/all.min.css', array(), TOURFIC_VERSION );
		wp_enqueue_style( 'tf-remixicon', TOURFIC_ASSETS_APP_URL . 'libs/remixicon/remixicon.css', array(), TOURFIC_VERSION );
	}

	/**
	 * Enqueue Global CSS
	 * @author Mofazzal
	*/
	public function tf_global_custom_css() {

		$color_palette_template = ! empty( Helper::tfopt( 'color-palette-template' ) ) ? Helper::tfopt( 'color-palette-template' ) : 'design-1';
		if ( ! in_array( $color_palette_template, array( 'design-1', 'design-2', 'design-3', 'design-4', 'custom' ), true ) ) {
			$color_palette_template = 'design-1';
		}

		$tf_container = Helper::tfopt( 'tf-container' );
		if ( ! in_array( $tf_container, array( 'boxed', 'full-width' ), true ) ) {
			$tf_container = 'boxed';
		}

		$tf_container_width = absint( Helper::tfopt( 'tf-container-width' ) );
		$tf_container_width = $tf_container_width ? min( 1920, max( 770, $tf_container_width ) ) : 1280;
		$tf_container_width = $tf_container_width . 'px';

		$design_default = [
			'design-1' => [
				'brand' => array(
					'default' => '#0E3DD8',
					'dark' => '#0A2B99',
					'lite' => '#C9D4F7',
				),
				'text'  => array(
					'heading' => '#1C2130',
					'paragraph' => '#494D59',
					'lite' => '#F3F5FD',
				),
				'border'  => array(
					'default' => '#16275F',
					'lite' => '#D1D7EE',
				),
				'filling'  => array(
					'background' => '#ffffff',
					'foreground' => '#F5F7FF',
				),
			],
			'design-2' => [
				'brand'  => array(
					'default' => '#B58E53',
					'dark' => '#917242',
					'lite' => '#FAEEDC',
				),
				'text'  => array(
					'heading' => '#30281C',
					'paragraph' => '#595349',
					'lite' => '#FDF9F3',
				),
				'border'  => array(
					'default' => '#5F4216',
					'lite' => '#EEE2D1',
				),
				'filling'  => array(
					'background' => '#ffffff',
					'foreground' => '#FDF9F3',
				),
			],
			'design-3' => [
				'brand'  => array(
					'default' => '#F97415',
					'dark' => '#C75605',
					'lite' => '#FDDCC3',
				),
				'text'  => array(
					'heading' => '#30241C',
					'paragraph' => '#595049',
					'lite' => '#FDF7F3',
				),
				'border'  => array(
					'default' => '#5F3416',
					'lite' => '#EEDDD1',
				),
				'filling'  => array(
					'background' => '#ffffff',
					'foreground' => '#FFF9F5',
				),
			],
			'design-4' => [
				'brand'  => array(
					'default' => '#003061',
					'dark' => '#002952',
					'lite' => '#C2E0FF',
				),
				'text'  => array(
					'heading' => '#1C2630',
					'paragraph' => '#495159',
					'lite' => '#F3F8FD',
				),
				'border'  => array(
					'default' => '#163A5F',
					'lite' => '#D1DFEE',
				),
				'filling'  => array(
					'background' => '#ffffff',
					'foreground' => '#F5FAFF',
				),
			],
			'custom' => []
		];

		foreach ( $design_default as $key => $value ) {
			if('custom' !== $key && $color_palette_template === $key){
				
				$tf_key_split = explode('-', $key);
				$tf_id = end($tf_key_split);
				$tf_brand_data = ! empty( Helper::tf_data_types( Helper::tfopt( "tf-d{$tf_id}-brand" ) ) ) ? Helper::tf_data_types( Helper::tfopt( "tf-d{$tf_id}-brand" ) ) : [];
				$tf_text_data = ! empty( Helper::tf_data_types( Helper::tfopt( "tf-d{$tf_id}-text" ) ) ) ? Helper::tf_data_types( Helper::tfopt( "tf-d{$tf_id}-text" ) ) : [];
				$tf_border_data = ! empty( Helper::tf_data_types( Helper::tfopt( "tf-d{$tf_id}-border" ) ) ) ? Helper::tf_data_types( Helper::tfopt( "tf-d{$tf_id}-border" ) ) : [];
				$tf_filling_data = ! empty( Helper::tf_data_types( Helper::tfopt( "tf-d{$tf_id}-filling" ) ) ) ? Helper::tf_data_types( Helper::tfopt( "tf-d{$tf_id}-filling" ) ) : [];

				$tf_brand_default      = $this->sanitize_css_color( $tf_brand_data['default'] ?? '', $value['brand']['default'] );
				$tf_brand_dark         = $this->sanitize_css_color( $tf_brand_data['dark'] ?? '', $value['brand']['dark'] );
				$tf_brand_lite         = $this->sanitize_css_color( $tf_brand_data['lite'] ?? '', $value['brand']['lite'] );
				$tf_text_heading       = $this->sanitize_css_color( $tf_text_data['heading'] ?? '', $value['text']['heading'] );
				$tf_text_paragraph     = $this->sanitize_css_color( $tf_text_data['paragraph'] ?? '', $value['text']['paragraph'] );
				$tf_text_lite          = $this->sanitize_css_color( $tf_text_data['lite'] ?? '', $value['text']['lite'] );
				$tf_border_default     = $this->sanitize_css_color( $tf_border_data['default'] ?? '', $value['border']['default'] );
				$tf_border_lite        = $this->sanitize_css_color( $tf_border_data['lite'] ?? '', $value['border']['lite'] );
				$tf_filling_background = $this->sanitize_css_color( $tf_filling_data['background'] ?? '', $value['filling']['background'] );
				$tf_filling_foreground = $this->sanitize_css_color( $tf_filling_data['foreground'] ?? '', $value['filling']['foreground'] );
				
			}else if('custom' === $key && $color_palette_template === $key){
				$tf_brand_data = ! empty( Helper::tf_data_types( Helper::tfopt( "tf-{$key}-brand" ) ) ) ? Helper::tf_data_types( Helper::tfopt( "tf-{$key}-brand" ) ) : [];
				$tf_text_data = ! empty( Helper::tf_data_types( Helper::tfopt( "tf-{$key}-text" ) ) ) ? Helper::tf_data_types( Helper::tfopt( "tf-{$key}-text" ) ) : [];
				$tf_border_data = ! empty( Helper::tf_data_types( Helper::tfopt( "tf-{$key}-border" ) ) ) ? Helper::tf_data_types( Helper::tfopt( "tf-{$key}-border" ) ) : [];
				$tf_filling_data = ! empty( Helper::tf_data_types( Helper::tfopt( "tf-{$key}-filling" ) ) ) ? Helper::tf_data_types( Helper::tfopt( "tf-{$key}-filling" ) ) : [];

				$custom_defaults       = $design_default['design-1'];
				$tf_brand_default      = $this->sanitize_css_color( $tf_brand_data['default'] ?? '', $custom_defaults['brand']['default'] );
				$tf_brand_dark         = $this->sanitize_css_color( $tf_brand_data['dark'] ?? '', $custom_defaults['brand']['dark'] );
				$tf_brand_lite         = $this->sanitize_css_color( $tf_brand_data['lite'] ?? '', $custom_defaults['brand']['lite'] );
				$tf_text_heading       = $this->sanitize_css_color( $tf_text_data['heading'] ?? '', $custom_defaults['text']['heading'] );
				$tf_text_paragraph     = $this->sanitize_css_color( $tf_text_data['paragraph'] ?? '', $custom_defaults['text']['paragraph'] );
				$tf_text_lite          = $this->sanitize_css_color( $tf_text_data['lite'] ?? '', $custom_defaults['text']['lite'] );
				$tf_border_default     = $this->sanitize_css_color( $tf_border_data['default'] ?? '', $custom_defaults['border']['default'] );
				$tf_border_lite        = $this->sanitize_css_color( $tf_border_data['lite'] ?? '', $custom_defaults['border']['lite'] );
				$tf_filling_background = $this->sanitize_css_color( $tf_filling_data['background'] ?? '', $custom_defaults['filling']['background'] );
				$tf_filling_foreground = $this->sanitize_css_color( $tf_filling_data['foreground'] ?? '', $custom_defaults['filling']['foreground'] );
			}
		}

		if ( 'full-width' === $tf_container ) {
			$tf_container_width = '100%';
		}

		$base_font_size = $this->sanitize_css_length( apply_filters( 'tourfic_base_font_size', '16px' ), '16px' );
		$output = "
			:root {
				--tf-primary: {$tf_brand_default};
				--tf-brand-dark: {$tf_brand_dark};
				--tf-brand-lite: {$tf_brand_lite};
				--tf-text-heading: {$tf_text_heading};
				--tf-text-paragraph: {$tf_text_paragraph};
				--tf-text-lite: {$tf_text_lite};
				--tf-border-default: {$tf_border_default};
				--tf-border-lite: {$tf_border_lite};
				--tf-filling-background: {$tf_filling_background};
				--tf-filling-foreground: {$tf_filling_foreground};
				--tf-base-font-size: {$base_font_size};
				--tf-container-width: {$tf_container_width};
			}
		";

		if ( wp_style_is( 'tf-app-style', 'enqueued' ) ) {
			wp_add_inline_style( 'tf-app-style', apply_filters( 'tourfic-global-css', $output ) );
		}
	}

	/**
	 * Validate a CSS color token and fall back to a trusted preset.
	 *
	 * @param mixed  $color    Candidate color.
	 * @param string $fallback Trusted fallback color.
	 * @return string
	 */
	private function sanitize_css_color( $color, $fallback ) {
		$color = is_string( $color ) ? sanitize_hex_color( $color ) : null;

		return $color ?: $fallback;
	}

	/**
	 * Validate a bounded positive CSS length.
	 *
	 * @param mixed  $length   Candidate CSS length.
	 * @param string $fallback Trusted fallback length.
	 * @return string
	 */
	private function sanitize_css_length( $length, $fallback ) {
		if ( ! is_string( $length ) || ! preg_match( '/\\A(\\d+(?:\\.\\d+)?)(px|rem|em)\\z/i', trim( $length ), $matches ) ) {
			return $fallback;
		}

		$value = (float) $matches[1];
		if ( 0 >= $value || 200 < $value ) {
			return $fallback;
		}

		return $matches[1] . strtolower( $matches[2] );
	}

	public function tf_custom_css_conflicts_resolve() {
		$output = '';

		if( wp_get_theme() && wp_get_theme()->get( 'TextDomain' ) === 'hello-elementor' ) {
			$output .= '
			.flatpickr-months .flatpickr-current-month {
				display: flex;
				gap: 8px;
			}
			';
		}

		if (wp_style_is('tf-app-style', 'enqueued')) {
			wp_add_inline_style('tf-app-style', apply_filters('tourfic-custom-css-conflict-resolve', $output));
		}
	}

	function tf_required_taxonomies( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ) ) ) {
			return;
		}

		global $post_type;

		$tf_is_gutenberg_active = Helper::tf_is_gutenberg_active();

		$default_post_types = array(
			'tf_hotel'     => array(
				'hotel_location' => array(
					'message' => esc_html__( 'Please select a location before publishing this hotel', 'tourfic' )
				)
			),
			'tf_tours'     => array(
				'tour_destination' => array(
					'message' => esc_html__( 'Please select a destination before publishing this tour', 'tourfic' )
				)
			),
			'tf_apartment' => array(
				'apartment_location' => array(
					'message' => esc_html__( 'Please select a location before publishing this apartment', 'tourfic' )
				)
			)
		);

		$post_types = apply_filters( 'tourfic_post_types', $default_post_types );

		if ( ! is_array( $post_types ) ) {
			return;
		}

		if ( ! isset( $post_types[ $post_type ] ) ) {
			return;
		}

		if ( ! isset( $post_types[ $post_type ] ) || ! is_array( $post_types[ $post_type ] ) || empty( $post_types[ $post_type ] ) ) {
			if ( is_string( $post_types[ $post_type ] ) ) {
				$post_types[ $post_type ] = array(
					'taxonomies' => array(
						$post_types[ $post_type ]
					)
				);
			} else if ( is_array( $post_types[ $post_type ] ) ) {
				$post_types[ $post_type ] = array(
					'taxonomies' => $post_types[ $post_type ]
				);
			} else {
				return;
			}
		}

		$post_type_taxonomies = get_object_taxonomies( $post_type );

		foreach ( $post_types[ $post_type ] as $taxonomy => $config ) {
			if ( is_int( $taxonomy ) && is_string( $config ) ) {
				unset( $post_types[ $post_type ][ $taxonomy ] );
				$taxonomy = $config;

				$post_types[ $post_type ][ $taxonomy ] = $config = array();
			}

			if ( ! taxonomy_exists( $taxonomy ) || ! in_array( $taxonomy, $post_type_taxonomies ) ) {
				unset( $post_types[ $post_type ][ $taxonomy ] );
				continue;
			}

			$taxonomy_object = get_taxonomy( $taxonomy );
			$taxonomy_labels = get_taxonomy_labels( $taxonomy_object );

			$post_types[ $post_type ][ $taxonomy ]['type'] = $config['type'] = ( is_taxonomy_hierarchical( $taxonomy ) ? 'hierarchical' : 'non-hierarchical' );

			if ( ! isset( $config['message'] ) || $taxonomy === $config ) {
					$post_type_object = get_post_type_object( $post_type );
					$post_type_labels = $post_type_object->labels;
				/* translators: %s taxonomy singular name, translators: %s: post type singular name */
				$config['message'] = sprintf( esc_html__( 'Please choose at least one %1$s before publishing this %2$s.', 'tourfic' ), $taxonomy_labels->singular_name, $post_type_labels->singular_name );
			}

			$post_types[ $post_type ][ $taxonomy ]['message'] = $config['message'];

			if ( $tf_is_gutenberg_active && ! empty( $taxonomy_object->rest_base ) && $taxonomy !== $taxonomy_object->rest_base ) {
				$post_types[ $post_type ][ $taxonomy_object->rest_base ] = $post_types[ $post_type ][ $taxonomy ];
				unset( $post_types[ $post_type ][ $taxonomy ] );
			}
		}

		if ( empty( $post_types[ $post_type ] ) ) {
			return;
		}

		wp_localize_script( 'tf-admin', 'tourficAdminParams', array(
			'taxonomies'                       => $post_types[ $post_type ],
			'error'                            => false,
			'tf_nonce'                         => wp_create_nonce( 'updates' ),
			'month_reports_nonce'              => wp_create_nonce( 'tourfic_month_reports' ),
			'insert_category_nonce'            => wp_create_nonce( 'tourfic_insert_category_data' ),
			'delete_category_nonce'            => wp_create_nonce( 'tourfic_delete_category_data' ),
			'insert_post_nonce'                => wp_create_nonce( 'tourfic_insert_post_data' ),
			'ajax_url'                         => admin_url( 'admin-ajax.php' ),
			'deleting_old_review_fields'       => esc_html__( 'Deleting old review fields...', 'tourfic' ),
			'deleting_room_order_ids'          => esc_html__( 'Deleting order ids...', 'tourfic' ),
			'tour_location_required'           => esc_html__( 'Tour Location is a required field!', 'tourfic' ),
			'hotel_location_required'          => esc_html__( 'Hotel Location is a required field!', 'tourfic' ),
			'apartment_location_required'      => esc_html__( 'Apartment Location is a required field!', 'tourfic' ),
			'installing'                       => esc_html__( 'Installing...', 'tourfic' ),
			'activating'                       => esc_html__( 'Activating...', 'tourfic' ),
			'installed'                        => esc_html__( 'Installed', 'tourfic' ),
			'activated'                        => esc_html__( 'Activated', 'tourfic' ),
			'install_failed'                   => esc_html__( 'Install failed', 'tourfic' ),
			'i18n'                             => array(
				'no_services_selected' => esc_html__( 'Please select at least one service.', 'tourfic' ),
			)
		) );

	}

	/**
	 * Elementor editor scripts
	 */
	function elementor_editor_scripts() {
		wp_enqueue_style(
			'tf-elementor-editor',
			TOURFIC_ASSETS_URL . 'admin/css/tf-elementor.css',
			null,
			TOURFIC_VERSION
		);

		wp_enqueue_script( 'Chart-js',  TOURFIC_ASSETS_APP_URL . 'libs/chart/chart.js', array( 'jquery' ), '2.6.0', true );

		// wp_enqueue_script(
		// 	'tf-elementor-editor',
		// 	TOURFIC_ASSETS_URL . 'admin/js/tf-elementor-editor.js',
		// 	[ 'elementor-editor', 'jquery' ],
		// 	TOURFIC_VERSION,
		// 	true
		// );
	}
}
