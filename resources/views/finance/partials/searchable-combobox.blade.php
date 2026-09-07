@once
<style>
    .finance-searchable-picker { position: relative; }
    .finance-searchable-picker-input { padding-right: 2.25rem; }
    .finance-searchable-picker-toggle {
        position: absolute;
        right: 0.5rem;
        top: 50%;
        transform: translateY(-50%);
        color: #9ca3af;
        padding: 0.25rem;
        line-height: 1;
    }
    .finance-searchable-picker-toggle:hover { color: #4b5563; }
    .finance-searchable-picker-list {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 0.25rem);
        z-index: 40;
        max-height: 14rem;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
    }
    .finance-searchable-picker-option {
        display: flex;
        flex-direction: column;
        gap: 0.125rem;
        width: 100%;
        text-align: left;
        padding: 0.5rem 0.75rem;
        font-size: 0.875rem;
        border: none;
        background: transparent;
        cursor: pointer;
    }
    .finance-searchable-picker-option:hover,
    .finance-searchable-picker-option.is-active {
        background: #eff6ff;
    }
    .finance-searchable-picker-option-label {
        color: #111827;
        font-weight: 500;
        line-height: 1.25;
    }
    .finance-searchable-picker-option-meta {
        font-size: 0.75rem;
        color: #6b7280;
    }
    .finance-searchable-picker-empty {
        padding: 0.75rem;
        font-size: 0.875rem;
        color: #6b7280;
        text-align: center;
    }
    .finance-searchable-picker mark {
        background: #fef08a;
        border-radius: 0.125rem;
        padding: 0 0.125rem;
    }
</style>
<script>
window.financeSearchablePickers = window.financeSearchablePickers || {};

function financePickerEscapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function financePickerEscapeRegex(value) {
    return String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function financePickerHighlight(text, term) {
    const safe = financePickerEscapeHtml(text);
    const trimmed = (term || '').trim();
    if (!trimmed) return safe;
    const regex = new RegExp('(' + financePickerEscapeRegex(trimmed) + ')', 'ig');
    return safe.replace(regex, '<mark>$1</mark>');
}

function financePickerScore(item, term) {
    if (!term) return 1;
    const label = String(item.label || '').toLowerCase();
    const meta = String(item.meta || '').toLowerCase();
    const parts = term.toLowerCase().trim().split(/\s+/).filter(Boolean);
    for (const part of parts) {
        if (!label.includes(part) && !meta.includes(part)) return 0;
    }
    const joined = parts.join(' ');
    let score = 10;
    if (label.startsWith(joined)) score += 100;
    if (meta.startsWith(joined)) score += 60;
    if (label.includes(joined)) score += 30;
    return score;
}

function financePickerFilter(items, term, limit = 50) {
    const trimmed = (term || '').trim();
    if (!trimmed) return items.slice(0, limit);
    return items
        .map(item => ({ item, score: financePickerScore(item, trimmed) }))
        .filter(row => row.score > 0)
        .sort((a, b) => b.score - a.score || String(a.item.label).localeCompare(String(b.item.label)))
        .slice(0, limit)
        .map(row => row.item);
}

function initFinanceSearchablePicker(config) {
    const picker = {
        key: config.key,
        items: config.items || [],
        hiddenInput: config.hiddenInput,
        searchInput: config.searchInput,
        listEl: config.listEl,
        open: false,
        activeIndex: -1,
        selectedItem: null,
        onSelect: typeof config.onSelect === 'function' ? config.onSelect : null,
    };

    window.financeSearchablePickers[picker.key] = picker;

    function itemById(id) {
        return picker.items.find(item => String(item.id) === String(id)) || null;
    }

    function renderList(term) {
        const results = financePickerFilter(picker.items, term);
        picker.activeIndex = results.length ? 0 : -1;

        if (!results.length) {
            picker.listEl.innerHTML = `<li class="finance-searchable-picker-empty">No matches for "${financePickerEscapeHtml(term)}"</li>`;
            return;
        }

        picker.listEl.innerHTML = results.map((item, index) => {
            const active = index === picker.activeIndex ? ' is-active' : '';
            return `<li>
                <button type="button" class="finance-searchable-picker-option${active}"
                        data-id="${item.id}" data-index="${index}">
                    <span class="finance-searchable-picker-option-label">${financePickerHighlight(item.label, term)}</span>
                    ${item.meta ? `<span class="finance-searchable-picker-option-meta">${financePickerHighlight(item.meta, term)}</span>` : ''}
                </button>
            </li>`;
        }).join('');

        picker.listEl.querySelectorAll('.finance-searchable-picker-option').forEach(btn => {
            btn.addEventListener('click', () => selectItem(btn.getAttribute('data-id')));
        });
    }

    function setActive(index) {
        const options = picker.listEl.querySelectorAll('.finance-searchable-picker-option');
        if (!options.length) return;
        picker.activeIndex = Math.max(0, Math.min(index, options.length - 1));
        options.forEach((option, i) => option.classList.toggle('is-active', i === picker.activeIndex));
        options[picker.activeIndex]?.scrollIntoView({ block: 'nearest' });
    }

    function closePicker() {
        picker.open = false;
        picker.activeIndex = -1;
        picker.listEl.classList.add('hidden');
        picker.searchInput.setAttribute('aria-expanded', 'false');
        if (picker.selectedItem) {
            picker.searchInput.value = picker.selectedItem.label;
        }
    }

    function openPicker() {
        Object.values(window.financeSearchablePickers).forEach(other => {
            if (other.key !== picker.key && other.open) {
                other.open = false;
                other.listEl.classList.add('hidden');
                other.searchInput.setAttribute('aria-expanded', 'false');
            }
        });
        picker.open = true;
        picker.listEl.classList.remove('hidden');
        picker.searchInput.setAttribute('aria-expanded', 'true');
        renderList(picker.searchInput.value);
    }

    function selectItem(id) {
        const item = itemById(id);
        if (!item) return;
        picker.selectedItem = item;
        picker.hiddenInput.value = item.id;
        picker.searchInput.value = item.label;
        closePicker();
        if (picker.onSelect) picker.onSelect(item);
    }

    if (config.selectedId) {
        const selected = itemById(config.selectedId);
        if (selected) {
            picker.selectedItem = selected;
            picker.hiddenInput.value = selected.id;
            picker.searchInput.value = selected.label;
        }
    }

    picker.searchInput.addEventListener('focus', openPicker);
    picker.searchInput.addEventListener('input', () => {
        picker.hiddenInput.value = '';
        picker.selectedItem = null;
        openPicker();
        renderList(picker.searchInput.value);
    });
    picker.searchInput.addEventListener('keydown', (event) => {
        const options = picker.listEl.querySelectorAll('.finance-searchable-picker-option');
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            if (!picker.open) openPicker();
            setActive(picker.activeIndex + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (!picker.open) openPicker();
            setActive(picker.activeIndex - 1);
        } else if (event.key === 'Enter' && picker.open && options.length && picker.activeIndex >= 0) {
            event.preventDefault();
            selectItem(options[picker.activeIndex].getAttribute('data-id'));
        } else if (event.key === 'Escape') {
            closePicker();
        }
    });

    picker.toggleBtn?.addEventListener('click', () => {
        if (picker.open) closePicker();
        else {
            picker.searchInput.focus();
            openPicker();
        }
    });

    picker.close = closePicker;
    picker.selectItem = selectItem;
}

document.addEventListener('click', (event) => {
    if (!event.target.closest('.finance-searchable-picker')) {
        Object.values(window.financeSearchablePickers).forEach(picker => {
            if (picker.open) picker.close();
        });
    }
});
</script>
@endonce
