<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lab Request Sheet #{{ $labTest->id }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            margin: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .header h1 {
            font-size: 20px;
            font-weight: bold;
            margin: 0 0 5px 0;
            color: #003366;
        }
        .header .contact {
            font-size: 10px;
            margin: 3px 0;
        }
        .patient-info {
            margin-bottom: 15px;
            border: 1px solid #000;
            padding: 10px;
        }
        .patient-info table {
            width: 100%;
        }
        .patient-info td {
            padding: 3px 5px;
        }
        .tests-section {
            border: 2px solid #000;
            padding: 10px;
        }
        .category-header {
            background-color: #f0f0f0;
            font-weight: bold;
            padding: 5px;
            margin-top: 10px;
            margin-bottom: 5px;
            border: 1px solid #ccc;
            text-transform: uppercase;
        }
        .test-item {
            padding: 3px 10px;
        }
        .checkbox {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 1px solid #000;
            margin-right: 5px;
            vertical-align: middle;
        }
        .checkbox.checked {
            background-color: #000;
        }
        .footer {
            margin-top: 20px;
            border-top: 1px solid #ccc;
            padding-top: 10px;
        }
        .signature-box {
            display: inline-block;
            width: 45%;
            margin-top: 30px;
        }
        .grid {
            display: table;
            width: 100%;
        }
        .grid-col {
            display: table-cell;
            width: 25%;
            vertical-align: top;
            padding: 5px;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 10px;
        }
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        .status-paid {
            background-color: #d1fae5;
            color: #065f46;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1>HOREEYE MULTISPECIALITY HOSPITAL</h1>
        <div class="contact">907795490 / 907950058 / 907552722</div>
        <div class="contact">Galkacyo-Puntland-Somalia</div>
    </div>

    <!-- Lab Number & Date -->
    <div style="margin-bottom: 10px;">
        <strong>Lab No:</strong> {{ $labTest->id }} &nbsp;&nbsp;&nbsp;
        <strong>Date:</strong> {{ $labTest->requested_at->format('d/m/Y') }} &nbsp;&nbsp;&nbsp;
        <strong>Payment Status:</strong> 
        <span class="status-badge {{ $labTest->payment_status === 'Paid' ? 'status-paid' : 'status-pending' }}">
            {{ $labTest->payment_status }}
        </span>
    </div>

    <!-- Patient Information -->
    <div class="patient-info">
        <table>
            <tr>
                <td style="width: 25%;"><strong>Name:</strong> {{ $labTest->patient->first_name }} {{ $labTest->patient->last_name }}</td>
                <td style="width: 25%;"><strong>Age:</strong> {{ $labTest->patient->date_of_birth ? $labTest->patient->date_of_birth->age : 'N/A' }}</td>
                <td style="width: 25%;"><strong>Sex:</strong> {{ $labTest->patient->gender ?? 'N/A' }}</td>
                <td style="width: 25%;"><strong>Phone:</strong> {{ $labTest->patient->phone }}</td>
            </tr>
            <tr>
                <td colspan="2"><strong>Physician:</strong> Dr. {{ $labTest->doctor->first_name }} {{ $labTest->doctor->last_name }}</td>
                <td colspan="2"><strong>Total Fee:</strong> ${{ number_format($labTest->test_fee, 2) }}</td>
            </tr>
        </table>
        @if($labTest->test_description)
        <div style="margin-top: 8px;">
            <strong>Clinical Notes:</strong> {{ $labTest->test_description }}
        </div>
        @endif
    </div>

    <!-- Tests Requested -->
    <div class="tests-section">
        <h2 style="text-align: center; margin: 0 0 15px 0; font-size: 14px;">LABORATORY TESTS REQUESTED</h2>
        
        @php
            $testsByCategory = $labTest->requestItems->groupBy(function($item) {
                return $item->testCategory->category_name;
            });
        @endphp

        <div class="grid">
            @foreach($testsByCategory->chunk(ceil($testsByCategory->count() / 4)) as $chunk)
                <div class="grid-col" style="border-right: 1px solid #ccc;">
                    @foreach($chunk as $category => $items)
                        <div class="category-header">{{ $category }}</div>
                        @foreach($items as $item)
                            <div class="test-item">
                                <span class="checkbox checked"></span>
                                {{ $item->testCategory->test_name }}
                                @if($item->testCategory->test_code)
                                    <span style="font-size: 9px; color: #666;">({{ $item->testCategory->test_code }})</span>
                                @endif
                                <span style="float: right; font-weight: bold; color: #006600;">${{ number_format($item->test_price, 2) }}</span>
                            </div>
                        @endforeach
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>

    <!-- Footer / Signatures -->
    <div class="footer">
        <div style="display: flex; justify-content: space-between;">
            <div class="signature-box">
                <div style="border-top: 1px solid #000; padding-top: 5px; margin-top: 40px;">
                    <strong>Doctor Signature</strong><br>
                    Dr. {{ $labTest->doctor->first_name }} {{ $labTest->doctor->last_name }}<br>
                    {{ $labTest->requested_at->format('d/m/Y H:i') }}
                </div>
            </div>
            <div class="signature-box" style="text-align: right;">
                <div style="border-top: 1px solid #000; padding-top: 5px; margin-top: 40px;">
                    <strong>Receptionist / Lab Technician</strong><br>
                    Date: _______________
                </div>
            </div>
        </div>
    </div>

    <!-- Notes Section -->
    <div style="margin-top: 15px; border: 1px dashed #ccc; padding: 10px; background-color: #f9f9f9;">
        <strong>INSTRUCTIONS:</strong><br>
        ✓ Patient must complete payment before test processing<br>
        ✓ Receptionist: Mark as PAID and provide receipt<br>
        ✓ Lab Technician: Process test only after payment confirmation<br>
        ✓ Results will be sent back to the requesting doctor
    </div>
</body>
</html>

