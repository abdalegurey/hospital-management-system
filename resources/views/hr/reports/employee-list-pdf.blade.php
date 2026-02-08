<!DOCTYPE html>
<html>
<head>
    <title>Employee List Report</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .pdf-header-image {
            width: 100%;
            max-width: 100%;
            height: auto;
            display: block;
            margin: 0 0 15px 0;
            padding: 0;
            object-fit: contain;
        }
        .header { text-align: center; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 24px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #666; }
    </style>
</head>
<body>
    <!-- Header Image -->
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

    <div class="header">
        <h1>🏥 Hospital Management System</h1>
        <h2>Employee List Report</h2>
        <p>Generated on: {{ $generated_at->format('M d, Y H:i:s') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Employee ID</th>
                <th>Full Name</th>
                <th>Role</th>
                <th>Department</th>
                <th>Employment Type</th>
                <th>Salary</th>
                <th>Status</th>
                <th>Hire Date</th>
            </tr>
        </thead>
        <tbody>
            @foreach($employees as $employee)
                <tr>
                    <td>{{ $employee->employee_id ?? 'N/A' }}</td>
                    <td>{{ $employee->full_name }}</td>
                    <td>{{ $employee->role }}</td>
                    <td>{{ $employee->department->name ?? 'N/A' }}</td>
                    <td>{{ $employee->employment_type }}</td>
                    <td>
                        @if($employee->employment_type === 'Volunteer' && isset($employee->volunteer_amount))
                            ${{ number_format($employee->volunteer_amount ?? 0, 2) }}
                        @elseif(isset($employee->salary) && $employee->salary > 0)
                            ${{ number_format($employee->salary ?? 0, 2) }}
                        @else
                            N/A
                        @endif
                    </td>
                    <td>{{ ucfirst($employee->status) }}</td>
                    <td>{{ $employee->hire_date->format('M d, Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <p>Total Employees: {{ $employees->count() }}</p>
    </div>
</body>
</html>






