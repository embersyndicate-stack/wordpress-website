(function () {
    const { createElement: h, useMemo } = wp.element;

    const data = window.SKCWeatherData || {};
    const strings = data.strings || {};
    const units = data.units || {};

    const getString = (key, fallback) => strings[key] || fallback;
    const fallbackValue = getString('noData', '—');

    const isNumber = value => typeof value === 'number' && Number.isFinite(value);

    const formatTemperature = value => isNumber(value) ? `${Math.round(value)}${units.temperature || '°F'}` : fallbackValue;
    const formatHumidity = value => isNumber(value) ? `${Math.round(value)}${units.humidity || '%'}` : fallbackValue;
    const formatChance = value => isNumber(value) ? `${Math.round(value)}${units.rainChance || '%'}` : fallbackValue;
    const formatTailwater = value => isNumber(value) ? `${value.toFixed(2)} ${units.tailwater || 'ft'}` : fallbackValue;
    const formatElevation = value => isNumber(value) ? `${value.toFixed(2)} ${units.elevation || 'ft'}` : fallbackValue;
    const formatRelease = value => isNumber(value) ? `${Math.round(value).toLocaleString()} ${units.release || 'cfs'}` : fallbackValue;
    const formatPrecip = value => isNumber(value) ? `${value.toFixed(2)} ${units.precip || 'in'}` : fallbackValue;
    const formatPercentFull = value => isNumber(value) ? `${value.toFixed(1)}${units.rainChance || '%'}` : fallbackValue;

    const directionToCompass = deg => {
        if (!isNumber(deg)) {
            return '';
        }
        const directions = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];
        const index = Math.round(deg / 45) % directions.length;
        return directions[index];
    };

    const formatWind = (speed, direction) => {
        if (!isNumber(speed)) {
            return fallbackValue;
        }
        const base = `${Math.round(speed)} ${units.wind || 'mph'}`;
        if (isNumber(direction)) {
            const compass = directionToCompass(direction);
            return compass ? `${base} ${compass}` : base;
        }
        return base;
    };

    const InfoRow = ({ label, value }) => h('div', { className: 'skc-card__stat' }, [
        h('span', { className: 'skc-card__stat-label' }, label),
        h('span', { className: 'skc-card__stat-value' }, value || fallbackValue),
    ]);

    const Gauge = ({ percent, label }) => {
        const safePercent = isNumber(percent) ? Math.max(0, Math.min(100, percent)) : 0;
        const valueText = isNumber(percent) ? formatPercentFull(percent) : fallbackValue;

        return h('div', { className: 'skc-gauge' }, [
            label ? h('div', { className: 'skc-gauge__label' }, label) : null,
            h('div', { className: 'skc-gauge__track' }, [
                h('div', {
                    className: 'skc-gauge__fill',
                    style: { width: `${safePercent}%` },
                }),
            ]),
            h('div', { className: 'skc-gauge__value' }, valueText),
        ]);
    };

    const LakeIcon = () => h('svg', {
        viewBox: '0 0 24 24',
        role: 'img',
        'aria-hidden': 'true',
        focusable: 'false',
    }, h('path', {
        d: 'M2 15c1.2 0 1.8-1 3-1s1.8 1 3 1 1.8-1 3-1 1.8 1 3 1 1.8-1 3-1 1.8 1 3 1v2c-1.2 0-1.8-1-3-1s-1.8 1-3 1-1.8-1-3-1-1.8 1-3 1-1.8-1-3-1-1.8 1-3 1zM2 9c1.2 0 1.8-1 3-1s1.8 1 3 1 1.8-1 3-1 1.8 1 3 1 1.8-1 3-1 1.8 1 3 1v2c-1.2 0-1.8-1-3-1s-1.8 1-3 1-1.8-1-3-1-1.8 1-3 1-1.8-1-3-1-1.8 1-3 1z',
    }));

    const WeatherCard = ({ weather }) => {
        const updatedDisplay = weather && weather.updated && weather.updated.display ? `${getString('updated', 'Updated')} ${weather.updated.display}` : '';
        const updatedIso = weather && weather.updated ? weather.updated.iso || '' : '';
        const description = weather && weather.description ? weather.description : '';
        const icon = weather && weather.icon ? weather.icon : '';

        return h('article', { className: 'skc-card skc-card--weather skc-card--compact' }, [
            h('header', { className: 'skc-card__header' }, [
                h('div', { className: 'skc-card__titles' }, [
                    h('h3', { className: 'skc-card__title' }, getString('weatherTitle', 'Current Weather')),
                    updatedDisplay ? h('time', { className: 'skc-card__updated', dateTime: updatedIso }, updatedDisplay) : null,
                ]),
                icon ? h('div', { className: 'skc-card__icon-bubble skc-card__icon-bubble--weather' }, h('img', {
                    src: icon,
                    alt: description || getString('weatherTitle', 'Current Weather'),
                    loading: 'lazy',
                })) : null,
            ]),
            h('div', { className: 'skc-card__value' }, formatTemperature(weather && weather.temperature)),
            description ? h('div', { className: 'skc-card__description' }, description) : null,
            h('div', { className: 'skc-card__stats' }, [
                h(InfoRow, { label: getString('humidity', 'Humidity'), value: formatHumidity(weather && weather.humidity) }),
                h(InfoRow, { label: getString('wind', 'Wind'), value: formatWind(weather && weather.windSpeed, weather && weather.windDirection) }),
                h(InfoRow, { label: getString('rainChance', 'Rain Chance'), value: formatChance(weather && weather.rainChance) }),
            ]),
        ]);
    };

    const LakeCard = ({ lake, showFloodpool }) => {
        const updatedDisplay = lake && lake.updated && lake.updated.display ? `${getString('updated', 'Updated')} ${lake.updated.display}` : '';
        const updatedIso = lake && lake.updated ? lake.updated.iso || '' : '';
        const gaugeLabel = showFloodpool ? `${getString('percentFull', 'Percent Full')} (${Math.round(lake && lake.floodPool ? lake.floodPool : 0)} ${units.elevation || 'ft'})` : '';

        return h('article', { className: 'skc-card skc-card--lake skc-card--compact' }, [
            h('header', { className: 'skc-card__header' }, [
                h('div', { className: 'skc-card__titles' }, [
                    h('h3', { className: 'skc-card__title' }, getString('lakeTitle', 'Lake Status')),
                    updatedDisplay ? h('time', { className: 'skc-card__updated', dateTime: updatedIso }, updatedDisplay) : null,
                ]),
                h('div', { className: 'skc-card__icon-bubble skc-card__icon-bubble--lake' }, h(LakeIcon)),
            ]),
            h('div', { className: 'skc-card__value' }, formatElevation(lake && lake.elevation)),
            h('div', { className: 'skc-card__stats' }, [
                h(InfoRow, { label: getString('tailwater', 'Tailwater'), value: formatTailwater(lake && lake.tailwater) }),
                h(InfoRow, { label: getString('release', 'Total Release'), value: formatRelease(lake && lake.release) }),
            ]),
            showFloodpool ? h(Gauge, { percent: lake && lake.percentFull, label: gaugeLabel }) : null,
        ]);
    };

    const ForecastDay = ({ day, isCurrent }) => {
        const description = day.description || '';
        const classNames = ['skc-forecast__day'];
        if (isCurrent) {
            classNames.push('skc-forecast__day--current');
        }

        return h('div', { className: classNames.join(' ') }, [
            h('div', { className: 'skc-forecast__headline' }, [
                h('span', { className: 'skc-forecast__weekday' }, day.weekday || ''),
                h('span', { className: 'skc-forecast__date' }, day.date || ''),
            ]),
            day.icon ? h('div', { className: 'skc-forecast__icon' }, h('img', {
                src: day.icon,
                alt: description,
                loading: 'lazy',
            })) : null,
            h('div', { className: 'skc-forecast__temps' }, [
                h('span', { className: 'skc-forecast__temp skc-forecast__temp--high' }, formatTemperature(day.max)),
                h('span', { className: 'skc-forecast__temp-divider', 'aria-hidden': 'true' }, '•'),
                h('span', { className: 'skc-forecast__temp skc-forecast__temp--low' }, formatTemperature(day.min)),
            ]),
            h('div', { className: 'skc-forecast__chips' }, [
                h('span', { className: 'skc-forecast__chip skc-forecast__chip--precip' }, `💧 ${formatPrecip(day.precip)}`),
            ]),
        ]);
    };

    const ForecastView = ({ limit }) => {
        const days = Array.isArray(data.forecast) ? data.forecast : [];
        const displayDays = useMemo(() => {
            if (!limit || limit >= days.length) {
                return days;
            }
            return days.slice(0, limit);
        }, [days, limit]);

        const summaryItems = [
            { key: 'conditions', icon: '🌤️', label: getString('summaryConditions', 'Conditions') },
            { key: 'temperatures', icon: '🌡️', label: getString('summaryTemperatures', 'High / Low') },
            { key: 'precip', icon: '💧', label: getString('summaryPrecip', 'Precip') },
        ];

        return h('div', { className: 'skc-frontend skc-frontend--forecast' }, [
            h('section', { className: 'skc-card skc-card--forecast' }, [
                h('header', { className: 'skc-card__header' }, [
                    h('div', { className: 'skc-card__titles' }, [
                        h('h3', { className: 'skc-card__title' }, getString('forecastTitle', '7 Day Forecast')),
                    ]),
                ]),
                displayDays.length ? h('div', { className: 'skc-forecast__summary', role: 'presentation' }, summaryItems.map(item => (
                    h('div', { className: 'skc-forecast__summary-item', key: item.key }, [
                        h('span', { className: 'skc-forecast__summary-icon', 'aria-hidden': 'true' }, item.icon),
                        h('span', { className: 'skc-forecast__summary-label' }, item.label),
                    ])
                ))) : null,
                displayDays.length ? h('div', { className: 'skc-forecast__grid' }, displayDays.map((day, index) => h(ForecastDay, {
                    key: day.isoDate || index,
                    day,
                    isCurrent: index === 0,
                }))) : h('div', { className: 'skc-empty' }, fallbackValue),
            ]),
        ]);
    };

    const WeatherOnly = () => h('div', { className: 'skc-frontend skc-frontend--single' }, [
        h(WeatherCard, { weather: data.weather || {} }),
    ]);

    const LakeOnly = () => h('div', { className: 'skc-frontend skc-frontend--single' }, [
        h(LakeCard, { lake: data.lake || {}, showFloodpool: true }),
    ]);

    const CombinedView = ({ show }) => {
        const requested = new Set();
        if (typeof show === 'string' && show.length) {
            show.split(',').forEach(part => {
                const trimmed = part.trim();
                if (trimmed) {
                    requested.add(trimmed);
                }
            });
        }
        if (!requested.size) {
            requested.add('weather');
            requested.add('lake');
        }

        const children = [];
        if (requested.has('weather')) {
            children.push(h(WeatherCard, { key: 'weather', weather: data.weather || {} }));
        }
        if (requested.has('lake') || requested.has('floodpool')) {
            children.push(h(LakeCard, {
                key: 'lake',
                lake: data.lake || {},
                showFloodpool: true,
            }));
        }

        return h('div', { className: 'skc-frontend skc-frontend--grid skc-frontend--mini' }, children);
    };

    const components = {
        weather: WeatherOnly,
        lake: LakeOnly,
        weatherLake: CombinedView,
        forecast: ForecastView,
    };

    const mount = node => {
        const componentKey = node.dataset.component || node.dataset.skcComponent;
        const Component = components[componentKey];
        if (!Component) {
            return;
        }

        const props = {};
        if (componentKey === 'weatherLake') {
            props.show = node.dataset.show || '';
        }
        if (componentKey === 'forecast') {
            const limit = parseInt(node.dataset.days, 10);
            if (!Number.isNaN(limit) && limit > 0) {
                props.limit = limit;
            }
        }

        node.classList.add('skc-frontend-mounted');

        const element = h(Component, props);
        if (wp.element.createRoot) {
            const root = wp.element.createRoot(node);
            root.render(element);
        } else if (wp.element.render) {
            wp.element.render(element, node);
        }
    };

    const boot = () => {
        const nodes = document.querySelectorAll('.skc-frontend-root');
        nodes.forEach(mount);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();