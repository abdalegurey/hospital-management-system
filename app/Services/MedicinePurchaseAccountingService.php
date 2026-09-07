<?php



namespace App\Services;



use App\Models\AccountingTransaction;

use App\Models\FinancialAccount;

use App\Models\JournalEntry;

use App\Models\Medicine;

use App\Models\MedicinePurchase;

use App\Models\PayableInvoice;

use App\Models\Supplier;

use Illuminate\Support\Facades\Log;



/**

 * Post pharmacy supplier purchases to the general ledger and link journal_entry_id.

 */

class MedicinePurchaseAccountingService

{

    public static function syncPurchaseJournal(MedicinePurchase $purchase, string $paymentType = 'on_account', ?int $cashBankAccountId = null): ?JournalEntry

    {

        $paymentType = $paymentType === 'cash' ? 'cash' : 'on_account';



        return $paymentType === 'cash'

            ? self::syncPurchaseJournalCash($purchase, $cashBankAccountId)

            : self::syncPurchaseJournalOnAccount($purchase);

    }



    public static function syncPurchaseJournalOnAccount(MedicinePurchase $purchase): ?JournalEntry

    {

        return self::postPurchaseJournal($purchase, 'supplier_purchase_on_account');

    }



    public static function syncPurchaseJournalCash(MedicinePurchase $purchase, ?int $cashBankAccountId = null): ?JournalEntry

    {

        return self::postPurchaseJournal($purchase, 'supplier_purchase_cash', $cashBankAccountId);

    }



    protected static function postPurchaseJournal(

        MedicinePurchase $purchase,

        string $ruleId,

        ?int $cashBankAccountId = null

    ): ?JournalEntry {

        $purchase->refresh();



        if ($purchase->stock_type !== 'purchased' || ! $purchase->supplier_id) {

            return null;

        }



        $amount = self::purchaseLineAmount($purchase);

        if ($amount <= 0) {

            return null;

        }



        $reference = 'PUR-' . $purchase->id;

        $payload = self::buildPurchaseJournalPayload($purchase, $ruleId, $amount, $cashBankAccountId);

        if (! $payload) {

            return null;

        }



        if ($purchase->journal_entry_id) {

            return self::replacePurchaseJournal(

                $purchase,

                $ruleId,

                $payload['entries'],

                $payload['description'],

                $reference,

                $payload['supplier'],

                $cashBankAccountId

            );

        }



        $existing = JournalEntry::query()

            ->where('reference', $reference)

            ->where('status', 'posted')

            ->first();



        if ($existing) {

            self::attachJournalLinks($purchase, $existing->id);

            self::syncLinkedPayableInvoice($existing->fresh(['items.account']), $ruleId);



            return $existing;

        }



        try {

            app(DoubleEntryAccountingService::class)->createJournalEntry(

                $payload['entries'],

                $payload['description'],

                $reference,

                MedicinePurchase::class,

                $purchase->id,

                $purchase->purchase_date ?? now()

            );



            $purchase->refresh();



            $journalEntry = $purchase->journal_entry_id

                ? JournalEntry::find($purchase->journal_entry_id)

                : null;



            if ($journalEntry) {

                self::syncLinkedPayableInvoice($journalEntry->fresh(['items.account']), $ruleId);

            }



            return $journalEntry;

        } catch (\Throwable $e) {

            Log::error('Failed to post medicine purchase journal', [

                'purchase_id' => $purchase->id,

                'error' => $e->getMessage(),

            ]);



            throw $e;

        }

    }



    /**

     * @return array{entries: array<int, array<string, mixed>>, description: string, supplier: Supplier}|null

     */

    protected static function buildPurchaseJournalPayload(

        MedicinePurchase $purchase,

        string $ruleId,

        float $amount,

        ?int $cashBankAccountId = null

    ): ?array {

        $purchase->loadMissing(['medicine', 'supplier']);

        $supplier = $purchase->supplier;

        if (! $supplier) {

            return null;

        }



        $inventoryAccount = app(InventoryValuationService::class)->resolveInventoryValuationAccount();

        if (! $inventoryAccount) {

            return null;

        }



        $context = [

            'supplier' => $supplier->name,

            'product' => $purchase->medicine?->name ?? 'Inventory item',

            'invoice' => $purchase->invoice_number ?? '',

            'qty' => (string) $purchase->quantity,

            'account_overrides' => [

                'selected_expense_account' => $inventoryAccount->id,

            ],

        ];



        if ($ruleId === 'supplier_purchase_cash') {

            if (! $cashBankAccountId) {

                $cashBankAccountId = (int) (FinancialAccount::query()

                    ->where('status', 'active')

                    ->where('account_category', 'Asset')

                    ->where(function ($query) {

                        $query->where('account_type', 'Bank and Cash')

                            ->orWhereIn('account_type', ['Cash', 'Bank Account', 'Mobile Money']);

                    })

                    ->orderBy('id')

                    ->value('id') ?? 0);

            }



            if ($cashBankAccountId <= 0) {

                throw new \RuntimeException('Select a cash/bank account for this purchase.');

            }



            $cashAccount = FinancialAccount::find($cashBankAccountId);

            $context['cash_bank_account_id'] = $cashBankAccountId;

            $context['cash_bank'] = $cashAccount?->account_name ?? 'Cash/Bank';

        }



        $ruleService = app(JournalAccountingRuleService::class);

        $entries = $ruleService->buildEntriesFromRule($ruleId, $amount, $context);

        $entries = self::applySupplierPartner($entries, $supplier);



        $description = $ruleService->buildDescriptionFromRule($ruleId, $context, $amount);

        if ($purchase->invoice_number) {

            $description .= ' — Invoice: ' . $purchase->invoice_number;

        }



        return [

            'entries' => $entries,

            'description' => $description,

            'supplier' => $supplier,

        ];

    }



    protected static function replacePurchaseJournal(

        MedicinePurchase $purchase,

        string $ruleId,

        array $entries,

        string $description,

        string $reference,

        Supplier $supplier,

        ?int $cashBankAccountId = null

    ): ?JournalEntry {

        $journalEntryId = (int) $purchase->journal_entry_id;

        $journalEntry = JournalEntry::with('items')->find($journalEntryId);

        if (! $journalEntry) {

            $purchase->update(['journal_entry_id' => null]);



            return self::postPurchaseJournal($purchase, $ruleId, $cashBankAccountId);

        }



        $oldPartner = $journalEntry->items

            ->first(fn ($item) => (float) ($item->credit ?? 0) > 0 && filled($item->partner))

            ?->partner;



        $transaction = AccountingTransaction::query()

            ->where('source_type', MedicinePurchase::class)

            ->where('source_id', $purchase->id)

            ->where('status', 'posted')

            ->latest('id')

            ->first();



        if (! $transaction) {

            $transaction = AccountingTransaction::query()

                ->where('journal_entry_id', $journalEntryId)

                ->where('status', 'posted')

                ->latest('id')

                ->first();

        }



        $accountingService = app(DoubleEntryAccountingService::class);

        $affectedAccountIds = [];



        if ($transaction) {

            foreach ($transaction->lines as $line) {

                if ($line->account_id) {

                    $affectedAccountIds[] = (int) $line->account_id;

                }

            }



            $accountingService->reverseTransactionBalances($transaction);

            $transaction->lines()->delete();

            $transaction->delete();

        }



        try {

            $newTransaction = $accountingService->createJournalEntry(

                $entries,

                $description,

                $reference,

                MedicinePurchase::class,

                $purchase->id,

                $purchase->purchase_date ?? now(),

                $journalEntryId

            );



            self::attachJournalLinks($purchase, $journalEntryId);



            foreach ($newTransaction->lines as $line) {

                if ($line->account_id) {

                    $affectedAccountIds[] = (int) $line->account_id;

                }

            }



            foreach (array_unique($affectedAccountIds) as $accountId) {

                $account = FinancialAccount::find($accountId);

                if ($account) {

                    $accountingService->recalculateAccountBalance($account);

                }

            }



            $journalEntry = $journalEntry->fresh(['items.account']);

            self::syncLinkedPayableInvoice($journalEntry, $ruleId);



            if ($oldPartner && strcasecmp(trim((string) $oldPartner), trim($supplier->name)) !== 0) {

                Supplier::findByPartnerLabel((string) $oldPartner)?->updateBalance();

            }

            $supplier->updateBalance();



            return $journalEntry;

        } catch (\Throwable $e) {

            Log::error('Failed to replace medicine purchase journal', [

                'purchase_id' => $purchase->id,

                'journal_entry_id' => $journalEntryId,

                'error' => $e->getMessage(),

            ]);



            throw $e;

        }

    }



    protected static function syncLinkedPayableInvoice(JournalEntry $journalEntry, string $ruleId): void

    {

        $invoice = PayableInvoice::query()->where('journal_entry_id', $journalEntry->id)->first();



        if ($ruleId === 'supplier_purchase_cash') {

            if ($invoice) {

                $oldSupplierName = $invoice->company_supplier_name;

                $invoice->delete();

                Supplier::findByPartnerLabel($oldSupplierName)?->updateBalance();

            }



            return;

        }



        $synced = app(SupplierManualPurchaseSyncService::class)->syncFromJournalEntry($journalEntry);



        if (! $synced && $invoice) {

            $oldSupplierName = $invoice->company_supplier_name;

            $invoice->delete();

            Supplier::findByPartnerLabel($oldSupplierName)?->updateBalance();

        }

    }



    /**

     * @param  array<int, array<string, mixed>>  $entries

     * @return array<int, array<string, mixed>>

     */

    protected static function applySupplierPartner(array $entries, Supplier $supplier): array

    {

        $apAccountIds = FinancialAccount::query()

            ->where('status', 'active')

            ->where(function ($query) {

                $query->where('account_name', 'like', '%Accounts Payable%')

                    ->orWhere('account_type', 'Payable');

            })

            ->pluck('id')

            ->map(fn ($id) => (int) $id)

            ->all();



        foreach ($entries as &$entry) {

            if ((float) ($entry['credit'] ?? 0) > 0

                && in_array((int) $entry['account_id'], $apAccountIds, true)

            ) {

                $entry['partner'] = $supplier->name;

            }

        }

        unset($entry);



        return $entries;

    }



    public static function attachJournalLinks(MedicinePurchase $purchase, int $journalEntryId): void

    {

        $purchase->attachJournalEntryId($journalEntryId);



        if ($purchase->medicine_id) {

            $medicine = Medicine::find($purchase->medicine_id);

            $medicine?->attachJournalEntryId($journalEntryId);

        }

    }



    public static function purchaseLineAmount(MedicinePurchase $purchase): float

    {

        $amount = (float) ($purchase->net_cost ?? $purchase->total_cost ?? 0);

        if ($amount <= 0 && $purchase->purchase_price && $purchase->quantity) {

            $amount = (float) $purchase->purchase_price * (float) $purchase->quantity;

        }



        return max(0.0, round($amount, 4));

    }

}


