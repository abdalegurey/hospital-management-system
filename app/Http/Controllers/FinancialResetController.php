<?php

namespace App\Http\Controllers;

use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\AccountTransfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FinancialResetController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // Only Admin and Accountant can access
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            $userRole = $user->role ?? '';
            $hasSpatie = method_exists($user, 'hasRole');
            
            $isAdmin = in_array($userRole, ['Admin', 'admin'], true) || 
                      ($hasSpatie && $user->hasRole('Admin'));
            $isAccountant = in_array($userRole, ['Accountant', 'accountant'], true) || 
                           ($hasSpatie && $user->hasRole('Accountant'));
            
            if (!($isAdmin || $isAccountant)) {
                abort(403, 'Only Admin and Accountant can perform this action.');
            }
            return $next($request);
        });
    }

    /**
     * Show the reset confirmation page
     */
    public function index()
    {
        // Get statistics before reset
        $stats = [
            'financial_transactions' => FinancialTransaction::count(),
            'account_transfers' => AccountTransfer::count(),
            'total_accounts' => FinancialAccount::count(),
            'total_balance' => FinancialAccount::sum('current_balance'),
            'lab_test_payments' => DB::table('lab_test_payments')->count(),
            'admission_payments' => DB::table('admission_payments')->count(),
            'invoice_payments' => DB::table('invoice_payments')->count(),
            'pharmacy_sales' => DB::table('pharmacy_sales')->count(),
            'revenues' => DB::table('revenues')->count(),
        ];

        // Count transactions by source type
        $transactionsBySource = FinancialTransaction::select('source_type', DB::raw('count(*) as count'))
            ->groupBy('source_type')
            ->get()
            ->pluck('count', 'source_type');

        return view('financial-reset.index', compact(
            'stats',
            'transactionsBySource'
        ));
    }

    /**
     * Perform the reset operation
     */
    public function reset(Request $request)
    {
        $user = Auth::user();
        
        // Double-check authorization - Only Admin and Accountant
        $userRole = $user->role ?? '';
        $hasSpatie = method_exists($user, 'hasRole');
        
        $isAdmin = in_array($userRole, ['Admin', 'admin'], true) || 
                  ($hasSpatie && $user->hasRole('Admin'));
        $isAccountant = in_array($userRole, ['Accountant', 'accountant'], true) || 
                       ($hasSpatie && $user->hasRole('Accountant'));
        
        if (!($isAdmin || $isAccountant)) {
            abort(403, 'Only Admin and Accountant can perform this action.');
        }

        // Require confirmation text
        $validated = $request->validate([
            'confirmation_text' => 'required|string|in:DELETE_ALL_TRANSACTIONS',
        ], [
            'confirmation_text.required' => 'You must type the confirmation text to proceed.',
            'confirmation_text.in' => 'You must type exactly "DELETE_ALL_TRANSACTIONS" to confirm.',
        ]);

        try {
            DB::beginTransaction();

            // Log the action before deletion
            Log::warning('Financial Reset Initiated - All Transaction Data Deletion', [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_email' => $user->email,
                'role' => $user->role,
                'timestamp' => now()->toDateTimeString(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // Get counts before deletion for logging
            $stats = [
                'financial_transactions' => FinancialTransaction::count(),
                'account_transfers' => AccountTransfer::count(),
                'lab_test_payments' => DB::table('lab_test_payments')->count(),
                'admission_payments' => DB::table('admission_payments')->count(),
                'invoice_payments' => DB::table('invoice_payments')->count(),
                'pharmacy_sales' => DB::table('pharmacy_sales')->count(),
                'revenues' => DB::table('revenues')->count(),
                'accounts_count' => FinancialAccount::count(),
            ];

            // ============================================
            // 1. DELETE ALL PAYMENT TRANSACTION TABLES
            // ============================================

            // Lab Test Payments
            if (DB::getSchemaBuilder()->hasTable('lab_test_payments')) {
                DB::table('lab_test_payments')->delete();
            }

            // Admission Payments
            if (DB::getSchemaBuilder()->hasTable('admission_payments')) {
                DB::table('admission_payments')->delete();
            }

            // Invoice Payments (Pharmacy)
            if (DB::getSchemaBuilder()->hasTable('invoice_payments')) {
                DB::table('invoice_payments')->delete();
            }

            // Pharmacy Sales (walk-in, prescriptions, invoices)
            if (DB::getSchemaBuilder()->hasTable('pharmacy_sales')) {
                DB::table('pharmacy_sales')->delete();
            }

            // ============================================
            // 2. DELETE ALL FINANCIAL TRANSACTION LOGS
            // ============================================

            // Delete all financial transactions
            FinancialTransaction::query()->delete();

            // Delete all account transfers
            AccountTransfer::query()->delete();

            // Delete all revenue records
            if (DB::getSchemaBuilder()->hasTable('revenues')) {
                DB::table('revenues')->delete();
            }

            // ============================================
            // 3. RESET PAYMENT FIELDS IN MAIN TABLES
            // ============================================

            // Lab Requests - Reset payment fields
            if (DB::getSchemaBuilder()->hasTable('lab_requests')) {
                $labColumns = DB::getSchemaBuilder()->getColumnListing('lab_requests');
                $labUpdate = [];
                if (in_array('paid_amount', $labColumns)) $labUpdate['paid_amount'] = 0;
                if (in_array('payment_status', $labColumns)) $labUpdate['payment_status'] = 'Unpaid';
                if (in_array('payment_method', $labColumns)) $labUpdate['payment_method'] = null;
                if (in_array('payment_notes', $labColumns)) $labUpdate['payment_notes'] = null;
                if (in_array('paid_at', $labColumns)) $labUpdate['paid_at'] = null;
                if (in_array('payment_date', $labColumns)) $labUpdate['payment_date'] = null;
                if (in_array('payment_received_by', $labColumns)) $labUpdate['payment_received_by'] = null;
                if (in_array('financial_account_id', $labColumns)) $labUpdate['financial_account_id'] = null;
                if (!empty($labUpdate)) {
                    DB::table('lab_requests')->update($labUpdate);
                }
            }

            // Appointments - Reset payment fields
            if (DB::getSchemaBuilder()->hasTable('appointments')) {
                $apptColumns = DB::getSchemaBuilder()->getColumnListing('appointments');
                $apptUpdate = [];
                if (in_array('amount_paid', $apptColumns)) $apptUpdate['amount_paid'] = 0;
                if (in_array('payment_status', $apptColumns)) $apptUpdate['payment_status'] = 'Unpaid';
                if (in_array('payment_method', $apptColumns)) $apptUpdate['payment_method'] = null;
                if (in_array('payment_date', $apptColumns)) $apptUpdate['payment_date'] = null;
                if (in_array('payment_received_by', $apptColumns)) $apptUpdate['payment_received_by'] = null;
                if (in_array('financial_account_id', $apptColumns)) $apptUpdate['financial_account_id'] = null;
                if (!empty($apptUpdate)) {
                    DB::table('appointments')->update($apptUpdate);
                }
            }

            // Radiology Requests - Reset payment fields
            if (DB::getSchemaBuilder()->hasTable('radiology_requests')) {
                $radColumns = DB::getSchemaBuilder()->getColumnListing('radiology_requests');
                $radUpdate = [];
                if (in_array('amount_paid', $radColumns)) $radUpdate['amount_paid'] = 0;
                if (in_array('payment_status', $radColumns)) $radUpdate['payment_status'] = 'Unpaid';
                if (in_array('payment_method', $radColumns)) $radUpdate['payment_method'] = null;
                if (in_array('payment_date', $radColumns)) $radUpdate['payment_date'] = null;
                if (in_array('payment_received_by', $radColumns)) $radUpdate['payment_received_by'] = null;
                if (in_array('financial_account_id', $radColumns)) $radUpdate['financial_account_id'] = null;
                if (!empty($radUpdate)) {
                    DB::table('radiology_requests')->update($radUpdate);
                }
            }

            // Surgeries - Reset payment fields
            if (DB::getSchemaBuilder()->hasTable('surgeries')) {
                $surgColumns = DB::getSchemaBuilder()->getColumnListing('surgeries');
                $surgUpdate = [];
                if (in_array('amount_paid', $surgColumns)) $surgUpdate['amount_paid'] = 0;
                if (in_array('payment_status', $surgColumns)) $surgUpdate['payment_status'] = 'pending';
                if (in_array('payment_method', $surgColumns)) $surgUpdate['payment_method'] = null;
                if (in_array('payment_date', $surgColumns)) $surgUpdate['payment_date'] = null;
                if (in_array('payment_received_by', $surgColumns)) $surgUpdate['payment_received_by'] = null;
                if (in_array('financial_account_id', $surgColumns)) $surgUpdate['financial_account_id'] = null;
                if (in_array('discount', $surgColumns)) $surgUpdate['discount'] = 0;
                if (!empty($surgUpdate)) {
                    DB::table('surgeries')->update($surgUpdate);
                }
            }

            // Admissions - Reset payment fields
            if (DB::getSchemaBuilder()->hasTable('admissions')) {
                $admColumns = DB::getSchemaBuilder()->getColumnListing('admissions');
                $admUpdate = [];
                if (in_array('amount_paid', $admColumns)) $admUpdate['amount_paid'] = 0;
                if (in_array('payment_status', $admColumns)) $admUpdate['payment_status'] = 'Unpaid';
                if (in_array('payment_method', $admColumns)) $admUpdate['payment_method'] = null;
                if (in_array('payment_date', $admColumns)) $admUpdate['payment_date'] = null;
                if (in_array('payment_received_by', $admColumns)) $admUpdate['payment_received_by'] = null;
                if (in_array('financial_account_id', $admColumns)) $admUpdate['financial_account_id'] = null;
                if (!empty($admUpdate)) {
                    DB::table('admissions')->update($admUpdate);
                }
            }

            // Pharmacy Invoices - Reset payment status
            if (DB::getSchemaBuilder()->hasTable('pharmacy_invoices')) {
                $pharmColumns = DB::getSchemaBuilder()->getColumnListing('pharmacy_invoices');
                $pharmUpdate = [];
                if (in_array('amount_paid', $pharmColumns)) $pharmUpdate['amount_paid'] = 0;
                if (in_array('remaining_balance', $pharmColumns)) {
                    // Reset remaining_balance to grand_total
                    DB::table('pharmacy_invoices')->update([
                        'remaining_balance' => DB::raw('grand_total'),
                    ]);
                }
                if (in_array('payment_status', $pharmColumns)) $pharmUpdate['payment_status'] = 'unpaid';
                if (in_array('payment_method', $pharmColumns)) $pharmUpdate['payment_method'] = null;
                if (in_array('paid_at', $pharmColumns)) $pharmUpdate['paid_at'] = null;
                if (in_array('financial_account_id', $pharmColumns)) $pharmUpdate['financial_account_id'] = null;
                if (!empty($pharmUpdate)) {
                    DB::table('pharmacy_invoices')->update($pharmUpdate);
                }
            }

            // Prescriptions - Reset payment status if applicable
            if (DB::getSchemaBuilder()->hasTable('prescriptions')) {
                $presColumns = DB::getSchemaBuilder()->getColumnListing('prescriptions');
                $presUpdate = [];
                if (in_array('amount_paid', $presColumns)) $presUpdate['amount_paid'] = 0;
                if (in_array('payment_status', $presColumns)) $presUpdate['payment_status'] = 'Unpaid';
                if (in_array('payment_method', $presColumns)) $presUpdate['payment_method'] = null;
                if (in_array('payment_date', $presColumns)) $presUpdate['payment_date'] = null;
                if (in_array('payment_received_by', $presColumns)) $presUpdate['payment_received_by'] = null;
                if (in_array('financial_account_id', $presColumns)) $presUpdate['financial_account_id'] = null;
                if (!empty($presUpdate)) {
                    DB::table('prescriptions')->update($presUpdate);
                }
            }

            // ============================================
            // 4. RESET ALL ACCOUNT BALANCES TO ZERO
            // ============================================

            FinancialAccount::query()->update([
                'current_balance' => 0.00,
                'updated_by' => $user->id,
            ]);

            // ============================================
            // LOG SUCCESSFUL COMPLETION
            // ============================================

            Log::info('Financial Reset Completed - All Transaction Data Deleted', [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'stats' => $stats,
                'timestamp' => now()->toDateTimeString(),
            ]);

            DB::commit();

            $message = sprintf(
                "Successfully deleted all transaction data:\n" .
                "- %d Financial Transactions\n" .
                "- %d Account Transfers\n" .
                "- %d Lab Test Payments\n" .
                "- %d Admission Payments\n" .
                "- %d Invoice Payments\n" .
                "- %d Pharmacy Sales\n" .
                "- %d Revenue Records\n" .
                "- Reset %d Account Balances to Zero",
                $stats['financial_transactions'],
                $stats['account_transfers'],
                $stats['lab_test_payments'],
                $stats['admission_payments'],
                $stats['invoice_payments'],
                $stats['pharmacy_sales'],
                $stats['revenues'],
                $stats['accounts_count']
            );

            return redirect()->route('financial-reset.index')
                ->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();

            // Log the error
            Log::error('Financial Reset Failed', [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'timestamp' => now()->toDateTimeString(),
            ]);

            return redirect()->route('financial-reset.index')
                ->with('error', 'Failed to reset financial data: ' . $e->getMessage());
        }
    }
}

