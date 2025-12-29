<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Surgery Letter - #{{ $surgery->id }}</title>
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
        .info-section {
            margin-bottom: 25px;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #0ea5e9;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 2px solid #e5e7eb;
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
            padding: 6px 0;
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
        .notes-section {
            background: #fef3c7;
            padding: 15px;
            border-left: 4px solid #f59e0b;
            margin: 20px 0;
            border-radius: 5px;
        }
        .notes-section h3 {
            color: #92400e;
            margin-bottom: 10px;
            font-size: 14px;
        }
        .footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            color: #666;
            font-size: 10px;
        }
        .signature-section {
            margin-top: 40px;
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
            border-top: 1px solid #333;
            margin-top: 50px;
            padding-top: 5px;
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
        SURGERY INFORMATION LETTER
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

    <div class="info-section">
        <div class="section-title">
            <i class="fas fa-user-injured"></i> Patient Information
        </div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-cell">
                    <span class="info-label">Patient Name:</span>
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

    <div class="info-section">
        <div class="section-title">
            <i class="fas fa-stethoscope"></i> Surgery Information
        </div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-cell">
                    <span class="info-label">Surgery ID:</span>
                    <span class="info-value">#{{ $surgery->id }}</span>
                </div>
                <div class="info-cell">
                    <span class="info-label">Surgery Type:</span>
                    <span class="info-value">{{ $surgery->surgery_type ?? 'N/A' }}</span>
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
                    <span class="info-value">{{ $surgery->estimated_duration ?? 'N/A' }}</span>
                </div>
            </div>
            @endif
        </div>
    </div>

    <div class="info-section">
        <div class="section-title">
            <i class="fas fa-user-md"></i> Medical Staff Information
        </div>
        <div class="info-grid">
            @if($surgery->doctor)
            <div class="info-row">
                <div class="info-cell">
                    <span class="info-label">Surgeon:</span>
                    <span class="info-value">Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}</span>
                </div>
                <div class="info-cell">
                    <span class="info-label">Specialization:</span>
                    <span class="info-value">{{ $surgery->doctor->specialization ?? 'N/A' }}</span>
                </div>
            </div>
            @endif
            @if($surgery->receptionist)
            <div class="info-row">
                <div class="info-cell">
                    <span class="info-label">Created By:</span>
                    <span class="info-value">{{ $surgery->receptionist->name }} (Receptionist)</span>
                </div>
                <div class="info-cell">
                    <span class="info-label">Created Date:</span>
                    <span class="info-value">{{ $surgery->created_at->format('M d, Y h:i A') }}</span>
                </div>
            </div>
            @endif
        </div>
    </div>

    @if($surgery->description || $surgery->surgery_description)
    <div class="surgery-details">
        <h3><i class="fas fa-file-medical"></i> Surgery Description</h3>
        <p style="color: #374151; line-height: 1.8;">{{ $surgery->description ?? $surgery->surgery_description }}</p>
    </div>
    @endif

    @if($surgery->notes)
    <div class="notes-section">
        <h3><i class="fas fa-sticky-note"></i> Additional Notes</h3>
        <p style="color: #78350f; line-height: 1.8;">{{ $surgery->notes }}</p>
    </div>
    @endif

    <div class="info-section">
        <div class="section-title">
            <i class="fas fa-money-bill-wave"></i> Payment Information
        </div>
        <div class="info-grid">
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

    <div class="signature-section">
        <div class="signature-box">
            <div class="signature-line">
                <strong>Surgeon Signature</strong><br>
                @if($surgery->doctor)
                Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}
                @endif
            </div>
        </div>
        <div class="signature-box">
            <div class="signature-line">
                <strong>Responsible Patient Signature</strong><br>
                {{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}<br>
                <small style="color: #666;">Patient ID: #{{ $surgery->patient_id }}</small>
            </div>
        </div>
    </div>
    <div class="signature-section" style="margin-top: 20px;">
        <div class="signature-box">
            <div class="signature-line">
                <strong>Date</strong><br>
                {{ now()->format('M d, Y') }}
            </div>
        </div>
        <div class="signature-box">
            <div class="signature-line">
                <strong>Date</strong><br>
                {{ now()->format('M d, Y') }}
            </div>
        </div>
    </div>

    <div class="footer">
        <p><strong>Hospital Management System</strong></p>
        <p>Document Generated on {{ now()->format('M d, Y H:i:s') }}</p>
        <p>This is a computer-generated document and does not require a signature.</p>
        @if($surgery->paymentReceivedBy)
        <p>Processed by: {{ $surgery->paymentReceivedBy->name ?? (($surgery->paymentReceivedBy->first_name ?? '') . ' ' . ($surgery->paymentReceivedBy->last_name ?? '')) }}</p>
        @endif
    </div>
    </div>
</body>
</html>





















