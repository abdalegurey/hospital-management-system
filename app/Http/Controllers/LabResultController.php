<?php

namespace App\Http\Controllers;

use App\Models\LabRequest;
use App\Models\LabResult;
use App\Events\LabResultUploaded;
use Illuminate\Http\Request;

class LabResultController extends Controller
{
    /**
     * Show form to enter results for a lab request
     */
    public function create(LabRequest $labRequest)
    {
        if (auth()->user()->role !== 'Lab Technician' && auth()->user()->role !== 'Admin') {
            abort(403, 'Only Lab Technicians can enter results');
        }

        if ($labRequest->status !== 'Processing') {
            return back()->with('error', 'This request is not ready for result entry. Status must be "Processing".');
        }

        // Load relationships (not testDetails as it's a method, not a relationship)
        $labRequest->load(['patient', 'doctor', 'labResults']);
        
        return view('lab-results.create', compact('labRequest'));
    }

    /**
     * Store lab results
     */
    public function store(Request $request, LabRequest $labRequest)
    {
        $validated = $request->validate([
            'results' => 'required|array',
            'results.*.lab_test_id' => 'required|exists:lab_tests_management,id',
            'results.*.result_value' => 'required|string',
            'results.*.notes' => 'nullable|string',
            'results.*.normal_range' => 'nullable|string',
            'results.*.status' => 'nullable|in:Normal,Abnormal,Critical',
        ]);

        foreach ($validated['results'] as $result) {
            // Skip if result already exists
            $existingResult = LabResult::where('lab_request_id', $labRequest->id)
                ->where('lab_test_id', $result['lab_test_id'])
                ->first();

            if ($existingResult) {
                // Update existing result
                $existingResult->update([
                    'result_value' => $result['result_value'],
                    'notes' => $result['notes'] ?? null,
                    'normal_range' => $result['normal_range'] ?? null,
                    'status' => $result['status'] ?? null,
                    'technician_id' => auth()->id(),
                    'completed_at' => now(),
                ]);
            } else {
                // Create new result
                LabResult::create([
                    'lab_request_id' => $labRequest->id,
                    'lab_test_id' => $result['lab_test_id'],
                    'result_value' => $result['result_value'],
                    'notes' => $result['notes'] ?? null,
                    'normal_range' => $result['normal_range'] ?? null,
                    'status' => $result['status'] ?? null,
                    'technician_id' => auth()->id(),
                    'completed_at' => now(),
                ]);
            }
        }

        // Check if all results are entered
        if ($labRequest->areAllResultsEntered()) {
            $labRequest->update([
                'status' => 'Completed',
                'completed_at' => now(),
            ]);
            
            // Trigger notification to the doctor who created the request
            event(new LabResultUploaded($labRequest));
        }

        return redirect()->route('lab-requests.show', $labRequest)
            ->with('success', 'Lab results submitted successfully!');
    }
}
