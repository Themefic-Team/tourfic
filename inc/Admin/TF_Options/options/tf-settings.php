<?php
// don't load directly
defined( 'ABSPATH' ) || exit;

use \Tourfic\Classes\Helper;
use \Tourfic\App\TF_Review;


if ( file_exists( TOURFIC_ADMIN_PATH . 'TF_Options/options/tf-menu-icon.php' ) ) {
	require_once TOURFIC_ADMIN_PATH . 'TF_Options/options/tf-menu-icon.php';
} else {
	// $menu_icon = TOURFIC_ASSETS_ADMIN_URL . 'images/icons/tourfic-settings.svg';
}

if ( !function_exists( 'tourfic_search_page_default' ) ) {
    function tourfic_search_page_default() {
        $args = array(
            'post_type'      => 'page',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
        );

        $loop = new WP_Query( $args );
        if ( $loop->have_posts() ) {
            foreach ( $loop->posts as $post ) {
                if ( $post->post_name == 'tf-search' ) {
                    return $post->ID;
                }
            }
        }
        return;
    }
}

if ( ! function_exists( 'tourfic_wishlist_page_default') ) {
	function tourfic_wishlist_page_default() {
		$args = array(
			'post_type'      => 'page',
			'posts_per_page' => - 1,
			'post_status' => 'publish',
		);

		$loop = new WP_Query( $args );
		if( $loop->have_posts() ) {
			foreach( $loop->posts as $post ) {
				if( $post->post_name == 'tf-wishlist') {
					return $post->ID;
				}				
			}
		}
		return;
	}
}

function tourfic_render_pro_options() {
	$sections = array(
		'booking' => array(
			__( 'Booking types', 'tourfic' ),
			__( 'Sell hotels, tours, apartments and car rentals from one dashboard.', 'tourfic' ),
			array(
				array(
					'ri-building-2-line',
					__( 'Hotel & Room Booking', 'tourfic' ),
					array(
						__( 'Unlimited hotels and room types', 'tourfic' ),
						__( 'Room inventory by date', 'tourfic' ),
						__( 'Rates by guest count', 'tourfic' ),
						__( 'Galleries, amenities and policies', 'tourfic' ),
					),
				),
				array(
					'ri-compass-3-line',
					__( 'Tour Booking & Schedules', 'tourfic' ),
					array(
						__( 'Fixed dates or open schedules', 'tourfic' ),
						__( 'Min and max traveler limits', 'tourfic' ),
						__( 'Booking cutoffs before departure', 'tourfic' ),
						__( 'Highlights, inclusions, exclusions', 'tourfic' ),
					),
				),
				array(
					'ri-home-4-line',
					__( 'Apartment & Rental Booking', 'tourfic' ),
					array(
						__( 'Unlimited apartment listings', 'tourfic' ),
						__( 'Nightly prices and minimum stays', 'tourfic' ),
						__( 'Adult, child and infant limits', 'tourfic' ),
						__( 'Amenities, galleries, house rules', 'tourfic' ),
					),
				),
				array(
					'ri-car-line',
					__( 'Car Rental & Fleet', 'tourfic' ),
					array(
						__( 'Detailed vehicle information', 'tourfic' ),
						__( 'Hourly or daily rental pricing', 'tourfic' ),
						__( 'Pickup and dropoff locations', 'tourfic' ),
						__( 'Protection plans and cancellations', 'tourfic' ),
					),
				),
			),
		),
		'pricing' => array(
			__( 'Pricing & payments', 'tourfic' ),
			__( 'Price by date, guest and group, and get paid your way.', 'tourfic' ),
			array(
				array(
					'ri-price-tag-3-line',
					__( 'Dynamic & Seasonal Pricing', 'tourfic' ),
					array(
						__( 'Custom rates for specific dates', 'tourfic' ),
						__( 'Room prices by occupancy', 'tourfic' ),
						__( 'Adult, child and infant rates', 'tourfic' ),
						__( 'Group pricing for tours', 'tourfic' ),
					),
				),
				array(
					'ri-wallet-3-line',
					__( 'Partial Payments & Deposits', 'tourfic' ),
					array(
						__( 'Take a deposit upfront', 'tourfic' ),
						__( 'Fixed or percentage amounts', 'tourfic' ),
						__( 'Guests pay the rest later', 'tourfic' ),
						__( 'Easier high value bookings', 'tourfic' ),
					),
				),
				array(
					'ri-bank-card-line',
					__( 'WooCommerce Gateways', 'tourfic' ),
					array(
						__( 'Checkout with WooCommerce', 'tourfic' ),
						__( 'PayPal via gateway extensions', 'tourfic' ),
						__( 'Stripe via gateway extensions', 'tourfic' ),
						__( 'Any supported Woo gateway', 'tourfic' ),
					),
				),
				array(
					'ri-percent-line',
					__( 'Booking Tax Settings', 'tourfic' ),
					array(
						__( 'Turn tax on or off per listing', 'tourfic' ),
						__( 'Assign a tax class to bookings', 'tourfic' ),
						__( 'Uses your WooCommerce tax rates', 'tourfic' ),
						__( 'Works across supported services', 'tourfic' ),
					),
				),
			),
		),
		'tools' => array(
			__( 'Booking tools', 'tourfic' ),
			__( 'Give guests clear choices and keep your calendar under control.', 'tourfic' ),
			array(
				array(
					'ri-time-line',
					__( 'Tour Time Slots', 'tourfic' ),
					array(
						__( 'Book specific tour times', 'tourfic' ),
						__( 'Guests pick their preferred slot', 'tourfic' ),
						__( 'Several departures in one day', 'tourfic' ),
						__( 'Clear timing before booking', 'tourfic' ),
					),
				),
				array(
					'ri-calendar-check-line',
					__( 'Date-Based Availability', 'tourfic' ),
					array(
						__( 'Room availability by date', 'tourfic' ),
						__( 'Custom dates for apartments', 'tourfic' ),
						__( 'Match dates to your plans', 'tourfic' ),
						__( 'Show guests bookable dates', 'tourfic' ),
					),
				),
				array(
					'ri-calendar-close-line',
					__( 'Cancellation Conditions', 'tourfic' ),
					array(
						__( 'Free or paid cancellation rules', 'tourfic' ),
						__( 'Set by days or hours', 'tourfic' ),
						__( 'Different rules per timeframe', 'tourfic' ),
						__( 'Apply to supported services', 'tourfic' ),
					),
				),
				array(
					'ri-gift-line',
					__( 'Extras & Add-On Services', 'tourfic' ),
					array(
						__( 'Sell meals and tour extras', 'tourfic' ),
						__( 'Guides and optional services', 'tourfic' ),
						__( 'Airport pickup and dropoff', 'tourfic' ),
						__( 'Extras for car rentals', 'tourfic' ),
					),
				),
				array(
					'ri-file-text-line',
					__( 'Itinerary Builder & PDF', 'tourfic' ),
					array(
						__( 'Day by day itineraries', 'tourfic' ),
						__( 'Photos for each experience', 'tourfic' ),
						__( 'Downloadable PDF itineraries', 'tourfic' ),
						__( 'Travel plans for offline use', 'tourfic' ),
					),
				),
				array(
					'ri-search-line',
					__( 'Advanced Search & Filters', 'tourfic' ),
					array(
						__( 'Combined or separate searches', 'tourfic' ),
						__( 'Filter by price, place, dates', 'tourfic' ),
						__( 'Live AJAX filtering', 'tourfic' ),
						__( 'Show or hide search fields', 'tourfic' ),
					),
				),
				array(
					'ri-user-follow-line',
					__( 'Admin Booking', 'tourfic' ),
					array(
						__( 'Book hotels as an admin', 'tourfic' ),
						__( 'Add tour bookings for customers', 'tourfic' ),
						__( 'Frontend or backend booking', 'tourfic' ),
						__( 'Log phone and walk-in bookings', 'tourfic' ),
					),
				),
				array(
					'ri-task-line',
					__( 'Pay Later Booking', 'tourfic' ),
					array(
						__( 'Book tours without paying online', 'tourfic' ),
						__( 'Collect reservation details', 'tourfic' ),
						__( 'Keep booking records on site', 'tourfic' ),
						__( 'Take payment your own way', 'tourfic' ),
					),
				),
			),
		),
		'integrations' => array(
			__( 'Integrations & customization', 'tourfic' ),
			__( 'Connect the tools you already use and match your brand.', 'tourfic' ),
			array(
				array(
					'ri-layout-line',
					__( 'Bricks Builder', 'tourfic' ),
					array(
						__( 'Listing and detail templates', 'tourfic' ),
						__( 'Custom search and filter layouts', 'tourfic' ),
						__( 'Price and availability blocks', 'tourfic' ),
						__( 'Visual editing with Bricks', 'tourfic' ),
					),
				),
				array(
					'ri-mail-line',
					__( 'Email Template Builder', 'tourfic' ),
					array(
						__( 'Booking and cancellation emails', 'tourfic' ),
						__( 'Match your brand identity', 'tourfic' ),
						__( 'Dynamic shortcode placeholders', 'tourfic' ),
						__( 'Automated booking emails', 'tourfic' ),
					),
				),
				array(
					'ri-calendar-line',
					__( 'Google Calendar Sync', 'tourfic' ),
					array(
						__( 'Connect your Google Calendar', 'tourfic' ),
						__( 'Bookings sync as events', 'tourfic' ),
						__( 'See upcoming reservations', 'tourfic' ),
						__( 'Keep your team in the loop', 'tourfic' ),
					),
				),
				array(
					'ri-external-link-line',
					__( 'External Booking Links', 'tourfic' ),
					array(
						__( 'Link to an external booking page', 'tourfic' ),
						__( 'Send guests to your own system', 'tourfic' ),
						__( 'Hide the default booking form', 'tourfic' ),
						__( 'Pass details via query strings', 'tourfic' ),
					),
				),
			),
		),
		'addons' => array(
			__( 'Add-ons', 'tourfic' ),
			__( 'Extend Pro with marketplace, check-in and sync tools. Sold separately.', 'tourfic' ),
			array(
				array(
					'ri-team-line',
					__( 'Multivendor Marketplace', 'tourfic' ),
					array(
						__( 'List every service type', 'tourfic' ),
						__( 'Vendor signup and login', 'tourfic' ),
						__( 'Email verified vendors', 'tourfic' ),
						__( 'Approve and set permissions', 'tourfic' ),
					),
				),
				array(
					'ri-money-dollar-circle-line',
					__( 'Vendor Commissions', 'tourfic' ),
					array(
						__( 'Global or per vendor rates', 'tourfic' ),
						__( 'Track earnings and balances', 'tourfic' ),
						__( 'Manage payouts and records', 'tourfic' ),
						__( 'Commission reports', 'tourfic' ),
					),
				),
				array(
					'ri-inbox-line',
					__( 'Enquiry Email Piping', 'tourfic' ),
					array(
						__( 'Connect Gmail or IMAP', 'tourfic' ),
						__( 'Replies in your dashboard', 'tourfic' ),
						__( 'Answer from WordPress', 'tourfic' ),
						__( 'Email Piping add-on needed', 'tourfic' ),
					),
				),
				array(
					'ri-qr-code-line',
					__( 'QR Code Check-In', 'tourfic' ),
					array(
						__( 'Unique QR code per booking', 'tourfic' ),
						__( 'Find bookings on arrival', 'tourfic' ),
						__( 'Less time at the front desk', 'tourfic' ),
						__( 'Faster tour admission', 'tourfic' ),
					),
				),
				array(
					'ri-refresh-line',
					__( 'iCal Availability Sync', 'tourfic' ),
					array(
						__( 'Sync external calendars', 'tourfic' ),
						__( 'Booking.com via iCal feeds', 'tourfic' ),
						__( 'Works for apartment rentals', 'tourfic' ),
						__( 'Fewer double bookings', 'tourfic' ),
					),
				),
				array(
					'ri-links-line',
					__( 'Affiliate Integration', 'tourfic' ),
					array(
						__( 'Connect Booking.com and Travelpayouts affiliate accounts', 'tourfic' ),
						__( 'Offer hotel and flight search options', 'tourfic' ),
						__( 'Let visitors search by destinations and dates', 'tourfic' ),
						__( 'Earn commissions from qualifying referral bookings', 'tourfic' ),
					),
				),
			),
		),
	);
	?>
	<div class="tf-pro-catalog">
		<header class="tf-pro-catalog-banner">
			<span class="tf-pro-catalog-crown">
				<svg width="64" height="64" viewBox="20 16 64 64" overflow="visible" aria-hidden="true" fill="none" xmlns="http://www.w3.org/2000/svg">
					<g filter="url(#filter0_ddii_3021_58)">
					<g clip-path="url(#clip0_3021_58)">
					<rect x="20" y="16" width="64" height="64" rx="16" fill="url(#paint0_linear_3021_58)"/>
					<ellipse cx="52" cy="20" rx="44" ry="24" fill="url(#paint1_linear_3021_58)"/>
					<g filter="url(#filter1_d_3021_58)">
					<path d="M51.416 36.3549C51.4736 36.2504 51.5581 36.1632 51.6609 36.1025C51.7636 36.0418 51.8807 36.0098 52 36.0098C52.1194 36.0098 52.2365 36.0418 52.3392 36.1025C52.4419 36.1632 52.5265 36.2504 52.584 36.3549L56.52 43.8269C56.6139 43.9999 56.7449 44.15 56.9036 44.2664C57.0624 44.3828 57.2449 44.4626 57.4382 44.5C57.6314 44.5375 57.8305 44.5317 58.0213 44.4831C58.212 44.4345 58.3896 44.3443 58.5414 44.2189L64.244 39.3336C64.3535 39.2445 64.4884 39.1925 64.6293 39.185C64.7702 39.1775 64.9099 39.215 65.0282 39.2919C65.1465 39.3688 65.2373 39.4813 65.2876 39.6131C65.3379 39.745 65.345 39.8894 65.308 40.0256L61.5294 53.6869C61.4522 53.9664 61.2861 54.2132 61.056 54.3898C60.826 54.5664 60.5447 54.6632 60.2547 54.6656H43.7467C43.4565 54.6635 43.1748 54.5669 42.9446 54.3902C42.7143 54.2136 42.5479 53.9667 42.4707 53.6869L38.6934 40.0269C38.6564 39.8907 38.6635 39.7463 38.7138 39.6145C38.7641 39.4826 38.8549 39.3702 38.9732 39.2932C39.0915 39.2163 39.2312 39.1789 39.3721 39.1864C39.513 39.1938 39.6479 39.2459 39.7574 39.3349L45.4587 44.2202C45.6104 44.3456 45.788 44.4359 45.9788 44.4845C46.1695 44.5331 46.3687 44.5388 46.5619 44.5014C46.7551 44.4639 46.9377 44.3841 47.0964 44.2677C47.2552 44.1513 47.3862 44.0012 47.48 43.8282L51.416 36.3549Z" fill="white" stroke-width="1.33333" stroke-linejoin="round" stroke="white"/>
					<path d="M59.6666 57.333H44.3333C43.4128 57.333 42.6666 58.0792 42.6666 58.9997C42.6666 59.9201 43.4128 60.6663 44.3333 60.6663H59.6666C60.5871 60.6663 61.3333 59.9201 61.3333 58.9997C61.3333 58.0792 60.5871 57.333 59.6666 57.333Z" fill="white"/>
					<path d="M52 50.1329C53.1782 50.1329 54.1334 49.1778 54.1334 47.9995C54.1334 46.8213 53.1782 45.8662 52 45.8662C50.8218 45.8662 49.8667 46.8213 49.8667 47.9995C49.8667 49.1778 50.8218 50.1329 52 50.1329Z" fill="#E59E1D"/>
					<path d="M46.6666 50.7995C47.4766 50.7995 48.1333 50.1429 48.1333 49.3329C48.1333 48.5229 47.4766 47.8662 46.6666 47.8662C45.8566 47.8662 45.2 48.5229 45.2 49.3329C45.2 50.1429 45.8566 50.7995 46.6666 50.7995Z" fill="#E59E1D"/>
					<path d="M57.3334 50.7995C58.1434 50.7995 58.8 50.1429 58.8 49.3329C58.8 48.5229 58.1434 47.8662 57.3334 47.8662C56.5233 47.8662 55.8667 48.5229 55.8667 49.3329C55.8667 50.1429 56.5233 50.7995 57.3334 50.7995Z" fill="#E59E1D"/>
					</g>
					<g clip-path="url(#clip1_3021_58)">
					<path d="M70 24C70.4 27.5 72.5 29.6 76 30C72.5 30.4 70.4 32.5 70 36C69.6 32.5 67.5 30.4 64 30C67.5 29.6 69.6 27.5 70 24Z" fill="white"/>
					</g>
					</g>
					<rect x="20.5" y="16.5" width="63" height="63" rx="15.5" stroke="url(#paint2_linear_3021_58)"/>
					</g>
					<defs>
					<filter id="filter0_ddii_3021_58" x="0" y="0" width="104" height="108" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
					<feFlood flood-opacity="0" result="BackgroundImageFix"/>
					<feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha"/>
					<feMorphology radius="4" operator="erode" in="SourceAlpha" result="effect1_dropShadow_3021_58"/>
					<feOffset dy="8"/>
					<feGaussianBlur stdDeviation="12"/>
					<feColorMatrix type="matrix" values="0 0 0 0 0.960784 0 0 0 0 0.721569 0 0 0 0 0.227451 0 0 0 0.55 0"/>
					<feBlend mode="normal" in2="BackgroundImageFix" result="effect1_dropShadow_3021_58"/>
					<feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha"/>
					<feOffset/>
					<feGaussianBlur stdDeviation="8"/>
					<feColorMatrix type="matrix" values="0 0 0 0 1 0 0 0 0 0.839216 0 0 0 0 0.419608 0 0 0 0.35 0"/>
					<feBlend mode="normal" in2="effect1_dropShadow_3021_58" result="effect2_dropShadow_3021_58"/>
					<feBlend mode="normal" in="SourceGraphic" in2="effect2_dropShadow_3021_58" result="shape"/>
					<feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha"/>
					<feOffset dy="2"/>
					<feGaussianBlur stdDeviation="1"/>
					<feComposite in2="hardAlpha" operator="arithmetic" k2="-1" k3="1"/>
					<feColorMatrix type="matrix" values="0 0 0 0 1 0 0 0 0 1 0 0 0 0 1 0 0 0 0.7 0"/>
					<feBlend mode="normal" in2="shape" result="effect3_innerShadow_3021_58"/>
					<feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha"/>
					<feOffset dy="-4"/>
					<feGaussianBlur stdDeviation="4"/>
					<feComposite in2="hardAlpha" operator="arithmetic" k2="-1" k3="1"/>
					<feColorMatrix type="matrix" values="0 0 0 0 0.478431 0 0 0 0 0.262745 0 0 0 0 0 0 0 0 0.35 0"/>
					<feBlend mode="normal" in2="effect3_innerShadow_3021_58" result="effect4_innerShadow_3021_58"/>
					</filter>
					<filter id="filter1_d_3021_58" x="32" y="30" width="40" height="40" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
					<feFlood flood-opacity="0" result="BackgroundImageFix"/>
					<feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha"/>
					<feOffset dy="2"/>
					<feGaussianBlur stdDeviation="2"/>
					<feColorMatrix type="matrix" values="0 0 0 0 0.541176 0 0 0 0 0.309804 0 0 0 0 0 0 0 0 0.45 0"/>
					<feBlend mode="normal" in2="BackgroundImageFix" result="effect1_dropShadow_3021_58"/>
					<feBlend mode="normal" in="SourceGraphic" in2="effect1_dropShadow_3021_58" result="shape"/>
					</filter>
					<linearGradient id="paint0_linear_3021_58" x1="28.96" y1="17.28" x2="67.36" y2="68.48" gradientUnits="userSpaceOnUse">
					<stop stop-color="#FFF3C4"/>
					<stop offset="0.3" stop-color="#F9CF5E"/>
					<stop offset="0.65" stop-color="#E59E1D"/>
					<stop offset="1" stop-color="#B5680A"/>
					</linearGradient>
					<linearGradient id="paint1_linear_3021_58" x1="52" y1="-4" x2="52" y2="44" gradientUnits="userSpaceOnUse">
					<stop stop-color="white" stop-opacity="0.55"/>
					<stop offset="1" stop-color="white" stop-opacity="0"/>
					</linearGradient>
					<linearGradient id="paint2_linear_3021_58" x1="52" y1="16" x2="52" y2="80" gradientUnits="userSpaceOnUse">
					<stop stop-color="white" stop-opacity="0.9"/>
					<stop offset="1" stop-color="#9A5A06" stop-opacity="0.6"/>
					</linearGradient>
					<clipPath id="clip0_3021_58">
					<rect x="20" y="16" width="64" height="64" rx="16" fill="white"/>
					</clipPath>
					<clipPath id="clip1_3021_58">
					<rect width="12" height="12" fill="white" transform="translate(64 24)"/>
					</clipPath>
					</defs>
				</svg>

			</span>
			<div class="tf-pro-catalog-intro">
				<h2><?php esc_html_e( 'All in one Booking Solutions', 'tourfic' ); ?></h2>
				<p><?php esc_html_e( '26 features for hotels, tours, apartments and car rentals.', 'tourfic' ); ?></p>
			</div>
			<div class="tf-pro-catalog-stats">
				<span><strong>20</strong> <?php esc_html_e( 'Pro features', 'tourfic' ); ?></span>
				<span><strong>6</strong> <?php esc_html_e( 'Add-ons', 'tourfic' ); ?></span>
				<span><strong>4</strong> <?php esc_html_e( 'Booking types', 'tourfic' ); ?></span>
			</div>
			<a class="tf-pro-catalog-upgrade" href="<?php echo esc_url( 'https://tourfic.com/pricing/' ); ?>" target="_blank">
				<?php esc_html_e( 'Upgrade to Pro', 'tourfic' ); ?> <i class="ri-arrow-right-line" aria-hidden="true"></i>
			</a>
		</header>
		<?php foreach ( $sections as $key => list( $title, $description, $cards ) ) : ?>
			<section class="tf-pro-catalog-section<?php echo 'addons' === $key ? ' tf-pro-catalog-addons' : ''; ?>">
				<h2>
					<?php echo esc_html( $title ); ?>
					<span class="tf-pro-catalog-count">
						<?php
						/* translators: %s: number of features. */
						printf( esc_html__( '%s features', 'tourfic' ), esc_html( number_format_i18n( count( $cards ) ) ) );
						?>
					</span>
				</h2>
				<p><?php echo esc_html( $description ); ?></p>
				<div class="tf-pro-feature-grid">
					<?php foreach ( $cards as list( $icon, $card_title, $features ) ) : ?>
						<article class="tf-pro-feature-card">
							<div class="tf-pro-feature-card-top">
								<span class="tf-pro-feature-icon"><i class="<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></i></span>
								<?php if ( 'addons' === $key ) : ?>
									<span class="tf-pro-feature-badge"><i class="ri-add-line" aria-hidden="true"></i><?php esc_html_e( 'ADD-ON', 'tourfic' ); ?></span>
								<?php endif; ?>
							</div>
							<h3><?php echo esc_html( $card_title ); ?></h3>
							<ul>
								<?php foreach ( $features as $feature ) : ?>
									<li><?php echo esc_html( $feature ); ?></li>
								<?php endforeach; ?>
							</ul>
						</article>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endforeach; ?>
	</div>
	<?php
}

Tourfic_Settings::option( 'tourfic_settings', array(
	'title'    => esc_html__( 'Tourfic Settings ', 'tourfic' ),
	'icon'     => $tourfic_menu_icon,
	'position' => 26,
	'menu_slug' => 'tourfic_settings',
	'sections' => array(
		'general'               => array(
			'title'  => esc_html__( 'General', 'tourfic' ),
			'icon'   => 'fa fa-cog',
			'fields' => array(
				array(
					'id'      => 'general-notice-heading',
					'type'  => 'heading',
					'title' => esc_html__( 'General Settings', 'tourfic' ),
					'content'   => esc_html__( 'This section contains the general settings for Tourfic.', 'tourfic' ),
					'docs' => esc_url('https://themefic.com/docs/tourfic/tourfic-settings/tourfic-general-settings/')
				),
				array(
					'id'       => 'disable-services',
					'type'     => 'imageselect',
					'label'    => esc_html__( 'Disable Post Types', 'tourfic' ),
					'subtitle' => esc_html__( 'Tick the image to disable the Post Type you don\'t need.', 'tourfic' ),
					'multiple' => true,
					'img-width'=> '100',
					'img-height'=> '100',
					'options'  => array(
						'hotel' => array(
							'title' => esc_html__( 'Hotel', 'tourfic' ),
							'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/hotel.png",
						),
						'tour' 		=> array(
							'title'	=> esc_html__( 'Tour', 'tourfic' ),
							'url' 	=> TOURFIC_ASSETS_ADMIN_URL."images/tour.png",
						),
						'apartment'  => array(
							'title' => esc_html__( 'Apartment', 'tourfic' ),
							'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/apartment.png",
						),
						'carrentals'  => array(
							'title' => esc_html__( 'Car', 'tourfic' ),
							'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/carrentals.png",
						),
					),
				),
				array(
					'id'       => 'tf-date-format-for-users',
					'type'     => 'select',
					'label'    => esc_html__( 'Select Date Format', 'tourfic' ),
					'subtitle' => esc_html__( 'Choose the display format for the date as seen by the user upon selection.', 'tourfic' ),
					'options'  => array(
						'Y/m/d'  => esc_html__( 'YYYY/MM/DD', 'tourfic' ),
						'd/m/Y'  => esc_html__( 'DD/MM/YYYY', 'tourfic' ),
						'm/d/Y' => esc_html__('MM/DD/YYYY', 'tourfic'),
						'Y-m-d' => esc_html__( 'YYYY-MM-DD', 'tourfic' ),
						'd-m-Y'  => esc_html__( 'DD-MM-YYYY', 'tourfic' ),
						'm-d-Y' => esc_html__('MM-DD-YYYY', 'tourfic'),
						'Y.m.d'  => esc_html__( 'YYYY.MM.DD', 'tourfic' ),
						'd.m.Y'  => esc_html__( 'DD.MM.YYYY', 'tourfic' ),
						'm.d.Y' => esc_html__('MM.DD.YYYY', 'tourfic'),
					),
					'default'    => 'Y/m/d',
				),
				array(
					'id'       => 'tf-week-day-flatpickr',
					'type'     => 'select',
					'label'    => esc_html__( 'Select First Day of Week', 'tourfic' ),
					'subtitle' => esc_html__( 'Select a Day, that will show in the DatePickr of Frontend', 'tourfic' ),
					'options'  => array(
						'0' => esc_html__('Sunday', 'tourfic'),
						'1' => esc_html__('Monday', 'tourfic'),
						'2' => esc_html__('Tuesday', 'tourfic'),
						'3' => esc_html__('Wednesday', 'tourfic'),
						'4' => esc_html__('Thursday', 'tourfic'),
						'5' => esc_html__('Friday', 'tourfic'),
						'6' => esc_html__('Saturday', 'tourfic')
					),
					'default'    => '0',
				),
				array(
					'id'       => 'tf-quick-checkout',
					'type'     => 'switch',
					'label'    => esc_html__( 'Enable Quick Checkout', 'tourfic' ),
					'subtitle' => esc_html__( 'This option allows you to complete the checkout process directly from the single service page, without navigating to the checkout page. Note: The Instantio plugin is required, and this option is only for woocommerce payment system.', 'tourfic' ),
				),
			),
		),

		// Template Settings
		'tf-template-settings' => array(
			'title'  => esc_html__( 'Template', 'tourfic' ),
			'icon'   => 'fa-solid fa-newspaper',
			'fields' => array(
				array(
					'id'       => 'template_heading',
					'type'     => 'heading',
					'title'    => esc_html__( 'Template Settings', 'tourfic' ),
					'content' => esc_html__( 'Select your preferred template from our current offering of two options, with more on the way!', 'tourfic' ),
				),
				array(
					'id'    => 'tf-template',
					'type'  => 'tab',
					'label' => esc_html__('Hotel, Tour, Apartment, Car & Room Template', 'tourfic'),
					'tabs'  => array(
						// Hotel
						array(
							'id'     => 'hotel_template',
							'title'  => esc_html__( 'Hotel', 'tourfic' ),
							'icon'   => 'fa fa-gear',
							'post_dependency' => 'hotel',
							'fields' => array(
								array(
									'id'      => 'hotel-title',
									'type'    => 'heading',
									'title' => esc_html__( 'Hotel Single Page', 'tourfic' ),
									'class'   => 'tf-field-class',
								),
								array(
									'id'       => 'single-hotel',
									'type'     => 'imageselect',
									'label'    => esc_html__( 'Select Single Hotel Template', 'tourfic' ),
									'subtitle'   => esc_html__( 'You have the option to override this from the settings specific to each individual hotel page.', 'tourfic' ),
									'options'  => array(
										'design-1' => array(
											'title' => esc_html__('Design 1', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-single-design-1.png",
											'preview_link' => esc_url('https://tourfic.com/preview/hotels/tuvo-suites-hotel/'),
										),
										'design-2' 	=> array(
											'title'	=> esc_html__('Design 2', 'tourfic'),
											'url' 	=> TOURFIC_ASSETS_ADMIN_URL."images/template/preview-single-design-2.png",
											'preview_link' => esc_url('https://tourfic.com/preview/hotels/melbourne-mastlereagh/'),
										),
										'default'  => array(
											'title' => esc_html__('Legacy', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-single-default.png",
											'preview_link' => esc_url('https://tourfic.com/preview/hotels/rio-ontho-palace/'),
										),
									),
									'default'  => 'design-1',
								),
								//design 1
								array(
									'id'         => 'single-hotel-layout',
									'type'       => 'switch_group',
									'column'  	 => 4,
									'label'      => esc_html__( 'Single Hotel Template Sections', 'tourfic' ),
									'subtitle'   => esc_html__( 'You can change the order of sections by dragging and dropping them.', 'tourfic' ),
									'dependency' => array( 'single-hotel', '==', 'design-1' ),
									'default'    => array(
										array(
											'label'  => esc_html__( 'Description', 'tourfic' ),
											'slug'   => 'description',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Features', 'tourfic' ),
											'slug'   => 'features',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Room', 'tourfic' ),
											'slug'   => 'rooms',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Facilities', 'tourfic' ),
											'slug'   => 'facilities',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'FAQ', 'tourfic' ),
											'slug'   => 'faq',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Review', 'tourfic' ),
											'slug'   => 'review',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Terms & Conditions', 'tourfic' ),
											'slug'   => 'trams-condition',
											'status' => 1,
										),
									),
								),
								//design 2
								array(
									'id'         => 'single-hotel-layout-part-1',
									'type'       => 'switch_group',
									'column'  	 => 4,
									'label'      => esc_html__( 'Single Hotel Template Sections Part 1', 'tourfic' ),
									'subtitle'   => esc_html__( 'You can able to change section positions by Drag & Drop.', 'tourfic' ),
									'dependency' => array( 'single-hotel', '==', 'design-2' ),
									'default'    => array(
										array(
											'label'  => esc_html__( 'Description', 'tourfic' ),
											'slug'   => 'description',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Features', 'tourfic' ),
											'slug'   => 'features',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Room', 'tourfic' ),
											'slug'   => 'rooms',
											'status' => 1,
										)
									),
								),
								array(
									'id'         => 'single-hotel-layout-part-2',
									'type'       => 'switch_group',
									'column'  	 => 4,
									'label'      => esc_html__( 'Single Hotel Template Sections Part 2', 'tourfic' ),
									'subtitle'   => esc_html__( 'You can able to change section positions by Drag & Drop.', 'tourfic' ),
									'dependency' => array( 'single-hotel', '==', 'design-2' ),
									'default'    => array(
										array(
											'label'  => esc_html__( 'Facilities', 'tourfic' ),
											'slug'   => 'facilities',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Review', 'tourfic' ),
											'slug'   => 'review',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'FAQ', 'tourfic' ),
											'slug'   => 'faq',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Terms & Conditions', 'tourfic' ),
											'slug'   => 'trams-condition',
											'status' => 1,
										),
									),
								),
								array(
									'id'      => 'hotel-title',
									'type'    => 'heading',
									'title' => esc_html__( 'Hotel Archive & Search Result Page', 'tourfic' ),
									'class'   => 'tf-field-class',
								),
								array(
									'id'       => 'hotel-archive',
									'type'     => 'imageselect',
									'label'    => esc_html__( 'Select Archive & Search Result Template', 'tourfic' ),
									'options'  => array(
										'design-1' => array(
											'title' => esc_html__('Design 1', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-archive-design-1.png",
										),
										'design-2' => array(
											'title' => esc_html__('Design 2', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-archive-design-2.png",
										),
										'default'  => array(
											'title' => esc_html__('Legacy', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-archive-default.png",
										),
									),
									'default'  => 'design-1',
								),
								array(
									'id'      => 'hotel_archive_design_2_bannar',
									'type'    => 'image',
									'label'    => esc_html__( 'Archive & Search Result Banner Image', 'tourfic' ),
									'subtitle' => esc_html__( 'Upload Banner Image for this hotel archive template.', 'tourfic' ),
									'library' => 'image',
									'default' => TOURFIC_ASSETS_ADMIN_URL . "images/hotel-placeholder.jpg",
									'dependency' => array( 'hotel-archive', '==', 'design-2' ),
								),
								array(
									'id'      => 'hotel_archive_design_3_bannar',
									'type'    => 'image',
									'label'    => esc_html__( 'Archive & Search Result Banner Image', 'tourfic' ),
									'subtitle' => esc_html__( 'Upload Banner Image for this hotel archive template.', 'tourfic' ),
									'library' => 'image',
									'default' => TOURFIC_ASSETS_ADMIN_URL . "images/hotel-placeholder.jpg",
									'dependency' => array( 'hotel-archive', '==', 'design-3' ),
								),
								array(
									'id'         => 'hotel_archive_view',
									'type'       => 'select',
									'label'      => esc_html__( 'Archive Layout', 'tourfic' ),
									'options'    => array(
										'list' => esc_html__( 'List', 'tourfic' ),
										'grid' => esc_html__( 'Grid', 'tourfic' ),
									),
									'default'    => 'List',
									'dependency' => array( 'hotel-archive', '!=', 'design-2' ),
								),
							
								array(
									'id'      => 'hotel_archive_notice',
									'type'    => 'notice',
									'content' => esc_html__( 'Edit the sidebar filter from Appearance -> Widgets', 'tourfic' ),
								),
							),
						),
						// Tour
						array(
							'id'     => 'tour_template',
							'title'  => esc_html__( 'Tour', 'tourfic' ),
							'post_dependency' => 'tour',
							'fields' => array(
								array(
									'id'      => 'tour-title',
									'type'    => 'heading',
									'title' => esc_html__( 'Tour Single Page', 'tourfic' ),
									'class'   => 'tf-field-class',
								),
								array(
									'id'       => 'single-tour',
									'type'     => 'imageselect',
									'label'    => esc_html__( 'Select Single Tour Template', 'tourfic' ),
									'subtitle'   => esc_html__( 'You have the option to override this from the settings specific to each individual tour page.', 'tourfic' ),
									'options'  => array(
										'design-1' => array(
											'title' => esc_html__('Design 1', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-single-design-1.png",
											'preview_link' => esc_url('https://tourfic.com/preview/tours/amplified-nz-tour/'),
										),
										'design-2' => array(
											'title' => esc_html__('Design 2', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-single-design-2.png",
											'preview_link' => esc_url('https://tourfic.com/preview/tours/ancient-trails-of-japan/'),
										),
										'default'  => array(
											'title' => esc_html__('Legacy', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-single-default.png",
											'preview_link' => esc_url('https://tourfic.com/preview/tours/magical-russia/'),
										),
									),
									'default'  => 'design-1',
								),
                                //design 1
							
								array(
									'id'         => 'single-tour-layout',
									'type'       => 'switch_group',
									'column'  	 => 4,
									'label'      => esc_html__( 'Single Tour Template Sections', 'tourfic' ),
									'subtitle'   => esc_html__( 'You can change the order of sections by dragging and dropping them.', 'tourfic' ),
									'dependency' => array( 'single-tour', '==', 'design-1' ),
									'default'    => array(
										array(
											'label'  => esc_html__( 'Gallery', 'tourfic' ),
											'slug'   => 'gallery',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Price', 'tourfic' ),
											'slug'   => 'price',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Description', 'tourfic' ),
											'slug'   => 'description',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Information', 'tourfic' ),
											'slug'   => 'information',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Highlights', 'tourfic' ),
											'slug'   => 'highlights',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Include Exclude', 'tourfic' ),
											'slug'   => 'include-exclude',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Itinerary', 'tourfic' ),
											'slug'   => 'itinerary',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Map', 'tourfic' ),
											'slug'   => 'map',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'FAQ', 'tourfic' ),
											'slug'   => 'faq',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Terms & Conditions', 'tourfic' ),
											'slug'   => 'trams-condition',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Review', 'tourfic' ),
											'slug'   => 'review',
											'status' => 1,
										),
									),
								),
                                //design 2
								
								array(
									'id'         => 'single-tour-layout-part-1',
									'type'       => 'switch_group',
									'column'  	 => 4,
									'label'      => esc_html__( 'Single Tour Template Sections Part 1', 'tourfic' ),
									'subtitle'   => esc_html__( 'You can able to change section positions by Drag & Drop.', 'tourfic' ),
									'dependency' => array( 'single-tour', '==', 'design-2' ),
									'default'    => array(
										array(
											'label'  => esc_html__( 'Description', 'tourfic' ),
											'slug'   => 'description',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Information', 'tourfic' ),
											'slug'   => 'information',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Highlights', 'tourfic' ),
											'slug'   => 'highlights',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Include & Exclude', 'tourfic' ),
											'slug'   => 'include-exclude',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Itinerary', 'tourfic' ),
											'slug'   => 'itinerary',
											'status' => 1,
										)
									),
								),
								array(
									'id'         => 'single-tour-layout-part-2',
									'type'       => 'switch_group',
									'column'  	 => 4,
									'label'      => esc_html__( 'Single Tour Template Sections Part 2', 'tourfic' ),
									'subtitle'   => esc_html__( 'You can able to change section positions by Drag & Drop.', 'tourfic' ),
									'dependency' => array( 'single-tour', '==', 'design-2' ),
									'default'    => array(
										array(
											'label'  => esc_html__( 'FAQ', 'tourfic' ),
											'slug'   => 'faq',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Review', 'tourfic' ),
											'slug'   => 'review',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Terms & Conditions', 'tourfic' ),
											'slug'   => 'trams-condition',
											'status' => 1,
										),
									),
								),
								array(
									'id'      => 'tour-title',
									'type'    => 'heading',
									'title' => esc_html__( 'Tour Archive & Search Result Page', 'tourfic' ),
									'class'   => 'tf-field-class',
								),
								array(
									'id'       => 'tour-archive',
									'type'     => 'imageselect',
									'label'    => esc_html__( 'Select Archive & Search Result Template', 'tourfic' ),
									'options'  => array(
										'design-1' => array(
											'title' => esc_html__('Design 1', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-archive-design-1.png",
										),
										'design-2' => array(
											'title' => esc_html__('Design 2', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-archive-design-2.png",
										),
										'default'  => array(
											'title' => esc_html__('Legacy', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-archive-default.png",
										),
									),
									'default'  => 'design-1',
								),
								array(
									'id'      => 'tour_archive_design_2_bannar',
									'type'    => 'image',
									'label'    => esc_html__( 'Archive & Search Result Banner Image', 'tourfic' ),
									'subtitle' => esc_html__( 'Upload Banner Image for this tour archive template.', 'tourfic' ),
									'library' => 'image',
									'default' => TOURFIC_ASSETS_ADMIN_URL . "images/tour-placeholder.jpg",
									'dependency' => array( 'tour-archive', '==', 'design-2' ),
								),
								array(
									'id'      => 'tour_archive_design_3_bannar',
									'type'    => 'image',
									'label'    => esc_html__( 'Archive & Search Result Banner Image', 'tourfic' ),
									'subtitle' => esc_html__( 'Upload Banner Image for this tour archive template.', 'tourfic' ),
									'library' => 'image',
									'default' => TOURFIC_ASSETS_ADMIN_URL . "images/tour-placeholder.jpg",
									'dependency' => array( 'tour-archive', '==', 'design-3' ),
								),
								array(
									'id'         => 'tour_archive_view',
									'type'       => 'select',
									'label'      => esc_html__( 'Archive Layout', 'tourfic' ),
									'options'    => array(
										'list' => esc_html__( 'List', 'tourfic' ),
										'grid' => esc_html__( 'Grid', 'tourfic' ),
									),
									'default'    => 'List',
									'dependency' => array( 'tour-archive', '!=', 'design-2' ),
								),
								
								array(
									'id'      => 'tour_archive_notice',
									'type'    => 'notice',
									'content' => esc_html__( 'Edit the sidebar filter from Appearance -> Widgets', 'tourfic' ),
								),
							),
						),
						// Apartment
						array(
							'id'     => 'apartment_template',
							'title'  => esc_html__( 'Apartment', 'tourfic' ),
							'icon'   => 'fa fa-gear',
							'post_dependency' => 'apartment',
							'fields' => array(
								array(
									'id'      => 'apartment-title',
									'type'    => 'heading',
									'title' => esc_html__( 'Apartment Single Page', 'tourfic' ),
									'class'   => 'tf-field-class',
								),
								array(
									'id'       => 'single-apartment',
									'type'     => 'imageselect',
									'label'    => esc_html__( 'Select Single Apartment Template', 'tourfic' ),
									'subtitle'   => esc_html__( 'You have the option to override this from the settings specific to each individual apartment page.', 'tourfic' ),
									'options'  => array(
										'design-1' => array(
											'title' => esc_html__('Design 1', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-single-apt-design-1.png",
											'preview_link' => esc_url('https://tourfic.com/preview/apartments/2-bedroom-apartment-in-gamle-oslo/'),
										),
										'default'  => array(
											'title' => esc_html__('Legacy', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-single-apt-default.png",
											'preview_link' => esc_url('https://tourfic.com/preview/apartments/barcelo-residences-dubai-marina/'),
										),
									),
									'default'  => 'design-1',
								),
							
								array(
									'id'         => 'single-aprtment-layout-part-1',
									'type'       => 'switch_group',
									'column'  	 => 4,
									'label'      => esc_html__( 'Single Apartment Template Sections Part 1', 'tourfic' ),
									'subtitle'   => esc_html__( 'You can able to change section positions by Drag & Drop.', 'tourfic' ),
									'dependency' => array( 'single-apartment', '==', 'design-1' ),
									'default'    => array(
										array(
											'label'  => esc_html__( 'Description', 'tourfic' ),
											'slug'   => 'description',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Highlights ', 'tourfic' ),
											'slug'   => 'features',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Apartment Rooms', 'tourfic' ),
											'slug'   => 'rooms',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Place offer', 'tourfic' ),
											'slug'   => 'offer',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'House Rules', 'tourfic' ),
											'slug'   => 'rules',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Amenities', 'tourfic' ),
											'slug'   => 'facilities',
											'status' => 1,
										)
									),
								),
								array(
									'id'         => 'single-aprtment-layout-part-2',
									'type'       => 'switch_group',
									'column'  	 => 4,
									'label'      => esc_html__( 'Single Apartment Template Sections Part 2', 'tourfic' ),
									'subtitle'   => esc_html__( 'You can able to change section positions by Drag & Drop.', 'tourfic' ),
									'dependency' => array( 'single-apartment', '==', 'design-1' ),
									'default'    => array(
										array(
											'label'  => esc_html__( 'Review', 'tourfic' ),
											'slug'   => 'review',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'FAQ', 'tourfic' ),
											'slug'   => 'faq',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Terms & Conditions', 'tourfic' ),
											'slug'   => 'trams-condition',
											'status' => 1,
										),
									),
								),
								array(
									'id'      => 'apartment-title',
									'type'    => 'heading',
									'title' => esc_html__( 'Apartment Archive & Search Result Page', 'tourfic' ),
									'class'   => 'tf-field-class',
								),
								array(
									'id'       => 'apartment-archive',
									'type'     => 'imageselect',
									'label'    => esc_html__( 'Select Archive & Search Result Template', 'tourfic' ),
									'options'  => array(
										'design-1' => array(
											'title' => esc_html__('Design 1', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-archive-design-2.png",
										),
										'default'  => array(
											'title' => esc_html__('Legacy', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-archive-default.png",
										),
									),
									'default'  => 'default',
								),
								array(
									'id'      => 'apartment_archive_design_1_bannar',
									'type'    => 'image',
									'label'    => esc_html__( 'Archive & Search Result Banner Image', 'tourfic' ),
									'subtitle' => esc_html__( 'Upload Banner Image for this apartment archive template.', 'tourfic' ),
									'library' => 'image',
									'default' => TOURFIC_ASSETS_ADMIN_URL . "images/apartment-placeholder.webp",
									'dependency' => array( 'apartment-archive', '==', 'design-1' ),
								),
								array(
									'id'      => 'apartment_archive_design_2_bannar',
									'type'    => 'image',
									'label'    => esc_html__( 'Archive & Search Result Banner Image', 'tourfic' ),
									'subtitle' => esc_html__( 'Upload Banner Image for this apartment archive template.', 'tourfic' ),
									'library' => 'image',
									'default' => TOURFIC_ASSETS_ADMIN_URL . "images/apartment-placeholder.webp",
									'dependency' => array( 'apartment-archive', '==', 'design-2' ),
								),
								array(
									'id'         => 'apartment_archive_view',
									'type'       => 'select',
									'label'      => esc_html__( 'Archive Layout', 'tourfic' ),
									'options'    => array(
										'list' => esc_html__( 'List', 'tourfic' ),
										'grid' => esc_html__( 'Grid', 'tourfic' ),
									),
									'default'    => 'List',
									'dependency' => array( 'apartment-archive', '!=', 'design-1' ),
								),
							
								array(
									'id'      => 'apartment_archive_notice',
									'type'    => 'notice',
									'content' => esc_html__( 'Edit the sidebar filter from Appearance -> Widgets', 'tourfic' ),
								),
							),
						),
						// Car
						array(
							'id'     => 'car_template',
							'title'  => esc_html__( 'Car', 'tourfic' ),
							'icon'   => 'fa fa-gear',
							'post_dependency' => 'carrentals',
							'fields' => array(
								array(
									'id'      => 'car-title',
									'type'    => 'heading',
									'title' => esc_html__( 'Car Single Page', 'tourfic' ),
									'class'   => 'tf-field-class',
								),
								array(
									'id'       => 'single-car',
									'type'     => 'imageselect',
									'label'    => esc_html__( 'Select Single Car Template', 'tourfic' ),
									'subtitle'   => esc_html__( 'You have the option to override this from the settings specific to each individual car page.', 'tourfic' ),
									'options'  => array(
										'design-1' => array(
											'title' => esc_html__('Design 1', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-single-car-design-1.png",
											'preview_link' => esc_url('https://tourfic.com/preview/cars/honda-city/'),
										),
									),
									'default'  => 'design-1',
								),
							
								array(
									'id'         => 'single-car-layout',
									'type'       => 'switch_group',
									'column'  	 => 4,
									'label'      => esc_html__( 'Single Car Template Sections', 'tourfic' ),
									'subtitle'   => esc_html__( 'You can able to change section positions by Drag & Drop.', 'tourfic' ),
									'dependency' => array( 'single-car', '==', 'design-1' ),
									'default'    => array(
										array(
											'label'  => esc_html__( 'Description', 'tourfic' ),
											'slug'   => 'description',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Car info', 'tourfic' ),
											'slug'   => 'car-info',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Benefits', 'tourfic' ),
											'slug'   => 'benefits',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Include/Exclude', 'tourfic' ),
											'slug'   => 'inc-exc',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Location', 'tourfic' ),
											'slug'   => 'location',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'FAQs', 'tourfic' ),
											'slug'   => 'faq',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Terms & Conditions', 'tourfic' ),
											'slug'   => 'tc',
											'status' => 1,
										),
										array(
											'label'  => esc_html__( 'Review', 'tourfic' ),
											'slug'   => 'review',
											'status' => 1,
										)
									),
								),
								
								array(
									'id'      => 'car-title',
									'type'    => 'heading',
									'title' => esc_html__( 'Car Archive & Search Result Page', 'tourfic' ),
									'class'   => 'tf-field-class',
								),
								array(
									'id'       => 'car-archive',
									'type'     => 'imageselect',
									'label'    => esc_html__( 'Select Archive & Search Result Template', 'tourfic' ),
									'options'  => array(
										'design-1' => array(
											'title' => esc_html__('Design 1', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-archive-car-design-1.png",
										),
									),
									'default'  => 'design-1',
								),
								array(
									'id'      => 'car_archive_design_1_bannar',
									'type'    => 'image',
									'label'    => esc_html__( 'Archive & Search Result Banner Image', 'tourfic' ),
									'subtitle' => esc_html__( 'Upload Banner Image for this car archive template.', 'tourfic' ),
									'library' => 'image',
									'default' => TOURFIC_ASSETS_ADMIN_URL . "images/carrental-placeholder.png",
									// 'dependency' => array( 'car-archive', '==', 'design-1' ),
								),
								array(
									'id'         => 'car_archive_view',
									'type'       => 'select',
									'label'      => esc_html__( 'Archive Layout', 'tourfic' ),
									'options'    => array(
										'grid' => esc_html__( 'Grid', 'tourfic' ),
										'list' => esc_html__( 'List', 'tourfic' ),
									),
									'default'    => 'grid',
									// 'dependency' => array( 'car-archive', '==', 'design-1' ),
								),
								array(
									'id'         => 'car_archive_driver_min_age',
									'type'       => 'number',
									'label'      => esc_html__( 'Archive Filter: Driver Minimum Age', 'tourfic' ),
									'subtitle'      => esc_html__( "This setting allows you to display the driver's minimum age on the archive and search results pages.", 'tourfic' ),
									'default'    => 18,
								),
								array(
									'id'         => 'car_archive_driver_max_age',
									'type'       => 'number',
									'label'      => esc_html__( 'Archive Filter: Driver Maximum Age', 'tourfic' ),
									'subtitle'      => esc_html__( "This setting allows you to display the driver's maximum age on the archive and search results pages.", 'tourfic' ),
									'default'    => 40,
								),
								
								array(
									'id'      => 'car_archive_notice',
									'type'    => 'notice',
									'content' => esc_html__( 'Edit the sidebar filter from Appearance -> Widgets', 'tourfic' ),
								),
							),
						),
						// Room
						array(
							'id'     => 'room_template',
							'title'  => __( 'Room', 'tourfic' ),
							'icon'   => 'fa fa-gear',
							'post_dependency' => 'hotel',
							'fields' => array(
								array(
									'id'      => 'room-title',
									'type'    => 'heading',
									'title'   => __( 'Room Single Page', 'tourfic' ),
									'class'   => 'tf-field-class',
								),
								array(
									'id'       => 'single-room',
									'type'     => 'imageselect',
									'label'    => __( 'Select Single Room Template', 'tourfic' ),
									'subtitle'   => __( 'You have the option to override this from the settings specific to each individual room page.', 'tourfic' ),
									'options'  => array(
										'design-1' => array(
											'title' => esc_html__('Design 1', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-single-room-design-1.png",
											'preview_link' => esc_url('https://tourfic.com/preview/cars/honda-city/'),
										),
									),
									'default'  => 'design-1',
								),
							
								array(
									'id'         => 'single-room-layout',
									'type'       => 'switch_group',
									'column'  	 => 4,
									'label'      => __( 'Single Room Template Sections', 'tourfic' ),
									'subtitle'   => __( 'You can able to change section positions by Drag & Drop.', 'tourfic' ),
									'dependency' => array( 'single-room', '==', 'design-1' ),
									'default'    => array(
										array(
											'label'  => __( 'Description', 'tourfic' ),
											'slug'   => 'description',
											'status' => 1,
										),
										array(
											'label'  => __( 'Amenities', 'tourfic' ),
											'slug'   => 'amenities',
											'status' => 1,
										),
										array(
											'label'  => __( 'Room Options', 'tourfic' ),
											'slug'   => 'room-options',
											'status' => 1,
										),
										array(
											'label'  => __( 'House Rules', 'tourfic' ),
											'slug'   => 'house-rules',
											'status' => 1,
										),
										array(
											'label'  => __( 'Policy', 'tourfic' ),
											'slug'   => 'cancellation-policy',
											'status' => 1,
										),
										array(
											'label'  => __( 'Review', 'tourfic' ),
											'slug'   => 'reviews',
											'status' => 1,
										)
									),
								),
								
								array(
									'id'      => 'room-title',
									'type'    => 'heading',
									'title' => __( 'Room Archive & Search Result Page', 'tourfic' ),
									'class'   => 'tf-field-class',
								),
								array(
									'id'       => 'room-archive',
									'type'     => 'imageselect',
									'label'    => __( 'Select Archive & Search Result Template', 'tourfic' ),
									'options'  => array(
										'design-1' => array(
											'title' => esc_html__('Design 1', 'tourfic'),
											'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/template/preview-archive-room-design-1.png",
										),
									),
									'default'  => 'design-1',
								),
								array(
									'id'      => 'room_archive_design_1_bannar',
									'type'    => 'image',
									'label'    => __( 'Archive & Search Result Banner Image', 'tourfic' ),
									'subtitle' => __( 'Upload Banner Image for this room archive template.', 'tourfic' ),
									'library' => 'image',
								),
							),
						),
					),
				),
				array(
					'id'       => 'container_heading',
					'type'     => 'heading',
					'title'    => esc_html__( 'Container Settings', 'tourfic' ),
					'content' => esc_html__( 'Select your preferred container layout', 'tourfic' ),
				),
				array(
					'id'       => 'tf-container',
					'type'     => 'imageselect',
					'label'    => esc_html__( 'Select Container Layout', 'tourfic' ),
					'img-width'=> '120',
					'img-height'=> '120',
					'options'  => array(
						'boxed' => array(
							'title' => esc_html__('Boxed', 'tourfic'),
							'url'   => TOURFIC_ASSETS_ADMIN_URL . "images/boxed.png",
						),
						'full-width' => array(
							'title'	=> esc_html__('Full width', 'tourfic'),
							'url' 	=> TOURFIC_ASSETS_ADMIN_URL."images/full-width.png",
						),
					),
					'default'  => 'boxed',
				),
				array(
					'id'       => 'tf-container-width',
					'type'     => 'number',
					'label'    => esc_html__( 'Container Width (px)', 'tourfic' ),
					'default'  => '1280',
					'dependency'  => array( 'tf-container', '==', 'boxed' ),
					'attributes' => array(
						'min' => '770',
						'max' => '1920',
						'step'=> '10'
					),
				),
			),
		),

		//Appearance
		'appearance'               => array(
			'title'  => esc_html__( 'Appearance', 'tourfic' ),
			'icon'   => 'fas fa-palette',
			'fields' => array(
				array(
					'id'       => 'appearance_heading',
					'type'     => 'heading',
					'title'    => esc_html__( 'Preset Colors', 'tourfic' ),
					'content' => esc_html__( 'These colors will be used throughout your website. Choose between these presets or create your own custom palette.', 'tourfic' ),
				),
				array(
					'id'       => 'color-palette-template',
					'type'     => 'colorpalette',
					'inline'   => true,
					'options'  => array(
						'design-1' => array(
							'title' => 'Palette 1',
							'colors' => [
								'#0E3DD8',
								'#0A2B99',
								'#1C2130',
								'#494D59'
							]
						),
						'design-2' => array(
							'title' => 'Palette 2',
							'colors' => [
								'#B58E53',
								'#917242',
								'#30281C',
								'#595349'
							]
						),
						'design-3' => array(
							'title' => 'Palette 3',
							'colors' => [
								'#F97415',
								'#C75605',
								'#30241C',
								'#595049'
							]
						),
						'design-4' => array(
							'title' => 'Palette 4',
							'colors' => [
								'#003061',
								'#002952',
								'#1C2630',
								'#495159'
							]
						),
						'custom' => array(
							'title' => 'Custom Palette',
							'colors' => function_exists('tourfic_custom_color_palette_values') ? tourfic_custom_color_palette_values() : '',
						)
					),
					'default'  => 'design-1',
				),
				// Design 1 Fields
				array(
					'id'       => 'tf-d1-brand',
					'label'   => esc_html__( 'Brand Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'default' => '#0E3DD8',
						'dark' => '#0A2B99',
						'lite' => '#C9D4F7',
					),
					'colors'   => array(
						'default' => esc_html__( 'Default', 'tourfic' ),
						'dark' => esc_html__( 'Dark', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-1' ),
					),
				),
				array(
					'id'       => 'tf-d1-text',
					'label'   => esc_html__( 'Text Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'heading' => '#1C2130',
						'paragraph' => '#494D59',
						'lite' => '#F3F5FD',
					),
					'colors'   => array(
						'heading' => esc_html__( 'Heading', 'tourfic' ),
						'paragraph' => esc_html__( 'Paragraph', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-1' ),
					),
				),
				array(
					'id'       => 'tf-d1-border',
					'label'   => esc_html__( 'Border Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'default' => '#16275F',
						'lite' => '#D1D7EE',
					),
					'colors'   => array(
						'default' => esc_html__( 'Default', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-1' ),
					),
				),
				array(
					'id'       => 'tf-d1-filling',
					'label'   => esc_html__( 'Filling Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'background' => '#ffffff',
						'foreground' => '#F5F7FF',
					),
					'colors'   => array(
						'background' => esc_html__( 'Background', 'tourfic' ),
						'foreground' => esc_html__( 'Foreground', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-1' ),
					),
				),
				// Design 2 Fields
				array(
					'id'       => 'tf-d2-brand',
					'label'   => esc_html__( 'Brand Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'default' => '#B58E53',
						'dark' => '#917242',
						'lite' => '#FAEEDC',
					),
					'colors'   => array(
						'default' => esc_html__( 'Default', 'tourfic' ),
						'dark' => esc_html__( 'Dark', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-2' ),
					),
				),
				array(
					'id'       => 'tf-d2-text',
					'label'   => esc_html__( 'Text Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'heading' => '#30281C',
						'paragraph' => '#595349',
						'lite' => '#FDF9F3',
					),
					'colors'   => array(
						'heading' => esc_html__( 'Heading', 'tourfic' ),
						'paragraph' => esc_html__( 'Paragraph', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-2' ),
					),
				),
				array(
					'id'       => 'tf-d2-border',
					'label'   => esc_html__( 'Border Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'default' => '#5F4216',
						'lite' => '#EEE2D1',
					),
					'colors'   => array(
						'default' => esc_html__( 'Default', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-2' ),
					),
				),
				array(
					'id'       => 'tf-d2-filling',
					'label'   => esc_html__( 'Filling Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'background' => '#ffffff',
						'foreground' => '#FDF9F3',
					),
					'colors'   => array(
						'background' => esc_html__( 'Background', 'tourfic' ),
						'foreground' => esc_html__( 'Foreground', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-2' ),
					),
				),
				// Design 3 Fields
				array(
					'id'       => 'tf-d3-brand',
					'label'   => esc_html__( 'Brand Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'default' => '#F97415',
						'dark' => '#C75605',
						'lite' => '#FDDCC3',
					),
					'colors'   => array(
						'default' => esc_html__( 'Default', 'tourfic' ),
						'dark' => esc_html__( 'Dark', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-3' ),
					),
				),
				array(
					'id'       => 'tf-d3-text',
					'label'   => esc_html__( 'Text Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'heading' => '#30241C',
						'paragraph' => '#595049',
						'lite' => '#FDF7F3',
					),
					'colors'   => array(
						'heading' => esc_html__( 'Heading', 'tourfic' ),
						'paragraph' => esc_html__( 'Paragraph', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-3' ),
					),
				),
				array(
					'id'       => 'tf-d3-border',
					'label'   => esc_html__( 'Border Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'default' => '#5F3416',
						'lite' => '#EEDDD1',
					),
					'colors'   => array(
						'default' => esc_html__( 'Default', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-3' ),
					),
				),
				array(
					'id'       => 'tf-d3-filling',
					'label'   => esc_html__( 'Filling Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'background' => '#ffffff',
						'foreground' => '#FFF9F5',
					),
					'colors'   => array(
						'background' => esc_html__( 'Background', 'tourfic' ),
						'foreground' => esc_html__( 'Foreground', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-3' ),
					),
				),
				// Design 4 Fields
				array(
					'id'       => 'tf-d4-brand',
					'label'   => esc_html__( 'Brand Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'default' => '#003061',
						'dark' => '#002952',
						'lite' => '#C2E0FF',
					),
					'colors'   => array(
						'default' => esc_html__( 'Default', 'tourfic' ),
						'dark' => esc_html__( 'Dark', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-4' ),
					),
				),
				array(
					'id'       => 'tf-d4-text',
					'label'   => esc_html__( 'Text Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'heading' => '#1C2630',
						'paragraph' => '#495159',
						'lite' => '#F3F8FD',
					),
					'colors'   => array(
						'heading' => esc_html__( 'Heading', 'tourfic' ),
						'paragraph' => esc_html__( 'Paragraph', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-4' ),
					),
				),
				array(
					'id'       => 'tf-d4-border',
					'label'   => esc_html__( 'Border Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'default' => '#163A5F',
						'lite' => '#D1DFEE',
					),
					'colors'   => array(
						'default' => esc_html__( 'Default', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-4' ),
					),
				),
				array(
					'id'       => 'tf-d4-filling',
					'label'   => esc_html__( 'Filling Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'default'  => array(
						'background' => '#ffffff',
						'foreground' => '#F5FAFF',
					),
					'colors'   => array(
						'background' => esc_html__( 'Background', 'tourfic' ),
						'foreground' => esc_html__( 'Foreground', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'design-4' ),
					),
				),
				// Custom Palette
				array(
					'id'       => 'tf-custom-brand',
					'label'   => esc_html__( 'Brand Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'colors'   => array(
						'default' => esc_html__( 'Default', 'tourfic' ),
						'dark' => esc_html__( 'Dark', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'custom' ),
					),
				),
				array(
					'id'       => 'tf-custom-text',
					'label'   => esc_html__( 'Text Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'colors'   => array(
						'heading' => esc_html__( 'Heading', 'tourfic' ),
						'paragraph' => esc_html__( 'Paragraph', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'custom' ),
					),
				),
				array(
					'id'       => 'tf-custom-border',
					'label'   => esc_html__( 'Border Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'colors'   => array(
						'default' => esc_html__( 'Default', 'tourfic' ),
						'lite' => esc_html__( 'Lite', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'custom' ),
					),
				),
				array(
					'id'       => 'tf-custom-filling',
					'label'   => esc_html__( 'Filling Color', 'tourfic' ),
					'type'     => 'color',
					'multiple' => true,
					'inline'   => true,
					'colors'   => array(
						'background' => esc_html__( 'Background', 'tourfic' ),
						'foreground' => esc_html__( 'Foreground', 'tourfic' ),
					),
					'dependency'   => array(
						array( 'color-palette-template', '==', 'custom' ),
					),
				),
			)
		),

		// Tour Options
		'tour'                  => array(
			'title'  => esc_html__( 'Tour Options', 'tourfic' ),
			'icon'   => 'fas fa-umbrella-beach',
			'post_dependency' => 'tour',
			'fields' => array(),
		),
		'single_tour'           => array(
			'title'  => esc_html__( 'Single Page', 'tourfic' ),
			'parent' => 'tour',
			'icon'   => 'fa fa-cog',
			'fields' => array(
				array(
					'id'       => 'signle_tour_heading',
					'type'     => 'heading',
					'title'    => esc_html__( 'Global Settings for Single Tours Page', 'tourfic' ),
					'content' => esc_html__( 'These options can be overridden from Single Tour Settings.', 'tourfic' ),
					'docs' => esc_url('https://themefic.com/docs/tourfic/tourfic-settings/tourfic-tours-options/')
				),

				array(
					'id'        => 't-review',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Review Section', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
				),
				array(
					'id'        => 't-share',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Share Option', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => false
				),
				array(
					'id'        => 't-related',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Related Tour Section', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
				),
				array(
					'id'       => 'rt-title',
					'type'     => 'text',
					'label'    => esc_html__( 'Related Tour Title', 'tourfic' ),
					'subtitle' => esc_html__( "This title will be displayed as the section title in the 'Related Tours' section on individual tour pages.", 'tourfic' ),
					'default'  => esc_html__( 'You might also like', 'tourfic' ),
					'dependency'  => array(
						array( 't-related', '==', 'false' ),
					),
				),
				array(
					'id'       => 'rt-description',
					'type'     => 'text',
					'label'    => esc_html__( 'Related Tour Description', 'tourfic' ),
					'subtitle' => esc_html__( "This Description will be displayed as the Description in the 'Related Tours' section on individual tour pages.", 'tourfic' ),
					'default'  => esc_html__( 'Travel is my life. Since 1999, I have been traveling around the world nonstop. If you also love travel, you are in the right place!', 'tourfic' ),
					'dependency'  => array(
						array( 't-related', '==', 'false' ),
					),
				),
				array(
					'id'      => 'rt_display',
					'type'    => 'radio',
					'label'   => esc_html__( 'Related Tour display logic', 'tourfic' ),
					'options' => array(
						'auto'     => esc_html__( 'Auto', 'tourfic' ),
						'selected' => esc_html__( 'Selected', 'tourfic' )
					),
					'default' => 'auto',
					'inline'  => true,
					'dependency'  => array(
						array( 't-related', '==', 'false' ),
					),
				),
				array(
					'id'         => 'tf-related-tours',
					'type'       => 'select2',
					'multiple'   => 'true',
					'label'      => esc_html__( 'Choose Your Related Tours', 'tourfic' ),
					'subtitle' => esc_html__( 'Select the tour you wish to feature in the “Related Tour” section on each single tour page.', 'tourfic' ),
					'options'    => 'posts',
					'query_args' => array(
						'post_type'      => 'tf_tours',
						'posts_per_page' => - 1,
					),
					'dependency' => array (
						array( 'rt_display', '==', 'selected' ),
						array( 't-related', '==', 'false' ),
					),
				),
				array(
					'id'       => 't-enquiry-email',
					'type'     => 'text',
					'label'    => esc_html__( 'Email for Enquiry Form', 'tourfic' ),
					'subtitle' => esc_html__( 'Enter the email address that will receive all submissions from the enquiry form.', 'tourfic' ),
				),
				array(
					'id'        => 't-auto-draft',
					'type'      => 'switch',
					'label'     => esc_html__( 'Expired Tours for Backend', 'tourfic' ),
					'subtitle'  => esc_html__( 'If this option is activated, the tour will automatically expire after the set date. The status will update every 24 hours.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
				),
				array(
					'id'        => 't-show-expire-tour',
					'type'      => 'switch',
					'label'     => esc_html__( 'Show All Tours (Publish + Expired)', 'tourfic' ),
					'subtitle'  => esc_html__( "Enabling this option will display all tours, regardless of whether their status is 'Published' or 'Expired'.", 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
				),
				array(
					'id'        => 't-hide-start-price',
					'type'      => 'switch',
					'label'     => esc_html__( 'Hide Starting Price', 'tourfic' ),
					'subtitle'  => esc_html__( 'By enabling this feature, the starting price will be concealed from the tour listings.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
				),
				array(
					'id'       => 'tour_archive_price_minimum_settings',
					'type'     => 'select',
					'label'    => esc_html__( 'Show Minimum Price', 'tourfic' ),
					'options'  => array(
						'all'   => esc_html__( 'All', 'tourfic' ),
						'adult'   => esc_html__( 'Adult', 'tourfic' ),
						'child'   => esc_html__( 'Child', 'tourfic' ),
					),
					'default'    => 'adult',
				),
				array(
					'id'       => 'tour_booking_form_button_text',
					'type'     => 'text',
					'label'    => esc_html__( 'Change Booking Form Button Text', 'tourfic' ),
					'subtitle'  => esc_html__( 'With this option, you can change the text of the booking form button on the single tour pages.', 'tourfic' ),
					'default'    => esc_html__('Book Now', 'tourfic'),
				),
			),
		),
		'hotel_option'          => array(
			'title'  => esc_html__( 'Hotel Options', 'tourfic' ),
			'icon'   => 'fas fa-hotel',
			'post_dependency' => 'hotel',
			'fields' => array(),
		),
		'single_page'           => array(
			'title'  => esc_html__( 'Single Page', 'tourfic' ),
			'parent' => 'hotel_option',
			'icon'   => 'fa fa-cog',
			'fields' => array(
				array(
					'id'        => 'label_off_heading',
					'type'      => 'heading',
					'title'     => esc_html__( 'Global Settings for Single Hotel Page', 'tourfic' ),
					'content' => esc_html__( 'These options can be overridden from Single Hotel Settings.', 'tourfic' ),
					'docs' => esc_url('https://themefic.com/docs/tourfic/tourfic-settings/tourfic-hotel-options/')
				),
				array(
					'id'        => 'h-review',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Review Section', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => false,
				),

				array(
					'id'        => 'h-share',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Share Option', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => false,
				),
				//Feature filter setting
				array(
					'id'        => 'feature-filter',
					'type'      => 'switch',
					'label'     => esc_html__( 'Filter By Feature', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => true,
				),
				array(
					'id'       => 'h-enquiry-email',
					'type'     => 'text',
					'label'    => esc_html__( 'Email for Enquiry Form', 'tourfic' ),
					'subtitle' => esc_html__( 'Enter the email address that will receive all submissions from the enquiry form.', 'tourfic' ),
				),
				array(
					'id'       => 'hotel_archive_price_minimum_settings',
					'type'     => 'select',
					'label'    => esc_html__( 'Show Minimum Price', 'tourfic' ),
					'options'  => array(
						'all'   => esc_html__( 'All', 'tourfic' ),
						'adult'   => esc_html__( 'Adult', 'tourfic' ),
						'child'   => esc_html__( 'Child', 'tourfic' ),
					),
					'default'    => 'All',
				),
				array(
					'id'           => 'hotel_facilities_cats',
					'type'         => 'repeater',
					'label'        => esc_html__( 'Facilities Categories', 'tourfic' ),
					'button_title' => esc_html__( 'Add New', 'tourfic' ),
					'field_title'  => 'hotel_facilities_cat_name',
					'fields'       => array(
						array(
							'id'    => 'hotel_facilities_cat_name',
							'type'  => 'text',
							'label' => esc_html__( 'Category Name', 'tourfic' ),
						),
						array(
							'id'    => 'hotel_facilities_cat_icon',
							'type'  => 'icon',
							'label' => esc_html__( 'Category Icon', 'tourfic' ),
						),
					),
				),
				array(
					'id'       => 'hotel_booking_form_button_text',
					'type'     => 'text',
					'label'    => esc_html__( 'Change Booking Form Button Text', 'tourfic' ),
					'subtitle'  => esc_html__( 'With this option, you can change the text of the booking form button on the single hotel pages.', 'tourfic' ),
					'default'    => esc_html__('Reserve Now', 'tourfic'),
				),
				array(
					'id'       => 'hotel_booking_check_button_text',
					'type'     => 'text',
					'label'    => esc_html__( 'Change Book Availability Button Text', 'tourfic' ),
					'subtitle'  => esc_html__( 'With this option, you can change the text of the check availability button on the single hotel pages.', 'tourfic' ),
					'default'    => esc_html__('Check Availability', 'tourfic'),
				),
			),
		),
		'room_config'=> array(
			'title'  => esc_html__( 'Room Config', 'tourfic' ),
			'parent' => 'hotel_option',
			'icon'   => 'fa fa-cog',
			'fields' => array(
				array(
					'id'    => 'hotel_room_heading',
					'type'  => 'heading',
					'title' => esc_html__( 'Global Configuration for Hotel Rooms', 'tourfic' ),
					'docs' => esc_url('https://themefic.com/docs/tourfic/tourfic-settings/tourfic-hotel-options/#room')
				),
				array(
					'id'       => 'enable_child_age_limit',
					'type'     => 'switch',
					'label'    => esc_html__( 'Children Age Limit', 'tourfic' ),
					'subtitle' => esc_html__( 'Turn on this option to set the Maximum age limit for Children. This can be overridden from Single Hotel Settings.', 'tourfic' ),
				),
				array(
					'id'         => 'children_age_limit',
					'type'       => 'number',
					'label'      => esc_html__( 'Specify Maximum Age Limit', 'tourfic' ),
					'subtitle'   => esc_html__( 'Set the maximum age limit for children', 'tourfic' ),
					'attributes' => array(
						'min' => '0',
					),
					'dependency' => array( 'enable_child_age_limit', '==', '1' ),
				),
				array(
					'id'        => 'single_room_heading',
					'type'      => 'heading',
					'title'     => esc_html__( 'Global Settings for Single Room', 'tourfic' ),
					'content' => esc_html__( 'These options can be overridden from Single Room Settings.', 'tourfic' ),
					'docs' => esc_url('https://themefic.com/docs/tourfic/tourfic-settings/tourfic-hotel-options/')
				),
				array(
					'id'        => 'disable-room-review',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Review Section', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => false,
				),
				array(
					'id'       => 'room_booking_button_text',
					'type'     => 'text',
					'label'    => esc_html__( 'Change Book Button Text', 'tourfic' ),
					'subtitle'  => esc_html__( 'With this option, you can change the text of the book now button on the single room pages.', 'tourfic' ),
					'default'    => esc_html__('Book Now', 'tourfic'),
				),
			),
		),
		'payment_popup' => array(
			'title'  => esc_html__( 'Popup Settings', 'tourfic' ),
			'parent' => 'hotel_option',
			'icon'   => 'fa fa-cog',
			'fields' => array(
				array(
					'id'      => 'hotel_popup_heading',
					'type'    => 'heading',
					'title'   => esc_html__( 'Airport Service Popup', 'tourfic' ),
					'content' => esc_html__( 'These labels appear in the booking popup when airport service is enabled for a hotel.', 'tourfic' ),
					'docs'    => esc_url( 'https://themefic.com/docs/tourfic/tourfic-settings/tourfic-hotel-options/#popup' ),
				),
				array(
					'id'      => 'hotel_service_popup_title',
					'type'    => 'text',
					'label'   => esc_html__( 'Airport Service Popup Title', 'tourfic' ),
					'default' => esc_html__( 'Add Service to your Booking.', 'tourfic' ),
				),
				array(
					'id'      => 'hotel_service_popup_subtile',
					'type'    => 'textarea',
					'label'   => esc_html__( 'Airport Service Popup Description', 'tourfic' ),
					'default' => esc_html__( 'Select the services you want to add to your booking.', 'tourfic' ),
				),
				array(
					'id'      => 'hotel_service_popup_action',
					'type'    => 'text',
					'label'   => esc_html__( 'Popup Button Text', 'tourfic' ),
					'default' => esc_html__( 'Continue to booking', 'tourfic' ),
				),
			),
		),

		//Apartment Options
		'apartment_option'      => array(
			'title'  => esc_html__( 'Apartment Options', 'tourfic' ),
			'icon'   => 'fa-solid fa-house-chimney',
			'post_dependency' => 'apartment',
			'fields' => array(),
		),
		'apartment_single_page' => array(
			'title'  => esc_html__( 'Single Page', 'tourfic' ),
			'parent' => 'apartment_option',
			'icon'   => 'fa fa-cog',
			'fields' => array(
				array(
					'id'    => 'label_off_heading',
					'type'  => 'heading',
					'title' => esc_html__( 'Single Apartment Settings', 'tourfic' ),
					'content'   => esc_html__( 'These options can be overridden from Single Apartment Settings.', 'tourfic' ),
					'docs' => esc_url('https://themefic.com/docs/tourfic/tourfic-settings/apartment-options/')
				),
				array(
					'id'           => 'amenities_cats',
					'type'         => 'repeater',
					'label'        => esc_html__( 'Amenities Categories', 'tourfic' ),
					'button_title' => esc_html__( 'Add New', 'tourfic' ),
					'field_title'  => 'amenities_cat_name',
					'fields'       => array(
						array(
							'id'    => 'amenities_cat_name',
							'type'  => 'text',
							'label' => esc_html__( 'Category Name', 'tourfic' ),
						),
						array(
							'id'    => 'amenities_cat_icon',
							'type'  => 'icon',
							'label' => esc_html__( 'Category Icon', 'tourfic' ),
						),
					),
				),

				array(
					'id'        => 'disable-apartment-review',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Review Section', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => false
				),

				array(
					'id'        => 'disable-apartment-share',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Share Option', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => false
				),

				array(
					'id'        => 'disable-related-apartment',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Related Section', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => false
				),
				array(
					'id'       => 'apartment_booking_form_button_text',
					'type'     => 'text',
					'label'    => esc_html__( 'Change Booking Form Button Text', 'tourfic' ),
					'subtitle'  => esc_html__( 'With this option, you can change the text of the booking form button on the single apartment pages.', 'tourfic' ),
					'default'    => esc_html__('Reserve', 'tourfic'),
				),
			),
		),

		//Car Options
		'car_option'      => array(
			'title'  => esc_html__( 'Car Options', 'tourfic' ),
			'icon'   => 'fa-solid fa-car',
			'post_dependency' => 'carrentals',
			'fields' => array(),
		),
		'car_single_page' => array(
			'title'  => esc_html__( 'Single Page', 'tourfic' ),
			'parent' => 'car_option',
			'icon'   => 'fa fa-cog',
			'fields' => array(
				array(
					'id'    => 'label_off_heading',
					'type'  => 'heading',
					'title' => esc_html__( 'Single Car Settings', 'tourfic' ),
					'content'   => esc_html__( 'These options can be overridden from Single Car Settings.', 'tourfic' ),
					'docs' => esc_url('https://themefic.com/docs/tourfic/settings/car-options/#Single_Page_Settings')
				),

				array(
					'id'        => 'disable-car-share',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Share Option', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => false
				),
				array(
					'id'       => 'car_booking_form_button_text',
					'type'     => 'text',
					'label'    => esc_html__( 'Change Booking Form Button Text', 'tourfic' ),
					'subtitle'  => esc_html__( 'With this option, you can change the text of the booking form button on the single car pages.', 'tourfic' ),
					'default'    => esc_html__('Reserve', 'tourfic'),
				),
			),
		),
		'car_operating_hours' => array(
			'title'  => esc_html__( 'Operating Hours', 'tourfic' ),
			'parent' => 'car_option',
			'icon'   => 'fa fa-hourglass-half',
			'fields' => array(
				array(
					'id'    => 'label_off_heading',
					'type'  => 'heading',
					'title' => esc_html__( 'Operating Hours Settings', 'tourfic' ),
					'content'   => esc_html__( 'These options can be overridden from Operating Hours Settings.', 'tourfic' ),
					'docs'  => esc_url('https://themefic.com/docs/tourfic/settings/car-options/#Single_Page_Settings')
				),

				array(
					'id'        => 'disable-car-time-slots',
					'type'      => 'switch',
					'label'     => esc_html__( 'Modify Time Slots', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => false
				),
				array(
					'id'       => 'car_time_interval',
					'type'     => 'number',
					'label'    => esc_html__( 'Time Interval', 'tourfic' ),
					'subtitle' => esc_html__( 'Set the time interval for search form time slots.', 'tourfic' ),
					'default'  => '30',
					'attributes' => array(
						'min' => '10',
						'max' => '60',
					),
					'dependency' => array( 'disable-car-time-slots', '==', '1' ),
				),
				
			),
		),

		//Frontend Dashboard
		//AI Settings
		//user options
		// Multi Vendor
		// Search Options
		'search'                => array(
			'title'  => esc_html__( 'Search', 'tourfic' ),
			'icon'   => 'fas fa-search',
			'fields' => array(
				array(
					'id'      => 'search-option-heading',
					'type'    => 'heading',
					'title' => esc_html__( 'Search Page Settings', 'tourfic' ),
					'content'   => esc_html__( 'These settings apply to the search result page of Hotels/Tours/Apartments.', 'tourfic' ),
					'class'   => 'tf-field-class',
					'docs' => esc_url('https://themefic.com/docs/tourfic/tourfic-settings/search-page/')
				),
				// Registration
				array(
					'id'          => 'search-result-page',
					'type'        => 'select2',
					'placeholder' => esc_html__( 'Select a page', 'tourfic' ),
					'label'       => esc_html__( 'Select Search Result Page', 'tourfic' ),
					/* translators: %s: Page template name wrapped in <code> tag */
					'description' => sprintf( esc_html__( 'This page shows search-form results and uses the Tourfic: Search Result Sidebar. Select the %s page template. Service archives are generated routes and do not appear under Pages.', 'tourfic' ), '<code>' . esc_html__( 'Tourfic - Search Results', 'tourfic' ) . '</code>' ),
					'options'     => 'posts',
					'query_args'  => array(
						'post_type'      => 'page',
						'posts_per_page' => - 1,
					),
					'default'     => !empty( get_option( 'tourfic_search_page_id' ) ) ? get_option( 'tourfic_search_page_id' ) : tourfic_search_page_default(),
				),

				array(
					'id'       => 'posts_per_page',
					'type'     => 'number',
					'label'    => esc_html__( 'Search Items to show per page', 'tourfic' ),
					'subtitle' => esc_html__( 'Add the total number of hotels/tours/apartments you want to show per page on the Search result.', 'tourfic' ),
					'default'  => 8,
				),

				//Hotel Search
				array(
					'id'       => 'hotel_search_heading',
					'type'     => 'heading',
					'title'    => esc_html__( 'Hotel Search', 'tourfic' ),
				),
				array(
					'id'        => 'date_hotel_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Date Required in Hotel Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Activate this feature to enable users to pick their check-in and check-out dates for searching.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => true,
				),
				array(
					'id'        => 'disable_hotel_child_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Child in Hotel Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Turn on this setting to hide the child option from the search form.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
				),
				array(
					'id'        => 'required_location_hotel_search',
					'type'      => 'switch',
					'label'     => esc_html__( ' Location Required in Hotel Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Enable this setting to make the location field required for the search form.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => true,
				),
				array(
					'id'        => 'hide_hotel_location_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Hide Location in Hotel Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Enable this setting to hide the location option from the search form.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => false,
					'dependency' => array( "required_location_hotel_search", "==", "false")
				),
				
				//Room Search
				array(
					'id'       => 'room_search_heading',
					'type'     => 'heading',
					'title'    => esc_html__( 'Room Search', 'tourfic' ),
				),
				array(
					'id'        => 'date_room_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Date Required in Room Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Activate this feature to enable users to pick their check-in and check-out dates for searching.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => true,
				),
				array(
					'id'        => 'disable_room_child_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Child in Room Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Turn on this setting to hide the child option from the search form.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
				),

				//Tour Search
				array(
					'id'       => 'tour_search_heading',
					'type'     => 'heading',
					'title'    => esc_html__( 'Tour Search', 'tourfic' ),
				),
				array(
					'id'        => 'date_tour_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Date Required in Tour Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Activate this feature to enable users to pick their check-in and check-out dates for searching.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => true,
				),
				array(
					'id'        => 'disable_child_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Child in Tour Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Turn on this setting to hide the child option from the search form.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
				),
				array(
					'id'        => 'disable_infant_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Infant in Tour Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Turn on this setting to hide the infant option from the search form.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
				),
				array(
					'id'        => 'required_location_tour_search',
					'type'      => 'switch',
					'label'     => esc_html__( ' Location Required in Tour Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Enable this setting to make the location field required for the search form.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => true,
				),
				array(
					'id'        => 'hide_tour_location_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Hide Location in Tour Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Enable this setting to hide the location option from the search form.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => false,
					'dependency' => array( "required_location_tour_search", "==", "false")
				),
				array(
					'id'       => 'apartment_search_heading',
					'type'     => 'heading',
					'title'    => esc_html__( 'Apartment Search', 'tourfic' ),
				),
				array(
					'id'        => 'date_apartment_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Date Required in Apartment Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Activate this feature to enable users to pick their check-in and check-out dates for searching.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
				),
				array(
					'id'        => 'disable_apartment_child_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Child in Apartment Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Turn on this setting to hide the child option from the search form.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
				),
				array(
					'id'        => 'disable_apartment_infant_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Disable Infant in Apartment Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Turn on this setting to hide the infant option from the search form.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
				),
				array(
					'id'       => 'car_search_heading',
					'type'     => 'heading',
					'title'    => esc_html__( 'Car Search', 'tourfic' ),
				),
				array(
					'id'        => 'pick_drop_car_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Pickup & Dropoff Location Required in Car Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Activate this feature to enable users to pick their pickup and dropoff Location for searching.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => true
				),
				array(
					'id'        => 'pick_drop_date_car_search',
					'type'      => 'switch',
					'label'     => esc_html__( 'Pickup & Dropoff Date Required in Car Search', 'tourfic' ),
					'subtitle'  => esc_html__( 'Activate this feature to enable users to pick their pickup and dropoff Date for searching.', 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
					'default'   => true
				),
			),
		),

		// Miscellaneous Options
		'miscellaneous'         => array(
			'title'  => esc_html__( 'Miscellaneous', 'tourfic' ),
			'icon'   => 'fas fa-globe',
			'fields' => array(),
		),
		/**
		 * Login Register Settings
		 *
		 * Sub Menu
		 */
		/**
		 * Google Map
		 *
		 * Sub Menu
		 */
		'map_settings'          => array(
			'title'  => esc_html__( 'Map Settings', 'tourfic' ),
			'parent' => 'miscellaneous',
			'icon'   => 'fas fa-umbrella-beach',
			'fields' => array(
				array(
					'id'      => 'map_settings_heading',
					'type'    => 'heading',
					'title' => esc_html__( 'Map Settings', 'tourfic' )
				),
				array(
					'id'       => 'google-page-option',
					'type'     => 'select',
					'label'    => esc_html__( 'Select Map', 'tourfic' ),
					'subtitle' => esc_html__( 'This map is used to dynamically search your hotel/tour location on the option panel. The frontend map information is based on this data. We use "OpenStreetMap” by default. You can also use Google Map. To use Google map, you need to insert your Google Map API Key.', 'tourfic' ),
					'options'  => array(
						'default' => esc_html__( 'Default Map', 'tourfic' ),
					),
					'default'  => 'default'
				),
			),
		),
		/**
		 * Wishlist
		 *
		 * Sub Menu
		 */
		'wishlist'              => array(
			'title'  => esc_html__( 'Wishlist', 'tourfic' ),
			'parent' => 'miscellaneous',
			'icon'   => 'fas fa-heart',
			'fields' => array(
				array(
					'id'      => 'wishlist_heading',
					'type'    => 'heading',
					'title' => esc_html__( 'Wishlist Settings', 'tourfic' ),
					'content' => esc_html__( 'The wishlist feature enables customers to curate a collection of hotels, tours, and apartments they are interested in or plan to book in the future.', 'tourfic' ),
					'docs' => esc_url('https://themefic.com/docs/tourfic/tourfic-settings/tourfic-miscellaneous/#wishlist-settings')
 				),

				array(
					'id'      => 'wl-for',
					'type'    => 'checkbox',
					'label'   => esc_html__( 'Enable Wishlist for', 'tourfic' ),
					'options' => array(
						'li' => esc_html__( 'Logged in User', 'tourfic' ),
						'lo' => esc_html__( 'Logged out User', 'tourfic' ),
					),
					'default' => array( 'li', 'lo' )
				),

				array(
					'id'      => 'wl-bt-for',
					'type'    => 'checkbox',
					'label'   => esc_html__( 'Show Wishlist Button on', 'tourfic' ),
					'options' => array(
						'1' => esc_html__( 'Single Hotel Page', 'tourfic' ),
						'2' => esc_html__( 'Single Tour Page', 'tourfic' ),
						'3' => esc_html__( 'Single Apartment Page', 'tourfic' ),
					),
					'default' => array( '1', '2', '3' ),
				),

				array(
					'id'          => 'wl-page',
					'type'        => 'select2',
					'label'       => esc_html__( 'Select Wishlist Page', 'tourfic' ),
					'subtitle' => esc_html__( 'Choose a page to serve as the wishlist Page.', 'tourfic' ),
					'placeholder' => esc_html__( 'Select Wishlist Page', 'tourfic' ),
					'options'     => 'posts',
					'query_args'  => array(
						'post_type'      => 'page',
						'posts_per_page' => - 1,
						'orderby'        => 'post_title',
						'order'          => 'ASC'
					),
					'default' => !empty( get_option('tourfic_wishlist_page_id') ) ? get_option('tourfic_wishlist_page_id') : tourfic_wishlist_page_default(),
				),
			),
		),

		/**
		 * Permalink Settings
		 *
		 * Sub Menu
		 */

		'permalink' => array(
			'title'  => esc_html__( 'Permalink Settings', 'tourfic' ),
			'icon'   => 'fas fa-link',
			'fields' => array(
				array(
					'id'      => 'permalink_heading',
					'type'    => 'heading',
					'title' => esc_html__( 'Permalink Settings', 'tourfic' ),
					'content' => esc_html__( 'Select the URL structure for your Hotels, Tours, and Apartments listings.', 'tourfic' ),
					'docs' => esc_url('https://themefic.com/docs/tourfic/tourfic-settings/tourfic-miscellaneous/#permalink-settings')
				),

				array(
					'id'       => 'tour-permalink-setting',
					'type'     => 'text',
					'label'    => esc_html__( 'Tour Permalink', 'tourfic' ),
					'subtitle' => esc_html__( 'Enter a permalink for your tour archive page.', 'tourfic' ),
					'default' => "tours",
					'placeholder' => !empty(get_option("tourfic_tour_slug")) ? get_option("tourfic_tour_slug") : "tours",
					
				),
				array(
					'id'       => 'hotel-permalink-setting',
					'type'     => 'text',
					'label'    => esc_html__( 'Hotel Permalink', 'tourfic' ),
					'subtitle' => esc_html__( 'Enter a permalink for your hotel archive page.', 'tourfic' ),
					'default' => "hotels",
					'placeholder' => ! empty(get_option("tourfic_hotel_slug")) ? get_option("tourfic_hotel_slug") : "hotels",
				),
				array(
					'id'       => 'apartment-permalink-setting',
					'type'     => 'text',
					'label'    => esc_html__( 'Apartment Permalink', 'tourfic' ),
					'subtitle' => esc_html__( 'Enter a permalink for your apartment archive page.', 'tourfic' ),
					'default' => "apartments",
					'placeholder' => ! empty(get_option("tourfic_apartment_slug")) ? get_option("tourfic_apartment_slug") : "apartments",
				),
				array(
					'id'       => 'car-permalink-setting',
					'type'     => 'text',
					'label'    => esc_html__( 'Car Permalink', 'tourfic' ),
					'subtitle' => esc_html__( 'Enter a permalink for your car archive page.', 'tourfic' ),
					'default' => "cars",
					'placeholder' => ! empty(get_option("tourfic_car_slug")) ? get_option("tourfic_car_slug") : "cars",
				),
			),
		),
		/**
		 * Review
		 *
		 * Sub Menu
		 */

		'review'       => array(
			'title'  => esc_html__( 'Review', 'tourfic' ),
			'parent' => 'miscellaneous',
			'icon'   => 'fas fa-star',
			'fields' => array(
				array(
					'id'      => 'review_heading',
					'type'    => 'heading',
					'title' => esc_html__( 'Review Settings', 'tourfic' ),
					'content' => esc_html__( 'Configure your Hotel/Tour/Apartment Customer Review Section through this settings panel.', 'tourfic' ),
					'docs' => esc_url('https://themefic.com/docs/tourfic/tourfic-settings/tourfic-miscellaneous/#review-settings')
				),
				array(
					'id'      => 'r-for',
					'type'    => 'checkbox',
					'label'   => esc_html__( 'Enable Review for', 'tourfic' ),
					'options' => array(
						'li' => esc_html__( 'Logged in User', 'tourfic' ),
					),
					'default' => array( 'li' ),
				),

				array(
					'id'        => 'r-auto-publish',
					'type'      => 'switch',
					'label'     => esc_html__( 'Auto Publish Review', 'tourfic' ),
					'subtitle'  => esc_html__( "Reviews will be set to pending by default, awaiting administrative approval. However, if enabled, reviews will be automatically published without requiring the admin's approval.", 'tourfic' ),
					'label_on'  => esc_html__( 'Yes', 'tourfic' ),
					'label_off' => esc_html__( 'No', 'tourfic' ),
				),

				array(
					'id'      => 'r-base',
					'type'    => 'radio',
					'label'   => esc_html__( 'Review Parameter', 'tourfic' ),
					'subtitle' => esc_html__( 'Select the option to calculate reviews on a scale of either 5 or 10.', 'tourfic' ),
					'options' => array(
						'5'  => esc_html__( '5', 'tourfic' ),
						'10' => esc_html__( '10', 'tourfic' ),
					),
					'default' => '5',
				),

				array(
					'id'       => 'r-hotel',
					'class'    => 'disable-sortable',
					'type'     => 'repeater',
					'button_title' => esc_html__( 'Add New', 'tourfic' ),
					'label'        => esc_html__( 'Review Fields for Hotels', 'tourfic' ),
					'subtitle'     => esc_html__( 'Design customer review fields for hotels. Custom fields are permitted.', 'tourfic' ),
					'max'      => '6',
					'drag_only'   => true,
					'field_title'  => 'r-field-type',
					'fields'   => array(
						array(
							'id'    => 'r-field-type',
							'type'  => 'text',
							'label' => esc_html__( 'Review for', 'tourfic' ),
						),

					),
					'default'  => array(
						array(
							'r-field-type' => esc_html__( 'Staff', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Facilities', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Cleanliness', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Comfort', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Value for money', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Location', 'tourfic' ),
						),
					)
				),
				array(
					'id'       => 'r-room',
					'class'    => 'disable-sortable',
					'type'     => 'repeater',
					'button_title' => esc_html__( 'Add New', 'tourfic' ),
					'label'        => esc_html__( 'Review Fields for Rooms', 'tourfic' ),
					'subtitle'     => esc_html__( 'Design customer review fields for rooms. Custom fields are permitted.', 'tourfic' ),
					'max'      => '6',
					'drag_only'   => true,
					'field_title'  => 'r-field-type',
					'fields'   => array(
						array(
							'id'    => 'r-field-type',
							'type'  => 'text',
							'label' => esc_html__( 'Review for', 'tourfic' ),
						),

					),
					'default'  => array(
						array(
							'r-field-type' => esc_html__( 'Staff', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Facilities', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Cleanliness', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Comfort', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Value for money', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Location', 'tourfic' ),
						),
					)
				),
				array(
					'id'       => 'r-tour',
					'type'     => 'repeater',
					'button_title' => esc_html__( 'Add New', 'tourfic' ),
					'label'        => esc_html__( 'Review Fields for Tours', 'tourfic' ),
					'subtitle'     => esc_html__( 'Design customer review fields for tours. Custom fields are permitted.', 'tourfic' ),
					'max'      => '6',
					'drag_only'   => true,
					'field_title'  => 'r-field-type',
					'fields'   => array(

						array(
							'id'    => 'r-field-type',
							'type'  => 'text',
							'label' => esc_html__( 'Review for', 'tourfic' ),
						),

					),
					'default'  => array(
						array(
							'r-field-type' => esc_html__( 'Guide', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Transportation', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Value for money', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Safety', 'tourfic' ),
						),
					)
				),
				array(
					'id'       => 'r-apartment',
					'class'    => 'disable-sortable',
					'type'     => 'repeater',
					'button_title' => esc_html__( 'Add New', 'tourfic' ),
					'label'    => esc_html__( 'Review Fields for Apartments', 'tourfic' ),
					'subtitle' => esc_html__( 'Design customer review fields for apartments. Custom fields are permitted.', 'tourfic' ),
					'max'      => '6',
					'drag_only'   => true,
					'field_title'  => 'r-field-type',
					'fields'   => array(
						array(
							'id'    => 'r-field-type',
							'type'  => 'text',
							'label' => esc_html__( 'Review for', 'tourfic' ),
						),

					),
					'default'  => array(
						array(
							'r-field-type' => esc_html__( 'Staff', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Facilities', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Cleanliness', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Comfort', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Value for money', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Location', 'tourfic' ),
						),
					)
				),

				array(
					'id'       => 'r-car',
					'class'    => 'disable-sortable',
					'type'     => 'repeater',
					'button_title' => esc_html__( 'Add New', 'tourfic' ),
					'label'        => esc_html__( 'Review Fields for Cars', 'tourfic' ),
					'subtitle'     => esc_html__( 'Design customer review fields for cars. Custom fields are permitted.', 'tourfic' ),
					'max'      => '6',
					'drag_only'   => true,
					'field_title'  => 'r-field-type',
					'fields'   => array(
						array(
							'id'    => 'r-field-type',
							'type'  => 'text',
							'label' => esc_html__( 'Review for', 'tourfic' ),
						),

					),
					'default'  => array(
						array(
							'r-field-type' => esc_html__( 'Staff', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Facilities', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Cleanliness', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Comfort', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Value for money', 'tourfic' ),
						),
						array(
							'r-field-type' => esc_html__( 'Location', 'tourfic' ),
						),
					)
				),


				array(
					'id'       => 'tf_delete_old_review_fields_button',
					'type'     => 'callback',
					'function' => array( '\Tourfic\App\TF_Review', 'tf_delete_old_review_fields_button'),
				),
				array(
					'id'       => 'tf_delete_old_complete_review_button',
					'type'     => 'callback',
					'function' => array( '\Tourfic\App\TF_Review', 'tf_delete_old_complete_review_button' ),
				),

			),
		),
		/**
		 * optimization Settings
		 *
		 * Sub Menu
		 */
		'optimization' => array(
			'title'  => esc_html__( 'Optimization', 'tourfic' ),
			'parent' => 'miscellaneous',
			'icon'   => 'fas fa-star',
			'fields' => array(
				array(
					'id'      => 'optimization_heading',
					'type'    => 'heading',
					'title' => esc_html__( 'Minification Settings', 'tourfic' ),
					'content'  => esc_html__( "Enhance your website's performance by activating the minification for the files listed below. After enabling each setting, please conduct a thorough test of your site to ensure that these changes do not negatively impact your website's functionality.", 'tourfic' ),
					'docs' => esc_url('https://themefic.com/docs/tourfic/tourfic-settings/optimization-settings/')
				),
				array(
					'id'        => 'css_min',
					'type'      => 'switch',
					'label'     => esc_html__( 'Minify CSS', 'tourfic' ),
					'subtitle'  => esc_html__( 'Enable/disable Minification of CSS files included with Tourfic.', 'tourfic' ),
					'label_on'  => esc_html__( 'Enabled', 'tourfic' ),
					'label_off' => esc_html__( 'Disabled', 'tourfic' ),
					'default'   => true,
				),

				array(
					'id'        => 'js_min',
					'type'      => 'switch',
					'label'     => esc_html__( 'Minify JS', 'tourfic' ),
					'subtitle'  => esc_html__( 'Enable/disable Minification of JS files included with Tourfic.', 'tourfic' ),
					'label_on'  => esc_html__( 'Enabled', 'tourfic' ),
					'label_off' => esc_html__( 'Disabled', 'tourfic' ),
					'default'   => true,
				),

			),
		),

		// Email Settings
		'email-settings'          => array(
			'title'  => esc_html__( 'Email Settings', 'tourfic' ),
			'icon'   => 'fa fa-envelope',
			'fields' => array(),
		),

		//email template settings
		'email_templates' => array(
			'title'  => esc_html__( 'Email Templates', 'tourfic' ),
			'parent' => 'email-settings',
			'icon'   => 'fas fa-cogs',
			'fields' => array(
				array(
					'id'   => 'email-settings',
					'type' => 'tab',
					'label' => esc_html__('Email Templates', 'tourfic'),
					'subtitle'   => esc_html__( 'Tourfic provides a robust and sophisticated Email Template feature, enabling you to easily design and personalize impressive email templates for your business communications.', 'tourfic' ),
					'tabs' => array(
						array(
							'id'     => 'admin_emails',
							'title'  => esc_html__( 'Admin Email', 'tourfic' ),
							'icon'   => 'fa fa-gear',
							'fields' => array(
								//file upload
								array(
									'id'    => 'brand_logo',
									'type'  => 'image',
									'label' => esc_html__( 'Admin Email Logo', 'tourfic' ),
								),
								array(
									'id'      => 'send_notification',
									'type'    => 'select',
									'label'   => esc_html__( 'Send Notification', 'tourfic' ),
									'options' => array(
										'admin'        => esc_html__( 'Admin', 'tourfic' ),
										'admin_vendor' => esc_html__( 'Admin + Vendor', 'tourfic' ),
										'turn_off'     => esc_html__( 'Turn Off', 'tourfic' ),
									),
									'default' => 'admin',
								),
								array(
									'id'      => 'sale_notification_email',
									'type'    => 'text',
									'label'   => esc_html__( 'Sale Notification Email', 'tourfic' ),
									'default' => get_bloginfo( 'admin_email' ),
								),
								//enable disable admin email
								array(
									'id'      => 'admin_email_disable',
									'type'    => 'switch',
									'label'   => esc_html__( 'Disable Admin Email', 'tourfic' ),
									'default' => 'false',
								),
								//heading
								array(
									'id'    => 'admin_email_heading',
									'type'  => 'heading',
									'title' => esc_html__( 'Admin Email Setting', 'tourfic' ),
								),
								array(
									'id'      => 'admin_email_subject',
									'type'    => 'text',
									'label'   => esc_html__( 'Booking Email Subject', 'tourfic' ),
									'default' => esc_html__( 'New Tour Booking', 'tourfic' ),
								),
								array(
									'id'      => 'email_from_name',
									'type'    => 'text',
									'label'   => esc_html__( 'Email From Name', 'tourfic' ),
									'default' => get_bloginfo( 'name' ),
								),
								array(
									'id'      => 'email_from_email',
									'type'    => 'text',
									'label'   => esc_html__( 'Email From Email', 'tourfic' ),
									'default' => get_bloginfo( 'admin_email' ),
								),
								array(
									'id'      => 'order_email_heading',
									'type'    => 'text',
									'label'   => esc_html__( 'Order Email Heading', 'tourfic' ),
									'default' => esc_html__( 'You booking has been received', 'tourfic' ),
								),
								//type color
								array(
									'id'       => 'email_heading_bg',
									'type'     => 'color',
									'label'    => esc_html__( 'Email header background color', 'tourfic' ),
									'default'  => array(
										'bg_color' => '#0209AF'
									),
									'multiple' => true,
									'inline'   => true,
									'colors'   => array(
										'bg_color' => esc_html__( 'Background Color', 'tourfic' ),
									)
								),
								//email body
								array(
									'id'          => 'admin_booking_email_template',
									'type'        => 'editor',
									'label'       => esc_html__( 'Booking Confirmation Template', 'tourfic' ),
									'default'     => Tourfic\Admin\Emails\TF_Handle_Emails::get_email_template( 'order_confirmation', '', 'admin' ),
									'description' => esc_html__( 'This template will be sent to admin', 'tourfic' )
								),
							),
						),

						//customer email tab
						array(
							'id'     => 'customer-email',
							'title'  => esc_html__( 'Customer Email', 'tourfic' ),
							'icon'   => 'fa fa-envelope',
							'fields' => array(
								//disable customer email
								array(
									'id'      => 'customer_email_disable',
									'type'    => 'switch',
									'label'   => esc_html__( 'Disable Customer Email', 'tourfic' ),
									'default' => 'false',
								),
								array(
									'id'      => 'customer_confirm_email_subject',
									'type'    => 'text',
									'label'   => esc_html__( 'Booking Confirmation Email Subject', 'tourfic' ),
									'default' => esc_html__( 'Your booking has been confirmed', 'tourfic' ),
								),
								//from name
								array(
									'id'      => 'customer_from_name',
									'type'    => 'text',
									'label'   => esc_html__( 'Email From Name', 'tourfic' ),
									'default' => get_bloginfo( 'name' ),
								),
								//from email
								array(
									'id'      => 'customer_from_email',
									'type'    => 'text',
									'label'   => esc_html__( 'Email From Email', 'tourfic' ),
									'default' => get_bloginfo( 'admin_email' ),
								),
								array(
									'id'          => 'customer_confirm_email_template',
									'type'        => 'editor',
									'label'       => esc_html__( 'Booking Confirmation Email', 'tourfic' ),
									'default'     => \Tourfic\Admin\Emails\TF_Handle_Emails::get_email_template( 'order_confirmation', '', 'customer' ),
									'description' => esc_html__( 'This template will be sent to customer after booking is confirmed.', 'tourfic' ),
								),
							),
						),
					),
				),
				//notice field
				array(
					'id'      => 'notice',
					'type'    => 'notice',
					'class'   => 'info',
					'title'   => esc_html__( 'Email Shortcodes', 'tourfic' ),
					'content' => wp_kses_post(
						__( 
							'You can use the following placeholders in the email body:<br><br>
							<strong>{order_id}</strong> : To display the booking ID.<br>
							<strong>{booking_id}</strong> : To display the booking ID.<br>
							<strong>{booking_date}</strong> : To display the booking date.<br>
							<strong>{fullname}</strong> : To display the customer name.<br>
							<strong>{user_email}</strong> : To display the customer email.<br>
							<strong>{phone}</strong> : To display the customer phone.<br>
							<strong>{address}</strong> : To display the customer address.<br>
							<strong>{city}</strong> : To display the customer city.<br>
							<strong>{country}</strong> : To display the customer country.<br>
							<strong>{zip}</strong> : To display the customer zip.<br>
							<strong>{booking_details}</strong> : To display the booking details.<br>
							<strong>{shipping_address}</strong> : To display the shipping address.<br>
							<strong>{shipping_method}</strong> : To display the shipping method.<br>
							<strong>{shipping_city}</strong> : To display the shipping city.<br>
							<strong>{shipping_country}</strong> : To display the shipping country.<br>
							<strong>{shipping_zip}</strong> : To display the shipping zip.<br>
							<strong>{order_total}</strong> : To display the total price.<br>
							<strong>{order_subtotal}</strong> : To display the subtotal price.<br>
							<strong>{order_date}</strong> : To display the order date.<br>
							<strong>{order_status}</strong> : To display the order status.<br>
							<strong>{payment_method}</strong> : To display the payment method.<br>
							<strong>{booking_url}</strong> : To display the booking URL.<br>
							<strong>{site_name}</strong> : To display the site name.<br>
							<strong>{site_url}</strong> : To display the site URL.<br>',
							'tourfic'
						)
					),
				),
			),
		),

		/**
		 * Import/Export
		 *
		 * Main menu
		 */
		'import_export' => array(
			'title' => esc_html__( 'Import/Export', 'tourfic' ),
			'icon' => 'fas fa-hdd',
			'fields' => array(
				array(
					'id'      => 'export-import-notice-one',
					'type'    => 'heading',
					'title'   => esc_html__('Import/Export', 'tourfic'),
					'docs' => esc_url('https://themefic.com/docs/tourfic/settings/import-export/'),
				),
				array(
					'id' => 'backup',
					'type' => 'backup',
				),

			),
		),

		'pro_options' => array(
			'title'  => esc_html__( 'Pro Options', 'tourfic' ),
			'icon'   => 'fa-solid fa-crown',
			'fields' => array(
				array(
					'id'       => 'tourfic_pro_features',
					'type'     => 'callback',
					'function' => 'tourfic_render_pro_options',
				),
			),
		),
	),
) );
