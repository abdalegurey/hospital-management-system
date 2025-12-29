@extends('layouts.pdf')

@section('title', 'Patient Full Services Summary - ' . $globalAppointmentCode)

@section('styles')
<style>
    body {
        font-size: 11px;
    }
    .header-section {
        text-align: center;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 3px solid #10b981;
    }
    .hospital-name {
        font-size: 24px;
        font-weight: bold;
        color: #059669;
        margin-bottom: 5px;
    }
    .document-title {
        font-size: 18px;
        color: #374151;
        margin-bottom: 10px;
    }
    .global-code {
        font-size: 28px;
        font-weight: bold;
        color: #dc2626;
        letter-spacing: 2px;
        margin: 15px 0;
        padding: 10px;
        background: #fef2f2;
        border: 2px solid #dc2626;
        border-radius: 5px;
    }
    .patient-info {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        padding: 20px;
        margin-bottom: 25px;
        border-radius: 8px;
        color: white;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    .patient-info-title {
        font-size: 20px;
        font-weight: bold;
        margin-bottom: 15px;
        text-align: center;
        border-bottom: 2px solid rgba(255, 255, 255, 0.3);
        padding-bottom: 10px;
    }
    .patient-info-row {
        display: table;
        width: 100%;
        margin-bottom: 10px;
    }
    .patient-info-label {
        display: table-cell;
        width: 180px;
        font-weight: bold;
        color: rgba(255, 255, 255, 0.9);
        font-size: 12px;
    }
    .patient-info-value {
        display: table-cell;
        color: white;
        font-size: 13px;
        font-weight: 600;
    }
    .services-section {
        margin-bottom: 25px;
    }
    .section-title {
        font-size: 16px;
        font-weight: bold;
        color: #059669;
        margin-bottom: 12px;
        padding-bottom: 5px;
        border-bottom: 2px solid #10b981;
    }
    .services-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 20px;
        font-size: 10px;
    }
    .services-table th {
        background: #10b981;
        color: white;
        padding: 10px 8px;
        text-align: left;
        font-weight: bold;
        font-size: 11px;
    }
    .services-table td {
        padding: 8px;
        border-bottom: 1px solid #e5e7eb;
        font-size: 10px;
    }
    .services-table tr:nth-child(even) {
        background: #f9fafb;
    }
    .status-badge {
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 9px;
        font-weight: bold;
        display: inline-block;
    }
    .status-pending { background: #fef3c7; color: #92400e; }
    .status-in-progress { background: #dbeafe; color: #1e40af; }
    .status-completed { background: #d1fae5; color: #065f46; }
    .status-cancelled { background: #fee2e2; color: #991b1b; }
    .payment-paid { background: #d1fae5; color: #065f46; }
    .payment-partially_paid { background: #fef3c7; color: #92400e; }
    .payment-partial { background: #fef3c7; color: #92400e; }
    .payment-unpaid { background: #fee2e2; color: #991b1b; }
    .payment-pending_payment { background: #fee2e2; color: #991b1b; }
    .payment-summary {
        background: #f3f4f6;
        padding: 20px;
        margin-top: 30px;
        border-radius: 5px;
        border: 2px solid #10b981;
    }
    .summary-title {
        font-size: 18px;
        font-weight: bold;
        color: #059669;
        margin-bottom: 15px;
        text-align: center;
    }
    .summary-row {
        display: table;
        width: 100%;
        margin-bottom: 10px;
        padding: 8px 0;
    }
    .summary-label {
        display: table-cell;
        width: 200px;
        font-weight: bold;
        color: #374151;
    }
    .summary-value {
        display: table-cell;
        font-size: 14px;
        font-weight: bold;
        color: #111827;
    }
    .summary-total {
        border-top: 2px solid #10b981;
        padding-top: 10px;
        margin-top: 10px;
    }
    .summary-total .summary-label,
    .summary-total .summary-value {
        font-size: 16px;
        color: #059669;
    }
    .no-services {
        text-align: center;
        padding: 20px;
        color: #9ca3af;
        font-style: italic;
    }
</style>
@endsection

@section('content')
<div class="header-section">
    <div class="hospital-name">Hospital Management System</div>
    <div class="document-title">Patient Full Services Summary</div>
    <div class="global-code">{{ $globalAppointmentCode }}</div>
</div>

<div class="patient-info">
    <div class="patient-info-title">PATIENT INFORMATION</div>
    <div class="patient-info-row">
        <div class="patient-info-label">Full Name:</div>
        <div class="patient-info-value">{{ $patient->first_name }} {{ $patient->last_name }}</div>
    </div>
    <div class="patient-info-row">
        <div class="patient-info-label">Patient ID / File No:</div>
        <div class="patient-info-value">#{{ $patient->id }} / {{ $patient->file_number ?? 'N/A' }}</div>
    </div>
    <div class="patient-info-row">
        <div class="patient-info-label">Gender:</div>
        <div class="patient-info-value">{{ $patient->gender }}</div>
    </div>
    <div class="patient-info-row">
        <div class="patient-info-label">Age:</div>
        <div class="patient-info-value">{{ $patient->age }} years</div>
    </div>
    <div class="patient-info-row">
        <div class="patient-info-label">Phone Number:</div>
        <div class="patient-info-value">{{ $patient->phone ?? 'N/A' }}</div>
    </div>
    @if($patient->email)
    <div class="patient-info-row">
        <div class="patient-info-label">Email:</div>
        <div class="patient-info-value">{{ $patient->email }}</div>
    </div>
    @endif
    @if($patient->address)
    <div class="patient-info-row">
        <div class="patient-info-label">Address:</div>
        <div class="patient-info-value">{{ $patient->address }}</div>
    </div>
    @endif
    @if($patient->date_of_birth)
    <div class="patient-info-row">
        <div class="patient-info-label">Date of Birth:</div>
        <div class="patient-info-value">{{ $patient->date_of_birth->format('M d, Y') }}</div>
    </div>
    @endif
</div>

<!-- Services Summary Header - Shows which services are included -->
@if(isset($selectedServices) && is_array($selectedServices) && count($selectedServices) > 0)
<div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded" style="margin-bottom: 20px;">
    <p class="text-xs text-blue-800"><strong>Included Services:</strong> 
        @php
            $serviceLabels = [
                'appointment' => 'Appointments',
                'lab' => 'Lab Requests',
                'radiology' => 'Radiology Requests',
                'surgery' => 'Surgeries',
                'admission' => 'Admissions',
                'prescription' => 'Prescriptions'
            ];
            $labels = array_map(function($key) use ($serviceLabels) {
                return $serviceLabels[$key] ?? ucfirst($key);
            }, $selectedServices);
        @endphp
        {{ implode(', ', $labels) }}
    </p>
</div>
@endif

<!-- Appointments -->
@if(isset($appointments) && $appointments->count() > 0)
<div class="services-section">
    <div class="section-title">Appointments</div>
    <table class="services-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Doctor</th>
                <th>Department</th>
                <th>Daily #</th>
                <th>Status</th>
                <th>Payment Status</th>
                <th>Total Cost</th>
                <th>Amount Paid</th>
                <th>Remaining</th>
            </tr>
        </thead>
        <tbody>
            @foreach($appointments as $appointment)
            @php
                // For unpaid appointments, if consultation_fee is 0, use doctor's fee
                $appointmentTotal = $appointment->consultation_fee ?? 0;
                $paymentStatus = strtolower($appointment->payment_status ?? 'unpaid');
                
                // If unpaid and consultation_fee is 0, use doctor's consultation fee
                if (($paymentStatus === 'unpaid' || $paymentStatus === 'partial') && $appointmentTotal == 0) {
                    // Load doctor relationship if not loaded
                    if (!$appointment->relationLoaded('doctor')) {
                        $appointment->load('doctor');
                    }
                    // Get doctor's consultation fee as the expected total
                    $appointmentTotal = $appointment->doctor->consultation_fee ?? 0;
                }
                
                $appointmentPaid = $appointment->amount_paid ?? 0;
                $appointmentRemaining = max(0, $appointmentTotal - $appointmentPaid);
            @endphp
            <tr>
                <td>{{ $appointment->appointment_date->format('M d, Y H:i') }}</td>
                <td>{{ $appointment->doctor->first_name ?? '' }} {{ $appointment->doctor->last_name ?? '' }}</td>
                <td>{{ $appointment->department->name ?? 'N/A' }}</td>
                <td>{{ $appointment->daily_appointment_number ?? 'N/A' }}</td>
                <td><span class="status-badge status-{{ strtolower(str_replace(' ', '-', $appointment->status)) }}">{{ $appointment->status }}</span></td>
                <td><span class="status-badge payment-{{ $paymentStatus }}">{{ $appointment->payment_status ?? 'Unpaid' }}</span></td>
                <td style="text-align: right; font-weight: bold;">₹{{ number_format($appointmentTotal, 2) }}</td>
                <td style="text-align: right; font-weight: bold; color: #059669;">₹{{ number_format($appointmentPaid, 2) }}</td>
                <td style="text-align: right; font-weight: bold; color: #dc2626;">₹{{ number_format($appointmentRemaining, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<!-- Lab Requests -->
@if(isset($labRequests) && $labRequests->count() > 0)
<div class="services-section">
    <div class="section-title">Lab Requests</div>
    <table class="services-table">
        <thead>
            <tr>
                <th>Request #</th>
                <th>Date</th>
                <th>Doctor</th>
                <th>Status</th>
                <th>Payment Status</th>
                <th>Discount</th>
                <th>Total Cost</th>
                <th>Amount Paid</th>
                <th>Remaining</th>
            </tr>
        </thead>
        <tbody>
            @foreach($labRequests as $labRequest)
            @php
                // Calculate cost after discount to match calculation logic
                $labTotal = (float) ($labRequest->total_amount ?? 0);
                $labDiscount = (float) ($labRequest->discount ?? 0);
                $labCostAfterDiscount = max(0, $labTotal - $labDiscount);
                $labPaid = (float) ($labRequest->paid_amount ?? 0);
                $labRemaining = max(0, $labCostAfterDiscount - $labPaid);
            @endphp
            <tr>
                <td>#{{ $labRequest->id }}</td>
                <td>{{ $labRequest->requested_at->format('M d, Y') }}</td>
                <td>{{ $labRequest->doctor->first_name ?? '' }} {{ $labRequest->doctor->last_name ?? '' }}</td>
                <td><span class="status-badge status-{{ strtolower(str_replace(' ', '-', $labRequest->status)) }}">{{ $labRequest->status }}</span></td>
                <td><span class="status-badge payment-{{ strtolower($labRequest->payment_status ?? 'unpaid') }}">{{ $labRequest->payment_status ?? 'Unpaid' }}</span></td>
                <td style="text-align: right; font-weight: bold; color: #dc2626;">
                    @if($labDiscount > 0)
                        -₹{{ number_format($labDiscount, 2) }}
                    @else
                        ₹0.00
                    @endif
                </td>
                <td style="text-align: right; font-weight: bold;">₹{{ number_format($labCostAfterDiscount, 2) }}</td>
                <td style="text-align: right; font-weight: bold; color: #059669;">₹{{ number_format($labPaid, 2) }}</td>
                <td style="text-align: right; font-weight: bold; color: #dc2626;">₹{{ number_format($labRemaining, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<!-- Radiology Requests -->
@if(isset($radiologyRequests) && $radiologyRequests->count() > 0)
<div class="services-section">
    <div class="section-title">Radiology Requests</div>
    <table class="services-table">
        <thead>
            <tr>
                <th>Request #</th>
                <th>Date</th>
                <th>Test</th>
                <th>Doctor</th>
                <th>Status</th>
                <th>Payment Status</th>
                <th>Discount</th>
                <th>Total Cost</th>
                <th>Amount Paid</th>
                <th>Remaining</th>
            </tr>
        </thead>
        <tbody>
            @foreach($radiologyRequests as $radiologyRequest)
            @php
                $radTotal = (float) ($radiologyRequest->total_amount ?? 0);
                $radDiscount = (float) ($radiologyRequest->discount ?? 0);
                $radCostAfterDiscount = max(0, $radTotal - $radDiscount);
            @endphp
            <tr>
                <td>{{ $radiologyRequest->request_number }}</td>
                <td>{{ $radiologyRequest->requested_at->format('M d, Y') }}</td>
                <td>{{ $radiologyRequest->radiologyTest->name ?? 'N/A' }}</td>
                <td>{{ $radiologyRequest->doctor->first_name ?? '' }} {{ $radiologyRequest->doctor->last_name ?? '' }}</td>
                <td><span class="status-badge status-{{ strtolower(str_replace(' ', '-', $radiologyRequest->status ?? 'pending')) }}">{{ $radiologyRequest->status ?? 'Pending' }}</span></td>
                <td><span class="status-badge payment-{{ strtolower($radiologyRequest->payment_status ?? 'unpaid') }}">{{ $radiologyRequest->payment_status ?? 'Unpaid' }}</span></td>
                <td style="text-align: right; font-weight: bold; color: #dc2626;">
                    @if($radDiscount > 0)
                        -₹{{ number_format($radDiscount, 2) }}
                    @else
                        ₹0.00
                    @endif
                </td>
                <td style="text-align: right; font-weight: bold;">₹{{ number_format($radCostAfterDiscount, 2) }}</td>
                <td style="text-align: right; font-weight: bold; color: #059669;">₹{{ number_format($radiologyRequest->amount_paid ?? 0, 2) }}</td>
                <td style="text-align: right; font-weight: bold; color: #dc2626;">₹{{ number_format(max(0, $radCostAfterDiscount - ($radiologyRequest->amount_paid ?? 0)), 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<!-- Surgeries -->
@if(isset($surgeries) && $surgeries->count() > 0)
<div class="services-section">
    <div class="section-title">Surgeries</div>
    <table class="services-table">
        <thead>
            <tr>
                <th>Surgery Type</th>
                <th>Date</th>
                <th>Doctor</th>
                <th>Status</th>
                <th>Payment Status</th>
                <th>Discount</th>
                <th>Total Cost</th>
                <th>Amount Paid</th>
                <th>Remaining</th>
            </tr>
        </thead>
        <tbody>
            @foreach($surgeries as $surgery)
            @php
                // Calculate cost after discount to match calculation logic
                $surgeryCost = (float) ($surgery->surgery_cost ?? $surgery->price ?? 0);
                $surgeryDiscount = (float) ($surgery->discount ?? 0);
                $surgeryCostAfterDiscount = max(0, $surgeryCost - $surgeryDiscount);
                $surgeryPaid = (float) ($surgery->amount_paid ?? 0);
                $surgeryRemaining = max(0, $surgeryCostAfterDiscount - $surgeryPaid);
            @endphp
            <tr>
                <td>{{ $surgery->surgery_type ?? 'N/A' }}</td>
                <td>{{ $surgery->surgery_date ? $surgery->surgery_date->format('M d, Y') : 'N/A' }}</td>
                <td>{{ $surgery->doctor->first_name ?? '' }} {{ $surgery->doctor->last_name ?? '' }}</td>
                <td><span class="status-badge status-{{ strtolower(str_replace(' ', '-', $surgery->status ?? 'pending')) }}">{{ $surgery->status ?? 'Pending' }}</span></td>
                <td><span class="status-badge payment-{{ strtolower($surgery->payment_status ?? 'unpaid') }}">{{ $surgery->payment_status ?? 'Unpaid' }}</span></td>
                <td style="text-align: right; font-weight: bold; color: #dc2626;">
                    @if($surgeryDiscount > 0)
                        -₹{{ number_format($surgeryDiscount, 2) }}
                    @else
                        ₹0.00
                    @endif
                </td>
                <td style="text-align: right; font-weight: bold;">₹{{ number_format($surgeryCostAfterDiscount, 2) }}</td>
                <td style="text-align: right; font-weight: bold; color: #059669;">₹{{ number_format($surgeryPaid, 2) }}</td>
                <td style="text-align: right; font-weight: bold; color: #dc2626;">₹{{ number_format($surgeryRemaining, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<!-- Admissions -->
@if(isset($admissions) && $admissions->count() > 0)
<div class="services-section">
    <div class="section-title">Admissions</div>
    <table class="services-table">
        <thead>
            <tr>
                <th>Admission Date</th>
                <th>Discharge Date</th>
                <th>Ward</th>
                <th>Status</th>
                <th>Payment Status</th>
                <th>Discount</th>
                <th>Total Cost</th>
                <th>Amount Paid</th>
                <th>Remaining</th>
            </tr>
        </thead>
        <tbody>
            @foreach($admissions as $admission)
            @php
                // Calculate accurate admission total using billing service if available
                $admissionTotal = $admission->total_amount ?? 0;
                $admissionDiscount = (float) ($admission->discount ?? 0);
                if (class_exists(\App\Services\AdmissionBillingService::class)) {
                    try {
                        $billingService = app(\App\Services\AdmissionBillingService::class);
                        $billing = $billingService->calculateBill($admission);
                        // totalAmount from billing service already includes discount (subtotal - discount)
                        $admissionTotal = $billing['totalAmount'] ?? $billing['grandTotal'] ?? $admission->total_amount ?? 0;
                        // Get discount from billing service or admission model
                        $admissionDiscount = (float) ($billing['discount'] ?? $admission->discount ?? 0);
                    } catch (\Exception $e) {
                        // Fallback to stored value
                        $admissionTotal = $admission->total_amount ?? 0;
                        $admissionDiscount = (float) ($admission->discount ?? 0);
                    }
                }
                $admissionPaid = $admission->amount_paid ?? 0;
                $admissionRemaining = max(0, $admissionTotal - $admissionPaid);
            @endphp
            <tr>
                <td>{{ $admission->admission_date->format('M d, Y') }}</td>
                <td>{{ $admission->discharge_date ? $admission->discharge_date->format('M d, Y') : 'N/A' }}</td>
                <td>{{ $admission->ward->name ?? 'N/A' }}</td>
                <td><span class="status-badge status-{{ strtolower(str_replace(' ', '-', $admission->status)) }}">{{ $admission->status }}</span></td>
                <td><span class="status-badge payment-{{ strtolower($admission->payment_status ?? 'unpaid') }}">{{ $admission->payment_status ?? 'Unpaid' }}</span></td>
                <td style="text-align: right; font-weight: bold; color: #dc2626;">
                    @if($admissionDiscount > 0)
                        -₹{{ number_format($admissionDiscount, 2) }}
                    @else
                        ₹0.00
                    @endif
                </td>
                <td style="text-align: right; font-weight: bold;">₹{{ number_format($admissionTotal, 2) }}</td>
                <td style="text-align: right; font-weight: bold; color: #059669;">₹{{ number_format($admissionPaid, 2) }}</td>
                <td style="text-align: right; font-weight: bold; color: #dc2626;">₹{{ number_format($admissionRemaining, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<!-- Prescriptions -->
@if(isset($prescriptions) && $prescriptions->count() > 0)
<div class="services-section">
    <div class="section-title">Prescriptions</div>
    <table class="services-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Doctor</th>
                <th>Diagnosis</th>
                <th>Medicines</th>
                <th>Invoice #</th>
                <th>Payment Status</th>
                <th>Discount</th>
                <th>Total Cost</th>
                <th>Amount Paid</th>
                <th>Remaining</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($prescriptions as $prescription)
            @php
                // Get medicines from medicines_data JSON or medicines relationship
                $medicinesList = [];
                if (!empty($prescription->medicines_data) && is_array($prescription->medicines_data)) {
                    foreach ($prescription->medicines_data as $med) {
                        $medicineName = is_array($med) ? ($med['medicine_name'] ?? $med['name'] ?? 'Unknown') : $med;
                        $quantity = is_array($med) ? ($med['quantity'] ?? '') : '';
                        $dosage = is_array($med) ? ($med['dosage'] ?? '') : '';
                        $instructions = is_array($med) ? ($med['instructions'] ?? '') : '';
                        
                        $medString = $medicineName;
                        if ($quantity) $medString .= ' (Qty: ' . $quantity . ')';
                        if ($dosage) $medString .= ' - ' . $dosage;
                        if ($instructions) $medString .= ' - ' . $instructions;
                        $medicinesList[] = $medString;
                    }
                } elseif ($prescription->relationLoaded('medicines') && $prescription->medicines->count() > 0) {
                    foreach ($prescription->medicines as $medicine) {
                        $medString = $medicine->medicine_name ?? $medicine->name ?? 'Unknown';
                        if ($medicine->pivot->quantity) {
                            $medString .= ' (Qty: ' . $medicine->pivot->quantity . ')';
                        }
                        if ($medicine->pivot->dosage) {
                            $medString .= ' - ' . $medicine->pivot->dosage;
                        }
                        if ($medicine->pivot->instructions) {
                            $medString .= ' - ' . $medicine->pivot->instructions;
                        }
                        $medicinesList[] = $medString;
                    }
                }
                $medicinesText = !empty($medicinesList) ? implode(', ', array_slice($medicinesList, 0, 3)) : 'No medicines';
                if (count($medicinesList) > 3) {
                    $medicinesText .= ' (+' . (count($medicinesList) - 3) . ' more)';
                }
                
                // Get invoice information if prescription has been invoiced
                $invoice = $prescription->pharmacyInvoice ?? null;
                $invoiceNumber = $invoice ? $invoice->invoice_number : 'N/A';
                $prescriptionCost = $invoice ? (float) $invoice->grand_total : 0;
                $prescriptionDiscount = $invoice ? (float) ($invoice->discount ?? 0) : 0; // Get discount from invoice
                $amountPaid = $invoice ? (float) ($invoice->amount_paid ?? 0) : 0;
                $remaining = $invoice ? (float) ($invoice->balance ?? $prescriptionCost) : 0;
                $paymentStatus = $invoice ? ucfirst(str_replace('_', ' ', $invoice->payment_status ?? 'unpaid')) : 'N/A';
            @endphp
            <tr>
                <td>{{ $prescription->created_at->format('M d, Y') }}</td>
                <td>{{ $prescription->doctor->first_name ?? '' }} {{ $prescription->doctor->last_name ?? '' }}</td>
                <td style="max-width: 120px; word-wrap: break-word; font-size: 9px;">{{ $prescription->diagnosis ?? 'N/A' }}</td>
                <td style="max-width: 150px; word-wrap: break-word; font-size: 9px;">{{ $medicinesText }}</td>
                <td style="font-size: 9px;">{{ $invoiceNumber }}</td>
                <td>
                    @if($invoice)
                        @php
                            $statusClass = 'payment-' . strtolower(str_replace(' ', '_', $invoice->payment_status ?? 'unpaid'));
                        @endphp
                        <span class="status-badge {{ $statusClass }}">
                            {{ $paymentStatus }}
                        </span>
                    @else
                        <span style="color: #6b7280; font-size: 9px;">N/A</span>
                    @endif
                </td>
                <td style="text-align: right; font-weight: bold; color: #dc2626; font-size: 9px;">
                    @if($prescriptionDiscount > 0)
                        -₹{{ number_format($prescriptionDiscount, 2) }}
                    @else
                        ₹0.00
                    @endif
                </td>
                <td style="text-align: right; font-weight: bold; font-size: 9px;">{{ $invoice ? '₹' . number_format($prescriptionCost, 2) : '₹0.00' }}</td>
                <td style="text-align: right; font-weight: bold; color: #059669; font-size: 9px;">{{ $invoice ? '₹' . number_format($amountPaid, 2) : '₹0.00' }}</td>
                <td style="text-align: right; font-weight: bold; color: #dc2626; font-size: 9px;">{{ $invoice ? '₹' . number_format($remaining, 2) : '₹0.00' }}</td>
                <td><span class="status-badge status-{{ strtolower($prescription->status ?? 'pending') }}">{{ $prescription->status ?? 'Pending' }}</span></td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<!-- Invoices -->
@if(isset($invoices) && $invoices->count() > 0)
<div class="services-section">
    <div class="section-title">Invoices</div>
    <table class="services-table">
        <thead>
            <tr>
                <th>Invoice #</th>
                <th>Date</th>
                <th>Payment Status</th>
                <th>Total Amount</th>
                <th>Amount Paid</th>
                <th>Remaining</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoices as $invoice)
            <tr>
                <td>{{ $invoice->invoice_number }}</td>
                <td>{{ $invoice->issued_at ? $invoice->issued_at->format('M d, Y') : 'N/A' }}</td>
                <td><span class="status-badge payment-{{ strtolower($invoice->status ?? 'unpaid') }}">{{ $invoice->status ?? 'Unpaid' }}</span></td>
                <td style="text-align: right; font-weight: bold;">₹{{ number_format($invoice->final_amount ?? 0, 2) }}</td>
                <td style="text-align: right; font-weight: bold; color: #059669;">₹{{ number_format($invoice->amount_paid ?? 0, 2) }}</td>
                <td style="text-align: right; font-weight: bold; color: #dc2626;">₹{{ number_format(max(0, ($invoice->final_amount ?? 0) - ($invoice->amount_paid ?? 0)), 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<!-- Payment Summary -->
@php
    // Use totals passed from controller - DO NOT RECALCULATE
    // These are already calculated correctly in the controller
    $displayTotalCostBeforeDiscount = $totalCostBeforeDiscount ?? 0;
    $displayTotalDiscount = $totalDiscount ?? 0;
    $displayTotalCost = $totalCost ?? 0; // This is after discount
    $displayTotalPaid = $totalPaid ?? 0;
    $displayTotalRemaining = $totalRemaining ?? 0;
@endphp
<div class="payment-summary">
    <div class="summary-title">COMPREHENSIVE PAYMENT SUMMARY</div>
    <div class="summary-row">
        <div class="summary-label">Total Cost of All Services:</div>
        <div class="summary-value" style="font-size: 16px; color: #111827;">₹{{ number_format($displayTotalCostBeforeDiscount, 2) }}</div>
    </div>
    @if($displayTotalDiscount > 0)
    <div class="summary-row">
        <div class="summary-label">Total Discount:</div>
        <div class="summary-value" style="font-size: 16px; color: #dc2626;">-₹{{ number_format($displayTotalDiscount, 2) }}</div>
    </div>
    <div class="summary-row" style="border-bottom: 1px solid #e5e7eb; padding-bottom: 10px; margin-bottom: 10px;">
        <div class="summary-label" style="font-weight: bold;">Net Total (After Discount):</div>
        <div class="summary-value" style="font-size: 16px; font-weight: bold; color: #111827;">₹{{ number_format($displayTotalCost, 2) }}</div>
    </div>
    @endif
    <div class="summary-row">
        <div class="summary-label">Total Amount Paid:</div>
        <div class="summary-value" style="font-size: 16px; color: #059669;">₹{{ number_format($displayTotalPaid, 2) }}</div>
    </div>
    <div class="summary-row summary-total">
        <div class="summary-label">Total Remaining Balance:</div>
        <div class="summary-value" style="font-size: 18px; color: #dc2626;">₹{{ number_format($displayTotalRemaining, 2) }}</div>
    </div>
    <div class="summary-row" style="margin-top: 20px; padding-top: 15px; border-top: 2px solid #10b981;">
        <div class="summary-label" style="font-size: 14px;">Overall Payment Status:</div>
        <div class="summary-value">
            <span class="status-badge payment-{{ strtolower($overallPaymentStatus) }}" style="font-size: 16px; padding: 8px 20px;">
                {{ $overallPaymentStatus }}
            </span>
        </div>
    </div>
    @if($displayTotalPaid > 0)
    <div class="summary-row" style="margin-top: 10px;">
        <div class="summary-label">Payment Percentage:</div>
        <div class="summary-value" style="font-size: 14px; color: #059669;">
            {{ $displayTotalCost > 0 ? number_format(($displayTotalPaid / $displayTotalCost) * 100, 1) : 0 }}%
        </div>
    </div>
    @endif
</div>
@endsection

@section('footer')
<p>Hospital Management System | Generated on {{ now()->format('F d, Y h:i A') }} | Confidential Document</p>
@endsection

