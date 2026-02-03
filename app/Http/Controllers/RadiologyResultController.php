<?php

namespace App\Http\Controllers;

use App\Models\RadiologyRequest;
use App\Models\RadiologyResult;
use App\Models\RadiologyImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class RadiologyResultController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show form to enter radiology results
     */
    public function create(RadiologyRequest $radiologyRequest)
    {
        $user = Auth::user();
        
        // Only Radiologist and Admin can enter results
        if (!in_array($user->role, ['Radiologist', 'Admin'])) {
            abort(403, 'Only Radiologists can enter radiology results.');
        }

        // Check if payment is completed (Paid or Partial) OR if request is approved
        $isPaid = in_array($radiologyRequest->payment_status, ['Paid', 'Partial']);
        $isApproved = $radiologyRequest->approved === true 
                   || $radiologyRequest->approval_status === 'Approved' 
                   || $radiologyRequest->status === 'Approved';
        
        if (!$isPaid && !$isApproved) {
            return back()->with('error', 'This request is not ready for result entry. Payment must be completed (Paid or Partial) or the request must be approved.');
        }

        // Check if result already exists
        if ($radiologyRequest->result) {
            return redirect()->route('radiology.requests.show', $radiologyRequest)
                ->with('info', 'Results have already been entered for this request.');
        }

        $radiologyRequest->load(['patient', 'doctor', 'radiologyTest.department', 'equipment', 'appointment']);

        return view('radiology.results.create', compact('radiologyRequest'));
    }

    /**
     * Store radiology results
     */
    public function store(Request $request, RadiologyRequest $radiologyRequest)
    {
        $user = Auth::user();
        
        // Only Radiologist and Admin can submit results
        if (!in_array($user->role, ['Radiologist', 'Admin'])) {
            abort(403, 'Only Radiologists can submit radiology results.');
        }

        // Check if payment is completed (Paid or Partial) OR if request is approved
        $isPaid = in_array($radiologyRequest->payment_status, ['Paid', 'Partial']);
        $isApproved = $radiologyRequest->approved === true 
                   || $radiologyRequest->approval_status === 'Approved' 
                   || $radiologyRequest->status === 'Approved';
        
        if (!$isPaid && !$isApproved) {
            return back()->with('error', 'Payment must be completed (Paid or Partial) or the request must be approved before submitting results.');
        }

        // Check if result already exists
        if ($radiologyRequest->result) {
            return redirect()->route('radiology.requests.show', $radiologyRequest)
                ->with('error', 'Results have already been entered for this request.');
        }

        $validated = $request->validate([
            'findings' => 'required|string',
            'impression' => 'required|string',
            'recommendation' => 'nullable|string',
            'technical_notes' => 'nullable|string',
            'report_status' => 'required|in:Draft,Preliminary,Final,Amended',
            'equipment_id' => 'nullable|exists:radiology_equipment,id',
            'technician_id' => 'nullable|exists:users,id',
            'study_date' => 'nullable|date',
            'study_time' => 'nullable|date_format:H:i', // Accepts time format (HH:mm) like "17:20"
            'images' => 'nullable|array',
            'images.*' => 'file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        // Get radiologist (current user if they are a doctor/radiologist)
        $radiologistId = null;
        if ($user->role === 'Radiologist' && $user->doctor) {
            $radiologistId = $user->doctor->id;
        }

        // Combine study_date and study_time into a datetime for study_time field
        // study_time comes as "HH:mm" format from the time input
        $studyDateTime = null;
        if (!empty($validated['study_date'])) {
            $studyDate = $validated['study_date'];
            $studyTime = $validated['study_time'] ?? '00:00';
            // Combine date and time into datetime: "2025-12-09 17:20:00"
            $studyDateTime = \Carbon\Carbon::parse($studyDate . ' ' . $studyTime);
        } else {
            $studyDateTime = now();
        }

        // Create radiology result
        $radiologyResult = RadiologyResult::create([
            'radiology_request_id' => $radiologyRequest->id,
            'radiologist_id' => $radiologistId,
            'technician_id' => $validated['technician_id'] ?? null,
            'equipment_id' => $validated['equipment_id'] ?? $radiologyRequest->radiology_equipment_id,
            'findings' => $validated['findings'],
            'impression' => $validated['impression'],
            'recommendation' => $validated['recommendation'] ?? null,
            'technical_notes' => $validated['technical_notes'] ?? null,
            'report_status' => $validated['report_status'],
            'study_date' => $validated['study_date'] ? \Carbon\Carbon::parse($validated['study_date']) : now(),
            'study_time' => $studyDateTime, // Store as datetime combining date and time
            'reported_at' => $validated['report_status'] === 'Final' ? now() : null,
        ]);

        // Handle image uploads
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('radiology-images', 'public');
                RadiologyImage::create([
                    'radiology_result_id' => $radiologyResult->id,
                    'image_path' => $path, // Changed from file_path to image_path
                    'original_filename' => $image->getClientOriginalName(), // Changed from file_name to original_filename
                    'file_size' => $image->getSize(),
                    'file_type' => $image->getMimeType(),
                ]);
            }
        }

        // Update request status
        $radiologyRequest->update([
            'status' => $validated['report_status'] === 'Final' ? 'Completed' : 'In Progress',
        ]);

        $message = 'Radiology results submitted successfully!';
        if ($validated['report_status'] === 'Final') {
            $message .= ' The requesting doctor has been notified.';
        }

        return redirect()->route('radiology.requests.show', $radiologyRequest)
            ->with('success', $message);
    }

    /**
     * Display radiology results history
     */
    public function history(Request $request)
    {
        $user = Auth::user();
        
        if ($user->role !== 'Radiologist' && $user->role !== 'Admin') {
            abort(403, 'Access denied. Only Radiologists can view results history.');
        }

        $filters = $request->only(['search', 'from_date', 'to_date', 'report_status']);
        
        $query = RadiologyResult::with([
            'request.patient',
            'request.doctor',
            'request.radiologyTest.department',
            'radiologist',
            'technician',
            'equipment'
        ]);

        // Filter by radiologist if not admin
        if ($user->role === 'Radiologist' && $user->doctor) {
            $query->where('radiologist_id', $user->doctor->id);
        }

        // Search filter
        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function($q) use ($searchTerm) {
                $q->whereHas('request.patient', function($q) use ($searchTerm) {
                    $q->where('first_name', 'like', "%{$searchTerm}%")
                      ->orWhere('last_name', 'like', "%{$searchTerm}%")
                      ->orWhere('phone', 'like', "%{$searchTerm}%");
                })
                ->orWhereHas('request.radiologyTest', function($q) use ($searchTerm) {
                    $q->where('test_name', 'like', "%{$searchTerm}%")
                      ->orWhere('name', 'like', "%{$searchTerm}%");
                });
            });
        }

        // Date filters
        if (!empty($filters['from_date'])) {
            $query->whereDate('reported_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('reported_at', '<=', $filters['to_date']);
        }

        // Report status filter
        if (!empty($filters['report_status'])) {
            $query->where('report_status', $filters['report_status']);
        }

        $results = $query->orderBy('reported_at', 'desc')
            ->paginate(20)->withQueryString();

        return view('radiology.results.history', [
            'results' => $results,
            'filters' => $filters
        ]);
    }

    /**
     * Show the form for editing a radiology result
     */
    public function edit(RadiologyResult $radiologyResult)
    {
        $user = Auth::user();
        
        // Only Radiologist and Admin can edit results
        if (!in_array($user->role, ['Radiologist', 'Admin'])) {
            abort(403, 'Only Radiologists can edit radiology results.');
        }

        // Filter by radiologist if not admin
        if ($user->role === 'Radiologist' && $user->doctor) {
            if ($radiologyResult->radiologist_id !== $user->doctor->id) {
                abort(403, 'You can only edit your own results.');
            }
        }

        $radiologyResult->load([
            'request.patient',
            'request.doctor',
            'request.radiologyTest.department',
            'radiologist',
            'technician',
            'equipment',
            'images' // Load existing images
        ]);

        // Get equipment list for dropdown
        $equipmentList = \App\Models\RadiologyEquipment::where('status', 'Operational')->get();
        
        // Get technicians list
        $technicians = \App\Models\User::whereIn('role', ['Lab_Technician', 'Radiologist'])->get();

        return view('radiology.results.edit', compact('radiologyResult', 'equipmentList', 'technicians'));
    }

    /**
     * Update a radiology result
     */
    public function update(Request $request, RadiologyResult $radiologyResult)
    {
        $user = Auth::user();
        
        // Only Radiologist and Admin can update results
        if (!in_array($user->role, ['Radiologist', 'Admin'])) {
            abort(403, 'Only Radiologists can update radiology results.');
        }

        // Filter by radiologist if not admin
        if ($user->role === 'Radiologist' && $user->doctor) {
            if ($radiologyResult->radiologist_id !== $user->doctor->id) {
                abort(403, 'You can only update your own results.');
            }
        }

        $validated = $request->validate([
            'findings' => 'required|string',
            'impression' => 'required|string',
            'recommendation' => 'nullable|string',
            'technical_notes' => 'nullable|string',
            'report_status' => 'required|in:Draft,Preliminary,Final,Amended',
            'equipment_id' => 'nullable|exists:radiology_equipment,id',
            'technician_id' => 'nullable|exists:users,id',
            'study_date' => 'nullable|date',
            'study_time' => 'nullable|date_format:H:i',
            'images' => 'nullable|array',
            'images.*' => 'file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        // Combine study_date and study_time into a datetime for study_time field
        $studyDateTime = null;
        if (!empty($validated['study_date'])) {
            $studyDate = $validated['study_date'];
            $studyTime = $validated['study_time'] ?? '00:00';
            $studyDateTime = \Carbon\Carbon::parse($studyDate . ' ' . $studyTime);
        } else {
            $studyDateTime = $radiologyResult->study_time ?? now();
        }

        // Update radiology result
        $radiologyResult->update([
            'technician_id' => $validated['technician_id'] ?? $radiologyResult->technician_id,
            'equipment_id' => $validated['equipment_id'] ?? $radiologyResult->equipment_id,
            'findings' => $validated['findings'],
            'impression' => $validated['impression'],
            'recommendation' => $validated['recommendation'] ?? null,
            'technical_notes' => $validated['technical_notes'] ?? null,
            'report_status' => $validated['report_status'],
            'study_date' => $validated['study_date'] ? \Carbon\Carbon::parse($validated['study_date']) : $radiologyResult->study_date,
            'study_time' => $studyDateTime,
            'reported_at' => $validated['report_status'] === 'Final' ? ($radiologyResult->reported_at ?? now()) : null,
        ]);

        // Handle new image uploads
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('radiology-images', 'public');
                RadiologyImage::create([
                    'radiology_result_id' => $radiologyResult->id,
                    'image_path' => $path,
                    'original_filename' => $image->getClientOriginalName(),
                    'file_size' => $image->getSize(),
                    'file_type' => $image->getMimeType(),
                ]);
            }
        }

        // Update request status
        if ($radiologyResult->request) {
            $radiologyResult->request->update([
                'status' => $validated['report_status'] === 'Final' ? 'Completed' : 'In Progress',
            ]);
        }

        return redirect()->route('radiology.results.history')
            ->with('success', 'Radiology result updated successfully!');
    }
}

