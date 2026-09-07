<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Department;
use App\Models\User;
use App\Models\Appointment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DoctorController extends Controller
{
    public function index()
    {
        $doctors = Doctor::with(['department', 'user'])->paginate(10);
        return view('admin/doctors/index', compact('doctors'));
    }

    public function create()
    {
        $departments = Department::all();
        return view('admin/doctors/create', compact('departments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:doctors,email|unique:users,email',
            'phone' => 'required|string|max:20',
            'specialization' => 'required|string',
            'qualification' => 'required|string',
            'license_number' => 'required|string|unique:doctors',
            'department_id' => 'required|exists:departments,id',
            'bio' => 'nullable|string',
        ]);

        // Create user account
        $user = User::create([
            'name' => $validated['first_name'] . ' ' . $validated['last_name'],
            'email' => $validated['email'],
            'password' => Hash::make('password'), // Default password
            'role' => 'Doctor',
        ]);

        // Create doctor profile
        Doctor::create([
            'user_id' => $user->id,
            'department_id' => $validated['department_id'],
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'specialization' => $validated['specialization'],
            'qualification' => $validated['qualification'],
            'license_number' => $validated['license_number'],
            'bio' => $validated['bio'] ?? null,
        ]);

        return redirect()->route('doctors.index')
            ->with('success', '✅ Doctor added successfully!');
    }

    public function show(Doctor $doctor)
    {
        $doctor->load(['department', 'appointments.patient', 'prescriptions.patient']);
        return view('admin/doctors/show', compact('doctor'));
    }

    public function edit(Doctor $doctor)
    {
        $departments = Department::all();
        return view('admin/doctors/edit', compact('doctor', 'departments'));
    }

    public function update(Request $request, Doctor $doctor)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:doctors,email,' . $doctor->id . '|unique:users,email,' . $doctor->user_id,
            'phone' => 'required|string|max:20',
            'specialization' => 'required|string',
            'qualification' => 'required|string',
            'license_number' => 'required|string|unique:doctors,license_number,' . $doctor->id,
            'department_id' => 'required|exists:departments,id',
            'bio' => 'nullable|string',
            'is_available' => 'boolean',
        ]);

        $doctor->update($validated);
        $doctor->user->update([
            'name' => $validated['first_name'] . ' ' . $validated['last_name'],
            'email' => $validated['email'],
        ]);

        return redirect()->route('doctors.index')
            ->with('success', '✅ Doctor updated successfully!');
    }

    public function destroy(Doctor $doctor)
    {
        $doctor->delete();
        return redirect()->route('doctors.index')
            ->with('success', '✅ Doctor deleted successfully!');
    }

    /**
     * Display doctor's appointments
     */
    public function appointments(Request $request)
    {
        $user = $this->ensureDoctorUser();

        $filters = $this->doctorAppointmentFilters($request);
        $query = $this->buildDoctorAppointmentsQuery((int) $user->doctor->id, $filters);

        $appointments = $query->paginate(15)->withQueryString();
        $statusOptions = $this->doctorAppointmentStatusOptions();

        return view('doctor.appointments', compact('appointments', 'filters', 'statusOptions'));
    }

    /**
     * Export doctor appointments list as PDF (uses current filters).
     */
    public function appointmentsPdf(Request $request)
    {
        $user = $this->ensureDoctorUser();

        $filters = $this->doctorAppointmentFilters($request);
        $appointments = $this->buildDoctorAppointmentsQuery((int) $user->doctor->id, $filters)->get();
        $filterSummary = $this->doctorAppointmentFilterSummary($filters, $user->doctor);
        $doctorName = trim(($user->doctor->first_name ?? '') . ' ' . ($user->doctor->last_name ?? ''));

        $pdf = Pdf::loadView('doctor.appointments-pdf', compact(
            'appointments',
            'filters',
            'filterSummary',
            'doctorName'
        ))->setPaper('a4', 'portrait');

        $fileName = 'My_Appointments_' . now()->format('Y-m-d_His') . '.pdf';

        return $pdf->stream($fileName);
    }

    protected function ensureDoctorUser()
    {
        $user = Auth::user();

        if ($user->role !== 'Doctor' || ! $user->doctor) {
            abort(403, 'Access denied. Only doctors can view appointments.');
        }

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    protected function doctorAppointmentFilters(Request $request): array
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'nullable|string|max:50',
            'search' => 'nullable|string|max:255',
            'date_range' => 'nullable|in:today,week,month',
        ]);

        return $request->only(['search', 'status', 'date_range', 'start_date', 'end_date']);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function buildDoctorAppointmentsQuery(int $doctorId, array $filters)
    {
        $query = Appointment::where('doctor_id', $doctorId)
            ->with(['patient', 'department'])
            ->withCount([
                'prescriptions',
                'labRequests',
                'radiologyRequests',
                'surgeries',
                'admissions',
            ])
            ->orderBy('appointment_date', 'desc');

        if (! empty($filters['search'])) {
            $searchTerm = trim((string) $filters['search']);
            $query->where(function ($q) use ($searchTerm) {
                $q->where('reason', 'like', "%{$searchTerm}%")
                    ->orWhere('global_appointment_code', 'like', "%{$searchTerm}%");

                $dailyNumber = null;

                if (preg_match('/daily\s*#?\s*(\d+)/i', $searchTerm, $matches)) {
                    $dailyNumber = (int) $matches[1];
                } elseif (is_numeric($searchTerm)) {
                    $dailyNumber = (int) $searchTerm;
                } elseif (preg_match('/^#?\s*(\d+)$/', $searchTerm, $matches)) {
                    $dailyNumber = (int) $matches[1];
                }

                if ($dailyNumber !== null) {
                    $q->orWhere('daily_appointment_number', $dailyNumber);
                }

                $q->orWhereHas('patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                        ->orWhere('last_name', 'like', "%{$searchTerm}%")
                        ->orWhere('phone', 'like', "%{$searchTerm}%")
                        ->orWhere('email', 'like', "%{$searchTerm}%");
                });
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $startDate = $filters['start_date'] ?? null;
        $endDate = $filters['end_date'] ?? null;

        if ($startDate || $endDate) {
            if ($startDate && $endDate) {
                $query->whereBetween('appointment_date', [
                    \Carbon\Carbon::parse($startDate)->startOfDay(),
                    \Carbon\Carbon::parse($endDate)->endOfDay(),
                ]);
            } elseif ($startDate) {
                $query->where('appointment_date', '>=', \Carbon\Carbon::parse($startDate)->startOfDay());
            } else {
                $query->where('appointment_date', '<=', \Carbon\Carbon::parse($endDate)->endOfDay());
            }
        } elseif (! empty($filters['date_range'])) {
            switch ($filters['date_range']) {
                case 'today':
                    $query->whereDate('appointment_date', today());
                    break;
                case 'week':
                    $query->whereBetween('appointment_date', [now()->startOfWeek(), now()->endOfWeek()]);
                    break;
                case 'month':
                    $query->whereBetween('appointment_date', [now()->startOfMonth(), now()->endOfMonth()]);
                    break;
            }
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, string>
     */
    protected function doctorAppointmentFilterSummary(array $filters, Doctor $doctor): array
    {
        $summary = [
            'Doctor' => 'Dr. ' . trim(($doctor->first_name ?? '') . ' ' . ($doctor->last_name ?? '')),
        ];

        if (! empty($filters['start_date']) || ! empty($filters['end_date'])) {
            $from = ! empty($filters['start_date'])
                ? \Carbon\Carbon::parse($filters['start_date'])->format('M d, Y')
                : 'Any';
            $to = ! empty($filters['end_date'])
                ? \Carbon\Carbon::parse($filters['end_date'])->format('M d, Y')
                : 'Any';
            $summary['Date range'] = "{$from} – {$to}";
        } elseif (! empty($filters['date_range'])) {
            $summary['Quick date'] = match ($filters['date_range']) {
                'today' => 'Today',
                'week' => 'This week',
                'month' => 'This month',
                default => ucfirst((string) $filters['date_range']),
            };
        } else {
            $summary['Date range'] = 'All dates';
        }

        $summary['Status'] = ! empty($filters['status']) ? (string) $filters['status'] : 'All';
        $summary['Search'] = ! empty($filters['search']) ? (string) $filters['search'] : 'None';

        return $summary;
    }

    protected function doctorAppointmentStatusOptions(): array
    {
        return array_combine(Appointment::STATUS_OPTIONS, Appointment::STATUS_OPTIONS);
    }

    /**
     * Display doctor's prescriptions
     */
    public function prescriptions(Request $request)
    {
        $user = Auth::user();
        
        // Ensure user is a doctor and has a doctor profile
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view prescriptions.');
        }

        $prescriptions = \App\Models\Prescription::where('doctor_id', $user->doctor->id)
            ->with(['patient'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('doctor.prescriptions', compact('prescriptions'));
    }

    /**
     * Display all returned lab results (processed)
     */
    public function returnedLabs(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view returned lab results.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'patient_id']);
        
        $query = \App\Models\LabRequest::where('doctor_id', $user->doctor->id)
            ->where('lab_status', 'processed')
            ->with([
                'patient', 
                'labTechnician', 
                'labResults.labTest', 
                'labResults.technician',
                'prescriptions',
                'surgeries',
                'admissions',
                'additionalLabRequests'
            ])
            ->orderBy('processed_date', 'desc');

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                })
                ->orWhereHas('labTechnician', function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "%{$searchTerm}%");
                });
            });
        }

        // Date filters
        if (!empty($filters['from_date'])) {
            $query->whereDate('processed_date', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('processed_date', '<=', $filters['to_date']);
        }

        // Patient filter
        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        $labRequests = $query->paginate(15)->withQueryString();

        return view('doctor.returned-labs', compact('labRequests', 'filters'));
    }

    /**
     * Display radiology requests created after lab results were returned
     */
    public function radiologyRequestsAfterLabResult(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view radiology requests after lab results.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'patient_id']);
        
        // Get radiology requests created after viewing a returned lab result
        // Only show requests that have returned_lab_result_id (linked to a processed lab result)
        $query = \App\Models\RadiologyRequest::where('doctor_id', $user->doctor->id)
            ->whereNotNull('returned_lab_result_id')
            ->whereHas('returnedLabResult', function ($q) {
                $q->where('lab_status', 'processed');
            })
            ->with([
                'patient',
                'doctor',
                'radiologyTest.department',
                'radiologyTests.department',
                'returnedLabResult',
                'results',
                'followUp'
            ])
            ->orderBy('created_at', 'desc');

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                })
                ->orWhereHas('radiologyTest', function ($q) use ($searchTerm) {
                    $q->where('test_name', 'like', "%{$searchTerm}%")
                      ->orWhere('name', 'like', "%{$searchTerm}%");
                })
                ->orWhereHas('radiologyTests', function ($q) use ($searchTerm) {
                    $q->where('test_name', 'like', "%{$searchTerm}%")
                      ->orWhere('name', 'like', "%{$searchTerm}%");
                });
            });
        }

        // Date filters
        if (!empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        // Patient filter
        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        $radiologyRequests = $query->paginate(15)->withQueryString();

        return view('doctor.radiology-requests-after-lab-result', [
            'radiologyRequests' => $radiologyRequests,
            'filters' => $filters
        ]);
    }

    /**
     * Display all returned radiology results (completed by radiologist)
     */
    public function returnedRadiologyResults(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view returned radiology results.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'patient_id']);
        
        // Get radiology results that have been returned by radiologist (Final or Preliminary status)
        // Only show results for requests created by this doctor
        $query = \App\Models\RadiologyResult::whereHas('request', function($q) use ($user) {
                $q->where('doctor_id', $user->doctor->id);
            })
            ->whereIn('report_status', ['Final', 'Preliminary']) // Only returned results (Final and Preliminary)
            ->with([
                'request.patient',
                'request.doctor',
                'request.radiologyTest.department',
                'request.radiologyTests.department',
                'radiologist',
                'technician',
                'prescriptions',
                'surgeries',
                'admissions',
                'additionalLabRequests',
                'additionalRadiologyRequests'
            ])
            ->orderByRaw("FIELD(report_status, 'Final', 'Preliminary')") // Show Final first, then Preliminary
            ->orderBy('reported_at', 'desc')
            ->orderBy('created_at', 'desc'); // Fallback ordering if reported_at is null

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('request.patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                })
                ->orWhereHas('radiologist', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%");
                })
                ->orWhereHas('request.radiologyTest', function ($q) use ($searchTerm) {
                    $q->where('test_name', 'like', "%{$searchTerm}%")
                      ->orWhere('name', 'like', "%{$searchTerm}%");
                })
                ->orWhereHas('request.radiologyTests', function ($q) use ($searchTerm) {
                    $q->where('test_name', 'like', "%{$searchTerm}%")
                      ->orWhere('name', 'like', "%{$searchTerm}%");
                });
            });
        }

        // Date filters - use reported_at if available, otherwise use study_time or created_at
        if (!empty($filters['from_date'])) {
            $query->where(function($q) use ($filters) {
                $q->whereNotNull('reported_at')
                  ->whereDate('reported_at', '>=', $filters['from_date'])
                  ->orWhere(function($q2) use ($filters) {
                      $q2->whereNull('reported_at')
                         ->where(function($q3) use ($filters) {
                             $q3->whereNotNull('study_time')
                                ->whereDate('study_time', '>=', $filters['from_date'])
                                ->orWhereDate('created_at', '>=', $filters['from_date']);
                         });
                  });
            });
        }
        if (!empty($filters['to_date'])) {
            $query->where(function($q) use ($filters) {
                $q->whereNotNull('reported_at')
                  ->whereDate('reported_at', '<=', $filters['to_date'])
                  ->orWhere(function($q2) use ($filters) {
                      $q2->whereNull('reported_at')
                         ->where(function($q3) use ($filters) {
                             $q3->whereNotNull('study_time')
                                ->whereDate('study_time', '<=', $filters['to_date'])
                                ->orWhereDate('created_at', '<=', $filters['to_date']);
                         });
                  });
            });
        }

        // Patient filter
        if (!empty($filters['patient_id'])) {
            $query->whereHas('request', function($q) use ($filters) {
                $q->where('patient_id', $filters['patient_id']);
            });
        }

        // Get count of all results (including Draft) for this doctor before pagination
        $allResultsCount = \App\Models\RadiologyResult::whereHas('request', function($q) use ($user) {
            $q->where('doctor_id', $user->doctor->id);
        })->count();
        
        // Get count of Final/Preliminary results
        $returnedResultsCount = (clone $query)->count();
        
        $radiologyResults = $query->paginate(15)->withQueryString();

        return view('doctor.returned-radiology-results', [
            'radiologyResults' => $radiologyResults,
            'filters' => $filters,
            'allResultsCount' => $allResultsCount,
            'returnedResultsCount' => $returnedResultsCount
        ]);
    }

    /**
     * Display all radiology requests for the doctor
     */
    public function radiologyRequests(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view radiology requests.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'status', 'payment_status']);
        
        $query = \App\Models\RadiologyRequest::where('doctor_id', $user->doctor->id)
            ->with([
                'patient',
                'doctor',
                'radiologyTest.department',
                'radiologyTests.department', // Load multi-test relationship
                'result.radiologist',
                'appointment'
            ])
            ->orderBy('requested_at', 'desc');

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%")
                      ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$searchTerm}%"]);
                })
                ->orWhereHas('radiologyTest', function ($q) use ($searchTerm) {
                    $q->where('test_name', 'like', "%{$searchTerm}%")
                      ->orWhere('name', 'like', "%{$searchTerm}%");
                })
                ->orWhereHas('radiologyTests', function ($q) use ($searchTerm) {
                    $q->where('test_name', 'like', "%{$searchTerm}%")
                      ->orWhere('name', 'like', "%{$searchTerm}%");
                })
                ->orWhere('request_number', 'like', "%{$searchTerm}%");
            });
        }

        // Date filters
        if (!empty($filters['from_date'])) {
            $query->whereDate('requested_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('requested_at', '<=', $filters['to_date']);
        }

        // Status filter
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Payment status filter
        if (!empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        $radiologyRequests = $query->paginate(15)->withQueryString();

        return view('doctor.radiology-requests', [
            'radiologyRequests' => $radiologyRequests,
            'filters' => $filters
        ]);
    }

    /**
     * Display prescribed medicines
     */
    public function prescribedMedicines(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view prescribed medicines.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'patient_id', 'status']);
        
        $query = \App\Models\Prescription::where('doctor_id', $user->doctor->id)
            ->whereNotNull('returned_lab_result_id')
            ->with(['patient', 'medicines', 'returnedLabResult', 'followUp'])
            ->orderBy('created_at', 'desc');

        // Search filter - searches patient name, phone, medicines, diagnosis, and notes
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                // Search in patient: first name, last name, full name (concatenated), and phone number
                $q->whereHas('patient', function ($q) use ($searchTerm) {
                    $q->where(function ($patientQuery) use ($searchTerm) {
                        $patientQuery->where('first_name', 'like', "%{$searchTerm}%")
                                    ->orWhere('last_name', 'like', "%{$searchTerm}%")
                                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$searchTerm}%"])
                                    ->orWhere('phone', 'like', "%{$searchTerm}%")
                                    ->orWhere('id', $searchTerm);
                    });
                })
                // Search in medicines relationship
                ->orWhereHas('medicines', function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "%{$searchTerm}%");
                })
                // Search in medicines_data JSON field
                ->orWhere('medicines_data', 'like', "%{$searchTerm}%")
                // Search in diagnosis
                ->orWhere('diagnosis', 'like', "%{$searchTerm}%")
                // Search in notes
                ->orWhere('notes', 'like', "%{$searchTerm}%");
            });
        }

        // Status filter
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Date filters
        if (!empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        // Patient filter
        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        $prescriptions = $query->paginate(15)->withQueryString();

        return view('doctor.prescribed-medicines', compact('prescriptions', 'filters'));
    }

    /**
     * Display surgeries ordered by doctor
     */
    public function surgeriesOrdered(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view surgeries ordered.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'status', 'patient_id']);
        
        $query = \App\Models\Surgery::where('doctor_id', $user->doctor->id)
            ->whereNotNull('returned_lab_result_id')
            ->with(['patient', 'returnedLabResult', 'cancelledBy', 'followUp'])
            ->orderBy('created_at', 'desc');

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('surgery_type', 'like', "%{$searchTerm}%")
                  ->orWhere('description', 'like', "%{$searchTerm}%")
                  ->orWhereHas('patient', function ($q) use ($searchTerm) {
                      $q->where('first_name', 'like', "%{$searchTerm}%")
                        ->orWhere('last_name', 'like', "%{$searchTerm}%");
                  });
            });
        }

        // Status filter
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Date filters
        if (!empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        // Patient filter
        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        $surgeries = $query->paginate(15)->withQueryString();

        return view('doctor.surgeries-ordered', compact('surgeries', 'filters'));
    }

    /**
     * Display additional lab requests (created after a result was returned)
     */
    public function additionalLabs(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view additional lab requests.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'patient_id']);
        
        // Get additional lab requests (created after viewing a processed result)
        // Only show lab requests that have returned_lab_result_id (linked to a processed result)
        $query = \App\Models\LabRequest::where('doctor_id', $user->doctor->id)
            ->whereNotNull('returned_lab_result_id')
            ->whereHas('returnedLabResult', function ($q) {
                $q->where('lab_status', 'processed');
            })
            ->with(['patient', 'labResults.labTest', 'returnedLabResult', 'followUp'])
            ->orderBy('created_at', 'desc');

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%");
                });
            });
        }

        // Date filters
        if (!empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        // Patient filter
        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        $labRequests = $query->paginate(15)->withQueryString();

        return view('doctor.additional-labs', compact('labRequests', 'filters'));
    }

    /**
     * Display admissions created by doctor
     */
    public function admissionsCreated(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view admissions created.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'status', 'patient_id']);
        
        $query = \App\Models\Admission::where('doctor_id', $user->doctor->id)
            ->whereNotNull('returned_lab_result_id')
            ->with(['patient', 'ward', 'returnedLabResult', 'followUp'])
            ->orderBy('admission_date', 'desc');

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('reason_for_admission', 'like', "%{$searchTerm}%")
                  ->orWhereHas('patient', function ($q) use ($searchTerm) {
                      $q->where('first_name', 'like', "%{$searchTerm}%")
                        ->orWhere('last_name', 'like', "%{$searchTerm}%");
                  })
                  ->orWhereHas('ward', function ($q) use ($searchTerm) {
                      $q->where('name', 'like', "%{$searchTerm}%");
                  });
            });
        }

        // Status filter
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Date filters
        if (!empty($filters['from_date'])) {
            $query->whereDate('admission_date', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('admission_date', '<=', $filters['to_date']);
        }

        // Patient filter
        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        $admissions = $query->paginate(15)->withQueryString();

        return view('doctor.admissions-created', compact('admissions', 'filters'));
    }

    /**
     * API: Get returned lab results (JSON)
     */
    public function returnedLabsApi(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            return response()->json(['error' => 'Access denied. Only doctors can view returned lab results.'], 403);
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'patient_id']);
        
        $query = \App\Models\LabRequest::where('doctor_id', $user->doctor->id)
            ->where('lab_status', 'processed')
            ->with([
                'patient', 
                'labTechnician', 
                'labResults.labTest', 
                'labResults.technician',
                'prescriptions',
                'surgeries',
                'admissions',
                'additionalLabRequests'
            ])
            ->orderBy('processed_date', 'desc');

        // Apply filters (same as returnedLabs method)
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                })
                ->orWhereHas('labTechnician', function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "%{$searchTerm}%");
                });
            });
        }

        if (!empty($filters['from_date'])) {
            $query->whereDate('processed_date', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('processed_date', '<=', $filters['to_date']);
        }
        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        $labRequests = $query->paginate(15)->withQueryString();

        return response()->json([
            'lab_status' => 'processed',
            'results' => $labRequests->map(function ($labRequest) {
                return [
                    'id' => $labRequest->id,
                    'patient' => [
                        'id' => $labRequest->patient_id,
                        'name' => $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name,
                        'phone' => $labRequest->patient->phone,
                    ],
                    'result_data' => $labRequest->labResults->map(function ($result) {
                        return [
                            'test_name' => $result->labTest->test_name ?? 'N/A',
                            'result_value' => $result->result_value,
                            'normal_range' => $result->normal_range,
                            'status' => $result->status,
                            'notes' => $result->notes,
                        ];
                    }),
                    'processed_by' => $labRequest->labTechnician ? $labRequest->labTechnician->name : null,
                    'processed_date' => $labRequest->processed_date ? $labRequest->processed_date->format('Y-m-d H:i:s') : null,
                    'actions_available' => $labRequest->getAvailableDoctorActions(),
                ];
            }),
            'pagination' => [
                'current_page' => $labRequests->currentPage(),
                'last_page' => $labRequests->lastPage(),
                'per_page' => $labRequests->perPage(),
                'total' => $labRequests->total(),
            ],
        ]);
    }

    /**
     * API: Get prescribed medicines (JSON)
     */
    public function prescribedMedicinesApi(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            return response()->json(['error' => 'Access denied.'], 403);
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'patient_id']);
        
        $query = \App\Models\Prescription::where('doctor_id', $user->doctor->id)
            ->whereNotNull('returned_lab_result_id')
            ->with(['patient', 'medicines', 'returnedLabResult'])
            ->orderBy('created_at', 'desc');

        // Apply filters
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%");
                })
                ->orWhereHas('medicines', function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "%{$searchTerm}%");
                });
            });
        }

        if (!empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }
        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        $prescriptions = $query->paginate(15)->withQueryString();

        return response()->json([
            'prescriptions' => $prescriptions->map(function ($prescription) {
                return [
                    'id' => $prescription->id,
                    'patient' => [
                        'id' => $prescription->patient_id,
                        'name' => $prescription->patient->first_name . ' ' . $prescription->patient->last_name,
                    ],
                    'medicines' => $prescription->medicines->map(function ($medicine) {
                        return [
                            'name' => $medicine->name,
                            'quantity' => $medicine->pivot->quantity ?? null,
                        ];
                    }),
                    'prescription_date' => $prescription->created_at->format('Y-m-d H:i:s'),
                    'status' => $prescription->status ?? 'Active',
                ];
            }),
            'pagination' => [
                'current_page' => $prescriptions->currentPage(),
                'last_page' => $prescriptions->lastPage(),
                'per_page' => $prescriptions->perPage(),
                'total' => $prescriptions->total(),
            ],
        ]);
    }

    /**
     * API: Get surgeries ordered (JSON)
     */
    public function surgeriesOrderedApi(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            return response()->json(['error' => 'Access denied.'], 403);
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'status', 'patient_id']);
        
        $query = \App\Models\Surgery::where('doctor_id', $user->doctor->id)
            ->whereNotNull('returned_lab_result_id')
            ->with(['patient', 'returnedLabResult'])
            ->orderBy('created_at', 'desc');

        // Apply filters (same as surgeriesOrdered method)
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('surgery_type', 'like', "%{$searchTerm}%")
                  ->orWhereHas('patient', function ($q) use ($searchTerm) {
                      $q->where('first_name', 'like', "%{$searchTerm}%")
                        ->orWhere('last_name', 'like', "%{$searchTerm}%");
                  });
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }
        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        $surgeries = $query->paginate(15)->withQueryString();

        return response()->json([
            'surgeries' => $surgeries->map(function ($surgery) {
                return [
                    'id' => $surgery->id,
                    'patient' => [
                        'id' => $surgery->patient_id,
                        'name' => $surgery->patient->first_name . ' ' . $surgery->patient->last_name,
                    ],
                    'surgery_type' => $surgery->surgery_type,
                    'status' => $surgery->status,
                    'date' => $surgery->created_at->format('Y-m-d H:i:s'),
                ];
            }),
            'pagination' => [
                'current_page' => $surgeries->currentPage(),
                'last_page' => $surgeries->lastPage(),
                'per_page' => $surgeries->perPage(),
                'total' => $surgeries->total(),
            ],
        ]);
    }

    /**
     * API: Get additional lab requests (JSON)
     */
    public function additionalLabsApi(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            return response()->json(['error' => 'Access denied.'], 403);
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'patient_id']);
        
        $query = \App\Models\LabRequest::where('doctor_id', $user->doctor->id)
            ->whereNotNull('returned_lab_result_id')
            ->whereHas('returnedLabResult', function ($q) {
                $q->where('lab_status', 'processed');
            })
            ->with(['patient', 'labResults.labTest', 'returnedLabResult'])
            ->orderBy('created_at', 'desc');

        // Apply filters
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%");
                });
            });
        }

        if (!empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }
        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        $labRequests = $query->paginate(15)->withQueryString();

        return response()->json([
            'lab_requests' => $labRequests->map(function ($labRequest) {
                return [
                    'id' => $labRequest->id,
                    'patient' => [
                        'id' => $labRequest->patient_id,
                        'name' => $labRequest->patient->first_name . ' ' . $labRequest->patient->last_name,
                    ],
                    'tests' => $labRequest->tests->map(function ($test) {
                        return $test->test_name ?? 'N/A';
                    }),
                    'status' => $labRequest->status,
                    'lab_status' => $labRequest->lab_status,
                    'created_at' => $labRequest->created_at->format('Y-m-d H:i:s'),
                ];
            }),
            'pagination' => [
                'current_page' => $labRequests->currentPage(),
                'last_page' => $labRequests->lastPage(),
                'per_page' => $labRequests->perPage(),
                'total' => $labRequests->total(),
            ],
        ]);
    }

    /**
     * API: Get admissions created (JSON)
     */
    public function admissionsCreatedApi(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            return response()->json(['error' => 'Access denied.'], 403);
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'status', 'patient_id']);
        
        $query = \App\Models\Admission::where('doctor_id', $user->doctor->id)
            ->whereNotNull('returned_lab_result_id')
            ->with(['patient', 'ward', 'returnedLabResult'])
            ->orderBy('admission_date', 'desc');

        // Apply filters (same as admissionsCreated method)
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('reason_for_admission', 'like', "%{$searchTerm}%")
                  ->orWhereHas('patient', function ($q) use ($searchTerm) {
                      $q->where('first_name', 'like', "%{$searchTerm}%")
                        ->orWhere('last_name', 'like', "%{$searchTerm}%");
                  })
                  ->orWhereHas('ward', function ($q) use ($searchTerm) {
                      $q->where('name', 'like', "%{$searchTerm}%");
                  });
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['from_date'])) {
            $query->whereDate('admission_date', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('admission_date', '<=', $filters['to_date']);
        }
        if (!empty($filters['patient_id'])) {
            $query->where('patient_id', $filters['patient_id']);
        }

        $admissions = $query->paginate(15)->withQueryString();

        return response()->json([
            'admissions' => $admissions->map(function ($admission) {
                return [
                    'id' => $admission->id,
                    'patient' => [
                        'id' => $admission->patient_id,
                        'name' => $admission->patient->first_name . ' ' . $admission->patient->last_name,
                    ],
                    'ward' => $admission->ward ? $admission->ward->name : null,
                    'bed_number' => $admission->bed_number,
                    'admission_date' => $admission->admission_date ? $admission->admission_date->format('Y-m-d H:i:s') : null,
                    'status' => $admission->status,
                ];
            }),
            'pagination' => [
                'current_page' => $admissions->currentPage(),
                'last_page' => $admissions->lastPage(),
                'per_page' => $admissions->perPage(),
                'total' => $admissions->total(),
            ],
        ]);
    }

    /**
     * Display patients with returned radiology results for Additional Lab Request action
     */
    public function additionalLabsAfterRadiology(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view this page.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date']);
        
        // Get returned radiology results (Final or Preliminary) for this doctor
        // Only show results that haven't had lab requests created yet
        $query = \App\Models\RadiologyResult::whereHas('request', function($q) use ($user) {
                $q->where('doctor_id', $user->doctor->id);
            })
            ->whereIn('report_status', ['Final', 'Preliminary'])
            ->whereDoesntHave('additionalLabRequests') // Only show if no lab request already created
            ->with([
                'request.patient',
                'request.doctor',
                'request.radiologyTest.department',
                'radiologist'
            ])
            ->orderBy('reported_at', 'desc')
            ->orderBy('created_at', 'desc');

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('request.patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                });
            });
        }

        // Date filters - use reported_at if available, otherwise use study_time or created_at
        if (!empty($filters['from_date'])) {
            $query->where(function($q) use ($filters) {
                $q->whereNotNull('reported_at')
                  ->whereDate('reported_at', '>=', $filters['from_date'])
                  ->orWhere(function($q2) use ($filters) {
                      $q2->whereNull('reported_at')
                         ->where(function($q3) use ($filters) {
                             $q3->whereNotNull('study_time')
                                ->whereDate('study_time', '>=', $filters['from_date'])
                                ->orWhereDate('created_at', '>=', $filters['from_date']);
                         });
                  });
            });
        }
        if (!empty($filters['to_date'])) {
            $query->where(function($q) use ($filters) {
                $q->whereNotNull('reported_at')
                  ->whereDate('reported_at', '<=', $filters['to_date'])
                  ->orWhere(function($q2) use ($filters) {
                      $q2->whereNull('reported_at')
                         ->where(function($q3) use ($filters) {
                             $q3->whereNotNull('study_time')
                                ->whereDate('study_time', '<=', $filters['to_date'])
                                ->orWhereDate('created_at', '<=', $filters['to_date']);
                         });
                  });
            });
        }

        $results = $query->paginate(15)->withQueryString();

        // Also get existing lab requests created from radiology results
        $labRequestsQuery = \App\Models\LabRequest::whereNotNull('returned_radiology_result_id')
            ->where('doctor_id', $user->doctor->id)
            ->with([
                'patient',
                'doctor',
                'returnedRadiologyResult.request.patient',
                'returnedRadiologyResult.request.radiologyTest',
                'returnedRadiologyResult.radiologist',
                'labResults'
            ])
            ->orderBy('created_at', 'desc');

        // Apply same search filter to lab requests
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $labRequestsQuery->where(function ($q) use ($searchTerm) {
                $q->whereHas('patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                });
            });
        }

        // Apply date filters to lab requests
        if (!empty($filters['from_date'])) {
            $labRequestsQuery->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $labRequestsQuery->whereDate('created_at', '<=', $filters['to_date']);
        }

        $labRequests = $labRequestsQuery->paginate(15)->withQueryString();

        return view('doctor.actions-after-radiology.additional-labs', [
            'results' => $results,
            'labRequests' => $labRequests,
            'filters' => $filters,
            'actionType' => 'Additional Lab Request'
        ]);
    }

    /**
     * Display patients with returned radiology results for Surgery action
     */
    public function surgeriesAfterRadiology(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view this page.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date']);
        
        // Get returned radiology results (Final or Preliminary) for this doctor
        // Only show results that haven't had surgeries created yet
        $query = \App\Models\RadiologyResult::whereHas('request', function($q) use ($user) {
                $q->where('doctor_id', $user->doctor->id);
            })
            ->whereIn('report_status', ['Final', 'Preliminary'])
            ->whereDoesntHave('surgeries') // Only show if no surgery already created
            ->with([
                'request.patient',
                'request.doctor',
                'request.radiologyTest.department',
                'radiologist'
            ])
            ->orderBy('reported_at', 'desc')
            ->orderBy('created_at', 'desc');

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('request.patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                });
            });
        }

        // Date filters - use reported_at if available, otherwise use study_time or created_at
        if (!empty($filters['from_date'])) {
            $query->where(function($q) use ($filters) {
                $q->whereNotNull('reported_at')
                  ->whereDate('reported_at', '>=', $filters['from_date'])
                  ->orWhere(function($q2) use ($filters) {
                      $q2->whereNull('reported_at')
                         ->where(function($q3) use ($filters) {
                             $q3->whereNotNull('study_time')
                                ->whereDate('study_time', '>=', $filters['from_date'])
                                ->orWhereDate('created_at', '>=', $filters['from_date']);
                         });
                  });
            });
        }
        if (!empty($filters['to_date'])) {
            $query->where(function($q) use ($filters) {
                $q->whereNotNull('reported_at')
                  ->whereDate('reported_at', '<=', $filters['to_date'])
                  ->orWhere(function($q2) use ($filters) {
                      $q2->whereNull('reported_at')
                         ->where(function($q3) use ($filters) {
                             $q3->whereNotNull('study_time')
                                ->whereDate('study_time', '<=', $filters['to_date'])
                                ->orWhereDate('created_at', '<=', $filters['to_date']);
                         });
                  });
            });
        }

        $results = $query->paginate(15)->withQueryString();

        // Also get existing surgeries created from radiology results
        $surgeriesQuery = \App\Models\Surgery::whereNotNull('returned_radiology_result_id')
            ->where('doctor_id', $user->doctor->id)
            ->with([
                'patient',
                'doctor',
                'appointment',
                'returnedRadiologyResult.request.patient',
                'returnedRadiologyResult.request.radiologyTest',
                'returnedRadiologyResult.radiologist'
            ])
            ->orderBy('created_at', 'desc');

        // Apply same search filter to surgeries
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $surgeriesQuery->where(function ($q) use ($searchTerm) {
                $q->whereHas('patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                })
                ->orWhere('surgery_type', 'like', "%{$searchTerm}%");
            });
        }

        // Apply date filters to surgeries
        if (!empty($filters['from_date'])) {
            $surgeriesQuery->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $surgeriesQuery->whereDate('created_at', '<=', $filters['to_date']);
        }

        $surgeries = $surgeriesQuery->paginate(15)->withQueryString();

        return view('doctor.actions-after-radiology.surgeries', [
            'results' => $results,
            'surgeries' => $surgeries,
            'filters' => $filters,
            'actionType' => 'Surgery'
        ]);
    }

    /**
     * Display patients with returned radiology results for Admission action
     */
    public function admissionsAfterRadiology(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view this page.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date']);
        
        // Get returned radiology results (Final or Preliminary) for this doctor
        // Only show results that haven't had admissions created yet
        $query = \App\Models\RadiologyResult::whereHas('request', function($q) use ($user) {
                $q->where('doctor_id', $user->doctor->id);
            })
            ->whereIn('report_status', ['Final', 'Preliminary'])
            ->whereDoesntHave('admissions') // Only show if no admission already created
            ->with([
                'request.patient',
                'request.doctor',
                'request.radiologyTest.department',
                'radiologist'
            ])
            ->orderBy('reported_at', 'desc')
            ->orderBy('created_at', 'desc');

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('request.patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                });
            });
        }

        // Date filters - use reported_at if available, otherwise use study_time or created_at
        if (!empty($filters['from_date'])) {
            $query->where(function($q) use ($filters) {
                $q->whereNotNull('reported_at')
                  ->whereDate('reported_at', '>=', $filters['from_date'])
                  ->orWhere(function($q2) use ($filters) {
                      $q2->whereNull('reported_at')
                         ->where(function($q3) use ($filters) {
                             $q3->whereNotNull('study_time')
                                ->whereDate('study_time', '>=', $filters['from_date'])
                                ->orWhereDate('created_at', '>=', $filters['from_date']);
                         });
                  });
            });
        }
        if (!empty($filters['to_date'])) {
            $query->where(function($q) use ($filters) {
                $q->whereNotNull('reported_at')
                  ->whereDate('reported_at', '<=', $filters['to_date'])
                  ->orWhere(function($q2) use ($filters) {
                      $q2->whereNull('reported_at')
                         ->where(function($q3) use ($filters) {
                             $q3->whereNotNull('study_time')
                                ->whereDate('study_time', '<=', $filters['to_date'])
                                ->orWhereDate('created_at', '<=', $filters['to_date']);
                         });
                  });
            });
        }

        $results = $query->paginate(15)->withQueryString();

        // Also get existing admissions created from radiology results
        $admissionsQuery = \App\Models\Admission::whereNotNull('returned_radiology_result_id')
            ->where('doctor_id', $user->doctor->id)
            ->with([
                'patient',
                'doctor',
                'ward',
                'appointment',
                'returnedRadiologyResult.request.patient',
                'returnedRadiologyResult.request.radiologyTest',
                'returnedRadiologyResult.radiologist'
            ])
            ->orderBy('created_at', 'desc');

        // Apply same search filter to admissions
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $admissionsQuery->where(function ($q) use ($searchTerm) {
                $q->whereHas('patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                })
                ->orWhereHas('ward', function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "%{$searchTerm}%");
                });
            });
        }

        // Apply date filters to admissions
        if (!empty($filters['from_date'])) {
            $admissionsQuery->whereDate('admission_date', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $admissionsQuery->whereDate('admission_date', '<=', $filters['to_date']);
        }

        $admissions = $admissionsQuery->paginate(15)->withQueryString();

        return view('doctor.actions-after-radiology.admissions', [
            'results' => $results,
            'admissions' => $admissions,
            'filters' => $filters,
            'actionType' => 'Admission'
        ]);
    }

    /**
     * Display patients with returned radiology results for Prescription action
     */
    public function prescriptionsAfterRadiology(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view this page.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date']);
        
        // Get returned radiology results (Final or Preliminary) for this doctor
        // Show all results - user can create multiple prescriptions if needed
        $query = \App\Models\RadiologyResult::whereHas('request', function($q) use ($user) {
                $q->where('doctor_id', $user->doctor->id);
            })
            ->whereIn('report_status', ['Final', 'Preliminary', 'Draft']) // Include Draft status as well
            ->with([
                'request.patient',
                'request.doctor',
                'request.radiologyTest.department',
                'radiologist'
            ])
            ->orderBy('reported_at', 'desc')
            ->orderBy('created_at', 'desc');

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('request.patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                });
            });
        }

        // Date filters - use reported_at if available, otherwise use study_time or created_at
        if (!empty($filters['from_date'])) {
            $query->where(function($q) use ($filters) {
                $q->whereNotNull('reported_at')
                  ->whereDate('reported_at', '>=', $filters['from_date'])
                  ->orWhere(function($q2) use ($filters) {
                      $q2->whereNull('reported_at')
                         ->where(function($q3) use ($filters) {
                             $q3->whereNotNull('study_time')
                                ->whereDate('study_time', '>=', $filters['from_date'])
                                ->orWhereDate('created_at', '>=', $filters['from_date']);
                         });
                  });
            });
        }
        if (!empty($filters['to_date'])) {
            $query->where(function($q) use ($filters) {
                $q->whereNotNull('reported_at')
                  ->whereDate('reported_at', '<=', $filters['to_date'])
                  ->orWhere(function($q2) use ($filters) {
                      $q2->whereNull('reported_at')
                         ->where(function($q3) use ($filters) {
                             $q3->whereNotNull('study_time')
                                ->whereDate('study_time', '<=', $filters['to_date'])
                                ->orWhereDate('created_at', '<=', $filters['to_date']);
                         });
                  });
            });
        }

        $results = $query->paginate(15)->withQueryString();

        // Also get existing prescriptions created from radiology results
        $prescriptionsQuery = \App\Models\Prescription::whereNotNull('returned_radiology_result_id')
            ->where('doctor_id', $user->doctor->id)
            ->with([
                'patient',
                'doctor',
                'returnedRadiologyResult.request.patient',
                'returnedRadiologyResult.request.radiologyTest',
                'returnedRadiologyResult.radiologist'
            ])
            ->orderBy('created_at', 'desc');

        // Apply same search filter to prescriptions
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $prescriptionsQuery->where(function ($q) use ($searchTerm) {
                $q->whereHas('patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                });
            });
        }

        // Apply date filters to prescriptions
        if (!empty($filters['from_date'])) {
            $prescriptionsQuery->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $prescriptionsQuery->whereDate('created_at', '<=', $filters['to_date']);
        }

        $prescriptions = $prescriptionsQuery->paginate(15)->withQueryString();

        return view('doctor.actions-after-radiology.prescriptions', [
            'results' => $results,
            'prescriptions' => $prescriptions,
            'filters' => $filters,
            'actionType' => 'Prescription'
        ]);
    }

    /**
     * Display patients with returned radiology results for New Radiology Request action
     */
    public function newRadiologyAfterRadiology(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view this page.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date']);
        
        // Get returned radiology results (Final or Preliminary) for this doctor
        // Show all results (not just those without additional requests)
        $query = \App\Models\RadiologyResult::whereHas('request', function($q) use ($user) {
                $q->where('doctor_id', $user->doctor->id);
            })
            ->whereIn('report_status', ['Final', 'Preliminary'])
            ->with([
                'request.patient',
                'request.doctor',
                'request.radiologyTest.department',
                'radiologist'
            ])
            ->orderBy('reported_at', 'desc')
            ->orderBy('created_at', 'desc');

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('request.patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                });
            });
        }

        // Date filters - use reported_at if available, otherwise use study_time or created_at
        if (!empty($filters['from_date'])) {
            $query->where(function($q) use ($filters) {
                $q->whereNotNull('reported_at')
                  ->whereDate('reported_at', '>=', $filters['from_date'])
                  ->orWhere(function($q2) use ($filters) {
                      $q2->whereNull('reported_at')
                         ->where(function($q3) use ($filters) {
                             $q3->whereNotNull('study_time')
                                ->whereDate('study_time', '>=', $filters['from_date'])
                                ->orWhereDate('created_at', '>=', $filters['from_date']);
                         });
                  });
            });
        }
        if (!empty($filters['to_date'])) {
            $query->where(function($q) use ($filters) {
                $q->whereNotNull('reported_at')
                  ->whereDate('reported_at', '<=', $filters['to_date'])
                  ->orWhere(function($q2) use ($filters) {
                      $q2->whereNull('reported_at')
                         ->where(function($q3) use ($filters) {
                             $q3->whereNotNull('study_time')
                                ->whereDate('study_time', '<=', $filters['to_date'])
                                ->orWhereDate('created_at', '<=', $filters['to_date']);
                         });
                  });
            });
        }

        $results = $query->paginate(15)->withQueryString();

        // Also get existing radiology requests created from radiology results
        $radiologyRequestsQuery = \App\Models\RadiologyRequest::whereNotNull('returned_radiology_result_id')
            ->where('doctor_id', $user->doctor->id)
            ->with([
                'patient',
                'doctor',
                'appointment',
                'radiologyTest',
                'returnedRadiologyResult.request.patient',
                'returnedRadiologyResult.request.radiologyTest',
                'returnedRadiologyResult.radiologist'
            ])
            ->orderBy('created_at', 'desc');

        // Apply same search filter to radiology requests
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $radiologyRequestsQuery->where(function ($q) use ($searchTerm) {
                $q->whereHas('patient', function ($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                })
                ->orWhere('request_number', 'like', "%{$searchTerm}%");
            });
        }

        // Apply date filters to radiology requests
        if (!empty($filters['from_date'])) {
            $radiologyRequestsQuery->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $radiologyRequestsQuery->whereDate('created_at', '<=', $filters['to_date']);
        }

        $radiologyRequests = $radiologyRequestsQuery->paginate(15)->withQueryString();

        return view('doctor.actions-after-radiology.new-radiology', [
            'results' => $results,
            'radiologyRequests' => $radiologyRequests,
            'filters' => $filters,
            'actionType' => 'New Radiology Request'
        ]);
    }
}
