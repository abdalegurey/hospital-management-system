<?php

namespace App\Services;

use App\Models\AccountingTransaction;
use App\Models\Appointment;
use App\Models\FinancialAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;

/**
 * Mirror automated double-entry (accounting_transactions) into journal_entries
 * so the Journal Entries UI shows service billing per accounting rules.
 */
class ServiceJournalEntryService
{
    public function createFromDoubleEntry(
        array $entries,
        string $description,
        ?string $reference,
        $transactionDate,
        AccountingTransaction $accountingTransaction,
        ?string $linkType = null,
        ?int $replaceJournalEntryId = null
    ): JournalEntry {
        if ($replaceJournalEntryId) {
            $existing = JournalEntry::findOrFail($replaceJournalEntryId);

            return $this->replaceJournalEntry(
                $existing,
                $entries,
                $description,
                $reference,
                $transactionDate,
                $accountingTransaction,
                $linkType
            );
        }

        if ($accountingTransaction->journal_entry_id) {
            return JournalEntry::findOrFail($accountingTransaction->journal_entry_id);
        }

        if ($reference) {
            $existing = JournalEntry::query()
                ->where('reference', $reference)
                ->where('status', 'posted')
                ->first();
            if ($existing) {
                $this->linkJournalEntry($accountingTransaction, $existing);

                return $existing;
            }
        }

        $totalDebit = 0.0;
        $totalCredit = 0.0;
        foreach ($entries as $entry) {
            $totalDebit += (float) ($entry['debit'] ?? 0);
            $totalCredit += (float) ($entry['credit'] ?? 0);
        }

        $date = $transactionDate;
        if (is_string($date)) {
            $date = \Carbon\Carbon::parse($date);
        } elseif (! $date) {
            $date = now();
        }

        $userId = auth()->id()
            ?? $accountingTransaction->created_by
            ?? \App\Models\User::query()->orderBy('id')->value('id')
            ?? 1;

        $journalEntry = JournalEntry::create([
            'entry_number' => JournalEntry::generateEntryNumber(),
            'reference' => $reference,
            'accounting_date' => $date,
            'journal_type' => $this->inferJournalType($reference, $linkType),
            'status' => 'posted',
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'notes' => $description,
            'created_by' => $userId,
            'posted_by' => $userId,
            'posted_at' => now(),
        ]);

        $sequence = 0;
        foreach ($entries as $entry) {
            $debit = (float) ($entry['debit'] ?? 0);
            $credit = (float) ($entry['credit'] ?? 0);

            JournalEntryItem::create([
                'journal_entry_id' => $journalEntry->id,
                'financial_account_id' => $entry['account_id'],
                'partner' => $entry['partner'] ?? null,
                'label' => $entry['description'] ?? $description,
                'debit' => $debit,
                'credit' => $credit,
                'sequence' => $sequence++,
            ]);
        }

        $this->linkJournalEntry($accountingTransaction, $journalEntry);

        return $journalEntry;
    }

    public function mirrorExistingTransaction(AccountingTransaction $tx): ?JournalEntry
    {
        if ($tx->journal_entry_id) {
            return JournalEntry::find($tx->journal_entry_id);
        }

        $tx->loadMissing('lines');

        $entries = $tx->lines->count() >= 2
            ? $tx->lines->map(fn ($line) => [
                'account_id' => $line->account_id,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
                'description' => $line->description,
            ])->all()
            : $this->reconstructEntries($tx);

        if (! $entries || count($entries) < 2) {
            return null;
        }

        $linkType = app(ServiceAccountingLinkService::class)->inferLinkTypePublic($tx->reference ?? '');

        $journalEntry = $this->createFromDoubleEntry(
            $entries,
            $tx->description ?? 'Automated entry',
            $tx->reference,
            $tx->transaction_date,
            $tx,
            $linkType
        );

        if ($tx->source_type && $tx->source_id) {
            app(ServiceAccountingLinkService::class)->attachJournalEntryToSource(
                $tx->source_type,
                $tx->source_id,
                $journalEntry->id,
                $linkType
            );
        }

        return $journalEntry;
    }

    /**
     * Rebuild debit/credit lines when legacy accounting_transactions have no line rows.
     */
    private function reconstructEntries(AccountingTransaction $tx): ?array
    {
        $amount = (float) $tx->total_amount;
        if ($amount <= 0.0001 || ! $tx->source_type || ! $tx->source_id) {
            return null;
        }

        if (! class_exists($tx->source_type)) {
            return null;
        }

        $source = $tx->source_type::find($tx->source_id);

        $ref = strtoupper((string) $tx->reference);
        $linkType = app(ServiceAccountingLinkService::class)->inferLinkTypePublic($tx->reference ?? '');
        $ar = $this->findAccountsReceivableAccount();
        $revenue = $this->findRevenueAccountForSource($tx->source_type);
        $discountAccount = $this->findSalesDiscountAccount();

        if ($linkType === 'receipt' || str_starts_with($ref, 'RCPT')) {
            $cashId = $source
                ? $this->resolveCashAccountId($source, $tx)
                : $this->resolveCashAccountFromFinancialTx($tx);
            if (! $cashId || ! $ar) {
                return null;
            }

            return [
                ['account_id' => $cashId, 'debit' => $amount, 'credit' => 0, 'description' => 'Cash Receipt'],
                ['account_id' => $ar->id, 'debit' => 0, 'credit' => $amount, 'description' => 'Accounts Receivable'],
            ];
        }

        if ($linkType === 'revenue' || str_starts_with($ref, 'REV')) {
            if (! $ar || ! $revenue) {
                return null;
            }

            [$gross, $discount] = $source
                ? $this->resolveGrossAndDiscount($source, $tx->source_type, $amount)
                : [$amount, 0.0];
            $net = max(0, $gross - $discount);
            $entries = [];

            if ($net > 0.0001) {
                $entries[] = ['account_id' => $ar->id, 'debit' => $net, 'credit' => 0, 'description' => 'Accounts Receivable'];
            }
            if ($discount > 0.0001 && $discountAccount) {
                $entries[] = ['account_id' => $discountAccount->id, 'debit' => $discount, 'credit' => 0, 'description' => 'Sales Discount'];
            }
            $entries[] = ['account_id' => $revenue->id, 'debit' => 0, 'credit' => $gross, 'description' => 'Revenue'];

            return count($entries) >= 2 ? $entries : null;
        }

        if ($linkType === 'cogs' || str_contains($ref, 'COGS')) {
            $cos = FinancialAccount::where('account_name', 'Cost of Sales')->first()
                ?? FinancialAccount::where('account_type', 'Cost of Revenue')->first();
            $inventory = app(InventoryValuationService::class)->resolveInventoryValuationAccount();
            if (! $cos || ! $inventory) {
                return null;
            }

            return [
                ['account_id' => $cos->id, 'debit' => $amount, 'credit' => 0, 'description' => 'Cost of Sales'],
                ['account_id' => $inventory->id, 'debit' => 0, 'credit' => $amount, 'description' => 'Inventory'],
            ];
        }

        return null;
    }

    private function resolveCashAccountId(object $source, ?AccountingTransaction $tx = null): ?int
    {
        $id = $source->financial_account_id ?? null;
        if ($id) {
            return (int) $id;
        }

        return $tx ? $this->resolveCashAccountFromFinancialTx($tx) : null;
    }

    private function resolveCashAccountFromFinancialTx(AccountingTransaction $tx): ?int
    {
        $ft = \App\Models\FinancialTransaction::query()
            ->where('source_type', $tx->source_type)
            ->where('source_id', $tx->source_id)
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->where('status', 'completed')
            ->latest('id')
            ->value('financial_account_id');

        if ($ft) {
            return (int) $ft;
        }

        return FinancialAccount::query()
            ->where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('id')
            ->value('id');
    }

    private function resolveGrossAndDiscount(object $source, string $sourceType, float $fallbackAmount): array
    {
        return match ($sourceType) {
            Appointment::class => [
                (float) ($source->consultation_fee ?? $fallbackAmount),
                (float) ($source->discount ?? 0),
            ],
            default => [
                (float) ($source->total_amount ?? $source->grand_total ?? $source->surgery_cost ?? $fallbackAmount),
                (float) ($source->discount ?? 0),
            ],
        };
    }

    private function findAccountsReceivableAccount(): ?FinancialAccount
    {
        return FinancialAccount::query()
            ->where('account_name', 'like', '%Receivable%')
            ->where('status', 'active')
            ->first();
    }

    private function findSalesDiscountAccount(): ?FinancialAccount
    {
        return FinancialAccount::query()
            ->where('account_name', 'like', '%Sales Discount%')
            ->where('status', 'active')
            ->first();
    }

    private function findRevenueAccountForSource(string $sourceType): ?FinancialAccount
    {
        $map = [
            Appointment::class => ['Appointment Income', 'Consultation Income', 'Medical Income'],
            'App\\Models\\LabRequest' => ['Lab Income', 'Laboratory Income'],
            'App\\Models\\Surgery' => ['Surgery Income'],
            'App\\Models\\RadiologyRequest' => ['Radiology Income'],
            'App\\Models\\TransplantAppointment' => ['Transplant Income', 'Consultation Income'],
            'App\\Models\\Admission' => ['Admission Income', 'Ward Income'],
            'App\\Models\\PharmacyInvoice' => ['Pharmacy Income'],
            'App\\Models\\PharmacySale' => ['Pharmacy Income'],
        ];

        $names = $map[$sourceType] ?? ['Service Income'];

        foreach ($names as $name) {
            $account = FinancialAccount::where('account_name', $name)->where('status', 'active')->first();
            if ($account) {
                return $account;
            }
        }

        return FinancialAccount::where('account_category', 'Income')->where('status', 'active')->first();
    }

    private function linkJournalEntry(AccountingTransaction $accountingTransaction, JournalEntry $journalEntry, bool $force = false): void
    {
        if ($force || ! $accountingTransaction->journal_entry_id) {
            $accountingTransaction->update(['journal_entry_id' => $journalEntry->id]);
        }
    }

    private function inferJournalType(?string $reference, ?string $linkType): string
    {
        $ref = strtoupper((string) $reference);

        if ($linkType === 'cogs' || str_contains($ref, 'COGS')) {
            return 'Purchases';
        }

        if ($linkType === 'receipt' || str_starts_with($ref, 'RCPT')) {
            return 'Point of Sale';
        }

        if (str_contains($ref, 'PHARMACY') || str_contains($ref, 'PHARMACYSALE')) {
            return 'Point of Sale';
        }

        if (str_starts_with($ref, 'PAY-')) {
            return 'Miscellaneous Operations';
        }

        if (str_starts_with($ref, 'RCPT-SUPPLIER') || str_starts_with($ref, 'SUP-PAY')) {
            return 'Purchases';
        }

        if (str_starts_with($ref, 'OPEN-STOCK')) {
            return 'Purchases';
        }

        return 'Sales';
    }

    public function replaceJournalEntry(
        JournalEntry $journalEntry,
        array $entries,
        string $description,
        ?string $reference,
        $transactionDate,
        AccountingTransaction $accountingTransaction,
        ?string $linkType = null
    ): JournalEntry {
        $totalDebit = 0.0;
        $totalCredit = 0.0;
        foreach ($entries as $entry) {
            $totalDebit += (float) ($entry['debit'] ?? 0);
            $totalCredit += (float) ($entry['credit'] ?? 0);
        }

        $date = $transactionDate;
        if (is_string($date)) {
            $date = \Carbon\Carbon::parse($date);
        } elseif (! $date) {
            $date = now();
        }

        $journalEntry->update([
            'reference' => $reference,
            'accounting_date' => $date,
            'journal_type' => $this->inferJournalType($reference, $linkType),
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'notes' => $description,
        ]);

        $journalEntry->items()->delete();

        $sequence = 0;
        foreach ($entries as $entry) {
            JournalEntryItem::create([
                'journal_entry_id' => $journalEntry->id,
                'financial_account_id' => $entry['account_id'],
                'partner' => $entry['partner'] ?? null,
                'label' => $entry['description'] ?? $description,
                'debit' => (float) ($entry['debit'] ?? 0),
                'credit' => (float) ($entry['credit'] ?? 0),
                'sequence' => $sequence++,
            ]);
        }

        $this->linkJournalEntry($accountingTransaction, $journalEntry, true);

        return $journalEntry->fresh(['items']);
    }

    public function deleteJournalEntry(?int $journalEntryId): void
    {
        if (! $journalEntryId) {
            return;
        }

        $journalEntry = JournalEntry::find($journalEntryId);
        if (! $journalEntry) {
            return;
        }

        $journalEntry->items()->delete();
        $journalEntry->delete();
    }
}
