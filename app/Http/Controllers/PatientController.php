<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class PatientController extends Controller
{
    public function __construct()
    {
        // Granular permissions for each action
        $this->middleware('can:patient.view')->only(['index', 'show']);
        $this->middleware('can:patient.create')->only(['create', 'store']);
        $this->middleware('can:patient.edit')->only(['edit', 'update']);
        $this->middleware('can:patient.delete')->only(['destroy']);
        $this->middleware('can:patient.pdf')->only(['generatePdf']);
    }
    public function index()
    {
        $patients = Patient::orderBy('created_at', 'desc')->paginate(10);
        return view('admin/patients/index', compact('patients'));
    }

    public function create()
    {
        return view('admin/patients/create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:patients,email',
            'phone' => 'required|string|max:20',
            'date_of_birth' => 'required|date',
            'gender' => 'required|in:Male,Female,Other',
            'address' => 'nullable|string',
            'emergency_contact_name' => 'nullable|string',
            'emergency_contact_phone' => 'nullable|string',
            'blood_group' => 'nullable|string',
            'medical_history' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
        ]);

        Patient::create($validated);

        return redirect()->route('patients.index')
            ->with('success', 'Patient registered successfully');
    }

    public function show(Patient $patient)
    {
        $patient->load(['appointments.doctor', 'prescriptions.doctor', 'labTests.doctor']);
        return view('admin/patients/show', compact('patient'));
    }

    public function edit(Patient $patient)
    {
        return view('admin/patients/edit', compact('patient'));
    }

    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:patients,email,' . $patient->id,
            'phone' => 'required|string|max:20',
            'date_of_birth' => 'required|date',
            'gender' => 'required|in:Male,Female,Other',
            'address' => 'nullable|string',
            'emergency_contact_name' => 'nullable|string',
            'emergency_contact_phone' => 'nullable|string',
            'blood_group' => 'nullable|string',
            'medical_history' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
        ]);

        $patient->update($validated);

        return redirect()->route('patients.index')
            ->with('success', 'Patient updated successfully');
    }

    public function destroy(Patient $patient)
    {
        $patient->delete();
        return redirect()->route('patients.index')
            ->with('success', 'Patient deleted successfully');
    }

    /**
     * Generate PDF for patient details
     */
    public function generatePdf(Patient $patient)
    {
        $patient->load(['appointments.doctor', 'prescriptions.doctor', 'labTests.doctor']);
        
        $pdf = Pdf::loadView('admin.patients.pdf', compact('patient'));
        
        $fileName = 'Patient_' . $patient->id . '_' . str_replace(' ', '_', $patient->first_name . '_' . $patient->last_name) . '.pdf';
        
        return $pdf->download($fileName);
    }
}
