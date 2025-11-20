(function($){
    'use strict';

    // Updated ticket handling integrating with seatmap reservation endpoint
    function reserveSeats(eventId, seats, holder) {
        return $.ajax({
            url: window.location.origin + '/wp-json/dpro/v1/reserve-seats',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ event_id: eventId, seats: seats, holder: holder }),
            beforeSend: function(xhr) {
                if (window.wp && window.wpApiSettings && window.wpApiSettings.nonce) {
                    xhr.setRequestHeader('X-WP-Nonce', window.wpApiSettings.nonce);
                }
            }
        });
    }

    $(document).on('submit', '.dpro-ticket-form', function(e){
        var $form = $(this);
        var seatsField = $form.find('input[name="dpro_selected_seats"]');
        if (!seatsField.length) {
            return;
        }
        var seatsRaw = seatsField.val();
        if (!seatsRaw) {
            return;
        }
        e.preventDefault();
        var seats = [];
        try { seats = JSON.parse(seatsRaw); } catch(e) { seats = []; }
        if (!seats.length) {
            $form.off('submit').submit();
            return;
        }
        var eventId = parseInt($form.data('event-id') || $form.find('input[name="event_id"]').val(), 10) || 0;
        var holder = { name: $form.find('input[name="attendee_name"]').val() || '', email: $form.find('input[name="attendee_email"]').val() || '' };
        reserveSeats(eventId, seats, holder).done(function(resp){
            if (resp && resp.success) {
                // attach reservation id to form so backend can finalize booking after payment
                var $rid = $form.find('input[name="dpro_reservation_id"]');
                if (!$rid.length) $rid = $('<input type="hidden" name="dpro_reservation_id" />').appendTo($form);
                $rid.val(resp.reservation_id);
                // submit the form to complete order / registration
                $form.off('submit').submit();
            } else {
                alert('Seat reservation failed: ' + (resp && resp.error ? resp.error : 'unknown'));
            }
        }).fail(function(xhr){
            var json = xhr.responseJSON || {};
            alert('Seat reservation failed: ' + (json.error || 'unknown'));
        });
    });
})(jQuery);
