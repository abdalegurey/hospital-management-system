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
            'asset_type' => 'required|in:opening_asset,purchased_asset',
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
                'asset_type' => $validated['asset_type'],
                'purchase_date' => $validated['purchase_date'] ?? ($validated['acquisition_date'] ?? now()),
                'acquisition_date' => $validated['acquisition_date'] ?? ($validated['purchase_date'] ?? now()),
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

            // ACCOUNTING RULE: Only create transaction for PURCHASED assets
            // Opening assets (pre-system) do NOT affect cash/bank accounts
            if ($validated['asset_type'] === 'purchased_asset' && !empty($validated['financial_account_id']) && $validated['purchase_cost'] > 0) {
                $account = FinancialAccount::where('id', $validated['financial_account_id'])
                    ->where('status', 'active')
                    ->first();

                if ($account) {
                    // Asset purchase: Debit Asset Account, Credit Cash/Bank
                    $txService->recordExpense(
                        account: $account,
                        amount: (float)$validated['purchase_cost'],
                        sourceType: Asset::class,
                        sourceId: $asset->id,
                        description: "Asset Purchase: {$asset->name}",
                        notes: "Category: {$asset->category} | Asset Type: Purchased"
                    );
                }
            }
            // Opening assets: NO transaction created, NO account required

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
            'asset_type' => 'required|in:opening_asset,purchased_asset',
            'purchase_date' => 'nullable|date',
            'acquisition_date' => 'nullable|date',
            'purchase_cost' => 'required|numeric|min:0',
            'useful_life_years' => 'required|integer|min:1|max:100',
            'depreciation_method' => 'nullable|in:straight_line',
            'salvage_value' => 'nullable|numeric|min:0',
            'status' => 'required|in:active,disposed',
            'notes' => 'nullable|string',
            'financial_account_id' => 'nullable|exists:financial_accounts,id',
        ]);
        
        // CRITICAL: Validate account requirement based on asset type
        if ($validated['asset_type'] === 'purchased_asset' && empty($validated['financial_account_id'])) {
            return back()->withErrors([
                'financial_account_id' => 'Financial account is required for purchased assets.'
            ])->withInput();
        }

        $oldValues = $asset->getOriginal();
        $oldAssetType = $asset->asset_type;
        $oldAccountId = $asset->financial_account_id;
        $oldCost = $asset->purchase_cost;

        // Handle asset type change or cost change for purchased assets
        if ($validated['asset_type'] === 'purchased_asset' && 
            ($oldAssetType !== 'purchased_asset' || $oldCost != $validated['purchase_cost'] || $oldAccountId != $validated['financial_account_id'])) {
            // If changing from opening to purchased, or cost/account changed, need to handle transactions
            // This is complex - for now, we'll just update the asset
            // In production, you might want to reverse old transactions and create new ones
        }

        $asset->update([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'asset_type' => $validated['asset_type'],
            'purchase_date' => $validated['purchase_date'] ?? ($validated['acquisition_date'] ?? $asset->purchase_date),
            'acquisition_date' => $validated['acquisition_date'] ?? ($validated['purchase_date'] ?? $asset->acquisition_date),
            'purchase_cost' => $validated['purchase_cost'],
            'useful_life_years' => $validated['useful_life_years'],
            'depreciation_method' => $validated['depreciation_method'] ?? 'straight_line',
            'salvage_value' => $validated['salvage_value'] ?? null,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
            'financial_account_id' => ($validated['asset_type'] === 'purchased_asset') ? ($validated['financial_account_id'] ?? null) : null,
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



