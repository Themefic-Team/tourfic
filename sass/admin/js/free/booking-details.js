(function ($) {
    $(document).ready(function () {

        // Create an instance of Notyf
        const notyf = new Notyf({
            ripple: true,
            duration: 3000,
            dismissable: true,
            position: {
                x: 'right',
                y: 'bottom',
            },
        });

        const getBookingNonce = () => $('[data-booking-nonce]').first().attr('data-booking-nonce') || '';
        const getFilterNonce = () => $('.tf_booking_details_wrap').attr('data-filter-nonce') || '';
        const redirectToFilteredBookings = (parameter, value) => {
            const currentURL = new URL(window.location.href);
            currentURL.searchParams.delete('paged');
            currentURL.searchParams.set(parameter, value);
            currentURL.searchParams.set('nonce', 'list');
            currentURL.searchParams.set('_wpnonce', getFilterNonce());
            window.location.href = currentURL.toString();
        };

        // Select Form
        $('.tf-filter-selection').on("click", function() {
            $(this).toggleClass('active');
        });

        // Form Selection
        $('.tf-filter-selection ul li').on("click", function() {
            let $this = $(this).closest('.tf-filter-selection');
            // let selected_value = $(this).attr('data-id');
            let selected_label = $(this).text();
            $this.find('label span').text(selected_label);
        });

        // Pyment Status Section
        if ($('.tf-order-payment-status, .tf-calendar-order-payment-status').length > 0 ) {
            $('select.tf-order-payment-status, select.tf-calendar-order-payment-status').select2({
                dropdownCssClass: 'tf-booking-filter-modal',
                placeholder: "Order Status",
                allowClear: true
            });
        }
        // Bulk Section
        if ( $('.tf-filter-bulk-option').length > 0 ) {
            $('select.tf-filter-bulk-option').select2({
                dropdownCssClass: 'tf-booking-filter-modal',
                placeholder: "Bulk Action",
            });
        }
        
        if ( $('.tf-filter-bulk-option-enquiry').length > 0 ) {
            $('select.tf-filter-bulk-option-enquiry').select2({
                dropdownCssClass: 'tf-booking-filter-modal',
                placeholder: "Bulk Action",
                minimumResultsForSearch: -1,
            });
        }
        if ( $('.tf-enquiry-filter-hotel-name').length > 0 ) {
            $('select.tf-enquiry-filter-hotel-name').select2({
                dropdownCssClass: 'tf-booking-filter-modal',
                placeholder: "Hotel Name",
                allowClear: true
            });
        }
        
        if ( $('.tf-enquiry-filter-apartment-name').length > 0 ) {
            $('select.tf-enquiry-filter-apartment-name').select2({
                dropdownCssClass: 'tf-booking-filter-modal',
                placeholder: "Apartment Name",
                allowClear: true
            });
        }
        if ( $('.tf-enquiry-filter-tour-name ').length > 0 ) {
            $('select.tf-enquiry-filter-tour-name').select2({
                dropdownCssClass: 'tf-booking-filter-modal',
                placeholder: "Tours Name",
                allowClear: true
            });
        }
        if ( $('.tf-filter-mail-option-enquiry').length > 0 ) {
            $('select.tf-filter-mail-option-enquiry').select2({
                dropdownCssClass: 'tf-booking-filter-modal',
                placeholder: "Filters",
                allowClear: true,
                minimumResultsForSearch: -1,
            });
        }
        
        // Tour Post Section
        if( $('.tf-post-id-filter-options, .tf-booking-post-id-filter-options').length > 0 ) {
            $('select.tf-post-id-filter-options, select.tf-booking-post-id-filter-options').select2({
                dropdownCssClass: 'tf-booking-filter-modal',
                placeholder: "Tour Name",
                allowClear: true
            });
        }
        
        // Hotel Post Section
        if ( $('.tf-hotel-id-filter-options, .tf-booking-hotel-id-filter-options').length > 0 ) {
            $('select.tf-hotel-id-filter-options, select.tf-booking-hotel-id-filter-options').select2({
                dropdownCssClass: 'tf-booking-filter-modal',
                placeholder: "Hotel Name",
                allowClear: true
            });
        }
        
        // Apartment Post Section
        if ( $('.tf-apartment-id-filter-options, .tf-booking-apartment-id-filter-options').length > 0 ) {
            $('select.tf-apartment-id-filter-options, select.tf-booking-apartment-id-filter-options').select2({
                dropdownCssClass: 'tf-booking-filter-modal',
                placeholder: "Apartment Name",
                allowClear: true
            });
        }

        // Car Post Section
        if ( $('.tf-car-id-filter-options').length > 0 ) {
            $('select.tf-car-id-filter-options').select2({
                dropdownCssClass: 'tf-booking-filter-modal',
                placeholder: "Car Name",
                allowClear: true
            });
        }
        

        // Checked Section
        if ( $('.tf-tour-checkinout-options, .tf-booking-checkinout-options').length > 0 ) {
            $('select.tf-tour-checkinout-options, select.tf-booking-checkinout-options').select2({
                dropdownCssClass: 'tf-booking-checkinout-filter-modal',
                placeholder: "Checked in status",
                allowClear: true
            });
        }

        /**
         * Visitor Details Popup Open
         *
         */
        $(document).on('click', '.visitor_edit span', function (e) {
            e.preventDefault();
            $(".visitor-details-edit-form").show();
        });

        /**
         * Visitor Details Popup Close
         *
         */
        $(document).on('click', '.visitor-details-edit-popup .tf-booking-times span', function (e) {
            e.preventDefault();
            $(".visitor-details-edit-form").hide();
        });

        /**
         * Ajax tour booking
         *
         * tf_visitor_details_edit
         */
        $(document).on('submit', 'form.visitor-details-edit-popup', function (e) {
            e.preventDefault();
            var $this = $(this);

            var formData = new FormData(this);
            formData.append('action', 'tourfic_visitor_details_edit');
            formData.append('_ajax_nonce', getBookingNonce());
            $.ajax({
                type: 'post',
                url: tourficAdminParams.ajax_url,
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function (data) {
                    $('.tf-preloader-box').show();
                },
                complete: function (data) {
                    
                },
                success: function (data) {
                    if (data.success) {
                        location.reload();
                        return;
                    }

					$('.tf-preloader-box').hide();
					notyf.error(data.data || 'Unable to update traveler details.');
                },
                error: function (xhr) {
					$('.tf-preloader-box').hide();
					let message = xhr.responseJSON && xhr.responseJSON.data
						? xhr.responseJSON.data
						: 'Unable to update traveler details.';
					notyf.error(message);
                },

            });
        });

        /**
         * Ajax Checkinout Status
         *
         * tf_checkinout_details_edit
         */
        $('.tf-order-checkinout-status ul li').on("click", function() {
            
            let selected_value = $(this).attr('data-value');
            let order_id = $('.tf_single_order_id').val();

            $.ajax({
                type: 'post',
                url: tourficAdminParams.ajax_url,
                data: {
                    action: 'tourfic_checkinout_details_edit',
                    order_id: order_id,
                    checkinout: selected_value,
                    _ajax_nonce: getBookingNonce()
                },
                beforeSend: function (data) {
                    $('.tf-preloader-box').show();
                },
                complete: function (data) {
                    
                },
                success: function (data) {
                    location.reload();
                },
                error: function (data) {
                    console.log(data);
                },

            });
        });

        /**
         * Ajax Order Status Status
         *
         * tf_order_status_edit
         */
        $('.tf-order-ostatus ul li').on("click", function() {
            
            let selected_value = $(this).attr('data-value');
            let order_id = $('.tf_single_order_id').val();

            $.ajax({
                type: 'post',
                url: tourficAdminParams.ajax_url,
                data: {
                    action: 'tourfic_order_status_edit',
                    order_id: order_id,
                    status: selected_value,
                    _ajax_nonce: getBookingNonce()
                },
                beforeSend: function (data) {
                    $('.tf-preloader-box').show();
                },
                complete: function (data) {
                    
                },
                success: function (data) {
                    location.reload();
                },
                error: function (data) {
                    console.log(data);
                },

            });
        });

        /**
         * Ajax Order Status Email Resend
         *
         * tf_order_status_email_resend
         */
        $('.tf-order-email-resend ul li').on("click", function() {
            
            let selected_value = $(this).attr('data-value');
            let order_id = $('#tf_email_order_id').val();
            let db_id = $('.tf_single_order_id').val();

            $.ajax({
                type: 'post',
                url: tourficAdminParams.ajax_url,
                data: {
                    action: 'tourfic_order_status_email_resend',
                    order_id: order_id,
                    status: selected_value,
                    id : db_id,
                    _ajax_nonce: getBookingNonce()
                },
                beforeSend: function (data) {
                    $('.tf-preloader-box').show();
                },
                complete: function (data) {
                    
                },
                success: function (data) {
                    $('.tf-preloader-box').hide();
                    if (data.success) {
                        notyf.success("Email successfully resent!");
                        return;
                    }

                    notyf.error(data.data || "Unable to resend this email.");
                },
                error: function (xhr) {
                    $('.tf-preloader-box').hide();
                    let message = xhr.responseJSON && xhr.responseJSON.data
                        ? xhr.responseJSON.data
                        : "Unable to resend this email.";
                    notyf.error(message);
                },

            });
        });

        /**
         * Vouchers Popup Open
         *
         */
        $(document).on('click', '.tf-voucher-preview .tf-preview-btn a', function (e) {
            e.preventDefault();
            $(".tf-voucher-quick-view-box").css('display', 'flex');
        });

        /**
         * Vouchers Popup Close
         *
         */
        $(document).on('click', '.tf-voucher-quick-view-box .tf-quick-view-times span', function (e) {
            e.preventDefault();
            $(".tf-voucher-quick-view-box").hide();
        });

        // Filter Checkbox Selected

        $("#cb #cb-select-all-1").on("click", function() {
            $('input[name="order_id[]"]').each(function() {
                $(this).prop("checked", !$(this).prop("checked"));
            });
        });

        /**
         * Filter Bulk Action
         *
         * tf_order_bulk_action_edit
         */
        $('.tf-order-status-filter-btn').on("click", function() {
            
            let order_list = [];
            let bulk_action = $('.tf-filter-bulk-option').val();
            $('.tf_booking_details_wrap input[name="order_id[]"]:checked').each(function() {
                order_list.push($(this).val());
            });
            
            if(order_list.length > 0 && bulk_action!==''){
                $.ajax({
                    type: 'post',
                    url: tourficAdminParams.ajax_url,
                    data: {
                        action: 'tourfic_order_bulk_action_edit',
                        orders: order_list,
                        status: bulk_action,
                        _ajax_nonce: getBookingNonce()
                    },
                    beforeSend: function (data) {
                        $('.tf-preloader-box').show();
                    },
                    complete: function (data) {
                        
                    },
                    success: function (data) {
                        location.reload();
                    },
                    error: function (data) {
                        console.log(data);
                    },

                });
            }
        });

        /**
         * Search Filter BY ID boly
         *
         * tf-right-search-filter
         */
        $(document).on('submit', 'form.tf-right-search-filter', function (e) {
            e.preventDefault();

            let id = $("#tf-searching-key").val();
            if(id!==""){
                $('.tf-preloader-box').show();
                redirectToFilteredBookings('order_id', id);
            }
        });

        /**
         * Filter Checked Perameter Passing
         *
         */
        $('.tf-tour-checkinout-options').change(function() {
            let changeValue = $(this).val();
            $('.tf-preloader-box').show();
            redirectToFilteredBookings('checkinout', changeValue);
        });

        /**
         * Filter Post Perameter Passing
         *
         */
        $('.tf-post-id-filter-options, .tf-hotel-id-filter-options, .tf-apartment-id-filter-options, .tf-car-id-filter-options').change(function() {
            let changeValue = $(this).val();
            $('.tf-preloader-box').show();
            redirectToFilteredBookings('post', changeValue);
        });

        /**
         * Filter Post Perameter Passing
         *
         */
        $('.tf-order-payment-status').change(function() {
            let changeValue = $(this).val();
            $('.tf-preloader-box').show();
            redirectToFilteredBookings('payment', changeValue);
        });

        // Booking View Change

        $(".tf_booking_views_button ul li").on("click", function() {
            $(".tf_booking_views_button ul li").removeClass('active');
            let $this =  $(this);
            let view = $this.attr('data-view');
            $this.addClass('active');
            if('calendar'==view){
                $('.tf-booking-header-filter').hide();
                $('.tf-order-table-responsive').hide();
                $('#tf-booking-calendar').css('padding', '24px');
                $('.tf-calendar-booking-header-filter').css('display', 'flex');
                $('#tf-booking-calendar').show();
                
                // Re-render the calendar
                initializeCalendar();
                
            }
            if('list'==view){
                $('#tf-booking-calendar').hide();
                $('.tf-calendar-booking-header-filter').hide();
                $('.tf-booking-header-filter').css('display','flex');
                $('.tf-order-table-responsive').show();
            }
        });

        // Booking Details Popup close
        $(document).on('click', '.tf-booking-calendar-popup-box .tf-popup-header .tf-close', function (e) {
            $(".tf-booking-calendar-popup-box").hide();
        });

        // Booking Details Popup
        $(document).on('click', '.tf-booking-single-popup', function (e) {
            e.preventDefault();
            let $this = $(this);
            $('.tf-calendar-popup-box').html('');
            $.ajax({
                type: 'post',
                url: tourficAdminParams.ajax_url,
                data: {
                    action: 'tourfic_booking_details_popup',
                    id: $this.attr('data-id'),
                    _ajax_nonce: getBookingNonce()
                },
                beforeSend: function (data) {
                    $('.tf-preloader-box').show();
                },
                complete: function (data) {
                    
                },
                success: function (data) {
                    $('.tf-calendar-popup-box').html(data);
                    $('.tf-preloader-box').hide();
                    $('.tf-booking-calendar-popup-box').css('display', 'flex');
                },
                error: function (data) {
                    console.log(data);
                },

            });
        });

        // Booking Calendar Filter
        $(document).on('change', '.tf-calendar-order-payment-status, .tf-booking-checkinout-options, .tf-filter-by-post', function (e) {
            e.preventDefault();
            let ostatus = $('.tf-calendar-order-payment-status').val();
            let checkinout = $('.tf-booking-checkinout-options').val();
            let post_id = $('.tf-filter-by-post').val();
            
            $.ajax({
                type: 'post',
                url: tourficAdminParams.ajax_url,
                data: {
                    action: 'tourfic_booking_calendar_filter',
                    ostatus: ostatus,
                    checkinout: checkinout,
                    post_id: post_id,
                    post_type: $('#tf_booking_post_type').val(),
                    _ajax_nonce: getBookingNonce()
                },
                beforeSend: function (data) {
                    $('.tf-preloader-box').show();
                },
                complete: function (data) {
                    
                },
                success: function (response) {
                    $('.tf-preloader-box').hide();
                    if (response.success) {
                        initializeCalendar(response.data.events);
                    }
                },
                error: function (data) {
                    console.log(data);
                },
            });
        });

        // Only the plugin's own date inputs (booking data printed on this screen can contain
        // elements with this class), and fixed month arrows instead of element-provided ones.
        $('input.tf-date-picker').each(function() {
            let format = $(this).data('format') || "Y/m/d";
            flatpickr(this, {
                dateFormat: format,
                prevArrow: "<svg version='1.1' xmlns='http://www.w3.org/2000/svg' xmlns:xlink='http://www.w3.org/1999/xlink' viewBox='0 0 17 17'><g></g><path d='M5.207 8.471l7.146 7.147-0.707 0.707-7.853-7.854 7.854-7.853 0.707 0.707-7.147 7.146z' /></svg>",
                nextArrow: "<svg version='1.1' xmlns='http://www.w3.org/2000/svg' xmlns:xlink='http://www.w3.org/1999/xlink' viewBox='0 0 17 17'><g></g><path d='M13.207 8.472l-7.854 7.854-0.707-0.707 7.146-7.146-7.146-7.148 0.707-0.707 7.854 7.854z' /></svg>"
            });
        });
    });

})(jQuery);

// Booking Calendar
function initializeCalendar(eventsSource) {
    var calendarEl = document.getElementById('tf-booking-calendar');
    if (!calendarEl) {
        return;
    }

    if (!eventsSource) {
        try {
            eventsSource = JSON.parse(calendarEl.dataset.events || '[]');
        } catch (error) {
            eventsSource = [];
        }
    }

    var calendar = new FullCalendar.Calendar(calendarEl, {
        editable: false,
        selectable: true,
        dayMaxEvents: 3,
        headerToolbar: {
            left: 'prev,next',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: eventsSource,
        eventContent: function(info) {
            var customEl = document.createElement('div');
            var titleEl = document.createElement('span');
            customEl.classList.add('tf-booking-single-popup');
            customEl.setAttribute('data-id', info.event.id);
            titleEl.textContent = info.event.title;
            customEl.appendChild(titleEl);
            return { domNodes: [customEl] };
        }
    });

    calendar.render();
}

document.addEventListener('DOMContentLoaded', function() {
    var tfcalendarEl = document.getElementById('tf-booking-calendar');

    if (tfcalendarEl) {
        var eventsSource;
        
        if (tfcalendarEl.dataset.set) {
            initializeCalendar(eventsSource);
            tfcalendarEl.style.display = 'none';
        } else {
            initializeCalendar(eventsSource);
        }
    } 
});
