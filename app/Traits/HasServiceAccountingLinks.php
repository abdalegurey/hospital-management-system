<?php

namespace App\Traits;

use App\Models\AccountingTransaction;
use App\Models\JournalEntry;
use App\Models\ServiceAccountingLink;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasServiceAccountingLinks
{
    public function serviceAccountingLinks(): MorphMany
    {
        return $this->morphMany(ServiceAccountingLink::class, 'source');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function accountingTransactionsViaLinks()
    {
        return $this->hasManyThrough(
            AccountingTransaction::class,
            ServiceAccountingLink::class,
            'source_id',
            'id',
            'id',
            'accounting_transaction_id'
        )->where('service_accounting_links.source_type', static::class);
    }

    public function latestReceiptAccountingTransaction(): ?AccountingTransaction
    {
        return $this->serviceAccountingLinks()
            ->where('link_type', 'receipt')
            ->with('accountingTransaction')
            ->latest('id')
            ->first()
            ?->accountingTransaction;
    }

    public function revenueAccountingTransaction(): ?AccountingTransaction
    {
        return $this->serviceAccountingLinks()
            ->where('link_type', 'revenue')
            ->with('accountingTransaction')
            ->first()
            ?->accountingTransaction;
    }

    public function attachJournalEntryId(?int $journalEntryId, bool $force = false): void
    {
        if (! $journalEntryId) {
            return;
        }

        if (! \Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), 'journal_entry_id')) {
            return;
        }

        if (empty($this->journal_entry_id) || $force) {
            $this->forceFill(['journal_entry_id' => $journalEntryId])->save();
        }
    }

    /**
     * Display reference for transaction tables (journal entry # or accounting ref).
     */
    public function journalEntryDisplay(): ?string
    {
        if ($this->relationLoaded('journalEntry') && $this->journalEntry) {
            return $this->journalEntry->entry_number;
        }

        if ($this->journal_entry_id) {
            $je = JournalEntry::find($this->journal_entry_id);
            if ($je) {
                return $je->entry_number;
            }
        }

        if ($this->relationLoaded('serviceAccountingLinks')) {
            $link = $this->serviceAccountingLinks
                ->sortByDesc(fn ($l) => $l->link_type === 'receipt' ? 2 : ($l->link_type === 'revenue' ? 1 : 0))
                ->first();
            if ($link?->journalEntry) {
                return $link->journalEntry->entry_number;
            }
            if ($link?->accountingTransaction) {
                return $this->formatAccountingTransactionRef($link->accountingTransaction);
            }
        }

        $tx = $this->latestReceiptAccountingTransaction()
            ?? $this->revenueAccountingTransaction()
            ?? AccountingTransaction::query()
                ->where('source_type', static::class)
                ->where('source_id', $this->getKey())
                ->where('status', 'posted')
                ->orderByDesc('id')
                ->first();

        if (! $tx) {
            return null;
        }

        return $this->formatAccountingTransactionRef($tx);
    }

    protected function formatAccountingTransactionRef(AccountingTransaction $tx): string
    {
        if ($tx->journal_entry_id) {
            $je = JournalEntry::find($tx->journal_entry_id);

            return $je?->entry_number ?? ($tx->transaction_number ?: $tx->reference);
        }

        if ($tx->source_type === JournalEntry::class && $tx->source_id) {
            $je = JournalEntry::find($tx->source_id);

            return $je?->entry_number ?? ($tx->transaction_number ?: $tx->reference);
        }

        return $tx->transaction_number ?: ($tx->reference ?? ('AT-' . $tx->id));
    }

    public function journalEntryUrl(): ?string
    {
        if ($this->journal_entry_id) {
            return route('accounting.journal-entries.show', $this->journal_entry_id);
        }

        if ($this->relationLoaded('journalEntry') && $this->journalEntry) {
            return route('accounting.journal-entries.show', $this->journalEntry->id);
        }

        $tx = $this->latestReceiptAccountingTransaction()
            ?? $this->revenueAccountingTransaction()
            ?? AccountingTransaction::query()
                ->where('source_type', static::class)
                ->where('source_id', $this->getKey())
                ->where('status', 'posted')
                ->orderByDesc('id')
                ->first();

        if (! $tx) {
            return null;
        }

        if ($tx->journal_entry_id) {
            return route('accounting.journal-entries.show', $tx->journal_entry_id);
        }

        if ($tx->source_type === JournalEntry::class && $tx->source_id) {
            return route('accounting.journal-entries.show', $tx->source_id);
        }

        return null;
    }
}
