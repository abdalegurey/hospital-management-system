<?php

namespace App\Http\Controllers;

use App\Models\ExpenseType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ExpenseTypeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $role = Auth::user()->role ?? null;
            if (!in_array($role, ['Admin', 'Accountant'])) {
                abort(403, 'Unauthorized access. Only Admins and Accountants can manage expense types.');
            }
            return $next($request);
        });
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status']);

        $types = ExpenseType::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('expense_name', 'like', '%'.$request->input('search').'%');
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->input('status'));
            })
            ->orderBy('expense_name')
            ->paginate(10)
            ->withQueryString();

        return view('expense-types.index', compact('types', 'filters'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('expense-types.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'expense_name' => ['required','string','max:255', Rule::unique('expense_types', 'expense_name')],
            'status'       => ['required','in:active,inactive'],
        ]);

        ExpenseType::create([
            'expense_name' => $validated['expense_name'],
            'status'       => $validated['status'],
            'created_by'   => Auth::id(),
        ]);

        return redirect()->route('expense-types.index')->with('success', '✅ Expense type created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(ExpenseType $expenseType)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ExpenseType $expenseType)
    {
        return view('expense-types.edit', compact('expenseType'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ExpenseType $expenseType)
    {
        $validated = $request->validate([
            'expense_name' => ['required','string','max:255', Rule::unique('expense_types', 'expense_name')->ignore($expenseType->id)],
            'status'       => ['required','in:active,inactive'],
        ]);

        $expenseType->update($validated);

        return redirect()->route('expense-types.index')->with('success', '✅ Expense type updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ExpenseType $expenseType)
    {
        if ($expenseType->expenses()->exists()) {
            return redirect()->route('expense-types.index')
                ->with('error', 'Cannot delete this expense type because it is already used by expenses.');
        }

        $expenseType->delete();

        return redirect()->route('expense-types.index')->with('success', '✅ Expense type deleted successfully!');
    }
}
