@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">📅 Monthly Revenue Breakdown</h1>
            <p class="text-gray-600 mt-1">Detailed patient, lab, surgery, radiology, and admission revenue by month</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('reports.monthly-breakdown-pdf', ['year' => $year, 'month' => $month, 'service' => ($serviceFilter ?? 'all')]) }}" 
               class="bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 shadow-lg transition">
                <i class="fas fa-file-pdf mr-2"></i>Export PDF
            </a>
            <a href="{{ route('reports.analytics') }}" 
               class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 shadow-lg transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Analytics
            </a>
        </div>
    </div>

    <!-- Year Selector -->
    <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
        <form method="GET" action="{{ route('reports.monthly-breakdown') }}" class="flex items-center gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Select Year</label>
                <select name="year" class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    @for($y = Carbon\Carbon::now()->year; $y >= 2020; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Select Month (Optional)</label>
                <select name="month" class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="">All Months</option>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                            {{ Carbon\Carbon::create(null, $m, 1)->format('F') }}
                        </option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Service</label>
                <select name="service" class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="all" @selected(($serviceFilter ?? 'all') === 'all')>All Services</option>
                    <option value="patient" @selected(($serviceFilter ?? 'all') === 'patient')>Patient Revenue</option>
                    <option value="transplant_appointment" @selected(($serviceFilter ?? 'all') === 'transplant_appointment')>TX Appointment</option>
                    <option value="transplant_services" @selected(($serviceFilter ?? 'all') === 'transplant_services')>TX Services</option>
                    <option value="lab" @selected(($serviceFilter ?? 'all') === 'lab')>Lab</option>
                    <option value="surgery" @selected(($serviceFilter ?? 'all') === 'surgery')>Surgery</option>
                    <option value="radiology" @selected(($serviceFilter ?? 'all') === 'radiology')>Radiology</option>
                    <option value="admission" @selected(($serviceFilter ?? 'all') === 'admission')>Admission</option>
                    <option value="emergency" @selected(($serviceFilter ?? 'all') === 'emergency')>Emergency</option>
                    <option value="pharmacy" @selected(($serviceFilter ?? 'all') === 'pharmacy')>Pharmacy</option>
                    <option value="pharmacy_profit" @selected(($serviceFilter ?? 'all') === 'pharmacy_profit')>Pharmacy Profit</option>
                </select>
            </div>
            <div class="mt-6">
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition font-bold shadow-lg">
                    <i class="fas fa-search mr-2"></i>View Report
                </button>
            </div>
        </form>
    </div>

    <!-- Summary Cards - Shows yearly total or selected month -->
    <div class="grid grid-cols-1 md:grid-cols-11 gap-4 mb-6">
        @php
            $serviceFilter = $serviceFilter ?? 'all';

            // Calculate yearly totals (always needed for the monthly table)
            $yearlyPatientRevenue = array_sum(array_column($monthlyData, 'patient_revenue'));
            $yearlyTxAppointmentRevenue = array_sum(array_column($monthlyData, 'transplant_appointment_revenue'));
            $yearlyTxServiceRevenue = array_sum(array_column($monthlyData, 'transplant_service_revenue'));
            $yearlyLabRevenue = array_sum(array_column($monthlyData, 'lab_revenue'));
            $yearlySurgeryRevenue = array_sum(array_column($monthlyData, 'surgery_revenue'));
            $yearlyRadiologyRevenue = array_sum(array_column($monthlyData, 'radiology_revenue'));
            $yearlyAdmissionRevenue = array_sum(array_column($monthlyData, 'admission_revenue'));
            $yearlyEmergencyRevenue = array_sum(array_column($monthlyData, 'emergency_revenue'));
            $yearlyPharmacyRevenue = array_sum(array_column($monthlyData, 'pharmacy_revenue'));
            $yearlyPharmacyProfit = array_sum(array_column($monthlyData, 'pharmacy_profit'));
            $yearlyTotal = $yearlyPatientRevenue + $yearlyTxAppointmentRevenue + $yearlyTxServiceRevenue + $yearlyLabRevenue + $yearlySurgeryRevenue + $yearlyRadiologyRevenue + $yearlyAdmissionRevenue + $yearlyEmergencyRevenue + $yearlyPharmacyRevenue;
            $yearlyPatientCount = array_sum(array_column($monthlyData, 'patient_count'));
            $yearlyTxAppointmentCount = array_sum(array_column($monthlyData, 'transplant_appointment_count'));
            $yearlyTxServiceCount = array_sum(array_column($monthlyData, 'transplant_service_count'));
            $yearlyLabCount = array_sum(array_column($monthlyData, 'lab_count'));
            $yearlySurgeryCount = array_sum(array_column($monthlyData, 'surgery_count'));
            $yearlyRadiologyCount = array_sum(array_column($monthlyData, 'radiology_count'));
            $yearlyAdmissionCount = array_sum(array_column($monthlyData, 'admission_count'));
            $yearlyEmergencyCount = array_sum(array_column($monthlyData, 'emergency_count'));
            $yearlyPharmacyCount = array_sum(array_column($monthlyData, 'pharmacy_count'));
            
            // If a specific month is selected, show only that month's data in cards
            if ($month) {
                $selectedMonthData = collect($monthlyData)->firstWhere('month', $month);
                $displayPatientRevenue = $selectedMonthData['patient_revenue'] ?? 0;
                $displayTxAppointmentRevenue = $selectedMonthData['transplant_appointment_revenue'] ?? 0;
                $displayTxServiceRevenue = $selectedMonthData['transplant_service_revenue'] ?? 0;
                $displayLabRevenue = $selectedMonthData['lab_revenue'] ?? 0;
                $displaySurgeryRevenue = $selectedMonthData['surgery_revenue'] ?? 0;
                $displayRadiologyRevenue = $selectedMonthData['radiology_revenue'] ?? 0;
                $displayAdmissionRevenue = $selectedMonthData['admission_revenue'] ?? 0;
                $displayEmergencyRevenue = $selectedMonthData['emergency_revenue'] ?? 0;
                $displayPharmacyRevenue = $selectedMonthData['pharmacy_revenue'] ?? 0;
                $displayPharmacyProfit = $selectedMonthData['pharmacy_profit'] ?? 0;
                $displayTotal = $selectedMonthData['total_revenue'] ?? 0;
                $displayPatientCount = $selectedMonthData['patient_count'] ?? 0;
                $displayTxAppointmentCount = $selectedMonthData['transplant_appointment_count'] ?? 0;
                $displayTxServiceCount = $selectedMonthData['transplant_service_count'] ?? 0;
                $displayLabCount = $selectedMonthData['lab_count'] ?? 0;
                $displaySurgeryCount = $selectedMonthData['surgery_count'] ?? 0;
                $displayRadiologyCount = $selectedMonthData['radiology_count'] ?? 0;
                $displayAdmissionCount = $selectedMonthData['admission_count'] ?? 0;
                $displayEmergencyCount = $selectedMonthData['emergency_count'] ?? 0;
                $displayPharmacyCount = $selectedMonthData['pharmacy_count'] ?? 0;
                $displayPeriod = \Carbon\Carbon::create($year, $month, 1)->format('F Y');
            } else {
                // Show yearly totals in cards
                $displayPatientRevenue = $yearlyPatientRevenue;
                $displayTxAppointmentRevenue = $yearlyTxAppointmentRevenue;
                $displayTxServiceRevenue = $yearlyTxServiceRevenue;
                $displayLabRevenue = $yearlyLabRevenue;
                $displaySurgeryRevenue = $yearlySurgeryRevenue;
                $displayRadiologyRevenue = $yearlyRadiologyRevenue;
                $displayAdmissionRevenue = $yearlyAdmissionRevenue;
                $displayEmergencyRevenue = $yearlyEmergencyRevenue;
                $displayPharmacyRevenue = $yearlyPharmacyRevenue;
                $displayPharmacyProfit = $yearlyPharmacyProfit;
                $displayTotal = $yearlyTotal;
                $displayPatientCount = $yearlyPatientCount;
                $displayTxAppointmentCount = $yearlyTxAppointmentCount;
                $displayTxServiceCount = $yearlyTxServiceCount;
                $displayLabCount = $yearlyLabCount;
                $displaySurgeryCount = $yearlySurgeryCount;
                $displayRadiologyCount = $yearlyRadiologyCount;
                $displayAdmissionCount = $yearlyAdmissionCount;
                $displayEmergencyCount = $yearlyEmergencyCount;
                $displayPharmacyCount = $yearlyPharmacyCount;
                $displayPeriod = 'Year ' . $year;
            }

            $selectedRevenueForFilter = match($serviceFilter) {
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

            $selectedCountForFilter = match($serviceFilter) {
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

            $displayTotalForFilter = $serviceFilter === 'all' ? $displayTotal : $selectedRevenueForFilter;
            $displayTransactionsForFilter = $serviceFilter === 'all'
                ? ($displayPatientCount + $displayTxAppointmentCount + $displayTxServiceCount + $displayLabCount + $displaySurgeryCount + $displayRadiologyCount + $displayAdmissionCount + $displayEmergencyCount + $displayPharmacyCount)
                : $selectedCountForFilter;

            $yearlyTotalForFilter = match($serviceFilter) {
                'patient' => $yearlyPatientRevenue,
                'transplant_appointment' => $yearlyTxAppointmentRevenue,
                'transplant_services' => $yearlyTxServiceRevenue,
                'lab' => $yearlyLabRevenue,
                'surgery' => $yearlySurgeryRevenue,
                'radiology' => $yearlyRadiologyRevenue,
                'admission' => $yearlyAdmissionRevenue,
                'emergency' => $yearlyEmergencyRevenue,
                'pharmacy' => $yearlyPharmacyRevenue,
                'pharmacy_profit' => $yearlyPharmacyProfit,
                default => $yearlyTotal,
            };
        @endphp

        @if($serviceFilter === 'all' || $serviceFilter === 'patient')
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-100 text-sm font-medium">Patient Revenue</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($displayPatientRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-purple-200">{{ $displayPatientCount }} patients</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-user-md text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        @if($serviceFilter === 'all' || $serviceFilter === 'transplant_appointment')
        <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-indigo-100 text-sm font-medium">TX Appointment</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($displayTxAppointmentRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-indigo-200">{{ $displayTxAppointmentCount }} tx</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-user-md text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        @if($serviceFilter === 'all' || $serviceFilter === 'transplant_services')
        <div class="bg-gradient-to-br from-teal-500 to-teal-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-teal-100 text-sm font-medium">TX Services</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($displayTxServiceRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-teal-200">{{ $displayTxServiceCount }} tx</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-notes-medical text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        @if($serviceFilter === 'all' || $serviceFilter === 'lab')
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-orange-100 text-sm font-medium">Lab Revenue</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($displayLabRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-orange-200">{{ $displayLabCount }} tests</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-flask text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        @if($serviceFilter === 'all' || $serviceFilter === 'surgery')
        <div class="bg-gradient-to-br from-pink-500 to-pink-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-pink-100 text-sm font-medium">Surgery Revenue</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($displaySurgeryRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-pink-200">{{ $displaySurgeryCount }} surgeries</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-procedures text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        @if($serviceFilter === 'all' || $serviceFilter === 'radiology')
        <div class="bg-gradient-to-br from-teal-500 to-teal-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-teal-100 text-sm font-medium">Radiology Revenue</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($displayRadiologyRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-teal-200">{{ $displayRadiologyCount }} tests</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-x-ray text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        @if($serviceFilter === 'all' || $serviceFilter === 'admission')
        <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-indigo-100 text-sm font-medium">Admission Revenue</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($displayAdmissionRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-indigo-200">{{ $displayAdmissionCount }} payments</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-hospital-user text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        @if($serviceFilter === 'all' || $serviceFilter === 'emergency')
        <div class="bg-gradient-to-br from-red-500 to-red-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-red-100 text-sm font-medium">Emergency Revenue</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($displayEmergencyRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-red-200">{{ $displayEmergencyCount }} billings</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-ambulance text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy')
        <div class="bg-gradient-to-br from-emerald-500 to-emerald-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-emerald-100 text-sm font-medium">Pharmacy Income</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($displayPharmacyRevenue, 2) }}</p>
                    <p class="text-xs mt-2 text-emerald-200">{{ $displayPharmacyCount }} invoices</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-pills text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy_profit')
        <div class="bg-gradient-to-br from-lime-500 to-lime-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-lime-100 text-sm font-medium">Pharmacy Profit</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($displayPharmacyProfit, 2) }}</p>
                    <p class="text-xs mt-2 text-lime-200">Net profit margin</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-chart-line text-3xl"></i>
                </div>
            </div>
        </div>
        @endif

        <div class="bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-sm font-medium">Total Revenue</p>
                    <p class="text-3xl font-bold mt-2">₹{{ number_format($displayTotalForFilter, 2) }}</p>
                    <p class="text-xs mt-2 text-green-200">{{ $displayPeriod }}</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-money-bill-wave text-3xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-lg shadow-lg p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm font-medium">Total Transactions</p>
                    <p class="text-3xl font-bold mt-2">{{ $displayTransactionsForFilter }}</p>
                    <p class="text-xs mt-2 text-blue-200">{{ $month ? 'Monthly' : 'All sources' }}</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <i class="fas fa-receipt text-3xl"></i>
                </div>
            </div>
        </div>
    </div>

    @if($month)
        <!-- Daily Breakdown for Selected Month -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">
                📆 Daily Breakdown - {{ Carbon\Carbon::create($year, $month, 1)->format('F Y') }}
            </h2>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Day</th>
                            @if($serviceFilter === 'all' || $serviceFilter === 'patient')
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Patient Revenue</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Patients</th>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'transplant_appointment')
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">TX Appt Revenue</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">TX Appts</th>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'transplant_services')
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">TX Services</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">TX Svc Tx</th>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'lab')
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Lab Revenue</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Lab Tests</th>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'surgery')
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Surgery Revenue</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Surgeries</th>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'radiology')
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Radiology Revenue</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Radiology Tests</th>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'admission')
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Admission Revenue</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Admissions</th>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'emergency')
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Emergency Revenue</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Emergency Billings</th>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy')
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Pharmacy Revenue</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Pharmacy Invoices</th>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy_profit')
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Pharmacy Profit</th>
                            @endif
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @php $totalDailyRevenue = 0; @endphp
                        @foreach($dailyData as $day)
                            @php
                                $rowTotal = match($serviceFilter) {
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
                            <tr class="hover:bg-gray-50 {{ ($rowTotal ?? 0) > 0 ? '' : 'opacity-50' }}">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    {{ Carbon\Carbon::parse($day['date'])->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ Carbon\Carbon::parse($day['date'])->format('l') }}
                                </td>
                                @if($serviceFilter === 'all' || $serviceFilter === 'patient')
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-purple-600">
                                    ₹{{ number_format($day['patient_revenue'], 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                    {{ $day['patient_count'] }}
                                </td>
                                @endif
                                @if($serviceFilter === 'all' || $serviceFilter === 'transplant_appointment')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-indigo-600">
                                ₹{{ number_format($day['transplant_appointment_revenue'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                {{ $day['transplant_appointment_count'] ?? 0 }}
                            </td>
                                @endif
                                @if($serviceFilter === 'all' || $serviceFilter === 'transplant_services')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-teal-600">
                                ₹{{ number_format($day['transplant_service_revenue'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                {{ $day['transplant_service_count'] ?? 0 }}
                            </td>
                                @endif
                                @if($serviceFilter === 'all' || $serviceFilter === 'lab')
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-orange-600">
                                    ₹{{ number_format($day['lab_revenue'], 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                    {{ $day['lab_count'] }}
                                </td>
                                @endif
                                @if($serviceFilter === 'all' || $serviceFilter === 'surgery')
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-pink-600">
                                    ₹{{ number_format($day['surgery_revenue'] ?? 0, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                    {{ $day['surgery_count'] ?? 0 }}
                                </td>
                                @endif
                                @if($serviceFilter === 'all' || $serviceFilter === 'radiology')
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-teal-600">
                                    ₹{{ number_format($day['radiology_revenue'] ?? 0, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                    {{ $day['radiology_count'] ?? 0 }}
                                </td>
                                @endif
                                @if($serviceFilter === 'all' || $serviceFilter === 'admission')
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-indigo-600">
                                    ₹{{ number_format($day['admission_revenue'] ?? 0, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                    {{ $day['admission_count'] ?? 0 }}
                                </td>
                                @endif
                                @if($serviceFilter === 'all' || $serviceFilter === 'emergency')
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-red-600">
                                    ₹{{ number_format($day['emergency_revenue'] ?? 0, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                    {{ $day['emergency_count'] ?? 0 }}
                                </td>
                                @endif
                                @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy')
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-emerald-600">
                                    ₹{{ number_format($day['pharmacy_revenue'] ?? 0, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                    {{ $day['pharmacy_count'] ?? 0 }}
                                </td>
                                @endif
                                @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy_profit')
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-lime-600">
                                    ₹{{ number_format($day['pharmacy_profit'] ?? 0, 2) }}
                                </td>
                                @endif
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold text-green-600">
                                    ₹{{ number_format($rowTotal, 2) }}
                                </td>
                            </tr>
                        @endforeach
                        <tr class="bg-gray-100 font-bold">
                            <td colspan="2" class="px-6 py-4 text-sm text-gray-900">MONTH TOTAL</td>
                            @if($serviceFilter === 'all' || $serviceFilter === 'patient')
                            <td class="px-6 py-4 text-sm text-right text-purple-700">
                                ₹{{ number_format(array_sum(array_column($dailyData, 'patient_revenue')), 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-gray-700">
                                {{ array_sum(array_column($dailyData, 'patient_count')) }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'transplant_appointment')
                            <td class="px-6 py-4 text-sm text-right text-indigo-700">
                                ₹{{ number_format(array_sum(array_column($dailyData, 'transplant_appointment_revenue')), 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-gray-700">
                                {{ array_sum(array_column($dailyData, 'transplant_appointment_count')) }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'transplant_services')
                            <td class="px-6 py-4 text-sm text-right text-teal-700">
                                ₹{{ number_format(array_sum(array_column($dailyData, 'transplant_service_revenue')), 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-gray-700">
                                {{ array_sum(array_column($dailyData, 'transplant_service_count')) }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'lab')
                            <td class="px-6 py-4 text-sm text-right text-orange-700">
                                ₹{{ number_format(array_sum(array_column($dailyData, 'lab_revenue')), 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-gray-700">
                                {{ array_sum(array_column($dailyData, 'lab_count')) }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'surgery')
                            <td class="px-6 py-4 text-sm text-right text-pink-700">
                                ₹{{ number_format(array_sum(array_column($dailyData, 'surgery_revenue')), 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-gray-700">
                                {{ array_sum(array_column($dailyData, 'surgery_count')) }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'radiology')
                            <td class="px-6 py-4 text-sm text-right text-teal-700">
                                ₹{{ number_format(array_sum(array_column($dailyData, 'radiology_revenue')), 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-gray-700">
                                {{ array_sum(array_column($dailyData, 'radiology_count')) }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'admission')
                            <td class="px-6 py-4 text-sm text-right text-indigo-700">
                                ₹{{ number_format(array_sum(array_column($dailyData, 'admission_revenue')), 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-gray-700">
                                {{ array_sum(array_column($dailyData, 'admission_count')) }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'emergency')
                            <td class="px-6 py-4 text-sm text-right text-red-700">
                                ₹{{ number_format(array_sum(array_column($dailyData, 'emergency_revenue')), 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-gray-700">
                                {{ array_sum(array_column($dailyData, 'emergency_count')) }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy')
                            <td class="px-6 py-4 text-sm text-right text-emerald-700">
                                ₹{{ number_format(array_sum(array_column($dailyData, 'pharmacy_revenue')), 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-gray-700">
                                {{ array_sum(array_column($dailyData, 'pharmacy_count')) }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy_profit')
                            <td class="px-6 py-4 text-sm text-right text-lime-700">
                                ₹{{ number_format(array_sum(array_column($dailyData, 'pharmacy_profit')), 2) }}
                            </td>
                            @endif
                            <td class="px-6 py-4 text-sm text-right text-green-700">
                                ₹{{ number_format($totalDailyRevenue, 2) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Monthly Summary Table -->
    <div class="bg-white rounded-lg shadow-lg p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">📊 Monthly Summary - {{ $year }}</h2>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Month</th>
                        @if($serviceFilter === 'all' || $serviceFilter === 'patient')
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Patient Revenue</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Patients</th>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'transplant_appointment')
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">TX Appt Revenue</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">TX Appts</th>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'transplant_services')
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">TX Service</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">TX Svc Tx</th>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'lab')
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Lab Revenue</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Lab Tests</th>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'surgery')
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Surgery Revenue</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Surgeries</th>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'radiology')
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Radiology Revenue</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Radiology Tests</th>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'admission')
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Admission Revenue</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Admissions</th>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'emergency')
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Emergency Revenue</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Emergency Billings</th>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy')
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Pharmacy Revenue</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Pharmacy Invoices</th>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy_profit')
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Pharmacy Profit</th>
                        @endif
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Revenue</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($monthlyData as $data)
                        @php
                            $rowTotal = match($serviceFilter) {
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
                        <tr class="hover:bg-gray-50 {{ ($rowTotal ?? 0) > 0 ? '' : 'opacity-50' }}">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                {{ $data['month_name'] }} {{ $year }}
                            </td>
                            @if($serviceFilter === 'all' || $serviceFilter === 'patient')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-purple-600">
                                ₹{{ number_format($data['patient_revenue'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                {{ $data['patient_count'] }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'transplant_appointment')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-indigo-600">
                                ₹{{ number_format($data['transplant_appointment_revenue'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                {{ $data['transplant_appointment_count'] ?? 0 }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'transplant_services')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-teal-600">
                                ₹{{ number_format($data['transplant_service_revenue'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                {{ $data['transplant_service_count'] ?? 0 }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'lab')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-orange-600">
                                ₹{{ number_format($data['lab_revenue'], 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                {{ $data['lab_count'] }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'surgery')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-pink-600">
                                ₹{{ number_format($data['surgery_revenue'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                {{ $data['surgery_count'] ?? 0 }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'radiology')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-teal-600">
                                ₹{{ number_format($data['radiology_revenue'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                {{ $data['radiology_count'] ?? 0 }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'admission')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-indigo-600">
                                ₹{{ number_format($data['admission_revenue'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                {{ $data['admission_count'] ?? 0 }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'emergency')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-red-600">
                                ₹{{ number_format($data['emergency_revenue'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                {{ $data['emergency_count'] ?? 0 }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-emerald-600">
                                ₹{{ number_format($data['pharmacy_revenue'] ?? 0, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right text-gray-500">
                                {{ $data['pharmacy_count'] ?? 0 }}
                            </td>
                            @endif
                            @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy_profit')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-lime-600">
                                ₹{{ number_format($data['pharmacy_profit'] ?? 0, 2) }}
                            </td>
                            @endif
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold text-green-600">
                                ₹{{ number_format($rowTotal, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <a href="{{ route('reports.monthly-breakdown', ['year' => $year, 'month' => $data['month'], 'service' => ($serviceFilter ?? 'all')]) }}" 
                                   class="text-blue-600 hover:text-blue-800 font-medium text-sm">
                                    <i class="fas fa-eye mr-1"></i>View Daily
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    <tr class="bg-gray-100 font-bold">
                        <td class="px-6 py-4 text-sm text-gray-900">YEAR {{ $year }} TOTAL</td>
                        @if($serviceFilter === 'all' || $serviceFilter === 'patient')
                        <td class="px-6 py-4 text-sm text-right text-purple-700">
                            ₹{{ number_format($yearlyPatientRevenue, 2) }}
                        </td>
                        <td class="px-6 py-4 text-sm text-right text-gray-700">
                            {{ $yearlyPatientCount }}
                        </td>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'transplant_appointment')
                        <td class="px-6 py-4 text-sm text-right text-indigo-700">
                            ₹{{ number_format($yearlyTxAppointmentRevenue, 2) }}
                        </td>
                        <td class="px-6 py-4 text-sm text-right text-gray-700">
                            {{ $yearlyTxAppointmentCount }}
                        </td>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'transplant_services')
                        <td class="px-6 py-4 text-sm text-right text-teal-700">
                            ₹{{ number_format($yearlyTxServiceRevenue, 2) }}
                        </td>
                        <td class="px-6 py-4 text-sm text-right text-gray-700">
                            {{ $yearlyTxServiceCount }}
                        </td>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'lab')
                        <td class="px-6 py-4 text-sm text-right text-orange-700">
                            ₹{{ number_format($yearlyLabRevenue, 2) }}
                        </td>
                        <td class="px-6 py-4 text-sm text-right text-gray-700">
                            {{ $yearlyLabCount }}
                        </td>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'surgery')
                        <td class="px-6 py-4 text-sm text-right text-pink-700">
                            ₹{{ number_format($yearlySurgeryRevenue, 2) }}
                        </td>
                        <td class="px-6 py-4 text-sm text-right text-gray-700">
                            {{ $yearlySurgeryCount }}
                        </td>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'radiology')
                        <td class="px-6 py-4 text-sm text-right text-teal-700">
                            ₹{{ number_format($yearlyRadiologyRevenue, 2) }}
                        </td>
                        <td class="px-6 py-4 text-sm text-right text-gray-700">
                            {{ $yearlyRadiologyCount }}
                        </td>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'admission')
                        <td class="px-6 py-4 text-sm text-right text-indigo-700">
                            ₹{{ number_format($yearlyAdmissionRevenue, 2) }}
                        </td>
                        <td class="px-6 py-4 text-sm text-right text-gray-700">
                            {{ $yearlyAdmissionCount }}
                        </td>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'emergency')
                        <td class="px-6 py-4 text-sm text-right text-red-700">
                            ₹{{ number_format($yearlyEmergencyRevenue, 2) }}
                        </td>
                        <td class="px-6 py-4 text-sm text-right text-gray-700">
                            {{ $yearlyEmergencyCount }}
                        </td>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy')
                        <td class="px-6 py-4 text-sm text-right text-emerald-700">
                            ₹{{ number_format($yearlyPharmacyRevenue, 2) }}
                        </td>
                        <td class="px-6 py-4 text-sm text-right text-gray-700">
                            {{ $yearlyPharmacyCount }}
                        </td>
                        @endif
                        @if($serviceFilter === 'all' || $serviceFilter === 'pharmacy_profit')
                        <td class="px-6 py-4 text-sm text-right text-lime-700">
                            ₹{{ number_format($yearlyPharmacyProfit, 2) }}
                        </td>
                        @endif
                        <td class="px-6 py-4 text-sm text-right text-green-700">
                            ₹{{ number_format($yearlyTotalForFilter, 2) }}
                        </td>
                        <td class="px-6 py-4"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

