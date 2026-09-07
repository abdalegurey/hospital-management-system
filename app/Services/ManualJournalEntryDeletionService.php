<?php

namespace App\Services;

use App\Models\AccountingLedger;
use App\Models\AccountingTransaction;
use App\Models\Admission;
use App\Models\Appointment;
use App\Models\EmergencyBilling;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\JournalEntry;
use App\Models\LabRequest;
use App\Models\PayableInvoice;
use App\Models\PharmacyInvoice;
use App\Models\PharmacySale;
use App\Models\RadiologyRequest;
use App\Models\ServiceAccountingLink;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\Surgery;
use App\Models\TransplantAppointment;
use App\Models\TransplantServiceRecord;
use Illuminate\Support\Facades\DB;

class ManualJournalEntryDeletionService
{
  /** @var list<class-string<\Illuminate\Database\Eloquent\Model>> */
  protected array $serviceModelsWithJournalEntry = [
    Appointment::class,
    LabRequest::class,
    Surgery::class,
    RadiologyRequest::class,
    TransplantAppointment::class,
    TransplantServiceRecord::class,
    Admission::class,
    EmergencyBilling::class,
    PharmacyInvoice::class,
    PharmacySale::class,
    Expense::class,
  ];

  protected array $systemReferencePrefixes = [
    'OPEN-STOCK',
    'PHARMACY',
    'RCPT-',
    'PAY-PMT',
    'PAY-INV',
    'SUP-PAY',
    'RCPT-SUPPLIER',
    'COGS',
    'PAY-20',
  ];

  /**
   * @return array{0: bool, 1: string}
   */
  public function canDelete(JournalEntry $entry): array
  {
    if (! $this->isUserManualEntry($entry)) {
      return [false, 'This entry was created automatically by the system and cannot be deleted here.'];
    }

    if ($this->hasCollectedPayments($entry)) {
      return [false, 'Cannot delete: payment entries exist for this journal. Delete those payment entries first.'];
    }

    $payable = PayableInvoice::query()->where('journal_entry_id', $entry->id)->first();
    if ($payable && (float) $payable->amount_paid > 0.009) {
      return [false, 'Cannot delete: linked supplier payable invoice has payments recorded.'];
    }

    return [true, ''];
  }

  public function isUserManualEntry(JournalEntry $entry): bool
  {
    if (ServiceAccountingLink::query()->where('journal_entry_id', $entry->id)->exists()) {
      return false;
    }

    if (AccountingTransaction::query()
      ->where('journal_entry_id', $entry->id)
      ->where('source_type', '!=', JournalEntry::class)
      ->exists()) {
      return false;
    }

    foreach ($this->serviceModelsWithJournalEntry as $modelClass) {
      if ($modelClass::query()->where('journal_entry_id', $entry->id)->exists()) {
        return false;
      }
    }

    $reference = strtoupper((string) ($entry->reference ?? ''));
    foreach ($this->systemReferencePrefixes as $prefix) {
      if ($reference !== '' && str_starts_with($reference, $prefix)) {
        return false;
      }
    }

    $notes = strtolower((string) ($entry->notes ?? ''));
    if (str_contains($notes, 'mirrored from') || str_contains($notes, 'auto-generated')) {
      return false;
    }

    return true;
  }

  public function delete(JournalEntry $entry): void
  {
    [$allowed, $reason] = $this->canDelete($entry);
    if (! $allowed) {
      throw new \InvalidArgumentException($reason);
    }

    DB::transaction(function () use ($entry) {
      $entry->load('items.account');

      if ($entry->status === 'posted') {
        $this->reversePostedEffects($entry);
        $this->cleanupLinkedRecords($entry);
      }

      $entry->items()->delete();
      $entry->delete();
    });
  }

  public function reversePostedEffects(JournalEntry $entry): void
  {
    $entry->loadMissing('items.account');

    $accountIds = $entry->items
      ->pluck('financial_account_id')
      ->filter()
      ->unique()
      ->values()
      ->all();

    AccountingTransaction::query()
      ->where('source_type', JournalEntry::class)
      ->where('source_id', $entry->id)
      ->get()
      ->each(function (AccountingTransaction $transaction) {
        $transaction->lines()->delete();
        $transaction->delete();
      });

    AccountingLedger::query()
      ->where('reference_type', JournalEntry::class)
      ->where('reference_id', $entry->id)
      ->delete();

    FinancialTransaction::query()
      ->where('source_type', JournalEntry::class)
      ->where('source_id', $entry->id)
      ->where('status', 'completed')
      ->update(['status' => 'reversed']);

    foreach ($accountIds as $accountId) {
      $account = FinancialAccount::find($accountId);
      if ($account) {
        $account->recalculateBalance();
      }
    }
  }

  protected function cleanupLinkedRecords(JournalEntry $entry): void
  {
    $supplierIds = collect();

    PayableInvoice::query()
      ->where('journal_entry_id', $entry->id)
      ->get()
      ->each(function (PayableInvoice $invoice) use ($supplierIds) {
        $supplier = Supplier::query()
          ->where('name', $invoice->company_supplier_name)
          ->first();
        if ($supplier) {
          $supplierIds->push($supplier->id);
        }
        $invoice->delete();
      });

    SupplierPayment::query()
      ->where('journal_entry_id', $entry->id)
      ->get()
      ->each(function (SupplierPayment $payment) use ($supplierIds) {
        $supplierIds->push($payment->supplier_id);
        $payment->delete();
      });

    ServiceAccountingLink::query()
      ->where('journal_entry_id', $entry->id)
      ->delete();

    AccountingTransaction::query()
      ->where('journal_entry_id', $entry->id)
      ->update(['journal_entry_id' => null]);

    $supplierIds->unique()->filter()->each(function ($supplierId) {
      $supplier = Supplier::find($supplierId);
      $supplier?->updateBalance();
    });
  }

  protected function hasCollectedPayments(JournalEntry $entry): bool
  {
    return JournalEntry::query()
      ->posted()
      ->where('reference', 'Payment for ' . $entry->entry_number)
      ->exists();
  }
}
