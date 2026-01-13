<?php

namespace App\Http\Controllers;

use App\Models\FinancialTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class DailyCollectionReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // Only Admin and Accountant can view this report
        $this->middleware(function ($request, $next) {
            if (!in_array(strtolower(Auth::user()->role), ['admin', 'accountant'])) {
                abort(403, 'Only Admin and Accountant can view daily collection reports');
            }
            return $next($request);
        });
    }

    /**
     * Display daily collection report
     */
    public function index(Request $request)
    {
        $filters = $request->only(['start_date', 'end_date', 'receptionist_id', 'payment_type']);
        
        // Default to current month if no dates provided
        $startDate = $filters['start_date'] ?? Carbon::now()->startOfMonth()->format('Y-m-d');
        $endDate = $filters['end_date'] ?? Carbon::now()->endOfMonth()->format('Y-m-d');

        $query = FinancialTransaction::where('transaction_type', 'income')
            ->whereDate('transaction_date', '>=', $startDate)
            ->whereDate('transaction_date', '<=', $endDate)
            ->with('creator', 'source');

        // Filter by receptionist
        if (!empty($filters['receptionist_id'])) {
            $query->where('created_by', $filters['receptionist_id']);
        }

        // Filter by payment type
        if (!empty($filters['payment_type'])) {
            $query->where('source_type', $filters['payment_type']);
        }

        $transactions = $query->get();

        // Group by Receptionist, Date, and Payment Type
        $grouped = $transactions->groupBy(function ($transaction) {
            return $transaction->created_by . '_' . $transaction->transaction_date->format('Y-m-d') . '_' . $transaction->source_type;
        })->map(function ($group) {
            $first = $group->first();
            return [
                'receptionist_id' => $first->created_by,
                'receptionist' => $first->creator,
                'date' => $first->transaction_date->format('Y-m-d'),
                'date_formatted' => $first->transaction_date->format('M d, Y'),
                'payment_type' => $this->getPaymentTypeName($first->source_type),
                'source_type' => $first->source_type,
                'total_amount' => $group->sum('amount'),
                'transaction_count' => $group->count(),
                'transactions' => $group,
            ];
        })->values();

        // Group by Receptionist for summary
        $summaryByReceptionist = $grouped->groupBy('receptionist_id')->map(function ($group) {
            $first = $group->first();
            return [
                'receptionist' => $first['receptionist'],
                'total_amount' => $group->sum('total_amount'),
                'transaction_count' => $group->sum('transaction_count'),
                'days' => $group->count(),
            ];
        })->values();

        // Group by Payment Type for summary
        $summaryByPaymentType = $grouped->groupBy('source_type')->map(function ($group) {
            $first = $group->first();
            return [
                'payment_type' => $first['payment_type'],
                'total_amount' => $group->sum('total_amount'),
                'transaction_count' => $group->sum('transaction_count'),
            ];
        })->values();

        // Get all receptionists for filter dropdown
        $receptionists = User::whereIn('role', ['Receptionist', 'receptionist', 'Admin', 'admin'])
            ->orderBy('name')
            ->get();

        // Payment types for filter
        $paymentTypes = [
            'App\\Models\\Appointment' => 'Appointment',
            'App\\Models\\LabRequest' => 'Lab Request',
            'App\\Models\\RadiologyRequest' => 'Radiology Request',
            'App\\Models\\Surgery' => 'Surgery',
            'App\\Models\\Admission' => 'Admission',
        ];

        return view('accounting.daily-collection-report.index', compact(
            'grouped',
            'summaryByReceptionist',
            'summaryByPaymentType',
            'receptionists',
            'paymentTypes',
            'startDate',
            'endDate',
            'filters'
        ));
    }

    /**
     * Export daily collection report as PDF
     */
    public function exportPdf(Request $request)
    {
        $filters = $request->only(['start_date', 'end_date', 'receptionist_id', 'payment_type']);
        
        $startDate = $filters['start_date'] ?? Carbon::now()->startOfMonth()->format('Y-m-d');
        $endDate = $filters['end_date'] ?? Carbon::now()->endOfMonth()->format('Y-m-d');

        $query = FinancialTransaction::where('transaction_type', 'income')
            ->whereDate('transaction_date', '>=', $startDate)
            ->whereDate('transaction_date', '<=', $endDate)
            ->with('creator', 'source');

        if (!empty($filters['receptionist_id'])) {
            $query->where('created_by', $filters['receptionist_id']);
        }

        if (!empty($filters['payment_type'])) {
            $query->where('source_type', $filters['payment_type']);
        }

        $transactions = $query->get();

        $grouped = $transactions->groupBy(function ($transaction) {
            return $transaction->created_by . '_' . $transaction->transaction_date->format('Y-m-d') . '_' . $transaction->source_type;
        })->map(function ($group) {
            $first = $group->first();
            return [
                'receptionist' => $first->creator,
                'date' => $first->transaction_date->format('Y-m-d'),
                'date_formatted' => $first->transaction_date->format('M d, Y'),
                'payment_type' => $this->getPaymentTypeName($first->source_type),
                'total_amount' => $group->sum('amount'),
                'transaction_count' => $group->count(),
            ];
        })->values();

        $summaryByReceptionist = $grouped->groupBy(function ($item) {
            return $item['receptionist']->id;
        })->map(function ($group) {
            $first = $group->first();
            return [
                'receptionist' => $first['receptionist'],
                'total_amount' => $group->sum('total_amount'),
                'transaction_count' => $group->sum('transaction_count'),
            ];
        })->values();

        $pdf = Pdf::loadView('accounting.daily-collection-report.pdf', compact(
            'grouped',
            'summaryByReceptionist',
            'startDate',
            'endDate'
        ));

        $fileName = 'Daily_Collection_Report_' . $startDate . '_to_' . $endDate . '.pdf';
        
        return $pdf->stream($fileName);
    }

    /**
     * Get readable payment type name
     */
    private function getPaymentTypeName(string $sourceType): string
    {
        return match($sourceType) {
            'App\\Models\\Appointment' => 'Appointment',
            'App\\Models\\LabRequest' => 'Lab Request',
            'App\\Models\\RadiologyRequest' => 'Radiology Request',
            'App\\Models\\Surgery' => 'Surgery',
            'App\\Models\\Admission' => 'Admission',
            default => 'Other',
        };
    }
}




