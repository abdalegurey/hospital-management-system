@extends('layouts.pdf')

@section('title', 'Monthly Revenue Breakdown - ' . $year)

@section('styles')
<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10px;
            line-height: 1.4;
            color: #333;
        }
        .report-header {
            text-align: center;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            margin-bottom: 20px;
        }
        .report-header h1 {
            font-size: 20px;
            margin-bottom: 5px;
        }
        .report-header p {
            font-size: 11px;
            opacity: 0.9;
        }
        .summary-section {
            background: #f3f4f6;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        .summary-section h2 {
            font-size: 14px;
            margin-bottom: 10px;
            color: #1f2937;
        }
        .summary-grid {
            display: table;
            width: 100%;
            margin-bottom: 10px;
        }
        .summary-item {
            display: table-cell;
            width: auto;
            padding: 8px;
            text-align: center;
            background: white;
            border: 1px solid #e5e7eb;
        }
        .summary-item .label {
            font-size: 9px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .summary-item .value {
            font-size: 16px;
            font-weight: bold;
            color: #111827;
        }
        .summary-item .sub-value {
            font-size: 8px;
            color: #9ca3af;
            margin-top: 2px;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #1f2937;
            margin: 20px 0 10px 0;
            padding-bottom: 5px;
            border-bottom: 2px solid #3b82f6;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        table th {
            background: #3b82f6;
            color: white;
            padding: 8px 6px;
            text-align: center;
            font-size: 9px;
            font-weight: bold;
        }
        table td {
            padding: 6px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 9px;
            text-align: center;
        }
        table tr:nth-child(even) {
            background: #f9fafb;
        }
        table tr.total-row {
            background: #dbeafe;
            font-weight: bold;
        }
        .text-right {
            text-align: right !important;
        }
        .text-left {
            text-align: left !important;
        }
        .text-purple {
            color: #9333ea;
        }
        .text-orange {
            color: #ea580c;
        }
        .text-green {
            color: #16a34a;
        }
        .text-pink {
            color: #db2777;
        }
        .text-teal {
            color: #0d9488;
        }
        .text-indigo {
            color: #6366f1;
        }
        .text-red {
            color: #dc2626;
        }
        .text-emerald {
            color: #10b981;
        }
        .text-lime {
            color: #84cc16;
        }
        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 8px;
            color: #9ca3af;
            padding: 8px 0;
            border-top: 1px solid #e5e7eb;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
@endsection

@section('content')
    <!-- Header -->
    <div class="report-header">
        <h1>📅 Monthly Revenue Breakdown</h1>
        <p>Detailed revenue report for {{ $year }}@if(($serviceFilter ?? 'all') !== 'all') — Service: {{ ucfirst(str_replace('_', ' ', $serviceFilter)) }}@endif</p>
        @if($month)
            <p style="font-size: 11px; margin-top: 5px;">
                {{ \Carbon\Carbon::create($year, $month, 1)->format('F Y') }} - Daily Breakdown
            </p>
        @endif
    </div>

    <!-- Yearly Summary -->
    <div class="summary-section">
        @php
            $sf = $serviceFilter ?? 'all';
            $selectedMonthData = $month ? (collect($monthlyData)->firstWhere('month', $month) ?? []) : [];

            $displayPatientRevenue = $month ? ($selectedMonthData['patient_revenue'] ?? 0) : ($yearlyPatientRevenue ?? 0);
            $displayPatientCount = $month ? ($selectedMonthData['patient_count'] ?? 0) : ($yearlyPatientCount ?? 0);

            $displayTxAppointmentRevenue = $month ? ($selectedMonthData['transplant_appointment_revenue'] ?? 0) : ($yearlyTxAppointmentRevenue ?? 0);
            $displayTxAppointmentCount = $month ? ($selectedMonthData['transplant_appointment_count'] ?? 0) : ($yearlyTxAppointmentCount ?? 0);

            $displayTxServiceRevenue = $month ? ($selectedMonthData['transplant_service_revenue'] ?? 0) : ($yearlyTxServiceRevenue ?? 0);
            $displayTxServiceCount = $month ? ($selectedMonthData['transplant_service_count'] ?? 0) : ($yearlyTxServiceCount ?? 0);

            $displayLabRevenue = $month ? ($selectedMonthData['lab_revenue'] ?? 0) : ($yearlyLabRevenue ?? 0);
            $displayLabCount = $month ? ($selectedMonthData['lab_count'] ?? 0) : ($yearlyLabCount ?? 0);

            $displaySurgeryRevenue = $month ? ($selectedMonthData['surgery_revenue'] ?? 0) : ($yearlySurgeryRevenue ?? 0);
            $displaySurgeryCount = $month ? ($selectedMonthData['surgery_count'] ?? 0) : ($yearlySurgeryCount ?? 0);

            $displayRadiologyRevenue = $month ? ($selectedMonthData['radiology_revenue'] ?? 0) : ($yearlyRadiologyRevenue ?? 0);
            $displayRadiologyCount = $month ? ($selectedMonthData['radiology_count'] ?? 0) : ($yearlyRadiologyCount ?? 0);

            $displayAdmissionRevenue = $month ? ($selectedMonthData['admission_revenue'] ?? 0) : ($yearlyAdmissionRevenue ?? 0);
            $displayAdmissionCount = $month ? ($selectedMonthData['admission_count'] ?? 0) : ($yearlyAdmissionCount ?? 0);

            $displayEmergencyRevenue = $month ? ($selectedMonthData['emergency_revenue'] ?? 0) : ($yearlyEmergencyRevenue ?? 0);
            $displayEmergencyCount = $month ? ($selectedMonthData['emergency_count'] ?? 0) : ($yearlyEmergencyCount ?? 0);

            $displayPharmacyRevenue = $month ? ($selectedMonthData['pharmacy_revenue'] ?? 0) : ($yearlyPharmacyRevenue ?? 0);
            $displayPharmacyCount = $month ? ($selectedMonthData['pharmacy_count'] ?? 0) : ($yearlyPharmacyCount ?? 0);
            $displayPharmacyProfit = $month ? ($selectedMonthData['pharmacy_profit'] ?? 0) : ($yearlyPharmacyProfit ?? 0);

            $displayTotal = $month ? ($selectedMonthData['total_revenue'] ?? 0) : ($yearlyTotal ?? 0);

            $selectedRevenueForFilter = match($sf) {
                'patient' => $displayPatientRevenue,
                'transplant_appointment' => $displayTxAppointmentRevenue,
                'transplant_services' => $displayTxServiceRevenue,
                'lab' => $displayLabRevenue,
                'surgery' => $displaySurgeryRevenue,
                'radiology' => $displayRadiologyRevenue,
                'admission' => $displayAdmissionRevenue,
                'emergency' => $displayEmergencyRevenue,
                'pharmacy' => $displayPharmacyRevenue,
                'pharmacy_profit' => $displayPharmacyProfit,
                default => $displayTotal,
            };

            $selectedCountForFilter = match($sf) {
                'patient' => $displayPatientCount,
                'transplant_appointment' => $displayTxAppointmentCount,
                'transplant_services' => $displayTxServiceCount,
                'lab' => $displayLabCount,
                'surgery' => $displaySurgeryCount,
                'radiology' => $displayRadiologyCount,
                'admission' => $displayAdmissionCount,
                'emergency' => $displayEmergencyCount,
                'pharmacy', 'pharmacy_profit' => $displayPharmacyCount,
                default => ($displayPatientCount + $displayTxAppointmentCount + $displayTxServiceCount + $displayLabCount + $displaySurgeryCount + $displayRadiologyCount + $displayAdmissionCount + $displayEmergencyCount + $displayPharmacyCount),
            };

            $displayTotalForFilter = $sf === 'all' ? $displayTotal : $selectedRevenueForFilter;
            $displayTransactionsForFilter = $sf === 'all'
                ? ($displayPatientCount + $displayTxAppointmentCount + $displayTxServiceCount + $displayLabCount + $displaySurgeryCount + $displayRadiologyCount + $displayAdmissionCount + $displayEmergencyCount + $displayPharmacyCount)
                : $selectedCountForFilter;

            $yearlyTotalForFilter = match($sf) {
                'patient' => $yearlyPatientRevenue ?? 0,
                'transplant_appointment' => $yearlyTxAppointmentRevenue ?? 0,
                'transplant_services' => $yearlyTxServiceRevenue ?? 0,
                'lab' => $yearlyLabRevenue ?? 0,
                'surgery' => $yearlySurgeryRevenue ?? 0,
                'radiology' => $yearlyRadiologyRevenue ?? 0,
                'admission' => $yearlyAdmissionRevenue ?? 0,
                'emergency' => $yearlyEmergencyRevenue ?? 0,
                'pharmacy' => $yearlyPharmacyRevenue ?? 0,
                'pharmacy_profit' => $yearlyPharmacyProfit ?? 0,
                default => $yearlyTotal ?? 0,
            };
        @endphp

        <h2>📊 {{ $month ? \Carbon\Carbon::create($year, $month, 1)->format('F Y') . ' Summary' : 'Year ' . $year . ' Summary' }}</h2>
        <div class="summary-grid">
            @if($sf === 'all' || $sf === 'patient')
            <div class="summary-item">
                <div class="label">Patient Revenue</div>
                <div class="value">₹{{ number_format($displayPatientRevenue, 2) }}</div>
                <div class="sub-value">{{ $displayPatientCount }} patients</div>
            </div>
            @endif
            @if($sf === 'all' || $sf === 'transplant_appointment')
            <div class="summary-item">
                <div class="label">TX Appt</div>
                <div class="value">₹{{ number_format($displayTxAppointmentRevenue, 2) }}</div>
                <div class="sub-value">{{ $displayTxAppointmentCount }} tx</div>
            </div>
            @endif
            @if($sf === 'all' || $sf === 'transplant_services')
            <div class="summary-item">
                <div class="label">TX Services</div>
                <div class="value">₹{{ number_format($displayTxServiceRevenue, 2) }}</div>
                <div class="sub-value">{{ $displayTxServiceCount }} tx</div>
            </div>
            @endif
            @if($sf === 'all' || $sf === 'lab')
            <div class="summary-item">
                <div class="label">Lab Revenue</div>
                <div class="value">₹{{ number_format($displayLabRevenue, 2) }}</div>
                <div class="sub-value">{{ $displayLabCount }} tests</div>
            </div>
            @endif
            @if($sf === 'all' || $sf === 'surgery')
            <div class="summary-item">
                <div class="label">Surgery Revenue</div>
                <div class="value">₹{{ number_format($displaySurgeryRevenue, 2) }}</div>
                <div class="sub-value">{{ $displaySurgeryCount }} surgeries</div>
            </div>
            @endif
            @if($sf === 'all' || $sf === 'radiology')
            <div class="summary-item">
                <div class="label">Radiology Revenue</div>
                <div class="value">₹{{ number_format($displayRadiologyRevenue, 2) }}</div>
                <div class="sub-value">{{ $displayRadiologyCount }} tests</div>
            </div>
            @endif
            @if($sf === 'all' || $sf === 'admission')
            <div class="summary-item">
                <div class="label">Admission Rev</div>
                <div class="value">₹{{ number_format($displayAdmissionRevenue, 2) }}</div>
                <div class="sub-value">{{ $displayAdmissionCount }} payments</div>
            </div>
            @endif
            @if($sf === 'all' || $sf === 'emergency')
            <div class="summary-item">
                <div class="label">Emergency</div>
                <div class="value">₹{{ number_format($displayEmergencyRevenue, 2) }}</div>
                <div class="sub-value">{{ $displayEmergencyCount }} billings</div>
            </div>
            @endif
            @if($sf === 'all' || $sf === 'pharmacy')
            <div class="summary-item">
                <div class="label">Pharmacy</div>
                <div class="value">₹{{ number_format($displayPharmacyRevenue, 2) }}</div>
                <div class="sub-value">{{ $displayPharmacyCount }} inv</div>
            </div>
            @endif
            @if($sf === 'all' || $sf === 'pharmacy_profit')
            <div class="summary-item">
                <div class="label">Pharm Profit</div>
                <div class="value">₹{{ number_format($displayPharmacyProfit, 2) }}</div>
                <div class="sub-value">{{ $displayPharmacyCount }} inv</div>
            </div>
            @endif
            <div class="summary-item">
                <div class="label">Total Revenue</div>
                <div class="value">₹{{ number_format($displayTotalForFilter, 2) }}</div>
                <div class="sub-value">Combined Income</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Transactions</div>
                <div class="value">{{ $displayTransactionsForFilter }}</div>
                <div class="sub-value">All sources</div>
            </div>
        </div>
    </div>

    @if($month && !empty($dailyData))
        <!-- Daily Breakdown -->
        <h2 class="section-title">📆 Daily Breakdown - {{ \Carbon\Carbon::create($year, $month, 1)->format('F Y') }}</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Day</th>
                    @if($sf === 'all' || $sf === 'patient')
                        <th>Patient Rev</th>
                        <th>Pat</th>
                    @endif
                    @if($sf === 'all' || $sf === 'transplant_appointment')
                        <th>TX Appt</th>
                        <th>TXA</th>
                    @endif
                    @if($sf === 'all' || $sf === 'transplant_services')
                        <th>TX Svc</th>
                        <th>TXS</th>
                    @endif
                    @if($sf === 'all' || $sf === 'lab')
                        <th>Lab Rev</th>
                        <th>Lab</th>
                    @endif
                    @if($sf === 'all' || $sf === 'surgery')
                        <th>Surgery Rev</th>
                        <th>Surg</th>
                    @endif
                    @if($sf === 'all' || $sf === 'radiology')
                        <th>Radiology Rev</th>
                        <th>Rad</th>
                    @endif
                    @if($sf === 'all' || $sf === 'admission')
                        <th>Admission Rev</th>
                        <th>Adm</th>
                    @endif
                    @if($sf === 'all' || $sf === 'emergency')
                        <th>Emergency Rev</th>
                        <th>Emer</th>
                    @endif
                    @if($sf === 'all' || $sf === 'pharmacy')
                        <th>Pharmacy Rev</th>
                        <th>Pharm</th>
                    @endif
                    @if($sf === 'all' || $sf === 'pharmacy_profit')
                        <th>Pharm Profit</th>
                    @endif
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @php $totalDailyRevenue = 0; @endphp
                @foreach($dailyData as $day)
                    @php
                        $rowTotal = match($sf) {
                            'patient' => $day['patient_revenue'] ?? 0,
                            'transplant_appointment' => $day['transplant_appointment_revenue'] ?? 0,
                            'transplant_services' => $day['transplant_service_revenue'] ?? 0,
                            'lab' => $day['lab_revenue'] ?? 0,
                            'surgery' => $day['surgery_revenue'] ?? 0,
                            'radiology' => $day['radiology_revenue'] ?? 0,
                            'admission' => $day['admission_revenue'] ?? 0,
                            'emergency' => $day['emergency_revenue'] ?? 0,
                            'pharmacy' => $day['pharmacy_revenue'] ?? 0,
                            'pharmacy_profit' => $day['pharmacy_profit'] ?? 0,
                            default => $day['total_revenue'] ?? 0,
                        };
                        $totalDailyRevenue += $rowTotal;
                    @endphp
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($day['date'])->format('M d') }}</td>
                        <td>{{ $day['day_name'] }}</td>
                        @if($sf === 'all' || $sf === 'patient')
                            <td class="text-purple">₹{{ number_format($day['patient_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $day['patient_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'transplant_appointment')
                            <td class="text-indigo">₹{{ number_format($day['transplant_appointment_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $day['transplant_appointment_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'transplant_services')
                            <td class="text-teal">₹{{ number_format($day['transplant_service_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $day['transplant_service_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'lab')
                            <td class="text-orange">₹{{ number_format($day['lab_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $day['lab_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'surgery')
                            <td class="text-pink">₹{{ number_format($day['surgery_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $day['surgery_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'radiology')
                            <td class="text-teal">₹{{ number_format($day['radiology_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $day['radiology_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'admission')
                            <td class="text-indigo">₹{{ number_format($day['admission_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $day['admission_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'emergency')
                            <td class="text-red">₹{{ number_format($day['emergency_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $day['emergency_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'pharmacy')
                            <td class="text-emerald">₹{{ number_format($day['pharmacy_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $day['pharmacy_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'pharmacy_profit')
                            <td class="text-lime">₹{{ number_format($day['pharmacy_profit'] ?? 0, 2) }}</td>
                        @endif
                        <td class="text-green"><strong>₹{{ number_format($rowTotal, 2) }}</strong></td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="2">MONTH TOTAL</td>
                    @if($sf === 'all' || $sf === 'patient')
                        <td class="text-purple">₹{{ number_format($displayPatientRevenue, 2) }}</td>
                        <td>{{ $displayPatientCount }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'transplant_appointment')
                        <td class="text-indigo">₹{{ number_format($displayTxAppointmentRevenue, 2) }}</td>
                        <td>{{ $displayTxAppointmentCount }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'transplant_services')
                        <td class="text-teal">₹{{ number_format($displayTxServiceRevenue, 2) }}</td>
                        <td>{{ $displayTxServiceCount }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'lab')
                        <td class="text-orange">₹{{ number_format($displayLabRevenue, 2) }}</td>
                        <td>{{ $displayLabCount }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'surgery')
                        <td class="text-pink">₹{{ number_format($displaySurgeryRevenue, 2) }}</td>
                        <td>{{ $displaySurgeryCount }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'radiology')
                        <td class="text-teal">₹{{ number_format($displayRadiologyRevenue, 2) }}</td>
                        <td>{{ $displayRadiologyCount }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'admission')
                        <td class="text-indigo">₹{{ number_format($displayAdmissionRevenue, 2) }}</td>
                        <td>{{ $displayAdmissionCount }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'emergency')
                        <td class="text-red">₹{{ number_format($displayEmergencyRevenue, 2) }}</td>
                        <td>{{ $displayEmergencyCount }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'pharmacy')
                        <td class="text-emerald">₹{{ number_format($displayPharmacyRevenue, 2) }}</td>
                        <td>{{ $displayPharmacyCount }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'pharmacy_profit')
                        <td class="text-lime">₹{{ number_format($displayPharmacyProfit, 2) }}</td>
                    @endif
                    <td class="text-green">₹{{ number_format($totalDailyRevenue, 2) }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <!-- Monthly Summary Table -->
        <h2 class="section-title">📊 Monthly Summary - {{ $year }}</h2>
        <table>
            <thead>
                <tr>
                    <th>Month</th>
                    @if($sf === 'all' || $sf === 'patient')
                        <th>Patient Rev</th>
                        <th>Pat</th>
                    @endif
                    @if($sf === 'all' || $sf === 'transplant_appointment')
                        <th>TX Appt</th>
                        <th>TXA</th>
                    @endif
                    @if($sf === 'all' || $sf === 'transplant_services')
                        <th>TX Svc</th>
                        <th>TXS</th>
                    @endif
                    @if($sf === 'all' || $sf === 'lab')
                        <th>Lab Rev</th>
                        <th>Lab</th>
                    @endif
                    @if($sf === 'all' || $sf === 'surgery')
                        <th>Surgery Rev</th>
                        <th>Surg</th>
                    @endif
                    @if($sf === 'all' || $sf === 'radiology')
                        <th>Radiology Rev</th>
                        <th>Rad</th>
                    @endif
                    @if($sf === 'all' || $sf === 'admission')
                        <th>Admission Rev</th>
                        <th>Adm</th>
                    @endif
                    @if($sf === 'all' || $sf === 'emergency')
                        <th>Emergency Rev</th>
                        <th>Emer</th>
                    @endif
                    @if($sf === 'all' || $sf === 'pharmacy')
                        <th>Pharmacy Rev</th>
                        <th>Pharm</th>
                    @endif
                    @if($sf === 'all' || $sf === 'pharmacy_profit')
                        <th>Pharmacy Profit</th>
                    @endif
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monthlyData as $data)
                    @php
                        $rowTotal = match($sf) {
                            'patient' => $data['patient_revenue'] ?? 0,
                            'transplant_appointment' => $data['transplant_appointment_revenue'] ?? 0,
                            'transplant_services' => $data['transplant_service_revenue'] ?? 0,
                            'lab' => $data['lab_revenue'] ?? 0,
                            'surgery' => $data['surgery_revenue'] ?? 0,
                            'radiology' => $data['radiology_revenue'] ?? 0,
                            'admission' => $data['admission_revenue'] ?? 0,
                            'emergency' => $data['emergency_revenue'] ?? 0,
                            'pharmacy' => $data['pharmacy_revenue'] ?? 0,
                            'pharmacy_profit' => $data['pharmacy_profit'] ?? 0,
                            default => $data['total_revenue'] ?? 0,
                        };
                    @endphp
                    <tr>
                        <td class="text-left">{{ $data['month_name'] }} {{ $year }}</td>
                        @if($sf === 'all' || $sf === 'patient')
                            <td class="text-purple">₹{{ number_format($data['patient_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $data['patient_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'transplant_appointment')
                            <td class="text-indigo">₹{{ number_format($data['transplant_appointment_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $data['transplant_appointment_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'transplant_services')
                            <td class="text-teal">₹{{ number_format($data['transplant_service_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $data['transplant_service_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'lab')
                            <td class="text-orange">₹{{ number_format($data['lab_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $data['lab_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'surgery')
                            <td class="text-pink">₹{{ number_format($data['surgery_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $data['surgery_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'radiology')
                            <td class="text-teal">₹{{ number_format($data['radiology_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $data['radiology_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'admission')
                            <td class="text-indigo">₹{{ number_format($data['admission_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $data['admission_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'emergency')
                            <td class="text-red">₹{{ number_format($data['emergency_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $data['emergency_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'pharmacy')
                            <td class="text-emerald">₹{{ number_format($data['pharmacy_revenue'] ?? 0, 2) }}</td>
                            <td>{{ $data['pharmacy_count'] ?? 0 }}</td>
                        @endif
                        @if($sf === 'all' || $sf === 'pharmacy_profit')
                            <td class="text-lime">₹{{ number_format($data['pharmacy_profit'] ?? 0, 2) }}</td>
                        @endif
                        <td class="text-green"><strong>₹{{ number_format($rowTotal, 2) }}</strong></td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td class="text-left">YEAR {{ $year }} TOTAL</td>
                    @if($sf === 'all' || $sf === 'patient')
                        <td class="text-purple">₹{{ number_format($yearlyPatientRevenue, 2) }}</td>
                        <td>{{ $yearlyPatientCount }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'transplant_appointment')
                        <td class="text-indigo">₹{{ number_format($yearlyTxAppointmentRevenue ?? 0, 2) }}</td>
                        <td>{{ $yearlyTxAppointmentCount ?? 0 }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'transplant_services')
                        <td class="text-teal">₹{{ number_format($yearlyTxServiceRevenue ?? 0, 2) }}</td>
                        <td>{{ $yearlyTxServiceCount ?? 0 }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'lab')
                        <td class="text-orange">₹{{ number_format($yearlyLabRevenue, 2) }}</td>
                        <td>{{ $yearlyLabCount }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'surgery')
                        <td class="text-pink">₹{{ number_format($yearlySurgeryRevenue, 2) }}</td>
                        <td>{{ $yearlySurgeryCount }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'radiology')
                        <td class="text-teal">₹{{ number_format($yearlyRadiologyRevenue, 2) }}</td>
                        <td>{{ $yearlyRadiologyCount }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'admission')
                        <td class="text-indigo">₹{{ number_format($yearlyAdmissionRevenue ?? 0, 2) }}</td>
                        <td>{{ $yearlyAdmissionCount ?? 0 }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'emergency')
                        <td class="text-red">₹{{ number_format($yearlyEmergencyRevenue ?? 0, 2) }}</td>
                        <td>{{ $yearlyEmergencyCount ?? 0 }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'pharmacy')
                        <td class="text-emerald">₹{{ number_format($yearlyPharmacyRevenue ?? 0, 2) }}</td>
                        <td>{{ $yearlyPharmacyCount ?? 0 }}</td>
                    @endif
                    @if($sf === 'all' || $sf === 'pharmacy_profit')
                        <td class="text-lime">₹{{ number_format($yearlyPharmacyProfit ?? 0, 2) }}</td>
                    @endif
                    <td class="text-green">₹{{ number_format($yearlyTotalForFilter, 2) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

@endsection

@section('footer')
    <p>Generated on {{ now()->format('F d, Y h:i A') }} | Hospital Management System | Confidential Financial Report</p>
@endsection







