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
     * If admission is discharged, uses stored total_amount and recalculates components for display
     */
    public function calculateBill(Admission $admission): array
    {
        // Ensure equipment relationships are loaded
        if (!$admission->relationLoaded('equipmentUsages')) {
            $admission->load('equipmentUsages');
        }
        
        // Calculate days/nights based on actual discharge date if available
        $nights = $admission->calculateDays(); // Uses discharge_date if available, otherwise expected_discharge_date or now()
        $nightlyRate = $admission->nightly_rate ?? ($admission->ward->price_per_day ?? 5.00);
        
        // If patient is discharged and total_amount is set, recalculate components correctly
        if (in_array($admission->status, ['Discharged', 'Early Discharge']) && $admission->discharge_date && $admission->total_amount > 0) {
            // For discharged patients, recalculate components based on actual discharge date
            // Count actual days stayed: Jan 13 to Jan 15 = 2 days (Jan 13-14, Jan 14-15)
            $admissionDate = $admission->admission_date;
            $dischargeDate = $admission->discharge_date;
            $start = $admissionDate->copy()->startOfDay();
            $end = $dischargeDate->copy()->startOfDay();
            // diffInDays already gives correct count: Jan 13 to Jan 15 = 2 days
            $nights = max(1, $start->diffInDays($end));
            
            // Recalculate ward subtotal: nights × nightly_rate
            $wardSubtotal = $nights * $nightlyRate;
            
            // Recalculate equipment costs based on actual discharge date
            // Formula: equipment_price × (discharge_date - admission_date) for per_day equipment
            $equipmentTotal = 0;
            foreach ($admission->equipmentUsages as $usage) {
                $equipment = $usage->equipment;
                if (!$equipment) {
                    continue;
                }
                
                // Calculate usage duration based on admission → discharge
                if ($usage->usage_type === 'per_day') {
                    // Equipment used per day: multiply price by total days
                    $usageDuration = $nights;
                } else {
                    // Equipment used per hour: multiply price by total hours
                    $usageDuration = $nights * 24; // Convert days to hours
                }
                
                // Compute: equipment_cost = equipment_price × usage_duration
                $equipmentCost = $equipment->rental_price * $usageDuration;
                $equipmentTotal += $equipmentCost;
            }
            
            // Calculate subtotal from components (ward + equipment)
            $subtotal = $wardSubtotal + $equipmentTotal;
            
            // Apply discount if any
            $totalAmount = max(0, $subtotal - ((float)$admission->discount ?? 0));
            
            // Use recalculated components directly - they match what was calculated during discharge
        } else {
            // Calculate dynamically for non-discharged patients
            // Recalculate everything based on current dates to ensure accuracy
            $wardSubtotal = $nights * $nightlyRate;
            
            // Recalculate equipment costs based on current duration (not stored total_cost)
            $equipmentTotal = 0;
            foreach ($admission->equipmentUsages as $usage) {
                $equipment = $usage->equipment;
                if (!$equipment) {
                    continue;
                }
                
                // Calculate usage duration based on admission → now or expected discharge
                if ($usage->usage_type === 'per_day') {
                    // Equipment used per day: multiply price by total days
                    $usageDuration = $nights;
                } else {
                    // Equipment used per hour: multiply price by total hours
                    $usageDuration = $nights * 24; // Convert days to hours
                }
                
                // Compute: equipment_cost = equipment_price × usage_duration
                $equipmentCost = $equipment->rental_price * $usageDuration;
                $equipmentTotal += $equipmentCost;
            }
            
            $subtotal = $wardSubtotal + $equipmentTotal;
            $totalAmount = max(0, $subtotal - ((float)$admission->discount ?? 0));
        }
        
        $amountPaid = $admission->amount_paid ?? 0;
        $balance = max(0, $totalAmount - $amountPaid);

        return [
            'nights' => $nights,
            'nightly_rate' => $nightlyRate,
            'ward_subtotal' => $wardSubtotal,
            'equipment_total' => $equipmentTotal,
            'subtotal' => $subtotal,
            'discount' => $admission->discount ?? 0,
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
     * Post or update REV journal + journal_entry_id for this admission (accrual).
     */
    public function syncRevenueJournal(Admission $admission): void
    {
        $admission->loadMissing(['equipmentUsages.equipment', 'ward']);
        $bill = $this->calculateBill($admission);

        $gross = (float) ($bill['subtotal'] ?? $bill['total_amount'] ?? 0);
        $discount = (float) ($bill['discount'] ?? $admission->discount ?? 0);

        if ($gross <= 0.0001) {
            return;
        }

        $sales = app(\App\Services\SalesDiscountAccountingService::class);
        $sales->recordRevenueRecognitionIfMissing(
            \App\Models\Admission::class,
            $admission->id,
            $gross,
            $discount,
            $admission->admission_date ?? now(),
            "Admission #{$admission->id} Revenue"
        );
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

