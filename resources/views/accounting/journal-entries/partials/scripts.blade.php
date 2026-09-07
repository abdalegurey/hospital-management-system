<script>
@php
    $journalInitialItems = [];
    $formatJeAmount = static function ($value) {
        $amount = (float) ($value ?? 0);
        if (abs($amount) < 0.0005) {
            return 0;
        }

        return rtrim(rtrim(number_format($amount, 3, '.', ''), '0'), '.');
    };
    if (!empty($journalEntry) && $journalEntry->relationLoaded('items')) {
        $journalInitialItems = $journalEntry->items->map(fn ($i) => [
            'financial_account_id' => $i->financial_account_id,
            'partner' => $i->partner,
            'label' => $i->label,
            'debit' => $formatJeAmount($i->debit),
            'credit' => $formatJeAmount($i->credit),
        ])->values()->all();
    }
@endphp
window.journalRules = @json($rules);
window.journalAccounts = @json($accounts);
window.journalPatients = @json($patients);
window.journalCustomers = @json($customers);
window.journalIncomeAccounts = @json($income_accounts);
window.journalCashBankAccounts = @json($cash_bank_accounts);
window.journalExpenseAccounts = @json($expense_accounts);
window.journalInventoryExpenseAccounts = @json($inventory_expense_accounts ?? []);
window.journalBankLoanAccounts = @json($bank_loan_accounts ?? []);
window.journalSuppliers = @json($suppliers);
window.journalAssets = @json($assets);
window.journalAccountResolvers = @json($account_resolvers);
window.journalPartnerCapitalAccounts = @json($partner_capital_accounts ?? []);
window.journalOpeningEquityAccounts = @json($opening_equity_accounts ?? []);
window.journalPartners = @json($partners ?? []);
window.journalRemainingUnallocatedEarnings = @json($remaining_unallocated_earnings ?? 0);
window.journalInitialItems = @json($journalInitialItems);

let itemCount = 0;
let accounts = window.journalAccounts.slice();
const accountPickerState = {};

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function escapeRegex(value) {
    return String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function getRuleById(id) {
    return window.journalRules.find(r => r.id === id);
}

function resolveAccountId(key, selectedAssetId, selectedIncomeId, selectedCashBankId, selectedExpenseId, selectedInventoryExpenseId, selectedOpeningEquityId, selectedPartnerCapitalId, selectedBankLoanId) {
    if (key === 'selected_asset_account' && selectedAssetId) {
        const asset = window.journalAssets.find(a => String(a.id) === String(selectedAssetId));
        if (asset && asset.financial_account_id) {
            return asset.financial_account_id;
        }
        return null;
    }
    if (key === 'selected_opening_equity_account') {
        return selectedOpeningEquityId || window.journalAccountResolvers.opening_equity_inventory || null;
    }
    if (key === 'selected_partner_capital_account') {
        return selectedPartnerCapitalId || null;
    }
    if (key === 'opening_equity_fixed_asset') {
        return window.journalAccountResolvers.opening_equity_fixed_asset || null;
    }
    if (key === 'selected_income_account') {
        return selectedIncomeId || window.journalAccountResolvers.service_income || null;
    }
    if (key === 'selected_expense_account') {
        return selectedExpenseId || null;
    }
    if (key === 'selected_inventory_expense_account') {
        return selectedInventoryExpenseId || null;
    }
    if (key === 'selected_bank_loan_account') {
        return selectedBankLoanId || window.journalAccountResolvers.bank_loans || null;
    }
    if (key === 'selected_cash_bank_account' || key === 'cash_bank') {
        return selectedCashBankId || window.journalAccountResolvers.cash_bank || null;
    }
    return window.journalAccountResolvers[key] || null;
}

function applyMemoTemplate(template, context) {
    if (!template) {
        return '';
    }
    const partnerName = context?.partnerName || '';
    const selectedCashBank = context?.selectedCashBank || null;
    const selectedAsset = context?.selectedAsset || null;
    const selectedOpeningEquity = context?.selectedOpeningEquity || null;
    const selectedBankLoan = context?.selectedBankLoan || null;

    return template
        .replace(/\{supplier\}/g, partnerName)
        .replace(/\{partner\}/g, partnerName)
        .replace(/\{asset\}/g, selectedAsset?.name || selectedAsset?.label || '')
        .replace(/\{opening_equity\}/g, selectedOpeningEquity?.account_name || '')
        .replace(/\{bank_loan\}/g, selectedBankLoan?.account_name || '')
        .replace(/\{cash_bank\}/g, selectedCashBank?.account_name || '');
}

function getPartnerName() {
    const partnerSelect = document.getElementById('rulePartnerSelect');
    const partnerNameInput = document.getElementById('rulePartnerName');
    if (partnerSelect?.value) {
        const opt = partnerSelect.options[partnerSelect.selectedIndex];
        return opt.getAttribute('data-name') || opt.textContent || '';
    }
    return partnerNameInput?.value.trim() || '';
}

function populatePartnerSelect() {
    const partnerSelect = document.getElementById('rulePartnerSelect');
    if (!partnerSelect) return;
    const previous = partnerSelect.value;
    partnerSelect.innerHTML = '<option value="">— Select partner (optional) —</option>' +
        (window.journalPartners || []).map(p =>
            `<option value="${p.id}" data-name="${escapeHtml(p.name)}">${escapeHtml(p.label || p.name)}</option>`
        ).join('');
    if (previous && partnerSelect.querySelector(`option[value="${previous}"]`)) {
        partnerSelect.value = previous;
    }
}

function suggestPartnerCapitalAccount(partnerName) {
    const partnerCapitalSelect = document.getElementById('rulePartnerCapitalSelect');
    if (!partnerCapitalSelect || !partnerName) return;

    const needle = partnerName.toLowerCase();
    const match = (window.journalPartnerCapitalAccounts || []).find(account => {
        const name = (account.account_name || '').toLowerCase();
        return name.includes(needle) || needle.includes(name.replace(/\s+capital$/i, '').trim());
    });
    if (match) {
        partnerCapitalSelect.value = String(match.id);
    }
}

function bindPartnerSelect() {
    const partnerSelect = document.getElementById('rulePartnerSelect');
    const partnerNameInput = document.getElementById('rulePartnerName');
    if (!partnerSelect || partnerSelect.dataset.bound) return;
    partnerSelect.dataset.bound = '1';
    partnerSelect.addEventListener('change', () => {
        if (partnerSelect.value) {
            const opt = partnerSelect.options[partnerSelect.selectedIndex];
            const name = opt.getAttribute('data-name') || opt.textContent || '';
            if (partnerNameInput) {
                partnerNameInput.value = name;
            }
            suggestPartnerCapitalAccount(name);
        }
    });
}

function getSupplierPartnerName() {
    const select = document.getElementById('ruleContextSelect');
    if (!select?.value) {
        return '';
    }
    const opt = select.options[select.selectedIndex];
    return opt.getAttribute('data-name') || opt.textContent || '';
}

function getSelectedSupplierBalance() {
    const select = document.getElementById('ruleContextSelect');
    if (!select?.value) {
        return 0;
    }
    const opt = select.options[select.selectedIndex];
    return parseFloat(opt.getAttribute('data-balance') || '0') || 0;
}

function formatRuleAmount(value) {
    const n = parseFloat(value || 0);
    if (!Number.isFinite(n) || Math.abs(n) < 0.0005) {
        return '0.000';
    }

    return n.toFixed(3);
}

function updateAllocationHint() {
    const rule = getRuleById(document.getElementById('accountingRuleSelect')?.value);
    const hint = document.getElementById('ruleAllocationHint');
    if (!hint) {
        return;
    }

    if (!rule || rule.id !== 'allocate_earnings') {
        hint.classList.add('hidden');
        hint.innerHTML = '';
        return;
    }

    const remaining = parseFloat(window.journalRemainingUnallocatedEarnings || 0) || 0;
    if (remaining <= 0.0005) {
        hint.innerHTML = 'Current year earnings are fully allocated. No remaining amount to allocate.';
        hint.classList.remove('hidden');
        return;
    }

    hint.innerHTML =
        'Remaining unallocated earnings: <strong>$' + formatRuleAmount(remaining) + '</strong>. ' +
        '<button type="button" class="text-indigo-600 underline font-medium" id="useRemainingEarningsBtn">Use exact remaining amount</button>. ' +
        'This splits across all partner capital accounts without rounding drift.';
    hint.classList.remove('hidden');

    document.getElementById('useRemainingEarningsBtn')?.addEventListener('click', () => {
        const amountInput = document.getElementById('ruleAmount');
        if (amountInput) {
            amountInput.value = remaining.toFixed(3);
        }
    });
}

function updateSupplierHint() {
    const rule = getRuleById(document.getElementById('accountingRuleSelect')?.value);
    const hint = document.getElementById('ruleSupplierHint');
    const select = document.getElementById('ruleContextSelect');
    if (!hint || !select) {
        return;
    }

    if (!rule || rule.requires !== 'supplier' || !select.value) {
        hint.classList.add('hidden');
        hint.innerHTML = '';
        return;
    }

    const balance = getSelectedSupplierBalance();
    const name = getSupplierPartnerName();

    if (rule.id === 'borrow_from_company') {
        hint.innerHTML =
            'Borrower: <strong>' + escapeHtml(name) + '</strong>. ' +
            'Cash goes <strong>into</strong> the selected account (debit). ' +
            'Liability posts to <strong>400000 — Account Payable</strong> (credit). Balanced entry — no expense needed.';
    } else if (rule.id === 'supplier_cash_advance') {
        hint.innerHTML =
            'Borrower: <strong>' + escapeHtml(name) + '</strong>. ' +
            'Debits <strong>Account Receivable</strong> and credits the selected Cash/Bank account (no inventory).';
    } else if (rule.id === 'supplier_purchase_on_account') {
        hint.innerHTML =
            'Outstanding: <strong>$' + balance.toFixed(2) + '</strong>. ' +
            '<button type="button" class="text-indigo-600 underline font-medium" id="useSupplierBalanceBtn">Use full balance as amount</button>. ' +
            'Debits an expense account (if selected) and credits Accounts Payable for this supplier.';
    } else if (rule.id === 'supplier_purchase_cash') {
        hint.innerHTML =
            'Supplier: <strong>' + escapeHtml(name) + '</strong>. ' +
            'With <strong>no expense</strong>: cash received (debit) + <strong>400000 Account Payable</strong> (credit) — for borrowing from company. ' +
            'With expense selected: expense debit + cash credit (payment out).';
    } else if (rule.id === 'supplier_payment') {
        hint.innerHTML =
            'Outstanding: <strong>$' + balance.toFixed(2) + '</strong>. ' +
            '<button type="button" class="text-indigo-600 underline font-medium" id="useSupplierBalanceBtn">Use full balance as amount</button>. ' +
            'Debits Accounts Payable and credits Cash/Bank.';
    } else {
        hint.classList.add('hidden');
        hint.innerHTML = '';
        return;
    }

    hint.classList.remove('hidden');
    document.getElementById('useSupplierBalanceBtn')?.addEventListener('click', () => {
        const amountInput = document.getElementById('ruleAmount');
        if (amountInput) {
            amountInput.value = balance.toFixed(2);
        }
    });
}

function accountLabel(acc) {
    if (!acc) return '';
    return acc.label || ((acc.account_code ? acc.account_code + ' — ' : '') + acc.account_name);
}

function accountById(id) {
    return accounts.find(acc => String(acc.id) === String(id)) || null;
}

function scoreAccount(acc, term) {
    if (!term) return 1;
    const label = accountLabel(acc).toLowerCase();
    const code = String(acc.account_code || '').toLowerCase();
    const name = String(acc.account_name || '').toLowerCase();
    const parts = term.toLowerCase().trim().split(/\s+/).filter(Boolean);

    for (const part of parts) {
        if (!label.includes(part) && !code.includes(part) && !name.includes(part)) {
            return 0;
        }
    }

    const joined = parts.join(' ');
    let score = 10;
    if (code.startsWith(joined)) score += 120;
    if (name.startsWith(joined)) score += 100;
    if (label.startsWith(joined)) score += 90;
    if (code.includes(joined)) score += 50;
    if (name.includes(joined)) score += 40;
    if (label.includes(joined)) score += 30;
    return score;
}

function searchAccounts(term, limit = 60) {
    const trimmed = (term || '').trim();
    if (!trimmed) {
        return accounts.slice(0, limit);
    }

    return accounts
        .map(acc => ({ acc, score: scoreAccount(acc, trimmed) }))
        .filter(item => item.score > 0)
        .sort((a, b) => {
            if (b.score !== a.score) return b.score - a.score;
            return accountLabel(a.acc).localeCompare(accountLabel(b.acc));
        })
        .slice(0, limit)
        .map(item => item.acc);
}

function highlightAccountText(text, term) {
    const safe = escapeHtml(text);
    const trimmed = (term || '').trim();
    if (!trimmed) return safe;

    const regex = new RegExp('(' + escapeRegex(trimmed) + ')', 'ig');
    return safe.replace(regex, '<mark>$1</mark>');
}

function renderAccountPickerOptions(itemId, term) {
    const list = document.getElementById(`account-list-${itemId}`);
    if (!list) return;

    const results = searchAccounts(term);
    accountPickerState[itemId] = accountPickerState[itemId] || { open: false, activeIndex: -1, term: '' };
    accountPickerState[itemId].term = term || '';
    accountPickerState[itemId].activeIndex = results.length ? 0 : -1;

    if (!results.length) {
        list.innerHTML = `<li class="je-account-picker-empty">No accounts match "${escapeHtml(term)}"</li>`;
        return;
    }

    list.innerHTML = results.map((acc, index) => {
        const code = acc.account_code || '—';
        const name = acc.account_name || accountLabel(acc);
        const meta = [acc.account_type, acc.account_category].filter(Boolean).join(' · ');
        const activeClass = index === accountPickerState[itemId].activeIndex ? ' is-active' : '';
        return `<li>
            <button type="button" class="je-account-picker-option${activeClass}"
                    data-index="${index}"
                    data-account-id="${acc.id}"
                    onclick="selectAccountForItem(${itemId}, ${acc.id})">
                <span class="je-account-picker-option-code">${highlightAccountText(code, term)}</span>
                <span class="je-account-picker-option-name">${highlightAccountText(name, term)}</span>
                ${meta ? `<span class="je-account-picker-option-meta">${escapeHtml(meta)}</span>` : ''}
            </button>
        </li>`;
    }).join('');
}

function openAccountPicker(itemId, focusInput = false) {
    const input = document.getElementById(`account-search-${itemId}`);
    const list = document.getElementById(`account-list-${itemId}`);
    if (!input || !list) return;

    accountPickerState[itemId] = accountPickerState[itemId] || { open: false, activeIndex: -1, term: '' };
    accountPickerState[itemId].open = true;
    list.classList.remove('hidden');
    input.setAttribute('aria-expanded', 'true');
    renderAccountPickerOptions(itemId, input.value);
    if (focusInput) input.focus();
}

function closeAccountPicker(itemId) {
    const input = document.getElementById(`account-search-${itemId}`);
    const list = document.getElementById(`account-list-${itemId}`);
    if (!input || !list) return;

    accountPickerState[itemId] = accountPickerState[itemId] || { open: false, activeIndex: -1, term: '' };
    accountPickerState[itemId].open = false;
    accountPickerState[itemId].activeIndex = -1;
    list.classList.add('hidden');
    input.setAttribute('aria-expanded', 'false');

    const selected = accountById(document.getElementById(`account-value-${itemId}`)?.value);
    if (selected) {
        input.value = accountLabel(selected);
    }
}

function closeAllAccountPickers(exceptItemId = null) {
    Object.keys(accountPickerState).forEach(itemId => {
        if (String(itemId) !== String(exceptItemId)) {
            closeAccountPicker(itemId);
        }
    });
}

function toggleAccountPicker(itemId) {
    const state = accountPickerState[itemId];
    if (state?.open) {
        closeAccountPicker(itemId);
    } else {
        closeAllAccountPickers(itemId);
        openAccountPicker(itemId, true);
    }
}

function setAccountPickerActiveOption(itemId, nextIndex) {
    const list = document.getElementById(`account-list-${itemId}`);
    if (!list) return;

    const options = list.querySelectorAll('.je-account-picker-option');
    if (!options.length) return;

    const state = accountPickerState[itemId] || { activeIndex: -1 };
    const clamped = Math.max(0, Math.min(nextIndex, options.length - 1));
    state.activeIndex = clamped;
    accountPickerState[itemId] = state;

    options.forEach((option, index) => {
        option.classList.toggle('is-active', index === clamped);
    });

    options[clamped]?.scrollIntoView({ block: 'nearest' });
}

function selectAccountForItem(itemId, accountId) {
    const hidden = document.getElementById(`account-value-${itemId}`);
    const input = document.getElementById(`account-search-${itemId}`);
    const account = accountById(accountId);
    if (!hidden || !input || !account) return;

    hidden.value = account.id;
    input.value = accountLabel(account);
    closeAccountPicker(itemId);
}

function initAccountPicker(itemId, selectedAccountId) {
    const input = document.getElementById(`account-search-${itemId}`);
    const hidden = document.getElementById(`account-value-${itemId}`);
    if (!input || !hidden || input.dataset.initialized === '1') return;

    input.dataset.initialized = '1';
    accountPickerState[itemId] = { open: false, activeIndex: -1, term: '' };

    if (selectedAccountId) {
        const account = accountById(selectedAccountId);
        if (account) {
            hidden.value = account.id;
            input.value = accountLabel(account);
        }
    }

    input.addEventListener('focus', () => {
        closeAllAccountPickers(itemId);
        openAccountPicker(itemId);
    });

    input.addEventListener('input', () => {
        hidden.value = '';
        openAccountPicker(itemId);
        renderAccountPickerOptions(itemId, input.value);
    });

    input.addEventListener('keydown', (event) => {
        const state = accountPickerState[itemId] || { open: false, activeIndex: -1 };
        const list = document.getElementById(`account-list-${itemId}`);
        const options = list ? list.querySelectorAll('.je-account-picker-option') : [];

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            if (!state.open) openAccountPicker(itemId);
            setAccountPickerActiveOption(itemId, (state.activeIndex ?? -1) + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (!state.open) openAccountPicker(itemId);
            setAccountPickerActiveOption(itemId, (state.activeIndex ?? 0) - 1);
        } else if (event.key === 'Enter') {
            if (state.open && options.length && state.activeIndex >= 0) {
                event.preventDefault();
                const option = options[state.activeIndex];
                const accountId = option?.getAttribute('data-account-id');
                if (accountId) selectAccountForItem(itemId, accountId);
            }
        } else if (event.key === 'Escape') {
            closeAccountPicker(itemId);
        }
    });
}

function addItem(prefill) {
    itemCount++;
    const id = itemCount;
    const container = document.getElementById('itemsContainer');
    const row = document.createElement('tr');
    row.id = `item-${id}`;
    const p = prefill || {};
    row.innerHTML = `
        <td class="px-4 py-3 align-top">
            <div class="je-account-picker" id="account-picker-${id}">
                <input type="hidden" name="items[${id}][financial_account_id]" id="account-value-${id}" value="${p.financial_account_id || ''}" required>
                <div class="relative">
                    <input type="text" id="account-search-${id}"
                           class="je-account-picker-input w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-indigo-500 focus:border-indigo-500"
                           placeholder="Search account by code or name..."
                           autocomplete="off" role="combobox" aria-expanded="false" aria-controls="account-list-${id}">
                    <button type="button" class="je-account-picker-toggle" onclick="toggleAccountPicker(${id})" tabindex="-1" aria-label="Show accounts">
                        <i class="fas fa-chevron-down text-xs"></i>
                    </button>
                </div>
                <ul id="account-list-${id}" class="je-account-picker-list hidden" role="listbox"></ul>
            </div>
            <input type="hidden" name="items[${id}][partner]" id="partner-hidden-${id}" value="${p.partner || ''}">
            <input type="hidden" name="items[${id}][notes]" value="${p.notes || ''}">
        </td>
        <td class="px-4 py-3 align-top">
            <input type="number" name="items[${id}][debit]" step="0.001" min="0"
                   value="${p.debit ?? 0}" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm text-right je-debit"
                   oninput="updateTotals()">
        </td>
        <td class="px-4 py-3 align-top">
            <input type="number" name="items[${id}][credit]" step="0.001" min="0"
                   value="${p.credit ?? 0}" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm text-right je-credit"
                   oninput="updateTotals()">
        </td>
        <td class="px-4 py-3 align-top">
            <input type="text" name="items[${id}][label]" value="${p.label || ''}"
                   placeholder="Line memo (optional)" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
        </td>
        <td class="px-4 py-3 text-center align-top">
            <button type="button" onclick="removeItem(${id})" class="text-red-500 hover:text-red-700"><i class="fas fa-trash"></i></button>
        </td>`;
    container.appendChild(row);
    initAccountPicker(id, p.financial_account_id || '');
    updateTotals();
}

function removeItem(id) {
    const row = document.getElementById(`item-${id}`);
    if (row) {
        delete accountPickerState[id];
        row.remove();
        updateTotals();
    }
}

function updateTotals() {
    let totalDebit = 0, totalCredit = 0;
    document.querySelectorAll('.je-debit').forEach(i => totalDebit += parseFloat(i.value || 0));
    document.querySelectorAll('.je-credit').forEach(i => totalCredit += parseFloat(i.value || 0));
    document.getElementById('totalDebit').textContent = '$' + totalDebit.toFixed(3);
    document.getElementById('totalCredit').textContent = '$' + totalCredit.toFixed(3);
    const diff = Math.abs(totalDebit - totalCredit);
    const el = document.getElementById('balanceStatus');
    if (totalDebit < 0.001 && totalCredit < 0.001) {
        el.innerHTML = '<span class="text-amber-700">Debits and credits must match (and be greater than zero)</span>';
    } else if (diff < 0.0005) {
        el.innerHTML = '<span class="text-green-600 font-semibold"><i class="fas fa-check-circle mr-1"></i>Entry is balanced</span>';
    } else {
        el.innerHTML = '<span class="text-red-600 font-semibold">Not balanced — difference $' + diff.toFixed(3) + '</span>';
    }
}

function splitAmountEvenly(total, parts, precision = 3) {
    if (parts < 1) return [];
    const factor = Math.pow(10, precision);
    const totalUnits = Math.round(total * factor);
    const baseUnits = Math.floor(totalUnits / parts);
    const remainderUnits = totalUnits - (baseUnits * parts);
    const amounts = [];
    for (let i = 0; i < parts; i++) {
        const units = baseUnits + (i === parts - 1 ? remainderUnits : 0);
        amounts.push(units / factor);
    }
    return amounts;
}

function populateCashBankSelect() {
    const cashBankSelect = document.getElementById('ruleCashBankSelect');
    if (!cashBankSelect) return;
    const previous = cashBankSelect.value;
    cashBankSelect.innerHTML = '<option value="">— Select cash or bank account —</option>' +
        window.journalCashBankAccounts.map(a =>
            `<option value="${a.id}" data-name="${a.account_name}">${a.label}</option>`
        ).join('');
    if (previous && cashBankSelect.querySelector(`option[value="${previous}"]`)) {
        cashBankSelect.value = previous;
    }
}

function updateCashBankField(rule) {
    const cashBankWrap = document.getElementById('ruleCashBankField');
    const cashBankSelect = document.getElementById('ruleCashBankSelect');
    const requiredMark = document.getElementById('ruleCashBankRequired');
    const hint = document.getElementById('ruleCashBankHint');
    if (!cashBankWrap || !cashBankSelect) return;

    populateCashBankSelect();
    cashBankWrap.classList.toggle('hidden', !(rule && rule.requires_cash_bank));

    const isRequired = !!(rule && rule.requires_cash_bank);
    const isOptional = !!(rule && rule.optional_cash_bank);
    const isEnabled = isRequired || isOptional;

    if (requiredMark) {
        requiredMark.classList.toggle('hidden', !isRequired);
    }
    cashBankSelect.required = isRequired;
    cashBankSelect.disabled = !isEnabled;
    cashBankSelect.classList.toggle('bg-gray-100', !isEnabled);
    cashBankSelect.classList.toggle('cursor-not-allowed', !isEnabled);

    if (!isEnabled) {
        cashBankSelect.value = '';
    }

    if (hint) {
        if (rule?.id === 'bank_loan_received') {
            hint.textContent = 'Select the hospital Cash/Bank account that received the loan money from the bank (e.g. Evc, Golis).';
        } else if (rule?.id === 'bank_loan_repayment') {
            hint.textContent = 'Select the hospital Cash/Bank account used to repay the bank loan.';
        } else if (rule?.id === 'borrow_from_company') {
            hint.textContent = 'Select the Cash/Bank account that received the borrowed money (e.g. Evc).';
        } else if (isRequired) {
            hint.textContent = 'Select where cash leaves or enters the hospital (e.g. Reception Golis, Pharmacy Golis).';
        } else if (isOptional) {
            hint.textContent = 'Optional: select company Cash/Bank if you paid the supplier from hospital funds.';
        } else {
            hint.textContent = 'Not used for this rule.';
        }
    }
}

function updateBankLoanRuleHint() {
    const rule = getRuleById(document.getElementById('accountingRuleSelect').value);
    const hint = document.getElementById('ruleBankLoanHint');
    if (!hint) return;

    if (!rule || (rule.id !== 'bank_loan_received' && rule.id !== 'bank_loan_repayment')) {
        hint.classList.add('hidden');
        hint.innerHTML = '';
        return;
    }

    if (rule.id === 'bank_loan_received') {
        hint.innerHTML =
            'Money borrowed <strong>from an external bank</strong> into the hospital: ' +
            'debit the hospital <strong>Cash/Bank</strong> account that received the funds, ' +
            'credit <strong>Bank Loans</strong> (liability). No supplier or inventory.';
    } else {
        hint.innerHTML =
            'Repaying the bank loan: debit <strong>Bank Loans</strong>, credit the hospital <strong>Cash/Bank</strong> account used for payment.';
    }
    hint.classList.remove('hidden');
}

function updateRuleContextField() {
    const rule = getRuleById(document.getElementById('accountingRuleSelect').value);
    const wrap = document.getElementById('ruleContextField');
    const receivableWrap = document.getElementById('ruleReceivableField');
    const incomeWrap = document.getElementById('ruleIncomeField');
    const expenseWrap = document.getElementById('ruleExpenseField');
    const inventoryExpenseWrap = document.getElementById('ruleInventoryExpenseField');
    const bankLoanWrap = document.getElementById('ruleBankLoanField');
    const cashBankWrap = document.getElementById('ruleCashBankField');
    const incomeSelect = document.getElementById('ruleIncomeSelect');
    const expenseSelect = document.getElementById('ruleExpenseSelect');
    const inventoryExpenseSelect = document.getElementById('ruleInventoryExpenseSelect');
    const bankLoanSelect = document.getElementById('ruleBankLoanSelect');
    const openingEquityWrap = document.getElementById('ruleOpeningEquityField');
    const partnerCapitalWrap = document.getElementById('rulePartnerCapitalField');
    const openingEquitySelect = document.getElementById('ruleOpeningEquitySelect');
    const partnerCapitalSelect = document.getElementById('rulePartnerCapitalSelect');
    const cashBankSelect = document.getElementById('ruleCashBankSelect');
    const select = document.getElementById('ruleContextSelect');
    const patientSelect = document.getElementById('rulePatientSelect');
    const customerSelect = document.getElementById('ruleCustomerSelect');
    const label = document.getElementById('ruleContextLabel');

    wrap.classList.add('hidden');
    receivableWrap.classList.add('hidden');
    incomeWrap?.classList.add('hidden');
    expenseWrap?.classList.add('hidden');
    inventoryExpenseWrap?.classList.add('hidden');
    bankLoanWrap?.classList.add('hidden');
    openingEquityWrap?.classList.add('hidden');
    partnerCapitalWrap?.classList.add('hidden');
    select.innerHTML = '';
    if (patientSelect) patientSelect.value = '';
    if (customerSelect) customerSelect.value = '';
    if (incomeSelect) incomeSelect.value = '';
    if (expenseSelect) expenseSelect.value = '';
    if (inventoryExpenseSelect) inventoryExpenseSelect.value = '';
    if (bankLoanSelect) bankLoanSelect.value = '';
    if (openingEquitySelect) openingEquitySelect.value = '';
    if (partnerCapitalSelect) partnerCapitalSelect.value = '';

    const supplierHint = document.getElementById('ruleSupplierHint');
    if (supplierHint) {
        supplierHint.classList.add('hidden');
        supplierHint.innerHTML = '';
    }
    updateAllocationHint();
    updateBankLoanRuleHint();

    if (!rule) {
        updateCashBankField(null);
        return;
    }

    updateCashBankField(rule);

    if (rule.requires_inventory_expense && inventoryExpenseWrap && inventoryExpenseSelect) {
        inventoryExpenseWrap.classList.remove('hidden');
        inventoryExpenseSelect.innerHTML = '<option value="">— Select inventory or expense account —</option>' +
            window.journalInventoryExpenseAccounts.map(a =>
                `<option value="${a.id}" data-name="${a.account_name}">${a.label}</option>`
            ).join('');
    }

    if ((rule.requires_expense || rule.optional_expense) && expenseWrap && expenseSelect) {
        expenseWrap.classList.remove('hidden');
        const expenseLabel = expenseWrap.querySelector('label');
        if (expenseLabel) {
            expenseLabel.textContent = rule.optional_expense
                ? 'Expense account (optional)'
                : 'Expense account';
        }
        expenseSelect.innerHTML = '<option value="">— Select expense account —</option>' +
            window.journalExpenseAccounts.map(a =>
                `<option value="${a.id}" data-name="${a.account_name}">${a.label}</option>`
            ).join('');
    }

    if (rule.requires_bank_loan && bankLoanWrap && bankLoanSelect) {
        bankLoanWrap.classList.remove('hidden');
        bankLoanSelect.innerHTML = '<option value="">— Select bank loan account —</option>' +
            (window.journalBankLoanAccounts || []).map(a =>
                `<option value="${a.id}" data-name="${a.account_name}">${a.label}</option>`
            ).join('');
        const defaultLoan = window.journalAccountResolvers.bank_loans;
        if (defaultLoan) {
            bankLoanSelect.value = String(defaultLoan);
        } else if (bankLoanSelect.options.length === 2) {
            bankLoanSelect.selectedIndex = 1;
        }
    }

    if (rule.requires_opening_equity && openingEquityWrap && openingEquitySelect) {
        openingEquityWrap.classList.remove('hidden');
        openingEquitySelect.innerHTML = '<option value="">— Select opening equity account —</option>' +
            (window.journalOpeningEquityAccounts || []).map(a =>
                `<option value="${a.id}" data-name="${a.account_name}">${a.label}</option>`
            ).join('');
        if (openingEquitySelect.options.length === 2) {
            openingEquitySelect.selectedIndex = 1;
        }
    }

    if (rule.requires_partner_capital && partnerCapitalWrap && partnerCapitalSelect) {
        partnerCapitalWrap.classList.remove('hidden');
        partnerCapitalSelect.innerHTML = '<option value="">— Select partner capital account —</option>' +
            (window.journalPartnerCapitalAccounts || []).map(a =>
                `<option value="${a.id}" data-name="${a.account_name}">${a.label}</option>`
            ).join('');
    }

    if (!rule.requires || rule.requires === 'amount_only') {
        return;
    }

    if (rule.requires === 'partner') {
        return;
    }

    if (rule.requires === 'customer') {
        receivableWrap.classList.remove('hidden');
        patientSelect.innerHTML = '<option value="">— Select patient —</option>' +
            window.journalPatients.map(p => `<option value="${p.id}" data-name="${p.name}" data-type="Patient">${p.label}</option>`).join('');
        customerSelect.innerHTML = '<option value="">— Select customer —</option>' +
            window.journalCustomers.map(c => `<option value="${c.id}" data-name="${c.name}" data-type="Customer">${c.label}</option>`).join('');

        if (rule.requires_income && incomeWrap && incomeSelect) {
            incomeWrap.classList.remove('hidden');
            incomeSelect.innerHTML = '<option value="">— Select income account —</option>' +
                window.journalIncomeAccounts.map(a => `<option value="${a.id}" data-name="${a.account_name}">${a.label}</option>`).join('');
        }
        return;
    }

    wrap.classList.remove('hidden');
    if (rule.requires === 'supplier') {
        label.textContent = 'Supplier (payable)';
        select.innerHTML = '<option value="">— Select supplier (payable) —</option>' +
            window.journalSuppliers.map(s =>
                `<option value="${s.id}" data-name="${escapeHtml(s.display_name || s.name)}" data-balance="${s.balance ?? 0}">${escapeHtml(s.label)}</option>`
            ).join('');
        if (!select.dataset.bound) {
            select.dataset.bound = '1';
            select.addEventListener('change', updateSupplierHint);
        }
        updateSupplierHint();
    } else if (rule.requires === 'asset') {
        label.textContent = rule.id === 'opening_fixed_asset'
            ? 'Which fixed asset are you recording as opening balance?'
            : 'Which fixed asset are you purchasing / depreciating?';
        if (!window.journalAssets.length) {
            select.innerHTML = '<option value="">— No fixed asset accounts found —</option>';
        } else {
            select.innerHTML = '<option value="">— Select fixed asset —</option>' +
                window.journalAssets.map(a => `<option value="${a.id}">${a.label}</option>`).join('');
        }
    }
}

function getReceivablePartnerName() {
    const patientSelect = document.getElementById('rulePatientSelect');
    const customerSelect = document.getElementById('ruleCustomerSelect');
    if (patientSelect?.value) {
        const opt = patientSelect.options[patientSelect.selectedIndex];
        return (opt.getAttribute('data-name') || opt.textContent) + ' (Patient)';
    }
    if (customerSelect?.value) {
        const opt = customerSelect.options[customerSelect.selectedIndex];
        return (opt.getAttribute('data-name') || opt.textContent) + ' (Customer)';
    }
    return '';
}

function bindReceivableSelectExclusivity() {
    const patientSelect = document.getElementById('rulePatientSelect');
    const customerSelect = document.getElementById('ruleCustomerSelect');
    if (!patientSelect || !customerSelect || patientSelect.dataset.bound) return;
    patientSelect.dataset.bound = '1';
    patientSelect.addEventListener('change', () => {
        if (patientSelect.value) customerSelect.value = '';
    });
    customerSelect.addEventListener('change', () => {
        if (customerSelect.value) patientSelect.value = '';
    });
}

function applyAccountingRule() {
    const ruleId = document.getElementById('accountingRuleSelect').value;
    const rule = getRuleById(ruleId);
    if (!rule || rule.id === 'manual' || !rule.lines.length) return;

    const amount = parseFloat(document.getElementById('ruleAmount').value || 0);
    if (amount <= 0) {
        alert('Please enter an amount greater than zero.');
        return;
    }

    let partnerName = getPartnerName();
    const contextSelect = document.getElementById('ruleContextSelect');
    if (rule.requires === 'partner') {
        if (!partnerName) {
            alert('Please select or enter a partner name.');
            return;
        }
    } else if (rule.requires === 'customer') {
        partnerName = getReceivablePartnerName() || partnerName;
        if (!partnerName) {
            alert('Please select a patient or customer.');
            return;
        }
        if (rule.requires_income) {
            const incomeSelect = document.getElementById('ruleIncomeSelect');
            if (!incomeSelect?.value) {
                alert('Please select an income account (e.g. Appointment Income, Pharmacy Income).');
                return;
            }
        }
    } else if (rule.requires === 'supplier') {
        partnerName = getSupplierPartnerName() || partnerName;
        if (!contextSelect?.value && !partnerName) {
            alert('Please select a supplier.');
            return;
        }
    } else if (contextSelect && contextSelect.value) {
        const opt = contextSelect.options[contextSelect.selectedIndex];
        partnerName = opt.getAttribute('data-name') || opt.textContent || partnerName;
    }
    if (rule.requires === 'asset' && !contextSelect.value) {
        alert('Please select a fixed asset.');
        return;
    }

    const cashBankSelect = document.getElementById('ruleCashBankSelect');
    if (rule.requires_cash_bank && !cashBankSelect?.value) {
        alert('Please select a Cash/Bank account (e.g. USD Cash, Reception GOLIS).');
        return;
    }

    const expenseSelect = document.getElementById('ruleExpenseSelect');
    const inventoryExpenseSelect = document.getElementById('ruleInventoryExpenseSelect');
    if (rule.requires_expense && !expenseSelect?.value) {
        alert('Please select an expense account (e.g. Transportation, Rent expenses).');
        return;
    }
    if (rule.requires_inventory_expense && !inventoryExpenseSelect?.value) {
        alert('Please select an expense or purchase account (Inventory Valuation is not available here).');
        return;
    }

    const bankLoanSelect = document.getElementById('ruleBankLoanSelect');
    if (rule.requires_bank_loan && !bankLoanSelect?.value) {
        alert('Please select a bank loan liability account (e.g. Bank Loans).');
        return;
    }

    const openingEquitySelect = document.getElementById('ruleOpeningEquitySelect');
    const partnerCapitalSelect = document.getElementById('rulePartnerCapitalSelect');
    if (rule.requires_opening_equity && !openingEquitySelect?.value) {
        alert('Please select an opening equity account (e.g. Opening Equity fixed asset, Opening Equity inventory).');
        return;
    }
    if (rule.requires_partner_capital && !partnerCapitalSelect?.value) {
        alert('Please select a partner capital account (e.g. Abdalle Capital).');
        return;
    }

    document.getElementById('journalTypeInput').value = rule.journal_type;
    document.getElementById('itemsContainer').innerHTML = '';
    itemCount = 0;

    if (rule.id === 'allocate_earnings') {
        const capitalAccounts = (window.journalPartnerCapitalAccounts || []).filter(Boolean);
        if (!capitalAccounts.length) {
            alert('No partner capital accounts found. Create equity capital accounts (e.g. farax capital, Abdalle Capital) first.');
            return;
        }

        const debitAccountId = resolveAccountId('current_year_earnings', null, null, null, null, null, null, null, null);
        if (!debitAccountId) {
            alert('Could not resolve Current Year Earnings / Retained Earnings account.');
            return;
        }

        addItem({
            financial_account_id: debitAccountId,
            partner: partnerName,
            label: 'Current year earnings allocation',
            debit: amount,
            credit: 0,
        });

        const shares = splitAmountEvenly(amount, capitalAccounts.length, 3);
        capitalAccounts.forEach((account, index) => {
            addItem({
                financial_account_id: account.id,
                partner: partnerName,
                label: 'Capital allocation',
                debit: 0,
                credit: shares[index],
            });
        });

        updateTotals();
        return;
    }

    const assetId = contextSelect ? contextSelect.value : null;
    const incomeSelect = document.getElementById('ruleIncomeSelect');
    const incomeId = incomeSelect?.value || null;
    const cashBankId = cashBankSelect?.value || null;
    const expenseId = expenseSelect?.value || null;
    const inventoryExpenseId = inventoryExpenseSelect?.value || null;
    const openingEquityId = openingEquitySelect?.value || null;
    const partnerCapitalId = partnerCapitalSelect?.value || null;
    const bankLoanId = bankLoanSelect?.value || null;
    const selectedAsset = assetId
        ? window.journalAssets.find(a => String(a.id) === String(assetId))
        : null;
    const selectedIncome = incomeId
        ? window.journalIncomeAccounts.find(a => String(a.id) === String(incomeId))
        : null;
    const selectedCashBank = cashBankId
        ? window.journalCashBankAccounts.find(a => String(a.id) === String(cashBankId))
        : null;
    const selectedExpense = expenseId
        ? window.journalExpenseAccounts.find(a => String(a.id) === String(expenseId))
        : null;
    const selectedInventoryExpense = inventoryExpenseId
        ? window.journalInventoryExpenseAccounts.find(a => String(a.id) === String(inventoryExpenseId))
        : null;
    const selectedOpeningEquity = openingEquityId
        ? (window.journalOpeningEquityAccounts || []).find(a => String(a.id) === String(openingEquityId))
        : null;
    const selectedBankLoan = bankLoanId
        ? (window.journalBankLoanAccounts || []).find(a => String(a.id) === String(bankLoanId))
        : null;
    const memoContext = {
        partnerName,
        selectedCashBank,
        selectedAsset,
        selectedOpeningEquity,
        selectedBankLoan,
    };
    const patientSelect = document.getElementById('rulePatientSelect');
    const customerSelect = document.getElementById('ruleCustomerSelect');
    let itemMeta = '';
    if (patientSelect?.value) {
        itemMeta = JSON.stringify({ patient_id: parseInt(patientSelect.value, 10) });
    } else if (customerSelect?.value) {
        itemMeta = JSON.stringify({ pharmacy_customer_id: parseInt(customerSelect.value, 10) });
    } else if (contextSelect?.value && rule.requires === 'supplier') {
        itemMeta = JSON.stringify({ supplier_id: parseInt(contextSelect.value, 10) });
    }

    const notesInput = document.querySelector('input[name="notes"]');
    if (notesInput && rule.description_template) {
        notesInput.value = applyMemoTemplate(rule.description_template, memoContext);
    }

    let linesToApply = rule.lines;
    if (rule.id === 'supplier_purchase_cash' && !expenseId) {
        linesToApply = [
            { side: 'debit', resolve: 'selected_cash_bank_account', memo_template: 'Cash received — {cash_bank}' },
            { side: 'credit', resolve: 'accounts_payable', memo_template: 'Account payable — {supplier}' },
        ];
        if (notesInput && !notesInput.value.trim()) {
            notesInput.value = 'Borrow from company — ' + (partnerName || '');
        }
    }

    linesToApply.forEach(line => {
        const accountId = resolveAccountId(
            line.resolve,
            assetId,
            incomeId,
            cashBankId,
            expenseId,
            inventoryExpenseId,
            openingEquityId,
            partnerCapitalId,
            bankLoanId
        );
        if (!accountId) {
            if (line.resolve === 'selected_expense_account' && rule.optional_expense) {
                return;
            }
            alert('Could not resolve account for: ' + line.resolve + '. Please create the account first or enter lines manually.');
            return;
        }
        let memo = line.memo_template
            ? applyMemoTemplate(line.memo_template, memoContext)
            : (line.memo || '');
        if (line.resolve === 'accounts_payable' && partnerName && !line.memo_template) {
            memo = 'Account payable — ' + partnerName;
        } else if (line.resolve === 'selected_income_account' && selectedIncome) {
            memo = selectedIncome.account_name;
        } else if (line.resolve === 'selected_cash_bank_account' && selectedCashBank) {
            memo = selectedCashBank.account_name;
        } else if (line.resolve === 'selected_expense_account' && selectedExpense) {
            memo = selectedExpense.account_name;
        } else if (line.resolve === 'selected_inventory_expense_account' && selectedInventoryExpense && !line.memo_template) {
            memo = selectedInventoryExpense.account_name;
        } else if (line.resolve === 'selected_asset_account' && selectedAsset) {
            memo = selectedAsset.name || selectedAsset.label || memo;
        } else if (line.resolve === 'selected_opening_equity_account' && selectedOpeningEquity) {
            memo = selectedOpeningEquity.account_name || memo;
        } else if (line.resolve === 'selected_bank_loan_account' && selectedBankLoan) {
            memo = selectedBankLoan.account_name || memo;
        } else if (line.resolve === 'selected_partner_capital_account' && partnerCapitalId) {
            const selectedPartnerCapital = (window.journalPartnerCapitalAccounts || [])
                .find(a => String(a.id) === String(partnerCapitalId));
            if (selectedPartnerCapital) {
                memo = selectedPartnerCapital.account_name || memo;
            }
        }
        const prefill = {
            financial_account_id: accountId,
            partner: partnerName,
            label: memo,
            notes: itemMeta,
            debit: line.side === 'debit' ? amount : 0,
            credit: line.side === 'credit' ? amount : 0,
        };
        addItem(prefill);
    });
    updateTotals();
}

// Account modal
let currentAccountInputId = null;
const accountTypeToCategoryMap = {
    'Receivable': 'Asset',
    'Bank and Cash': 'Asset',
    'Current Assets': 'Asset',
    'Non-current Assets': 'Asset',
    'Prepayments': 'Asset',
    'Fixed Assets': 'Asset',
    'Payable': 'Liability',
    'Credit Card': 'Liability',
    'Current Liability': 'Liability',
    'Non-current Liability': 'Liability',
    'Equity': 'Equity',
    'Current Year Earnings': 'Equity',
    'Income': 'Income',
    'Other Income': 'Income',
    'Expenses': 'Expense',
    'Other Expenses': 'Expense',
    'Depreciation': 'Expense',
    'Cost of Revenue': 'Expense',
    'Off-Balance Sheet': 'Asset',
};

function syncAccountCategoryFromType() {
    const typeEl = document.getElementById('account_type_input');
    const categoryEl = document.getElementById('account_category_input');
    if (!typeEl || !categoryEl) return;

    const selectedType = typeEl.value || '';
    const mappedCategory = accountTypeToCategoryMap[selectedType] || '';
    categoryEl.value = mappedCategory;
}

function openCreateAccountModal(itemId) {
    currentAccountInputId = itemId;
    document.getElementById('createAccountModal').classList.remove('hidden');
    document.getElementById('createAccountForm').reset();
    document.getElementById('currency_input').value = 'USD';
    document.getElementById('opening_balance_input').value = '0';
    document.getElementById('account_form_errors').classList.add('hidden');
}
function closeCreateAccountModal() {
    document.getElementById('createAccountModal').classList.add('hidden');
    currentAccountInputId = null;
}
function saveAccount(event) {
    event.preventDefault();
    const btn = document.getElementById('submitAccountBtn');
    btn.disabled = true;
    fetch('{{ route("financial-accounts.store") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: new FormData(document.getElementById('createAccountForm'))
    })
    .then(r => r.json())
    .then(data => {
        const acc = data.account || data;
        if (acc && acc.id) {
            const entry = {
                id: acc.id,
                account_name: acc.account_name,
                account_code: acc.account_code || '',
                label: (acc.account_code ? acc.account_code + ' — ' : '') + acc.account_name,
            };
            accounts.push(entry);
            window.journalAccounts.push(entry);
            if (currentAccountInputId) {
                selectAccountForItem(currentAccountInputId, acc.id);
            }
            closeCreateAccountModal();
        } else {
            const err = document.getElementById('account_form_errors');
            err.classList.remove('hidden');
            err.textContent = data.message || 'Failed to create account.';
        }
    })
    .catch(() => alert('Error creating account.'))
    .finally(() => { btn.disabled = false; });
}

document.getElementById('accountingRuleSelect')?.addEventListener('change', updateRuleContextField);
document.getElementById('applyRuleBtn')?.addEventListener('click', applyAccountingRule);

document.addEventListener('DOMContentLoaded', function () {
    populatePartnerSelect();
    bindPartnerSelect();
    bindReceivableSelectExclusivity();
    updateRuleContextField();
    document.getElementById('account_type_input')?.addEventListener('change', syncAccountCategoryFromType);

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.je-account-picker')) {
            closeAllAccountPickers();
        }
    });

    const initial = window.journalInitialItems || [];
    if (initial.length) {
        initial.forEach(item => addItem(item));
    } else {
        addItem();
        addItem();
    }
});
</script>
