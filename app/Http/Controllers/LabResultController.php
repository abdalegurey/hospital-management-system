<?php

namespace App\Http\Controllers;

use App\Models\LabRequest;
use App\Models\LabResult;
use App\Events\LabResultUploaded;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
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
        $hadExistingResults = $labRequest->labResults()->exists();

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

        return redirect()->route('lab-requests.view-results', $labRequest)
            ->with('success', $hadExistingResults ? 'Lab results updated successfully!' : 'Lab results submitted successfully!');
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
            // Lab technicians should be able to review all recorded lab results in history.
            // Payment/approval checks belong to request workflow, not historical result visibility.
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $isNumericSearch = ctype_digit($search);
            $resultsQuery->where(function ($query) use ($search, $isNumericSearch) {
                $query->whereHas('labRequest.patient', function ($patientQuery) use ($search, $isNumericSearch) {
                    $patientQuery->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"]);
                    if ($isNumericSearch) {
                        $patientQuery->orWhere('id', (int) $search);
                    }
                })->orWhereHas('labTest', function ($testQuery) use ($search) {
                    $testQuery->where('test_name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                })->orWhere('result_value', 'like', "%{$search}%")
                ->orWhereHas('labRequest', function ($labRequestQuery) use ($search, $isNumericSearch) {
                    if ($isNumericSearch) {
                        $labRequestQuery->where('id', (int) $search);
                    } else {
                        $labRequestQuery->whereRaw('1 = 0');
                    }
                    $labRequestQuery
                        ->orWhereHas('doctor', function ($doctorQuery) use ($search) {
                            $doctorQuery->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"]);
                        })
                        ->orWhereHas('receptionist', function ($receptionistQuery) use ($search) {
                            $receptionistQuery->where('name', 'like', "%{$search}%");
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

        // History should show one row per lab request (not one row per test result).
        $perRequestLatestIds = (clone $resultsQuery)
            ->whereNotNull('lab_request_id')
            ->selectRaw('MAX(id) as id')
            ->groupBy('lab_request_id');

        /** @var LengthAwarePaginator $labResults */
        $labResults = LabResult::with([
            'labTest',
            'technician',
            'labRequest.patient',
            'labRequest.doctor',
            'labRequest.receptionist',
        ])
            ->whereIn('id', $perRequestLatestIds)
            ->orderByDesc(\DB::raw('COALESCE(completed_at, created_at)'))
            ->paginate(20)
            ->appends($request->query());

        $severityCaseSql = "
            MAX(CASE
                WHEN LOWER(TRIM(COALESCE(status, ''))) = 'critical' THEN 3
                WHEN LOWER(TRIM(COALESCE(status, ''))) = 'abnormal' THEN 2
                WHEN LOWER(TRIM(COALESCE(status, ''))) = 'normal' THEN 1
                ELSE 0
            END)
        ";

        $allRequestSeverityRows = (clone $resultsQuery)
            ->whereNotNull('lab_request_id')
            ->selectRaw("
                lab_request_id,
                {$severityCaseSql} as severity,
                COUNT(*) as tests_count
            ")
            ->groupBy('lab_request_id')
            ->get();

        $statusCounts = (clone $resultsQuery)
            ->selectRaw("LOWER(TRIM(COALESCE(status, ''))) as normalized_status, COUNT(*) as total_count")
            ->groupBy('normalized_status')
            ->pluck('total_count', 'normalized_status');

        $summary = [
            'total' => (int) $statusCounts->sum(),
            'normal' => (int) ($statusCounts->get('normal', 0)),
            'abnormal' => (int) ($statusCounts->get('abnormal', 0)),
            'critical' => (int) ($statusCounts->get('critical', 0)),
        ];

        $pageRequestIds = $labResults->getCollection()
            ->pluck('lab_request_id')
            ->filter()
            ->unique()
            ->values();

        $pageRequestStats = (clone $resultsQuery)
            ->whereIn('lab_request_id', $pageRequestIds)
            ->selectRaw("
                lab_request_id,
                {$severityCaseSql} as severity,
                COUNT(*) as tests_count,
                SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'critical' THEN 1 ELSE 0 END) as critical_count,
                SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'abnormal' THEN 1 ELSE 0 END) as abnormal_count,
                SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) = 'normal' THEN 1 ELSE 0 END) as normal_count
            ")
            ->groupBy('lab_request_id')
            ->get()
            ->keyBy('lab_request_id');

        $labResults->setCollection(
            $labResults->getCollection()->map(function (LabResult $result) use ($pageRequestStats) {
                $stats = $pageRequestStats->get($result->lab_request_id);
                $severity = (int) ($stats->severity ?? 0);
                $result->tests_count = (int) ($stats->tests_count ?? 1);
                $result->critical_count = (int) ($stats->critical_count ?? 0);
                $result->abnormal_count = (int) ($stats->abnormal_count ?? 0);
                $result->normal_count = (int) ($stats->normal_count ?? 0);
                $result->group_status = match ($severity) {
                    3 => 'Critical',
                    2 => 'Abnormal',
                    1 => 'Normal',
                    default => ($result->status ?? 'Pending'),
                };
                return $result;
            })
        );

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
        $absolutePath = Storage::path('public/' . ltrim($labRequest->result_file_path, '/'));
        return response()->download($absolutePath);
    }
}
