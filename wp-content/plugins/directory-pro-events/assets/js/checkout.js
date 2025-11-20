(function(){
    'use strict';

    if (typeof window.wp === 'undefined' || !window.wp.element) {
        console.error('DPRO Events checkout requires wp.element.');
        return;
    }

    const { createElement: h, Fragment, useState, useMemo, useEffect, useCallback } = window.wp.element;
    const { __ } = (window.wp.i18n || { __: (s) => s });

    const config = window.DPRO_EVENTS_CHECKOUT || {};
    const restBaseRaw = config.rest_base || config.rest_url || '/wp-json/dpro-events/v1/';
    const restBase = typeof restBaseRaw === 'string' ? restBaseRaw.replace(/\/+$/, '/') : '/wp-json/dpro-events/v1/';
    const ajaxUrl = config.ajax_url || '/wp-admin/admin-ajax.php';
    const restNonce = config.rest_nonce || '';
    const loginUrl = config.login_url || '/wp-login.php';
    const currentUser = config.current_user || null;
    const currency = config.currency || 'USD';
    const locale = config.locale || undefined;

    let renderReact = null;
    let unmountReact = null;

    if (typeof window.wp.element.createRoot === 'function') {
        renderReact = function(element, container){
            let root = container.__dproRoot;
            if(!root){
                root = window.wp.element.createRoot(container);
                container.__dproRoot = root;
            }
            root.render(element);
        };
        unmountReact = function(container){
            if(container && container.__dproRoot){
                container.__dproRoot.unmount();
                delete container.__dproRoot;
            }
        };
    } else if (typeof window.wp.element.render === 'function') {
        renderReact = window.wp.element.render;
        unmountReact = window.wp.element.unmountComponentAtNode || function(container){
            if(container){
                window.wp.element.render(null, container);
            }
        };
    }

    if(!renderReact){
        console.error('Unable to initialise DPRO checkout: wp.element renderer missing.');
        return;
    }

    const MODAL_ID = 'dpro-ticket-checkout-overlay';
    const MODAL_CONTENT_ID = 'dpro-ticket-checkout-root';

    function escapeHtml(str){
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(str || '').replace(/[&<>"']/g, function(char){
            return map[char] || char;
        });
    }

    function ensureModalRoot(title){
        let overlay = document.getElementById(MODAL_ID);
        if(!overlay){
            overlay = document.createElement('div');
            overlay.id = MODAL_ID;
            overlay.className = 'dpro-checkout-overlay';
            overlay.innerHTML = '<div class="dpro-checkout-shell" role="dialog" aria-modal="true" aria-label="' + escapeHtml(title || __('Ticket checkout', 'dpro-events')) + '"><div class="dpro-checkout-surface" id="' + MODAL_CONTENT_ID + '"></div></div>';
            document.body.appendChild(overlay);
            document.body.classList.add('dpro-modal-open');
            overlay.addEventListener('click', function(ev){
                if(ev.target === overlay){
                    closeOverlay();
                }
            });
        }
        return overlay.querySelector('#' + MODAL_CONTENT_ID);
    }

    function closeOverlay(){
        const overlay = document.getElementById(MODAL_ID);
        const mount = overlay ? overlay.querySelector('#' + MODAL_CONTENT_ID) : null;
        if(mount){
            unmountReact(mount);
        }
        if(overlay){
            overlay.parentNode.removeChild(overlay);
        }
        document.body.classList.remove('dpro-modal-open');
    }

    function joinRest(path){
        const clean = String(path || '').replace(/^\/+/, '');
        return restBase + clean;
    }

    function restFetch(path, options){
        const opts = Object.assign({ credentials: 'same-origin' }, options || {});
        opts.headers = Object.assign({}, opts.headers || {});
        if(restNonce){
            opts.headers['X-WP-Nonce'] = restNonce;
        }
        return fetch(joinRest(path), opts);
    }

    function safeJson(response){
        return response.text().then(text => {
            if(!text){
                return null;
            }
            try {
                return JSON.parse(text);
            } catch(err){
                return null;
            }
        });
    }

    function normalizeSeatmapPayload(raw){
        if(!raw) return null;
        let payload = raw;
        if(typeof payload === 'string'){
            try {
                payload = JSON.parse(payload);
            } catch(err){
                return null;
            }
        }
        const normalized = Object.assign({}, payload);
        if(typeof normalized.map === 'string'){
            try {
                normalized.map = JSON.parse(normalized.map);
            } catch(err){
                normalized.map = null;
            }
        }
        return normalized;
    }

    function getSeatEntries(map){
        if(!map) return [];
        if(Array.isArray(map.seats)){
            return map.seats.map(item => Object.assign({}, item));
        }
        const output = [];
        if(map.seats && typeof map.seats === 'object'){
            Object.keys(map.seats).forEach(key => {
                const seat = map.seats[key] || {};
                output.push(Object.assign({ id: seat.id || key }, seat));
            });
        }
        return output;
    }

    function hasInteractiveSeatmap(payload){
        if(!payload || !payload.map) return false;
        return getSeatEntries(payload.map).length > 0;
    }

    function clamp(num, min, max){
        if(typeof num !== 'number' || isNaN(num)){
            return min;
        }
        return Math.max(min, Math.min(max, num));
    }

    function clampFloat(value){
        const num = parseFloat(value);
        if(!isFinite(num)){
            return 0.5;
        }
        return clamp(num, 0.02, 0.98);
    }

    function clampInt(value, min, max, fallback){
        const num = parseInt(value, 10);
        if(isNaN(num)){
            return fallback;
        }
        return clamp(num, min, max);
    }

    function clampSeatRatio(value, fallback){
        const num = parseFloat(value);
        if(!isFinite(num)){
            return typeof fallback === 'number' ? fallback : 0.06;
        }
        return clamp(num, 0.025, 0.3);
    }

    function normalizeTicketCollection(raw){
        if(Array.isArray(raw)){
            return raw;
        }
        if(raw && Array.isArray(raw.tickets)){
            return raw.tickets;
        }
        if(raw && raw.data && Array.isArray(raw.data.tickets)){
            return raw.data.tickets;
        }
        return [];
    }

    function formatPrice(cents){
        const value = parseInt(cents, 10);
        if(!value){
            return __('Free', 'dpro-events');
        }
        try {
            return new Intl.NumberFormat(locale, { style: 'currency', currency }).format(value / 100);
        } catch(err){
            return '$' + (value / 100).toFixed(2);
        }
    }

    function buildTicketSummary(selection){
        let total = 0;
        selection.forEach(item => {
            const price = parseInt(item.price || 0, 10) || 0;
            total += price * (item.qty || 0);
        });
        return total;
    }

    function fetchSeatmap(eventId){
        if(!eventId){
            return Promise.resolve(null);
        }
        return restFetch('seatmap/' + eventId, { method: 'GET' }).then(response => {
            if(!response.ok){
                return null;
            }
            return response.json().catch(() => null).then(normalizeSeatmapPayload);
        }).catch(() => null);
    }

    function fetchTickets(eventId){
        if(!eventId){
            return Promise.resolve([]);
        }
        return restFetch('tickets/' + eventId, { method: 'GET' })
            .then(response => {
                if(response.ok){
                    return response.json().catch(() => null);
                }
                throw new Error('rest-fallback');
            })
            .then(json => normalizeTicketCollection(json))
            .catch(() => {
                const payload = new FormData();
                payload.append('action', 'dpro_load_checkout');
                payload.append('event_id', eventId);
                return fetch(ajaxUrl, {
                    method: 'POST',
                    body: payload,
                    credentials: 'same-origin'
                }).then(res => res.json().catch(() => null))
                  .then(json => normalizeTicketCollection(json));
            });
    }

    function submitOrder(payload){
        return restFetch('purchase/' + payload.event_id, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        }).then(async response => {
            const json = await safeJson(response);
            if(response.ok && json){
                return json;
            }
            throw json || { message: __('Unable to complete purchase.', 'dpro-events') };
        }).catch(async () => {
            const fallback = new FormData();
            fallback.append('action', 'dpro_submit_purchase');
            fallback.append('payload', JSON.stringify(payload));
            const res = await fetch(ajaxUrl, {
                method: 'POST',
                body: fallback,
                credentials: 'same-origin'
            });
            const json = await res.json().catch(() => null);
            if(json && json.success){
                return json;
            }
            throw json || { message: __('Unable to complete purchase.', 'dpro-events') };
        });
    }

    function SeatmapStage(props){
        const { map, selection, onToggle, required } = props;
        if(!map || !map.map){
            return null;
        }
        const stageWidth = clampInt(map.map.stage && map.map.stage.width, 200, 2000, 900);
        const stageHeight = clampInt(map.map.stage && map.map.stage.height, 200, 2000, 600);
        const entries = getSeatEntries(map.map);
        const background = map.map.background || {};
        const selectedSet = new Set(selection || []);
        return h('div', { className: 'dpro-seatmap-selector' }, [
            h('div', { className: 'dpro-seatmap-stage-wrap' }, [
                h('div', { className: 'dpro-seatmap-stage', style: { width: stageWidth + 'px', height: stageHeight + 'px' } }, [
                    background.type === 'pdf' && background.url ? h('div', { className: 'dpro-seatmap-stage-bg pdf' }, [
                        h('iframe', {
                            src: background.url + '#toolbar=0&navpanes=0&scrollbar=0',
                            title: background.name || __('Seat map preview', 'dpro-events')
                        })
                    ]) : h('div', {
                        className: 'dpro-seatmap-stage-bg',
                        style: background.type === 'image' && background.url ? { backgroundImage: 'url(' + background.url + ')' } : {}
                    }),
                    h('div', { className: 'dpro-seatmap-stage-overlay' }, entries.map(seat => {
                        const seatId = seat.id || seat.label || '';
                        const status = (seat.status || 'available').toLowerCase();
                        const isAvailable = status === 'available';
                        const widthRatio = clampSeatRatio(seat.width, 0.07);
                        const heightRatio = clampSeatRatio(seat.height, 0.06);
                        const rotation = parseFloat(seat.rotation || 0) || 0;
                        const style = {
                            left: (clampFloat(seat.x) * 100) + '%',
                            top: (clampFloat(seat.y) * 100) + '%',
                            '--dpro-seat-width': Math.max(24, Math.round(widthRatio * stageWidth)) + 'px',
                            '--dpro-seat-height': Math.max(24, Math.round(heightRatio * stageHeight)) + 'px',
                            '--dpro-seat-rotation': rotation + 'deg'
                        };
                        const selected = selectedSet.has(seatId);
                        return h('button', {
                            type: 'button',
                            key: seatId,
                            className: 'dpro-seatmap-seat' + (selected ? ' selected' : '') + (!isAvailable ? ' is-unavailable' : ''),
                            'data-seat-id': seatId,
                            disabled: !isAvailable,
                            style,
                            onClick: function(ev){
                                ev.preventDefault();
                                if(!isAvailable){
                                    return;
                                }
                                onToggle(seatId);
                            }
                        }, seat.label || seatId);
                    }))
                ]),
                h('div', { className: 'dpro-seatmap-selector-legend' }, [
                    h('span', null, [h('i', { className: 'available' }), __('Available', 'dpro-events')]),
                    h('span', null, [h('i', { className: 'reserved' }), __('Reserved', 'dpro-events')]),
                    h('span', null, [h('i', { className: 'blocked' }), __('Unavailable', 'dpro-events')])
                ])
            ]),
            h('p', { className: 'dpro-seatmap-status' }, required > 0
                ? __('Select exactly %d seats.', 'dpro-events').replace('%d', required)
                : __('Seat selection is optional. Skip to continue.', 'dpro-events'))
        ]);
    }

    function ProgressIndicator({ steps, current }){
        if(!steps || !steps.length){
            return null;
        }
        return h('ol', { className: 'dpro-checkout-progress', role: 'list' }, steps.map((step, index) => {
            const active = step === current;
            const completed = steps.indexOf(current) > index;
            return h('li', {
                key: step,
                className: 'dpro-checkout-progress__step' + (active ? ' is-active' : '') + (completed ? ' is-complete' : '')
            }, [
                h('span', { className: 'dpro-checkout-progress__index' }, index + 1),
                h('span', { className: 'dpro-checkout-progress__label' }, step)
            ]);
        }));
    }

    function CheckoutModal(props){
        const { eventId, onClose } = props;
        const [step, setStep] = useState('loading');
        const [tickets, setTickets] = useState([]);
        const [seatmap, setSeatmap] = useState(null);
        const [buyer, setBuyer] = useState({
            name: currentUser && (currentUser.name || currentUser.display_name) || '',
            email: currentUser && currentUser.email || ''
        });
        const [quantities, setQuantities] = useState({});
        const [selection, setSelection] = useState([]);
        const [seatSelection, setSeatSelection] = useState([]);
        const [attendees, setAttendees] = useState([]);
        const [notice, setNotice] = useState('');
        const [loading, setLoading] = useState(true);
        const [error, setError] = useState('');
        const [processing, setProcessing] = useState(false);
        const [receipt, setReceipt] = useState(null);

        const totalTickets = useMemo(() => {
            return tickets.reduce((sum, ticket) => {
                const key = String(ticket.id || ticket.ticket_id || '');
                return sum + (parseInt(quantities[key] || 0, 10) || 0);
            }, 0);
        }, [tickets, quantities]);

        const hasSeatSelection = useMemo(() => seatmap && hasInteractiveSeatmap(seatmap) && totalTickets > 0, [seatmap, totalTickets]);
        const needsAttendees = totalTickets > 0;

        const stepOrder = useMemo(() => {
            const order = ['details', 'tickets'];
            if(hasSeatSelection){
                order.push('seats');
            }
            if(needsAttendees){
                order.push('attendees');
            }
            order.push('review');
            return order;
        }, [hasSeatSelection, needsAttendees]);

        useEffect(() => {
            let isMounted = true;
            async function loadData(){
                setLoading(true);
                setError('');
                try {
                    const [seatData, ticketData] = await Promise.all([fetchSeatmap(eventId), fetchTickets(eventId)]);
                    if(!isMounted){
                        return;
                    }
                    setSeatmap(seatData);
                    setTickets(ticketData || []);
                    setQuantities({});
                    setSelection([]);
                    setSeatSelection([]);
                    setAttendees([]);
                    setReceipt(null);
                    setStep('details');
                } catch(err){
                    if(!isMounted){
                        return;
                    }
                    console.error('Checkout load failed', err);
                    setError(err && err.message ? err.message : __('Unable to load checkout.', 'dpro-events'));
                    setStep('error');
                } finally {
                    if(isMounted){
                        setLoading(false);
                    }
                }
            }
            loadData();
            return function(){ isMounted = false; };
        }, [eventId]);

        useEffect(() => {
            if(!tickets.length){
                return;
            }
            setQuantities(prev => {
                if(Object.keys(prev).length){
                    return prev;
                }
                const base = {};
                tickets.forEach(ticket => {
                    base[String(ticket.id || ticket.ticket_id || '')] = 0;
                });
                return base;
            });
        }, [tickets]);

        useEffect(() => {
            if(!selection.length){
                return;
            }
            setQuantities(prev => {
                const next = Object.assign({}, prev);
                selection.forEach(item => {
                    next[String(item.ticket_id || item.id)] = item.qty || 0;
                });
                return next;
            });
        }, [selection]);

        useEffect(() => {
            if(step === 'seats' && !hasSeatSelection){
                setSeatSelection([]);
                setStep(needsAttendees ? 'attendees' : 'review');
            }
            if(step === 'attendees' && !needsAttendees){
                setAttendees([]);
                setStep('review');
            }
        }, [step, hasSeatSelection, needsAttendees]);

        useEffect(() => {
            if(step !== 'attendees'){
                return;
            }
            const required = selection.reduce((sum, item) => sum + (item.qty || 0), 0);
            if(!required){
                return;
            }
            if(attendees.length){
                return;
            }
            const defaults = Array.from({ length: required }, (_, index) => ({ name: index === 0 ? (buyer.name || '') : '' }));
            setAttendees(defaults);
        }, [step, selection, attendees.length, buyer.name]);

        const closeHandler = useCallback(() => {
            if(processing){
                return;
            }
            onClose();
        }, [onClose, processing]);

        useEffect(() => {
            function onKeyDown(ev){
                if(ev.key === 'Escape'){
                    closeHandler();
                }
            }
            document.addEventListener('keydown', onKeyDown);
            return () => document.removeEventListener('keydown', onKeyDown);
        }, [closeHandler]);

        function updateBuyer(field, value){
            setBuyer(prev => Object.assign({}, prev, { [field]: value }));
        }

        function updateQuantity(id, value){
            const key = String(id);
            const qty = Math.max(0, parseInt(value, 10) || 0);
            setQuantities(prev => Object.assign({}, prev, { [key]: qty }));
        }

        function goTo(nextStep){
            setNotice('');
            setError('');
            setStep(nextStep);
        }

        function handleDetailsNext(){
            const name = (buyer.name || '').trim();
            const email = (buyer.email || '').trim();
            if(!name){
                setNotice(__('Please provide your name to continue.', 'dpro-events'));
                return;
            }
            if(!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)){
                setNotice(__('Enter a valid email address.', 'dpro-events'));
                return;
            }
            goTo('tickets');
        }

        function handleTicketsNext(){
            const chosen = tickets.map(ticket => {
                const key = String(ticket.id || ticket.ticket_id || '');
                const qty = Math.max(0, parseInt(quantities[key] || 0, 10) || 0);
                if(qty <= 0){
                    return null;
                }
                return {
                    id: ticket.id || ticket.ticket_id,
                    ticket_id: ticket.id || ticket.ticket_id,
                    title: ticket.title || ticket.name || __('Ticket', 'dpro-events'),
                    price: parseInt(ticket.price || ticket.cost || 0, 10) || 0,
                    qty: qty
                };
            }).filter(Boolean);
            if(!chosen.length){
                setNotice(__('Select at least one ticket to continue.', 'dpro-events'));
                return;
            }
            setSelection(chosen);
            if(hasSeatSelection){
                goTo('seats');
                return;
            }
            if(needsAttendees){
                goTo('attendees');
                return;
            }
            goTo('review');
        }

        function handleSeatToggle(seatId){
            setSeatSelection(prev => {
                const existing = prev.includes(seatId);
                if(existing){
                    return prev.filter(id => id !== seatId);
                }
                const next = prev.concat([seatId]);
                return next;
            });
        }

        function handleSeatNext(){
            const required = selection.reduce((sum, item) => sum + (item.qty || 0), 0);
            if(required > 0 && seatSelection.length !== required){
                setNotice(__('Select the required number of seats to continue.', 'dpro-events'));
                return;
            }
            if(needsAttendees){
                goTo('attendees');
            } else {
                goTo('review');
            }
        }

        function handleSeatSkip(){
            setSeatSelection([]);
            if(needsAttendees){
                goTo('attendees');
            } else {
                goTo('review');
            }
        }

        function handleAttendeesNext(){
            const required = selection.reduce((sum, item) => sum + (item.qty || 0), 0);
            const normalized = attendees.slice(0, required).map(item => ({ name: (item && item.name ? item.name : '').trim() }));
            if(normalized.filter(item => item.name).length !== required){
                setNotice(__('Please enter each attendee name.', 'dpro-events'));
                return;
            }
            setAttendees(normalized);
            goTo('review');
        }

        function handleConfirm(){
            if(processing){
                return;
            }
            const payload = {
                event_id: eventId,
                buyer_name: (buyer.name || '').trim(),
                buyer_email: (buyer.email || '').trim(),
                selection: selection,
                seats: seatSelection,
                attendees: attendees.length ? attendees : selection.reduce((acc, item) => {
                    for(let i = 0; i < item.qty; i++){
                        acc.push({ name: '' });
                    }
                    return acc;
                }, []),
                total: buildTicketSummary(selection)
            };
            setProcessing(true);
            setNotice('');
            setError('');
            submitOrder(payload).then(result => {
                if(result && result.session && result.session.url){
                    window.location.assign(result.session.url);
                    return;
                }
                if(result && result.redirect){
                    window.location.assign(result.redirect);
                    return;
                }
                setReceipt(result);
                setProcessing(false);
                setStep('complete');
            }).catch(err => {
                console.error('Checkout failed', err);
                const message = err && err.message ? err.message : __('Unable to complete purchase.', 'dpro-events');
                setError(message);
                setProcessing(false);
                setStep('review');
            });
        }

        function handleBack(){
            const currentIndex = stepOrder.indexOf(step);
            if(currentIndex > 0){
                setStep(stepOrder[currentIndex - 1]);
                setNotice('');
                setError('');
            } else {
                closeHandler();
            }
        }

        function renderStep(){
            if(step === 'loading'){
                return h('div', { className: 'dpro-checkout-state' }, h('p', null, __('Loading checkout…', 'dpro-events')));
            }
            if(step === 'error'){
                return h('div', { className: 'dpro-checkout-state has-error' }, [
                    h('p', null, error || __('Unable to load checkout.', 'dpro-events')),
                    h('button', {
                        type: 'button',
                        className: 'button button-primary',
                        onClick: function(){ setStep('loading'); setError(''); setNotice(''); }
                    }, __('Retry', 'dpro-events'))
                ]);
            }
            if(step === 'details'){
                return h(Fragment, null, [
                    h('h2', null, __('Let’s get started', 'dpro-events')),
                    currentUser ? h('p', { className: 'dpro-checkout-lead' }, __('You are logged in. Update the contact details below if you are purchasing for someone else.', 'dpro-events')) : h('p', { className: 'dpro-checkout-lead' }, __('Log in for faster checkout or continue as a guest.', 'dpro-events')),
                    !currentUser ? h('button', {
                        type: 'button',
                        className: 'button button-secondary dpro-checkout-login',
                        onClick: function(){ window.location.assign(loginUrl); }
                    }, __('Login', 'dpro-events')) : null,
                    h('div', { className: 'dpro-checkout-grid' }, [
                        h('label', null, [
                            __('Full name', 'dpro-events'),
                            h('input', {
                                type: 'text',
                                value: buyer.name,
                                onChange: function(ev){ updateBuyer('name', ev.target.value); },
                                placeholder: __('Jamie Doe', 'dpro-events')
                            })
                        ]),
                        h('label', null, [
                            __('Email address', 'dpro-events'),
                            h('input', {
                                type: 'email',
                                value: buyer.email,
                                onChange: function(ev){ updateBuyer('email', ev.target.value); },
                                placeholder: __('name@example.com', 'dpro-events')
                            })
                        ])
                    ]),
                    h('div', { className: 'dpro-checkout-actions' }, [
                        h('button', { type: 'button', className: 'button button-primary', onClick: handleDetailsNext }, __('Next: Tickets', 'dpro-events'))
                    ])
                ]);
            }
            if(step === 'tickets'){
                return h(Fragment, null, [
                    h('h2', null, __('Choose your tickets', 'dpro-events')),
                    h('div', { className: 'dpro-ticket-cards' }, tickets.map(ticket => {
                        const key = String(ticket.id || ticket.ticket_id || '');
                        const qty = parseInt(quantities[key] || 0, 10) || 0;
                        return h('div', { className: 'dpro-ticket-card', key }, [
                            h('div', { className: 'dpro-ticket-card__header' }, [
                                h('h3', null, ticket.title || ticket.name || __('Ticket', 'dpro-events')),
                                h('span', { className: 'dpro-ticket-card__price' }, formatPrice(ticket.price || ticket.cost || 0))
                            ]),
                            ticket.description ? h('p', { className: 'dpro-ticket-card__summary' }, ticket.description) : null,
                            h('div', { className: 'dpro-ticket-card__controls' }, [
                                h('button', {
                                    type: 'button',
                                    className: 'button',
                                    onClick: function(){ updateQuantity(key, Math.max(0, qty - 1)); }
                                }, '−'),
                                h('input', {
                                    type: 'number',
                                    min: '0',
                                    value: qty,
                                    onChange: function(ev){ updateQuantity(key, ev.target.value); }
                                }),
                                h('button', {
                                    type: 'button',
                                    className: 'button',
                                    onClick: function(){ updateQuantity(key, qty + 1); }
                                }, '+')
                            ])
                        ]);
                    })),
                    h('div', { className: 'dpro-checkout-summary-line' }, [
                        h('span', null, __('Tickets selected', 'dpro-events')),
                        h('strong', null, totalTickets)
                    ]),
                    h('div', { className: 'dpro-checkout-actions' }, [
                        h('button', { type: 'button', className: 'button', onClick: handleBack }, __('Back', 'dpro-events')),
                        h('button', { type: 'button', className: 'button button-primary', onClick: handleTicketsNext }, hasSeatSelection ? __('Next: Seats', 'dpro-events') : (needsAttendees ? __('Next: Attendees', 'dpro-events') : __('Review order', 'dpro-events')))
                    ])
                ]);
            }
            if(step === 'seats'){
                const requiredSeats = selection.reduce((sum, item) => sum + (item.qty || 0), 0);
                const selectedCount = seatSelection.length;
                const statusText = requiredSeats > 0
                    ? __('Selected %1$d of %2$d seats', 'dpro-events').replace('%1$d', selectedCount).replace('%2$d', requiredSeats)
                    : (selectedCount ? __('Selected seats: %s', 'dpro-events').replace('%s', seatSelection.join(', ')) : __('Seat selection is optional.', 'dpro-events'));
                return h(Fragment, null, [
                    h('h2', null, __('Select your seats', 'dpro-events')),
                    h('p', { className: 'dpro-checkout-lead' }, __('Pick seats that match the quantity of tickets you selected. You can skip this step to let us assign the best available seats automatically.', 'dpro-events')),
                    h(SeatmapStage, {
                        map: seatmap,
                        selection: seatSelection,
                        onToggle: handleSeatToggle,
                        required: requiredSeats
                    }),
                    h('p', { className: 'dpro-seatmap-status' }, statusText),
                    h('div', { className: 'dpro-checkout-actions' }, [
                        h('button', { type: 'button', className: 'button', onClick: handleBack }, __('Back', 'dpro-events')),
                        h('button', { type: 'button', className: 'button button-secondary', onClick: handleSeatSkip }, __('Skip seat selection', 'dpro-events')),
                        h('button', { type: 'button', className: 'button button-primary', onClick: handleSeatNext }, __('Next', 'dpro-events'))
                    ])
                ]);
            }
            if(step === 'attendees'){
                const required = selection.reduce((sum, item) => sum + (item.qty || 0), 0);
                const values = attendees.slice();
                while(values.length < required){
                    const placeholder = values.length === 0 ? (buyer.name || '') : '';
                    values.push({ name: placeholder });
                }
                return h(Fragment, null, [
                    h('h2', null, __('Who will be attending?', 'dpro-events')),
                    h('p', { className: 'dpro-checkout-lead' }, __('We print each attendee’s name on their ticket. Update the list below before continuing.', 'dpro-events')),
                    h('div', { className: 'dpro-checkout-grid' }, Array.from({ length: required }, (_, index) => h('label', { key: index }, [
                        __('Attendee %d', 'dpro-events').replace('%d', index + 1),
                        h('input', {
                            type: 'text',
                            value: values[index] ? values[index].name : (index === 0 ? (buyer.name || '') : ''),
                            onChange: function(ev){
                                const next = values.slice();
                                next[index] = { name: ev.target.value };
                                setAttendees(next);
                            },
                            placeholder: index === 0 && buyer.name ? buyer.name : __('Full name', 'dpro-events')
                        })
                    ]))),
                    h('div', { className: 'dpro-checkout-actions' }, [
                        h('button', { type: 'button', className: 'button', onClick: handleBack }, __('Back', 'dpro-events')),
                        h('button', { type: 'button', className: 'button button-primary', onClick: handleAttendeesNext }, __('Review order', 'dpro-events'))
                    ])
                ]);
            }
            if(step === 'review'){
                const total = buildTicketSummary(selection);
                return h(Fragment, null, [
                    h('h2', null, __('Review & confirm', 'dpro-events')),
                    h('div', { className: 'dpro-checkout-review' }, [
                        h('section', null, [
                            h('h3', null, __('Contact', 'dpro-events')),
                            h('p', null, [
                                h('strong', null, buyer.name || __('Guest', 'dpro-events')),
                                h('br'),
                                buyer.email
                            ])
                        ]),
                        h('section', null, [
                            h('h3', null, __('Tickets', 'dpro-events')),
                            h('ul', null, selection.map(item => h('li', { key: item.ticket_id }, [
                                h('span', { className: 'dpro-checkout-review__label' }, item.title),
                                h('span', { className: 'dpro-checkout-review__meta' }, __('×%d', 'dpro-events').replace('%d', item.qty)),
                                h('span', { className: 'dpro-checkout-review__price' }, formatPrice(item.price * item.qty))
                            ]))),
                            h('p', { className: 'dpro-checkout-total' }, [
                                __('Total', 'dpro-events'),
                                h('strong', null, formatPrice(total))
                            ])
                        ]),
                        seatSelection.length ? h('section', null, [
                            h('h3', null, __('Seats', 'dpro-events')),
                            h('p', null, seatSelection.join(', '))
                        ]) : null,
                        attendees.length ? h('section', null, [
                            h('h3', null, __('Attendees', 'dpro-events')),
                            h('ul', null, attendees.map((att, index) => h('li', { key: index }, att.name || __('TBD', 'dpro-events'))))
                        ]) : null
                    ]),
                    error ? h('div', { className: 'dpro-checkout-alert is-error', role: 'alert' }, error) : null,
                    h('div', { className: 'dpro-checkout-actions' }, [
                        h('button', { type: 'button', className: 'button', onClick: handleBack, disabled: processing }, __('Back', 'dpro-events')),
                        h('button', { type: 'button', className: 'button button-primary', onClick: handleConfirm, disabled: processing }, processing ? __('Processing…', 'dpro-events') : __('Confirm purchase', 'dpro-events'))
                    ])
                ]);
            }
            if(step === 'complete'){
                const successMessage = receipt && receipt.message ? receipt.message : __('Your tickets are ready! Download them now or check your inbox for details.', 'dpro-events');
                const ticketList = receipt && Array.isArray(receipt.tickets) && receipt.tickets.length ? h('div', { className: 'dpro-checkout-ticket-list' }, [
                    h('h3', null, __('Ticket summary', 'dpro-events')),
                    h('ul', null, receipt.tickets.map(item => {
                        const name = item && item.name ? item.name : __('Guest', 'dpro-events');
                        const type = item && item.title ? item.title : '';
                        const seat = item && item.seat ? item.seat : '';
                        return h('li', { key: item.id || name }, [
                            h('span', { className: 'dpro-checkout-ticket-name' }, name),
                            type ? h('span', { className: 'dpro-checkout-ticket-meta' }, type) : null,
                            seat ? h('span', { className: 'dpro-checkout-ticket-meta' }, __('Seat %s', 'dpro-events').replace('%s', seat)) : null
                        ]);
                    }))
                ]) : null;
                return h('div', { className: 'dpro-checkout-state is-complete' }, [
                    h('h2', null, __('You’re all set', 'dpro-events')),
                    h('p', null, successMessage),
                    ticketList,
                    receipt && receipt.download ? h('p', null, h('a', { href: receipt.download, target: '_blank', rel: 'noopener noreferrer', className: 'button button-secondary' }, __('Download tickets', 'dpro-events'))) : null,
                    h('div', { className: 'dpro-checkout-actions' }, [
                        h('button', { type: 'button', className: 'button button-primary', onClick: closeHandler }, __('Close', 'dpro-events'))
                    ])
                ]);
            }
            return null;
        }

        return h('div', { className: 'dpro-checkout' }, [
            h('header', { className: 'dpro-checkout-header' }, [
                h('div', null, [
                    h('h1', null, __('Secure checkout', 'dpro-events')),
                    h('p', null, __('Complete your reservation in just a few steps.', 'dpro-events'))
                ]),
                h('button', { type: 'button', className: 'dpro-checkout-close', onClick: closeHandler, 'aria-label': __('Close checkout', 'dpro-events') }, '×')
            ]),
            step === 'loading' || step === 'error' || step === 'complete' ? null : h(ProgressIndicator, { steps: stepOrder, current: step }),
            notice ? h('div', { className: 'dpro-checkout-alert', role: 'alert' }, notice) : null,
            loading ? h('div', { className: 'dpro-checkout-state' }, h('p', null, __('Loading checkout…', 'dpro-events'))) : h('div', { className: 'dpro-checkout-body' }, renderStep())
        ]);
    }

    function openCheckout(eventId){
        const mount = ensureModalRoot(__('Ticket checkout', 'dpro-events'));
        if(!mount){
            return;
        }
        renderReact(h(CheckoutModal, { eventId, onClose: closeOverlay }), mount);
    }

    function handleTicketClick(ev){
        const button = ev.target && ev.target.closest('.dpro-ticket-open, .dpro-ticket-button, .dpro-ticket');
        if(!button){
            return;
        }
        ev.preventDefault();
        const eventId = button.getAttribute('data-event-id') || (button.dataset ? button.dataset.eventId : null);
        if(!eventId){
            return;
        }
        openCheckout(eventId);
    }

    document.addEventListener('click', handleTicketClick, false);
})();
