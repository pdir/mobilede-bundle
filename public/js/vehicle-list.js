/*
 * mobile.de bundle for Contao Open Source CMS
 *
 * Copyright (c) 2026 pdir / digital agentur // pdir GmbH
 *
 * @package    mobilede-bundle
 * @link       https://pdir.de/mobilede.html
 * @license    proprietary / pdir license - All-rights-reserved - commercial extension
 * @author     Mathias Arzberger <support@pdir.dev>
 *
 * Filters and sorting of the Twig vehicle list (without jQuery).
 *
 * The filter state is stored in the URL hash, e.g.
 * #make=BMW&color=BLACK,WHITE&price=10000-25000&sort=price-asc&page=2
 */
(function () {
    'use strict';

    const locale = document.documentElement.lang || 'de';

    const formatters = {
        price: new Intl.NumberFormat(locale, { style: 'currency', currency: 'EUR', maximumFractionDigits: 0 }),
        power: { format: (value) => new Intl.NumberFormat(locale).format(value) + ' kW' },
        mileage: { format: (value) => new Intl.NumberFormat(locale).format(value) + ' km' },
    };

    const sorters = {
        'price-asc': (a, b) => num(a, 'price') - num(b, 'price'),
        'price-desc': (a, b) => num(b, 'price') - num(a, 'price'),
        'power-desc': (a, b) => num(b, 'power') - num(a, 'power'),
        'mileage-asc': (a, b) => num(a, 'mileage') - num(b, 'mileage'),
        title: (a, b) => (a.dataset.title || '').localeCompare(b.dataset.title || '', locale, { numeric: true }),
    };

    function num(element, key) {
        return parseFloat(element.dataset[key]) || 0;
    }

    function facetKey(facet) {
        // data-facet-make => dataset.facetMake
        return 'facet' + facet.charAt(0).toUpperCase() + facet.slice(1);
    }

    function initList(list) {
        const container = list.querySelector('[data-vehicle-items]');

        if (!container) {
            return;
        }

        const items = Array.from(container.querySelectorAll('[data-vehicle-item]'));
        const selects = Array.from(list.querySelectorAll('select[data-vehicle-filter]'));
        const checkboxes = Array.from(list.querySelectorAll('input[type="checkbox"][data-vehicle-filter]'));
        const ranges = Array.from(list.querySelectorAll('[data-vehicle-range]'));
        const sort = list.querySelector('[data-vehicle-sort]');
        const empty = list.querySelector('[data-vehicle-empty]');
        const count = list.querySelector('[data-vehicle-count]');
        const submit = list.querySelector('[data-vehicle-filter-submit]');
        const combine = list.dataset.combineFilters === 'true';
        const pagination = list.querySelector('[data-vehicle-pagination]');
        const perPage = pagination ? parseInt(list.dataset.perPage, 10) || 0 : 0;
        let page = 1;

        // Random order on page load (keeps the page cacheable)
        if (list.dataset.shuffle === 'true') {
            for (let i = items.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [items[i], items[j]] = [items[j], items[i]];
            }

            items.forEach((item) => container.appendChild(item));
        }

        const originalOrder = items.slice();

        function getState() {
            const state = { facets: {}, ranges: {}, sort: sort ? sort.value : '' };

            selects.forEach((select) => {
                if (select.value) {
                    state.facets[select.dataset.vehicleFilter] = [select.value];
                }
            });

            checkboxes.forEach((checkbox) => {
                if (checkbox.checked) {
                    (state.facets[checkbox.dataset.vehicleFilter] ||= []).push(checkbox.value);
                }
            });

            ranges.forEach((range) => {
                const [min, max] = getRangeInputs(range);

                if (+min.value > +min.min || +max.value < +max.max) {
                    state.ranges[range.dataset.vehicleRange] = [+min.value, +max.value];
                }
            });

            return state;
        }

        function getRangeInputs(range) {
            return [range.querySelector('[data-vehicle-range-min]'), range.querySelector('[data-vehicle-range-max]')];
        }

        function matches(item, state, ignoreFacet) {
            for (const [facet, values] of Object.entries(state.facets)) {
                if (facet !== ignoreFacet && !values.includes(item.dataset[facetKey(facet)])) {
                    return false;
                }
            }

            for (const [range, [min, max]] of Object.entries(state.ranges)) {
                const value = num(item, range);

                if (value < min || value > max) {
                    return false;
                }
            }

            return true;
        }

        function updateRangeOutput(range) {
            const [min, max] = getRangeInputs(range);
            const output = range.querySelector('[data-vehicle-range-output]');
            const formatter = formatters[range.dataset.vehicleRange] || new Intl.NumberFormat(locale);

            if (output) {
                output.textContent = formatter.format(+min.value) + ' – ' + formatter.format(+max.value);
            }

            // Position of the selected range for the CSS track
            const total = (+min.max - +min.min) || 1;
            range.style.setProperty('--range-from', ((+min.value - +min.min) / total) * 100 + '%');
            range.style.setProperty('--range-to', ((+max.value - +min.min) / total) * 100 + '%');
        }

        // Disables options without results, taking the other filters into account
        function updateAvailableOptions(state) {
            [...selects, ...checkboxes].forEach((control) => {
                const facet = control.dataset.vehicleFilter;
                const key = facetKey(facet);
                const available = new Set(items.filter((item) => matches(item, state, facet)).map((item) => item.dataset[key]));
                const options = control.tagName === 'SELECT' ? Array.from(control.options).filter((option) => option.value) : [control];

                options.forEach((option) => {
                    const disabled = !available.has(option.value) && !(option.selected || option.checked);
                    option.disabled = disabled;
                    option.closest('li')?.classList.toggle('is-disabled', disabled);
                });
            });
        }

        function writeHash(state) {
            const params = new URLSearchParams();

            Object.entries(state.facets).forEach(([facet, values]) => params.set(facet, values.join(',')));
            Object.entries(state.ranges).forEach(([range, values]) => params.set(range, values.join('-')));

            if (state.sort) {
                params.set('sort', state.sort);
            }

            if (page > 1) {
                params.set('page', page);
            }

            const hash = params.toString();

            history.replaceState(null, '', hash ? '#' + hash : location.pathname + location.search);

            if (submit) {
                submit.href = submit.href.split('#')[0] + (hash ? '#' + hash : '');
            }
        }

        function readHash() {
            const params = new URLSearchParams(location.hash.slice(1));

            selects.forEach((select) => {
                const value = params.get(select.dataset.vehicleFilter) || '';
                select.value = Array.from(select.options).some((option) => option.value === value) ? value : '';
            });

            checkboxes.forEach((checkbox) => {
                const values = (params.get(checkbox.dataset.vehicleFilter) || '').split(',');
                checkbox.checked = values.includes(checkbox.value);
            });

            ranges.forEach((range) => {
                const [min, max] = getRangeInputs(range);
                const values = (params.get(range.dataset.vehicleRange) || '').split('-').map(Number);

                min.value = values.length === 2 && !isNaN(values[0]) ? values[0] : min.min;
                max.value = values.length === 2 && !isNaN(values[1]) ? values[1] : max.max;
            });

            if (sort) {
                const value = params.get('sort') || '';
                sort.value = Array.from(sort.options).some((option) => option.value === value) ? value : '';
            }

            // Values that are too large are limited in apply()
            page = Math.max(1, parseInt(params.get('page'), 10) || 1);
        }

        // 1 … 4 5 6 … 12
        function pageNumbers(current, total) {
            const numbers = [];

            for (let i = 1; i <= total; i++) {
                if (i === 1 || i === total || Math.abs(i - current) <= 1) {
                    numbers.push(i);
                } else if (numbers[numbers.length - 1] !== null) {
                    numbers.push(null);
                }
            }

            return numbers;
        }

        function renderPagination(total) {
            const hadFocus = pagination.contains(document.activeElement);
            const label = (key, value) => (pagination.dataset[key] || '').replace('%s', value);
            const ul = document.createElement('ul');

            function addItem(text, target, ariaLabel, className) {
                const li = document.createElement('li');
                const button = document.createElement('button');

                button.type = 'button';
                button.className = 'vehicle-pagination__button' + (className ? ' ' + className : '');
                button.textContent = text;
                button.dataset.page = target;

                if (ariaLabel) {
                    button.setAttribute('aria-label', ariaLabel);
                }

                if (target === page && !className) {
                    button.setAttribute('aria-current', 'page');
                }

                button.disabled = target < 1 || target > total || (target === page && !!className);
                li.appendChild(button);
                ul.appendChild(li);
            }

            pagination.hidden = total < 2;
            pagination.replaceChildren();

            if (total < 2) {
                return;
            }

            addItem('‹', page - 1, label('labelPrev'), 'vehicle-pagination__prev');

            pageNumbers(page, total).forEach((number) => {
                if (number === null) {
                    const li = document.createElement('li');
                    li.className = 'vehicle-pagination__gap';
                    li.textContent = '…';
                    li.setAttribute('aria-hidden', 'true');
                    ul.appendChild(li);
                } else {
                    addItem(String(number), number, label('labelPage', number));
                }
            });

            addItem('›', page + 1, label('labelNext'), 'vehicle-pagination__next');
            pagination.appendChild(ul);

            // Keep the keyboard focus in the pagination after a page change
            if (hadFocus) {
                (pagination.querySelector('[aria-current="page"]') || pagination.querySelector('button:not([disabled])'))?.focus();
            }
        }

        function apply(updateHash = true) {
            const state = getState();
            const sorted = state.sort && sorters[state.sort] ? originalOrder.slice().sort(sorters[state.sort]) : originalOrder;
            const matching = sorted.filter((item) => matches(item, state));
            const visible = matching.length;
            let shown = new Set(matching);

            if (perPage > 0) {
                const total = Math.ceil(visible / perPage);

                page = Math.min(page, Math.max(total, 1));
                shown = new Set(matching.slice((page - 1) * perPage, page * perPage));
                renderPagination(total);
            }

            items.forEach((item) => (item.hidden = !shown.has(item)));
            sorted.forEach((item) => container.appendChild(item));

            ranges.forEach(updateRangeOutput);

            if (combine) {
                updateAvailableOptions(state);
            }

            if (empty) {
                empty.hidden = visible > 0 || list.classList.contains('vehicle-list--only-filter');
            }

            if (count) {
                count.textContent = (count.dataset.template || '%s / %s').replace('%s', visible).replace('%s', items.length);
            }

            if (updateHash) {
                writeHash(state);
            }
        }

        // Events
        // A changed filter or sorting starts on the first page
        function update() {
            page = 1;
            apply();
        }

        [...selects, ...checkboxes, sort].filter(Boolean).forEach((control) => control.addEventListener('change', update));

        pagination?.addEventListener('click', (event) => {
            const button = event.target.closest('button[data-page]');

            if (!button || button.disabled) {
                return;
            }

            page = parseInt(button.dataset.page, 10);
            apply();

            // Show the start of the list if it has been scrolled out of view
            if (container.getBoundingClientRect().top < 0) {
                list.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            }
        });

        ranges.forEach((range) => {
            const [min, max] = getRangeInputs(range);

            // The minimum must not be greater than the maximum and vice versa
            min.addEventListener('input', () => {
                if (+min.value > +max.value) {
                    min.value = max.value;
                }

                update();
            });

            max.addEventListener('input', () => {
                if (+max.value < +min.value) {
                    max.value = min.value;
                }

                update();
            });
        });

        list.querySelector('[data-vehicle-filter-reset]')?.addEventListener('click', () => {
            selects.forEach((select) => (select.value = ''));
            checkboxes.forEach((checkbox) => (checkbox.checked = false));
            ranges.forEach((range) => {
                const [min, max] = getRangeInputs(range);
                min.value = min.min;
                max.value = max.max;
            });

            if (sort) {
                sort.value = '';
            }

            update();
        });

        const toggle = list.querySelector('[data-vehicle-filter-toggle]');

        if (toggle) {
            const body = document.getElementById(toggle.getAttribute('aria-controls'));

            toggle.addEventListener('click', () => {
                const open = toggle.getAttribute('aria-expanded') !== 'true';
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                body.hidden = !open;
            });

            // Open the filters if a filter is active (the page number is not a filter)
            const active = new URLSearchParams(location.hash.slice(1));
            active.delete('page');

            if (active.toString() !== '') {
                toggle.setAttribute('aria-expanded', 'true');
                body.hidden = false;
            }
        }

        window.addEventListener('hashchange', () => {
            readHash();
            apply(false);
        });

        readHash();
        apply(false);
    }

    function init() {
        document.querySelectorAll('[data-vehicle-list]').forEach((list) => {
            if (!list.dataset.vehicleListReady) {
                list.dataset.vehicleListReady = 'true';
                initList(list);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
