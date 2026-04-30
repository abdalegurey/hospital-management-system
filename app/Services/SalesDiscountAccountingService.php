<?php

namespace App\Services;

use App\Models\AccountingTransaction;
use App\Models\FinancialAccount;
use Illuminate\Database\QueryException;

class SalesDiscountAccountingService
{
    public function recordRevenueRecognitionIfMissing(
        string $sourceType,
        int|string $sourceId,
        float $grossAmount,
        float $discountAmount,
        $transactionDate = null,
        ?string $description = null,
        ?string $reference = null
    ): ?AccountingTransaction {
        $grossAmount = max(0, (float) $grossAmount);
        $discountAmount = max(0, (float) $discountAmount);

        if ($grossAmount <= 0.0001) {
            return null;
        }

        $existing = $this->findRevenueRecognitionEntry($sourceType, $sourceId);
        if ($existing) {
            return $existing;
        }

        $netAmount = max(0, $grossAmount - $discountAmount);
        $revenueAccount = $this->getRevenueAccountForSource($sourceType);
        $salesDiscountAccount = $this->getOrCreateSalesDiscountAccount($revenueAccount);
        $accountsReceivable = $this->getOrCreateAccountsReceivableAccount($revenueAccount);

        $entries = [];

        if ($netAmount > 0.0001) {
            $entries[] = [
                'account_id' => $accountsReceivable->id,
                'debit' => $netAmount,
                'credit' => 0,
                'description' => $description ?? 'Accounts Receivable',
            ];
        }

        if ($discountAmount > 0.0001) {
            $entries[] = [
                'account_id' => $salesDiscountAccount->id,
                'debit' => $discountAmount,
                'credit' => 0,
                'description' => $description ?? 'Sales Discount',
            ];
        }

        $entries[] = [
            'account_id' => $revenueAccount->id,
            'debit' => 0,
            'credit' => $grossAmount,
            'description' => $description ?? 'Revenue',
        ];

        $accountingService = app(DoubleEntryAccountingService::class);

        return $accountingService->createJournalEntry(
            $entries,
            $description ?? 'Revenue Recognition',
            $reference ?? $this->makeReference('REV', $sourceType, $sourceId),
            $sourceType,
            $sourceId,
            $transactionDate
        );
    }

    public function recordPaymentReceipt(
        FinancialAccount $cashAccount,
        string $sourceType,
        int|string $sourceId,
        float $amount,
        $transactionDate = null,
        ?string $description = null,
        ?string $reference = null
    ): ?AccountingTransaction {
        $amount = max(0, (float) $amount);
        if ($amount <= 0.0001) {
            return null;
        }

        $accountsReceivable = $this->getOrCreateAccountsReceivableAccount($cashAccount);

        $entries = [
            [
                'account_id' => $cashAccount->id,
                'debit' => $amount,
                'credit' => 0,
                'description' => $description ?? 'Cash Receipt',
            ],
            [
                'account_id' => $accountsReceivable->id,
                'debit' => 0,
                'credit' => $amount,
                'description' => $description ?? 'Accounts Receivable',
            ],
        ];

        $accountingService = app(DoubleEntryAccountingService::class);

        return $accountingService->createJournalEntry(
            $entries,
            $description ?? 'Payment Receipt',
            $reference ?? $this->makeReference('RCPT', $sourceType, $sourceId),
            $sourceType,
            $sourceId,
            $transactionDate
        );
    }

    public function recordPaymentRefundAdjustment(
        FinancialAccount $cashAccount,
        string $sourceType,
        int|string $sourceId,
        float $amount,
        $transactionDate = null,
        ?string $description = null,
        ?string $reference = null
    ): ?AccountingTransaction {
        $amount = max(0, (float) $amount);
        if ($amount <= 0.0001) {
            return null;
        }

        $accountsReceivable = $this->getOrCreateAccountsReceivableAccount($cashAccount);

        // Reverse part of previously recognized receipt:
        // Dr Accounts Receivable, Cr Cash/Bank
        $entries = [
            [
                'account_id' => $accountsReceivable->id,
                'debit' => $amount,
                'credit' => 0,
                'description' => $description ?? 'Accounts Receivable Refund Adjustment',
            ],
            [
                'account_id' => $cashAccount->id,
                'debit' => 0,
                'credit' => $amount,
                'description' => $description ?? 'Cash Refund Adjustment',
            ],
        ];

        $accountingService = app(DoubleEntryAccountingService::class);

        return $accountingService->createJournalEntry(
            $entries,
            $description ?? 'Payment Refund Adjustment',
            $reference ?? $this->makeReference('RFND', $sourceType, $sourceId),
            $sourceType,
            $sourceId,
            $transactionDate
        );
    }

    public function applyDiscountAdjustmentIfNeeded(
        string $sourceType,
        int|string $sourceId,
        float $discountAmount,
        $transactionDate = null,
        ?string $description = null
    ): ?AccountingTransaction {
        $discountAmount = max(0, (float) $discountAmount);
        if ($discountAmount <= 0.0001) {
            return null;
        }

        $existingAdjustment = AccountingTransaction::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('reference', $this->makeReference('DISC', $sourceType, $sourceId))
            ->orderBy('id', 'desc')
            ->first();

        if ($existingAdjustment) {
            return $existingAdjustment;
        }

        $salesDiscountAccount = $this->getOrCreateSalesDiscountAccount(
            $this->getRevenueAccountForSource($sourceType)
        );
        $accountsReceivable = $this->getOrCreateAccountsReceivableAccount($salesDiscountAccount);

        $existingDiscount = \App\Models\AccountingTransactionLine::whereHas('transaction', function($query) use ($sourceType, $sourceId) {
                $query->where('source_type', $sourceType)
                    ->where('source_id', $sourceId)
                    ->where('reference', 'like', 'REV-%')
                    ->where('status', 'posted');
            })
            ->where('account_id', $salesDiscountAccount->id)
            ->sum('debit');

        $difference = $discountAmount - (float) $existingDiscount;
        if ($difference <= 0.0001) {
            return null;
        }

        $entries = [
            [
                'account_id' => $salesDiscountAccount->id,
                'debit' => $difference,
                'credit' => 0,
                'description' => $description ?? 'Sales Discount Adjustment',
            ],
            [
                'account_id' => $accountsReceivable->id,
                'debit' => 0,
                'credit' => $difference,
                'description' => $description ?? 'Accounts Receivable Adjustment',
            ],
        ];

        $accountingService = app(DoubleEntryAccountingService::class);

        return $accountingService->createJournalEntry(
            $entries,
            $description ?? 'Sales Discount Adjustment',
            $this->makeReference('DISC', $sourceType, $sourceId),
            $sourceType,
            $sourceId,
            $transactionDate
        );
    }

    public function syncRevenueRecognitionToCurrentDiscount(
        string $sourceType,
        int|string $sourceId,
        float $grossAmount,
        float $discountAmount
    ): void {
        $grossAmount = max(0, (float) $grossAmount);
        $discountAmount = max(0, min((float) $discountAmount, $grossAmount));
        $netAmount = max(0, $grossAmount - $discountAmount);

        $revenueTransaction = AccountingTransaction::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('reference', 'like', 'REV-%')
            ->where('status', 'posted')
            ->orderBy('id', 'desc')
            ->first();

        if (!$revenueTransaction) {
            return;
        }

        $lines = $revenueTransaction->lines()->with('account')->get();
        $revenueLine = $lines->where('credit', '>', 0)->sortByDesc('credit')->first();
        $receivableLine = $lines->first(function ($line) {
            $name = strtolower((string) ($line->account->account_name ?? ''));
            $type = strtolower((string) ($line->account->account_type ?? ''));
            return str_contains($name, 'receivable') || str_contains($type, 'receivable');
        });

        if (!$revenueLine || !$receivableLine) {
            return;
        }

        $salesDiscountAccount = FinancialAccount::whereIn('account_name', ['Sales Discount', 'Sales Discounts'])
            ->where('status', 'active')
            ->first();

        $discountLine = $lines->first(function ($line) use ($salesDiscountAccount) {
            if ($salesDiscountAccount && (int) $line->account_id === (int) $salesDiscountAccount->id) {
                return true;
            }
            $name = strtolower((string) ($line->account->account_name ?? ''));
            return str_contains($name, 'sales discount');
        });

        $revenueLine->update(['credit' => $grossAmount, 'debit' => 0]);
        $receivableLine->update(['debit' => $netAmount, 'credit' => 0]);

        if ($discountAmount > 0.0001) {
            if ($discountLine) {
                $discountLine->update(['debit' => $discountAmount, 'credit' => 0]);
            } elseif ($salesDiscountAccount) {
                $revenueTransaction->lines()->create([
                    'account_id' => $salesDiscountAccount->id,
                    'debit' => $discountAmount,
                    'credit' => 0,
                    'description' => "Discount adjustment for source #{$sourceId}",
                ]);
            }
        } elseif ($discountLine) {
            $discountLine->delete();
        }

        $discountAdjustments = AccountingTransaction::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('reference', 'like', 'DISC-%')
            ->get();

        foreach ($discountAdjustments as $adjustment) {
            $adjustment->lines()->delete();
            $adjustment->delete();
        }

        $revenueTransaction->update(['total_amount' => $grossAmount]);

        $accountIds = $revenueTransaction->lines()->pluck('account_id')->filter()->unique();
        foreach ($accountIds as $accountId) {
            $account = FinancialAccount::find($accountId);
            if ($account) {
                $account->recalculateBalance();
            }
        }
    }

    private function findRevenueRecognitionEntry(string $sourceType, int|string $sourceId): ?AccountingTransaction
    {
        return AccountingTransaction::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('reference', 'like', 'REV-%')
            ->orderBy('id', 'desc')
            ->first();
    }

    private function getRevenueAccountForSource(string $sourceType): FinancialAccount
    {
        $mapping = [
            'App\\Models\\PharmacySale' => 'Pharmacy Sales Income',
            'App\\Models\\PharmacyInvoice' => 'Pharmacy Sales Income',
            'App\\Models\\Prescription' => 'Pharmacy Sales Income',
            'App\\Models\\LabRequest' => 'Laboratory Income',
            'App\\Models\\RadiologyRequest' => 'Radiology Income',
            'App\\Models\\Appointment' => 'Appointment Income',
            'App\\Models\\Admission' => 'Admission Income',
            'App\\Models\\EmergencyBilling' => 'Emergency Income',
            'App\\Models\\Surgery' => 'Other Service Income',
            'App\\Models\\TransplantServiceRecord' => 'Services Transplant Hair Income',
            'App\\Models\\Invoice' => 'Other Service Income',
        ];

        $accountName = $mapping[$sourceType] ?? 'Other Service Income';

        $account = FinancialAccount::where('account_name', $accountName)->first();

        if (!$account) {
            $account = $this->firstOrCreateAccountByName($accountName, [
                'account_type' => 'Revenue',
                'account_category' => 'Income',
                'current_balance' => 0,
                'opening_balance' => 0,
                'currency' => 'USD',
                'status' => 'active',
                'description' => 'Auto-created revenue account',
                'created_by' => auth()->id(),
            ]);
        }

        if ($account->status !== 'active' || $account->account_category !== 'Income') {
            $account->update([
                'account_type' => 'Revenue',
                'account_category' => 'Income',
                'status' => 'active',
            ]);
        }

        return $account;
    }

    private function getOrCreateSalesDiscountAccount(FinancialAccount $referenceAccount): FinancialAccount
    {
        $account = FinancialAccount::whereIn('account_name', ['Sales Discount', 'Sales Discounts'])
            ->first();

        if (!$account) {
            $account = $this->firstOrCreateAccountByName('Sales Discount', [
                'account_type' => 'Contra Revenue',
                'account_category' => 'Income',
                'current_balance' => 0,
                'opening_balance' => 0,
                'currency' => $referenceAccount->currency ?? 'USD',
                'status' => 'active',
                'description' => 'Contra-revenue account for sales discounts',
                'created_by' => auth()->id(),
            ]);
        }

        if ($account->status !== 'active' || $account->account_category !== 'Income') {
            $account->update([
                'account_type' => 'Contra Revenue',
                'account_category' => 'Income',
                'status' => 'active',
            ]);
        }

        return $account;
    }

    private function getOrCreateAccountsReceivableAccount(FinancialAccount $referenceAccount): FinancialAccount
    {
        $account = FinancialAccount::whereIn('account_name', ['Account Receivable', 'Accounts Receivable', 'Accounts Receivables'])
            ->first();

        if (!$account) {
            $account = $this->firstOrCreateAccountByName('Account Receivable', [
                'account_type' => 'Accounts Receivable',
                'account_category' => 'Asset',
                'current_balance' => 0,
                'opening_balance' => 0,
                'currency' => $referenceAccount->currency ?? 'USD',
                'status' => 'active',
                'description' => 'Auto-created Accounts Receivable account',
                'created_by' => auth()->id(),
            ]);
        }

        if ($account->status !== 'active' || $account->account_category !== 'Asset') {
            $account->update([
                'account_type' => 'Accounts Receivable',
                'account_category' => 'Asset',
                'status' => 'active',
            ]);
        }

        return $account;
    }

    private function makeReference(string $prefix, string $sourceType, int|string $sourceId): string
    {
        $short = strtoupper(preg_replace('/[^A-Za-z]/', '', class_basename($sourceType)));
        $short = $short !== '' ? $short : 'SRC';

        return "{$prefix}-{$short}-{$sourceId}";
    }

    private function firstOrCreateAccountByName(string $accountName, array $defaults): FinancialAccount
    {
        try {
            return FinancialAccount::firstOrCreate(['account_name' => $accountName], $defaults);
        } catch (QueryException $exception) {
            $errorCode = (int) ($exception->errorInfo[1] ?? 0);
            if ($errorCode === 1062) {
                $existing = FinancialAccount::where('account_name', $accountName)->first();
                if ($existing) {
                    return $existing;
                }
            }

            throw $exception;
        }
    }
}

