<?php



namespace App\Services;



use App\Models\FinancialAccount;

use App\Models\JournalEntry;

use App\Models\Medicine;

use App\Models\MedicinePurchase;

use App\Models\PurchaseReturn;

use App\Models\Supplier;

use Illuminate\Support\Facades\Log;



/**

 * Post supplier purchase returns to the general ledger and link journal_entry_id.

 */

class PurchaseReturnAccountingService

{

    public static function syncReturnJournal(PurchaseReturn $purchaseReturn): ?JournalEntry

    {

        $purchaseReturn->loadMissing(['purchase.financialAccount', 'purchase.journalEntry.items.account', 'medicine', 'supplier']);

        $purchase = $purchaseReturn->purchase;



        if ($purchase && $purchase->isCashPurchase()) {

            $cashAccountId = (int) ($purchase->financial_account_id ?: ($purchase->resolvedFinancialAccount()?->id ?? 0));

            if ($cashAccountId > 0) {

                return self::syncReturnJournalCash($purchaseReturn, $cashAccountId);

            }

        }



        return self::syncReturnJournalOnAccount($purchaseReturn);

    }



    public static function syncReturnJournalOnAccount(PurchaseReturn $purchaseReturn): ?JournalEntry

    {

        return self::postReturnJournal($purchaseReturn, 'on_account');

    }



    public static function syncReturnJournalCash(PurchaseReturn $purchaseReturn, int $cashBankAccountId): ?JournalEntry

    {

        return self::postReturnJournal($purchaseReturn, 'cash', $cashBankAccountId);

    }



    protected static function postReturnJournal(

        PurchaseReturn $purchaseReturn,

        string $paymentType,

        ?int $cashBankAccountId = null

    ): ?JournalEntry {

        $purchaseReturn->refresh();



        if ($purchaseReturn->journal_entry_id) {

            return JournalEntry::find($purchaseReturn->journal_entry_id);

        }



        $amount = (float) $purchaseReturn->returned_amount;

        if ($amount <= 0) {

            return null;

        }



        $reference = 'PRET-' . $purchaseReturn->id;



        $existing = JournalEntry::query()

            ->where('reference', $reference)

            ->where('status', 'posted')

            ->first();



        if ($existing) {

            self::attachJournalLinks($purchaseReturn, $existing->id);



            return $existing;

        }



        $purchaseReturn->loadMissing(['purchase', 'medicine', 'supplier']);

        $supplier = $purchaseReturn->supplier;

        if (! $supplier) {

            return null;

        }



        $inventoryAccount = app(InventoryValuationService::class)->resolveInventoryValuationAccount();

        if (! $inventoryAccount) {

            return null;

        }



        $medicineName = $purchaseReturn->medicine?->name ?? 'Inventory item';

        $description = 'Purchase return to supplier — ' . $supplier->name

            . ' — ' . $medicineName

            . ' (Qty: ' . $purchaseReturn->returned_quantity . ')';



        if ($paymentType === 'cash') {

            $cashAccount = FinancialAccount::find($cashBankAccountId);

            if (! $cashAccount) {

                throw new \RuntimeException('Cash/bank account for this purchase return was not found.');

            }



            $entries = [

                [

                    'account_id' => $cashAccount->id,

                    'debit' => $amount,

                    'credit' => 0,

                    'description' => $description . ' — refund to ' . $cashAccount->account_name,

                ],

                [

                    'account_id' => $inventoryAccount->id,

                    'debit' => 0,

                    'credit' => $amount,

                    'description' => $description,

                ],

            ];

        } else {

            $apAccount = self::resolveAccountsPayableAccount();

            if (! $apAccount) {

                return null;

            }



            $entries = [

                [

                    'account_id' => $apAccount->id,

                    'debit' => $amount,

                    'credit' => 0,

                    'description' => $description,

                    'partner' => $supplier->name,

                ],

                [

                    'account_id' => $inventoryAccount->id,

                    'debit' => 0,

                    'credit' => $amount,

                    'description' => $description,

                ],

            ];

        }



        try {

            app(DoubleEntryAccountingService::class)->createJournalEntry(

                $entries,

                $description,

                $reference,

                PurchaseReturn::class,

                $purchaseReturn->id,

                $purchaseReturn->return_date ?? now()

            );



            $purchaseReturn->refresh();



            return $purchaseReturn->journal_entry_id

                ? JournalEntry::find($purchaseReturn->journal_entry_id)

                : null;

        } catch (\Throwable $e) {

            Log::error('Failed to post purchase return journal', [

                'purchase_return_id' => $purchaseReturn->id,

                'payment_type' => $paymentType,

                'error' => $e->getMessage(),

            ]);



            throw $e;

        }

    }



    public static function attachJournalLinks(PurchaseReturn $purchaseReturn, int $journalEntryId): void

    {

        $purchaseReturn->attachJournalEntryId($journalEntryId);

    }



    protected static function resolveAccountsPayableAccount(): ?FinancialAccount

    {

        return FinancialAccount::query()

            ->where('status', 'active')

            ->where(function ($query) {

                $query->where('account_name', 'like', '%Accounts Payable%')

                    ->orWhere('account_type', 'Payable');

            })

            ->orderBy('id')

            ->first();

    }

}


