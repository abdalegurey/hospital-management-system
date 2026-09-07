/**
 * Medicine searchable picker — matches journal-entry account picker design.
 */
window.MedicineSearchCombobox = (function () {
    'use strict';

    var pickerState = {};

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function escapeRegex(str) {
        return String(str).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function highlightText(text, term) {
        var safe = escapeHtml(text);
        var trimmed = (term || '').trim();
        if (!trimmed) {
            return safe;
        }
        var regex = new RegExp('(' + escapeRegex(trimmed) + ')', 'ig');
        return safe.replace(regex, '<mark>$1</mark>');
    }

    function parseOptions(select) {
        var allowEmpty = select.closest('.medicine-search-combobox')?.dataset?.allowEmpty === 'true';

        return Array.from(select.options)
            .filter(function (option) {
                return option.value || allowEmpty;
            })
            .map(function (option) {
                if (!option.value) {
                    var emptyLabel = option.textContent.trim();

                    return {
                        value: '',
                        label: emptyLabel,
                        display: emptyLabel,
                        code: '',
                        type: '',
                        category: '',
                        meta: 'Clear filter',
                        price: 0,
                        stock: 0,
                        search: emptyLabel.toLowerCase(),
                        isEmpty: true,
                    };
                }

                var price = parseFloat(option.getAttribute('data-price') || '0') || 0;
                var stock = parseInt(option.getAttribute('data-stock') || '0', 10);
                var type = option.getAttribute('data-type') || '';
                var category = option.getAttribute('data-category') || '';
                var lastPurchaseDate = option.getAttribute('data-last-purchase-date') || '';
                var lastPurchaseLabel = option.getAttribute('data-last-purchase-label') || lastPurchaseDate;
                var metaParts = [];
                if (type) metaParts.push(type);
                if (category) metaParts.push(category);
                metaParts.push('Stock: ' + stock);
                metaParts.push('$' + price.toFixed(2));
                if (lastPurchaseLabel) {
                    metaParts.push('Last purchase: ' + lastPurchaseLabel);
                }

                return {
                    value: option.value,
                    label: option.getAttribute('data-medicine-label') || option.textContent.trim(),
                    display: option.getAttribute('data-display') || option.textContent.trim(),
                    code: option.getAttribute('data-code') || ('#' + option.value),
                    type: type,
                    category: category,
                    meta: metaParts.join(' · '),
                    price: price,
                    stock: stock,
                    search: (option.getAttribute('data-name') || option.textContent).toLowerCase()
                        + ' ' + lastPurchaseDate.toLowerCase(),
                };
            });
    }

    function medicineDisplay(opt) {
        return opt ? opt.display || opt.label : '';
    }

    function scoreOption(opt, term) {
        if (!term) {
            return opt.isEmpty ? 1000 : 1;
        }
        var parts = term.toLowerCase().trim().split(/\s+/).filter(Boolean);
        var haystack = (opt.search + ' ' + opt.label + ' ' + opt.code).toLowerCase();

        for (var i = 0; i < parts.length; i++) {
            if (!haystack.includes(parts[i])) {
                return 0;
            }
        }

        var joined = parts.join(' ');
        var score = 10;
        if (opt.label.toLowerCase().startsWith(joined)) score += 100;
        if (opt.code.toLowerCase().startsWith(joined)) score += 90;
        if (opt.search.startsWith(joined)) score += 80;
        if (opt.label.toLowerCase().includes(joined)) score += 40;
        return score;
    }

    function searchOptions(options, term, limit) {
        var max = limit || 60;
        var trimmed = (term || '').trim();
        if (!trimmed) {
            return options.slice(0, max);
        }

        return options
            .map(function (opt) {
                return { opt: opt, score: scoreOption(opt, trimmed) };
            })
            .filter(function (item) {
                return item.score > 0;
            })
            .sort(function (a, b) {
                if (b.score !== a.score) {
                    return b.score - a.score;
                }
                return a.opt.label.localeCompare(b.opt.label);
            })
            .slice(0, max)
            .map(function (item) {
                return item.opt;
            });
    }

    function pickerId(wrapper) {
        if (!wrapper.dataset.mscId) {
            wrapper.dataset.mscId = 'msc-' + Math.random().toString(36).slice(2, 9);
        }
        return wrapper.dataset.mscId;
    }

    function positionList(wrapper, input, list) {
        var rect = input.getBoundingClientRect();
        list.style.position = 'fixed';
        list.style.left = rect.left + 'px';
        list.style.top = rect.bottom + 4 + 'px';
        list.style.width = rect.width + 'px';
        list.style.zIndex = '9999';
    }

    function resetListPosition(list) {
        list.style.position = '';
        list.style.left = '';
        list.style.top = '';
        list.style.width = '';
        list.style.zIndex = '';
    }

    function renderOptions(wrapper, options, term) {
        var id = pickerId(wrapper);
        var list = wrapper.querySelector('.msc-list');
        var results = searchOptions(options, term);
        var state = pickerState[id] || { open: false, activeIndex: -1, term: '' };

        state.term = term || '';
        state.activeIndex = results.length ? 0 : -1;
        pickerState[id] = state;

        if (!list) {
            return;
        }

        list.innerHTML = '';

        if (!results.length) {
            list.innerHTML =
                '<li class="msc-picker-empty">No medicines match "' +
                escapeHtml((term || '').trim()) +
                '"</li>';
            return;
        }

        results.forEach(function (opt, index) {
            var li = document.createElement('li');
            var activeClass = index === state.activeIndex ? ' is-active' : '';
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'msc-picker-option' + activeClass;
            btn.setAttribute('role', 'option');
            btn.dataset.value = opt.value;
            btn.dataset.index = String(index);
            btn.innerHTML =
                '<span class="msc-picker-option-code">' +
                highlightText(opt.code, term) +
                '</span>' +
                '<span class="msc-picker-option-name">' +
                highlightText(opt.label, term) +
                '</span>' +
                '<span class="msc-picker-option-meta">' +
                escapeHtml(opt.meta) +
                '</span>';

            btn.addEventListener('mousedown', function (e) {
                e.preventDefault();
                selectOption(wrapper, opt);
            });

            li.appendChild(btn);
            list.appendChild(li);
        });
    }

    function setActiveOption(wrapper, nextIndex) {
        var id = pickerId(wrapper);
        var list = wrapper.querySelector('.msc-list');
        var buttons = list ? list.querySelectorAll('.msc-picker-option') : [];
        if (!buttons.length) {
            return;
        }

        var state = pickerState[id] || { activeIndex: -1 };
        var clamped = Math.max(0, Math.min(nextIndex, buttons.length - 1));
        state.activeIndex = clamped;
        pickerState[id] = state;

        buttons.forEach(function (btn, index) {
            btn.classList.toggle('is-active', index === clamped);
        });

        buttons[clamped].scrollIntoView({ block: 'nearest' });
    }

    function openPicker(wrapper, focusInput) {
        var id = pickerId(wrapper);
        var input = wrapper.querySelector('.msc-input');
        var list = wrapper.querySelector('.msc-list');
        var options = wrapper._mscOptions || [];

        if (!input || !list) {
            return;
        }

        closeAllPickers(wrapper);
        pickerState[id] = pickerState[id] || { open: false, activeIndex: -1, term: '' };
        pickerState[id].open = true;
        list.classList.remove('hidden');
        input.setAttribute('aria-expanded', 'true');
        positionList(wrapper, input, list);
        renderOptions(wrapper, options, input.value);
        if (focusInput) {
            input.focus();
        }
    }

    function closePicker(wrapper, restoreSelection) {
        var id = pickerId(wrapper);
        var input = wrapper.querySelector('.msc-input');
        var list = wrapper.querySelector('.msc-list');
        var select = wrapper.querySelector('.medicine-select');
        var options = wrapper._mscOptions || [];

        if (!input || !list) {
            return;
        }

        pickerState[id] = pickerState[id] || { open: false, activeIndex: -1, term: '' };
        pickerState[id].open = false;
        pickerState[id].activeIndex = -1;
        list.classList.add('hidden');
        input.setAttribute('aria-expanded', 'false');
        resetListPosition(list);

        if (restoreSelection !== false && select && select.value) {
            var selected = options.find(function (o) {
                return o.value === select.value;
            });
            if (selected) {
                input.value = medicineDisplay(selected);
            }
        }
    }

    function closeAllPickers(exceptWrapper) {
        document.querySelectorAll('.medicine-search-combobox').forEach(function (wrapper) {
            if (exceptWrapper && wrapper === exceptWrapper) {
                return;
            }
            closePicker(wrapper, true);
        });
    }

    function togglePicker(wrapper) {
        var id = pickerId(wrapper);
        var state = pickerState[id];
        if (state && state.open) {
            closePicker(wrapper, true);
        } else {
            openPicker(wrapper, true);
        }
    }

    function selectOption(wrapper, opt) {
        var select = wrapper.querySelector('.medicine-select');
        var input = wrapper.querySelector('.msc-input');
        var hiddenName = wrapper.querySelector('.medicine-name-hidden');

        if (!select || !input || !opt) {
            return;
        }

        select.value = opt.value;
        input.value = medicineDisplay(opt);
        if (hiddenName) {
            hiddenName.value = opt.label;
        }
        closePicker(wrapper, false);
        select.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function init(wrapper) {
        if (!wrapper || wrapper.dataset.mscInit === '1') {
            return;
        }
        wrapper.dataset.mscInit = '1';

        var select = wrapper.querySelector('.medicine-select');
        var input = wrapper.querySelector('.msc-input');
        var toggle = wrapper.querySelector('.msc-picker-toggle');
        var id = pickerId(wrapper);

        if (!select || !input) {
            return;
        }

        wrapper._mscOptions = parseOptions(select);
        pickerState[id] = { open: false, activeIndex: -1, term: '' };

        if (select.value) {
            var selected = wrapper._mscOptions.find(function (o) {
                return o.value === select.value;
            });
            if (selected) {
                input.value = medicineDisplay(selected);
            }
        }

        input.addEventListener('focus', function () {
            openPicker(wrapper, false);
        });

        input.addEventListener('input', function () {
            select.value = '';
            var hiddenName = wrapper.querySelector('.medicine-name-hidden');
            if (hiddenName) {
                hiddenName.value = '';
            }
            openPicker(wrapper, false);
            renderOptions(wrapper, wrapper._mscOptions, input.value);
        });

        input.addEventListener('keydown', function (e) {
            var state = pickerState[id] || { open: false, activeIndex: -1 };
            var list = wrapper.querySelector('.msc-list');
            var buttons = list ? list.querySelectorAll('.msc-picker-option') : [];

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!state.open) {
                    openPicker(wrapper, false);
                }
                setActiveOption(wrapper, (state.activeIndex ?? -1) + 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!state.open) {
                    openPicker(wrapper, false);
                }
                setActiveOption(wrapper, (state.activeIndex ?? 0) - 1);
            } else if (e.key === 'Enter') {
                if (state.open && buttons.length && state.activeIndex >= 0) {
                    e.preventDefault();
                    var btn = buttons[state.activeIndex];
                    var value = btn && btn.dataset.value;
                    var opt = wrapper._mscOptions.find(function (o) {
                        return o.value === value;
                    });
                    if (opt) {
                        selectOption(wrapper, opt);
                    }
                }
            } else if (e.key === 'Escape') {
                closePicker(wrapper, true);
            }
        });

        if (toggle) {
            toggle.addEventListener('click', function (e) {
                e.preventDefault();
                togglePicker(wrapper);
            });
        }

        document.addEventListener('click', function (e) {
            if (!wrapper.contains(e.target)) {
                closePicker(wrapper, true);
            }
        });

        window.addEventListener(
            'scroll',
            function () {
                var state = pickerState[id];
                if (state && state.open) {
                    positionList(wrapper, input, wrapper.querySelector('.msc-list'));
                }
            },
            true
        );

        window.addEventListener('resize', function () {
            var state = pickerState[id];
            if (state && state.open) {
                positionList(wrapper, input, wrapper.querySelector('.msc-list'));
            }
        });

        wrapper._mscRefresh = function () {
            wrapper._mscOptions = parseOptions(select);
            if (select.value) {
                var sel = wrapper._mscOptions.find(function (o) {
                    return o.value === select.value;
                });
                input.value = sel ? medicineDisplay(sel) : '';
            } else {
                input.value = '';
            }
        };
    }

    function initIn(root) {
        (root || document).querySelectorAll('.medicine-search-combobox').forEach(init);
    }

    function selectByValue(wrapper, value) {
        if (!wrapper) {
            return false;
        }
        if (!wrapper._mscOptions) {
            init(wrapper);
        }
        var opt = (wrapper._mscOptions || []).find(function (o) {
            return String(o.value) === String(value);
        });
        if (!opt) {
            return false;
        }
        selectOption(wrapper, opt);
        return true;
    }

    function syncDisplay(wrapper) {
        if (!wrapper || typeof wrapper._mscRefresh !== 'function') {
            return;
        }
        wrapper._mscRefresh();
    }

    return {
        init: init,
        initIn: initIn,
        selectByValue: selectByValue,
        syncDisplay: syncDisplay,
    };
})();
