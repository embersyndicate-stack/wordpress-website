(function (wp, config) {
    if (!wp || !wp.element || !config) {
        return;
    }

    const {
        createElement: el,
        Fragment,
        useEffect,
        useMemo,
        useRef,
        useState,
        useCallback,
    } = wp.element;

    const apiFetch = wp.apiFetch;

    const restRoot = (config.restRoot || config.root || (window.wpApiSettings && window.wpApiSettings.root) || '/wp-json/')
        .replace(/\/$/, '');
    const namespace = (config.namespace || 'chamberlink/v1').replace(/^\/+|\/+$/g, '');
    const withNamespace = (path) => {
        const normalised = path.startsWith('/') ? path : `/${path}`;
        return `/${namespace}${normalised}`;
    };

    if (apiFetch && apiFetch.use) {
        if (config.nonce) {
            apiFetch.use(apiFetch.createNonceMiddleware(config.nonce));
        }
        if (restRoot) {
            apiFetch.use(apiFetch.createRootURLMiddleware(restRoot));
        }
    }

    const ensureQRCodeReady = (() => {
        let pending = null;

        const isReady = () => Boolean(window.QRCode && typeof window.QRCode.toDataURL === 'function');

        const waitUntilLoaded = () =>
            new Promise((resolve, reject) => {
                const poll = (attemptsRemaining) => {
                    if (isReady()) {
                        resolve(window.QRCode);
                        return;
                    }

                    if (attemptsRemaining <= 0) {
                        reject(new Error('QR code library unavailable'));
                        return;
                    }

                    window.setTimeout(() => poll(attemptsRemaining - 1), 150);
                };

                poll(60);
            });

        return () => {
            if (isReady()) {
                return Promise.resolve(window.QRCode);
            }

            if (!pending) {
                const existing =
                    document.querySelector('script[src*="qrcode"]') ||
                    document.getElementById('chamberlink-qrcode-lib') ||
                    document.getElementById('chamberlink-qrcode-js');

                if (!existing) {
                    const script = document.createElement('script');
                    script.id = 'chamberlink-qrcode-lib';
                    script.src = 'https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js';
                    script.async = true;
                    document.head.appendChild(script);
                }

                pending = waitUntilLoaded().finally(() => {
                    pending = null;
                });
            }

            return pending;
        };
    })();

    const domains = Array.isArray(config.settings && config.settings.domains)
        ? config.settings.domains
        : [window.location.origin];

    const defaultForm = () => ({
        title: '',
        target_url: '',
        slug: '',
        domain: domains[0] || window.location.origin,
        utm_source: '',
        utm_medium: '',
        utm_campaign: '',
        utm_term: '',
        utm_content: '',
        notes: '',
        expires_at: '',
        abTesting: false,
        variants: [],
    });

    const TABS = {
        ALL_LINKS: 'all-links',
        CREATE: 'create',
        QR: 'qr',
        ANALYTICS: 'analytics',
        LANDING: 'landing',
    };

    const formatNumber = (value) => {
        const number = Number(value || 0);
        return Number.isNaN(number) ? '0' : number.toLocaleString();
    };

    const formatDisplayDate = (value) => {
        if (!value) {
            return '';
        }

        let date = value;
        if (/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}/.test(value)) {
            date = value.replace(' ', 'T');
        }

        const parsed = new Date(`${date}${date.endsWith('Z') ? '' : 'Z'}`);
        if (Number.isNaN(parsed.getTime())) {
            return value;
        }

        return parsed.toLocaleString();
    };

    const formatDateForInput = (value) => {
        if (!value) {
            return '';
        }

        const normalised = value.replace(' ', 'T');
        return normalised.slice(0, 16);
    };

    const deepClone = (input) => {
        if (input === undefined) {
            return {};
        }

        try {
            return JSON.parse(JSON.stringify(input));
        } catch (error) {
            if (Array.isArray(input)) {
                return input.map((item) => deepClone(item));
            }

            if (input && typeof input === 'object') {
                return Object.keys(input).reduce((accumulator, key) => {
                    accumulator[key] = deepClone(input[key]);
                    return accumulator;
                }, {});
            }

            return input;
        }
    };

    const escapeHtml = (value) => {
        if (value === null || value === undefined) {
            return '';
        }

        return String(value).replace(/[&<>"']/g, (character) => {
            switch (character) {
                case '&':
                    return '&amp;';
                case '<':
                    return '&lt;';
                case '>':
                    return '&gt;';
                case '"':
                    return '&quot;';
                case "'":
                    return '&#39;';
                default:
                    return character;
            }
        });
    };

    const normaliseLandingDesign = (design, defaults) => {
        const base = deepClone(defaults || {});
        const incoming = deepClone(design || {});

        const features = Array.isArray(incoming.features) && incoming.features.length
            ? incoming.features
            : base.features || [];

        const testimonials = Array.isArray(incoming.testimonials) && incoming.testimonials.length
            ? incoming.testimonials
            : base.testimonials || [];

        return {
            theme: { ...(base.theme || {}), ...(incoming.theme || {}) },
            hero: { ...(base.hero || {}), ...(incoming.hero || {}) },
            features: features.map((feature) => ({
                icon: feature && feature.icon ? feature.icon : '',
                title: feature && feature.title ? feature.title : '',
                description: feature && feature.description ? feature.description : '',
            })),
            testimonials: testimonials.map((item) => ({
                quote: item && item.quote ? item.quote : '',
                author: item && item.author ? item.author : '',
                role: item && item.role ? item.role : '',
            })),
            footerNote: incoming.footerNote || base.footerNote || '',
        };
    };

    const DashboardApp = () => {
        const defaultLimits = useMemo(() => {
            const settings = (config && config.settings) || {};
            return {
                links: Number(settings.link_limit || 0),
                landingPages: Number(settings.landing_limit || 0),
                qrCodes: Number(settings.qr_limit || 0),
            };
        }, [config]);

        const [links, setLinks] = useState([]);
        const [activeTab, setActiveTab] = useState(TABS.CREATE);
        const [form, setForm] = useState(() => defaultForm());
        const [editingId, setEditingId] = useState(null);
        const [message, setMessage] = useState(null);
        const [error, setError] = useState(null);
        const [loading, setLoading] = useState(false);
        const [selectedLink, setSelectedLink] = useState(null);
        const [analytics, setAnalytics] = useState(null);
        const [analyticsLoading, setAnalyticsLoading] = useState(false);
        const [analyticsQrImage, setAnalyticsQrImage] = useState('');
        const [analyticsView, setAnalyticsView] = useState('list');
        const [qrSource, setQrSource] = useState('link');
        const [qrLinkId, setQrLinkId] = useState('');
        const [qrCustomUrl, setQrCustomUrl] = useState('');
        const [qrPreview, setQrPreview] = useState('');
        const [qrGenerating, setQrGenerating] = useState(false);
        const [qrCodes, setQrCodes] = useState([]);
        const [usage, setUsage] = useState(() => ({
            links: 0,
            landingPages: 0,
            qrCodes: 0,
            limits: defaultLimits,
        }));
        const [searchTerm, setSearchTerm] = useState('');
        const [showAdvanced, setShowAdvanced] = useState(false);

        useEffect(() => {
            const allowedTabs = Object.values(TABS);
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

            document.addEventListener('chamberlink:set-tab', handleExternalTab);
            return () => document.removeEventListener('chamberlink:set-tab', handleExternalTab);
        }, []);

        useEffect(() => {
            document.dispatchEvent(new CustomEvent('chamberlink:tab-changed', { detail: { tab: activeTab } }));
        }, [activeTab]);

        useEffect(() => {
            setUsage((state) => ({
                ...state,
                limits: defaultLimits,
            }));
        }, [defaultLimits]);

        const landingDefaults = useMemo(() => {
            const fallback = {
                theme: {
                    background: 'linear-gradient(135deg, #eef2ff, #e0f2fe)',
                    accent: '#2563eb',
                    text: '#0f172a',
                    buttonText: '#ffffff',
                },
                hero: {
                    heading: 'Build stunning landing pages',
                    subheading: 'Use the designer to create branded destinations that stay on-message.',
                    ctaText: 'Open landing page',
                    ctaUrl: window.location.origin,
                    image: '',
                },
                features: [],
                testimonials: [],
                footerNote: '',
            };

            const guide = config.landing && config.landing.designerGuide ? config.landing.designerGuide : fallback;
            return normaliseLandingDesign(guide, guide);
        }, []);

        const buildLandingForm = useCallback(
            (page) => {
                const design = normaliseLandingDesign(page && page.design ? page.design : landingDefaults, landingDefaults);
                return {
                    id: page ? page.id : null,
                    title: page ? page.title : '',
                    slug: page ? page.slug : '',
                    short_slug: page ? page.short_slug : '',
                    short_domain: page && page.short_domain ? page.short_domain : domains[0] || window.location.origin,
                    design,
                    landing_url: page ? page.landing_url : '',
                    short_url: page ? page.short_url : '',
                };
            },
            [landingDefaults, domains]
        );

        const [landingPages, setLandingPages] = useState([]);
        const [landingForm, setLandingForm] = useState(() => buildLandingForm());
        const [landingEditingId, setLandingEditingId] = useState(null);
        const [landingSyncing, setLandingSyncing] = useState(false);
        const [landingSearch, setLandingSearch] = useState('');
        const [landingStep, setLandingStep] = useState(0);

        const landingStepsList = useMemo(
            () => [
                { key: 'basics', label: config.i18n.landingStepBasics || 'Basics' },
                { key: 'design', label: config.i18n.landingStepTheme || 'Design' },
                { key: 'content', label: config.i18n.landingStepContent || 'Content' },
            ],
            [config.i18n]
        );

        const usageTotals = useMemo(() => {
            const compute = (used, limit) => ({
                used,
                limit,
                remaining: limit ? Math.max(limit - used, 0) : null,
            });

            return {
                links: compute(usage.links, usage.limits.links),
                landingPages: compute(usage.landingPages, usage.limits.landingPages),
                qrCodes: compute(usage.qrCodes, usage.limits.qrCodes),
            };
        }, [usage]);

        const getUsageInfo = (key) => usageTotals[key] || { used: 0, limit: 0, remaining: null };

        const hasCapacity = (key) => {
            const info = getUsageInfo(key);
            if (!info.limit) {
                return true;
            }

            return info.remaining > 0;
        };

        const formatUsageRemaining = (key) => {
            const info = getUsageInfo(key);

            if (!info.limit) {
                return config.i18n.usageUnlimited || 'Unlimited';
            }

            const template = config.i18n.usageRemainingFormat || '%1$s of %2$s remaining';
            return template.replace('%1$s', String(info.remaining)).replace('%2$s', String(info.limit));
        };

        const formatUsageUsed = (key) => {
            const info = getUsageInfo(key);

            if (!info.limit) {
                const template = config.i18n.usageUsedUnlimited || '%1$s created';
                return template.replace('%1$s', String(info.used));
            }

            const template = config.i18n.usageUsedOfLimit || '%1$s used of %2$s';
            return template.replace('%1$s', String(info.used)).replace('%2$s', String(info.limit));
        };

        const dailyChartRef = useRef(null);
        const referrersChartRef = useRef(null);
        const countriesChartRef = useRef(null);
        const variantsChartRef = useRef(null);
        const chartInstancesRef = useRef({});

        const showMessage = (text) => {
            setMessage(text);
            window.clearTimeout(showMessage.timeoutId);
            showMessage.timeoutId = window.setTimeout(() => setMessage(null), 4000);
        };

        const showError = (text) => {
            setError(text);
            window.clearTimeout(showError.timeoutId);
            showError.timeoutId = window.setTimeout(() => setError(null), 5000);
        };

        const apiRequest = (options) =>
            apiFetch({
                ...options,
                path: withNamespace(options.path || ''),
            });

        const refreshSelectedLink = (items) => {
            if (!items || !items.length) {
                setSelectedLink(null);
                return;
            }

            setSelectedLink((previous) => {
                if (!previous) {
                    return items[0];
                }

                const next = items.find((item) => item.id === previous.id);
                return next || items[0];
            });
        };

        const fetchLinks = () => {
            setLoading(true);
            apiRequest({ path: '/links', method: 'GET' })
                .then((response) => {
                    setLinks(response);
                    if (activeTab === TABS.ANALYTICS && analyticsView === 'list') {
                        setSelectedLink(null);
                    } else {
                        refreshSelectedLink(response);
                    }
                    if (!qrLinkId && response.length) {
                        setQrLinkId(String(response[0].id));
                    }
                })
                .catch((err) => {
                    showError(err && err.message ? err.message : 'Unable to load links.');
                })
                .finally(() => setLoading(false));
        };

        const loadLandingPages = () => {
            apiRequest({ path: '/pages', method: 'GET' })
                .then((response) => {
                    setLandingPages(Array.isArray(response) ? response : []);
                })
                .catch((err) => {
                    showError(err && err.message ? err.message : 'Unable to load landing pages.');
                });
        };

        const fetchQrCodes = () => {
            apiRequest({ path: '/qr', method: 'GET' })
                .then((response) => {
                    setQrCodes(Array.isArray(response) ? response : []);
                })
                .catch(() => {
                    setQrCodes([]);
                });
        };

        const fetchUsage = () => {
            apiRequest({ path: '/usage', method: 'GET' })
                .then((response) => {
                    if (!response) {
                        return;
                    }

                    setUsage({
                        links: Number(response.links || 0),
                        landingPages: Number(response.landing_pages || 0),
                        qrCodes: Number(response.qr_codes || 0),
                        limits: {
                            links: Number((response.limits && response.limits.links) || defaultLimits.links),
                            landingPages: Number((response.limits && response.limits.landing_pages) || defaultLimits.landingPages),
                            qrCodes: Number((response.limits && response.limits.qr_codes) || defaultLimits.qrCodes),
                        },
                    });
                })
                .catch(() => {
                    setUsage((state) => ({
                        ...state,
                        limits: defaultLimits,
                    }));
                });
        };

        useEffect(() => {
            fetchLinks();
            loadLandingPages();
            fetchQrCodes();
            fetchUsage();
        }, []);

        const resetLandingForm = () => {
            setLandingForm(buildLandingForm());
            setLandingEditingId(null);
            setLandingStep(0);
        };

        const handleLandingFieldChange = (field, value) => {
            setLandingForm((state) => ({
                ...state,
                [field]: value,
            }));
        };

        const handleLandingThemeChange = (field, value) => {
            setLandingForm((state) => ({
                ...state,
                design: {
                    ...state.design,
                    theme: {
                        ...state.design.theme,
                        [field]: value,
                    },
                },
            }));
        };

        const handleLandingHeroChange = (field, value) => {
            setLandingForm((state) => ({
                ...state,
                design: {
                    ...state.design,
                    hero: {
                        ...state.design.hero,
                        [field]: value,
                    },
                },
            }));
        };

        const addLandingFeature = () => {
            setLandingForm((state) => ({
                ...state,
                design: {
                    ...state.design,
                    features: [...state.design.features, { icon: '', title: '', description: '' }],
                },
            }));
        };

        const updateLandingFeature = (index, field, value) => {
            setLandingForm((state) => {
                const features = state.design.features.slice();
                if (!features[index]) {
                    features[index] = { icon: '', title: '', description: '' };
                }
                features[index] = {
                    ...features[index],
                    [field]: value,
                };

                return {
                    ...state,
                    design: {
                        ...state.design,
                        features,
                    },
                };
            });
        };

        const removeLandingFeature = (index) => {
            setLandingForm((state) => ({
                ...state,
                design: {
                    ...state.design,
                    features: state.design.features.filter((_, itemIndex) => itemIndex !== index),
                },
            }));
        };

        const addLandingTestimonial = () => {
            setLandingForm((state) => ({
                ...state,
                design: {
                    ...state.design,
                    testimonials: [...state.design.testimonials, { quote: '', author: '', role: '' }],
                },
            }));
        };

        const updateLandingTestimonial = (index, field, value) => {
            setLandingForm((state) => {
                const testimonials = state.design.testimonials.slice();
                if (!testimonials[index]) {
                    testimonials[index] = { quote: '', author: '', role: '' };
                }
                testimonials[index] = {
                    ...testimonials[index],
                    [field]: value,
                };

                return {
                    ...state,
                    design: {
                        ...state.design,
                        testimonials,
                    },
                };
            });
        };

        const removeLandingTestimonial = (index) => {
            setLandingForm((state) => ({
                ...state,
                design: {
                    ...state.design,
                    testimonials: state.design.testimonials.filter((_, itemIndex) => itemIndex !== index),
                },
            }));
        };

        const handleLandingEdit = (page) => {
            setLandingEditingId(page.id);
            setLandingForm(buildLandingForm(page));
            setActiveTab(TABS.LANDING);
            setLandingStep(0);
        };

        const handleLandingDelete = (page) => {
            if (!window.confirm(config.i18n.landingDeleteConfirm)) {
                return;
            }

            setLandingSyncing(true);
            apiRequest({ path: `/pages/${page.id}`, method: 'DELETE' })
                .then(() => {
                    showMessage(config.i18n.landingDeleted);
                    loadLandingPages();
                    fetchUsage();
                    fetchLinks();
                    if (landingEditingId === page.id) {
                        resetLandingForm();
                    }
                })
                .catch((err) => {
                    showError(err && err.message ? err.message : 'Unable to delete the landing page.');
                })
                .finally(() => setLandingSyncing(false));
        };

        const handleLandingSubmit = (event) => {
            event.preventDefault();

            if (!landingEditingId && !hasCapacity('landingPages')) {
                showError(config.i18n.landingLimitReached || 'You have reached your landing page limit.');
                return;
            }

            const payload = {
                title: landingForm.title ? landingForm.title.trim() : '',
                slug: landingForm.slug ? landingForm.slug.trim() : '',
                design: landingForm.design,
                short_slug: landingForm.short_slug ? landingForm.short_slug.trim() : '',
                short_domain: landingForm.short_domain,
            };

            if (!payload.title || !payload.slug) {
                showError(config.i18n.landingDesignHelp);
                return;
            }

            setLandingSyncing(true);

            const method = landingEditingId ? 'PUT' : 'POST';
            const path = landingEditingId ? `/pages/${landingEditingId}` : '/pages';

            apiRequest({ path, method, data: payload })
                .then((response) => {
                    if (!response) {
                        return;
                    }
                    setLandingPages((state) => {
                        const existing = state.filter((item) => item.id !== response.id);
                        return [response, ...existing];
                    });
                    fetchLinks();
                    loadLandingPages();
                    fetchUsage();
                    showMessage(landingEditingId ? config.i18n.landingUpdatedMessage : config.i18n.landingCreated);
                    setLandingForm(buildLandingForm());
                    setLandingEditingId(null);
                    setLandingStep(0);
                })
                .catch((err) => {
                    showError(err && err.message ? err.message : 'Unable to save the landing page.');
                })
                .finally(() => setLandingSyncing(false));
        };

        const canAdvanceLandingStep = (step) => {
            if (step === 0) {
                return Boolean(landingForm.title && landingForm.slug);
            }

            return true;
        };

        const landingPreview = useMemo(
            () => normaliseLandingDesign(landingForm.design, landingDefaults),
            [landingForm, landingDefaults]
        );

        const filteredLandingPages = useMemo(() => {
            if (!landingSearch.trim()) {
                return landingPages;
            }

            const term = landingSearch.trim().toLowerCase();
            return landingPages.filter((page) => {
                return (
                    (page.title && page.title.toLowerCase().includes(term)) ||
                    (page.slug && page.slug.toLowerCase().includes(term)) ||
                    (page.short_url && page.short_url.toLowerCase().includes(term)) ||
                    (page.landing_url && page.landing_url.toLowerCase().includes(term))
                );
            });
        }, [landingPages, landingSearch]);

        useEffect(() => {
            if (activeTab !== TABS.ANALYTICS || analyticsView !== 'detail' || !selectedLink) {
                setAnalytics(null);
                setAnalyticsQrImage('');
                Object.values(chartInstancesRef.current).forEach((chart) => chart && chart.destroy());
                chartInstancesRef.current = {};
                return;
            }

            setAnalytics(null);
            setAnalyticsLoading(true);

            apiRequest({ path: `/links/${selectedLink.id}/analytics`, method: 'GET' })
                .then((response) => {
                    setAnalytics(response);
                })
                .catch((err) => {
                    showError(err && err.message ? err.message : 'Unable to load analytics.');
                })
                .finally(() => setAnalyticsLoading(false));

            if (!config.disableAnalyticsQr) {
                ensureQRCodeReady()
                    .then((QRCode) => QRCode.toDataURL(selectedLink.short_url, { margin: 1 }))
                    .then((image) => setAnalyticsQrImage(image))
                    .catch(() => setAnalyticsQrImage(''));
            }
        }, [activeTab, analyticsView, selectedLink && selectedLink.id]);

        useEffect(() => {
            if (activeTab !== TABS.ANALYTICS || analyticsView !== 'detail' || !analytics || !window.Chart) {
                Object.values(chartInstancesRef.current).forEach((chart) => chart && chart.destroy());
                chartInstancesRef.current = {};
                return;
            }

            const charts = chartInstancesRef.current;

            const registerChart = (key, ref, configBuilder) => {
                const canvas = ref.current;
                if (!canvas) {
                    if (charts[key]) {
                        charts[key].destroy();
                        delete charts[key];
                    }
                    return;
                }

                if (charts[key]) {
                    charts[key].destroy();
                }

                const chartConfig = configBuilder();
                if (!chartConfig) {
                    return;
                }

                charts[key] = new window.Chart(canvas, chartConfig);
            };

            registerChart('daily', dailyChartRef, () => {
                if (!analytics.daily || !analytics.daily.length) {
                    return null;
                }

                return {
                    type: 'line',
                    data: {
                        labels: analytics.daily.map((item) => item.day),
                        datasets: [
                            {
                                label: config.i18n.dailyChartLabel,
                                data: analytics.daily.map((item) => item.total),
                                borderColor: '#2271b1',
                                backgroundColor: 'rgba(34, 113, 177, 0.2)',
                                fill: true,
                                tension: 0.35,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0,
                                },
                            },
                        },
                    },
                };
            });

            registerChart('referrers', referrersChartRef, () => {
                if (!analytics.referers || !analytics.referers.length) {
                    return null;
                }

                return {
                    type: 'bar',
                    data: {
                        labels: analytics.referers.map((item) => item.referer),
                        datasets: [
                            {
                                label: config.i18n.referrersChartLabel,
                                data: analytics.referers.map((item) => item.total),
                                backgroundColor: '#3858e9',
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        scales: {
                            x: {
                                beginAtZero: true,
                            },
                        },
                    },
                };
            });

            registerChart('countries', countriesChartRef, () => {
                if (!analytics.countries || !analytics.countries.length) {
                    return null;
                }

                const colors = ['#2271b1', '#f39c12', '#27ae60', '#8e44ad', '#f06d9f', '#16a085'];

                return {
                    type: 'doughnut',
                    data: {
                        labels: analytics.countries.map((item) => item.country),
                        datasets: [
                            {
                                label: config.i18n.countriesChartLabel,
                                data: analytics.countries.map((item) => item.total),
                                backgroundColor: analytics.countries.map((_, index) => colors[index % colors.length]),
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                            },
                        },
                    },
                };
            });

            registerChart('variants', variantsChartRef, () => {
                if (!analytics.variants || !analytics.variants.length) {
                    return null;
                }

                const colors = ['#1abc9c', '#3498db', '#9b59b6', '#e74c3c', '#f1c40f'];

                return {
                    type: 'pie',
                    data: {
                        labels: analytics.variants.map((item) => item.label || config.i18n.variantPrimaryLabel),
                        datasets: [
                            {
                                label: config.i18n.variantPerformanceLabel,
                                data: analytics.variants.map((item) => item.total),
                                backgroundColor: analytics.variants.map((_, index) => colors[index % colors.length]),
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                            },
                        },
                    },
                };
            });

            return () => {
                Object.values(chartInstancesRef.current).forEach((chart) => chart && chart.destroy());
                chartInstancesRef.current = {};
            };
        }, [analytics, activeTab, analyticsView]);

        const resetForm = () => {
            setForm(defaultForm());
            setEditingId(null);
        };

        const sanitizeVariantsForRequest = () => {
            if (!form.abTesting) {
                return [];
            }

            return form.variants
                .map((variant) => ({
                    url: variant.url ? variant.url.trim() : '',
                    label: variant.label ? variant.label.trim() : '',
                    weight: variant.weight ? parseFloat(variant.weight) : 1,
                }))
                .filter((variant) => variant.url);
        };

        const handleSubmit = (event) => {
            event.preventDefault();
            setLoading(true);

            const wasEditing = Boolean(editingId);
            const payload = {
                title: form.title,
                target_url: form.target_url,
                slug: form.slug,
                domain: form.domain,
                utm_source: form.utm_source,
                utm_medium: form.utm_medium,
                utm_campaign: form.utm_campaign,
                utm_term: form.utm_term,
                utm_content: form.utm_content,
                notes: form.notes,
                expires_at: form.expires_at,
                variants: sanitizeVariantsForRequest(),
            };

            const method = wasEditing ? 'PUT' : 'POST';
            const path = wasEditing ? `/links/${editingId}` : '/links';

            apiRequest({ path, method, data: payload })
                .then((response) => {
                    fetchLinks();
                    fetchUsage();
                    resetForm();
                    showMessage(wasEditing ? config.i18n.updated : config.i18n.created);
                    if (!wasEditing && response) {
                        setSelectedLink(response);
                    }
                })
                .catch((err) => {
                    showError(err && err.message ? err.message : 'Unable to save the short link.');
                })
                .finally(() => setLoading(false));
        };

        const handleDelete = (id) => {
            if (!window.confirm(config.i18n.confirmDelete)) {
                return;
            }

            setLoading(true);

            apiRequest({ path: `/links/${id}`, method: 'DELETE' })
                .then(() => {
                    showMessage(config.i18n.deletedMessage);
                    if (selectedLink && selectedLink.id === id) {
                        setSelectedLink(null);
                    }
                    fetchLinks();
                    fetchUsage();
                })
                .catch((err) => {
                    showError(err && err.message ? err.message : 'Unable to delete the short link.');
                })
                .finally(() => setLoading(false));
        };

        const startEdit = (link) => {
            const utm = link.utm_params || {};
            const variants = Array.isArray(link.variants)
                ? link.variants.map((variant) => ({
                      url: variant.url || '',
                      label: variant.label || '',
                      weight: variant.weight || 1,
                  }))
                : [];

            setActiveTab(TABS.CREATE);
            setForm({
                title: link.title || '',
                target_url: link.target_url,
                slug: link.slug,
                domain: link.domain || domains[0] || window.location.origin,
                utm_source: utm.utm_source || '',
                utm_medium: utm.utm_medium || '',
                utm_campaign: utm.utm_campaign || '',
                utm_term: utm.utm_term || '',
                utm_content: utm.utm_content || '',
                notes: link.notes || '',
                expires_at: formatDateForInput(link.expires_at || link.expires_at_gmt || ''),
                abTesting: variants.length > 0,
                variants,
            });
            setEditingId(link.id);
            setShowAdvanced(true);
        };

        const copyToClipboard = (url) => {
            if (!navigator.clipboard) {
                const input = document.createElement('input');
                input.value = url;
                document.body.appendChild(input);
                input.select();
                document.execCommand('copy');
                document.body.removeChild(input);
            } else {
                navigator.clipboard.writeText(url);
            }
            showMessage(config.i18n.copied);
        };

        const handleView = (link) => {
            window.open(link.short_url, '_blank');
        };

        const handleAnalytics = (link) => {
            setAnalyticsView('detail');
            setSelectedLink(link);
            setActiveTab(TABS.ANALYTICS);
        };

        const addVariant = () => {
            setForm((state) => ({
                ...state,
                variants: [...state.variants, { url: '', label: '', weight: 1 }],
            }));
        };

        const updateVariant = (index, key, value) => {
            setForm((state) => {
                const variants = state.variants.slice();
                variants[index] = {
                    ...variants[index],
                    [key]: key === 'weight' ? value.replace(/[^0-9.]/g, '') : value,
                };
                return { ...state, variants };
            });
        };

        const removeVariant = (index) => {
            setForm((state) => ({
                ...state,
                variants: state.variants.filter((_, itemIndex) => itemIndex !== index),
            }));
        };

        const generateQr = (event) => {
            event.preventDefault();

            if (!hasCapacity('qrCodes')) {
                showError(config.i18n.qrLimitReached || 'You have reached your QR code limit.');
                return;
            }

            let url = '';
            if (qrSource === 'link') {
                const link = links.find((item) => String(item.id) === String(qrLinkId));
                if (!link) {
                    showError(config.i18n.qrSelectError);
                    return;
                }
                url = link.short_url;
            } else {
                url = qrCustomUrl.trim();
                if (!url) {
                    showError(config.i18n.qrCustomRequired);
                    return;
                }
            }

            setQrGenerating(true);
            setQrPreview('');

            ensureQRCodeReady()
                .then((QRCode) => QRCode.toDataURL(url, { margin: 1 }))
                .then((image) => {
                    setQrPreview(image);
                    showMessage(config.i18n.qrGenerated);

                    const requestData = { url };
                    if (qrSource === 'link') {
                        requestData.link_id = Number(qrLinkId) || undefined;
                    }

                    return apiRequest({ path: '/qr', method: 'POST', data: requestData })
                        .then(() => {
                            fetchQrCodes();
                            fetchUsage();
                        })
                        .catch((err) => {
                            if (err && err.message) {
                                showError(err.message);
                            }
                        });
                })
                .catch((err) => {
                    showError(err && err.message ? err.message : config.i18n.qrError);
                })
                .finally(() => setQrGenerating(false));
        };

        const navButton = (tab, label) =>
            el(
                'button',
                {
                    type: 'button',
                    className: `chamberlink-dashboard__tab${activeTab === tab ? ' is-active' : ''}`,
                    onClick: () => {
                        if (tab === TABS.ANALYTICS) {
                            setAnalyticsView('list');
                            setSelectedLink(null);
                        }
                        setActiveTab(tab);
                    },
                },
                label
            );

        const filteredLinks = useMemo(() => {
            if (!searchTerm.trim()) {
                return links;
            }
            const term = searchTerm.toLowerCase();
            return links.filter((link) => {
                return (
                    (link.title && link.title.toLowerCase().includes(term)) ||
                    (link.slug && link.slug.toLowerCase().includes(term)) ||
                    (link.short_url && link.short_url.toLowerCase().includes(term)) ||
                    (link.target_url && link.target_url.toLowerCase().includes(term))
                );
            });
        }, [links, searchTerm]);

        const totalClicks = useMemo(() => links.reduce((total, link) => total + (link.clicks || 0), 0), [links]);

        const statusBadge = (link) => {
            if (link.is_expired) {
                return el(
                    'span',
                    { className: 'chamberlink-dashboard__status-badge is-expired' },
                    config.i18n.linkStatusExpired
                );
            }

            if (link.expires_at_gmt) {
                const expireDate = new Date(`${link.expires_at_gmt.replace(' ', 'T')}Z`);
                const diff = expireDate.getTime() - Date.now();
                const sevenDays = 7 * 24 * 60 * 60 * 1000;
                if (diff <= sevenDays && diff > 0) {
                    return el(
                        'span',
                        { className: 'chamberlink-dashboard__status-badge is-warning' },
                        config.i18n.linkStatusExpiring
                    );
                }
            }

            return el(
                'span',
                { className: 'chamberlink-dashboard__status-badge is-active' },
                config.i18n.linkStatusActive
            );
        };

        const renderSummaryCards = () =>
            el(
                'div',
                { className: 'chamberlink-dashboard__summary' },
                el(
                    'div',
                    { className: 'chamberlink-dashboard__summary-card' },
                    el('h4', null, config.i18n.totalLinksLabel),
                    el('strong', null, formatNumber(links.length))
                ),
                el(
                    'div',
                    { className: 'chamberlink-dashboard__summary-card' },
                    el('h4', null, config.i18n.totalClicksLabel),
                    el('strong', null, formatNumber(totalClicks))
                ),
                el(
                    'div',
                    { className: 'chamberlink-dashboard__summary-card' },
                    el('h4', null, config.i18n.activeLinksLabel),
                    el('strong', null, formatNumber(links.filter((link) => !link.is_expired).length))
                )
            );

        const renderUsageLimits = () => {
            const items = [
                { key: 'links', label: config.i18n.usageLinksLabel || 'Short links' },
                { key: 'landingPages', label: config.i18n.usageLandingLabel || 'Landing pages' },
                { key: 'qrCodes', label: config.i18n.usageQrLabel || 'QR codes' },
            ];

            return el(
                'section',
                { className: 'chamberlink-dashboard__usage' },
                el(
                    'div',
                    { className: 'chamberlink-dashboard__usage-header' },
                    el('h4', { className: 'chamberlink-dashboard__usage-title' }, config.i18n.usageHeading || 'Usage limits')
                ),
                el(
                    'div',
                    { className: 'chamberlink-dashboard__usage-grid' },
                    items.map((item) => {
                        const info = getUsageInfo(item.key);
                        const percent = info.limit ? Math.min(100, Math.round((info.used / info.limit) * 100)) : 0;
                        const progressClass = `chamberlink-dashboard__usage-progress${info.limit ? '' : ' is-unlimited'}`;

                        return el(
                            'article',
                            { key: item.key, className: 'chamberlink-dashboard__usage-card' },
                            el(
                                'div',
                                { className: 'chamberlink-dashboard__usage-card-header' },
                                el('span', { className: 'chamberlink-dashboard__usage-label' }, item.label),
                                info.limit
                                    ? el(
                                          'span',
                                          { className: 'chamberlink-dashboard__usage-count' },
                                          `${formatNumber(info.used)}/${formatNumber(info.limit)}`
                                      )
                                    : el(
                                          'span',
                                          { className: 'chamberlink-dashboard__usage-count' },
                                          formatNumber(info.used)
                                      )
                            ),
                            el('strong', { className: 'chamberlink-dashboard__usage-remaining' }, formatUsageRemaining(item.key)),
                            el('span', { className: 'chamberlink-dashboard__usage-meta' }, formatUsageUsed(item.key)),
                            el(
                                'div',
                                { className: progressClass },
                                el('span', {
                                    className: 'chamberlink-dashboard__usage-progress-bar',
                                    style: { width: `${percent}%` },
                                })
                            )
                        );
                    })
                )
            );
        };

        const renderAdvancedOptions = () =>
            el(
                'div',
                {
                    className: `chamberlink-dashboard__advanced${showAdvanced ? ' is-open' : ''}`,
                },
                el(
                    'button',
                    {
                        type: 'button',
                        className: 'chamberlink-dashboard__advanced-toggle',
                        onClick: () => setShowAdvanced((state) => !state),
                    },
                    showAdvanced ? config.i18n.advancedCollapse : config.i18n.advancedToggle
                ),
                showAdvanced &&
                    el(
                        Fragment,
                        null,
                        el(
                            'div',
                            { className: 'chamberlink-dashboard__form-section' },
                            el('h4', null, config.i18n.utmHeading),
                            el('p', { className: 'chamberlink-dashboard__muted' }, config.i18n.utmHelper),
                            el(
                                'div',
                                { className: 'chamberlink-dashboard__grid --thirds' },
                                el(
                                    'label',
                                    null,
                                    config.i18n.utmSourceLabel,
                                    el('input', {
                                        type: 'text',
                                        value: form.utm_source,
                                        onChange: (event) => setForm((state) => ({ ...state, utm_source: event.target.value })),
                                    })
                                ),
                                el(
                                    'label',
                                    null,
                                    config.i18n.utmMediumLabel,
                                    el('input', {
                                        type: 'text',
                                        value: form.utm_medium,
                                        onChange: (event) => setForm((state) => ({ ...state, utm_medium: event.target.value })),
                                    })
                                ),
                                el(
                                    'label',
                                    null,
                                    config.i18n.utmCampaignLabel,
                                    el('input', {
                                        type: 'text',
                                        value: form.utm_campaign,
                                        onChange: (event) =>
                                            setForm((state) => ({ ...state, utm_campaign: event.target.value })),
                                    })
                                ),
                                el(
                                    'label',
                                    null,
                                    config.i18n.utmTermLabel,
                                    el('input', {
                                        type: 'text',
                                        value: form.utm_term,
                                        onChange: (event) => setForm((state) => ({ ...state, utm_term: event.target.value })),
                                    })
                                ),
                                el(
                                    'label',
                                    null,
                                    config.i18n.utmContentLabel,
                                    el('input', {
                                        type: 'text',
                                        value: form.utm_content,
                                        onChange: (event) => setForm((state) => ({ ...state, utm_content: event.target.value })),
                                    })
                                )
                            )
                        ),
                        el(
                            'div',
                            { className: 'chamberlink-dashboard__form-section' },
                            el('label', null, config.i18n.expiresLabel),
                            el('input', {
                                type: 'datetime-local',
                                value: form.expires_at,
                                onChange: (event) => setForm((state) => ({ ...state, expires_at: event.target.value })),
                            })
                        ),
                        el(
                            'div',
                            { className: 'chamberlink-dashboard__form-section' },
                            el('label', null, config.i18n.notesLabel),
                            el('textarea', {
                                value: form.notes,
                                rows: 4,
                                placeholder: config.i18n.notesPlaceholder,
                                onChange: (event) => setForm((state) => ({ ...state, notes: event.target.value })),
                            })
                        ),
                        el(
                            'div',
                            { className: 'chamberlink-dashboard__form-section' },
                            el(
                                'label',
                                { className: 'chamberlink-dashboard__checkbox' },
                                el('input', {
                                    type: 'checkbox',
                                    checked: form.abTesting,
                                    onChange: (event) =>
                                        setForm((state) => ({
                                            ...state,
                                            abTesting: event.target.checked,
                                            variants: event.target.checked ? state.variants : [],
                                        })),
                                }),
                                el('span', null, config.i18n.abTestingHeading)
                            ),
                            el('p', { className: 'chamberlink-dashboard__muted' }, config.i18n.abTestingHelper),
                            form.abTesting &&
                                el(
                                    'div',
                                    { className: 'chamberlink-dashboard__variants' },
                                    form.variants.length === 0
                                        ? el('p', { className: 'chamberlink-dashboard__muted' }, config.i18n.emptyVariants)
                                        : form.variants.map((variant, index) =>
                                              el(
                                                  'div',
                                                  { className: 'chamberlink-dashboard__variant-row', key: `variant-${index}` },
                                                  el(
                                                      'label',
                                                      null,
                                                      config.i18n.variantLabelLabel,
                                                      el('input', {
                                                          type: 'text',
                                                          value: variant.label,
                                                          onChange: (event) =>
                                                              updateVariant(index, 'label', event.target.value),
                                                      })
                                                  ),
                                                  el(
                                                      'label',
                                                      null,
                                                      config.i18n.variantUrlLabel,
                                                      el('input', {
                                                          type: 'url',
                                                          value: variant.url,
                                                          onChange: (event) =>
                                                              updateVariant(index, 'url', event.target.value),
                                                          required: false,
                                                      })
                                                  ),
                                                  el(
                                                      'label',
                                                      null,
                                                      config.i18n.variantWeightLabel,
                                                      el('input', {
                                                          type: 'number',
                                                          min: '0.1',
                                                          step: '0.1',
                                                          value: variant.weight,
                                                          onChange: (event) =>
                                                              updateVariant(index, 'weight', event.target.value),
                                                      })
                                                  ),
                                                  el(
                                                      'button',
                                                      {
                                                          type: 'button',
                                                          className: 'chamberlink-button chamberlink-button--danger chamberlink-button--small',
                                                          onClick: () => removeVariant(index),
                                                      },
                                                      config.i18n.removeVariant
                                                  )
                                              )
                                          ),
                                    el(
                                        'button',
                                        {
                                            type: 'button',
                                            className: 'chamberlink-button chamberlink-button--outline',
                                            onClick: addVariant,
                                        },
                                        config.i18n.addVariantButton
                                    )
                                )
                        )
                    )
            );

        const renderCreateLinkTab = () => {
            const canCreateLink = hasCapacity('links') || Boolean(editingId);
            const gettingStartedSteps = Array.isArray(config.i18n && config.i18n.gettingStartedSteps)
                ? config.i18n.gettingStartedSteps
                : [];

            const formDisabled = loading || (!hasCapacity('links') && !editingId);

            return el(
                'div',
                { className: 'chamberlink-dashboard__panel' },
                el('h3', { className: 'chamberlink-dashboard__section-title' }, config.i18n.createTitle),
                el(
                    'p',
                    { className: 'chamberlink-dashboard__muted' },
                    config.i18n.dashboardSubtitle ||
                        'Track performance, share branded links, and experiment with destinations.'
                ),
                el('span', { className: 'chamberlink-dashboard__limit-indicator' }, formatUsageRemaining('links')),
                !links.length && gettingStartedSteps.length
                    ? el(
                          'div',
                          { className: 'chamberlink-dashboard__intro-card' },
                          el('h4', null, config.i18n.gettingStartedHeading || 'Getting started'),
                          el(
                              'ol',
                              null,
                              gettingStartedSteps.map((step, index) => el('li', { key: `step-${index}` }, step))
                          )
                      )
                    : null,
                !canCreateLink && !editingId
                    ? el(
                          'p',
                          { className: 'chamberlink-dashboard__muted' },
                          config.i18n.linkLimitReached ||
                              'You have reached your short link limit. Edit or remove an existing link to continue.'
                      )
                    : null,
                el(
                    'form',
                    {
                        className: 'chamberlink-dashboard__form',
                        onSubmit: handleSubmit,
                    },
                    el(
                        'label',
                        null,
                        config.i18n.title,
                        el('input', {
                            type: 'text',
                            value: form.title,
                            placeholder: config.i18n.titlePlaceholder,
                            onChange: (event) => setForm((state) => ({ ...state, title: event.target.value })),
                            disabled: formDisabled,
                        })
                    ),
                    el(
                        'label',
                        null,
                        config.i18n.targetUrl,
                        el('input', {
                            type: 'url',
                            value: form.target_url,
                            onChange: (event) => setForm((state) => ({ ...state, target_url: event.target.value })),
                            placeholder: config.i18n.qrPlaceholder,
                            required: true,
                            disabled: formDisabled,
                        })
                    ),
                    el(
                        'label',
                        null,
                        config.i18n.slug,
                        el('input', {
                            type: 'text',
                            value: form.slug,
                            onChange: (event) => setForm((state) => ({ ...state, slug: event.target.value })),
                            placeholder: config.i18n.slugPlaceholder,
                            disabled: formDisabled,
                        })
                    ),
                    el(
                        'label',
                        null,
                        config.i18n.domain,
                        el(
                            'select',
                            {
                                value: form.domain,
                                onChange: (event) => setForm((state) => ({ ...state, domain: event.target.value })),
                                disabled: formDisabled,
                            },
                            domains.map((domain) => el('option', { key: domain, value: domain }, domain))
                        )
                    ),
                    el(
                        'label',
                        null,
                        config.i18n.notesLabel,
                        el('textarea', {
                            value: form.notes,
                            rows: 4,
                            placeholder: config.i18n.notesPlaceholder,
                            onChange: (event) => setForm((state) => ({ ...state, notes: event.target.value })),
                            disabled: formDisabled,
                        })
                    ),
                    el(
                        'label',
                        null,
                        config.i18n.expiresLabel,
                        el('input', {
                            type: 'datetime-local',
                            value: form.expires_at,
                            onChange: (event) => setForm((state) => ({ ...state, expires_at: event.target.value })),
                            disabled: formDisabled,
                        })
                    ),
                    renderAdvancedOptions(),
                    el(
                        'div',
                        { className: 'chamberlink-dashboard__actions' },
                        el(
                            'button',
                            {
                                type: 'submit',
                                className: 'chamberlink-button chamberlink-button--primary',
                                disabled: formDisabled,
                            },
                            editingId ? config.i18n.update : config.i18n.create
                        ),
                        editingId
                            ? el(
                                  'button',
                                  {
                                      type: 'button',
                                      className: 'chamberlink-button chamberlink-button--ghost',
                                      onClick: resetForm,
                                      disabled: loading,
                                  },
                                  config.i18n.cancel || 'Cancel'
                              )
                            : null
                    )
                )
            );
        };

        const renderAllLinksTab = () => {
            const loadingLabel = (config.i18n && config.i18n.loading) || 'Loading…';

            const renderLinkActions = (link) =>
                el(
                    'div',
                    { className: 'chamberlink-dashboard__table-actions' },
                    link.short_url
                        ? el(
                              'button',
                              {
                                  type: 'button',
                                  className: 'chamberlink-button chamberlink-button--small chamberlink-button--ghost',
                                  onClick: () => copyToClipboard(link.short_url),
                              },
                              config.i18n.copy
                          )
                        : null,
                    el(
                        'button',
                        {
                            type: 'button',
                            className: 'chamberlink-button chamberlink-button--small chamberlink-button--ghost',
                            onClick: () => handleView(link),
                            disabled: !link.short_url,
                        },
                        config.i18n.view
                    ),
                    el(
                        'button',
                        {
                            type: 'button',
                            className: 'chamberlink-button chamberlink-button--small chamberlink-button--outline',
                            onClick: () => handleAnalytics(link),
                        },
                        config.i18n.analyticsAction
                    ),
                    el(
                        'button',
                        {
                            type: 'button',
                            className: 'chamberlink-button chamberlink-button--small',
                            onClick: () => startEdit(link),
                        },
                        config.i18n.update
                    ),
                    el(
                        'button',
                        {
                            type: 'button',
                            className: 'chamberlink-button chamberlink-button--small chamberlink-button--danger',
                            onClick: () => handleDelete(link.id),
                            disabled: loading,
                        },
                        config.i18n.delete
                    )
                );

            return el(
                'div',
                { className: 'chamberlink-dashboard__panel chamberlink-dashboard__panel--table' },
                el('h3', { className: 'chamberlink-dashboard__section-title chamberlink-dashboard__list-heading' }, config.i18n.linkListHeading),
                el(
                    'label',
                    { className: 'chamberlink-dashboard__search' },
                    el('span', null, config.i18n.searchLabel),
                    el('input', {
                        type: 'search',
                        value: searchTerm,
                        onChange: (event) => setSearchTerm(event.target.value),
                        placeholder: config.i18n.searchPlaceholder,
                    })
                ),
                loading
                    ? el('p', { className: 'chamberlink-dashboard__muted' }, loadingLabel)
                    : filteredLinks && filteredLinks.length
                    ? el(
                          'div',
                          { className: 'chamberlink-dashboard__table-wrapper' },
                          el(
                              'table',
                              { className: 'chamberlink-dashboard__table' },
                              el(
                                  'thead',
                                  null,
                                  el(
                                      'tr',
                                      null,
                                      el('th', null, config.i18n.title),
                                      el('th', null, config.i18n.shortUrl),
                                      el('th', null, config.i18n.targetUrl),
                                      el('th', null, config.i18n.clicksLabel),
                                      el('th', null, config.i18n.statusHeading),
                                      el('th', null, config.i18n.actionsHeading || 'Actions')
                                  )
                              ),
                              el(
                                  'tbody',
                                  null,
                                  filteredLinks.map((link) =>
                                      el(
                                          'tr',
                                          { key: link.id },
                                          el('td', null, link.title || config.i18n.untitledLink),
                                          el(
                                              'td',
                                              null,
                                              link.short_url
                                                  ? el(
                                                        'span',
                                                        {
                                                            className: 'chamberlink-tag',
                                                            onClick: () => copyToClipboard(link.short_url),
                                                        },
                                                        link.short_url
                                                    )
                                                  : el('span', { className: 'chamberlink-dashboard__muted' }, config.i18n.noneLabel)
                                          ),
                                          el(
                                              'td',
                                              null,
                                              link.target_url
                                                  ? el(
                                                        'a',
                                                        {
                                                            href: link.target_url,
                                                            target: '_blank',
                                                            rel: 'noopener noreferrer',
                                                            className: 'chamberlink-link-button',
                                                        },
                                                        link.target_url
                                                    )
                                                  : el('span', { className: 'chamberlink-dashboard__muted' }, config.i18n.noneLabel)
                                          ),
                                          el('td', null, formatNumber(link.clicks || 0)),
                                          el('td', null, statusBadge(link)),
                                          el('td', null, renderLinkActions(link))
                                      )
                                  )
                              )
                          )
                      )
                    : el('p', { className: 'chamberlink-dashboard__empty' }, config.i18n.linksEmpty)
            );
        };
        const handleQrHistoryPreview = (code) => {
            const target = code && (code.short_url || code.url);
            if (!target) {
                return;
            }

            ensureQRCodeReady()
                .then((QRCode) => QRCode.toDataURL(target, { margin: 1 }))
                .then((image) => setQrPreview(image))
                .catch(() => showError(config.i18n.qrError));
        };

        const handleQrHistoryDownload = (code) => {
            const target = code && (code.short_url || code.url);
            if (!target) {
                return;
            }

            ensureQRCodeReady()
                .then((QRCode) => QRCode.toDataURL(target, { margin: 1 }))
                .then((image) => {
                    const anchor = document.createElement('a');
                    anchor.href = image;
                    const slug = code && (code.link_slug || code.id || 'qr-code');
                    anchor.download = `${slug}-qr.png`;
                    document.body.appendChild(anchor);
                    anchor.click();
                    document.body.removeChild(anchor);
                })
                .catch(() => showError(config.i18n.qrError));
        };

        const renderQrTab = () => {
            const isCustomSource = qrSource === 'custom';
            const hasCodes = Array.isArray(qrCodes) && qrCodes.length > 0;

            return el(
                Fragment,
                null,
                el(
                    'div',
                    { className: 'chamberlink-dashboard__panel chamberlink-dashboard__qr-panel' },
                    el(
                        'div',
                        { className: 'chamberlink-dashboard__qr-header' },
                        el('h3', { className: 'chamberlink-dashboard__section-title' }, config.i18n.qrHeading),
                        el('span', { className: 'chamberlink-dashboard__limit-indicator' }, formatUsageRemaining('qrCodes'))
                    ),
                    el('p', { className: 'chamberlink-dashboard__muted' }, config.i18n.qrTabIntro),
                    el(
                        'form',
                        { className: 'chamberlink-dashboard__qr-form', onSubmit: generateQr },
                        el(
                            'div',
                            { className: 'chamberlink-dashboard__qr-source' },
                            el(
                                'label',
                                { className: `chamberlink-dashboard__qr-option${!isCustomSource ? ' is-active' : ''}` },
                                el('input', {
                                    type: 'radio',
                                    name: 'qr-source',
                                    value: 'link',
                                    checked: !isCustomSource,
                                    onChange: () => setQrSource('link'),
                                }),
                                el('span', null, config.i18n.qrSourceLink)
                            ),
                            el(
                                'label',
                                { className: `chamberlink-dashboard__qr-option${isCustomSource ? ' is-active' : ''}` },
                                el('input', {
                                    type: 'radio',
                                    name: 'qr-source',
                                    value: 'custom',
                                    checked: isCustomSource,
                                    onChange: () => setQrSource('custom'),
                                }),
                                el('span', null, config.i18n.qrSourceCustom)
                            )
                        ),
                        !isCustomSource
                            ? el(
                                  'label',
                                  { className: 'chamberlink-dashboard__qr-field' },
                                  el('span', null, config.i18n.qrSelectLink),
                                  el(
                                      'select',
                                      {
                                          value: qrLinkId,
                                          onChange: (event) => setQrLinkId(event.target.value),
                                      },
                                      el('option', { value: '' }, config.i18n.qrSelectLink),
                                      links.map((link) =>
                                          el(
                                              'option',
                                              { key: link.id, value: link.id },
                                              link.title || link.short_url || link.slug || `#${link.id}`
                                          )
                                      )
                                  )
                              )
                            : el(
                                  'label',
                                  { className: 'chamberlink-dashboard__qr-field' },
                                  el('span', null, config.i18n.qrCustomLabel),
                                  el('input', {
                                      type: 'url',
                                      value: qrCustomUrl,
                                      placeholder: config.i18n.qrPlaceholder,
                                      onChange: (event) => setQrCustomUrl(event.target.value),
                                  })
                              ),
                        el(
                            'div',
                            { className: 'chamberlink-dashboard__qr-actions' },
                            el(
                                'button',
                                {
                                    type: 'submit',
                                    className: 'chamberlink-button chamberlink-button--primary',
                                    disabled: qrGenerating,
                                },
                                qrGenerating ? config.i18n.qrGenerating : config.i18n.qrGenerate
                            )
                        )
                    ),
                    el(
                        'div',
                        { className: 'chamberlink-dashboard__qr-preview-card' },
                        qrPreview
                            ? [
                                  el('img', { key: 'img', src: qrPreview, alt: config.i18n.qrCode }),
                                  el(
                                      'a',
                                      {
                                          key: 'download',
                                          href: qrPreview,
                                          download: 'qr-code.png',
                                          className: 'chamberlink-button chamberlink-button--outline',
                                      },
                                      config.i18n.qrDownload
                                  ),
                              ]
                            : el('p', { className: 'chamberlink-dashboard__muted' }, config.i18n.qrPreviewHelp)
                    )
                ),
                el(
                    'div',
                    { className: 'chamberlink-dashboard__panel chamberlink-dashboard__qr-history' },
                    el('h3', { className: 'chamberlink-dashboard__section-title' }, config.i18n.qrHistoryHeading),
                    hasCodes
                        ? el(
                              'ul',
                              { className: 'chamberlink-dashboard__qr-list' },
                              qrCodes.map((code) =>
                                  el(
                                      'li',
                                      { key: code.id, className: 'chamberlink-dashboard__qr-list-item' },
                                      el(
                                          'div',
                                          { className: 'chamberlink-dashboard__qr-meta' },
                                          el('strong', null, code.link_title || code.short_url || code.url),
                                          el(
                                              'span',
                                              null,
                                              `${config.i18n.qrCreatedLabel}: ${formatDisplayDate(code.created_at)}`
                                          )
                                      ),
                                      el(
                                          'div',
                                          { className: 'chamberlink-dashboard__qr-history-actions' },
                                          el(
                                              'button',
                                              {
                                                  type: 'button',
                                                  className: 'chamberlink-button chamberlink-button--ghost chamberlink-button--small',
                                                  onClick: () => handleQrHistoryPreview(code),
                                              },
                                              config.i18n.view
                                          ),
                                          el(
                                              'button',
                                              {
                                                  type: 'button',
                                                  className: 'chamberlink-button chamberlink-button--ghost chamberlink-button--small',
                                                  onClick: () => copyToClipboard(code.short_url || code.url),
                                              },
                                              config.i18n.copy
                                          ),
                                          el(
                                              'button',
                                              {
                                                  type: 'button',
                                                  className: 'chamberlink-button chamberlink-button--small',
                                                  onClick: () => handleQrHistoryDownload(code),
                                              },
                                              config.i18n.qrDownload
                                          )
                                      )
                                  )
                              )
                          )
                        : el('p', { className: 'chamberlink-dashboard__muted' }, config.i18n.qrHistoryEmpty)
                )
            );
        };

        const renderLandingPreview = () => {
            const theme = landingPreview.theme || {};
            const hero = landingPreview.hero || {};
            const features = landingPreview.features || [];
            const testimonials = landingPreview.testimonials || [];

            return el(
                'div',
                {
                    className: 'chamberlink-landing-preview',
                    style: {
                        background: theme.background || 'linear-gradient(135deg, #eef2ff, #e0f2fe)',
                        '--landing-accent': theme.accent || '#2563eb',
                        '--landing-text': theme.text || '#0f172a',
                        '--landing-button-text': theme.buttonText || '#ffffff',
                    },
                },
                el(
                    'div',
                    { className: 'chamberlink-landing-preview__inner' },
                    el('h2', null, hero.heading || config.i18n.landingHeroHeading),
                    el('p', null, hero.subheading || config.i18n.landingHeroSubheading),
                    el(
                        'a',
                        {
                            className: 'chamberlink-landing-preview__cta',
                            href: hero.ctaUrl || '#',
                            target: '_blank',
                            rel: 'noopener noreferrer',
                        },
                        hero.ctaText || config.i18n.landingHeroCtaLabel
                    ),
                    features.length
                        ? el(
                              'div',
                              { className: 'chamberlink-landing-preview__features' },
                              features.slice(0, 3).map((feature, index) =>
                                  el(
                                      'article',
                                      { key: `feature-${index}` },
                                      feature.icon && el('span', { className: 'chamberlink-landing-preview__icon' }, feature.icon),
                                      el('strong', null, feature.title || config.i18n.landingFeatureTitle),
                                      el('p', null, feature.description || config.i18n.landingFeatureDescription)
                                  )
                              )
                          )
                        : null,
                    testimonials.length
                        ? el(
                              'div',
                              { className: 'chamberlink-landing-preview__testimonials' },
                              testimonials.slice(0, 2).map((item, index) =>
                                  el(
                                      'blockquote',
                                      { key: `testimonial-${index}` },
                                      el('p', null, item.quote || config.i18n.landingTestimonialQuote),
                                      el(
                                          'footer',
                                          null,
                                          [
                                              item.author || config.i18n.landingTestimonialAuthor,
                                              item.role ? el('span', null, ` · ${item.role}`) : null,
                                          ]
                                      )
                                  )
                              )
                          )
                        : null,
                    landingPreview.footerNote
                        ? el('div', { className: 'chamberlink-landing-preview__footer' }, landingPreview.footerNote)
                        : null
                )
            );
        };

        const buildLandingPreviewHtml = () => {
            const theme = landingPreview.theme || {};
            const hero = landingPreview.hero || {};
            const features = Array.isArray(landingPreview.features) ? landingPreview.features : [];
            const testimonials = Array.isArray(landingPreview.testimonials) ? landingPreview.testimonials : [];

            const accent = theme.accent || '#2563eb';
            const textColor = theme.text || '#0f172a';
            const buttonText = theme.buttonText || '#ffffff';
            const background = theme.background || 'linear-gradient(135deg, #eef2ff, #e0f2fe)';

            const featureHtml = features
                .slice(0, 3)
                .map((feature, index) => {
                    const icon = feature && feature.icon ? `<span class="feature-icon">${escapeHtml(feature.icon)}</span>` : '';
                    const title = escapeHtml((feature && feature.title) || config.i18n.landingFeatureTitle || 'Feature');
                    const description = escapeHtml((feature && feature.description) || config.i18n.landingFeatureDescription || 'Describe this feature.');

                    return `<article class="feature" data-index="${index}">${icon}<strong>${title}</strong><p>${description}</p></article>`;
                })
                .join('');

            const testimonialHtml = testimonials
                .slice(0, 2)
                .map((item, index) => {
                    const quote = escapeHtml((item && item.quote) || config.i18n.landingTestimonialQuote || 'Great results.');
                    const author = escapeHtml((item && item.author) || config.i18n.landingTestimonialAuthor || 'Customer');
                    const role = escapeHtml((item && item.role) || '');
                    const roleHtml = role ? `<span> · ${role}</span>` : '';

                    return `<blockquote class="testimonial" data-index="${index}"><p>${quote}</p><footer>${author}${roleHtml}</footer></blockquote>`;
                })
                .join('');

            const footerNote = landingPreview.footerNote
                ? `<div class="footer-note">${escapeHtml(landingPreview.footerNote)}</div>`
                : '';

            const heroHeading = escapeHtml(hero.heading || config.i18n.landingHeroHeading || 'Landing page heading');
            const heroSubheading = escapeHtml(hero.subheading || config.i18n.landingHeroSubheading || 'Landing page subheading');
            const heroCtaText = escapeHtml(hero.ctaText || config.i18n.landingHeroCtaLabel || 'Call to action');
            const heroCtaUrl = escapeHtml(hero.ctaUrl || '#');
            const heroImage = hero.image
                ? `<div class="hero-image"><img src="${escapeHtml(hero.image)}" alt="" /></div>`
                : '';

            return `<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>${escapeHtml(config.i18n.previewWindowTitle || 'Landing preview')}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: ${background};
            color: ${textColor};
        }
        .preview-wrapper {
            display: flex;
            min-height: 100vh;
            align-items: center;
            justify-content: center;
            padding: 48px 24px;
            box-sizing: border-box;
        }
        .preview-card {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            max-width: 960px;
            width: 100%;
            box-shadow: 0 30px 60px rgba(15, 23, 42, 0.18);
            padding: 48px;
        }
        .preview-card h1 {
            margin: 0 0 16px;
            font-size: 36px;
        }
        .preview-card p {
            font-size: 18px;
            line-height: 1.6;
            margin: 0 0 20px;
        }
        .preview-card .cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 24px;
            background: ${accent};
            color: ${buttonText};
            border-radius: 999px;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 32px;
        }
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }
        .feature strong {
            display: block;
            margin-bottom: 8px;
        }
        .feature-icon {
            font-size: 28px;
            display: inline-block;
            margin-bottom: 12px;
        }
        .testimonials {
            display: grid;
            gap: 16px;
            margin-bottom: 32px;
        }
        .testimonial {
            background: rgba(255, 255, 255, 0.6);
            padding: 20px 24px;
            border-radius: 16px;
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
        }
        .testimonial footer {
            font-weight: 600;
            margin-top: 12px;
            color: ${accent};
        }
        .hero-image {
            margin-top: 32px;
            text-align: center;
        }
        .hero-image img {
            max-width: 100%;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.12);
        }
        .footer-note {
            margin-top: 24px;
            font-size: 14px;
            color: rgba(15, 23, 42, 0.7);
        }
        @media (max-width: 720px) {
            .preview-card {
                padding: 32px 24px;
            }
        }
    </style>
</head>
<body>
    <div class="preview-wrapper">
        <div class="preview-card">
            <h1>${heroHeading}</h1>
            <p>${heroSubheading}</p>
            <a class="cta" href="${heroCtaUrl}" target="_blank" rel="noopener">${heroCtaText}</a>
            ${heroImage}
            <div class="features">${featureHtml}</div>
            <div class="testimonials">${testimonialHtml}</div>
            ${footerNote}
        </div>
    </div>
</body>
</html>`;
        };

        const openLandingPreviewWindow = () => {
            const previewWindow = window.open('', 'chamberlink-landing-preview', 'width=1024,height=768,scrollbars=yes');

            if (!previewWindow) {
                showError(config.i18n.previewBlocked || 'Please allow pop-ups to open the preview.');
                return;
            }

            previewWindow.document.open();
            previewWindow.document.write(buildLandingPreviewHtml());
            previewWindow.document.close();
        };

        const renderLandingStepContent = () => {
            if (landingStep === 0) {
                return el(
                    'div',
                    { className: 'chamberlink-dashboard__form chamberlink-dashboard__landing-details' },
                    el(
                        'div',
                        null,
                        el('label', null, config.i18n.landingTitle),
                        el('input', {
                            type: 'text',
                            value: landingForm.title,
                            onChange: (event) => handleLandingFieldChange('title', event.target.value),
                            required: true,
                        })
                    ),
                    el(
                        'div',
                        null,
                        el('label', null, config.i18n.landingSlug),
                        el('input', {
                            type: 'text',
                            value: landingForm.slug,
                            onChange: (event) => handleLandingFieldChange('slug', event.target.value),
                            required: true,
                        })
                    ),
                    el(
                        'div',
                        null,
                        el('label', null, config.i18n.landingShortSlug),
                        el('input', {
                            type: 'text',
                            value: landingForm.short_slug,
                            onChange: (event) => handleLandingFieldChange('short_slug', event.target.value),
                            placeholder: config.i18n.slugPlaceholder,
                        })
                    ),
                    el(
                        'div',
                        null,
                        el('label', null, config.i18n.domain),
                        el(
                            'select',
                            {
                                value: landingForm.short_domain,
                                onChange: (event) => handleLandingFieldChange('short_domain', event.target.value),
                            },
                            domains.map((domain) => el('option', { key: domain, value: domain }, domain))
                        )
                    )
                );
            }

            if (landingStep === 1) {
                return el(
                    Fragment,
                    null,
                    el(
                        'fieldset',
                        { className: 'chamberlink-dashboard__landing-section' },
                        el('legend', null, config.i18n.landingHeroHeading),
                        el(
                            'label',
                            null,
                            config.i18n.landingHeroHeading,
                            el('input', {
                                type: 'text',
                                value: landingForm.design.hero.heading,
                                onChange: (event) => handleLandingHeroChange('heading', event.target.value),
                            })
                        ),
                        el(
                            'label',
                            null,
                            config.i18n.landingHeroSubheading,
                            el('textarea', {
                                value: landingForm.design.hero.subheading,
                                onChange: (event) => handleLandingHeroChange('subheading', event.target.value),
                                rows: 3,
                            })
                        ),
                        el(
                            'label',
                            null,
                            config.i18n.landingHeroCtaLabel,
                            el('input', {
                                type: 'text',
                                value: landingForm.design.hero.ctaText,
                                onChange: (event) => handleLandingHeroChange('ctaText', event.target.value),
                            })
                        ),
                        el(
                            'label',
                            null,
                            config.i18n.landingHeroCtaUrl,
                            el('input', {
                                type: 'url',
                                value: landingForm.design.hero.ctaUrl,
                                onChange: (event) => handleLandingHeroChange('ctaUrl', event.target.value),
                            })
                        ),
                        el(
                            'label',
                            null,
                            config.i18n.landingHeroImage,
                            el('input', {
                                type: 'url',
                                value: landingForm.design.hero.image,
                                onChange: (event) => handleLandingHeroChange('image', event.target.value),
                                placeholder: 'https://example.com/image.png',
                            })
                        )
                    ),
                    el(
                        'fieldset',
                        { className: 'chamberlink-dashboard__landing-section' },
                        el('legend', null, config.i18n.landingBrandColor),
                        el(
                            'div',
                            { className: 'chamberlink-dashboard__landing-theme' },
                            el(
                                'label',
                                null,
                                config.i18n.landingBrandColor,
                                el('input', {
                                    type: 'text',
                                    value: landingForm.design.theme.accent,
                                    onChange: (event) => handleLandingThemeChange('accent', event.target.value),
                                })
                            ),
                            el(
                                'label',
                                null,
                                config.i18n.landingBackground,
                                el('input', {
                                    type: 'text',
                                    value: landingForm.design.theme.background,
                                    onChange: (event) => handleLandingThemeChange('background', event.target.value),
                                })
                            ),
                            el(
                                'label',
                                null,
                                config.i18n.landingTextColor,
                                el('input', {
                                    type: 'text',
                                    value: landingForm.design.theme.text,
                                    onChange: (event) => handleLandingThemeChange('text', event.target.value),
                                })
                            ),
                            el(
                                'label',
                                null,
                                config.i18n.landingButtonTextColor,
                                el('input', {
                                    type: 'text',
                                    value: landingForm.design.theme.buttonText,
                                    onChange: (event) => handleLandingThemeChange('buttonText', event.target.value),
                                })
                            )
                        )
                    )
                );
            }

            return el(
                Fragment,
                null,
                el(
                    'fieldset',
                    { className: 'chamberlink-dashboard__landing-section' },
                    el('legend', null, config.i18n.landingFeatures),
                    landingForm.design.features.map((feature, index) =>
                        el(
                            'div',
                            { key: `feature-${index}`, className: 'chamberlink-dashboard__landing-repeatable' },
                            el('label', null, config.i18n.landingFeatureIcon,
                                el('input', {
                                    type: 'text',
                                    value: feature.icon,
                                    onChange: (event) => updateLandingFeature(index, 'icon', event.target.value),
                                })
                            ),
                            el('label', null, config.i18n.landingFeatureTitle,
                                el('input', {
                                    type: 'text',
                                    value: feature.title,
                                    onChange: (event) => updateLandingFeature(index, 'title', event.target.value),
                                })
                            ),
                            el('label', null, config.i18n.landingFeatureDescription,
                                el('textarea', {
                                    value: feature.description,
                                    rows: 3,
                                    onChange: (event) => updateLandingFeature(index, 'description', event.target.value),
                                })
                            ),
                            el(
                                'button',
                                {
                                    type: 'button',
                                    className: 'chamberlink-button chamberlink-button--danger chamberlink-button--small',
                                    onClick: () => removeLandingFeature(index),
                                },
                                config.i18n.landingRemoveFeature
                            )
                        )
                    ),
                    el(
                        'button',
                        {
                            type: 'button',
                            className: 'chamberlink-button chamberlink-button--outline',
                            onClick: addLandingFeature,
                        },
                        config.i18n.landingAddFeature
                    )
                ),
                el(
                    'fieldset',
                    { className: 'chamberlink-dashboard__landing-section' },
                    el('legend', null, config.i18n.landingTestimonials),
                    landingForm.design.testimonials.map((item, index) =>
                        el(
                            'div',
                            { key: `testimonial-${index}`, className: 'chamberlink-dashboard__landing-repeatable' },
                            el('label', null, config.i18n.landingTestimonialQuote,
                                el('textarea', {
                                    value: item.quote,
                                    rows: 3,
                                    onChange: (event) => updateLandingTestimonial(index, 'quote', event.target.value),
                                })
                            ),
                            el('label', null, config.i18n.landingTestimonialAuthor,
                                el('input', {
                                    type: 'text',
                                    value: item.author,
                                    onChange: (event) => updateLandingTestimonial(index, 'author', event.target.value),
                                })
                            ),
                            el('label', null, config.i18n.landingTestimonialRole,
                                el('input', {
                                    type: 'text',
                                    value: item.role,
                                    onChange: (event) => updateLandingTestimonial(index, 'role', event.target.value),
                                })
                            ),
                            el(
                                'button',
                                {
                                    type: 'button',
                                    className: 'chamberlink-button chamberlink-button--danger chamberlink-button--small',
                                    onClick: () => removeLandingTestimonial(index),
                                },
                                config.i18n.landingRemoveTestimonial
                            )
                        )
                    ),
                    el(
                        'button',
                        {
                            type: 'button',
                            className: 'chamberlink-button chamberlink-button--outline',
                            onClick: addLandingTestimonial,
                        },
                        config.i18n.landingAddTestimonial
                    )
                ),
                el(
                    'div',
                    { className: 'chamberlink-dashboard__landing-footer-note' },
                    el('label', null, config.i18n.landingFooterNote),
                    el('input', {
                        type: 'text',
                        value: landingForm.design.footerNote,
                        onChange: (event) =>
                            setLandingForm((state) => ({
                                ...state,
                                design: {
                                    ...state.design,
                                    footerNote: event.target.value,
                                },
                            })),
                    })
                )
            );
        };

        const renderLandingWizardNav = () => {
            const isFirst = landingStep === 0;
            const isLast = landingStep === landingStepsList.length - 1;

            return el(
                'div',
                { className: 'chamberlink-landing-wizard__nav' },
                el(
                    'button',
                    {
                        type: 'button',
                        className: 'chamberlink-button chamberlink-button--ghost',
                        onClick: () => setLandingStep((step) => Math.max(step - 1, 0)),
                        disabled: isFirst || landingSyncing,
                    },
                    config.i18n.wizardBack || 'Back'
                ),
                el(
                    'button',
                    {
                        type: 'button',
                        className: 'chamberlink-button chamberlink-button--outline',
                        onClick: openLandingPreviewWindow,
                        disabled: landingSyncing,
                    },
                    config.i18n.wizardPreview || 'Preview'
                ),
                el(
                    'button',
                    {
                        type: isLast ? 'submit' : 'button',
                        className: 'chamberlink-button chamberlink-button--primary',
                        onClick: isLast
                            ? undefined
                            : () => setLandingStep((step) => Math.min(step + 1, landingStepsList.length - 1)),
                        disabled: landingSyncing || (!isLast && !canAdvanceLandingStep(landingStep)),
                    },
                    isLast
                        ? landingEditingId
                            ? config.i18n.landingUpdate
                            : config.i18n.landingCreate
                        : config.i18n.wizardNext || 'Next'
                )
            );
        };





        const renderLandingTab = () =>
            el(
                Fragment,
                null,
                el(
                    'div',
                    { className: 'chamberlink-dashboard__panel chamberlink-dashboard__landing-panel' },
                    el(
                        'div',
                        { className: 'chamberlink-dashboard__landing-grid' },
                        el(
                            'form',
                            {
                                className: 'chamberlink-dashboard__landing-form',
                                onSubmit: handleLandingSubmit,
                            },
                            el(
                                'div',
                                { className: 'chamberlink-dashboard__landing-heading' },
                                el(
                                    'h3',
                                    { className: 'chamberlink-dashboard__section-title' },
                                    landingEditingId ? config.i18n.landingUpdate : config.i18n.landingCreate
                                ),
                                el('p', { className: 'chamberlink-dashboard__muted' }, config.i18n.landingDesignHelp),
                                el('span', { className: 'chamberlink-dashboard__limit-indicator' }, formatUsageRemaining('landingPages'))
                            ),
                            el(
                                'div',
                                { className: 'chamberlink-landing-wizard__steps' },
                                landingStepsList.map((step, index) =>
                                    el(
                                        'div',
                                        {
                                            key: step.key,
                                            className: `chamberlink-landing-wizard__step${index === landingStep ? ' is-active' : ''}${index < landingStep ? ' is-complete' : ''}`,
                                        },
                                        el('span', { className: 'chamberlink-landing-wizard__step-index' }, index + 1),
                                        el('span', { className: 'chamberlink-landing-wizard__step-label' }, step.label)
                                    )
                                )
                            ),
                            el('div', { className: 'chamberlink-landing-wizard__content' }, renderLandingStepContent()),
                            (landingForm.landing_url || landingForm.short_url)
                                ? el(
                                      'div',
                                      { className: 'chamberlink-dashboard__landing-links' },
                                      landingForm.landing_url
                                          ? el(
                                                'div',
                                                null,
                                                el('strong', null, config.i18n.landingUrl),
                                                el(
                                                    'span',
                                                    {
                                                        className: 'chamberlink-tag',
                                                        onClick: () => copyToClipboard(landingForm.landing_url),
                                                    },
                                                    landingForm.landing_url
                                                )
                                            )
                                          : null,
                                      landingForm.short_url
                                          ? el(
                                                'div',
                                                null,
                                                el('strong', null, config.i18n.landingShortUrl),
                                                el(
                                                    'span',
                                                    {
                                                        className: 'chamberlink-tag',
                                                        onClick: () => copyToClipboard(landingForm.short_url),
                                                    },
                                                    landingForm.short_url
                                                )
                                            )
                                          : null
                                  )
                                : null,
                            renderLandingWizardNav(),
                            el(
                                'div',
                                { className: 'chamberlink-landing-wizard__footer' },
                                el(
                                    'button',
                                    {
                                        type: 'button',
                                        className: 'chamberlink-button chamberlink-button--ghost',
                                        onClick: resetLandingForm,
                                        disabled: landingSyncing,
                                    },
                                    config.i18n.landingReset
                                ),
                                landingSyncing && el('span', { className: 'chamberlink-dashboard__muted' }, config.i18n.landingSyncing)
                            )
                        ),
                        el(
                            'div',
                            { className: 'chamberlink-dashboard__landing-preview-card' },
                            el('h3', { className: 'chamberlink-dashboard__section-title' }, config.i18n.landingPreview),
                            renderLandingPreview()
                        )
                    )
                ),
                el(
                    'div',
                    { className: 'chamberlink-dashboard__panel chamberlink-dashboard__landing-table' },
                    el(
                        'div',
                        { className: 'chamberlink-dashboard__landing-list-header' },
                        el('h3', { className: 'chamberlink-dashboard__section-title' }, config.i18n.linkListHeading),
                        el(
                            'label',
                            { className: 'chamberlink-dashboard__search chamberlink-dashboard__landing-search' },
                            el('span', null, config.i18n.searchLabel),
                            el('input', {
                                type: 'search',
                                value: landingSearch,
                                onChange: (event) => setLandingSearch(event.target.value),
                                placeholder: config.i18n.searchPlaceholder,
                            })
                        )
                    ),
                    filteredLandingPages && filteredLandingPages.length
                        ? el(
                              'table',
                              { className: 'chamberlink-dashboard__table' },
                              el(
                                  'thead',
                                  null,
                                  el(
                                      'tr',
                                      null,
                                      el('th', null, config.i18n.title),
                                      el('th', null, config.i18n.landingUrl),
                                      el('th', null, config.i18n.landingShortUrl),
                                      el('th', null, config.i18n.actionsHeading)
                                  )
                              ),
                              el(
                                  'tbody',
                                  null,
                                  filteredLandingPages.map((page) =>
                                      el(
                                          'tr',
                                          { key: page.id },
                                          el('td', null, page.title || config.i18n.untitledLink),
                                          el(
                                              'td',
                                              null,
                                              page.landing_url
                                                  ? el(
                                                        'span',
                                                        {
                                                            className: 'chamberlink-tag',
                                                            onClick: () => copyToClipboard(page.landing_url),
                                                        },
                                                        page.landing_url
                                                    )
                                                  : el('span', { className: 'chamberlink-dashboard__muted' }, config.i18n.noneLabel)
                                          ),
                                          el(
                                              'td',
                                              null,
                                              page.short_url
                                                  ? el(
                                                        'span',
                                                        {
                                                            className: 'chamberlink-tag',
                                                            onClick: () => copyToClipboard(page.short_url),
                                                        },
                                                        page.short_url
                                                    )
                                                  : el('span', { className: 'chamberlink-dashboard__muted' }, config.i18n.noneLabel)
                                          ),
                                          el(
                                              'td',
                                              null,
                                              el(
                                                  'div',
                                                  { className: 'chamberlink-dashboard__table-actions' },
                                                  el(
                                                      'button',
                                                      {
                                                          type: 'button',
                                                          className: 'chamberlink-button chamberlink-button--small',
                                                          onClick: () => handleLandingEdit(page),
                                                      },
                                                      config.i18n.edit
                                                  ),
                                                  el(
                                                      'button',
                                                      {
                                                          type: 'button',
                                                          className: 'chamberlink-button chamberlink-button--small chamberlink-button--danger',
                                                          onClick: () => handleLandingDelete(page),
                                                          disabled: landingSyncing,
                                                      },
                                                      config.i18n.delete
                                                  )
                                              )
                                          )
                                      )
                                  )
                              )
                          )
                        : el('p', { className: 'chamberlink-dashboard__empty' }, config.i18n.landingEmpty)
                )
            );

        const renderAnalyticsDetail = () => {
            if (!selectedLink) {
                return el('p', null, config.i18n.analyticsInstructions);
            }

            const utmSummary = selectedLink.utm_params || {};
            const hasUtm = Object.keys(utmSummary).length > 0;

            return el(
                Fragment,
                null,
                el(
                    'div',
                    { className: 'chamberlink-dashboard__link-meta' },
                    el('div', null, el('h3', null, selectedLink.title || selectedLink.slug), el('p', null, selectedLink.short_url)),
                    el('div', { className: 'chamberlink-dashboard__link-meta-grid' },
                        el('div', null, el('strong', null, config.i18n.linkCreatedLabel), el('p', null, formatDisplayDate(selectedLink.created_at))),
                        el('div', null, el('strong', null, config.i18n.linkUpdatedLabel), el('p', null, formatDisplayDate(selectedLink.updated_at))),
                        el('div', null, el('strong', null, selectedLink.is_expired ? config.i18n.linkExpiredLabel : config.i18n.linkExpiresLabel), el('p', null, selectedLink.expires_at ? formatDisplayDate(selectedLink.expires_at) : config.i18n.noneLabel))
                    ),
                    el('div', { className: 'chamberlink-dashboard__link-notes' },
                        el('strong', null, config.i18n.notesHeading),
                        el('p', null, selectedLink.notes ? selectedLink.notes : config.i18n.notesEmpty)
                    ),
                    el('div', { className: 'chamberlink-dashboard__utm-summary' },
                        el('strong', null, config.i18n.utmSummaryHeading),
                        hasUtm
                            ? el(
                                  'ul',
                                  null,
                                  Object.entries(utmSummary).map(([key, value]) =>
                                      el('li', { key }, `${key.replace('utm_', '').toUpperCase()}: ${value}`)
                                  )
                              )
                            : el('p', null, config.i18n.utmSummaryEmpty)
                    )
                ),
                analyticsLoading
                    ? el('p', null, config.i18n.analyticsLoading)
                    : analytics
                    ? el(
                          Fragment,
                          null,
                          el(
                              'div',
                              { className: 'chamberlink-dashboard__analytics-cards' },
                              el(
                                  'div',
                                  { className: 'chamberlink-dashboard__card' },
                                  el('h4', null, config.i18n.totalClicksLabel),
                                  el('strong', null, formatNumber(analytics.total_clicks))
                              ),
                              el(
                                  'div',
                                  { className: 'chamberlink-dashboard__card' },
                                  el('h4', null, config.i18n.bestDayLabel),
                                  el('strong', null, analytics.best_day ? `${analytics.best_day.day} (${formatNumber(analytics.best_day.total)})` : config.i18n.bestDayFallback)
                              ),
                              analyticsQrImage &&
                                  el(
                                      'div',
                                      { className: 'chamberlink-dashboard__card chamberlink-dashboard__qr-card' },
                                      el('h4', null, config.i18n.qrCode),
                                      el('img', { src: analyticsQrImage, alt: config.i18n.qrCode }),
                                      el(
                                          'a',
                                          {
                                              href: analyticsQrImage,
                                              download: `${selectedLink.slug || 'short-link'}-qr.png`,
                                              className: 'chamberlink-button chamberlink-button--primary',
                                          },
                                          config.i18n.qrDownload
                                      )
                                  )
                          ),
                          el(
                              'div',
                              { className: 'chamberlink-dashboard__analytics-grid' },
                              el(
                                  'div',
                                  { className: 'chamberlink-dashboard__card' },
                                  el('h4', null, config.i18n.dailyChartLabel),
                                  el('div', { className: 'chamberlink-dashboard__chart-wrapper' }, el('canvas', { ref: dailyChartRef }))
                              ),
                              el(
                                  'div',
                                  { className: 'chamberlink-dashboard__card' },
                                  el('h4', null, config.i18n.referrersChartLabel),
                                  analytics.referers && analytics.referers.length
                                      ? el('div', { className: 'chamberlink-dashboard__chart-wrapper' }, el('canvas', { ref: referrersChartRef }))
                                      : el('p', null, config.i18n.noReferrers)
                              ),
                              el(
                                  'div',
                                  { className: 'chamberlink-dashboard__card' },
                                  el('h4', null, config.i18n.countriesChartLabel),
                                  analytics.countries && analytics.countries.length
                                      ? el('div', { className: 'chamberlink-dashboard__chart-wrapper' }, el('canvas', { ref: countriesChartRef }))
                                      : el('p', null, config.i18n.noCountries)
                              ),
                              el(
                                  'div',
                                  { className: 'chamberlink-dashboard__card' },
                                  el('h4', null, config.i18n.variantPerformanceLabel),
                                  analytics.variants && analytics.variants.length
                                      ? el('div', { className: 'chamberlink-dashboard__chart-wrapper' }, el('canvas', { ref: variantsChartRef }))
                                      : el('p', null, config.i18n.variantPerformanceEmpty)
                              ),
                              el(
                                  'div',
                                  { className: 'chamberlink-dashboard__card chamberlink-dashboard__recent' },
                                  el('h4', null, config.i18n.recentClicksLabel),
                                  analytics.recent && analytics.recent.length
                                      ? el(
                                            'ul',
                                            null,
                                            analytics.recent.map((row, index) =>
                                                el(
                                                    'li',
                                                    { key: `recent-${index}` },
                                                    el('strong', null, formatDisplayDate(row.clicked_at)),
                                                    el('span', null, row.referer || config.i18n.directTrafficLabel),
                                                    row.variant && el('em', null, `${config.i18n.variantLabelShort}: ${row.variant}`),
                                                    row.country && el('span', null, `${config.i18n.countryLabel}: ${row.country}`)
                                                )
                                            )
                                        )
                                      : el('p', null, config.i18n.recentClicksEmpty)
                              )
                          )
                      )
                    : el('p', null, config.i18n.analyticsEmpty)
            );
        };

        const renderAnalyticsTab = () => {
            if (analyticsView === 'list') {
                return renderAnalyticsList();
            }

            return el(
                'div',
                { className: 'chamberlink-dashboard__panel' },
                el(
                    'button',
                    {
                        type: 'button',
                        className: 'chamberlink-button chamberlink-button--ghost chamberlink-dashboard__back-button',
                        onClick: () => {
                            setAnalyticsView('list');
                            setSelectedLink(null);
                        },
                    },
                    config.i18n.analyticsBackToList
                ),
                renderAnalyticsDetail()
            );
        };

        return el(
            Fragment,
            null,
            el(
                'div',
                { className: 'chamberlink-dashboard__header' },
                el(
                    'div',
                    null,
                    el('h2', null, config.i18n.dashboardHeading || 'ChamberLink Dashboard'),
                    el('p', null, config.i18n.dashboardSubtitle || `Welcome, ${config.user && config.user.name ? config.user.name : 'user'}`)
                ),
                el(
                    'div',
                    { className: 'chamberlink-dashboard__notices' },
                    message && el('div', { className: 'notice notice-success' }, message),
                    error && el('div', { className: 'notice notice-error' }, error)
                )
            ),
            renderUsageLimits(),
            renderSummaryCards(),
            el(
                'div',
                { className: 'chamberlink-dashboard__nav' },
                navButton(TABS.ALL_LINKS, config.i18n.allLinksTab || 'All Short Links'),
                navButton(TABS.CREATE, config.i18n.linksTab),
                navButton(TABS.LANDING, config.i18n.landingTab),
                navButton(TABS.QR, config.i18n.qrTab),
                navButton(TABS.ANALYTICS, config.i18n.analyticsTab)
            ),
            activeTab === TABS.ALL_LINKS && renderAllLinksTab(),
            activeTab === TABS.CREATE && renderCreateLinkTab(),
            activeTab === TABS.LANDING && renderLandingTab(),
            activeTab === TABS.QR && renderQrTab(),
            activeTab === TABS.ANALYTICS && renderAnalyticsTab()
        );
    };

    const mountNode = document.getElementById('chamberlink-dashboard');

    if (!mountNode) {
        return;
    }

    const elementLibrary = wp.element || {};

    if (typeof elementLibrary.createRoot === 'function') {
        const root = elementLibrary.createRoot(mountNode);
        root.render(el(DashboardApp));
        return;
    }

    if (typeof elementLibrary.render === 'function') {
        elementLibrary.render(el(DashboardApp), mountNode);
        return;
    }

    if (window.ReactDOM && typeof window.ReactDOM.render === 'function') {
        window.ReactDOM.render(el(DashboardApp), mountNode);
    }
})(window.wp || {}, window.ChamberLinkDashboard || {});
