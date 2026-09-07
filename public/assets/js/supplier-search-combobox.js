/**
 * Supplier searchable picker — same UX as medicine-search-combobox.
 */
window.SupplierSearchCombobox = (function () {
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
        return Array.from(select.options)
            .filter(function (option) {
                return option.value;
            })
            .map(function (option) {
                var company = option.getAttribute('data-company') || '';
                var phone = option.getAttribute('data-phone') || '';
                var email = option.getAttribute('data-email') || '';
                var metaParts = [];
                if (company) metaParts.push(company);
                if (phone) metaParts.push(phone);
                if (email) metaParts.push(email);

                return {
                    value: option.value,
                    label: option.getAttribute('data-supplier-label') || option.textContent.trim(),
                    display: option.getAttribute('data-display') || option.textContent.trim(),
                    code: option.getAttribute('data-code') || ('#' + option.value),
                    meta: metaParts.join(' · '),
                    search: (option.getAttribute('data-name') || option.textContent).toLowerCase(),
                };
            });
    }

    function supplierDisplay(opt) {
        return opt ? opt.display || opt.label : '';
    }

    function scoreOption(opt, term) {
        if (!term) {
            return 1;
        }
        var parts = term.toLowerCase().trim().split(/\s+/).filter(Boolean);
        var haystack = (opt.search + ' ' + opt.label + ' ' + opt.code + ' ' + opt.meta).toLowerCase();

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
        if (!wrapper.dataset.sscId) {
            wrapper.dataset.sscId = 'ssc-' + Math.random().toString(36).slice(2, 9);
        }
        return wrapper.dataset.sscId;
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
        var list = wrapper.querySelector('.ssc-list');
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
                '<li class="ssc-picker-empty">No suppliers match "' +
                escapeHtml((term || '').trim()) +
                '"</li>';
            return;
        }

        results.forEach(function (opt, index) {
            var li = document.createElement('li');
            var activeClass = index === state.activeIndex ? ' is-active' : '';
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ssc-picker-option' + activeClass;
            btn.setAttribute('role', 'option');
            btn.dataset.value = opt.value;
            btn.dataset.index = String(index);
            btn.innerHTML =
                '<span class="ssc-picker-option-name">' +
                highlightText(opt.label, term) +
                '</span>' +
                (opt.meta
                    ? '<span class="ssc-picker-option-meta">' + highlightText(opt.meta, term) + '</span>'
                    : '');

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
        var list = wrapper.querySelector('.ssc-list');
        var buttons = list ? list.querySelectorAll('.ssc-picker-option') : [];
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
        var input = wrapper.querySelector('.ssc-input');
        var list = wrapper.querySelector('.ssc-list');
        var options = wrapper._sscOptions || [];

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
        var input = wrapper.querySelector('.ssc-input');
        var list = wrapper.querySelector('.ssc-list');
        var select = wrapper.querySelector('.supplier-select');
        var options = wrapper._sscOptions || [];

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
                input.value = supplierDisplay(selected);
            }
        }
    }

    function closeAllPickers(exceptWrapper) {
        document.querySelectorAll('.supplier-search-combobox').forEach(function (wrapper) {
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
        var select = wrapper.querySelector('.supplier-select');
        var input = wrapper.querySelector('.ssc-input');

        if (!select || !input || !opt) {
            return;
        }

        select.value = opt.value;
        input.value = supplierDisplay(opt);
        closePicker(wrapper, false);
        select.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function init(wrapper) {
        if (!wrapper || wrapper.dataset.sscInit === '1') {
            return;
        }
        wrapper.dataset.sscInit = '1';

        var select = wrapper.querySelector('.supplier-select');
        var input = wrapper.querySelector('.ssc-input');
        var toggle = wrapper.querySelector('.ssc-picker-toggle');
        var id = pickerId(wrapper);

        if (!select || !input) {
            return;
        }

        wrapper._sscOptions = parseOptions(select);
        pickerState[id] = { open: false, activeIndex: -1, term: '' };

        if (select.value) {
            var selected = wrapper._sscOptions.find(function (o) {
                return o.value === select.value;
            });
            if (selected) {
                input.value = supplierDisplay(selected);
            }
        }

        input.addEventListener('focus', function () {
            openPicker(wrapper, false);
        });

        input.addEventListener('input', function () {
            select.value = '';
            openPicker(wrapper, false);
            renderOptions(wrapper, wrapper._sscOptions, input.value);
        });

        input.addEventListener('keydown', function (e) {
            var state = pickerState[id] || { open: false, activeIndex: -1 };
            var list = wrapper.querySelector('.ssc-list');
            var buttons = list ? list.querySelectorAll('.ssc-picker-option') : [];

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
                    var opt = wrapper._sscOptions.find(function (o) {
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
                    positionList(wrapper, input, wrapper.querySelector('.ssc-list'));
                }
            },
            true
        );

        window.addEventListener('resize', function () {
            var state = pickerState[id];
            if (state && state.open) {
                positionList(wrapper, input, wrapper.querySelector('.ssc-list'));
            }
        });

        wrapper._sscRefresh = function () {
            wrapper._sscOptions = parseOptions(select);
            if (select.value) {
                var sel = wrapper._sscOptions.find(function (o) {
                    return o.value === select.value;
                });
                input.value = sel ? supplierDisplay(sel) : '';
            } else {
                input.value = '';
            }
        };
    }

    function initIn(root) {
        (root || document).querySelectorAll('.supplier-search-combobox').forEach(init);
    }

    function selectByValue(wrapper, value) {
        if (!wrapper) {
            return false;
        }
        if (!wrapper._sscOptions) {
            init(wrapper);
        }
        var opt = (wrapper._sscOptions || []).find(function (o) {
            return String(o.value) === String(value);
        });
        if (!opt) {
            return false;
        }
        selectOption(wrapper, opt);
        return true;
    }

    function refresh(wrapper) {
        if (!wrapper || typeof wrapper._sscRefresh !== 'function') {
            return;
        }
        wrapper._sscRefresh();
    }

    return {
        init: init,
        initIn: initIn,
        selectByValue: selectByValue,
        refresh: refresh,
    };
})();

document.addEventListener('DOMContentLoaded', function () {
    if (window.SupplierSearchCombobox) {
        SupplierSearchCombobox.initIn(document);
    }
});
