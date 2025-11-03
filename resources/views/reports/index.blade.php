@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <h1 class="text-3xl font-bold mb-6">Reports & Analytics</h1>
        
        <!-- System Overview -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Patients</div>
                <div class="text-3xl font-bold text-blue-600">{{ $totalPatients }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Appointments</div>
                <div class="text-3xl font-bold text-green-600">{{ $totalAppointments }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Revenue</div>
                <div class="text-3xl font-bold text-purple-600">₨ {{ number_format($totalRevenue, 2) }}</div>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Total Prescriptions</div>
                <div class="text-3xl font-bold text-orange-600">{{ $totalPrescriptions }}</div>
            </div>
        </div>

        <!-- Available Reports -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Revenue Report -->
            <div class="bg-white rounded-lg shadow overflow-hidden hover:shadow-lg transition">
                <div class="bg-gradient-to-r from-green-500 to-green-600 p-6 text-white">
                    <i class="fas fa-chart-line text-3xl mb-2"></i>
                    <h2 class="text-2xl font-bold">Revenue Report</h2>
                </div>
                <div class="p-6">
                    <p class="text-gray-600 mb-4">View revenue data, invoices, and payment history with custom date filtering.</p>
                    <ul class="text-sm text-gray-500 space-y-2 mb-6">
                        <li>✓ Date range filtering</li>
                        <li>✓ Total revenue & average amount</li>
                        <li>✓ Paid invoices listing</li>
                        <li>✓ Print & export</li>
                    </ul>
                    <a href="{{ route('reports.revenue') }}" class="inline-block bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                        View Report <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>

            <!-- Prescriptions Report -->
            <div class="bg-white rounded-lg shadow overflow-hidden hover:shadow-lg transition">
                <div class="bg-gradient-to-r from-blue-500 to-blue-600 p-6 text-white">
                    <i class="fas fa-prescription-bottle-alt text-3xl mb-2"></i>
                    <h2 class="text-2xl font-bold">Prescriptions Report</h2>
                </div>
                <div class="p-6">
                    <p class="text-gray-600 mb-4">Track prescription history, status, and dispensing information with flexible filtering.</p>
                    <ul class="text-sm text-gray-500 space-y-2 mb-6">
                        <li>✓ Date & status filtering</li>
                        <li>✓ Dispensed vs Pending count</li>
                        <li>✓ Patient & doctor info</li>
                        <li>✓ Print & export</li>
                    </ul>
                    <a href="{{ route('reports.prescriptions') }}" class="inline-block bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        View Report <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>

            <!-- Lab Tests Report -->
            <div class="bg-white rounded-lg shadow overflow-hidden hover:shadow-lg transition">
                <div class="bg-gradient-to-r from-purple-500 to-purple-600 p-6 text-white">
                    <i class="fas fa-flask-vial text-3xl mb-2"></i>
                    <h2 class="text-2xl font-bold">Lab Tests Report</h2>
                </div>
                <div class="p-6">
                    <p class="text-gray-600 mb-4">Monitor laboratory operations, test requests, and completion rates.</p>
                    <ul class="text-sm text-gray-500 space-y-2 mb-6">
                        <li>✓ Date range filtering</li>
                        <li>✓ Completed vs Pending tests</li>
                        <li>✓ Patient & doctor details</li>
                        <li>✓ Print & export</li>
                    </ul>
                    <a href="{{ route('reports.lab-tests') }}" class="inline-block bg-purple-600 text-white px-4 py-2 rounded hover:bg-purple-700">
                        View Report <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>

            <!-- Admissions Report -->
            <div class="bg-white rounded-lg shadow overflow-hidden hover:shadow-lg transition">
                <div class="bg-gradient-to-r from-red-500 to-red-600 p-6 text-white">
                    <i class="fas fa-hospital-user text-3xl mb-2"></i>
                    <h2 class="text-2xl font-bold">Admissions Report</h2>
                </div>
                <div class="p-6">
                    <p class="text-gray-600 mb-4">Track patient admissions, discharges, and ward occupancy details.</p>
                    <ul class="text-sm text-gray-500 space-y-2 mb-6">
                        <li>✓ Date range filtering</li>
                        <li>✓ Discharged vs Admitted count</li>
                        <li>✓ Ward & patient info</li>
                        <li>✓ Print & export</li>
                    </ul>
                    <a href="{{ route('reports.admissions') }}" class="inline-block bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">
                        View Report <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>

            <!-- Inventory Report -->
            <div class="bg-white rounded-lg shadow overflow-hidden hover:shadow-lg transition">
                <div class="bg-gradient-to-r from-yellow-500 to-yellow-600 p-6 text-white">
                    <i class="fas fa-boxes-stacked text-3xl mb-2"></i>
                    <h2 class="text-2xl font-bold">Inventory Report</h2>
                </div>
                <div class="p-6">
                    <p class="text-gray-600 mb-4">Monitor medicine stock levels, expiry dates, and inventory value.</p>
                    <ul class="text-sm text-gray-500 space-y-2 mb-6">
                        <li>✓ All medicines listing</li>
                        <li>✓ Low stock alerts</li>
                        <li>✓ Expired medicines count</li>
                        <li>✓ Inventory value calculation</li>
                    </ul>
                    <a href="{{ route('reports.inventory') }}" class="inline-block bg-yellow-600 text-white px-4 py-2 rounded hover:bg-yellow-700">
                        View Report <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>

            <!-- Coming Soon -->
            <div class="bg-gray-100 rounded-lg shadow overflow-hidden opacity-50">
                <div class="bg-gradient-to-r from-gray-400 to-gray-500 p-6 text-white">
                    <i class="fas fa-chart-pie text-3xl mb-2"></i>
                    <h2 class="text-2xl font-bold">Advanced Analytics</h2>
                </div>
                <div class="p-6">
                    <p class="text-gray-600 mb-4">Coming soon: Comprehensive analytics with charts, graphs, and forecasting.</p>
                    <ul class="text-sm text-gray-500 space-y-2 mb-6">
                        <li>⏳ ApexCharts integration</li>
                        <li>⏳ Trend analysis</li>
                        <li>⏳ Custom KPIs</li>
                        <li>⏳ Predictive analytics</li>
                    </ul>
                    <button disabled class="inline-block bg-gray-600 text-white px-4 py-2 rounded opacity-50 cursor-not-allowed">
                        Coming Soon
                    </button>
                </div>
            </div>
        </div>

        <!-- Report Documentation -->
        <div class="mt-12 bg-blue-50 rounded-lg p-6 border border-blue-200">
            <h3 class="text-lg font-bold text-blue-900 mb-4">📋 Report Features</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
                <div>
                    <h4 class="font-semibold text-blue-900 mb-2">Date Filtering</h4>
                    <p class="text-blue-800">All reports support custom date range filtering to focus on specific time periods.</p>
                </div>
                <div>
                    <h4 class="font-semibold text-blue-900 mb-2">Print & Export</h4>
                    <p class="text-blue-800">Generate print-friendly versions and export reports in various formats.</p>
                </div>
                <div>
                    <h4 class="font-semibold text-blue-900 mb-2">Role-Based Access</h4>
                    <p class="text-blue-800">Different user roles can access appropriate reports based on permissions.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
