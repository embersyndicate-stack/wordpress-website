(function() {
    const { createElement: h, useState, useEffect, useRef } = wp.element;
    const { __ } = wp.i18n;

    const restFetch = (path, options = {}) => {
        const cleanPath = path.startsWith('/') ? path.substring(1) : path;
        const headers = options.headers || {};
        headers['X-WP-Nonce'] = JobPortalData.nonce;

        if (!(options.body instanceof FormData) && !headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
        }

        return fetch(`${JobPortalData.restUrl}${cleanPath}`, {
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

    const Tabs = ({ activeTab, onChange }) => {
        const tabs = [
            { id: 'jobs', label: __('Jobs', 'job-portal') },
        ];

        if (JobPortalData.currentUser.canManage) {
            tabs.push({ id: 'applications', label: __('Applications', 'job-portal') });
            tabs.push({ id: 'analytics', label: __('Analytics', 'job-portal') });
            tabs.push({ id: 'forms', label: __('Forms', 'job-portal') });
        }

        return h('div', { className: 'jp-tabs' }, tabs.map(tab =>
            h('button', {
                key: tab.id,
                className: `jp-tab ${activeTab === tab.id ? 'is-active' : ''}`,
                onClick: () => onChange(tab.id),
            }, tab.label)
        ));
    };

    const JobCard = ({ job, onApply, onEdit, onDelete, canManage }) => {
        return h('div', { className: 'jp-card' }, [
            h('div', { className: 'jp-card__header' }, [
                h('div', { className: 'jp-card__title-group' }, [
                    h('h3', { key: 'title' }, job.title),
                    job.company_name ? h('span', { className: 'jp-card__company', key: 'company' }, job.company_name) : null,
                ]),
                job.company_logo ? h('img', {
                    key: 'logo',
                    className: 'jp-card__logo',
                    src: job.company_logo.url,
                    alt: job.company_name || job.title,
                }) : null,
            ]),
            h('div', { className: 'jp-card__meta-row' }, [
                job.location ? h('span', { className: 'jp-card__location', key: 'location' }, job.location) : null,
                job.salary ? h('span', { className: 'jp-card__salary', key: 'salary' }, job.salary) : null,
                job.employment ? h('span', { className: 'jp-card__type', key: 'type' }, job.employment) : null,
            ].filter(Boolean)),
            h('div', {
                className: 'jp-card__content',
                key: 'content',
                dangerouslySetInnerHTML: { __html: job.excerpt }
            }),
            job.categories && job.categories.length ? h('div', { className: 'jp-card__categories' }, job.categories.map(category =>
                h('span', { className: 'jp-chip', key: category.id }, category.name)
            )) : null,
            h('div', { className: 'jp-card__footer' }, [
                h('button', {
                    key: 'apply',
                    className: 'jp-button',
                    onClick: () => onApply(job),
                }, __('Apply', 'job-portal')),
                canManage ? h('button', {
                    key: 'edit',
                    className: 'jp-button jp-button--secondary',
                    onClick: () => onEdit(job),
                }, __('Edit', 'job-portal')) : null,
                canManage ? h('button', {
                    key: 'delete',
                    className: 'jp-button jp-button--danger',
                    onClick: () => onDelete(job),
                }, __('Delete', 'job-portal')) : null,
            ])
        ]);
    };

    const JobForm = ({ job, forms, categories, defaultFormId, onSubmit, onCancel }) => {
        const [title, setTitle] = useState(job ? job.title : '');
        const [content, setContent] = useState(job ? job.rawContent || '' : '');
        const [location, setLocation] = useState(job ? job.location || '' : '');
        const [formId, setFormId] = useState(job ? job.form_id || defaultFormId || '' : (defaultFormId || ''));
        const [companyName, setCompanyName] = useState(job ? job.company_name || '' : '');
        const [salary, setSalary] = useState(job ? job.salary || '' : '');
        const [employmentType, setEmploymentType] = useState(job ? job.employment || '' : '');
        const [selectedCategories, setSelectedCategories] = useState(() => {
            if (!job || !Array.isArray(job.categories)) {
                return [];
            }
            return job.categories.map(category => category.id);
        });
        const [logoFile, setLogoFile] = useState(null);
        const [logoPreview, setLogoPreview] = useState(job && job.company_logo ? job.company_logo.url : '');
        const [removeLogo, setRemoveLogo] = useState(false);
        const [saving, setSaving] = useState(false);
        const [error, setError] = useState('');
        const availableCategories = Array.isArray(categories) ? categories : [];

        useEffect(() => {
            setFormId(job ? job.form_id || defaultFormId || '' : (defaultFormId || ''));
        }, [job, defaultFormId]);

        const handleCategoryChange = event => {
            const options = Array.from(event.target.selectedOptions || []);
            setSelectedCategories(options.map(option => parseInt(option.value, 10)).filter(Boolean));
        };

        const handleLogoChange = event => {
            const file = event.target.files && event.target.files[0] ? event.target.files[0] : null;
            setLogoFile(file);
            setRemoveLogo(false);
            if (file) {
                setLogoPreview(URL.createObjectURL(file));
            } else {
                setLogoPreview(job && job.company_logo ? job.company_logo.url : '');
            }
        };

        const clearLogo = () => {
            setLogoFile(null);
            setLogoPreview('');
            if (job && job.company_logo) {
                setRemoveLogo(true);
            }
        };

        const submit = () => {
            setSaving(true);
            setError('');
            onSubmit({
                id: job ? job.id : undefined,
                title,
                content,
                location,
                form_id: formId || defaultFormId || '',
                company_name: companyName,
                salary,
                employment_type: employmentType,
                categories: selectedCategories,
                company_logo: logoFile,
                remove_logo: removeLogo,
            }).catch(err => {
                setError(err.message);
            }).finally(() => setSaving(false));
        };

        return h('div', { className: 'jp-modal' }, [
            h('div', { className: 'jp-modal__content' }, [
                h('h2', {}, job ? __('Edit Job', 'job-portal') : __('Create Job', 'job-portal')),
                error ? h('div', { className: 'jp-notice is-error' }, error) : null,
                h('label', { className: 'jp-field' }, [
                    h('span', null, __('Title', 'job-portal')),
                    h('input', {
                        type: 'text',
                        value: title,
                        onChange: event => setTitle(event.target.value),
                    })
                ]),
                h('label', { className: 'jp-field' }, [
                    h('span', null, __('Description', 'job-portal')),
                    h('textarea', {
                        rows: 6,
                        value: content,
                        onChange: event => setContent(event.target.value),
                    })
                ]),
                h('label', { className: 'jp-field' }, [
                    h('span', null, __('Location', 'job-portal')),
                    h('input', {
                        type: 'text',
                        value: location,
                        onChange: event => setLocation(event.target.value),
                    })
                ]),
                h('label', { className: 'jp-field' }, [
                    h('span', null, __('Application Form', 'job-portal')),
                    h('select', {
                        value: formId,
                        onChange: event => setFormId(event.target.value),
                    }, [
                        h('option', { value: '' }, __('Select a form', 'job-portal')),
                        ...forms.map(form => h('option', { value: form.id, key: form.id }, form.name))
                    ])
                ]),
                h('div', { className: 'jp-form-grid' }, [
                    h('label', { className: 'jp-field' }, [
                        h('span', null, __('Company Name', 'job-portal')),
                        h('input', {
                            type: 'text',
                            value: companyName,
                            onChange: event => setCompanyName(event.target.value),
                        })
                    ]),
                    h('label', { className: 'jp-field' }, [
                        h('span', null, __('Salary / Compensation', 'job-portal')),
                        h('input', {
                            type: 'text',
                            value: salary,
                            onChange: event => setSalary(event.target.value),
                            placeholder: __('e.g. $80k – $95k / year', 'job-portal'),
                        })
                    ]),
                ]),
                h('div', { className: 'jp-form-grid' }, [
                    h('label', { className: 'jp-field' }, [
                        h('span', null, __('Employment Type', 'job-portal')),
                        h('select', {
                            value: employmentType,
                            onChange: event => setEmploymentType(event.target.value),
                        }, [
                            h('option', { value: '' }, __('Select type', 'job-portal')),
                            h('option', { value: __('Full-time', 'job-portal') }, __('Full-time', 'job-portal')),
                            h('option', { value: __('Part-time', 'job-portal') }, __('Part-time', 'job-portal')),
                            h('option', { value: __('Contract', 'job-portal') }, __('Contract', 'job-portal')),
                            h('option', { value: __('Temporary', 'job-portal') }, __('Temporary', 'job-portal')),
                            h('option', { value: __('Internship', 'job-portal') }, __('Internship', 'job-portal')),
                            h('option', { value: __('Freelance', 'job-portal') }, __('Freelance', 'job-portal')),
                        ])
                    ]),
                    h('label', { className: 'jp-field' }, [
                        h('span', null, __('Categories', 'job-portal')),
                        h('select', {
                            multiple: true,
                            value: selectedCategories.map(String),
                            onChange: handleCategoryChange,
                        }, availableCategories.map(category => h('option', {
                            key: category.id,
                            value: category.id,
                        }, category.name)))
                    ]),
                ]),
                h('div', { className: 'jp-field jp-field--file' }, [
                    h('span', null, __('Company Logo', 'job-portal')),
                    h('input', {
                        type: 'file',
                        accept: 'image/*',
                        onChange: handleLogoChange,
                    }),
                    logoPreview ? h('div', { className: 'jp-logo-preview' }, [
                        h('img', {
                            src: logoPreview,
                            alt: companyName || title || __('Company logo preview', 'job-portal'),
                        }),
                        h('button', {
                            type: 'button',
                            className: 'jp-button jp-button--text',
                            onClick: clearLogo,
                        }, __('Remove logo', 'job-portal')),
                    ]) : null,
                ]),
                h('div', { className: 'jp-modal__actions' }, [
                    h('button', {
                        className: 'jp-button',
                        onClick: submit,
                        disabled: saving,
                    }, saving ? __('Saving...', 'job-portal') : __('Save', 'job-portal')),
                    h('button', {
                        className: 'jp-button jp-button--secondary',
                        onClick: onCancel,
                    }, __('Cancel', 'job-portal')),
                ])
            ])
        ]);
    };

    const ApplyModal = ({ job, form, onSubmit, onCancel }) => {
        const [fields, setFields] = useState(() => {
            if (!form) return [];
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
                return;
            }
            setFields(form.fields.map(field => ({
                label: field.label,
                type: field.type,
                options: field.options || [],
                required: field.required,
                value: '',
            })));
        }, [form]);

        const updateField = (index, value) => {
            const nextFields = [...fields];
            nextFields[index] = { ...nextFields[index], value };
            setFields(nextFields);
        };

        const submit = () => {
            if (!form) return;
            const missing = fields.find(field => field.required && !field.value);
            if (missing) {
                setError(__('Please complete required fields.', 'job-portal'));
                return;
            }
            setSaving(true);
            setError('');
            const body = new FormData();
            body.append('job_id', job.id);
            body.append('fields', JSON.stringify(fields.map(field => ({ label: field.label, value: field.value }))));
            if (resume) {
                body.append('resume', resume);
            }
            restFetch('/applications', {
                method: 'POST',
                body,
            }).then(() => {
                onSubmit();
            }).catch(err => {
                setError(err.message);
            }).finally(() => setSaving(false));
        };

        const renderField = (field, index) => {
            const common = {
                value: field.value,
                onChange: event => updateField(index, event.target.value),
            };

            let input;
            switch (field.type) {
                case 'textarea':
                    input = h('textarea', { ...common, rows: 4 });
                    break;
                case 'select':
                    input = h('select', { ...common }, [
                        h('option', { value: '' }, __('Select', 'job-portal')),
                        ...field.options.map(option => h('option', { value: option, key: option }, option))
                    ]);
                    break;
                default:
                    input = h('input', { ...common, type: field.type || 'text' });
            }

            return h('label', { className: 'jp-field', key: `${field.label}-${index}` }, [
                h('span', null, field.label + (field.required ? ' *' : '')),
                input,
            ]);
        };

        return h('div', { className: 'jp-modal' }, [
            h('div', { className: 'jp-modal__content' }, [
                h('h2', {}, __('Apply for', 'job-portal') + ' ' + job.title),
                error ? h('div', { className: 'jp-notice is-error' }, error) : null,
                form ? fields.map(renderField) : h('p', {}, __('No application form is assigned to this job.', 'job-portal')),
                h('label', { className: 'jp-field' }, [
                    h('span', null, __('Resume', 'job-portal')),
                    h('input', {
                        type: 'file',
                        onChange: event => setResume(event.target.files[0] || null),
                    })
                ]),
                h('div', { className: 'jp-modal__actions' }, [
                    h('button', {
                        className: 'jp-button',
                        onClick: submit,
                        disabled: saving,
                    }, saving ? __('Submitting...', 'job-portal') : __('Submit Application', 'job-portal')),
                    h('button', {
                        className: 'jp-button jp-button--secondary',
                        onClick: onCancel,
                    }, __('Cancel', 'job-portal')),
                ])
            ])
        ]);
    };

    const FormBuilder = ({ forms, onSave, onDelete }) => {
        const [name, setName] = useState('');
        const [fields, setFields] = useState([]);
        const [selectedForm, setSelectedForm] = useState(null);
        const [error, setError] = useState('');
        const [saving, setSaving] = useState(false);

        useEffect(() => {
            if (selectedForm) {
                setName(selectedForm.name);
                setFields(selectedForm.fields.map(field => ({ ...field })));
            } else {
                setName('');
                setFields([]);
            }
        }, [selectedForm]);

        const addField = () => {
            setFields([...fields, { label: '', type: 'text', options: [], required: false }]);
        };

        const updateField = (index, key, value) => {
            const next = [...fields];
            next[index] = { ...next[index], [key]: value };
            setFields(next);
        };

        const updateOptions = (index, value) => {
            updateField(index, 'options', value.split(',').map(item => item.trim()).filter(Boolean));
        };

        const saveForm = () => {
            if (!name) {
                setError(__('Form name is required.', 'job-portal'));
                return;
            }
            setSaving(true);
            setError('');
            const payload = {
                name,
                fields,
            };
            const method = selectedForm ? 'POST' : 'POST';
            const path = selectedForm ? `/forms/${selectedForm.id}` : '/forms';
            restFetch(path, {
                method,
                body: JSON.stringify(payload),
            }).then(form => {
                onSave(form);
                setSelectedForm(form);
            }).catch(err => {
                setError(err.message);
            }).finally(() => setSaving(false));
        };

        const deleteForm = () => {
            if (!selectedForm) return;
            restFetch(`/forms/${selectedForm.id}`, {
                method: 'DELETE',
            }).then(() => {
                onDelete(selectedForm.id);
                setSelectedForm(null);
            });
        };

        return h('div', { className: 'jp-form-builder' }, [
            h('div', { className: 'jp-form-builder__list' }, [
                h('h3', {}, __('Saved Forms', 'job-portal')),
                h('ul', {}, forms.map(form => h('li', {
                    key: form.id,
                    className: selectedForm && selectedForm.id === form.id ? 'is-active' : '',
                    onClick: () => setSelectedForm(form),
                }, form.name))),
                h('button', {
                    className: 'jp-button jp-button--secondary',
                    onClick: () => setSelectedForm(null),
                }, __('Create New Form', 'job-portal')),
            ]),
            h('div', { className: 'jp-form-builder__editor' }, [
                h('h3', {}, selectedForm ? __('Edit Form', 'job-portal') : __('New Form', 'job-portal')),
                error ? h('div', { className: 'jp-notice is-error' }, error) : null,
                h('label', { className: 'jp-field' }, [
                    h('span', {}, __('Form Name', 'job-portal')),
                    h('input', {
                        type: 'text',
                        value: name,
                        onChange: event => setName(event.target.value),
                    })
                ]),
                h('div', { className: 'jp-field-group' }, fields.map((field, index) => h('div', { className: 'jp-field-group__row', key: index }, [
                    h('input', {
                        type: 'text',
                        value: field.label,
                        placeholder: __('Label', 'job-portal'),
                        onChange: event => updateField(index, 'label', event.target.value),
                    }),
                    h('select', {
                        value: field.type,
                        onChange: event => updateField(index, 'type', event.target.value),
                    }, JobPortalData.fieldTypes.map(type => h('option', { key: type, value: type }, type))),
                    field.type === 'select' ? h('input', {
                        type: 'text',
                        value: field.options.join(', '),
                        placeholder: __('Option 1, Option 2', 'job-portal'),
                        onChange: event => updateOptions(index, event.target.value),
                    }) : null,
                    h('label', { className: 'jp-checkbox' }, [
                        h('input', {
                            type: 'checkbox',
                            checked: field.required,
                            onChange: event => updateField(index, 'required', event.target.checked),
                        }),
                        __('Required', 'job-portal')
                    ]),
                    h('button', {
                        className: 'jp-button jp-button--text',
                        onClick: () => setFields(fields.filter((_, fieldIndex) => fieldIndex !== index)),
                    }, __('Remove', 'job-portal')),
                ]))),
                h('button', {
                    className: 'jp-button jp-button--secondary',
                    onClick: addField,
                }, __('Add Field', 'job-portal')),
                h('div', { className: 'jp-modal__actions' }, [
                    h('button', {
                        className: 'jp-button',
                        onClick: saveForm,
                        disabled: saving,
                    }, saving ? __('Saving...', 'job-portal') : __('Save Form', 'job-portal')),
                    selectedForm ? h('button', {
                        className: 'jp-button jp-button--danger',
                        onClick: deleteForm,
                    }, __('Delete Form', 'job-portal')) : null,
                ])
            ])
        ]);
    };

    const ApplicationsTable = ({ applications, loading, onDelete }) => {
        if (loading) {
            return h('p', { className: 'jp-loading' }, __('Loading applications…', 'job-portal'));
        }

        if (!applications.length) {
            return h('p', {}, __('No applications submitted yet.', 'job-portal'));
        }

        return h('table', { className: 'jp-table' }, [
            h('thead', {}, h('tr', {}, [
                h('th', {}, __('Applicant', 'job-portal')),
                h('th', {}, __('Job', 'job-portal')),
                h('th', {}, __('Submitted', 'job-portal')),
                h('th', {}, __('Details', 'job-portal')),
                h('th', {}, __('Resume', 'job-portal')),
                h('th', {}, __('Actions', 'job-portal')),
            ])),
            h('tbody', {}, applications.map(application => h('tr', { key: application.id }, [
                h('td', {}, application.applicant || __('Anonymous', 'job-portal')),
                h('td', {}, application.job_title || ''),
                h('td', {}, application.date || ''),
                h('td', {}, h('ul', { className: 'jp-application-fields' }, (application.fields || []).map((field, index) => h('li', { key: index }, `${field.label}: ${field.value}`)))),
                h('td', {}, application.resume ? h('a', { href: application.resume, target: '_blank', rel: 'noopener noreferrer' }, __('Download', 'job-portal')) : __('N/A', 'job-portal')),
                h('td', {}, h('button', {
                    className: 'jp-button jp-button--danger',
                    onClick: () => onDelete(application.id),
                }, __('Delete', 'job-portal'))),
            ])))
        ]);
    };

    const ApplicationFilterBar = ({ jobs, filters, onFilterChange, onRefresh }) => {
        const handleJobChange = event => {
            onFilterChange({ jobId: event.target.value, page: 1 });
        };

        const handlePerPageChange = event => {
            const value = parseInt(event.target.value, 10) || filters.perPage;
            onFilterChange({ perPage: value, page: 1 });
        };

        return h('div', { className: 'jp-filter-bar' }, [
            h('label', { className: 'jp-field jp-field--inline' }, [
                h('span', {}, __('Filter by job', 'job-portal')),
                h('select', {
                    value: filters.jobId,
                    onChange: handleJobChange,
                }, [
                    h('option', { value: '' }, __('All jobs', 'job-portal')),
                    ...jobs.map(job => h('option', { key: job.id, value: job.id }, job.title)),
                ]),
            ]),
            h('label', { className: 'jp-field jp-field--inline' }, [
                h('span', {}, __('Rows per page', 'job-portal')),
                h('select', {
                    value: filters.perPage,
                    onChange: handlePerPageChange,
                }, [5, 10, 25, 50].map(size => h('option', { key: size, value: size }, size))),
            ]),
            h('button', {
                type: 'button',
                className: 'jp-button jp-button--secondary',
                onClick: onRefresh,
            }, __('Refresh', 'job-portal')),
        ]);
    };

    const TablePagination = ({ page, totalPages, onChange }) => {
        if (totalPages <= 1) {
            return null;
        }

        const buttons = [];
        const maxButtons = 5;
        const half = Math.floor(maxButtons / 2);
        let start = Math.max(1, page - half);
        let end = Math.min(totalPages, start + maxButtons - 1);

        if (end - start + 1 < maxButtons) {
            start = Math.max(1, end - maxButtons + 1);
        }

        for (let i = start; i <= end; i++) {
            buttons.push(h('button', {
                key: `page-${i}`,
                className: `jp-pagination__button ${i === page ? 'is-active' : ''}`,
                onClick: () => onChange(i),
            }, i));
        }

        return h('div', { className: 'jp-pagination' }, [
            h('button', {
                className: 'jp-pagination__button',
                onClick: () => onChange(Math.max(1, page - 1)),
                disabled: page <= 1,
            }, __('Previous', 'job-portal')),
            ...buttons,
            h('button', {
                className: 'jp-pagination__button',
                onClick: () => onChange(Math.min(totalPages, page + 1)),
                disabled: page >= totalPages,
            }, __('Next', 'job-portal')),
        ]);
    };

    const AnalyticsPanel = ({ jobs }) => {
        const [filters, setFilters] = useState({ jobId: '', search: '' });
        const [analytics, setAnalytics] = useState({ items: [], summary: {} });
        const [loading, setLoading] = useState(false);
        const [error, setError] = useState('');
        const applicationsCanvas = useRef(null);
        const interestCanvas = useRef(null);
        const chartsRef = useRef({ applications: null, interest: null });

        const fetchAnalytics = (overrides = {}) => {
            const nextFilters = { ...filters, ...overrides };
            setFilters(nextFilters);
            setLoading(true);
            setError('');

            const params = new URLSearchParams();
            if (nextFilters.jobId) {
                params.append('job_id', nextFilters.jobId);
            }
            if (nextFilters.search) {
                params.append('search', nextFilters.search);
            }

            restFetch(`/jobs/analytics${params.toString() ? `?${params.toString()}` : ''}`)
                .then(response => {
                    setAnalytics({
                        items: Array.isArray(response.items) ? response.items : [],
                        summary: response.summary || {},
                    });
                })
                .catch(err => {
                    setError(err.message);
                    setAnalytics({ items: [], summary: {} });
                })
                .finally(() => setLoading(false));
        };

        useEffect(() => {
            fetchAnalytics();
            // eslint-disable-next-line react-hooks/exhaustive-deps
        }, []);

        useEffect(() => {
            const ChartLib = window.Chart;
            if (!ChartLib) {
                return undefined;
            }

            const destroyCharts = () => {
                Object.values(chartsRef.current).forEach(chart => {
                    if (chart) {
                        chart.destroy();
                    }
                });
                chartsRef.current = { applications: null, interest: null };
            };

            destroyCharts();

            const labels = analytics.items.map(item => item.title);
            if (applicationsCanvas.current && labels.length) {
                chartsRef.current.applications = new ChartLib(applicationsCanvas.current, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [
                            {
                                label: __('Applications', 'job-portal'),
                                data: analytics.items.map(item => item.applications),
                                backgroundColor: 'rgba(37, 99, 235, 0.7)',
                            },
                            {
                                label: __('Detail views', 'job-portal'),
                                data: analytics.items.map(item => item.detail_views),
                                backgroundColor: 'rgba(124, 58, 237, 0.35)',
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                        },
                    },
                });
            }

            if (interestCanvas.current && labels.length) {
                chartsRef.current.interest = new ChartLib(interestCanvas.current, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [
                            {
                                label: __('Interest rate %', 'job-portal'),
                                data: analytics.items.map(item => item.interest_rate),
                                borderColor: 'rgba(37, 99, 235, 1)',
                                backgroundColor: 'rgba(37, 99, 235, 0.2)',
                                tension: 0.35,
                                fill: true,
                            },
                            {
                                label: __('Apply clicks', 'job-portal'),
                                data: analytics.items.map(item => item.apply_clicks),
                                borderColor: 'rgba(59, 130, 246, 0.8)',
                                backgroundColor: 'rgba(59, 130, 246, 0.15)',
                                tension: 0.4,
                                fill: true,
                                yAxisID: 'y1',
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        stacked: false,
                        plugins: {
                            legend: { position: 'bottom' },
                        },
                        scales: {
                            y: {
                                type: 'linear',
                                position: 'left',
                                beginAtZero: true,
                                ticks: { callback: value => `${value}%` },
                            },
                            y1: {
                                type: 'linear',
                                position: 'right',
                                beginAtZero: true,
                                grid: { drawOnChartArea: false },
                            },
                        },
                    },
                });
            }

            return destroyCharts;
        }, [analytics]);

        const summary = {
            impressions: 0,
            detail_views: 0,
            apply_clicks: 0,
            applications: 0,
            ...analytics.summary,
        };

        const handleSubmit = event => {
            event.preventDefault();
            fetchAnalytics();
        };

        const handleReset = () => {
            fetchAnalytics({ jobId: '', search: '' });
        };

        return h('div', { className: 'jp-analytics' }, [
            h('form', { className: 'jp-analytics__filters', onSubmit: handleSubmit }, [
                h('label', { className: 'jp-field jp-field--inline' }, [
                    h('span', {}, __('Job posting', 'job-portal')),
                    h('select', {
                        value: filters.jobId,
                        onChange: event => setFilters({ ...filters, jobId: event.target.value }),
                    }, [
                        h('option', { value: '' }, __('All jobs', 'job-portal')),
                        ...jobs.map(job => h('option', { key: job.id, value: job.id }, job.title)),
                    ]),
                ]),
                h('label', { className: 'jp-field jp-field--inline' }, [
                    h('span', {}, __('Search insights', 'job-portal')),
                    h('input', {
                        type: 'search',
                        value: filters.search,
                        onChange: event => setFilters({ ...filters, search: event.target.value }),
                        placeholder: __('Search job titles', 'job-portal'),
                    }),
                ]),
                h('div', { className: 'jp-analytics__actions' }, [
                    h('button', { type: 'submit', className: 'jp-button' }, __('Update analytics', 'job-portal')),
                    h('button', {
                        type: 'button',
                        className: 'jp-button jp-button--secondary',
                        onClick: handleReset,
                    }, __('Reset', 'job-portal')),
                ]),
            ]),
            error ? h('div', { className: 'jp-notice is-error' }, error) : null,
            loading ? h('p', { className: 'jp-loading' }, __('Generating insights…', 'job-portal')) : null,
            h('div', { className: 'jp-analytics__summary' }, [
                h('div', { className: 'jp-analytics__summary-card' }, [
                    h('span', { className: 'jp-analytics__summary-label' }, __('Views', 'job-portal')),
                    h('strong', {}, summary.impressions || 0),
                ]),
                h('div', { className: 'jp-analytics__summary-card' }, [
                    h('span', { className: 'jp-analytics__summary-label' }, __('Detail views', 'job-portal')),
                    h('strong', {}, summary.detail_views || 0),
                ]),
                h('div', { className: 'jp-analytics__summary-card' }, [
                    h('span', { className: 'jp-analytics__summary-label' }, __('Apply clicks', 'job-portal')),
                    h('strong', {}, summary.apply_clicks || 0),
                ]),
                h('div', { className: 'jp-analytics__summary-card' }, [
                    h('span', { className: 'jp-analytics__summary-label' }, __('Applications', 'job-portal')),
                    h('strong', {}, summary.applications || 0),
                ]),
            ]),
            h('div', { className: 'jp-analytics__charts' }, [
                h('div', { className: 'jp-analytics__chart' }, [
                    h('h3', {}, __('Applications vs. views', 'job-portal')),
                    h('div', { className: 'jp-analytics__canvas' }, [
                        h('canvas', { ref: applicationsCanvas }),
                    ]),
                ]),
                h('div', { className: 'jp-analytics__chart' }, [
                    h('h3', {}, __('Interest & apply trends', 'job-portal')),
                    h('div', { className: 'jp-analytics__canvas' }, [
                        h('canvas', { ref: interestCanvas }),
                    ]),
                ]),
            ]),
            analytics.items.length ? h('table', { className: 'jp-table jp-table--analytics' }, [
                h('thead', {}, h('tr', {}, [
                    h('th', {}, __('Job', 'job-portal')),
                    h('th', {}, __('Views', 'job-portal')),
                    h('th', {}, __('Detail views', 'job-portal')),
                    h('th', {}, __('Apply clicks', 'job-portal')),
                    h('th', {}, __('Applications', 'job-portal')),
                    h('th', {}, __('Conversion %', 'job-portal')),
                    h('th', {}, __('Interest %', 'job-portal')),
                    h('th', {}, __('Last application', 'job-portal')),
                ])),
                h('tbody', {}, analytics.items.map(item => h('tr', { key: item.id }, [
                    h('td', {}, item.title),
                    h('td', {}, item.impressions),
                    h('td', {}, item.detail_views),
                    h('td', {}, item.apply_clicks),
                    h('td', {}, item.applications),
                    h('td', {}, `${item.conversion_rate || 0}%`),
                    h('td', {}, `${item.interest_rate || 0}%`),
                    h('td', {}, item.last_application || __('No applications yet', 'job-portal')),
                ])))
            ]) : h('p', { className: 'jp-empty-analytics' }, __('No analytics available yet. Encourage applicants to apply to start seeing trends.', 'job-portal')),
        ]);
    };

    const Dashboard = () => {
        const [tab, setTab] = useState('jobs');
        const [jobs, setJobs] = useState([]);
        const [forms, setForms] = useState(JobPortalData.forms || []);
        const [applications, setApplications] = useState([]);
        const [applicationFilters, setApplicationFilters] = useState({ jobId: '', page: 1, perPage: 5 });
        const [applicationsMeta, setApplicationsMeta] = useState({ total: 0, totalPages: 1 });
        const [applicationsLoading, setApplicationsLoading] = useState(false);
        const [applicationsError, setApplicationsError] = useState('');
        const [showJobForm, setShowJobForm] = useState(null);
        const [applyJob, setApplyJob] = useState(null);
        const [applyForm, setApplyForm] = useState(null);
        const [notice, setNotice] = useState('');
        const [categories, setCategories] = useState(JobPortalData.categories || []);

        const fetchJobs = () => {
            restFetch('/jobs?per_page=50&page=1').then(data => {
                if (Array.isArray(data)) {
                    setJobs(data);
                } else {
                    setJobs(data.items || []);
                }
            });
        };

        const loadApplications = (overrides = {}) => {
            if (!JobPortalData.currentUser.canManage) {
                return;
            }

            const nextFilters = { ...applicationFilters, ...overrides };
            const params = new URLSearchParams();
            params.append('per_page', nextFilters.perPage);
            params.append('page', nextFilters.page);
            if (nextFilters.jobId) {
                params.append('job_id', nextFilters.jobId);
            }

            setApplicationsLoading(true);
            setApplicationsError('');

            restFetch(`/applications?${params.toString()}`).then(data => {
                const jobMap = jobs.reduce((map, job) => {
                    map[job.id] = job.title;
                    return map;
                }, {});

                const items = (data.items || []).map(app => ({
                    ...app,
                    job_title: app.job_title || jobMap[app.job_id] || '',
                }));

                setApplications(items);
                setApplicationsMeta({
                    total: data.total || 0,
                    totalPages: data.total_pages || 1,
                });
                setApplicationFilters({
                    ...nextFilters,
                    page: data.page || nextFilters.page,
                    perPage: data.per_page || nextFilters.perPage,
                });
            }).catch(err => {
                setApplicationsError(err.message);
                setApplications([]);
            }).finally(() => setApplicationsLoading(false));
        };

        const fetchForms = () => {
            restFetch('/forms').then(setForms);
        };

        const fetchCategories = () => {
            restFetch('/categories').then(setCategories);
        };

        useEffect(() => {
            fetchJobs();
            fetchForms();
            fetchCategories();
        }, []);

        useEffect(() => {
            if (tab === 'applications') {
                loadApplications({ page: 1 });
            }
        }, [tab]);

        useEffect(() => {
            if (!applications.length) {
                return;
            }
            const jobMap = jobs.reduce((map, job) => {
                map[job.id] = job.title;
                return map;
            }, {});
            setApplications(current => current.map(app => ({
                ...app,
                job_title: app.job_title || jobMap[app.job_id] || '',
            })));
        }, [jobs]);

        const openApply = job => {
            if (!job.form_id) {
                setNotice(__('No application form is assigned to this job yet.', 'job-portal'));
                return;
            }
            if (job.form) {
                setApplyJob(job);
                setApplyForm(job.form);
                return;
            }

            restFetch(`/forms/${job.form_id}`, { method: 'GET' })
                .then(form => {
                    setApplyJob(job);
                    setApplyForm(form);
                })
                .catch(() => {
                    setNotice(__('Unable to load application form.', 'job-portal'));
                });
        };

        const saveJob = jobData => {
            const payload = new FormData();
            payload.append('title', jobData.title || '');
            payload.append('content', jobData.content || '');
            payload.append('location', jobData.location || '');
            payload.append('form_id', jobData.form_id || JobPortalData.defaultFormId || '');
            payload.append('company_name', jobData.company_name || '');
            payload.append('salary', jobData.salary || '');
            payload.append('employment_type', jobData.employment_type || '');
            payload.append('categories', JSON.stringify(jobData.categories || []));

            if (jobData.company_logo instanceof File) {
                payload.append('company_logo', jobData.company_logo);
            }

            if (jobData.remove_logo) {
                payload.append('remove_logo', '1');
            }

            const options = {
                method: 'POST',
                body: payload,
            };

            if (jobData.id) {
                return restFetch(`/jobs/${jobData.id}`, options).then(job => {
                    setJobs(current => current.map(existing => existing.id === job.id ? job : existing));
                    setShowJobForm(null);
                    setNotice(__('Job updated successfully.', 'job-portal'));
                });
            }

            return restFetch('/jobs', options).then(job => {
                setJobs(current => [...current, job]);
                setShowJobForm(null);
                setNotice(__('Job created successfully.', 'job-portal'));
            });
        };

        const deleteJob = job => {
            if (!window.confirm(__('Delete this job?', 'job-portal'))) return;
            restFetch(`/jobs/${job.id}`, {
                method: 'DELETE',
            }).then(() => {
                setJobs(current => current.filter(existing => existing.id !== job.id));
                setNotice(__('Job deleted.', 'job-portal'));
            });
        };

        const removeApplication = id => {
            restFetch(`/applications/${id}`, {
                method: 'DELETE',
            }).then(() => {
                const nextPage = applications.length > 1 ? applicationFilters.page : Math.max(1, applicationFilters.page - 1);
                loadApplications({ page: nextPage });
            });
        };

        const handleApplicationFilterChange = updates => {
            loadApplications({ ...updates });
        };

        const handleApplicationRefresh = () => {
            loadApplications({ page: applicationFilters.page });
        };

        const handleApplicationSubmit = () => {
            setNotice(__('Application submitted!', 'job-portal'));
            setApplyJob(null);
            setApplyForm(null);
        };

        const handleFormSave = form => {
            const exists = forms.find(existing => existing.id === form.id);
            if (exists) {
                setForms(forms.map(existing => existing.id === form.id ? form : existing));
            } else {
                setForms([...forms, form]);
            }
        };

        const handleFormDelete = id => {
            setForms(forms.filter(form => form.id !== id));
        };

        return h('div', { className: 'jp-dashboard' }, [
            notice ? h('div', { className: 'jp-notice' }, [
                h('span', {}, notice),
                h('button', {
                    className: 'jp-button jp-button--text',
                    onClick: () => setNotice(''),
                }, '×')
            ]) : null,
            h(Tabs, { activeTab: tab, onChange: setTab }),
            tab === 'jobs' ? h('div', { className: 'jp-section' }, [
                JobPortalData.currentUser.canManage ? h('div', { className: 'jp-toolbar' }, [
                    h('button', {
                        className: 'jp-button',
                        onClick: () => setShowJobForm({}),
                    }, __('Post a Job', 'job-portal')),
                ]) : null,
                h('div', { className: 'jp-grid' }, jobs.map(job => h(JobCard, {
                    key: job.id,
                    job,
                    canManage: JobPortalData.currentUser.canManage,
                    onApply: openApply,
                    onEdit: jobData => setShowJobForm(jobData),
                    onDelete: deleteJob,
                })))
            ]) : null,
            tab === 'applications' && JobPortalData.currentUser.canManage ? h('div', { className: 'jp-section' }, [
                h(ApplicationFilterBar, {
                    jobs,
                    filters: applicationFilters,
                    onFilterChange: handleApplicationFilterChange,
                    onRefresh: handleApplicationRefresh,
                }),
                applicationsError ? h('div', { className: 'jp-notice is-error' }, applicationsError) : null,
                h(ApplicationsTable, {
                    applications,
                    loading: applicationsLoading,
                    onDelete: removeApplication,
                }),
                h('div', { className: 'jp-section__footer' }, [
                    h('span', { className: 'jp-meta' }, __('Showing', 'job-portal') + ` ${applications.length} ` + __('of', 'job-portal') + ` ${applicationsMeta.total}`),
                    h(TablePagination, {
                        page: applicationFilters.page,
                        totalPages: applicationsMeta.totalPages,
                        onChange: page => loadApplications({ page }),
                    }),
                ]),
            ]) : null,
            tab === 'forms' && JobPortalData.currentUser.canManage ? h('div', { className: 'jp-section' }, [
                h(FormBuilder, {
                    forms,
                    onSave: handleFormSave,
                    onDelete: handleFormDelete,
                })
            ]) : null,
            tab === 'analytics' && JobPortalData.currentUser.canManage ? h('div', { className: 'jp-section' }, [
                h(AnalyticsPanel, { jobs })
            ]) : null,
            showJobForm ? h(JobForm, {
                job: showJobForm.id ? showJobForm : null,
                forms,
                categories,
                defaultFormId: JobPortalData.defaultFormId || '',
                onSubmit: saveJob,
                onCancel: () => setShowJobForm(null),
            }) : null,
            applyJob && applyForm ? h(ApplyModal, {
                job: applyJob,
                form: applyForm,
                onSubmit: handleApplicationSubmit,
                onCancel: () => {
                    setApplyJob(null);
                    setApplyForm(null);
                }
            }) : null,
        ]);
    };

    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('job-portal-root');
        if (!root) return;
        if (wp.element.createRoot) {
            const rootInstance = wp.element.createRoot(root);
            rootInstance.render(h(Dashboard));
        } else {
            wp.element.render(h(Dashboard), root);
        }
    });
})();
