<?php

namespace App\Http\Controllers;

use App\Models\AccountCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categories = AccountCategory::with(['creator', 'updater'])
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->groupBy('type');

        return view('account-categories.index', compact('categories'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('account-categories.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:account_categories,name',
            'code' => 'nullable|string|max:50|unique:account_categories,code',
            'description' => 'nullable|string',
            'type' => 'required|in:Asset,Liability,Equity,Income,Expense',
            'is_active' => 'boolean',
        ]);

        AccountCategory::create([
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'is_active' => $request->has('is_active') ? true : false,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('account-categories.index')
            ->with('success', '✅ Account category created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(AccountCategory $accountCategory)
    {
        $accountCategory->load(['creator', 'updater', 'accounts']);
        return view('account-categories.show', compact('accountCategory'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AccountCategory $accountCategory)
    {
        return view('account-categories.edit', compact('accountCategory'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AccountCategory $accountCategory)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:account_categories,name,' . $accountCategory->id,
            'code' => 'nullable|string|max:50|unique:account_categories,code,' . $accountCategory->id,
            'description' => 'nullable|string',
            'type' => 'required|in:Asset,Liability,Equity,Income,Expense',
            'is_active' => 'boolean',
        ]);

        $accountCategory->update([
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'is_active' => $request->has('is_active') ? true : false,
            'updated_by' => Auth::id(),
        ]);

        return redirect()->route('account-categories.index')
            ->with('success', '✅ Account category updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AccountCategory $accountCategory)
    {
        // Check if category is used by any accounts
        if ($accountCategory->accounts()->count() > 0) {
            return back()->with('error', 'Cannot delete category. It is being used by ' . $accountCategory->accounts()->count() . ' account(s).');
        }

        $accountCategory->delete();

        return redirect()->route('account-categories.index')
            ->with('success', '✅ Account category deleted successfully!');
    }
}
