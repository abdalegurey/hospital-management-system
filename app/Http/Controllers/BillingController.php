<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Patient;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function index()
    {
        $invoices = Invoice::with(['patient'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);
            
        return view('billing.index', compact('invoices'));
    }
    
    public function create()
    {
        $patients = Patient::all();
        return view('billing.create', compact('patients'));
    }
}
