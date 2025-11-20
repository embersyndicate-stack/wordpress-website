(function (wp, data) {
  if (!wp || !wp.element || !wp.apiFetch) {
    return;
  }

  const { createElement: el, Fragment, useEffect, useMemo, useState } = wp.element;
  const apiFetch = wp.apiFetch;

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

  const Gallery = ({ images }) => {
    const [index, setIndex] = useState(0);

    if (!images || images.length === 0) {
      return el('div', { className: 'stayhere-gallery stayhere-gallery--empty' }, '📷');
    }

    const next = () => setIndex((prev) => (prev + 1) % images.length);
    const prev = () => setIndex((prev) => (prev - 1 + images.length) % images.length);

    return el(
      'div',
      { className: 'stayhere-gallery' },
      el('img', { src: images[index], alt: '', loading: 'lazy' }),
      images.length > 1 &&
        el(
          Fragment,
          null,
          el(
            'button',
            { className: 'stayhere-gallery-control prev', type: 'button', onClick: prev },
            '‹'
          ),
          el(
            'button',
            { className: 'stayhere-gallery-control next', type: 'button', onClick: next },
            '›'
          ),
          el(
            'div',
            { className: 'stayhere-gallery-dots' },
            images.map((image, idx) =>
              el('button', {
                key: image,
                type: 'button',
                className: idx === index ? 'active' : '',
                onClick: () => setIndex(idx),
                'aria-label': `Go to slide ${idx + 1}`,
              })
            )
          )
        )
    );
  };

  const SearchPanel = ({ search, setSearch, onSubmit }) =>
    el(
      'form',
      {
        className: 'stayhere-search',
        onSubmit: (event) => {
          event.preventDefault();
          onSubmit();
        },
      },
      el('div', { className: 'stayhere-field' },
        el('label', null, 'Destination'),
        el('input', {
          value: search.location,
          onChange: (event) => setSearch({ ...search, location: event.target.value }),
          placeholder: 'City, landmark, or keyword',
        })
      ),
      el('div', { className: 'stayhere-field stayhere-dates' },
        el('div', null,
          el('label', null, 'Check-in'),
          el('input', {
            type: 'date',
            value: search.check_in,
            onChange: (event) => setSearch({ ...search, check_in: event.target.value }),
          })
        ),
        el('div', null,
          el('label', null, 'Check-out'),
          el('input', {
            type: 'date',
            value: search.check_out,
            onChange: (event) => setSearch({ ...search, check_out: event.target.value }),
          })
        )
      ),
      el('div', { className: 'stayhere-field' },
        el('label', null, 'Guests'),
        el('input', {
          type: 'number',
          min: 1,
          value: search.guests,
          onChange: (event) => setSearch({ ...search, guests: event.target.value }),
        })
      ),
      el('div', { className: 'stayhere-field' },
        el('label', null, 'Max nightly rate'),
        el('input', {
          type: 'number',
          min: 0,
          placeholder: 'Any',
          value: search.max_price,
          onChange: (event) => setSearch({ ...search, max_price: event.target.value }),
        })
      ),
      el('button', { type: 'submit', className: 'stayhere-search-button' }, 'Search availability')
    );

  const ResortCard = ({ resort, onViewRooms }) =>
    el(
      'article',
      { className: 'stayhere-resort-card' },
      el(Gallery, { images: resort.gallery && resort.gallery.length ? resort.gallery : [resort.hero_image].filter(Boolean) }),
      el('div', { className: 'stayhere-resort-content' },
        el('h2', null, resort.title),
        el('p', { className: 'stayhere-location' }, `📍 ${resort.location}`),
        el('div', { className: 'stayhere-resort-description', dangerouslySetInnerHTML: { __html: resort.description } }),
        resort.amenities && resort.amenities.length
          ? el('div', { className: 'stayhere-pill-row' }, resort.amenities.slice(0, 6).map((item) => el('span', { key: item }, item)))
          : null,
        el(
          'div',
          { className: 'stayhere-resort-actions' },
          el(
            'button',
            {
              type: 'button',
              onClick: () => onViewRooms(resort.id),
            },
            'View rooms'
          )
        )
      )
    );

  const RoomCard = ({ resort, room, onSelect }) =>
    el(
      'article',
      { className: 'stayhere-room-card' },
      el(Gallery, { images: room.gallery && room.gallery.length ? room.gallery : room.images }),
      el('div', { className: 'stayhere-room-content' },
        el('h3', null, room.title),
        el('p', { className: 'stayhere-room-resort' }, `${resort.title} • ${resort.location}`),
        el('p', null, room.description ? room.description.substring(0, 160) + '…' : ''),
        el('div', { className: 'stayhere-room-meta' },
          el('span', null, `💤 Sleeps ${room.capacity}`),
          el('span', null, `💰 ${formatCurrency(room.price)} / night`)
        ),
        room.amenities && room.amenities.length
          ? el('div', { className: 'stayhere-pill-row' }, room.amenities.slice(0, 5).map((item) => el('span', { key: item }, item)))
          : null,
        el(
          'button',
          { type: 'button', onClick: () => onSelect(resort, room) },
          'Book this room'
        )
      )
    );

  const CheckoutPanel = ({ resort, room, form, setForm, onSubmit, busy, feedback }) => {
    const disabled = !room || busy;

    const paymentSummary = useMemo(() => {
      if (!resort || !resort.payments) {
        return '';
      }
      const providers = [];
      if (resort.payments.stripe?.public_key) {
        providers.push(`Stripe (${resort.payments.stripe.mode})`);
      }
      if (resort.payments.paypal?.client_id) {
        providers.push(`PayPal (${resort.payments.paypal.mode})`);
      }
      return providers.join(' • ');
    }, [resort]);

    return el(
      'aside',
      { className: 'stayhere-checkout' },
      el('h2', null, room ? `Reserve ${room.title}` : 'Start with a search'),
      room
        ? el('p', null, `You selected ${room.title} at ${resort.title}. ${formatCurrency(room.price)} per night.`)
        : el('p', { className: 'muted' }, 'Use the filters to explore rooms across every resort.'),
      paymentSummary && el('p', { className: 'stayhere-payment-summary' }, `Payment methods: ${paymentSummary}`),
      el(
        'form',
        {
          onSubmit: (event) => {
            event.preventDefault();
            if (disabled) {
              return;
            }
            onSubmit();
          },
        },
        el('label', null, 'Check-in',
          el('input', {
            type: 'date',
            value: form.check_in,
            onChange: (event) => setForm({ ...form, check_in: event.target.value }),
            required: true,
          })
        ),
        el('label', null, 'Check-out',
          el('input', {
            type: 'date',
            value: form.check_out,
            onChange: (event) => setForm({ ...form, check_out: event.target.value }),
            required: true,
          })
        ),
        el('label', null, 'Guests',
          el('input', {
            type: 'number',
            min: 1,
            value: form.guests,
            onChange: (event) => setForm({ ...form, guests: event.target.value }),
            required: true,
          })
        ),
        el('label', null, 'Full name',
          el('input', {
            value: form.full_name,
            onChange: (event) => setForm({ ...form, full_name: event.target.value }),
            required: true,
          })
        ),
        el('label', null, 'Email',
          el('input', {
            type: 'email',
            value: form.email,
            onChange: (event) => setForm({ ...form, email: event.target.value }),
            required: true,
          })
        ),
        el(
          'button',
          { type: 'submit', disabled, className: 'stayhere-book-button' },
          busy ? 'Booking…' : data.strings?.bookButton || 'Book your stay'
        ),
        feedback.message &&
          el(
            'div',
            { className: 'stayhere-feedback ' + (feedback.type || 'success') },
            feedback.message
          )
      )
    );
  };

  const StayHereApp = () => {
    const [resorts, setResorts] = useState([]);
    const [search, setSearch] = useState({ location: '', check_in: '', check_out: '', guests: 1, max_price: '' });
    const [activeView, setActiveView] = useState('rooms');
    const [selected, setSelected] = useState({ resort: null, room: null });
    const [form, setForm] = useState({ check_in: '', check_out: '', guests: 1, full_name: '', email: '' });
    const [feedback, setFeedback] = useState({ message: '', type: 'success' });
    const [busy, setBusy] = useState(false);

    useEffect(() => {
      apiFetch({ path: '/resort/v1/public/resorts' })
        .then((response) => setResorts(response || []))
        .catch(() => setResorts([]));
    }, []);

    const allRooms = useMemo(() => {
      const rooms = [];
      resorts.forEach((resort) => {
        (resort.rooms || []).forEach((room) => {
          rooms.push({ resort, room });
        });
      });
      return rooms;
    }, [resorts]);

    const filteredRooms = useMemo(() => {
      return allRooms.filter(({ resort, room }) => {
        if (search.location) {
          const locationMatch = `${resort.title} ${resort.location}`.toLowerCase();
          if (!locationMatch.includes(search.location.toLowerCase())) {
            return false;
          }
        }
        if (search.guests && Number(search.guests) > Number(room.capacity || 0)) {
          return false;
        }
        if (search.max_price && Number(room.price) > Number(search.max_price)) {
          return false;
        }
        return true;
      });
    }, [allRooms, search]);

    const filteredResorts = useMemo(() => {
      if (!search.location) {
        return resorts;
      }
      return resorts.filter((resort) => {
        const haystack = `${resort.title} ${resort.location} ${(resort.amenities || []).join(' ')}`.toLowerCase();
        return haystack.includes(search.location.toLowerCase());
      });
    }, [resorts, search.location]);

    const handleSearch = () => {
      // Reset active selection when filters change
      setSelected({ resort: null, room: null });
      setActiveView(filteredRooms.length ? 'rooms' : 'resorts');
    };

    const handleSelectRoom = (resort, room) => {
      setSelected({ resort, room });
      setForm((prev) => ({
        ...prev,
        check_in: search.check_in || prev.check_in,
        check_out: search.check_out || prev.check_out,
        guests: search.guests || prev.guests,
      }));
    };

    const handleViewRooms = (resortId) => {
      setActiveView('rooms');
      window.scrollTo({ top: 0, behavior: 'smooth' });
      const match = filteredRooms.find(({ resort }) => resort.id === resortId);
      if (match) {
        handleSelectRoom(match.resort, match.room);
      }
    };

    const handleBooking = () => {
      if (!selected.room) {
        return;
      }

      setBusy(true);
      setFeedback({ message: '', type: 'success' });

      apiFetch({
        path: '/resort/v1/public/checkout',
        method: 'POST',
        data: {
          room_id: selected.room.id,
          check_in: form.check_in,
          check_out: form.check_out,
          guests: parseInt(form.guests || 1, 10),
          full_name: form.full_name,
          email: form.email,
        },
      })
        .then(() => {
          setFeedback({
            message: data.strings?.success || 'Reservation confirmed! Please check your email for next steps.',
            type: 'success',
          });
          setForm({ check_in: '', check_out: '', guests: 1, full_name: '', email: '' });
        })
        .catch(() =>
          setFeedback({
            message: data.strings?.error || 'We could not complete that reservation. Please check the details and try again.',
            type: 'error',
          })
        )
        .finally(() => setBusy(false));
    };

    return el(
      'div',
      { className: 'stayhere-app' },
      el('header', { className: 'stayhere-hero' },
        el('h1', null, data.strings?.title || 'Stay Here'),
        el('p', null, 'Discover curated lakefront cabins and family-friendly escapes managed by locals.'),
        el(SearchPanel, { search, setSearch, onSubmit: handleSearch }),
        el(
          'div',
          { className: 'stayhere-view-toggle' },
          el('button', {
            type: 'button',
            className: activeView === 'rooms' ? 'active' : '',
            onClick: () => setActiveView('rooms'),
          }, `Rooms (${filteredRooms.length})`),
          el('button', {
            type: 'button',
            className: activeView === 'resorts' ? 'active' : '',
            onClick: () => setActiveView('resorts'),
          }, `Resorts (${filteredResorts.length})`)
        )
      ),
      el('div', { className: 'stayhere-content' },
        el('section', { className: 'stayhere-results' },
          activeView === 'rooms'
            ? filteredRooms.length
              ? filteredRooms.map(({ resort, room }) => el(RoomCard, { key: room.id, resort, room, onSelect: handleSelectRoom }))
              : el('p', { className: 'muted' }, 'No rooms match your filters. Try broadening your search.')
            : filteredResorts.length
              ? filteredResorts.map((resort) => el(ResortCard, { key: resort.id, resort, onViewRooms: handleViewRooms }))
              : el('p', { className: 'muted' }, 'No resorts match your filters yet. Check back soon!')
        ),
        el(CheckoutPanel, {
          resort: selected.resort,
          room: selected.room,
          form,
          setForm,
          onSubmit: handleBooking,
          busy,
          feedback,
        })
      )
    );
  };

  const root = document.getElementById('stay-here-front');
  if (root) {
    wp.element.render(el(StayHereApp), root);
  }
})(window.wp, window.StayHereCheckout || {});
