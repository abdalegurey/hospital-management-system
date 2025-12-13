<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\FinancialTransaction;
use App\Models\AccountingReport;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AccountingService
{
    public static function recordInvoiceCreated(Invoice $invoice): void
    {
        FinancialTransaction::create([
            'invoice_id' => $invoice->id,
            'transaction_type' => 'Invoice Created',
            'entry_type' => 'Debit',
            'amount' => $invoice->final_amount,
            'balance_before' => 0,
            'balance_after' => $invoice->final_amount,
            'description' => 'Invoice ' . $invoice->invoice_number . ' created',
            'created_by' => $invoice->created_by ?? auth()->id(),
            'transaction_date' => $invoice->issued_at ?? now(),
        ]);
    }

    public static function recordPayment(Payment $payment): void
    {
        if (!$payment->invoice) {
            return;
        }

        $invoice = $payment->invoice;
        $balanceBefore = $invoice->amount_paid - $payment->amount;
        
        FinancialTransaction::create([
            'invoice_id' => $invoice->id,
            'payment_id' => $payment->id,
            'transaction_type' => 'Payment Received',
            'entry_type' => 'Credit',
            'amount' => $payment->amount,
            'balance_before' => max(0, $balanceBefore),
            'balance_after' => $invoice->amount_paid,
            'description' => 'Payment of ' . number_format($payment->amount, 2) . ' received for Invoice ' . $invoice->invoice_number,
            'notes' => 'Payment Method: ' . $payment->payment_method . ($payment->reference_number ? ' | Reference: ' . $payment->reference_number : ''),
            'created_by' => $payment->processed_by ?? auth()->id(),
            'transaction_date' => $payment->payment_date ?? now(),
        ]);
    }

    public static function generateDailyReport($date = null): array
    {
        $date = $date ? Carbon::parse($date) : today();
        
        // Get income transactions for today
        $incomeTransactions = FinancialTransaction::whereDate('transaction_date', $date)
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->get();
        
        // Get expense transactions for today
        $expenseTransactions = FinancialTransaction::whereDate('transaction_date', $date)
            ->whereIn('transaction_type', ['expense', 'transfer_out'])
            ->get();

        $totalRevenue = $incomeTransactions->sum('amount');
        $totalExpenses = $expenseTransactions->sum('amount');

        // Legacy invoice data (if still being used)
        $invoices = Invoice::whereDate('created_at', $date)->get();
        $payments = Payment::whereDate('payment_date', $date)
            ->where('status', 'Completed')
            ->get();
        
        // Add legacy payments to revenue if any
        $legacyRevenue = $payments->sum('amount');
        $totalRevenue += $legacyRevenue;

        return [
            'date' => $date->format('Y-m-d'),
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'net_profit' => $totalRevenue - $totalExpenses,
            'total_invoices' => $invoices->count(),
            'new_invoices' => $invoices->count(),
            'paid_invoices' => $invoices->where('status', 'Paid')->count(),
            'unpaid_invoices' => $invoices->where('status', 'Unpaid')->count(),
            'partial_invoices' => $invoices->where('status', 'Partially Paid')->count(),
            'total_payments' => $incomeTransactions->count() + $payments->count(),
            'outstanding_balance' => Invoice::where('status', '!=', 'Paid')->sum('remaining_balance'),
            'breakdown' => [
                'cash' => $incomeTransactions->where('payment_method', 'Cash')->sum('amount') + $payments->where('payment_method', 'Cash')->sum('amount'),
                'card' => $incomeTransactions->where('payment_method', 'Card')->sum('amount') + $payments->where('payment_method', 'Card')->sum('amount'),
                'bank_transfer' => $incomeTransactions->where('payment_method', 'Bank Transfer')->sum('amount'),
                'mobile_money' => $incomeTransactions->where('payment_method', 'Mobile Money')->sum('amount'),
                'other' => $incomeTransactions->whereNotIn('payment_method', ['Cash', 'Card', 'Bank Transfer', 'Mobile Money'])->sum('amount'),
            ],
        ];
    }

    public static function generateWeeklyReport($startDate = null): array
    {
        $startDate = $startDate ? Carbon::parse($startDate) : now()->startOfWeek();
        $endDate = $startDate->copy()->endOfWeek();

        return self::generatePeriodReport($startDate, $endDate, 'Weekly');
    }

    public static function generateMonthlyReport($month = null, $year = null): array
    {
        $date = $month && $year ? Carbon::create($year, $month, 1) : now()->startOfMonth();
        $startDate = $date->copy()->startOfMonth();
        $endDate = $date->copy()->endOfMonth();

        return self::generatePeriodReport($startDate, $endDate, 'Monthly');
    }

    public static function generateYearlyReport($year = null): array
    {
        $year = $year ?? now()->year;
        $startDate = Carbon::create($year, 1, 1)->startOfYear();
        $endDate = Carbon::create($year, 12, 31)->endOfYear();

        return self::generatePeriodReport($startDate, $endDate, 'Yearly');
    }

    public static function generatePeriodReport(Carbon $startDate, Carbon $endDate, string $type): array
    {
        // Get income transactions for the period
        $incomeTransactions = FinancialTransaction::whereBetween('transaction_date', [$startDate, $endDate])
            ->whereIn('transaction_type', ['income', 'transfer_in'])
            ->get();
        
        // Get expense transactions for the period
        $expenseTransactions = FinancialTransaction::whereBetween('transaction_date', [$startDate, $endDate])
            ->whereIn('transaction_type', ['expense', 'transfer_out'])
            ->get();

        $totalRevenue = $incomeTransactions->sum('amount');
        $totalExpenses = $expenseTransactions->sum('amount');

        // Legacy invoice and payment data (if still being used)
        $invoices = Invoice::whereBetween('created_at', [$startDate, $endDate])->get();
        $payments = Payment::whereBetween('payment_date', [$startDate, $endDate])
            ->where('status', 'Completed')
            ->get();
        
        // Add legacy payments to revenue if any
        $legacyRevenue = $payments->sum('amount');
        $totalRevenue += $legacyRevenue;

        $outstandingBalance = Invoice::where('status', '!=', 'Paid')->sum('remaining_balance');

        $breakdown = [
            'by_day' => $incomeTransactions->groupBy(function ($transaction) {
                return $transaction->transaction_date->format('Y-m-d');
            })->map->sum('amount'),
            'by_method' => $incomeTransactions->groupBy('payment_method')->map->sum('amount'),
            'by_source' => $incomeTransactions->groupBy('source_type')->map->sum('amount'),
            'by_status' => [
                'paid' => $invoices->where('status', 'Paid')->count(),
                'unpaid' => $invoices->where('status', 'Unpaid')->count(),
                'partial' => $invoices->where('status', 'Partially Paid')->count(),
            ],
        ];

        return [
            'period_start' => $startDate->format('Y-m-d'),
            'period_end' => $endDate->format('Y-m-d'),
            'report_type' => $type,
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'net_profit' => $totalRevenue - $totalExpenses,
            'total_invoices' => $invoices->count(),
            'paid_invoices' => $invoices->where('status', 'Paid')->count(),
            'unpaid_invoices' => $invoices->where('status', 'Unpaid')->count(),
            'partial_invoices' => $invoices->where('status', 'Partially Paid')->count(),
            'outstanding_balance' => $outstandingBalance,
            'total_payments' => $incomeTransactions->count() + $payments->count(),
            'breakdown' => $breakdown,
        ];
    }

    public static function validateInvoiceCalculation(Invoice $invoice): array
    {
        $errors = [];
        
        $calculatedSubtotal = $invoice->items->sum('total_price');
        if (abs($calculatedSubtotal - $invoice->total_amount) > 0.01) {
            $errors[] = "Subtotal mismatch: Expected {$calculatedSubtotal}, Got {$invoice->total_amount}";
        }

        $calculatedTotal = $invoice->total_amount - $invoice->discount + $invoice->tax;
        if (abs($calculatedTotal - $invoice->final_amount) > 0.01) {
            $errors[] = "Final amount mismatch: Expected {$calculatedTotal}, Got {$invoice->final_amount}";
        }

        $totalPaid = $invoice->payments()->where('status', 'Completed')->sum('amount');
        if (abs($totalPaid - ($invoice->amount_paid ?? 0)) > 0.01) {
            $errors[] = "Amount paid mismatch: Expected {$totalPaid}, Got " . ($invoice->amount_paid ?? 0);
        }

        $calculatedBalance = $invoice->final_amount - $totalPaid;
        if (abs($calculatedBalance - ($invoice->remaining_balance ?? 0)) > 0.01) {
            $errors[] = "Remaining balance mismatch: Expected {$calculatedBalance}, Got " . ($invoice->remaining_balance ?? 0);
        }

        return $errors;
    }
}




