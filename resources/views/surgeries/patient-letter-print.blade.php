<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Patient Surgery Letter - #{{ $surgery->id }}</title>
<style>
@media print {
    body { margin:0; padding:15px; }
    .no-print { display:none; }
    @page { margin: 0.5in; }
}
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: Arial, sans-serif; font-size:11px; line-height:1.4; color:#333; background:#fff; }
.pdf-header-image { width:100%!important; height:65px !important; display:block; margin:0; border-bottom:2px solid #e5e7eb; }
.content-wrapper { padding:10px; }
.header { text-align:center; border-bottom:2px solid #0ea5e9; padding-bottom:8px; margin-bottom:15px; }
.hospital-name { font-size:16px; font-weight:bold; color:#0ea5e9; margin:0; }
.document-title { font-size:16px; font-weight:bold; text-align:center; margin:10px 0; color:#1F2937; }
.patient-section, .surgery-details { padding:10px; border-left:4px solid #0ea5e9; margin:10px 0; border-radius:3px; font-size:11px; background:#f9fafb; }
.patient-section h2, .surgery-details h3 { font-size:13px; color:#0ea5e9; margin-bottom:5px; border-bottom:1px solid #0ea5e9; padding-bottom:3px; }
.info-grid { display:table; width:100%; margin-bottom:5px; }
.info-row { display:table-row; }
.info-cell { display:table-cell; padding:4px 0; width:50%; vertical-align:top; }
.info-label { font-weight:bold; color:#6B7280; font-size:10px; }
.info-value { color:#111827; font-size:11px; }
.signature-section { display:table; width:100%; margin-top:20px; }
.signature-box { display:table-cell; width:50%; padding:10px; text-align:center; }
.signature-line { border-top:1.5px solid #333; margin-top:40px; padding-top:5px; min-height:50px; font-size:10px; }
.footer { margin-top:20px; padding-top:10px; border-top:1px solid #e5e7eb; text-align:center; color:#666; font-size:9px; }
.important-notice { background:#fee2e2; padding:8px; border-left:4px solid #dc2626; margin:10px 0; border-radius:3px; font-size:11px; }
.daily-number { font-size:11px; font-weight:bold; margin:5px 0; }
</style>
</head>
<body>

<img src="{{ public_path('assets/images/Screenshot 2025-12-24 101443.png') }}" 
     alt="Hospital Header" 
     style="width:100%; height:auto; display:block; margin:0; border-bottom:2px solid #e5e7eb;">

<div class="content-wrapper">

<div class="document-title">PATIENT SURGERY CONSENT LETTER</div>



<!-- Patient Information -->
<div class="patient-section">
<h2>Patient Information</h2>
<div class="info-grid">
<div class="info-row">
    <div class="info-cell"><span class="info-label">Name:</span> <span class="info-value">{{ $surgery->patient ? ($surgery->patient->first_name . ' ' . $surgery->patient->last_name) : 'N/A' }}</span></div>
    <div class="info-cell"><span class="info-label">Patient ID:</span> <span class="info-value">#{{ $surgery->patient_id }}</span></div>
</div>
<div class="info-row">
    <div class="info-cell"><span class="info-label">Phone:</span> <span class="info-value">{{ ($surgery->patient && $surgery->patient->phone) ? $surgery->patient->phone : 'N/A' }}</span></div>
    <div class="info-cell"><span class="info-label">Email:</span> <span class="info-value">{{ ($surgery->patient && $surgery->patient->email) ? $surgery->patient->email : 'N/A' }}</span></div>
</div>
<div class="info-row">
    <div class="info-cell"><span class="info-label">DOB / Age:</span> <span class="info-value">
        @if($surgery->patient && $surgery->patient->date_of_birth)
            @php
                try {
                    $dob = \Carbon\Carbon::parse($surgery->patient->date_of_birth);
                    $dobFormatted = $dob->format('M d, Y');
                    $age = $dob->age;
                } catch (\Exception $e) {
                    $dobFormatted = 'N/A';
                    $age = 'N/A';
                }
            @endphp
            {{ $dobFormatted }} / {{ $age }} yrs
        @else
            N/A
        @endif
    </span></div>
    <div class="info-cell"><span class="info-label">Gender / Address:</span> <span class="info-value">{{ ($surgery->patient && $surgery->patient->gender) ? ucfirst($surgery->patient->gender) : 'N/A' }} / {{ ($surgery->patient && $surgery->patient->address) ? $surgery->patient->address : 'N/A' }}</span></div>
</div>
@if($surgery->global_appointment_code)
<div class="info-row">
    <div class="info-cell"><span class="info-label">Global Code:</span> <span class="info-value" style="color:#dc2626;">{{ $surgery->global_appointment_code }}</span></div>
    <div class="info-cell"><span class="info-label">Daily #:</span> <span class="info-value" style="color:#059669;">#{{ ($surgery->appointment && $surgery->appointment->daily_appointment_number) ? $surgery->appointment->daily_appointment_number : 'N/A' }}</span></div>
</div>
@endif
</div>
</div>

<!-- Surgery Details -->
<div class="surgery-details">
<h3>Surgery Details</h3>
<div class="info-grid">
<div class="info-row">
    <div class="info-cell"><span class="info-label">Surgery ID:</span> <span class="info-value">#{{ $surgery->id }}</span></div>
    <div class="info-cell"><span class="info-label">Type:</span> <span class="info-value">{{ $surgery->surgery_type ?? 'N/A' }}</span></div>
</div>
<div class="info-row">
    <div class="info-cell"><span class="info-label">Scheduled:</span> <span class="info-value">
        @if($surgery->scheduled_date)
            @php
                try {
                    $scheduled = \Carbon\Carbon::parse($surgery->scheduled_date);
                    $scheduledFormatted = $scheduled->format('M d, Y h:i A');
                } catch (\Exception $e) {
                    $scheduledFormatted = 'N/A';
                }
            @endphp
            {{ $scheduledFormatted }}
        @elseif($surgery->surgery_date)
            @php
                try {
                    $surgeryDate = \Carbon\Carbon::parse($surgery->surgery_date);
                    $surgeryDateFormatted = $surgeryDate->format('M d, Y');
                } catch (\Exception $e) {
                    $surgeryDateFormatted = 'N/A';
                }
            @endphp
            {{ $surgeryDateFormatted }}
        @else
            N/A
        @endif
    </span></div>
    <div class="info-cell"></div>
</div>
<div class="info-row">
    <div class="info-cell"><span class="info-label">Operation Room:</span> <span class="info-value">{{ $surgery->operation_room ?? 'N/A' }}</span></div>
    <div class="info-cell"><span class="info-label">Duration:</span> <span class="info-value">{{ $surgery->estimated_duration ?? 'N/A' }} min</span></div>
</div>
@if($surgery->doctor)
<div class="info-row">
    <div class="info-cell"><span class="info-label">Surgeon:</span> <span class="info-value">Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}</span></div>
    <div class="info-cell"><span class="info-label">Specialization:</span> <span class="info-value">{{ $surgery->doctor->specialization ?? 'N/A' }}</span></div>
</div>
@endif
</div>
@if($surgery->description || $surgery->surgery_description)
<div style="margin-top:10px; border-top:1px solid #e5e7eb; padding-top:5px;">
<strong>Description:</strong> <span>{{ $surgery->description ?? $surgery->surgery_description }}</span>
</div>
@endif
</div>

@if($surgery->notes)
<div class="important-notice"><strong>Notes:</strong> {{ $surgery->notes }}</div>
@endif

<!-- Consent (Somali) -->
<div style="margin-top:10px; padding:10px; background:#f0f9ff; border-radius:3px; font-size:11px; line-height:1.6;">
    <strong>Anigoo ah bukaanka magaciisu kor ku xusan yahay,</strong>
    waxaan si buuxda u ogolahay in la i qaloo.
    <br><br>

    <strong>Dr:</strong> ____________________________
    &nbsp;&nbsp;&nbsp;
    <strong>Iga Qalo:</strong> ____________________________
    <br><br>

    Waxaan si buuxda u aqbalsanahay natiijo walba oo ka soo baxda
    hawsha qaliinka, raalina ku ahay.
</div>


<!-- Signatures -->
<!-- Signatures Section -->
<!-- Signatures Section -->
<div class="signature-section" style="margin-top:20px; display: table; width: 100%;">
    <!-- Surgeon -->
    <div class="signature-box" style="display: table-cell; width:33%; text-align:center;">
        <div class="signature-line" style="height:80px;">
            @if($surgery->doctor && !empty($surgery->doctor->signature))
                @php
                    $signaturePath = 'signatures/' . $surgery->doctor->signature;
                    $signatureExists = file_exists(public_path($signaturePath));
                @endphp
                @if($signatureExists)
                    <img src="{{ public_path($signaturePath) }}" alt="Surgeon Signature" style="height:60px;">
                @endif
            @endif
            <strong>Surgeon</strong><br>
            @if($surgery->doctor)
                Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}
            @endif
        </div>
    </div>

    <!-- Patient -->
    <div class="signature-box" style="display: table-cell; width:33%; text-align:center;">
        <div class="signature-line" style="height:80px;">
            @if($surgery->patient && !empty($surgery->patient->signature))
                @php
                    $signaturePath = 'signatures/' . $surgery->patient->signature;
                    $signatureExists = file_exists(public_path($signaturePath));
                @endphp
                @if($signatureExists)
                    <img src="{{ public_path($signaturePath) }}" alt="Patient Signature" style="height:60px;">
                @endif
            @endif
            <strong>Patient</strong><br>
            {{ $surgery->patient ? ($surgery->patient->first_name . ' ' . $surgery->patient->last_name) : 'N/A' }}
        </div>
    </div>

    <!-- Responsible Person / Guardian -->
    <div class="signature-box" style="display: table-cell; width:33%; text-align:center;">
        <div class="signature-line" style="height:80px;">
            @php
                // Guardian relationship is not currently defined in the Surgery model
                // Set to null to prevent errors
                $guardian = null;
            @endphp
            @if($guardian && isset($guardian->signature) && !empty($guardian->signature))
                @php
                    $signaturePath = 'signatures/' . $guardian->signature;
                    $signatureExists = file_exists(public_path($signaturePath));
                @endphp
                @if($signatureExists)
                    <img src="{{ public_path($signaturePath) }}" alt="Guardian Signature" style="height:60px;">
                @endif
            @endif
            <strong>Responsible Person</strong><br>
            {{ $guardian ? ($guardian->name ?? 'N/A') : 'N/A' }}
        </div>
    </div>
</div>

<!-- Date Section -->
<div class="signature-section" style="margin-top:10px; display: table; width: 100%;">
    <div class="signature-box" style="display: table-cell; width:33%; text-align:center;">
        <strong>Date</strong><br>{{ now()->format('M d, Y') }}
    </div>
    <div class="signature-box" style="display: table-cell; width:33%; text-align:center;">
        <strong>Date</strong><br>{{ now()->format('M d, Y') }}
    </div>
    <div class="signature-box" style="display: table-cell; width:33%; text-align:center;">
        <strong>Date</strong><br>{{ now()->format('M d, Y') }}
    </div>
</div>


<div class="footer">

<p>Generated on {{ now()->format('M d, Y H:i:s') }}</p>
</div>

</div>
</body>
</html>
