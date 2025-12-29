<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Surgery Consent Form - #{{ $surgery->id }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media print {
            body {
                margin: 0;
                padding: 20px;
            }
            .no-print {
                display: none;
            }
            @page {
                margin: 1cm;
            }
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.6;
            color: #333;
            padding: 0;
            margin: 0;
            background: #fff;
        }
        /* MANDATORY: Header Image - Full-width (100%), auto height, no margins */
        .pdf-header-image {
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            display: block;
            margin: 0 !important;
            padding: 0 !important;
            border-bottom: 2px solid #e5e7eb;
        }
        .print-header {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
        }
        .print-header button {
            background: #4F46E5;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            margin-right: 10px;
        }
        .print-header button:hover {
            background: #4338CA;
        }
        .content-wrapper {
            padding: 20px;
        }
        .form-header {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
            margin-bottom: 30px;
            border-radius: 5px;
        }
        .form-header h1 {
            font-size: 28px;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-header p {
            font-size: 14px;
            opacity: 0.9;
        }
        .section {
            margin-bottom: 25px;
        }
        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #059669;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 3px solid #059669;
        }
        .info-box {
            background: #f0fdf4;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
            border-left: 4px solid #059669;
        }
        .info-grid {
            display: table;
            width: 100%;
        }
        .info-row {
            display: table-row;
        }
        .info-cell {
            display: table-cell;
            padding: 8px 0;
            width: 50%;
            vertical-align: top;
        }
        .info-label {
            font-weight: bold;
            color: #374151;
            font-size: 12px;
            width: 40%;
        }
        .info-value {
            color: #111827;
            font-size: 13px;
            width: 60%;
            font-weight: 500;
        }
        .surgery-details-box {
            background: #f9fafb;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
            border-left: 4px solid #0ea5e9;
        }
        .notes-box {
            background: #fef3c7;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            border-left: 4px solid #f59e0b;
        }
        .notes-box h3 {
            color: #92400e;
            margin-bottom: 10px;
            font-size: 14px;
        }
        .signatures-section {
            margin-top: 50px;
            padding-top: 30px;
            border-top: 2px solid #e5e7eb;
        }
        .signatures-title {
            font-size: 16px;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 30px;
            text-align: center;
        }
        .signature-grid {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        .signature-row {
            display: table-row;
        }
        .signature-cell {
            display: table-cell;
            width: 50%;
            padding: 20px;
            vertical-align: top;
        }
        .signature-box {
            border: 2px solid #333;
            padding: 20px;
            min-height: 120px;
            border-radius: 5px;
            background: #fafafa;
        }
        .signature-label {
            font-weight: bold;
            font-size: 13px;
            margin-bottom: 50px;
            color: #1f2937;
        }
        .signature-line {
            border-top: 1px solid #333;
            margin-top: 10px;
            padding-top: 5px;
            font-size: 11px;
            color: #666;
        }
        .date-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }
        .date-box {
            text-align: center;
            padding: 15px;
            background: #f9fafb;
            border-radius: 5px;
        }
        .date-label {
            font-weight: bold;
            font-size: 13px;
            margin-bottom: 30px;
            color: #1f2937;
        }
        .date-line {
            border-top: 1px solid #333;
            margin-top: 10px;
            padding-top: 5px;
            font-size: 11px;
            color: #666;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            color: #666;
            font-size: 10px;
        }
        .important-notice {
            background: #fee2e2;
            padding: 15px;
            border-left: 4px solid #dc2626;
            margin: 20px 0;
            border-radius: 5px;
        }
        .important-notice h3 {
            color: #991b1b;
            margin-bottom: 10px;
            font-size: 14px;
        }
        .global-code {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            color: #dc2626;
            letter-spacing: 2px;
            margin: 15px 0;
            padding: 10px;
            background: #fef2f2;
            border: 2px solid #dc2626;
            border-radius: 5px;
        }
        .daily-number {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            color: #059669;
            margin: 10px 0;
            padding: 8px;
            background: #d1fae5;
            border: 2px solid #059669;
            border-radius: 5px;
        }
        .appointment-codes {
            margin: 15px 0;
            text-align: center;
        }
    </style>
</head>
<body>
    <!-- MANDATORY: Header Image - Full-width (100%), spans entire page width -->
    <img src="{{ asset('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Hospital Header" class="pdf-header-image">

    <div class="content-wrapper">
        <div class="print-header no-print">
            <button onclick="window.print()">
                <i class="fas fa-print"></i> Print Form
            </button>
            <button onclick="window.close()">
                <i class="fas fa-times"></i> Close
            </button>
        </div>

        <!-- Form Header -->
        <div class="form-header">
            <h1>SURGERY CONSENT FORM</h1>
            <p>Hospital Management System - Patient Consent & Details</p>
        </div>

        <!-- Global Code and Daily # -->
        <div class="appointment-codes">
            @php
                $appointment = $surgery->appointment;
                $globalCode = $surgery->global_appointment_code;
                $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
            @endphp
            
            @if($globalCode)
            <div class="global-code">
                Global Appointment Code: {{ $globalCode }}
            </div>
            @endif
            
            @if($dailyNumber && $appointment)
            <div class="daily-number">
                Daily Appointment #{{ $dailyNumber }} (Dr. {{ $appointment->doctor->first_name ?? '' }} {{ $appointment->doctor->last_name ?? '' }})
            </div>
            @endif
        </div>

        <!-- Patient Information Section -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-user-injured"></i> Patient Information
            </div>
            <div class="info-box">
                <div class="info-grid">
                    <div class="info-row">
                        <div class="info-cell">
                            <span class="info-label">Full Name:</span>
                            <span class="info-value">{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</span>
                        </div>
                        <div class="info-cell">
                            <span class="info-label">Patient ID:</span>
                            <span class="info-value">#{{ $surgery->patient_id }}</span>
                        </div>
                    </div>
                    @php
                        $appointment = $surgery->appointment;
                        $globalCode = $surgery->global_appointment_code;
                        $dailyNumber = $appointment ? $appointment->daily_appointment_number : null;
                    @endphp
                    @if($globalCode)
                    <div class="info-row">
                        <div class="info-cell">
                            <span class="info-label">Global Code:</span>
                            <span class="info-value"><strong style="color: #dc2626;">{{ $globalCode }}</strong></span>
                        </div>
                        <div class="info-cell">
                            <span class="info-label">Daily #:</span>
                            <span class="info-value"><strong style="color: #059669;">#{{ $dailyNumber ?? 'N/A' }}</strong></span>
                        </div>
                    </div>
                    @endif
                    <div class="info-row">
                        <div class="info-cell">
                            <span class="info-label">Gender:</span>
                            <span class="info-value">{{ ucfirst($surgery->patient->gender ?? 'N/A') }}</span>
                        </div>
                        <div class="info-cell">
                            <span class="info-label">Age:</span>
                            <span class="info-value">
                                @if($surgery->patient->date_of_birth)
                                    {{ $surgery->patient->date_of_birth->age }} years
                                @else
                                    N/A
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Surgery Details Section -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-stethoscope"></i> Surgery Details
            </div>
            <div class="surgery-details-box">
                <div class="info-grid">
                    <div class="info-row">
                        <div class="info-cell">
                            <span class="info-label">Surgery Name / Type:</span>
                            <span class="info-value"><strong>{{ $surgery->surgery_type ?? 'N/A' }}</strong></span>
                        </div>
                        <div class="info-cell">
                            <span class="info-label">Department:</span>
                            <span class="info-value">
                                @if($surgery->doctor && $surgery->doctor->specialization)
                                    {{ $surgery->doctor->specialization }}
                                @else
                                    Surgery Department
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-cell">
                            <span class="info-label">Doctor Name:</span>
                            <span class="info-value">
                                @if($surgery->doctor)
                                    <strong>Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}</strong>
                                @else
                                    N/A
                                @endif
                            </span>
                        </div>
                        <div class="info-cell">
                            <span class="info-label">Scheduled Surgery Date:</span>
                            <span class="info-value">
                                @if($surgery->surgery_date)
                                    <strong>{{ $surgery->surgery_date->format('M d, Y') }}</strong>
                                @elseif($surgery->scheduled_date)
                                    <strong>{{ $surgery->scheduled_date->format('M d, Y') }}</strong>
                                    @if($surgery->scheduled_date->format('H:i') !== '00:00')
                                        at {{ $surgery->scheduled_date->format('h:i A') }}
                                    @endif
                                @else
                                    To be scheduled
                                @endif
                            </span>
                        </div>
                    </div>
                    @if($surgery->operation_room)
                    <div class="info-row">
                        <div class="info-cell">
                            <span class="info-label">Operation Room:</span>
                            <span class="info-value">{{ $surgery->operation_room }}</span>
                        </div>
                        <div class="info-cell">
                            <span class="info-label">Estimated Duration:</span>
                            <span class="info-value">{{ $surgery->estimated_duration ?? 'N/A' }} minutes</span>
                        </div>
                    </div>
                    @endif
                    @if($surgery->description || $surgery->surgery_description)
                    <div class="info-row">
                        <div class="info-cell" colspan="2">
                            <span class="info-label">Surgery Description:</span>
                            <div style="margin-top: 5px; color: #374151; line-height: 1.8;">
                                {{ $surgery->description ?? $surgery->surgery_description }}
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Notes / Remarks Section -->
        @if($surgery->notes)
        <div class="section">
            <div class="notes-box">
                <h3><i class="fas fa-sticky-note"></i> Notes / Remarks</h3>
                <p style="color: #78350f; line-height: 1.8;">{{ $surgery->notes }}</p>
            </div>
        </div>
        @endif

        <!-- Important Notice -->
        <div class="important-notice">
            <h3><i class="fas fa-exclamation-triangle"></i> Important Notice</h3>
            <p style="color: #991b1b; line-height: 1.8;">
                This form must be signed by both the attending doctor and the patient's representative or guardian 
                before the scheduled surgery date. The representative must provide a valid phone number for contact purposes.
            </p>
        </div>

        <!-- Signatures Section (MANDATORY) -->
        <div class="signatures-section">
            <div class="signatures-title">
                <i class="fas fa-signature"></i> SIGNATURES (REQUIRED)
            </div>
            
            <div class="signature-grid">
                <div class="signature-row">
                    <!-- Doctor Signature -->
                    <div class="signature-cell">
                        <div class="signature-box">
                            <div class="signature-label">
                                Doctor Signature:
                            </div>
                            <div style="margin-top: 60px; border-top: 1px solid #333; padding-top: 5px;">
                                @if($surgery->doctor)
                                    <small style="color: #666;">Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}</small>
                                @else
                                    <small style="color: #999;">______________________</small>
                                @endif
                            </div>
                        </div>
                    </div>
                    
                    <!-- Representative / Guardian Signature -->
                    <div class="signature-cell">
                        <div class="signature-box">
                            <div class="signature-label">
                                Representative / Guardian Signature:
                            </div>
                            <div style="margin-top: 60px; border-top: 1px solid #333; padding-top: 5px;">
                                <small style="color: #999;">______________________</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Representative Phone Number -->
            <div style="margin-top: 20px; padding: 15px; background: #f9fafb; border-radius: 5px;">
                <div style="font-weight: bold; margin-bottom: 10px; color: #1f2937;">Representative Phone Number:</div>
                <div style="border-top: 1px solid #333; padding-top: 5px; min-height: 30px;">
                    <small style="color: #999;">______________________</small>
                </div>
            </div>

            <!-- Signature Date -->
            <div class="date-section">
                <div class="date-box">
                    <div class="date-label">Signature Date:</div>
                    <div style="margin-top: 30px; border-top: 1px solid #333; padding-top: 5px;">
                        <small style="color: #666;">{{ now()->format('M d, Y') }}</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p><strong>Hospital Management System</strong></p>
            <p>Surgery Consent Form Generated on {{ now()->format('M d, Y H:i:s') }}</p>
            <p>This form is for medical consent purposes only. No payment information is included.</p>
            @if($surgery->receptionist)
            <p>Form Prepared by: <strong>{{ $surgery->receptionist->name ?? (($surgery->receptionist->first_name ?? '') . ' ' . ($surgery->receptionist->last_name ?? '')) }}</strong> (Receptionist)</p>
            @endif
        </div>
    </div>
</body>
</html>

