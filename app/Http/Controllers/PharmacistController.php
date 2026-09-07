<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use App\Models\PharmacySale;
use App\Models\PharmacyReturn;
use App\Models\PharmacyTransaction;
use App\Models\PharmacyInvoice;
use App\Models\Medicine;
use App\Models\TypeOfMedicine;
use App\Models\InventoryRestore;
use App\Models\StockMovement;
use App\Models\FinancialAccount;
use App\Models\Patient;
use App\Models\PharmacyCustomer;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\AuditLog;
use App\Models\InvoicePayment;
use App\Models\FinancialTransaction;
use App\Models\MedicinePurchase;
use App\Services\InventoryValuationService;
use App\Services\OpeningStockAccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * @suppress PHP0417 PHP0418 PHP0406 PHP6601 PHP6613
 */
class PharmacistController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:manage_pharmacy');
    }

    /**
     * Pharmacist Dashboard
     */
    public function dashboard()
    {
        $pendingPrescriptions = Prescription::where('status', 'Pending')
            ->with(['patient', 'doctor'])
            ->latest()
            ->take(10)
            ->get();

        $pendingCount = Prescription::where('status', 'Pending')->count();
        $completedToday = Prescription::whereDate('completed_at', Carbon::today())->count();

        // Sales statistics - ALL SALES
        $dailySales = PharmacySale::dailyTotal();
        $monthlySales = PharmacySale::monthlyTotal();
        $yearlySales = PharmacySale::yearlyTotal();

        $dailyTransactions = PharmacySale::salesCount('today');
        $monthlyTransactions = PharmacySale::salesCount('month');
        $yearlyTransactions = PharmacySale::salesCount('year');

        // Pharmacy Sales Statistics (by category)
        $pharmacyCategory = \App\Models\MedicineCategory::where('name', 'Pharmacy')->first();
        $supermarketCategory = \App\Models\MedicineCategory::where('name', 'Supermarket')->first();
        
        // Pharmacy Sales
        $pharmacyDailySales = PharmacySale::whereHas('medicine', function($q) use ($pharmacyCategory) {
            if ($pharmacyCategory) {
                $q->where('category_id', $pharmacyCategory->id);
            }
        })->whereDate('sold_at', Carbon::today())->sum('total_amount');
        
        $pharmacyMonthlySales = PharmacySale::whereHas('medicine', function($q) use ($pharmacyCategory) {
            if ($pharmacyCategory) {
                $q->where('category_id', $pharmacyCategory->id);
            }
        })->whereMonth('sold_at', Carbon::now()->month)
          ->whereYear('sold_at', Carbon::now()->year)
          ->sum('total_amount');
        
        $pharmacyTotalSales = PharmacySale::whereHas('medicine', function($q) use ($pharmacyCategory) {
            if ($pharmacyCategory) {
                $q->where('category_id', $pharmacyCategory->id);
            }
        })->sum('total_amount');
        
        $pharmacyDailyCount = PharmacySale::whereHas('medicine', function($q) use ($pharmacyCategory) {
            if ($pharmacyCategory) {
                $q->where('category_id', $pharmacyCategory->id);
            }
        })->whereDate('sold_at', Carbon::today())->count();
        
        // Supermarket Sales
        $supermarketDailySales = PharmacySale::whereHas('medicine', function($q) use ($supermarketCategory) {
            if ($supermarketCategory) {
                $q->where('category_id', $supermarketCategory->id);
            }
        })->whereDate('sold_at', Carbon::today())->sum('total_amount');
        
        $supermarketMonthlySales = PharmacySale::whereHas('medicine', function($q) use ($supermarketCategory) {
            if ($supermarketCategory) {
                $q->where('category_id', $supermarketCategory->id);
            }
        })->whereMonth('sold_at', Carbon::now()->month)
          ->whereYear('sold_at', Carbon::now()->year)
          ->sum('total_amount');
        
        $supermarketTotalSales = PharmacySale::whereHas('medicine', function($q) use ($supermarketCategory) {
            if ($supermarketCategory) {
                $q->where('category_id', $supermarketCategory->id);
            }
        })->sum('total_amount');
        
        $supermarketDailyCount = PharmacySale::whereHas('medicine', function($q) use ($supermarketCategory) {
            if ($supermarketCategory) {
                $q->where('category_id', $supermarketCategory->id);
            }
        })->whereDate('sold_at', Carbon::today())->count();

        // Sales by Type (Prescription, Walk-in, Invoice)
        $prescriptionSales = PharmacySale::where('sale_type', 'prescription')
            ->whereDate('sold_at', Carbon::today())
            ->sum('total_amount');
        
        $walkInSales = PharmacySale::where('sale_type', 'walk-in')
            ->whereDate('sold_at', Carbon::today())
            ->sum('total_amount');
        
        $invoiceSales = PharmacySale::where('sale_type', 'invoice')
            ->whereDate('sold_at', Carbon::today())
            ->sum('total_amount');

        // Recent sales
        $recentSales = PharmacySale::with(['prescription.patient', 'patient', 'pharmacist', 'medicine.category'])
            ->latest('sold_at')
            ->take(10)
            ->get();

        // Purchase & Inventory Statistics
        $totalMedicines = Medicine::count();
        $totalInStock = Medicine::sum('stock_quantity');
        $lowStockCount = Medicine::whereColumn('stock_quantity', '<=', 'min_stock_level')->count();
        
        $dailyPurchaseCost = \App\Models\MedicinePurchase::getDailyCost();
        $monthlyPurchaseCost = \App\Models\MedicinePurchase::getMonthlyCost();
        $yearlyPurchaseCost = \App\Models\MedicinePurchase::getYearlyCost();
        $totalPurchaseCost = \App\Models\MedicinePurchase::getTotalCost();
        
        // Calculate inventory value (stock quantity × selling price)
        $inventoryValue = Medicine::sum(DB::raw('stock_quantity * unit_price'));
        
        // Recent purchases
        $recentPurchases = \App\Models\MedicinePurchase::with(['medicine', 'supplier', 'addedBy'])
            ->latest('purchase_date')
            ->take(5)
            ->get();
        
        // Supplier count
        $totalSuppliers = Supplier::count();
        $activeSuppliers = Supplier::active()->count();

        return view('pharmacist.dashboard', compact(
            'pendingPrescriptions',
            'pendingCount',
            'completedToday',
            'dailySales',
            'monthlySales',
            'yearlySales',
            'dailyTransactions',
            'monthlyTransactions',
            'yearlyTransactions',
            'recentSales',
            'totalMedicines',
            'totalInStock',
            'lowStockCount',
            'dailyPurchaseCost',
            'monthlyPurchaseCost',
            'yearlyPurchaseCost',
            'totalPurchaseCost',
            'inventoryValue',
            'recentPurchases',
            'totalSuppliers',
            'activeSuppliers',
            // Pharmacy & Supermarket Sales
            'pharmacyDailySales',
            'pharmacyMonthlySales',
            'pharmacyTotalSales',
            'pharmacyDailyCount',
            'supermarketDailySales',
            'supermarketMonthlySales',
            'supermarketTotalSales',
            'supermarketDailyCount',
            // Sales by Type
            'prescriptionSales',
            'walkInSales',
            'invoiceSales'
        ));
    }

    /**
     * List all prescriptions with filters
     */
    public function prescriptions(Request $request)
    {
        $prescriptions = $this->buildPrescriptionsQuery($request)
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $statusOptions = Prescription::getStatusOptions();

        return view('pharmacist.prescriptions', compact('prescriptions', 'statusOptions'));
    }

    /**
     * Export filtered prescriptions list to PDF.
     */
    public function exportPrescriptionsPDF(Request $request)
    {
        $prescriptions = $this->buildPrescriptionsQuery($request)->latest()->get();

        $filters = [
            'status' => $request->input('status'),
            'search' => $request->input('search'),
            'from_date' => $request->input('from_date'),
            'to_date' => $request->input('to_date'),
        ];

        $statusSummary = [
            'total' => $prescriptions->count(),
            'pending' => $prescriptions->where('status', 'Pending')->count(),
            'completed' => $prescriptions->where('status', 'Completed')->count(),
        ];

        $statusOptions = Prescription::getStatusOptions();

        $pdf = Pdf::loadView('pharmacist.prescriptions-pdf', compact(
            'prescriptions',
            'filters',
            'statusSummary',
            'statusOptions'
        ))->setPaper('a4', 'landscape');

        $filename = 'prescriptions-' . now()->format('Y-m-d') . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Prescription>
     */
    protected function buildPrescriptionsQuery(Request $request)
    {
        $query = Prescription::with(['patient', 'doctor', 'completedBy']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->orderByRaw("FIELD(status, 'Pending', 'Completed', 'Cancelled')");
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient', function ($patientQuery) use ($search) {
                    $patientQuery->where('first_name', 'LIKE', "%{$search}%")
                        ->orWhere('last_name', 'LIKE', "%{$search}%");
                })
                    ->orWhere('diagnosis', 'LIKE', "%{$search}%")
                    ->orWhere('id', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        return $query;
    }

    /**
     * Show prescription completion form
     */
    public function showCompletionForm(Prescription $prescription)
    {
        if ($prescription->status !== 'Pending') {
            return redirect()->route('pharmacist.prescriptions')
                ->with('error', 'This prescription has already been processed.');
        }

        $prescription->load(['patient', 'doctor']);
        
        $inventoryCatalog = Medicine::with(['typeOfMedicine', 'category'])
            ->orderBy('name')
            ->get();

        // Get available medicines from inventory for matching (in stock only)
        $availableMedicines = $inventoryCatalog
            ->where('stock_quantity', '>', 0)
            ->values();

        // Get active financial accounts for payment selection (only Bank and Cash accounts)
        $financialAccounts = FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        $this->enrichMedicinesDataWithInventorySuggestions($prescription, $availableMedicines, null);

        $prescriptionInventoryAlerts = $this->buildPrescriptionInventoryAlerts(
            $prescription->medicines_data ?? [],
            $inventoryCatalog
        );

        return view('pharmacist.complete-prescription', compact(
            'prescription',
            'availableMedicines',
            'financialAccounts',
            'prescriptionInventoryAlerts'
        ));
    }

    /**
     * Prefill prescription sale rows from doctor names → inventory IDs and catalog unit price when missing.
     *
     * @param  Collection<int, Medicine>  $availableMedicines
     * @param  array<int, array>|null  $fallbackDoctorLines  keyed by row index when invoice rows replaced names (edit mode)
     */
    protected function enrichMedicinesWithValuationCosts(Collection $medicines, ?Carbon $asOfDate = null): void
    {
        $asOfDate = $asOfDate ?? now();
        $valuationService = new InventoryValuationService();

        foreach ($medicines as $medicine) {
            $costs = $valuationService->resolveMedicineStockCost($medicine, $asOfDate);
            $medicine->inventory_unit_cost = $costs['unit_cost'];
            $medicine->inventory_total_cost = $costs['total_cost'];
        }
    }

    protected function enrichMedicinesDataWithInventorySuggestions(
        Prescription $prescription,
        Collection $availableMedicines,
        ?array $fallbackDoctorLines,
        bool $autoSelectMedicineId = false
    ): void {
        $rows = $prescription->medicines_data ?? null;
        if (! is_array($rows) || $rows === []) {
            return;
        }

        foreach ($rows as $i => &$row) {
            if (! is_array($row)) {
                continue;
            }
            $docRow = (is_array($fallbackDoctorLines) && isset($fallbackDoctorLines[$i]))
                ? $fallbackDoctorLines[$i]
                : $row;

            $matched = null;
            $medicineId = $row['medicine_id'] ?? null;
            if (($medicineId === null || $medicineId === '') && $autoSelectMedicineId) {
                $matched = $this->matchInventoryMedicineForPrescriptionLine(
                    (string) ($docRow['name'] ?? ''),
                    isset($docRow['type_name']) ? (string) $docRow['type_name'] : null,
                    $availableMedicines
                );
                if ($matched !== null) {
                    $row['medicine_id'] = $matched->id;
                    $medicineId = $matched->id;
                }
            }

            $unitNeedsFill = ! array_key_exists('unit_price', $row)
                || $row['unit_price'] === null
                || $row['unit_price'] === '';

            if ($unitNeedsFill) {
                $inv = null;
                if ($medicineId !== null && $medicineId !== '') {
                    $inv = $availableMedicines->firstWhere('id', (int) $medicineId);
                }
                if ($inv === null) {
                    $matched ??= $this->matchInventoryMedicineForPrescriptionLine(
                        (string) ($docRow['name'] ?? ''),
                        isset($docRow['type_name']) ? (string) $docRow['type_name'] : null,
                        $availableMedicines
                    );
                    $inv = $matched;
                }
                $row['unit_price'] = $inv ? (float) $inv->unit_price : ($row['unit_price'] ?? 0);
            }
        }
        unset($row);

        $prescription->medicines_data = $rows;
    }

    /**
     * Match doctor free-text medicine + optional type against inventory list.
     *
     * @param  Collection<int, Medicine>  $availableMedicines
     */
    protected function matchInventoryMedicineForPrescriptionLine(
        string $prescribedName,
        ?string $prescribedTypeName,
        Collection $availableMedicines
    ): ?Medicine {
        $norm = static function (?string $s): string {
            $s = trim((string) $s);
            $s = preg_replace('/\s+/u', ' ', $s);

            return strtolower($s);
        };

        $target = $norm($prescribedName);
        if ($target === '') {
            return null;
        }

        $typeNorm = $norm($prescribedTypeName);
        $candidates = [];

        foreach ($availableMedicines as $medicine) {
            $mName = $norm($medicine->name);
            $mGen = $norm($medicine->generic_name ?? '');
            $mType = $norm(optional($medicine->typeOfMedicine)->type_name ?? '');

            $best = 0;
            if ($mName === $target) {
                $best = 100;
            }
            if ($mGen !== '' && $mGen === $target) {
                $best = max($best, 96);
            }
            if ($mName !== '' && (str_contains($mName, $target) || str_contains($target, $mName))) {
                $best = max($best, 86);
            }
            if ($mGen !== '' && (str_contains($mGen, $target) || str_contains($target, $mGen))) {
                $best = max($best, 84);
            }

            $pctName = 0.0;
            if ($mName !== '') {
                similar_text($mName, $target, $pctName);
                if ($pctName >= 76.0) {
                    $best = max($best, (int) floor($pctName));
                }
            }
            $pctGen = 0.0;
            if ($mGen !== '') {
                similar_text($mGen, $target, $pctGen);
                if ($pctGen >= 76.0) {
                    $best = max($best, (int) floor($pctGen) - 2);
                }
            }

            if ($best < 76) {
                continue;
            }

            // Only use medicine type to break ties — never block a strong name match.
            if ($best < 96 && $typeNorm !== '' && $mType !== '' && ! $this->prescriptionTypesCompatible($typeNorm, $mType)) {
                continue;
            }

            $rank = $best;
            if ($typeNorm !== '' && $mType !== '' && $this->prescriptionTypesCompatible($typeNorm, $mType)) {
                $rank += 8;
            }

            $candidates[] = ['medicine' => $medicine, 'score' => $rank, 'nameScore' => $best];
        }

        if ($candidates === []) {
            return null;
        }

        usort($candidates, function (array $a, array $b): int {
            if ($b['score'] !== $a['score']) {
                return $b['score'] <=> $a['score'];
            }

            return $b['nameScore'] <=> $a['nameScore'];
        });

        return $candidates[0]['medicine'];
    }

    protected function prescriptionTypesCompatible(string $prescribedType, string $inventoryType): bool
    {
        if ($prescribedType === '' || $inventoryType === '') {
            return true;
        }

        if ($prescribedType === $inventoryType
            || str_contains($inventoryType, $prescribedType)
            || str_contains($prescribedType, $inventoryType)) {
            return true;
        }

        $similarity = 0.0;
        similar_text($prescribedType, $inventoryType, $similarity);

        return $similarity >= 75.0;
    }

    /**
     * @param  array<int, array<string, mixed>>  $prescriptionRows
     * @param  Collection<int, Medicine>  $inventoryCatalog
     * @return array<int, array{status: string, message: string, medicine_id: int|null, stock: int|null}>
     */
    protected function buildPrescriptionInventoryAlerts(
        array $prescriptionRows,
        Collection $inventoryCatalog,
        ?array $doctorRows = null
    ): array {
        $alerts = [];

        foreach ($prescriptionRows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = (string) ($row['name'] ?? '');
            $type = isset($row['type_name']) ? (string) $row['type_name'] : null;

            if (is_array($doctorRows) && isset($doctorRows[$index]) && is_array($doctorRows[$index])) {
                $name = (string) ($doctorRows[$index]['name'] ?? $name);
                $type = isset($doctorRows[$index]['type_name'])
                    ? (string) $doctorRows[$index]['type_name']
                    : $type;
            }

            $alerts[$index] = $this->resolvePrescriptionInventoryStatus(
                $name,
                $type,
                $inventoryCatalog
            );
        }

        return $alerts;
    }

    /**
     * @param  Collection<int, Medicine>  $inventoryCatalog
     * @return array{status: string, message: string, medicine_id: int|null, stock: int|null}
     */
    protected function resolvePrescriptionInventoryStatus(
        string $prescribedName,
        ?string $prescribedType,
        Collection $inventoryCatalog
    ): array {
        $displayName = trim($prescribedName) !== '' ? trim($prescribedName) : 'Prescribed medicine';
        $typeLabel = trim((string) $prescribedType);
        $prescribedLabel = $typeLabel !== '' ? "{$displayName} ({$typeLabel})" : $displayName;

        $matched = $this->matchInventoryMedicineForPrescriptionLine(
            $prescribedName,
            $prescribedType,
            $inventoryCatalog
        );

        if ($matched === null) {
            return [
                'status' => 'not_found',
                'message' => "\"{$prescribedLabel}\" is not in pharmacy inventory. Add stock or choose a substitute below.",
                'medicine_id' => null,
                'stock' => null,
            ];
        }

        $stock = (int) $matched->stock_quantity;
        if ($stock <= 0) {
            return [
                'status' => 'out_of_stock',
                'message' => "\"{$matched->name}\" is in inventory but stock is empty (0). Restock before dispensing.",
                'medicine_id' => (int) $matched->id,
                'stock' => 0,
            ];
        }

        return [
            'status' => 'available',
            'message' => '',
            'medicine_id' => (int) $matched->id,
            'stock' => $stock,
        ];
    }

    /**
     * Show pharmacy edit form for an already processed prescription.
     */
    public function editPrescriptionForm(Prescription $prescription)
    {
        $prescription->load(['patient', 'doctor']);

        $existingInvoice = PharmacyInvoice::where('sale_type', 'prescription')
            ->where('prescription_id', $prescription->id)
            ->latest('id')
            ->first();

        if (!$existingInvoice) {
            return redirect()->route('prescriptions.show', $prescription)
                ->with('error', 'No pharmacy invoice found for this prescription to edit.');
        }

        $invoiceMedicineIds = collect($existingInvoice->items ?? [])
            ->pluck('medicine_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $inventoryCatalog = Medicine::with(['typeOfMedicine', 'category'])
            ->orderBy('name')
            ->get();

        $availableMedicines = $inventoryCatalog
            ->filter(function (Medicine $medicine) use ($invoiceMedicineIds) {
                return (int) $medicine->stock_quantity > 0
                    || in_array((int) $medicine->id, $invoiceMedicineIds, true);
            })
            ->values();

        $financialAccounts = FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        $doctorPrescribedMedicines = is_array($prescription->medicines_data) ? $prescription->medicines_data : [];

        // Pre-fill form rows from existing invoice items.
        $prescription->medicines_data = collect($existingInvoice->items ?? [])->map(function ($item) {
            return [
                'name' => $item['medicine_name'] ?? '',
                'quantity' => (int) ($item['quantity'] ?? 1),
                'dosage' => $item['dosage'] ?? '',
                'frequency' => $item['frequency'] ?? '',
                'instructions' => $item['instructions'] ?? null,
                'unit_price' => (float) ($item['selling_price'] ?? $item['unit_price'] ?? 0),
                'discount' => (float) ($item['line_discount'] ?? 0),
                'medicine_id' => $item['medicine_id'] ?? null,
                'type_of_medicine_id' => $item['type_of_medicine_id'] ?? null,
                'type_name' => $item['type_name'] ?? null,
            ];
        })->toArray();

        $this->enrichMedicinesDataWithInventorySuggestions($prescription, $availableMedicines, $doctorPrescribedMedicines);

        $prescriptionInventoryAlerts = $this->buildPrescriptionInventoryAlerts(
            is_array($prescription->medicines_data) ? $prescription->medicines_data : [],
            $inventoryCatalog,
            $doctorPrescribedMedicines
        );

        $isEditMode = true;

        return view('pharmacist.complete-prescription', compact(
            'prescription',
            'doctorPrescribedMedicines',
            'availableMedicines',
            'financialAccounts',
            'existingInvoice',
            'isEditMode',
            'prescriptionInventoryAlerts'
        ));
    }

    /**
     * Complete prescription and record sales
     */
    public function completePrescription(Request $request, Prescription $prescription)
    {
        if ($prescription->status !== 'Pending') {
            return redirect()->route('pharmacist.prescriptions')
                ->with('error', 'This prescription has already been processed.');
        }

        // Validate payment method first
        $paymentMethod = $request->input('payment_method');

        $validated = $request->validate([
            'sales' => 'required|array|min:1',
            'sales.*.medicine_id' => 'required|exists:medicines,id',
            'sales.*.quantity' => 'required|integer|min:1',
            'sales.*.unit_price' => 'required|numeric|min:0',
            'sales.*.discount' => 'nullable|numeric|min:0',
            'sales.*.notes' => 'nullable|string',
            'payment_method' => 'required|in:direct_payment,invoice',
            'discount' => 'nullable|numeric|min:0',
        ]);

        // Conditionally validate financial account and payment fields based on payment method
        if ($paymentMethod === 'direct_payment') {
            $additionalValidation = $request->validate([
                'financial_account_id' => 'required|exists:financial_accounts,id',
                'payment_amount' => 'required|numeric|min:0',
                'payment_status' => 'required|in:paid,partially_paid',
            ]);
            $validated = array_merge($validated, $additionalValidation);
        } else {
            // For invoice, financial_account_id should be null/not provided
            // Don't validate these fields for invoice payment method
            $validated['financial_account_id'] = null;
            $validated['payment_amount'] = null;
            $validated['payment_status'] = null;
        }

        try {
            DB::beginTransaction();

            $totalAmount = 0;
            $items = [];

            // Aggregate requested quantities per inventory medicine to prevent overselling
            // when the same medicine appears in multiple rows.
            $requestedByMedicine = [];
            foreach ($validated['sales'] as $saleRow) {
                $medicineId = (int) $saleRow['medicine_id'];
                $requestedByMedicine[$medicineId] = ($requestedByMedicine[$medicineId] ?? 0) + (int) $saleRow['quantity'];
            }
            foreach ($requestedByMedicine as $medicineId => $requestedQty) {
                $medicine = Medicine::find($medicineId);
                if ($medicine && (int) $medicine->stock_quantity < (int) $requestedQty) {
                    DB::rollBack();
                    return back()->withErrors([
                        'sales' => "Insufficient stock for {$medicine->name}. Available: {$medicine->stock_quantity}, Requested: {$requestedQty}"
                    ])->withInput();
                }
            }

            // Process sales and calculate total
            foreach ($validated['sales'] as $sale) {
                $grossSaleAmount = $sale['quantity'] * $sale['unit_price'];
                $lineDiscount = (float) ($sale['discount'] ?? 0);
                $saleAmount = max(0, $grossSaleAmount - $lineDiscount);
                $totalAmount += $saleAmount;

                $medicine = Medicine::with('typeOfMedicine')->find($sale['medicine_id']);
                if ($medicine && (int) $medicine->stock_quantity < (int) $sale['quantity']) {
                    DB::rollBack();
                    return back()->withErrors([
                        'sales' => "Insufficient stock for {$medicine->name}. Available: {$medicine->stock_quantity}"
                    ])->withInput();
                }

                $typeId = $medicine?->type_of_medicine_id;
                $typeName = optional($medicine?->typeOfMedicine)->type_name;

                $items[] = [
                    'medicine_id' => $sale['medicine_id'],
                    'medicine_name' => $medicine->name,
                    'type_of_medicine_id' => $typeId,
                    'type_name' => $typeName,
                    'quantity' => $sale['quantity'],
                    'selling_price' => $sale['unit_price'],
                    'unit_price' => $sale['unit_price'],
                    'line_discount' => $lineDiscount,
                    'gross_total' => $grossSaleAmount,
                    'total_cost' => $saleAmount,
                    'total' => $saleAmount,
                ];
            }

            $patient = $prescription->patient;
            
            // Apply discount for both payment methods (direct payment and invoice).
            $discount = (float) ($validated['discount'] ?? 0);
            
            // Calculate grand total after discount
            $grandTotal = max(0, $totalAmount - $discount);
            
            // Determine payment status and amount based on payment method
            if ($paymentMethod === 'direct_payment') {
                $paymentAmount = (float) ($validated['payment_amount'] ?? $grandTotal);
                $paymentStatus = $validated['payment_status'] ?? ($paymentAmount >= $grandTotal ? 'paid' : 'partially_paid');

                if ($paymentStatus === 'partially_paid') {
                    if ($paymentAmount <= 0 || $paymentAmount >= $grandTotal - 0.001) {
                        DB::rollBack();

                        return back()->withErrors([
                            'payment_amount' => 'Partial payment must be greater than $0.00 and less than subtotal ($' . number_format($grandTotal, 2) . ').',
                        ])->withInput();
                    }
                } elseif ($paymentAmount > $grandTotal + 0.001) {
                    DB::rollBack();

                    return back()->withErrors([
                        'payment_amount' => 'Payment amount cannot exceed subtotal ($' . number_format($grandTotal, 2) . ').',
                    ])->withInput();
                }

                $amountPaid = $paymentAmount;
                $balance = max(0, $grandTotal - $paymentAmount);
            } else {
                // Invoice - no payment received yet
                $paymentStatus = 'unpaid';
                $amountPaid = 0;
                $balance = $grandTotal;
            }

            // Create invoice
            $invoice = PharmacyInvoice::create([
                'sale_type' => 'prescription',
                'prescription_id' => $prescription->id,
                'patient_id' => $prescription->patient_id,
                'customer_name' => $patient->first_name . ' ' . $patient->last_name,
                'items' => $items,
                'subtotal' => $totalAmount,
                'tax' => 0,
                'discount' => $discount,
                'grand_total' => $grandTotal,
                'amount_paid' => $amountPaid,
                'balance' => $balance,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentMethod === 'direct_payment' ? 'cash' : null,
                'financial_account_id' => $paymentMethod === 'direct_payment' ? $validated['financial_account_id'] : null,
                'pharmacist_id' => Auth::id(),
                'invoice_date' => now(),
            ]);

            // If direct payment, process payment and update account
            if ($paymentMethod === 'direct_payment' && $amountPaid > 0) {
                // Create payment record with discount
                $payment = $invoice->payments()->create([
                    'amount_paid' => $amountPaid,
                    'discount' => $discount,
                    'remaining_balance' => $balance,
                    'payment_method' => 'cash',
                    'received_by' => Auth::id(),
                    'payment_date' => now(),
                ]);

                // Update financial account balance
                $financialAccount = FinancialAccount::findOrFail($validated['financial_account_id']);
                $previousBalance = $financialAccount->current_balance;
                $newBalance = $previousBalance + $amountPaid;
                
                $financialAccount->update([
                    'current_balance' => $newBalance,
                ]);

                // Create financial transaction record with full traceability
                FinancialTransaction::create([
                    'financial_account_id' => $financialAccount->id,
                    'transaction_type' => 'income',
                    'source_type' => 'App\\Models\\PharmacyInvoice',
                    'source_id' => $invoice->id,
                    'amount' => $amountPaid,
                    'previous_balance' => $previousBalance,
                    'new_balance' => $newBalance,
                    'payment_method' => 'cash',
                    'description' => "Prescription sale #{$prescription->id} - {$patient->first_name} {$patient->last_name}",
                    'notes' => "Direct Payment | Prescription ID: {$prescription->id} | Invoice: {$invoice->invoice_number} | Processed by: " . Auth::user()->name,
                    'patient_id' => $patient->id,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => now(),
                ]);
            }

            // Create sales records and update stock
            $valuationService = new \App\Services\InventoryValuationService();
            
            foreach ($validated['sales'] as $index => $sale) {
                $grossSaleAmount = $sale['quantity'] * $sale['unit_price'];
                $lineDiscount = (float) ($sale['discount'] ?? 0);
                $saleAmount = max(0, $grossSaleAmount - $lineDiscount);

                $medicine = Medicine::find($sale['medicine_id']);

                // Calculate purchase price using inventory valuation method with detailed breakdown
                $purchasePrice = 0;
                $totalCost = 0;
                $cogsBreakdown = null;

                if ($medicine) {
                    $cogsResult = $valuationService->calculateCostOfGoodsSoldWithBreakdown(
                        $medicine->id,
                        $sale['quantity'],
                        now()
                    );
                    $totalCost = $cogsResult['total_cost'];
                    $cogsBreakdown = $cogsResult['breakdown'];
                    $purchasePrice = $sale['quantity'] > 0 ? ($totalCost / $sale['quantity']) : 0;
                }

                $pharmacySale = PharmacySale::create([
                    'sale_type' => 'prescription',
                    'prescription_id' => $prescription->id,
                    'patient_id' => $prescription->patient_id,
                    'invoice_id' => $invoice->id,
                    'pharmacist_id' => Auth::id(),
                    'medicine_id' => $sale['medicine_id'],
                    'type_of_medicine_id' => $medicine?->type_of_medicine_id,
                    'medicine_name' => $medicine->name,
                    'quantity' => $sale['quantity'],
                    'unit_price' => $sale['unit_price'],
                    'purchase_price' => $purchasePrice,
                    'total_amount' => $saleAmount,
                    'total_cost' => $totalCost,
                    'profit' => $saleAmount - $totalCost,
                    'cogs_breakdown' => $cogsBreakdown,
                    'financial_account_id' => $paymentMethod === 'direct_payment' ? $validated['financial_account_id'] : null,
                    'notes' => $sale['notes'] ?? null,
                    'sold_at' => now(),
                ]);

                PharmacyTransaction::create([
                    'medicine_id' => $medicine->id,
                    'transaction_type' => 'OUT',
                    'batch_number' => $medicine->batch_no ?? null,
                    'quantity' => $sale['quantity'],
                    'unit_price' => $sale['unit_price'],
                    'total_amount' => $saleAmount,
                    'created_by' => Auth::id(),
                    'transaction_date' => now(),
                    'notes' => "Prescription #{$prescription->id} - Sale Type: " . ($paymentMethod === 'direct_payment' ? 'Direct Payment' : 'Invoice') . " - Patient: {$patient->first_name} {$patient->last_name}",
                ]);

                $medicine->updateStock($sale['quantity'], 'OUT');
            }

            if ($paymentMethod === 'invoice') {
                app(\App\Services\ServiceAccountingLinkService::class)->syncPharmacyInvoiceJournalFromSales($invoice->fresh(['sales']));
            }

            // Mark prescription as completed
            $prescription->update([
                'status' => 'Completed',
                'completed_by' => Auth::id(),
                'completed_at' => now(),
            ]);

            app(\App\Services\AppointmentStatusService::class)
                ->tryMarkCompletedFromConsultation($prescription->appointment_id);

            DB::commit();

            $successMessage = "Prescription completed successfully! ";
            if ($paymentMethod === 'direct_payment') {
                $successMessage .= "Payment of $" . number_format($amountPaid, 2) . " received. ";
                if ($balance > 0) {
                    $successMessage .= "Remaining balance: $" . number_format($balance, 2);
                }
            } else {
                $successMessage .= "Invoice created. Total: $" . number_format($totalAmount, 2);
            }

            return redirect()->route('pharmacist.invoice', $invoice)
                ->with('success', $successMessage);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to complete prescription: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Update an existing pharmacy prescription invoice from edit form.
     */
    public function updatePrescriptionSale(Request $request, Prescription $prescription)
    {
        $existingInvoice = PharmacyInvoice::where('sale_type', 'prescription')
            ->where('prescription_id', $prescription->id)
            ->latest('id')
            ->first();

        if (!$existingInvoice) {
            return redirect()->route('prescriptions.show', $prescription)
                ->with('error', 'No pharmacy invoice found for this prescription.');
        }

        $paymentMethod = $request->input('payment_method');

        $validated = $request->validate([
            'sales' => 'required|array|min:1',
            'sales.*.medicine_id' => 'required|exists:medicines,id',
            'sales.*.quantity' => 'required|integer|min:1',
            'sales.*.unit_price' => 'required|numeric|min:0',
            'sales.*.discount' => 'nullable|numeric|min:0',
            'sales.*.notes' => 'nullable|string',
            'payment_method' => 'required|in:direct_payment,invoice',
            'discount' => 'nullable|numeric|min:0',
        ]);

        if ($paymentMethod === 'direct_payment') {
            $additionalValidation = $request->validate([
                'financial_account_id' => 'required|exists:financial_accounts,id',
                'payment_amount' => 'required|numeric|min:0',
                'payment_status' => 'required|in:paid,partially_paid',
            ]);
            $validated = array_merge($validated, $additionalValidation);
        } else {
            $validated['financial_account_id'] = null;
            $validated['payment_amount'] = null;
            $validated['payment_status'] = null;
        }

        $prescription->loadMissing(['patient']);
        $existingInvoice->loadMissing(['patient']);

        DB::beginTransaction();
        try {
            $totalAmount = 0;
            $items = [];

            // Aggregate requested quantities per inventory medicine to prevent overselling
            // when the same medicine appears in multiple rows.
            $requestedByMedicine = [];
            foreach ($validated['sales'] as $saleRow) {
                $medicineId = (int) $saleRow['medicine_id'];
                $requestedByMedicine[$medicineId] = ($requestedByMedicine[$medicineId] ?? 0) + (int) $saleRow['quantity'];
            }
            foreach ($requestedByMedicine as $medicineId => $requestedQty) {
                $medicine = Medicine::find($medicineId);
                if ($medicine && (int) $medicine->stock_quantity < (int) $requestedQty) {
                    DB::rollBack();
                    return back()->withErrors([
                        'sales' => "Insufficient stock for {$medicine->name}. Available: {$medicine->stock_quantity}, Requested: {$requestedQty}"
                    ])->withInput();
                }
            }

            foreach ($validated['sales'] as $sale) {
                $grossSaleAmount = $sale['quantity'] * $sale['unit_price'];
                $lineDiscount = (float) ($sale['discount'] ?? 0);
                $saleAmount = max(0, $grossSaleAmount - $lineDiscount);
                $totalAmount += $saleAmount;

                $medicine = Medicine::with('typeOfMedicine')->find($sale['medicine_id']);

                $items[] = [
                    'medicine_id' => $sale['medicine_id'],
                    'medicine_name' => $medicine->name,
                    'type_of_medicine_id' => $medicine->type_of_medicine_id,
                    'type_name' => optional($medicine->typeOfMedicine)->type_name,
                    'quantity' => $sale['quantity'],
                    'selling_price' => $sale['unit_price'],
                    'unit_price' => $sale['unit_price'],
                    'line_discount' => $lineDiscount,
                    'gross_total' => $grossSaleAmount,
                    'total_cost' => $saleAmount,
                    'total' => $saleAmount,
                ];
            }

            $discount = (float) ($validated['discount'] ?? 0);
            $grandTotal = max(0, $totalAmount - $discount);

            if ($paymentMethod === 'direct_payment') {
                $paymentAmount = (float) ($validated['payment_amount'] ?? $grandTotal);
                $paymentStatus = $validated['payment_status'] ?? ($paymentAmount >= $grandTotal ? 'paid' : 'partially_paid');

                if ($paymentStatus === 'partially_paid') {
                    if ($paymentAmount <= 0 || $paymentAmount >= $grandTotal - 0.001) {
                        DB::rollBack();

                        return back()->withErrors([
                            'payment_amount' => 'Partial payment must be greater than $0.00 and less than subtotal ($' . number_format($grandTotal, 2) . ').',
                        ])->withInput();
                    }
                } elseif ($paymentAmount > $grandTotal + 0.001) {
                    DB::rollBack();

                    return back()->withErrors([
                        'payment_amount' => 'Payment amount cannot exceed subtotal ($' . number_format($grandTotal, 2) . ').',
                    ])->withInput();
                }

                $amountPaid = $paymentAmount;
                $balance = max(0, $grandTotal - $paymentAmount);
            } else {
                $paymentStatus = 'unpaid';
                $amountPaid = 0;
                $balance = $grandTotal;
            }

            // Reverse ledger impact from any earlier direct payments tied to this invoice, then rebuild from new choice.
            $priorIncomeTxns = FinancialTransaction::query()
                ->where('source_type', PharmacyInvoice::class)
                ->where('source_id', $existingInvoice->id)
                ->where('transaction_type', 'income')
                ->get();

            foreach ($priorIncomeTxns as $txn) {
                $acct = FinancialAccount::query()->find($txn->financial_account_id);
                if ($acct !== null) {
                    $acct->current_balance = (float) $acct->current_balance - (float) $txn->amount;
                    $acct->save();
                }
                $txn->delete();
            }

            $existingInvoice->payments()->delete();

            $existingInvoice->update([
                'items' => $items,
                'subtotal' => $totalAmount,
                'tax' => 0,
                'discount' => $discount,
                'grand_total' => $grandTotal,
                'amount_paid' => $amountPaid,
                'balance' => $balance,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentMethod === 'direct_payment' ? 'cash' : null,
                'financial_account_id' => $paymentMethod === 'direct_payment' ? $validated['financial_account_id'] : null,
            ]);

            $patientRecord = $prescription->patient ?? $existingInvoice->patient;

            if ($paymentMethod === 'direct_payment' && $amountPaid > 0) {
                $existingInvoice->payments()->create([
                    'amount_paid' => $amountPaid,
                    'discount' => $discount,
                    'remaining_balance' => $balance,
                    'payment_method' => 'cash',
                    'received_by' => Auth::id(),
                    'payment_date' => now(),
                ]);

                $financialAccount = FinancialAccount::query()->findOrFail($validated['financial_account_id']);
                $previousBalance = (float) $financialAccount->current_balance;
                $newBalance = $previousBalance + (float) $amountPaid;

                $financialAccount->update([
                    'current_balance' => $newBalance,
                ]);

                $patientLabel = $patientRecord
                    ? "{$patientRecord->first_name} {$patientRecord->last_name}"
                    : ($existingInvoice->customer_name ?: 'Patient');

                FinancialTransaction::create([
                    'financial_account_id' => $financialAccount->id,
                    'transaction_type' => 'income',
                    'source_type' => PharmacyInvoice::class,
                    'source_id' => $existingInvoice->id,
                    'amount' => $amountPaid,
                    'previous_balance' => $previousBalance,
                    'new_balance' => $newBalance,
                    'payment_method' => 'cash',
                    'description' => "Prescription sale #{$prescription->id} (updated) — {$patientLabel}",
                    'notes' => 'Direct Payment (prescription edit) | Invoice: '.$existingInvoice->invoice_number.' | By: '.Auth::user()->name,
                    'patient_id' => $existingInvoice->patient_id,
                    'created_by' => Auth::id(),
                    'status' => 'completed',
                    'transaction_date' => now(),
                ]);
            }

            PharmacySale::query()
                ->where('invoice_id', $existingInvoice->id)
                ->update([
                    'financial_account_id' => $paymentMethod === 'direct_payment' ? $validated['financial_account_id'] ?? null : null,
                ]);

            DB::commit();

            return redirect()->route('prescriptions.show', $prescription)
                ->with('success', '✅ Pharmacy prescription sale updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to update prescription sale: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Sales Report
     */
    public function salesReport(Request $request)
    {
        $year = $request->input('year', Carbon::now()->year);
        $month = $request->input('month');
        $search = $request->input('search');
        $saleType = $request->input('sale_type');
        $category = $request->input('category');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = PharmacySale::with(['prescription.patient', 'patient', 'pharmacist', 'medicine.category', 'invoice.financialAccount', 'invoice.payments', 'financialAccount', 'returns', 'serviceAccountingLinks.accountingTransaction']);

        // Filter by date range if provided (takes priority over year/month)
        if ($fromDate && $toDate) {
            $query->whereBetween('sold_at', [
                Carbon::parse($fromDate)->startOfDay(),
                Carbon::parse($toDate)->endOfDay()
            ]);
        } else {
            // Filter by year
            $query->whereYear('sold_at', $year);

            // Filter by month if provided
            if ($month) {
                $query->whereMonth('sold_at', $month);
            }
        }

        // Filter by sale type
        if ($saleType) {
            $query->where('sale_type', $saleType);
        }

        // Filter by category (Pharmacy or Supermarket)
        if ($category) {
            $query->whereHas('medicine.category', function($q) use ($category) {
                $q->where('name', $category);
            });
        }

        // Search
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('medicine_name', 'LIKE', "%{$search}%")
                    ->orWhere('customer_name', 'LIKE', "%{$search}%")
                    ->orWhereHas('medicine', function($medicineQuery) use ($search) {
                        $medicineQuery->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('generic_name', 'LIKE', "%{$search}%")
                            ->orWhere('sku', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('patient', function($patientQuery) use ($search) {
                        $patientQuery->where('first_name', 'LIKE', "%{$search}%")
                            ->orWhere('last_name', 'LIKE', "%{$search}%")
                            ->orWhere('phone', 'LIKE', "%{$search}%")
                            ->orWhere('email', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('prescription.patient', function($patientQuery) use ($search) {
                        $patientQuery->where('first_name', 'LIKE', "%{$search}%")
                            ->orWhere('last_name', 'LIKE', "%{$search}%")
                            ->orWhere('phone', 'LIKE', "%{$search}%")
                            ->orWhere('email', 'LIKE', "%{$search}%");
                    });
            });
        }

        $filteredCount = 0;
        $filteredIncome = 0.0;
        if ($fromDate && $toDate) {
            $statsQuery = clone $query;
            $filteredCount = $statsQuery->count();
            $filteredIncome = $statsQuery
                ->with(['invoice.payments', 'returns'])
                ->get()
                ->sum(fn ($sale) => PharmacySale::calculateNetAmountAfterDiscounts($sale));
        }

        $sales = $query->latest('sold_at')->paginate(20)->withQueryString();

        // Calculate totals
        $dailyTotal = PharmacySale::dailyTotal();
        $monthlyTotal = PharmacySale::monthlyTotal($year, $month);
        $yearlyTotal = PharmacySale::yearlyTotal($year);

        $dailyCount = PharmacySale::salesCount('today');
        $monthlyCount = PharmacySale::salesCount('month');
        $yearlyCount = PharmacySale::salesCount('year');
        $categories = \App\Models\MedicineCategory::orderBy('name')->get();

        return view('pharmacist.sales-report', compact(
            'sales',
            'year',
            'month',
            'search',
            'saleType',
            'category',
            'fromDate',
            'toDate',
            'dailyTotal',
            'monthlyTotal',
            'yearlyTotal',
            'dailyCount',
            'monthlyCount',
            'yearlyCount',
            'categories',
            'filteredCount',
            'filteredIncome',
        ));
    }

    /**
     * Export Sales Report to PDF
     */
    /**
     * Profit Report
     */
    public function profitReport(Request $request)
    {
        $fromDate = $request->input('from_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $toDate = $request->input('to_date', Carbon::now()->format('Y-m-d'));
        $search = $request->input('search', '');
        $category = $request->input('category', '');
        $categories = \App\Models\MedicineCategory::orderBy('name')->get();

        $fromDateTime = Carbon::parse($fromDate)->startOfDay();
        $toDateTime = Carbon::parse($toDate)->endOfDay();

        // Build base query for sales in the date range
        $baseQuery = PharmacySale::whereBetween('sold_at', [$fromDateTime, $toDateTime])
            ->with('medicine');
        
        // Apply search filter if provided
        if (!empty($search)) {
            $baseQuery->whereHas('medicine', function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%");
            });
        }

        if (!empty($category)) {
            $baseQuery->whereHas('medicine.category', function ($q) use ($category) {
                $q->where('name', $category);
            });
        }
        
        // Get all sales for calculations (not paginated) - use same query
        $allSales = (clone $baseQuery)->get();
        
        // Paginate sales for display in table
        $sales = $baseQuery->orderBy('sold_at', 'desc')->paginate(50);
        
        // Calculate NET revenue and cost after returns
        $grossRevenue = $allSales->sum('total_amount');
        $totalDiscount = $allSales->sum(function ($sale) {
            return floatval($sale->discount ?? 0);
        });
        
        // Get returns for the sales in date range
        $saleIds = $allSales->pluck('id');
        $returns = PharmacyReturn::whereIn('pharmacy_sale_id', $saleIds)->get();
        $returnsAmount = $returns->sum('total_amount');
        $returnsCost = $returns->sum('total_cost'); // Cost of returned items
        
        // Calculate NET values
        $totalRevenue = $grossRevenue - $returnsAmount;

        // CRITICAL: Use STORED total_cost from sales (calculated at sale time using FIFO/LIFO)
        // DO NOT recalculate - this ensures consistency with accounting records
        // COGS was already calculated and stored when the sale occurred
        $grossCost = $allSales->sum(function($sale) {
            // Priority 1: Use stored total_cost (most accurate, calculated at sale time)
            if ($sale->total_cost !== null && $sale->total_cost > 0) {
                return floatval($sale->total_cost);
            }
            // Priority 2: Calculate from stored purchase_price
            elseif ($sale->purchase_price !== null && $sale->purchase_price > 0 && $sale->quantity > 0) {
                return floatval($sale->purchase_price) * floatval($sale->quantity);
            }
            // Priority 3: Fallback to medicine cost (should not happen if sale was processed correctly)
            elseif ($sale->medicine) {
                $purchasePrice = floatval($sale->medicine->cost ?? $sale->medicine->average_purchase_price ?? 0);
                return $purchasePrice * floatval($sale->quantity);
            }
            return 0;
        });
        
        // Subtract cost of returns
        $totalCost = $grossCost - $returnsCost;

        // Calculate profit from NET COGS and NET revenue
        $totalProfit = $totalRevenue - $totalCost;
        
        // Also calculate profit margin
        $profitMargin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;

        $dailyProfit = $this->calculateNetProfitForPeriod(
            Carbon::today()->startOfDay(),
            Carbon::today()->endOfDay()
        );
        $monthlyProfit = $this->calculateNetProfitForPeriod(
            Carbon::now()->startOfMonth(),
            Carbon::now()->endOfMonth()
        );
        $yearlyProfit = $this->calculateNetProfitForPeriod(
            Carbon::now()->startOfYear(),
            Carbon::now()->endOfYear()
        );
        
        $this->attachReturnAggregatesToSales($sales, $returns);

        return view('pharmacist.profit-report', compact(
            'totalRevenue',
            'totalCost',
            'totalProfit',
            'totalDiscount',
            'profitMargin',
            'dailyProfit',
            'monthlyProfit',
            'yearlyProfit',
            'fromDate',
            'toDate',
            'search',
            'category',
            'categories',
            'sales'
        ));
    }

    /**
     * Export Profit Report PDF
     */
    public function exportProfitReportPDF(Request $request)
    {
        $fromDate = $request->input('from_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $toDate = $request->input('to_date', Carbon::now()->format('Y-m-d'));
        $search = $request->input('search', '');
        $category = $request->input('category', '');

        $fromDateTime = Carbon::parse($fromDate)->startOfDay();
        $toDateTime = Carbon::parse($toDate)->endOfDay();

        $query = PharmacySale::whereBetween('sold_at', [$fromDateTime, $toDateTime])
            ->with('medicine.category');

        if (!empty($search)) {
            $query->whereHas('medicine', function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%");
            });
        }

        if (!empty($category)) {
            $query->whereHas('medicine.category', function ($q) use ($category) {
                $q->where('name', $category);
            });
        }

        $sales = $query->get();

        // Calculate NET revenue and cost after returns
        $grossRevenue = $sales->sum('total_amount');
        
        // Get returns for the sales
        $saleIds = $sales->pluck('id');
        $returns = PharmacyReturn::whereIn('pharmacy_sale_id', $saleIds)->get();
        $returnsAmount = $returns->sum('total_amount');
        $returnsCost = $returns->sum('total_cost');
        
        $totalRevenue = $grossRevenue - $returnsAmount;
        
        $grossCost = 0;
        foreach ($sales as $sale) {
            if ($sale->total_cost !== null && $sale->total_cost > 0) {
                $grossCost += $sale->total_cost;
            } elseif ($sale->medicine) {
                $purchasePrice = $sale->medicine->cost ?? $sale->medicine->average_purchase_price ?? 0;
                $grossCost += $purchasePrice * $sale->quantity;
            }
        }
        
        $totalCost = $grossCost - $returnsCost;

        $totalProfit = $totalRevenue - $totalCost;
        $profitMargin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;
        
        $this->attachReturnAggregatesToSales($sales, $returns);

        $pdf = Pdf::loadView('pharmacist.profit-report-pdf', compact(
            'totalRevenue',
            'totalCost',
            'totalProfit',
            'profitMargin',
            'fromDate',
            'toDate',
            'sales'
        ));

        return $pdf->download('profit-report-' . $fromDate . '-to-' . $toDate . '.pdf');
    }

    public function exportSalesPDF(Request $request)
    {
        $year = $request->input('year', Carbon::now()->year);
        $month = $request->input('month');
        $saleType = $request->input('sale_type');

        $query = PharmacySale::with(['prescription.patient', 'pharmacist', 'medicine']);

        // Filter by year
        $query->whereYear('sold_at', $year);

        // Filter by month if provided
        if ($month) {
            $query->whereMonth('sold_at', $month);
        }

        // Filter by sale type
        if ($saleType) {
            $query->where('sale_type', $saleType);
        }

        $sales = $query->latest('sold_at')->get();

        $totalRevenue = $sales->sum('total_amount');
        $totalTransactions = $sales->count();

        $pdf = Pdf::loadView('pharmacist.sales-pdf', compact(
            'sales',
            'year',
            'month',
            'totalRevenue',
            'totalTransactions'
        ))->setPaper('a4', 'landscape');

        $filename = 'pharmacy-sales-report-' . $year . ($month ? '-' . str_pad($month, 2, '0', STR_PAD_LEFT) : '') . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * List unpaid invoice sales
     */
    public function invoiceSalesList(Request $request)
    {
        $query = $this->buildUnpaidInvoiceSalesQuery($request)->with([
            'serviceAccountingLinks.accountingTransaction',
        ]);

        $invoices = $query->orderBy('invoice_date', 'desc')->paginate(20);

        $now = Carbon::now();
        $statsRow = PharmacyInvoice::query()
            ->where('sale_type', 'invoice')
            ->whereIn('payment_status', ['unpaid', 'partial', 'partially_paid'])
            ->selectRaw('COUNT(*) as unpaid_count')
            ->selectRaw('COALESCE(SUM(GREATEST(grand_total - COALESCE(amount_paid, 0), 0)), 0) as total_unpaid')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN MONTH(invoice_date) = ? AND YEAR(invoice_date) = ? THEN GREATEST(grand_total - COALESCE(amount_paid, 0), 0) ELSE 0 END), 0) as monthly_unpaid',
                [$now->month, $now->year]
            )
            ->selectRaw(
                'SUM(CASE WHEN MONTH(invoice_date) = ? AND YEAR(invoice_date) = ? THEN 1 ELSE 0 END) as monthly_count',
                [$now->month, $now->year]
            )
            ->first();

        $totalUnpaid = (float) ($statsRow->total_unpaid ?? 0);
        $unpaidCount = (int) ($statsRow->unpaid_count ?? 0);
        $monthlyUnpaid = (float) ($statsRow->monthly_unpaid ?? 0);
        $monthlyCount = (int) ($statsRow->monthly_count ?? 0);

        $oldestInvoiceDate = PharmacyInvoice::query()
            ->where('sale_type', 'invoice')
            ->whereIn('payment_status', ['unpaid', 'partial', 'partially_paid'])
            ->orderBy('invoice_date', 'asc')
            ->value('invoice_date');

        $oldestDays = $oldestInvoiceDate ? Carbon::parse($oldestInvoiceDate)->diffInDays(now()) : 0;

        $financialAccounts = FinancialAccount::query()
            ->where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get(['id', 'account_name', 'account_type']);

        return view('pharmacist.invoice-sales-list', compact(
            'invoices',
            'totalUnpaid',
            'unpaidCount',
            'monthlyUnpaid',
            'monthlyCount',
            'oldestDays',
            'financialAccounts'
        ));
    }

    /**
     * Export filtered unpaid invoice sales list to PDF.
     */
    public function exportInvoiceSalesPDF(Request $request)
    {
        $invoices = $this->buildUnpaidInvoiceSalesQuery($request)
            ->orderBy('invoice_date', 'desc')
            ->get();

        $totalUnpaid = $invoices->sum(function (PharmacyInvoice $invoice) {
            return max(0, (float) $invoice->grand_total - (float) ($invoice->amount_paid ?? 0));
        });

        $filters = [
            'search' => $request->input('search'),
            'from_date' => $request->input('from_date'),
            'to_date' => $request->input('to_date'),
        ];

        $pdf = Pdf::loadView('pharmacist.invoice-sales-list-pdf', compact('invoices', 'totalUnpaid', 'filters'))
            ->setPaper('a4', 'portrait');

        $filename = 'unpaid-invoice-sales-' . now()->format('Y-m-d') . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<PharmacyInvoice>
     */
    protected function buildUnpaidInvoiceSalesQuery(Request $request)
    {
        $query = PharmacyInvoice::with([
            'pharmacist',
            'sales' => fn ($q) => $q->withSum('returns', 'quantity'),
        ])
            ->where('sale_type', 'invoice')
            ->whereIn('payment_status', ['unpaid', 'partial', 'partially_paid']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'LIKE', "%{$search}%")
                    ->orWhere('customer_name', 'LIKE', "%{$search}%")
                    ->orWhere('customer_phone', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->byDateRange($request->from_date, $request->to_date);
        }

        return $query;
    }

    /**
     * Show invoice sale form (for hospital patients/credit customers)
     */
    public function createInvoiceSale()
    {
        $medicines = Medicine::where('stock_quantity', '>', 0)
            ->with(['typeOfMedicine', 'category'])
            ->orderBy('name')
            ->get();
        
        // Get all pharmacy customers for the dropdown
        $customers = PharmacyCustomer::orderBy('name')
            ->get();
        
        return view('pharmacist.invoice-sale-create', compact('medicines', 'customers'));
    }

    /**
     * Process invoice sale (Hospital patient/Credit customer)
     */
    public function processInvoiceSale(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,card,insurance,credit',
            'payment_status' => 'required|in:paid,unpaid',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $requestedByMedicine = [];
            foreach ($validated['items'] as $item) {
                $mid = (int) $item['medicine_id'];
                $requestedByMedicine[$mid] = ($requestedByMedicine[$mid] ?? 0) + (int) $item['quantity'];
            }
            ksort($requestedByMedicine);
            foreach ($requestedByMedicine as $medicineId => $neededQty) {
                $medicine = Medicine::query()->whereKey($medicineId)->lockForUpdate()->firstOrFail();
                $available = max(0, (int) $medicine->stock_quantity);
                if ($neededQty > $available) {
                    DB::rollBack();

                    return back()->withErrors([
                        'items' => sprintf(
                            'Insufficient medicine: %s. Available in inventory: %d. Total quantity on this invoice: %d. Reduce the quantity — you cannot sell more than stock.',
                            $medicine->name,
                            $available,
                            $neededQty
                        ),
                    ])->withInput();
                }
            }

            // Calculate totals
            $subtotal = 0;
            $totalDiscount = 0;
            $items = [];

            foreach ($validated['items'] as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);

                $lineSubtotal = $item['quantity'] * $item['unit_price'];
                $lineDiscount = (float) ($item['discount'] ?? 0);
                $lineDiscount = min($lineDiscount, $lineSubtotal);
                $lineTotal = max(0, $lineSubtotal - $lineDiscount);
                $subtotal += $lineSubtotal;
                $totalDiscount += $lineDiscount;

                $items[] = [
                    'medicine_id' => $medicine->id,
                    'medicine_name' => $medicine->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount' => $lineDiscount,
                    'subtotal' => $lineSubtotal,
                    'total' => $lineTotal,
                ];
            }

            $tax = $validated['tax'] ?? 0;
            $discount = $totalDiscount;
            $grandTotal = max(0, $subtotal + $tax - $discount);

            // Calculate initial payment values
            $amountPaid = 0;
            $balance = $grandTotal;
            if ($validated['payment_status'] === 'paid') {
                $amountPaid = $grandTotal;
                $balance = 0;
            } elseif ($validated['payment_status'] === 'partial' && isset($validated['amount_paid'])) {
                $amountPaid = $validated['amount_paid'];
                $balance = $grandTotal - $amountPaid;
            }

            // Create invoice (no financial_account_id for credit invoices)
            $invoice = PharmacyInvoice::create([
                'sale_type' => 'invoice',
                'patient_id' => null,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'items' => $items,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'discount' => $discount,
                'grand_total' => $grandTotal,
                'amount_paid' => $amountPaid,
                'balance' => $balance,
                'payment_status' => $validated['payment_status'],
                'payment_method' => $validated['payment_method'],
                'pharmacist_id' => Auth::id(),
                'financial_account_id' => null, // Invoices are credit sales, no account needed
                'invoice_date' => now(),
            ]);

            // Create sales records and transactions, update stock
            $valuationService = new \App\Services\InventoryValuationService();
            
            foreach ($items as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);
                
                // Calculate purchase price using inventory valuation method with detailed breakdown
                // CRITICAL: FIFO/LIFO is triggered ONLY at sale time, NOT at purchase time
                $cogsResult = $valuationService->calculateCostOfGoodsSoldWithBreakdown(
                    $medicine->id, 
                    $item['quantity'], 
                    now()
                );
                $totalCost = $cogsResult['total_cost'];
                $purchasePrice = $item['quantity'] > 0 ? ($totalCost / $item['quantity']) : 0;
                
                // Create sale record (no financial_account_id for invoice sales)
                PharmacySale::create([
                    'sale_type' => 'invoice',
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'patient_id' => null,
                    'invoice_id' => $invoice->id,
                    'pharmacist_id' => Auth::id(),
                    'financial_account_id' => null, // Invoices are credit sales, no account needed
                    'medicine_id' => $medicine->id,
                    'type_of_medicine_id' => $medicine->type_of_medicine_id,
                    'medicine_name' => $item['medicine_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'purchase_price' => $purchasePrice,
                    'total_amount' => $item['total'],
                    'total_cost' => $totalCost, // Stored COGS calculated using FIFO/LIFO at sale time
                    'profit' => $item['total'] - $totalCost,
                    'cogs_breakdown' => $cogsResult['breakdown'], // Store detailed breakdown for audit
                    'discount' => $item['discount'] ?? 0,
                    'sold_at' => now(),
                    'notes' => $validated['notes'] ?? null,
                ]);

                // Create OUT transaction
                PharmacyTransaction::create([
                    'medicine_id' => $medicine->id,
                    'transaction_type' => 'OUT',
                    'batch_number' => $medicine->batch_no ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['total'],
                    'created_by' => Auth::id(),
                    'transaction_date' => now(),
                    'notes' => "Invoice sale to {$validated['customer_name']}",
                ]);

                // Update medicine stock
                $medicine->updateStock($item['quantity'], 'OUT');
            }

            app(\App\Services\ServiceAccountingLinkService::class)->syncPharmacyInvoiceJournalFromSales($invoice->fresh(['sales']));

            // Note: Invoice sales are credit sales - no financial account transaction needed here
            // Financial transactions will be created when invoice payments are received later

            DB::commit();

            return redirect()->route('pharmacist.invoice', $invoice)
                ->with('success', '✅ Invoice sale saved successfully!');
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to process sale: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Show edit form for invoice sale
     */
    public function editInvoiceSale(PharmacyInvoice $invoice)
    {
        // Only allow editing unpaid invoices
        if ($invoice->payment_status === 'paid') {
            return redirect()->route('pharmacist.invoices')
                ->with('error', 'Cannot edit paid invoices.');
        }

        // Only allow editing invoice-type sales
        if ($invoice->sale_type !== 'invoice') {
            return redirect()->route('pharmacist.invoices')
                ->with('error', 'Only invoice sales can be edited here.');
        }

        $invoice->loadMissing([
            'sales' => fn ($q) => $q->withSum('returns', 'quantity'),
        ]);

        // Units still committed from this invoice (per medicine), after returns — these come back to stock on save.
        $qtyHeldByInvoice = [];
        foreach ($invoice->sales as $sale) {
            if (! $sale->medicine_id) {
                continue;
            }
            $returned = (int) ($sale->returns_sum_quantity ?? 0);
            $net = max(0, (int) $sale->quantity - $returned);
            $qtyHeldByInvoice[$sale->medicine_id] = ($qtyHeldByInvoice[$sale->medicine_id] ?? 0) + $net;
        }

        $itemMedicineIds = collect($invoice->items ?? [])
            ->pluck('medicine_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $medicineIdUnion = array_values(array_unique(array_merge(array_keys($qtyHeldByInvoice), $itemMedicineIds)));

        $medicines = Medicine::query()
            ->where(function ($q) use ($medicineIdUnion) {
                $q->where('stock_quantity', '>', 0);
                if ($medicineIdUnion !== []) {
                    $q->orWhereIn('id', $medicineIdUnion);
                }
            })
            ->with(['typeOfMedicine', 'category'])
            ->orderBy('name')
            ->get();

        foreach ($medicines as $medicine) {
            $held = (int) ($qtyHeldByInvoice[$medicine->id] ?? 0);
            $medicine->setAttribute('effective_stock_for_edit', (int) $medicine->stock_quantity + $held);
        }

        $customers = PharmacyCustomer::orderBy('name')
            ->get();
        
        // Get only Bank and Cash accounts for invoice payments
        $financialAccounts = FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();
        
        return view('pharmacist.invoice-sale-edit', compact('invoice', 'medicines', 'customers', 'financialAccounts'));
    }

    /**
     * Update invoice sale
     */
    public function updateInvoiceSale(Request $request, PharmacyInvoice $invoice)
    {
        // Only allow updating unpaid invoices
        if ($invoice->payment_status === 'paid') {
            return redirect()->route('pharmacist.invoice-sale')
                ->with('error', 'Cannot update paid invoices.');
        }

        $validated = $request->validate([
            // Note: financial_account_id removed - invoices are credit sales
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,card,insurance,credit',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $invoice->loadMissing([
                'sales' => fn ($q) => $q->withSum('returns', 'quantity'),
            ]);

            // Stock that will be released when we remove current sale lines (excludes qty already back from returns).
            $releasedByMedicine = [];
            foreach ($invoice->sales as $sale) {
                if (! $sale->medicine_id) {
                    continue;
                }
                $returned = (int) ($sale->returns_sum_quantity ?? 0);
                $netStillOut = max(0, (int) $sale->quantity - $returned);
                $releasedByMedicine[$sale->medicine_id] = ($releasedByMedicine[$sale->medicine_id] ?? 0) + $netStillOut;
            }

            $requestedByMedicine = [];
            foreach ($validated['items'] as $item) {
                $mid = (int) $item['medicine_id'];
                $requestedByMedicine[$mid] = ($requestedByMedicine[$mid] ?? 0) + (int) $item['quantity'];
            }

            foreach ($requestedByMedicine as $medicineId => $needQty) {
                $medicine = Medicine::findOrFail($medicineId);
                $effectiveAvailable = (int) $medicine->stock_quantity + (int) ($releasedByMedicine[$medicineId] ?? 0);
                if ($needQty > $effectiveAvailable) {
                    DB::rollBack();

                    return back()->withErrors([
                        'items' => "Insufficient stock for {$medicine->name}. Available for this update: {$effectiveAvailable} (current shelf: {$medicine->stock_quantity}, released from this invoice: ".((int) ($releasedByMedicine[$medicineId] ?? 0)).').',
                    ])->withInput();
                }
            }

            $grossSubtotal = 0.0;
            $totalDiscount = 0.0;
            $items = [];

            foreach ($validated['items'] as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);
                $lineSubtotal = (float) $item['quantity'] * (float) $item['unit_price'];
                $lineDiscount = min((float) ($item['discount'] ?? 0), $lineSubtotal);
                $lineTotal = max(0.0, round($lineSubtotal - $lineDiscount, 2));
                $grossSubtotal += $lineSubtotal;
                $totalDiscount += $lineDiscount;

                $items[] = [
                    'medicine_id' => $medicine->id,
                    'medicine_name' => $medicine->name,
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => (float) $item['unit_price'],
                    'discount' => $lineDiscount,
                    'subtotal' => $lineSubtotal,
                    'total' => $lineTotal,
                ];
            }

            $tax = (float) ($validated['tax'] ?? 0);
            $discount = round($totalDiscount, 2);
            $grandTotal = max(0, round($grossSubtotal + $tax - $discount, 2));

            // Keep receivables consistent after editing invoice totals.
            $existingAmountPaid = (float) ($invoice->amount_paid ?? 0);
            $amountPaid = min($existingAmountPaid, $grandTotal);
            $balance = max(0, $grandTotal - $amountPaid);
            $paymentStatus = $balance <= 0.01
                ? 'paid'
                : ($amountPaid > 0 ? 'partially_paid' : 'unpaid');

            // Update invoice (no financial_account_id for credit invoices)
            $invoice->update([
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'items' => $items,
                'subtotal' => $grossSubtotal,
                'tax' => $tax,
                'discount' => $discount,
                'grand_total' => $grandTotal,
                'amount_paid' => $amountPaid,
                'balance' => $balance,
                'payment_status' => $paymentStatus,
                'payment_method' => $validated['payment_method'],
                'financial_account_id' => null, // Invoices are credit sales, no account needed
                'notes' => $validated['notes'],
            ]);

            // Delete old sales and transactions
            foreach ($invoice->sales as $sale) {
                // Restore only units still out (returns already credited stock back).
                if ($sale->medicine_id) {
                    $medicine = Medicine::find($sale->medicine_id);
                    if ($medicine) {
                        $returned = (int) ($sale->returns_sum_quantity ?? $sale->returns()->sum('quantity'));
                        $restoreQty = max(0, (int) $sale->quantity - $returned);
                        if ($restoreQty > 0) {
                            $medicine->updateStock($restoreQty, 'IN');
                        }
                    }
                }
                $sale->delete();
            }

            // Delete old transactions
            PharmacyTransaction::where('notes', 'LIKE', "%Invoice sale to {$invoice->customer_name}%")->delete();

            // Create new sales and transactions
            $valuationService = new \App\Services\InventoryValuationService();
            
            foreach ($items as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);
                
                // Calculate purchase price using inventory valuation method with detailed breakdown
                // CRITICAL: FIFO/LIFO is triggered ONLY at sale time, NOT at purchase time
                $cogsResult = $valuationService->calculateCostOfGoodsSoldWithBreakdown(
                    $medicine->id, 
                    $item['quantity'], 
                    now()
                );
                $totalCost = $cogsResult['total_cost'];
                $purchasePrice = $item['quantity'] > 0 ? ($totalCost / $item['quantity']) : 0;
                
                // Create sale record (no financial_account_id for invoice sales)
                PharmacySale::create([
                    'sale_type' => 'invoice',
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'patient_id' => null,
                    'invoice_id' => $invoice->id,
                    'pharmacist_id' => Auth::id(),
                    'financial_account_id' => null, // Invoices are credit sales, no account needed
                    'medicine_id' => $medicine->id,
                    'type_of_medicine_id' => $medicine->type_of_medicine_id,
                    'medicine_name' => $item['medicine_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'purchase_price' => $purchasePrice,
                    'total_amount' => $item['total'],
                    'total_cost' => $totalCost, // Stored COGS calculated using FIFO/LIFO at sale time
                    'profit' => $item['total'] - $totalCost,
                    'cogs_breakdown' => $cogsResult['breakdown'], // Store detailed breakdown for audit
                    'discount' => $item['discount'] ?? 0,
                    'sold_at' => now(),
                    'notes' => $validated['notes'] ?? null,
                ]);

                // Create OUT transaction
                PharmacyTransaction::create([
                    'medicine_id' => $medicine->id,
                    'transaction_type' => 'OUT',
                    'batch_number' => $medicine->batch_no ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['total'],
                    'created_by' => Auth::id(),
                    'transaction_date' => now(),
                    'notes' => "Invoice sale to {$validated['customer_name']} (Updated)",
                ]);

                // Update medicine stock
                $medicine->updateStock($item['quantity'], 'OUT');
            }

            $invoice->refresh();
            $invoice->load('payments');
            $invoice->recalculateBalanceAndStatus();

            DB::commit();

            return redirect()->route('pharmacist.invoice-sale')
                ->with('success', '✅ Invoice updated successfully!');
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to update invoice: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Get invoice items for return modal (AJAX)
     */
    public function getInvoiceItems(PharmacyInvoice $invoice)
    {
        try {
            // Get all sales associated with this invoice
            $sales = PharmacySale::where('invoice_id', $invoice->id)
                ->with(['medicine', 'returns'])
                ->get();
            
            $items = [];
            foreach ($sales as $sale) {
                // Calculate already returned quantity
                $returnedQty = $sale->returns->sum('quantity');
                $availableQty = $sale->quantity - $returnedQty;
                
                // Only include items that can still be returned
                if ($availableQty > 0) {
                    $items[] = [
                        'id' => $sale->id,
                        'medicine_name' => $sale->medicine_name,
                        'quantity' => $availableQty, // Available quantity for return
                        'original_quantity' => $sale->quantity,
                        'returned_quantity' => $returnedQty,
                        'unit_price' => $sale->unit_price,
                        'total' => $availableQty * $sale->unit_price,
                    ];
                }
            }
            
            return response()->json([
                'success' => true,
                'items' => $items
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show invoice return page (like walk-in sales return)
     */
    public function showInvoiceReturn(PharmacyInvoice $invoice)
    {
        // Load sales with returns
        $sales = PharmacySale::where('invoice_id', $invoice->id)
            ->with(['medicine', 'returns'])
            ->get();
        
        return view('pharmacist.invoice-return', compact('invoice', 'sales'));
    }

    /**
     * Process invoice return
     * Updates: Inventory (+), Accounts Receivable (-), Revenue (-), Cost of Sales (-)
     */
    public function processInvoiceReturn(Request $request)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:pharmacy_invoices,id',
            'items' => 'required|array',
            'items.*.selected' => 'nullable',
            'items.*.quantity' => 'required_if:items.*.selected,1|integer|min:1',
            'items.*.sale_id' => 'required|exists:pharmacy_sales,id',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        
        try {
            $invoice = PharmacyInvoice::findOrFail($validated['invoice_id']);
            $returnedItems = [];
            $totalReturnAmount = 0;
            $totalReturnCost = 0;
            
            // Process each selected item for return
            foreach ($validated['items'] as $saleId => $itemData) {
                // Skip if not selected
                if (!isset($itemData['selected']) || !$itemData['selected']) {
                    continue;
                }
                
                $sale = PharmacySale::findOrFail($itemData['sale_id']);
                $returnQty = (int) $itemData['quantity'];
                
                // Validate quantity
                $alreadyReturned = PharmacyReturn::where('pharmacy_sale_id', $sale->id)->sum('quantity');
                $availableQty = $sale->quantity - $alreadyReturned;
                
                if ($returnQty > $availableQty) {
                    throw new \Exception("Cannot return {$returnQty} units of {$sale->medicine_name}. Only {$availableQty} available.");
                }
                
                // Credit back billed line revenue (handles per-line discounts; matches grand_total deductions)
                $lineQty = (int) $sale->quantity;
                $lineSoldTotal = (float) $sale->total_amount;
                if ($lineQty > 0 && $lineSoldTotal > 0) {
                    $returnAmount = round(($lineSoldTotal / $lineQty) * $returnQty, 2);
                } else {
                    $returnAmount = round((float) $sale->unit_price * $returnQty, 2);
                }
                $returnCost = 0;
                
                // Calculate COGS for the returned quantity using valuation service
                $valuationService = new \App\Services\InventoryValuationService();
                $medicine = Medicine::find($sale->medicine_id);
                
                if ($medicine) {
                    // Get COGS breakdown for this return
                    $cogsResult = $valuationService->calculateReturnCostWithBreakdown(
                        $medicine->id,
                        $returnQty,
                        $sale->cogs_breakdown ?? [],
                        now()
                    );
                    $returnCost = $cogsResult['total_cost'];
                    $cogsBreakdown = $cogsResult['breakdown'];
                } else {
                    // Fallback: proportional cost from original sale
                    $returnCost = ($sale->total_cost / $sale->quantity) * $returnQty;
                    $cogsBreakdown = [];
                }
                
                // Create return record
                $return = PharmacyReturn::create([
                    'return_number' => PharmacyReturn::generateReturnNumber(),
                    'pharmacy_sale_id' => $sale->id,
                    'pharmacy_invoice_id' => $invoice->id,
                    'patient_id' => $sale->patient_id,
                    'medicine_id' => $sale->medicine_id,
                    'type_of_medicine_id' => $sale->type_of_medicine_id,
                    'medicine_name' => $sale->medicine_name,
                    'quantity' => $returnQty,
                    'unit_price' => $sale->unit_price,
                    'purchase_price' => $sale->purchase_price,
                    'total_amount' => $returnAmount,
                    'total_cost' => $returnCost,
                    'cost' => $returnCost, // Alias for compatibility
                    'profit' => $returnAmount - $returnCost,
                    'cogs_breakdown' => $cogsBreakdown,
                    'financial_account_id' => $sale->financial_account_id,
                    'reason' => $validated['reason'],
                    'notes' => $validated['notes'] ?? null,
                    'processed_by' => Auth::id(),
                    'returned_at' => now(),
                ]);
                
                // Update medicine stock (add back to inventory)
                if ($medicine) {
                    $medicine->updateStock($returnQty, 'IN');
                    
                    // Create IN transaction
                    PharmacyTransaction::create([
                        'medicine_id' => $medicine->id,
                        'transaction_type' => 'IN',
                        'batch_number' => $medicine->batch_no ?? null,
                        'quantity' => $returnQty,
                        'unit_price' => $sale->unit_price,
                        'total_amount' => $returnAmount,
                        'created_by' => Auth::id(),
                        'transaction_date' => now(),
                        'notes' => "Return from Invoice #{$invoice->invoice_number} - {$validated['reason']}",
                    ]);
                }
                
                // Update sale return status
                $totalReturned = PharmacyReturn::where('pharmacy_sale_id', $sale->id)->sum('quantity');
                if ($totalReturned >= $sale->quantity) {
                    $sale->update(['return_status' => 'returned']);
                } elseif ($totalReturned > 0) {
                    $sale->update(['return_status' => 'partially_returned']);
                }
                
                $returnedItems[] = $sale->medicine_name;
                $totalReturnAmount += $returnAmount;
                $totalReturnCost += $returnCost;
            }
            
            if (empty($returnedItems)) {
                throw new \Exception('No items selected for return.');
            }
            
            // Reduce billed totals (grand_total/subtotal mirror sum of PharmacySale totals after returns)
            $invoice->grand_total = max(0, (float) $invoice->grand_total - $totalReturnAmount);
            $invoice->subtotal = max(0, (float) ($invoice->subtotal ?? 0) - $totalReturnAmount);

            // Refund what was actually collected (cash/credit receipts)
            $refundAmount = 0.0;
            if ($invoice->amount_paid > 0 && $totalReturnAmount > 0) {
                $refundAmount = (float) min($totalReturnAmount, (float) $invoice->amount_paid);
                if ($refundAmount > 0.0001) {
                    $invoice->amount_paid = (float) $invoice->amount_paid - $refundAmount;
                    FinancialTransaction::create([
                        'transaction_type' => 'refund',
                        'source_type' => 'App\\Models\\PharmacyReturn',
                        'source_id' => $return->id,
                        'financial_account_id' => $sale->financial_account_id ?? null,
                        'amount' => $refundAmount,
                        'description' => "Return refund for Invoice #{$invoice->invoice_number}",
                        'transaction_date' => now(),
                        'status' => 'completed',
                        'created_by' => Auth::id(),
                    ]);
                }
            }

            $invoice->recalculateBalanceAndStatus();
            
            DB::commit();
            
            // Calculate total returned quantity
            $totalReturnedQty = 0;
            foreach ($validated['items'] as $itemData) {
                if (isset($itemData['selected']) && $itemData['selected']) {
                    $totalReturnedQty += (int) $itemData['quantity'];
                }
            }
            
            $itemCount = count($returnedItems);
            $itemsList = implode(', ', $returnedItems);
            
            // Build detailed success message
            $successMessage = "✅ <strong>Return Processed Successfully!</strong><br><br>";
            $successMessage .= "📋 <strong>Invoice:</strong> {$invoice->invoice_number}<br>";
            $successMessage .= "📦 <strong>Items Returned:</strong> {$itemCount} item(s) ({$itemsList})<br>";
            $successMessage .= "🔢 <strong>Total Quantity:</strong> {$totalReturnedQty} units<br>";
            $successMessage .= "💰 <strong>Return Amount:</strong> $" . number_format($totalReturnAmount, 2) . "<br><br>";
            $successMessage .= "✅ <strong>Updates Applied:</strong><br>";
            $successMessage .= "&nbsp;&nbsp;&nbsp;&nbsp;• Inventory increased by {$totalReturnedQty} units<br>";
            $successMessage .= "&nbsp;&nbsp;&nbsp;&nbsp;• Accounts Receivable decreased by $" . number_format($totalReturnAmount, 2) . "<br>";
            $successMessage .= "&nbsp;&nbsp;&nbsp;&nbsp;• Revenue (Pharmacy Sales) reduced<br>";
            $successMessage .= "&nbsp;&nbsp;&nbsp;&nbsp;• Cost of Sales reduced<br>";
            
            if ($invoice->payment_status === 'paid' && $invoice->grand_total <= 0) {
                $successMessage .= "<br>🎉 <strong>Invoice fully returned and removed from unpaid list!</strong>";
            }
            
            return redirect()->route('pharmacist.invoice-sale')
                ->with('success', $successMessage);
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to process return: ' . $e->getMessage()])->withInput();
        }
    }

    protected function parseSaleIdsFromFinancialTransactionNotes(?string $notes): array
    {
        if (empty($notes) || ! preg_match('/Sale IDs:\s*([0-9,\s]+)/', $notes, $matches)) {
            return [];
        }

        return collect(explode(',', $matches[1]))
            ->map(fn ($id) => (int) trim($id))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    protected function findWalkInFinancialTransactionForSale(PharmacySale $sale): ?FinancialTransaction
    {
        $candidates = FinancialTransaction::query()
            ->where('source_type', PharmacySale::class)
            ->where(function ($query) use ($sale) {
                $query->where('source_id', $sale->id)
                    ->orWhere('description', 'like', 'Walk-in sale%');
            })
            ->orderByDesc('id')
            ->get();

        foreach ($candidates as $transaction) {
            if ((int) $transaction->source_id === (int) $sale->id) {
                return $transaction;
            }

            $ids = $this->parseSaleIdsFromFinancialTransactionNotes($transaction->notes);
            if (in_array((int) $sale->id, $ids, true)) {
                return $transaction;
            }
        }

        return null;
    }

    /**
     * SQL fragment: truncate sold_at to second for grouping walk-in lines from one checkout.
     *
     * @param  string  $tableAlias  e.g. "pharmacy_sales" or "s2"
     */
    protected function walkInBatchSoldSecondSql(string $tableAlias = 'pharmacy_sales'): string
    {
        $col = $tableAlias . '.sold_at';

        return match (DB::getDriverName()) {
            'sqlite' => "strftime('%Y-%m-%d %H:%M:%S', {$col})",
            default => "DATE_FORMAT({$col}, '%Y-%m-%d %H:%i:%s')",
        };
    }

    /**
     * All pharmacy_sale rows that belong to the same walk-in checkout as $sale (matches receipt grouping).
     */
    protected function resolveWalkInSaleBatchSales(PharmacySale $sale): Collection
    {
        $transaction = $this->findWalkInFinancialTransactionForSale($sale);

        $saleIds = [$sale->id];
        if ($transaction) {
            $parsedIds = $this->parseSaleIdsFromFinancialTransactionNotes($transaction->notes);
            if (! empty($parsedIds)) {
                $saleIds = $parsedIds;
            }
        }

        $sales = PharmacySale::query()
            ->where('sale_type', 'walk-in')
            ->whereIn('id', $saleIds)
            ->orderBy('id')
            ->with(['pharmacist', 'medicine', 'financialAccount', 'returns', 'serviceAccountingLinks.accountingTransaction'])
            ->get();

        if ($sales->isEmpty()) {
            return collect([$sale->loadMissing(['pharmacist', 'medicine', 'financialAccount', 'returns', 'serviceAccountingLinks.accountingTransaction'])]);
        }

        return $sales;
    }

    /**
     * Build one aggregated list row for a walk-in checkout (leader sale or financial transaction).
     */
    protected function aggregateWalkInBatchRow(PharmacySale $leader, callable $decorateLine): ?object
    {
        $lines = $this->resolveWalkInSaleBatchSales($leader);
        foreach ($lines as $line) {
            $decorateLine($line);
        }

        $names = $lines->pluck('medicine_name')->filter()->unique()->implode(', ');
        $netQty = (int) $lines->sum(fn (PharmacySale $s) => (int) ($s->net_quantity ?? 0));
        $grossQty = (int) $lines->sum(fn (PharmacySale $s) => (int) ($s->quantity ?? 0));
        $retQty = (int) $lines->sum(fn (PharmacySale $s) => (int) ($s->returned_quantity ?? 0));

        $lineSubtotals = $lines->sum(function (PharmacySale $s) {
            $q = (int) ($s->quantity ?? 0);
            $up = (float) ($s->unit_price ?? 0);

            return $q * $up;
        });
        $netSubtotal = $lines->sum(function (PharmacySale $s) {
            $returnedQty = (int) ($s->returned_quantity ?? 0);
            $q = (int) ($s->quantity ?? 0);
            $up = (float) ($s->unit_price ?? 0);
            $netQ = max(0, $q - $returnedQty);

            return $netQ * $up;
        });

        $totalCost = (float) $lines->sum(fn (PharmacySale $s) => $s->resolvedCogsAmount());
        $netCost = (float) $lines->sum(function (PharmacySale $s) {
            $returnedQty = (int) ($s->returned_quantity ?? 0);
            $q = (int) ($s->quantity ?? 0);
            $tc = $s->resolvedCogsAmount();
            if ($returnedQty > 0 && $q > 0) {
                return $tc * (($q - $returnedQty) / $q);
            }

            return $tc;
        });

        $discountSum = (float) $lines->sum(fn (PharmacySale $s) => (float) ($s->discount ?? 0));
        $netPaid = (float) $lines->sum(fn (PharmacySale $s) => (float) ($s->net_amount ?? $s->total_amount));
        $netProfit = (float) $lines->sum(fn (PharmacySale $s) => $s->displayNetProfit());

        $uniquePrices = $lines->pluck('unit_price')->unique()->count();
        $displayUnitPrice = $uniquePrices === 1
            ? $lines->first()->unit_price
            : null;

        $uniquePurchase = $lines->pluck('purchase_price')->unique()->count();
        $displayPurchase = $uniquePurchase === 1
            ? $lines->first()->purchase_price
            : null;
        $purchaseMixedLabel = ($lines->count() > 1 && $uniquePurchase > 1) ? 'Mixed' : null;

        $soldAt = $lines->max('sold_at');

        return (object) [
            'leader_id' => (int) $lines->min('id'),
            'line_ids' => $lines->pluck('id')->values()->all(),
            'lines' => $lines,
            'sold_at' => $soldAt,
            'medicine_name' => $names,
            'quantity' => $grossQty,
            'net_quantity' => $netQty,
            'returned_quantity' => $retQty,
            'unit_price' => $displayUnitPrice,
            'unit_price_label' => $displayUnitPrice === null ? '—' : null,
            'line_subtotal_gross' => $lineSubtotals,
            'net_subtotal' => $netSubtotal,
            'purchase_price' => $displayPurchase,
            'purchase_price_label' => $purchaseMixedLabel,
            'total_cost' => $totalCost,
            'net_cost' => $netCost,
            'profit' => (float) $lines->sum(fn (PharmacySale $s) => (float) ($s->profit ?? 0)),
            'net_profit' => $netProfit,
            'discount' => $discountSum,
            'total_amount' => (float) $lines->sum(fn (PharmacySale $s) => (float) ($s->total_amount ?? 0)),
            'net_amount' => $netPaid,
            'financialAccount' => $leader->financialAccount,
            'pharmacist' => $leader->pharmacist,
            'notes' => $leader->notes,
            'cogs_leader_id' => $lines->first(fn (PharmacySale $s) => ! empty($s->cogs_breakdown))?->id,
            'accounting_sale' => $lines->first(),
            'can_return' => $netQty > 0 && $leader->financialAccount !== null,
        ];
    }

    /**
     * Base query for walk-in cash receipt financial transactions (includes batch-update rows).
     */
    protected function walkInSaleFinancialTransactionsQuery(Request $request)
    {
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        return FinancialTransaction::query()
            ->where('source_type', PharmacySale::class)
            ->where('description', 'like', 'Walk-in sale%')
            ->when($fromDate && $toDate, function ($q) use ($fromDate, $toDate) {
                $q->whereBetween('transaction_date', [
                    Carbon::parse($fromDate)->startOfDay(),
                    Carbon::parse($toDate)->endOfDay(),
                ]);
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $request->search) . '%';
                $q->where(function ($outer) use ($term) {
                    $outer->where('description', 'like', $term)
                        ->orWhere('notes', 'like', $term);
                });
            });
    }

    /**
     * One list row per walk-in checkout — keep only the latest receipt row per sale batch.
     */
    protected function walkInLatestCheckoutTransactionsQuery(Request $request)
    {
        $latestIds = $this->walkInSaleFinancialTransactionsQuery($request)
            ->selectRaw('MAX(id) as id')
            ->groupBy('source_id');

        return FinancialTransaction::query()
            ->whereIn('id', $latestIds)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');
    }

    /**
     * Count distinct walk-in checkouts (not every adjustment/receipt row).
     */
    protected function countWalkInCheckoutBatches($query): int
    {
        return (int) (clone $query)
            ->selectRaw('COUNT(DISTINCT source_id) as batch_count')
            ->value('batch_count');
    }

    /**
     * List all walk-in sales (one table row per checkout / batch, even when multiple medicines).
     */
    public function walkInSalesList(Request $request)
    {
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $decorateLine = function (PharmacySale $sale) {
            $returnedQty = (int) $sale->returns->sum('quantity');
            $returnedAmount = (float) $sale->returns->sum('total_amount');
            $returnedCost = (float) $sale->returns->sum(fn (PharmacyReturn $r) => $r->resolvedCogsAmount());

            return $sale->decorateReturnMetrics($returnedQty, $returnedAmount, $returnedCost);
        };

        $ftBase = $this->walkInSaleFinancialTransactionsQuery($request);

        /** @var LengthAwarePaginator $batchesPaginator */
        $batchesPaginator = $this->walkInLatestCheckoutTransactionsQuery($request)->paginate(20);

        $leaderIds = $batchesPaginator->getCollection()
            ->pluck('source_id')
            ->filter()
            ->unique()
            ->values();

        $leaderModels = PharmacySale::query()
            ->with(['pharmacist', 'medicine', 'financialAccount', 'returns', 'serviceAccountingLinks.accountingTransaction'])
            ->whereIn('id', $leaderIds)
            ->where('sale_type', 'walk-in')
            ->get()
            ->keyBy('id');

        $aggregatedRows = $batchesPaginator->getCollection()->map(function (FinancialTransaction $ft) use ($leaderModels, $decorateLine) {
            $leader = $leaderModels->get($ft->source_id);
            if (! $leader) {
                return null;
            }

            return $this->aggregateWalkInBatchRow($leader, $decorateLine);
        })->filter();

        $batchesPaginator->setCollection($aggregatedRows->values());

        $sales = $batchesPaginator;

        $now = Carbon::now();
        $today = $now->toDateString();
        $statsCacheKey = 'pharmacy.walkin.header_stats.' . $today;

        $headerStats = Cache::remember($statsCacheKey, 60, function () use ($now, $today) {
            $saleStats = PharmacySale::walkInSales()
                ->selectRaw('COALESCE(SUM(total_amount), 0) as total_gross')
                ->selectRaw('COALESCE(SUM(CASE WHEN DATE(sold_at) = ? THEN total_amount ELSE 0 END), 0) as daily_gross', [$today])
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN MONTH(sold_at) = ? AND YEAR(sold_at) = ? THEN total_amount ELSE 0 END), 0) as monthly_gross',
                    [$now->month, $now->year]
                )
                ->first();

            $returnStats = PharmacyReturn::query()
                ->join('pharmacy_sales', 'pharmacy_returns.pharmacy_sale_id', '=', 'pharmacy_sales.id')
                ->where('pharmacy_sales.sale_type', 'walk-in')
                ->selectRaw('COALESCE(SUM(pharmacy_returns.total_amount), 0) as total_returns')
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN DATE(pharmacy_returns.returned_at) = ? THEN pharmacy_returns.total_amount ELSE 0 END), 0) as daily_returns',
                    [$today]
                )
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN MONTH(pharmacy_returns.returned_at) = ? AND YEAR(pharmacy_returns.returned_at) = ? THEN pharmacy_returns.total_amount ELSE 0 END), 0) as monthly_returns',
                    [$now->month, $now->year]
                )
                ->first();

            $dailyCount = $this->countWalkInCheckoutBatches(
                FinancialTransaction::query()
                    ->where('source_type', PharmacySale::class)
                    ->where('description', 'like', 'Walk-in sale%')
                    ->whereDate('transaction_date', $today)
            );

            $monthlyCount = $this->countWalkInCheckoutBatches(
                FinancialTransaction::query()
                    ->where('source_type', PharmacySale::class)
                    ->where('description', 'like', 'Walk-in sale%')
                    ->whereMonth('transaction_date', $now->month)
                    ->whereYear('transaction_date', $now->year)
            );

            $dailyGross = (float) ($saleStats->daily_gross ?? 0);
            $monthlyGross = (float) ($saleStats->monthly_gross ?? 0);
            $totalGross = (float) ($saleStats->total_gross ?? 0);
            $dailyReturns = (float) ($returnStats->daily_returns ?? 0);
            $monthlyReturns = (float) ($returnStats->monthly_returns ?? 0);
            $totalReturns = (float) ($returnStats->total_returns ?? 0);

            return [
                'dailyTotal' => $dailyGross - $dailyReturns,
                'dailyCount' => $dailyCount,
                'monthlyTotal' => $monthlyGross - $monthlyReturns,
                'monthlyCount' => $monthlyCount,
                'totalSales' => $totalGross - $totalReturns,
            ];
        });

        $dailyTotal = $headerStats['dailyTotal'];
        $dailyCount = $headerStats['dailyCount'];
        $monthlyTotal = $headerStats['monthlyTotal'];
        $monthlyCount = $headerStats['monthlyCount'];
        $totalSales = $headerStats['totalSales'];

        $filteredCount = 0;
        $filteredIncome = 0.0;
        if ($fromDate && $toDate) {
            $filteredCount = $this->countWalkInCheckoutBatches($ftBase);

            $lineIds = collect();
            (clone $ftBase)->orderBy('id')->chunk(100, function ($transactions) use (&$lineIds) {
                foreach ($transactions as $ft) {
                    $ids = $this->parseSaleIdsFromFinancialTransactionNotes($ft->notes);
                    if (empty($ids) && $ft->source_id) {
                        $ids = [(int) $ft->source_id];
                    }
                    $lineIds = $lineIds->merge($ids);
                }
            });
            $lineIds = $lineIds->unique()->values();

            if ($lineIds->isNotEmpty()) {
                $grossFiltered = (float) PharmacySale::whereIn('id', $lineIds)->sum('total_amount');
                $returnsFiltered = (float) PharmacyReturn::whereIn('pharmacy_sale_id', $lineIds)->sum('total_amount');
                $filteredIncome = round($grossFiltered - $returnsFiltered, 2);
            }
        }

        return view('pharmacist.walk-in-sales-list', compact(
            'sales',
            'dailyTotal',
            'dailyCount',
            'monthlyTotal',
            'monthlyCount',
            'totalSales',
            'fromDate',
            'toDate',
            'filteredCount',
            'filteredIncome',
        ));
    }

    /**
     * Show walk-in sale form (Cash customers - NO invoice)
     */
    public function createWalkInSale()
    {
        $medicines = Medicine::where('stock_quantity', '>', 0)
            ->with(['typeOfMedicine', 'category'])
            ->orderBy('name')
            ->get();

        // Re-include medicines the user already picked if validation failed and stock filter hid them
        $oldMedicineIds = collect(old('items', []))
            ->pluck('medicine_id')
            ->filter()
            ->unique()
            ->map(fn ($id) => (int) $id);

        if ($oldMedicineIds->isNotEmpty()) {
            $missing = Medicine::query()
                ->whereIn('id', $oldMedicineIds)
                ->whereNotIn('id', $medicines->pluck('id'))
                ->with(['typeOfMedicine', 'category'])
                ->orderBy('name')
                ->get();

            if ($missing->isNotEmpty()) {
                $medicines = $medicines->concat($missing)->sortBy('name')->values();
            }
        }
        
        // Get only Bank and Cash accounts for walk-in sales
        $financialAccounts = FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();
        
        return view('pharmacist.walk-in-sale-create', compact('medicines', 'financialAccounts'));
    }

    /**
     * Process walk-in sale (Cash customer - NO invoice)
     */
    public function processWalkInSale(Request $request)
    {
        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,card',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $requestedByMedicine = [];
            foreach ($validated['items'] as $item) {
                $mid = (int) $item['medicine_id'];
                $requestedByMedicine[$mid] = ($requestedByMedicine[$mid] ?? 0) + (int) $item['quantity'];
            }
            ksort($requestedByMedicine);
            foreach ($requestedByMedicine as $medicineId => $neededQty) {
                $medicine = Medicine::query()->whereKey($medicineId)->lockForUpdate()->firstOrFail();
                $available = max(0, (int) $medicine->stock_quantity);
                if ($neededQty > $available) {
                    DB::rollBack();

                    return back()->withErrors([
                        'items' => sprintf(
                            'Insufficient medicine: %s. Available in inventory: %d. Total quantity requested on this receipt: %d. Please reduce the quantity — selling more than stock is not allowed.',
                            $medicine->name,
                            $available,
                            $neededQty
                        ),
                    ])->withInput();
                }
            }

            // Calculate totals
            $subtotal = 0;
            $totalDiscount = 0;
            $items = [];

            foreach ($validated['items'] as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);

                $lineSubtotal = $item['quantity'] * $item['unit_price'];
                $lineDiscount = (float) ($item['discount'] ?? 0);
                $lineDiscount = min($lineDiscount, $lineSubtotal);
                $lineTotal = max(0, $lineSubtotal - $lineDiscount);
                $subtotal += $lineSubtotal;
                $totalDiscount += $lineDiscount;

                $items[] = [
                    'medicine_id' => $medicine->id,
                    'medicine_name' => $medicine->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount' => $lineDiscount,
                    'subtotal' => $lineSubtotal,
                    'total' => $lineTotal,
                ];
            }

            // Calculate grand total from per-item discounts
            $grandTotal = max(0, $subtotal - $totalDiscount);

            // Get the financial account
            $financialAccount = FinancialAccount::findOrFail($validated['financial_account_id']);
            $previousBalance = $financialAccount->current_balance;

            // Create sales records and transactions, update stock (NO INVOICE for walk-in)
            $valuationService = new \App\Services\InventoryValuationService();
            $sales = [];
            $soldAt = now();
            foreach ($items as $item) {
                $medicine = Medicine::findOrFail($item['medicine_id']);
                
                // Calculate purchase price using inventory valuation method with detailed breakdown
                $cogsResult = $valuationService->calculateCostOfGoodsSoldWithBreakdown(
                    $medicine->id, 
                    $item['quantity'], 
                    now()
                );
                $totalCost = $cogsResult['total_cost'];
                $purchasePrice = $item['quantity'] > 0 ? ($totalCost / $item['quantity']) : 0;
                
                // Create sale record (walk-in = no invoice)
                // Store discount only on the first sale record
                $sale = PharmacySale::create([
                    'sale_type' => 'walk-in',
                    'invoice_id' => null, // Walk-in has NO invoice
                    'pharmacist_id' => Auth::id(),
                    'medicine_id' => $medicine->id,
                    'type_of_medicine_id' => $medicine->type_of_medicine_id,
                    'medicine_name' => $item['medicine_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'purchase_price' => $purchasePrice,
                    'total_amount' => $item['total'],
                    'total_cost' => $totalCost,
                    'profit' => $item['total'] - $totalCost,
                    'cogs_breakdown' => $cogsResult['breakdown'],
                    'discount' => $item['discount'] ?? 0,
                    'sold_at' => $soldAt,
                    'notes' => $validated['notes'] ?? null,
                    'financial_account_id' => $validated['financial_account_id'],
                ]);
                $sales[] = $sale;

                // Create OUT transaction
                PharmacyTransaction::create([
                    'medicine_id' => $medicine->id,
                    'transaction_type' => 'OUT',
                    'batch_number' => $medicine->batch_no ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['total'],
                    'created_by' => Auth::id(),
                    'transaction_date' => $soldAt,
                    'notes' => "Walk-in cash sale #{$sale->id}",
                ]);

                // Update medicine stock
                $medicine->updateStock($item['quantity'], 'OUT');
            }

            // Create financial transaction and update account balance
            $financialAccount->credit($grandTotal);
            $newBalance = $financialAccount->current_balance;

            // Create financial transaction for the total sale amount with full traceability
            FinancialTransaction::create([
                'financial_account_id' => $validated['financial_account_id'],
                'transaction_type' => 'income',
                'source_type' => 'App\\Models\\PharmacySale',
                'source_id' => $sales[0]->id, // Link to first sale (or we could create one transaction per sale)
                'amount' => $grandTotal,
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => $validated['payment_method'],
                'description' => 'Walk-in sale: ' . implode(', ', array_column($items, 'medicine_name')),
                'notes' => ($validated['notes'] ?? 'Walk-in cash sale') . ' | Sale IDs: ' . implode(', ', array_column($sales, 'id')) . ' | Processed by: ' . Auth::user()->name,
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => $soldAt,
            ]);

            DB::commit();

            Cache::forget('pharmacy.walkin.header_stats.' . Carbon::today()->toDateString());

            // Store in session for receipt view
            session([
                'walk_in_items' => $items,
                'walk_in_subtotal' => $subtotal,
                'walk_in_discount' => $totalDiscount,
                'walk_in_total' => $grandTotal
            ]);

            return redirect()->route('pharmacist.walk-in-receipt')
                ->with('success', '✅ Walk-in sale saved successfully!');
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to process sale: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * View walk-in sale details (JSON for AJAX)
     */
    public function viewWalkInSale(PharmacySale $sale, Request $request)
    {
        if ($sale->sale_type !== 'walk-in') {
            abort(404);
        }

        $valuationMethod = \App\Services\InventoryValuationService::getValuationMethod();
        $methodLabels = [
            'fifo' => 'FIFO',
            'lifo' => 'LIFO',
            'weighted_average' => 'Weighted Average',
            'specific_identification' => 'Specific Identification',
        ];
        $methodLabel = $methodLabels[$valuationMethod] ?? $valuationMethod;

        if ($request->boolean('batch')) {
            $lines = $this->resolveWalkInSaleBatchSales($sale);
            $lines->loadMissing(['financialAccount', 'pharmacist']);

            return response()->json([
                'batch' => true,
                'sold_at' => optional($lines->max('sold_at'))->format('M d, Y h:i A') ?? '-',
                'medicine_name' => $lines->pluck('medicine_name')->filter()->unique()->implode(', '),
                'lines' => $lines->map(function (PharmacySale $line) use ($methodLabel) {
                    $line->loadMissing(['financialAccount', 'pharmacist']);

                    return [
                        'id' => $line->id,
                        'medicine_name' => $line->medicine_name ?? 'N/A',
                        'quantity' => (int) ($line->quantity ?? 0),
                        'unit_price' => floatval($line->unit_price),
                        'total_amount' => floatval($line->total_amount),
                        'purchase_price' => floatval($line->purchase_price ?? 0),
                        'total_cost' => $line->resolvedCogsAmount(),
                        'profit' => floatval($line->profit ?? 0),
                        'discount' => floatval($line->discount ?? 0),
                        'cogs_breakdown' => $line->cogs_breakdown ?? [],
                        'valuation_method' => $methodLabel,
                        'notes' => $line->notes,
                    ];
                })->values()->all(),
                'notes' => $sale->notes,
                'pharmacist' => optional($lines->first()?->pharmacist)->name ?? 'System',
                'account' => $lines->first()?->financialAccount?->account_name,
            ]);
        }

        $sale->load(['financialAccount', 'pharmacist']);

        return response()->json([
            'batch' => false,
            'id' => $sale->id,
            'sold_at' => optional($sale->sold_at)->format('M d, Y h:i A') ?? '-',
            'medicine_name' => $sale->medicine_name ?? 'N/A',
            'quantity' => (int) ($sale->quantity ?? 0),
            'unit_price' => floatval($sale->unit_price),
            'total_amount' => floatval($sale->total_amount),
            'purchase_price' => floatval($sale->purchase_price ?? 0),
            'total_cost' => $sale->resolvedCogsAmount(),
            'profit' => floatval($sale->profit ?? 0),
            'discount' => floatval($sale->discount ?? 0),
            'cogs_breakdown' => $sale->cogs_breakdown ?? [],
            'valuation_method' => $methodLabel,
            'notes' => $sale->notes,
            'pharmacist' => optional($sale->pharmacist)->name ?? 'System',
            'account' => $sale->financialAccount ? $sale->financialAccount->account_name : null,
        ]);
    }

    /**
     * Remove one walk-in sale line: restore inventory, drop stock movements, reverse journals.
     */
    protected function removeWalkInSaleLine(PharmacySale $lineSale): void
    {
        $lineSale->loadMissing(['returns']);

        $returnedQty = (int) $lineSale->returns->sum('quantity');
        if ($returnedQty > 0) {
            throw new \RuntimeException(
                "Cannot remove {$lineSale->medicine_name}: this line has returns. Use Returns & Refunds instead."
            );
        }

        $netQty = max(0, (int) $lineSale->quantity);
        if ($lineSale->medicine_id && $netQty > 0) {
            $medicine = Medicine::find($lineSale->medicine_id);
            if ($medicine) {
                $medicine->increment('stock_quantity', $netQty);
            }
        }

        if ($lineSale->medicine_id && $lineSale->sold_at) {
            $soldAt = $lineSale->sold_at instanceof Carbon
                ? $lineSale->sold_at
                : Carbon::parse($lineSale->sold_at);

            PharmacyTransaction::query()
                ->where('medicine_id', $lineSale->medicine_id)
                ->where('transaction_type', 'OUT')
                ->where('notes', 'like', '%Walk-in%')
                ->where('quantity', $lineSale->quantity)
                ->whereBetween('transaction_date', [
                    $soldAt->copy()->subMinutes(5),
                    $soldAt->copy()->addMinutes(5),
                ])
                ->delete();
        }

        $lineSale->delete();
    }

    /**
     * Keep walk-in batch financial transactions linked to the surviving sale lines.
     */
    protected function refreshWalkInBatchFinancialTransactionMeta(
        PharmacySale $leaderSale,
        Collection $activeSaleIds,
        Collection $searchSaleIds,
        string $medicineNames
    ): void {
        $saleIdsNote = $activeSaleIds->implode(',');

        $transactions = FinancialTransaction::query()
            ->where('source_type', PharmacySale::class)
            ->where(function ($query) use ($searchSaleIds) {
                $query->whereIn('source_id', $searchSaleIds->all());
                foreach ($searchSaleIds as $sid) {
                    $query->orWhere('notes', 'like', '%Sale IDs:%' . $sid . '%');
                }
            })
            ->orderBy('id')
            ->get();

        foreach ($transactions as $ft) {
            $notes = (string) ($ft->notes ?? '');
            if (preg_match('/Sale IDs:\s*[0-9,\s]+/', $notes)) {
                $notes = preg_replace('/Sale IDs:\s*[0-9,\s]+/', 'Sale IDs: ' . $saleIdsNote, $notes);
            } elseif ($saleIdsNote !== '') {
                $notes = trim($notes) . ' | Sale IDs: ' . $saleIdsNote;
            }

            $description = (string) ($ft->description ?? '');
            if (str_starts_with($description, 'Walk-in sale:')) {
                $description = 'Walk-in sale: ' . $medicineNames;
            }

            $ft->update([
                'source_id' => $leaderSale->id,
                'notes' => $notes,
                'description' => $description,
            ]);
        }
    }

    /**
     * Sync inventory OUT movement for a walk-in sale line after edit.
     */
    protected function syncWalkInSaleOutTransaction(PharmacySale $lineSale, Medicine $medicine, int $grossQty, float $unitPrice, float $lineTotal): void
    {
        if (! $lineSale->sold_at) {
            return;
        }

        $soldAt = $lineSale->sold_at instanceof Carbon
            ? $lineSale->sold_at
            : Carbon::parse($lineSale->sold_at);

        PharmacyTransaction::query()
            ->where('transaction_type', 'OUT')
            ->where(function ($query) use ($lineSale, $soldAt) {
                $query->where('notes', 'like', '%Walk-in cash sale #' . $lineSale->id . '%')
                    ->orWhere(function ($inner) use ($lineSale, $soldAt) {
                        $inner->where('notes', 'like', '%Walk-in%')
                            ->where('medicine_id', $lineSale->medicine_id)
                            ->where('quantity', $lineSale->quantity)
                            ->whereBetween('transaction_date', [
                                $soldAt->copy()->subMinutes(5),
                                $soldAt->copy()->addMinutes(5),
                            ]);
                    });
            })
            ->delete();

        PharmacyTransaction::create([
            'medicine_id' => $medicine->id,
            'transaction_type' => 'OUT',
            'batch_number' => $medicine->batch_no ?? null,
            'quantity' => $grossQty,
            'unit_price' => $unitPrice,
            'total_amount' => $lineTotal,
            'created_by' => Auth::id(),
            'transaction_date' => $soldAt,
            'notes' => 'Walk-in cash sale #' . $lineSale->id . ' (updated)',
        ]);
    }

    /**
     * Re-sync income-statement COGS / inventory journals for surviving walk-in lines.
     */
    protected function resyncWalkInBatchLineAccounting(Collection $saleIds): void
    {
        PharmacySale::query()
            ->whereIn('id', $saleIds->all())
            ->where('sale_type', 'walk-in')
            ->orderBy('id')
            ->each(function (PharmacySale $lineSale) {
                \App\Services\PharmacySaleAccountingService::updateJournalEntries($lineSale->fresh());
            });
    }

    /**
     * Show edit form for walk-in sale
     */
    public function editWalkInSale(PharmacySale $sale)
    {
        if ($sale->sale_type !== 'walk-in') {
            abort(404);
        }

        $batchSales = $this->resolveWalkInSaleBatchSales($sale)->sortBy('id')->values();
        $batchSales->load(['returns']);
        $batchSales->loadSum('returns', 'quantity');

        $qtyHeldByMedicine = [];
        foreach ($batchSales as $lineSale) {
            $returnedQty = (int) ($lineSale->returns_sum_quantity ?? $lineSale->returns->sum('quantity'));
            $returnedAmt = (float) $lineSale->returns->sum('total_amount');
            $lineSale->returned_quantity = $returnedQty;
            $lineSale->net_quantity = max(0, (int) $lineSale->quantity - $returnedQty);
            $lineSale->net_amount = max(0, (float) $lineSale->total_amount - $returnedAmt);

            if ($lineSale->medicine_id) {
                $qtyHeldByMedicine[$lineSale->medicine_id] = ($qtyHeldByMedicine[$lineSale->medicine_id] ?? 0) + $lineSale->net_quantity;
            }
        }

        $medicineIds = $batchSales->pluck('medicine_id')->filter()->unique();

        $medicines = Medicine::query()
            ->where(function ($query) use ($medicineIds) {
                $query->where('stock_quantity', '>', 0);
                if ($medicineIds->isNotEmpty()) {
                    $query->orWhereIn('id', $medicineIds->all());
                }
            })
            ->with(['typeOfMedicine', 'category'])
            ->orderBy('name')
            ->get();

        foreach ($medicines as $medicine) {
            $held = (int) ($qtyHeldByMedicine[$medicine->id] ?? 0);
            $medicine->setAttribute('effective_stock_for_edit', (int) $medicine->stock_quantity + $held);
        }

        $financialAccounts = FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        $hasReturns = $batchSales->contains(fn (PharmacySale $s) => (int) ($s->returned_quantity ?? 0) > 0);

        $batchMedicineSummary = $batchSales->map(function (PharmacySale $line) {
            return [
                'sale_id' => $line->id,
                'name' => $line->medicine_name ?? '—',
                'quantity' => (int) ($line->net_quantity ?? $line->quantity),
                'unit_price' => (float) ($line->unit_price ?? 0),
                'line_total' => (float) ($line->net_amount ?? $line->total_amount ?? 0),
            ];
        })->values();

        $batchGrossSubtotal = (float) $batchMedicineSummary->sum(fn (array $row) => $row['quantity'] * $row['unit_price']);
        $batchDiscountTotal = (float) $batchSales->sum(fn (PharmacySale $s) => (float) ($s->discount ?? 0));
        $batchGrandTotal = (float) $batchMedicineSummary->sum('line_total');

        return view('pharmacist.walk-in-sale-edit', compact(
            'sale',
            'batchSales',
            'medicines',
            'financialAccounts',
            'hasReturns',
            'batchMedicineSummary',
            'batchGrossSubtotal',
            'batchDiscountTotal',
            'batchGrandTotal',
        ));
    }

    /**
     * Update walk-in sale (supports multi-medicine batch: all lines must be posted together).
     */
    public function updateWalkInSale(Request $request, PharmacySale $sale)
    {
        if ($sale->sale_type !== 'walk-in') {
            abort(404);
        }

        $batchSales = $this->resolveWalkInSaleBatchSales($sale)->sortBy('id')->values();
        $batchSales->load(['returns']);
        $batchSales->loadSum('returns', 'quantity');
        $batchIds = $batchSales->pluck('id')->sort()->values();
        $leaderSale = $batchSales->first();

        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'items' => 'required|array|min:1',
            'items.*.sale_id' => 'required|exists:pharmacy_sales,id',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.quantity' => 'required|integer|min:0',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $itemIds = collect($validated['items'])->pluck('sale_id')->map(fn ($id) => (int) $id)->unique()->values();

        $invalidIds = $itemIds->diff($batchIds);
        if ($invalidIds->isNotEmpty()) {
            return back()->withErrors(['items' => 'Invalid sale line for this walk-in batch.'])->withInput();
        }

        if ($itemIds->isEmpty()) {
            return back()->withErrors(['items' => 'At least one medicine line must remain on this walk-in sale.'])->withInput();
        }

        $removedIds = $batchIds->diff($itemIds)->values();
        $originalBatchIds = $batchIds->values();

        $accountIds = $batchSales->pluck('financial_account_id')->filter()->unique();
        if ($accountIds->count() > 1) {
            return back()->withErrors(['error' => 'This sale batch has inconsistent financial accounts; please contact an administrator.'])->withInput();
        }

        $oldFinancialAccountId = (int) ($accountIds->first() ?? 0);
        $newFinancialAccountId = (int) $validated['financial_account_id'];
        $oldGrandTotal = (float) $batchSales->sum(function (PharmacySale $s) {
            $returnedAmt = (float) $s->returns->sum('total_amount');

            return max(0, (float) ($s->total_amount ?? 0) - $returnedAmt);
        });

        $preparedLines = [];
        foreach ($validated['items'] as $item) {
            $lineSale = $batchSales->firstWhere('id', (int) $item['sale_id']);
            if (! $lineSale || $lineSale->sale_type !== 'walk-in') {
                return back()->withErrors(['items' => 'Invalid sale line.'])->withInput();
            }

            $returnedQty = (int) ($lineSale->returns_sum_quantity ?? $lineSale->returns->sum('quantity'));
            $newNetQty = (int) $item['quantity'];
            if ($newNetQty < 1) {
                return back()->withErrors([
                    'items' => 'Each line must have at least 1 unit remaining after returns. Use Returns & Refunds to return more stock.',
                ])->withInput();
            }

            $newGrossQty = $returnedQty + $newNetQty;

            $medicine = Medicine::findOrFail($item['medicine_id']);
            $lineSubtotal = (float) $newGrossQty * (float) $item['unit_price'];
            $lineDiscount = min((float) ($item['discount'] ?? 0), $lineSubtotal);
            $lineGrossTotal = max(0.0, $lineSubtotal - $lineDiscount);
            $lineNetSubtotal = (float) $newNetQty * (float) $item['unit_price'];
            $lineNetDiscount = min((float) ($item['discount'] ?? 0), $lineNetSubtotal);
            $lineNetTotal = max(0.0, $lineNetSubtotal - $lineNetDiscount);

            $preparedLines[] = [
                'sale' => $lineSale,
                'medicine' => $medicine,
                'returned_qty' => $returnedQty,
                'net_quantity' => $newNetQty,
                'gross_quantity' => $newGrossQty,
                'unit_price' => (float) $item['unit_price'],
                'discount' => $lineDiscount,
                'total' => $lineGrossTotal,
                'net_total' => $lineNetTotal,
            ];
        }

        $newGrandTotal = (float) collect($preparedLines)->sum('net_total');
        $medicineNames = collect($preparedLines)->pluck('medicine')->map(fn (Medicine $m) => $m->name)->unique()->implode(', ');
        if ($medicineNames === '') {
            $medicineNames = 'Walk-in items';
        }

        $valuationService = new \App\Services\InventoryValuationService();

        DB::beginTransaction();
        try {
            foreach ($removedIds as $removedId) {
                $lineToRemove = $batchSales->firstWhere('id', (int) $removedId);
                if ($lineToRemove) {
                    $this->removeWalkInSaleLine($lineToRemove);
                }
            }

            $remainingSales = $batchSales->whereIn('id', $itemIds->all())->values();
            $leaderSale = $remainingSales->first() ?? PharmacySale::find($itemIds->first());
            if (! $leaderSale) {
                throw new \RuntimeException('Walk-in batch has no remaining sale lines.');
            }

            $saleIdsNote = $itemIds->sort()->implode(',');

            foreach ($preparedLines as $row) {
                /** @var PharmacySale $lineSale */
                $lineSale = $row['sale'];
                /** @var Medicine $medicine */
                $medicine = $row['medicine']->fresh();
                $returnedQty = (int) $row['returned_qty'];
                $newNetQty = (int) $row['net_quantity'];
                $newGrossQty = (int) $row['gross_quantity'];
                $newUnitPrice = $row['unit_price'];
                $newDiscount = $row['discount'];
                $newTotal = $row['total'];

                $oldMedicineId = (int) $lineSale->medicine_id;
                $oldNetQty = max(0, (int) $lineSale->quantity - $returnedQty);

                $cogsResult = $valuationService->calculateCostOfGoodsSoldWithBreakdown(
                    $medicine->id,
                    $newGrossQty,
                    $lineSale->sold_at ?? now(),
                    $lineSale->id
                );
                $newTotalCost = (float) ($cogsResult['total_cost'] ?? 0);
                $newPurchasePrice = $newGrossQty > 0 ? ($newTotalCost / $newGrossQty) : 0.0;

                if ($oldMedicineId === (int) $medicine->id) {
                    $quantityDifference = $newNetQty - $oldNetQty;
                    if ($quantityDifference > 0) {
                        $effectiveAvailable = (int) $medicine->stock_quantity + $oldNetQty;
                        if ($effectiveAvailable < $newNetQty) {
                            DB::rollBack();

                            return back()->withErrors([
                                'items' => "Insufficient stock for {$medicine->name}. Available for this update: {$effectiveAvailable}",
                            ])->withInput();
                        }
                        $medicine->decrement('stock_quantity', $quantityDifference);
                    } elseif ($quantityDifference < 0) {
                        $medicine->increment('stock_quantity', abs($quantityDifference));
                    }
                } else {
                    if ($oldMedicineId) {
                        $oldMedicine = Medicine::find($oldMedicineId);
                        if ($oldMedicine) {
                            $oldMedicine->increment('stock_quantity', $oldNetQty);
                        }
                    }
                    $medicine->refresh();
                    if ($medicine->stock_quantity < $newNetQty) {
                        DB::rollBack();

                        return back()->withErrors([
                            'items' => "Insufficient stock for {$medicine->name}. Available: {$medicine->stock_quantity}",
                        ])->withInput();
                    }
                    $medicine->decrement('stock_quantity', $newNetQty);
                }

                PharmacySale::withoutEvents(function () use (
                    $lineSale,
                    $medicine,
                    $newGrossQty,
                    $newUnitPrice,
                    $newPurchasePrice,
                    $newTotal,
                    $newTotalCost,
                    $cogsResult,
                    $newDiscount,
                    $newFinancialAccountId,
                    $validated
                ) {
                    $lineSale->update([
                        'medicine_id' => $medicine->id,
                        'medicine_name' => $medicine->name,
                        'type_of_medicine_id' => $medicine->type_of_medicine_id,
                        'quantity' => $newGrossQty,
                        'unit_price' => $newUnitPrice,
                        'purchase_price' => $newPurchasePrice,
                        'total_amount' => $newTotal,
                        'total_cost' => $newTotalCost,
                        'cogs_breakdown' => $cogsResult['breakdown'] ?? [],
                        'discount' => $newDiscount,
                        'financial_account_id' => $newFinancialAccountId,
                        'profit' => $newTotal - $newTotalCost,
                        'notes' => $validated['notes'] ?? null,
                    ]);
                });

                $this->syncWalkInSaleOutTransaction($lineSale->fresh(), $medicine, $newGrossQty, $newUnitPrice, $newTotal);
            }

            $this->resyncWalkInBatchLineAccounting($itemIds->sort()->values());

            if ($oldFinancialAccountId !== $newFinancialAccountId) {
                $oldAccount = FinancialAccount::find($oldFinancialAccountId);
                $newAccount = FinancialAccount::findOrFail($newFinancialAccountId);

                if ($oldAccount && $oldGrandTotal > 0) {
                    $oldPreviousBalance = $oldAccount->current_balance;
                    $oldAccount->decrement('current_balance', $oldGrandTotal);
                    $oldAccount->refresh();
                    FinancialTransaction::create([
                        'financial_account_id' => $oldAccount->id,
                        'transaction_type' => 'expense',
                        'source_type' => 'App\\Models\\PharmacySale',
                        'source_id' => $leaderSale->id,
                        'amount' => $oldGrandTotal,
                        'previous_balance' => $oldPreviousBalance,
                        'new_balance' => $oldAccount->current_balance,
                        'payment_method' => 'cash',
                        'description' => 'Reversal: Walk-in batch update',
                        'notes' => "Batch removed from {$oldAccount->account_name}. Sale IDs: {$saleIdsNote}",
                        'created_by' => Auth::id(),
                        'status' => 'completed',
                        'transaction_date' => now(),
                    ]);
                }

                if ($newGrandTotal > 0) {
                    $newPreviousBalance = $newAccount->current_balance;
                    $newAccount->credit($newGrandTotal);
                    $newAccount->refresh();
                    FinancialTransaction::create([
                        'financial_account_id' => $newAccount->id,
                        'transaction_type' => 'income',
                        'source_type' => 'App\\Models\\PharmacySale',
                        'source_id' => $leaderSale->id,
                        'amount' => $newGrandTotal,
                        'previous_balance' => $newPreviousBalance,
                        'new_balance' => $newAccount->current_balance,
                        'payment_method' => 'cash',
                        'description' => 'Walk-in sale: ' . $medicineNames,
                        'notes' => "Batch update — added to {$newAccount->account_name}. Sale IDs: {$saleIdsNote}",
                        'created_by' => Auth::id(),
                        'status' => 'completed',
                        'transaction_date' => $leaderSale->sold_at ?? now(),
                    ]);
                }
            } elseif (abs($newGrandTotal - $oldGrandTotal) > 0.0001) {
                $account = FinancialAccount::findOrFail($newFinancialAccountId);
                $difference = $newGrandTotal - $oldGrandTotal;

                if ($difference > 0) {
                    $previousBalance = $account->current_balance;
                    $account->credit($difference);
                    $account->refresh();
                    FinancialTransaction::create([
                        'financial_account_id' => $account->id,
                        'transaction_type' => 'income',
                        'source_type' => 'App\\Models\\PharmacySale',
                        'source_id' => $leaderSale->id,
                        'amount' => $difference,
                        'previous_balance' => $previousBalance,
                        'new_balance' => $account->current_balance,
                        'payment_method' => 'cash',
                        'description' => 'Adjustment: Walk-in batch update',
                        'notes' => 'Batch total increased by $' . number_format($difference, 2) . ". Sale IDs: {$saleIdsNote}",
                        'created_by' => Auth::id(),
                        'status' => 'completed',
                        'transaction_date' => $leaderSale->sold_at ?? now(),
                    ]);
                } elseif ($difference < 0) {
                    $previousBalance = $account->current_balance;
                    $account->decrement('current_balance', abs($difference));
                    $account->refresh();
                    FinancialTransaction::create([
                        'financial_account_id' => $account->id,
                        'transaction_type' => 'expense',
                        'source_type' => 'App\\Models\\PharmacySale',
                        'source_id' => $leaderSale->id,
                        'amount' => abs($difference),
                        'previous_balance' => $previousBalance,
                        'new_balance' => $account->current_balance,
                        'payment_method' => 'cash',
                        'description' => 'Adjustment: Walk-in batch update',
                        'notes' => 'Batch total decreased by $' . number_format(abs($difference), 2) . ". Sale IDs: {$saleIdsNote}",
                        'created_by' => Auth::id(),
                        'status' => 'completed',
                        'transaction_date' => $leaderSale->sold_at ?? now(),
                    ]);
                }
            }

            $this->refreshWalkInBatchFinancialTransactionMeta(
                $leaderSale,
                $itemIds->sort()->values(),
                $originalBatchIds,
                $medicineNames
            );

            foreach (array_unique(array_filter([$oldFinancialAccountId, $newFinancialAccountId])) as $aid) {
                $acct = FinancialAccount::find($aid);
                if ($acct) {
                    $acct->recalculateBalance();
                }
            }

            DB::commit();

            Cache::forget('pharmacy.walkin.header_stats.' . Carbon::today()->toDateString());

            return redirect()->route('pharmacist.walk-in-sale')
                ->with('success', '✅ Walk-in sale updated successfully! Financial accounts and inventory have been updated.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Failed to update sale: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Delete walk-in sale
     */
    public function deleteWalkInSale(PharmacySale $sale)
    {
        if ($sale->sale_type !== 'walk-in') {
            return redirect()->route('pharmacist.walk-in-sale')
                ->with('error', 'Only walk-in sales can be deleted here.');
        }

        try {
            DB::beginTransaction();

            // Restore stock
            if ($sale->medicine_id) {
                $medicine = Medicine::find($sale->medicine_id);
                if ($medicine) {
                    $medicine->updateStock($sale->quantity, 'IN');
                }
            }

            // Delete related transaction
            PharmacyTransaction::where('notes', 'LIKE', '%Walk-in%')
                ->where('medicine_id', $sale->medicine_id)
                ->where('quantity', $sale->quantity)
                ->where('transaction_date', '>=', $sale->sold_at->subMinutes(5))
                ->where('transaction_date', '<=', $sale->sold_at->addMinutes(5))
                ->delete();

            // Delete sale
            $sale->delete();

            DB::commit();

            return redirect()->route('pharmacist.walk-in-sale')
                ->with('success', '✅ Walk-in sale deleted successfully and stock restored.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to delete sale: ' . $e->getMessage());
        }
    }

    /**
     * Inventory Management - Overview
     */
    public function inventory()
    {
        $today = now()->toDateString();
        $expiringLimit = now()->addDays(30)->toDateString();

        $medicines = Medicine::query()
            ->select([
                'id', 'name', 'generic_name', 'sku', 'manufacturer', 'stock_quantity',
                'min_stock_level', 'unit_price', 'cost', 'average_purchase_price', 'total_cost',
                'expiry_date', 'category_id', 'type_of_medicine_id', 'medicine_type',
            ])
            ->with(['category:id,name', 'typeOfMedicine:id,type_name'])
            ->orderBy('name')
            ->get();

        $this->enrichMedicinesWithValuationCosts($medicines);

        $inventoryStats = Medicine::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN stock_quantity > 0 THEN 1 ELSE 0 END) as in_stock')
            ->selectRaw('SUM(CASE WHEN stock_quantity <= 0 THEN 1 ELSE 0 END) as out_of_stock')
            ->selectRaw('SUM(CASE WHEN stock_quantity > 0 AND stock_quantity <= min_stock_level THEN 1 ELSE 0 END) as low_stock')
            ->selectRaw('SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date < ? THEN 1 ELSE 0 END) as expired', [$today])
            ->selectRaw('SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date >= ? AND expiry_date <= ? THEN 1 ELSE 0 END) as expiring_soon', [$today, $expiringLimit])
            ->first();

        $lowStockMedicines = Medicine::query()
            ->select('id', 'name', 'stock_quantity', 'min_stock_level')
            ->whereColumn('stock_quantity', '<=', 'min_stock_level')
            ->where('stock_quantity', '>', 0)
            ->orderBy('stock_quantity')
            ->limit(6)
            ->get();

        $expiredMedicines = Medicine::query()
            ->select('id', 'name', 'expiry_date')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', $today)
            ->orderBy('expiry_date')
            ->limit(6)
            ->get();

        $expiringSoonMedicines = Medicine::query()
            ->select('id', 'name', 'expiry_date')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $expiringLimit)
            ->orderBy('expiry_date')
            ->limit(6)
            ->get();

        $categories = \App\Models\MedicineCategory::orderBy('name')->get(['id', 'name']);
        $typeOfMedicines = TypeOfMedicine::active()->orderBy('type_name')->get(['id', 'type_name']);

        return view('pharmacist.inventory', compact(
            'medicines',
            'inventoryStats',
            'lowStockMedicines',
            'expiredMedicines',
            'expiringSoonMedicines',
            'categories',
            'typeOfMedicines'
        ));
    }

    /**
     * Show inventory restore form for a medicine.
     */
    public function showInventoryRestoreForm(Medicine $medicine)
    {
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Pharmacist'])) {
            abort(403, 'Only Admins and Pharmacists can restore inventory.');
        }

        // Get all restore history (no limit to show all records)
        $restores = $medicine->inventoryRestores()
            ->with('performedBy')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('pharmacist.inventory-restore', compact('medicine', 'restores', 'userRole'));
    }

    /**
     * Process inventory restore for a medicine.
     */
    public function processInventoryRestore(Request $request, Medicine $medicine)
    {
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Pharmacist'])) {
            abort(403, 'Only Admins and Pharmacists can restore inventory.');
        }

        $validated = $request->validate([
            'restore_type' => 'required|in:full,partial',
            'quantity'     => 'required|integer|min:1',
            'reason'       => 'nullable|string|max:500',
            'notes'        => 'nullable|string|max:500',
        ]);

        // Only Admin can perform full restore
        if ($validated['restore_type'] === 'full' && $userRole !== 'Admin') {
            return back()->withErrors(['restore_type' => 'Only Admin can perform a full restore.'])
                ->withInput();
        }

        // Cannot return more than current stock
        if ($validated['quantity'] > $medicine->stock_quantity) {
            return back()->withErrors([
                'quantity' => "Cannot return more than current stock ({$medicine->stock_quantity}).",
            ])->withInput();
        }

        // Perform restore via service (handles stock update + logging)
        $service = app(\App\Services\InventoryRestoreService::class);
        $service->restore($medicine, $validated['quantity'], $validated['restore_type'], $validated['reason'] ?? null, $validated['notes'] ?? null);

        return redirect()->route('pharmacist.inventory')
            ->with('success', "✅ Inventory restored successfully for {$medicine->name}.");
    }

    /**
     * List all restore inventory records
     */
    public function restoreInventoryList(Request $request)
    {
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Pharmacist'])) {
            abort(403, 'Only Admins and Pharmacists can view restore inventory.');
        }

        // Build query for Inventory Restores
        $restoreQuery = InventoryRestore::with([
            'medicine.category',
            'performedBy'
        ]);

        // Build query for Purchase Returns
        $returnQuery = \App\Models\PurchaseReturn::with([
            'medicine.category',
            'processedBy',
            'purchase'
        ]);

        // Search filter for Inventory Restores
        if ($request->filled('search')) {
            $search = $request->search;
            $restoreQuery->where(function($q) use ($search) {
                $q->whereHas('medicine', function($medicineQuery) use ($search) {
                    $medicineQuery->where('name', 'LIKE', "%{$search}%");
                })
                ->orWhereHas('performedBy', function($userQuery) use ($search) {
                    $userQuery->where('name', 'LIKE', "%{$search}%");
                })
                ->orWhere('notes', 'LIKE', "%{$search}%");
            });
        }

        // Search filter for Purchase Returns
        if ($request->filled('search')) {
            $search = $request->search;
            $returnQuery->where(function($q) use ($search) {
                $q->where('return_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('medicine', function($medicineQuery) use ($search) {
                      $medicineQuery->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('processedBy', function($userQuery) use ($search) {
                      $userQuery->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhere('notes', 'LIKE', "%{$search}%")
                  ->orWhere('reason', 'LIKE', "%{$search}%");
            });
        }

        // Date filters for Inventory Restores
        if ($request->filled('from_date')) {
            $restoreQuery->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $restoreQuery->whereDate('created_at', '<=', $request->to_date);
        }

        // Date filters for Purchase Returns
        if ($request->filled('from_date')) {
            $returnQuery->whereDate('return_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $returnQuery->whereDate('return_date', '<=', $request->to_date);
        }

        // Medicine filter
        if ($request->filled('medicine_id')) {
            $restoreQuery->where('medicine_id', $request->medicine_id);
            $returnQuery->where('medicine_id', $request->medicine_id);
        }

        // Restore type filter (only for Inventory Restores)
        if ($request->filled('restore_type')) {
            $restoreQuery->where('restore_type', $request->restore_type);
        }

        // Get all records
        $inventoryRestores = $restoreQuery->get();
        $purchaseReturns = $returnQuery->get();
        
        // Apply record type filter if specified (restore vs return)
        if ($request->filled('record_type')) {
            if ($request->record_type === 'restore') {
                $purchaseReturns = collect();
            } elseif ($request->record_type === 'return') {
                $inventoryRestores = collect();
            }
        }

        // Combine and transform into unified format
        $combinedRecords = collect();
        
        // Add Inventory Restores
        foreach ($inventoryRestores as $restore) {
            $combinedRecords->push((object)[
                'type' => 'restore',
                'id' => $restore->id,
                'date' => $restore->created_at,
                'medicine' => $restore->medicine,
                'quantity' => $restore->restored_quantity,
                'stock_before' => $restore->previous_quantity,
                'stock_after' => $restore->new_quantity,
                'cost_before' => $restore->previous_total_cost ?? 0,
                'cost_after' => $restore->new_total_cost ?? 0,
                'performed_by' => $restore->performedBy,
                'notes' => $restore->notes,
                'restore_type' => $restore->restore_type,
                'reference' => 'Inventory Restore',
            ]);
        }

        // Add Purchase Returns
        foreach ($purchaseReturns as $return) {
            $combinedRecords->push((object)[
                'type' => 'return',
                'id' => $return->id,
                'date' => $return->return_date,
                'medicine' => $return->medicine,
                'quantity' => $return->returned_quantity,
                'stock_before' => $return->inventory_quantity_before ?? 0,
                'stock_after' => $return->inventory_quantity_after ?? 0,
                'cost_before' => $return->inventory_value_before ?? 0,
                'cost_after' => $return->inventory_value_after ?? 0,
                'performed_by' => $return->processedBy,
                'notes' => $return->notes ?? $return->reason,
                'restore_type' => 'Purchase Return',
                'reference' => $return->purchase->invoice_number ?? 'N/A',
            ]);
        }

        // Sort by date descending
        $combinedRecords = $combinedRecords->sortByDesc(function($record) {
            return $record->date;
        });

        // Paginate manually
        $page = $request->get('page', 1);
        $perPage = 50;
        $total = $combinedRecords->count();
        $items = $combinedRecords->slice(($page - 1) * $perPage, $perPage)->values();
        
        // Create paginator manually
        $restores = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Get all medicines for filter dropdown
        $medicines = Medicine::orderBy('name')->get();

        // Calculate summary statistics (combined)
        $totalRestores = InventoryRestore::count();
        $totalReturns = \App\Models\PurchaseReturn::count();
        $totalRecords = $totalRestores + $totalReturns;
        
        $todayRestores = InventoryRestore::whereDate('created_at', Carbon::today())->count();
        $todayReturns = \App\Models\PurchaseReturn::whereDate('return_date', Carbon::today())->count();
        $todayTotal = $todayRestores + $todayReturns;
        
        $monthRestores = InventoryRestore::whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->count();
        $monthReturns = \App\Models\PurchaseReturn::whereMonth('return_date', Carbon::now()->month)
            ->whereYear('return_date', Carbon::now()->year)
            ->count();
        $monthTotal = $monthRestores + $monthReturns;
        
        $totalQuantityRestored = InventoryRestore::sum('restored_quantity');
        $totalQuantityReturned = \App\Models\PurchaseReturn::sum('returned_quantity');
        $totalQuantity = $totalQuantityRestored + $totalQuantityReturned;

        return view('pharmacist.restore-inventory-list', compact(
            'restores',
            'medicines',
            'totalRestores',
            'todayRestores',
            'monthRestores',
            'totalQuantityRestored',
            'totalRecords',
            'todayTotal',
            'monthTotal',
            'totalQuantity'
        ));
    }

    /**
     * View medicine details (AJAX)
     */
    public function viewMedicine(Medicine $medicine)
    {
        $valuationService = new InventoryValuationService();
        $stockCosts = $valuationService->resolveMedicineStockCost($medicine);

        // Aggregate purchase (IN) transactions
        $purchaseQuery = PharmacyTransaction::where('medicine_id', $medicine->id)
            ->where('transaction_type', 'IN');

        $totalPurchasedQty   = (int) $purchaseQuery->sum('quantity');
        $totalPurchaseCost   = (float) $purchaseQuery->sum('total_amount');
        $purchaseUnitCost    = $totalPurchasedQty > 0
            ? $totalPurchaseCost / $totalPurchasedQty
            : 0;

        // Aggregate sales (OUT) transactions via PharmacySale
        $salesQuery = PharmacySale::where('medicine_id', $medicine->id);

        $totalSoldQty        = (int) $salesQuery->sum('quantity');
        $totalSellingValue   = (float) $salesQuery->sum('total_amount');

        // Profit = total selling value - total purchase cost
        $profit              = $totalSellingValue - $totalPurchaseCost;

        return response()->json([
            'id' => $medicine->id,
            'name' => $medicine->name,
            'generic_name' => $medicine->generic_name,
            'medicine_type' => $medicine->medicine_type,
            'sku' => $medicine->sku,
            'manufacturer' => $medicine->manufacturer,
            'stock_quantity' => $medicine->stock_quantity,
            'min_stock_level' => $medicine->min_stock_level,
            'unit_price' => $medicine->unit_price,
            'expiry_date' => $medicine->expiry_date ? Carbon::parse($medicine->expiry_date)->format('Y-m-d') : null,
            'description' => $medicine->description,
            'inventory_unit_cost' => $stockCosts['unit_cost'],
            'inventory_total_cost' => $stockCosts['total_cost'],

            // Inventory analytics
            'purchase_unit_cost'      => round($purchaseUnitCost, 2),
            'total_purchased_qty'     => $totalPurchasedQty,
            'total_sold_qty'          => $totalSoldQty,
            'total_purchase_cost'     => round($totalPurchaseCost, 2),
            'total_selling_value'     => round($totalSellingValue, 2),
            'profit'                  => round($profit, 2),
        ]);
    }

    /**
     * Get medicine data for editing (AJAX)
     */
    public function editMedicine(Medicine $medicine)
    {
        $typeOfMedicines = TypeOfMedicine::active()->orderBy('type_name')->get();
        $categories = \App\Models\MedicineCategory::orderBy('name')->get();
        
        return response()->json([
            'id' => $medicine->id,
            'name' => $medicine->name,
            'generic_name' => $medicine->generic_name,
            'medicine_type' => $medicine->medicine_type,
            'type_of_medicine_id' => $medicine->type_of_medicine_id,
            'category_id' => $medicine->category_id,
            'manufacturer' => $medicine->manufacturer,
            'stock_quantity' => $medicine->stock_quantity,
            'cost' => $medicine->cost ?? $medicine->average_purchase_price ?? 0,
            'unit_price' => $medicine->unit_price,
            'min_stock_level' => $medicine->min_stock_level,
            'description' => $medicine->description,
            'type_of_medicines' => $typeOfMedicines->map(function($type) {
                return [
                    'id' => $type->id,
                    'type_name' => $type->type_name,
                ];
            }),
            'categories' => $categories->map(function($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                ];
            }),
        ]);
    }

    /**
     * Update medicine details
     */
    public function updateMedicine(Request $request, Medicine $medicine)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'generic_name' => 'nullable|string|max:255',
            'type_of_medicine_id' => 'nullable|exists:type_of_medicines,id',
            'category_id' => 'nullable|exists:medicine_categories,id',
            'manufacturer' => 'nullable|string|max:255',
            'stock_quantity' => 'required|integer|min:0',
            'cost' => 'nullable|numeric|min:0',
            'unit_price' => 'required|numeric|min:0',
            'min_stock_level' => 'required|integer|min:0',
            'description' => 'nullable|string',
        ]);

        try {
            // Ensure numeric fields are properly cast
            if (isset($validated['stock_quantity'])) {
                $validated['stock_quantity'] = (int) $validated['stock_quantity'];
            }
            if (isset($validated['cost'])) {
                $validated['cost'] = (float) $validated['cost'];
            }
            if (isset($validated['unit_price'])) {
                $validated['unit_price'] = (float) $validated['unit_price'];
            }
            if (isset($validated['min_stock_level'])) {
                $validated['min_stock_level'] = (int) $validated['min_stock_level'];
            }
            
            $medicine->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Medicine updated successfully'
            ]);
        } catch (\Exception $e) {
            \Log::error('Medicine update error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error updating medicine: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete medicine
     */
    public function deleteMedicine(Medicine $medicine)
    {
        try {
            // Check if medicine has sales history
            $hasSales = PharmacySale::where('medicine_id', $medicine->id)->exists();
            
            if ($hasSales) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete medicine with existing sales history'
                ], 400);
            }

            // Check if medicine has pending prescriptions
            $hasPrescriptions = Prescription::where('status', 'pending')
                ->whereHas('medicines', function($query) use ($medicine) {
                    $query->where('medicine_id', $medicine->id);
                })
                ->exists();
            
            if ($hasPrescriptions) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete medicine with pending prescriptions'
                ], 400);
            }

            $medicine->delete();

            return response()->json([
                'success' => true,
                'message' => 'Medicine deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting medicine: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show restock form
     */
    public function showRestockForm()
    {
        $medicines = Medicine::with(['category', 'typeOfMedicine'])->orderBy('name')->get();
        $suppliers = Supplier::active()->orderBy('name')->get();
        $financialAccounts = $this->cashBankAccountsForPurchases()
            ->map(function (FinancialAccount $account) {
                $account->setAttribute('display_balance', $account->recalculateBalance());

                return $account;
            });

        return view('pharmacist.restock', compact('medicines', 'suppliers', 'financialAccounts'));
    }

    /**
     * Process restock - Add stock and calculate properly
     */
    public function processRestock(Request $request)
    {
        $validated = $request->validate([
            'medicine_id' => 'required|exists:medicines,id',
            'supplier_id' => 'required|exists:suppliers,id',
            'batch_number' => 'nullable|string|max:255',
            'quantity' => 'required|integer|min:1',
            'unit_price' => 'required|numeric|min:0.01',
            'payment_type' => 'required|in:cash,on_account',
            'financial_account_id' => 'required_if:payment_type,cash|nullable|exists:financial_accounts,id',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $medicine = Medicine::findOrFail($validated['medicine_id']);
            $supplier = Supplier::findOrFail($validated['supplier_id']);
            
            $oldStock = $medicine->stock_quantity;
            $oldCost = $medicine->cost ?? 0;
            $oldTotalCost = $medicine->total_cost ?? 0;
            
            // Calculate purchase details
            $purchasePrice = $validated['unit_price'];
            $quantity = $validated['quantity'];
            $totalCost = $quantity * $purchasePrice; // Total cost for this restock
            
            // Calculate new average purchase price (weighted average)
            $totalQuantity = $oldStock + $quantity;
            if ($totalQuantity > 0) {
                $newAveragePrice = (($oldStock * $oldCost) + ($quantity * $purchasePrice)) / $totalQuantity;
            } else {
                $newAveragePrice = $purchasePrice;
            }
            
            // Calculate new total cost
            $newTotalCost = $oldTotalCost + $totalCost;

            // Create Purchase Record for tracking
            // CRITICAL: Set stock_type to 'purchased' so it's counted in supplier balances
            $purchase = \App\Models\MedicinePurchase::create([
                'medicine_id' => $medicine->id,
                'supplier_id' => $validated['supplier_id'],
                'stock_type' => 'purchased', // CRITICAL: Must be 'purchased' for supplier balance calculation
                'payment_type' => $validated['payment_type'],
                'financial_account_id' => $validated['payment_type'] === 'cash' ? $validated['financial_account_id'] : null,
                'category' => $medicine->category ? $medicine->category->name : 'Pharmacy',
                'quantity' => $quantity,
                'purchase_price' => $purchasePrice,
                'total_cost' => $totalCost,
                'net_cost' => $totalCost, // Set net_cost = total_cost (no discount in restock)
                'purchase_date' => now(),
                'batch_number' => $validated['batch_number'] ?? $medicine->batch_no,
                'expiry_date' => $medicine->expiry_date,
                'notes' => 'Restock: ' . ($validated['notes'] ?? 'Quick restock'),
                'added_by' => Auth::id(),
            ]);

            // Create IN transaction
            $transaction = PharmacyTransaction::create([
                'medicine_id' => $medicine->id,
                'transaction_type' => 'IN',
                'batch_number' => $validated['batch_number'] ?? $medicine->batch_no,
                'quantity' => $quantity,
                'unit_price' => $purchasePrice,
                'total_amount' => $totalCost,
                'created_by' => Auth::id(),
                'transaction_date' => now(),
                'notes' => "Restock from {$supplier->name} - Purchase: {$purchase->invoice_number}. " . ($validated['notes'] ?? ''),
            ]);

            // Update medicine stock and costs
            $medicine->stock_quantity += $quantity;
            $medicine->quantity_purchased += $quantity;
            $medicine->cost = $newAveragePrice; // Update average purchase price
            $medicine->average_purchase_price = $newAveragePrice;
            $medicine->total_cost = $newTotalCost; // Update total cost
            $medicine->supplier_id = $validated['supplier_id']; // Ensure supplier is linked
            if ($validated['batch_number']) {
                $medicine->batch_no = $validated['batch_number'];
            }
            $medicine->save();

            // Audit log for inventory restock
            AuditLog::log('inventory_restock', $medicine, [
                'stock_quantity' => $oldStock,
                'cost' => $oldCost,
                'total_cost' => $oldTotalCost,
            ], [
                'purchase_id' => $purchase->id,
                'transaction_id' => $transaction->id,
                'quantity' => $quantity,
                'unit_price' => $purchasePrice,
                'total_cost' => $totalCost,
                'supplier_id' => $validated['supplier_id'],
                'supplier_name' => $supplier->name,
                'payment_type' => $validated['payment_type'],
                'financial_account_id' => $validated['financial_account_id'] ?? null,
                'stock_quantity' => $medicine->stock_quantity,
                'cost' => $newAveragePrice,
                'ending_stock_value' => $newTotalCost,
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($validated['payment_type'] === 'on_account') {
                \App\Services\MedicinePurchaseAccountingService::syncPurchaseJournalOnAccount(
                    $purchase->fresh(['medicine', 'supplier'])
                );
            } else {
                \App\Services\MedicinePurchaseAccountingService::syncPurchaseJournalCash(
                    $purchase->fresh(['medicine', 'supplier']),
                    (int) $validated['financial_account_id']
                );
            }

            DB::commit();

            return redirect()->route('pharmacist.inventory')
                ->with('success', "✅ Successfully restocked {$medicine->name}. Added {$quantity} units. New stock: {$medicine->stock_quantity}. Total cost: $" . number_format($totalCost, 2));
                
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Restock failed: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to process restock: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Show inventory adjustment form
     */
    public function showInventoryAdjustmentForm()
    {
        $this->authorize('inventory.adjust');

        $medicines = Medicine::with(['category', 'typeOfMedicine'])->orderBy('name')->get();
        
        // Calculate actual cost per unit for each medicine
        // Use the same calculation as InventoryValuationService to ensure consistency
        $valuationService = new \App\Services\InventoryValuationService();
        
        $medicines = $medicines->map(function($medicine) use ($valuationService) {
            $stockQuantity = $medicine->stock_quantity ?? 0;
            if ($stockQuantity > 0) {
                // Calculate actual cost per unit from purchase records
                // Use weighted average of remaining purchases after sales
                $purchases = \App\Models\MedicinePurchase::where('medicine_id', $medicine->id)
                    ->where('stock_type', 'purchased')
                    ->orderBy('purchase_date', 'asc')
                    ->orderBy('created_at', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();
                
                $sales = PharmacySale::where('medicine_id', $medicine->id)
                    ->orderBy('sold_at', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();
                
                // Build purchase queue with remaining quantities
                $purchaseQueue = [];
                foreach ($purchases as $purchase) {
                    $purchaseCost = (float) ($purchase->net_cost ?? $purchase->total_cost ?? 0);
                    if ($purchaseCost <= 0 && $purchase->purchase_price && $purchase->quantity) {
                        $purchaseCost = (float) $purchase->purchase_price * (float) $purchase->quantity;
                    }
                    $unitCost = $purchase->quantity > 0 ? ($purchaseCost / $purchase->quantity) : 0;
                    
                    $purchaseQueue[] = [
                        'quantity' => $purchase->quantity,
                        'unit_cost' => $unitCost,
                    ];
                }
                
                // Deduct sales from purchase queue (FIFO order)
                foreach ($sales as $sale) {
                    $saleQty = $sale->quantity ?? 0;
                    foreach ($purchaseQueue as &$purchase) {
                        if ($saleQty <= 0) break;
                        if ($purchase['quantity'] <= 0) continue;
                        
                        $deducted = min($purchase['quantity'], $saleQty);
                        $purchase['quantity'] -= $deducted;
                        $saleQty -= $deducted;
                    }
                }
                
                // Calculate weighted average cost from remaining purchases
                $totalRemainingCost = 0;
                $totalRemainingQty = 0;
                foreach ($purchaseQueue as $purchase) {
                    if ($purchase['quantity'] > 0) {
                        $totalRemainingCost += $purchase['quantity'] * $purchase['unit_cost'];
                        $totalRemainingQty += $purchase['quantity'];
                    }
                }
                
                if ($totalRemainingQty > 0) {
                    // Use weighted average of remaining purchases
                    $actualCostPerUnit = $totalRemainingCost / $totalRemainingQty;
                } elseif ($stockQuantity > 0) {
                    // Fallback: use medicine's cost field directly
                    $actualCostPerUnit = $medicine->cost ?? $medicine->average_purchase_price ?? 0;
                } else {
                    $actualCostPerUnit = 0;
                }
                
                $medicine->actual_cost_per_unit = round($actualCostPerUnit, 2);
            } else {
                $medicine->actual_cost_per_unit = $medicine->average_purchase_price ?? $medicine->cost ?? 0;
            }
            
            return $medicine;
        });
        
        $recentAdjustments = StockMovement::with(['medicine', 'user'])
            ->where('movement_type', 'Adjustment')
            ->latest()
            ->take(20)
            ->get();

        return view('pharmacist.inventory-adjustment', compact('medicines', 'recentAdjustments'));
    }

    /**
     * Process inventory adjustment with accounting entries
     */
    public function processInventoryAdjustment(Request $request)
    {
        $this->authorize('inventory.adjust');

        $validated = $request->validate([
            'medicine_id' => 'required|exists:medicines,id',
            'adjustment_type' => 'required|in:decrease,increase',
            'quantity' => 'required|integer|min:1',
            'unit_cost' => 'required|numeric|min:0.01',
            'adjustment_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $medicine = Medicine::findOrFail($validated['medicine_id']);
            $adjustmentType = $validated['adjustment_type'];
            $quantity = (int) $validated['quantity'];
            $unitCost = (float) $validated['unit_cost'];
            $adjustmentValue = $quantity * $unitCost;

            $oldStock = (int) ($medicine->stock_quantity ?? 0);
            $oldTotalCost = (float) ($medicine->total_cost ?? 0);

            if ($adjustmentType === 'decrease' && $quantity > $oldStock) {
                return back()->withErrors(['quantity' => 'Adjustment quantity exceeds current stock.'])->withInput();
            }

            $newStock = $adjustmentType === 'increase'
                ? $oldStock + $quantity
                : $oldStock - $quantity;

            $newTotalCost = $adjustmentType === 'increase'
                ? $oldTotalCost + $adjustmentValue
                : $oldTotalCost - $adjustmentValue;

            if ($newTotalCost < 0) {
                $newTotalCost = 0;
            }

            $newAverageCost = $newStock > 0 ? ($newTotalCost / $newStock) : 0;

            $medicine->update([
                'stock_quantity' => $newStock,
                'total_cost' => $newTotalCost,
                'cost' => $newAverageCost,
                'average_purchase_price' => $newAverageCost,
            ]);

            $stockMovement = StockMovement::create([
                'medicine_id' => $medicine->id,
                'movement_type' => 'Adjustment',
                'quantity' => $quantity,
                'reference_type' => 'inventory_adjustment',
                'reference_id' => $medicine->id,
                'notes' => ($adjustmentType === 'increase' ? 'Increase' : 'Decrease') . ' adjustment. ' . ($validated['notes'] ?? ''),
                'user_id' => Auth::id(),
            ]);

            $description = "Inventory Adjustment (" . ucfirst($adjustmentType) . ") - {$medicine->name}";
            $transactionDate = $validated['adjustment_date'] ?? now();

            $inventoryAccount = FinancialAccount::where('account_name', 'Inventory Valuation')
                ->where('status', 'active')
                ->first();

            if (!$inventoryAccount) {
                throw new \Exception('Inventory Valuation account not found. Please ensure it exists in Chart of Accounts.');
            }

            if ($adjustmentType === 'increase') {
                $creditAccount = FinancialAccount::where('account_name', 'Inventory Adjustment Gain/loss')
                    ->where('status', 'active')
                    ->first();

                if (!$creditAccount || $creditAccount->account_category !== 'Income') {
                    $creditAccount = FinancialAccount::where('account_name', 'Other Income')
                        ->where('status', 'active')
                        ->first();
                }

                if (!$creditAccount) {
                    throw new \Exception('Income account for inventory gain not found.');
                }

                $entries = [
                    [
                        'account_id' => $inventoryAccount->id,
                        'debit' => $adjustmentValue,
                        'credit' => 0,
                        'description' => $description,
                    ],
                    [
                        'account_id' => $creditAccount->id,
                        'debit' => 0,
                        'credit' => $adjustmentValue,
                        'description' => $description,
                    ],
                ];
            } else {
                $debitAccount = FinancialAccount::where('account_name', 'Inventory Adjustment loss')
                    ->where('status', 'active')
                    ->first();

                if (!$debitAccount) {
                    $debitAccount = FinancialAccount::where('account_name', 'Inventory Scrap loss')
                        ->where('status', 'active')
                        ->first();
                }

                if (!$debitAccount) {
                    $debitAccount = FinancialAccount::where('account_name', 'Expenses')
                        ->where('status', 'active')
                        ->first();
                }

                if (!$debitAccount) {
                    throw new \Exception('Expense account for inventory loss not found.');
                }

                $entries = [
                    [
                        'account_id' => $debitAccount->id,
                        'debit' => $adjustmentValue,
                        'credit' => 0,
                        'description' => $description,
                    ],
                    [
                        'account_id' => $inventoryAccount->id,
                        'debit' => 0,
                        'credit' => $adjustmentValue,
                        'description' => $description,
                    ],
                ];
            }

            $accountingService = app(\App\Services\DoubleEntryAccountingService::class);
            $accountingService->createJournalEntry(
                $entries,
                $description,
                'INV-ADJ-' . $stockMovement->id,
                StockMovement::class,
                $stockMovement->id,
                $transactionDate
            );

            AuditLog::log('inventory_adjustment', $medicine, [
                'stock_quantity' => $oldStock,
                'total_cost' => $oldTotalCost,
            ], [
                'adjustment_type' => $adjustmentType,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'adjustment_value' => $adjustmentValue,
                'stock_quantity' => $newStock,
                'total_cost' => $newTotalCost,
                'notes' => $validated['notes'] ?? null,
            ]);

            DB::commit();

            return redirect()->route('pharmacist.inventory.adjustment')
                ->with('success', "Inventory adjusted successfully. New stock for {$medicine->name}: {$newStock}.");
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Inventory adjustment failed: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to adjust inventory: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Transaction History
     */
    public function transactions(Request $request)
    {
        $query = PharmacyTransaction::with(['medicine.typeOfMedicine', 'pharmacist']);

        // Filters
        if ($request->filled('type')) {
            $query->where('transaction_type', $request->type);
        }

        if ($request->filled('medicine_id')) {
            $query->where('medicine_id', $request->medicine_id);
        }

        // Filter by medicine type (type_of_medicine_id)
        if ($request->filled('type_of_medicine_id')) {
            $query->whereHas('medicine', function($q) use ($request) {
                $q->where('type_of_medicine_id', $request->type_of_medicine_id);
            });
        }

        // Filter by sale type (for OUT transactions only)
        if ($request->filled('sale_type')) {
            $saleType = $request->sale_type;
            $query->where('transaction_type', 'OUT')
                  ->where(function($q) use ($saleType) {
                      if ($saleType === 'prescription') {
                          $q->where('notes', 'LIKE', '%Prescription%')
                            ->orWhere('notes', 'LIKE', '%prescription%');
                      } elseif ($saleType === 'invoice') {
                          $q->where('notes', 'LIKE', '%Invoice sale%');
                      } elseif ($saleType === 'walk-in') {
                          $q->where('notes', 'LIKE', '%Walk-in%')
                            ->orWhere('notes', 'LIKE', '%walk-in%');
                      }
                  });
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->byDateRange($request->from_date, $request->to_date);
        }

        if ($request->filled('purchase_from_date') || $request->filled('purchase_to_date')) {
            $purchaseFrom = $request->purchase_from_date ?? $request->purchase_to_date;
            $purchaseTo = $request->purchase_to_date ?? $request->purchase_from_date;

            $purchaseQuery = MedicinePurchase::query()
                ->whereDate('purchase_date', '>=', $purchaseFrom)
                ->whereDate('purchase_date', '<=', $purchaseTo);

            if ($request->filled('medicine_id')) {
                $purchaseQuery->where('medicine_id', $request->medicine_id);
            }

            $purchaseInvoiceNumbers = $purchaseQuery
                ->pluck('invoice_number')
                ->filter()
                ->unique()
                ->values();

            if ($purchaseInvoiceNumbers->isEmpty()) {
                $query->whereRaw('0 = 1');
            } else {
                $query->where('transaction_type', 'IN')
                    ->where(function ($inner) use ($purchaseInvoiceNumbers) {
                        foreach ($purchaseInvoiceNumbers as $invoiceNumber) {
                            $inner->orWhere('notes', 'like', '%' . $invoiceNumber . '%');
                        }
                    });
            }
        }

        $transactions = $query->orderBy('transaction_date', 'desc')->paginate(20);

        $invoiceNumbers = $transactions->getCollection()
            ->filter(fn (PharmacyTransaction $transaction) => $transaction->transaction_type === 'IN')
            ->map(fn (PharmacyTransaction $transaction) => PharmacyTransaction::extractInvoiceNumberFromNotes($transaction->notes))
            ->filter()
            ->unique()
            ->values();

        $purchasesByInvoice = $invoiceNumbers->isEmpty()
            ? collect()
            : MedicinePurchase::query()
                ->whereIn('invoice_number', $invoiceNumbers)
                ->get()
                ->keyBy('invoice_number');

        $transactions->getCollection()->transform(function (PharmacyTransaction $transaction) use ($purchasesByInvoice) {
            if ($transaction->transaction_type !== 'IN') {
                return $transaction;
            }

            $invoiceNumber = PharmacyTransaction::extractInvoiceNumberFromNotes($transaction->notes);
            $purchase = $invoiceNumber ? $purchasesByInvoice->get($invoiceNumber) : null;

            if ($purchase) {
                $transaction->setRelation('medicinePurchase', $purchase);
            }

            return $transaction;
        });

        $medicines = Medicine::with(['category', 'typeOfMedicine'])->orderBy('name')->get();

        $lastPurchaseDates = MedicinePurchase::query()
            ->selectRaw('medicine_id, MAX(purchase_date) as last_purchase_date')
            ->groupBy('medicine_id')
            ->pluck('last_purchase_date', 'medicine_id');

        $medicines->each(function (Medicine $medicine) use ($lastPurchaseDates) {
            $medicine->setAttribute('last_purchase_date', $lastPurchaseDates->get($medicine->id));
        });

        $typeOfMedicines = TypeOfMedicine::active()->orderBy('type_name')->get();

        return view('pharmacist.transactions', compact('transactions', 'medicines', 'typeOfMedicines'));
    }

    /**
     * Analytics Dashboard
     */
    public function analytics(Request $request, \App\Services\PharmacyAnalyticsService $analyticsService)
    {
        $fromDate = $request->filled('from_date')
            ? Carbon::parse($request->get('from_date'))->startOfDay()
            : Carbon::now()->subMonths(6)->startOfMonth()->startOfDay();
        $toDate = $request->filled('to_date')
            ? Carbon::parse($request->get('to_date'))->endOfDay()
            : Carbon::now()->endOfDay();

        $data = $analyticsService->getDashboardData($fromDate, $toDate);

        return view('pharmacist.analytics', array_merge($data, compact('fromDate', 'toDate')));
    }

    /**
     * View invoice
     */
    public function viewInvoice(PharmacyInvoice $invoice)
    {
        $invoice->load(['prescription', 'patient', 'pharmacist', 'sales.medicine', 'sales.returns', 'payments']);
        return view('pharmacist.invoice', compact('invoice'));
    }

    /**
     * Download invoice PDF
     */
    public function downloadInvoicePDF(PharmacyInvoice $invoice)
    {
        $invoice->load(['prescription', 'patient', 'pharmacist', 'sales.medicine', 'sales.returns', 'payments.receivedBy']);
        
        $pdf = PDF::loadView('pharmacist.invoice-pdf', compact('invoice'))
            ->setPaper('a4', 'portrait');

        $filename = 'invoice-' . $invoice->invoice_number . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * List all invoices
     */
    public function invoices(Request $request)
    {
        $query = PharmacyInvoice::with(['pharmacist', 'patient', 'payments', 'sales.medicine.category']);
        $categories = \App\Models\MedicineCategory::orderBy('name')->get();

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'LIKE', "%{$search}%")
                  ->orWhere('customer_name', 'LIKE', "%{$search}%")
                  ->orWhere('customer_phone', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('sale_type')) {
            $query->where('sale_type', $request->sale_type);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('category')) {
            $query->whereHas('sales.medicine.category', function ($q) use ($request) {
                $q->where('name', $request->category);
            });
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->byDateRange($request->from_date, $request->to_date);
        }

        $invoices = $query->orderBy('invoice_date', 'desc')->paginate(20);

        // Calculate statistics
        $paidTotal = PharmacyInvoice::paid()->sum('amount_paid');
        $paidCount = PharmacyInvoice::paid()->count();
        
        $unpaidTotal = PharmacyInvoice::unpaid()->sum('balance');
        $unpaidCount = PharmacyInvoice::unpaid()->count();
        
        $partiallyPaidTotal = PharmacyInvoice::partiallyPaid()->sum('amount_paid');
        $partiallyPaidBalance = PharmacyInvoice::partiallyPaid()->sum('balance');
        $partiallyPaidCount = PharmacyInvoice::partiallyPaid()->count();
        
        $totalRevenue = PharmacyInvoice::sum('amount_paid'); // Total collected so far
        $outstandingBalance = PharmacyInvoice::sum('balance'); // Total remaining
        
        $monthlyRevenue = PharmacyInvoice::whereMonth('invoice_date', Carbon::now()->month)
            ->whereYear('invoice_date', Carbon::now()->year)
            ->sum('amount_paid');
        
        $monthlyCount = PharmacyInvoice::whereMonth('invoice_date', Carbon::now()->month)
            ->whereYear('invoice_date', Carbon::now()->year)
            ->count();

        // Get financial accounts for the payment modal (only Bank and Cash accounts)
        $financialAccounts = FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        return view('pharmacist.invoices', compact(
            'invoices',
            'paidTotal',
            'paidCount',
            'unpaidTotal',
            'unpaidCount',
            'partiallyPaidTotal',
            'partiallyPaidBalance',
            'partiallyPaidCount',
            'totalRevenue',
            'outstandingBalance',
            'monthlyRevenue',
            'monthlyCount',
            'financialAccounts',
            'categories'
        ));
    }

    /**
     * Process invoice payment (Partial or Full)
     */
    public function processInvoicePayment(Request $request, PharmacyInvoice $invoice)
    {
        // Authorization check
        if (!in_array(Auth::user()->role, ['Admin', 'Pharmacist'])) {
            abort(403, 'Only pharmacists and admins can process payments.');
        }

        // Calculate current balance (fix for invoices with balance = 0)
        $currentBalance = $invoice->balance;
        if ($currentBalance <= 0 && ($invoice->amount_paid ?? 0) <= 0) {
            // Balance was never set, calculate it from grand_total
            $currentBalance = $invoice->grand_total;
        } else {
            // Recalculate to ensure accuracy
            $currentBalance = $invoice->grand_total - ($invoice->amount_paid ?? 0);
        }
        
        // Block if invoice is fully paid (no balance remaining)
        $amountPaid = $request->input('amount_paid', 0);
        if ($currentBalance <= 0) {
            if ($amountPaid > 0) {
                return back()->with('error', 'Invoice is already fully paid. Cannot add additional payments.');
            }
            // Allow 0.00 submission but don't process payment
            return back()->with('info', 'Invoice is already fully paid. No payment needed.');
        }

        // Dynamic validation rules based on balance
        $amountPaidRules = 'required|numeric|max:' . $currentBalance;
        if ($currentBalance > 0) {
            $amountPaidRules .= '|min:0.01';
        } else {
            $amountPaidRules .= '|min:0';
        }
        
        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'amount_paid' => $amountPaidRules,
            'discount' => 'nullable|numeric|min:0|max:' . $currentBalance,
            'payment_method' => 'required|in:cash,card,mobile,bank_transfer,insurance,other',
            'payment_status' => 'required|in:paid,unpaid,partial',
            'payment_date' => 'nullable|date',
            'payment_notes' => 'nullable|string|max:500',
        ]);

        // Get discount amount
        $discount = $validated['discount'] ?? 0;
        
        // Get total of all previous discounts from all payments
        $totalPreviousDiscounts = $invoice->payments()->sum('discount');
        $totalDiscounts = $totalPreviousDiscounts + $discount;
        
        // Calculate total amount due after all discounts
        $totalDueAfterDiscounts = max(0, $invoice->grand_total - $totalDiscounts);
        
        // Calculate balance after discount
        $balanceAfterDiscount = max(0, $currentBalance - $discount);
        
        // Additional validation: Ensure discount doesn't exceed balance
        if ($discount > $currentBalance) {
            return back()
                ->withErrors(['discount' => 'Discount cannot exceed the outstanding balance ($' . number_format($currentBalance, 2) . ').'])
                ->withInput();
        }
        
        // Additional validation: Ensure total discounts don't exceed grand total
        if ($totalDiscounts > $invoice->grand_total) {
            $maxAllowedDiscount = $invoice->grand_total - $totalPreviousDiscounts;
            return back()
                ->withErrors(['discount' => 'Total discounts cannot exceed the invoice total. Maximum discount allowed: $' . number_format($maxAllowedDiscount, 2) . '.'])
                ->withInput();
        }
        
        // Additional validation: Ensure paid amount doesn't exceed balance after discount
        if ($validated['amount_paid'] > $balanceAfterDiscount) {
            return back()
                ->withErrors(['amount_paid' => 'Amount paid cannot exceed the balance after discount ($' . number_format($balanceAfterDiscount, 2) . ').'])
                ->withInput();
        }

        // Ensure total paid (existing + new) doesn't exceed total invoice amount after all discounts
        $newTotalPaid = ($invoice->amount_paid ?? 0) + $validated['amount_paid'];
        if ($newTotalPaid > $totalDueAfterDiscounts) {
            $maxAllowedPayment = $totalDueAfterDiscounts - ($invoice->amount_paid ?? 0);
            return back()
                ->withErrors(['amount_paid' => 'Amount paid cannot exceed the balance after discount ($' . number_format($maxAllowedPayment, 2) . ').'])
                ->withInput();
        }

        try {
            DB::beginTransaction();

            // Add payment using model method (with discount and payment status)
            $payment = $invoice->addPayment(
                $validated['amount_paid'],
                $validated['payment_method'],
                $validated['payment_notes'] ?? null,
                Auth::id(),
                $discount,
                $validated['payment_status'], // Pass payment status to respect user's choice
                $validated['payment_date'] ?? null
            );

            // Recalculate balance and status to ensure accuracy after payment
            $invoice->recalculateBalanceAndStatus();
            $invoice->refresh();
            
            // If user selected "paid" and balance is effectively 0, ensure status is paid
            if ($validated['payment_status'] === 'paid' && $invoice->balance <= 0.01) {
                $invoice->payment_status = 'paid';
                $invoice->setAttribute('balance', 0.0);
                $invoice->save();
            }

            // Create financial transaction and update account balance
            $financialAccount = FinancialAccount::findOrFail($validated['financial_account_id']);
            $previousBalance = $financialAccount->current_balance;
            
            // Credit the account
            $financialAccount->credit($validated['amount_paid']);
            $newBalance = $financialAccount->current_balance;

            // Create financial transaction with full traceability
            $transactionNotes = ($validated['payment_notes'] ?? 'Invoice payment');
            if ($discount > 0) {
                $transactionNotes .= ' | Discount: $' . number_format($discount, 2);
            }
            $transactionNotes .= ' | Payment ID: ' . $payment->id . ' | Processed by: ' . Auth::user()->name;
            
            $financialTx = FinancialTransaction::create([
                'financial_account_id' => $validated['financial_account_id'],
                'transaction_type' => 'income',
                'source_type' => 'App\\Models\\PharmacyInvoice',
                'source_id' => $invoice->id,
                'amount' => $validated['amount_paid'],
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => $validated['payment_method'],
                'description' => 'Invoice payment: ' . $invoice->invoice_number . ' - ' . ($invoice->customer_name ?? 'Customer') . ($discount > 0 ? ' (Discount: $' . number_format($discount, 2) . ')' : ''),
                'notes' => $transactionNotes,
                'patient_id' => $invoice->patient_id,
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => $validated['payment_date'] ?? now(),
            ]);

            app(\App\Services\ServicePaymentAccountingService::class)->recordServicePayment(
                sourceType: PharmacyInvoice::class,
                sourceId: $invoice->id,
                cashAccount: $financialAccount,
                grossAmount: (float) $invoice->grand_total,
                discountAmount: (float) $totalDiscounts,
                amountPaid: (float) $validated['amount_paid'],
                transactionDate: $validated['payment_date'] ?? now(),
                descriptionPrefix: 'Pharmacy Invoice'
            );

            $receiptAccounting = $invoice->fresh()->latestReceiptAccountingTransaction();
            if ($receiptAccounting && $financialTx) {
                app(\App\Services\ServiceAccountingLinkService::class)->linkFinancialTransaction($financialTx, $receiptAccounting);
            }

            // Update invoice financial_account_id if not set
            if (!$invoice->financial_account_id) {
                $invoice->financial_account_id = $validated['financial_account_id'];
                $invoice->save();
            }

            DB::commit();

            $message = $invoice->isFullyPaid() 
                ? '✅ Payment processed! Invoice #' . $invoice->invoice_number . ' is now FULLY PAID.'
                : '✅ Partial payment of $' . number_format((float) $validated['amount_paid'], 2) . ' recorded. Remaining balance: $' . number_format((float) ($invoice->balance ?? 0), 2);

            return redirect()->route('pharmacist.invoices')
                ->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to process payment: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * View payment history for an invoice
     */
    public function viewPaymentHistory(PharmacyInvoice $invoice)
    {
        try {
            $invoice->load([
                'financialAccount',
                'payments' => fn ($q) => $q->orderBy('payment_date')->orderBy('id'),
                'payments.receivedBy',
            ]);
            
            // Get financial transactions for this invoice to link payments with accounts
            $transactions = FinancialTransaction::where('source_type', 'App\\Models\\PharmacyInvoice')
                ->where('source_id', $invoice->id)
                ->with('account')
                ->orderBy('transaction_date', 'asc')
                ->get();
            
            return response()->json([
                'invoice_number' => $invoice->invoice_number ?? 'N/A',
                'grand_total' => number_format($invoice->grand_total ?? 0, 2),
                'amount_paid' => number_format($invoice->amount_paid ?? 0, 2),
                'balance' => number_format($invoice->balance ?? 0, 2),
                'payment_status' => $invoice->payment_status ?? 'unpaid',
                'invoice_account' => $invoice->financialAccount ? [
                    'name' => $invoice->financialAccount->account_name,
                    'number' => $invoice->financialAccount->account_number ?? 'N/A',
                ] : null,
                'payments' => $invoice->payments->map(function($payment) use ($transactions, $invoice) {
                    $paymentIdMarker = 'Payment ID: '.$payment->id;
                    $transaction = $transactions->first(function ($t) use ($paymentIdMarker) {
                        return $t->notes !== null && str_contains((string)$t->notes, $paymentIdMarker);
                    });
                    if (!$transaction) {
                        $transaction = $transactions->first(function ($t) use ($payment) {
                            try {
                                return abs((float)$t->amount - (float)$payment->amount_paid) < 0.01
                                    && $t->transaction_date && $payment->payment_date
                                    && $t->transaction_date->format('Y-m-d H:i') === $payment->payment_date->format('Y-m-d H:i');
                            } catch (\Exception $e) {
                                return false;
                            }
                        });
                    }

                    $account = $transaction && $transaction->account ? $transaction->account : null;

                    return [
                        'id' => $payment->id,
                        'amount_paid' => number_format($payment->amount_paid ?? 0, 2),
                        'amount_paid_raw' => (float)($payment->amount_paid ?? 0),
                        'discount' => number_format($payment->discount ?? 0, 2),
                        'discount_raw' => (float)($payment->discount ?? 0),
                        'remaining_balance' => number_format($payment->remaining_balance ?? 0, 2),
                        'payment_method' => $payment->payment_method ?? 'N/A',
                        'payment_method_name' => $payment->payment_method_name ?? 'N/A',
                        'payment_date_display' => $payment->payment_date ? $payment->payment_date->format('M d, Y h:i A') : 'N/A',
                        'payment_date_iso' => $payment->payment_date ? $payment->payment_date->format('Y-m-d') : '',
                        'payment_datetime_local' => $payment->payment_date ? $payment->payment_date->format('Y-m-d\TH:i') : '',
                        'received_by' => $payment->receivedBy ? $payment->receivedBy->name : 'N/A',
                        'notes' => $payment->notes ?? '',
                        'account_name' => $account ? $account->account_name : ($transaction ? 'N/A' : null),
                        'account_number' => $account ? ($account->account_number ?? 'N/A') : ($transaction ? 'N/A' : null),
                        'financial_account_id' => $transaction ? (int)$transaction->financial_account_id : null,
                        'financial_transaction_id' => $transaction ? (int)$transaction->id : null,
                        'invoice_id' => $invoice->id,
                    ];
                })
            ]);
        } catch (\Exception $e) {
            \Log::error('Error loading payment history: ' . $e->getMessage(), [
                'invoice_id' => $invoice->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Failed to load payment history: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Edit an invoice payment and sync the linked Bank/Cash financial account balances.
     */
    public function updateInvoicePayment(Request $request, PharmacyInvoice $invoice, InvoicePayment $payment)
    {
        if (!in_array(Auth::user()->role, ['Admin', 'Pharmacist'], true)) {
            abort(403, 'Only pharmacists and admins can edit invoice payments.');
        }

        if ((int) $payment->invoice_id !== (int) $invoice->id) {
            abort(404);
        }

        $validated = $request->validate([
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'amount_paid' => 'required|numeric|min:0.01',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,card,mobile,bank_transfer,insurance,other',
            'payment_date' => 'nullable|date',
            'payment_notes' => 'nullable|string|max:500',
        ]);

        $newPaid = round((float) $validated['amount_paid'], 2);
        $newDisc = round((float) ($validated['discount'] ?? 0), 2);

        $otherPaid = (float) $invoice->payments()->where('id', '!=', $payment->id)->sum('amount_paid');
        $otherDisc = (float) $invoice->payments()->where('id', '!=', $payment->id)->sum('discount');
        $grandTotal = (float) $invoice->grand_total;

        $totalDiscAll = round($otherDisc + $newDisc, 2);
        if ($totalDiscAll > $grandTotal + 0.0001) {
            return back()->withErrors(['discount' => 'Total discounts cannot exceed the invoice total.'])->withInput();
        }

        $totalDueAfterDiscount = max(0.0, $grandTotal - $totalDiscAll);
        $maxPaidForPayment = round(max(0.0, $totalDueAfterDiscount - $otherPaid), 2);
        if ($newPaid > $maxPaidForPayment + 0.0001) {
            return back()
                ->withErrors(['amount_paid' => 'Amount paid cannot exceed '.$maxPaidForPayment.' after discounts and other payments.'])
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $financialTransaction = $this->resolveFinancialTransactionForPharmacyInvoicePayment($invoice, $payment);

            if ($financialTransaction !== null && (float) $financialTransaction->amount > 0) {
                $oldAccountId = (int) $financialTransaction->financial_account_id;
                $oldAmt = round((float) $financialTransaction->amount, 2);
                $oldAccount = FinancialAccount::where('status', 'active')->lockForUpdate()->findOrFail($oldAccountId);
                if (! $oldAccount->debit($oldAmt)) {
                    DB::rollBack();

                    return back()->withErrors([
                        'financial_account_id' =>
                            'Could not reverse this payment on '.$oldAccount->account_name.'. The account balance ($'
                            .number_format((float) $oldAccount->current_balance, 2).
                            ') is less than $'.number_format($oldAmt, 2).' required to undo this payment.',
                    ])->withInput();
                }
            }

            $newAccount = FinancialAccount::where('status', 'active')->lockForUpdate()->findOrFail((int) $validated['financial_account_id']);
            $beforeCredit = (float) $newAccount->current_balance;
            $newAccount->credit($newPaid);
            $afterCredit = (float) $newAccount->current_balance;

            $paymentDt = isset($validated['payment_date'])
                ? Carbon::parse($validated['payment_date'])
                : ($payment->payment_date ?? Carbon::now());

            $notes = trim((string) ($validated['payment_notes'] ?? $payment->notes ?? ''));
            $transactionNotes = $notes !== '' ? $notes : 'Invoice payment (edited)';
            if ($newDisc > 0) {
                $transactionNotes .= ' | Discount: $'.number_format($newDisc, 2);
            }
            $transactionNotes .= ' | Payment ID: '.$payment->id.' | Edited by: '.Auth::user()->name;

            if ($financialTransaction !== null) {
                $financialTransaction->update([
                    'financial_account_id' => $newAccount->id,
                    'amount' => $newPaid,
                    'previous_balance' => $beforeCredit,
                    'new_balance' => $afterCredit,
                    'payment_method' => $validated['payment_method'],
                    'description' => 'Invoice payment: '.$invoice->invoice_number.' - '.($invoice->customer_name ?? 'Customer')
                        .($newDisc > 0 ? ' (Discount: $'.number_format($newDisc, 2).')' : ''),
                    'notes' => $transactionNotes,
                    'edited_by' => Auth::id(),
                    'edited_at' => now(),
                    'transaction_date' => $paymentDt,
                ]);
            } else {
                FinancialTransaction::create([
                    'financial_account_id' => $newAccount->id,
                    'transaction_type' => 'income',
                    'source_type' => 'App\\Models\\PharmacyInvoice',
                    'source_id' => $invoice->id,
                    'amount' => $newPaid,
                    'previous_balance' => $beforeCredit,
                    'new_balance' => $afterCredit,
                    'payment_method' => $validated['payment_method'],
                    'description' => 'Invoice payment (edited): '.$invoice->invoice_number.' - '.($invoice->customer_name ?? 'Customer')
                        .($newDisc > 0 ? ' (Discount: $'.number_format($newDisc, 2).')' : ''),
                    'notes' => $transactionNotes,
                    'patient_id' => $invoice->patient_id,
                    'created_by' => Auth::id(),
                    'edited_by' => Auth::id(),
                    'edited_at' => now(),
                    'status' => 'completed',
                    'transaction_date' => $paymentDt,
                ]);
            }

            $payment->update([
                'amount_paid' => $newPaid,
                'discount' => $newDisc,
                'payment_method' => $validated['payment_method'],
                'notes' => $notes !== '' ? $notes : null,
                'received_by' => Auth::id(),
                'payment_date' => $paymentDt,
            ]);

            $this->reconcilePharmacyInvoiceFromPaymentRecords($invoice->fresh(['payments']));
            DB::commit();

            return redirect()->route('pharmacist.invoices')
                ->with('success', 'Payment updated and financial accounts adjusted for invoice '.$invoice->invoice_number.'.');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to update payment: '.$e->getMessage())->withInput();
        }
    }

    private function resolveFinancialTransactionForPharmacyInvoicePayment(PharmacyInvoice $invoice, InvoicePayment $payment): ?FinancialTransaction
    {
        $marker = 'Payment ID: '.$payment->id;

        $byNote = FinancialTransaction::where('source_type', 'App\\Models\\PharmacyInvoice')
            ->where('source_id', $invoice->id)
            ->where('notes', 'like', '%'.$marker.'%')
            ->orderByDesc('id')
            ->first();

        if ($byNote !== null) {
            return $byNote;
        }

        return FinancialTransaction::where('source_type', 'App\\Models\\PharmacyInvoice')
            ->where('source_id', $invoice->id)
            ->where('amount', (float) ($payment->amount_paid ?? 0))
            ->orderBy('id')
            ->get()
            ->first(function ($t) use ($payment) {
                if (! $payment->payment_date || ! $t->transaction_date) {
                    return false;
                }

                return $t->transaction_date->format('Y-m-d H:i') === $payment->payment_date->format('Y-m-d H:i');
            });
    }

    private function reconcilePharmacyInvoiceFromPaymentRecords(PharmacyInvoice $invoice): void
    {
        $payments = $invoice->payments()->orderBy('payment_date')->orderBy('id')->get();
        $grandTotal = (float) ($invoice->grand_total ?? 0);
        $totalDiscounts = (float) $payments->sum('discount');
        $totalDueAfterDiscounts = max(0.0, $grandTotal - $totalDiscounts);
        $running = $totalDueAfterDiscounts;
        $sumPaid = 0.0;

        foreach ($payments as $p) {
            $ap = (float) ($p->amount_paid ?? 0);
            $sumPaid += $ap;
            $running = max(0.0, $running - $ap);
            $p->setAttribute('remaining_balance', number_format(round($running, 2), 2, '.', ''));
            $p->save();
        }

        $invoice->setAttribute('amount_paid', number_format(round($sumPaid, 2), 2, '.', ''));
        $invoice->setAttribute('balance', number_format(round($running, 2), 2, '.', ''));

        if ($running <= 0.01) {
            $invoice->payment_status = 'paid';
            $invoice->setAttribute('balance', '0.00');
        } elseif ($sumPaid > 0.01 && $running > 0.01) {
            $invoice->payment_status = 'partially_paid';
        } else {
            $invoice->payment_status = 'unpaid';
        }

        $invoice->save();
    }

    /**
     * Delete invoice
     */
    public function deleteInvoice(PharmacyInvoice $invoice)
    {
        // Authorization check
        if (!in_array(Auth::user()->role, ['Admin', 'Pharmacist'])) {
            abort(403, 'Only pharmacists and admins can delete invoices.');
        }

        $invoiceNumber = $invoice->invoice_number;
        
        try {
            DB::beginTransaction();

            // Delete related sales
            $invoice->sales()->delete();

            // Delete invoice
            $invoice->delete();

            DB::commit();

            return redirect()->route('pharmacist.invoices')
                ->with('success', "Invoice #{$invoiceNumber} deleted successfully.");
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to delete invoice: ' . $e->getMessage());
        }
    }

    /**
     * Show walk-in receipt (simple view, no invoice)
     */
    public function walkInReceipt(Request $request)
    {
        $items = session('walk_in_items', []);
        $subtotal = session('walk_in_subtotal', 0);
        $discount = session('walk_in_discount', 0);
        $total = session('walk_in_total', 0);
        $pharmacist = Auth::user();

        $anyCanReturn = false;
        $allLinesReturned = false;

        return view('pharmacist.walk-in-receipt', compact('items', 'subtotal', 'discount', 'total', 'pharmacist', 'anyCanReturn', 'allLinesReturned'));
    }

    /**
     * Show receipt for an existing walk-in sale (supports multi-medicine transaction).
     */
    public function showWalkInSaleReceipt(PharmacySale $sale)
    {
        if ($sale->sale_type !== 'walk-in') {
            abort(404);
        }

        $transaction = FinancialTransaction::with('account')
            ->where('source_type', PharmacySale::class)
            ->where(function ($query) use ($sale) {
                $query->where('source_id', $sale->id)
                    ->orWhere('notes', 'LIKE', '%Sale IDs:%' . $sale->id . '%');
            })
            ->latest('id')
            ->first();

        $saleIds = [$sale->id];
        if ($transaction && !empty($transaction->notes) && preg_match('/Sale IDs:\s*([0-9,\s]+)/', $transaction->notes, $matches)) {
            $parsedIds = collect(explode(',', $matches[1]))
                ->map(fn ($id) => (int) trim($id))
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();

            if (!empty($parsedIds)) {
                $saleIds = $parsedIds;
            }
        }

        $sales = PharmacySale::with(['pharmacist', 'financialAccount', 'returns'])
            ->where('sale_type', 'walk-in')
            ->whereIn('id', $saleIds)
            ->orderBy('id')
            ->get();

        if ($sales->isEmpty()) {
            $sales = collect([$sale->load(['pharmacist', 'financialAccount', 'returns'])]);
        }

        // Lines reflect NET quantities and amounts after walk-in returns (matches cash received).
        $items = $sales->map(function (PharmacySale $line) {
            $soldQty = (int) ($line->quantity ?? 0);
            $soldQtyDenom = max(1, $soldQty);
            $returnedQty = (int) $line->returns->sum('quantity');
            $remainingQty = max(0, $soldQty - $returnedQty);
            $unitPrice = (float) ($line->unit_price ?? 0);

            $grossLineSubtotal = $soldQty * $unitPrice;
            $soldDiscount = (float) ($line->discount ?? 0);
            $discountPortionRemaining = round($soldDiscount * ($remainingQty / $soldQtyDenom), 2);

            $returnedAmt = (float) $line->returns->sum('total_amount');
            $lineTotalNet = max(0.0, (float) $line->total_amount - $returnedAmt);

            return [
                'sale_id' => $line->id,
                'medicine_name' => $line->medicine_name ?? 'N/A',
                'quantity' => $remainingQty,
                'sold_quantity' => $soldQty,
                'returned_quantity' => $returnedQty,
                'unit_price' => $unitPrice,
                'discount' => $discountPortionRemaining,
                'subtotal' => $grossLineSubtotal,
                'total' => round($lineTotalNet, 2),
                'can_return' => (bool) $line->financial_account_id && $remainingQty > 0,
            ];
        });

        // Receipt shows only medicines still kept by the customer (fully returned lines omitted).
        $lineRows = collect($items);
        $allLinesReturned = $lineRows->isNotEmpty()
            && $lineRows->every(fn ($row) => (int) ($row['quantity'] ?? 0) <= 0);
        $items = $lineRows->filter(fn ($row) => (int) ($row['quantity'] ?? 0) > 0)->values()->all();

        $grossSubtotal = (float) collect($items)->sum(fn ($row) => (float) ($row['quantity'] ?? 0) * (float) ($row['unit_price'] ?? 0));
        $discount = (float) collect($items)->sum(fn ($row) => (float) ($row['discount'] ?? 0));
        $total = (float) collect($items)->sum(fn ($row) => (float) ($row['total'] ?? 0));
        $subtotal = $grossSubtotal;
        $pharmacist = $sales->first()?->pharmacist ?? Auth::user();
        $receiptDate = $sales->first()?->sold_at ?? now();
        $accountName = $transaction?->account?->account_name
            ?? $sales->first()?->financialAccount?->account_name;

        $anyCanReturn = collect($items)->contains(fn ($row) => ! empty($row['can_return']));

        return view('pharmacist.walk-in-receipt', compact(
            'items',
            'subtotal',
            'grossSubtotal',
            'discount',
            'total',
            'pharmacist',
            'receiptDate',
            'accountName',
            'anyCanReturn',
            'allLinesReturned'
        ));
    }

    // ==================== PHARMACY RETURNS / REFUNDS ====================

    /**
     * Show return/refund form
     */
    public function showReturnForm(PharmacySale $sale)
    {
        // Authorization check
        if (!in_array(Auth::user()->role, ['Admin', 'Pharmacist', 'Accountant'])) {
            abort(403, 'Only Pharmacists, Accountants, and Admins can process returns.');
        }
        $sale->load(['patient', 'medicine', 'invoice.payments', 'prescription', 'financialAccount', 'returns']);

        if ($sale->invoice_id) {
            return redirect()->route('pharmacist.invoice.return', $sale->invoice_id)
                ->with('info', 'This sale belongs to an invoice — use Invoice Return there so billed totals stay correct.');
        }

        // Get only Bank and Cash accounts for returns/refunds
        $financialAccounts = FinancialAccount::where('status', 'active')
            ->where('account_type', 'Bank and Cash')
            ->orderBy('account_name')
            ->get();

        if (($sale->sale_type ?? '') === 'walk-in') {
            $batchSales = $this->resolveWalkInSaleBatchSales($sale)->sortBy('id')->values();
            $accountIds = $batchSales->pluck('financial_account_id')->filter()->unique();
            if ($accountIds->count() > 1) {
                return redirect()->route('pharmacist.walk-in-sale')
                    ->with('error', 'This walk-in batch used multiple payment accounts; returns cannot be processed automatically. Contact an administrator.');
            }

            $walkInBatchLines = [];
            foreach ($batchSales as $line) {
                $alreadyReturnedQty = (int) $line->returns->sum('quantity');
                $alreadyReturnedAmt = (float) $line->returns->sum('total_amount');
                $remainingQty = max(0, (int) $line->quantity - $alreadyReturnedQty);
                $remainingLineValue = max(0.0, (float) $line->total_amount - $alreadyReturnedAmt);
                $walkInBatchLines[] = [
                    'sale_id' => $line->id,
                    'medicine_name' => $line->medicine_name ?? 'N/A',
                    'unit_price' => (float) ($line->unit_price ?? 0),
                    'original_qty' => (int) ($line->quantity ?? 0),
                    'already_returned_qty' => $alreadyReturnedQty,
                    'already_returned_amt' => $alreadyReturnedAmt,
                    'remaining_qty' => $remainingQty,
                    'remaining_value' => $remainingLineValue,
                ];
            }

            if (! collect($walkInBatchLines)->contains(fn ($row) => ($row['remaining_qty'] ?? 0) > 0)) {
                return redirect()->route('pharmacist.walk-in-sale')->with('error', 'This walk-in sale was already fully returned.');
            }

            $leaderSale = $batchSales->first();

            return view('pharmacist.return-create', [
                'sale' => $sale,
                'leaderSale' => $leaderSale,
                'walkInBatchLines' => $walkInBatchLines,
                'isWalkInBatch' => true,
                'financialAccounts' => $financialAccounts,
            ]);
        }

        $soldQtyDenom = max(1, (int) $sale->quantity);
        $alreadyReturnedQty = (int) $sale->returns->sum('quantity');
        $alreadyReturnedAmt = (float) $sale->returns->sum('total_amount');
        $remainingQty = max(0, (int) $sale->quantity - $alreadyReturnedQty);
        $remainingLineValue = max(0.0, (float) $sale->total_amount - $alreadyReturnedAmt);

        if ($remainingQty < 1) {
            return redirect()->route('pharmacist.walk-in-sale')->with('error', 'This sale line was already fully returned.');
        }

        $discountAmount = PharmacySale::calculateDiscountAmount($sale);
        $netAmount = max(0, floatval($sale->total_amount ?? 0) - $discountAmount);

        return view('pharmacist.return-create', compact(
            'sale',
            'financialAccounts',
            'discountAmount',
            'netAmount',
            'alreadyReturnedQty',
            'alreadyReturnedAmt',
            'remainingQty',
            'remainingLineValue'
        ));
    }

    /**
     * Process return/refund (walk-in multi-line: one refund transaction for the batch total).
     */
    protected function processWalkInReturnBatch(Request $request, PharmacySale $sale)
    {
        $batchSales = $this->resolveWalkInSaleBatchSales($sale)->sortBy('id')->values();
        $batchSales->loadMissing(['returns', 'medicine']);
        $batchIds = $batchSales->pluck('id')->sort()->values();

        $accountIds = $batchSales->pluck('financial_account_id')->filter()->unique();
        if ($accountIds->count() > 1) {
            return back()->withErrors(['error' => 'This walk-in batch has inconsistent payment accounts.'])->withInput();
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.sale_id' => 'required|exists:pharmacy_sales,id',
            'items.*.quantity' => 'required|integer|min:0',
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        $qtyBySaleId = [];
        foreach ($validated['items'] as $item) {
            $qtyBySaleId[(int) $item['sale_id']] = (int) $item['quantity'];
        }

        foreach ($batchIds as $bid) {
            if (! array_key_exists((int) $bid, $qtyBySaleId)) {
                return back()->withErrors(['items' => 'Submit a quantity for every line in this batch (use 0 where nothing is returned).'])->withInput();
            }
        }

        $extraIds = array_diff(array_keys($qtyBySaleId), $batchIds->map(fn ($id) => (int) $id)->all());
        if ($extraIds !== []) {
            return back()->withErrors(['items' => 'Invalid sale line for this batch.'])->withInput();
        }

        if (array_sum($qtyBySaleId) < 1) {
            return back()->withErrors(['items' => 'Enter a return quantity for at least one medicine.'])->withInput();
        }

        $lineRefunds = [];
        $totalRefund = 0.0;

        foreach ($batchSales as $lineSale) {
            $qty = max(0, (int) ($qtyBySaleId[$lineSale->id] ?? 0));
            if ($qty < 1) {
                continue;
            }

            $alreadyReturnedQty = (int) $lineSale->returns->sum('quantity');
            $remainingQty = max(0, (int) $lineSale->quantity - $alreadyReturnedQty);
            if ($qty > $remainingQty) {
                return back()->withErrors(['items' => "Return quantity exceeds what is left for {$lineSale->medicine_name}."])->withInput();
            }

            $alreadyReturnedAmt = (float) $lineSale->returns->sum('total_amount');
            $remainingLineValue = max(0.0, (float) $lineSale->total_amount - $alreadyReturnedAmt);
            $refundAmount = $remainingQty > 0 ? round(($qty / $remainingQty) * $remainingLineValue, 2) : 0.0;
            if ($refundAmount <= 0) {
                return back()->withErrors(['items' => "Could not compute refund for {$lineSale->medicine_name}."])->withInput();
            }

            $totalRefund += $refundAmount;
            $lineRefunds[] = [
                'sale' => $lineSale,
                'quantity' => $qty,
                'refund_amount' => $refundAmount,
            ];
        }

        if ($totalRefund <= 0 || $lineRefunds === []) {
            return back()->withErrors(['items' => 'Refund total must be greater than zero.'])->withInput();
        }

        $financialAccount = FinancialAccount::findOrFail($validated['financial_account_id']);
        $previousBalance = (float) $financialAccount->current_balance;
        if ($previousBalance < $totalRefund) {
            return back()->withErrors([
                'financial_account_id' => 'Insufficient account balance. Current balance: $' . number_format($previousBalance, 2) . ', Total refund: $' . number_format($totalRefund, 2),
            ])->withInput();
        }

        $newBalance = $previousBalance - $totalRefund;

        try {
            DB::beginTransaction();

            $createdReturns = [];

            foreach ($lineRefunds as $row) {
                /** @var PharmacySale $lineSale */
                $lineSale = $row['sale'];
                $qty = $row['quantity'];
                $refundAmount = $row['refund_amount'];

                $alreadyReturnedQty = (int) $lineSale->returns->sum('quantity');
                $remainingQty = max(0, (int) $lineSale->quantity - $alreadyReturnedQty);
                $returnType = $qty >= $remainingQty ? 'full' : 'partial';

                $medicine = $lineSale->medicine;
                $purchasePrice = $medicine ? ($medicine->cost ?? $medicine->average_purchase_price ?? 0) : 0;
                $soldQtyDenom = max(1, (int) $lineSale->quantity);
                $totalCostFromSale = (float) ($lineSale->total_cost ?? 0);
                $totalCost = $totalCostFromSale > 0
                    ? round($totalCostFromSale * ($qty / $soldQtyDenom), 2)
                    : round($purchasePrice * $qty, 2);
                $profitReversed = $refundAmount - $totalCost;

                $createdReturns[] = PharmacyReturn::create([
                    'pharmacy_sale_id' => $lineSale->id,
                    'pharmacy_invoice_id' => $lineSale->invoice_id,
                    'prescription_id' => $lineSale->prescription_id,
                    'patient_id' => $lineSale->patient_id,
                    'medicine_id' => $lineSale->medicine_id,
                    'type_of_medicine_id' => $lineSale->type_of_medicine_id,
                    'medicine_name' => $lineSale->medicine_name,
                    'quantity' => $qty,
                    'return_type' => $returnType,
                    'unit_price' => $lineSale->unit_price,
                    'purchase_price' => $purchasePrice,
                    'total_amount' => $refundAmount,
                    'total_cost' => $totalCost,
                    'profit' => $profitReversed,
                    'financial_account_id' => $financialAccount->id,
                    'reason' => $validated['reason'],
                    'notes' => $validated['notes'],
                    'processed_by' => Auth::id(),
                    'returned_at' => now(),
                ]);

                if ($lineSale->medicine_id) {
                    $med = Medicine::find($lineSale->medicine_id);
                    if ($med) {
                        $med->updateStock($qty, 'IN');
                        PharmacyTransaction::create([
                            'medicine_id' => $med->id,
                            'transaction_type' => 'IN',
                            'batch_number' => $med->batch_no ?? null,
                            'quantity' => $qty,
                            'unit_price' => $lineSale->unit_price,
                            'total_amount' => $refundAmount,
                            'created_by' => Auth::id(),
                            'transaction_date' => now(),
                            'notes' => 'Walk-in batch return | Reason: ' . $validated['reason'],
                        ]);
                    }
                }

                $lineSale->unsetRelation('returns');
                $lineSale->updateReturnStatus();
            }

            $financialAccount->update([
                'current_balance' => $newBalance,
            ]);

            $firstReturn = $createdReturns[0];
            $returnNumbers = collect($createdReturns)->pluck('return_number')->implode(', ');
            $saleIdsNote = $batchIds->implode(',');

            FinancialTransaction::create([
                'financial_account_id' => $financialAccount->id,
                'transaction_type' => 'refund',
                'source_type' => 'App\\Models\\PharmacyReturn',
                'source_id' => $firstReturn->id,
                'amount' => $totalRefund,
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => 'refund',
                'description' => 'Walk-in batch return/refund (' . count($createdReturns) . ' line(s))',
                'notes' => 'Return Reason: ' . $validated['reason'] . ' | Return #s: ' . $returnNumbers . ' | Sale IDs: ' . $saleIdsNote . ' | Processed by: ' . Auth::user()->name . (! empty($validated['notes']) ? ' | Notes: ' . $validated['notes'] : ''),
                'patient_id' => $sale->patient_id,
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => now(),
            ]);

            DB::commit();

            return redirect()->route('pharmacist.returns')
                ->with('success', '✅ Batch return processed. Total refund of $' . number_format($totalRefund, 2) . ' deducted from ' . $financialAccount->account_name . '.');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to process return: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Process return/refund
     */
    public function processReturn(Request $request, PharmacySale $sale)
    {
        // Authorization check
        if (!in_array(Auth::user()->role, ['Admin', 'Pharmacist', 'Accountant'])) {
            abort(403, 'Only Pharmacists, Accountants, and Admins can process returns.');
        }

        $sale->loadMissing('returns');

        if ($sale->invoice_id) {
            return redirect()->route('pharmacist.invoice.return', $sale->invoice_id)
                ->with('error', 'Use invoice return for this sale.');
        }

        if (($sale->sale_type ?? '') === 'walk-in') {
            return $this->processWalkInReturnBatch($request, $sale);
        }

        $alreadyReturnedQty = (int) $sale->returns->sum('quantity');
        $remainingQty = max(0, (int) $sale->quantity - $alreadyReturnedQty);

        if ($remainingQty < 1) {
            return back()->with('error', 'No quantity remaining to return for this sale line.');
        }

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:' . $remainingQty,
            'financial_account_id' => 'required|exists:financial_accounts,id',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            DB::beginTransaction();

            $alreadyReturnedAmt = (float) $sale->returns->sum('total_amount');
            $remainingLineValue = max(0.0, (float) $sale->total_amount - $alreadyReturnedAmt);
            $refundAmount = round(($validated['quantity'] / $remainingQty) * $remainingLineValue, 2);

            // Get the financial account (use sale's account or the one specified)
            $financialAccount = FinancialAccount::findOrFail(
                $validated['financial_account_id'] ?? $sale->financial_account_id
            );

            if (!$financialAccount) {
                throw new \Exception('Financial account not found. Cannot process return without account.');
            }

            $previousBalance = $financialAccount->current_balance;
            $newBalance = $previousBalance - $refundAmount;

            // Validate account has sufficient balance
            if ($newBalance < 0) {
                DB::rollBack();
                return back()->withErrors([
                    'financial_account_id' => 'Insufficient account balance. Current balance: $' . number_format((float) ($previousBalance ?? 0), 2) . ', Refund amount: $' . number_format((float) $refundAmount, 2)
                ])->withInput();
            }

            // COGS: reverse the sale's FIFO layers (LIFO return), not average medicine cost
            $medicine = $sale->medicine;
            $valuationService = new \App\Services\InventoryValuationService();
            $cogsResult = $valuationService->calculateReturnCostWithBreakdown(
                (int) $sale->medicine_id,
                (int) $validated['quantity'],
                $sale->cogs_breakdown ?? [],
                now()
            );
            $totalCost = (float) ($cogsResult['total_cost'] ?? 0);
            $cogsBreakdown = $cogsResult['breakdown'] ?? [];
            if ($totalCost <= 0 && $sale->total_cost > 0 && $sale->quantity > 0) {
                $totalCost = ((float) $sale->total_cost / (float) $sale->quantity) * (int) $validated['quantity'];
            }
            $purchasePrice = $validated['quantity'] > 0 ? $totalCost / (int) $validated['quantity'] : 0;
            $profitReversed = $refundAmount - $totalCost;
            $returnType = $validated['quantity'] >= $remainingQty ? 'full' : 'partial';

            // Create return record
            $return = PharmacyReturn::create([
                'pharmacy_sale_id' => $sale->id,
                'pharmacy_invoice_id' => $sale->invoice_id,
                'prescription_id' => $sale->prescription_id,
                'patient_id' => $sale->patient_id,
                'medicine_id' => $sale->medicine_id,
                'type_of_medicine_id' => $sale->type_of_medicine_id,
                'medicine_name' => $sale->medicine_name,
                'quantity' => $validated['quantity'],
                'return_type' => $returnType,
                'unit_price' => $sale->unit_price,
                'purchase_price' => $purchasePrice,
                'total_amount' => $refundAmount,
                'total_cost' => $totalCost,
                'cogs_breakdown' => $cogsBreakdown,
                'profit' => $profitReversed,
                'financial_account_id' => $financialAccount->id,
                'reason' => $validated['reason'],
                'notes' => $validated['notes'],
                'processed_by' => Auth::id(),
                'returned_at' => now(),
            ]);

            // Deduct from financial account
            $financialAccount->update([
                'current_balance' => $newBalance,
            ]);

            // Create financial transaction (refund - NOT expense!)
            // CRITICAL: Returns are NOT expenses - they're refunds that reduce revenue
            // This transaction tracks cash movement only (for financial account balance tracking)
            FinancialTransaction::create([
                'financial_account_id' => $financialAccount->id,
                'transaction_type' => 'refund', // Changed from 'expense' to 'refund'
                'source_type' => 'App\\Models\\PharmacyReturn',
                'source_id' => $return->id,
                'amount' => $refundAmount,
                'previous_balance' => $previousBalance,
                'new_balance' => $newBalance,
                'payment_method' => 'refund',
                'description' => "Medicine return/refund: {$sale->medicine_name} | Return #{$return->return_number}",
                'notes' => "Return Reason: {$validated['reason']} | Sale ID: {$sale->id} | Processed by: " . Auth::user()->name . ($validated['notes'] ? " | Notes: {$validated['notes']}" : ''),
                'patient_id' => $sale->patient_id,
                'created_by' => Auth::id(),
                'status' => 'completed',
                'transaction_date' => now(),
            ]);

            // Restore stock if medicine_id exists
            if ($sale->medicine_id) {
                $medicine = Medicine::find($sale->medicine_id);
                if ($medicine) {
                    $medicine->updateStock($validated['quantity'], 'IN');
                    
                    // Create IN transaction for stock restoration
                    PharmacyTransaction::create([
                        'medicine_id' => $medicine->id,
                        'transaction_type' => 'IN',
                        'batch_number' => $medicine->batch_no ?? null,
                        'quantity' => $validated['quantity'],
                        'unit_price' => $sale->unit_price,
                        'total_amount' => $refundAmount,
                        'created_by' => Auth::id(),
                        'transaction_date' => now(),
                        'notes' => "Return/Refund - Return #{$return->return_number} | Reason: {$validated['reason']}",
                    ]);
                }
            }

            // Update sale return status
            $sale->updateReturnStatus();

            DB::commit();

            return redirect()->route('pharmacist.returns')
                ->with('success', "✅ Successfully returned! Refund of $" . number_format($refundAmount, 2) . " deducted from {$financialAccount->account_name} account.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to process return: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * List all returns
     */
    public function returns(Request $request)
    {
        // Authorization check
        if (!in_array(Auth::user()->role, ['Admin', 'Pharmacist', 'Accountant'])) {
            abort(403, 'Only Pharmacists, Accountants, and Admins can view returns.');
        }
        
        // Start with base query - load all relationships
        $query = PharmacyReturn::with([
            'sale.medicine.category', 
            'sale.patient',
            'invoice', 
            'prescription', 
            'patient', 
            'medicine.category', 
            'financialAccount', 
            'processedBy',
            'typeOfMedicine'
        ]);

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('return_number', 'LIKE', "%{$search}%")
                  ->orWhere('medicine_name', 'LIKE', "%{$search}%")
                  ->orWhereHas('patient', function($patientQuery) use ($search) {
                      $patientQuery->where('first_name', 'LIKE', "%{$search}%")
                          ->orWhere('last_name', 'LIKE', "%{$search}%")
                          ->orWhere('phone', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('sale', function($saleQuery) use ($search) {
                      $saleQuery->where('medicine_name', 'LIKE', "%{$search}%")
                          ->orWhere('customer_name', 'LIKE', "%{$search}%")
                          ->orWhere('customer_phone', 'LIKE', "%{$search}%");
                  });
            });
        }

        // Date filters - use COALESCE to handle null returned_at
        if ($request->filled('from_date')) {
            $query->where(function($q) use ($request) {
                $q->whereDate('returned_at', '>=', $request->from_date)
                  ->orWhere(function($q2) use ($request) {
                      $q2->whereNull('returned_at')
                         ->whereDate('created_at', '>=', $request->from_date);
                  });
            });
        }

        if ($request->filled('to_date')) {
            $query->where(function($q) use ($request) {
                $q->whereDate('returned_at', '<=', $request->to_date)
                  ->orWhere(function($q2) use ($request) {
                      $q2->whereNull('returned_at')
                         ->whereDate('created_at', '<=', $request->to_date);
                  });
            });
        }

        // Get returns with pagination - order by most recent first (use COALESCE for null returned_at)
        $returns = $query->orderByRaw('COALESCE(returned_at, created_at) DESC')->paginate(50);

        // Calculate summary statistics - use base query without filters
        // Handle null returned_at by using COALESCE with created_at
        $totalReturns = PharmacyReturn::count();
        $totalRefunded = PharmacyReturn::whereNotNull('financial_account_id')->sum('total_amount');
        
        // Today's returns - check both returned_at and created_at
        $todayReturns = PharmacyReturn::where(function($q) {
            $q->whereDate('returned_at', Carbon::today())
              ->orWhere(function($q2) {
                  $q2->whereNull('returned_at')
                     ->whereDate('created_at', Carbon::today());
              });
        })->count();
        
        $todayRefunded = PharmacyReturn::where(function($q) {
            $q->whereDate('returned_at', Carbon::today())
              ->orWhere(function($q2) {
                  $q2->whereNull('returned_at')
                     ->whereDate('created_at', Carbon::today());
              });
        })->whereNotNull('financial_account_id')->sum('total_amount');
        
        // This month's returns
        $monthReturns = PharmacyReturn::where(function($q) {
            $q->whereMonth('returned_at', Carbon::now()->month)
              ->whereYear('returned_at', Carbon::now()->year)
              ->orWhere(function($q2) {
                  $q2->whereNull('returned_at')
                     ->whereMonth('created_at', Carbon::now()->month)
                     ->whereYear('created_at', Carbon::now()->year);
              });
        })->count();
        
        $monthRefunded = PharmacyReturn::where(function($q) {
            $q->whereMonth('returned_at', Carbon::now()->month)
              ->whereYear('returned_at', Carbon::now()->year)
              ->orWhere(function($q2) {
                  $q2->whereNull('returned_at')
                     ->whereMonth('created_at', Carbon::now()->month)
                     ->whereYear('created_at', Carbon::now()->year);
              });
        })->whereNotNull('financial_account_id')->sum('total_amount');

        return view('pharmacist.returns', compact(
            'returns',
            'totalReturns',
            'totalRefunded',
            'todayReturns',
            'todayRefunded',
            'monthReturns',
            'monthRefunded'
        ));
    }

    /**
     * Get return details for AJAX
     */
    public function getReturnDetails($id)
    {
        $return = PharmacyReturn::with(['sale', 'invoice', 'prescription', 'patient', 'medicine.category', 'financialAccount', 'processedBy', 'typeOfMedicine'])->findOrFail($id);
        
        return response()->json([
            'return_number' => $return->return_number,
            'returned_at' => $return->returned_at->format('M d, Y h:i A'),
            'medicine_name' => $return->medicine_name,
            'category' => $return->medicine && $return->medicine->category ? $return->medicine->category->name : null,
            'quantity' => $return->quantity,
            'total_amount' => number_format($return->total_amount, 2),
            'account' => $return->financialAccount ? $return->financialAccount->account_name : null,
            'reason' => $return->reason,
            'notes' => $return->notes,
            'processed_by' => $return->processedBy ? $return->processedBy->name : 'System',
            'patient' => $return->patient ? $return->patient->first_name . ' ' . $return->patient->last_name : ($return->sale && $return->sale->customer_name ? $return->sale->customer_name : 'Walk-in Customer'),
        ]);
    }

    // ==================== SUPPLIER MANAGEMENT ====================

    /**
     * List all suppliers
     */
    public function suppliers(Request $request)
    {
        $query = Supplier::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('company_name', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $suppliers = $query->orderBy('name')->paginate(20);

        $activeCount = Supplier::active()->count();
        $inactiveCount = Supplier::inactive()->count();
        $totalSuppliers = Supplier::count();

        return view('pharmacist.suppliers', compact('suppliers', 'activeCount', 'inactiveCount', 'totalSuppliers'));
    }

    /**
     * Show create supplier form
     */
    public function createSupplier()
    {
        return view('pharmacist.supplier-create');
    }

    /**
     * Store new supplier
     */
    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $supplier = Supplier::create($validated);

        // Return JSON response for AJAX requests (modal)
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => '✅ Supplier added successfully!',
                'supplier' => [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                    'company_name' => $supplier->company_name,
                ]
            ]);
        }

        return redirect()->route('pharmacist.suppliers')
            ->with('success', '✅ Supplier added successfully!');
    }

    /**
     * Show edit supplier form
     */
    public function editSupplier(Supplier $supplier)
    {
        return view('pharmacist.supplier-edit', compact('supplier'));
    }

    /**
     * Update supplier
     */
    public function updateSupplier(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $supplier->update($validated);

        return redirect()->route('pharmacist.suppliers')
            ->with('success', '✅ Supplier updated successfully!');
    }

    /**
     * Delete supplier
     */
    public function deleteSupplier(Supplier $supplier)
    {
        if ($supplier->purchases()->count() > 0) {
            return back()->with('error', '❌ Cannot delete supplier with existing purchase records.');
        }

        $supplier->delete();

        return redirect()->route('pharmacist.suppliers')
            ->with('success', '✅ Supplier deleted successfully!');
    }

    /**
     * View supplier details with purchase history (including restocks)
     */
    public function viewSupplier(Supplier $supplier)
    {
        // Get ALL purchases from this supplier (including restocks)
        // This ensures we get purchases created via restock AND regular purchases
        $allPurchases = \App\Models\MedicinePurchase::where('supplier_id', $supplier->id)
            ->with(['medicine.category', 'addedBy'])
            ->latest('purchase_date')
            ->latest('created_at')
            ->get();
        
        // Load supplier relationships
        $supplier->load([
            'medicines.category'
        ]);
        
        $totalPurchases = $allPurchases->count();
        $totalAmount = $allPurchases->sum('total_cost');
        $lastPurchase = $allPurchases->first();
        
        // Calculate statistics
        $todayPurchases = $allPurchases->filter(function($p) {
            return $p->purchase_date && $p->purchase_date->isToday();
        })->count();
        
        $thisMonthPurchases = $allPurchases->filter(function($p) {
            return $p->purchase_date && $p->purchase_date->isCurrentMonth();
        })->count();
        
        $todayAmount = $allPurchases->filter(function($p) {
            return $p->purchase_date && $p->purchase_date->isToday();
        })->sum('total_cost');
        
        $thisMonthAmount = $allPurchases->filter(function($p) {
            return $p->purchase_date && $p->purchase_date->isCurrentMonth();
        })->sum('total_cost');
        
        // Get medicines linked to this supplier
        $linkedMedicines = $supplier->medicines()
            ->with('category')
            ->get()
            ->map(function($medicine) use ($supplier) {
                $medicinePurchases = \App\Models\MedicinePurchase::where('medicine_id', $medicine->id)
                    ->where('supplier_id', $supplier->id)
                    ->get();
                
                return [
                    'id' => $medicine->id,
                    'name' => $medicine->name,
                    'category' => $medicine->category ? $medicine->category->name : 'N/A',
                    'stock_quantity' => $medicine->stock_quantity,
                    'total_purchases' => $medicinePurchases->count(),
                    'total_cost' => $medicinePurchases->sum('total_cost'), // This now uses updated total_cost after returns
                ];
            });

        return view('pharmacist.supplier-view', compact(
            'supplier', 
            'allPurchases',
            'totalPurchases', 
            'totalAmount', 
            'lastPurchase',
            'todayPurchases',
            'thisMonthPurchases',
            'todayAmount',
            'thisMonthAmount',
            'linkedMedicines'
        ));
    }

    // ==================== MEDICINE PURCHASES ====================

    /**
     * List all purchases
     */
    public function purchases(Request $request)
    {
        $query = \App\Models\MedicinePurchase::with([
            'medicine',
            'supplier',
            'addedBy',
            'financialAccount',
            'journalEntry.items.account',
        ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('medicine', function($mq) use ($search) {
                      $mq->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('supplier', function($sq) use ($search) {
                      $sq->where('name', 'LIKE', "%{$search}%");
                  });
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('medicine_type')) {
            $type = $request->medicine_type;
            $query->whereHas('medicine', function ($mq) use ($type) {
                $mq->where('medicine_type', $type);
            });
        }

        if ($request->filled('type_of_medicine_id')) {
            $typeId = $request->type_of_medicine_id;
            $query->whereHas('medicine', function ($mq) use ($typeId) {
                $mq->where('type_of_medicine_id', $typeId);
            });
        }

        if ($request->filled('category_id')) {
            $categoryId = $request->category_id;
            $query->whereHas('medicine', function ($mq) use ($categoryId) {
                $mq->where('category_id', $categoryId);
            });
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->byDateRange($request->from_date, $request->to_date);
        } elseif ($request->filled('from_date')) {
            $query->whereDate('purchase_date', '>=', $request->from_date);
        } elseif ($request->filled('to_date')) {
            $query->whereDate('purchase_date', '<=', $request->to_date);
        }

        $totalsQuery = clone $query;
        // Newest first: same calendar purchase_date must not shuffle rows—tie-break by recorded time, then id.
        $purchases = $query
            ->orderByDesc('purchase_date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20);

        // Canonical line totals from qty × price − discounts (matches list column; ignores stale net_cost)
        $dailyCost = MedicinePurchase::getDailyCost();
        $monthlyCost = MedicinePurchase::getMonthlyCost();
        $yearlyCost = MedicinePurchase::getYearlyCost();
        $totalCost = MedicinePurchase::aggregateSumComputedLineNet(clone $totalsQuery);

        $totalPurchases = (clone $totalsQuery)->count();
        $isDateFilterActive = $request->filled('from_date') || $request->filled('to_date');

        // Get suppliers and type of medicines for filter
        $suppliers = Supplier::active()->orderBy('name')->get();
        $typeOfMedicines = TypeOfMedicine::active()->orderBy('type_name')->get();
        $categories = \App\Models\MedicineCategory::orderBy('name')->get();
        $selectedCategory = null;
        if ($request->filled('category_id')) {
            $selectedCategory = $categories->firstWhere('id', (int) $request->category_id);
        }

        return view('pharmacist.purchases', compact(
            'purchases',
            'dailyCost',
            'monthlyCost',
            'yearlyCost',
            'totalCost',
            'totalPurchases',
            'isDateFilterActive',
            'suppliers',
            'typeOfMedicines',
            'categories',
            'selectedCategory'
        ));
    }

    /**
     * Show create purchase form
     */
    public function createPurchase()
    {
        $suppliers = Supplier::active()->orderBy('name')->get(['id', 'name', 'company_name']);
        $typeOfMedicines = TypeOfMedicine::active()->orderBy('type_name')->get(['id', 'type_name']);
        $categories = \App\Models\MedicineCategory::orderBy('name')->get(['id', 'name']);
        $financialAccounts = $this->cashBankAccountsForPurchases();

        return view('pharmacist.purchase-create', compact('suppliers', 'typeOfMedicines', 'categories', 'financialAccounts'));
    }

    /**
     * Store new purchase
     */
    public function storePurchase(Request $request)
    {
        // Check if adding new medicine or using existing
        $medicineType = $request->input('medicine_type', 'existing');
        
        // Debug: Log the medicine type
        \Log::info('Purchase Medicine Type: ' . $medicineType);
        \Log::info('Request Data:', $request->all());
        
        // Get category first
        $category = $request->input('category');
        if (!$category || !\App\Models\MedicineCategory::where('name', $category)->exists()) {
            return back()->with('error', 'Please select a valid inventory category.')->withInput();
        }

        // Multi-product purchase mode (single submit with many products)
        $items = collect($request->input('items', []))
            ->filter(function ($item) {
                return !empty(trim($item['name'] ?? ''));
            })
            ->values()
            ->all();

        if ($medicineType === 'new' && count($items) > 0) {
            return $this->storePurchaseMultiProduct($request);
        }
        return $this->storePurchaseSingle($request, $medicineType, $category);
    }

    private function storePurchaseMultiProduct(Request $request)
    {
        $stockType = $request->input('stock_type', 'purchased');

        $commonRules = [
            'stock_type' => 'required|in:purchased,opening',
            'category' => 'required|string|exists:medicine_categories,name',
            'purchase_date' => 'required|date',
            'notes' => 'nullable|string',
        ];

        if ($stockType === 'purchased') {
            $commonRules['supplier_id'] = 'required|exists:suppliers,id';
        } else {
            $commonRules['supplier_id'] = 'nullable|exists:suppliers,id';
        }

        $commonRules = array_merge($commonRules, $this->purchasePaymentRules($stockType));

        $validatedCommon = $request->validate($commonRules);
        $paymentAttributes = $this->purchasePaymentAttributes($request, $stockType);

        $itemRules = [
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string|max:255',
            'items.*.selling_price' => 'required|numeric|min:0.01',
            'items.*.purchase_price' => 'required|numeric|min:0.01',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.discount_type' => 'nullable|in:none,percentage,fixed',
            'items.*.discount_value' => 'nullable|numeric|min:0',
            'items.*.batch_number' => 'nullable|string|max:100',
            'items.*.expiry_date' => 'nullable|date|after_or_equal:today',
            'items.*.sku' => 'nullable|string|max:100',
            'items.*.min_stock' => 'nullable|integer|min:0',
            'items.*.generic_name' => 'nullable|string|max:255',
            'items.*.manufacturer' => 'nullable|string|max:255',
            'items.*.type_of_medicine_id' => 'nullable|exists:type_of_medicines,id',
            'items.*.unit_type' => 'nullable|string|max:50',
        ];

        $validatedItems = validator($request->all(), $itemRules)->validate();

        try {
            DB::beginTransaction();

            $categoryModel = \App\Models\MedicineCategory::where('name', $validatedCommon['category'])->first();
            if (!$categoryModel) {
                $categoryModel = \App\Models\MedicineCategory::create([
                    'name' => $validatedCommon['category'],
                    'description' => $validatedCommon['category'] . ' items'
                ]);
            }

            $createdPurchases = [];

            foreach ($validatedItems['items'] as $item) {
                $itemName = trim($item['name']);
                $providedSku = !empty(trim($item['sku'] ?? '')) ? trim($item['sku']) : null;
                $sku = $providedSku ?: strtoupper(substr($validatedCommon['category'], 0, 3)) . '-' . strtoupper(substr(md5($itemName . microtime()), 0, 8));
                $counter = 1;
                $baseSku = $sku;
                while (Medicine::where('sku', $sku)->exists()) {
                    $sku = $baseSku . '-' . $counter;
                    $counter++;
                }

                $medicineData = [
                    'name' => $itemName,
                    'category_id' => $categoryModel->id,
                    'supplier_id' => $validatedCommon['supplier_id'] ?? null,
                    'unit_price' => $item['selling_price'],
                    'stock_quantity' => 0,
                    'description' => $validatedCommon['notes'] ?? null,
                    'sku' => $sku,
                    'cost' => $item['purchase_price'],
                    'min_stock_level' => $item['min_stock'] ?? 10,
                    'batch_no' => $item['batch_number'] ?? null,
                    'location' => null,
                ];

                if ($validatedCommon['category'] === 'Pharmacy') {
                    $typeOfMedicineId = $item['type_of_medicine_id'] ?? null;
                    if (!$typeOfMedicineId) {
                        $defaultType = TypeOfMedicine::active()->first();
                        if (!$defaultType) {
                            $defaultType = TypeOfMedicine::create([
                                'type_name' => 'Tablets',
                                'status' => 'active'
                            ]);
                        }
                        $typeOfMedicineId = $defaultType->id;
                    }
                    $medicineData['type_of_medicine_id'] = $typeOfMedicineId;
                    $medicineData['generic_name'] = !empty(trim($item['generic_name'] ?? '')) ? trim($item['generic_name']) : null;
                    $medicineData['manufacturer'] = !empty(trim($item['manufacturer'] ?? '')) ? trim($item['manufacturer']) : null;
                    $medicineData['expiry_date'] = $item['expiry_date'] ?? null;
                } else {
                    $unitType = $item['unit_type'] ?? 'piece';
                    $medicineData['description'] = trim(($validatedCommon['notes'] ?? '') . ' | Unit: ' . $unitType);
                }

                $medicine = Medicine::create($medicineData);
                $grossTotal = $item['quantity'] * $item['purchase_price'];
                $discountType = $item['discount_type'] ?? 'none';
                $discountValue = $item['discount_value'] ?? 0;
                $discountAmount = 0;
                if ($discountType === 'percentage' && $discountValue > 0) {
                    $discountAmount = ($grossTotal * $discountValue) / 100;
                } elseif ($discountType === 'fixed' && $discountValue > 0) {
                    $discountAmount = min($discountValue, $grossTotal);
                }
                $netCost = $grossTotal - $discountAmount;

                $purchase = \App\Models\MedicinePurchase::create(array_merge([
                    'medicine_id' => $medicine->id,
                    'supplier_id' => $validatedCommon['supplier_id'] ?? null,
                    'stock_type' => $validatedCommon['stock_type'],
                    'category' => $validatedCommon['category'],
                    'quantity' => $item['quantity'],
                    'purchase_price' => $item['purchase_price'],
                    'gross_total' => $grossTotal,
                    'discount_type' => $discountType,
                    'discount_value' => $discountType !== 'none' ? $discountValue : null,
                    'discount_amount' => $discountAmount,
                    'net_cost' => $netCost,
                    'total_cost' => $netCost,
                    'purchase_date' => $validatedCommon['purchase_date'],
                    'batch_number' => $item['batch_number'] ?? null,
                    'expiry_date' => $item['expiry_date'] ?? null,
                    'notes' => $validatedCommon['notes'] ?? null,
                    'added_by' => Auth::id(),
                ], $paymentAttributes));

                $medicine->stock_quantity += $item['quantity'];
                $medicine->save();

                PharmacyTransaction::create([
                    'medicine_id' => $medicine->id,
                    'transaction_type' => 'IN',
                    'batch_number' => $item['batch_number'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['purchase_price'],
                    'total_amount' => $netCost,
                    'created_by' => Auth::id(),
                    'transaction_date' => $validatedCommon['purchase_date'],
                    'notes' => 'Purchase from ' . ($purchase->supplier ? $purchase->supplier->name : 'Direct Purchase') . ' - Invoice: ' . $purchase->invoice_number,
                ]);

                $this->syncMedicinePurchaseAccounting(
                    $purchase,
                    $validatedCommon['stock_type'],
                    $paymentAttributes['payment_type'] ?? 'on_account',
                    $paymentAttributes['financial_account_id'] ? (int) $paymentAttributes['financial_account_id'] : null
                );

                $createdPurchases[] = $purchase;
            }

            DB::commit();
            return redirect()->route('pharmacist.purchases')
                ->with('success', '✅ ' . count($createdPurchases) . ' purchases recorded successfully in one submission!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to record multiple purchases: ' . $e->getMessage()])->withInput();
        }
    }

    private function storePurchaseSingle(Request $request, string $medicineType, string $category)
    {
        if ($medicineType === 'new') {
            // Get stock type (purchased or opening)
            $stockType = $request->input('stock_type', 'purchased');
            
            // Validate based on category
            $rules = [
                'new_unit_price' => 'required|numeric|min:0.01',
                'new_min_stock' => 'nullable|integer|min:0',
                'new_sku' => 'nullable|string|max:100',
                'stock_type' => 'required|in:purchased,opening',
                'category' => 'required|string|exists:medicine_categories,name',
                'quantity' => 'required|integer|min:1',
                'purchase_price' => 'required|numeric|min:0.01',
                'purchase_date' => 'required|date',
                'batch_number' => 'nullable|string|max:100',
                'notes' => 'nullable|string',
            ];
            
            // Supplier is only required for purchased stock, not opening stock
            if ($stockType === 'purchased') {
                $rules['supplier_id'] = 'required|exists:suppliers,id';
            } else {
                $rules['supplier_id'] = 'nullable|exists:suppliers,id';
            }

            $rules = array_merge($rules, $this->purchasePaymentRules($stockType));
            
            // Add SKU uniqueness check if provided
            if ($request->filled('new_sku')) {
                $rules['new_sku'] = 'nullable|string|max:100|unique:medicines,sku';
            }
            
            if ($category === 'Pharmacy') {
                $rules['new_medicine_name'] = 'required|string|max:255';
                $rules['new_type_of_medicine_id'] = 'nullable|exists:type_of_medicines,id';
                $rules['new_generic_name'] = 'nullable|string|max:255';
                $rules['new_manufacturer'] = 'nullable|string|max:255';
                $rules['expiry_date'] = 'nullable|date|after_or_equal:today';
            } else {
                $rules['new_product_name'] = 'required|string|max:255';
                $rules['new_unit_type'] = 'required|string|max:50';
                $rules['expiry_date'] = 'nullable|date|after_or_equal:today';
            }
            
            $validated = $request->validate($rules);
        } else {
            // Validate for existing medicine
            $validated = $request->validate(array_merge([
                'medicine_id' => 'required|exists:medicines,id',
                'supplier_id' => 'required|exists:suppliers,id',
                'category' => 'required|string|exists:medicine_categories,name',
                'quantity' => 'required|integer|min:1',
                'purchase_price' => 'required|numeric|min:0.01',
                'purchase_date' => 'required|date',
                'batch_number' => 'nullable|string|max:100',
                'expiry_date' => 'nullable|date|after_or_equal:today',
                'discount_type' => 'nullable|in:none,percentage,fixed',
                'discount_value' => 'nullable|numeric|min:0',
                'notes' => 'nullable|string',
            ], $this->purchasePaymentRules('purchased')));
        }

        try {
            DB::beginTransaction();

            // If new item, create it first
            if ($medicineType === 'new') {
                // Get category
                $categoryName = $validated['category'];
                $category = \App\Models\MedicineCategory::where('name', $categoryName)->first();
                if (!$category) {
                    $category = \App\Models\MedicineCategory::create(['name' => $categoryName, 'description' => $categoryName . ' items']);
                }
                
                // Determine item name based on category
                $itemName = $categoryName === 'Pharmacy' 
                    ? ($validated['new_medicine_name'] ?? '')
                    : ($validated['new_product_name'] ?? '');
                
                if (empty($itemName)) {
                    return back()->with('error', 'Item name is required')->withInput();
                }
                
                // Generate SKU if not provided (ensure uniqueness)
                // Handle empty string as null
                $providedSku = !empty(trim($validated['new_sku'] ?? '')) ? trim($validated['new_sku']) : null;
                
                if ($providedSku) {
                    $sku = $providedSku;
                    // Ensure SKU is unique if provided
                    $counter = 1;
                    $baseSku = $sku;
                    while (Medicine::where('sku', $sku)->exists()) {
                        $sku = $baseSku . '-' . $counter;
                        $counter++;
                    }
                } else {
                    // Auto-generate SKU if not provided
                    $baseSku = strtoupper(substr($categoryName, 0, 3)) . '-' . strtoupper(substr(md5($itemName . time()), 0, 8));
                    $sku = $baseSku;
                    $counter = 1;
                    // Ensure SKU is unique
                    while (Medicine::where('sku', $sku)->exists()) {
                        $sku = $baseSku . '-' . $counter;
                        $counter++;
                    }
                }
                
                // Get stock type
                $stockType = $request->input('stock_type', 'purchased');
                
                // Prepare medicine data
                $medicineData = [
                    'name' => $itemName,
                    'category_id' => $category->id,
                    'supplier_id' => $validated['supplier_id'] ?? null, // Set supplier on medicine (nullable for opening stock)
                    'unit_price' => $validated['new_unit_price'],
                    'stock_quantity' => 0, // Will be updated below
                    'description' => $validated['notes'] ?? null,
                    'sku' => $sku,
                    'cost' => $validated['purchase_price'], // Use purchase price as cost
                    'min_stock_level' => $validated['new_min_stock'] ?? 10,
                    'batch_no' => $validated['batch_number'] ?? null,
                    'location' => null,
                ];
                
                // Category-specific fields
                if ($categoryName === 'Pharmacy') {
                    // Type of medicine is optional - use provided value or default to first available type
                    $typeOfMedicineId = $validated['new_type_of_medicine_id'] ?? null;
                    if (!$typeOfMedicineId) {
                        // If no type provided, use first available type or create default
                        $defaultType = TypeOfMedicine::active()->first();
                        if (!$defaultType) {
                            $defaultType = TypeOfMedicine::create([
                                'type_name' => 'Tablets',
                                'status' => 'active'
                            ]);
                        }
                        $typeOfMedicineId = $defaultType->id;
                    }
                    $medicineData['type_of_medicine_id'] = $typeOfMedicineId;
                    $medicineData['generic_name'] = !empty(trim($validated['new_generic_name'] ?? '')) ? trim($validated['new_generic_name']) : null;
                    $medicineData['manufacturer'] = !empty(trim($validated['new_manufacturer'] ?? '')) ? trim($validated['new_manufacturer']) : null;
                    $medicineData['expiry_date'] = $validated['expiry_date'] ?? null;
                } else {
                    // For Supermarket, store unit type in description or create a custom field
                    $medicineData['description'] = ($validated['notes'] ?? '') . ($validated['new_unit_type'] ? ' | Unit: ' . $validated['new_unit_type'] : '');
                }
                
                // Create new medicine/item
                $medicine = Medicine::create($medicineData);
                $medicineId = $medicine->id;
            } else {
                // Use existing medicine
                if (empty($validated['medicine_id'])) {
                    return back()->with('error', 'Please select a medicine or choose "Add New Medicine"')->withInput();
                }
                $medicineId = $validated['medicine_id'];
                $medicine = Medicine::find($medicineId);
                
                if (!$medicine) {
                    return back()->with('error', 'Selected medicine not found')->withInput();
                }
            }

            // Calculate costs with discount
            $grossTotal = $validated['quantity'] * $validated['purchase_price'];
            $discountType = $request->input('discount_type', 'none');
            $discountValue = $request->input('discount_value', 0) ?? 0;
            $discountAmount = 0;
            
            // Calculate discount amount
            if ($discountType === 'percentage' && $discountValue > 0) {
                $discountAmount = ($grossTotal * $discountValue) / 100;
            } elseif ($discountType === 'fixed' && $discountValue > 0) {
                $discountAmount = min($discountValue, $grossTotal);
            }
            
            $netCost = $grossTotal - $discountAmount;
            
            // Get stock type
            $stockType = $request->input('stock_type', 'purchased');
            $paymentAttributes = $this->purchasePaymentAttributes($request, $stockType);
            
            // Prepare purchase data
            $purchaseData = array_merge([
                'medicine_id' => $medicineId,
                'supplier_id' => $validated['supplier_id'] ?? null, // Nullable for opening stock
                'stock_type' => $stockType, // 'purchased' or 'opening'
                'category' => $validated['category'],
                'quantity' => $validated['quantity'],
                'purchase_price' => $validated['purchase_price'],
                'gross_total' => $grossTotal,
                'discount_type' => $discountType,
                'discount_value' => $discountType !== 'none' ? $discountValue : null,
                'discount_amount' => $discountAmount,
                'net_cost' => $netCost,
                'total_cost' => $netCost, // Use net_cost for backward compatibility
                'purchase_date' => $validated['purchase_date'],
                'batch_number' => $validated['batch_number'] ?? null,
                'expiry_date' => $validated['expiry_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'added_by' => Auth::id(),
            ], $paymentAttributes);
            
            // Supplier is only required for purchased stock, not opening stock
            if ($stockType === 'purchased' && empty($purchaseData['supplier_id'])) {
                return back()->with('error', 'Supplier selection is required for purchased stock. Please select a supplier.')->withInput();
            }

            // Create purchase record
            $purchase = \App\Models\MedicinePurchase::create($purchaseData);
            
            // Update medicine stock and supplier
            $oldStock = $medicine->stock_quantity;
            $medicine->stock_quantity += $validated['quantity'];
            
            // Update supplier_id on medicine if not already set (only for purchased stock)
            if (!$medicine->supplier_id && !empty($validated['supplier_id'])) {
                $medicine->supplier_id = $validated['supplier_id'];
            }
            
            // Update expiry if provided (for existing medicines)
            if ($medicineType === 'existing' && $request->filled('expiry_date')) {
                $medicine->expiry_date = $validated['expiry_date'];
            }
            
            $medicine->save();

            // Comprehensive audit logging for purchase creation
            $oldValues = [
                'medicine_stock' => $oldStock,
                'medicine_total_cost' => $medicine->total_cost ?? 0,
            ];
            
            $newValues = [
                'purchase_id' => $purchase->id,
                'invoice_number' => $purchase->invoice_number,
                'medicine_id' => $medicine->id,
                'medicine_name' => $medicine->name,
                'supplier_id' => $validated['supplier_id'],
                'supplier_name' => $purchase->supplier->name ?? 'N/A',
                'quantity' => $validated['quantity'],
                'purchase_price' => $validated['purchase_price'],
                'gross_total' => $grossTotal,
                'discount_type' => $discountType,
                'discount_value' => $discountType !== 'none' ? $discountValue : null,
                'discount_amount' => $discountAmount,
                'net_cost' => $netCost,
                'medicine_stock' => $medicine->stock_quantity,
                'medicine_total_cost' => $medicine->total_cost ?? 0,
                'category' => $validated['category'],
                'purchase_date' => $validated['purchase_date'],
                'user_id' => Auth::id(),
                'user_name' => Auth::user()->name,
                'user_role' => Auth::user()->role,
            ];
            
            AuditLog::log('inventory_purchase_created', $purchase, $oldValues, $newValues);
            
            // Additional log for discount if applied
            if ($discountAmount > 0) {
                AuditLog::log('purchase_discount_applied', $purchase, [
                    'gross_total' => $grossTotal,
                ], [
                    'discount_type' => $discountType,
                    'discount_value' => $discountValue,
                    'discount_amount' => $discountAmount,
                    'net_cost' => $netCost,
                ]);
            }

            // Create IN transaction (use net_cost)
            PharmacyTransaction::create([
                'medicine_id' => $medicine->id,
                'transaction_type' => 'IN',
                'batch_number' => $validated['batch_number'] ?? null,
                'quantity' => $validated['quantity'],
                'unit_price' => $validated['purchase_price'],
                'total_amount' => $netCost, // Use net cost after discount
                'created_by' => Auth::id(),
                'transaction_date' => $validated['purchase_date'],
                'notes' => 'Purchase from ' . ($purchase->supplier ? $purchase->supplier->name : 'Direct Purchase') . ' - Invoice: ' . $purchase->invoice_number . ($discountAmount > 0 ? ' (Discount: $' . number_format($discountAmount, 2) . ')' : ''),
            ]);

            // Opening stock: post journal entry (Debit Inventory Valuation, Credit Opening Equity)
            $this->syncMedicinePurchaseAccounting(
                $purchase,
                $stockType,
                $paymentAttributes['payment_type'] ?? 'on_account',
                $paymentAttributes['financial_account_id'] ? (int) $paymentAttributes['financial_account_id'] : null
            );

            DB::commit();

            return redirect()->route('pharmacist.purchases')
                ->with('success', '✅ Purchase recorded successfully! Invoice: ' . $purchase->invoice_number);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to record purchase: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * View purchase details
     */
    public function viewPurchase(\App\Models\MedicinePurchase $purchase)
    {
        $purchase->load(['medicine', 'supplier', 'addedBy', 'returns.processedBy', 'financialAccount', 'journalEntry.items.account']);
        
        return view('pharmacist.purchase-view', compact('purchase'));
    }

    /**
     * Show purchase return form
     */
    public function showPurchaseReturnForm(\App\Models\MedicinePurchase $purchase)
    {
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Pharmacist', 'Accountant'])) {
            abort(403, 'Only Admins, Pharmacists, and Accountants can return purchases.');
        }

        $purchase->load(['medicine', 'supplier', 'financialAccount', 'journalEntry.items.account']);
        
        $returnService = app(\App\Services\PurchaseReturnService::class);
        $availableToReturn = $returnService->getAvailableReturnQuantity($purchase);
        
        if ($availableToReturn <= 0) {
            return redirect()->route('pharmacist.purchases')
                ->with('error', 'No items available to return for this purchase.');
        }

        return view('pharmacist.purchase-return', compact('purchase', 'availableToReturn'));
    }

    /**
     * Process purchase return
     */
    public function processPurchaseReturn(Request $request, \App\Models\MedicinePurchase $purchase)
    {
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Pharmacist', 'Accountant'])) {
            abort(403, 'Only Admins, Pharmacists, and Accountants can return purchases.');
        }

        // Validate return_type first
        $validated = $request->validate([
            'return_type' => 'required|in:partial,full',
            'reason' => 'required|string|in:Defective Items,Wrong Item Received,Expired/Expiring Soon,Overstocked,Quality Issues,Damaged During Transport,Order Error,Other',
            'notes' => 'nullable|string|max:1000',
        ]);

        // If full return, set quantity to available amount (don't require it in form)
        if ($validated['return_type'] === 'full') {
            $returnService = app(\App\Services\PurchaseReturnService::class);
            $availableToReturn = $returnService->getAvailableReturnQuantity($purchase);
            $validated['return_quantity'] = $availableToReturn;
        } else {
            // For partial return, validate return_quantity
            $validated = array_merge($validated, $request->validate([
                'return_quantity' => 'required|integer|min:1',
            ]));
        }

        try {
            $returnService = app(\App\Services\PurchaseReturnService::class);
            
            $purchaseReturn = $returnService->processReturn(
                $purchase,
                $validated['return_quantity'],
                $validated['reason'] ?? null,
                $validated['notes'] ?? null
            );

            return redirect()->route('pharmacist.purchases.view', $purchase)
                ->with('success', "✅ Purchase return processed successfully. Return #: {$purchaseReturn->return_number}");
                
        } catch (\Exception $e) {
            return back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * List all purchase returns
     */
    public function purchaseReturnsList(Request $request)
    {
        $userRole = auth()->user()->role ?? null;
        if (!in_array($userRole, ['Admin', 'Pharmacist', 'Accountant'])) {
            abort(403, 'Only Admins, Pharmacists, and Accountants can view purchase returns.');
        }

        $query = \App\Models\PurchaseReturn::with([
            'purchase',
            'medicine',
            'supplier',
            'processedBy'
        ]);

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('return_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('medicine', function($medicineQuery) use ($search) {
                      $medicineQuery->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('supplier', function($supplierQuery) use ($search) {
                      $supplierQuery->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('processedBy', function($userQuery) use ($search) {
                      $userQuery->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhere('notes', 'LIKE', "%{$search}%");
            });
        }

        // Date filters
        if ($request->filled('from_date')) {
            $query->whereDate('return_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('return_date', '<=', $request->to_date);
        }

        // Medicine filter
        if ($request->filled('medicine_id')) {
            $query->where('medicine_id', $request->medicine_id);
        }

        // Supplier filter
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $returns = $query->orderBy('return_date', 'desc')->paginate(50);

        // Statistics
        $totalReturns = \App\Models\PurchaseReturn::count();
        $totalReturnedQuantity = \App\Models\PurchaseReturn::sum('returned_quantity');
        $totalReturnedAmount = \App\Models\PurchaseReturn::sum('returned_amount');
        
        $todayReturns = \App\Models\PurchaseReturn::whereDate('return_date', Carbon::today())->count();
        $todayReturnedAmount = \App\Models\PurchaseReturn::whereDate('return_date', Carbon::today())->sum('returned_amount');

        // Get filter options
        $medicines = Medicine::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('pharmacist.purchase-returns-list', compact(
            'returns',
            'medicines',
            'suppliers',
            'totalReturns',
            'totalReturnedQuantity',
            'totalReturnedAmount',
            'todayReturns',
            'todayReturnedAmount'
        ));
    }

    /**
     * Show edit purchase form
     */
    public function editPurchase(\App\Models\MedicinePurchase $purchase)
    {
        $purchase->load(['medicine', 'supplier', 'financialAccount', 'journalEntry.items.account']);
        $medicines = Medicine::orderBy('name')->get();
        $suppliers = Supplier::active()->orderBy('name')->get();
        $typeOfMedicines = TypeOfMedicine::active()->orderBy('type_name')->get();
        $categories = \App\Models\MedicineCategory::orderBy('name')->get();
        $financialAccounts = $this->cashBankAccountsForPurchases()
            ->map(function (FinancialAccount $account) {
                $account->setAttribute('display_balance', $account->recalculateBalance());

                return $account;
            });
        
        return view('pharmacist.purchase-edit', compact('purchase', 'medicines', 'suppliers', 'typeOfMedicines', 'categories', 'financialAccounts'));
    }

    /**
     * Update purchase
     */
    public function updatePurchase(Request $request, \App\Models\MedicinePurchase $purchase)
    {
        $validated = $request->validate(array_merge([
            'medicine_name' => 'required|string|max:255',
            'type_of_medicine_id' => 'nullable|exists:type_of_medicines,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'category' => 'required|string|exists:medicine_categories,name',
            'quantity' => 'required|integer|min:1',
            'purchase_price' => 'required|numeric|min:0.01',
            'selling_price' => 'required|numeric|min:0',
            'purchase_date' => 'required|date',
            'batch_number' => 'nullable|string|max:100',
            'expiry_date' => 'nullable|date|after_or_equal:today',
            'notes' => 'nullable|string',
        ], $this->purchasePaymentRules($purchase->stock_type ?? 'purchased')));

        $paymentAttributes = $this->purchasePaymentAttributes($request, $purchase->stock_type ?? 'purchased');

        try {
            DB::beginTransaction();

            $oldQuantity = (int) $purchase->quantity;
            $newQuantity = (int) $validated['quantity'];
            $oldMedicineId = (int) $purchase->medicine_id;
            $typeOfMedicineId = $validated['type_of_medicine_id'] ?? null;

            $medicineName = trim((string) ($validated['medicine_name'] ?? ''));
            $medicine = Medicine::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($medicineName)])
                ->first();
            if (! $medicine) {
                $medicine = Medicine::query()
                    ->where('name', 'like', '%' . $medicineName . '%')
                    ->orderBy('name')
                    ->first();
            }
            if (! $medicine) {
                $normalizedInput = preg_replace('/\s+/', '', mb_strtolower($medicineName));
                $candidates = Medicine::query()->select(['id', 'name'])->get();
                $bestCandidate = null;
                $bestDistance = PHP_INT_MAX;

                foreach ($candidates as $candidate) {
                    $normalizedCandidate = preg_replace('/\s+/', '', mb_strtolower((string) $candidate->name));
                    if ($normalizedCandidate === '') {
                        continue;
                    }
                    $distance = levenshtein($normalizedInput, $normalizedCandidate);
                    if ($distance < $bestDistance) {
                        $bestDistance = $distance;
                        $bestCandidate = $candidate;
                    }
                }

                // Accept minor spelling mistakes (e.g. "ibrofen" -> "ibuprofen")
                if ($bestCandidate && $bestDistance <= 3) {
                    $medicine = Medicine::find($bestCandidate->id);
                }
            }
            if (! $medicine) {
                // On edit, never auto-create a new medicine (prevents duplicate inventory rows).
                // Use best available existing match, otherwise keep original medicine.
                $bestCandidate = Medicine::query()
                    ->select(['id', 'name'])
                    ->get()
                    ->sortBy(function ($candidate) use ($medicineName) {
                        return levenshtein(
                            preg_replace('/\s+/', '', mb_strtolower((string) $medicineName)),
                            preg_replace('/\s+/', '', mb_strtolower((string) $candidate->name))
                        );
                    })
                    ->first();

                $medicine = $bestCandidate ? Medicine::find($bestCandidate->id) : Medicine::find($oldMedicineId);
            }

            $newMedicineId = (int) $medicine->id;
            $validated['medicine_id'] = $newMedicineId;
            $sellingPrice = (float) $validated['selling_price'];
            unset($validated['selling_price'], $validated['medicine_name'], $validated['type_of_medicine_id']);

            $oldSupplierId = (int) ($purchase->supplier_id ?? 0);

            // Do not set total_cost/net_cost here — MedicinePurchase::updating recalculates
            // gross_total, discount_amount, net_cost, and total_cost from purchase_price,
            // quantity, and discount_* when purchase_price/qty change. Setting total_cost
            // manually would skip that hook and leave stale net_cost, breaking dashboard SUMs.
            $purchase->update(array_merge($validated, $paymentAttributes));
            $purchase->refresh();

            if (($purchase->stock_type ?? 'purchased') === 'purchased' && ! empty($purchase->supplier_id)) {
                $this->syncMedicinePurchaseAccounting(
                    $purchase,
                    'purchased',
                    $paymentAttributes['payment_type'] ?? 'on_account',
                    $paymentAttributes['financial_account_id'] ?? null
                );
            }

            if ($oldSupplierId > 0 && $oldSupplierId !== (int) ($purchase->supplier_id ?? 0)) {
                Supplier::find($oldSupplierId)?->updateBalance();
            }
            if ($purchase->supplier_id) {
                Supplier::find($purchase->supplier_id)?->updateBalance();
            }

            // Adjust stock for changed medicine vs changed quantity.
            if ($newMedicineId !== $oldMedicineId) {
                $oldMedicine = Medicine::find($oldMedicineId);
                if ($oldMedicine) {
                    $oldMedicine->stock_quantity = max(0, (int) $oldMedicine->stock_quantity - $oldQuantity);
                    $oldMedicine->save();
                }
                $medicine->stock_quantity = (int) $medicine->stock_quantity + $newQuantity;
            } else {
                $quantityDifference = $newQuantity - $oldQuantity;
                if ($quantityDifference !== 0) {
                    $medicine->stock_quantity += $quantityDifference;
                }
            }

            if ($typeOfMedicineId !== null) {
                $medicine->type_of_medicine_id = $typeOfMedicineId;
            }
            $medicine->unit_price = $sellingPrice;
            $medicine->save();

            // Update related transaction if exists
            $transaction = PharmacyTransaction::where('notes', 'LIKE', '%' . $purchase->invoice_number . '%')
                ->first();
            
            if ($transaction) {
                $lineNet = $purchase->net_cost ?? $purchase->total_cost;
                $transaction->update([
                    'medicine_id' => $medicine->id,
                    'quantity' => $validated['quantity'],
                    'unit_price' => $validated['purchase_price'],
                    'total_amount' => $lineNet,
                    'transaction_date' => $validated['purchase_date'],
                    'batch_number' => $validated['batch_number'] ?? null,
                ]);
            }

            DB::commit();

            return redirect()->route('pharmacist.purchases')
                ->with('success', '✅ Purchase updated successfully! Stock adjusted.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to update purchase: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Delete purchase
     */
    public function deletePurchase(\App\Models\MedicinePurchase $purchase)
    {
        try {
            DB::beginTransaction();

            // Restore stock
            $medicine = $purchase->medicine;
            $medicine->stock_quantity -= $purchase->quantity;
            $medicine->save();

            // Delete related transaction
            PharmacyTransaction::where('notes', 'LIKE', '%' . $purchase->invoice_number . '%')
                ->delete();

            // Delete purchase
            $purchase->delete();

            DB::commit();

            return redirect()->route('pharmacist.purchases')
                ->with('success', '✅ Purchase deleted and stock adjusted.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to delete purchase: ' . $e->getMessage());
        }
    }

    /**
     * Generate purchase report PDF
     */
    public function purchaseReportPDF(Request $request)
    {
        $query = \App\Models\MedicinePurchase::with(['medicine', 'supplier', 'addedBy']);

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->byDateRange($request->from_date, $request->to_date);
            $dateRange = $request->from_date . ' to ' . $request->to_date;
        } else {
            $dateRange = 'All Time';
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $purchases = $query
            ->orderByDesc('purchase_date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        
        // Summary must reflect exactly what is displayed in the PDF rows.
        $totalCost = (float) $purchases->sum(function ($purchase) {
            return (float) $purchase->computedLineNetCost();
        });
        $totalQuantity = (int) $purchases->sum(function ($purchase) {
            return (float) ($purchase->quantity ?? 0);
        });
        $totalPurchases = $purchases->count();

        // Calculate inventory value
        $inventoryValue = Medicine::sum(DB::raw('stock_quantity * unit_price'));

        $pdf = Pdf::loadView('pharmacist.purchase-report-pdf', compact(
            'purchases',
            'totalCost',
            'totalQuantity',
            'totalPurchases',
            'inventoryValue',
            'dateRange'
        ))->setPaper('a4', 'portrait');

        return $pdf->download('purchase-report-' . date('Y-m-d') . '.pdf');
    }

    /**
     * Download inventory Excel template with sample data (Opening Stock only)
     */
    public function downloadInventoryTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set headers - Only required fields
        $headers = [
            'A1' => 'Medicine Name *',
            'B1' => 'Category *',
            'C1' => 'Type/Dosage Form (Optional)',
            'D1' => 'Selling Price *',
            'E1' => 'Purchase Price *',
            'F1' => 'Quantity *',
            'G1' => 'Min Stock Level *',
        ];
        
        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }
        
        // Style headers
        $sheet->getStyle('A1:G1')->getFont()->setBold(true);
        $sheet->getStyle('A1:G1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF4472C4');
        $sheet->getStyle('A1:G1')->getFont()->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:G1')->getAlignment()->setHorizontal('center');
        
        // Set column widths
        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(15);
        $sheet->getColumnDimension('C')->setWidth(25);
        $sheet->getColumnDimension('D')->setWidth(15);
        $sheet->getColumnDimension('E')->setWidth(15);
        $sheet->getColumnDimension('F')->setWidth(12);
        $sheet->getColumnDimension('G')->setWidth(15);
        
        // Get first type of medicine for pharmacy examples (optional)
        $firstType = TypeOfMedicine::active()->first();
        $typeName = $firstType ? $firstType->type_name : 'Tablets';
        
        // Sample data: 5 Pharmacy Opening Stock items
        // Note: Type column (C) is optional - you can leave it empty
        $pharmacyItems = [
            ['Paracetamol 500mg', 'Pharmacy', $typeName, '5.00', '3.50', '100', '10'],
            ['Amoxicillin 250mg', 'Pharmacy', $typeName, '8.50', '6.00', '50', '5'],
            ['Ibuprofen 400mg', 'Pharmacy', $typeName, '6.00', '4.20', '75', '10'],
            ['Vitamin C 1000mg', 'Pharmacy', $typeName, '4.50', '3.00', '200', '20'],
            ['Metformin 500mg', 'Pharmacy', $typeName, '7.00', '5.00', '60', '5'],
        ];
        
        // Sample data: 5 Supermarket Opening Stock items
        $supermarketItems = [
            ['Rice 5kg', 'Supermarket', 'kg', '15.00', '12.00', '20', '5'],
            ['Cooking Oil 2L', 'Supermarket', 'bottle', '8.00', '6.50', '30', '10'],
            ['Sugar 1kg', 'Supermarket', 'kg', '3.50', '2.80', '50', '15'],
            ['Bottled Water 500ml', 'Supermarket', 'bottle', '1.00', '0.70', '100', '20'],
            ['Bread Loaf', 'Supermarket', 'piece', '2.50', '1.80', '40', '10'],
        ];
        
        // Combine all items
        $allItems = array_merge($pharmacyItems, $supermarketItems);
        
        // Add sample data rows
        $row = 2;
        foreach ($allItems as $item) {
            $sheet->setCellValue('A' . $row, $item[0]); // Medicine Name
            $sheet->setCellValue('B' . $row, $item[1]); // Category
            $sheet->setCellValue('C' . $row, $item[2]); // Type/Dosage Form (Optional)
            $sheet->setCellValue('D' . $row, $item[3]); // Selling Price
            $sheet->setCellValue('E' . $row, $item[4]); // Purchase Price
            $sheet->setCellValue('F' . $row, $item[5]); // Quantity
            $sheet->setCellValue('G' . $row, $item[6]); // Min Stock Level
            
            // Style data rows
            $sheet->getStyle('A' . $row . ':G' . $row)->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            
            $row++;
        }
        
        // Add instructions on a new sheet
        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Instructions');
        $instructionSheet->setCellValue('A1', 'INVENTORY IMPORT INSTRUCTIONS (OPENING STOCK ONLY)');
        $instructionSheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        
        $instructions = [
            'IMPORTANT: This template is for OPENING STOCK only!',
            '',
            'Required Fields (*):',
            '  - Medicine Name: Name of the medicine/product',
            '  - Category: Must be exactly "Pharmacy" or "Supermarket"',
            '  - Selling Price: Price per unit for selling (must be > 0)',
            '  - Purchase Price: Cost per unit (must be > 0)',
            '  - Quantity: Number of units to add (must be > 0)',
            '  - Min Stock Level: Minimum stock threshold (must be > 0)',
            '',
            'Optional Fields:',
            '  - Type/Dosage Form: For Pharmacy, select from existing types. For Supermarket, use unit type (kg, piece, bottle, etc.)',
            '    If left empty, a default type will be used for Pharmacy items.',
            '',
            'Sample Data:',
            '  - This template contains 10 sample items (5 Pharmacy + 5 Supermarket)',
            '  - All samples are configured for Opening Stock',
            '  - You can modify or delete any rows before uploading',
            '',
            'How to Use:',
            '1. Download this template',
            '2. Fill in or modify the data',
            '3. Go to "Record New Purchase" page',
            '4. Select "Opening Stock" in the Stock Type dropdown',
            '5. Upload this file',
            '',
            'Notes:',
            '- Category must exactly match "Pharmacy" or "Supermarket" (case-sensitive)',
            '- All prices and quantities must be positive numbers',
            '- SKU will be auto-generated if not provided',
            '- Purchase date will be set to today if not specified',
        ];
        
        $instRow = 3;
        foreach ($instructions as $instruction) {
            $instructionSheet->setCellValue('A' . $instRow, $instruction);
            $instRow++;
        }
        
        $instructionSheet->getColumnDimension('A')->setWidth(80);
        
        // Set first sheet as active
        $spreadsheet->setActiveSheetIndex(0);
        
        $writer = new Xlsx($spreadsheet);
        $filename = 'inventory.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer->save('php://output');
        exit;
    }

    /**
     * Upload and process inventory Excel file
     */
    public function uploadInventoryExcel(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|mimes:xlsx,xls|max:10240', // 10MB max
            'stock_type' => 'required|in:purchased,opening',
        ]);
        
        try {
            $file = $request->file('excel_file');
            // Force Excel imports to be Opening Stock only
            $stockType = 'opening';
            
            // Override any user input - Excel imports are always Opening Stock
            $request->merge(['stock_type' => 'opening']);
            
            if (!$file || !$file->isValid()) {
                return redirect()->back()
                    ->with('error', 'Invalid file uploaded. Please try again.');
            }
            
            $spreadsheet = IOFactory::load($file->getRealPath());
            // Get the first worksheet (index 0) - the one with data
            $worksheet = $spreadsheet->getSheet(0);
            $rows = $worksheet->toArray();
            
            // Remove header row (first row)
            if (!empty($rows)) {
                array_shift($rows);
            }
            
            $successCount = 0;
            $errorCount = 0;
            $errors = [];
            $importedPurchases = [];
            $importBatchRef = 'OPEN-STOCK-IMPORT-' . now()->format('Ymd-His');
            $importFileName = $file->getClientOriginalName();
            
            // Log for debugging
            \Log::info('Excel Import Started', [
                'stock_type' => $stockType,
                'total_rows' => count($rows),
                'file_name' => $file->getClientOriginalName()
            ]);
            
            if (empty($rows)) {
                return redirect()->back()
                    ->with('error', 'Excel file appears to be empty. Please check the file and try again.');
            }
            
            DB::beginTransaction();

            $normalizeCategory = function ($rawCategory) {
                $category = trim((string) ($rawCategory ?? ''));
                $normalized = strtolower(preg_replace('/\s+/', ' ', $category));

                $map = [
                    'pharmacy' => 'Pharmacy',
                    'phamacy' => 'Pharmacy',
                    'pharmcy' => 'Pharmacy',
                    'pharma' => 'Pharmacy',
                    'medicine' => 'Pharmacy',
                    'medicines' => 'Pharmacy',
                    'supermarket' => 'Supermarket',
                    'super market' => 'Supermarket',
                    'grocery' => 'Supermarket',
                    'general' => 'Supermarket',
                ];

                if (isset($map[$normalized])) {
                    return $map[$normalized];
                }

                // Fuzzy match common typos (e.g. "phamacy" with extra characters)
                if (str_contains($normalized, 'pharm') || str_contains($normalized, 'pham')) {
                    return 'Pharmacy';
                }
                if (str_contains($normalized, 'super') || str_contains($normalized, 'market')) {
                    return 'Supermarket';
                }

                return $category;
            };

            $toFloat = function ($value, $default = 0.0) {
                if (is_numeric($value)) {
                    return (float) $value;
                }

                $cleaned = preg_replace('/[^\d.\-]/', '', (string) ($value ?? ''));
                if ($cleaned === '' || !is_numeric($cleaned)) {
                    return (float) $default;
                }

                return (float) $cleaned;
            };

            $toInt = function ($value, $default = 0) use ($toFloat) {
                return (int) round($toFloat($value, $default));
            };
            
            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2; // +2 because we removed header and arrays are 0-indexed
                
                // Skip empty rows - check if all cells are empty or null
                $hasData = false;
                foreach ($row as $cell) {
                    if (!empty(trim($cell ?? ''))) {
                        $hasData = true;
                        break;
                    }
                }
                if (!$hasData) {
                    continue;
                }
                
                try {
                    // Simplified format: Only 7 columns
                    // A: Medicine Name, B: Category, C: Type (Optional - can be empty), D: Selling Price, E: Purchase Price, F: Quantity, G: Min Stock Level
                    $medicineName = trim((string) ($row[0] ?? ''));
                    $category = $normalizeCategory($row[1] ?? '');
                    $typeOfMedicine = trim((string) ($row[2] ?? '')); // Optional - can be empty, null, or whitespace
                    
                    // Handle numeric values - supports plain numbers, commas, currency symbols, and simple text mix
                    $sellingPrice = round($toFloat($row[3] ?? 0, 0), 2);
                    $purchasePrice = $toFloat($row[4] ?? 0, 0);
                    $quantity = $toInt($row[5] ?? 0, 0);
                    $minStock = $toInt($row[6] ?? 10, 10);
                    
                    // For opening stock, supplier is always null
                    $supplierId = null;
                    $purchaseDate = date('Y-m-d');
                    $batchNumber = '';
                    $expiryDate = null;
                    $notes = 'Opening stock imported from Excel';
                    
                    // Validate required fields
                    if (empty($medicineName)) {
                        throw new \Exception('Medicine Name is required (Column A)');
                    }
                    
                    $existingMedicine = Medicine::with('category')->where('name', $medicineName)->first();

                    if (empty($category)) {
                        // Try to infer from existing medicine before falling back to default
                        $existingCategoryName = $existingMedicine?->category?->name;
                        $category = in_array($existingCategoryName, ['Pharmacy', 'Supermarket']) ? $existingCategoryName : 'Pharmacy';
                    }

                    if (!in_array($category, ['Pharmacy', 'Supermarket'])) {
                        throw new \Exception('Category must be Pharmacy or Supermarket (Column B, got: "' . $category . '")');
                    }
                    
                    if ($sellingPrice <= 0) {
                        $sellingPrice = (float) ($existingMedicine?->unit_price ?? 0);
                    }

                    if ($purchasePrice <= 0) {
                        $purchasePrice = (float) ($existingMedicine?->cost ?? 0);
                    }

                    if ($sellingPrice <= 0 && $purchasePrice > 0) {
                        $sellingPrice = $purchasePrice;
                    }

                    if ($purchasePrice <= 0 && $sellingPrice > 0) {
                        $purchasePrice = $sellingPrice;
                    }

                    if ($sellingPrice <= 0) {
                        throw new \Exception('Selling Price must be greater than 0 (Column D, got: ' . ($row[3] ?? 'empty') . ')');
                    }
                    
                    if ($purchasePrice <= 0) {
                        throw new \Exception('Purchase Price must be greater than 0 (Column E, got: ' . ($row[4] ?? 'empty') . ')');
                    }
                    
                    if ($quantity <= 0) {
                        $quantity = 1;
                    }
                    
                    if ($minStock <= 0) {
                        // Keep import permissive for real-world files
                        $minStock = 10;
                    }
                    
                    // Get or create category
                    $medicineCategory = \App\Models\MedicineCategory::where('name', $category)->first();
                    if (!$medicineCategory) {
                        $medicineCategory = \App\Models\MedicineCategory::create([
                            'name' => $category,
                            'description' => $category . ' items'
                        ]);
                    }
                    
                    // Generate SKU automatically
                    $baseSku = strtoupper(substr($category, 0, 3)) . '-' . strtoupper(substr(md5($medicineName . time() . $index), 0, 8));
                    $sku = $baseSku;
                    $counter = 1;
                    while (Medicine::where('sku', $sku)->exists()) {
                        $sku = $baseSku . '-' . $counter;
                        $counter++;
                    }
                    
                    // Find or create medicine
                    $medicine = Medicine::where('name', $medicineName)
                        ->where('category_id', $medicineCategory->id)
                        ->first();
                    
                    if (!$medicine) {
                        // Create new medicine
                        $medicineData = [
                            'name' => $medicineName,
                            'category_id' => $medicineCategory->id,
                            'supplier_id' => null, // Opening stock has no supplier
                            'unit_price' => $sellingPrice,
                            'stock_quantity' => 0, // Will be updated after purchase creation
                            'sku' => $sku,
                            'cost' => $purchasePrice,
                            'min_stock_level' => $minStock,
                            'batch_no' => $batchNumber ?: null,
                        ];
                        
                        if ($category === 'Pharmacy') {
                            // Find or create type of medicine (optional)
                            $typeOfMedicineModel = null;
                            if (!empty($typeOfMedicine)) {
                                $typeOfMedicineModel = TypeOfMedicine::where('type_name', $typeOfMedicine)->first();
                                
                                if (!$typeOfMedicineModel) {
                                    // Try case-insensitive match
                                    $typeOfMedicineModel = TypeOfMedicine::whereRaw('LOWER(type_name) = ?', [strtolower($typeOfMedicine)])->first();
                                }
                                
                                if (!$typeOfMedicineModel) {
                                    // Create new type
                                    $typeOfMedicineModel = TypeOfMedicine::create([
                                        'type_name' => $typeOfMedicine,
                                        'status' => 'active'
                                    ]);
                                }
                            } else {
                                // If no type provided (column is empty), use first available type or create default
                                // This makes the Type column truly optional
                                $typeOfMedicineModel = TypeOfMedicine::active()->first();
                                if (!$typeOfMedicineModel) {
                                    $typeOfMedicineModel = TypeOfMedicine::create([
                                        'type_name' => 'Tablets',
                                        'status' => 'active'
                                    ]);
                                }
                            }
                            
                            $medicineData['type_of_medicine_id'] = $typeOfMedicineModel->id ?? null;
                            $medicineData['generic_name'] = null;
                            $medicineData['manufacturer'] = null;
                            $medicineData['expiry_date'] = null;
                        } else {
                            // For Supermarket, store unit type in description
                            $descriptionParts = [];
                            if (!empty($typeOfMedicine)) {
                                $descriptionParts[] = 'Unit: ' . $typeOfMedicine;
                            }
                            $descriptionParts[] = $notes;
                            $medicineData['description'] = !empty($descriptionParts) ? implode(' | ', $descriptionParts) : $notes;
                        }
                        
                        $medicine = Medicine::create($medicineData);
                    }
                    
                    $lineGross = $quantity * $purchasePrice;

                    // Create purchase record
                    $purchaseData = [
                        'medicine_id' => $medicine->id,
                        'supplier_id' => $supplierId, // null for opening stock
                        'stock_type' => $stockType, // Always 'opening' for Excel imports
                        'category' => $category,
                        'quantity' => $quantity,
                        'purchase_price' => $purchasePrice,
                        'gross_total' => $lineGross,
                        'discount_type' => 'none',
                        'discount_value' => null,
                        'discount_amount' => 0,
                        'net_cost' => $lineGross,
                        'total_cost' => $lineGross,
                        'purchase_date' => $purchaseDate,
                        'batch_number' => $batchNumber ?: null,
                        'expiry_date' => $expiryDate ?: null,
                        'notes' => $notes ?: null,
                        'added_by' => Auth::id(),
                    ];
                    
                    $purchase = \App\Models\MedicinePurchase::create($purchaseData);
                    
                    // Update medicine stock
                    $medicine->stock_quantity += $quantity;
                    if (!$medicine->supplier_id && $supplierId) {
                        $medicine->supplier_id = $supplierId;
                    }
                    $medicine->save();
                    
                    // Create pharmacy transaction (inventory tracking)
                    PharmacyTransaction::create([
                        'medicine_id' => $medicine->id,
                        'transaction_type' => 'IN',
                        'batch_number' => $batchNumber ?: null,
                        'quantity' => $quantity,
                        'unit_price' => $purchasePrice,
                        'total_amount' => $quantity * $purchasePrice,
                        'created_by' => Auth::id(),
                        'transaction_date' => $purchaseDate,
                        'notes' => 'Bulk import from Excel - Invoice: ' . $purchase->invoice_number,
                    ]);
                    
                    if ($stockType === 'opening') {
                        $importedPurchases[] = $purchase;
                    }

                    $successCount++;
                    
                } catch (\Exception $e) {
                    $errorCount++;
                    $errorMsg = "Row {$rowNumber}: " . $e->getMessage();
                    $errors[] = $errorMsg;
                    \Log::error('Excel Import Error - Row ' . $rowNumber, [
                        'error' => $e->getMessage(),
                        'row_data' => $row,
                        'trace' => $e->getTraceAsString()
                    ]);
                }
            }

            if (!empty($importedPurchases)) {
                OpeningStockAccountingService::createBulkOpeningStockEntry(
                    $importedPurchases,
                    $importBatchRef,
                    $importFileName,
                    date('Y-m-d')
                );
            }
            
            DB::commit();
            
            $message = "✅ Successfully imported {$successCount} item(s)";
            if (!empty($importedPurchases)) {
                $message .= ' — 1 journal entry created for opening stock';
            }
            if ($errorCount > 0) {
                $message .= " with {$errorCount} error(s)";
                if (!empty($errors[0])) {
                    $message .= '. First error: ' . $errors[0];
                }
            }
            
            return redirect()->route('pharmacist.purchases')
                ->with('success', $message)
                ->with('import_errors', $errors);
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to process Excel file: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Net profit for a period using stored sale costs (SQL aggregates, no full table load).
     */
    private function calculateNetProfitForPeriod(Carbon $from, Carbon $to): float
    {
        $saleAgg = PharmacySale::whereBetween('sold_at', [$from, $to])
            ->selectRaw('COALESCE(SUM(total_amount), 0) as revenue, COALESCE(SUM(total_cost), 0) as cost')
            ->first();

        $returnAgg = PharmacyReturn::whereIn('pharmacy_sale_id', function ($q) use ($from, $to) {
            $q->select('id')
                ->from('pharmacy_sales')
                ->whereBetween('sold_at', [$from, $to]);
        })
            ->selectRaw('COALESCE(SUM(total_amount), 0) as amount, COALESCE(SUM(total_cost), 0) as cost')
            ->first();

        $revenue = (float) $saleAgg->revenue - (float) $returnAgg->amount;
        $cost = (float) $saleAgg->cost - (float) $returnAgg->cost;

        return $revenue - $cost;
    }

    /**
     * Attach return totals to sales using one preloaded returns collection (avoids N+1 queries).
     */
    private function attachReturnAggregatesToSales($sales, ?Collection $returns = null): void
    {
        if ($sales->isEmpty()) {
            return;
        }

        if ($returns === null) {
            $returns = PharmacyReturn::whereIn('pharmacy_sale_id', $sales->pluck('id'))->get();
        }

        $returnsBySale = $returns->groupBy('pharmacy_sale_id');

        foreach ($sales as $sale) {
            $saleReturns = $returnsBySale->get($sale->id, collect());
            $returnedQty = (int) $saleReturns->sum('quantity');
            $returnedAmount = (float) $saleReturns->sum('total_amount');
            $returnedCost = (float) $saleReturns->sum('total_cost');

            $sale->decorateReturnMetrics($returnedQty, $returnedAmount, $returnedCost);
        }
    }

    private function cashBankAccountsForPurchases()
    {
        return FinancialAccount::query()
            ->where('status', 'active')
            ->where('account_category', 'Asset')
            ->where(function ($query) {
                $query->where('account_type', 'Bank and Cash')
                    ->orWhereIn('account_type', ['Cash', 'Bank Account', 'Mobile Money', 'Credit Card', 'Other']);
            })
            ->orderBy('account_name')
            ->get();
    }

    private function purchasePaymentRules(string $stockType): array
    {
        if ($stockType !== 'purchased') {
            return [
                'payment_type' => 'nullable|in:cash,on_account',
                'financial_account_id' => 'nullable|exists:financial_accounts,id',
            ];
        }

        return [
            'payment_type' => 'required|in:cash,on_account',
            'financial_account_id' => 'required_if:payment_type,cash|nullable|exists:financial_accounts,id',
        ];
    }

    private function purchasePaymentAttributes(Request $request, string $stockType): array
    {
        if ($stockType !== 'purchased') {
            return [
                'payment_type' => null,
                'financial_account_id' => null,
            ];
        }

        $paymentType = $request->input('payment_type', 'on_account');

        return [
            'payment_type' => $paymentType,
            'financial_account_id' => $paymentType === 'cash' ? $request->input('financial_account_id') : null,
        ];
    }

    private function syncMedicinePurchaseAccounting(
        MedicinePurchase $purchase,
        string $stockType,
        string $paymentType = 'on_account',
        ?int $financialAccountId = null
    ): void {
        if ($stockType === 'opening') {
            $this->syncOpeningStockAccounting($purchase);

            return;
        }

        if ($stockType !== 'purchased' || empty($purchase->supplier_id)) {
            return;
        }

        $purchase = $purchase->fresh(['medicine', 'supplier']);

        if ($paymentType === 'cash') {
            \App\Services\MedicinePurchaseAccountingService::syncPurchaseJournalCash(
                $purchase,
                $financialAccountId
            );
        } else {
            \App\Services\MedicinePurchaseAccountingService::syncPurchaseJournalOnAccount($purchase);
        }
    }

    private function syncOpeningStockAccounting(MedicinePurchase $purchase): void
    {
        OpeningStockAccountingService::createOpeningStockEntry($purchase->fresh(['medicine']));
    }
}
