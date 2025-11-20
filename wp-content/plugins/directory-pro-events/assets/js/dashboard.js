(function(){
    const root = document.getElementById('dpro-events-dashboard-root');
    if(!root) return;

    const alertBox = root.querySelector('.dpro-dashboard-alert');

    const ajaxUrl = (typeof DPRO_DASHBOARD !== 'undefined' && DPRO_DASHBOARD.ajax_url) ? DPRO_DASHBOARD.ajax_url : (window.ajaxurl || '/wp-admin/admin-ajax.php');
    const nonce = (typeof DPRO_DASHBOARD !== 'undefined' && DPRO_DASHBOARD.nonce) ? DPRO_DASHBOARD.nonce : '';
    const paymentsData = (typeof DPRO_DASHBOARD !== 'undefined' && DPRO_DASHBOARD.payments) ? DPRO_DASHBOARD.payments : {};
    const settingsNonce = (typeof DPRO_DASHBOARD !== 'undefined' && DPRO_DASHBOARD.settings_nonce) ? DPRO_DASHBOARD.settings_nonce : '';

    const pluginBaseUrl = (typeof DPRO_DASHBOARD !== 'undefined' && DPRO_DASHBOARD.plugin_url) ? String(DPRO_DASHBOARD.plugin_url).replace(/\/?$/, '/') : '';
    const DEFAULT_TICKET_TEMPLATE = {
        width: 1100,
        height: 520,
        url: pluginBaseUrl ? pluginBaseUrl + 'assets/img/default-ticket-template.svg' : '',
        type: 'image',
        name: 'Aurora Pass template'
    };
    const DEFAULT_TICKET_LAYOUT = [
        { field: 'event_name', label: __('Event', 'dpro-events'), x: 0.08, y: 0.12, width: 520, height: 90 },
        { field: 'event_date', label: __('Date & time', 'dpro-events'), x: 0.08, y: 0.32, width: 360, height: 70 },
        { field: 'attendee_name', label: __('Attendee', 'dpro-events'), x: 0.08, y: 0.52, width: 420, height: 90 },
        { field: 'seat_number', label: __('Seat', 'dpro-events'), x: 0.08, y: 0.72, width: 240, height: 70 },
        { field: 'qr', label: __('Scan for entry', 'dpro-events'), x: 0.68, y: 0.24, width: 220, height: 220 }
    ];

    const state = {
        events: [],
        currentTicketsEvent: null
    };
    const seatDesigner = createSeatDesigner();
    const scannerState = { initialized: false, currentEvent: '' };

    document.addEventListener('DOMContentLoaded', function(){
        initTabs();
        initWizard();
        initSettings();
        initTicketModal();
        seatDesigner.init(root.querySelector('[data-seat-designer]'));
        activateTab('events');
    });

    function initTabs(){
        const tabs = root.querySelectorAll('.dpro-tab');
        tabs.forEach(btn => {
            btn.addEventListener('click', function(e){
                e.preventDefault();
                const tab = this.getAttribute('data-tab');
                activateTab(tab);
            });
        });
    }

    function activateTab(name){
        if(!name) return;
        clearAlert();
        root.querySelectorAll('.dpro-tab').forEach(btn => {
            const match = btn.getAttribute('data-tab') === name;
            btn.classList.toggle('active', match);
            btn.setAttribute('aria-selected', match ? 'true' : 'false');
        });
        root.querySelectorAll('.dpro-panel').forEach(panel => {
            const match = panel.getAttribute('data-panel') === name;
            if(match){
                panel.removeAttribute('hidden');
                if(panel.dataset.loaded !== 'true'){
                    loadPanel(name, panel);
                    panel.dataset.loaded = 'true';
                }
            } else {
                panel.setAttribute('hidden','');
            }
        });
    }

    function loadPanel(name, panel){
        if(name === 'events'){
            refreshEvents(panel).then(({events, error}) => {
                if(error){
                    renderEventsError(panel, error);
                } else {
                    renderEventsTable(panel, events);
                }
            });
        } else if(name === 'create') {
            gotoStep(1);
        } else if(name === 'tickets') {
            refreshEvents(panel).then(({events, error}) => {
                if(error){
                    renderTicketsError(panel, error);
                } else {
                    renderTicketsPanel(panel, events);
                }
            });
        } else if(name === 'scanner') {
            refreshEvents(panel).then(({events, error}) => {
                if(error){
                    renderScannerError(panel, error);
                } else {
                    renderScannerPanel(panel, events);
                }
            });
        } else if(name === 'analytics') {
            refreshEvents(panel).then(({events, error}) => {
                if(error){
                    renderAnalyticsError(panel, error);
                } else {
                    populateAnalytics(panel, events);
                }
            });
        } else if(name === 'settings') {
            hydrateSettingsForm();
        }
    }

    function refreshEvents(contextPanel){
        const params = new URLSearchParams({ action: 'dpro_events_list_ajax', nonce: nonce });
        return fetch(ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
            body: params
        }).then(parseJsonResponse).then(({ status, ok, json }) => {
            if(ok && json && json.success && json.data && Array.isArray(json.data.events)){
                state.events = json.data.events;
                clearAlert();
                return { events: state.events };
            }

            const message = getErrorMessage(json, __('Unable to load events.', 'dpro-events'));
            if(isAuthError(status)){
                showAlert(message);
            } else if(message){
                showAlert(message, 'info');
            }
            state.events = [];
            return { events: state.events, error: message, status: status };
        }).catch(err => {
            console.error('refreshEvents', err);
            const message = __('Unable to load events.', 'dpro-events');
            showAlert(message);
            state.events = [];
            return { events: state.events, error: message };
        });
    }

    function deleteEvent(eventId){
        const params = new URLSearchParams({ action: 'dpro_event_delete', nonce: nonce, id: eventId });
        return fetch(ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: params
        }).then(parseJsonResponse).then(({ status, ok, json }) => {
            if(ok && json && json.success){
                return json.data || {};
            }
            const message = getErrorMessage(json, __('Unable to delete event.', 'dpro-events'));
            throw { message: message, status: status };
        });
    }

    function renderEventsTable(panel, events){
        const table = panel.querySelector('#dpro-events-table');
        const tbody = table ? table.querySelector('tbody') : null;
        const empty = panel.querySelector('[data-empty-state="events"]');
        if(!tbody) return;
        tbody.innerHTML = '';
        if(!events.length){
            if(empty){ empty.hidden = false; }
            const tr = document.createElement('tr');
            tr.className = 'dpro-loading';
            tr.innerHTML = '<td colspan="4">'+escHtml(__('No events found yet.', 'dpro-events'))+'</td>';
            tbody.appendChild(tr);
            return;
        }
        if(empty){ empty.hidden = true; }
        events.forEach(ev => {
            const tr = document.createElement('tr');
            tr.innerHTML = `<td>${escHtml(ev.title || '')}</td>
                <td>${escHtml(ev.start || '')}</td>
                <td>${escHtml(ev.status || '')}</td>
                <td class="dpro-actions"><button class="button button-link dpro-table-btn" data-action="edit" data-id="${ev.id}">${escHtml(__('Edit', 'dpro-events'))}</button>
                <button class="button button-link dpro-table-btn" data-action="tickets" data-id="${ev.id}">${escHtml(__('Tickets', 'dpro-events'))}</button>
                <button class="button button-link dpro-table-btn" data-action="analytics" data-id="${ev.id}">${escHtml(__('Analytics', 'dpro-events'))}</button>
                <button class="button button-link dpro-table-btn dpro-table-btn--danger" data-action="delete" data-id="${ev.id}">${escHtml(__('Delete', 'dpro-events'))}</button></td>`;
            tbody.appendChild(tr);
        });
        tbody.querySelectorAll('.dpro-table-btn').forEach(btn => {
            btn.addEventListener('click', function(){
                const id = this.getAttribute('data-id');
                const action = this.getAttribute('data-action');
                if(action === 'edit'){
                    openEditEvent(id);
                } else if(action === 'analytics'){
                    activateTab('analytics');
                    setTimeout(() => {
                        const select = document.getElementById('dpro-analytics-event-select');
                        if(select){
                            select.value = id;
                            select.dispatchEvent(new Event('change'));
                        }
                    }, 250);
                } else if(action === 'tickets'){
                    activateTab('tickets');
                    setTimeout(() => openTicketDesigner(id), 150);
                } else if(action === 'delete'){
                    if(!window.confirm(__('Move this event to the trash?', 'dpro-events'))){
                        return;
                    }
                    btn.disabled = true;
                    deleteEvent(id).then(() => {
                        showAlert(__('Event moved to trash.', 'dpro-events'), 'success');
                        refreshEvents(panel).then(({ events: nextEvents, error }) => {
                            if(error){
                                renderEventsError(panel, error);
                            } else {
                                renderEventsTable(panel, nextEvents);
                            }
                        });
                    }).catch(err => {
                        console.error('deleteEvent', err);
                        const message = err && err.message ? err.message : __('Unable to delete event.', 'dpro-events');
                        showAlert(message);
                        btn.disabled = false;
                    });
                }
            });
        });
    }

    function renderEventsError(panel, message){
        const table = panel ? panel.querySelector('#dpro-events-table') : null;
        const tbody = table ? table.querySelector('tbody') : null;
        const empty = panel ? panel.querySelector('[data-empty-state="events"]') : null;
        if(empty){ empty.hidden = true; }
        if(!tbody) return;
        tbody.innerHTML = '';
        const tr = document.createElement('tr');
        tr.className = 'dpro-error';
        tr.innerHTML = '<td colspan="4">'+escHtml(message || __('Unable to load events.', 'dpro-events'))+'</td>';
        tbody.appendChild(tr);
    }

    function initWizard(){
        const wizard = root.querySelector('.dpro-create-wizard');
        if(!wizard) return;
        wizard.querySelectorAll('.dpro-next').forEach(btn => {
            btn.addEventListener('click', () => gotoStep(parseInt(btn.dataset.next, 10)));
        });
        wizard.querySelectorAll('.dpro-back').forEach(btn => {
            btn.addEventListener('click', () => gotoStep(parseInt(btn.dataset.prev, 10)));
        });
        const addBtn = document.getElementById('dpro-add-ticket');
        if(addBtn){
            addBtn.addEventListener('click', function(e){
                e.preventDefault();
                const container = wizard.querySelector('.dpro-ticket-list');
                addTicketRow(container, {});
            });
        }
        const uploadBtn = document.getElementById('dpro-upload-featured');
        if(uploadBtn){
            uploadBtn.addEventListener('click', function(e){
                e.preventDefault();
                openMediaSelector();
            });
        }
        const removeBtn = document.getElementById('dpro-remove-featured');
        if(removeBtn){
            removeBtn.addEventListener('click', function(){
                const preview = document.getElementById('dpro-featured-preview');
                if(preview){
                    preview.src = '';
                    preview.style.display = 'none';
                }
                const placeholder = wizard.querySelector('.dpro-media-placeholder');
                if(placeholder){ placeholder.style.display = 'block'; }
                const hidden = document.getElementById('dpro_featured_image_id');
                if(hidden){ hidden.value = ''; }
            });
        }
        const saveBtn = document.getElementById('dpro-save-event');
        if(saveBtn){
            saveBtn.addEventListener('click', function(e){
                e.preventDefault();
                saveEvent();
            });
        }
        gotoStep(1);
    }

    function gotoStep(step){
        const wizard = root.querySelector('.dpro-create-wizard');
        if(!wizard) return;
        wizard.querySelectorAll('.dpro-wizard-step').forEach(block => {
            if(parseInt(block.dataset.step, 10) === step){
                block.removeAttribute('hidden');
                block.style.display = '';
            } else {
                block.setAttribute('hidden','');
                block.style.display = 'none';
            }
        });
        wizard.dataset.step = step;
    }

    function formatTicketPriceValue(raw){
        if(raw === null || raw === undefined){
            return '';
        }
        if(typeof raw === 'number' && !Number.isNaN(raw)){
            if(Number.isInteger(raw) && raw > 0){
                return (raw / 100).toFixed(2);
            }
            return raw.toString();
        }
        if(typeof raw === 'string'){
            const trimmed = raw.trim();
            if(trimmed === ''){
                return '';
            }
            if(/^\d+$/.test(trimmed)){
                return (parseInt(trimmed, 10) / 100).toFixed(2);
            }
            return trimmed;
        }
        return '';
    }

    function addTicketRow(container, data = {}, options = {}){
        if(!container) return;
        const row = document.createElement('div');
        row.className = 'dpro-ticket-row';
        const ticketId = typeof data.id === 'string' ? data.id : '';
        if(ticketId){
            row.dataset.ticketId = ticketId;
        }
        const priceValue = formatTicketPriceValue(data.price);
        const description = typeof data.description === 'string' ? data.description : '';
        row.innerHTML = `<label class="dpro-ticket-field">
                <span>${escHtml(__('Ticket name', 'dpro-events'))}</span>
                <input type="text" class="dpro-ticket-name" placeholder="${escAttr(__('General Admission', 'dpro-events'))}" value="${escAttr(data.name || '')}">
            </label>
            <label class="dpro-ticket-field">
                <span>${escHtml(__('Price', 'dpro-events'))}</span>
                <input type="number" class="dpro-ticket-price" min="0" step="0.01" placeholder="${escAttr(__('0.00', 'dpro-events'))}" value="${escAttr(priceValue)}">
            </label>
            <label class="dpro-ticket-field">
                <span>${escHtml(__('Quantity', 'dpro-events'))}</span>
                <input type="number" class="dpro-ticket-qty" min="0" placeholder="${escAttr(__('Quantity', 'dpro-events'))}" value="${escAttr(data.qty || '')}">
            </label>
            <label class="dpro-ticket-field dpro-ticket-field--wide">
                <span>${escHtml(__('Short description (optional)', 'dpro-events'))}</span>
                <textarea class="dpro-ticket-description" rows="2" placeholder="${escAttr(__('Highlight perks, seating, or access level.', 'dpro-events'))}">${escHtml(description)}</textarea>
            </label>
            <button type="button" class="dpro-button dpro-button--link dpro-remove-ticket" aria-label="${escAttr(__('Remove ticket', 'dpro-events'))}">×</button>`;
        container.appendChild(row);
        const onChange = options.onChange || null;
        row.querySelector('.dpro-remove-ticket').addEventListener('click', function(){
            row.remove();
            if(onChange) onChange();
        });
        ['.dpro-ticket-name','.dpro-ticket-price','.dpro-ticket-qty','.dpro-ticket-description'].forEach(sel => {
            const input = row.querySelector(sel);
            if(onChange && input){ input.addEventListener('input', onChange); }
        });
        if(onChange) onChange();
    }

    function openMediaSelector(){
        if(typeof wp !== 'undefined' && wp.media){
            const authorId = DPRO_DASHBOARD && DPRO_DASHBOARD.current_user_id ? parseInt(DPRO_DASHBOARD.current_user_id, 10) : 0;
            const frame = wp.media({
                title: __('Select featured image', 'dpro-events'),
                button: { text: __('Use this image', 'dpro-events') },
                multiple: false,
                library: {
                    type: 'image',
                    author: authorId || undefined
                }
            });
            frame.on('open', function(){
                const state = frame.state && frame.state();
                if(state && state.get('library') && authorId){
                    state.get('library').props.set('author', authorId);
                }
                if(authorId && frame.uploader && frame.uploader.uploader && typeof frame.uploader.uploader.param === 'function'){
                    frame.uploader.uploader.param('author', authorId);
                }
            });
            frame.on('select', function(){
                const attachment = frame.state().get('selection').first().toJSON();
                const preview = document.getElementById('dpro-featured-preview');
                const placeholder = root.querySelector('.dpro-media-placeholder');
                if(preview){
                    preview.src = attachment.url;
                    preview.style.display = 'block';
                }
                if(placeholder){ placeholder.style.display = 'none'; }
                const hidden = document.getElementById('dpro_featured_image_id');
                if(hidden){ hidden.value = attachment.id; }
            });
            frame.open();
            return;
        }
        alert(__('Media library not available.', 'dpro-events'));
    }

    function collectWizardTickets(){
        const container = root.querySelector('.dpro-create-wizard .dpro-ticket-list');
        const rows = container ? Array.from(container.querySelectorAll('.dpro-ticket-row')) : [];
        return rows.map(row => ({
            name: row.querySelector('.dpro-ticket-name')?.value || '',
            price: parseFloat(row.querySelector('.dpro-ticket-price')?.value || '0') || 0,
            qty: parseInt(row.querySelector('.dpro-ticket-qty')?.value || '0', 10) || 0
        })).filter(t => t.name);
    }

    function saveEvent(){
        const title = document.getElementById('dpro_ev_title')?.value.trim();
        const description = document.getElementById('dpro_ev_description')?.value.trim();
        const start = document.getElementById('dpro_ev_start')?.value;
        const end = document.getElementById('dpro_ev_end')?.value;
        const venue = document.getElementById('dpro_ev_venue')?.value.trim();
        const capacity = document.getElementById('dpro_ev_capacity')?.value;
        const featured = document.getElementById('dpro_featured_image_id')?.value || '';
        const eventId = document.getElementById('dpro_event_id')?.value || '';

        if(!title || !description || !start || !end){
            alert(__('Please fill in the title, description, and start/end times.', 'dpro-events'));
            return;
        }
        const capInt = parseInt(capacity || '0', 10);
        if(capInt < 0){
            alert(__('Capacity cannot be negative.', 'dpro-events'));
            return;
        }

        const tickets = collectWizardTickets();
        const seatmapData = seatDesigner.serialize();
        const payload = new URLSearchParams();
        payload.append('action','dpro_event_create_front');
        payload.append('nonce', nonce);
        payload.append('title', title);
        payload.append('description', description);
        payload.append('start', start);
        payload.append('end', end);
        payload.append('venue', venue);
        payload.append('capacity', capInt.toString());
        payload.append('featured', featured);
        payload.append('tickets', JSON.stringify(tickets));
        payload.append('seatmap_enabled', seatmapData ? '1' : '0');
        if(seatmapData){
            payload.append('seatmap', JSON.stringify(seatmapData));
        }
        if(eventId){ payload.append('event_id', eventId); }

        fetch(ajaxUrl, { method:'POST', credentials:'same-origin', body: payload })
            .then(parseJsonResponse)
            .then(({ status, ok, json }) => {
                if(ok && json && json.success){
                    clearAlert();
                    alert(json.data?.message || __('Event saved.', 'dpro-events'));
                    clearWizard();
                    refreshPanelsAfterSave();
                } else {
                    const message = getErrorMessage(json, __('Unable to save event.', 'dpro-events'));
                    if(isAuthError(status)){
                        showAlert(message);
                    }
                    alert(message || __('Unable to save event.', 'dpro-events'));
                }
            }).catch(err => {
                console.error('saveEvent failed', err);
                const message = __('Request failed. Please try again.', 'dpro-events');
                showAlert(message);
                alert(message);
            });
    }

    function clearWizard(){
        document.getElementById('dpro_event_id').value = '';
        document.getElementById('dpro_ev_title').value = '';
        document.getElementById('dpro_ev_description').value = '';
        document.getElementById('dpro_ev_start').value = '';
        document.getElementById('dpro_ev_end').value = '';
        document.getElementById('dpro_ev_venue').value = '';
        document.getElementById('dpro_ev_capacity').value = '';
        document.getElementById('dpro_featured_image_id').value = '';
        const preview = document.getElementById('dpro-featured-preview');
        if(preview){ preview.src=''; preview.style.display='none'; }
        const placeholder = root.querySelector('.dpro-media-placeholder');
        if(placeholder){ placeholder.style.display='block'; }
        const ticketList = root.querySelector('.dpro-create-wizard .dpro-ticket-list');
        if(ticketList){ ticketList.innerHTML=''; }
        seatDesigner.reset();
        gotoStep(1);
    }

    function refreshPanelsAfterSave(){
        refreshEvents().then(({ events, error }) => {
            const eventsPanel = document.getElementById('dpro-panel-events');
            if(eventsPanel){
                if(error){
                    renderEventsError(eventsPanel, error);
                    eventsPanel.dataset.loaded = '';
                } else {
                    renderEventsTable(eventsPanel, events);
                    eventsPanel.dataset.loaded = 'true';
                }
            }
            const ticketsPanel = document.getElementById('dpro-panel-tickets');
            if(ticketsPanel){
                if(error){
                    renderTicketsError(ticketsPanel, error);
                    ticketsPanel.dataset.loaded = '';
                } else {
                    renderTicketsPanel(ticketsPanel, events);
                    ticketsPanel.dataset.loaded = 'true';
                }
            }
            const analyticsPanel = document.getElementById('dpro-panel-analytics');
            if(analyticsPanel){
                if(error){
                    renderAnalyticsError(analyticsPanel, error);
                    analyticsPanel.dataset.loaded = '';
                } else {
                    populateAnalytics(analyticsPanel, events);
                    analyticsPanel.dataset.loaded = 'true';
                }
            }
            activateTab('events');
        });
    }

    function openEditEvent(id){
        if(!id) return;
        const params = new URLSearchParams({ action:'dpro_event_get_front', id:id, nonce:nonce });
        fetch(ajaxUrl, { method:'POST', credentials:'same-origin', body: params })
            .then(parseJsonResponse).then(({ status, ok, json }) => {
                if(ok && json && json.success && json.data && json.data.event){
                    const ev = json.data.event;
                    document.getElementById('dpro_event_id').value = ev.id || '';
                    document.getElementById('dpro_ev_title').value = ev.title || '';
                    document.getElementById('dpro_ev_description').value = ev.description || '';
                    document.getElementById('dpro_ev_start').value = ev.start_formatted || '';
                    document.getElementById('dpro_ev_end').value = ev.end_formatted || '';
                    document.getElementById('dpro_ev_venue').value = ev.venue || '';
                    document.getElementById('dpro_ev_capacity').value = ev.capacity || '';
                    document.getElementById('dpro_featured_image_id').value = ev.featured_id || '';
                    const preview = document.getElementById('dpro-featured-preview');
                    const placeholder = root.querySelector('.dpro-media-placeholder');
                    if(ev.featured_url && preview){
                        preview.src = ev.featured_url;
                        preview.style.display = 'block';
                        if(placeholder){ placeholder.style.display='none'; }
                    } else if(preview) {
                        preview.src='';
                        preview.style.display='none';
                        if(placeholder){ placeholder.style.display='block'; }
                    }
                    const list = root.querySelector('.dpro-create-wizard .dpro-ticket-list');
                    if(list){
                        list.innerHTML='';
                        if(Array.isArray(ev.tickets) && ev.tickets.length){
                            ev.tickets.forEach(ticket => addTicketRow(list, ticket));
                        }
                    }
                    seatDesigner.load(ev.seatmap || null, !!ev.seatmap_enabled);
                    activateTab('create');
                    gotoStep(1);
                } else {
                    const message = getErrorMessage(json, __('Unable to load the event for editing.', 'dpro-events'));
                    if(isAuthError(status)){
                        showAlert(message);
                    }
                    alert(message || __('Unable to load the event for editing.', 'dpro-events'));
                }
            }).catch(err => {
                console.error('openEditEvent', err);
                const message = __('Unable to load the event for editing.', 'dpro-events');
                showAlert(message);
                alert(message);
            });
    }

    function renderTicketsPanel(panel, events){
        const grid = panel.querySelector('#dpro-ticket-grid');
        if(!grid) return;
        grid.innerHTML = '';
        if(!events.length){
            const placeholder = document.createElement('div');
            placeholder.className = 'dpro-ticket-placeholder';
            placeholder.innerHTML = `<p>${escHtml(__('Create an event to start designing tickets.', 'dpro-events'))}</p>`;
            grid.appendChild(placeholder);
            return;
        }
        events.forEach(ev => {
            const card = document.createElement('div');
            card.className = 'dpro-ticket-card';
            card.innerHTML = `<div>
                <h4>${escHtml(ev.title || '')}</h4>
                <time>${escHtml(ev.start || '')}</time>
            </div>
            <div class="dpro-ticket-actions">
                <button class="button button-primary" data-event="${ev.id}" data-role="design">${escHtml(__('Edit Tickets', 'dpro-events'))}</button>
            </div>`;
            grid.appendChild(card);
        });
        grid.querySelectorAll('[data-role="design"]').forEach(btn => {
            btn.addEventListener('click', () => openTicketDesigner(btn.getAttribute('data-event')));
        });
    }

    function renderTicketsError(panel, message){
        const grid = panel ? panel.querySelector('#dpro-ticket-grid') : null;
        if(!grid) return;
        grid.innerHTML = '';
        const placeholder = document.createElement('div');
        placeholder.className = 'dpro-ticket-placeholder dpro-error';
        placeholder.innerHTML = `<p>${escHtml(message || __('Unable to load events.', 'dpro-events'))}</p>`;
        grid.appendChild(placeholder);
    }

    function renderScannerPanel(panel, events){
        const select = panel.querySelector('#dpro-scanner-event');
        const status = panel.querySelector('#dpro-scanner-status');
        const mount = panel.querySelector('#dpro-scanner-mount');
        if(!select || !status || !mount) return;

        select.innerHTML = '';
        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = __('Select an event', 'dpro-events');
        select.appendChild(defaultOption);
        events.forEach(ev => {
            const opt = document.createElement('option');
            opt.value = ev.id;
            opt.textContent = ev.title || __('Untitled event', 'dpro-events');
            select.appendChild(opt);
        });

        const ensureScanner = (eventId) => {
            if(!eventId){
                mount.innerHTML = `<p>${escHtml(__('Choose an event above to start scanning.', 'dpro-events'))}</p>`;
                status.textContent = '';
                scannerState.currentEvent = '';
                return;
            }
            if(typeof window.DPRO_QR === 'undefined'){
                status.textContent = __('Scanner module not available in this view.', 'dpro-events');
                mount.innerHTML = `<p>${escHtml(__('Open the full screen scanner or refresh the page.', 'dpro-events'))}</p>`;
                return;
            }
            mount.innerHTML = '';
            window.DPRO_QR.initForEvent(mount, eventId);
            status.textContent = '';
            scannerState.currentEvent = eventId;
            scannerState.initialized = true;
        };

        select.addEventListener('change', () => ensureScanner(select.value));

        if(scannerState.currentEvent){
            select.value = scannerState.currentEvent;
            ensureScanner(scannerState.currentEvent);
        } else if(events.length){
            ensureScanner('');
        } else {
            mount.innerHTML = `<p>${escHtml(__('Create an event to enable scanning.', 'dpro-events'))}</p>`;
        }
    }

    function renderScannerError(panel, message){
        const mount = panel ? panel.querySelector('#dpro-scanner-mount') : null;
        const status = panel ? panel.querySelector('#dpro-scanner-status') : null;
        if(status){ status.textContent = message || __('Unable to load events.', 'dpro-events'); }
        if(mount){ mount.innerHTML = `<p>${escHtml(message || __('Unable to load events.', 'dpro-events'))}</p>`; }
    }

    function initTicketModal(){
        const modal = document.getElementById('dpro-ticket-designer');
        if(!modal) return;
        modal.querySelector('.dpro-ticket-modal__close')?.addEventListener('click', closeTicketDesigner);
        modal.querySelector('#dpro-ticket-cancel')?.addEventListener('click', closeTicketDesigner);
        modal.querySelector('#dpro-ticket-add-row')?.addEventListener('click', function(){
            modal.dispatchEvent(new CustomEvent('dproTicketDesignerShowPanel', { bubbles: true, detail: { panel: 'tickets' } }));
            const container = modal.querySelector('.dpro-ticket-list');
            addTicketRow(container, {}, { onChange: updateTicketPreview });
        });
        modal.querySelector('#dpro-ticket-save')?.addEventListener('click', saveTicketDesigner);
        modal.querySelector('#dpro-ticket-save-template')?.addEventListener('click', quickSaveTemplatePreview);
    }

    function openTicketDesigner(eventId){
        if(!eventId) return;
        state.currentTicketsEvent = eventId;
        const modal = document.getElementById('dpro-ticket-designer');
        if(!modal) return;
        const body = modal.querySelector('.dpro-ticket-list');
        if(body){ body.innerHTML = ''; }
        const layoutField = modal.querySelector('#dpro-ticket-layout-json');
        const templateField = modal.querySelector('#dpro-ticket-template-json');
        const templateMediaField = modal.querySelector('#dpro-ticket-template-media');
        if(layoutField){ layoutField.value = ''; }
        if(templateField){ templateField.value = ''; }
        if(templateMediaField){ templateMediaField.value = ''; }
        updateTicketPreview();
        modal.hidden = false;
        modal.setAttribute('aria-hidden','false');
        document.getElementById('dpro-ticket-event-id').value = eventId;
        modal.dispatchEvent(new CustomEvent('dproTicketDesignerShowPanel', { bubbles: true, detail: { panel: 'placeholders' } }));
        const params = new URLSearchParams({ action:'dpro_event_get_front', id:eventId, nonce:nonce });
        fetch(ajaxUrl, { method:'POST', credentials:'same-origin', body: params })
            .then(parseJsonResponse).then(({ status, ok, json }) => {
                if(ok && json && json.success && json.data && json.data.event){
                    const tickets = Array.isArray(json.data.event.tickets) ? json.data.event.tickets : [];
                    if(layoutField){ layoutField.value = JSON.stringify(json.data.event.ticket_layout || []); }
                    if(templateField){ templateField.value = JSON.stringify(json.data.event.ticket_template || {}); }
                    if(templateMediaField){ templateMediaField.value = json.data.event.ticket_template_media || ''; }
                    modal.dispatchEvent(new CustomEvent('dproTicketTemplateHydrate', { bubbles: true }));
                    if(body){
                        if(tickets.length){
                            tickets.forEach(ticket => addTicketRow(body, ticket, { onChange: updateTicketPreview }));
                        } else {
                            addTicketRow(body, {}, { onChange: updateTicketPreview });
                        }
                    }
                    updateTicketPreview();
                } else {
                    const message = getErrorMessage(json, __('Unable to load tickets for this event.', 'dpro-events'));
                    if(!ok && message){
                        if(isAuthError(status)){
                            showAlert(message);
                        } else {
                            showAlert(message, 'info');
                        }
                    }
                    modal.dispatchEvent(new CustomEvent('dproTicketTemplateHydrate', { bubbles: true }));
                    addTicketRow(body, {}, { onChange: updateTicketPreview });
                    updateTicketPreview();
                }
            }).catch(err => {
                console.error('openTicketDesigner', err);
                if(body){ addTicketRow(body, {}, { onChange: updateTicketPreview }); }
                updateTicketPreview();
                showAlert(__('Unable to load tickets for this event.', 'dpro-events'));
                modal.dispatchEvent(new CustomEvent('dproTicketTemplateHydrate', { bubbles: true }));
            });
    }

    function closeTicketDesigner(){
        const modal = document.getElementById('dpro-ticket-designer');
        if(!modal) return;
        modal.hidden = true;
        modal.setAttribute('aria-hidden','true');
        state.currentTicketsEvent = null;
    }

    function updateTicketPreview(){
        const modal = document.getElementById('dpro-ticket-designer');
        if(!modal) return;
        const container = modal.querySelector('.dpro-ticket-list');
        const preview = modal.querySelector('#dpro-ticket-preview-canvas');
        if(!container || !preview) return;
        const rows = Array.from(container.querySelectorAll('.dpro-ticket-row'));
        preview.innerHTML = '';

        const eventTitleField = document.getElementById('dpro_ev_title');
        const eventStartField = document.getElementById('dpro_ev_start');
        const eventEndField = document.getElementById('dpro_ev_end');
        const eventVenueField = document.getElementById('dpro_ev_venue');
        const eventTitle = eventTitleField && eventTitleField.value ? eventTitleField.value.trim() : '';
        const eventDate = formatPreviewDate(eventStartField ? eventStartField.value : '', eventEndField ? eventEndField.value : '');
        const eventVenue = eventVenueField && eventVenueField.value ? eventVenueField.value.trim() : '';

        const layoutField = modal.querySelector('#dpro-ticket-layout-json');
        const templateField = modal.querySelector('#dpro-ticket-template-json');
        const layoutData = safeParseJSON(layoutField ? layoutField.value : '', []);
        const templateData = safeParseJSON(templateField ? templateField.value : '', {});

        const template = Object.assign({}, {
            width: DEFAULT_TICKET_TEMPLATE.width,
            height: DEFAULT_TICKET_TEMPLATE.height,
            url: DEFAULT_TICKET_TEMPLATE.url,
            type: DEFAULT_TICKET_TEMPLATE.type,
            name: DEFAULT_TICKET_TEMPLATE.name
        }, templateData || {});
        if(!template.url && DEFAULT_TICKET_TEMPLATE.url){
            template.url = DEFAULT_TICKET_TEMPLATE.url;
        }
        if(!template.width){ template.width = DEFAULT_TICKET_TEMPLATE.width; }
        if(!template.height){ template.height = DEFAULT_TICKET_TEMPLATE.height; }

        const layout = Array.isArray(layoutData) && layoutData.length ? layoutData : DEFAULT_TICKET_LAYOUT;

        const sample = buildSampleTicket(rows);
        const ticketValues = {
            eventTitle: eventTitle || __('Your event name', 'dpro-events'),
            eventDate: eventDate || '',
            eventVenue: eventVenue || '',
            attendee: sample.attendee,
            seat: sample.seat,
            ticket_type: sample.ticketType
        };

        const previewFrame = renderTemplatePreview(template, layout, ticketValues);
        preview.appendChild(previewFrame);

        if(!rows.length){
            const note = document.createElement('p');
            note.className = 'dpro-ticket-preview__empty';
            note.textContent = __('Add ticket types to customise pricing and labels. We\'ll still create a scannable pass if you skip this step.', 'dpro-events');
            preview.appendChild(note);
        }

        function safeParseJSON(raw, fallback){
            if(!raw){
                return fallback;
            }
            try {
                const parsed = JSON.parse(raw);
                return parsed;
            } catch(err){
                return fallback;
            }
        }

        function buildSampleTicket(ticketRows){
            const firstRow = ticketRows[0];
            const rawName = firstRow ? (firstRow.querySelector('.dpro-ticket-name')?.value || '') : '';
            const trimmed = rawName.trim();
            return {
                attendee: trimmed || __('Sample Attendee', 'dpro-events'),
                seat: __('Row A • Seat 12', 'dpro-events'),
                ticketType: trimmed || __('General Admission', 'dpro-events')
            };
        }

        function renderTemplatePreview(templateConfig, layoutConfig, values){
            const stageWidth = Math.max(480, parseInt(templateConfig.width, 10) || DEFAULT_TICKET_TEMPLATE.width);
            const stageHeight = Math.max(260, parseInt(templateConfig.height, 10) || DEFAULT_TICKET_TEMPLATE.height);
            const frame = document.createElement('div');
            frame.className = 'dpro-ticket-preview__frame';
            frame.style.setProperty('--ticket-width', stageWidth + 'px');
            frame.style.setProperty('--ticket-height', stageHeight + 'px');
            if(templateConfig.url){
                frame.style.setProperty('--ticket-background', 'url(' + templateConfig.url + ')');
            } else {
                frame.classList.add('is-blank');
            }

            const canvas = document.createElement('div');
            canvas.className = 'dpro-ticket-preview__canvas';
            frame.appendChild(canvas);

            const overlay = document.createElement('div');
            overlay.className = 'dpro-ticket-preview__overlay';
            canvas.appendChild(overlay);

            layoutConfig.forEach(item => {
                const field = (item.field || 'custom').toString().toLowerCase();
                const block = document.createElement('div');
                block.className = 'dpro-ticket-preview__field dpro-ticket-preview__field--' + field;
                const left = normalizeRatio(item.x, stageWidth) * 100;
                const top = normalizeRatio(item.y, stageHeight) * 100;
                const widthPercent = Math.max(6, parseFloat(item.width || 0)) / stageWidth * 100;
                const heightPercent = Math.max(6, parseFloat(item.height || 0)) / stageHeight * 100;
                block.style.left = left + '%';
                block.style.top = top + '%';
                block.style.width = widthPercent + '%';
                block.style.height = heightPercent + '%';

                if(field === 'qr'){
                    const caption = document.createElement('span');
                    caption.className = 'dpro-ticket-preview__field-caption';
                    caption.textContent = item.label || __('QR code', 'dpro-events');
                    const qr = document.createElement('div');
                    qr.className = 'dpro-ticket-preview__qr';
                    block.appendChild(qr);
                    block.appendChild(caption);
                } else {
                    if(item.label){
                        const label = document.createElement('span');
                        label.className = 'dpro-ticket-preview__field-label';
                        label.textContent = item.label;
                        block.appendChild(label);
                    }
                    const value = document.createElement('span');
                    value.className = 'dpro-ticket-preview__field-value';
                    value.textContent = resolveValue(field, values);
                    block.appendChild(value);
                }

                overlay.appendChild(block);
            });

            return frame;
        }

        function normalizeRatio(value, dimension){
            const numeric = Number(value);
            if(!Number.isFinite(numeric)){
                return 0;
            }
            if(numeric > 1){
                return Math.max(0, Math.min(1, numeric / Math.max(dimension, 1)));
            }
            if(numeric < 0){
                return 0;
            }
            return Math.min(numeric, 1);
        }

        function resolveValue(field, data){
            switch(field){
                case 'event_name':
                    return data.eventTitle || __('Your event name', 'dpro-events');
                case 'event_date':
                    return data.eventDate || '';
                case 'event_venue':
                    return data.eventVenue || '';
                case 'attendee_name':
                    return data.attendee || __('Sample Attendee', 'dpro-events');
                case 'seat_number':
                    return data.seat || __('Row A • Seat 12', 'dpro-events');
                case 'ticket_type':
                    return data.ticket_type || __('General Admission', 'dpro-events');
                default:
                    return data[field] || data.ticket_type || '';
            }
        }

        function formatPreviewDate(startRaw, endRaw){
            if(!startRaw){
                return '';
            }
            const start = new Date(startRaw);
            if(Number.isNaN(start.getTime())){
                return startRaw;
            }
            const locale = (window.navigator && window.navigator.language) ? window.navigator.language : 'en-US';
            const dateFormatter = (typeof Intl !== 'undefined' && Intl.DateTimeFormat)
                ? new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short' })
                : null;
            let text = dateFormatter ? dateFormatter.format(start) : start.toLocaleString();
            if(endRaw){
                const end = new Date(endRaw);
                if(!Number.isNaN(end.getTime())){
                    if(start.toDateString() === end.toDateString()){
                        const timeFormatter = (typeof Intl !== 'undefined' && Intl.DateTimeFormat)
                            ? new Intl.DateTimeFormat(locale, { timeStyle: 'short' })
                            : null;
                        text += ' – ' + (timeFormatter ? timeFormatter.format(end) : end.toLocaleTimeString());
                    } else {
                        text += ' → ' + (dateFormatter ? dateFormatter.format(end) : end.toLocaleString());
                    }
                }
            }
            return text;
        }
    }

    function quickSaveTemplatePreview(){
        const modal = document.getElementById('dpro-ticket-designer');
        if(!modal) return;
        modal.dispatchEvent(new CustomEvent('dproTicketTemplateBeforeSave', { bubbles: true }));
        updateTicketPreview();
        showAlert(__('Template preview updated.', 'dpro-events'), 'info');
    }

    function saveTicketDesigner(){
        const modal = document.getElementById('dpro-ticket-designer');
        if(!modal) return;
        const eventId = document.getElementById('dpro-ticket-event-id').value;
        if(!eventId) return;
        const tickets = Array.from(modal.querySelectorAll('.dpro-ticket-row')).map(row => ({
            id: row.dataset.ticketId || '',
            name: row.querySelector('.dpro-ticket-name')?.value || '',
            price: parseFloat(row.querySelector('.dpro-ticket-price')?.value || '0') || 0,
            qty: parseInt(row.querySelector('.dpro-ticket-qty')?.value || '0', 10) || 0,
            description: row.querySelector('.dpro-ticket-description')?.value || ''
        })).filter(t => t.name);
        modal.dispatchEvent(new CustomEvent('dproTicketTemplateBeforeSave', { bubbles: true }));
        const layoutField = modal.querySelector('#dpro-ticket-layout-json');
        const templateField = modal.querySelector('#dpro-ticket-template-json');
        const templateMediaField = modal.querySelector('#dpro-ticket-template-media');
        const payload = new URLSearchParams();
        payload.append('action','dpro_event_save_tickets');
        payload.append('nonce', nonce);
        payload.append('event_id', eventId);
        payload.append('tickets', JSON.stringify(tickets));
        if(layoutField){ payload.append('layout', layoutField.value || '[]'); }
        if(templateField){ payload.append('template', templateField.value || '{}'); }
        if(templateMediaField){ payload.append('template_media', templateMediaField.value || ''); }
        fetch(ajaxUrl, { method:'POST', credentials:'same-origin', body: payload })
            .then(parseJsonResponse).then(({ status, ok, json }) => {
                if(ok && json && json.success){
                    clearAlert();
                    alert(json.data?.message || __('Tickets updated.', 'dpro-events'));
                    closeTicketDesigner();
                    refreshEvents().then(({ events, error }) => {
                        const ticketsPanel = document.getElementById('dpro-panel-tickets');
                        if(ticketsPanel){
                            if(error){
                                renderTicketsError(ticketsPanel, error);
                            } else {
                                renderTicketsPanel(ticketsPanel, events);
                            }
                        }
                    });
                } else {
                    const message = getErrorMessage(json, __('Unable to save tickets.', 'dpro-events'));
                    if(isAuthError(status)){
                        showAlert(message);
                    }
                    alert(message || __('Unable to save tickets.', 'dpro-events'));
                }
            }).catch(err => {
                console.error('saveTicketDesigner', err);
                const message = __('Unable to save tickets.', 'dpro-events');
                showAlert(message);
                alert(message);
            });
    }

    function populateAnalytics(panel, events){
        const select = panel.querySelector('#dpro-analytics-event-select');
        const summary = panel.querySelector('#dpro-analytics-summary');
        if(!select) return;
        clearAnalyticsChart(panel);
        select.innerHTML = '';
        select.disabled = false;
        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = events.length ? __('Select an event', 'dpro-events') : __('Create an event first', 'dpro-events');
        select.appendChild(defaultOpt);
        if(summary){
            summary.innerHTML = `<p>${escHtml(__('Select an event to see ticket performance.', 'dpro-events'))}</p>`;
        }
        if(!events.length){
            select.disabled = true;
            return;
        }
        events.forEach(ev => {
            const opt = document.createElement('option');
            opt.value = ev.id;
            opt.textContent = ev.title;
            select.appendChild(opt);
        });
        select.onchange = function(){
            if(this.value){
                loadAnalyticsForEvent(this.value, panel);
            } else if(summary){
                summary.innerHTML = `<p>${escHtml(__('Select an event to see ticket performance.', 'dpro-events'))}</p>`;
                clearAnalyticsChart(panel);
            }
        };
    }

    function loadAnalyticsForEvent(id, panel){
        const params = new URLSearchParams({ action:'dpro_event_analytics', id:id, nonce:nonce });
        fetch(ajaxUrl, { method:'POST', credentials:'same-origin', body: params })
            .then(parseJsonResponse).then(({ status, ok, json }) => {
                if(!ok || !json || !json.success){
                    const message = getErrorMessage(json, __('Unable to load analytics.', 'dpro-events'));
                    if(isAuthError(status)){
                        showAlert(message);
                    } else if(message){
                        showAlert(message, 'info');
                    }
                    renderAnalyticsError(panel, message);
                    return;
                }
                const data = json.data || {};
                const labels = Array.isArray(data.labels) ? data.labels : ['Sold','Remaining'];
                const values = Array.isArray(data.values) ? data.values : [0,0];
                const summary = panel.querySelector('#dpro-analytics-summary');
                if(summary){
                    summary.innerHTML = `<p>${escHtml(sprintf(__('Sold: %s', 'dpro-events'), values[0] || 0))}</p><p>${escHtml(sprintf(__('Available: %s', 'dpro-events'), values[1] || 0))}</p>`;
                }
                const canvas = panel.querySelector('#dpro-analytics-sales');
                if(typeof Chart === 'undefined' || !canvas){
                    const libMessage = __('Analytics library failed to load.', 'dpro-events');
                    renderAnalyticsError(panel, libMessage);
                    showAlert(libMessage);
                    return;
                }
                clearAlert();
                if(window._dpro_chart){
                    try { window._dpro_chart.destroy(); } catch(e) {}
                }
                const ctx = canvas.getContext('2d');
                window._dpro_chart = new Chart(ctx, {
                    type:'doughnut',
                    data:{ labels:labels, datasets:[{ data:values, backgroundColor:['#0ea5a4','#cbd5f5'] }] },
                    options:{ plugins:{ legend:{ position:'bottom' } } }
                });
            }).catch(err => {
                console.error('loadAnalyticsForEvent', err);
                const message = __('Unable to load analytics.', 'dpro-events');
                showAlert(message);
                renderAnalyticsError(panel, message);
            });
    }

    function renderAnalyticsError(panel, message){
        const select = panel ? panel.querySelector('#dpro-analytics-event-select') : null;
        const summary = panel ? panel.querySelector('#dpro-analytics-summary') : null;
        if(select){
            select.innerHTML = '';
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = __('Unavailable', 'dpro-events');
            select.appendChild(opt);
            select.disabled = true;
        }
        if(summary){
            summary.innerHTML = `<p>${escHtml(message || __('Unable to load analytics.', 'dpro-events'))}</p>`;
        }
        clearAnalyticsChart(panel);
    }

    function clearAnalyticsChart(panel){
        const canvas = panel ? panel.querySelector('#dpro-analytics-sales') : document.getElementById('dpro-analytics-sales');
        if(window._dpro_chart){
            try { window._dpro_chart.destroy(); } catch(e) {}
            window._dpro_chart = null;
        }
        if(canvas && canvas.getContext){
            const ctx = canvas.getContext('2d');
            if(ctx){
                ctx.clearRect(0, 0, canvas.width || 0, canvas.height || 0);
            }
        }
    }

    function initSettings(){
        const form = document.getElementById('dpro-settings-form');
        if(!form) return;
        form.addEventListener('submit', function(e){
            e.preventDefault();
            saveSettings();
        });
        const testBtn = document.getElementById('dpro-test-payments');
        if(testBtn){
            testBtn.addEventListener('click', function(){
                runTestPayments();
            });
        }
        hydrateSettingsForm();
    }

    function hydrateSettingsForm(){
        const form = document.getElementById('dpro-settings-form');
        if(!form) return;
        const data = Object.assign({
            stripe_key:'',stripe_secret:'',paypal_client_id:'',paypal_secret:'',sandbox:'yes'
        }, paymentsData);
        form.querySelector('#dpro_stripe_key').value = data.stripe_key || '';
        form.querySelector('#dpro_stripe_secret').value = data.stripe_secret || '';
        form.querySelector('#dpro_paypal_client_id').value = data.paypal_client_id || '';
        form.querySelector('#dpro_paypal_secret').value = data.paypal_secret || '';
        const toggle = form.querySelector('#dpro_payments_sandbox');
        if(toggle){ toggle.checked = data.sandbox !== 'no'; }
    }

    function saveSettings(){
        const form = document.getElementById('dpro-settings-form');
        if(!form) return;
        const feedback = form.querySelector('.dpro-settings-feedback');
        const payload = new URLSearchParams({
            action: 'dpro_save_user_payments',
            _wpnonce: settingsNonce || form.dataset.nonce || ''
        });
        payload.append('stripe_key', form.querySelector('#dpro_stripe_key').value.trim());
        payload.append('stripe_secret', form.querySelector('#dpro_stripe_secret').value.trim());
        payload.append('paypal_client_id', form.querySelector('#dpro_paypal_client_id').value.trim());
        payload.append('paypal_secret', form.querySelector('#dpro_paypal_secret').value.trim());
        payload.append('sandbox', form.querySelector('#dpro_payments_sandbox').checked ? 'yes' : 'no');
        fetch(ajaxUrl, { method:'POST', credentials:'same-origin', body: payload })
            .then(parseJsonResponse).then(({ status, ok, json }) => {
                if(ok && json && json.success){
                    if(feedback){
                        feedback.textContent = (json.data && typeof json.data === 'string') ? json.data : __('Settings saved.', 'dpro-events');
                        feedback.classList.remove('error');
                    }
                    clearAlert();
                } else {
                    const message = getErrorMessage(json, __('Unable to save settings.', 'dpro-events'));
                    if(feedback){ feedback.textContent = message; feedback.classList.add('error'); }
                    if(isAuthError(status)){
                        showAlert(message);
                    } else {
                        showAlert(message, 'info');
                    }
                }
            }).catch(err => {
                console.error('saveSettings', err);
                const message = __('Unable to save settings.', 'dpro-events');
                if(feedback){ feedback.textContent = message; feedback.classList.add('error'); }
                showAlert(message);
            });
    }

    function runTestPayments(){
        const feedback = document.querySelector('.dpro-settings-feedback');
        const payload = new URLSearchParams({ action:'dpro_test_payflow', nonce:nonce });
        fetch(ajaxUrl, { method:'POST', credentials:'same-origin', body: payload })
            .then(parseJsonResponse).then(({ status, ok, json }) => {
                if(ok && json && json.success){
                    if(feedback){
                        feedback.textContent = (json.data && typeof json.data === 'string') ? json.data : __('Test executed.', 'dpro-events');
                        feedback.classList.remove('error');
                    }
                    clearAlert();
                } else {
                    const message = getErrorMessage(json, __('Unable to run test transaction.', 'dpro-events'));
                    if(feedback){ feedback.textContent = message; feedback.classList.add('error'); }
                    if(isAuthError(status)){
                        showAlert(message);
                    } else {
                        showAlert(message, 'info');
                    }
                }
            }).catch(err => {
                console.error('runTestPayments', err);
                const message = __('Unable to run test transaction.', 'dpro-events');
                if(feedback){ feedback.textContent = message; feedback.classList.add('error'); }
                showAlert(message);
            });
    }

    function parseJsonResponse(response){
        return response.text().then(text => {
            let json = null;
            if(text){
                try {
                    json = JSON.parse(text);
                } catch(e){
                    json = { raw: text };
                }
            }
            return { status: response.status, ok: response.ok, json: json };
        });
    }
    function createSeatDesigner(){
        const state = {
            initialized: false,
            enabled: false,
            stageWidth: 900,
            stageHeight: 600,
            background: { type: 'none', url: '', id: 0, name: '' },
            seats: [],
            selected: null,
            root: null,
            savedSnapshot: null,
            modalOpen: false,
            dirty: false,
            saveTimer: null,
            lastSerialized: ''
        };
        const elements = {};
        let dragSeat = null;
        let transformSeat = null;
        const MIN_SEAT_RATIO = 0.025;
        const MAX_SEAT_RATIO = 0.3;
        const DEFAULT_SEAT_WIDTH_RATIO = 0.07;
        const DEFAULT_SEAT_HEIGHT_RATIO = 0.06;
        const PASSIVE_SAVE_DELAY = 450;
        const DRAG_SAVE_DELAY = 750;

        function cloneMap(map){
            if(!map || typeof map !== 'object'){
                return null;
            }
            try {
                return JSON.parse(JSON.stringify(map));
            } catch(err){
                return null;
            }
        }

        function parseSeatmapValue(raw){
            if(!raw){
                return null;
            }
            try {
                const parsed = typeof raw === 'string' ? JSON.parse(raw) : raw;
                if(parsed && typeof parsed === 'object'){
                    return parsed;
                }
            } catch(err){
                return null;
            }
            return null;
        }

        function updateSaveState(mode){
            if(!elements.saveState){
                return;
            }
            elements.saveState.classList.remove('is-saving', 'is-error');
            if(mode === 'saving'){
                elements.saveState.textContent = __('Saving…', 'dpro-events');
                elements.saveState.classList.add('is-saving');
            } else if(mode === 'saved'){
                elements.saveState.textContent = __('All changes saved', 'dpro-events');
            } else if(typeof mode === 'string'){
                elements.saveState.textContent = mode;
            } else {
                elements.saveState.textContent = '';
            }
        }

        function persistNow(){
            if(!elements.field){
                return;
            }
            if(!state.enabled || !state.seats.length){
                elements.field.value = '';
                state.lastSerialized = '';
                state.savedSnapshot = null;
                return;
            }
            const payload = serialize();
            if(payload){
                const json = JSON.stringify(payload);
                elements.field.value = json;
                state.lastSerialized = json;
                state.savedSnapshot = cloneMap(payload);
            }
        }

        function schedulePassiveSave(delay){
            if(state.saveTimer){
                clearTimeout(state.saveTimer);
            }
            state.saveTimer = setTimeout(() => {
                persistNow();
                state.dirty = false;
                updateSaveState('saved');
            }, delay || PASSIVE_SAVE_DELAY);
        }

        function markDirty(reason){
            if(!state.enabled){
                persistNow();
                return;
            }
            updateSaveState('saving');
            state.dirty = true;
            schedulePassiveSave(reason === 'drag' ? DRAG_SAVE_DELAY : PASSIVE_SAVE_DELAY);
        }

        function init(rootEl){
            state.root = rootEl;
            if(!rootEl || state.initialized){
                return;
            }
            state.initialized = true;
            elements.enable = rootEl.querySelector('#dpro-seatmap-enable');
            elements.helper = rootEl.querySelector('#dpro-seatmap-helper');
            elements.openButton = rootEl.querySelector('#dpro-seatmap-open');
            elements.field = rootEl.querySelector('#dpro-seatmap-json');
            elements.modal = document.getElementById('dpro-seatmap-modal');
            if(elements.modal){
                elements.body = elements.modal.querySelector('#dpro-seatmap-body');
                elements.stage = elements.modal.querySelector('#dpro-seatmap-stage');
                elements.width = elements.modal.querySelector('#dpro-seatmap-width');
                elements.height = elements.modal.querySelector('#dpro-seatmap-height');
                elements.upload = elements.modal.querySelector('#dpro-seatmap-upload');
                elements.clearBg = elements.modal.querySelector('#dpro-seatmap-clear-bg');
                elements.addSeat = elements.modal.querySelector('#dpro-seatmap-add-seat');
                elements.generate = elements.modal.querySelector('#dpro-seatmap-generate');
                elements.rows = elements.modal.querySelector('#dpro-seatmap-grid-rows');
                elements.cols = elements.modal.querySelector('#dpro-seatmap-grid-cols');
                elements.hSpacing = elements.modal.querySelector('#dpro-seatmap-grid-hspacing');
                elements.vSpacing = elements.modal.querySelector('#dpro-seatmap-grid-vspacing');
                elements.inspector = elements.modal.querySelector('#dpro-seatmap-inspector');
                elements.inspectorEmpty = elements.modal.querySelector('#dpro-seatmap-inspector-empty');
                elements.inspectorFields = elements.modal.querySelector('#dpro-seatmap-inspector-fields');
                elements.seatLabel = elements.modal.querySelector('#dpro-seatmap-seat-label');
                elements.seatStatus = elements.modal.querySelector('#dpro-seatmap-seat-status');
                elements.seatWidth = elements.modal.querySelector('#dpro-seatmap-seat-width');
                elements.seatHeight = elements.modal.querySelector('#dpro-seatmap-seat-height');
                elements.seatRotation = elements.modal.querySelector('#dpro-seatmap-seat-rotation');
                elements.rotationButtons = elements.modal.querySelectorAll('.dpro-seatmap-rotate-actions [data-rotate]');
                elements.removeSeat = elements.modal.querySelector('#dpro-seatmap-seat-remove');
                elements.stageHint = elements.modal.querySelector('#dpro-seatmap-stage-hint');
                elements.closeModal = elements.modal.querySelector('#dpro-seatmap-close');
                elements.cancel = elements.modal.querySelector('#dpro-seatmap-cancel');
                elements.save = elements.modal.querySelector('#dpro-seatmap-save');
                elements.saveState = elements.modal.querySelector('#dpro-seatmap-save-state');
            }

            if(elements.stage){
                elements.stage.innerHTML = '';
                elements.stageBg = document.createElement('div');
                elements.stageBg.className = 'dpro-seatmap-stage-bg';
                elements.stageOverlay = document.createElement('div');
                elements.stageOverlay.className = 'dpro-seatmap-stage-overlay';
                elements.stage.appendChild(elements.stageBg);
                elements.stage.appendChild(elements.stageOverlay);
            }

            if(elements.enable){
                state.enabled = !!elements.enable.checked;
                elements.enable.addEventListener('change', () => {
                    state.enabled = !!elements.enable.checked;
                    if(!state.enabled){
                        state.seats = [];
                        state.background = { type: 'none', url: '', id: 0, name: '' };
                        persistNow();
                    }
                    updateVisibility();
                    renderStage();
                });
            }

            if(!elements.enable){
                state.enabled = state.enabled || !!parseSeatmapValue(elements.field ? elements.field.value : null);
            }

            if(elements.openButton){
                elements.openButton.addEventListener('click', function(ev){
                    ev.preventDefault();
                    openModal();
                });
            }

            if(elements.closeModal){
                elements.closeModal.addEventListener('click', function(ev){
                    ev.preventDefault();
                    closeModal();
                });
            }

            if(elements.cancel){
                elements.cancel.addEventListener('click', function(ev){
                    ev.preventDefault();
                    revertAndClose();
                });
            }

            if(elements.save){
                elements.save.addEventListener('click', function(ev){
                    ev.preventDefault();
                    persistNow();
                    closeModal();
                });
            }

            if(elements.modal){
                elements.modal.addEventListener('click', function(ev){
                    if(ev.target === elements.modal){
                        closeModal();
                    }
                });
            }

            const initialMap = parseSeatmapValue(elements.field ? elements.field.value : null);
            if(initialMap){
                state.savedSnapshot = cloneMap(initialMap);
                load(initialMap, state.enabled || true);
                updateSaveState('saved');
            } else {
                persistNow();
            }

            if(elements.width){
                elements.width.addEventListener('input', () => {
                    state.stageWidth = clampInt(elements.width.value, 200, 2000, 900);
                    renderStage();
                    markDirty();
                });
            }
            if(elements.height){
                elements.height.addEventListener('input', () => {
                    state.stageHeight = clampInt(elements.height.value, 200, 2000, 600);
                    renderStage();
                    markDirty();
                });
            }

            if(elements.addSeat){
                elements.addSeat.addEventListener('click', function(){ addSeat(); });
            }
            if(elements.generate){
                elements.generate.addEventListener('click', function(){ generateGrid(); });
            }
            if(elements.removeSeat){
                elements.removeSeat.addEventListener('click', function(){ removeSeat(); });
            }
            if(elements.seatLabel){
                elements.seatLabel.addEventListener('input', function(){
                    if(!state.selected) return;
                    const seat = state.seats.find(s => s.id === state.selected);
                    if(!seat) return;
                    seat.label = elements.seatLabel.value.trim() || seat.id;
                    renderSeats();
                    markDirty();
                });
            }
            if(elements.seatStatus){
                elements.seatStatus.addEventListener('change', function(){
                    if(!state.selected) return;
                    const seat = state.seats.find(s => s.id === state.selected);
                    if(!seat) return;
                    seat.status = elements.seatStatus.value || 'available';
                    renderSeats();
                    markDirty();
                });
            }

            if(elements.seatWidth){
                elements.seatWidth.addEventListener('input', function(){
                    if(!state.selected) return;
                    const seat = state.seats.find(s => s.id === state.selected);
                    if(!seat) return;
                    const stageWidth = elements.stage ? (elements.stage.clientWidth || state.stageWidth) : state.stageWidth;
                    seat.width = clampSeatPixels(elements.seatWidth.value, stageWidth, seat.width || DEFAULT_SEAT_WIDTH_RATIO);
                    renderSeats();
                    markDirty();
                });
            }

            if(elements.seatHeight){
                elements.seatHeight.addEventListener('input', function(){
                    if(!state.selected) return;
                    const seat = state.seats.find(s => s.id === state.selected);
                    if(!seat) return;
                    const stageHeight = elements.stage ? (elements.stage.clientHeight || state.stageHeight) : state.stageHeight;
                    seat.height = clampSeatPixels(elements.seatHeight.value, stageHeight, seat.height || DEFAULT_SEAT_HEIGHT_RATIO);
                    renderSeats();
                    markDirty();
                });
            }

            if(elements.seatRotation){
                elements.seatRotation.addEventListener('input', function(){
                    if(!state.selected) return;
                    const seat = state.seats.find(s => s.id === state.selected);
                    if(!seat) return;
                    seat.rotation = clampRotation(elements.seatRotation.value);
                    renderSeats();
                    updateInspector();
                    markDirty();
                });
            }

            if(elements.rotationButtons && elements.rotationButtons.length){
                elements.rotationButtons.forEach(btn => {
                    btn.addEventListener('click', function(ev){
                        ev.preventDefault();
                        if(!state.selected) return;
                        const seat = state.seats.find(s => s.id === state.selected);
                        if(!seat) return;
                        const action = btn.dataset.rotate;
                        if(action === 'reset'){
                            seat.rotation = 0;
                        } else {
                            const delta = parseFloat(action);
                            if(isFinite(delta)){
                                seat.rotation = clampRotation((seat.rotation || 0) + delta);
                            }
                        }
                        renderSeats();
                        updateInspector();
                        markDirty();
                    });
                });
            }

            if(elements.upload){
                elements.upload.addEventListener('click', function(e){
                    e.preventDefault();
                    openSeatmapMedia();
                });
            }
            if(elements.clearBg){
                elements.clearBg.addEventListener('click', function(){
                    state.background = { type: 'none', url: '', id: 0, name: '' };
                    renderStage();
                    markDirty();
                });
            }

            window.addEventListener('resize', renderSeats);
            updateVisibility();
            renderStage();
        }

        function openModal(){
            if(!elements.modal || !elements.body){
                return;
            }
            state.savedSnapshot = cloneMap(parseSeatmapValue(elements.field ? elements.field.value : null));
            elements.modal.hidden = false;
            elements.modal.setAttribute('aria-hidden', 'false');
            elements.body.hidden = false;
            document.body.classList.add('dpro-modal-open');
            state.modalOpen = true;
            renderStage();
            updateSaveState(state.dirty ? 'saving' : 'saved');
            document.addEventListener('keydown', onModalKeydown);
        }

        function closeModal(){
            if(!elements.modal){
                return;
            }
            elements.modal.hidden = true;
            elements.modal.setAttribute('aria-hidden', 'true');
            if(elements.body){
                elements.body.hidden = true;
            }
            document.body.classList.remove('dpro-modal-open');
            state.modalOpen = false;
            document.removeEventListener('keydown', onModalKeydown);
            updateVisibility();
        }

        function revertAndClose(){
            if(state.savedSnapshot){
                load(state.savedSnapshot, true);
                persistNow();
                updateSaveState('saved');
            } else {
                reset();
            }
            closeModal();
        }

        function onModalKeydown(ev){
            if(ev.key === 'Escape'){
                ev.preventDefault();
                closeModal();
            }
        }

        function updateVisibility(){
            const bodyVisible = state.enabled && state.modalOpen;
            if(elements.body){
                elements.body.hidden = !bodyVisible;
                if(bodyVisible){
                    elements.body.removeAttribute('aria-hidden');
                } else {
                    elements.body.setAttribute('aria-hidden', 'true');
                }
            }
            if(elements.openButton){
                elements.openButton.hidden = !state.enabled;
            }
            if(elements.helper){
                elements.helper.hidden = !state.enabled;
            }
            if(state.enabled){
                if(elements.width){ elements.width.value = state.stageWidth; }
                if(elements.height){ elements.height.value = state.stageHeight; }
            } else {
                releaseTransform();
                state.selected = null;
            }
            renderStage();
            updateInspector();
        }

        function clampInt(value, min, max, fallback){
            const num = parseInt(value, 10);
            if(isNaN(num)) return fallback;
            return Math.max(min, Math.min(max, num));
        }

        function clampSeatRatio(value, fallback){
            const num = parseFloat(value);
            if(!isFinite(num)){
                return typeof fallback === 'number' ? fallback : DEFAULT_SEAT_WIDTH_RATIO;
            }
            const clamped = Math.max(MIN_SEAT_RATIO, Math.min(MAX_SEAT_RATIO, num));
            return parseFloat(clamped.toFixed(4));
        }

        function clampSeatPixels(px, axis, fallback){
            const num = parseFloat(px);
            if(!isFinite(num) || !axis){
                return clampSeatRatio(fallback, fallback);
            }
            return clampSeatRatio(num / axis, fallback);
        }

        function normalizeSeatDimension(value, axis, fallback){
            if(value === undefined || value === null || value === ''){
                return fallback;
            }
            const num = parseFloat(value);
            if(!isFinite(num)){
                return fallback;
            }
            if(num > 1 && axis){
                return clampSeatRatio(num / axis, fallback);
            }
            return clampSeatRatio(num, fallback);
        }

        function ratioToPixels(ratio, axis){
            return Math.max(24, Math.round(clampSeatRatio(ratio, ratio) * (axis || 1)));
        }

        function clampRotation(value){
            const num = parseFloat(value);
            if(!isFinite(num)){
                return 0;
            }
            if(num > 180) return 180;
            if(num < -180) return -180;
            return Math.round(num);
        }

        function renderStage(){
            if(!elements.stage) return;
            elements.stage.style.width = state.stageWidth + 'px';
            elements.stage.style.height = state.stageHeight + 'px';
            elements.stage.style.maxWidth = '100%';
            renderBackground();
            renderSeats();
        }

        function renderBackground(){
            if(!elements.stage) return;
            elements.stage.style.backgroundImage = '';
            if(elements.stageBg){ elements.stageBg.innerHTML = ''; }
            if(state.background.type === 'image' && state.background.url){
                elements.stage.style.backgroundImage = `url(${state.background.url})`;
                elements.stage.style.backgroundRepeat = 'no-repeat';
                elements.stage.style.backgroundPosition = 'center';
                elements.stage.style.backgroundSize = 'contain';
            } else if(state.background.type === 'pdf' && state.background.url && elements.stageBg){
                const iframe = document.createElement('iframe');
                iframe.src = state.background.url + '#toolbar=0&navpanes=0&scrollbar=0';
                iframe.title = state.background.name || __('Seat map background', 'dpro-events');
                elements.stageBg.appendChild(iframe);
            }
        }

        function renderSeats(){
            if(!elements.stageOverlay) return;
            elements.stageOverlay.innerHTML = '';
            if(!state.enabled){
                return;
            }
            const width = elements.stage.clientWidth || state.stageWidth;
            const height = elements.stage.clientHeight || state.stageHeight;
            state.seats.forEach(seat => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dpro-seatmap-seat';
                btn.dataset.seatId = seat.id;
                btn.dataset.status = seat.status || 'available';
                btn.dataset.label = seat.label || seat.id;
                btn.textContent = seat.label || seat.id;
                const left = clamp(seat.x, 0, 1) * 100;
                const top = clamp(seat.y, 0, 1) * 100;
                const widthRatio = clampSeatRatio(typeof seat.width === 'number' ? seat.width : parseFloat(seat.width), DEFAULT_SEAT_WIDTH_RATIO);
                const heightRatio = clampSeatRatio(typeof seat.height === 'number' ? seat.height : parseFloat(seat.height), DEFAULT_SEAT_HEIGHT_RATIO);
                const rotation = clampRotation(seat.rotation || 0);
                seat.width = widthRatio;
                seat.height = heightRatio;
                seat.rotation = rotation;
                const seatWidthPx = ratioToPixels(widthRatio, width);
                const seatHeightPx = ratioToPixels(heightRatio, height);
                btn.style.left = left + '%';
                btn.style.top = top + '%';
                btn.style.setProperty('--dpro-seat-width', seatWidthPx + 'px');
                btn.style.setProperty('--dpro-seat-height', seatHeightPx + 'px');
                btn.style.setProperty('--dpro-seat-rotation', rotation + 'deg');
                if(state.selected === seat.id){
                    btn.classList.add('is-selected');
                }
                btn.addEventListener('click', function(ev){ ev.preventDefault(); selectSeat(seat.id); });
                btn.addEventListener('mousedown', startDrag);
                btn.addEventListener('touchstart', startDrag, { passive: false });
                elements.stageOverlay.appendChild(btn);

                if(state.selected === seat.id){
                    const handles = document.createElement('div');
                    handles.className = 'dpro-seatmap-seat-handles';
                    handles.style.left = btn.style.left;
                    handles.style.top = btn.style.top;
                    handles.style.width = seatWidthPx + 'px';
                    handles.style.height = seatHeightPx + 'px';
                    handles.style.transform = `translate(-50%, -50%) rotate(${rotation}deg)`;
                    ['n','e','s','w'].forEach(dir => {
                        const handle = document.createElement('button');
                        handle.type = 'button';
                        handle.className = 'dpro-seatmap-seat-handle';
                        handle.dataset.handle = dir;
                        handle.addEventListener('mousedown', startHandle);
                        handle.addEventListener('touchstart', startHandle, { passive: false });
                        handles.appendChild(handle);
                    });
                    const rotateHandle = document.createElement('button');
                    rotateHandle.type = 'button';
                    rotateHandle.className = 'dpro-seatmap-seat-handle';
                    rotateHandle.dataset.handle = 'rotate';
                    rotateHandle.addEventListener('mousedown', startHandle);
                    rotateHandle.addEventListener('touchstart', startHandle, { passive: false });
                    handles.appendChild(rotateHandle);
                    elements.stageOverlay.appendChild(handles);
                }
            });
            if(elements.stageHint){
                elements.stageHint.style.display = state.seats.length ? 'none' : '';
            }
        }

        function startDrag(ev){
            ev.preventDefault();
            releaseTransform();
            const seatId = ev.currentTarget.dataset.seatId;
            if(!seatId) return;
            dragSeat = seatId;
            selectSeat(seatId);
            document.addEventListener('mousemove', onDragMove);
            document.addEventListener('mouseup', stopDrag);
            document.addEventListener('touchmove', onDragMove, { passive: false });
            document.addEventListener('touchend', stopDrag);
        }

        function onDragMove(ev){
            if(!dragSeat || !elements.stage) return;
            const seat = state.seats.find(s => s.id === dragSeat);
            if(!seat) return;
            const point = extractPoint(ev);
            const rect = elements.stage.getBoundingClientRect();
            const x = clamp((point.x - rect.left) / rect.width, 0.02, 0.98);
            const y = clamp((point.y - rect.top) / rect.height, 0.02, 0.98);
            seat.x = x;
            seat.y = y;
            renderSeats();
        }

        function stopDrag(){
            if(dragSeat){
                markDirty('drag');
            }
            dragSeat = null;
            document.removeEventListener('mousemove', onDragMove);
            document.removeEventListener('mouseup', stopDrag);
            document.removeEventListener('touchmove', onDragMove);
            document.removeEventListener('touchend', stopDrag);
        }

        function extractPoint(ev){
            if(ev.touches && ev.touches.length){
                return { x: ev.touches[0].clientX, y: ev.touches[0].clientY };
            }
            return { x: ev.clientX, y: ev.clientY };
        }

        function startHandle(ev){
            ev.preventDefault();
            ev.stopPropagation();
            if(!state.selected || !elements.stage) return;
            const seat = state.seats.find(s => s.id === state.selected);
            if(!seat) return;
            const mode = ev.currentTarget.dataset.handle || 'rotate';
            const rect = elements.stage.getBoundingClientRect();
            const stageWidth = rect.width || state.stageWidth;
            const stageHeight = rect.height || state.stageHeight;
            const point = extractPoint(ev);
            const centerX = rect.left + clamp(seat.x, 0, 1) * stageWidth;
            const centerY = rect.top + clamp(seat.y, 0, 1) * stageHeight;
            transformSeat = {
                id: seat.id,
                mode: mode,
                startWidth: seat.width || DEFAULT_SEAT_WIDTH_RATIO,
                startHeight: seat.height || DEFAULT_SEAT_HEIGHT_RATIO,
                startRotation: seat.rotation || 0,
                stageRect: rect,
                stageWidth: stageWidth,
                stageHeight: stageHeight,
                centerX: centerX,
                centerY: centerY,
                startPoint: point
            };
            document.addEventListener('mousemove', onHandleMove);
            document.addEventListener('mouseup', stopHandle);
            document.addEventListener('touchmove', onHandleMove, { passive: false });
            document.addEventListener('touchend', stopHandle);
        }

        function onHandleMove(ev){
            if(!transformSeat) return;
            ev.preventDefault();
            const seat = state.seats.find(s => s.id === transformSeat.id);
            if(!seat || !elements.stage) return;
            const point = extractPoint(ev);
            if(transformSeat.mode === 'rotate'){
                const angle = Math.atan2(point.y - transformSeat.centerY, point.x - transformSeat.centerX) * 180 / Math.PI + 90;
                seat.rotation = clampRotation(angle);
            } else if(transformSeat.mode === 'e' || transformSeat.mode === 'w'){
                const delta = (point.x - transformSeat.startPoint.x) / transformSeat.stageWidth;
                const ratio = transformSeat.mode === 'e' ? transformSeat.startWidth + delta : transformSeat.startWidth - delta;
                seat.width = clampSeatRatio(ratio, transformSeat.startWidth);
            } else if(transformSeat.mode === 'n' || transformSeat.mode === 's'){
                const delta = (point.y - transformSeat.startPoint.y) / transformSeat.stageHeight;
                const ratio = transformSeat.mode === 's' ? transformSeat.startHeight + delta : transformSeat.startHeight - delta;
                seat.height = clampSeatRatio(ratio, transformSeat.startHeight);
            }
            renderSeats();
            updateInspector();
        }

        function stopHandle(){
            releaseTransform();
        }

        function releaseTransform(){
            if(!transformSeat) return;
            markDirty('drag');
            transformSeat = null;
            document.removeEventListener('mousemove', onHandleMove);
            document.removeEventListener('mouseup', stopHandle);
            document.removeEventListener('touchmove', onHandleMove);
            document.removeEventListener('touchend', stopHandle);
        }

        function addSeat(baseLabel){
            const label = baseLabel || createSeatId('Seat');
            const seat = {
                id: createSeatId(label),
                label: label,
                status: 'available',
                x: 0.5,
                y: 0.5,
                width: DEFAULT_SEAT_WIDTH_RATIO,
                height: DEFAULT_SEAT_HEIGHT_RATIO,
                rotation: 0
            };
            state.seats.push(seat);
            state.selected = seat.id;
            renderSeats();
            updateInspector();
            markDirty();
        }

        function removeSeat(){
            if(!state.selected) return;
            releaseTransform();
            state.seats = state.seats.filter(s => s.id !== state.selected);
            state.selected = null;
            renderSeats();
            updateInspector();
            markDirty();
        }

        function generateGrid(){
            const rows = clampInt(elements.rows ? elements.rows.value : 0, 1, 50, 5);
            const cols = clampInt(elements.cols ? elements.cols.value : 0, 1, 50, 8);
            const hSpacing = clampInt(elements.hSpacing ? elements.hSpacing.value : 0, 10, 400, 80);
            const vSpacing = clampInt(elements.vSpacing ? elements.vSpacing.value : 0, 10, 400, 80);
            const startX = (state.stageWidth - ((cols - 1) * hSpacing)) / 2;
            const startY = (state.stageHeight - ((rows - 1) * vSpacing)) / 2;
            for(let r = 0; r < rows; r++){
                for(let c = 0; c < cols; c++){
                    const rowLabel = String.fromCharCode(65 + (r % 26));
                    const baseLabel = rowLabel + (c + 1);
                    const id = createSeatId(baseLabel);
                    const seat = {
                        id: id,
                        label: baseLabel,
                        status: 'available',
                        x: clamp((startX + (c * hSpacing)) / state.stageWidth, 0.02, 0.98),
                        y: clamp((startY + (r * vSpacing)) / state.stageHeight, 0.02, 0.98),
                        width: DEFAULT_SEAT_WIDTH_RATIO,
                        height: DEFAULT_SEAT_HEIGHT_RATIO,
                        rotation: 0
                    };
                    state.seats.push(seat);
                }
            }
            state.selected = null;
            renderSeats();
            updateInspector();
            markDirty();
        }

        function selectSeat(seatId){
            if(state.selected !== seatId){
                releaseTransform();
            }
            state.selected = seatId;
            renderSeats();
            updateInspector();
        }

        function updateInspector(){
            if(!elements.inspector) return;
            if(!state.selected){
                if(elements.inspectorEmpty){ elements.inspectorEmpty.hidden = false; }
                if(elements.inspectorFields){ elements.inspectorFields.hidden = true; }
                return;
            }
            const seat = state.seats.find(s => s.id === state.selected);
            if(!seat){
                state.selected = null;
                updateInspector();
                return;
            }
            if(elements.inspectorEmpty){ elements.inspectorEmpty.hidden = true; }
            if(elements.inspectorFields){ elements.inspectorFields.hidden = false; }
            if(elements.seatLabel){ elements.seatLabel.value = seat.label || seat.id; }
            if(elements.seatStatus){ elements.seatStatus.value = seat.status || 'available'; }
            const stageWidth = elements.stage ? (elements.stage.clientWidth || state.stageWidth) : state.stageWidth;
            const stageHeight = elements.stage ? (elements.stage.clientHeight || state.stageHeight) : state.stageHeight;
            if(elements.seatWidth){ elements.seatWidth.value = ratioToPixels(seat.width || DEFAULT_SEAT_WIDTH_RATIO, stageWidth); }
            if(elements.seatHeight){ elements.seatHeight.value = ratioToPixels(seat.height || DEFAULT_SEAT_HEIGHT_RATIO, stageHeight); }
            if(elements.seatRotation){ elements.seatRotation.value = seat.rotation || 0; }
        }

        function serialize(){
            if(!state.enabled || !state.seats.length){
                return null;
            }
            const seats = {};
            state.seats.forEach(seat => {
                seats[seat.id] = {
                    id: seat.id,
                    label: seat.label || seat.id,
                    status: seat.status || 'available',
                    x: parseFloat(seat.x.toFixed(4)),
                    y: parseFloat(seat.y.toFixed(4)),
                    width: parseFloat((seat.width || DEFAULT_SEAT_WIDTH_RATIO).toFixed(4)),
                    height: parseFloat((seat.height || DEFAULT_SEAT_HEIGHT_RATIO).toFixed(4)),
                    rotation: clampRotation(seat.rotation || 0)
                };
            });
            return {
                version: '2.0',
                stage: {
                    width: state.stageWidth,
                    height: state.stageHeight
                },
                background: state.background,
                seats: seats
            };
        }

        function load(map, enabled){
            reset();
            if(elements.enable){ elements.enable.checked = !!enabled; }
            state.enabled = !!enabled;
            if(map && typeof map === 'object'){
                if(map.stage){
                    state.stageWidth = clampInt(map.stage.width, 200, 2000, state.stageWidth);
                    state.stageHeight = clampInt(map.stage.height, 200, 2000, state.stageHeight);
                }
                if(map.background && typeof map.background === 'object'){
                    state.background = {
                        type: map.background.type || 'none',
                        url: map.background.url || '',
                        id: map.background.id ? parseInt(map.background.id, 10) : 0,
                        name: map.background.name || ''
                    };
                }
                if(map.seats){
                    if(Array.isArray(map.seats)){
                        map.seats.forEach(item => {
                            const id = createSeatId(item.id || `${item.r || 0}-${item.c || 0}`);
                            state.seats.push({
                                id: id,
                                label: item.label || id,
                                status: item.status || 'available',
                                x: typeof item.x === 'number' ? item.x : (item.c ? item.c / Math.max(map.cols || 1, 1) : 0.5),
                                y: typeof item.y === 'number' ? item.y : (item.r ? item.r / Math.max(map.rows || 1, 1) : 0.5),
                                width: normalizeSeatDimension(item.width, state.stageWidth, DEFAULT_SEAT_WIDTH_RATIO),
                                height: normalizeSeatDimension(item.height, state.stageHeight, DEFAULT_SEAT_HEIGHT_RATIO),
                                rotation: clampRotation(item.rotation || 0)
                            });
                        });
                    } else {
                        Object.keys(map.seats).forEach(key => {
                            const seat = map.seats[key];
                            const id = createSeatId(seat.id || key);
                            state.seats.push({
                                id: id,
                                label: seat.label || id,
                                status: seat.status || 'available',
                                x: typeof seat.x === 'number' ? seat.x : parseFloat(seat.x) || 0.5,
                                y: typeof seat.y === 'number' ? seat.y : parseFloat(seat.y) || 0.5,
                                width: normalizeSeatDimension(seat.width, state.stageWidth, DEFAULT_SEAT_WIDTH_RATIO),
                                height: normalizeSeatDimension(seat.height, state.stageHeight, DEFAULT_SEAT_HEIGHT_RATIO),
                                rotation: clampRotation(seat.rotation || 0)
                            });
                        });
                    }
                }
            }
            updateVisibility();
            persistNow();
            updateSaveState('saved');
        }

        function reset(){
            releaseTransform();
            if(elements.enable){ elements.enable.checked = false; }
            state.enabled = false;
            state.stageWidth = 900;
            state.stageHeight = 600;
            state.background = { type: 'none', url: '', id: 0, name: '' };
            state.seats = [];
            state.selected = null;
            if(elements.width){ elements.width.value = state.stageWidth; }
            if(elements.height){ elements.height.value = state.stageHeight; }
            updateVisibility();
            persistNow();
            updateSaveState('saved');
        }

        function isEnabled(){
            return state.enabled && state.seats.length > 0;
        }

        function openSeatmapMedia(){
            if(typeof wp === 'undefined' || !wp.media){
                alert(__('Media library not available.', 'dpro-events'));
                return;
            }
            const frame = wp.media({
                title: __('Choose a seating background', 'dpro-events'),
                button: { text: __('Use this background', 'dpro-events') },
                multiple: false
            });
            frame.on('select', function(){
                const attachment = frame.state().get('selection').first().toJSON();
                const type = (attachment.subtype || attachment.type || '').toLowerCase();
                state.background = {
                    id: attachment.id || 0,
                    url: attachment.url || '',
                    name: attachment.filename || attachment.title || '',
                    type: type && type.indexOf('pdf') !== -1 ? 'pdf' : 'image'
                };
                renderStage();
                markDirty();
            });
            frame.open();
        }

        function createSeatId(base){
            const cleanBase = (base || 'Seat').toString().replace(/[^A-Za-z0-9]/g, '').toUpperCase() || 'SEAT';
            let candidate = cleanBase;
            let suffix = 1;
            const exists = id => state.seats.some(s => s.id === id);
            while(exists(candidate)){
                candidate = cleanBase + (++suffix);
            }
            return candidate;
        }

        function clamp(value, min, max){
            if(isNaN(value)) return min;
            return Math.max(min, Math.min(max, value));
        }

        return {
            init,
            serialize,
            load,
            reset,
            isEnabled
        };
    }

    function getErrorMessage(payload, fallback){
        if(!payload) return fallback;
        if(typeof payload === 'string') return payload;
        if(payload.data){
            if(typeof payload.data === 'string') return payload.data;
            if(typeof payload.data.message === 'string') return payload.data.message;
        }
        if(typeof payload.message === 'string') return payload.message;
        if(payload.raw) return payload.raw;
        return fallback;
    }

    function isAuthError(status){
        return status === 401 || status === 403;
    }

    function showAlert(message, type = 'error'){
        if(!alertBox || !message) return;
        alertBox.textContent = message;
        alertBox.hidden = false;
        alertBox.classList.remove('is-info', 'is-error', 'is-success');
        const mode = type === 'success' ? 'is-success' : (type === 'info' ? 'is-info' : 'is-error');
        alertBox.classList.add(mode);
    }

    function clearAlert(){
        if(!alertBox) return;
        alertBox.textContent = '';
        alertBox.hidden = true;
        alertBox.classList.remove('is-info', 'is-error', 'is-success');
    }

    function escHtml(str){
        if(str === undefined || str === null) return '';
        return String(str).replace(/[&<>"']/g, function(m){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[m]; });
    }
    function escAttr(str){ return escHtml(str); }

    function __(text){ return text; }
    function sprintf(template, value){ return template.replace('%s', value); }
})();
