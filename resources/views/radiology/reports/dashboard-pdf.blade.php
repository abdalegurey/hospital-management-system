<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Radiology Statistics Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #333;
            padding-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            color: #1a202c;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .info-section {
            margin-bottom: 20px;
        }
        .info-section h2 {
            font-size: 18px;
            color: #2d3748;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table th {
            background-color: #4a5568;
            color: white;
            padding: 10px;
            text-align: left;
            font-weight: bold;
        }
        table td {
            padding: 8px;
            border-bottom: 1px solid #e2e8f0;
        }
        table tr:nth-child(even) {
            background-color: #f7fafc;
        }
        .stat-box {
            display: inline-block;
            width: 48%;
            margin: 1%;
            padding: 15px;
            background-color: #f7fafc;
            border-left: 4px solid #4299e1;
            vertical-align: top;
        }
        .stat-box h3 {
            margin: 0 0 10px 0;
            font-size: 14px;
            color: #2d3748;
        }
        .stat-box .value {
            font-size: 24px;
            font-weight: bold;
            color: #1a202c;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #e2e8f0;
            text-align: center;
            color: #666;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Radiology Statistics Report</h1>
        <p>Hospital Management System</p>
        <p>Period: {{ $filterStartDate->format('M d, Y') }} to {{ $filterEndDate->format('M d, Y') }}</p>
        <p>Generated on: {{ now()->format('M d, Y h:i A') }}</p>
        @if($user->role === 'Radiologist')
        <p>Report for: {{ $user->name }}</p>
        @endif
    </div>

    <div class="info-section">
        <h2>Summary Statistics</h2>
        <div class="stat-box">
            <h3>Total Requests</h3>
            <div class="value">{{ $totalRequests }}</div>
        </div>
        <div class="stat-box">
            <h3>Completed Requests</h3>
            <div class="value">{{ $completedRequests }}</div>
        </div>
        <div class="stat-box">
            <h3>Total Results</h3>
            <div class="value">{{ $totalResults }}</div>
        </div>
        <div class="stat-box">
            <h3>Final Results</h3>
            <div class="value">{{ $finalResults }}</div>
        </div>
        <div class="stat-box" style="width: 98%;">
            <h3>Total Revenue</h3>
            <div class="value">${{ number_format($totalRevenue, 2) }}</div>
        </div>
    </div>

    <div class="info-section">
        <h2>Monthly Breakdown</h2>
        <table>
            <thead>
                <tr>
                    <th>Month</th>
                    <th style="text-align: center;">Requests</th>
                    <th style="text-align: center;">Results</th>
                    <th style="text-align: right;">Revenue</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monthlyBreakdown as $month)
                <tr>
                    <td>{{ $month['month'] }}</td>
                    <td style="text-align: center;">{{ $month['requests'] }}</td>
                    <td style="text-align: center;">{{ $month['results'] }}</td>
                    <td style="text-align: right;">${{ number_format($month['revenue'], 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background-color: #e2e8f0; font-weight: bold;">
                    <td>Total</td>
                    <td style="text-align: center;">{{ collect($monthlyBreakdown)->sum('requests') }}</td>
                    <td style="text-align: center;">{{ collect($monthlyBreakdown)->sum('results') }}</td>
                    <td style="text-align: right;">${{ number_format(collect($monthlyBreakdown)->sum('revenue'), 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="footer">
        <p>This report was generated automatically by the Hospital Management System.</p>
        <p>For questions or concerns, please contact the system administrator.</p>
    </div>
</body>
</html>


















