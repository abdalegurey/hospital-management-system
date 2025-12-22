<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PatientController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:patients.view-any')->only(['index', 'show']);
        $this->middleware('can:patients.manage')->only(['create', 'store', 'edit', 'update', 'destroy', 'generatePdf']);
    }

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'start_date', 'end_date']);

        $patientsQuery = Patient::query()
            ->keyword($filters['search'] ?? null)
            ->filterDateRange($filters['start_date'] ?? null, $filters['end_date'] ?? null)
            ->orderByDesc('created_at');

        $patients = $patientsQuery->paginate(15)->withQueryString();
        $totalPatients = (clone $patientsQuery)->count();

        return view('patients.index', [
            'patients' => $patients,
            'filters' => $filters,
            'totalPatients' => $totalPatients,
        ]);
    }

    public function create()
    {
        return view('patients.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'age' => 'required|integer|min:0|max:130',
            'gender' => 'required|string|in:Male,Female,Other,male,female,other',
            'address' => 'required|string|max:500',
            'phone_number' => 'nullable|string|max:20',
        ]);

        Patient::create($this->mapPatientPayload($validated));

        return redirect()->route('patients.index')
            ->with('success', '✅ Patient registered successfully!');
    }

    public function show(Patient $patient)
    {
        $patient->load([
            'appointments.doctor',
            'prescriptions.doctor',
            'labTests.doctor',
            'surgeries.doctor',
        ]);

        return view('patients.show', [
            'patient' => $patient,
        ]);
    }

    public function edit(Patient $patient)
    {
        return view('patients.edit', [
            'patient' => $patient,
        ]);
    }

    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'age' => 'required|integer|min:0|max:130',
            'gender' => 'required|string|in:Male,Female,Other,male,female,other',
            'address' => 'required|string|max:500',
            'phone_number' => 'nullable|string|max:20',
        ]);

        $patient->update($this->mapPatientPayload($validated));

        return redirect()->route('patients.index')
            ->with('success', '✅ Patient updated successfully!');
    }

    public function destroy(Patient $patient)
    {
        $patient->delete();
        return redirect()->route('patients.index')
            ->with('success', '✅ Patient deleted successfully!');
    }

    /**
     * Generate PDF for patient details
     */
    public function generatePdf(Patient $patient)
    {
        $patient->load([
            'appointments.doctor',
            'prescriptions.doctor',
            'labTests.doctor',
            'surgeries.doctor',
        ]);
        
        $pdf = Pdf::loadView('patients.pdf', compact('patient'));
        
        $fileName = 'Patient_' . $patient->id . '_' . str_replace(' ', '_', $patient->first_name . '_' . $patient->last_name) . '.pdf';
        
        return $pdf->download($fileName);
    }

    private function mapPatientPayload(array $data): array
    {
        [$firstName, $lastName] = $this->splitName($data['name']);

        return [
            'name' => Str::title($data['name']),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'age' => $data['age'],
            'gender' => $this->normaliseGender($data['gender']),
            'address' => $data['address'],
            'phone' => $data['phone_number'] ?? null,
        ];
    }

    private function splitName(string $name): array
    {
        $name = preg_replace('/\s+/', ' ', trim($name));

        if ($name === '') {
            return ['', ''];
        }

        $parts = explode(' ', $name, 2);

        $firstName = Str::title($parts[0]);
        $lastName = isset($parts[1]) ? Str::title($parts[1]) : '';

        return [$firstName, $lastName];
    }

    private function normaliseGender(string $gender): string
    {
        $normalised = (string) Str::of($gender)->lower();

        return match ($normalised) {
            'male' => 'Male',
            'female' => 'Female',
            default => 'Other',
        };
    }
}
