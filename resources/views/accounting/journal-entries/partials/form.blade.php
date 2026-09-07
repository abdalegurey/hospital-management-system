<form method="POST" action="{{ $formAction }}" id="journalEntryForm">
    @csrf
    @if(($formMethod ?? 'POST') !== 'POST')
        @method($formMethod)
    @endif
    <input type="hidden" name="journal_type" id="journalTypeInput" value="{{ old('journal_type', $journalEntry->journal_type ?? 'Miscellaneous Operations') }}">
    <input type="hidden" name="submit_action" id="submitActionInput" value="draft">

    {{-- Header row --}}
    <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Entry Date <span class="text-red-500">*</span></label>
                <input type="date" name="accounting_date" required
                       value="{{ old('accounting_date', optional($journalEntry?->accounting_date)->format('Y-m-d') ?? date('Y-m-d')) }}"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Reference</label>
                <input type="text" name="reference" placeholder="e.g. JE-2026-001"
                       value="{{ old('reference', $journalEntry->reference ?? '') }}"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <input type="text" name="notes" placeholder="Brief description of this entry"
                       value="{{ old('notes', $journalEntry->notes ?? '') }}"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
            </div>
        </div>
    </div>

    {{-- Partner & Accounting Rule --}}
    <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
        <h2 class="text-base font-semibold text-gray-900 mb-1">Partner &amp; Accounting Rule</h2>
        <p class="text-xs text-gray-500 mb-4">
            Payment and expense rules require a <strong>Cash/Bank account</strong>.
            <strong>Borrow from Company</strong> records cash received from the hospital with liability on <strong>Account Payable (400000)</strong> — debit Cash/Bank, credit Account Payable.
            <strong>Supplier Payment</strong> repays that liability — debit Account Payable, credit Cash/Bank.
            <strong>Bank Loan Repayment</strong> pays down the loan (debit Bank Loans, credit Cash/Bank).
            <strong>Cash Advance to Staff/Supplier</strong> records money lent out from the hospital (debit Account Receivable, credit Cash/Bank).
            <strong>Supplier Purchase (On Account)</strong> debits an optional expense account and credits <strong>Accounts Payable</strong> (no inventory accounts).
            <strong>Supplier Purchase (Cash/Bank)</strong> credits the selected cash account; expense is optional — add the debit line manually if needed.
            <strong>Allocate Earnings to Capital</strong> debits Retained Earnings and splits the amount exactly across all partner capital accounts (e.g. farax capital, Abdalle Capital) without rounding drift.
            <strong>Opening Fixed Asset</strong> records opening balances on fixed assets against Opening Equity (fixed asset).
            <strong>Opening Equity</strong> records initial equity funded from a cash/bank account.
            <strong>Partner Capital</strong> rules require selecting a partner and their capital account.
            Enter amount, click <strong>Apply rule to lines</strong>, then post.
        </p>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Accounting rule</label>
                <select id="accountingRuleSelect" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    @foreach($rules as $rule)
                        <option value="{{ $rule['id'] }}">{{ $rule['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div id="ruleContextField" class="hidden">
                <label id="ruleContextLabel" class="block text-sm font-medium text-gray-700 mb-1">Context</label>
                <select id="ruleContextSelect" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-indigo-500 focus:border-indigo-500">
                </select>
            </div>
            <div id="ruleReceivableField" class="hidden">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="rulePatientSelect" class="block text-sm font-medium text-gray-700 mb-1">Patient (receivable)</label>
                        <select id="rulePatientSelect" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">— Select patient —</option>
                        </select>
                    </div>
                    <div>
                        <label for="ruleCustomerSelect" class="block text-sm font-medium text-gray-700 mb-1">Customer (receivable)</label>
                        <select id="ruleCustomerSelect" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">— Select customer —</option>
                        </select>
                    </div>
                </div>
                <div id="ruleIncomeField" class="hidden mt-4">
                    <label for="ruleIncomeSelect" class="block text-sm font-medium text-gray-700 mb-1">Income account</label>
                    <select id="ruleIncomeSelect" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">— Select income account —</option>
                    </select>
                </div>
            </div>
            <div id="ruleInventoryExpenseField" class="hidden">
                <label for="ruleInventoryExpenseSelect" class="block text-sm font-medium text-gray-700 mb-1">Inventory / Expense account</label>
                <select id="ruleInventoryExpenseSelect" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">— Select inventory or expense account —</option>
                </select>
            </div>
            <div id="ruleExpenseField" class="hidden">
                <label for="ruleExpenseSelect" class="block text-sm font-medium text-gray-700 mb-1">Expense account</label>
                <select id="ruleExpenseSelect" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">— Select expense account —</option>
                </select>
            </div>
            <div id="ruleBankLoanField" class="hidden">
                <label for="ruleBankLoanSelect" class="block text-sm font-medium text-gray-700 mb-1">Bank loan account (liability)</label>
                <select id="ruleBankLoanSelect" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">— Select bank loan account —</option>
                </select>
            </div>
            <div id="ruleOpeningEquityField" class="hidden">
                <label for="ruleOpeningEquitySelect" class="block text-sm font-medium text-gray-700 mb-1">Opening equity account</label>
                <select id="ruleOpeningEquitySelect" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">— Select opening equity account —</option>
                </select>
            </div>
            <div id="rulePartnerCapitalField" class="hidden">
                <label for="rulePartnerCapitalSelect" class="block text-sm font-medium text-gray-700 mb-1">Partner capital account</label>
                <select id="rulePartnerCapitalSelect" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">— Select partner capital account —</option>
                </select>
            </div>
        </div>

        <p id="ruleSupplierHint" class="hidden mb-4 text-xs text-gray-600 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2"></p>
        <p id="ruleBankLoanHint" class="hidden mb-4 text-xs text-blue-800 bg-blue-50 border border-blue-200 rounded-lg px-3 py-2"></p>
        <p id="ruleAllocationHint" class="hidden mb-4 text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2"></p>

        <div id="ruleCashBankField" class="hidden mb-4">
            <label for="ruleCashBankSelect" class="block text-sm font-medium text-gray-700 mb-1">
                Cash / Bank account
                <span id="ruleCashBankRequired" class="text-red-500">*</span>
            </label>
            <select id="ruleCashBankSelect" class="w-full max-w-xl px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                <option value="">— Select cash or bank account —</option>
            </select>
            <p id="ruleCashBankHint" class="mt-1 text-xs text-gray-500">
                Required for supplier payments, customer receipts, owner drawings, capital contributions, fixed asset purchases, and operating expenses paid from cash/bank.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div id="rulePartnerField">
                <label for="rulePartnerSelect" class="block text-sm font-medium text-gray-700 mb-1">Partner</label>
                <select id="rulePartnerSelect" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">— Select partner (optional) —</option>
                </select>
                <input type="text" id="rulePartnerName" placeholder="Or type partner name"
                       class="mt-2 w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Amount</label>
                <input type="number" id="ruleAmount" step="0.001" min="0" value="0"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md text-right focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div>
                <button type="button" id="applyRuleBtn"
                        class="w-full px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 text-sm font-medium">
                    <i class="fas fa-magic mr-2"></i>Apply rule to lines
                </button>
            </div>
        </div>
    </div>

    {{-- Entry Lines --}}
    <style>
        .je-account-picker { position: relative; }
        .je-account-picker-input {
            padding-right: 2.25rem;
        }
        .je-account-picker-toggle {
            position: absolute;
            right: 0.5rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            padding: 0.25rem;
            line-height: 1;
        }
        .je-account-picker-toggle:hover { color: #4b5563; }
        .je-account-picker-list {
            position: absolute;
            left: 0;
            right: 0;
            top: calc(100% + 0.25rem);
            z-index: 50;
            max-height: 16rem;
            overflow-y: auto;
            background: #fff;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }
        .je-account-picker-option {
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
        .je-account-picker-option:hover,
        .je-account-picker-option.is-active {
            background: #eef2ff;
        }
        .je-account-picker-option-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.75rem;
            color: #4f46e5;
            font-weight: 600;
        }
        .je-account-picker-option-name {
            color: #111827;
            line-height: 1.25;
        }
        .je-account-picker-option-meta {
            font-size: 0.6875rem;
            color: #6b7280;
        }
        .je-account-picker-empty {
            padding: 0.75rem;
            font-size: 0.875rem;
            color: #6b7280;
            text-align: center;
        }
        .je-account-picker mark {
            background: #fef08a;
            border-radius: 0.125rem;
            padding: 0 0.125rem;
        }
    </style>
    <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-semibold text-gray-900">Entry Lines</h2>
            <button type="button" onclick="openCreateAccountModal(null)"
                    class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">
                <i class="fas fa-plus mr-1"></i>Create account
            </button>
        </div>

        <div class="overflow-visible">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide w-2/5">Account</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">Debit</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">Credit</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">Memo</th>
                        <th class="px-4 py-3 w-10"></th>
                    </tr>
                </thead>
                <tbody id="itemsContainer" class="divide-y divide-gray-100"></tbody>
                <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                    <tr>
                        <td class="px-4 py-3 text-right font-semibold text-gray-700">Total:</td>
                        <td class="px-4 py-3 text-right font-bold font-mono text-gray-900" id="totalDebit">$0.000</td>
                        <td class="px-4 py-3 text-right font-bold font-mono text-gray-900" id="totalCredit">$0.000</td>
                        <td colspan="2"></td>
                    </tr>
                    <tr>
                        <td colspan="5" class="px-4 py-2 text-center">
                            <span id="balanceStatus" class="text-sm text-amber-700">Debits and credits must match (and be greater than zero)</span>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <button type="button" onclick="addItem()" class="mt-3 text-sm text-indigo-600 hover:text-indigo-800 font-medium">
            <i class="fas fa-plus mr-1"></i>Add line
        </button>
    </div>

    {{-- Footer actions --}}
    <div class="flex flex-wrap gap-3 items-center">
        @if(empty($journalEntry))
            <button type="submit" onclick="document.getElementById('submitActionInput').value='draft'"
                    class="px-5 py-2.5 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 font-medium text-sm">
                <i class="fas fa-save mr-2"></i>Save Draft
            </button>
            <span class="text-sm text-gray-500">Save as draft first, then you can post the entry.</span>
        @elseif($journalEntry->status === 'draft')
            <button type="submit" onclick="document.getElementById('submitActionInput').value='draft'"
                    class="px-5 py-2.5 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 font-medium text-sm">
                <i class="fas fa-save mr-2"></i>Update Draft
            </button>
            <button type="submit" onclick="document.getElementById('submitActionInput').value='post'"
                    class="px-5 py-2.5 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 font-medium text-sm">
                <i class="fas fa-check mr-2"></i>Post Journal Entry
            </button>
        @else
            <button type="submit" onclick="document.getElementById('submitActionInput').value='draft'"
                    class="px-5 py-2.5 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 font-medium text-sm">
                <i class="fas fa-save mr-2"></i>Save Changes
            </button>
        @endif
        <a href="{{ route('accounting.journal-entries.index') }}"
           class="px-5 py-2.5 text-gray-600 hover:text-gray-900 text-sm font-medium">Cancel</a>
    </div>
</form>
