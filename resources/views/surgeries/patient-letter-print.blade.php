<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Patient Surgery Letter - #{{ $surgery->id }}</title>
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
                margin: 0.5in;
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
            color: #333;
            line-height: 1.6;
            margin: 0;
            padding: 0;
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
        .header {
            text-align: center;
            border-bottom: 3px solid #0ea5e9;
            padding-bottom: 15px;
            margin-bottom: 30px;
        }
        .hospital-name {
            font-size: 20px;
            font-weight: bold;
            color: #0ea5e9;
            margin: 0;
        }
        .hospital-info {
            font-size: 9px;
            color: #666;
            margin-top: 5px;
        }
        .document-title {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            margin: 30px 0;
            color: #1F2937;
        }
        .patient-section {
            background: #f0f9ff;
            padding: 20px;
            border-left: 4px solid #0ea5e9;
            margin: 20px 0;
            border-radius: 5px;
        }
        .patient-section h2 {
            color: #0ea5e9;
            margin-bottom: 15px;
            font-size: 16px;
            border-bottom: 2px solid #0ea5e9;
            padding-bottom: 8px;
        }
        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 12px;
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
            color: #6B7280;
            font-size: 11px;
            width: 40%;
        }
        .info-value {
            color: #111827;
            font-size: 12px;
            width: 60%;
        }
        .surgery-details {
            background: #f9fafb;
            padding: 15px;
            border-left: 4px solid #0ea5e9;
            margin: 20px 0;
            border-radius: 5px;
        }
        .surgery-details h3 {
            color: #0ea5e9;
            margin-bottom: 10px;
            font-size: 14px;
        }
        .payment-section {
            background: #fef3c7;
            padding: 15px;
            border-left: 4px solid #f59e0b;
            margin: 20px 0;
            border-radius: 5px;
        }
        .payment-section h3 {
            color: #92400e;
            margin-bottom: 10px;
            font-size: 14px;
        }
        .signature-section {
            margin-top: 50px;
            display: table;
            width: 100%;
        }
        .signature-box {
            display: table-cell;
            width: 50%;
            padding: 20px;
            text-align: center;
        }
        .signature-line {
            border-top: 2px solid #333;
            margin-top: 60px;
            padding-top: 10px;
            min-height: 80px;
        }
        .signature-line strong {
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
        }
        .signature-line small {
            display: block;
            margin-top: 5px;
            font-size: 10px;
        }
        .footer {
            margin-top: 50px;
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
    </style>
</head>
<body>
    <!-- MANDATORY: Header Image - Full-width (100%), spans entire page width -->
    <img src="{{ asset('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Hospital Header" class="pdf-header-image">

    <div class="content-wrapper">
        <div class="print-header no-print">
            <button onclick="window.print()">
                <i class="fas fa-print"></i> Print Letter
            </button>
            <button onclick="window.close()">
                <i class="fas fa-times"></i> Close
            </button>
        </div>

        <div class="header">
            <div class="hospital-name">HOSPITAL MANAGEMENT SYSTEM</div>
            <div class="hospital-info">
                Medical Center | Healthcare Services<br>
                Contact: +123-456-7890 | Email: info@hospital.com
            </div>
        </div>

        <div class="document-title">
            PATIENT SURGERY CONSENT LETTER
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
        <div class="patient-section">
            <h2><i class="fas fa-user-injured"></i> Patient Information</h2>
            <div class="info-grid">
                <div class="info-row">
                    <div class="info-cell">
                        <span class="info-label">Full Name:</span>
                        <span class="info-value"><strong>{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</strong></span>
                    </div>
                    <div class="info-cell">
                        <span class="info-label">Patient ID:</span>
                        <span class="info-value"><strong>#{{ $surgery->patient_id }}</strong></span>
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
                        <span class="info-label">Phone Number:</span>
                        <span class="info-value">{{ $surgery->patient->phone ?? 'N/A' }}</span>
                    </div>
                    <div class="info-cell">
                        <span class="info-label">Email Address:</span>
                        <span class="info-value">{{ $surgery->patient->email ?? 'N/A' }}</span>
                    </div>
                </div>
                @if($surgery->patient->date_of_birth)
                <div class="info-row">
                    <div class="info-cell">
                        <span class="info-label">Date of Birth:</span>
                        <span class="info-value">{{ $surgery->patient->date_of_birth->format('M d, Y') }}</span>
                    </div>
                    <div class="info-cell">
                        <span class="info-label">Age:</span>
                        <span class="info-value">{{ $surgery->patient->date_of_birth->age }} years</span>
                    </div>
                </div>
                @endif
                @if($surgery->patient->gender)
                <div class="info-row">
                    <div class="info-cell">
                        <span class="info-label">Gender:</span>
                        <span class="info-value">{{ ucfirst($surgery->patient->gender) }}</span>
                    </div>
                    <div class="info-cell">
                        <span class="info-label">Address:</span>
                        <span class="info-value">{{ $surgery->patient->address ?? 'N/A' }}</span>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Surgery Details -->
        <div class="surgery-details">
            <h3><i class="fas fa-stethoscope"></i> Surgery Details</h3>
            <div class="info-grid">
                <div class="info-row">
                    <div class="info-cell">
                        <span class="info-label">Surgery ID:</span>
                        <span class="info-value">#{{ $surgery->id }}</span>
                    </div>
                    <div class="info-cell">
                        <span class="info-label">Surgery Type:</span>
                        <span class="info-value"><strong>{{ $surgery->surgery_type ?? 'N/A' }}</strong></span>
                    </div>
                </div>
                @if($surgery->scheduled_date)
                <div class="info-row">
                    <div class="info-cell">
                        <span class="info-label">Scheduled Date:</span>
                        <span class="info-value">{{ $surgery->scheduled_date->format('M d, Y') }}</span>
                    </div>
                    <div class="info-cell">
                        <span class="info-label">Scheduled Time:</span>
                        <span class="info-value">{{ $surgery->scheduled_date->format('h:i A') }}</span>
                    </div>
                </div>
                @endif
                @if($surgery->surgery_date)
                <div class="info-row">
                    <div class="info-cell">
                        <span class="info-label">Surgery Date:</span>
                        <span class="info-value">{{ $surgery->surgery_date->format('M d, Y') }}</span>
                    </div>
                    <div class="info-cell">
                        <span class="info-label">Status:</span>
                        <span class="info-value">{{ ucfirst(str_replace('_', ' ', $surgery->status ?? 'N/A')) }}</span>
                    </div>
                </div>
                @endif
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
                @if($surgery->doctor)
                <div class="info-row">
                    <div class="info-cell">
                        <span class="info-label">Surgeon:</span>
                        <span class="info-value"><strong>Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}</strong></span>
                    </div>
                    <div class="info-cell">
                        <span class="info-label">Specialization:</span>
                        <span class="info-value">{{ $surgery->doctor->specialization ?? 'N/A' }}</span>
                    </div>
                </div>
                @endif
            </div>
            @if($surgery->description || $surgery->surgery_description)
            <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e5e7eb;">
                <strong>Surgery Description:</strong>
                <p style="color: #374151; line-height: 1.8; margin-top: 5px;">{{ $surgery->description ?? $surgery->surgery_description }}</p>
            </div>
            @endif
        </div>

        <!-- Payment Information -->
        <div class="payment-section">
            <h3><i class="fas fa-money-bill-wave"></i> Payment Information</h3>
            @php
                $finalAmount = $surgery->final_amount ?? (($surgery->surgery_cost ?? $surgery->price ?? 0) - ($surgery->discount ?? 0));
                $amountPaid = $surgery->amount_paid ?? 0;
                $remainingBalance = max(0, $finalAmount - $amountPaid);
                $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
                $statusLabel = match($paymentStatus) {
                    'paid' => 'Paid',
                    'partially_paid' => 'Partially Paid',
                    default => 'Unpaid',
                };
            @endphp
            <div class="info-grid">
                <div class="info-row">
                    <div class="info-cell">
                        <span class="info-label">Total Amount:</span>
                        <span class="info-value">₹{{ number_format($surgery->surgery_cost ?? $surgery->price ?? 0, 2) }}</span>
                    </div>
                    <div class="info-cell">
                        <span class="info-label">Discount:</span>
                        <span class="info-value">₹{{ number_format($surgery->discount ?? 0, 2) }}</span>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-cell">
                        <span class="info-label">Final Amount:</span>
                        <span class="info-value"><strong>₹{{ number_format($finalAmount, 2) }}</strong></span>
                    </div>
                    <div class="info-cell">
                        <span class="info-label">Amount Paid:</span>
                        <span class="info-value" style="color: #059669;"><strong>₹{{ number_format($amountPaid, 2) }}</strong></span>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-cell">
                        <span class="info-label">Balance Due:</span>
                        <span class="info-value" style="color: {{ $remainingBalance > 0 ? '#dc2626' : '#059669' }};"><strong>₹{{ number_format($remainingBalance, 2) }}</strong></span>
                    </div>
                    <div class="info-cell">
                        <span class="info-label">Payment Status:</span>
                        <span class="info-value"><strong>{{ $statusLabel }}</strong></span>
                    </div>
                </div>
                @if($surgery->payment_method)
                <div class="info-row">
                    <div class="info-cell">
                        <span class="info-label">Payment Method:</span>
                        <span class="info-value">{{ ucfirst(str_replace('_', ' ', $surgery->payment_method)) }}</span>
                    </div>
                    @if($surgery->payment_date)
                    <div class="info-cell">
                        <span class="info-label">Payment Date:</span>
                        <span class="info-value">{{ $surgery->payment_date->format('M d, Y h:i A') }}</span>
                    </div>
                    @endif
                </div>
                @endif
            </div>
        </div>

        @if($surgery->notes)
        <div class="important-notice">
            <h3><i class="fas fa-exclamation-triangle"></i> Important Notes</h3>
            <p style="color: #991b1b; line-height: 1.8;">{{ $surgery->notes }}</p>
        </div>
        @endif

        <!-- Consent Statement -->
        <div style="margin-top: 30px; padding: 15px; background: #f9fafb; border-radius: 5px;">
            <p style="line-height: 1.8; text-align: justify;">
                <strong>Consent Statement:</strong> I, <strong>{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</strong>, 
                hereby acknowledge that I have been informed about the surgical procedure <strong>{{ $surgery->surgery_type ?? 'N/A' }}</strong> 
                and understand the risks, benefits, and alternatives. I consent to undergo this surgery and authorize 
                @if($surgery->doctor)
                <strong>Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}</strong>
                @else
                the assigned surgeon
                @endif
                to perform the procedure. I understand that I have the right to ask questions and have received satisfactory answers.
            </p>
        </div>

        <!-- Signatures Section -->
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line">
                    <strong>Surgeon Signature</strong>
                    @if($surgery->doctor)
                    <br><small>Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}</small>
                    @endif
                </div>
            </div>
            <div class="signature-box">
                <div class="signature-line">
                    <strong>Responsible Patient Signature</strong>
                    <br><small>{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</small>
                    <br><small style="color: #666;">Patient ID: #{{ $surgery->patient_id }}</small>
                </div>
            </div>
        </div>
        <div class="signature-section" style="margin-top: 20px;">
            <div class="signature-box">
                <div class="signature-line" style="margin-top: 40px;">
                    <strong>Date</strong>
                    <br><small>{{ now()->format('M d, Y') }}</small>
                </div>
            </div>
            <div class="signature-box">
                <div class="signature-line" style="margin-top: 40px;">
                    <strong>Date</strong>
                    <br><small>{{ now()->format('M d, Y') }}</small>
                </div>
            </div>
        </div>

        <div class="footer">
            <p><strong>Hospital Management System</strong></p>
            <p>Document Generated on {{ now()->format('M d, Y H:i:s') }}</p>
            <p>This document requires signatures from both the surgeon and the responsible patient.</p>
            @if($surgery->paymentReceivedBy)
            <p>Processed by: {{ $surgery->paymentReceivedBy->name ?? (($surgery->paymentReceivedBy->first_name ?? '') . ' ' . ($surgery->paymentReceivedBy->last_name ?? '')) }}</p>
            @endif
        </div>
    </div>
</body>
</html>

