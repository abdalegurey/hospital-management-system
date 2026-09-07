<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\PharmacyInvoice;
use App\Models\PharmacySale;
use App\Models\PharmacyTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PharmacyAnalyticsService
{
  /**
   * Build pharmacy analytics dashboard data (cached, batched queries).
   *
   * @return array<string, mixed>
   */
  public function getDashboardData(Carbon $fromDate, Carbon $toDate): array
  {
    $cacheKey = sprintf(
      'pharmacy.analytics.%s.%s',
      $fromDate->toDateString(),
      $toDate->toDateString()
    );

    return Cache::remember($cacheKey, now()->addMinutes(3), function () use ($fromDate, $toDate) {
      return $this->computeDashboardData($fromDate, $toDate);
    });
  }

  /**
   * @return array<string, mixed>
   */
  protected function computeDashboardData(Carbon $fromDate, Carbon $toDate): array
  {
    $today = Carbon::today();
    $now = Carbon::now();

    $dailyRevenue = $this->sumRevenueForDay($today);
    $monthlyRevenue = $this->sumRevenueForMonth($now->year, $now->month);
    $yearlyRevenue = $this->sumRevenueForYear($now->year);
    $totalRevenue = $this->sumRevenueForRange($fromDate, $toDate);

    $prescriptionSales = $this->sumPaidInvoiceRevenue($fromDate, $toDate, 'prescription');
    $invoiceSales = $this->sumPaidInvoiceRevenue($fromDate, $toDate, 'invoice');
    $walkInSales = $this->sumWalkInRevenue($fromDate, $toDate);

    $totalInQuantity = PharmacyTransaction::getInQuantity($fromDate, $toDate);
    $totalOutQuantity = PharmacyTransaction::getOutQuantity($fromDate, $toDate);
    $totalInAmount = PharmacyTransaction::getTotalInAmount($fromDate, $toDate);
    $totalOutAmount = PharmacyTransaction::getTotalOutAmount($fromDate, $toDate);

    $topSellingMedicines = PharmacySale::select(
      'medicine_name',
      'medicine_id',
      DB::raw('SUM(quantity) as total_quantity'),
      DB::raw('SUM(total_amount) as total_revenue')
    )
      ->whereBetween('sold_at', [$fromDate->copy()->startOfDay(), $toDate->copy()->endOfDay()])
      ->groupBy('medicine_name', 'medicine_id')
      ->orderByDesc('total_quantity')
      ->limit(10)
      ->get();

    $lowStockMedicines = Medicine::whereColumn('stock_quantity', '<=', 'min_stock_level')
      ->orderBy('name')
      ->limit(50)
      ->get(['id', 'name', 'stock_quantity', 'min_stock_level']);

    $chartStart = $now->copy()->subMonths(5)->startOfMonth();
    $dailyChartStart = $now->copy()->subDays(29)->startOfDay();

    $invoiceBuckets = $this->loadPaidInvoiceBuckets($chartStart, $now->copy()->endOfDay());
    $walkInBuckets = $this->loadWalkInBuckets($dailyChartStart, $now->copy()->endOfDay());

    $monthlyChartData = [];
    for ($i = 5; $i >= 0; $i--) {
      $date = $now->copy()->subMonths($i);
      $key = $date->format('Y-m');
      $monthlyChartData[] = [
        'month' => $date->format('M Y'),
        'revenue' => round(($invoiceBuckets['month'][$key] ?? 0) + ($walkInBuckets['month'][$key] ?? 0), 3),
      ];
    }

    $dailyChartData = [];
    for ($i = 29; $i >= 0; $i--) {
      $date = $now->copy()->subDays($i);
      $key = $date->toDateString();
      $dailyChartData[] = [
        'date' => $date->format('M d'),
        'sales' => round(($invoiceBuckets['day'][$key] ?? 0) + ($walkInBuckets['day'][$key] ?? 0), 3),
      ];
    }

    return compact(
      'dailyRevenue',
      'monthlyRevenue',
      'yearlyRevenue',
      'totalRevenue',
      'prescriptionSales',
      'invoiceSales',
      'walkInSales',
      'totalInQuantity',
      'totalOutQuantity',
      'totalInAmount',
      'totalOutAmount',
      'topSellingMedicines',
      'lowStockMedicines',
      'monthlyChartData',
      'dailyChartData'
    );
  }

  protected function sumRevenueForDay(Carbon $date): float
  {
    return $this->sumRevenueForRange($date->copy()->startOfDay(), $date->copy()->endOfDay());
  }

  protected function sumRevenueForMonth(int $year, int $month): float
  {
    $start = Carbon::create($year, $month, 1)->startOfDay();
    $end = $start->copy()->endOfMonth()->endOfDay();

    return $this->sumRevenueForRange($start, $end);
  }

  protected function sumRevenueForYear(int $year): float
  {
    $start = Carbon::create($year, 1, 1)->startOfDay();
    $end = Carbon::create($year, 12, 31)->endOfDay();

    return $this->sumRevenueForRange($start, $end);
  }

  protected function sumRevenueForRange(Carbon $startDate, Carbon $endDate): float
  {
    return round(
      $this->sumPaidInvoiceRevenue($startDate, $endDate)
        + $this->sumWalkInRevenue($startDate, $endDate),
      3
    );
  }

  protected function sumPaidInvoiceRevenue(Carbon $startDate, Carbon $endDate, ?string $saleType = null): float
  {
    $query = PharmacyInvoice::query()
      ->where('payment_status', 'paid')
      ->whereBetween('invoice_date', [$startDate, $endDate]);

    if ($saleType === 'prescription') {
      $query->prescriptionSales();
    } elseif ($saleType === 'invoice') {
      $query->invoiceSales();
    }

    $invoices = $query
      ->select(['id', 'grand_total', 'invoice_date', 'sale_type'])
      ->withSum('payments', 'discount')
      ->get();

    return round($invoices->sum(function ($invoice) {
      $discount = (float) ($invoice->payments_sum_discount ?? 0);

      return max(0, (float) $invoice->grand_total - $discount);
    }), 3);
  }

  protected function sumWalkInRevenue(Carbon $startDate, Carbon $endDate): float
  {
    $sales = PharmacySale::walkInSales()
      ->whereBetween('sold_at', [$startDate, $endDate])
      ->withSum('returns', 'total_amount')
      ->get(['id', 'total_amount', 'sold_at', 'sale_type']);

    return round($sales->sum(function ($sale) {
      $returned = (float) ($sale->returns_sum_total_amount ?? 0);

      return max(0, (float) $sale->total_amount - $returned);
    }), 3);
  }

  /**
   * @return array{day: array<string, float>, month: array<string, float>}
   */
  protected function loadPaidInvoiceBuckets(Carbon $startDate, Carbon $endDate): array
  {
    $buckets = ['day' => [], 'month' => []];

    $invoices = PharmacyInvoice::query()
      ->where('payment_status', 'paid')
      ->whereBetween('invoice_date', [$startDate, $endDate])
      ->select(['id', 'grand_total', 'invoice_date'])
      ->withSum('payments', 'discount')
      ->get();

    foreach ($invoices as $invoice) {
      $amount = max(0, (float) $invoice->grand_total - (float) ($invoice->payments_sum_discount ?? 0));
      $dayKey = Carbon::parse($invoice->invoice_date)->toDateString();
      $monthKey = Carbon::parse($invoice->invoice_date)->format('Y-m');
      $buckets['day'][$dayKey] = ($buckets['day'][$dayKey] ?? 0) + $amount;
      $buckets['month'][$monthKey] = ($buckets['month'][$monthKey] ?? 0) + $amount;
    }

    return $buckets;
  }

  /**
   * @return array{day: array<string, float>, month: array<string, float>}
   */
  protected function loadWalkInBuckets(Carbon $startDate, Carbon $endDate): array
  {
    $buckets = ['day' => [], 'month' => []];

    $sales = PharmacySale::walkInSales()
      ->whereBetween('sold_at', [$startDate, $endDate])
      ->withSum('returns', 'total_amount')
      ->get(['id', 'total_amount', 'sold_at']);

    foreach ($sales as $sale) {
      $amount = max(0, (float) $sale->total_amount - (float) ($sale->returns_sum_total_amount ?? 0));
      $dayKey = Carbon::parse($sale->sold_at)->toDateString();
      $monthKey = Carbon::parse($sale->sold_at)->format('Y-m');
      $buckets['day'][$dayKey] = ($buckets['day'][$dayKey] ?? 0) + $amount;
      $buckets['month'][$monthKey] = ($buckets['month'][$monthKey] ?? 0) + $amount;
    }

    return $buckets;
  }
}
