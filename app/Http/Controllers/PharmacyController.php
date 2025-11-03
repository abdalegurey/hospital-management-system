<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use App\Models\Medicine;
use Illuminate\Http\Request;

class PharmacyController extends Controller
{
    public function __construct()
    {
        // Only Admin and Pharmacist can access pharmacy module
        $this->middleware('can:manage_pharmacy');
    }
    
    /**
     * Display pharmacy dashboard with pending prescriptions
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status', 'start_date', 'end_date']);
        
        $prescriptionsQuery = Prescription::with(['patient', 'doctor', 'medicines']);

        // If no specific status filter, default to Pending and Partial
        if (empty($filters['status'])) {
            $prescriptionsQuery->whereIn('status', ['Pending', 'Partial']);
        } else {
            $prescriptionsQuery->where('status', $filters['status']);
        }

        // Apply search to diagnosis or patient name
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $prescriptionsQuery->where(function ($q) use ($searchTerm) {
                $q->where('diagnosis', 'like', "%{$searchTerm}%")
                  ->orWhereHas('patient', function ($q) use ($searchTerm) {
                      $q->where('first_name', 'like', "%{$searchTerm}%")
                        ->orWhere('last_name', 'like', "%{$searchTerm}%");
                  });
            });
        }

        // Date filtering
        if (!empty($filters['start_date'])) {
            $prescriptionsQuery->whereDate('created_at', '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $prescriptionsQuery->whereDate('created_at', '<=', $filters['end_date']);
        }

        $prescriptions = $prescriptionsQuery->orderBy('created_at', 'desc')->paginate(10);

        $statusOptions = [
            'Pending' => 'Pending',
            'Partial' => 'Partial',
            'Dispensed' => 'Dispensed',
        ];

        $stats = [
            'pending_count' => Prescription::where('status', 'Pending')->count(),
            'partial_count' => Prescription::where('status', 'Partial')->count(),
            'dispensed_today' => Prescription::where('status', 'Dispensed')
                ->whereDate('created_at', today())
                ->count(),
            'low_stock_count' => Medicine::where('stock_quantity', '<', 10)->count(),
        ];
            
        return view('pharmacy.index', compact('prescriptions', 'statusOptions', 'filters', 'stats'));
    }

    /**
     * Display pharmacy medicines inventory
     */
    public function medicines(Request $request)
    {
        $filters = $request->only(['search', 'start_date', 'end_date']);
        
        $medicinesQuery = Medicine::query();

        // Search by name or SKU
        if ($filters['search'] ?? null) {
            $searchTerm = $filters['search'];
            $medicinesQuery->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                  ->orWhere('sku', 'like', "%{$searchTerm}%");
            });
        }

        $medicines = $medicinesQuery->orderBy('name')->paginate(20);
        
        return view('pharmacy.medicines', compact('medicines', 'filters'));
    }
}
