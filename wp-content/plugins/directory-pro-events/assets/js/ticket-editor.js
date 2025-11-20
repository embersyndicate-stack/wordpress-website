(function(){
    'use strict';

    const DASHBOARD = (typeof window !== 'undefined' && window.DPRO_DASHBOARD) ? window.DPRO_DASHBOARD : {};
    const TEMPLATE_LIBRARY_TYPES = ['image', 'application/pdf'];
    const PLUGIN_BASE = DASHBOARD.plugin_url ? String(DASHBOARD.plugin_url).replace(/\/?$/, '/') : '';
    const DEFAULT_TEMPLATE = {
        width: 1100,
        height: 520,
        url: PLUGIN_BASE ? PLUGIN_BASE + 'assets/img/default-ticket-template.svg' : '',
        type: 'image',
        name: 'Aurora Pass template',
        media_id: 0
    };
    const DEFAULT_LAYOUT = [
        { field: 'event_name', label: 'Event', x: 0.08, y: 0.12, width: 520, height: 90 },
        { field: 'event_date', label: 'Date & time', x: 0.08, y: 0.32, width: 360, height: 70 },
        { field: 'attendee_name', label: 'Attendee', x: 0.08, y: 0.52, width: 420, height: 90 },
        { field: 'seat_number', label: 'Seat', x: 0.08, y: 0.72, width: 240, height: 70 },
        { field: 'qr', label: 'Scan for entry', x: 0.68, y: 0.24, width: 220, height: 220 }
    ];

    const FIELD_LABELS = {
        event_name: 'Event Name',
        event_date: 'Event Date',
        attendee_name: 'Attendee Name',
        seat_number: 'Seat Number',
        qr: 'QR Code'
    };
    const FIELD_SIZES = {
        event_name: { width: 320, height: 70 },
        event_date: { width: 240, height: 56 },
        attendee_name: { width: 280, height: 64 },
        seat_number: { width: 220, height: 60 },
        qr: { width: 200, height: 200 }
    };
    const MIN_STAGE_WIDTH = 400;
    const MAX_STAGE_WIDTH = 1600;
    const MIN_STAGE_HEIGHT = 240;
    const MAX_STAGE_HEIGHT = 1200;
    const MIN_PLACEHOLDER_WIDTH = 60;
    const MIN_PLACEHOLDER_HEIGHT = 40;

    let modal = null;
    const elements = {};
    const state = {
        stageWidth: 900,
        stageHeight: 400,
        background: { id: 0, url: '', type: 'none', name: '' },
        placeholders: [],
        selected: null,
        activeTab: 'placeholders'
    };
    let initialized = false;
    let mediaFrame = null;
    let idCounter = 0;
    let resizeBound = false;

    function ensureInit(){
        if(initialized){
            return true;
        }
        modal = document.getElementById('dpro-ticket-designer');
        if(!modal){
            return false;
        }
        elements.layoutInput = modal.querySelector('#dpro-ticket-layout-json');
        elements.templateInput = modal.querySelector('#dpro-ticket-template-json');
        elements.templateMedia = modal.querySelector('#dpro-ticket-template-media');
        elements.stage = modal.querySelector('#dpro-ticket-stage');
        elements.stageBg = modal.querySelector('#dpro-ticket-stage-bg');
        elements.stageOverlay = modal.querySelector('#dpro-ticket-stage-overlay');
        elements.toolbar = modal.querySelector('#dpro-ticket-toolbar');
        elements.stageWidth = modal.querySelector('#dpro-ticket-stage-width');
        elements.stageHeight = modal.querySelector('#dpro-ticket-stage-height');
        elements.stageWrap = modal.querySelector('.dpro-ticket-stage-wrap');
        elements.fieldLabel = modal.querySelector('#dpro-ticket-field-label');
        elements.fieldWidth = modal.querySelector('#dpro-ticket-field-width');
        elements.fieldHeight = modal.querySelector('#dpro-ticket-field-height');
        elements.fieldRemove = modal.querySelector('#dpro-ticket-field-remove');
        elements.inspectorEmpty = modal.querySelector('#dpro-ticket-inspector-empty');
        elements.inspectorFields = modal.querySelector('#dpro-ticket-inspector-fields');
        elements.uploadTemplate = modal.querySelector('#dpro-ticket-upload-template');
        elements.clearTemplate = modal.querySelector('#dpro-ticket-clear-template');
        elements.templateMeta = modal.querySelector('#dpro-ticket-template-meta');
        elements.tabs = Array.prototype.slice.call(modal.querySelectorAll('.dpro-ticket-tab'));
        elements.panels = Array.prototype.slice.call(modal.querySelectorAll('.dpro-ticket-panel'));

        if(!elements.stage || !elements.stageOverlay || !elements.stageBg){
            return false;
        }

        if(elements.toolbar){
            elements.toolbar.addEventListener('click', onToolbarClick);
        }
        if(elements.stageOverlay){
            elements.stageOverlay.addEventListener('click', onStageOverlayClick);
        }
        if(elements.stageWidth){
            elements.stageWidth.addEventListener('input', onStageWidthChange);
        }
        if(elements.stageHeight){
            elements.stageHeight.addEventListener('input', onStageHeightChange);
        }
        if(elements.fieldLabel){
            elements.fieldLabel.addEventListener('input', onFieldLabelChange);
        }
        if(elements.fieldWidth){
            elements.fieldWidth.addEventListener('input', onFieldWidthChange);
        }
        if(elements.fieldHeight){
            elements.fieldHeight.addEventListener('input', onFieldHeightChange);
        }
        if(elements.fieldRemove){
            elements.fieldRemove.addEventListener('click', removeSelectedPlaceholder);
        }
        if(elements.uploadTemplate){
            elements.uploadTemplate.addEventListener('click', openTemplateMedia);
        }
        if(elements.clearTemplate){
            elements.clearTemplate.addEventListener('click', clearTemplateBackground);
        }

        if(elements.tabs && elements.tabs.length){
            elements.tabs.forEach(function(tab){
                tab.addEventListener('click', onTabClick);
                tab.addEventListener('keydown', onTabKeydown);
            });
        }

        applyStageBounds();
        if(!resizeBound){
            window.addEventListener('resize', applyStageBounds);
            resizeBound = true;
        }

        initialized = true;
        renderStage();
        updateInspector();
        activateTab(state.activeTab, { initial: true });
        return true;
    }

    function onToolbarClick(event){
        const btn = event.target.closest('[data-field]');
        if(!btn){
            return;
        }
        event.preventDefault();
        const field = sanitizeField(btn.getAttribute('data-field'));
        if(!field){
            return;
        }
        addPlaceholder(field);
    }

    function onStageOverlayClick(event){
        if(event.target === elements.stageOverlay){
            state.selected = null;
            updateSelectionStyles();
            updateInspector();
        }
    }

    function onStageWidthChange(){
        const value = clampInt(elements.stageWidth.value, MIN_STAGE_WIDTH, MAX_STAGE_WIDTH, state.stageWidth);
        state.stageWidth = value;
        elements.stageWidth.value = value;
        renderStage();
    }

    function onStageHeightChange(){
        const value = clampInt(elements.stageHeight.value, MIN_STAGE_HEIGHT, MAX_STAGE_HEIGHT, state.stageHeight);
        state.stageHeight = value;
        elements.stageHeight.value = value;
        renderStage();
    }

    function onFieldLabelChange(){
        const placeholder = getSelectedPlaceholder();
        if(!placeholder){
            return;
        }
        placeholder.label = elements.fieldLabel.value;
        refreshPlaceholderLabel(placeholder.id);
    }

    function onFieldWidthChange(){
        const placeholder = getSelectedPlaceholder();
        if(!placeholder){
            return;
        }
        const max = Math.max(MIN_PLACEHOLDER_WIDTH, state.stageWidth);
        const value = clampInt(elements.fieldWidth.value, MIN_PLACEHOLDER_WIDTH, max, placeholder.width);
        placeholder.width = value;
        elements.fieldWidth.value = value;
        renderPlaceholders();
    }

    function applyStageBounds(){
        if(!elements.stageWrap){
            return;
        }
        var viewport = window.innerHeight || document.documentElement.clientHeight || 0;
        if(!viewport){
            return;
        }
        var max = Math.max(320, viewport - 260);
        elements.stageWrap.style.maxHeight = max + 'px';
    }

    function onTabClick(event){
        const tab = event.currentTarget;
        if(!tab){
            return;
        }
        event.preventDefault();
        activateTab(tab.dataset.panel || '');
    }

    function onTabKeydown(event){
        if(!elements.tabs || !elements.tabs.length){
            return;
        }
        if(event.key === 'ArrowRight' || event.key === 'ArrowLeft'){
            event.preventDefault();
            cycleTab(event.key === 'ArrowRight' ? 1 : -1);
        } else if(event.key === 'Home'){
            event.preventDefault();
            const first = elements.tabs[0];
            if(first){
                activateTab(first.dataset.panel || '', { focus: true });
            }
        } else if(event.key === 'End'){
            event.preventDefault();
            const last = elements.tabs[elements.tabs.length - 1];
            if(last){
                activateTab(last.dataset.panel || '', { focus: true });
            }
        }
    }

    function cycleTab(offset){
        if(!elements.tabs || !elements.tabs.length){
            return;
        }
        const length = elements.tabs.length;
        let index = elements.tabs.findIndex(function(tab){ return tab.dataset.panel === state.activeTab; });
        if(index < 0){
            index = 0;
        }
        const nextIndex = (index + offset + length) % length;
        const tab = elements.tabs[nextIndex];
        if(tab){
            activateTab(tab.dataset.panel || '', { focus: true });
        }
    }

    function activateTab(panelKey, options){
        const tabs = elements.tabs || [];
        const panels = elements.panels || [];
        if(!tabs.length && !panels.length){
            state.activeTab = panelKey || state.activeTab || 'placeholders';
            return;
        }
        const fallbackKey = tabs[0] ? (tabs[0].dataset.panel || '') : 'placeholders';
        const key = panelKey || state.activeTab || fallbackKey;
        let matched = false;
        let matchedTab = null;
        tabs.forEach(function(tab){
            const tabKey = tab.dataset.panel || '';
            const isMatch = tabKey === key;
            tab.classList.toggle('is-active', isMatch);
            tab.setAttribute('aria-selected', isMatch ? 'true' : 'false');
            tab.tabIndex = isMatch ? 0 : -1;
            if(isMatch){
                matched = true;
                matchedTab = tab;
            }
        });
        panels.forEach(function(panel){
            const panelKeyAttr = panel.dataset.panel || '';
            const isMatch = panelKeyAttr === key;
            panel.classList.toggle('is-active', isMatch);
            if(isMatch){
                panel.removeAttribute('hidden');
            } else {
                panel.setAttribute('hidden', '');
            }
        });
        if(!matched){
            if(fallbackKey && fallbackKey !== key){
                activateTab(fallbackKey, options);
                return;
            }
        }
        state.activeTab = matched ? key : fallbackKey;
        if(options && options.focus && matchedTab){
            matchedTab.focus();
        }
    }

    function onFieldHeightChange(){
        const placeholder = getSelectedPlaceholder();
        if(!placeholder){
            return;
        }
        const max = Math.max(MIN_PLACEHOLDER_HEIGHT, state.stageHeight);
        const value = clampInt(elements.fieldHeight.value, MIN_PLACEHOLDER_HEIGHT, max, placeholder.height);
        placeholder.height = value;
        elements.fieldHeight.value = value;
        renderPlaceholders();
    }

    function removeSelectedPlaceholder(event){
        if(event){
            event.preventDefault();
        }
        const selected = state.selected;
        if(!selected){
            return;
        }
        state.placeholders = state.placeholders.filter(item => item.id !== selected);
        state.selected = null;
        renderPlaceholders();
        updateInspector();
    }

    function openTemplateMedia(event){
        event.preventDefault();
        if(typeof wp === 'undefined' || !wp.media){
            alert('Media library not available.');
            return;
        }
        const restrictAuthor = DASHBOARD && DASHBOARD.media_restrict ? parseInt(DASHBOARD.current_user_id || '0', 10) || 0 : 0;
        if(mediaFrame){
            if(restrictAuthor && mediaFrame.state && mediaFrame.state().get('library')){
                try {
                    mediaFrame.state().get('library').props.set('author', restrictAuthor);
                } catch(err){}
            }
            mediaFrame.open();
            return;
        }
        mediaFrame = wp.media({
            title: 'Select ticket template',
            button: { text: 'Use template' },
            multiple: false,
            library: (function(){
                const config = { type: TEMPLATE_LIBRARY_TYPES };
                if(restrictAuthor){
                    config.author = restrictAuthor;
                }
                return config;
            })()
        });
        mediaFrame.on('open', function(){
            const state = mediaFrame.state && mediaFrame.state();
            if(state && state.get && state.get('library')){
                const library = state.get('library');
                if(library && library.props){
                    try {
                        library.props.set('type', TEMPLATE_LIBRARY_TYPES);
                        if(restrictAuthor){
                            library.props.set('author', restrictAuthor);
                        }
                    } catch(err){}
                }
            }
            if(mediaFrame.uploader && mediaFrame.uploader.uploader && typeof mediaFrame.uploader.uploader.param === 'function'){
                try {
                    if(restrictAuthor){
                        mediaFrame.uploader.uploader.param('author', restrictAuthor);
                    }
                } catch(err){}
            }
        });
        mediaFrame.on('select', function(){
            const attachment = mediaFrame.state().get('selection').first().toJSON();
            applyAttachmentToBackground(attachment);
        });
        mediaFrame.open();
    }

    function clearTemplateBackground(event){
        if(event){
            event.preventDefault();
        }
        applyDefaultTemplateSettings();
        renderStage();
    }

    function applyDefaultTemplateSettings(){
        state.stageWidth = DEFAULT_TEMPLATE.width;
        state.stageHeight = DEFAULT_TEMPLATE.height;
        state.background = {
            id: 0,
            url: DEFAULT_TEMPLATE.url || '',
            type: DEFAULT_TEMPLATE.url ? DEFAULT_TEMPLATE.type : 'none',
            name: DEFAULT_TEMPLATE.name || ''
        };
        if(elements.templateMedia){
            elements.templateMedia.value = '';
        }
        if(elements.stageWidth){
            elements.stageWidth.value = state.stageWidth;
        }
        if(elements.stageHeight){
            elements.stageHeight.value = state.stageHeight;
        }
    }

    function detectMediaType(attachment){
        if(!attachment){
            return 'image';
        }
        const lower = value => (value || '').toString().toLowerCase();
        const mime = lower(attachment.mime || attachment.mime_type);
        if(mime.indexOf('pdf') !== -1){
            return 'pdf';
        }
        const subtype = lower(attachment.subtype || attachment.type);
        if(subtype.indexOf('pdf') !== -1){
            return 'pdf';
        }
        const url = lower(attachment.url || attachment.source_url || attachment.link);
        if(url.indexOf('.pdf') !== -1){
            return 'pdf';
        }
        return 'image';
    }

    function applyAttachmentToBackground(attachment){
        if(!attachment){
            return;
        }
        const data = typeof attachment.toJSON === 'function' ? attachment.toJSON() : attachment;
        if(!data){
            return;
        }
        const id = data.id ? parseInt(data.id, 10) || 0 : state.background.id;
        const type = detectMediaType(data);
        const url = data.url || data.source_url || state.background.url || '';
        const name = data.filename || data.title || data.name || state.background.name || '';
        state.background = {
            id: id,
            url: url,
            type: url ? type : 'none',
            name: name
        };
        if(elements.templateMedia){
            elements.templateMedia.value = state.background.id ? String(state.background.id) : '';
        }
        if(data.width){
            state.stageWidth = clampInt(data.width, MIN_STAGE_WIDTH, MAX_STAGE_WIDTH, state.stageWidth);
            if(elements.stageWidth){
                elements.stageWidth.value = state.stageWidth;
            }
        }
        if(data.height){
            state.stageHeight = clampInt(data.height, MIN_STAGE_HEIGHT, MAX_STAGE_HEIGHT, state.stageHeight);
            if(elements.stageHeight){
                elements.stageHeight.value = state.stageHeight;
            }
        }
        renderStage();
    }

    function renderStage(){
        if(!elements.stage){
            return;
        }
        elements.stage.style.width = state.stageWidth + 'px';
        elements.stage.style.height = state.stageHeight + 'px';
        if(elements.stageBg){
            elements.stageBg.innerHTML = '';
            if(state.background.url){
                if(state.background.type === 'pdf'){
                    const frame = document.createElement('iframe');
                    frame.src = state.background.url;
                    frame.title = state.background.name || 'Ticket template';
                    frame.setAttribute('loading', 'lazy');
                    elements.stageBg.appendChild(frame);
                } else {
                    const img = document.createElement('img');
                    img.src = state.background.url;
                    img.alt = state.background.name || 'Ticket template';
                    elements.stageBg.appendChild(img);
                }
            }
        }
        renderPlaceholders();
        applyStageBounds();
        updateTemplateMeta();
        persistToFields();
    }

    function updateTemplateMeta(){
        if(!elements.templateMeta){
            return;
        }
        const width = Math.round(state.stageWidth || 0);
        const height = Math.round(state.stageHeight || 0);
        const dimensions = width && height ? width + ' × ' + height + ' px' : '';
        if(state.background && state.background.url){
            const label = state.background.name || extractFileName(state.background.url);
            elements.templateMeta.textContent = label ? (label + ' • ' + dimensions) : dimensions;
        } else {
            elements.templateMeta.textContent = dimensions ? 'Canvas size: ' + dimensions : '';
        }
    }

    function extractFileName(url){
        if(!url){
            return '';
        }
        const parts = url.split('/').filter(Boolean);
        const last = parts.length ? parts[parts.length - 1] : '';
        return last.split('?')[0];
    }

    function renderPlaceholders(){
        if(!elements.stageOverlay){
            return;
        }
        elements.stageOverlay.innerHTML = '';
        state.placeholders.forEach(placeholder => {
            const el = document.createElement('div');
            el.className = 'dpro-tpl-elem';
            el.dataset.id = placeholder.id;
            el.dataset.field = placeholder.field;
            if(state.selected === placeholder.id){
                el.classList.add('is-selected');
            }
            const left = clamp((placeholder.x || 0) * state.stageWidth, 0, Math.max(state.stageWidth - placeholder.width, 0));
            const top = clamp((placeholder.y || 0) * state.stageHeight, 0, Math.max(state.stageHeight - placeholder.height, 0));
            placeholder.x = state.stageWidth ? (left / state.stageWidth) : 0;
            placeholder.y = state.stageHeight ? (top / state.stageHeight) : 0;
            el.style.left = left + 'px';
            el.style.top = top + 'px';
            el.style.width = placeholder.width + 'px';
            el.style.height = placeholder.height + 'px';
            el.setAttribute('tabindex', '0');
            const label = document.createElement('span');
            label.className = 'dpro-tpl-label';
            label.textContent = placeholder.label || defaultLabel(placeholder.field);
            el.appendChild(label);
            const handle = document.createElement('span');
            handle.className = 'dpro-resize-handle';
            handle.dataset.handle = 'se';
            el.appendChild(handle);
            el.addEventListener('click', function(ev){
                ev.stopPropagation();
                selectPlaceholder(placeholder.id);
            });
            el.addEventListener('keydown', function(ev){
                if(ev.key === 'Enter' || ev.key === ' '){
                    ev.preventDefault();
                    selectPlaceholder(placeholder.id);
                }
            });
            el.addEventListener('mousedown', function(ev){
                startPointerInteraction(ev, placeholder.id);
            });
            el.addEventListener('touchstart', function(ev){
                startPointerInteraction(ev, placeholder.id);
            }, { passive: false });
            elements.stageOverlay.appendChild(el);
        });
        updateSelectionStyles();
        updateInspector();
    }

    function startPointerInteraction(event, id){
        const target = event.target;
        if(target && target.dataset && target.dataset.handle){
            startResize(event, id);
        } else {
            startDrag(event, id);
        }
    }

    function startDrag(event, id){
        event.preventDefault();
        const placeholder = getPlaceholderById(id);
        if(!placeholder || !elements.stage){
            return;
        }
        selectPlaceholder(id);
        const start = getPointer(event);
        const startLeft = (placeholder.x || 0) * state.stageWidth;
        const startTop = (placeholder.y || 0) * state.stageHeight;
        function onMove(ev){
            ev.preventDefault();
            const point = getPointer(ev);
            const dx = point.x - start.x;
            const dy = point.y - start.y;
            let left = clamp(startLeft + dx, 0, Math.max(state.stageWidth - placeholder.width, 0));
            let top = clamp(startTop + dy, 0, Math.max(state.stageHeight - placeholder.height, 0));
            placeholder.x = state.stageWidth ? (left / state.stageWidth) : 0;
            placeholder.y = state.stageHeight ? (top / state.stageHeight) : 0;
            updatePlaceholderPosition(id, left, top, placeholder.width, placeholder.height);
            updateInspectorFields();
        }
        function onUp(){
            document.removeEventListener('mousemove', onMove);
            document.removeEventListener('mouseup', onUp);
            document.removeEventListener('touchmove', onMove);
            document.removeEventListener('touchend', onUp);
        }
        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
        document.addEventListener('touchmove', onMove, { passive: false });
        document.addEventListener('touchend', onUp);
    }

    function startResize(event, id){
        event.preventDefault();
        const placeholder = getPlaceholderById(id);
        if(!placeholder || !elements.stage){
            return;
        }
        selectPlaceholder(id);
        const start = getPointer(event);
        const startWidth = placeholder.width;
        const startHeight = placeholder.height;
        const startLeft = (placeholder.x || 0) * state.stageWidth;
        const startTop = (placeholder.y || 0) * state.stageHeight;
        function onMove(ev){
            ev.preventDefault();
            const point = getPointer(ev);
            const dx = point.x - start.x;
            const dy = point.y - start.y;
            let width = clamp(startWidth + dx, MIN_PLACEHOLDER_WIDTH, state.stageWidth - startLeft);
            let height = clamp(startHeight + dy, MIN_PLACEHOLDER_HEIGHT, state.stageHeight - startTop);
            placeholder.width = Math.round(width);
            placeholder.height = Math.round(height);
            updatePlaceholderPosition(id, startLeft, startTop, placeholder.width, placeholder.height);
            updateInspectorFields();
        }
        function onUp(){
            document.removeEventListener('mousemove', onMove);
            document.removeEventListener('mouseup', onUp);
            document.removeEventListener('touchmove', onMove);
            document.removeEventListener('touchend', onUp);
        }
        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
        document.addEventListener('touchmove', onMove, { passive: false });
        document.addEventListener('touchend', onUp);
    }

    function updatePlaceholderPosition(id, left, top, width, height){
        const el = elements.stageOverlay.querySelector('[data-id="' + id + '"]');
        if(!el){
            return;
        }
        if(typeof left === 'number'){
            el.style.left = left + 'px';
        }
        if(typeof top === 'number'){
            el.style.top = top + 'px';
        }
        if(typeof width === 'number'){
            el.style.width = width + 'px';
        }
        if(typeof height === 'number'){
            el.style.height = height + 'px';
        }
    }

    function refreshPlaceholderLabel(id){
        const el = elements.stageOverlay.querySelector('[data-id="' + id + '"] .dpro-tpl-label');
        const placeholder = getPlaceholderById(id);
        if(el && placeholder){
            el.textContent = placeholder.label || defaultLabel(placeholder.field);
        }
    }

    function selectPlaceholder(id){
        state.selected = id;
        updateSelectionStyles();
        updateInspector();
    }

    function updateSelectionStyles(){
        if(!elements.stageOverlay){
            return;
        }
        const nodes = elements.stageOverlay.querySelectorAll('.dpro-tpl-elem');
        nodes.forEach(node => {
            const isSelected = node.dataset.id === state.selected;
            node.classList.toggle('is-selected', isSelected);
        });
    }

    function updateInspector(){
        if(!elements.inspectorEmpty || !elements.inspectorFields){
            return;
        }
        const placeholder = getSelectedPlaceholder();
        if(!placeholder){
            elements.inspectorEmpty.hidden = false;
            elements.inspectorFields.hidden = true;
            return;
        }
        elements.inspectorEmpty.hidden = true;
        elements.inspectorFields.hidden = false;
        updateInspectorFields();
    }

    function updateInspectorFields(){
        const placeholder = getSelectedPlaceholder();
        if(!placeholder){
            return;
        }
        if(elements.fieldLabel){
            elements.fieldLabel.value = placeholder.label || defaultLabel(placeholder.field);
        }
        if(elements.fieldWidth){
            elements.fieldWidth.value = placeholder.width;
        }
        if(elements.fieldHeight){
            elements.fieldHeight.value = placeholder.height;
        }
    }

    function addPlaceholder(field, overrides){
        const base = FIELD_SIZES[field] || { width: 220, height: 60 };
        const offset = state.placeholders.length * 0.12;
        const placeholder = buildPlaceholder(field, Object.assign({
            width: base.width,
            height: base.height,
            x: 0.1 + (offset % 0.6),
            y: 0.1 + ((offset * 0.8) % 0.6)
        }, overrides || {}));
        state.placeholders.push(placeholder);
        state.selected = placeholder.id;
        renderPlaceholders();
    }

    function buildPlaceholder(field, data){
        const id = nextId();
        const normalizedField = sanitizeField(field) || 'custom';
        const width = clampInt(data.width, MIN_PLACEHOLDER_WIDTH, state.stageWidth, (FIELD_SIZES[normalizedField] || {}).width || 220);
        const height = clampInt(data.height, MIN_PLACEHOLDER_HEIGHT, state.stageHeight, (FIELD_SIZES[normalizedField] || {}).height || 60);
        return {
            id: id,
            field: normalizedField,
            label: data.label || defaultLabel(normalizedField),
            x: clampFloat(toNormalized(data.x, state.stageWidth, width)),
            y: clampFloat(toNormalized(data.y, state.stageHeight, height)),
            width: width,
            height: height
        };
    }

    function hydrateFromFields(){
        if(!ensureInit()){
            return;
        }
        idCounter = 0;
        state.placeholders = [];
        state.selected = null;
        const templateData = parseJSON(elements.templateInput ? elements.templateInput.value : '');
        const mediaId = elements.templateMedia ? parseInt(elements.templateMedia.value || '0', 10) || 0 : 0;
        if(templateData){
            state.stageWidth = clampInt(templateData.width, MIN_STAGE_WIDTH, MAX_STAGE_WIDTH, DEFAULT_TEMPLATE.width);
            state.stageHeight = clampInt(templateData.height, MIN_STAGE_HEIGHT, MAX_STAGE_HEIGHT, DEFAULT_TEMPLATE.height);
            const backgroundUrl = templateData.url || (DEFAULT_TEMPLATE.url || '');
            const inferredType = templateData.type || (backgroundUrl && backgroundUrl.toLowerCase().indexOf('.pdf') !== -1 ? 'pdf' : 'image');
            state.background = {
                id: templateData.media_id ? parseInt(templateData.media_id, 10) || mediaId : mediaId,
                url: backgroundUrl,
                type: backgroundUrl ? inferredType : 'none',
                name: templateData.name || DEFAULT_TEMPLATE.name || ''
            };
        } else {
            applyDefaultTemplateSettings();
        }
        if(elements.stageWidth){
            elements.stageWidth.value = state.stageWidth;
        }
        if(elements.stageHeight){
            elements.stageHeight.value = state.stageHeight;
        }
        const layoutData = parseJSON(elements.layoutInput ? elements.layoutInput.value : '');
        if(Array.isArray(layoutData) && layoutData.length){
            layoutData.forEach(item => {
                const placeholder = buildPlaceholder(item.field || 'custom', {
                    label: item.label,
                    width: item.width,
                    height: item.height,
                    x: item.x,
                    y: item.y
                });
                state.placeholders.push(placeholder);
            });
        }
        if(!state.placeholders.length){
            DEFAULT_LAYOUT.forEach(item => {
                const placeholder = buildPlaceholder(item.field, item);
                state.placeholders.push(placeholder);
            });
        }
        if(elements.templateMedia){
            elements.templateMedia.value = state.background.id ? String(state.background.id) : '';
        }

        let hydratedFromMedia = false;
        if(state.background.id && !state.background.url && typeof wp !== 'undefined' && wp.media && typeof wp.media.attachment === 'function'){
            try {
                const attachment = wp.media.attachment(state.background.id);
                if(attachment){
                    const existing = typeof attachment.toJSON === 'function' ? attachment.toJSON() : attachment;
                    if(existing && (existing.url || existing.source_url)){
                        applyAttachmentToBackground(existing);
                        hydratedFromMedia = true;
                    } else if(typeof attachment.fetch === 'function'){
                        const finish = function(){ applyAttachmentToBackground(attachment); };
                        const response = attachment.fetch();
                        if(response && typeof response.then === 'function'){
                            response.then(function(){
                                finish();
                            }).catch(function(){
                                renderStage();
                            });
                            hydratedFromMedia = true;
                        } else if(response && typeof response.done === 'function'){
                            response.done(function(){
                                finish();
                            }).fail(function(){
                                renderStage();
                            });
                            hydratedFromMedia = true;
                        }
                    }
                }
            } catch(err){}
        }
        if(!hydratedFromMedia){
            renderStage();
        }
        activateTab(state.activeTab || 'placeholders');
    }

    function persistToFields(){
        if(!ensureInit()){
            return;
        }
        if(elements.layoutInput){
            const layout = state.placeholders.map(item => ({
                field: item.field,
                label: item.label || '',
                x: parseFloat((item.x || 0).toFixed(4)),
                y: parseFloat((item.y || 0).toFixed(4)),
                width: Math.round(item.width),
                height: Math.round(item.height)
            }));
            elements.layoutInput.value = JSON.stringify(layout);
        }
        if(elements.templateInput){
            const fallback = DEFAULT_TEMPLATE;
            const currentBackground = state.background || {};
            const hasUrl = !!currentBackground.url;
            const chosenUrl = hasUrl ? currentBackground.url : (fallback.url || '');
            const chosenType = hasUrl ? (currentBackground.type === 'pdf' ? 'pdf' : 'image') : (chosenUrl ? fallback.type : 'none');
            const template = {
                width: Math.round(state.stageWidth),
                height: Math.round(state.stageHeight),
                url: chosenUrl,
                type: chosenType,
                name: currentBackground.name || (hasUrl ? '' : (fallback.name || '')),
                media_id: currentBackground.id || 0
            };
            elements.templateInput.value = JSON.stringify(template);
        }
        if(elements.templateMedia){
            elements.templateMedia.value = state.background.id ? String(state.background.id) : '';
        }
    }

    function getSelectedPlaceholder(){
        if(!state.selected){
            return null;
        }
        return getPlaceholderById(state.selected);
    }

    function getPlaceholderById(id){
        return state.placeholders.find(item => item.id === id) || null;
    }

    function defaultLabel(field){
        if(FIELD_LABELS[field]){
            return FIELD_LABELS[field];
        }
        if(!field){
            return 'Field';
        }
        return field.replace(/_/g, ' ').replace(/\b\w/g, function(chr){ return chr.toUpperCase(); });
    }

    function sanitizeField(field){
        if(!field){
            return '';
        }
        return field.toString().toLowerCase().replace(/[^a-z0-9_\-]/g, '');
    }

    function clampFloat(value){
        const num = parseFloat(value);
        if(isNaN(num)){
            return 0.1;
        }
        return Math.max(0.02, Math.min(0.98, num));
    }

    function clampInt(value, min, max, fallback){
        const num = parseInt(value, 10);
        if(isNaN(num)){
            return fallback;
        }
        return clamp(num, min, max);
    }

    function clamp(value, min, max){
        if(typeof value !== 'number' || isNaN(value)){
            return min;
        }
        return Math.max(min, Math.min(max, value));
    }

    function getPointer(event){
        if(event.touches && event.touches.length){
            return { x: event.touches[0].clientX, y: event.touches[0].clientY };
        }
        return { x: event.clientX, y: event.clientY };
    }

    function parseJSON(raw){
        if(!raw){
            return null;
        }
        try {
            return JSON.parse(raw);
        } catch(err){
            return null;
        }
    }

    function toNormalized(value, dimension, size){
        const num = typeof value === 'number' ? value : parseFloat(value);
        if(isNaN(num) || !dimension){
            return 0.1;
        }
        if(num > 1.5){
            return (num / dimension);
        }
        const max = dimension ? (dimension - (size || 0)) / dimension : 1;
        return Math.max(0, Math.min(num, max));
    }

    function nextId(){
        idCounter += 1;
        return 'tpl-' + idCounter;
    }

    if(document.readyState !== 'loading'){
        ensureInit();
    } else {
        document.addEventListener('DOMContentLoaded', ensureInit);
    }

    document.addEventListener('dproTicketTemplateHydrate', function(event){
        if(event.target && event.target.id === 'dpro-ticket-designer'){
            hydrateFromFields();
        }
    });

    document.addEventListener('dproTicketDesignerShowPanel', function(event){
        if(event.target && event.target.id === 'dpro-ticket-designer'){
            const detail = event.detail || {};
            if(detail.panel){
                activateTab(detail.panel);
            }
        }
    });

    document.addEventListener('dproTicketTemplateBeforeSave', function(event){
        if(event.target && event.target.id === 'dpro-ticket-designer'){
            persistToFields();
        }
    });
})();
