(function (wp, data) {
  if (!wp || !wp.element || !wp.apiFetch) {
    return;
  }

  const {
    createElement: el,
    Fragment,
    useCallback,
    useEffect,
    useMemo,
    useRef,
    useState,
  } = wp.element;
  const { __ } = wp.i18n || { __: (s) => s };
  const apiFetch = wp.apiFetch;

  if (data && data.nonce && apiFetch.createNonceMiddleware && !apiFetch.__stayHereNonceApplied) {
    apiFetch.use(apiFetch.createNonceMiddleware(data.nonce));
    apiFetch.__stayHereNonceApplied = true;
  }

  const formatCurrency = (value) => {
    try {
      return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 0,
      }).format(Number(value || 0));
    } catch (error) {
      return `$${Number(value || 0).toFixed(2)}`;
    }
  };

  const TABS = [
    { id: 'overview', label: __('Overview', 'stayhere-resorts') },
    { id: 'resort', label: __('Resort Profile', 'stayhere-resorts') },
    { id: 'rooms', label: __('Rooms & Cabins', 'stayhere-resorts') },
    { id: 'calendar', label: __('Booking Calendar', 'stayhere-resorts') },
    { id: 'blocks', label: __('Maintenance Blocks', 'stayhere-resorts') },
    { id: 'manual', label: __('Manual Reservations & Payments', 'stayhere-resorts') },
    { id: 'payments', label: __('Payments', 'stayhere-resorts') },
    { id: 'analytics', label: __('Analytics', 'stayhere-resorts') },
  ];

  const TabButton = ({ id, label, active, onClick }) =>
    el(
      'button',
      {
        className: active ? 'active' : '',
        type: 'button',
        onClick: () => onClick(id),
      },
      label
    );

  const StatsCard = ({ title, value, description }) =>
    el(
      'div',
      { className: 'stayhere-stat' },
      el('span', { className: 'stayhere-stat-title' }, title),
      el('strong', null, value),
      description ? el('p', null, description) : null
    );

  const MediaGalleryInput = ({
    label,
    description,
    values,
    onChange,
    allowMultiple = true,
  }) => {
    const handleLaunch = () => {
      if (window.wp && wp.media) {
        const frame = wp.media({
          title: allowMultiple
            ? __('Select gallery images', 'stayhere-resorts')
            : __('Select image', 'stayhere-resorts'),
          library: { type: 'image' },
          multiple: allowMultiple ? 'toggle' : false,
        });

        frame.on('select', () => {
          const attachments = frame
            .state()
            .get('selection')
            .map((attachment) => attachment.toJSON());
          const urls = attachments.map((attachment) => attachment.url);
          onChange(allowMultiple ? urls : urls[0] ? [urls[0]] : []);
        });

        frame.open();
      } else {
        const url = window.prompt(__('Paste an image URL', 'stayhere-resorts'));
        if (url) {
          onChange(allowMultiple ? [...(values || []), url] : [url]);
        }
      }
    };

    const handleRemove = (removeUrl) => {
      onChange((values || []).filter((item) => item !== removeUrl));
    };

    return el(
      'div',
      { className: 'stayhere-media-input' },
      el('div', { className: 'stayhere-media-header' },
        el('span', null, label),
        el(
          'div',
          { className: 'stayhere-media-actions' },
          el(
            'button',
            {
              type: 'button',
              className: 'stayhere-secondary',
              onClick: handleLaunch,
            },
            allowMultiple ? __('Open media library', 'stayhere-resorts') : __('Choose image', 'stayhere-resorts')
          ),
          (values || []).length > 0
            ? el(
                'button',
                {
                  type: 'button',
                  className: 'stayhere-link',
                  onClick: () => onChange([]),
                },
                __('Clear', 'stayhere-resorts')
              )
            : null
        )
      ),
      description ? el('p', { className: 'muted small' }, description) : null,
      el(
        'div',
        { className: 'stayhere-media-grid' },
        (values || []).map((item) =>
          el(
            'figure',
            { key: item },
            el('img', { src: item, alt: '' }),
            el(
              'button',
              {
                type: 'button',
                className: 'stayhere-delete',
                onClick: () => handleRemove(item),
                'aria-label': __('Remove image', 'stayhere-resorts'),
              },
              '×'
            )
          )
        )
      )
    );
  };

  const OverviewTab = ({ resort, rooms, bookings, analytics }) => {
    const upcoming = useMemo(
      () =>
        (bookings || []).filter((booking) => {
          if (!booking.start) {
            return false;
          }
          return new Date(booking.start) >= new Date();
        }),
      [bookings]
    );

    const totalRevenue = useMemo(
      () => (bookings || []).reduce((sum, booking) => sum + Number(booking.total || 0), 0),
      [bookings]
    );

    const occupancyRate = useMemo(() => {
      const totalNights = (bookings || []).reduce((sum, booking) => {
        const start = new Date(booking.start);
        const end = new Date(booking.end);
        if (!Number.isFinite(start.getTime()) || !Number.isFinite(end.getTime())) {
          return sum;
        }
        return sum + Math.max(0, (end - start) / (1000 * 60 * 60 * 24));
      }, 0);

      const roomsCount = rooms.length || 1;
      const rollingWindow = 30;
      const maxNights = roomsCount * rollingWindow;
      if (!maxNights) {
        return '0%';
      }
      const percentage = Math.min(100, Math.round((totalNights / maxNights) * 100));
      return `${percentage}%`;
    }, [bookings, rooms]);

    return el(
      'section',
      { className: 'stayhere-panel stayhere-overview' },
      el('h2', null, __('Welcome back', 'stayhere-resorts')),
      !resort
        ? el('p', null, __('Create your resort profile to unlock all dashboard tools.', 'stayhere-resorts'))
        : el(
            Fragment,
            null,
            el('p', null, __('Monitor all of your resort activity at a glance.', 'stayhere-resorts')),
            el(
              'div',
              { className: 'stayhere-stats-grid' },
              el(StatsCard, {
                title: __('Resort name', 'stayhere-resorts'),
                value: resort.title || __('Unnamed resort', 'stayhere-resorts'),
                description: resort.location,
              }),
              el(StatsCard, {
                title: __('Active rooms', 'stayhere-resorts'),
                value: rooms.length,
                description: __('Published and ready to book', 'stayhere-resorts'),
              }),
              el(StatsCard, {
                title: __('Upcoming reservations', 'stayhere-resorts'),
                value: upcoming.length,
                description: __('Next 30 days of arrivals', 'stayhere-resorts'),
              }),
              el(StatsCard, {
                title: __('Rolling revenue (90 days)', 'stayhere-resorts'),
                value: formatCurrency(totalRevenue),
                description: __('Includes website & manual bookings', 'stayhere-resorts'),
              }),
              el(StatsCard, {
                title: __('Estimated occupancy', 'stayhere-resorts'),
                value: occupancyRate,
                description: __('Based on nights reserved across rooms', 'stayhere-resorts'),
              }),
              el(StatsCard, {
                title: __('Analytics snapshot', 'stayhere-resorts'),
                value:
                  analytics && analytics.bookings && analytics.bookings.length
                    ? `${analytics.bookings.reduce((sum, value) => sum + Number(value || 0), 0)} ${__('bookings', 'stayhere-resorts')}`
                    : __('No data yet', 'stayhere-resorts'),
              })
            )
          )
    );
  };

  const ResortProfileTab = ({ form, setForm, onSubmit, saving }) =>
    el(
      'section',
      { className: 'stayhere-panel' },
      el('h2', null, __('Resort profile', 'stayhere-resorts')),
      el(
        'form',
        {
          className: 'stayhere-form stayhere-form--grid',
          onSubmit: (event) => {
            event.preventDefault();
            onSubmit();
          },
        },
        el('label', null, __('Resort name', 'stayhere-resorts'),
          el('input', {
            value: form.title,
            required: true,
            onChange: (event) => setForm({ ...form, title: event.target.value }),
            placeholder: __('Stay Here in Shell Knob', 'stayhere-resorts'),
          })
        ),
        el('label', null, __('Location', 'stayhere-resorts'),
          el('input', {
            value: form.location,
            required: true,
            onChange: (event) => setForm({ ...form, location: event.target.value }),
            placeholder: __('Shell Knob, Missouri', 'stayhere-resorts'),
          })
        ),
        el('label', { className: 'full' }, __('Description', 'stayhere-resorts'),
          el('textarea', {
            value: form.description,
            rows: 6,
            required: true,
            onChange: (event) => setForm({ ...form, description: event.target.value }),
            placeholder: __('Introduce your lakeside lodging, amenities, and story.', 'stayhere-resorts'),
          })
        ),
        el('label', { className: 'full' }, __('Amenities', 'stayhere-resorts'),
          el('input', {
            value: form.amenities,
            onChange: (event) => setForm({ ...form, amenities: event.target.value }),
            placeholder: __('Pool, Dock, Lake View, Kayaks', 'stayhere-resorts'),
          })
        ),
        el(
          'div',
          { className: 'full' },
          el(MediaGalleryInput, {
            label: __('Hero image', 'stayhere-resorts'),
            description: __('Displayed on the public booking page. Ideal size 1600×900.', 'stayhere-resorts'),
            values: form.hero_image ? [form.hero_image] : [],
            allowMultiple: false,
            onChange: (items) => setForm({ ...form, hero_image: items[0] || '' }),
          })
        ),
        el(
          'div',
          { className: 'full' },
          el(MediaGalleryInput, {
            label: __('Resort gallery', 'stayhere-resorts'),
            description: __('Curate a gallery of shared spaces and highlights.', 'stayhere-resorts'),
            values: form.gallery,
            onChange: (items) => setForm({ ...form, gallery: items }),
          })
        ),
        el(
          'button',
          {
            className: 'stayhere-primary',
            type: 'submit',
            disabled: saving,
          },
          saving ? __('Saving…', 'stayhere-resorts') : __('Save resort profile', 'stayhere-resorts')
        )
      )
    );

  const RoomsTab = ({
    resort,
    rooms,
    roomForm,
    setRoomForm,
    onSave,
    onDelete,
    notify = () => {},
  }) => {
    const editing = !!roomForm.id;

    return el(
      Fragment,
      null,
      el(
        'section',
        { className: 'stayhere-panel' },
        el('h2', null, __('Rooms & inventory', 'stayhere-resorts')),
        !resort &&
          el(
            'p',
            { className: 'stayhere-alert' },
            __('Save your resort profile before publishing rooms.', 'stayhere-resorts')
          ),
        el(
          'div',
          { className: 'stayhere-room-grid' },
          rooms.map((room) =>
            el(
              'article',
              { key: room.id, className: 'stayhere-room-card' },
              el('h3', null, room.title),
              el('p', { className: 'muted' }, room.description ? room.description.substring(0, 140) + '…' : ''),
              el('p', null, __('Sleeps', 'stayhere-resorts') + ': ' + room.capacity),
              el('p', null, __('Nightly rate', 'stayhere-resorts') + ': ' + formatCurrency(room.price)),
              el(
                'div',
                { className: 'stayhere-room-actions' },
                el(
                  'button',
                  {
                    type: 'button',
                    onClick: () =>
                      setRoomForm({
                        id: room.id,
                        title: room.title,
                        description: room.description,
                        price: room.price,
                        capacity: room.capacity,
                        images: room.images || [],
                        amenities: room.amenities || [],
                        gallery: room.gallery || [],
                      }),
                  },
                  __('Edit', 'stayhere-resorts')
                ),
                el(
                  'button',
                  {
                    type: 'button',
                    className: 'stayhere-secondary',
                    onClick: () =>
                      notify({
                        title: room.title,
                        message: el(
                          'div',
                          { className: 'stayhere-toast__details' },
                          el('p', null, `${__('Sleeps', 'stayhere-resorts')}: ${room.capacity}`),
                          el('p', null, `${__('Rate', 'stayhere-resorts')}: ${formatCurrency(room.price)}`)
                        ),
                        tone: 'info',
                      }),
                  },
                  __('Quick view', 'stayhere-resorts')
                ),
                el(
                  'button',
                  {
                    type: 'button',
                    className: 'stayhere-danger',
                    onClick: () => onDelete(room.id),
                  },
                  __('Delete', 'stayhere-resorts')
                )
              )
            )
          )
        )
      ),
      el(
        'section',
        { className: 'stayhere-panel' },
        el('h2', null, editing ? __('Update room', 'stayhere-resorts') : __('Create new room', 'stayhere-resorts')),
        el(
          'form',
          {
            className: 'stayhere-form stayhere-form--grid',
            onSubmit: (event) => {
              event.preventDefault();
              onSave();
            },
          },
          el('label', null, __('Room name', 'stayhere-resorts'),
            el('input', {
              value: roomForm.title,
              required: true,
              onChange: (event) => setRoomForm({ ...roomForm, title: event.target.value }),
            })
          ),
          el('label', null, __('Sleeps', 'stayhere-resorts'),
            el('input', {
              type: 'number',
              min: 1,
              value: roomForm.capacity,
              required: true,
              onChange: (event) => setRoomForm({ ...roomForm, capacity: event.target.value }),
            })
          ),
          el('label', null, __('Nightly rate (USD)', 'stayhere-resorts'),
            el('input', {
              type: 'number',
              min: 0,
              step: '0.01',
              value: roomForm.price,
              required: true,
              onChange: (event) => setRoomForm({ ...roomForm, price: event.target.value }),
            })
          ),
          el('label', { className: 'full' }, __('Description', 'stayhere-resorts'),
            el('textarea', {
              value: roomForm.description,
              rows: 5,
              required: true,
              onChange: (event) => setRoomForm({ ...roomForm, description: event.target.value }),
            })
          ),
          el('label', { className: 'full' }, __('Amenities', 'stayhere-resorts'),
            el('input', {
              value: (roomForm.amenities || []).join(', '),
              onChange: (event) =>
                setRoomForm({
                  ...roomForm,
                  amenities: event.target.value
                    .split(',')
                    .map((item) => item.trim())
                    .filter(Boolean),
                }),
            })
          ),
          el(
            'div',
            { className: 'full' },
            el(MediaGalleryInput, {
              label: __('Gallery images', 'stayhere-resorts'),
              description: __('Select one or more images to showcase this room.', 'stayhere-resorts'),
              values: roomForm.gallery || [],
              onChange: (items) => setRoomForm({ ...roomForm, gallery: items }),
            })
          ),
          el(
            'button',
            { className: 'stayhere-primary', type: 'submit', disabled: !resort },
            editing ? __('Save room', 'stayhere-resorts') : __('Create room', 'stayhere-resorts')
          ),
          editing
            ? el(
                'button',
                {
                  type: 'button',
                  className: 'stayhere-link',
                  onClick: () =>
                    setRoomForm({
                      id: null,
                      title: '',
                      description: '',
                      price: '',
                      capacity: '',
                      images: [],
                      amenities: [],
                      gallery: [],
                    }),
                },
                __('Cancel edit', 'stayhere-resorts')
              )
            : null
        )
      )
    );
  };

  const CalendarTab = ({ bookings, blocks }) => {
    const containerRef = useRef(null);
    const calendarRef = useRef(null);

    const eventSources = useMemo(() => {
      const bookingEvents = (bookings || []).map((booking) => ({
        id: `booking-${booking.id}`,
        title: `${booking.room} • ${booking.customer?.name || ''}`,
        start: booking.start,
        end: booking.end,
        allDay: true,
        extendedProps: booking,
      }));

      const blockEvents = (blocks || []).map((block) => ({
        id: `block-${block.id}`,
        title: block.room ? `${__('Maintenance', 'stayhere-resorts')}: ${block.room}` : __('Maintenance', 'stayhere-resorts'),
        start: block.start,
        end: block.end,
        allDay: true,
        display: 'background',
        backgroundColor: '#f79c1f',
        borderColor: '#f79c1f',
        extendedProps: block,
      }));

      return [...bookingEvents, ...blockEvents];
    }, [bookings, blocks]);

    useEffect(() => {
      if (!containerRef.current || !window.FullCalendar) {
        return;
      }

      if (!calendarRef.current) {
        calendarRef.current = new window.FullCalendar.Calendar(containerRef.current, {
          initialView: 'dayGridMonth',
          height: 'auto',
          headerToolbar: {
            start: 'prev,next today',
            center: 'title',
            end: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
          },
          dayMaxEvents: true,
        });
        calendarRef.current.render();
      }

      const calendar = calendarRef.current;
      calendar.removeAllEvents();
      eventSources.forEach((event) => calendar.addEvent(event));

      return () => {
        if (calendarRef.current) {
          calendarRef.current.destroy();
          calendarRef.current = null;
        }
      };
    }, [eventSources]);

    return el(
      'section',
      { className: 'stayhere-panel stayhere-calendar-panel' },
      el('h2', null, __('Interactive calendar', 'stayhere-resorts')),
      el('p', { className: 'muted' }, __('Toggle month, week, or day views to manage arrivals and maintenance.', 'stayhere-resorts')),
      el('div', { className: 'stayhere-calendar-container', ref: containerRef })
    );
  };

  const BlocksTab = ({ rooms, blocks, blockForm, setBlockForm, onCreate, onDelete }) =>
    el(
      Fragment,
      null,
      el(
        'section',
        { className: 'stayhere-panel stayhere-blocks' },
        el('h2', null, __('Maintenance & blackout dates', 'stayhere-resorts')),
        el('p', { className: 'muted' }, __('Temporarily remove rooms from inventory for maintenance, deep cleans, or owner stays.', 'stayhere-resorts')),
        el(
          'ul',
          { className: 'stayhere-block-list' },
          (blocks || []).length === 0
            ? el('li', { className: 'muted' }, __('No blockouts scheduled. Add one below.', 'stayhere-resorts'))
            : blocks.map((block) =>
                el(
                  'li',
                  { key: block.id },
                  el('strong', null, block.room || __('Room', 'stayhere-resorts')), ' ',
                  el('span', null, `${block.start} → ${block.end}`),
                  block.reason ? el('span', { className: 'muted' }, ` • ${block.reason}`) : null,
                  el(
                    'button',
                    {
                      type: 'button',
                      className: 'stayhere-link',
                      onClick: () => onDelete(block.id),
                    },
                    __('Remove', 'stayhere-resorts')
                  )
                )
              )
        )
      ),
      el(
        'section',
        { className: 'stayhere-panel' },
        el('h3', null, __('Schedule a new block', 'stayhere-resorts')),
        el(
          'form',
          {
            className: 'stayhere-form stayhere-form--grid',
            onSubmit: (event) => {
              event.preventDefault();
              onCreate();
            },
          },
          el('label', null, __('Room', 'stayhere-resorts'),
            el(
              'select',
              {
                value: blockForm.room_id || '',
                required: true,
                onChange: (event) => setBlockForm({ ...blockForm, room_id: event.target.value }),
              },
              el('option', { value: '' }, __('Select a room', 'stayhere-resorts')),
              rooms.map((room) => el('option', { key: room.id, value: room.id }, room.title))
            )
          ),
          el('label', null, __('Start date', 'stayhere-resorts'),
            el('input', {
              type: 'date',
              value: blockForm.start,
              required: true,
              onChange: (event) => setBlockForm({ ...blockForm, start: event.target.value }),
            })
          ),
          el('label', null, __('End date', 'stayhere-resorts'),
            el('input', {
              type: 'date',
              value: blockForm.end,
              required: true,
              onChange: (event) => setBlockForm({ ...blockForm, end: event.target.value }),
            })
          ),
          el('label', { className: 'full' }, __('Reason (optional)', 'stayhere-resorts'),
            el('input', {
              value: blockForm.reason,
              onChange: (event) => setBlockForm({ ...blockForm, reason: event.target.value }),
              placeholder: __('Deep clean, owner stay, maintenance…', 'stayhere-resorts'),
            })
          ),
          el('button', { className: 'stayhere-primary', type: 'submit' }, __('Create block', 'stayhere-resorts'))
        )
      )
    );

  const ManualReservationsTab = ({
    rooms,
    bookings,
    manualForm,
    setManualForm,
    paymentForm,
    setPaymentForm,
    onCreateBooking,
    onRecordPayment,
  }) =>
    el(
      Fragment,
      null,
      el(
        'section',
        { className: 'stayhere-panel stayhere-manual-bookings' },
        el('h2', null, __('Create a manual reservation', 'stayhere-resorts')),
        el(
          'form',
          {
            className: 'stayhere-form stayhere-form--grid',
            onSubmit: (event) => {
              event.preventDefault();
              onCreateBooking();
            },
          },
          el('label', null, __('Room', 'stayhere-resorts'),
            el(
              'select',
              {
                value: manualForm.room_id || '',
                required: true,
                onChange: (event) => setManualForm({ ...manualForm, room_id: event.target.value }),
              },
              el('option', { value: '' }, __('Select a room', 'stayhere-resorts')),
              rooms.map((room) => el('option', { key: room.id, value: room.id }, room.title))
            )
          ),
          el('label', null, __('Check-in', 'stayhere-resorts'),
            el('input', {
              type: 'date',
              value: manualForm.check_in,
              required: true,
              onChange: (event) => setManualForm({ ...manualForm, check_in: event.target.value }),
            })
          ),
          el('label', null, __('Check-out', 'stayhere-resorts'),
            el('input', {
              type: 'date',
              value: manualForm.check_out,
              required: true,
              onChange: (event) => setManualForm({ ...manualForm, check_out: event.target.value }),
            })
          ),
          el('label', null, __('Guests', 'stayhere-resorts'),
            el('input', {
              type: 'number',
              min: 1,
              value: manualForm.guests,
              required: true,
              onChange: (event) => setManualForm({ ...manualForm, guests: event.target.value }),
            })
          ),
          el('label', null, __('Guest name', 'stayhere-resorts'),
            el('input', {
              value: manualForm.full_name,
              required: true,
              onChange: (event) => setManualForm({ ...manualForm, full_name: event.target.value }),
            })
          ),
          el('label', null, __('Guest email', 'stayhere-resorts'),
            el('input', {
              type: 'email',
              value: manualForm.email,
              required: true,
              onChange: (event) => setManualForm({ ...manualForm, email: event.target.value }),
            })
          ),
          el('label', null, __('Total amount (optional)', 'stayhere-resorts'),
            el('input', {
              type: 'number',
              min: 0,
              step: '0.01',
              value: manualForm.total,
              onChange: (event) => setManualForm({ ...manualForm, total: event.target.value }),
            })
          ),
          el('label', null, __('Status', 'stayhere-resorts'),
            el(
              'select',
              {
                value: manualForm.status,
                onChange: (event) => setManualForm({ ...manualForm, status: event.target.value }),
              },
              el('option', { value: 'confirmed' }, __('Confirmed', 'stayhere-resorts')),
              el('option', { value: 'pending' }, __('Pending', 'stayhere-resorts')),
              el('option', { value: 'hold' }, __('On hold', 'stayhere-resorts')),
              el('option', { value: 'cancelled' }, __('Cancelled', 'stayhere-resorts'))
            )
          ),
          el('label', { className: 'full' }, __('Internal note', 'stayhere-resorts'),
            el('textarea', {
              value: manualForm.internal_note,
              rows: 3,
              onChange: (event) => setManualForm({ ...manualForm, internal_note: event.target.value }),
            })
          ),
          el('label', { className: 'full' }, __('Payment note (optional)', 'stayhere-resorts'),
            el('textarea', {
              value: manualForm.payment_note,
              rows: 2,
              onChange: (event) => setManualForm({ ...manualForm, payment_note: event.target.value }),
            })
          ),
          el('button', { className: 'stayhere-primary', type: 'submit' }, __('Create reservation', 'stayhere-resorts'))
        )
      ),
      el(
        'section',
        { className: 'stayhere-panel' },
        el('h2', null, __('Record a payment', 'stayhere-resorts')),
        el('p', { className: 'muted' }, __('Log cash, check, or manual card transactions so balances stay accurate.', 'stayhere-resorts')),
        el(
          'form',
          {
            className: 'stayhere-form stayhere-form--grid',
            onSubmit: (event) => {
              event.preventDefault();
              onRecordPayment();
            },
          },
          el('label', { className: 'full' }, __('Reservation', 'stayhere-resorts'),
            el(
              'select',
              {
                value: paymentForm.booking_id || '',
                required: true,
                onChange: (event) => setPaymentForm({ ...paymentForm, booking_id: event.target.value }),
              },
              el('option', { value: '' }, __('Select a booking', 'stayhere-resorts')),
              bookings.map((booking) =>
                el(
                  'option',
                  { key: booking.id, value: booking.id },
                  `${booking.room} • ${booking.customer?.name || ''} (${booking.start})`
                )
              )
            )
          ),
          el('label', null, __('Amount', 'stayhere-resorts'),
            el('input', {
              type: 'number',
              min: 0,
              step: '0.01',
              value: paymentForm.amount,
              required: true,
              onChange: (event) => setPaymentForm({ ...paymentForm, amount: event.target.value }),
            })
          ),
          el('label', null, __('Method', 'stayhere-resorts'),
            el(
              'select',
              {
                value: paymentForm.method,
                required: true,
                onChange: (event) => setPaymentForm({ ...paymentForm, method: event.target.value }),
              },
              el('option', { value: 'cash' }, __('Cash', 'stayhere-resorts')),
              el('option', { value: 'card' }, __('Card', 'stayhere-resorts')),
              el('option', { value: 'check' }, __('Check', 'stayhere-resorts')),
              el('option', { value: 'other' }, __('Other', 'stayhere-resorts'))
            )
          ),
          el('label', null, __('Paid on', 'stayhere-resorts'),
            el('input', {
              type: 'date',
              value: paymentForm.paid_at,
              onChange: (event) => setPaymentForm({ ...paymentForm, paid_at: event.target.value }),
            })
          ),
          el('label', { className: 'full' }, __('Notes', 'stayhere-resorts'),
            el('textarea', {
              value: paymentForm.note,
              rows: 2,
              onChange: (event) => setPaymentForm({ ...paymentForm, note: event.target.value }),
            })
          ),
          el('button', { className: 'stayhere-primary', type: 'submit' }, __('Log payment', 'stayhere-resorts'))
        )
      )
    );

  const PaymentsTab = ({ keys, setKeys, onSave, saving }) => {
    const currentStripeMode = keys.stripe_mode || 'live';
    const currentPaypalMode = keys.paypal_mode || 'live';

    const updateMode = (provider, value) => {
      setKeys({ ...keys, [`${provider}_mode`]: value });
    };

    return el(
      'section',
      { className: 'stayhere-panel stayhere-payments' },
      el('h2', null, __('Payments & payouts', 'stayhere-resorts')),
      el('p', { className: 'muted' }, __('Store both live and sandbox credentials and toggle modes with one click.', 'stayhere-resorts')),
      el(
        'form',
        {
          className: 'stayhere-form stayhere-form--grid stayhere-payments-grid',
          onSubmit: (event) => {
            event.preventDefault();
            onSave();
          },
        },
        el('fieldset', { className: 'stayhere-payments-section' },
          el('legend', null, __('Stripe', 'stayhere-resorts')),
          el('div', { className: 'stayhere-toggle-group' },
            el('span', null, __('Mode', 'stayhere-resorts')),
            el(
              'div',
              { className: 'stayhere-toggle-buttons' },
              el(
                'button',
                {
                  type: 'button',
                  className: currentStripeMode === 'live' ? 'active' : '',
                  onClick: () => updateMode('stripe', 'live'),
                },
                __('Live', 'stayhere-resorts')
              ),
              el(
                'button',
                {
                  type: 'button',
                  className: currentStripeMode === 'sandbox' ? 'active' : '',
                  onClick: () => updateMode('stripe', 'sandbox'),
                },
                __('Sandbox', 'stayhere-resorts')
              )
            )
          ),
          el('label', null, __('Live publishable key', 'stayhere-resorts'),
            el('input', {
              value: keys.stripe_public || '',
              onChange: (event) => setKeys({ ...keys, stripe_public: event.target.value }),
            })
          ),
          el('label', null, __('Live secret key', 'stayhere-resorts'),
            el('input', {
              value: keys.stripe_secret || '',
              onChange: (event) => setKeys({ ...keys, stripe_secret: event.target.value }),
            })
          ),
          el('label', null, __('Sandbox publishable key', 'stayhere-resorts'),
            el('input', {
              value: keys.stripe_public_sandbox || '',
              onChange: (event) => setKeys({ ...keys, stripe_public_sandbox: event.target.value }),
            })
          ),
          el('label', null, __('Sandbox secret key', 'stayhere-resorts'),
            el('input', {
              value: keys.stripe_secret_sandbox || '',
              onChange: (event) => setKeys({ ...keys, stripe_secret_sandbox: event.target.value }),
            })
          )
        ),
        el('fieldset', { className: 'stayhere-payments-section' },
          el('legend', null, __('PayPal', 'stayhere-resorts')),
          el('div', { className: 'stayhere-toggle-group' },
            el('span', null, __('Mode', 'stayhere-resorts')),
            el(
              'div',
              { className: 'stayhere-toggle-buttons' },
              el(
                'button',
                {
                  type: 'button',
                  className: currentPaypalMode === 'live' ? 'active' : '',
                  onClick: () => updateMode('paypal', 'live'),
                },
                __('Live', 'stayhere-resorts')
              ),
              el(
                'button',
                {
                  type: 'button',
                  className: currentPaypalMode === 'sandbox' ? 'active' : '',
                  onClick: () => updateMode('paypal', 'sandbox'),
                },
                __('Sandbox', 'stayhere-resorts')
              )
            )
          ),
          el('label', null, __('Live client ID', 'stayhere-resorts'),
            el('input', {
              value: keys.paypal_client || '',
              onChange: (event) => setKeys({ ...keys, paypal_client: event.target.value }),
            })
          ),
          el('label', null, __('Live secret', 'stayhere-resorts'),
            el('input', {
              value: keys.paypal_secret || '',
              onChange: (event) => setKeys({ ...keys, paypal_secret: event.target.value }),
            })
          ),
          el('label', null, __('Sandbox client ID', 'stayhere-resorts'),
            el('input', {
              value: keys.paypal_client_sandbox || '',
              onChange: (event) => setKeys({ ...keys, paypal_client_sandbox: event.target.value }),
            })
          ),
          el('label', null, __('Sandbox secret', 'stayhere-resorts'),
            el('input', {
              value: keys.paypal_secret_sandbox || '',
              onChange: (event) => setKeys({ ...keys, paypal_secret_sandbox: event.target.value }),
            })
          )
        ),
        el(
          'button',
          { className: 'stayhere-primary stayhere-payments-submit', type: 'submit', disabled: saving },
          saving ? __('Saving…', 'stayhere-resorts') : __('Save payment settings', 'stayhere-resorts')
        )
      )
    );
  };

  const AnalyticsTab = ({ analytics }) => {
    const chartRef = useRef(null);
    const chartInstance = useRef(null);

    useEffect(() => {
      if (!chartRef.current || !window.Chart) {
        return;
      }

      const ctx = chartRef.current.getContext('2d');

      if (chartInstance.current) {
        chartInstance.current.destroy();
        chartInstance.current = null;
      }

      chartInstance.current = new window.Chart(ctx, {
        type: 'bar',
        data: {
          labels: analytics.labels || [],
          datasets: [
            {
              label: __('Bookings', 'stayhere-resorts'),
              data: analytics.bookings || [],
              backgroundColor: 'rgba(46, 143, 237, 0.6)',
              borderColor: 'rgba(46, 143, 237, 1)',
              borderWidth: 1,
              yAxisID: 'y',
            },
            {
              label: __('Revenue', 'stayhere-resorts'),
              data: analytics.revenue || [],
              type: 'line',
              backgroundColor: 'rgba(35, 189, 184, 0.35)',
              borderColor: 'rgba(35, 189, 184, 1)',
              borderWidth: 3,
              tension: 0.4,
              fill: false,
              yAxisID: 'y1',
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            y: {
              beginAtZero: true,
              title: { display: true, text: __('Bookings', 'stayhere-resorts') },
            },
            y1: {
              beginAtZero: true,
              position: 'right',
              grid: { drawOnChartArea: false },
              title: { display: true, text: __('Revenue (USD)', 'stayhere-resorts') },
            },
          },
        },
      });

      return () => {
        if (chartInstance.current) {
          chartInstance.current.destroy();
          chartInstance.current = null;
        }
      };
    }, [analytics]);

    return el(
      'section',
      { className: 'stayhere-panel stayhere-analytics' },
      el('h2', null, __('Analytics', 'stayhere-resorts')),
      el('p', { className: 'muted' }, __('Always-on insights populate even before your first booking, so you can forecast at a glance.', 'stayhere-resorts')),
      el('div', { className: 'stayhere-chart' }, el('canvas', { ref: chartRef }))
    );
  };

  const Toast = ({ title, message, tone, onDismiss }) =>
    el(
      'div',
      { className: `stayhere-toast stayhere-toast--${tone || 'success'}` },
      el(
        'div',
        { className: 'stayhere-toast__content' },
        title ? el('strong', null, title) : null,
        typeof message === 'string' ? el('span', null, message) : message
      ),
      el(
        'button',
        {
          type: 'button',
          onClick: onDismiss,
          'aria-label': __('Dismiss notification', 'stayhere-resorts'),
        },
        '×'
      )
    );

  const DashboardApp = () => {
    const [resort, setResort] = useState(null);
    const [resortForm, setResortForm] = useState({
      title: '',
      description: '',
      location: '',
      amenities: '',
      hero_image: '',
      gallery: [],
    });
    const [rooms, setRooms] = useState([]);
    const [roomForm, setRoomForm] = useState({
      id: null,
      title: '',
      description: '',
      price: '',
      capacity: '',
      amenities: [],
      gallery: [],
    });
    const [bookings, setBookings] = useState([]);
    const [blocks, setBlocks] = useState([]);
    const [analytics, setAnalytics] = useState({ labels: [], bookings: [], revenue: [] });
    const [paymentKeys, setPaymentKeys] = useState({ stripe_mode: 'live', paypal_mode: 'live' });
    const [manualForm, setManualForm] = useState({
      room_id: '',
      check_in: '',
      check_out: '',
      guests: 1,
      full_name: '',
      email: '',
      total: '',
      status: 'confirmed',
      payment_note: '',
      internal_note: '',
    });
    const [paymentForm, setPaymentForm] = useState({
      booking_id: '',
      amount: '',
      method: 'cash',
      note: '',
      paid_at: '',
    });
    const [blockForm, setBlockForm] = useState({ room_id: '', start: '', end: '', reason: '' });
    const [activeTab, setActiveTab] = useState('overview');
    const [savingResort, setSavingResort] = useState(false);
    const [savingPayments, setSavingPayments] = useState(false);
    const [toast, setToast] = useState(null);
    const toastTimer = useRef(null);

    useEffect(() => {
      const allowedTabs = TABS.map((tab) => tab.id);
      const handleExternalTab = (event) => {
        if (!event || !event.detail || !event.detail.tab) {
          return;
        }
        const requestedTab = event.detail.tab;
        if (!allowedTabs.includes(requestedTab)) {
          return;
        }
        setActiveTab((current) => (current === requestedTab ? current : requestedTab));
      };

      document.addEventListener('stayhere:set-tab', handleExternalTab);
      return () => document.removeEventListener('stayhere:set-tab', handleExternalTab);
    }, []);

    useEffect(() => {
      document.dispatchEvent(new CustomEvent('stayhere:tab-changed', { detail: { tab: activeTab } }));
    }, [activeTab]);

    const notify = useCallback((input, fallbackTone = 'success') => {
      const payload =
        typeof input === 'object' && input !== null
          ? {
              title: input.title || null,
              message: input.message || '',
              tone: input.tone || fallbackTone || 'success',
            }
          : { title: null, message: input, tone: fallbackTone || 'success' };

      window.clearTimeout(toastTimer.current);
      setToast(payload);
      toastTimer.current = window.setTimeout(() => setToast(null), 5000);
    }, []);

    useEffect(() => () => window.clearTimeout(toastTimer.current), []);

    const fetchResort = useCallback(() => {
      apiFetch({ path: '/resort/v1/resort' })
        .then((response) => {
          if (!response || !response.id) {
            setResort(null);
            return;
          }
          setResort(response);
          setResortForm({
            title: response.title || '',
            description: response.description || '',
            location: response.location || '',
            amenities: (response.amenities || []).join(', '),
            hero_image: response.hero_image || '',
            gallery: response.gallery || [],
          });
        })
        .catch(() => {});
    }, []);

    const fetchRooms = useCallback(() => {
      apiFetch({ path: '/resort/v1/rooms' })
        .then((response) => setRooms(response || []))
        .catch(() => setRooms([]));
    }, []);

    const fetchBookings = useCallback(() => {
      apiFetch({ path: '/resort/v1/bookings' })
        .then((response) => {
          if (!response) {
            setBookings([]);
            setBlocks([]);
            return;
          }
          setBookings(response.bookings || []);
          setBlocks(response.blocks || []);
        })
        .catch(() => {
          setBookings([]);
          setBlocks([]);
        });
    }, []);

    const fetchAnalytics = useCallback(() => {
      apiFetch({ path: '/resort/v1/analytics' })
        .then((response) => setAnalytics(response || { labels: [], bookings: [], revenue: [] }))
        .catch(() => setAnalytics({ labels: [], bookings: [], revenue: [] }));
    }, []);

    const fetchPaymentKeys = useCallback(() => {
      apiFetch({ path: '/resort/v1/payment-keys' })
        .then((response) => setPaymentKeys(response || { stripe_mode: 'live', paypal_mode: 'live' }))
        .catch(() => setPaymentKeys({ stripe_mode: 'live', paypal_mode: 'live' }));
    }, []);

    useEffect(() => {
      fetchResort();
      fetchRooms();
      fetchBookings();
      fetchAnalytics();
      fetchPaymentKeys();
    }, [fetchResort, fetchRooms, fetchBookings, fetchAnalytics, fetchPaymentKeys]);

    useEffect(() => {
      if (activeTab === 'calendar' || activeTab === 'manual') {
        fetchBookings();
      }
      if (activeTab === 'analytics') {
        fetchAnalytics();
      }
    }, [activeTab, fetchBookings, fetchAnalytics]);

    const handleSaveResort = useCallback(() => {
      setSavingResort(true);
      apiFetch({
        path: '/resort/v1/resort',
        method: 'POST',
        data: {
          title: resortForm.title,
          description: resortForm.description,
          location: resortForm.location,
          amenities: resortForm.amenities
            .split(',')
            .map((item) => item.trim())
            .filter(Boolean),
          hero_image: resortForm.hero_image,
          gallery: resortForm.gallery,
        },
      })
        .then((response) => {
          setResort(response);
          notify(__('Resort profile saved.', 'stayhere-resorts'));
        })
        .catch(() => notify(__('We could not save the resort.', 'stayhere-resorts'), 'error'))
        .finally(() => setSavingResort(false));
    }, [resortForm, notify]);

    const handleSaveRoom = useCallback(() => {
      if (!resort) {
        notify(__('Create your resort profile first.', 'stayhere-resorts'), 'error');
        return;
      }

      const payload = {
        title: roomForm.title,
        description: roomForm.description,
        price: parseFloat(roomForm.price || 0),
        capacity: parseInt(roomForm.capacity || 0, 10),
        amenities: roomForm.amenities || [],
        images: roomForm.gallery || [],
        gallery: roomForm.gallery || [],
      };

      const request = roomForm.id
        ? apiFetch({ path: `/resort/v1/rooms/${roomForm.id}`, method: 'POST', data: payload })
        : apiFetch({ path: '/resort/v1/rooms', method: 'POST', data: payload });

      request
        .then(() => {
          setRoomForm({
            id: null,
            title: '',
            description: '',
            price: '',
            capacity: '',
            amenities: [],
            gallery: [],
          });
          fetchRooms();
          notify(__('Room saved.', 'stayhere-resorts'));
        })
        .catch(() => notify(__('We could not save the room.', 'stayhere-resorts'), 'error'));
    }, [resort, roomForm, fetchRooms, notify]);

    const handleDeleteRoom = useCallback(
      (id) => {
        if (!window.confirm(__('Delete this room?', 'stayhere-resorts'))) {
          return;
        }
        apiFetch({ path: `/resort/v1/rooms/${id}`, method: 'DELETE' })
          .then(() => {
            fetchRooms();
            notify(__('Room removed.', 'stayhere-resorts'));
          })
          .catch(() => notify(__('We could not delete the room.', 'stayhere-resorts'), 'error'));
      },
      [fetchRooms, notify]
    );

    const handleCreateManualBooking = useCallback(() => {
      apiFetch({
        path: '/resort/v1/bookings',
        method: 'POST',
        data: {
          room_id: parseInt(manualForm.room_id, 10),
          check_in: manualForm.check_in,
          check_out: manualForm.check_out,
          guests: parseInt(manualForm.guests, 10),
          full_name: manualForm.full_name,
          email: manualForm.email,
          total: manualForm.total ? parseFloat(manualForm.total) : undefined,
          status: manualForm.status,
          payment_note: manualForm.payment_note,
          internal_note: manualForm.internal_note,
        },
      })
        .then(() => {
          setManualForm({
            room_id: '',
            check_in: '',
            check_out: '',
            guests: 1,
            full_name: '',
            email: '',
            total: '',
            status: 'confirmed',
            payment_note: '',
            internal_note: '',
          });
          fetchBookings();
          notify(__('Manual reservation created.', 'stayhere-resorts'));
        })
        .catch((error) => {
          const message = error?.message || __('We could not create that reservation.', 'stayhere-resorts');
          notify(message, 'error');
        });
    }, [manualForm, fetchBookings, notify]);

    const handleRecordManualPayment = useCallback(() => {
      if (!paymentForm.booking_id) {
        notify(__('Select a reservation to update.', 'stayhere-resorts'), 'error');
        return;
      }

      apiFetch({
        path: `/resort/v1/bookings/${paymentForm.booking_id}/payments`,
        method: 'POST',
        data: {
          booking_id: parseInt(paymentForm.booking_id, 10),
          amount: parseFloat(paymentForm.amount || 0),
          method: paymentForm.method,
          note: paymentForm.note,
          paid_at: paymentForm.paid_at,
        },
      })
        .then(() => {
          setPaymentForm({ booking_id: '', amount: '', method: 'cash', note: '', paid_at: '' });
          fetchBookings();
          notify(__('Payment recorded.', 'stayhere-resorts'));
        })
        .catch(() => notify(__('We could not record that payment.', 'stayhere-resorts'), 'error'));
    }, [paymentForm, fetchBookings, notify]);

    const handleCreateBlock = useCallback(() => {
      apiFetch({
        path: '/resort/v1/blocks',
        method: 'POST',
        data: {
          room_id: parseInt(blockForm.room_id, 10),
          start: blockForm.start,
          end: blockForm.end,
          reason: blockForm.reason,
        },
      })
        .then(() => {
          setBlockForm({ room_id: '', start: '', end: '', reason: '' });
          fetchBookings();
          notify(__('Block created.', 'stayhere-resorts'));
        })
        .catch((error) => {
          const message = error?.message || __('We could not create that block.', 'stayhere-resorts');
          notify(message, 'error');
        });
    }, [blockForm, fetchBookings, notify]);

    const handleDeleteBlock = useCallback(
      (id) => {
        apiFetch({ path: `/resort/v1/blocks/${id}`, method: 'DELETE' })
          .then(() => {
            fetchBookings();
            notify(__('Block removed.', 'stayhere-resorts'));
          })
          .catch(() => notify(__('We could not remove that block.', 'stayhere-resorts'), 'error'));
      },
      [fetchBookings, notify]
    );

    const handleSavePayments = useCallback(() => {
      setSavingPayments(true);
      apiFetch({ path: '/resort/v1/payment-keys', method: 'POST', data: paymentKeys })
        .then(() => notify(__('Payment settings saved.', 'stayhere-resorts')))
        .catch(() => notify(__('We could not save payment settings.', 'stayhere-resorts'), 'error'))
        .finally(() => setSavingPayments(false));
    }, [paymentKeys, notify]);

    return el(
      'div',
      { className: 'stayhere-shell' },
      el(
        'header',
        null,
        el('h1', null, data.strings?.dashboardTitle || __('StayHere Resort Dashboard', 'stayhere-resorts')),
        resort ? el('p', { className: 'muted' }, `${resort.title} • ${resort.location}`) : null
      ),
      el(
        'nav',
        { className: 'stayhere-nav' },
        TABS.map((tab) =>
          el(TabButton, {
            key: tab.id,
            id: tab.id,
            label: tab.label,
            active: activeTab === tab.id,
            onClick: setActiveTab,
          })
        )
      ),
      toast
        ? el(Toast, {
            message: toast.message,
            tone: toast.tone,
            onDismiss: () => setToast(null),
          })
        : null,
      el('main', { className: 'stayhere-main' },
        activeTab === 'overview' && el(OverviewTab, { resort, rooms, bookings, analytics }),
        activeTab === 'resort' &&
          el(ResortProfileTab, {
            form: resortForm,
            setForm: setResortForm,
            onSubmit: handleSaveResort,
            saving: savingResort,
          }),
        activeTab === 'rooms' &&
          el(RoomsTab, {
            resort,
            rooms,
            roomForm,
            setRoomForm,
            onSave: handleSaveRoom,
            onDelete: handleDeleteRoom,
            notify,
          }),
        activeTab === 'calendar' && el(CalendarTab, { bookings, blocks }),
        activeTab === 'blocks' &&
          el(BlocksTab, {
            rooms,
            blocks,
            blockForm,
            setBlockForm,
            onCreate: handleCreateBlock,
            onDelete: handleDeleteBlock,
          }),
        activeTab === 'manual' &&
          el(ManualReservationsTab, {
            rooms,
            bookings,
            manualForm,
            setManualForm,
            paymentForm,
            setPaymentForm,
            onCreateBooking: handleCreateManualBooking,
            onRecordPayment: handleRecordManualPayment,
          }),
        activeTab === 'payments' &&
          el(PaymentsTab, {
            keys: paymentKeys,
            setKeys: setPaymentKeys,
            onSave: handleSavePayments,
            saving: savingPayments,
          }),
        activeTab === 'analytics' && el(AnalyticsTab, { analytics })
      )
    );
  };

  const root = document.getElementById('resort-dashboard-app');
  if (root) {
    wp.element.render(el(DashboardApp, null), root);
  }
})(window.wp, window.StayHereDashboard || {});