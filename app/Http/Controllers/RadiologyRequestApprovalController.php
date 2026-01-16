<?php

namespace App\Http\Controllers;

use App\Models\RadiologyRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RadiologyRequestApprovalController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // Only Receptionist can approve (EXACTLY like Lab Request)
        $this->middleware(function ($request, $next) {
            if (strtolower(Auth::user()->role) !== 'receptionist') {
                abort(403, 'Only Receptionist can approve radiology requests');
            }
            return $next($request);
        });
    }

    /**
     * Approve a radiology request (Receptionist only - EXACTLY like Lab Request)
     */
    public function approve(Request $request, RadiologyRequest $radiologyRequest)
    {
        // Check if already approved
        if ($radiologyRequest->approved) {
            return back()->with('error', 'This radiology request has already been approved.');
        }

        DB::transaction(function () use ($radiologyRequest) {
            // Update radiology_requests table EXACTLY as specified
            $radiologyRequest->update([
                'approved' => true,
                'status' => RadiologyRequest::STATUS_APPROVED, // Use model constant
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);
        });

        // Success message (MANDATORY)
        return redirect()->back()->with('success', 'Radiology request approved successfully.');
    }

    /**
     * Reject a radiology request
     */
    public function reject(Request $request, RadiologyRequest $radiologyRequest)
    {
        $validated = $request->validate([
            'approval_notes' => 'required|string|max:1000',
        ]);

        DB::transaction(function () use ($radiologyRequest, $validated) {
            $radiologyRequest->update([
                'approval_status' => 'Rejected',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'approval_notes' => $validated['approval_notes'],
            ]);
        });

        return redirect()->route('radiology.requests.show', $radiologyRequest)
            ->with('warning', 'Radiology request has been rejected.');
    }
}

