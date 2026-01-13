<?php

namespace App\Http\Controllers;

use App\Models\LabRequest;
use App\Models\LabResult;
use App\Events\LabResultUploaded;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LabResultController extends Controller
{
    /**
     * Show form to enter results for a lab request
     */
    public function create(LabRequest $labRequest)
    {
        $user = auth()->user();
        $hasSpatieRoles = method_exists($user, 'hasRole');
        $isLabTech = in_array($user->role, ['Lab Technician', 'Lab_Technician'], true)
            || ($hasSpatieRoles && ($user->hasRole('Lab Technician') || $user->hasRole('Lab_Technician')));
        $isAdmin = in_array($user->role, ['Admin', 'admin'], true)
            || ($hasSpatieRoles && $user->hasRole('Admin'));
        if (!($isLabTech || $isAdmin)) {
            abort(403, 'Only Lab Technicians can enter results');
        }

        // Allow result entry for In Progress status OR approved payment statuses (Paid, Partial, Unpaid Allowed)
        $allowedStatuses = [LabRequest::STATUS_IN_PROGRESS];
        $allowedPaymentStatuses = ['Paid', 'Partial', 'Unpaid Allowed'];
        
        if (!in_array($labRequest->status, $allowedStatuses) && 
            !in_array($labRequest->payment_status, $allowedPaymentStatuses)) {
            return back()->with('error', 'This request is not ready for result entry. Payment must be approved (Paid, Partial, or Unpaid Allowed).');
        }

        // Load relationships (not testDetails as it's a method, not a relationship)
        $labRequest->load(['patient', 'doctor', 'receptionist', 'labResults']);
        
        return view('lab-results.create', compact('labRequest'));
    }

    /**
     * Store lab results
     */
    public function store(Request $request, LabRequest $labRequest)
    {
        $validated = $request->validate([
            'results' => 'nullable|array',
            'results.*.lab_test_id' => 'required_with:results.*|exists:lab_tests_management,id',
            'results.*.result_value' => 'required_with:results.*|string',
            'results.*.notes' => 'nullable|string',
            'results.*.normal_range' => 'nullable|string',
            'results.*.status' => 'nullable|in:Normal,Abnormal,Critical',
            'result_summary' => 'nullable|string|max:5000',
            'result_file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png,txt|max:10240',
        ]);

        if (!empty($validated['results'])) {
            foreach ($validated['results'] as $result) {
                $existingResult = LabResult::where('lab_request_id', $labRequest->id)
                    ->where('lab_test_id', $result['lab_test_id'])
                    ->first();

                if ($existingResult) {
                    $existingResult->update([
                        'result_value' => $result['result_value'],
                        'notes' => $result['notes'] ?? null,
                        'normal_range' => $result['normal_range'] ?? null,
                        'status' => $result['status'] ?? null,
                        'technician_id' => auth()->id(),
                        'completed_at' => now(),
                    ]);
                } else {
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
        }

        $updates = [
            'result_status' => 'Processing',
        ];

        if (!empty($validated['result_summary'])) {
            $updates['result_summary'] = $validated['result_summary'];
        }

        if ($request->hasFile('result_file')) {
            if ($labRequest->result_file_path) {
                Storage::disk('public')->delete($labRequest->result_file_path);
            }
            $updates['result_file_path'] = $request->file('result_file')->store('lab-results', 'public');
        }

        if (!empty($validated['result_summary']) || $request->hasFile('result_file')) {
            $updates['result_uploaded_at'] = now();
        }

        // Check if all results are entered
        if ($labRequest->areAllResultsEntered()) {
            $updates = array_merge($updates, [
                'status' => 'Completed',
                'result_status' => 'completed',
                'completed_at' => now(),
                'lab_status' => 'processed',
                'lab_technician_id' => auth()->id(),
                'processed_date' => now(),
            ]);
            
            // Trigger notification to the doctor who created the request
            event(new LabResultUploaded($labRequest));
        }

        $labRequest->update($updates);

        return redirect()->route('lab-requests.show', $labRequest)
            ->with('success', 'Lab results submitted successfully!');
    }

    /**
     * Display history of lab results with filtering options
     */
    public function history(Request $request)
    {
        $user = auth()->user();
        $hasSpatieRoles = method_exists($user, 'hasRole');

        $isLabTechnician = in_array($user->role, ['Lab Technician', 'Lab_Technician'], true)
            || ($hasSpatieRoles && $user->hasRole('Lab_Technician'));
        $isAdmin = in_array($user->role, ['Admin', 'admin'], true)
            || ($hasSpatieRoles && $user->hasRole('Admin'));
        $isDoctor = in_array($user->role, ['Doctor'], true)
            || ($hasSpatieRoles && $user->hasRole('Doctor'));

        if (!($isLabTechnician || $isAdmin || $isDoctor)) {
            abort(403, 'You are not authorized to view lab result history.');
        }

        $filters = $request->only(['search', 'status', 'from_date', 'to_date', 'period']);

        $resultsQuery = LabResult::with([
            'labTest',
            'technician',
            'labRequest.patient',
            'labRequest.doctor',
            'labRequest.receptionist',
        ])->where(function($q) {
            // Include results that have completed_at OR created_at (for older results)
            $q->whereNotNull('completed_at')
              ->orWhereNotNull('created_at');
        });

        // Apply role-based filters
        if ($isAdmin) {
            // Admin can see all results - no additional filtering needed
        } elseif ($isDoctor && !$isAdmin) {
            if (!$user->doctor) {
                abort(403, 'Doctor profile not found.');
            }
            $doctorId = $user->doctor->id;
            $resultsQuery->whereHas('labRequest', function ($query) use ($doctorId) {
                $query->where('doctor_id', $doctorId);
            });
        } elseif ($isLabTechnician && !$isAdmin) {
            // Lab Technicians can see:
            // 1. Results where lab request exists and has payment (Paid/Partial) OR approved unpaid
            // 2. Results where lab request doesn't exist (legacy data)
            $resultsQuery->where(function($q) {
                $q->whereHas('labRequest', function ($query) {
                    $query->where(function($subQ) {
                        // Option 1: Paid or Partial with payment amount > 0
                        $subQ->where(function($paymentQ) {
                            $paymentQ->whereIn('payment_status', ['Paid', 'Partial'])
                                    ->where('paid_amount', '>', 0);
                        })
                        // Option 2: Approved unpaid requests
                        ->orWhere(function($approvedQ) {
                            $approvedQ->where('approved_unpaid', true)
                                     ->where('approval_status', 'Approved');
                        })
                        // Option 3: Any request with paid_amount > 0 (catch-all for different payment status labels)
                        ->orWhere('paid_amount', '>', 0);
                    });
                })
                // Option 4: Results without lab requests (legacy data)
                ->orWhereDoesntHave('labRequest');
            });
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $resultsQuery->where(function ($query) use ($search) {
                $query->whereHas('labRequest.patient', function ($patientQuery) use ($search) {
                    $patientQuery->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"])
                        ->orWhere('id', $search);
                })->orWhereHas('labTest', function ($testQuery) use ($search) {
                    $testQuery->where('test_name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                })->orWhere('result_value', 'like', "%{$search}%")
                ->orWhereHas('labRequest', function ($labRequestQuery) use ($search) {
                    $labRequestQuery->where('id', $search)
                        ->orWhereHas('doctor', function ($doctorQuery) use ($search) {
                            $doctorQuery->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"]);
                        });
                });
            });
        }

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $resultsQuery->where('status', $filters['status']);
        }

        if (!empty($filters['from_date'])) {
            $resultsQuery->where(function($q) use ($filters) {
                $q->whereDate('completed_at', '>=', $filters['from_date'])
                  ->orWhere(function($subQ) use ($filters) {
                      $subQ->whereNull('completed_at')
                           ->whereDate('created_at', '>=', $filters['from_date']);
                  });
            });
        }

        if (!empty($filters['to_date'])) {
            $resultsQuery->where(function($q) use ($filters) {
                $q->whereDate('completed_at', '<=', $filters['to_date'])
                  ->orWhere(function($subQ) use ($filters) {
                      $subQ->whereNull('completed_at')
                           ->whereDate('created_at', '<=', $filters['to_date']);
                  });
            });
        }

        if (!empty($filters['period']) && in_array($filters['period'], ['today', 'week', 'month', 'year'], true)) {
            $now = now();
            switch ($filters['period']) {
                case 'today':
                    $resultsQuery->where(function($q) use ($now) {
                        $q->whereDate('completed_at', $now->toDateString())
                          ->orWhere(function($subQ) use ($now) {
                              $subQ->whereNull('completed_at')
                                   ->whereDate('created_at', $now->toDateString());
                          });
                    });
                    break;
                case 'week':
                    $weekStart = $now->copy()->startOfWeek();
                    $resultsQuery->where(function($q) use ($weekStart, $now) {
                        $q->whereBetween('completed_at', [$weekStart, $now])
                          ->orWhere(function($subQ) use ($weekStart, $now) {
                              $subQ->whereNull('completed_at')
                                   ->whereBetween('created_at', [$weekStart, $now]);
                          });
                    });
                    break;
                case 'month':
                    $monthStart = $now->copy()->startOfMonth();
                    $monthEnd = $now->copy()->endOfDay();
                    $resultsQuery->where(function($q) use ($monthStart, $monthEnd) {
                        $q->where(function($dateQ) use ($monthStart, $monthEnd) {
                            $dateQ->whereNotNull('completed_at')
                                  ->whereBetween('completed_at', [$monthStart, $monthEnd]);
                        })->orWhere(function($subQ) use ($monthStart, $monthEnd) {
                            $subQ->whereNull('completed_at')
                                 ->whereNotNull('created_at')
                                 ->whereBetween('created_at', [$monthStart, $monthEnd]);
                        });
                    });
                    break;
                case 'year':
                    $yearStart = $now->copy()->startOfYear();
                    $resultsQuery->where(function($q) use ($yearStart, $now) {
                        $q->whereBetween('completed_at', [$yearStart, $now])
                          ->orWhere(function($subQ) use ($yearStart, $now) {
                              $subQ->whereNull('completed_at')
                                   ->whereBetween('created_at', [$yearStart, $now]);
                          });
                    });
                    break;
            }
        }

        $resultsQuery->orderByDesc(\DB::raw('COALESCE(completed_at, created_at)'));

        $summaryQuery = clone $resultsQuery;

        $labResults = $resultsQuery->paginate(20)->withQueryString();

        $summary = [
            'total' => $labResults->total(),
            'normal' => (clone $summaryQuery)->where('status', 'Normal')->count(),
            'abnormal' => (clone $summaryQuery)->where('status', 'Abnormal')->count(),
            'critical' => (clone $summaryQuery)->where('status', 'Critical')->count(),
        ];

        return view('lab-results.history', [
            'labResults' => $labResults,
            'filters' => $filters,
            'summary' => $summary,
        ]);
    }

    /**
     * Show edit form for a single lab result
     */
    public function edit(LabResult $labResult)
    {
        $user = auth()->user();
        $hasSpatieRoles = method_exists($user, 'hasRole');
        $isLabTech = in_array($user->role, ['Lab Technician', 'Lab_Technician'], true)
            || ($hasSpatieRoles && ($user->hasRole('Lab Technician') || $user->hasRole('Lab_Technician')));
        $isAdmin = in_array($user->role, ['Admin', 'admin'], true)
            || ($hasSpatieRoles && $user->hasRole('Admin'));
        
        if (!($isLabTech || $isAdmin)) {
            abort(403, 'Only Lab Technicians can edit results');
        }

        $labResult->load(['labRequest.patient', 'labRequest.doctor', 'labRequest.receptionist', 'labTest', 'technician']);
        
        return view('lab-results.edit', compact('labResult'));
    }

    /**
     * Update a single lab result
     */
    public function update(Request $request, LabResult $labResult)
    {
        $user = auth()->user();
        $hasSpatieRoles = method_exists($user, 'hasRole');
        $isLabTech = in_array($user->role, ['Lab Technician', 'Lab_Technician'], true)
            || ($hasSpatieRoles && ($user->hasRole('Lab Technician') || $user->hasRole('Lab_Technician')));
        $isAdmin = in_array($user->role, ['Admin', 'admin'], true)
            || ($hasSpatieRoles && $user->hasRole('Admin'));
        
        if (!($isLabTech || $isAdmin)) {
            abort(403, 'Only Lab Technicians can update results');
        }

        $validated = $request->validate([
            'result_value' => 'required|string',
            'normal_range' => 'nullable|string',
            'status' => 'nullable|in:Normal,Abnormal,Critical',
            'notes' => 'nullable|string',
        ]);

        $labResult->update([
            'result_value' => $validated['result_value'],
            'normal_range' => $validated['normal_range'] ?? null,
            'status' => $validated['status'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'technician_id' => auth()->id(),
            'completed_at' => now(),
        ]);

        return redirect()->route('lab-results.history')
            ->with('success', 'Lab result updated successfully!');
    }

    /**
     * Download the attached result file for a lab request, if present.
     * This avoids relying on the public/storage symlink.
     */
    public function downloadAttachment(LabRequest $labRequest)
    {
        if (!$labRequest->result_file_path) {
            abort(404, 'No attachment found for this lab request.');
        }
        // Authorization: allow Admin, Doctor for that request, and Lab Technicians
        $user = auth()->user();
        $hasSpatie = method_exists($user, 'hasRole');
        $isAdmin = in_array($user->role, ['Admin','admin'], true) || ($hasSpatie && $user->hasRole('Admin'));
        $isLabTech = in_array($user->role, ['Lab Technician','Lab_Technician'], true) || ($hasSpatie && ($user->hasRole('Lab Technician') || $user->hasRole('Lab_Technician')));
        $isDoctorForRequest = $labRequest->doctor && $labRequest->doctor->user_id === $user->id;
        if (!($isAdmin || $isLabTech || $isDoctorForRequest)) {
            abort(403, 'Not authorized to download this attachment.');
        }
        return Storage::disk('public')->download($labRequest->result_file_path);
    }
}
