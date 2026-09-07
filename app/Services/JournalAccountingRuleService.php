<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\FinancialAccount;
use App\Models\Partner;
use App\Models\Patient;
use App\Models\PharmacyCustomer;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Collection;

class JournalAccountingRuleService
{
    public function getRules(): array
    {
        return [
            [
                'id' => 'manual',
                'label' => '--- Manual entry (no rule) ---',
                'requires' => null,
                'journal_type' => 'Miscellaneous Operations',
                'lines' => [],
            ],
            [
                'id' => 'owner_drawing',
                'label' => 'Owner Drawing — Debit Owner Drawings - Credit Cash/Bank (e.g. Drawings $100 - Cash $100)',
                'requires' => 'amount_only',
                'requires_cash_bank' => true,
                'journal_type' => 'Miscellaneous Operations',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'owner_drawings', 'memo' => 'Owner drawing'],
                    ['side' => 'credit', 'resolve' => 'selected_cash_bank_account', 'memo' => 'Cash/Bank payment'],
                ],
            ],
            [
                'id' => 'capital_contribution',
                'label' => 'Capital Contribution — Debit Cash/Bank - Credit Owner Equity',
                'requires' => 'amount_only',
                'requires_cash_bank' => true,
                'journal_type' => 'Miscellaneous Operations',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'selected_cash_bank_account', 'memo' => 'Capital contribution received'],
                    ['side' => 'credit', 'resolve' => 'owner_equity', 'memo' => 'Owner equity'],
                ],
            ],
            [
                'id' => 'bank_loan_received',
                'label' => 'Bank Loan Received — Debit Cash/Bank - Credit Bank Loans',
                'requires' => 'amount_only',
                'requires_cash_bank' => true,
                'requires_bank_loan' => true,
                'journal_type' => 'Miscellaneous Operations',
                'description_template' => 'Bank loan received — {bank_loan}',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'selected_cash_bank_account', 'memo_template' => 'Loan proceeds received — {cash_bank}'],
                    ['side' => 'credit', 'resolve' => 'selected_bank_loan_account', 'memo_template' => 'Bank loan liability — {bank_loan}'],
                ],
            ],
            [
                'id' => 'bank_loan_repayment',
                'label' => 'Bank Loan Repayment — Debit Bank Loans - Credit Cash/Bank',
                'requires' => 'amount_only',
                'requires_cash_bank' => true,
                'requires_bank_loan' => true,
                'journal_type' => 'Miscellaneous Operations',
                'description_template' => 'Bank loan repayment — {bank_loan}',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'selected_bank_loan_account', 'memo_template' => 'Bank loan repayment — {bank_loan}'],
                    ['side' => 'credit', 'resolve' => 'selected_cash_bank_account', 'memo_template' => 'Cash/Bank payment — {cash_bank}'],
                ],
            ],
            [
                'id' => 'allocate_earnings',
                'label' => 'Allocate Earnings to Capital — Debit Current Year Earnings - Credit Owner/Partner Capital',
                'requires' => 'amount_only',
                'split_partner_capital' => true,
                'journal_type' => 'Miscellaneous Operations',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'current_year_earnings', 'memo' => 'Current year earnings allocation'],
                    ['side' => 'credit', 'resolve' => 'partner_capital_accounts', 'memo' => 'Capital allocation', 'split' => true],
                ],
            ],
            [
                'id' => 'opening_fixed_asset',
                'label' => 'Opening Fixed Asset — Debit Fixed Asset - Credit Opening Equity (fixed asset)',
                'requires' => 'asset',
                'journal_type' => 'Miscellaneous Operations',
                'description_template' => 'Opening fixed asset — {asset}',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'selected_asset_account', 'memo_template' => 'Opening fixed asset — {asset}'],
                    ['side' => 'credit', 'resolve' => 'opening_equity_fixed_asset', 'memo' => 'Opening equity (fixed asset)'],
                ],
            ],
            [
                'id' => 'opening_equity',
                'label' => 'Opening Equity — Debit Cash/Bank - Credit Opening Equity account',
                'requires' => 'amount_only',
                'requires_opening_equity' => true,
                'requires_cash_bank' => true,
                'journal_type' => 'Miscellaneous Operations',
                'description_template' => 'Opening equity — {opening_equity}',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'selected_cash_bank_account', 'memo' => 'Opening equity funding'],
                    ['side' => 'credit', 'resolve' => 'selected_opening_equity_account', 'memo_template' => 'Opening equity — {opening_equity}'],
                ],
            ],
            [
                'id' => 'partner_capital_contribution',
                'label' => 'Partner Capital Contribution — Debit Cash/Bank - Credit Partner Capital',
                'requires' => 'partner',
                'requires_partner_capital' => true,
                'requires_cash_bank' => true,
                'journal_type' => 'Miscellaneous Operations',
                'description_template' => 'Partner capital contribution — {partner}',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'selected_cash_bank_account', 'memo_template' => 'Capital contribution — {partner}'],
                    ['side' => 'credit', 'resolve' => 'selected_partner_capital_account', 'memo_template' => 'Partner capital — {partner}'],
                ],
            ],
            [
                'id' => 'partner_capital_withdrawal',
                'label' => 'Partner Capital Withdrawal — Debit Partner Capital - Credit Cash/Bank',
                'requires' => 'partner',
                'requires_partner_capital' => true,
                'requires_cash_bank' => true,
                'journal_type' => 'Miscellaneous Operations',
                'description_template' => 'Partner capital withdrawal — {partner}',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'selected_partner_capital_account', 'memo_template' => 'Partner capital withdrawal — {partner}'],
                    ['side' => 'credit', 'resolve' => 'selected_cash_bank_account', 'memo_template' => 'Cash/Bank payment — {partner}'],
                ],
            ],
            [
                'id' => 'fixed_asset_purchase',
                'label' => 'Fixed Asset Purchase (Cash/Bank) — Debit Fixed Asset - Credit Cash/Bank',
                'requires' => 'asset',
                'requires_cash_bank' => true,
                'journal_type' => 'Miscellaneous Operations',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'selected_asset_account', 'memo' => 'Fixed asset purchase'],
                    ['side' => 'credit', 'resolve' => 'selected_cash_bank_account', 'memo' => 'Cash/Bank payment'],
                ],
            ],
            [
                'id' => 'operating_expense',
                'label' => 'Operating Expense (Cash/Bank) — Debit Expense Account - Credit Cash/Bank',
                'requires' => 'amount_only',
                'requires_cash_bank' => true,
                'requires_expense' => true,
                'journal_type' => 'Miscellaneous Operations',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'selected_expense_account', 'memo' => 'Operating expense'],
                    ['side' => 'credit', 'resolve' => 'selected_cash_bank_account', 'memo' => 'Cash/Bank payment'],
                ],
            ],
            [
                'id' => 'depreciation',
                'label' => 'Depreciation Expense — Select fixed asset - Debit Depreciation Expense - Credit selected fixed asset',
                'requires' => 'asset',
                'journal_type' => 'Miscellaneous Operations',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'depreciation_expense', 'memo' => 'Depreciation expense'],
                    ['side' => 'credit', 'resolve' => 'selected_asset_account', 'memo' => 'Fixed asset depreciation'],
                ],
            ],
            [
                'id' => 'opening_stock',
                'label' => 'Opening Stock — Debit Inventory Valuation - Credit Opening Equity (inventory for sale)',
                'requires' => 'amount_only',
                'journal_type' => 'Purchases',
                'description_template' => 'Opening Stock Entry — {product}',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'inventory_valuation', 'memo_template' => 'Opening stock — {product}'],
                    ['side' => 'credit', 'resolve' => 'opening_equity_inventory', 'memo_template' => 'Opening equity — {product}'],
                ],
            ],
            [
                'id' => 'inventory_increase',
                'label' => 'Pharmacy Inventory Increase — Debit Inventory Valuation - Credit Inventory Adjustment Gain',
                'requires' => 'amount_only',
                'journal_type' => 'Purchases',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'inventory_valuation', 'memo' => 'Inventory increase'],
                    ['side' => 'credit', 'resolve' => 'inventory_gain', 'memo' => 'Inventory adjustment gain'],
                ],
            ],
            [
                'id' => 'inventory_decrease',
                'label' => 'Pharmacy Inventory Decrease — Debit Inventory Adjustment Loss - Credit Inventory Valuation',
                'requires' => 'amount_only',
                'journal_type' => 'Purchases',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'inventory_loss', 'memo' => 'Inventory adjustment loss'],
                    ['side' => 'credit', 'resolve' => 'inventory_valuation', 'memo' => 'Inventory decrease'],
                ],
            ],
            [
                'id' => 'customer_sale',
                'label' => 'Customer Sale (On Account) — Debit Accounts Receivable - Credit Income',
                'requires' => 'customer',
                'requires_income' => true,
                'journal_type' => 'Sales',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'accounts_receivable', 'memo' => 'Customer sale on account'],
                    ['side' => 'credit', 'resolve' => 'selected_income_account', 'memo' => 'Service revenue'],
                ],
            ],
            [
                'id' => 'customer_payment',
                'label' => 'Customer Payment (Receipt) — Debit Cash/Bank - Credit Accounts Receivable',
                'requires' => 'customer',
                'requires_cash_bank' => true,
                'journal_type' => 'Point of Sale',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'selected_cash_bank_account', 'memo' => 'Customer payment received'],
                    ['side' => 'credit', 'resolve' => 'accounts_receivable', 'memo' => 'Accounts receivable cleared'],
                ],
            ],
            [
                'id' => 'borrow_from_company',
                'label' => 'Borrow from Company — Debit Cash/Bank - Credit Account Payable',
                'requires' => 'supplier',
                'requires_cash_bank' => true,
                'journal_type' => 'Miscellaneous Operations',
                'description_template' => 'Borrow from company — {supplier}',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'selected_cash_bank_account', 'memo_template' => 'Cash received — {cash_bank}'],
                    ['side' => 'credit', 'resolve' => 'accounts_payable', 'memo_template' => 'Account payable — {supplier}'],
                ],
            ],
            [
                'id' => 'supplier_cash_advance',
                'label' => 'Cash Advance to Staff/Supplier — Debit Account Receivable - Credit Cash/Bank',
                'requires' => 'supplier',
                'requires_cash_bank' => true,
                'journal_type' => 'Miscellaneous Operations',
                'description_template' => 'Cash advance — {supplier}',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'accounts_receivable', 'memo_template' => 'Cash advance — {supplier}'],
                    ['side' => 'credit', 'resolve' => 'selected_cash_bank_account', 'memo_template' => '{cash_bank}'],
                ],
            ],
            [
                'id' => 'supplier_purchase_on_account',
                'label' => 'Supplier Purchase (On Account) — Debit Expense - Credit Accounts Payable',
                'requires' => 'supplier',
                'optional_expense' => true,
                'journal_type' => 'Purchases',
                'description_template' => 'Supplier Purchase (On Account) — {supplier}',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'selected_expense_account', 'memo_template' => 'Supplier Purchase (On Account) — {supplier}'],
                    ['side' => 'credit', 'resolve' => 'accounts_payable', 'memo_template' => 'Accounts payable — {supplier}'],
                ],
            ],
            [
                'id' => 'supplier_purchase_cash',
                'label' => 'Supplier Purchase (Cash/Bank) — Debit Expense - Credit Cash/Bank',
                'requires' => 'supplier',
                'optional_expense' => true,
                'requires_cash_bank' => true,
                'journal_type' => 'Purchases',
                'description_template' => 'Supplier Purchase (Cash/Bank) — {supplier}',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'selected_expense_account', 'memo_template' => 'Supplier Purchase (Cash/Bank) — {supplier}'],
                    ['side' => 'credit', 'resolve' => 'selected_cash_bank_account', 'memo_template' => '{cash_bank}'],
                ],
            ],
            [
                'id' => 'supplier_payment',
                'label' => 'Supplier Payment — Debit Accounts Payable - Credit Cash/Bank',
                'requires' => 'supplier',
                'requires_cash_bank' => true,
                'journal_type' => 'Purchases',
                'lines' => [
                    ['side' => 'debit', 'resolve' => 'accounts_payable', 'memo' => 'Supplier payment - AP reduction'],
                    ['side' => 'credit', 'resolve' => 'selected_cash_bank_account', 'memo' => 'Cash/Bank payment'],
                ],
            ],
        ];
    }

    public function getFormContext(): array
    {
        $this->ensureJournalRuleAccounts();

        $accounts = FinancialAccount::where('status', 'active')
            ->orderBy('account_number')
            ->orderBy('account_name')
            ->get(['id', 'account_name', 'account_number', 'account_type', 'account_category']);

        $assets = Asset::with('financialAccount:id,account_number,account_name')
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'financial_account_id', 'purchase_cost']);

        $allocationService = app(EarningsAllocationJournalService::class);

        return [
            'rules' => $this->getRules(),
            'accounts' => $accounts->map(fn ($a) => [
                'id' => $a->id,
                'account_name' => $a->account_name,
                'account_code' => $a->account_number,
                'account_type' => $a->account_type,
                'account_category' => $a->account_category,
                'label' => trim(($a->account_number ? $a->account_number . ' — ' : '') . $a->account_name),
            ])->values(),
            'patients' => Patient::query()
                ->orderBy('first_name')
                ->limit(500)
                ->get()
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'name' => trim($p->first_name . ' ' . $p->last_name),
                    'phone' => $p->phone,
                    'label' => trim($p->first_name . ' ' . $p->last_name) . ($p->phone ? ' · ' . $p->phone : ''),
                ])->values(),
            'customers' => PharmacyCustomer::query()
                ->orderBy('name')
                ->limit(500)
                ->get(['id', 'name', 'phone'])
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'phone' => $c->phone,
                    'label' => $c->name . ($c->phone ? ' · ' . $c->phone : ''),
                ])->values(),
            'suppliers' => Supplier::where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'company_name', 'total_balance'])
                ->map(function ($s) {
                    $s->updateBalance();
                    $balance = max(0, (float) $s->calculated_balance);
                    $displayName = $s->display_name;

                    return [
                        'id' => $s->id,
                        'name' => $s->name,
                        'display_name' => $displayName,
                        'balance' => round($balance, 2),
                        'label' => sprintf('%s — owes $%s', $displayName, number_format($balance, 2)),
                    ];
                })->values(),
            'assets' => $this->getFixedAssetOptions($accounts, $assets),
            'opening_equity_accounts' => $this->getOpeningEquityAccounts($accounts),
            'partners' => Partner::query()
                ->orderBy('name')
                ->get(['id', 'name', 'type'])
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'type' => $p->type,
                    'label' => $p->name . ($p->type ? ' (' . $p->type . ')' : ''),
                ])->values(),
            'partner_capital_accounts' => $allocationService->getPartnerCapitalAccounts($accounts)
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'account_name' => $a->account_name,
                    'account_code' => $a->account_number,
                    'label' => trim(($a->account_number ? $a->account_number . ' — ' : '') . $a->account_name),
                ])->values(),
            'remaining_unallocated_earnings' => round($allocationService->getCurrentYearUnallocatedEarnings(), 3),
            'income_accounts' => $this->getReceivableIncomeAccounts($accounts),
            'cash_bank_accounts' => $this->getCashBankAccounts($accounts),
            'expense_accounts' => $this->getJournalExpenseAccounts($accounts),
            'inventory_expense_accounts' => $this->getInventoryExpenseAccounts($accounts),
            'bank_loan_accounts' => $this->getBankLoanAccounts($accounts),
            'account_resolvers' => $this->buildAccountResolverMap($accounts),
        ];
    }

    /**
     * Fixed assets for journal rules — chart Fixed Assets accounts plus asset register rows.
     */
    protected function getFixedAssetOptions(Collection $accounts, Collection $registeredAssets): Collection
    {
        $options = $accounts
            ->filter(fn ($a) => $a->account_type === 'Fixed Assets')
            ->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->account_name,
                'financial_account_id' => $a->id,
                'label' => trim(($a->account_number ? $a->account_number . ' — ' : '') . $a->account_name),
            ]);

        $linkedAccountIds = $options->pluck('financial_account_id')->filter()->all();

        foreach ($registeredAssets as $asset) {
            if (! $asset->financial_account_id || in_array($asset->financial_account_id, $linkedAccountIds, true)) {
                continue;
            }

            $code = $asset->financialAccount?->account_number;
            $label = ($code ? "{$code} — " : '') . $asset->name . ' (register)';

            $options->push([
                'id' => 'reg-' . $asset->id,
                'name' => $asset->name,
                'financial_account_id' => $asset->financial_account_id,
                'label' => $label,
            ]);
        }

        return $options->sortBy('label')->values();
    }

    /**
     * Income accounts shown on receivable (customer sale) journal rules only.
     * Matches the hospital service revenue list — not every Income category account.
     */
    protected function getReceivableIncomeAccounts(Collection $accounts): Collection
    {
        $orderedNames = [
            'Services Transplant Hair Income',
            'Appointment Transplant Hair Income',
            'Pharmacy Sales Income',
            'Other Service Income',
            'Laboratory Income',
            'Radiology Income',
            'Admission Income',
            'Appointment Income',
            'Emergency Income',
            'Discount Received',
            'Foreign Exchange Gain',
            'Cash Difference Gain',
            'Other Income',
            'Surgery Income',
            'sales discount',
        ];

        $nameIndex = array_flip(array_map('strtolower', $orderedNames));

        return $accounts
            ->filter(function ($a) use ($nameIndex) {
                return isset($nameIndex[strtolower(trim($a->account_name))]);
            })
            ->sortBy(fn ($a) => $nameIndex[strtolower(trim($a->account_name))])
            ->values()
            ->map(fn ($a) => [
                'id' => $a->id,
                'account_name' => $a->account_name,
                'account_code' => $a->account_number,
                'label' => trim(($a->account_number ? $a->account_number . ' — ' : '') . $a->account_name),
            ]);
    }

    /**
     * Purchase-related asset accounts and operating expenses for supplier purchase journal rules.
     * Inventory Valuation is excluded — use Pharmacy Purchases or Opening Stock rules for stock.
     */
    protected function getInventoryExpenseAccounts(Collection $accounts): Collection
    {
        $expenseAccountIds = $this->getJournalExpenseAccounts($accounts)->pluck('id')->all();

        return $accounts
            ->filter(function ($a) use ($expenseAccountIds) {
                if ($this->isInventoryValuationAccount($a)) {
                    return false;
                }

                if (in_array($a->id, $expenseAccountIds, true)) {
                    return true;
                }

                if (! preg_match('/inventory|fuel|stock|merchandise|supplies|clearing/i', $a->account_name ?? '')) {
                    return false;
                }

                return in_array($a->account_category, ['Asset', 'Expense'], true)
                    || in_array($a->account_type, ['Current Assets', 'Inventory', 'Stock', 'Asset'], true);
            })
            ->sortBy(fn ($a) => $a->account_number ?: $a->account_name)
            ->values()
            ->map(fn ($a) => [
                'id' => $a->id,
                'account_name' => $a->account_name,
                'account_code' => $a->account_number,
                'label' => trim(($a->account_number ? $a->account_number . ' — ' : '') . $a->account_name),
            ]);
    }

    /**
     * Bank loan / borrowing liability accounts.
     */
    protected function getBankLoanAccounts(Collection $accounts): Collection
    {
        return $accounts
            ->filter(function ($a) {
                if ($a->account_category !== 'Liability') {
                    return false;
                }

                return (bool) preg_match('/loan|borrowing|note payable|term debt/i', $a->account_name ?? '');
            })
            ->sortBy(fn ($a) => $a->account_number ?: $a->account_name)
            ->values()
            ->map(fn ($a) => [
                'id' => $a->id,
                'account_name' => $a->account_name,
                'account_code' => $a->account_number,
                'label' => trim(($a->account_number ? $a->account_number . ' — ' : '') . $a->account_name),
            ]);
    }

    protected function isInventoryValuationAccount($account): bool
    {
        $name = strtolower(trim($account->account_name ?? ''));

        return $name === 'inventory valuation'
            || str_contains($name, 'inventory valuation');
    }

    /**
     * Operating expense accounts for journal rules (Transportation, Rent, Utilities, etc.).
     */
    protected function getJournalExpenseAccounts(Collection $accounts): Collection
    {
        return $accounts
            ->filter(function ($a) {
                if ($a->account_category !== 'Expense') {
                    return false;
                }
                if (in_array($a->account_type, ['Cost of Revenue', 'Depreciation'], true)) {
                    return false;
                }
                if (preg_match('/cogs|cost of goods|depreciation|inventory scrap|inventory adjustment loss/i', $a->account_name)) {
                    return false;
                }

                return true;
            })
            ->sortBy(fn ($a) => $a->account_number ?: $a->account_name)
            ->values()
            ->map(fn ($a) => [
                'id' => $a->id,
                'account_name' => $a->account_name,
                'account_code' => $a->account_number,
                'label' => trim(($a->account_number ? $a->account_number . ' — ' : '') . $a->account_name),
            ]);
    }

    /**
     * Cash and bank accounts for journal rules (USD Cash, Golis, banks, etc.).
     */
    protected function getCashBankAccounts(Collection $accounts): Collection
    {
        $liquidityTypes = FinancialAccount::liquidityAccountTypes();

        return $accounts
            ->filter(fn ($a) => in_array($a->account_type, $liquidityTypes, true))
            ->sortBy(fn ($a) => $a->account_number ?: $a->account_name)
            ->values()
            ->map(fn ($a) => [
                'id' => $a->id,
                'account_name' => $a->account_name,
                'account_code' => $a->account_number,
                'account_type' => $a->account_type,
                'label' => trim(($a->account_number ? $a->account_number . ' — ' : '') . $a->account_name),
            ]);
    }

    /**
     * Pre-resolve default account IDs for each resolver key (frontend fallback).
     */
    protected function buildAccountResolverMap(Collection $accounts): array
    {
        $find = fn (callable $pred) => $accounts->first($pred)?->id;

        return [
            'accounts_receivable' => $find(fn ($a) => stripos($a->account_name, 'receivable') !== false),
            'accounts_payable' => $find(fn ($a) => preg_match('/^accounts?\s+payable$/i', trim($a->account_name)) && $a->account_category === 'Liability')
                ?? $find(fn ($a) => stripos($a->account_name, 'payable') !== false
                    && $a->account_category === 'Liability'
                    && stripos($a->account_name, 'tax') === false),
            'cash_bank' => $find(fn ($a) => $a->account_type === 'Bank and Cash' && stripos($a->account_name, 'usd cash') !== false)
                ?? $find(fn ($a) => $a->account_type === 'Bank and Cash'),
            'owner_equity' => $find(fn ($a) => $a->account_category === 'Equity' && stripos($a->account_name, 'opening equity') !== false)
                ?? $find(fn ($a) => $a->account_category === 'Equity'),
            'owner_drawings' => $find(fn ($a) => preg_match('/drawing|withdraw/i', $a->account_name)),
            'current_year_earnings' => $find(fn ($a) => $a->account_type === 'Current Year Earnings' || stripos($a->account_name, 'retained') !== false),
            'operating_expense' => $find(fn ($a) => $a->account_category === 'Expense' && ! preg_match('/depreciation|cogs|cost of/i', $a->account_name)),
            'depreciation_expense' => $find(fn ($a) => stripos($a->account_name, 'depreciation') !== false && $a->account_category === 'Expense'),
            'accumulated_depreciation' => $find(fn ($a) => $a->account_type === 'Accumulated Depreciation')
                ?? $find(fn ($a) => preg_match('/accumulated.*depreciation|depreciation.*accumulated/i', $a->account_name)),
            'service_income' => $find(fn ($a) => stripos($a->account_name, 'appointment income') !== false)
                ?? $find(fn ($a) => $a->account_category === 'Income'),
            'inventory_valuation' => $find(fn ($a) => stripos($a->account_name, 'inventory valuation') !== false),
            'inventory_gain' => $find(fn ($a) => stripos($a->account_name, 'inventory adjustment gain') !== false || stripos($a->account_name, 'adjustment gain') !== false),
            'inventory_loss' => $find(fn ($a) => stripos($a->account_name, 'inventory scrap') !== false || stripos($a->account_name, 'adjustment loss') !== false),
            'fixed_asset' => $find(fn ($a) => $a->account_type === 'Fixed Assets'),
            'opening_equity_inventory' => $find(fn ($a) => $a->account_category === 'Equity'
                && stripos($a->account_name, 'opening equity') !== false
                && stripos($a->account_name, 'inventory') !== false)
                ?? $find(fn ($a) => $a->account_category === 'Equity'
                    && stripos($a->account_name, 'opening equity') !== false
                    && stripos($a->account_name, 'fixed') === false),
            'opening_equity_fixed_asset' => $find(fn ($a) => $a->account_category === 'Equity'
                && stripos($a->account_name, 'opening equity') !== false
                && stripos($a->account_name, 'fixed') !== false),
            'bank_loans' => $find(fn ($a) => strcasecmp(trim($a->account_name), 'Bank Loans') === 0)
                ?? $find(fn ($a) => $a->account_category === 'Liability' && preg_match('/bank\s+loan/i', $a->account_name)),
        ];
    }

    /**
     * Opening equity accounts (inventory, fixed asset, etc.).
     */
    protected function getOpeningEquityAccounts(Collection $accounts): Collection
    {
        return $accounts
            ->filter(fn ($a) => $a->account_category === 'Equity'
                && stripos($a->account_name, 'opening equity') !== false)
            ->sortBy(fn ($a) => $a->account_number ?: $a->account_name)
            ->values()
            ->map(fn ($a) => [
                'id' => $a->id,
                'account_name' => $a->account_name,
                'account_code' => $a->account_number,
                'label' => trim(($a->account_number ? $a->account_number . ' — ' : '') . $a->account_name),
            ]);
    }

    public function getRuleById(string $ruleId): ?array
    {
        return collect($this->getRules())->firstWhere('id', $ruleId);
    }

    /**
     * Build double-entry lines from a journal accounting rule (for automated posting).
     *
     * @param  array<string, mixed>  $context  Placeholders: product, supplier, invoice, qty, amount
     * @return array<int, array{account_id: int, debit: float, credit: float, description: string}>
     */
    public function buildEntriesFromRule(string $ruleId, float $amount, array $context = []): array
    {
        $rule = $this->getRuleById($ruleId);
        if (! $rule) {
            throw new \InvalidArgumentException("Unknown journal rule: {$ruleId}");
        }

        if ($amount <= 0) {
            return [];
        }

        $this->ensureJournalRuleAccounts();

        $accounts = FinancialAccount::where('status', 'active')->get();
        $resolverMap = $this->buildAccountResolverMap($accounts);
        $overrides = (array) ($context['account_overrides'] ?? []);

        $entries = [];
        foreach ($rule['lines'] as $line) {
            $resolveKey = (string) ($line['resolve'] ?? '');
            $accountId = $overrides[$resolveKey] ?? $resolverMap[$resolveKey] ?? null;

            if ($resolveKey === 'selected_opening_equity_account' && ! empty($context['opening_equity_account_id'])) {
                $accountId = (int) $context['opening_equity_account_id'];
            }
            if ($resolveKey === 'selected_partner_capital_account' && ! empty($context['partner_capital_account_id'])) {
                $accountId = (int) $context['partner_capital_account_id'];
            }
            if ($resolveKey === 'selected_asset_account' && ! empty($context['asset_account_id'])) {
                $accountId = (int) $context['asset_account_id'];
            }
            if ($resolveKey === 'selected_cash_bank_account' && ! empty($context['cash_bank_account_id'])) {
                $accountId = (int) $context['cash_bank_account_id'];
            }
            if ($resolveKey === 'selected_bank_loan_account' && ! empty($context['bank_loan_account_id'])) {
                $accountId = (int) $context['bank_loan_account_id'];
            }

            if (! $accountId) {
                throw new \Exception("Chart of accounts is missing an account for rule \"{$ruleId}\" ({$resolveKey}).");
            }

            $memo = $this->interpolateRuleText(
                (string) ($line['memo_template'] ?? $line['memo'] ?? $rule['label'] ?? 'Journal entry'),
                $context,
                $amount
            );

            $entries[] = [
                'account_id' => (int) $accountId,
                'debit' => ($line['side'] ?? '') === 'debit' ? $amount : 0.0,
                'credit' => ($line['side'] ?? '') === 'credit' ? $amount : 0.0,
                'description' => $memo,
            ];
        }

        return $entries;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function buildDescriptionFromRule(string $ruleId, array $context = [], float $amount = 0): string
    {
        $rule = $this->getRuleById($ruleId);
        if (! $rule) {
            return 'Journal entry';
        }

        $template = (string) ($rule['description_template'] ?? $rule['label'] ?? 'Journal entry');

        return $this->interpolateRuleText($template, $context, $amount);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function interpolateRuleText(string $template, array $context, float $amount = 0): string
    {
        $replacements = [
            '{product}' => (string) ($context['product'] ?? ''),
            '{supplier}' => (string) ($context['supplier'] ?? ''),
            '{invoice}' => (string) ($context['invoice'] ?? ''),
            '{qty}' => (string) ($context['qty'] ?? ''),
            '{amount}' => number_format($amount, 2, '.', ''),
            '{cash_bank}' => (string) ($context['cash_bank'] ?? ''),
            '{partner}' => (string) ($context['partner'] ?? ''),
            '{asset}' => (string) ($context['asset'] ?? ''),
            '{opening_equity}' => (string) ($context['opening_equity'] ?? ''),
            '{bank_loan}' => (string) ($context['bank_loan'] ?? ''),
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    /**
     * Ensure standard chart accounts exist for automated journal rules (depreciation, etc.).
     */
    protected function ensureJournalRuleAccounts(): void
    {
        $createdBy = User::whereIn('role', ['Admin', 'Accountant'])->value('id')
            ?? User::query()->value('id');

        if ($createdBy === null) {
            return;
        }

        $hasAccumulatedDepreciation = FinancialAccount::query()
            ->where('status', 'active')
            ->where(function ($query) {
                $query->where('account_name', 'Accumulated Depreciation')
                    ->orWhere('account_type', 'Accumulated Depreciation')
                    ->orWhere('account_name', 'like', '%accumulated%depreciation%')
                    ->orWhere('account_name', 'like', '%depreciation%accumulated%');
            })
            ->exists();

        if ($hasAccumulatedDepreciation) {
            return;
        }

        FinancialAccount::firstOrCreate(
            ['account_name' => 'Accumulated Depreciation'],
            [
                'account_number' => '251100',
                'account_type' => 'Accumulated Depreciation',
                'account_category' => 'Asset',
                'current_balance' => 0,
                'opening_balance' => 0,
                'currency' => 'USD',
                'status' => 'active',
                'description' => 'Contra-asset: accumulated depreciation on fixed assets',
                'created_by' => $createdBy,
            ]
        );
    }
}
