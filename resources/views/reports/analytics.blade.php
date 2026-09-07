@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">📊 Analytics & Reports</h1>
            <p class="text-gray-600 mt-1">Comprehensive insights and statistics</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('reports.monthly-breakdown') }}" 
               class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 shadow-lg transition">
                <i class="fas fa-calendar-alt mr-2"></i>Monthly Breakdown
            </a>
            <a href="{{ route('reports.export-pdf', request()->all()) }}" 
               class="bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 shadow-lg transition">
                <i class="fas fa-file-pdf mr-2"></i>Export to PDF
            </a>
        </div>
    </div>

    <!-- Date Filter Section -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <form method="GET" action="{{ route('reports.analytics') }}" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Date Range</label>
                    <select name="filter" id="filterType" 
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500"
                            onchange="toggleCustomDates()">
                        <option value="today" {{ $filterType === 'today' ? 'selected' : '' }}>📅 Today</option>
                        <option value="month" {{ ($filterType ?? 'month') === 'month' ? 'selected' : '' }}>🗓️ Monthly</option>
                        <option value="year" {{ $filterType === 'year' ? 'selected' : '' }}>📆 Yearly</option>
                        <option value="custom" {{ $filterType === 'custom' ? 'selected' : '' }}>🔍 Custom Range</option>
                    </select>
                </div>

                <div id="customDates" class="col-span-2 grid grid-cols-2 gap-4 {{ ($filterType ?? 'month') !== 'custom' ? 'hidden' : '' }}">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Start Date</label>
                        <input type="date" name="start_date" value="{{ $startDate ?? '' }}" 
                               class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">End Date</label>
                        <input type="date" name="end_date" value="{{ $endDate ?? '' }}" 
                               class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Filter By Status</label>
                    <select name="status_filter" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        <option value="all" {{ ($statusFilter ?? 'all') === 'all' ? 'selected' : '' }}>All Sources</option>
                        <option value="patient" {{ ($statusFilter ?? 'all') === 'patient' ? 'selected' : '' }}>Patient Income</option>
                        <option value="transplant_appointment" {{ ($statusFilter ?? 'all') === 'transplant_appointment' ? 'selected' : '' }}>Transplant Appointment</option>
                        <option value="transplant_services" {{ ($statusFilter ?? 'all') === 'transplant_services' ? 'selected' : '' }}>Transplant Services</option>
                        <option value="lab" {{ ($statusFilter ?? 'all') === 'lab' ? 'selected' : '' }}>Lab Request</option>
                        <option value="surgery" {{ ($statusFilter ?? 'all') === 'surgery' ? 'selected' : '' }}>Surgery Payment</option>
                        <option value="radiology" {{ ($statusFilter ?? 'all') === 'radiology' ? 'selected' : '' }}>Radiology Payment</option>
                        <option value="admission" {{ ($statusFilter ?? 'all') === 'admission' ? 'selected' : '' }}>Admission Payment</option>
                        <option value="emergency" {{ ($statusFilter ?? 'all') === 'emergency' ? 'selected' : '' }}>Emergency Payment</option>
                        <option value="pharmacy" {{ ($statusFilter ?? 'all') === 'pharmacy' ? 'selected' : '' }}>Pharmacy Payment</option>
                    </select>
                </div>

                <div class="flex items-end">
                    <button type="submit" 
                            class="w-full bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-bold shadow-lg">
                        <i class="fas fa-search mr-2"></i>Apply Filter
                    </button>
                </div>

                <div class="flex items-end">
                    <a href="{{ route('reports.analytics') }}" 
                       class="w-full text-center bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition font-bold shadow-lg">
                        <i class="fas fa-redo mr-2"></i>Reset
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Overall Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-11 gap-6 mb-6">
        <!-- Total Appointments -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm font-medium">Total Appointments</p>
                    <p class="text-3xl font-bold mt-2">{{ $appointmentStats['total'] }}</p>
                    @if($growthStats['appointments'] != 0)
                        <p class="text-xs mt-2 {{ $growthStats['appointments'] > 0 ? 'text-green-200' : 'text-red-200' }}">
                            <i class="fas fa-{{ $growthStats['appointments'] > 0 ? 'arrow-up' : 'arrow-down' }}"></i>
                            {{ abs($growthStats['appointments']) }}% vs previous period
                        </p>
                    @endif
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-calendar-check text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- Total Patients -->
        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-sm font-medium">New Patients</p>
                    <p class="text-3xl font-bold mt-2">{{ $patientStats['total'] }}</p>
                    @if($growthStats['patients'] != 0)
                        <p class="text-xs mt-2 {{ $growthStats['patients'] > 0 ? 'text-green-200' : 'text-red-200' }}">
                            <i class="fas fa-{{ $growthStats['patients'] > 0 ? 'arrow-up' : 'arrow-down' }}"></i>
                            {{ abs($growthStats['patients']) }}% vs previous period
                        </p>
                    @endif
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-users text-3xl"></i>
                </div>
            </div>
        </div>

        <!-- Patient Income -->
        @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'patient')
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-100 text-sm font-medium">Patient Income</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($revenueStats['patient_revenue'] ?? 0, 2) }}</p>
                    <p class="text-xs mt-2 text-purple-200">{{ $revenueStats['patient_count'] ?? 0 }} transactions</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-user-md text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        <!-- Transplant Appointment Income -->
        @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'transplant_appointment')
        <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-indigo-100 text-sm font-medium">Transplant Appointment</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($revenueStats['transplant_appointment_revenue'] ?? 0, 2) }}</p>
                    <p class="text-xs mt-2 text-indigo-200">{{ $revenueStats['transplant_appointment_count'] ?? 0 }} transactions</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-user-md text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        <!-- Transplant Services Income -->
        @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'transplant_services')
        <div class="bg-gradient-to-br from-teal-500 to-teal-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-teal-100 text-sm font-medium">Transplant Services</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($revenueStats['transplant_service_revenue'] ?? 0, 2) }}</p>
                    <p class="text-xs mt-2 text-teal-200">{{ $revenueStats['transplant_service_count'] ?? 0 }} transactions</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-notes-medical text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        <!-- Lab Income -->
        @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'lab')
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-orange-100 text-sm font-medium">Lab Income</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($revenueStats['lab_revenue'] ?? 0, 2) }}</p>
                    <p class="text-xs mt-2 text-orange-200">{{ $revenueStats['lab_count'] ?? 0 }} tests paid</p>
                    @php $labMj = ($revenueStats['manual_journal_by_service']['lab'] ?? null); @endphp
                    @if(($labMj['discount'] ?? 0) > 0)
                        <p class="text-xs mt-1 text-orange-100">Discount ₹{{ number_format($labMj['discount'], 2) }}</p>
                    @endif
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-flask text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        <!-- Surgery Income -->
        @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'surgery')
        <div class="bg-gradient-to-br from-pink-500 to-pink-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-pink-100 text-sm font-medium">Surgery Income</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($revenueStats['surgery_revenue'] ?? 0, 2) }}</p>
                    <p class="text-xs mt-2 text-pink-200">{{ $revenueStats['surgery_count'] ?? 0 }} surgeries paid</p>
                    @php $surgMj = ($revenueStats['manual_journal_by_service']['surgery'] ?? null); @endphp
                    @if(($surgMj['discount'] ?? 0) > 0)
                        <p class="text-xs mt-1 text-pink-100">Discount ₹{{ number_format($surgMj['discount'], 2) }}</p>
                    @endif
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-procedures text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        <!-- Radiology Income -->
        @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'radiology')
        <div class="bg-gradient-to-br from-teal-500 to-teal-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-teal-100 text-sm font-medium">Radiology Income</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($revenueStats['radiology_revenue'] ?? 0, 2) }}</p>
                    <p class="text-xs mt-2 text-teal-200">{{ $revenueStats['radiology_count'] ?? 0 }} tests paid</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-x-ray text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        <!-- Admission Income -->
        @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'admission')
        <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-indigo-100 text-sm font-medium">Admission Income</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($revenueStats['admission_revenue'] ?? 0, 2) }}</p>
                    <p class="text-xs mt-2 text-indigo-200">{{ $revenueStats['admission_count'] ?? 0 }} payments</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-hospital-alt text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        <!-- Emergency Income -->
        @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'emergency')
        <div class="bg-gradient-to-br from-red-500 to-red-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-red-100 text-sm font-medium">Emergency Income</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($revenueStats['emergency_revenue'] ?? 0, 2) }}</p>
                    <p class="text-xs mt-2 text-red-200">{{ $revenueStats['emergency_count'] ?? 0 }} billings</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-ambulance text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        <!-- Pharmacy Income -->
        @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'pharmacy')
        <div class="bg-gradient-to-br from-emerald-500 to-emerald-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-emerald-100 text-sm font-medium">Pharmacy Income</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($revenueStats['pharmacy_revenue'] ?? 0, 2) }}</p>
                    <p class="text-xs mt-2 text-emerald-200">{{ $revenueStats['pharmacy_count'] ?? 0 }} sales ({{ $revenueStats['pharmacy_walk_in_count'] ?? 0 }} walk-in, {{ $revenueStats['pharmacy_invoice_count'] ?? 0 }} invoices)</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-pills text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        <!-- Pharmacy Profit -->
        @if(($statusFilter ?? 'all') === 'all' || ($statusFilter ?? 'all') === 'pharmacy')
        <div class="bg-gradient-to-br from-lime-500 to-lime-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-lime-100 text-sm font-medium">Pharmacy Profit</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($revenueStats['pharmacy_profit'] ?? 0, 2) }}</p>
                    <p class="text-xs mt-2 text-lime-200">Net profit margin</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-chart-line text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        <!-- Sales Discounts -->
        @if(($revenueStats['sales_discount_total'] ?? 0) > 0)
        <div class="bg-gradient-to-br from-rose-500 to-rose-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-rose-100 text-sm font-medium">Sales Discounts Given</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($revenueStats['sales_discount_total'], 2) }}</p>
                    <p class="text-xs mt-2 text-rose-200">Contra-revenue · posted to accounting</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-tags text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        <!-- Total Revenue -->
        <div class="bg-gradient-to-br from-red-500 to-red-600 text-white rounded-lg shadow-lg p-6 transform hover:scale-105 transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-red-100 text-sm font-medium">Total Revenue</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($revenueStats['total_revenue'] ?? 0, 2) }}</p>
                    @if(($revenueStats['manual_journal_discount'] ?? 0) > 0)
                        <p class="text-xs mt-2 text-red-100">
                            Discounts ₹{{ number_format($revenueStats['manual_journal_discount'], 2) }} not included above
                        </p>
                    @elseif($growthStats['revenue'] != 0)
                        <p class="text-xs mt-2 {{ $growthStats['revenue'] > 0 ? 'text-green-200' : 'text-red-200' }}">
                            <i class="fas fa-{{ $growthStats['revenue'] > 0 ? 'arrow-up' : 'arrow-down' }}"></i>
                            {{ abs($growthStats['revenue']) }}% vs previous period
                        </p>
                    @endif
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-money-bill-wave text-3xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Appointments Chart -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h3 class="text-xl font-bold text-gray-800 mb-4">📅 Appointments Overview</h3>
            <canvas id="appointmentsChart" height="300"></canvas>
        </div>

        <!-- Patients Chart -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h3 class="text-xl font-bold text-gray-800 mb-4">👥 Patient Registrations</h3>
            <canvas id="patientsChart" height="300"></canvas>
        </div>
    </div>

    <!-- Revenue Chart (Full Width) -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <h3 class="text-xl font-bold text-gray-800 mb-4">💰 Revenue Breakdown</h3>
        <canvas id="revenueChart" height="100"></canvas>
    </div>

    <!-- Detailed Statistics Tables -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Appointment Status Breakdown -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h3 class="text-xl font-bold text-gray-800 mb-4">📊 Appointments by Status</h3>
            <div class="space-y-3">
                <div class="flex justify-between items-center p-3 bg-green-50 rounded-lg">
                    <span class="font-medium text-gray-700">✅ Completed</span>
                    <span class="font-bold text-green-600">{{ $appointmentStats['completed'] }}</span>
                </div>
                <div class="flex justify-between items-center p-3 bg-blue-50 rounded-lg">
                    <span class="font-medium text-gray-700">⏳ Pending</span>
                    <span class="font-bold text-blue-600">{{ $appointmentStats['pending'] }}</span>
                </div>
                <div class="flex justify-between items-center p-3 bg-red-50 rounded-lg">
                    <span class="font-medium text-gray-700">❌ Cancelled</span>
                    <span class="font-bold text-red-600">{{ $appointmentStats['cancelled'] }}</span>
                </div>
            </div>
        </div>

        <!-- Patient Gender Distribution -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h3 class="text-xl font-bold text-gray-800 mb-4">👤 Patients by Gender</h3>
            <div class="space-y-3">
                <div class="flex justify-between items-center p-3 bg-blue-50 rounded-lg">
                    <span class="font-medium text-gray-700">👨 Male</span>
                    <span class="font-bold text-blue-600">{{ $patientStats['male'] }}</span>
                </div>
                <div class="flex justify-between items-center p-3 bg-pink-50 rounded-lg">
                    <span class="font-medium text-gray-700">👩 Female</span>
                    <span class="font-bold text-pink-600">{{ $patientStats['female'] }}</span>
                </div>
                <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                    <span class="font-medium text-gray-700">⚧ Other</span>
                    <span class="font-bold text-gray-600">{{ $patientStats['other'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue Breakdown Details -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <h3 class="text-xl font-bold text-gray-800 mb-4">💰 Revenue Details</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h4 class="text-lg font-semibold text-purple-600 mb-3">Patient Revenue Breakdown</h4>
                <div class="space-y-2">
                    <div class="flex justify-between items-center p-2 border-b">
                        <span class="text-gray-600">Consultation Fees (appointments.consultation_fee)</span>
                        <span class="font-bold text-purple-700">₹{{ number_format($revenueStats['patient_registration_revenue'], 2) }}</span>
                    </div>
                    @if($revenueStats['patient_additional_revenue'] > 0)
                    <div class="flex justify-between items-center p-2 border-b">
                        <span class="text-gray-600">Additional Payments</span>
                        <span class="font-bold text-purple-700">₹{{ number_format($revenueStats['patient_additional_revenue'], 2) }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between items-center p-3 bg-purple-50 rounded-lg">
                        <span class="font-medium text-gray-700">Total Patient Revenue</span>
                        <span class="font-bold text-purple-600">₹{{ number_format($revenueStats['patient_revenue'], 2) }}</span>
                    </div>
                    <div class="text-sm text-gray-600 mt-2">
                        <i class="fas fa-info-circle mr-1"></i>From {{ $revenueStats['patient_count'] }} appointments
                    </div>
                </div>
            </div>
            <div>
                <h4 class="text-lg font-semibold text-orange-600 mb-3">Lab Test Revenue</h4>
                <div class="space-y-2">
                    <div class="flex justify-between items-center p-2 border-b">
                        <span class="text-gray-600">Lab Tests Paid</span>
                        <span class="font-bold text-orange-700">{{ $revenueStats['lab_count'] ?? 0 }} tests</span>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-orange-50 rounded-lg">
                        <span class="font-medium text-gray-700">Total Lab Revenue</span>
                        <span class="font-bold text-orange-600">₹{{ number_format($revenueStats['lab_revenue'] ?? 0, 2) }}</span>
                    </div>
                    @if(($revenueStats['lab_count'] ?? 0) > 0)
                    <div class="text-sm text-gray-600 mt-2">
                        <i class="fas fa-calculator mr-1"></i>Average per test: ₹{{ number_format(($revenueStats['lab_revenue'] ?? 0) / ($revenueStats['lab_count'] ?? 1), 2) }}
                    </div>
                    @endif
                </div>
            </div>
            <div>
                <h4 class="text-lg font-semibold text-pink-600 mb-3">Surgery Revenue</h4>
                <div class="space-y-2">
                    <div class="flex justify-between items-center p-2 border-b">
                        <span class="text-gray-600">Surgeries Paid</span>
                        <span class="font-bold text-pink-700">{{ $revenueStats['surgery_count'] ?? 0 }} surgeries</span>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-pink-50 rounded-lg">
                        <span class="font-medium text-gray-700">Total Surgery Revenue</span>
                        <span class="font-bold text-pink-600">₹{{ number_format($revenueStats['surgery_revenue'] ?? 0, 2) }}</span>
                    </div>
                    @if(($revenueStats['surgery_count'] ?? 0) > 0)
                    <div class="text-sm text-gray-600 mt-2">
                        <i class="fas fa-calculator mr-1"></i>Average per surgery: ₹{{ number_format(($revenueStats['surgery_revenue'] ?? 0) / ($revenueStats['surgery_count'] ?? 1), 2) }}
                    </div>
                    @endif
                </div>
            </div>
            <div>
                <h4 class="text-lg font-semibold text-emerald-600 mb-3">Pharmacy Income</h4>
                <div class="space-y-2">
                    <div class="flex justify-between items-center p-2 border-b">
                        <span class="text-gray-600">Pharmacy Invoices Paid</span>
                        <span class="font-bold text-emerald-700">{{ $revenueStats['pharmacy_count'] ?? 0 }} invoices</span>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-emerald-50 rounded-lg">
                        <span class="font-medium text-gray-700">Total Pharmacy Income</span>
                        <span class="font-bold text-emerald-600">₹{{ number_format($revenueStats['pharmacy_revenue'] ?? 0, 2) }}</span>
                    </div>
                    @if(($revenueStats['pharmacy_count'] ?? 0) > 0)
                    <div class="text-sm text-gray-600 mt-2">
                        <i class="fas fa-calculator mr-1"></i>Average per sale: ₹{{ number_format(($revenueStats['pharmacy_revenue'] ?? 0) / max(1, $revenueStats['pharmacy_count'] ?? 1), 2) }}
                        @if(($revenueStats['pharmacy_cash_collected'] ?? 0) > 0 && abs(($revenueStats['pharmacy_cash_collected'] ?? 0) - ($revenueStats['pharmacy_revenue'] ?? 0)) > 0.01)
                        <span class="block text-xs text-gray-500 mt-1">Cash collected: ₹{{ number_format($revenueStats['pharmacy_cash_collected'] ?? 0, 2) }}</span>
                        @endif
                    </div>
                    @endif
                </div>
            </div>
            <div>
                <h4 class="text-lg font-semibold text-lime-600 mb-3">Pharmacy Profit</h4>
                <div class="space-y-2">
                    <div class="flex justify-between items-center p-2 border-b">
                        <span class="text-gray-600">Net Profit Margin</span>
                        <span class="font-bold text-lime-700">{{ ($revenueStats['pharmacy_revenue'] ?? 0) > 0 ? number_format((($revenueStats['pharmacy_profit'] ?? 0) / ($revenueStats['pharmacy_revenue'] ?? 1)) * 100, 2) : 0 }}%</span>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-lime-50 rounded-lg">
                        <span class="font-medium text-gray-700">Total Pharmacy Profit</span>
                        <span class="font-bold text-lime-600">₹{{ number_format($revenueStats['pharmacy_profit'] ?? 0, 2) }}</span>
                    </div>
                    @if(($revenueStats['pharmacy_revenue'] ?? 0) > 0)
                    <div class="text-sm text-gray-600 mt-2">
                        <i class="fas fa-info-circle mr-1"></i>Profit from {{ $revenueStats['pharmacy_count'] ?? 0 }} paid invoices
                    </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="mt-4 p-4 bg-green-50 rounded-lg border-2 border-green-300">
            <div class="flex justify-between items-center">
                <span class="text-lg font-bold text-gray-900">Grand Total Revenue:</span>
                <span class="text-2xl font-bold text-green-600">₹{{ number_format($revenueStats['total_revenue'] ?? 0, 2) }}</span>
            </div>
            <div class="text-sm text-gray-600 mt-2">
                <p>Breakdown: Patient (₹{{ number_format($revenueStats['patient_revenue'] ?? 0, 2) }}) + TX Appointment (₹{{ number_format($revenueStats['transplant_appointment_revenue'] ?? 0, 2) }}) + TX Services (₹{{ number_format($revenueStats['transplant_service_revenue'] ?? 0, 2) }}) + Lab (₹{{ number_format($revenueStats['lab_revenue'] ?? 0, 2) }}) + Surgery (₹{{ number_format($revenueStats['surgery_revenue'] ?? 0, 2) }}) + Radiology (₹{{ number_format($revenueStats['radiology_revenue'] ?? 0, 2) }}) + Admission (₹{{ number_format($revenueStats['admission_revenue'] ?? 0, 2) }}) + Emergency (₹{{ number_format($revenueStats['emergency_revenue'] ?? 0, 2) }}) + Pharmacy (₹{{ number_format($revenueStats['pharmacy_revenue'] ?? 0, 2) }})</p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
function toggleCustomDates() {
    const filterType = document.getElementById('filterType').value;
    const customDates = document.getElementById('customDates');
    if (filterType === 'custom') {
        customDates.classList.remove('hidden');
    } else {
        customDates.classList.add('hidden');
    }
}

// Appointments Chart
const appointmentsCtx = document.getElementById('appointmentsChart').getContext('2d');
new Chart(appointmentsCtx, {
    type: 'line',
    data: {
        labels: @json($appointmentChartData['labels']),
        datasets: [{
            label: 'Appointments',
            data: @json($appointmentChartData['data']),
            borderColor: 'rgb(59, 130, 246)',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top',
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

// Patients Chart
const patientsCtx = document.getElementById('patientsChart').getContext('2d');
new Chart(patientsCtx, {
    type: 'bar',
    data: {
        labels: @json($patientChartData['labels']),
        datasets: [{
            label: 'New Patients',
            data: @json($patientChartData['data']),
            backgroundColor: 'rgba(34, 197, 94, 0.7)',
            borderColor: 'rgb(34, 197, 94)',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top',
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

// Revenue Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'bar',
    data: {
        labels: @json($revenueChartData['labels']),
        datasets: [
            {
                label: 'Patient Revenue',
                data: @json($revenueChartData['patient_revenue']),
                backgroundColor: 'rgba(168, 85, 247, 0.7)',
                borderColor: 'rgb(168, 85, 247)',
                borderWidth: 2
            },
            {
                label: 'TX Appointment',
                data: @json($revenueChartData['transplant_appointment_revenue'] ?? []),
                backgroundColor: 'rgba(99, 102, 241, 0.7)',
                borderColor: 'rgb(99, 102, 241)',
                borderWidth: 2
            },
            {
                label: 'TX Services',
                data: @json($revenueChartData['transplant_service_revenue'] ?? []),
                backgroundColor: 'rgba(20, 184, 166, 0.7)',
                borderColor: 'rgb(20, 184, 166)',
                borderWidth: 2
            },
            {
                label: 'Lab Revenue',
                data: @json($revenueChartData['lab_revenue']),
                backgroundColor: 'rgba(249, 115, 22, 0.7)',
                borderColor: 'rgb(249, 115, 22)',
                borderWidth: 2
            },
            {
                label: 'Surgery Revenue',
                data: @json($revenueChartData['surgery_revenue'] ?? []),
                backgroundColor: 'rgba(236, 72, 153, 0.7)',
                borderColor: 'rgb(236, 72, 153)',
                borderWidth: 2
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top',
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': ₹' + context.parsed.y.toLocaleString();
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '₹' + value.toLocaleString();
                    }
                }
            },
            x: {
                stacked: false
            }
        }
    }
});
</script>
@endsection

