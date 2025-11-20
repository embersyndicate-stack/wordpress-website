(function($){
    "use strict";

    function initFullCalendar() {
        var root = document.getElementById('dpro-events-calendar-root');
        if (!root) return;

        if (typeof window.FullCalendar === 'undefined') {
            console.error('DPRO Events: FullCalendar not loaded. Ensure assets/fullcalendar/main.min.js is present and enqueued.');
            root.innerHTML = '<div class="dpro-error">Calendar unavailable (missing library).</div>';
            return;
        }

        // Try to read embedded JSON data from the template
        var events = [];
        try {
            var script = document.getElementById('dpro-events-data-json');
            if (script && script.textContent) {
                var parsed = JSON.parse(script.textContent);
                if (Array.isArray(parsed)) {
                    events = parsed;
                } else if (parsed && Array.isArray(parsed.events)) {
                    events = parsed.events;
                }
            }
        } catch (e) {
            console.warn('DPRO Events: failed to parse embedded events JSON', e);
        }

        // Fallback: attempt AJAX fetch (if localized variable provided)
        function ajaxFetchEvents(startStr, endStr, cb) {
            if (window.DPRO_EVENTS_AJAX && window.DPRO_EVENTS_AJAX.ajax_url) {
                $.post(window.DPRO_EVENTS_AJAX.ajax_url, {
                    action: 'dpro_events_feed',
                    start: startStr,
                    end: endStr,
                    _wpnonce: window.DPRO_EVENTS_AJAX.nonce || ''
                }).done(function(resp){
                    try {
                        // If response is structured {data: [...]}
                        if (resp && resp.data && Array.isArray(resp.data)) return cb(resp.data);
                        if (Array.isArray(resp)) return cb(resp);
                        cb([]);
                    } catch(err){ cb([]); }
                }).fail(function(){ cb([]); });
            } else {
                cb([]);
            }
        }

        // Calendar initialization
        var calendarEl = root;
        var calendar = new window.FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,listMonth'
            },
            events: function(fetchInfo, successCallback, failureCallback) {
                // if we have embedded events, filter by date range
                if (events && events.length) {
                    var filtered = events.filter(function(ev){
                        // accept events with start within requested range
                        var s = ev.start || ev.start_date || ev.start_datetime;
                        if (!s) return false;
                        var ds = new Date(s);
                        return ds >= new Date(fetchInfo.startStr) && ds <= new Date(fetchInfo.endStr);
                    });
                    successCallback(filtered);
                } else {
                    // fallback to AJAX
                    ajaxFetchEvents(fetchInfo.startStr, fetchInfo.endStr, successCallback);
                }
            },
            height: 'auto',
            contentHeight: 'auto',
            expandRows: true,
            dayMaxEventRows: true,
            navLinks: true,
            eventClick: function(info){
                if (info.event && info.event.url) {
                    window.open(info.event.url, '_self');
                    info.jsEvent.preventDefault();
                }
            },
            datesSet: function(info){
                var titleEl = document.getElementById('dpro-cal-title');
                if (titleEl) titleEl.textContent = info.view.title || '';
            }
        });

        calendar.render();

        // populate small day panel with count if present
        var dayPanel = document.getElementById('dpro-events-day-panel');
        if (dayPanel) {
            // compute unique event days in loaded events
            var uniq = {};
            (events || []).forEach(function(ev){
                var d = (ev.start || '').split('T')[0];
                if (d) uniq[d] = true;
            });
            dayPanel.innerHTML = '<div class="dpro-panel-info">' + (events.length || 0) + ' event(s)</div>';
        }
    }

    $(function(){
        initFullCalendar();
    });

})(jQuery);


// --- Plugin-added validation: ensure events JSON is valid and dates parseable
(function(){
    var jsonEl = document.getElementById('dpro-events-data-json');
    if (!jsonEl) {
        console && console.warn && console.warn('DPRO Events: data JSON element not found.');
        return;
    }
    var raw = jsonEl.textContent || jsonEl.innerText || '';
    if (!raw.trim()) {
        console && console.info && console.info('DPRO Events: JSON is empty — no events to display.');
        return;
    }
    try {
        var events = JSON.parse(raw);
        if (!Array.isArray(events)) {
            console && console.error && console.error('DPRO Events: parsed events is not an array.', events);
            return;
        }
        // quick date validation for first 5 events
        for (var i=0; i<Math.min(events.length,5); i++) {
            var e = events[i];
            if (e && e.start) {
                var d = new Date(e.start);
                if (isNaN(d.getTime())) {
                    console && console.error && console.error('DPRO Events: invalid start date on event', e);
                }
            }
        }
    } catch (err) {
        console && console.error && console.error('DPRO Events: error parsing JSON for events', err);
    }
})();
