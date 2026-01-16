<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\FinancialAccount;
use App\Services\FinancialTransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AssetController extends Controller
{
    public function __construct()
    {
        // Only Admin & Accountant can manage assets
        $this->middleware(function ($request, $next) {
            $role = strtolower(Auth::user()->role ?? '');
            if (!in_array($role, ['admin', 'accountant'])) {
                abort(403, 'Access denied. Only Admin and Accountant can manage assets.');
            }
            return $next($request);
        });
    }

    public function index()
    {
        $assets = Asset::with(['financialAccount', 'creator'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('accounting.assets.index', compact('assets'));
    }

    public function create()
    {
        $accounts = FinancialAccount::where('status', 'active')->orderBy('account_name')->get();
        $categories = ['Building', 'Medical Equipment', 'Furniture', 'Vehicle', 'IT', 'Other'];

        return view('accounting.assets.create', compact('accounts', 'categories'));
    }

    public function store(Request $request, FinancialTransactionService $txService)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'purchase_date' => 'required|date',
            'purchase_cost' => 'required|numeric|min:0',
            'useful_life_years' => 'required|integer|min:1|max:100',
            'depreciation_method' => 'nullable|in:straight_line',
            'salvage_value' => 'nullable|numeric|min:0',
            'status' => 'required|in:active,disposed',
            'notes' => 'nullable|string',
            'financial_account_id' => 'nullable|exists:financial_accounts,id',
        ]);

        return DB::transaction(function () use ($validated, $txService) {
            $userId = Auth::id();

            $asset = Asset::create([
                'name' => $validated['name'],
                'category' => $validated['category'],
                'purchase_date' => $validated['purchase_date'],
                'purchase_cost' => $validated['purchase_cost'],
                'useful_life_years' => $validated['useful_life_years'],
                'depreciation_method' => $validated['depreciation_method'] ?? 'straight_line',
                'salvage_value' => $validated['salvage_value'] ?? null,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'financial_account_id' => $validated['financial_account_id'] ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            // Log creation
            AuditLog::log('asset_created', $asset, null, $asset->toArray());

            // Accounting rule: Asset purchase reduces cash/bank OR increases liability
            if (!empty($validated['financial_account_id']) && $validated['purchase_cost'] > 0) {
                $account = FinancialAccount::where('id', $validated['financial_account_id'])
                    ->where('status', 'active')
                    ->first();

                if ($account) {
                    $txService->recordExpense(
                        account: $account,
                        amount: (float)$validated['purchase_cost'],
                        sourceType: Asset::class,
                        sourceId: $asset->id,
                        description: "Asset Purchase: {$asset->name}",
                        notes: "Category: {$asset->category}"
                    );
                }
            }

            return redirect()->route('accounting.assets.index')
                ->with('success', 'Asset created successfully.');
        });
    }

    public function show(Asset $asset)
    {
        $asset->load('financialAccount', 'creator');

        return view('accounting.assets.show', compact('asset'));
    }

    public function edit(Asset $asset)
    {
        $accounts = FinancialAccount::where('status', 'active')->orderBy('account_name')->get();
        $categories = ['Building', 'Medical Equipment', 'Furniture', 'Vehicle', 'IT', 'Other'];

        return view('accounting.assets.edit', compact('asset', 'accounts', 'categories'));
    }

    public function update(Request $request, Asset $asset)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'purchase_date' => 'required|date',
            'purchase_cost' => 'required|numeric|min:0',
            'useful_life_years' => 'required|integer|min:1|max:100',
            'depreciation_method' => 'nullable|in:straight_line',
            'salvage_value' => 'nullable|numeric|min:0',
            'status' => 'required|in:active,disposed',
            'notes' => 'nullable|string',
            'financial_account_id' => 'nullable|exists:financial_accounts,id',
        ]);

        $oldValues = $asset->getOriginal();

        $asset->update([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'purchase_date' => $validated['purchase_date'],
            'purchase_cost' => $validated['purchase_cost'],
            'useful_life_years' => $validated['useful_life_years'],
            'depreciation_method' => $validated['depreciation_method'] ?? 'straight_line',
            'salvage_value' => $validated['salvage_value'] ?? null,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
            'financial_account_id' => $validated['financial_account_id'] ?? null,
            'updated_by' => Auth::id(),
        ]);

        AuditLog::log('asset_updated', $asset, $oldValues, $asset->toArray());

        // Depreciation and book value are calculated live, so no extra accounting

        return redirect()->route('accounting.assets.index')
            ->with('success', 'Asset updated successfully.');
    }

    public function destroy(Asset $asset)
    {
        $oldValues = $asset->toArray();
        $asset->delete();

        AuditLog::log('asset_deleted', $asset, $oldValues, null);

        return redirect()->route('accounting.assets.index')
            ->with('success', 'Asset deleted successfully.');
    }
}



