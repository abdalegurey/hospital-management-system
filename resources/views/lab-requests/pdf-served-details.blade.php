<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Served Details - Lab Request #{{ $labRequest->id }}</title>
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
            border-bottom: 3px solid #059669;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .hospital-name {
            font-size: 20px;
            font-weight: bold;
            color: #059669;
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
            margin: 20px 0;
            color: #1F2937;
            background-color: #D1FAE5;
            padding: 10px;
            border-radius: 5px;
        }
        .info-section {
            margin-bottom: 20px;
        }
        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }
        .info-row {
            display: table-row;
        }
        .info-cell {
            display: table-cell;
            padding: 5px;
            width: 50%;
        }
        .info-label {
            font-weight: bold;
            color: #6B7280;
            font-size: 10px;
        }
        .info-value {
            color: #111827;
            font-size: 12px;
        }
        .section-divider {
            border-top: 3px solid #059669;
            margin: 30px 0;
            padding-top: 20px;
        }
        .status-box {
            background-color: #D1FAE5;
            border: 2px solid #059669;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .action-section {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        .action-box {
            border-left: 4px solid;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        .action-box.prescription {
            background-color: #F3E8FF;
            border-color: #9333EA;
        }
        .action-box.surgery {
            background-color: #FEE2E2;
            border-color: #DC2626;
        }
        .action-box.admission {
            background-color: #FED7AA;
            border-color: #EA580C;
        }
        .action-box.lab {
            background-color: #D1FAE5;
            border-color: #10B981;
        }
        .action-title {
            margin: 0 0 8px 0;
            font-size: 12px;
            font-weight: bold;
        }
        .action-title.prescription {
            color: #7E22CE;
        }
        .action-title.surgery {
            color: #991B1B;
        }
        .action-title.admission {
            color: #9A3412;
        }
        .action-title.lab {
            color: #065F46;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-top: 8px;
        }
        thead tr {
            color: white;
        }
        thead tr.prescription {
            background-color: #9333EA;
        }
        thead tr.surgery {
            background-color: #DC2626;
        }
        thead tr.admission {
            background-color: #EA580C;
        }
        thead tr.lab {
            background-color: #10B981;
        }
        th, td {
            padding: 6px;
            text-align: left;
            border-bottom: 1px solid #E5E7EB;
        }
        tbody tr {
            background-color: white;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #E5E7EB;
            text-align: center;
            font-size: 9px;
            color: #9CA3AF;
        }
    </style>
</head>
<body>
    <!-- MANDATORY: Header Image - Full-width (100%), spans entire page width -->
    @php
        // Get absolute path to the header image
        $headerImagePath = public_path('assets/images/Screenshot 2025-12-24 101443.png');
        // Use base64 encoding for reliable image display in dompdf
        if (file_exists($headerImagePath)) {
            $imageData = file_get_contents($headerImagePath);
            $base64Image = 'data:image/png;base64,' . base64_encode($imageData);
        } else {
            $base64Image = '';
        }
    @endphp
    @if($base64Image)
    <img src="{{ $base64Image }}" alt="Hospital Header" class="pdf-header-image">
    @endif

    <div class="content-wrapper">
        <div class="document-title">SERVED DETAILS - MEDICAL ACTIONS TAKEN</div>

        <!-- Lab Request Information -->
        <div class="info-section">
            <h3 style="color: #059669; margin-bottom: 10px; border-bottom: 2px solid #059669; padding-bottom: 5px;">
                Lab Request Information
            </h3>
            <div class="info-grid">
                <div class="info-row">
                    <div class="info-cell">
                        <div class="info-label">Lab Request ID:</div>
                        <div class="info-value"><strong>#{{ $labRequest->id }}</strong></div>
                    </div>
                    <div class="info-cell">
                        <div class="info-label">Request Date:</div>
                        <div class="info-value">{{ $labRequest->requested_at->format('M d, Y h:i A') }}</div>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-cell">
                        <div class="info-label">Patient Name:</div>
                        <div class="info-value"><strong>{{ $labRequest->patient->first_name }} {{ $labRequest->patient->last_name }}</strong></div>
                    </div>
                    <div class="info-cell">
                        <div class="info-label">Patient ID:</div>
                        <div class="info-value">#{{ $labRequest->patient->id }}</div>
                    </div>
                </div>
                @if($labRequest->doctor_id && $labRequest->doctor)
                <div class="info-row">
                    <div class="info-cell">
                        <div class="info-label">Requesting Doctor:</div>
                        <div class="info-value">Dr. {{ $labRequest->doctor->first_name }} {{ $labRequest->doctor->last_name }}</div>
                    </div>
                </div>
                @endif
            </div>
        </div>

        @php
            $isServed = $labRequest->isServed();
            $hasPrescriptions = $labRequest->prescriptions && $labRequest->prescriptions->count() > 0;
            $hasSurgeries = $labRequest->surgeries && $labRequest->surgeries->count() > 0;
            $hasAdmissions = $labRequest->admissions && $labRequest->admissions->count() > 0;
            $hasAdditionalLabs = $labRequest->additionalLabRequests && $labRequest->additionalLabRequests->count() > 0;
        @endphp

        <div class="section-divider">
            <div class="status-box">
                <p style="color: #065F46; font-weight: bold; margin: 0; font-size: 14px;">
                    Status: <span style="color: #059669; font-size: 16px;">SERVED</span>
                </p>
                <p style="color: #065F46; font-size: 11px; margin-top: 8px;">
                    The following medical actions have been taken based on these lab results:
                </p>
            </div>

            @if($hasPrescriptions)
            <div class="action-section">
                <div class="action-box prescription">
                    <h4 class="action-title prescription">
                        Prescriptions ({{ $labRequest->prescriptions->count() }})
                    </h4>
                    @foreach($labRequest->prescriptions as $prescription)
                    <div style="margin-bottom: 15px; padding: 10px; background-color: white; border-radius: 5px;">
                        <table style="width: 100%; margin-bottom: 10px;">
                            <tr>
                                <td style="width: 20%; font-weight: bold; color: #7E22CE;">Prescription ID:</td>
                                <td style="width: 30%;">#{{ $prescription->id }}</td>
                                <td style="width: 20%; font-weight: bold; color: #7E22CE;">Date:</td>
                                <td style="width: 30%;">{{ $prescription->created_at->format('M d, Y h:i A') }}</td>
                            </tr>
                            <tr>
                                <td style="font-weight: bold; color: #7E22CE;">Doctor:</td>
                                <td>
                                    @if($prescription->doctor)
                                        Dr. {{ $prescription->doctor->first_name }} {{ $prescription->doctor->last_name }}
                                    @else
                                        N/A
                                    @endif
                                </td>
                                <td style="font-weight: bold; color: #7E22CE;">Status:</td>
                                <td>
                                    <span style="background-color: {{ $prescription->status === 'Completed' ? '#D1FAE5' : ($prescription->status === 'Cancelled' ? '#FEE2E2' : '#FEF3C7') }}; color: {{ $prescription->status === 'Completed' ? '#065F46' : ($prescription->status === 'Cancelled' ? '#991B1B' : '#92400E') }}; padding: 2px 8px; border-radius: 12px; font-size: 9px; font-weight: bold;">
                                        {{ $prescription->status }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                        @if($prescription->diagnosis)
                        <div style="margin-top: 8px; padding: 8px; background-color: #F3E8FF; border-left: 3px solid #9333EA; border-radius: 3px;">
                            <strong style="color: #7E22CE; font-size: 10px;">Diagnosis:</strong>
                            <p style="margin: 4px 0 0 0; font-size: 10px; color: #1F2937;">{{ $prescription->diagnosis }}</p>
                        </div>
                        @endif
                        @if($prescription->medicines && $prescription->medicines->count() > 0)
                        <div style="margin-top: 8px;">
                            <strong style="color: #7E22CE; font-size: 10px;">Medicines Prescribed ({{ $prescription->medicines->count() }}):</strong>
                            <ul style="margin: 4px 0 0 15px; padding: 0; font-size: 10px; color: #1F2937;">
                                @foreach($prescription->medicines as $medicine)
                                <li style="margin-bottom: 3px;">
                                    <strong>{{ $medicine->name }}</strong>
                                    @if($medicine->pivot->quantity)
                                        - Quantity: {{ $medicine->pivot->quantity }}
                                    @endif
                                    @if($medicine->pivot->dosage)
                                        - Dosage: {{ $medicine->pivot->dosage }}
                                    @endif
                                    @if($medicine->pivot->instructions)
                                        <br><span style="color: #6B7280; font-size: 9px;">Instructions: {{ $medicine->pivot->instructions }}</span>
                                    @endif
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @elseif($prescription->medicines_data && is_array($prescription->medicines_data) && count($prescription->medicines_data) > 0)
                        <div style="margin-top: 8px;">
                            <strong style="color: #7E22CE; font-size: 10px;">Medicines Prescribed ({{ count($prescription->medicines_data) }}):</strong>
                            <ul style="margin: 4px 0 0 15px; padding: 0; font-size: 10px; color: #1F2937;">
                                @foreach($prescription->medicines_data as $medicine)
                                <li style="margin-bottom: 3px;">
                                    <strong>{{ $medicine['name'] ?? 'N/A' }}</strong>
                                    @if(isset($medicine['quantity']))
                                        - Quantity: {{ $medicine['quantity'] }}
                                    @endif
                                    @if(isset($medicine['dosage']))
                                        - Dosage: {{ $medicine['dosage'] }}
                                    @endif
                                    @if(isset($medicine['instructions']))
                                        <br><span style="color: #6B7280; font-size: 9px;">Instructions: {{ $medicine['instructions'] }}</span>
                                    @endif
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                        @if($prescription->notes)
                        <div style="margin-top: 8px; padding: 8px; background-color: #F9FAFB; border-left: 3px solid #D1D5DB; border-radius: 3px;">
                            <strong style="color: #6B7280; font-size: 10px;">Notes:</strong>
                            <p style="margin: 4px 0 0 0; font-size: 10px; color: #1F2937;">{{ $prescription->notes }}</p>
                        </div>
                        @endif
                        @if($prescription->completed_at)
                        <div style="margin-top: 8px; font-size: 9px; color: #6B7280;">
                            Completed: {{ $prescription->completed_at->format('M d, Y h:i A') }}
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if($hasSurgeries)
            <div class="action-section">
                <div class="action-box surgery">
                    <h4 class="action-title surgery">
                        Surgeries Ordered ({{ $labRequest->surgeries->count() }})
                    </h4>
                    @foreach($labRequest->surgeries as $surgery)
                    <div style="margin-bottom: 15px; padding: 10px; background-color: white; border-radius: 5px;">
                        <table style="width: 100%; margin-bottom: 10px;">
                            <tr>
                                <td style="width: 20%; font-weight: bold; color: #991B1B;">Surgery ID:</td>
                                <td style="width: 30%;">#{{ $surgery->id }}</td>
                                <td style="width: 20%; font-weight: bold; color: #991B1B;">Status:</td>
                                <td style="width: 30%;">
                                    <span style="background-color: {{ $surgery->status === 'completed' ? '#D1FAE5' : ($surgery->status === 'cancelled' ? '#FEE2E2' : '#FEF3C7') }}; color: {{ $surgery->status === 'completed' ? '#065F46' : ($surgery->status === 'cancelled' ? '#991B1B' : '#92400E') }}; padding: 2px 8px; border-radius: 12px; font-size: 9px; font-weight: bold;">
                                        {{ ucfirst($surgery->status) }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: bold; color: #991B1B;">Type:</td>
                                <td>{{ $surgery->surgery_type ?? 'N/A' }}</td>
                                <td style="font-weight: bold; color: #991B1B;">Doctor:</td>
                                <td>
                                    @if($surgery->doctor)
                                        Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}
                                    @else
                                        N/A
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: bold; color: #991B1B;">Surgery Date:</td>
                                <td>{{ $surgery->surgery_date ? $surgery->surgery_date->format('M d, Y') : ($surgery->scheduled_date ? $surgery->scheduled_date->format('M d, Y') : 'N/A') }}</td>
                                <td style="font-weight: bold; color: #991B1B;">Scheduled Time:</td>
                                <td>{{ $surgery->scheduled_time ? $surgery->scheduled_time->format('h:i A') : 'N/A' }}</td>
                            </tr>
                            @if($surgery->operation_room)
                            <tr>
                                <td style="font-weight: bold; color: #991B1B;">Operation Room:</td>
                                <td>{{ $surgery->operation_room }}</td>
                                <td style="font-weight: bold; color: #991B1B;">Duration:</td>
                                <td>{{ $surgery->estimated_duration ?? 'N/A' }}</td>
                            </tr>
                            @endif
                            @if($surgery->surgery_cost || $surgery->price)
                            <tr>
                                <td style="font-weight: bold; color: #991B1B;">Cost:</td>
                                <td>${{ number_format($surgery->surgery_cost ?? $surgery->price ?? 0, 2) }}</td>
                                <td style="font-weight: bold; color: #991B1B;">Payment Status:</td>
                                <td>
                                    <span style="background-color: {{ $surgery->payment_status === 'paid' ? '#D1FAE5' : ($surgery->payment_status === 'partially_paid' ? '#FEF3C7' : '#FEE2E2') }}; color: {{ $surgery->payment_status === 'paid' ? '#065F46' : ($surgery->payment_status === 'partially_paid' ? '#92400E' : '#991B1B') }}; padding: 2px 8px; border-radius: 12px; font-size: 9px; font-weight: bold;">
                                        {{ ucfirst(str_replace('_', ' ', $surgery->payment_status)) }}
                                    </span>
                                </td>
                            </tr>
                            @endif
                        </table>
                        @if($surgery->surgery_description || $surgery->description)
                        <div style="margin-top: 8px; padding: 8px; background-color: #FEE2E2; border-left: 3px solid #DC2626; border-radius: 3px;">
                            <strong style="color: #991B1B; font-size: 10px;">Description:</strong>
                            <p style="margin: 4px 0 0 0; font-size: 10px; color: #1F2937;">{{ $surgery->surgery_description ?? $surgery->description }}</p>
                        </div>
                        @endif
                        @if($surgery->notes)
                        <div style="margin-top: 8px; padding: 8px; background-color: #F9FAFB; border-left: 3px solid #D1D5DB; border-radius: 3px;">
                            <strong style="color: #6B7280; font-size: 10px;">Notes:</strong>
                            <p style="margin: 4px 0 0 0; font-size: 10px; color: #1F2937;">{{ $surgery->notes }}</p>
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if($hasAdmissions)
            <div class="action-section">
                <div class="action-box admission">
                    <h4 class="action-title admission">
                        Admissions Created ({{ $labRequest->admissions->count() }})
                    </h4>
                    @foreach($labRequest->admissions as $admission)
                    <div style="margin-bottom: 15px; padding: 10px; background-color: white; border-radius: 5px;">
                        <table style="width: 100%; margin-bottom: 10px;">
                            <tr>
                                <td style="width: 20%; font-weight: bold; color: #9A3412;">Admission ID:</td>
                                <td style="width: 30%;">#{{ $admission->id }}</td>
                                <td style="width: 20%; font-weight: bold; color: #9A3412;">Status:</td>
                                <td style="width: 30%;">
                                    <span style="background-color: {{ $admission->status === 'Discharged' ? '#D1FAE5' : ($admission->status === 'Cancelled' ? '#FEE2E2' : '#FEF3C7') }}; color: {{ $admission->status === 'Discharged' ? '#065F46' : ($admission->status === 'Cancelled' ? '#991B1B' : '#92400E') }}; padding: 2px 8px; border-radius: 12px; font-size: 9px; font-weight: bold;">
                                        {{ $admission->status }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: bold; color: #9A3412;">Admission Date:</td>
                                <td>{{ $admission->admission_date ? $admission->admission_date->format('M d, Y h:i A') : 'N/A' }}</td>
                                <td style="font-weight: bold; color: #9A3412;">Doctor:</td>
                                <td>
                                    @if($admission->doctor)
                                        Dr. {{ $admission->doctor->first_name }} {{ $admission->doctor->last_name }}
                                    @else
                                        N/A
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: bold; color: #9A3412;">Ward:</td>
                                <td>{{ $admission->ward ? (is_object($admission->ward) ? $admission->ward->name : $admission->ward) : 'N/A' }}</td>
                                <td style="font-weight: bold; color: #9A3412;">Bed Number:</td>
                                <td>{{ $admission->bed_number ?? 'N/A' }}</td>
                            </tr>
                            @if($admission->expected_discharge_date)
                            <tr>
                                <td style="font-weight: bold; color: #9A3412;">Expected Discharge:</td>
                                <td>{{ $admission->expected_discharge_date->format('M d, Y') }}</td>
                                @if($admission->discharge_date)
                                <td style="font-weight: bold; color: #9A3412;">Discharge Date:</td>
                                <td>{{ $admission->discharge_date->format('M d, Y h:i A') }}</td>
                                @else
                                <td colspan="2"></td>
                                @endif
                            </tr>
                            @endif
                            @if($admission->nightly_rate || $admission->total_amount)
                            <tr>
                                <td style="font-weight: bold; color: #9A3412;">Nightly Rate:</td>
                                <td>${{ number_format($admission->nightly_rate ?? 0, 2) }}</td>
                                <td style="font-weight: bold; color: #9A3412;">Payment Status:</td>
                                <td>
                                    <span style="background-color: {{ $admission->payment_status === 'Paid' ? '#D1FAE5' : ($admission->payment_status === 'Partial' ? '#FEF3C7' : '#FEE2E2') }}; color: {{ $admission->payment_status === 'Paid' ? '#065F46' : ($admission->payment_status === 'Partial' ? '#92400E' : '#991B1B') }}; padding: 2px 8px; border-radius: 12px; font-size: 9px; font-weight: bold;">
                                        {{ $admission->payment_status ?? 'Unpaid' }}
                                    </span>
                                </td>
                            </tr>
                            @endif
                        </table>
                        @if($admission->admission_notes)
                        <div style="margin-top: 8px; padding: 8px; background-color: #FED7AA; border-left: 3px solid #EA580C; border-radius: 3px;">
                            <strong style="color: #9A3412; font-size: 10px;">Admission Notes:</strong>
                            <p style="margin: 4px 0 0 0; font-size: 10px; color: #1F2937;">{{ $admission->admission_notes }}</p>
                        </div>
                        @endif
                        @if($admission->discharge_notes)
                        <div style="margin-top: 8px; padding: 8px; background-color: #F9FAFB; border-left: 3px solid #D1D5DB; border-radius: 3px;">
                            <strong style="color: #6B7280; font-size: 10px;">Discharge Notes:</strong>
                            <p style="margin: 4px 0 0 0; font-size: 10px; color: #1F2937;">{{ $admission->discharge_notes }}</p>
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if($hasAdditionalLabs)
            <div class="action-section">
                <div class="action-box lab">
                    <h4 class="action-title lab">
                        Additional Lab Requests ({{ $labRequest->additionalLabRequests->count() }})
                    </h4>
                    @foreach($labRequest->additionalLabRequests as $additionalLab)
                    <div style="margin-bottom: 15px; padding: 10px; background-color: white; border-radius: 5px;">
                        <table style="width: 100%; margin-bottom: 10px;">
                            <tr>
                                <td style="width: 20%; font-weight: bold; color: #065F46;">Lab Request ID:</td>
                                <td style="width: 30%;">#{{ $additionalLab->id }}</td>
                                <td style="width: 20%; font-weight: bold; color: #065F46;">Request Date:</td>
                                <td style="width: 30%;">{{ $additionalLab->requested_at->format('M d, Y h:i A') }}</td>
                            </tr>
                            <tr>
                                <td style="font-weight: bold; color: #065F46;">Status:</td>
                                <td>
                                    <span style="background-color: {{ $additionalLab->status === 'Completed' ? '#D1FAE5' : ($additionalLab->status === 'Cancelled' ? '#FEE2E2' : '#FEF3C7') }}; color: {{ $additionalLab->status === 'Completed' ? '#065F46' : ($additionalLab->status === 'Cancelled' ? '#991B1B' : '#92400E') }}; padding: 2px 8px; border-radius: 12px; font-size: 9px; font-weight: bold;">
                                        {{ ucfirst($additionalLab->status) }}
                                    </span>
                                </td>
                                @if($additionalLab->completed_at)
                                <td style="font-weight: bold; color: #065F46;">Completed Date:</td>
                                <td>{{ $additionalLab->completed_at->format('M d, Y h:i A') }}</td>
                                @else
                                <td colspan="2"></td>
                                @endif
                            </tr>
                        </table>
                        @if($additionalLab->tests && $additionalLab->tests->count() > 0)
                        <div style="margin-top: 8px;">
                            <strong style="color: #065F46; font-size: 10px;">Tests Requested ({{ $additionalLab->tests->count() }}):</strong>
                            <ul style="margin: 4px 0 0 15px; padding: 0; font-size: 10px; color: #1F2937;">
                                @foreach($additionalLab->tests as $test)
                                <li style="margin-bottom: 3px;">
                                    <strong>{{ $test->test_name }}</strong>
                                    @if($test->category)
                                        <span style="color: #6B7280;">({{ $test->category }})</span>
                                    @endif
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @elseif($additionalLab->custom_test_name)
                        <div style="margin-top: 8px; padding: 8px; background-color: #D1FAE5; border-left: 3px solid #10B981; border-radius: 3px;">
                            <strong style="color: #065F46; font-size: 10px;">Custom Test:</strong>
                            <p style="margin: 4px 0 0 0; font-size: 10px; color: #1F2937;">{{ $additionalLab->custom_test_name }}</p>
                        </div>
                        @endif
                        @if($additionalLab->doctor_notes)
                        <div style="margin-top: 8px; padding: 8px; background-color: #F9FAFB; border-left: 3px solid #D1D5DB; border-radius: 3px;">
                            <strong style="color: #6B7280; font-size: 10px;">Notes:</strong>
                            <p style="margin: 4px 0 0 0; font-size: 10px; color: #1F2937;">{{ $additionalLab->doctor_notes }}</p>
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if(!$isServed)
            <div style="background-color: #FEF3C7; border: 2px solid #F59E0B; padding: 15px; border-radius: 5px; text-align: center;">
                <p style="color: #92400E; font-weight: bold; margin: 0; font-size: 14px;">
                    Status: <span style="color: #D97706;">UNSERVED</span>
                </p>
                <p style="color: #92400E; font-size: 11px; margin-top: 8px;">
                    No medical actions have been taken based on these lab results yet.
                </p>
            </div>
            @endif
        </div>

        <div class="footer">
            <p><strong>Hospital Management System</strong></p>
            <p>Document Generated on {{ now()->format('M d, Y H:i:s') }}</p>
            <p>Lab Request ID: #{{ $labRequest->id }}</p>
            <p>This is a computer-generated document showing served details for the lab results.</p>
        </div>
    </div>
</body>
</html>

