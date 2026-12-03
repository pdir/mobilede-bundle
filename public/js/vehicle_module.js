/**
 * mobilede for Contao Open Source CMS
 *
 * Copyright (C) 2018 pdir/ digital agentur <support@pdir.dev>
 *
 * @package    mobilede
 * @link       https://pdir.de/mobilede
 * @license    pdir license - All-rights-reserved - commercial extension
 * @author     pdir GmbH <support@pdir.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

(function(window, document, $, undefined){
    "use strict";
    var listView = {};

    listView.init = function() {
        // get it started
        listView.container = $(".md-ads"),
        listView.checkboxes = $(".md-filter-attr.checkbox-group input"),
        listView.selects = $(".md-select"),
        listView.btnShowFilters = $("#showFilters"),
        listView.filters = [];

        // set default filter
        listView.filters.all = '*';

        // Create new object for the range filters and set default values
        var rangeFilters = {
            'price': {'min': 0, 'max': 10000000},
            'power': {'min': 0, 'max': 10000000},
            'mileage': {'min': 0, 'max': 10000000}
        };

        var sorting = 'original-order';

        // Initialize checkboxes
        listView.checkboxes.on('change', function (event) {
            event.preventDefault();
            listView.container.trigger('filter-update');
            listView.updateLocationHash(listView.filters, listView.options.sortBy);

            if($('.md-filters').hasClass('combine-filter')) {
                listView.combineFilters('checkbox');
            }
        });

        // bind filter on select change
        listView.selects.on('change', function (event) {
            event.preventDefault();
            listView.container.trigger('filter-update');
            listView.updateLocationHash(listView.filters, listView.options.sortBy);

            if($('.md-filters').hasClass('combine-filter')) {
                listView.combineFilters('select');
            }
        });

        if($('.md-filters').hasClass('combine-filter')) {
            listView.combineFilters('');
        }

        // Listen to filter update event and update Isotope filters
        listView.container.on('filter-update', function (event, opts) {

            var checkboxes = [],
                selects = [];

            // Get sorting
            var sorting = $('.md-filters select.sorting').val();
            listView.options.sortBy = sorting ? sorting : 'original-order';

            // Get filters from checkboxes, map input values to an array
            listView.checkboxes.each(function (i, elem) {
                // if checkbox, use value if checked
                if (elem.checked) {
                    checkboxes.push(elem.value);
                }
            });

            listView.filters['checkbox-group'] = checkboxes.length ? checkboxes : '';

            // Get filters from selects, map input values to an array
            listView.selects.each(function (i, item) {
                var elem = $(item);

                if (!$(item).hasClass('sorting')) {
                    // if checkbox, use value if selected
                    if (elem.val() != '*') {
                        selects.push(elem.val());
                    }
                }
            });

            listView.filters['select'] = selects.length ? selects.join("") : false;
            listView.filters['select-group'] = selects.length ? selects : '';
            listView.filters['all'] = listView.concatValues(listView.filters);
        });

        // price: get min and max
        var minPrice = parseInt($('.md-ads .item:first-child').data('price'));
        var maxPrice = 0;
        $('.md-ads .item').each(function () {
            var price = parseInt($(this).data('price'));

            if (price < minPrice && price != "") {
                minPrice = price;
            }

            if (price > maxPrice && price != "") {
                maxPrice = price;
            }
        });

        // power: get min and max
        var minPower = parseInt($(".md-ads .item:first-child").data("power"));
        var maxPower = 0;
        $(".md-ads .item").each(function () {
            var power = parseInt($(this).data("power"));

            if (power < minPower && power != "") {
                minPower = power;
            }

            if (power > maxPower && power != "") {
                maxPower = power;
            }
        });

        // mileage: get min and max
        var minMileage = parseInt($(".md-ads .item:first-child").data("mileage"));
        var maxMileage = 0;
        $(".md-ads .item").each(function () {
            var mileage = parseInt($(this).data("mileage"));

            if (mileage < minMileage && mileage != "") {
                minMileage = mileage;
            }

            if (mileage > maxMileage && mileage != "") {
                maxMileage = mileage;
            }
        });

        // Initialize Slider
        var $priceSlider = $('#priceSlider').slider({
            tooltip_split: true,
            min: Number(minPrice ? minPrice : rangeFilters.price.min),
            max: Number(maxPrice ? maxPrice : rangeFilters.price.max),
            range: true,
            values: [
                Number(minPrice ? minPrice : rangeFilters.price.min),
                Number(maxPrice ? maxPrice : rangeFilters.price.max)
            ]
        });

        var $powerSlider = $('#powerSlider').slider({
            tooltip_split: true,
            min: Number(minPower ? minPower : rangeFilters.power.min),
            max: Number(maxPower ? maxPower : rangeFilters.power.max),
            range: true,
            values: [
                Number(minPower ? minPower : rangeFilters.power.min),
                Number(maxPower ? maxPower : rangeFilters.power.max)
            ]
        });

        var $mileageSlider = $('#mileageSlider').slider({
            tooltip_split: true,
            min: Number(minMileage ? minMileage : rangeFilters.mileage.min),
            max: Number(maxMileage ? maxMileage : rangeFilters.mileage.max),
            range: true,
            values: [
                Number(minMileage ? minMileage : rangeFilters.mileage.min),
                Number(maxMileage ? maxMileage : rangeFilters.mileage.max)
            ]
        });

        var minPriceString = minPrice.toLocaleString('de-DE', {style: 'currency', currency: 'EUR'});
        var maxPriceString = maxPrice.toLocaleString('de-DE', {style: 'currency', currency: 'EUR'});
        var minPowerString = minPower.toLocaleString('de-DE', {style: 'decimal'}) + "KW";
        var maxPowerString = maxPower.toLocaleString('de-DE', {style: 'decimal'}) + "KW";
        var minMileageString = minMileage.toLocaleString('de-DE', {style: 'decimal'}) + "km";
        var maxMileageString = maxMileage.toLocaleString('de-DE', {style: 'decimal'}) + "km";
        $("#priceSlider .ui-slider-handle:nth-of-type(1)").attr('data-price-min', minPriceString);
        $("#priceSlider .ui-slider-handle:nth-of-type(2)").attr('data-price-max', maxPriceString);
        $("#powerSlider .ui-slider-handle:nth-of-type(1)").attr('data-power-min', minPowerString);
        $("#powerSlider .ui-slider-handle:nth-of-type(2)").attr('data-power-max', maxPowerString);
        $("#mileageSlider .ui-slider-handle:nth-of-type(1)").attr('data-mileage-min', minMileageString);
        $("#mileageSlider .ui-slider-handle:nth-of-type(2)").attr('data-mileage-max', maxMileageString);

        // update range slider filters
        var priceMin = location.hash.match(/priceMin=([^&]+)/i);
        if(priceMin != null) priceMin = parseFloat(priceMin[1]);

        var priceMax = location.hash.match(/priceMax=([^&]+)/i);
        if(priceMax != null) priceMax = parseFloat(priceMax[1]);

        var powerMin = location.hash.match(/powerMin=([^&]+)/i);
        if(powerMin != null) powerMin = parseFloat(powerMin[1]);

        var powerMax = location.hash.match(/powerMax=([^&]+)/i);
        if(powerMax != null) powerMax = parseFloat(powerMax[1]);

        var mileageMin = location.hash.match(/mileageMin=([^&]+)/i);
        if(mileageMin != null) mileageMin = parseFloat(mileageMin[1]);

        var mileageMax = location.hash.match(/mileageMax=([^&]+)/i);
        if(mileageMax != null) mileageMax = parseFloat(mileageMax[1]);

        if(priceMin != null && priceMax != null) {
            $priceSlider.slider('values', [priceMin, priceMax]);
            $('#priceSlider span:nth-of-type(1)').attr('data-price-min',priceMin.toLocaleString('de-DE', {style: 'currency', currency: 'EUR'}));
            $('#priceSlider span:nth-of-type(2)').attr('data-price-max',priceMax.toLocaleString('de-DE', {style: 'currency', currency: 'EUR'}));
            $('#priceSlider').closest('.range-slider').addClass('updated');
            rangeFilters['price'].min = priceMin;
            rangeFilters['price'].max = priceMax;
        }

        if(powerMin != null && powerMax != null) {
            $powerSlider.slider('values', [powerMin, powerMax]);
            $('#powerSlider span:nth-of-type(1)').attr('data-power-min',powerMin.toLocaleString('de-DE', {style: 'decimal'}) + "KW");
            $('#powerSlider span:nth-of-type(2)').attr('data-power-max',powerMax.toLocaleString('de-DE', {style: 'decimal'}) + "KW");
            $('#powerSlider').closest('.range-slider').addClass('updated');
            rangeFilters['power'].min = powerMin;
            rangeFilters['power'].max = powerMax;
        }

        if(mileageMin != null && mileageMax != null) {
            $mileageSlider.slider('values', [mileageMin, mileageMax]);
            $('#mileageSlider span:nth-of-type(1)').attr('data-mileage-min',mileageMin.toLocaleString('de-DE', {style: 'decimal'}) + "km");
            $('#mileageSlider span:nth-of-type(2)').attr('data-mileage-max',mileageMax.toLocaleString('de-DE', {style: 'decimal'}) + "km");
            $('#mileageSlider').closest('.range-slider').addClass('updated');
            rangeFilters['mileage'].min = mileageMin;
            rangeFilters['mileage'].max = mileageMax;
        }

        // set Options
        listView.options = {
            itemSelector: ".item",
            layoutMode: "fitRows", // or masonry
            // use sort functions
            getSortData: {
                price: "[data-price] parseFloat",
                power: "[data-power] parseFloat",
                mileage: "[data-mileage] parseFloat",
                title: function (item) {
                    return $(item).find(".title").text();
                },
                number: ".number parseInt",
                category: "[data-category]"
            },
            sortBy: sorting,
            // use filter function
            filter: function () {
                var $this = $(this);
                var price = $this.attr('data-price');
                var isInPriceRange = (rangeFilters['price'].min <= price && rangeFilters['price'].max >= price);

                var power = $this.attr('data-power');
                var isInPowerRange = (rangeFilters['power'].min <= power && rangeFilters['power'].max >= power);

                var mileage = $this.attr('data-mileage');
                var isInMileageRange = (rangeFilters['mileage'].min <= mileage && rangeFilters['mileage'].max >= mileage);

                return $this.is(listView.filters['all']) && isInPriceRange && isInPowerRange && isInMileageRange;
            }
        };

        // update select and checkbox filters
        listView.updateFiltersFromHash();

        // Initialise Isotope
        listView.container.isotope(listView.options);
        listView.initPagination();

        // show filters
        listView.btnShowFilters.click(function () {
            $(".md-filters .md-filters-body").toggle();
        });

        // shuffle items
        $("#shuffle").click(function () {
            listView.container.isotope("shuffle");
        });

        if (typeof mdListShuffle !== 'undefined' && mdListShuffle === 1) {
            $("#shuffle").trigger("click");
        }

        //// Event handlers
        listView.container.on('arrangeComplete', function () {
            // if no filtered items display no result message
            if (!listView.container.data('isotope').filteredItems.length)
                $('.md-no-result').show();
            else
                $('.md-no-result').hide();
        });

        // reset filters
        $("#filterReset").on('click', function () {
            $(".md-filters input[type=checkbox]").prop("checked", false);
            $(".md-filters select").val("*");
            $(".md-select.sorting").val("original-order");
            $(".range-slider").removeClass("updated");

            if(typeof $priceSlider !== 'undefined') {
                var options = $priceSlider.slider('option');
                $priceSlider.slider('values', [options.min, options.max]);
                $('#priceSlider span:nth-of-type(1)').attr('data-price-min',options.min.toLocaleString('de-DE', {style: 'currency', currency: 'EUR'}));
                $('#priceSlider span:nth-of-type(2)').attr('data-price-max',options.max.toLocaleString('de-DE', {style: 'currency', currency: 'EUR'}));
            }

            if(typeof $powerSlider !== 'undefined') {
                options = $powerSlider.slider('option');
                $powerSlider.slider('values', [options.min, options.max]);
                $('#powerSlider span:nth-of-type(1)').attr('data-power-min',options.min.toLocaleString('de-DE', {style: 'decimal'}) + "KW");
                $('#powerSlider span:nth-of-type(2)').attr('data-power-max',options.max.toLocaleString('de-DE', {style: 'decimal'}) + "KW");
            }

            if(typeof $mileageSlider !== 'undefined') {
                options = $mileageSlider.slider('option');
                $mileageSlider.slider('values', [options.min, options.max]);
                $('#mileageSlider span:nth-of-type(1)').attr('data-mileage-min',options.min.toLocaleString('de-DE', {style: 'decimal'}) + "km");
                $('#mileageSlider span:nth-of-type(2)').attr('data-mileage-max',options.max.toLocaleString('de-DE', {style: 'decimal'}) + "km");
            }

            rangeFilters = {
                'price': {'min': 0, 'max': 10000000},
                'power': {'min': 0, 'max': 10000000},
                'mileage': {'min': 0, 'max': 10000000}
            };

            $('.md-select option:not([value="*"])').show();
            $('.md-filter-attr.checkbox-group li').removeClass('hide');

            listView.container.isotope({filter: '*'});
            listView.container.trigger('filter-update');
            listView.updateLocationHash(listView.filters, listView.options.sortBy);
            return false;
        });

        function updateRangeSlider(slider, slideEvt, ui) {
            var sldmin = +ui.values[0],
                sldmax = +ui.values[1],
                // Find which filter group this slider is in (in this case it will be either height or weight)
                // This can be changed by modifying the data-filter-group="age" attribute on the slider HTML
                filterGroup = slider.attr('data-filter-group');

            // Update filter label with new range selection

            var id = slider.attr("id");

            if (id == "priceSlider") {
                var sldminString = sldmin.toLocaleString('de-DE', {style: 'currency', currency: 'EUR'});
                var sldmaxString = sldmax.toLocaleString('de-DE', {style: 'currency', currency: 'EUR'});
                $(".ui-slider-handle:nth-of-type(1)").attr('data-price-min', sldminString);
                $(".ui-slider-handle:nth-of-type(2)").attr('data-price-max', sldmaxString);
            }
            if (id == "powerSlider") {
                var sldminString = sldmin.toLocaleString('de-DE', {style: 'decimal'}) + "KW";
                var sldmaxString = sldmax.toLocaleString('de-DE', {style: 'decimal'}) + "KW";
                $(".ui-slider-handle:nth-of-type(1)").attr('data-power-min', sldminString);
                $(".ui-slider-handle:nth-of-type(2)").attr('data-power-max', sldmaxString);
            }
            if (id == "mileageSlider") {
                var sldminString = sldmin.toLocaleString('de-DE', {style: 'decimal'}) + "km";
                var sldmaxString = sldmax.toLocaleString('de-DE', {style: 'decimal'}) + "km";
                $(".ui-slider-handle:nth-of-type(1)").attr('data-mileage-min', sldminString);
                $(".ui-slider-handle:nth-of-type(2)").attr('data-mileage-max', sldmaxString);
            }

            slider.closest('.range-slider').addClass('updated');

            // Set min and max values for current selection to current selection
            // If no values are found set min to 0 and max to 100000
            // Store min/max values in rangeFilters array in the relevant filter group
            // E.g. rangeFilters['height'].min and rangeFilters['height'].max
            rangeFilters[filterGroup] = {
                min: sldmin || min,
                max: sldmax || max
            };
            // Trigger isotope again to refresh layout
            listView.container.isotope(listView.options);

            listView.updateLocationHash(listView.filters, listView.options.sortBy);
        }

        // Trigger Isotope Filter when slider drag has stopped
        $priceSlider.on('slide', function (slideEvt, ui) {
            var $this = $(this);
            updateRangeSlider($this, slideEvt, ui);
        });
        $powerSlider.on('slide', function (slideEvt, ui) {
            var $this = $(this);
            updateRangeSlider($this, slideEvt, ui);
        });
        $mileageSlider.on('slide', function (slideEvt, ui) {
            var $this = $(this);
            updateRangeSlider($this, slideEvt, ui);
        });
    };

    //// Helper functions
    // Update the page history state
    listView.updateLocationHash = function (filters, sorting) {

        var hash = '';

        // filter
        if (filters['all'] !== '*')
            hash = 'filter=' + encodeURIComponent(filters['all']);

        if (filters['all'] !== '*' && sorting !== 'original-order')
            hash += '&';

        // sorting
        if (sorting !== 'original-order')
            hash += 'sort=' + encodeURIComponent(sorting);

        $('.range-slider.updated').each( function() {
            if( $(this).find('> div').attr('id') == 'priceSlider' ) {
                var min = $(this).find('span:nth-of-type(1)').attr('data-price-min').replace('€','').replace('.','').replace(',','.');
                var max = $(this).find('span:nth-of-type(2)').attr('data-price-max').replace('€','').replace('.','').replace(',','.');

                if (hash != '') hash += '&';
                hash += 'priceMin=' + $.trim(min);
                hash += '&priceMax=' + $.trim(max);
            }

            if( $(this).find('> div').attr('id') == 'powerSlider' ) {
                var min = $(this).find('span:nth-of-type(1)').attr('data-power-min').replace('KW','').replace('.','').replace(',','.');
                var max = $(this).find('span:nth-of-type(2)').attr('data-power-max').replace('KW','').replace('.','').replace(',','.');

                if (hash != '') hash += '&';
                hash += 'powerMin=' + min;
                hash += '&powerMax=' + max;
            }

            if( $(this).find('> div').attr('id') == 'mileageSlider' ) {
                var min = $(this).find('span:nth-of-type(1)').attr('data-mileage-min').replace('km','').replace('.','').replace(',','.');
                var max = $(this).find('span:nth-of-type(2)').attr('data-mileage-max').replace('km','').replace('.','').replace(',','.');

                if (hash != '') hash += '&';
                hash += 'mileageMin=' + min;
                hash += '&mileageMax=' + max;
            }
        });

        hash = hash.replace(new RegExp("%2C", "g"),'');
        location.hash = hash;

        var submit = $('.md-filters .submit');
        if( submit.length > 0 ) {
            var href = submit.attr('href').split('#');
            submit.attr('href',href[0] + '#' + hash);
        }

        listView.container.isotope(listView.options);
    };

    listView.getHashFilter = function () {
        // get filter=filterName
        var matches = location.hash.match(/filter=([^&]+)/i);
        var hashFilter = matches && matches[1];
        return hashFilter && decodeURIComponent(hashFilter);
    };

    listView.getHashSorting = function () {
        // get filter=filterName
        var matches = location.hash.match(/sort=([^&]+)/i);
        var hashSorting = matches && matches[1];
        return hashSorting && decodeURIComponent(hashSorting);
    };

    // Update filters from current url
    listView.updateFiltersFromHash = function () {

        var hashFilter = listView.getHashFilter();
        var sortFilter = listView.getHashSorting();

        if (!hashFilter && !sortFilter) {
            return;
        }

        if (hashFilter !== null) {
            var filterArr = hashFilter.split('.');

            // unset all selects
            listView.selects.val('*');

            // set filters from hash
            $.each(filterArr, function (key, val) {
                if (val) {
                    $('.md-select option[value=".' + val + '"]').parent().val('.' + val);
                    $('.md-filter-attr :checkbox[value=".' + val + '"]').prop('checked', 'true');
                }
            });
        }

        // set sorting from hash
        if (null === sortFilter) {
            sortFilter = 'original-order';
        }

        $('.md-select.sorting').val(sortFilter);

        listView.container.trigger('filter-update');
        listView.container.isotope(listView.options);
    };

    // Flatten object by concatting values
    listView.concatValues = function (obj) {
        var arr = [];

        if (typeof obj['checkbox-group'] !== 'undefined' && obj['checkbox-group'] !== '') {
            for (var prop in obj['checkbox-group']) {
                if (obj['select'])
                    arr.push(obj['checkbox-group'][prop] + obj['select']);
                else
                    arr.push(obj['checkbox-group'][prop]);
            }
            return arr.join(",");
        }

        if (!obj['select'] || 0 === obj['select'].length) {
            return '*';
        }


        return obj['select'];
    };

    // Pagination (only if the list element has a number of vehicles per page)
    listView.initPagination = function () {
        var nav = $('[data-md-pagination]').first(),
            iso = listView.container.data('isotope'),
            perPage = parseInt(nav.attr('data-per-page'), 10) || 0,
            signature = null,
            sortItems;

        if (!iso || perPage < 1) {
            return;
        }

        listView.pagination = {nav: nav, perPage: perPage, page: listView.getHashPage(), matches: []};

        // Isotope filters and sorts all items; afterwards only the items of the current page are kept
        sortItems = iso._sort;
        iso._sort = function () {
            var state = listView.pagination,
                total,
                current;

            sortItems.call(this);

            state.matches = this.filteredItems.slice();
            current = $.map(state.matches, function (item) { return item.element.id || $(item.element).index(); }).join(',') + '|' + this.options.sortBy;

            // A changed filter or sorting starts on the first page
            if (null !== signature && current !== signature) {
                state.page = 1;
                listView.writeHashPage(1);
            }

            signature = current;
            total = Math.max(1, Math.ceil(state.matches.length / state.perPage));
            state.page = Math.min(Math.max(1, state.page), total);

            this.filteredItems = state.matches.slice((state.page - 1) * state.perPage, state.page * state.perPage);
            this.hide(state.matches.slice(0, (state.page - 1) * state.perPage).concat(state.matches.slice(state.page * state.perPage)));

            // Marks matching items on other pages (see combineFilters())
            $.each(this.items, function (i, item) {
                $(item.element).toggleClass('md-page-hidden', item.isHidden && -1 !== state.matches.indexOf(item));
            });

            listView.renderPagination(total);
        };

        nav.on('click', 'button[data-page]', function () {
            var state = listView.pagination,
                top = listView.container.offset().top;

            state.page = parseInt($(this).attr('data-page'), 10);
            listView.writeHashPage(state.page);
            iso.arrange();

            // Show the start of the list if it has been scrolled out of view
            if (top < $(window).scrollTop()) {
                $('html, body').scrollTop(top - 20);
            }
        });

        // Back/forward to another page
        $(window).on('hashchange', function () {
            var page = listView.getHashPage();

            if (page !== listView.pagination.page) {
                listView.pagination.page = page;
                iso.arrange();
            }
        });

        // Paginate without animation on page load
        var duration = iso.options.transitionDuration;
        iso.options.transitionDuration = 0;
        iso.arrange();
        iso.options.transitionDuration = duration;
    };

    listView.getHashPage = function () {
        var matches = location.hash.match(/(?:^#|&)page=(\d+)/);

        return matches ? Math.max(1, parseInt(matches[1], 10)) : 1;
    };

    // The page is added to the filter hash without triggering a hashchange event
    listView.writeHashPage = function (page) {
        var hash = location.hash.replace(/^#/, '').split('&').filter(function (part) {
            return part && 0 !== part.indexOf('page=');
        });

        if (page > 1) {
            hash.push('page=' + page);
        }

        history.replaceState(null, '', hash.length ? '#' + hash.join('&') : location.pathname + location.search);
    };

    listView.renderPagination = function (total) {
        var state = listView.pagination,
            nav = state.nav,
            hadFocus = $.contains(nav[0], document.activeElement),
            list = $('<ul>'),
            last = 0;

        function label(name, value) {
            return (nav.attr('data-label-' + name) || '').replace('%s', value);
        }

        function addButton(text, page, ariaLabel, className) {
            var button = $('<button type="button" class="md-pagination__button">')
                .text(text)
                .attr('data-page', page)
                .attr('aria-label', ariaLabel)
                .prop('disabled', page < 1 || page > total || (!!className && page === state.page));

            if (className) {
                button.addClass(className);
            } else if (page === state.page) {
                button.attr('aria-current', 'page');
            }

            list.append($('<li>').append(button));
        }

        nav.empty().prop('hidden', total < 2);

        if (total < 2) {
            return;
        }

        addButton('‹', state.page - 1, label('prev'), 'md-pagination__prev');

        for (var i = 1; i <= total; i++) {
            if (i === 1 || i === total || Math.abs(i - state.page) <= 1) {
                if (i - last > 1) {
                    list.append($('<li class="md-pagination__gap" aria-hidden="true">').text('…'));
                }

                addButton(String(i), i, label('page', i));
                last = i;
            }
        }

        addButton('›', state.page + 1, label('next'), 'md-pagination__next');
        nav.append(list);

        // Keep the keyboard focus in the pagination after a page change
        if (hadFocus) {
            nav.find('[aria-current="page"]').trigger('focus');
        }
    };

    listView.combineFilters = function (field) {
        $('.md-select:not(.sorting) option:not([value="*"])').hide();

        if('checkbox' !== field) {
            $('.md-filter-attr.checkbox-group li').addClass('hide');
        }

        setTimeout(function() {
            // Items on other pages of the pagination are hidden, but match the filters
            $('.md-ads .item:visible, .md-ads .item.md-page-hidden').each(function() {
                let filterClasses = $(this).attr('class').split(' ');

                $.each( filterClasses, function( key, value ) {
                    $('.md-select:not(.sorting) option[value=".' + value + '"]').show();

                    let checkbox = $('.md-filter-attr.checkbox-group li.cb-' + value.toLowerCase());
                    if(checkbox.length > 0) {
                        checkbox.removeClass('hide');
                    }
                });
            })
        },500);
    };

    $(window).on( 'hashchange', listView.updateFiltersFromHash );
    $(window).on("load", listView.init );

})(window, document, jQuery);
