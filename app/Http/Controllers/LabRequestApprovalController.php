<?php

namespace App\Http\Controllers;

use App\Models\LabRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LabRequestApprovalController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // Only Admin and Accountant can approve
        $this->middleware(function ($request, $next) {
            if (!in_array(strtolower(Auth::user()->role), ['admin', 'accountant'])) {
                abort(403, 'Only Admin and Accountant can approve lab requests');
            }
            return $next($request);
        });
    }

    /**
     * Approve a lab request
     */
    public function approve(Request $request, LabRequest $labRequest)
    {
        $validated = $request->validate([
            'approval_notes' => 'nullable|string|max:1000',
        ]);

        // Check if payment has been made
        if ($labRequest->payment_status === 'Unpaid' || ($labRequest->paid_amount ?? 0) <= 0) {
            return back()->with('error', 'Cannot approve lab request without payment. Payment must be recorded first.');
        }

        DB::transaction(function () use ($labRequest, $validated) {
            $labRequest->update([
                'approval_status' => 'Approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'approval_notes' => $validated['approval_notes'] ?? null,
            ]);

            // Update status to allow processing after approval
            if (in_array($labRequest->status, ['Pending Payment', 'Processing'])) {
                $labRequest->update([
                    'status' => 'Processing',
                ]);
            }
        });

        return redirect()->route('lab-requests.show', $labRequest)
            ->with('success', 'Lab request approved successfully. Processing can now proceed.');
    }

    /**
     * Reject a lab request
     */
    public function reject(Request $request, LabRequest $labRequest)
    {
        $validated = $request->validate([
            'approval_notes' => 'required|string|max:1000',
        ]);

        DB::transaction(function () use ($labRequest, $validated) {
            $labRequest->update([
                'approval_status' => 'Rejected',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'approval_notes' => $validated['approval_notes'],
            ]);
        });

        return redirect()->route('lab-requests.show', $labRequest)
            ->with('warning', 'Lab request has been rejected.');
    }
}

