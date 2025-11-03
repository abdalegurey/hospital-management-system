<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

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
}
