<?php

namespace Tourfic\App;

defined( 'ABSPATH' ) || exit;

use Tourfic\Classes\Helper;
use \Tourfic\Classes\Car_Rental\Pricing;

class TF_Review {

    use \Tourfic\Traits\Singleton;

    function __construct() {

        // All Constatns
        $this->define_review_constants();

        // All Action hooks
        add_action( "admin_init", array($this, "tf_remove_comment_meta_box"));
        add_action( 'wp_enqueue_scripts', array($this, 'tf_review_script'), 99999 );
        add_action( 'comment_post', array( $this, 'tf_save_rating' ), 10, 3 );
        add_action( 'comment_form_after_fields', array( $this, 'tf_review_nonce_field' ) );
        add_action( 'comment_form_logged_in_after', array( $this, 'tf_review_nonce_field' ) );
        add_action( 'wp_insert_comment', array( $this, 'tf_auto_approve_comments' ) );
        add_action( 'wp_ajax_tourfic_delete_old_review_fields', array( $this, 'tf_delete_old_review_fields' ) );
        add_action( 'set_comment_cookies', array( $this, "tf_set_comment_cookie_callback"), 10, 2);
        
        // All Filter hooks
        add_filter( 'comments_open', array( $this, 'tf_comments_open' ), 99, 2 );
        add_filter( 'allow_empty_comment', '__return_true' );
        add_filter( 'comment_link', array( $this, 'tf_comment_reply_link_filter' ) );
        add_filter( 'comment_post_redirect', array( $this, 'tf_redirect_user_to_previous_url' ) );

    }

    static function define_review_constants() {
        define( 'TOURFIC_COMMENT_META', 'tf_comment_meta' );
        define( 'TOURFIC_TOTAL_RATINGS', 'tf_total_ratings' );
        define( 'TOURFIC_BASE_RATE', 'tf_base_rate' );
    }

    function tf_remove_comment_meta_box() {
        remove_meta_box( 'commentsdiv', array( 'tf_hotel', 'tf_tours' ), 'normal' );
    }

    function tf_review_script() {

        if ( is_singular( array( 'tf_hotel', 'tf_tours', 'tf_apartment', 'tf_room' ) ) ) {
    
            /**
             * jquery-validate
             *
             * v1.19.5
             */
			wp_enqueue_script( 'jquery-validate', TOURFIC_ASSETS_APP_URL . 'libs/jquery-validate/jquery.validate.min.js', array( 'jquery' ), '1.22.1', true );
            
            $data = '
            
                jQuery(document).ready(function($) {
                    $("#commentform").validate({
                        ignore: [],
                        rules: {
                            "tf_comment_meta[]": {
                                required: true,
                            },
                            author: {
                                required: true,
                            },
                            email: {
                                required: true,
                            }
                        },
                        messages: {
                            "tf_comment_meta[]": "' . esc_html__( "Please provide a ratings", "tourfic" ) . '",
                        },
                        errorElement: "span",
                        errorPlacement: function(error, element) {
                            if (element.is(":radio")) {
                                error.appendTo(element.parents(".tf-form-single-rating"));
                            } else { // This is the default behavior
                                error.insertAfter(element);
                            }
                        }
                    });
                });
            
            ';
    
            wp_add_inline_script( 'jquery-validate', $data );
    
        }
    
    }

    function tf_review_nonce_field() {
        $post_id = get_the_ID();
        if ( ! $post_id || ! in_array( get_post_type( $post_id ), array( 'tf_hotel', 'tf_tours', 'tf_apartment', 'tf_room' ), true ) ) {
            return;
        }

        wp_nonce_field( 'tourfic_save_rating_' . $post_id, 'tourfic_rating_nonce' );
    }

    function tf_save_rating( $comment_id, $comment_approved, $commentdata ) {
		$post_id = ! empty( $commentdata['comment_post_ID'] ) ? absint( $commentdata['comment_post_ID'] ) : 0;
		if ( ! $post_id || ! in_array( get_post_type( $post_id ), array( 'tf_hotel', 'tf_tours', 'tf_apartment', 'tf_room' ), true ) ) {
			return;
		}

		$nonce = isset( $_POST['tourfic_rating_nonce'] )
			? sanitize_text_field( wp_unslash( $_POST['tourfic_rating_nonce'] ) )
			: '';
		if ( ! wp_verify_nonce( $nonce, 'tourfic_save_rating_' . $post_id ) ) {
			return;
		}

			$submitted_ratings = isset( $_POST[ TOURFIC_COMMENT_META ] ) && is_array( $_POST[ TOURFIC_COMMENT_META ] )
				? map_deep( wp_unslash( $_POST[ TOURFIC_COMMENT_META ] ), 'sanitize_text_field' )
				: array();
		if ( empty( $submitted_ratings ) ) {
			return;
		}

		$rating_limit = max( 1, absint( Helper::tfopt( 'r-base' ) ?? 5 ) );
		$ratings      = array();
		foreach ( $submitted_ratings as $field_name => $rating ) {
			if ( ! is_scalar( $field_name ) || ! is_scalar( $rating ) ) {
				continue;
			}

			$field_name = sanitize_text_field( (string) $field_name );
			$rating     = absint( $rating );
			if ( '' !== $field_name && $rating >= 1 && $rating <= $rating_limit ) {
				$ratings[ $field_name ] = $rating;
			}
		}

		if ( empty( $ratings ) ) {
			return;
		}

		add_comment_meta( $comment_id, TOURFIC_COMMENT_META, $ratings );
		add_comment_meta( $comment_id, TOURFIC_BASE_RATE, $rating_limit );
	}

    function tf_auto_approve_comments( $comment_id ) {
        $comment                     = [];
        $comment['comment_ID']       = $comment_id;
        $comment['comment_approved'] = intval( Helper::tfopt( 'r-auto-publish' ) ?? 0 );
        wp_update_comment( $comment );
    }

    function tf_comments_open( $open, $post_id ) {

        $post = get_post( $post_id );
    
        if ( 'tf_hotel' == $post->post_type || 'tf_tours' == $post->post_type || 'tf_apartment' == $post->post_type || 'tf_room' == $post->post_type ) {
            $open = true;
        }
    
        return $open;
    
    }

    function tf_comment_reply_link_filter( $content ) {
        return '<div id="tf-rating" style="display: none">' . $content . '</div>';
    }

    function tf_redirect_user_to_previous_url() {
        return wp_get_referer();
    }

    public static function tf_delete_old_review_fields_button() {
        echo '
        <div class="csf-title">
            <h4>' . esc_html__( "Delete Old Review Fields", "tourfic" ) . '</h4>
            <div class="csf-subtitle-text">' . wp_kses_post(__("Delete review fields that don't match with the present fields.<br><b style='color: red;'>Be aware! You will lose your old data!</b>", 'tourfic')) . '</div>
        </div>
        <div class="csf-fieldset">
            <button type="button" data-delete-all="no" class="button button-large csf-warning-primary tf-del-old-review-fields tf-order-remove">' . esc_html__( "Delete Fields", "tourfic" ) . '</button>
        </div>
        <div class="clear"></div>
        ';
    }

    public static function tf_delete_old_complete_review_button() {

        echo '
        <div class="csf-title">
            <h4>' . esc_html__( "Delete Old Reviews", "tourfic" ) . '</h4>
            <div class="csf-subtitle-text">' .  wp_kses_post(
            __( "Delete reviews that don't have any review (rating) fields.<br><b style='color: red;'>Be aware! You will lose your old data!</b>", 'tourfic' )) .'</div>
        </div>
        <div class="csf-fieldset">
            <button type="button" data-delete-all="yes" class="button button-large csf-warning-primary tf-del-old-review-fields tf-order-remove">' . esc_html__( "Delete Reviews", "tourfic" ) . '</button>
        </div>
        <div class="clear"></div>
        ';
    }

    function tf_delete_old_review_fields() {

        // Add nonce for security and authentication.
        check_ajax_referer('updates', '_ajax_nonce');

        // Check if the current user has the required capability.
		if (!current_user_can('manage_options')) {
			wp_send_json_error(esc_html__('You do not have permission to access this resource.', 'tourfic'));
			return;
		}
    
        global $wpdb;
    
        $comments = get_comments();
    
        foreach ( $comments as $comment ) {
    
            $review    = get_comment_meta( $comment->comment_ID, TOURFIC_COMMENT_META, true );
            $post_type = get_post_type( $comment->comment_post_ID );
            self::tf_get_review_fields( $fields, $post_type );
            if ( ! empty( $review ) ) {
    
                $counter = 0;
    
                foreach ( $review as $key => $r ) {
                    if ( ! in_array( $key, $fields ) ) {
                        unset( $review[ $key ] );
                    } else {
                        $counter ++;
                    }
                }
    
                update_comment_meta( $comment->comment_ID, TOURFIC_COMMENT_META, $review );
                $review = get_comment_meta( $comment->comment_ID, TOURFIC_COMMENT_META, true );
    
                if ( ! empty( $_POST['deleteAll'] ) && sanitize_text_field( wp_unslash( $_POST['deleteAll'] ) ) == 'yes' && count( $review ) == 0 ) {
                    wp_delete_comment( $comment, true );
                }
    
            } else {
    
                if ( ! empty( $_POST['deleteAll'] ) && sanitize_text_field( wp_unslash( $_POST['deleteAll'] ) ) == 'yes' ) {
                    wp_delete_comment( $comment, true );
                }
    
            }
        }
    
        wp_send_json_success( "Old review fields deleted." );
    }

    function tf_set_comment_cookie_callback ( $comment, $user ) {
        if ( ! is_user_logged_in() ) {
            $cookie_name  = 'tf_review_' . $comment->comment_ID;
            $cookie_value = '1';
            setcookie( $cookie_name, $cookie_value, time() + 100, "/" );
        }
    }

    public static function tf_review_form() {

		self::tf_get_review_fields( $fields );

		//Declare Vars
		$comment_send      = esc_html__( 'Submit', 'tourfic' );
		$comment_reply     = esc_html__( 'Write a Review', 'tourfic' );
		$comment_reply_to  = esc_html__( 'Reply', 'tourfic' );
		$comment_author    = esc_html__( 'Your Name', 'tourfic' );
		$comment_email     = esc_html__( 'Email Address', 'tourfic' );
		$comment_body      = esc_html__( 'Review Description', 'tourfic' );
		$comment_cookies_1 = esc_html__( ' By commenting you accept the', 'tourfic' );
		$comment_cookies_2 = esc_html__( ' Privacy Policy', 'tourfic' );
		$comment_before    = '';
		$comment_cancel    = esc_html__( 'Cancel Reply', 'tourfic' );
		$comment_meta      = self::tf_generate_review_meta_fields( $fields );
		
        //Array
		$comments_args = [
			//Define Fields
			'fields'               => [
				'author'  => '<div class="tf-visitor-info"><div><input type="text" id="author" name="author" aria-required="true" placeholder="' . $comment_author . '"/></div>',
				'email'   => '<div><input type="email" id="email" name="email" placeholder="' . $comment_email . '"/></div></div>',
				'cookies' => '',
			],
			'class_container'      => 'tf-review-form-container',
			'class_form'           => 'tf-review-form',
			// Change the title of send button
			'label_submit'         => $comment_send,
			// Change the title of the reply section
			'title_reply'          => null,
			// Change the title of the reply section
			'title_reply_to'       => $comment_reply_to,
			// Reply html start
			'title_reply_before'   => '<div id="reply-title" class="comment-reply-title" style="display:none">',
			// Reply html end
			'title_reply_after'    => '<span class="faq-indicator"> <i class="fa fa-angle-up" aria-hidden="true"></i> <i class="fa fa-angle-down" aria-hidden="true"></i> </span></div>',
			//Cancel Reply Text
			'cancel_reply_link'    => $comment_cancel,
			// Redefine your own textarea (the comment body).
			'comment_field'        => "{$comment_meta}<div class=\"review-desc\"><textarea id=\"comment\" name=\"comment\" aria-required=\"true\" placeholder=\"{$comment_body}\"></textarea></div>",
			//Message Before Comment
			'comment_notes_before' => $comment_before,
			// Remove "Text or HTML to be displayed after the set of comment fields".
			'comment_notes_after'  => '',
			//Submit Button ID
			'id_submit'            => 'comment-submit',
			//Submit Button html
			'submit_button'        => '<input name="%1$s" type="submit" id="%2$s" class="tf_btn tf_btn_small" value="%4$s" />',
			'submit_field'         => '<div class="tf-review-submit">%1$s %2$s</div>',
		];
		comment_form( $comments_args );
	}

    public static function tf_get_review_fields( &$fields, $type = null ) {

        $type = $type === null ? get_post_type() : 'tf_hotel';
        /**
         * Default fields until user save from option panel
         */
        $default_hotels_field     = [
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
        ];
        $default_rooms_field     = [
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
        ];
        $default_apartments_field = [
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
        ];

        $default_cars_field = [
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
        ];

        $default_tours_field      = [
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
        ];
    
        // If user does not have fields from settings, default fields will be loaded
        $tfopt_hotels     = ! empty( Helper::tf_data_types( Helper::tfopt( 'r-hotel' ) ) ) ? Helper::tf_data_types( Helper::tfopt( 'r-hotel' ) ) : $default_hotels_field;
        $tfopt_apartments = ! empty( Helper::tf_data_types( Helper::tfopt( 'r-apartment' ) ) ) ? Helper::tf_data_types( Helper::tfopt( 'r-apartment' ) ) : $default_apartments_field;
        $tfopt_tours      = ! empty( Helper::tf_data_types( Helper::tfopt( 'r-tour' ) ) ) ? Helper::tf_data_types( Helper::tfopt( 'r-tour' ) ) : $default_tours_field;
        $tfopt_cars      = ! empty( Helper::tf_data_types( Helper::tfopt( 'r-car' ) ) ) ? Helper::tf_data_types( Helper::tfopt( 'r-car' ) ) : $default_cars_field;
        $tfopt_rooms      = ! empty( Helper::tf_data_types( Helper::tfopt( 'r-room' ) ) ) ? Helper::tf_data_types( Helper::tfopt( 'r-room' ) ) : $default_rooms_field;
    
        if('tf_hotel' === $type){
            $fields = $tfopt_hotels;
        } elseif('tf_tours' === $type){
            $fields = $tfopt_tours;
        } elseif('tf_apartment' === $type){
            $fields = $tfopt_apartments;
        } elseif('tf_carrental' === $type){
            $fields = $tfopt_cars;
        }if('tf_room' === $type){
            $fields = $tfopt_rooms;
        }
        if ( ! empty( $fields ) && gettype( $fields ) == "string" ) {
            $tf_hotel_fields_value = preg_replace_callback( '!s:(\d+):"(.*?)";!', function ( $match ) {
                return ( $match[1] == strlen( $match[2] ) ) ? $match[0] : 's:' . strlen( $match[2] ) . ':"' . $match[2] . '";';
            }, $fields );
            $fields                = unserialize( $tf_hotel_fields_value, array( 'allowed_classes' => false ) );
        }
        if ( ! empty( $fields ) ) {
            $fields = array_map( function ( $i ) {
                return strtolower( $i['r-field-type'] );
            }, $fields );
        }
    }

    public static function tf_generate_review_meta_fields( $fields ) {

		$limit = ! empty( Helper::tfopt( 'r-base' ) ) ? Helper::tfopt( 'r-base' ) : 5;

		$html = '<div class="tf-rating-wrapper tf-star-base-'.$limit.'">';
        $counts = array_count_values($fields);
        $usage = [];
		foreach ( $fields as $key => $field ) {
			if ( empty( $field ) ) {
				continue;
			}
			$html .= '<div class="tf-form-single-rating">';
			$html .= sprintf( '<label for="rating">%s</label>', $field );

            if ($counts[$field] > 1) {
                if (isset($usage[$field])) {
                    $usage[$field]++;
                } else {
                    $usage[$field] = 1;
                }
                // Append an index to make it unique
                $field = $field . '_' . $usage[$field];
            }

			$html .= sprintf( '<div class="ratings-container star' . $limit . '">%s </div>', self::tf_generate_stars( $field ) );
			$html .= '</div>';
		}
		$html .= '</div>';

		return $html;
	}

    public static function tf_generate_stars( $key ) {

		$limit = ! empty( Helper::tfopt( 'r-base' ) ) ? Helper::tfopt( 'r-base' ) : 5;
		$html  = '';
		foreach ( array_reverse( range( 1, $limit, 1 ) ) as $i ) {
			$html .= "<input type=\"radio\" id=\"{$key}-{$i}\" name=\"tf_comment_meta[{$key}]\" value=\"{$i}\" required><label for=\"{$key}-{$i}\">{$i}</label>";
		}

		return $html;
	}

    public static function tf_average_ratings( $ratings = [] ) {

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

    public static function tf_average_rating_percent( $rating = 0, $total = 5 ) {
        if ( empty( $total ) ) {
            $total = 5;
        }
        $percent = ( $rating * 100 ) / $total;
    
        return sprintf( "%.2f", $percent );
    }

    public static function tf_calculate_user_ratings( $comment, &$overall_rating, &$total_rate ) {
        if ( ! is_array( $total_rate ) ) {
            $total_rate = array();
        }
        $tf_comment_meta = get_comment_meta( $comment->comment_ID, TOURFIC_COMMENT_META, true );
        $tf_base_rate    = get_comment_meta( $comment->comment_ID, TOURFIC_BASE_RATE, true );
    
        if ( $tf_comment_meta ) {
            $total_rate[] = self::tf_average_rating_change_on_base( self::tf_average_ratings( $tf_comment_meta ), $tf_base_rate );
    
            foreach ( $tf_comment_meta as $key => $ratings ) {
                // calculate rate
                $ratings = self::tf_average_rating_change_on_base( $ratings, $tf_base_rate );
    
                if ( is_array( $ratings ) ) {
                    $overall_rating[ $key ][] = tourfic_average_ratings( $ratings );
                } else {
                    $overall_rating[ $key ][] = $ratings;
                }
    
            }
        }
    }

    public static function tf_average_rating_change_on_base( $rating, $base_rate = 5 ) {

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

    public static function tf_single_rating_change_on_base( $rating, $base_rate = 5 ) {


        if ( $rating == 0 ) {
            return '';
        }
    
        $settings_base = ! empty ( Helper::tfopt( 'r-base' ) ) ? Helper::tfopt( 'r-base' ) : 5;
        $base_rate     = ! empty ( $base_rate ) ? $base_rate : 5;
    
        if ( $settings_base != $base_rate ) {
            if ( $settings_base > 5 ) {
                $rating = $rating * 2;
            } else {
                $rating = $rating / 2;
            }
        }
    
        $rating_star = ceil( $rating / 0.5 ) * 0.5;
    
        $icons = '';
        if ( $rating_star > 1.5 ) {
            if ( strpos( $rating_star, "." ) !== false ) {
                foreach ( range( 0, abs( $rating_star - 1 ) ) as $i ) {
                    $icons .= '<i class="fas fa-star"></i>';
                }
                $icons .= '<i class="fas fa-star-half-alt"></i>';
            } else {
                foreach ( range( 1, $rating_star ) as $i ) {
                    $icons .= '<i class="fas fa-star"></i>';
                }
            }
        } else if ( $rating_star == 1.5 ) {
            $icons .= '<i class="fas fa-star"></i>';
            $icons .= '<i class="fas fa-star-half-alt"></i>';
        } else if ( $rating_star == 1 ) {
            $icons .= '<i class="fas fa-star"></i>';
        } else if ( $rating_star == 0.5 ) {
            $icons .= '<i class="fas fa-star-half-alt"></i>';
        }
    
        return '<div>' . $icons . '</div><span>' . $rating .'</span>';
    }

    public static function tf_archive_single_rating( $post_id = null, $design = '' ) {

        $comments        = get_comments( [ 'post_id' => !empty($post_id) ? $post_id : get_the_ID(), 'status' => 'approve' ] );
        $tf_current_post =  !empty($post_id) ? get_post_type( $post_id ) : get_post_type();
        $tf_overall_rate = [];
        self::tf_calculate_comments_rating( $comments, $tf_overall_rate, $total_rate );
        if ( $comments ) {
            ob_start();
            ?>
            <?php
            $tf_tour_arc_selected_template = !empty($design) ? $design : (! empty( Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['tour-archive'] ) ?  Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['tour-archive'] : 'design-1');
            $tf_hotel_arc_selected_template = !empty($design) ? $design : (! empty( Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['hotel-archive'] ) ?  Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['hotel-archive'] : 'design-1');
            $tf_apartment_arc_selected_template = !empty($design) ? $design : (! empty( Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['apartment-archive'] ) ?  Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['apartment-archive'] : 'default');
            $tf_car_arc_selected_template = !empty($design) ? $design : (! empty( Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['car-archive'] ) ?  Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['car-archive'] : 'design-1');
            $tf_room_arc_selected_template = !empty($design) ? $design : (! empty( Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['room-archive'] ) ?  Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['room-archive'] : 'design-1');
            
            if( ( "tf_tours"==$tf_current_post && $tf_tour_arc_selected_template=="design-1" || $tf_tour_arc_selected_template=="design-3") || 
            ( "tf_hotel"==$tf_current_post && $tf_hotel_arc_selected_template=="design-1" || $tf_hotel_arc_selected_template=="design-3" ) ||
            ( "tf_apartment"==$tf_current_post && $tf_apartment_arc_selected_template=="design-2" )){
            ?>
                <div class="tf-reviews tf-flex tf-mt-16 tf-flex-gap-12">
                    <div class="tf-review-items">
                    <?php
                    $settings_base = ! empty ( Helper::tfopt( 'r-base' ) ) ? Helper::tfopt( 'r-base' ) : 5;
                    $base_rate     = 5;
                    $rating = self::tf_average_ratings( array_values( $tf_overall_rate ?? [] ) );
                    if ( $settings_base != $base_rate ) {
                        if ( $settings_base > 5 ) {
                            $rating = $rating * 2;
                        } else {
                            $rating = $rating / 2;
                        }
                    }
                    if ( $settings_base > 5 ) {
                        $rating_star = $rating / 2;
                    }else{
                        $rating_star = ceil( $rating / 0.5 ) * 0.5;
                    }
                    $icons = '';
                    if ( $rating_star > 1.5 ) {
                        if ( strpos( $rating_star, "." ) !== false ) {
                            foreach ( range( 0, abs( $rating_star - 1 ) ) as $i ) {
                                $icons .= '<i class="fa-solid fa-star"></i>';
                            }
                            $icons .= '<i class="fas fa-star-half-alt"></i>';
                        } else {
                            foreach ( range( 1, $rating_star ) as $i ) {
                                $icons .= '<i class="fa-solid fa-star"></i>';
                            }
                        }
                    } else if ( $rating_star == 1.5 ) {
                        $icons .= '<i class="fa-solid fa-star"></i>';
                        $icons .= '<i class="fas fa-star-half-alt"></i>';
                    } else if ( $rating_star == 1 ) {
                        $icons .= '<i class="fa-solid fa-star"></i>';
                    } else if ( $rating_star == 0.5 ) {
                        $icons .= '<i class="fas fa-star-half-alt"></i>';
                    }
                    echo wp_kses_post( $icons );
                    ?>
                    </div>
                    <div class="tf-avarage-review">
                    <?php echo wp_kses_post( self::tf_average_ratings( array_values( $tf_overall_rate ?? [] ) ) ); ?>
                     (<?php self::tf_based_on_text( count( $comments ) ); ?>)
                    </div>
                </div>
            <?php } elseif( ( "tf_tours"==$tf_current_post && $tf_tour_arc_selected_template=="design-2" ) || 
            ( "tf_hotel"==$tf_current_post && $tf_hotel_arc_selected_template=="design-2" ) || 
            ( "tf_apartment"==$tf_current_post && $tf_apartment_arc_selected_template=="design-1" ) || ( "tf_room"==$tf_current_post && $tf_room_arc_selected_template=="design-1" ) ){ ?>
                <span class="tf-available-rating-number">
                    <?php echo wp_kses_post( self::tf_average_ratings( array_values( $tf_overall_rate ?? [] ) ) ); ?>
                </span>
            <?php } elseif( ( "tf_carrental"==$tf_current_post && $tf_car_arc_selected_template=="design-1" ) ){ ?>
                <div class="tf-reviews-box">
                    <span>
                        <?php echo wp_kses_post( self::tf_average_ratings( array_values( $tf_overall_rate ?? [] ) ) ); ?> <i class="fa-solid fa-star"></i> (<?php echo wp_kses_post( Pricing::get_total_trips(get_the_ID()) ); ?> <?php esc_html_e( "Trips", "tourfic" ) ?>)</span>
                </div>
            <?php }else{ ?>
                <div class="tf-archive-rating-wrapper">
                    <div class="tf-archive-rating">
                        <span>
                            <?php echo wp_kses_post( self::tf_average_ratings( array_values( $tf_overall_rate ?? [] ) ) ); ?>
                        </span>
                    </div>
                    <h6><?php self::tf_based_on_text( count( $comments ) ); ?></h6>
                </div>
            <?php
            }
            echo wp_kses_post( ob_get_clean() );
        }else{
            
            $tf_tour_arc_selected_template = !empty($design) ? $design : (! empty( Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['tour-archive'] ) ?  Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['tour-archive'] : 'design-1');
            $tf_hotel_arc_selected_template = !empty($design) ? $design : (! empty( Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['hotel-archive'] ) ?  Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['hotel-archive'] : 'design-1');
            $tf_apartment_arc_selected_template = !empty($design) ? $design : (! empty( Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['apartment-archive'] ) ?  Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['apartment-archive'] : 'default');
            $tf_car_arc_selected_template = !empty($design) ? $design : (! empty( Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['car-archive'] ) ?  Helper::tf_data_types(Helper::tfopt( 'tf-template' ))['car-archive'] : 'design-1');
            
            if( ( "tf_tours"==$tf_current_post && ($tf_tour_arc_selected_template=="design-1" || $tf_tour_arc_selected_template=="design-3")) || 
            ( "tf_hotel"==$tf_current_post && ($tf_hotel_arc_selected_template=="design-1" || $tf_hotel_arc_selected_template=="design-3") ) ||
            ( "tf_apartment"==$tf_current_post && $tf_apartment_arc_selected_template=="design-2" )){
            ?>
            <div class="tf-reviews tf-flex tf-flex-gap-12">
                <div class="tf-review-items">
                    <i class="fa-regular fa-star"></i>
                    <i class="fa-regular fa-star"></i>
                    <i class="fa-regular fa-star"></i>
                    <i class="fa-regular fa-star"></i>
                    <i class="fa-regular fa-star"></i>
                </div>
                <div class="tf-avarage-review">
                    <?php 
                    if( ( "tf_tours"==$tf_current_post && $tf_tour_arc_selected_template=="design-3") || 
                    ( "tf_hotel"==$tf_current_post && $tf_hotel_arc_selected_template=="design-3" ) ||
                    ( "tf_apartment"==$tf_current_post && $tf_apartment_arc_selected_template=="design-2" )){ ?>
                        <span class="tf-no-review-count"><?php echo esc_html__(" 0.0", "tourfic"); ?></span>
                    <?php } ?>
                    <?php esc_html_e(" (No Review)", "tourfic"); ?>
                </div>
            </div>
            <?php
            } elseif( ( "tf_tours"==$tf_current_post && $tf_tour_arc_selected_template=="design-2" ) || 
            ( "tf_hotel"==$tf_current_post && $tf_hotel_arc_selected_template=="design-2" ) || 
            ( "tf_apartment"==$tf_current_post && $tf_apartment_arc_selected_template=="design-1" ) ){ ?>
                <span class="tf-available-rating-number">
                    <?php esc_html_e('0.0','tourfic'); ?>
                </span>
            <?php } elseif( ( "tf_carrental"==$tf_current_post && $tf_car_arc_selected_template=="design-1" ) ){ ?>
                <div class="tf-reviews-box">
                    <span>0.0 <i class="fa-solid fa-star"></i> (<?php echo wp_kses_post( Pricing::get_total_trips(get_the_ID())); ?> <?php esc_html_e( "Trips", "tourfic" ) ?>)</span>
                </div>
            <?php }else{ ?>
                <div class="tf-archive-rating-wrapper">
                    <div class="tf-archive-rating">
                        <span><?php esc_html_e('0.0','tourfic'); ?></span>
                    </div>
                    
                </div>
            <?php
            }
        }
    }

    public static function tf_calculate_comments_rating( $comments, &$tf_overall_rate, &$total_rating ) {

        $tf_overall_rate = [];
        foreach ( $comments as $comment ) {
            self::tf_calculate_user_ratings( $comment, $tf_overall_rate, $total_rating );
    
        }
        $total_rating = self::tf_average_ratings( $total_rating );
    
    }

    public static function tf_total_avg_rating( $comments ) {

        $total_rate = [];

        foreach ( $comments as $comment ) {
            $tf_comment_meta = get_comment_meta( $comment->comment_ID, TOURFIC_COMMENT_META, true );
            $tf_base_rate    = get_comment_meta( $comment->comment_ID, TOURFIC_BASE_RATE, true );
    
            if ( $tf_comment_meta ) {
                $total_rate[] = self::tf_average_rating_change_on_base( self::tf_average_ratings( $tf_comment_meta ), $tf_base_rate );
            }
        }
    
        return self::tf_average_ratings( $total_rate );
    
    }

    public static function tf_based_on_text( $number ) {
        $comments_title = apply_filters(
            'tourfic_comment_form_title',
            sprintf( // WPCS: XSS OK.
            /* translators: 1: number of comments */
                esc_html( _nx( '%1$s review', '%1$s reviews', $number, 'comments title', 'tourfic' ) ),
                number_format_i18n( $number )
            )
        );
        echo esc_html( $comments_title );
    }

    public static function tf_user_has_comments() {
        if ( is_user_logged_in() ) {
            global $wpdb, $current_user, $post;
            $userId = $current_user->ID;
            $count  = $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                "
                SELECT COUNT(comment_ID) 
                FROM $wpdb->comments 
                WHERE user_id = %d AND comment_post_ID = %d
                ",
                $userId,
                $post->ID
            ) );
    
            return boolval( $count ) ?? false;
        }
    
        return false;
    }

    public static function tf_pending_review_notice( $post_id ) {

        if ( is_user_logged_in() ) {
    
            global $wpdb, $current_user;
            $logged_in_id = $current_user->ID;
    
            $comments_query = new \WP_Comment_Query( array( 'post_id' => $post_id, 'status' => 'hold', 'type' => 'comment', ) );
            $comments       = $comments_query->comments;
    
            if ( $comments ) {
    
                foreach ( $comments as $comment ) {
    
                    $comment_author_id = $comment->user_id;
    
                    if ( $comment->comment_approved === '0' && $logged_in_id == $comment_author_id ) {
                        return '<div class="tf-review-pending">' . esc_html__( "Your review is waiting for approval", "tourfic" ) . '</div>';
                    }
                }
            }
        } else {
    
            $comments_query = new \WP_Comment_Query( array( 'post_id' => $post_id, 'status' => 'hold', 'type' => 'comment', ) );
            $comments       = $comments_query->comments;
    
            if ( $comments ) {
                foreach ( $comments as $comment ) {
                    $cookie_name = 'tf_review_' . $comment->comment_ID;
                    if ( $comment->comment_approved === '0' && isset( $_COOKIE[ $cookie_name ] ) ) {
                        return '<div class="tf-review-pending">' . esc_html__( "Your review is waiting for approval", "tourfic" ) . '</div>';
                    } else {
                        return '';
                    }
                }
            }
    
        }
    }

}
