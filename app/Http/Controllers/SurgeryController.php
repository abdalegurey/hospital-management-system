<?php

namespace App\Http\Controllers;

use App\Models\Surgery;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\SurgeryFile;
use App\Events\SurgeryScheduled;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SurgeryController extends Controller
{
    protected $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    /**
     * Display all surgeries
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status', 'start_date', 'end_date']);
        
        $surgeries = Surgery::with(['patient', 'doctor', 'appointment'])
            ->when($filters['search'] ?? null, function ($query) use ($filters) {
                $query->where('surgery_type', 'like', "%{$filters['search']}%")
                    ->orWhereHas('patient', function ($q) use ($filters) {
                        $q->where('first_name', 'like', "%{$filters['search']}%")
                          ->orWhere('last_name', 'like', "%{$filters['search']}%");
                    });
            })
            ->when($filters['status'] ?? null, function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when($filters['start_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('scheduled_date', '>=', $filters['start_date']);
            })
            ->when($filters['end_date'] ?? null, function ($query) use ($filters) {
                $query->whereDate('scheduled_date', '<=', $filters['end_date']);
            })
            ->orderBy('scheduled_date', 'desc')
            ->paginate(15);

        $statusOptions = Surgery::getStatusOptions();

        return view('surgeries.index', compact('surgeries', 'statusOptions', 'filters'));
    }

    /**
     * Show form to schedule surgery
     */
    public function create()
    {
        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::orderBy('first_name')->get();
        $appointments = Appointment::with(['patient', 'doctor'])
            ->where('status', 'Scheduled')
            ->orderBy('appointment_date', 'desc')
            ->get();

        return view('surgeries.create', compact('patients', 'doctors', 'appointments'));
    }

    /**
     * Store new surgery
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'appointment_id' => 'nullable|exists:appointments,id',
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'surgery_type' => 'required|string|max:255',
            'description' => 'nullable|string',
            'scheduled_date' => 'required|date|after:now',
            'estimated_duration' => 'required|integer|min:15',
            'operation_room' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $surgery = Surgery::create($validated);

        // ✅ Dispatch event - Surgery Dashboard receives update in real-time
        SurgeryScheduled::dispatch($surgery);

        return redirect()->route('surgeries.show', $surgery)
            ->with('success', 'Surgery scheduled and sent to surgery department');
    }

    /**
     * Display surgery details
     */
    public function show(Surgery $surgery)
    {
        $surgery->load(['patient', 'doctor', 'appointment', 'files', 'voiceNotes']);
        return view('surgeries.show', compact('surgery'));
    }

    /**
     * Show form to edit surgery
     */
    public function edit(Surgery $surgery)
    {
        $surgery->load(['patient', 'doctor']);
        $patients = Patient::orderBy('first_name')->get();
        $doctors = Doctor::orderBy('first_name')->get();

        return view('surgeries.edit', compact('surgery', 'patients', 'doctors'));
    }

    /**
     * Update surgery
     */
    public function update(Request $request, Surgery $surgery)
    {
        $validated = $request->validate([
            'surgery_type' => 'required|string|max:255',
            'description' => 'nullable|string',
            'scheduled_date' => 'required|date',
            'estimated_duration' => 'required|integer|min:15',
            'operation_room' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $surgery->update($validated);

        return redirect()->route('surgeries.show', $surgery)
            ->with('success', 'Surgery updated successfully');
    }

    /**
     * Update surgery status
     */
    public function updateStatus(Request $request, Surgery $surgery)
    {
        $validated = $request->validate([
            'status' => 'required|in:Scheduled,In Progress,Completed,Cancelled',
        ]);

        $oldStatus = $surgery->status;
        $surgery->update(['status' => $validated['status']]);

        // ✅ If surgery completed, auto-generate invoice
        if ($validated['status'] === 'Completed' && $oldStatus !== 'Completed') {
            $this->invoiceService->generateSurgeryInvoice($surgery);
        }

        return redirect()->route('surgeries.show', $surgery)
            ->with('success', 'Surgery status updated successfully');
    }

    /**
     * Upload surgery file/report
     */
    public function uploadFile(Request $request, Surgery $surgery)
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'file_type' => 'required|in:report,image,video,document',
            'description' => 'nullable|string',
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('surgeries', 'public');

            SurgeryFile::create([
                'surgery_id' => $surgery->id,
                'file_type' => $validated['file_type'],
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'description' => $validated['description'],
                'uploaded_by' => Auth::id(),
            ]);
        }

        return back()->with('success', 'Surgery file uploaded successfully');
    }

    /**
     * Delete surgery file
     */
    public function deleteFile(SurgeryFile $file)
    {
        Storage::disk('public')->delete($file->file_path);
        $file->delete();

        return back()->with('success', 'Surgery file deleted successfully');
    }

    /**
     * Delete surgery
     */
    public function destroy(Surgery $surgery)
    {
        $surgery->delete();
        return redirect()->route('surgeries.index')
            ->with('success', 'Surgery deleted successfully');
    }
}
