<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\FinancialAccount;
use App\Models\TransplantAppointment;
use Illuminate\Support\Facades\DB;

echo "Backfill transplant appointment financial_transactions...\n";

$appointments = TransplantAppointment::whereNotNull('financial_account_id')
    ->where('amount_paid', '>', 0)
    ->orderBy('id')
    ->get();

echo "Found " . $appointments->count() . " paid/partial appointments with financial account.\n";

$year = date('Y');

$created = 0;

DB::transaction(function () use ($appointments, $year, &$created) {
    foreach ($appointments as $appt) {
        $exists = DB::table('financial_transactions')
            ->where('source_type', TransplantAppointment::class)
            ->where('source_id', $appt->id)
            ->exists();

        if ($exists) {
            continue;
        }

        $account = FinancialAccount::find($appt->financial_account_id);
        if (!$account) {
            continue;
        }

        $latestNumber = DB::table('financial_transactions')
            ->whereYear('created_at', $year)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('transaction_number');

        $next = 1;
        if (is_string($latestNumber) && $latestNumber !== '') {
            $suffix = (int) substr($latestNumber, -6);
            $next = max(1, $suffix + 1);
        }
        $transactionNumber = 'TXN-' . $year . '-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);

        $amount = (float) $appt->amount_paid;
        $newBalance = (float) ($account->current_balance ?? 0);
        $previousBalance = max(0, $newBalance - $amount);

        $now = now();
        DB::table('financial_transactions')->insert([
            'transaction_number' => $transactionNumber,
            'financial_account_id' => $account->id,
            'transaction_type' => 'income',
            'source_type' => TransplantAppointment::class,
            'source_id' => $appt->id,
            'amount' => $amount,
            'previous_balance' => $previousBalance,
            'new_balance' => $newBalance,
            'payment_method' => $appt->payment_method,
            'description' => "Transplant appointment #{$appt->id} payment (backfilled)",
            'notes' => 'Backfilled automatically to preserve transaction history.',
            'patient_id' => $appt->patient_id,
            'doctor_id' => null,
            'created_by' => (int) ($appt->payment_received_by ?? $appt->created_by ?? 1),
            'approved_by' => null,
            'related_transfer_id' => null,
            'status' => 'completed',
            'transaction_date' => $appt->payment_date ?? $appt->created_at ?? $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $created++;
        echo "Created TXN for appointment #{$appt->id} amount={$amount} account={$account->account_name}\n";
    }
});

echo "Done. Created {$created} transaction rows.\n";
















