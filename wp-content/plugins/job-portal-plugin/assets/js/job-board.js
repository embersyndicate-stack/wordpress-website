(function() {
    const { createElement: h, useState, useEffect, useMemo } = wp.element;
    const { __ } = wp.i18n;

    const restFetch = (path, options = {}) => {
        const cleanPath = path.startsWith('/') ? path.substring(1) : path;
        const headers = options.headers ? { ...options.headers } : {};

        headers['X-WP-Nonce'] = JobPortalBoardData.nonce;

        if (!(options.body instanceof FormData) && !headers['Content-Type'] && options.body) {
            headers['Content-Type'] = 'application/json';
        }

        return fetch(`${JobPortalBoardData.restUrl}${cleanPath}`, {
            credentials: 'include',
            ...options,
            headers,
        }).then(response => {
            if (!response.ok) {
                return response.json().then(data => {
                    throw new Error(data.message || __('Request failed', 'job-portal'));
                }).catch(() => {
                    throw new Error(__('Request failed', 'job-portal'));
                });
            }

            if (response.status === 204) {
                return null;
            }

            const contentType = response.headers.get('content-type') || '';
            if (contentType.includes('application/json')) {
                return response.json();
            }

            return response;
        });
    };

    const Pagination = ({ page, totalPages, onChange }) => {
        if (totalPages <= 1) {
            return null;
        }

        const pages = [];
        const maxButtons = 5;
        const half = Math.floor(maxButtons / 2);
        let start = Math.max(1, page - half);
        let end = Math.min(totalPages, start + maxButtons - 1);

        if (end - start + 1 < maxButtons) {
            start = Math.max(1, end - maxButtons + 1);
        }

        for (let i = start; i <= end; i++) {
            pages.push(h('button', {
                key: `page-${i}`,
                className: `dpro-pagination__button ${i === page ? 'is-active' : ''}`,
                onClick: () => onChange(i),
            }, i));
        }

        return h('div', { className: 'dpro-pagination' }, [
            h('button', {
                className: 'dpro-pagination__button',
                onClick: () => onChange(Math.max(1, page - 1)),
                disabled: page <= 1,
            }, __('Previous', 'job-portal')),
            ...pages,
            h('button', {
                className: 'dpro-pagination__button',
                onClick: () => onChange(Math.min(totalPages, page + 1)),
                disabled: page >= totalPages,
            }, __('Next', 'job-portal')),
        ]);
    };

    const SearchBar = ({ draftFilters, onDraftChange, onApply, showAdvanced, onToggleAdvanced, forms, categories }) => {
        return h('div', { className: 'dpro-search' }, [
            h('div', { className: 'dpro-search__basic' }, [
                h('input', {
                    type: 'search',
                    className: 'dpro-input',
                    placeholder: __('Search by title or keyword', 'job-portal'),
                    value: draftFilters.search,
                    onChange: event => onDraftChange({ ...draftFilters, search: event.target.value }),
                }),
                h('button', {
                    className: 'dpro-button',
                    onClick: onApply,
                }, __('Search', 'job-portal')),
                h('button', {
                    className: 'dpro-button dpro-button--ghost',
                    type: 'button',
                    onClick: () => onToggleAdvanced(!showAdvanced),
                }, showAdvanced ? __('Hide filters', 'job-portal') : __('Advanced filters', 'job-portal')),
            ]),
            showAdvanced ? h('div', { className: 'dpro-search__advanced' }, [
                h('div', { className: 'dpro-field' }, [
                    h('label', {}, __('Application Form', 'job-portal')),
                    h('select', {
                        className: 'dpro-input',
                        value: draftFilters.form_id,
                        onChange: event => onDraftChange({ ...draftFilters, form_id: event.target.value }),
                    }, [
                        h('option', { value: '' }, __('Any form', 'job-portal')),
                        ...forms.map(form => h('option', { key: form.id, value: form.id }, form.name)),
                    ]),
                ]),
                h('div', { className: 'dpro-field' }, [
                    h('label', {}, __('Employment type', 'job-portal')),
                    h('input', {
                        type: 'text',
                        className: 'dpro-input',
                        value: draftFilters.employment,
                        onChange: event => onDraftChange({ ...draftFilters, employment: event.target.value }),
                        placeholder: __('Full time, contract, part time…', 'job-portal'),
                    }),
                ]),
                h('div', { className: 'dpro-field' }, [
                    h('label', {}, __('Category', 'job-portal')),
                    h('select', {
                        className: 'dpro-input',
                        value: draftFilters.category,
                        onChange: event => onDraftChange({ ...draftFilters, category: event.target.value }),
                    }, [
                        h('option', { value: '' }, __('Any category', 'job-portal')),
                        ...categories.map(category => h('option', { key: category.id, value: category.id }, category.name)),
                    ]),
                ]),
            ]) : null,
        ]);
    };

    const JobCard = ({ job, onView }) => {
        return h('article', { className: 'dpro-list-card' }, [
            job.company_logo ? h('img', {
                className: 'dpro-list-card__logo',
                src: job.company_logo.url,
                alt: job.company_name || job.title,
            }) : h('div', { className: 'dpro-list-card__logo is-placeholder' }, job.company_name ? job.company_name.charAt(0) : 'J'),
            h('div', { className: 'dpro-list-card__info' }, [
                h('h3', { className: 'dpro-list-card__title' }, job.title),
                h('div', { className: 'dpro-list-card__meta' }, [
                    job.company_name ? h('span', {}, job.company_name) : null,
                    job.employment ? h('span', {}, job.employment) : null,
                ].filter(Boolean)),
                h('div', { className: 'dpro-list-card__details' }, [
                    job.salary ? h('span', { className: 'dpro-list-card__salary' }, job.salary) : null,
                    job.location ? h('span', { className: 'dpro-list-card__location' }, job.location) : null,
                ].filter(Boolean)),
            ]),
            h('div', { className: 'dpro-list-card__actions' }, [
                h('button', {
                    className: 'dpro-button dpro-button--outline',
                    onClick: () => onView(job),
                }, __('View', 'job-portal')),
            ]),
        ]);
    };

    const JobModal = ({ job, onClose, onApplyStart, onSubmitted }) => {
        if (!job) {
            return null;
        }

        const form = job.form;
        const [mode, setMode] = useState('details');
        const [fields, setFields] = useState(() => {
            if (!form) {
                return [];
            }
            return form.fields.map(field => ({
                label: field.label,
                type: field.type,
                options: field.options || [],
                required: field.required,
                value: '',
            }));
        });
        const [resume, setResume] = useState(null);
        const [error, setError] = useState('');
        const [saving, setSaving] = useState(false);

        useEffect(() => {
            if (!form) {
                setFields([]);
                setMode('details');
                return;
            }
            setFields(form.fields.map(field => ({
                label: field.label,
                type: field.type,
                options: field.options || [],
                required: field.required,
                value: '',
            })));
            setMode('details');
            setResume(null);
            setError('');
        }, [form, job.id]);

        const updateField = (index, value) => {
            setFields(current => {
                const next = [...current];
                next[index] = { ...next[index], value };
                return next;
            });
        };

        const startApplication = () => {
            if (!JobPortalBoardData.currentUser.isLoggedIn) {
                setError(__('You must be logged in to apply.', 'job-portal'));
                return;
            }

            if (!form) {
                setError(__('No application form is available for this job.', 'job-portal'));
                return;
            }

            setMode('apply');
            setError('');
            if (onApplyStart) {
                onApplyStart(job);
            }
        };

        const submit = () => {
            if (!form) {
                setError(__('No application form is available for this job.', 'job-portal'));
                return;
            }

            const missing = fields.find(field => field.required && !field.value);
            if (missing) {
                setError(__('Please complete required fields.', 'job-portal'));
                return;
            }

            setSaving(true);
            setError('');

            const body = new FormData();
            body.append('job_id', job.id);
            body.append('fields', JSON.stringify(fields.map(field => ({
                label: field.label,
                value: field.value,
            }))));

            if (resume) {
                body.append('resume', resume);
            }

            restFetch('/applications', {
                method: 'POST',
                body,
            }).then(() => {
                onSubmitted();
            }).catch(err => {
                setError(err.message);
            }).finally(() => setSaving(false));
        };

        const renderField = (field, index) => {
            const common = {
                value: field.value,
                onChange: event => updateField(index, event.target.value),
                className: 'dpro-input',
            };

            let input;
            switch (field.type) {
                case 'textarea':
                    input = h('textarea', { ...common, rows: 4 });
                    break;
                case 'select':
                    input = h('select', { ...common }, [
                        h('option', { value: '' }, __('Select an option', 'job-portal')),
                        ...field.options.map(option => h('option', { value: option, key: option }, option)),
                    ]);
                    break;
                default:
                    input = h('input', { ...common, type: field.type || 'text' });
            }

            return h('label', { className: 'dpro-field', key: `${field.label}-${index}` }, [
                h('span', {}, field.label + (field.required ? ' *' : '')),
                input,
            ]);
        };

        return h('div', { className: 'dpro-modal' }, [
            h('div', { className: 'dpro-modal__content' }, [
                h('button', {
                    className: 'dpro-modal__close',
                    onClick: onClose,
                    'aria-label': __('Close', 'job-portal'),
                }, '×'),
                h('div', { className: 'dpro-modal__header' }, [
                    job.company_logo ? h('img', {
                        className: 'dpro-modal__logo',
                        src: job.company_logo.url,
                        alt: job.company_name || job.title,
                    }) : null,
                    h('div', { className: 'dpro-modal__heading' }, [
                        h('h2', { className: 'dpro-modal__title' }, job.title),
                        job.company_name ? h('p', { className: 'dpro-modal__company' }, job.company_name) : null,
                        h('div', { className: 'dpro-modal__meta' }, [
                            job.employment ? h('span', {}, job.employment) : null,
                            job.salary ? h('span', {}, job.salary) : null,
                            job.location ? h('span', {}, job.location) : null,
                        ].filter(Boolean)),
                    ]),
                ]),
                job.categories && job.categories.length ? h('div', { className: 'dpro-modal__categories' }, job.categories.map(category =>
                    h('span', { className: 'dpro-chip', key: category.id }, category.name)
                )) : null,
                error ? h('div', { className: 'dpro-notice dpro-notice--error' }, error) : null,
                mode === 'details' ? h('div', { className: 'dpro-modal__body' }, [
                    h('div', {
                        className: 'dpro-modal__description',
                        dangerouslySetInnerHTML: { __html: job.content },
                    }),
                    h('div', { className: 'dpro-modal__footer' }, [
                        job.form_id ? h('button', {
                            className: 'dpro-button',
                            onClick: startApplication,
                        }, __('Apply now', 'job-portal')) : h('span', { className: 'dpro-modal__info' }, __('Applications are not currently open for this role.', 'job-portal')),
                        h('a', {
                            className: 'dpro-button dpro-button--ghost',
                            href: job.permalink,
                            target: '_blank',
                            rel: 'noopener noreferrer',
                        }, __('View full listing', 'job-portal')),
                    ]),
                ]) : h('div', { className: 'dpro-modal__body' }, [
                    form && form.fields.length ? fields.map(renderField) : h('p', {}, __('This job does not currently accept applications.', 'job-portal')),
                    h('label', { className: 'dpro-field' }, [
                        h('span', {}, __('Resume', 'job-portal')),
                        h('input', {
                            type: 'file',
                            className: 'dpro-input',
                            onChange: event => setResume(event.target.files[0] || null),
                        })
                    ]),
                    h('div', { className: 'dpro-modal__footer' }, [
                        h('button', {
                            className: 'dpro-button',
                            onClick: submit,
                            disabled: saving,
                        }, saving ? __('Submitting…', 'job-portal') : __('Submit application', 'job-portal')),
                        h('button', {
                            className: 'dpro-button dpro-button--ghost',
                            onClick: () => setMode('details'),
                        }, __('Back to details', 'job-portal')),
                    ]),
                ]),
            ]),
        ]);
    };

    const Notice = ({ message, type = 'info', onDismiss }) => {
        if (!message) {
            return null;
        }

        return h('div', { className: `dpro-notice dpro-notice--${type}` }, [
            h('span', {}, message),
            onDismiss ? h('button', {
                className: 'dpro-button dpro-button--ghost',
                onClick: onDismiss,
            }, '×') : null,
        ]);
    };

    const JobBoardApp = () => {
        const [jobs, setJobs] = useState([]);
        const [page, setPage] = useState(1);
        const [perPage, setPerPage] = useState(JobPortalBoardData.perPage || 10);
        const [totalPages, setTotalPages] = useState(1);
        const [totalJobs, setTotalJobs] = useState(0);
        const [loading, setLoading] = useState(false);
        const [error, setError] = useState('');
        const [filters, setFilters] = useState({ search: '', employment: '', form_id: '', category: '' });
        const [draftFilters, setDraftFilters] = useState(filters);
        const [showAdvanced, setShowAdvanced] = useState(false);
        const [jobModal, setJobModal] = useState(null);
        const [notice, setNotice] = useState('');

        const forms = useMemo(() => JobPortalBoardData.forms || [], []);
        const [categories, setCategories] = useState(JobPortalBoardData.categories || []);

        const recordJobEvent = (event, jobIds) => {
            if (!jobIds || !jobIds.length) {
                return;
            }

            restFetch('/jobs/events', {
                method: 'POST',
                body: JSON.stringify({ event, job_ids: jobIds }),
            }).catch(() => {});
        };

        const loadJobs = (pageNumber = page, nextFilters = filters, nextPerPage = perPage) => {
            setLoading(true);
            setError('');

            const params = new URLSearchParams();
            params.append('per_page', nextPerPage);
            params.append('page', pageNumber);

            if (nextFilters.search) {
                params.append('search', nextFilters.search);
            }
            if (nextFilters.form_id) {
                params.append('form_id', nextFilters.form_id);
            }
            if (nextFilters.category) {
                params.append('category', nextFilters.category);
            }
            if (nextFilters.employment) {
                params.append('employment', nextFilters.employment);
            }

            restFetch(`/jobs?${params.toString()}`).then(data => {
                if (Array.isArray(data)) {
                    setJobs(data);
                    setTotalJobs(data.length);
                    setTotalPages(1);
                    recordJobEvent('impression', data.map(job => job.id));
                } else {
                    const items = data.items || [];
                    setJobs(items);
                    setTotalJobs(data.total || 0);
                    setTotalPages(data.total_pages || 1);
                    recordJobEvent('impression', items.map(job => job.id));
                }
                setPage(pageNumber);
                setFilters(nextFilters);
                setPerPage(nextPerPage);
            }).catch(err => {
                setError(err.message);
            }).finally(() => setLoading(false));
        };

        useEffect(() => {
            loadJobs(1, filters, perPage);
            // eslint-disable-next-line react-hooks/exhaustive-deps
        }, []);

        useEffect(() => {
            restFetch('/categories').then(setCategories).catch(() => {});
        }, []);

        const handlePageChange = nextPage => {
            if (nextPage === page) {
                return;
            }
            loadJobs(nextPage, filters, perPage);
        };

        const handleSearch = () => {
            loadJobs(1, draftFilters, perPage);
        };

        const handlePerPageChange = value => {
            const size = parseInt(value, 10) || perPage;
            loadJobs(1, filters, size);
        };

        const openJob = job => {
            recordJobEvent('detail', [job.id]);

            const showModal = form => {
                setJobModal({ ...job, form });
            };

            if (!job.form_id) {
                showModal(null);
                return;
            }

            if (job.form) {
                showModal(job.form);
                return;
            }

            restFetch(`/forms/${job.form_id}`, { method: 'GET' }).then(form => {
                showModal(form);
            }).catch(() => {
                setNotice(__('The application form for this role could not be loaded.', 'job-portal'));
                showModal(null);
            });
        };

        const handleApplicationSubmitted = () => {
            setJobModal(null);
            setNotice(__('Thank you! Your application has been submitted.', 'job-portal'));
        };

        return h('div', { className: 'dpro-board-container' }, [
            h('header', { className: 'dpro-board-header' }, [
                h('div', { className: 'dpro-board-header__titles' }, [
                    h('h1', {}, __('Open Roles', 'job-portal')),
                    h('p', {}, __('Browse current opportunities and apply directly from this page.', 'job-portal')),
                ]),
                h(SearchBar, {
                    draftFilters,
                    onDraftChange: setDraftFilters,
                    onApply: handleSearch,
                    showAdvanced,
                    onToggleAdvanced: setShowAdvanced,
                    forms,
                    categories,
                }),
            ]),
            h(Notice, { message: notice, onDismiss: () => setNotice('') }),
            error ? h(Notice, { message: error, type: 'error', onDismiss: () => setError('') }) : null,
            loading ? h('div', { className: 'dpro-loading' }, __('Loading jobs…', 'job-portal')) : null,
            !loading && !jobs.length ? h('p', { className: 'dpro-empty' }, __('No jobs matched your filters. Try adjusting your search.', 'job-portal')) : null,
            !loading && jobs.length ? h('div', { className: 'dpro-board-list' }, jobs.map(job => h(JobCard, {
                key: job.id,
                job,
                onView: openJob,
            }))) : null,
            !loading && jobs.length ? h('div', { className: 'dpro-board-footer' }, [
                h('div', { className: 'dpro-board-footer__summary' }, [
                    h('span', {}, __('Showing', 'job-portal') + ` ${jobs.length} ${__('of', 'job-portal')} ${totalJobs} ${__('opportunities', 'job-portal')}`),
                    h('label', { className: 'dpro-board-footer__per-page' }, [
                        h('span', {}, __('Per page', 'job-portal')),
                        h('select', {
                            className: 'dpro-input',
                            value: perPage,
                            onChange: event => handlePerPageChange(event.target.value),
                        }, [10, 20, 30, 50].map(size => h('option', { key: size, value: size }, size))),
                    ]),
                ]),
                h(Pagination, {
                    page,
                    totalPages,
                    onChange: handlePageChange,
                }),
            ]) : null,
            jobModal ? h(JobModal, {
                job: jobModal,
                onClose: () => setJobModal(null),
                onApplyStart: currentJob => recordJobEvent('apply', [currentJob.id]),
                onSubmitted: handleApplicationSubmitted,
            }) : null,
        ]);
    };

    const mountBoard = () => {
        const root = document.getElementById('dpro-job-board-root');
        if (!root) {
            return;
        }

        if (wp.element.createRoot) {
            const rootInstance = wp.element.createRoot(root);
            rootInstance.render(h(JobBoardApp));
        } else {
            wp.element.render(h(JobBoardApp), root);
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mountBoard);
    } else {
        mountBoard();
    }
})();