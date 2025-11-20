(function(){
    'use strict';

    if (typeof window.wp === 'undefined' || !window.wp.element) {
        return;
    }

    const { createElement: h, useMemo, useState } = window.wp.element;
    const i18n = window.wp.i18n || null;
    const translate = i18n && typeof i18n.__ === 'function' ? i18n.__ : (text) => text;

    const data = window.DPRO_EVENTS_LIST_DATA || {};
    const mountId = data.mountId || 'dpro-events-list-root';
    const locale = data.locale || undefined;
    const currency = data.currency || 'USD';
    const strings = Object.assign({
        heading: translate('Upcoming events'),
        searchPlaceholder: translate('Search events'),
        filterAll: translate('All categories'),
        noResults: translate('No events match your filters yet.'),
        noEvents: translate('No upcoming events found.'),
        viewEvent: translate('View details'),
        tickets: translate('Get tickets'),
        soldOut: translate('Sold out'),
        free: translate('Free'),
        remaining: translate('%d spots left'),
        venueLabel: translate('Venue'),
        dateLabel: translate('Date & time'),
        categoryLabel: translate('Categories')
    }, data.strings || {});
    const assets = data.assets || {};
    const fallbackImage = assets.fallbackTicket || '';

    function boot(){
        const mount = document.getElementById(mountId);
        if (!mount) {
            return;
        }

        let renderReact = null;
        if (typeof window.wp.element.createRoot === 'function') {
            renderReact = function(element){
                let root = mount.__dproRoot;
                if (!root) {
                    root = window.wp.element.createRoot(mount);
                    mount.__dproRoot = root;
                }
                root.render(element);
            };
        } else if (typeof window.wp.element.render === 'function') {
            renderReact = function(element){
                window.wp.element.render(element, mount);
            };
        }

        if (!renderReact) {
            return;
        }

        const events = Array.isArray(data.events) ? data.events : [];

        function formatDate(value){
            if (!value) {
                return '';
            }
            const date = new Date(value);
            if (!Number.isNaN(date.getTime())) {
                try {
                    const formatter = new Intl.DateTimeFormat(locale, {
                        dateStyle: 'medium',
                        timeStyle: 'short'
                    });
                    return formatter.format(date);
                } catch (err) {
                    return date.toLocaleString();
                }
            }
            return value;
        }

        function formatPrice(value){
            if (value === null || value === undefined || value === '') {
                return '';
            }
            const numeric = Number(value);
            if (!Number.isFinite(numeric) || numeric <= 0) {
                return strings.free;
            }
            try {
                const formatter = new Intl.NumberFormat(locale, { style: 'currency', currency: currency });
                return formatter.format(numeric);
            } catch (err) {
                return currency + ' ' + numeric.toFixed(2);
            }
        }

        function normalizeEvents(raw){
            return raw.map((item) => {
                const event = Object.assign({}, item);
                event.id = event.id || event.ID || '';
                event.title = event.title || event.post_title || '';
                event.url = event.url || event.permalink || '';
                event.venue = event.venue || '';
                event.start = event.start || event.start_datetime || '';
                event.categories = Array.isArray(event.categories) ? event.categories : [];
                return event;
            });
        }

        const initialEvents = normalizeEvents(events);

        function EventsApp(){
            const [search, setSearch] = useState('');
            const [category, setCategory] = useState('');

            const categoryOptions = useMemo(() => {
                const map = new Map();
                initialEvents.forEach((event) => {
                    (event.categories || []).forEach((cat) => {
                        if (cat && cat.slug) {
                            map.set(cat.slug, cat.name || cat.slug);
                        }
                    });
                });
                return Array.from(map.entries()).map(([slug, name]) => ({ slug, name }));
            }, []);

            const filtered = useMemo(() => {
                const term = search.trim().toLowerCase();
                return initialEvents.filter((event) => {
                    const matchesSearch = !term
                        || (event.title && event.title.toLowerCase().includes(term))
                        || (event.venue && event.venue.toLowerCase().includes(term));
                    if (!matchesSearch) {
                        return false;
                    }
                    if (!category) {
                        return true;
                    }
                    return (event.categories || []).some((cat) => cat.slug === category);
                });
            }, [search, category]);

            function renderBadges(event){
                if (!event.categories || !event.categories.length) {
                    return null;
                }
                return h('div', { className: 'dpro-events-card__tags' }, event.categories.map((cat) => (
                    h('span', { className: 'dpro-events-card__tag', key: cat.slug || cat.name }, cat.name || cat.slug)
                )));
            }

            function renderCard(event){
                const dateLabel = formatDate(event.start);
                const priceLabel = event.price !== undefined && event.price !== null ? formatPrice(event.price) : '';
                const capacity = Number.isFinite(event.capacity) ? Number(event.capacity) : 0;
                const sold = Number.isFinite(event.sold) ? Number(event.sold) : 0;
                const remaining = capacity > 0 ? Math.max(0, capacity - sold) : null;
                const soldOut = capacity > 0 && remaining === 0;
                const remainingLabel = remaining !== null && remaining > 0
                    ? strings.remaining.replace('%d', remaining)
                    : null;

                return h('article', { className: 'dpro-events-card', key: event.id || event.title }, [
                    h('div', { className: 'dpro-events-card__media' }, event.image
                        ? h('img', { src: event.image, alt: event.title || '', loading: 'lazy' })
                        : (fallbackImage ? h('img', { src: fallbackImage, alt: '', loading: 'lazy' }) : null)
                    ),
                    h('div', { className: 'dpro-events-card__body' }, [
                        h('h3', { className: 'dpro-events-card__title' }, event.title || translate('Untitled event')),
                        dateLabel ? h('p', { className: 'dpro-events-card__meta' }, [
                            h('span', { className: 'dpro-events-card__meta-label' }, strings.dateLabel + ':'),
                            h('span', { className: 'dpro-events-card__meta-value' }, dateLabel)
                        ]) : null,
                        event.venue ? h('p', { className: 'dpro-events-card__meta' }, [
                            h('span', { className: 'dpro-events-card__meta-label' }, strings.venueLabel + ':'),
                            h('span', { className: 'dpro-events-card__meta-value' }, event.venue)
                        ]) : null,
                        priceLabel ? h('p', { className: 'dpro-events-card__price' }, priceLabel) : null,
                        remainingLabel ? h('p', { className: 'dpro-events-card__remaining' }, remainingLabel) : null,
                        renderBadges(event)
                    ]),
                    h('div', { className: 'dpro-events-card__footer' }, [
                        h('a', { className: 'dpro-events-card__link', href: event.url || '#', target: '_self' }, strings.viewEvent),
                        soldOut
                            ? h('span', { className: 'dpro-events-card__cta is-disabled', 'aria-disabled': 'true' }, strings.soldOut)
                            : h('button', {
                                type: 'button',
                                className: 'dpro-events-card__cta dpro-ticket-open',
                                'data-event-id': event.id || '',
                            }, strings.tickets)
                    ])
                ]);
            }

            return h('section', { className: 'dpro-events-react' }, [
                h('header', { className: 'dpro-events-react__header' }, [
                    h('div', null, [
                        h('h2', { className: 'dpro-events-react__title' }, strings.heading),
                        strings.subtitle ? h('p', { className: 'dpro-events-react__subtitle' }, strings.subtitle) : null
                    ]),
                    h('div', { className: 'dpro-events-react__filters' }, [
                        h('label', { className: 'screen-reader-text', htmlFor: 'dpro-events-search-input' }, strings.searchPlaceholder),
                        h('input', {
                            id: 'dpro-events-search-input',
                            type: 'search',
                            value: search,
                            onChange: (event) => setSearch(event.target.value || ''),
                            placeholder: strings.searchPlaceholder,
                            className: 'dpro-events-react__search'
                        }),
                        h('label', { className: 'screen-reader-text', htmlFor: 'dpro-events-category-filter' }, strings.filterAll),
                        h('select', {
                            id: 'dpro-events-category-filter',
                            value: category,
                            onChange: (event) => setCategory(event.target.value || '')
                        }, [
                            h('option', { value: '' }, strings.filterAll),
                            categoryOptions.map((cat) => h('option', { key: cat.slug, value: cat.slug }, cat.name))
                        ])
                    ])
                ]),
                filtered.length
                    ? h('div', { className: 'dpro-events-react__grid' }, filtered.map(renderCard))
                    : h('div', { className: 'dpro-events-react__empty' }, search ? strings.noResults : strings.noEvents)
            ]);
        }

        renderReact(h(EventsApp));
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
