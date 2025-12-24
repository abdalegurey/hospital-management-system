<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Document')</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        @page {
            margin: 0;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: {{ $fontSize ?? 12 }}px;
            line-height: 1.6;
            color: #333;
            padding: 0;
            margin: 0;
        }
        /* PDF Header Image - MANDATORY: Full-width (100%), auto height, no margins */
        .pdf-header {
            width: 100%;
            margin: 0;
            padding: 0;
            text-align: center;
            background: white;
            border-bottom: 2px solid #e5e7eb;
            margin-bottom: 15px;
            overflow: hidden;
        }
        .pdf-header img {
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            display: block;
            margin: 0 !important;
            padding: 0 !important;
            object-fit: contain;
        }
        /* Content wrapper - starts below image with proper spacing */
        .pdf-content {
            padding: 10px 20px 40px 20px;
            margin-top: 0;
        }
        /* Footer */
        .pdf-footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
            text-align: center;
            font-size: 9px;
            color: #666;
            padding: 8px;
            border-top: 1px solid #e5e7eb;
            background: white;
        }
        @yield('styles')
    </style>
</head>
<body>
    <!-- Global PDF Header Image - MANDATORY: Full-width (100%), spans entire page width -->
    <div class="pdf-header">
        <img src="{{ public_path('assets/images/Screenshot 2025-12-24 101443.png') }}" alt="Hospital Header">
    </div>

    <!-- Main Content - Starts below header image -->
    <div class="pdf-content">
        @yield('content')
    </div>

    <!-- Footer -->
    <div class="pdf-footer">
        @yield('footer', '<p>Hospital Management System | Generated on ' . now()->format('F d, Y h:i A') . '</p>')
    </div>
</body>
</html>

