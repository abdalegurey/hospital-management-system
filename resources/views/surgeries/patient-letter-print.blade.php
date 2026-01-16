<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Patient Surgery Letter - #{{ $surgery->id }}</title>

<style>
@page { margin: 0.5in; }

* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family: Arial, sans-serif;
    font-size:11px;
    line-height:1.4;
    color:#333;
}

.pdf-header-image {
    width:100%;
    height:65px;
    display:block;
    border-bottom:2px solid #e5e7eb;
}

.content-wrapper { padding:10px; }

.document-title {
    font-size:16px;
    font-weight:bold;
    text-align:center;
    margin:12px 0;
    color:#1F2937;
}

.patient-section,
.surgery-details {
    padding:10px;
    border-left:4px solid #0ea5e9;
    margin:10px 0;
    background:#f9fafb;
    border-radius:3px;
}

.patient-section h2,
.surgery-details h3 {
    font-size:13px;
    color:#0ea5e9;
    border-bottom:1px solid #0ea5e9;
    margin-bottom:6px;
    padding-bottom:3px;
}

.info-grid { display:table; width:100%; }
.info-row { display:table-row; }
.info-cell {
    display:table-cell;
    width:50%;
    padding:4px 0;
}

.info-label {
    font-size:10px;
    font-weight:bold;
    color:#6B7280;
}

.info-value {
    font-size:11px;
    color:#111827;
}

.important-notice {
    background:#fee2e2;
    padding:8px;
    border-left:4px solid #dc2626;
    margin-top:10px;
    font-size:11px;
}

/* SIGNATURES */
.signature-section {
    display:table;
    width:100%;
    margin-top:25px;
}

.signature-box {
    display:table-cell;
    width:25%;
    text-align:center;
    padding:8px;
}

.signature-line {
    border-top:1.5px solid #111;
    margin-top:45px;
    padding-top:5px;
    font-size:10px;
    min-height:70px;
}

.footer {
    margin-top:20px;
    border-top:1px solid #e5e7eb;
    padding-top:8px;
    text-align:center;
    font-size:9px;
    color:#6b7280;
}
</style>
</head>

<body>

<img src="{{ public_path('assets/images/Screenshot 2025-12-24 101443.png') }}"
     class="pdf-header-image">

<div class="content-wrapper">

<div class="document-title">
PATIENT SURGERY CONSENT LETTER
</div>

<!-- ================= PATIENT INFO ================= -->
<div class="patient-section">
<h2>Patient Information</h2>

<div class="info-grid">
<div class="info-row">
    <div class="info-cell">
        <span class="info-label">Name:</span>
        <span class="info-value">
            {{ $surgery->patient->first_name ?? '' }}
            {{ $surgery->patient->last_name ?? '' }}
        </span>
    </div>
    <div class="info-cell">
        <span class="info-label">Phone:</span>
        <span class="info-value">{{ $surgery->patient->phone ?? 'N/A' }}</span>
    </div>
</div>

<div class="info-row">
    <div class="info-cell">
        <span class="info-label">Age:</span>
        <span class="info-value">
            {{ $surgery->patient->age ?? 'N/A' }} Years
        </span>
    </div>
    <div class="info-cell">
        <span class="info-label">Gender / Address:</span>
        <span class="info-value">
            {{ ucfirst($surgery->patient->gender ?? 'N/A') }}
            /
            {{ $surgery->patient->address ?? 'N/A' }}
        </span>
    </div>
</div>
</div>
</div>

<!-- ================= SURGERY DETAILS ================= -->
<div class="surgery-details">
<h3>Surgery Details</h3>

<div class="info-grid">
<div class="info-row">
    <div class="info-cell">
        <span class="info-label">Surgery ID:</span>
        <span class="info-value">#{{ $surgery->id }}</span>
    </div>
    <div class="info-cell">
        <span class="info-label">Type:</span>
        <span class="info-value">{{ $surgery->surgery_type ?? 'N/A' }}</span>
    </div>
</div>

<div class="info-row">
    <div class="info-cell">
        <span class="info-label">Surgery Date:</span>
        <span class="info-value" style="font-weight:bold;color:#dc2626;">
            @if($surgery->scheduled_date)
                {{ \Carbon\Carbon::parse($surgery->scheduled_date)->format('M d, Y h:i A') }}
            @elseif($surgery->surgery_date)
                {{ \Carbon\Carbon::parse($surgery->surgery_date)->format('M d, Y') }}
            @else
                N/A
            @endif
        </span>
    </div>
    <div class="info-cell">
        <span class="info-label">Operation Room:</span>
        <span class="info-value">{{ $surgery->operation_room ?? 'N/A' }}</span>
    </div>
</div>

<div class="info-row">
    <div class="info-cell">
        <span class="info-label">Surgeon:</span>
        <span class="info-value">
            Dr. {{ $surgery->doctor->first_name ?? '' }}
            {{ $surgery->doctor->last_name ?? '' }}
        </span>
    </div>
    <div class="info-cell">
        <span class="info-label">Duration:</span>
        <span class="info-value">{{ $surgery->estimated_duration ?? 'N/A' }} min</span>
    </div>
</div>
</div>
</div>

@if($surgery->notes)
<div class="important-notice">
<strong>Notes:</strong> {{ $surgery->notes }}
</div>
@endif

<!-- ================= CONSENT ================= -->
<div style="margin-top:12px;padding:10px;background:#f0f9ff;font-size:11px;">
<strong>Anigoo ah bukaanka magaciisu kor ku xusan yahay,</strong>
waxaan si buuxda u ogolahay in la i qaloo,
anigoo aqbalaya natiijo kasta oo ka dhalata qalliinka.
</div>

<!-- ================= SIGNATURES (4) ================= -->
<div class="signature-section">

<div class="signature-box">
    <div class="signature-line">
        <strong>Surgeon</strong><br>
        Dr. {{ $surgery->doctor->first_name ?? '' }}
    </div>
</div>

<div class="signature-box">
    <div class="signature-line">
        <strong>Patient</strong><br>
        {{ $surgery->patient->first_name ?? '' }}
    </div>
</div>

<div class="signature-box">
    <div class="signature-line">
        <strong>Responsible Person One</strong><br>
        ____________________
    </div>
</div>

<div class="signature-box">
    <div class="signature-line">
        <strong>Responsible Person Two </strong><br>
        ____________________
    </div>
</div>

</div>

<!-- ================= DATES ================= -->
<div class="signature-section" style="margin-top:10px;">
@for($i=0;$i<4;$i++)
    <div class="signature-box">
        <strong>Date</strong><br>
        {{ now()->format('M d, Y') }}
    </div>
@endfor
</div>

<div class="footer">
Generated on {{ now()->format('M d, Y H:i') }}
</div>

</div>
</body>
</html>
