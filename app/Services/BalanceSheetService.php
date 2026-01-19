<?php

namespace App\Services;

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\Asset;
use App\Models\Appointment;
use App\Models\LabRequest;
use App\Models\RadiologyRequest;
use App\Models\Surgery;
use App\Models\Admission;
use App\Models\PharmacyInvoice;
use App\Models\EmergencyBilling;
use App\Models\Medicine;
use App\Models\Supplier;
use App\Models\Expense;
use App\Models\PayableInvoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Balance Sheet Service
 * 
 * CRITICAL ACCOUNTING RULES:
 * 1. Assets = Liabilities + Equity (MANDATORY)
 * 2. Cash comes from Financial Accounts (real balances)
 * 3. Accounts Receivable = Outstanding balances (Total - Discount - Paid)
 * 4. Retained Earnings = Net Profit from Income Statement
 * 5. Owner Capital = Manual entries (separate from Retained Earnings)
 */
class BalanceSheetService
{
    /**
     * Generate complete Balance Sheet as of a specific date
     * 
     * @param Carbon $asOfDate
     * @return array
     * NOTE: This method does NOT throw when out of balance.
     *       It returns the imbalance so the UI can show data + warning.
     */
    public function generateBalanceSheet(Carbon $asOfDate): array
    {
        $asOfDateTime = $asOfDate->copy()->endOfDay();
        
        // ============================================
        // ASSETS SECTION
        // ============================================
        $assets = $this->calculateAssets($asOfDateTime);
        
        // ============================================
        // LIABILITIES SECTION
        // ============================================
        $liabilities = $this->calculateLiabilities($asOfDateTime);
        
        // ============================================
        // EQUITY SECTION
        // ============================================
        $equity = $this->calculateEquity($asOfDateTime);
        
        // ============================================
        // VALIDATION: Assets = Liabilities + Equity
        // ============================================
        $totalAssets = $assets['total'];
        $totalLiabilities = $liabilities['total'];
        $totalEquity = $equity['total'];
        $liabilitiesPlusEquity = $totalLiabilities + $totalEquity;
        
        $balanceCheck = abs($totalAssets - $liabilitiesPlusEquity);
        $isBalanced = $balanceCheck < 0.01; // Allow small rounding differences
        
        return [
            'as_of_date' => $asOfDate->format('Y-m-d'),
            'as_of_datetime' => $asOfDateTime,
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'balance_check' => $balanceCheck,
            'is_balanced' => $isBalanced,
            'equation' => [
                'assets' => $totalAssets,
                'liabilities' => $totalLiabilities,
                'equity' => $totalEquity,
                'liabilities_plus_equity' => $liabilitiesPlusEquity,
            ],
        ];
    }
    
    /**
     * Calculate all Assets
     */
    private function calculateAssets(Carbon $asOfDateTime): array
    {
        // A) CURRENT ASSETS
        
        // 1. Cash and Cash Equivalents (from Financial Accounts - REAL balances)
        $cashData = $this->calculateCashAndEquivalents();
        $totalCashEquivalents = $cashData['total'];
        
        // 2. Accounts Receivable (Outstanding patient debts)
        $accountsReceivableData = $this->calculateAccountsReceivable($asOfDateTime);
        $totalAccountsReceivable = $accountsReceivableData['total'];
        
        // 3. Inventory Assets (Pharmacy stock at purchase price)
        $inventoryValue = $this->calculateInventoryValue();
        
        // Total Current Assets
        $totalCurrentAssets = $totalCashEquivalents + $totalAccountsReceivable + $inventoryValue;
        
        // B) NON-CURRENT ASSETS (Fixed Assets)
        $fixedAssetsData = $this->calculateFixedAssets($asOfDateTime);
        $totalFixedAssets = $fixedAssetsData['net_value'];
        
        // TOTAL ASSETS
        $totalAssets = $totalCurrentAssets + $totalFixedAssets;
        
        return [
            'current_assets' => [
                'cash' => $cashData,
                'accounts_receivable' => $accountsReceivableData,
                'inventory' => [
                    'value' => $inventoryValue,
                ],
                'total' => $totalCurrentAssets,
            ],
            'fixed_assets' => $fixedAssetsData,
            'total' => $totalAssets,
        ];
    }
    
    /**
     * Calculate Cash and Cash Equivalents from Financial Accounts
     * CRITICAL: Must reflect REAL account balances
     * Includes ALL active financial accounts regardless of type
     * 
     * Balance calculation: Uses current_balance field which should be maintained
     * by the system through credit/debit operations on FinancialTransaction records
     */
    private function calculateCashAndEquivalents(): array
    {
        // Get ALL active financial accounts - CRITICAL: Include ALL active accounts
        $allActiveAccounts = FinancialAccount::where('status', 'active')
            ->orderBy('account_type')
            ->orderBy('account_name')
            ->get();
        
        // Normalize account type for comparison (case-insensitive, handle spaces/underscores)
        $normalizeType = function($type) {
            if (empty($type)) return '';
            return strtolower(str_replace([' ', '_', '-'], '', trim($type)));
        };
        
        // Group accounts by type for display
        $cashAccounts = $allActiveAccounts->filter(function($account) use ($normalizeType) {
            $type = $normalizeType($account->account_type ?? '');
            return in_array($type, ['cash', 'c', 'physicalcash', 'physical']);
        });
        
        $bankAccounts = $allActiveAccounts->filter(function($account) use ($normalizeType) {
            $type = $normalizeType($account->account_type ?? '');
            return in_array($type, ['bank', 'bankaccount', 'checking', 'savings', 'current', 'currentaccount']);
        });
        
        // Mobile Money Accounts - handle various formats (case-insensitive, handles spaces)
        $mobileAccounts = $allActiveAccounts->filter(function($account) use ($normalizeType) {
            $type = $normalizeType($account->account_type ?? '');
            return in_array($type, [
                'mobile', 
                'mobilemoney', 
                'mobile_money',
                'evc', 
                'sahal',
                'ewallet',
                'ewallet',
                'digitalwallet',
                'mobilewallet',
                'mobiledigital',
            ]) || str_contains($type, 'mobile');
        });
        
        // Other accounts (any account type not categorized above)
        // CRITICAL: This ensures NO account is excluded
        $otherAccounts = $allActiveAccounts->filter(function($account) use ($cashAccounts, $bankAccounts, $mobileAccounts) {
            $accountId = $account->id;
            return !$cashAccounts->contains('id', $accountId) 
                && !$bankAccounts->contains('id', $accountId) 
                && !$mobileAccounts->contains('id', $accountId);
        });
        
        // Calculate totals - ensure we handle NULL balances as 0
        $cashTotal = $cashAccounts->sum(function($account) {
            return (float)($account->current_balance ?? 0);
        });
        
        $bankTotal = $bankAccounts->sum(function($account) {
            return (float)($account->current_balance ?? 0);
        });
        
        $mobileTotal = $mobileAccounts->sum(function($account) {
            return (float)($account->current_balance ?? 0);
        });
        
        $otherTotal = $otherAccounts->sum(function($account) {
            return (float)($account->current_balance ?? 0);
        });
        
        // TOTAL = Sum of ALL active accounts (MANDATORY)
        // This ensures balance sheet includes all money in the system
        $total = $cashTotal + $bankTotal + $mobileTotal + $otherTotal;
        
        return [
            'cash_accounts' => $cashAccounts->values(),
            'cash_total' => $cashTotal,
            'bank_accounts' => $bankAccounts->values(),
            'bank_total' => $bankTotal,
            'mobile_accounts' => $mobileAccounts->values(),
            'mobile_total' => $mobileTotal,
            'other_accounts' => $otherAccounts->values(),
            'other_total' => $otherTotal,
            'total' => $total,
            'all_accounts' => $allActiveAccounts, // For debugging/reference
        ];
    }
    
    /**
     * Calculate Accounts Receivable
     * CRITICAL: Outstanding balances = (Total - Discount) - Paid
     * Discounts MUST reduce receivables
     * Paid amounts MUST reduce receivables
     * Status = Paid means Receivable = 0
     */
    private function calculateAccountsReceivable(Carbon $asOfDateTime): array
    {
        $breakdown = [];
        $total = 0;
        
        // Appointments
        $appointmentsAR = Appointment::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->get()
            ->sum(function($appointment) {
                $fee = $appointment->consultation_fee ?? 0;
                if ($fee == 0 && $appointment->doctor) {
                    $fee = $appointment->doctor->consultation_fee ?? 0;
                }
                $discount = $appointment->discount ?? 0;
                $paid = $appointment->amount_paid ?? 0;
                $amountAfterDiscount = max(0, $fee - $discount);
                $receivable = max(0, $amountAfterDiscount - $paid);
                
                // CRITICAL: If status is Paid, receivable MUST be 0
                if ($appointment->payment_status === 'Paid') {
                    return 0;
                }
                
                return $receivable;
            });
        $breakdown['appointments'] = $appointmentsAR;
        $total += $appointmentsAR;
        
        // Lab Requests
        // CRITICAL: Include approved lab requests even if unpaid - they are debts until paid (matches PatientDebtService)
        $labRequestsAR = LabRequest::where(function($q) {
                // Include unpaid/partial/pending payment OR approved (approved requests are debts even if unpaid)
                $q->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment', 'Unpaid Allowed'])
                  ->orWhere('approval_status', 'Approved');
            })
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->get()
            ->sum(function($labRequest) {
                // CRITICAL: Calculate balance correctly including discounts (matches PatientDebtService)
                $totalAmount = (float)($labRequest->total_amount ?? 0);
                
                // If total_amount is 0 but lab request is approved, try to calculate from tests
                // NOTE: tests is an accessor, not a relationship, so we access it directly
                if ($totalAmount <= 0 && ($labRequest->approval_status ?? 'Pending Approval') === 'Approved') {
                    // Use the tests accessor (getTestsAttribute) which calls testDetails()
                    $tests = $labRequest->tests; // This uses the accessor
                    if ($tests && $tests->count() > 0) {
                        $totalAmount = (float)$tests->sum('price');
                    }
                }
                
                $discount = (float)($labRequest->discount ?? 0);
                $paid = (float)($labRequest->paid_amount ?? 0);
                
                // Calculate amount after discount
                $amountAfterDiscount = max(0, $totalAmount - $discount);
                // Balance = amount after discount - paid amount
                $receivable = max(0, $amountAfterDiscount - $paid);
                
                // CRITICAL: If status is Paid, receivable MUST be 0
                if ($labRequest->payment_status === 'Paid') {
                    return 0;
                }
                
                // Skip if balance is 0 or less (fully paid)
                if ($receivable <= 0.01) {
                    return 0;
                }
                
                return $receivable;
            });
        $breakdown['lab_requests'] = $labRequestsAR;
        $total += $labRequestsAR;
        
        // Radiology Requests
        $radiologyRequestsAR = RadiologyRequest::whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->get()
            ->sum(function($radiologyRequest) {
                $totalAmount = $radiologyRequest->total_amount ?? 0;
                $discount = $radiologyRequest->discount ?? 0;
                $paid = $radiologyRequest->amount_paid ?? 0;
                $amountAfterDiscount = max(0, $totalAmount - $discount);
                $receivable = max(0, $amountAfterDiscount - $paid);
                
                // CRITICAL: If status is Paid, receivable MUST be 0
                if ($radiologyRequest->payment_status === 'Paid') {
                    return 0;
                }
                
                return $receivable;
            });
        $breakdown['radiology_requests'] = $radiologyRequestsAR;
        $total += $radiologyRequestsAR;
        
        // Surgeries
        $surgeriesAR = Surgery::whereIn('payment_status', ['pending', 'partial', 'Unpaid', 'Partial'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->get()
            ->sum(function($surgery) {
                $cost = $surgery->surgery_cost ?? $surgery->price ?? 0;
                $discount = $surgery->discount ?? 0;
                $paid = $surgery->amount_paid ?? 0;
                $amountAfterDiscount = max(0, $cost - $discount);
                $receivable = max(0, $amountAfterDiscount - $paid);
                
                // CRITICAL: If status is Paid, receivable MUST be 0
                if (in_array($surgery->payment_status, ['paid', 'Paid'])) {
                    return 0;
                }
                
                return $receivable;
            });
        $breakdown['surgeries'] = $surgeriesAR;
        $total += $surgeriesAR;
        
        // Admissions
        // CRITICAL: Calculate dynamically based on ward per day * total days + equipment costs
        // Include: Unpaid, Partial, Pending Payment, AND active admissions with outstanding balances
        $admissionsAR = Admission::where(function($query) {
                $query->whereIn('payment_status', ['Unpaid', 'Partial', 'Pending Payment'])
                      // Also include active admissions (not discharged) that might have outstanding balances
                      ->orWhere(function($q) {
                          $q->whereNotIn('status', ['Discharged', 'Early Discharge', 'Cancelled'])
                            ->where(function($subQ) {
                                // Include if amount_paid is null, 0, or less than total_amount
                                $subQ->whereNull('amount_paid')
                                     ->orWhere('amount_paid', 0)
                                     ->orWhereRaw('COALESCE(amount_paid, 0) < COALESCE(total_amount, 0)');
                            });
                      });
            })
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->with(['ward', 'equipmentUsages'])
            ->get()
            ->sum(function($admission) use ($asOfDateTime) {
                // CRITICAL: If status is Paid, receivable MUST be 0
                if ($admission->payment_status === 'Paid') {
                    return 0;
                }
                
                // Use AdmissionBillingService to calculate bill accurately
                // This ensures consistent calculation with admissions listing and patient debts
                try {
                    $billingService = app(\App\Services\AdmissionBillingService::class);
                    $billing = $billingService->calculateBill($admission);
                    
                    // Calculate receivable: total amount after discount - amount paid
                    $totalAmount = (float)($billing['total_amount'] ?? 0);
                    $paid = (float)($billing['amount_paid'] ?? 0);
                    $receivable = max(0, $totalAmount - $paid);
                    
                    return $receivable;
                } catch (\Exception $e) {
                    // Fallback to manual calculation if billing service fails
                    // Calculate days: from admission_date to discharge_date (if discharged) or to asOfDateTime (if still active)
                    $endDate = $admission->discharge_date ?? $admission->expected_discharge_date ?? $asOfDateTime;
                    if ($endDate instanceof \Carbon\Carbon) {
                        $endDate = $endDate->copy();
                    } else {
                        $endDate = \Carbon\Carbon::parse($endDate);
                    }
                    
                    $startDate = $admission->admission_date ?? $admission->created_at;
                    if ($startDate instanceof \Carbon\Carbon) {
                        $startDate = $startDate->copy()->startOfDay();
                    } else {
                        $startDate = \Carbon\Carbon::parse($startDate)->startOfDay();
                    }
                    
                    $endDate = $endDate->copy()->startOfDay();
                    
                    // Calculate days (nights stayed) - NO +1: Jan 13 to Jan 17 = 4 days
                    $days = max(1, $startDate->diffInDays($endDate));
                    
                    // Get ward price per day
                    $pricePerDay = 0;
                    if ($admission->ward && $admission->ward->price_per_day) {
                        $pricePerDay = (float)$admission->ward->price_per_day;
                    } elseif ($admission->nightly_rate) {
                        $pricePerDay = (float)$admission->nightly_rate;
                    }
                    
                    // Calculate ward total: days * price per day
                    $wardTotal = $days * $pricePerDay;
                    
                    // Recalculate equipment costs based on actual days (not stored total_cost)
                    $equipmentTotal = 0;
                    $admission->load('equipmentUsages.equipment');
                    foreach ($admission->equipmentUsages as $usage) {
                        $equipment = $usage->equipment;
                        if ($equipment) {
                            if ($usage->usage_type === 'per_day') {
                                $equipmentTotal += $equipment->rental_price * $days;
                            } else {
                                $equipmentTotal += $equipment->rental_price * ($days * 24);
                            }
                        }
                    }
                    
                    // Calculate total amount: ward total + equipment total
                    $totalAmount = $wardTotal + $equipmentTotal;
                    
                    // Apply discount
                    $discount = (float)($admission->discount ?? 0);
                    $amountAfterDiscount = max(0, $totalAmount - $discount);
                    
                    // Calculate receivable: amount after discount - amount paid
                    $paid = (float)($admission->amount_paid ?? 0);
                    $receivable = max(0, $amountAfterDiscount - $paid);
                    
                    return $receivable;
                }
            });
        $breakdown['admissions'] = $admissionsAR;
        $total += $admissionsAR;
        
        // Pharmacy Invoices
        $pharmacyAR = PharmacyInvoice::whereIn('payment_status', ['unpaid', 'partially_paid'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->sum('balance');
        $breakdown['pharmacy'] = $pharmacyAR;
        $total += $pharmacyAR;
        
        // Emergency Billings
        $emergencyAR = EmergencyBilling::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->whereDate('created_at', '<=', $asOfDateTime)
            ->get()
            ->sum(function($emergency) {
                $totalAmount = $emergency->total_amount ?? 0;
                $discount = $emergency->discount ?? 0;
                $paid = $emergency->amount_paid ?? 0;
                $amountAfterDiscount = max(0, $totalAmount - $discount);
                $receivable = max(0, $amountAfterDiscount - $paid);
                
                // CRITICAL: If status is Paid, receivable MUST be 0
                if ($emergency->payment_status === 'Paid') {
                    return 0;
                }
                
                return $receivable;
            });
        $breakdown['emergency'] = $emergencyAR;
        $total += $emergencyAR;
        
        return [
            'breakdown' => $breakdown,
            'total' => $total,
        ];
    }
    
    /**
     * Calculate Inventory Value using selected valuation method
     * Supports: FIFO, LIFO, Weighted Average Cost, Specific Identification
     */
    private function calculateInventoryValue(): float
    {
        $valuationService = new \App\Services\InventoryValuationService();
        return $valuationService->calculateInventoryValue();
    }
    
    /**
     * Calculate Fixed Assets (from Assets Management module)
     * Includes BOTH opening assets and purchased assets
     */
    private function calculateFixedAssets(Carbon $asOfDateTime): array
    {
        // Get ALL active assets (both opening_asset and purchased_asset)
        $fixedAssets = Asset::where('status', Asset::STATUS_ACTIVE)->get();
        
        // Calculate total cost (includes both opening and purchased assets)
        $cost = $fixedAssets->sum(function ($asset) {
            return (float)($asset->purchase_cost ?? 0);
        });
        
        // Calculate accumulated depreciation for all assets
        $accumulatedDepreciation = $fixedAssets->sum(function ($asset) use ($asOfDateTime) {
            return $asset->getAccumulatedDepreciation($asOfDateTime);
        });
        
        $netValue = max(0, $cost - $accumulatedDepreciation);
        
        // Separate breakdown for opening vs purchased assets
        $openingAssets = $fixedAssets->filter(function($asset) {
            return $asset->asset_type === Asset::ASSET_TYPE_OPENING || $asset->asset_type === 'opening_asset';
        });
        $purchasedAssets = $fixedAssets->filter(function($asset) {
            return $asset->asset_type === Asset::ASSET_TYPE_PURCHASED || $asset->asset_type === 'purchased_asset';
        });
        
        $openingCost = $openingAssets->sum(function ($asset) {
            return (float)($asset->purchase_cost ?? 0);
        });
        $purchasedCost = $purchasedAssets->sum(function ($asset) {
            return (float)($asset->purchase_cost ?? 0);
        });
        
        $openingDepreciation = $openingAssets->sum(function ($asset) use ($asOfDateTime) {
            return $asset->getAccumulatedDepreciation($asOfDateTime);
        });
        $purchasedDepreciation = $purchasedAssets->sum(function ($asset) use ($asOfDateTime) {
            return $asset->getAccumulatedDepreciation($asOfDateTime);
        });
        
        return [
            'cost' => $cost,
            'opening_cost' => $openingCost,
            'purchased_cost' => $purchasedCost,
            'accumulated_depreciation' => $accumulatedDepreciation,
            'opening_depreciation' => $openingDepreciation,
            'purchased_depreciation' => $purchasedDepreciation,
            'net_value' => $netValue,
            'total' => $netValue,
        ];
    }
    
    /**
     * Calculate all Liabilities
     */
    private function calculateLiabilities(Carbon $asOfDateTime): array
    {
        // A) CURRENT LIABILITIES
        
        // 1. Accounts Payable (Supplier Payables + Payable Invoices)
        $supplierPayablesBreakdown = [];
        $payableInvoicesBreakdown = [];
        $totalAccountsPayable = 0;
        
        // A) Supplier Payables (from Supplier model)
        $suppliers = Supplier::where('status', 'active')->get();
        foreach ($suppliers as $supplier) {
            $supplier->updateBalance(); // Ensure balance is current
            $balance = (float)($supplier->total_balance ?? 0);
            if ($balance > 0) {
                $supplierPayablesBreakdown[] = [
                    'supplier' => $supplier->name ?? $supplier->company_name,
                    'amount' => $balance,
                    'type' => 'supplier',
                ];
                $totalAccountsPayable += $balance;
            }
        }
        
        // B) Payable Invoices (from PayableInvoice model)
        if (\Schema::hasTable('payable_invoices')) {
            $payableInvoices = PayableInvoice::whereIn('payment_status', ['Unpaid', 'Partial'])
                ->whereDate('invoice_date', '<=', $asOfDateTime)
                ->get();
            
            foreach ($payableInvoices as $invoice) {
                $balance = (float)($invoice->remaining_balance ?? $invoice->total_amount - $invoice->amount_paid);
                if ($balance > 0) {
                    $payableInvoicesBreakdown[] = [
                        'supplier' => $invoice->company_supplier_name ?? 'Unknown Supplier',
                        'invoice_number' => $invoice->invoice_number,
                        'amount' => $balance,
                        'type' => 'payable_invoice',
                    ];
                    $totalAccountsPayable += $balance;
                }
            }
        }
        
        // Combine both breakdowns
        $allAccountsPayableBreakdown = array_merge($supplierPayablesBreakdown, $payableInvoicesBreakdown);
        
        $totalCurrentLiabilities = $totalAccountsPayable;
        
        // B) LONG-TERM LIABILITIES
        $longTermLiabilities = 0; // Loans, etc. (if implemented)
        
        // TOTAL LIABILITIES
        $totalLiabilities = $totalCurrentLiabilities + $longTermLiabilities;
        
        return [
            'current_liabilities' => [
                'accounts_payable' => [
                    'breakdown' => $allAccountsPayableBreakdown,
                    'supplier_breakdown' => $supplierPayablesBreakdown,
                    'payable_invoices_breakdown' => $payableInvoicesBreakdown,
                    'total' => $totalAccountsPayable,
                ],
                'total' => $totalCurrentLiabilities,
            ],
            'long_term_liabilities' => [
                'total' => $longTermLiabilities,
            ],
            'total' => $totalLiabilities,
        ];
    }
    
    /**
     * Calculate Equity
     * CRITICAL: Retained Earnings = Net Profit from Income Statement
     * Owner Capital = Manual entries (separate tracking)
     */
    private function calculateEquity(Carbon $asOfDateTime): array
    {
        // Get Net Profit calculation with revenue and expenses breakdown
        $netProfitData = $this->calculateNetProfit($asOfDateTime);
        
        // Retained Earnings = Net Profit
        $retainedEarnings = $netProfitData['net_profit'];
        
        // Owner Capital (manual entries - if tracked separately)
        // TODO: Add Owner Capital tracking table/model if needed
        $ownerCapital = 0;
        
        // TOTAL EQUITY
        $totalEquity = $ownerCapital + $retainedEarnings;
        
        return [
            'owner_capital' => $ownerCapital,
            'retained_earnings' => [
                'total_revenue' => $netProfitData['total_revenue'],
                'total_expenses' => $netProfitData['total_expenses'],
                'net_profit' => $netProfitData['net_profit'],
                'net_earnings' => $retainedEarnings, // Alias for compatibility
                'total' => $retainedEarnings,
            ],
            'total' => $totalEquity,
        ];
    }
    
    /**
     * Calculate Net Profit (for Retained Earnings)
     * Net Profit = Total Revenue - Total Expenses
     * 
     * CRITICAL: This must match Income Statement calculation
     * NOTE: Accumulated depreciation is already reflected in asset values,
     * so we include it as an expense to properly calculate Retained Earnings.
     * This ensures: Assets (net) + Retained Earnings = Original Capital + Revenue - Expenses
     * 
     * @return array ['total_revenue' => float, 'total_expenses' => float, 'net_profit' => float]
     */
    private function calculateNetProfit(Carbon $asOfDateTime): array
    {
        // Total Revenue (from Financial Transactions - income type)
        // This includes all patient payments, pharmacy sales, etc.
        // CRITICAL: Only count completed transactions (not reversed)
        $totalRevenue = FinancialTransaction::where('transaction_type', 'income')
            ->where('status', 'completed')
            ->where('status', '!=', 'reversed')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->sum('amount');
        
        // CRITICAL: Calculate Cost of Sales (Cost of Goods Sold)
        // This must match Income Statement calculation to ensure Retained Earnings = Net Income
        // Cost of Sales = Cost of inventory items sold (using selected valuation method)
        $costOfSales = 0;
        if (Schema::hasTable('pharmacy_sales')) {
            // Get all sales up to asOfDateTime
            $sales = \App\Models\PharmacySale::with('medicine')
                ->whereDate('sold_at', '<=', $asOfDateTime)
                ->orWhereDate('created_at', '<=', $asOfDateTime)
                ->get();
            
            // Calculate cost for each sale using the selected valuation method (matching Income Statement)
            foreach ($sales as $sale) {
                $saleCost = 0;
                
                if ($sale->quantity > 0 && $sale->medicine) {
                    // Use the selected valuation method for accurate cost
                    try {
                        $costResult = \App\Services\InventoryCostService::calculateCost(
                            $sale->medicine,
                            $sale->quantity,
                            $sale->sold_at ?? now()
                        );
                        $saleCost = $costResult['total_cost'];
                    } catch (\Exception $e) {
                        \Log::error('Cost calculation failed for sale ' . $sale->id . ' in Balance Sheet: ' . $e->getMessage());
                        // Fallback to stored values
                        if ($sale->total_cost !== null && $sale->total_cost > 0) {
                            $saleCost = (float)$sale->total_cost;
                        } elseif ($sale->purchase_price !== null && $sale->purchase_price > 0 && $sale->quantity > 0) {
                            $saleCost = (float)($sale->purchase_price * $sale->quantity);
                        }
                    }
                } elseif ($sale->total_cost !== null && $sale->total_cost > 0) {
                    // Fallback: Use stored total_cost if medicine not available
                    $saleCost = (float)$sale->total_cost;
                } elseif ($sale->purchase_price !== null && $sale->purchase_price > 0 && $sale->quantity > 0) {
                    // Fallback: Use sale's purchase_price if available
                    $saleCost = (float)($sale->purchase_price * $sale->quantity);
                }
                
                $costOfSales += $saleCost;
            }
            
            // Subtract cost of returned items (returns reduce Cost of Sales)
            if (Schema::hasTable('pharmacy_returns')) {
                $returns = \App\Models\PharmacyReturn::with('sale')
                    ->whereDate('returned_at', '<=', $asOfDateTime)
                    ->orWhereDate('created_at', '<=', $asOfDateTime)
                    ->get();
                
                foreach ($returns as $return) {
                    $returnCost = 0;
                    
                    // Use the selected valuation method to calculate return cost (matching Income Statement)
                    if ($return->sale && $return->sale->medicine_id && $return->sale->medicine && $return->quantity > 0) {
                        try {
                            $costResult = \App\Services\InventoryCostService::calculateCost(
                                $return->sale->medicine,
                                $return->quantity,
                                $return->sale->sold_at ?? $return->returned_at ?? now()
                            );
                            $returnCost = $costResult['total_cost'];
                        } catch (\Exception $e) {
                            \Log::error('Cost calculation failed for return ' . $return->id . ' in Balance Sheet: ' . $e->getMessage());
                            // Fallback to stored values
                            if ($return->total_cost !== null && $return->total_cost > 0) {
                                $returnCost = (float)$return->total_cost;
                            } elseif ($return->purchase_price && $return->quantity) {
                                $returnCost = $return->purchase_price * $return->quantity;
                            } elseif ($return->sale && $return->sale->purchase_price && $return->quantity) {
                                $returnCost = $return->sale->purchase_price * $return->quantity;
                            }
                        }
                    } elseif ($return->total_cost !== null && $return->total_cost > 0) {
                        $returnCost = (float)$return->total_cost;
                    } elseif ($return->purchase_price && $return->quantity) {
                        $returnCost = $return->purchase_price * $return->quantity;
                    }
                    
                    $costOfSales -= $returnCost;
                }
            }
            
            // Ensure Cost of Sales is never negative
            $costOfSales = max(0, $costOfSales);
        }
        
        // Total Expenses (from Financial Transactions - expense type)
        // CRITICAL: Exclude liability_payment transactions (they reduce liabilities, not expenses)
        // CRITICAL: Only count completed transactions (not reversed)
        // CRITICAL: Only count approved expenses (pending/rejected expenses don't affect financial accounts)
        $totalExpenses = FinancialTransaction::where('transaction_type', 'expense')
            ->where('status', 'completed')
            ->where('status', '!=', 'reversed')
            ->whereDate('transaction_date', '<=', $asOfDateTime)
            ->sum('amount');
        
        // DEBUG: Log the calculation for troubleshooting
        \Log::info('Balance Sheet Net Profit Calculation', [
            'as_of_date' => $asOfDateTime->format('Y-m-d'),
            'total_revenue' => $totalRevenue,
            'cost_of_sales' => $costOfSales,
            'total_expenses_before_depreciation' => $totalExpenses,
        ]);
        
        // CRITICAL: Check for approved Expense records that don't have corresponding FinancialTransaction
        // This handles edge cases where expense was approved but transaction wasn't created
        // NOTE: We DON'T double-count - if an expense has a FinancialTransaction, it's already counted above
        if (Schema::hasTable('expenses')) {
            // Get approved expenses
            $approvedExpenses = Expense::where('status', 'approved')
                ->whereDate('expense_date', '<=', $asOfDateTime)
                ->get();
            
            // Check each approved expense to see if it has a transaction
            foreach ($approvedExpenses as $expense) {
                $hasTransaction = FinancialTransaction::where('source_type', Expense::class)
                    ->where('source_id', $expense->id)
                    ->where('transaction_type', 'expense')
                    ->where('status', 'completed')
                    ->where('status', '!=', 'reversed')
                    ->whereDate('transaction_date', '<=', $asOfDateTime)
                    ->exists();
                
                // Only add if no transaction exists (edge case - expense approved but transaction missing)
                if (!$hasTransaction) {
                    $totalExpenses += $expense->amount;
                }
            }
        }
        
        // CRITICAL: Add Accumulated Depreciation as expense for Retained Earnings calculation
        // This ensures that depreciation reduces Retained Earnings, matching the reduction in asset value
        // Formula: Retained Earnings = Revenue - Cost of Sales - Expenses (including depreciation)
        $accumulatedDepreciation = 0;
        if (Schema::hasTable('assets')) {
            $fixedAssets = Asset::where('status', Asset::STATUS_ACTIVE)->get();
            $accumulatedDepreciation = $fixedAssets->sum(function ($asset) use ($asOfDateTime) {
                return $asset->getAccumulatedDepreciation($asOfDateTime);
            });
        }
        $totalExpenses += $accumulatedDepreciation;
        
        // Net Profit = Revenue - Cost of Sales - Expenses (including depreciation)
        // This matches Income Statement: Net Income = Revenue - Cost of Sales - Expenses
        $netProfit = $totalRevenue - $costOfSales - $totalExpenses;
        
        return [
            'total_revenue' => $totalRevenue,
            'cost_of_sales' => $costOfSales,
            'total_expenses' => $totalExpenses,
            'net_profit' => $netProfit,
            'accumulated_depreciation' => $accumulatedDepreciation, // For debugging
        ];
    }
}

