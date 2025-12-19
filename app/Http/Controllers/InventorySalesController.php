<?php

namespace App\Http\Controllers;

use App\Models\PharmacySale;
use App\Models\Medicine;
use App\Models\FinancialAccount;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class InventorySalesController extends Controller
{
    /**
     * Display sales transactions
     */
    public function index(Request $request)
    {
        $query = PharmacySale::with([
            'medicine',
            'pharmacist',
            'financialAccount',
            'patient',
            'typeOfMedicine'
        ]);

        // Filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('medicine_name', 'like', "%{$search}%")
                  ->orWhereHas('patient', function($q2) use ($search) {
                      $q2->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('sale_type')) {
            $query->where('sale_type', $request->sale_type);
        }

        if ($request->filled('pharmacist_id')) {
            $query->where('pharmacist_id', $request->pharmacist_id);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('sold_at', [
                Carbon::parse($request->start_date)->startOfDay(),
                Carbon::parse($request->end_date)->endOfDay()
            ]);
        }

        // Role-based visibility
        if (!auth()->user()->hasAnyRole(['Admin', 'Accountant'])) {
            // Hide profit columns for non-admin/accountant users
            $hideProfitData = true;
        } else {
            $hideProfitData = false;
        }

        $sales = $query->latest('sold_at')->paginate(50);

        // Calculate statistics (only show profit to authorized roles)
        $totalRevenue = $query->sum('total_amount');
        $totalCost = $hideProfitData ? 0 : $query->sum('total_cost');
        $totalProfit = $hideProfitData ? 0 : $query->sum('profit');
        $salesCount = $query->count();

        return view('inventory.sales.index', compact(
            'sales',
            'totalRevenue',
            'totalCost',
            'totalProfit',
            'salesCount',
            'hideProfitData'
        ));
    }

    /**
     * Show sales analytics
     */
    public function analytics(Request $request)
    {
        $this->authorize('inventory.view_reports');

        $startDate = $request->input('start_date', Carbon::now()->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        // Sales overview
        $totalRevenue = PharmacySale::whereBetween('sold_at', [$startDate, $endDate])->sum('total_amount');
        $totalCost = PharmacySale::whereBetween('sold_at', [$startDate, $endDate])->sum('total_cost');
        $totalProfit = PharmacySale::whereBetween('sold_at', [$startDate, $endDate])->sum('profit');
        $totalSales = PharmacySale::whereBetween('sold_at', [$startDate, $endDate])->count();

        // Sales by type
        $salesByType = PharmacySale::select(
                'sale_type',
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total_amount) as revenue'),
                DB::raw('SUM(profit) as profit')
            )
            ->whereBetween('sold_at', [$startDate, $endDate])
            ->groupBy('sale_type')
            ->get();

        // Sales by account
        $salesByAccount = PharmacySale::select(
                'financial_account_id',
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total_amount) as revenue'),
                DB::raw('SUM(profit) as profit')
            )
            ->whereBetween('sold_at', [$startDate, $endDate])
            ->whereNotNull('financial_account_id')
            ->groupBy('financial_account_id')
            ->with('financialAccount')
            ->get();

        // Top selling items
        $topItems = PharmacySale::select(
                'medicine_id',
                'medicine_name',
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('SUM(total_amount) as total_revenue'),
                DB::raw('SUM(profit) as total_profit')
            )
            ->whereBetween('sold_at', [$startDate, $endDate])
            ->groupBy('medicine_id', 'medicine_name')
            ->orderByDesc('total_revenue')
            ->take(20)
            ->get();

        // Daily sales trend
        $dailySales = PharmacySale::select(
                DB::raw('DATE(sold_at) as date'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total_amount) as revenue'),
                DB::raw('SUM(profit) as profit')
            )
            ->whereBetween('sold_at', [$startDate, $endDate])
            ->groupBy(DB::raw('DATE(sold_at)'))
            ->orderBy('date')
            ->get();

        // Sales by pharmacist
        $salesByPharmacist = PharmacySale::select(
                'pharmacist_id',
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total_amount) as revenue'),
                DB::raw('SUM(profit) as profit')
            )
            ->whereBetween('sold_at', [$startDate, $endDate])
            ->groupBy('pharmacist_id')
            ->with('pharmacist')
            ->orderByDesc('revenue')
            ->get();

        return view('inventory.sales.analytics', compact(
            'startDate',
            'endDate',
            'totalRevenue',
            'totalCost',
            'totalProfit',
            'totalSales',
            'salesByType',
            'salesByAccount',
            'topItems',
            'dailySales',
            'salesByPharmacist'
        ));
    }

    /**
     * Show detailed sale view
     */
    public function show(PharmacySale $sale)
    {
        $sale->load([
            'medicine',
            'pharmacist',
            'financialAccount',
            'patient',
            'prescription',
            'invoice',
            'returns.financialAccount',
            'returns.processedBy'
        ]);

        // Calculate return statistics
        $returnedQty = $sale->returns->sum('quantity');
        $returnableQty = $sale->quantity - $returnedQty;
        $totalRefunded = $sale->returns->sum('total_amount');
        $totalProfitReversed = $sale->returns->sum('profit');

        // Check if user can view profit data
        $canViewProfit = auth()->user()->hasAnyRole(['Admin', 'Accountant']);

        return view('inventory.sales.show', compact(
            'sale', 
            'canViewProfit',
            'returnedQty',
            'returnableQty',
            'totalRefunded',
            'totalProfitReversed'
        ));
    }

    /**
     * Export sales report (PDF)
     */
    public function exportPDF(Request $request)
    {
        $this->authorize('inventory.view_reports');

        $startDate = $request->input('start_date', Carbon::now()->startOfMonth());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth());

        $sales = PharmacySale::with([
                'medicine',
                'pharmacist',
                'financialAccount'
            ])
            ->whereBetween('sold_at', [$startDate, $endDate])
            ->latest('sold_at')
            ->get();

        // Calculate statistics
        $totalRevenue = $sales->sum('total_amount');
        $totalCost = $sales->sum('total_cost');
        $totalProfit = $sales->sum('profit');

        $pdf = \PDF::loadView('inventory.sales.pdf', compact(
            'sales',
            'startDate',
            'endDate',
            'totalRevenue',
            'totalCost',
            'totalProfit'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('sales-report-' . now()->format('Ymd_His') . '.pdf');
    }

    /**
     * Daily sales summary
     */
    public function dailySummary(Request $request)
    {
        $date = $request->input('date', Carbon::today());

        $sales = PharmacySale::with(['medicine', 'pharmacist', 'financialAccount'])
            ->whereDate('sold_at', $date)
            ->latest('sold_at')
            ->get();

        $totalRevenue = $sales->sum('total_amount');
        $totalCost = $sales->sum('total_cost');
        $totalProfit = $sales->sum('profit');
        $totalSales = $sales->count();

        // Sales by account
        $salesByAccount = $sales->groupBy('financial_account_id')
            ->map(function($group) {
                return [
                    'account' => $group->first()->financialAccount,
                    'count' => $group->count(),
                    'revenue' => $group->sum('total_amount'),
                    'profit' => $group->sum('profit'),
                ];
            });

        // Check permission
        $canViewProfit = auth()->user()->hasAnyRole(['Admin', 'Accountant']);

        return view('inventory.sales.daily-summary', compact(
            'date',
            'sales',
            'totalRevenue',
            'totalCost',
            'totalProfit',
            'totalSales',
            'salesByAccount',
            'canViewProfit'
        ));
    }
}

