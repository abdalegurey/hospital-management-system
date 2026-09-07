<?php

namespace App\Services;

use App\Models\EmergencyBilling;
use App\Models\EmergencyService;
use Illuminate\Support\Facades\DB;

class EmergencyBillingService
{
    /**
     * Calculate billing totals for emergency billing
     * Recalculates from services to ensure accuracy
     */
    public function calculateBill(EmergencyBilling $billing): array
    {
        $billing->load('services');
        
        // Recalculate subtotal from services (use pivot price if available, otherwise current price)
        $subtotal = $billing->services->sum(function($service) {
            return (float)($service->pivot->service_price ?? $service->price ?? 0);
        });
        
        // Use stored discount
        $discount = (float)$billing->discount ?? 0;
        
        // Calculate total amount
        $totalAmount = max(0, $subtotal - $discount);
        
        // Get current amount paid
        $amountPaid = (float)$billing->amount_paid ?? 0;
        
        // Calculate remaining balance
        $remainingBalance = max(0, $totalAmount - $amountPaid);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total_amount' => $totalAmount,
            'amount_paid' => $amountPaid,
            'remaining_balance' => $remainingBalance,
            'payment_status' => $billing->payment_status,
        ];
    }

    /**
     * Calculate daily emergency income
     */
    public function calculateDailyIncome(string $date): float
    {
        return EmergencyBilling::sumRecognizedRevenue(
            EmergencyBilling::query()->whereDate('payment_date', $date)->where('payment_status', '!=', 'Unpaid')
        );
    }

    /**
     * Calculate monthly emergency income
     */
    public function calculateMonthlyIncome(int $month, int $year): float
    {
        return EmergencyBilling::sumRecognizedRevenue(
            EmergencyBilling::query()
                ->whereYear('payment_date', $year)
                ->whereMonth('payment_date', $month)
                ->where('payment_status', '!=', 'Unpaid')
        );
    }

    /**
     * Calculate yearly emergency income
     */
    public function calculateYearlyIncome(int $year): float
    {
        return EmergencyBilling::sumRecognizedRevenue(
            EmergencyBilling::query()->whereYear('payment_date', $year)->where('payment_status', '!=', 'Unpaid')
        );
    }

    /**
     * Calculate emergency income for date range
     */
    public function calculateIncomeForDateRange(string $startDate, string $endDate): float
    {
        return EmergencyBilling::sumRecognizedRevenue(
            EmergencyBilling::query()
                ->whereBetween('payment_date', [$startDate, $endDate])
                ->where('payment_status', '!=', 'Unpaid')
        );
    }

    /**
     * Get total outstanding balance (unpaid + partial)
     */
    public function getTotalOutstandingBalance(): float
    {
        return (float) EmergencyBilling::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->sum(DB::raw('GREATEST(0, total_amount - amount_paid)'));
    }
}
