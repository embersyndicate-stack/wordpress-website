(function (wp, config) {
    if (!wp || !config) {
        return;
    }

    const {
        createElement: el,
        Fragment,
        useEffect,
        useMemo,
        useRef,
        useState,
    } = wp.element;

    const apiFetch = wp.apiFetch;

    if (apiFetch && apiFetch.use) {
        if (config.nonce) {
            apiFetch.use(apiFetch.createNonceMiddleware(config.nonce));
        }
        if (config.root) {
            apiFetch.use(apiFetch.createRootURLMiddleware(config.root.replace(/\/$/, '')));
        }
    }

    const withNamespace = (path) => {
        const cleaned = path.startsWith('/') ? path : `/${path}`;
        return `${config.namespace}${cleaned}`;
    };

    const apiRequest = (options) =>
        apiFetch({
            ...options,
            path: withNamespace(options.path || ''),
        });

    const numberFormat = (value) => {
        const number = Number(value || 0);
        return Number.isNaN(number) ? '0' : number.toLocaleString();
    };

    const formatDate = (value) => {
        if (!value) {
            return '';
        }

        const parsed = new Date(`${value}${value.endsWith('Z') ? '' : 'Z'}`);
        if (Number.isNaN(parsed.getTime())) {
            return value;
        }

        return parsed.toLocaleString();
    };

    const AdminApp = () => {
        const [links, setLinks] = useState([]);
        const [searchTerm, setSearchTerm] = useState('');
        const [message, setMessage] = useState(null);
        const [error, setError] = useState(null);
        const [loading, setLoading] = useState(false);
        const [selectedLink, setSelectedLink] = useState(null);
        const [analytics, setAnalytics] = useState(null);
        const [analyticsLoading, setAnalyticsLoading] = useState(false);
        const [editingLink, setEditingLink] = useState(null);
        const [editForm, setEditForm] = useState(null);

        const analyticsChartRef = useRef(null);
        const analyticsChartInstance = useRef(null);

        const showMessage = (text) => {
            setMessage(text);
            window.clearTimeout(showMessage.timeoutId);
            showMessage.timeoutId = window.setTimeout(() => setMessage(null), 3500);
        };

        const showError = (text) => {
            setError(text);
            window.clearTimeout(showError.timeoutId);
            showError.timeoutId = window.setTimeout(() => setError(null), 5000);
        };

        const fetchLinks = () => {
            setLoading(true);
            apiRequest({ path: '/admin/links', method: 'GET' })
                .then((response) => {
                    setLinks(Array.isArray(response) ? response : []);
                })
                .catch((err) => {
                    showError(err && err.message ? err.message : 'Unable to load links.');
                })
                .finally(() => setLoading(false));
        };

        useEffect(() => {
            fetchLinks();
        }, []);

        useEffect(() => {
            if (!analytics || !window.Chart || !analyticsChartRef.current) {
                return () => {};
            }

            if (analyticsChartInstance.current) {
                analyticsChartInstance.current.destroy();
            }

            const context = analyticsChartRef.current.getContext('2d');
            analyticsChartInstance.current = new window.Chart(context, {
                type: 'line',
                data: {
                    labels: (analytics.daily || []).map((item) => item.day),
                    datasets: [
                        {
                            label: config.strings.totalClicks,
                            data: (analytics.daily || []).map((item) => item.total),
                            fill: false,
                            borderColor: '#2271b1',
                            backgroundColor: 'rgba(34, 113, 177, 0.15)',
                            tension: 0.35,
                            pointRadius: 3,
                            pointBackgroundColor: '#1d4ed8',
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (contextPoint) => `${numberFormat(contextPoint.parsed.y)} clicks`,
                            },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: (value) => numberFormat(value),
                            },
                        },
                    },
                },
            });

            return () => {
                if (analyticsChartInstance.current) {
                    analyticsChartInstance.current.destroy();
                    analyticsChartInstance.current = null;
                }
            };
        }, [analytics]);

        const totals = useMemo(() => {
            const totalClicks = links.reduce((total, link) => total + (link.clicks || 0), 0);
            const expired = links.filter((link) => link.is_expired).length;
            const active = links.length - expired;

            return {
                totalLinks: links.length,
                totalClicks,
                active,
                expired,
            };
        }, [links]);

        const filteredLinks = useMemo(() => {
            if (!searchTerm.trim()) {
                return links;
            }

            const term = searchTerm.trim().toLowerCase();
            return links.filter((link) => {
                return (
                    (link.title && link.title.toLowerCase().includes(term)) ||
                    (link.slug && link.slug.toLowerCase().includes(term)) ||
                    (link.short_url && link.short_url.toLowerCase().includes(term)) ||
                    (link.target_url && link.target_url.toLowerCase().includes(term)) ||
                    (link.owner && link.owner.name && link.owner.name.toLowerCase().includes(term))
                );
            });
        }, [links, searchTerm]);

        const copyToClipboard = (value) => {
            if (!value) {
                return;
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(value).then(() => showMessage(config.strings.copied));
            } else {
                const temp = document.createElement('input');
                temp.value = value;
                document.body.appendChild(temp);
                temp.select();
                document.execCommand('copy');
                document.body.removeChild(temp);
                showMessage(config.strings.copied);
            }
        };

        const loadAnalytics = (link) => {
            setSelectedLink(link);
            setAnalytics(null);
            setAnalyticsLoading(true);

            apiRequest({ path: `/links/${link.id}/analytics`, method: 'GET' })
                .then((response) => {
                    setAnalytics(response);
                })
                .catch((err) => {
                    showError(err && err.message ? err.message : 'Unable to load analytics for this link.');
                })
                .finally(() => setAnalyticsLoading(false));
        };

        const handleEdit = (link) => {
            setEditingLink(link);
            setEditForm({
                title: link.title || '',
                target_url: link.target_url || '',
                slug: link.slug || '',
                domain:
                    link.domain ||
                    (Array.isArray(config.settings.domains) && config.settings.domains.length
                        ? config.settings.domains[0]
                        : ''),
            });
        };

        const handleUpdate = (event) => {
            event.preventDefault();
            if (!editingLink || !editForm) {
                return;
            }

            apiRequest({
                path: `/links/${editingLink.id}`,
                method: 'PUT',
                data: editForm,
            })
                .then(() => {
                    showMessage(config.strings.updated);
                    setEditingLink(null);
                    setEditForm(null);
                    fetchLinks();
                })
                .catch((err) => {
                    showError(err && err.message ? err.message : 'Unable to update the link.');
                });
        };

        const handleDelete = (link) => {
            if (!window.confirm(config.strings.confirmDelete)) {
                return;
            }

            apiRequest({ path: `/links/${link.id}`, method: 'DELETE' })
                .then(() => {
                    showMessage(config.strings.deleted);
                    if (selectedLink && selectedLink.id === link.id) {
                        setSelectedLink(null);
                        setAnalytics(null);
                    }
                    fetchLinks();
                })
                .catch((err) => {
                    showError(err && err.message ? err.message : 'Unable to delete the link.');
                });
        };

        const renderStatusBadge = (link) => {
            const classes = ['chamberlink-dashboard__status-badge'];
            let label = config.strings.active;

            if (link.is_expired) {
                classes.push('is-expired');
                label = config.strings.expired;
            }

            return el('span', { className: classes.join(' ') }, label);
        };

        return el(
            Fragment,
            null,
            el(
                'div',
                { className: 'chamberlink-admin-dashboard__notices' },
                message && el('div', { className: 'notice notice-success' }, message),
                error && el('div', { className: 'notice notice-error' }, error)
            ),
            el(
                'section',
                { className: 'chamberlink-admin-dashboard__summary' },
                el(
                    'article',
                    { className: 'chamberlink-admin-dashboard__summary-card' },
                    el('h3', null, config.strings.totalLinks),
                    el('strong', null, numberFormat(totals.totalLinks))
                ),
                el(
                    'article',
                    { className: 'chamberlink-admin-dashboard__summary-card' },
                    el('h3', null, config.strings.totalClicks),
                    el('strong', null, numberFormat(totals.totalClicks))
                ),
                el(
                    'article',
                    { className: 'chamberlink-admin-dashboard__summary-card' },
                    el('h3', null, config.strings.activeLinks),
                    el('strong', null, numberFormat(totals.active))
                ),
                el(
                    'article',
                    { className: 'chamberlink-admin-dashboard__summary-card' },
                    el('h3', null, config.strings.expiredLinks),
                    el('strong', null, numberFormat(totals.expired))
                )
            ),
            el(
                'section',
                { className: 'chamberlink-admin-dashboard__table-card' },
                el(
                    'div',
                    { className: 'chamberlink-admin-dashboard__table-header' },
                    el('h2', null, config.strings.tableHeading),
                    el(
                        'label',
                        { className: 'chamberlink-admin-dashboard__search' },
                        el('span', null, config.strings.searchLabel),
                        el('input', {
                            type: 'search',
                            value: searchTerm,
                            placeholder: config.strings.searchPlaceholder,
                            onChange: (event) => setSearchTerm(event.target.value),
                        })
                    )
                ),
                loading
                    ? el('p', { className: 'chamberlink-admin-dashboard__loading' }, config.strings.loading)
                    : filteredLinks.length
                    ? el(
                          'table',
                          { className: 'chamberlink-admin-dashboard__table' },
                          el(
                              'thead',
                              null,
                              el(
                                  'tr',
                                  null,
                                  el('th', null, config.strings.title),
                                  el('th', null, config.strings.shortUrl),
                                  el('th', null, config.strings.targetHeading),
                                  el('th', null, config.strings.ownerHeading),
                                  el('th', null, config.strings.clicksHeading),
                                  el('th', null, config.strings.statusHeading),
                                  el('th', null, config.strings.actionsHeading)
                              )
                          ),
                          el(
                              'tbody',
                              null,
                              filteredLinks.map((link) =>
                                  el(
                                      'tr',
                                      { key: link.id },
                                      el('td', null, link.title || link.slug),
                                      el(
                                          'td',
                                          null,
                                          el(
                                              'button',
                                              {
                                                  type: 'button',
                                                  className: 'chamberlink-admin-dashboard__pill',
                                                  onClick: () => copyToClipboard(link.short_url),
                                              },
                                              link.short_url
                                          )
                                      ),
                                      el(
                                          'td',
                                          null,
                                          el(
                                              'a',
                                              { href: link.target_url, target: '_blank', rel: 'noopener noreferrer' },
                                              link.target_url
                                          )
                                      ),
                                      el(
                                          'td',
                                          null,
                                          link.owner
                                              ? el(
                                                    Fragment,
                                                    null,
                                                    el('strong', null, link.owner.name || config.strings.noneLabel),
                                                    link.owner.email
                                                        ? el('span', { className: 'chamberlink-admin-dashboard__owner-email' }, link.owner.email)
                                                        : null
                                                )
                                              : config.strings.noneLabel
                                      ),
                                      el('td', null, numberFormat(link.clicks)),
                                      el('td', null, renderStatusBadge(link)),
                                      el(
                                          'td',
                                          null,
                                          el(
                                              'div',
                                              { className: 'chamberlink-admin-dashboard__table-actions' },
                                              el(
                                                  'button',
                                                  {
                                                      type: 'button',
                                                      className: 'chamberlink-button chamberlink-button--outline chamberlink-button--small',
                                                      onClick: () => loadAnalytics(link),
                                                  },
                                                  config.strings.viewAnalytics
                                              ),
                                              el(
                                                  'button',
                                                  {
                                                      type: 'button',
                                                      className: 'chamberlink-button chamberlink-button--ghost chamberlink-button--small',
                                                      onClick: () => handleEdit(link),
                                                  },
                                                  config.strings.editLink
                                              ),
                                              el(
                                                  'button',
                                                  {
                                                      type: 'button',
                                                      className: 'chamberlink-button chamberlink-button--danger chamberlink-button--small',
                                                      onClick: () => handleDelete(link),
                                                  },
                                                  config.strings.deleteLink
                                              )
                                          )
                                      )
                                  )
                              )
                          )
                      )
                    : el('p', { className: 'chamberlink-admin-dashboard__empty' }, config.strings.emptyState)
            ),
            editingLink && editForm
                ? el(
                      'section',
                      { className: 'chamberlink-admin-dashboard__drawer' },
                      el('h3', null, `${config.strings.editLink}: ${editingLink.title || editingLink.slug}`),
                      el(
                          'form',
                          { className: 'chamberlink-admin-dashboard__drawer-form', onSubmit: handleUpdate },
                          el('label', null, config.strings.title,
                              el('input', {
                                  type: 'text',
                                  value: editForm.title,
                                  onChange: (event) => setEditForm((state) => ({ ...state, title: event.target.value })),
                              })
                          ),
                          el('label', null, config.strings.targetHeading,
                              el('input', {
                                  type: 'url',
                                  value: editForm.target_url,
                                  onChange: (event) => setEditForm((state) => ({ ...state, target_url: event.target.value })),
                              })
                          ),
                          el('label', null, config.strings.slug,
                              el('input', {
                                  type: 'text',
                                  value: editForm.slug,
                                  onChange: (event) => setEditForm((state) => ({ ...state, slug: event.target.value })),
                              })
                          ),
                          el('label', null, config.strings.domain,
                              el(
                                  'select',
                                  {
                                      value: editForm.domain,
                                      onChange: (event) => setEditForm((state) => ({ ...state, domain: event.target.value })),
                                  },
                                  (config.settings.domains || []).map((domain) =>
                                      el('option', { key: domain, value: domain }, domain)
                                  )
                              )
                          ),
                          el(
                              'div',
                              { className: 'chamberlink-admin-dashboard__drawer-actions' },
                              el(
                                  'button',
                                  { type: 'submit', className: 'chamberlink-button chamberlink-button--primary' },
                                  config.strings.updateButton
                              ),
                              el(
                                  'button',
                                  {
                                      type: 'button',
                                      className: 'chamberlink-button chamberlink-button--outline',
                                      onClick: () => {
                                          setEditingLink(null);
                                          setEditForm(null);
                                      },
                                  },
                                  config.strings.cancelButton
                              )
                          )
                      )
                  )
                : null,
            selectedLink
                ? el(
                      'section',
                      { className: 'chamberlink-admin-dashboard__analytics-card' },
                      el('h3', null, config.strings.analyticsHeading),
                      analyticsLoading
                          ? el('p', null, config.strings.loading)
                          : analytics
                          ? el(
                                Fragment,
                                null,
                                el(
                                    'div',
                                    { className: 'chamberlink-admin-dashboard__analytics-grid' },
                                    el(
                                        'div',
                                        { className: 'chamberlink-admin-dashboard__analytics-stat' },
                                        el('strong', null, config.strings.totalClicks),
                                        el('span', null, numberFormat(analytics.total_clicks))
                                    ),
                                    el(
                                        'div',
                                        { className: 'chamberlink-admin-dashboard__analytics-stat' },
                                        el('strong', null, config.strings.bestDayLabel),
                                        el(
                                            'span',
                                            null,
                                            analytics.best_day
                                                ? `${analytics.best_day.day} (${numberFormat(analytics.best_day.total)})`
                                                : config.strings.noneLabel
                                        )
                                    ),
                                    el(
                                        'div',
                                        { className: 'chamberlink-admin-dashboard__analytics-chart' },
                                        el('canvas', { ref: analyticsChartRef })
                                    )
                                ),
                                analytics.referers && analytics.referers.length
                                    ? el(
                                          'div',
                                          { className: 'chamberlink-admin-dashboard__analytics-list' },
                                          el('h4', null, config.strings.referrers),
                                          el(
                                              'ul',
                                              null,
                                              analytics.referers.map((item, index) =>
                                                  el('li', { key: `referrer-${index}` }, `${item.referer}: ${numberFormat(item.total)}`)
                                              )
                                          )
                                      )
                                    : null
                            )
                          : el('p', null, config.strings.analyticsEmpty)
                  )
                : null
        );
    };

    wp.element.render(el(AdminApp), document.getElementById('chamberlink-admin-app'));
})(window.wp || {}, window.ChamberLinkAdminDashboard || {});
