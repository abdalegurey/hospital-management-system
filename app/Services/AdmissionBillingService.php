<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\AdmissionPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AdmissionBillingService
{
    /**
     * Calculate the total bill for an admission
     * Formula: nights * nightly_rate - discount
     */
    public function calculateBill(Admission $admission): array
    {
        $nights = $admission->calculateNights();
        $subtotal = $nights * $admission->nightly_rate;
        $totalAmount = max(0, $subtotal - $admission->discount);
        $amountPaid = $admission->amount_paid;
        $balance = max(0, $totalAmount - $amountPaid);

        return [
            'nights' => $nights,
            'nightly_rate' => $admission->nightly_rate,
            'subtotal' => $subtotal,
            'discount' => $admission->discount,
            'total_amount' => $totalAmount,
            'total_bill_amount' => $totalAmount, // Alias for consistency
            'amount_paid' => $amountPaid,
            'balance' => $balance,
            'balance_due' => $balance, // Alias for consistency
            'payment_status' => $this->getPaymentStatus($totalAmount, $amountPaid),
        ];
    }

    /**
     * Process a payment for an admission (daily or full)
     */
    public function processPayment(
        Admission $admission,
        float $amount,
        int $userId,
        string $paymentMethod = 'Cash',
        ?Carbon $paymentForDate = null,
        ?string $notes = null
    ): AdmissionPayment {
        DB::beginTransaction();
        try {
            // Create payment record
            $payment = AdmissionPayment::create([
                'admission_id' => $admission->id,
                'amount' => $amount,
                'payment_for_date' => $paymentForDate ?? today(),
                'payment_date' => now(),
                'received_by' => $userId,
                'payment_method' => $paymentMethod,
                'notes' => $notes,
            ]);

            // Update admission payment totals
            $admission->amount_paid += $amount;
            $admission->payment_date = now();
            $admission->payment_received_by = $userId;

            // Recalculate total amount if not discharged yet
            if (!$admission->discharge_date) {
                $admission->total_amount = $admission->calculateTotalAmount();
            }

            // Update payment status
            $admission->updatePaymentStatus();

            DB::commit();
            return $payment;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get the list of unpaid nights
     */
    public function getUnpaidNights(Admission $admission): array
    {
        $paidNights = $admission->payments()
            ->select('payment_for_date')
            ->pluck('payment_for_date')
            ->map(fn($date) => Carbon::parse($date)->format('Y-m-d'))
            ->toArray();

        $allNights = [];
        $currentDate = $admission->admission_date->copy();
        $endDate = $admission->discharge_date ?? now();

        while ($currentDate->lte($endDate)) {
            $dateStr = $currentDate->format('Y-m-d');
            if (!in_array($dateStr, $paidNights)) {
                $allNights[] = [
                    'date' => $currentDate->copy(),
                    'rate' => $admission->nightly_rate,
                    'paid' => false,
                ];
            }
            $currentDate->addDay();
        }

        return $allNights;
    }

    /**
     * Get payment status based on amounts
     */
    private function getPaymentStatus(float $totalAmount, float $amountPaid): string
    {
        if ($amountPaid >= $totalAmount - 0.01 && $totalAmount > 0) {
            return 'Paid';
        } elseif ($amountPaid > 0) {
            return 'Partial';
        }
        return 'Unpaid';
    }

    /**
     * Calculate daily income from admissions
     */
    public function calculateDailyIncome(Carbon $date): float
    {
        return AdmissionPayment::whereDate('payment_date', $date)
            ->sum('amount');
    }

    /**
     * Calculate monthly income from admissions
     */
    public function calculateMonthlyIncome(int $month, int $year): float
    {
        return AdmissionPayment::whereMonth('payment_date', $month)
            ->whereYear('payment_date', $year)
            ->sum('amount');
    }

    /**
     * Calculate yearly income from admissions
     */
    public function calculateYearlyIncome(int $year): float
    {
        return AdmissionPayment::whereYear('payment_date', $year)
            ->sum('amount');
    }

    /**
     * Get active admissions with billing status
     */
    public function getActiveAdmissionsWithBilling()
    {
        return Admission::with(['patient', 'ward', 'doctor', 'payments'])
            ->whereIn('status', ['Admitted', 'Under Observation'])
            ->get()
            ->map(function ($admission) {
                $bill = $this->calculateBill($admission);
                $admission->billing = $bill;
                return $admission;
            });
    }

    /**
     * Get outstanding balance across all admissions
     */
    public function getTotalOutstandingBalance(): float
    {
        return Admission::whereIn('status', ['Admitted', 'Under Observation'])
            ->get()
            ->sum(fn($admission) => $admission->calculateBalance());
    }
}

