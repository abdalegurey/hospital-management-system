<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Department;
use App\Models\User;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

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
            ->with('success', 'Doctor added successfully');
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
            ->with('success', 'Doctor updated successfully');
    }

    public function destroy(Doctor $doctor)
    {
        $doctor->delete();
        return redirect()->route('doctors.index')
            ->with('success', 'Doctor deleted successfully');
    }

    /**
     * Display doctor's appointments
     */
    public function appointments(Request $request)
    {
        $user = Auth::user();
        
        // Ensure user is a doctor and has a doctor profile
        if ($user->role !== 'Doctor' || !$user->doctor) {
            abort(403, 'Access denied. Only doctors can view appointments.');
        }

        $filters = $request->only(['search', 'status', 'date_range']);
        
        // Get appointments for this doctor
        $query = Appointment::where('doctor_id', $user->doctor->id)
            ->with(['patient', 'department'])
            ->orderBy('appointment_date', 'desc');

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('reason', 'like', "%{$searchTerm}%")
                  ->orWhereHas('patient', function ($q) use ($searchTerm) {
                      $q->where('first_name', 'like', "%{$searchTerm}%")
                        ->orWhere('last_name', 'like', "%{$searchTerm}%")
                        ->orWhere('phone', 'like', "%{$searchTerm}%")
                        ->orWhere('email', 'like', "%{$searchTerm}%");
                  });
            });
        }

        // Status filter
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Date range filter
        if (!empty($filters['date_range'])) {
            switch ($filters['date_range']) {
                case 'today':
                    $query->whereDate('appointment_date', today());
                    break;
                case 'week':
                    $query->whereBetween('appointment_date', [now()->startOfWeek(), now()->endOfWeek()]);
                    break;
                case 'month':
                    $query->whereMonth('appointment_date', now()->month)
                          ->whereYear('appointment_date', now()->year);
                    break;
            }
        }

        $appointments = $query->paginate(15)->withQueryString();

        $statusOptions = [
            'Scheduled' => 'Scheduled',
            'Confirmed' => 'Confirmed',
            'In Progress' => 'In Progress',
            'Completed' => 'Completed',
            'Cancelled' => 'Cancelled',
            'No Show' => 'No Show',
        ];

        return view('doctor.appointments', compact('appointments', 'filters', 'statusOptions'));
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
}
