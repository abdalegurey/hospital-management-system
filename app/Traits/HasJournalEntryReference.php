<?php

namespace App\Traits;

use App\Models\AccountingTransaction;
use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

trait HasJournalEntryReference
{
    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function journalEntryDisplay(): ?string
    {
        $journalEntry = $this->resolveJournalEntryModel();

        return $journalEntry?->entry_number;
    }

    public function journalEntryUrl(): ?string
    {
        $journalEntry = $this->resolveJournalEntryModel();

        return $journalEntry
            ? route('accounting.journal-entries.show', $journalEntry->id)
            : null;
    }

    public function resolveJournalEntryModel(): ?JournalEntry
    {
        if ($this->relationLoaded('journalEntry') && $this->journalEntry) {
            return $this->journalEntry;
        }

        if (! empty($this->journal_entry_id)) {
            return JournalEntry::find($this->journal_entry_id);
        }

        $transaction = AccountingTransaction::query()
            ->where('source_type', static::class)
            ->where('source_id', $this->getKey())
            ->where('status', 'posted')
            ->orderByDesc('id')
            ->first();

        if (! $transaction) {
            return null;
        }

        if ($transaction->journal_entry_id) {
            return JournalEntry::find($transaction->journal_entry_id);
        }

        if ($transaction->source_type === JournalEntry::class && $transaction->source_id) {
            return JournalEntry::find($transaction->source_id);
        }

        return null;
    }

    public function attachJournalEntryId(?int $journalEntryId, bool $force = false): void
    {
        if (! $journalEntryId) {
            return;
        }

        if (! Schema::hasColumn($this->getTable(), 'journal_entry_id')) {
            return;
        }

        if (empty($this->journal_entry_id) || $force) {
            $this->forceFill(['journal_entry_id' => $journalEntryId])->save();
        }
    }
}
