(function(){
    'use strict';

    if (typeof window.wp === 'undefined' || !window.wp.element) {
        return;
    }

    const { createElement: h, useState, useMemo, useEffect, Fragment } = window.wp.element;
    const i18n = window.wp.i18n || {};
    const __ = typeof i18n.__ === 'function' ? i18n.__ : (text) => text;

    const mounts = Array.isArray(window.DPRO_EVENTS_CALENDARS) ? window.DPRO_EVENTS_CALENDARS.slice() : [];

    mounts.forEach((config) => mountCalendar(config));

    function mountCalendar(config){
        if(!config || !config.mountId){
            return;
        }
        const mount = document.getElementById(config.mountId);
        if(!mount){
            return;
        }
        const payload = Object.assign({ events: [], strings: {}, initialDate: null }, config);
        const root = ensureRoot(mount);
        root.render(h(CalendarApp, { payload }));
    }

    function ensureRoot(mount){
        if(typeof window.wp.element.createRoot === 'function'){
            if(!mount.__dproCalendarRoot){
                mount.__dproCalendarRoot = window.wp.element.createRoot(mount);
            }
            return mount.__dproCalendarRoot;
        }
        return {
            render(element){
                window.wp.element.render(element, mount);
            }
        };
    }

    function CalendarApp({ payload }){
        const strings = Object.assign({
            heading: __('Event calendar', 'dpro-events'),
            today: __('Today', 'dpro-events'),
            noEvents: __('No events scheduled for this period.', 'dpro-events'),
            viewDetails: __('View details', 'dpro-events'),
            tickets: __('Get tickets', 'dpro-events'),
            close: __('Close', 'dpro-events')
        }, payload.strings || {});

        const normalized = useMemo(() => normalizeEvents(payload.events || []), [payload.events]);
        const initial = payload.initialDate ? safeDate(payload.initialDate) : new Date();
        const [visibleDate, setVisibleDate] = useState(initial);
        const [selectedDay, setSelectedDay] = useState(null);
        const [modalOpen, setModalOpen] = useState(false);

        useEffect(() => {
            if(!modalOpen){
                setSelectedDay(null);
            }
        }, [modalOpen]);

        const weekdays = useMemo(() => buildWeekdayLabels(visibleDate), [visibleDate]);
        const weeks = useMemo(() => buildCalendarGrid(visibleDate, normalized.map), [visibleDate, normalized]);

        function goToMonth(offset){
            const next = new Date(visibleDate);
            next.setMonth(visibleDate.getMonth() + offset, 1);
            setVisibleDate(next);
        }

        function goToToday(){
            const today = new Date();
            setVisibleDate(today);
        }

        function openDay(day){
            if(!day || !day.events || !day.events.length){
                return;
            }
            setSelectedDay(day);
            setModalOpen(true);
        }

        function closeModal(){
            setModalOpen(false);
        }

        const monthFormatter = useMemo(() => new Intl.DateTimeFormat(undefined, { month: 'long', year: 'numeric' }), []);
        const dayFormatter = useMemo(() => new Intl.DateTimeFormat(undefined, { weekday: 'long', month: 'long', day: 'numeric' }), []);

        return h('section', { className: 'dpro-calendar' }, [
            h('header', { className: 'dpro-calendar__header' }, [
                h('div', { className: 'dpro-calendar__heading' }, [
                    h('h2', { className: 'dpro-calendar__title' }, strings.heading),
                    h('p', { className: 'dpro-calendar__subtitle' }, monthFormatter.format(visibleDate))
                ]),
                h('div', { className: 'dpro-calendar__actions' }, [
                    h('button', { type: 'button', className: 'dpro-calendar__button is-secondary', onClick: goToToday }, strings.today),
                    h('div', { className: 'dpro-calendar__nav' }, [
                        h('button', { type: 'button', className: 'dpro-calendar__button', onClick: () => goToMonth(-1), 'aria-label': __('Previous month', 'dpro-events') }, '‹'),
                        h('button', { type: 'button', className: 'dpro-calendar__button', onClick: () => goToMonth(1), 'aria-label': __('Next month', 'dpro-events') }, '›')
                    ])
                ])
            ]),
            h('div', { className: 'dpro-calendar__grid' }, [
                weekdays.map((label, index) => h('div', { key: 'weekday-' + index, className: 'dpro-calendar__weekday' }, label)),
                weeks.map((week, weekIndex) => week.days.map((day) => renderDayCell(day, weekIndex, openDay)))
            ]),
            modalOpen && selectedDay ? h(CalendarModal, {
                day: selectedDay,
                onClose: closeModal,
                strings,
                dayFormatter
            }) : null
        ]);
    }

    function renderDayCell(day, weekIndex, openDay){
        const classNames = ['dpro-calendar__day'];
        if(!day.currentMonth){
            classNames.push('is-muted');
        }
        if(day.isToday){
            classNames.push('is-today');
        }
        if(day.events.length){
            classNames.push('has-events');
        }
        return h('button', {
            key: weekIndex + '-' + day.dateKey,
            type: 'button',
            className: classNames.join(' '),
            onClick: () => openDay(day)
        }, [
            h('span', { className: 'dpro-calendar__date' }, day.dayNumber),
            day.events.length ? h('span', { className: 'dpro-calendar__dot' }, day.events.length) : null
        ]);
    }

    function CalendarModal({ day, onClose, strings, dayFormatter }){
        const startLabel = dayFormatter.format(day.date);
        return h(Fragment, null, [
            h('div', { className: 'dpro-calendar-modal__overlay', onClick: onClose }),
            h('div', { className: 'dpro-calendar-modal', role: 'dialog', 'aria-modal': 'true', 'aria-label': strings.heading }, [
                h('header', { className: 'dpro-calendar-modal__header' }, [
                    h('div', null, [
                        h('p', { className: 'dpro-calendar-modal__date' }, startLabel),
                        h('h3', { className: 'dpro-calendar-modal__title' }, strings.heading)
                    ]),
                    h('button', { type: 'button', className: 'dpro-calendar__button', onClick: onClose }, strings.close)
                ]),
                h('div', { className: 'dpro-calendar-modal__content' }, day.events.map((event) => renderEventCard(event, strings)))
            ])
        ]);
    }

    function renderEventCard(event, strings){
        const start = event.start ? safeDate(event.start) : null;
        const end = event.end ? safeDate(event.end) : null;
        const timeFormatter = new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit' });
        const timeRange = start ? (end && start.toDateString() === end.toDateString()
            ? timeFormatter.format(start) + ' – ' + timeFormatter.format(end)
            : timeFormatter.format(start)) : '';

        return h('article', { key: event.id || event.title, className: 'dpro-calendar-card' }, [
            event.image ? h('div', { className: 'dpro-calendar-card__media' }, h('img', { src: event.image, alt: event.title || '' })) : null,
            h('div', { className: 'dpro-calendar-card__body' }, [
                h('h4', { className: 'dpro-calendar-card__name' }, event.title || __('Untitled event', 'dpro-events')),
                timeRange ? h('p', { className: 'dpro-calendar-card__time' }, timeRange) : null,
                event.venue ? h('p', { className: 'dpro-calendar-card__venue' }, event.venue) : null,
                event.excerpt ? h('p', { className: 'dpro-calendar-card__excerpt' }, event.excerpt) : null,
                h('div', { className: 'dpro-calendar-card__actions' }, [
                    event.permalink ? h('a', { className: 'dpro-calendar-card__link', href: event.permalink }, strings.viewDetails) : null,
                    event.permalink ? h('a', { className: 'dpro-calendar-card__cta', href: event.permalink + '#tickets' }, strings.tickets) : null
                ])
            ])
        ]);
    }

    function normalizeEvents(events){
        const map = new Map();
        const items = Array.isArray(events) ? events : [];
        items.forEach((event) => {
            const start = event.start ? safeDate(event.start) : null;
            if(!start){
                return;
            }
            const key = start.toISOString().slice(0, 10);
            if(!map.has(key)){
                map.set(key, []);
            }
            map.get(key).push(Object.assign({}, event, { start: start.toISOString(), end: event.end || '' }));
        });
        return { map };
    }

    function buildWeekdayLabels(referenceDate){
        const labels = [];
        const base = new Date(referenceDate);
        const formatter = new Intl.DateTimeFormat(undefined, { weekday: 'short' });
        const day = base.getDay();
        base.setDate(base.getDate() - day);
        for(let i = 0; i < 7; i++){
            labels.push(formatter.format(base));
            base.setDate(base.getDate() + 1);
        }
        return labels;
    }

    function buildCalendarGrid(currentDate, eventMap){
        const start = new Date(currentDate.getFullYear(), currentDate.getMonth(), 1);
        const firstDay = start.getDay();
        const firstDate = new Date(start);
        firstDate.setDate(start.getDate() - firstDay);
        const weeks = [];
        for(let week = 0; week < 6; week++){
            const days = [];
            for(let day = 0; day < 7; day++){
                const date = new Date(firstDate);
                date.setDate(firstDate.getDate() + (week * 7) + day);
                const key = date.toISOString().slice(0, 10);
                const events = eventMap.has(key) ? eventMap.get(key) : [];
                days.push({
                    date,
                    dateKey: key,
                    dayNumber: date.getDate(),
                    currentMonth: date.getMonth() === currentDate.getMonth(),
                    isToday: isSameDay(date, new Date()),
                    events
                });
            }
            weeks.push({ days });
        }
        return weeks;
    }

    function isSameDay(a, b){
        return a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate();
    }

    function safeDate(value){
        if(value instanceof Date){
            return new Date(value.getTime());
        }
        const parsed = new Date(value);
        if(Number.isNaN(parsed.getTime())){
            return new Date();
        }
        return parsed;
    }
})();
