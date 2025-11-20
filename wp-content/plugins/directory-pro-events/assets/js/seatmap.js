(function($){
    'use strict';

    // Front-end seatmap renderer & basic interactions.
    // Expects container <div class="dpro-seating-map" data-event-id="123" data-map='{"rows":...}'></div>

    function renderSeatmap($container, map) {
        if (!$container || !$container.length) return;
        $container.empty();
        if (!map || !map.rows || !map.cols) {
            $container.append('<p>No seating map configured.</p>');
            return;
        }
        map.rows.forEach(function(r){
            var $row = $('<div class="dpro-seat-row" data-row="'+r+'"></div>');
            map.cols.forEach(function(c){
                var id = ''+r+c;
                var seat = (map.seats && map.seats[id]) ? map.seats[id] : {label:id, status:'available'};
                var $seat = $('<span class="dpro-seat" data-seat-id="'+id+'">'+seat.label+'</span>');
                if (seat.status === 'booked') $seat.addClass('booked').attr('title','Booked');
                if (seat.status === 'reserved') $seat.addClass('reserved').attr('title','Reserved');
                if (seat.status === 'blocked' || seat.status === 'unavailable') $seat.addClass('blocked').attr('title','Blocked');
                $seat.on('click', function(){
                    if ($(this).hasClass('booked') || $(this).hasClass('reserved') || $(this).hasClass('blocked')) return;
                    $(this).toggleClass('selected');
                    updateSelected($container);
                });
                $row.append($seat);
            });
            $container.append($row);
        });
    }

    function updateSelected($container) {
        var seats = [];
        $container.find('.dpro-seat.selected').each(function(){
            seats.push($(this).data('seat-id'));
        });
        var $f = $container.closest('form').find('input[name="dpro_selected_seats"]');
        if (!$f.length) {
            $f = $('<input type="hidden" name="dpro_selected_seats" />').appendTo($container.closest('form'));
        }
        $f.val(JSON.stringify(seats));
    }

    $(document).ready(function(){
        $('.dpro-seating-map').each(function(){
            var $this = $(this);
            var map = {};
            try {
                var raw = $this.attr('data-map') || $this.data('map') || '{}';
                map = typeof raw === 'object' ? raw : JSON.parse(raw);
            } catch(e) {
                map = {};
            }
            renderSeatmap($this, map);
        });
    });

})(jQuery);
