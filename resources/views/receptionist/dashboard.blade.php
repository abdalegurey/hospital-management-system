@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Receptionist Payment Center</h1>
                <p class="text-gray-500 mt-1">Review and manage lab and surgery payments by status.</p>
            </div>
            @php
                $unreadCount = \App\Models\Notification::where('user_id', Auth::id())
                    ->where('is_read', false)
                    ->whereIn('type', [
                        \App\Models\Notification::TYPE_LAB_REQUEST_CREATED,
                        \App\Models\Notification::TYPE_SURGERY_PAYMENT,
                        \App\Models\Notification::TYPE_PAYMENT,
                    ])->count();
            @endphp
            @if($unreadCount > 0)
                <a href="{{ route('notifications.index') }}"
                   class="inline-flex items-center px-5 py-3 bg-yellow-600 text-white rounded-lg font-semibold shadow hover:bg-yellow-700 transition">
                    <i class="fas fa-bell mr-2"></i>{{ $unreadCount }} new alert{{ $unreadCount > 1 ? 's' : '' }}
                </a>
            @endif
        </div>

        <!-- Month Selector and Filters -->
        <div class="bg-white rounded-lg shadow border border-gray-100 mb-8">
            <form method="GET" action="{{ route('dashboard') }}"
                  class="p-4 grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Select Month</label>
                    <select name="month" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" @selected(($selectedMonth ?? now()->month) == $m)>
                                {{ \Carbon\Carbon::create(null, $m, 1)->format('F') }}
                            </option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Year</label>
                    <select name="year" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        @for($y = now()->year; $y >= now()->year - 2; $y--)
                            <option value="{{ $y }}" @selected(($selectedYear ?? now()->year) == $y)>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Payment Type</label>
                    <select name="payment_type" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        <option value="all" @selected(($paymentTypeFilter ?? 'all') === 'all')>All Payments</option>
                        <option value="appointment" @selected(($paymentTypeFilter ?? 'all') === 'appointment')>Appointment Payments</option>
                        <option value="transplant_appointment" @selected(($paymentTypeFilter ?? 'all') === 'transplant_appointment')>Transplant Appointment Payments</option>
                        <option value="transplant_services" @selected(($paymentTypeFilter ?? 'all') === 'transplant_services')>Transplant Services Payments</option>
                        <option value="lab" @selected(($paymentTypeFilter ?? 'all') === 'lab')>Lab Payments</option>
                        <option value="surgery" @selected(($paymentTypeFilter ?? 'all') === 'surgery')>Surgery Payments</option>
                        <option value="radiology" @selected(($paymentTypeFilter ?? 'all') === 'radiology')>Radiology Payments</option>
                        <option value="admission" @selected(($paymentTypeFilter ?? 'all') === 'admission')>Admission Payments</option>
                        <option value="emergency" @selected(($paymentTypeFilter ?? 'all') === 'emergency')>Emergency Payments</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Payment Status</label>
                    <select name="payment_status" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                        <option value="all" @selected(($paymentStatusFilter ?? 'all') === 'all')>All Statuses</option>
                        <option value="paid" @selected(($paymentStatusFilter ?? 'all') === 'paid')>Paid</option>
                        <option value="partial" @selected(($paymentStatusFilter ?? 'all') === 'partial')>Partial</option>
                        <option value="unpaid" @selected(($paymentStatusFilter ?? 'all') === 'unpaid')>Unpaid</option>
                    </select>
                </div>
                <div class="flex items-end space-x-2">
                    <button type="submit"
                            class="flex-1 px-6 py-2 bg-blue-600 text-white rounded-lg font-semibold shadow hover:bg-blue-700 transition">
                        <i class="fas fa-filter mr-2"></i>Apply
                    </button>
                    <a href="{{ route('dashboard') }}"
                       class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg font-semibold shadow hover:bg-gray-300 transition">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Financial Statistics Section -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-8">
            <!-- Daily Revenue Card -->
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-lg p-6 text-white">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">Daily Revenue</h3>
                    <i class="fas fa-calendar-day text-2xl opacity-80"></i>
                </div>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="opacity-90">Appointments:</span>
                        <span class="font-bold">₹{{ number_format($dailyPatientRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Transplant Appointments:</span>
                        <span class="font-bold">₹{{ number_format($dailyTransplantAppointmentRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Transplant Services:</span>
                        <span class="font-bold">₹{{ number_format($dailyTransplantServiceRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Lab Payments:</span>
                        <span class="font-bold">₹{{ number_format($dailyLabRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Surgery Payments:</span>
                        <span class="font-bold">₹{{ number_format($dailySurgeryRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Radiology Payments:</span>
                        <span class="font-bold">₹{{ number_format($dailyRadiologyRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Admission Payments:</span>
                        <span class="font-bold">₹{{ number_format($dailyAdmissionRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Emergency Payments:</span>
                        <span class="font-bold">₹{{ number_format($dailyEmergencyRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="border-t border-blue-400 pt-2 mt-2">
                        <div class="flex justify-between text-lg font-bold">
                            <span>Total:</span>
                            <span>₹{{ number_format($dailyTotalRevenue ?? 0, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Monthly Revenue Card -->
            <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-lg p-6 text-white">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">Monthly Revenue</h3>
                    <i class="fas fa-calendar-alt text-2xl opacity-80"></i>
                </div>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="opacity-90">Appointments:</span>
                        <span class="font-bold">₹{{ number_format($monthlyPatientRevenueCurrent ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Transplant Appointments:</span>
                        <span class="font-bold">₹{{ number_format($monthlyTransplantAppointmentRevenueCurrent ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Transplant Services:</span>
                        <span class="font-bold">₹{{ number_format($monthlyTransplantServiceRevenueCurrent ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Lab Payments:</span>
                        <span class="font-bold">₹{{ number_format($monthlyLabRevenueCurrent ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Surgery Payments:</span>
                        <span class="font-bold">₹{{ number_format($monthlySurgeryRevenueCurrent ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Radiology Payments:</span>
                        <span class="font-bold">₹{{ number_format($monthlyRadiologyRevenueCurrent ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Admission Payments:</span>
                        <span class="font-bold">₹{{ number_format($monthlyAdmissionRevenueCurrent ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Emergency Payments:</span>
                        <span class="font-bold">₹{{ number_format($displayMonthlyEmergencyRevenue ?? $monthlyEmergencyRevenueCurrent ?? 0, 2) }}</span>
                    </div>
                    <div class="border-t border-green-400 pt-2 mt-2">
                        <div class="flex justify-between text-lg font-bold">
                            <span>Total:</span>
                            <span>₹{{ number_format($displayMonthlyTotalRevenue ?? $monthlyTotalRevenueCurrent ?? 0, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Yearly Revenue Card -->
            <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg shadow-lg p-6 text-white">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">Yearly Revenue</h3>
                    <i class="fas fa-calendar text-2xl opacity-80"></i>
                </div>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="opacity-90">Appointments:</span>
                        <span class="font-bold">₹{{ number_format($yearlyPatientRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Transplant Appointments:</span>
                        <span class="font-bold">₹{{ number_format($yearlyTransplantAppointmentRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Transplant Services:</span>
                        <span class="font-bold">₹{{ number_format($yearlyTransplantServiceRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Lab Payments:</span>
                        <span class="font-bold">₹{{ number_format($yearlyLabRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Surgery Payments:</span>
                        <span class="font-bold">₹{{ number_format($yearlySurgeryRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Radiology Payments:</span>
                        <span class="font-bold">₹{{ number_format($yearlyRadiologyRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Admission Payments:</span>
                        <span class="font-bold">₹{{ number_format($yearlyAdmissionRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="opacity-90">Emergency Payments:</span>
                        <span class="font-bold">₹{{ number_format($yearlyEmergencyRevenue ?? 0, 2) }}</span>
                    </div>
                    <div class="border-t border-purple-400 pt-2 mt-2">
                        <div class="flex justify-between text-lg font-bold">
                            <span>Total:</span>
                            <span>₹{{ number_format($yearlyTotalRevenue ?? 0, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions Card -->
            <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg shadow-lg p-6 text-white">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">Actions</h3>
                    <i class="fas fa-file-pdf text-2xl opacity-80"></i>
                </div>
                <div class="space-y-3">
                    <a href="{{ route('receptionist.financial-report', ['month' => $selectedMonth ?? now()->month, 'year' => $selectedYear ?? now()->year, 'date_range' => 'monthly']) }}" 
                       class="block w-full bg-white text-orange-600 px-4 py-2 rounded font-semibold hover:bg-orange-50 transition text-center">
                        <i class="fas fa-download mr-2"></i>Selected Month PDF
                    </a>
                    <a href="{{ route('receptionist.financial-report', ['date_range' => 'daily']) }}" 
                       class="block w-full bg-white text-orange-600 px-4 py-2 rounded font-semibold hover:bg-orange-50 transition text-center">
                        <i class="fas fa-download mr-2"></i>Daily Report PDF
                    </a>
                    <a href="{{ route('receptionist.financial-report', ['date_range' => 'yearly']) }}" 
                       class="block w-full bg-white text-orange-600 px-4 py-2 rounded font-semibold hover:bg-orange-50 transition text-center">
                        <i class="fas fa-download mr-2"></i>Yearly Report PDF
                    </a>
                    <button onclick="window.print()" 
                            class="block w-full bg-white text-orange-600 px-4 py-2 rounded font-semibold hover:bg-orange-50 transition">
                        <i class="fas fa-print mr-2"></i>Print Report
                    </button>
                </div>
            </div>
        </div>

        <!-- Selected Month Summary -->
        @php
            $selectedMonthName = \Carbon\Carbon::create($selectedYear ?? now()->year, $selectedMonth ?? now()->month, 1)->format('F Y');
        @endphp
        <div class="bg-gradient-to-r from-indigo-500 to-purple-600 rounded-lg shadow-lg p-6 mb-8 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold mb-2">Revenue for {{ $selectedMonthName }}</h2>
                    <div class="grid grid-cols-1 md:grid-cols-9 gap-4 mt-4">
                        <div>
                            <p class="text-sm opacity-90">Appointments</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthPatientRevenue ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-sm opacity-90">Transplant Appointments</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthTransplantAppointmentRevenue ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-sm opacity-90">Transplant Services</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthTransplantServiceRevenue ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-sm opacity-90">Lab Payments</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthLabRevenue ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-sm opacity-90">Surgery Payments</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthSurgeryRevenue ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-sm opacity-90">Radiology Payments</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthRadiologyRevenue ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-sm opacity-90">Admission Payments</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthAdmissionRevenue ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-sm opacity-90">Emergency Payments</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthEmergencyRevenue ?? 0, 2) }}</p>
                        </div>
                        <div class="border-l-2 border-white pl-4">
                            <p class="text-sm opacity-90">Total Revenue</p>
                            <p class="text-2xl font-bold">₹{{ number_format($selectedMonthTotalRevenue ?? 0, 2) }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Breakdown Table -->
        @if(isset($monthlyBreakdown) && count($monthlyBreakdown) > 0)
        <div class="bg-white rounded-lg shadow border border-gray-100 mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Monthly Revenue Breakdown</h2>
                    <p class="text-sm text-gray-500">Last 12 months financial overview</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Month</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Appointments</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Transplant Appointments</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Transplant Services</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Lab Payments</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Surgery Payments</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Radiology Payments</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Admission Payments</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Emergency Payments</th>
                            <th class="px-6 py-3 text-right text-xs font-bold text-gray-700 uppercase">Total Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($monthlyBreakdown as $month)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-semibold text-gray-900">{{ $month['month'] }}</td>
                            <td class="px-6 py-4 text-right text-gray-900">₹{{ number_format($month['patient_revenue'], 2) }}</td>
                            <td class="px-6 py-4 text-right text-indigo-600">₹{{ number_format($month['transplant_appointment_revenue'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right text-teal-600">₹{{ number_format($month['transplant_service_revenue'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right text-green-600">₹{{ number_format($month['lab_revenue'], 2) }}</td>
                            <td class="px-6 py-4 text-right text-blue-600">₹{{ number_format($month['surgery_revenue'], 2) }}</td>
                            <td class="px-6 py-4 text-right text-orange-600">₹{{ number_format($month['radiology_revenue'], 2) }}</td>
                            <td class="px-6 py-4 text-right text-indigo-600">₹{{ number_format($month['admission_revenue'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right text-red-600">₹{{ number_format($month['emergency_revenue'] ?? 0, 2) }}</td>
                            <td class="px-6 py-4 text-right font-bold text-gray-900">₹{{ number_format($month['total_revenue'], 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td class="px-6 py-4 font-bold text-gray-900">Grand Total</td>
                            <td class="px-6 py-4 text-right font-bold text-gray-900">
                                ₹{{ number_format(collect($monthlyBreakdown)->sum('patient_revenue'), 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-indigo-600">
                                ₹{{ number_format(collect($monthlyBreakdown)->sum('transplant_appointment_revenue'), 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-teal-600">
                                ₹{{ number_format(collect($monthlyBreakdown)->sum('transplant_service_revenue'), 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-green-600">
                                ₹{{ number_format(collect($monthlyBreakdown)->sum('lab_revenue'), 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-blue-600">
                                ₹{{ number_format(collect($monthlyBreakdown)->sum('surgery_revenue'), 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-orange-600">
                                ₹{{ number_format(collect($monthlyBreakdown)->sum('radiology_revenue'), 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-indigo-600">
                                ₹{{ number_format(collect($monthlyBreakdown)->sum('admission_revenue'), 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-red-600">
                                ₹{{ number_format(collect($monthlyBreakdown)->sum('emergency_revenue'), 2) }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-gray-900 text-lg">
                                ₹{{ number_format(collect($monthlyBreakdown)->sum('total_revenue'), 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @endif

        <!-- Selected Month Summary -->
        @php
            $selectedMonthName = \Carbon\Carbon::create($selectedYear ?? now()->year, $selectedMonth ?? now()->month, 1)->format('F Y');
        @endphp
        <div class="bg-gradient-to-r from-indigo-500 to-purple-600 rounded-lg shadow-lg p-6 mb-8 text-white">
            <div class="flex items-center justify-between">
                <div class="w-full">
                    <h2 class="text-2xl font-bold mb-4">Revenue for {{ $selectedMonthName }}</h2>
                    <div class="grid grid-cols-1 md:grid-cols-7 gap-4">
                        <div>
                            <p class="text-sm opacity-90">Appointments</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthPatientRevenue ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-sm opacity-90">Transplant Appointments</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthTransplantAppointmentRevenue ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-sm opacity-90">Transplant Services</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthTransplantServiceRevenue ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-sm opacity-90">Lab Payments</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthLabRevenue ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-sm opacity-90">Surgery Payments</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthSurgeryRevenue ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-sm opacity-90">Radiology Payments</p>
                            <p class="text-xl font-bold">₹{{ number_format($selectedMonthRadiologyRevenue ?? 0, 2) }}</p>
                        </div>
                        <div class="border-l-2 border-white pl-4">
                            <p class="text-sm opacity-90">Total Revenue</p>
                            <p class="text-2xl font-bold">₹{{ number_format($selectedMonthTotalRevenue ?? 0, 2) }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Selected Month Transactions -->
        <div class="bg-white rounded-lg shadow border border-gray-100 mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Transactions for {{ $selectedMonthName }}</h2>
                    <p class="text-sm text-gray-500">Detailed transaction list for {{ $selectedMonthName }}</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('receptionist.financial-report', ['month' => $selectedMonth ?? now()->month, 'year' => $selectedYear ?? now()->year, 'date_range' => 'monthly']) }}" 
                       class="px-4 py-2 bg-green-600 text-white rounded-lg font-semibold hover:bg-green-700 transition">
                        <i class="fas fa-file-pdf mr-2"></i>Generate PDF
                    </a>
                    <button onclick="window.print()" 
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition">
                        <i class="fas fa-print mr-2"></i>Print
                    </button>
                </div>
            </div>
            <div class="p-6">
                @php
                    $appointmentTransactions = $appointmentTransactions ?? collect();
                    $labTransactions = $labTransactions ?? collect();
                    $surgeryTransactions = $surgeryTransactions ?? collect();
                    $radiologyTransactions = $radiologyTransactions ?? collect();
                @endphp
                <!-- Appointment Transactions -->
                <div class="mb-8">
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                        <i class="fas fa-calendar-check text-blue-600 mr-2"></i>
                        Appointment Transactions ({{ count($appointmentTransactions ?? []) }})
                        <span class="ml-auto text-green-600 font-semibold">Total: ₹{{ number_format($selectedMonthPatientRevenue ?? 0, 2) }}</span>
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Doctor</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Department</th>
                                    <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Consultation Fee</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Journal Entry</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse($appointmentTransactions as $appointment)
                                @php /** @var \App\Models\Appointment $appointment */ @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm">
                                        {{ optional($appointment->appointment_date)->format('M d, Y') }}
                                        <div class="text-xs text-gray-500">{{ optional($appointment->appointment_date)->format('h:i A') }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-sm font-semibold">{{ $appointment->patient?->first_name ?? '' }} {{ $appointment->patient?->last_name ?? '' }}</td>
                                    <td class="px-4 py-3 text-sm">Dr. {{ $appointment->doctor?->first_name ?? '' }} {{ $appointment->doctor?->last_name ?? '' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $appointment->department?->name ?? 'N/A' }}</td>
                                    <td class="px-4 py-3 text-sm text-right font-bold text-green-600">
                                        ₹{{ number_format($appointment->consultation_fee ?? 0, 2) }}
                                        @if($appointment->payment_status === 'Partial')
                                            <div class="text-xs text-gray-500">Paid: ₹{{ number_format($appointment->amount_paid ?? 0, 2) }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">@include('accounting.partials.journal-ref', ['model' => $appointment])</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                        <i class="fas fa-calendar-times text-3xl mb-2"></i>
                                        <p>No appointment transactions for {{ $selectedMonthName }}</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Lab Payment Transactions -->
                <div class="mb-8">
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                        <i class="fas fa-vial text-green-600 mr-2"></i>
                        Lab Payment Transactions ({{ count($labTransactions ?? []) }})
                        <span class="ml-auto text-green-600 font-semibold">Total: ₹{{ number_format($selectedMonthLabRevenue ?? 0, 2) }}</span>
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request ID</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Tests</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                                    <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount Paid</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Journal Entry</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse($labTransactions as $lab)
                                @php
                                    /** @var \App\Models\LabRequest $lab */
                                    $finalAmount = ($lab->total_amount ?? 0) - ($lab->discount ?? 0);
                                    $paidAmount = $lab->paid_amount ?? 0;
                                    $balanceDue = max(0, $finalAmount - $paidAmount);
                                    $statusKey = $paidAmount >= $finalAmount - 0.01 && $paidAmount > 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid');
                                    $statusBadge = match($statusKey) {
                                        'paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                        'partial' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                        default => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                                    };
                                    $testNames = collect($lab->tests ?? [])->pluck('test_name')->take(2)->implode(', ');
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm">
                                        {{ $lab->paid_at ? $lab->paid_at->format('M d, Y') : 'N/A' }}
                                        <div class="text-xs text-gray-500">{{ $lab->paid_at ? $lab->paid_at->format('h:i A') : '' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-sm font-semibold">#{{ $lab->id }}</td>
                                    <td class="px-4 py-3 text-sm font-semibold">{{ $lab->patient?->first_name ?? '' }} {{ $lab->patient?->last_name ?? '' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $testNames ?: ($lab->custom_test_name ?? 'N/A') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold {{ $statusBadge[0] }}">
                                            <i class="fas {{ $statusBadge[1] }} mr-1"></i>{{ $statusBadge[2] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right font-bold text-green-600">
                                        ₹{{ number_format($paidAmount, 2) }}
                                        @if($balanceDue > 0.01)
                                            <div class="text-xs text-red-600">Balance: ₹{{ number_format($balanceDue, 2) }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">@include('accounting.partials.journal-ref', ['model' => $lab])</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                        <i class="fas fa-vial text-3xl mb-2"></i>
                                        <p>No lab payment transactions for {{ $selectedMonthName }}</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Surgery Payment Transactions -->
                <div class="mb-8">
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                        <i class="fas fa-procedures text-purple-600 mr-2"></i>
                        Surgery Payment Transactions ({{ count($surgeryTransactions ?? []) }})
                        <span class="ml-auto text-green-600 font-semibold">Total: ₹{{ number_format($selectedMonthSurgeryRevenue ?? 0, 2) }}</span>
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Surgery ID</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Surgery Type</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Doctor</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                                    <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount Paid</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Journal Entry</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse($surgeryTransactions as $surgery)
                                @php
                                    /** @var \App\Models\Surgery $surgery */
                                    $baseCost = $surgery->surgery_cost ?? $surgery->price ?? 0;
                                    $discount = $surgery->discount ?? 0;
                                    $finalAmount = max(0, $baseCost - $discount);
                                    $paidAmount = $surgery->amount_paid ?? 0;
                                    $balanceDue = max(0, $finalAmount - $paidAmount);
                                    $statusKey = $paidAmount >= $finalAmount - 0.01 && $paidAmount > 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid');
                                    $statusBadge = match($statusKey) {
                                        'paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                        'partial' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                        default => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                                    };
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm">
                                        {{ $surgery->payment_date ? $surgery->payment_date->format('M d, Y') : 'N/A' }}
                                        <div class="text-xs text-gray-500">{{ $surgery->payment_date ? $surgery->payment_date->format('h:i A') : '' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-sm font-semibold">#{{ $surgery->id }}</td>
                                    <td class="px-4 py-3 text-sm font-semibold">{{ $surgery->patient?->first_name ?? '' }} {{ $surgery->patient?->last_name ?? '' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $surgery->surgery_type }}</td>
                                    <td class="px-4 py-3 text-sm">Dr. {{ $surgery->doctor?->first_name ?? '' }} {{ $surgery->doctor?->last_name ?? '' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold {{ $statusBadge[0] }}">
                                            <i class="fas {{ $statusBadge[1] }} mr-1"></i>{{ $statusBadge[2] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right font-bold text-green-600">
                                        ₹{{ number_format($paidAmount, 2) }}
                                        @if($balanceDue > 0.01)
                                            <div class="text-xs text-red-600">Balance: ₹{{ number_format($balanceDue, 2) }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">@include('accounting.partials.journal-ref', ['model' => $surgery])</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-8 text-center text-gray-500">
                                        <i class="fas fa-procedures text-3xl mb-2"></i>
                                        <p>No surgery payment transactions for {{ $selectedMonthName }}</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Radiology Payment Transactions -->
                <div class="mb-8">
                    <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center">
                        <i class="fas fa-x-ray text-orange-600 mr-2"></i>
                        Radiology Payment Transactions ({{ count($radiologyTransactions ?? []) }})
                        <span class="ml-auto text-green-600 font-semibold">Total: ₹{{ number_format($selectedMonthRadiologyRevenue ?? 0, 2) }}</span>
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Request #</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Tests</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Doctor</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Payment Status</th>
                                    <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Total Amount</th>
                                    <th class="px-4 py-3 text-right text-xs font-bold text-gray-700 uppercase">Amount Paid</th>
                                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Journal Entry</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse($radiologyTransactions as $radiology)
                                @php
                                    /** @var \App\Models\RadiologyRequest $radiology */
                                    $totalAmount = (float) ($radiology->total_amount ?? 0);
                                    $paidAmount = (float) ($radiology->amount_paid ?? 0);
                                    $radiologyDiscount = (float) ($radiology->discount ?? 0);
                                    $balanceDue = max(0, $totalAmount - $paidAmount);
                                    $statusKey = $paidAmount >= $totalAmount - 0.01 && $paidAmount > 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid');
                                    $statusBadge = match($statusKey) {
                                        'paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                        'partial' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                        default => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                                    };
                                    
                                    // Get test names
                                    $testNames = $radiology->radiologyTests->pluck('test_name')->join(', ');
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm">
                                        {{ $radiology->payment_date ? $radiology->payment_date->format('M d, Y') : 'N/A' }}
                                        <div class="text-xs text-gray-500">{{ $radiology->payment_date ? $radiology->payment_date->format('h:i A') : '' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-sm font-semibold">{{ $radiology->request_number }}</td>
                                    <td class="px-4 py-3 text-sm font-semibold">{{ $radiology->patient?->first_name ?? '' }} {{ $radiology->patient?->last_name ?? '' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">
                                        {{ Str::limit($testNames, 40) }}
                                        @if(strlen($testNames) > 40)
                                            <span class="text-xs text-gray-500">({{ $radiology->radiologyTests->count() }} tests)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">Dr. {{ $radiology->doctor?->first_name ?? '' }} {{ $radiology->doctor?->last_name ?? '' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold {{ $statusBadge[0] }}">
                                            <i class="fas {{ $statusBadge[1] }} mr-1"></i>{{ $statusBadge[2] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right font-bold text-blue-600">
                                        ₹{{ number_format($totalAmount, 2) }}
                                        @if($radiologyDiscount > 0)
                                            <div class="text-xs text-gray-500">Discount: ₹{{ number_format($radiologyDiscount, 2) }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right font-bold text-green-600">
                                        ₹{{ number_format($paidAmount, 2) }}
                                        @if($balanceDue > 0.01)
                                            <div class="text-xs text-red-600">Balance: ₹{{ number_format($balanceDue, 2) }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">@include('accounting.partials.journal-ref', ['model' => $radiology])</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="px-6 py-8 text-center text-gray-500">
                                        <i class="fas fa-x-ray text-3xl mb-2"></i>
                                        <p>No radiology payment transactions for {{ $selectedMonthName }}</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        @php
            $paymentType = $paymentTypeFilter ?? 'all';
            $statusFilterValue = $paymentStatusFilter ?? 'all';
            $statusLabel = [
                'all' => 'All Payments',
                'paid' => 'Paid',
                'partial' => 'Partial',
                'unpaid' => 'Unpaid',
            ][$statusFilterValue] ?? 'All Payments';
        @endphp

        @if($paymentType === 'all' || $paymentType === 'lab')
        <div class="bg-white rounded-lg shadow border border-gray-100 mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Lab Payments</h2>
                    <p class="text-sm text-gray-500">Showing {{ $statusLabel }} lab requests</p>
                </div>
                <a href="{{ route('lab-requests.index') }}" class="text-blue-600 hover:text-blue-800 font-semibold text-sm">
                    Manage all lab requests →
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Request</th>
                            <th class="px-4 py-3 text-left">Patient & Tests</th>
                            <th class="px-4 py-3 text-left">Amount</th>
                            <th class="px-4 py-3 text-left">Payment Status</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 text-sm">
                        @forelse($labRequestsForReceptionist as $labRequest)
                            @php
                                $totalAmount = $labRequest->total_amount ?? 0;
                                $discount = $labRequest->discount ?? 0;
                                $paidAmount = $labRequest->paid_amount ?? 0;
                                $finalAmount = $totalAmount - $discount;
                                $amountDue = max(0, $finalAmount - $paidAmount);
                                
                                // Calculate payment status based on actual amounts (more reliable than database field)
                                if ($paidAmount >= $finalAmount - 0.01 && $paidAmount > 0) {
                                    // Fully paid (with small tolerance for rounding)
                                    $statusKey = 'paid';
                                } elseif ($paidAmount > 0 && $paidAmount < $finalAmount) {
                                    // Partially paid
                                    $statusKey = 'partial';
                                } else {
                                    // Unpaid
                                    $statusKey = 'unpaid';
                                }
                                
                                $badge = [
                                    'paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                    'partial' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                    'unpaid' => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                                ][$statusKey];
                                $testNames = collect($labRequest->tests ?? [])->pluck('test_name')->filter()->take(2)->implode(', ');
                                $extraTests = max(0, collect($labRequest->tests ?? [])->count() - 2);
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">#{{ $labRequest->id }}</div>
                                    <div class="text-xs text-gray-500">{{ optional($labRequest->requested_at)->format('M d, Y h:i A') }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">{{ optional($labRequest->patient)->first_name }} {{ optional($labRequest->patient)->last_name }}</div>
                                    <div class="text-xs text-gray-500">
                                        {{ $testNames ?: ($labRequest->custom_test_name ?? 'N/A') }}
                                        @if($extraTests > 0)
                                            <span class="text-blue-600 font-semibold">+{{ $extraTests }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">₹{{ number_format($totalAmount - $discount, 2) }}</div>
                                    <div class="text-xs text-green-600">Paid: ₹{{ number_format($paidAmount, 2) }}</div>
                                    @if($amountDue > 0)
                                        <div class="text-xs text-red-600">Due: ₹{{ number_format($amountDue, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badge[0] }}">
                                        <i class="fas {{ $badge[1] }} mr-1"></i>{{ $badge[2] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center space-y-2">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('lab-requests.show', $labRequest) }}" class="text-blue-600 hover:text-blue-800 font-semibold text-xs">View</a>
                                        <a href="{{ route('lab-requests.invoice-pdf', $labRequest) }}" target="_blank"
                                           class="text-red-600 hover:text-red-800 font-semibold text-xs flex items-center gap-1">
                                            <i class="fas fa-file-pdf"></i> PDF
                                        </a>
                                    </div>
                                    @if($statusKey !== 'paid')
                                        <a href="{{ route('lab-requests.show', $labRequest) }}"
                                           class="inline-flex items-center justify-center px-3 py-1 text-xs font-semibold bg-purple-600 text-white rounded hover:bg-purple-700 transition">
                                            <i class="fas fa-credit-card mr-1"></i>Collect Payment
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    <i class="fas fa-inbox text-3xl mb-2"></i>
                                    <p>No lab requests match this filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @if($paymentType === 'all' || $paymentType === 'surgery')
        <div class="bg-white rounded-lg shadow border border-gray-100 mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Surgery Payments</h2>
                    <p class="text-sm text-gray-500">Showing {{ $statusLabel }} surgery records</p>
                </div>
                <a href="{{ route('surgery-payments.index') }}" class="text-blue-600 hover:text-blue-800 font-semibold text-sm">
                    Manage all surgeries →
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Surgery</th>
                            <th class="px-4 py-3 text-left">Patient & Doctor</th>
                            <th class="px-4 py-3 text-left">Amount</th>
                            <th class="px-4 py-3 text-left">Payment Status</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 text-sm">
                        @forelse($surgeryPaymentsForReceptionist as $surgery)
                            @php
                                $baseCost = $surgery->surgery_cost ?? $surgery->price ?? 0;
                                $discount = $surgery->discount ?? 0;
                                $finalAmount = max(0, $baseCost - $discount);
                                $paidAmount = $surgery->amount_paid ?? 0;
                                $balance = max(0, $finalAmount - $paidAmount);
                                
                                // Calculate payment status based on actual amounts (more reliable than database field)
                                if ($paidAmount >= $finalAmount - 0.01 && $paidAmount > 0) {
                                    // Fully paid (with small tolerance for rounding)
                                    $statusKey = 'paid';
                                } elseif ($paidAmount > 0 && $paidAmount < $finalAmount) {
                                    // Partially paid
                                    $statusKey = 'partial';
                                } else {
                                    // Unpaid
                                    $statusKey = 'unpaid';
                                }
                                
                                $badge = [
                                    'paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                    'partial' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                    'unpaid' => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                                ][$statusKey];
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">{{ $surgery->surgery_type }}</div>
                                    <div class="text-xs text-gray-500">{{ optional($surgery->created_at)->format('M d, Y') }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">{{ optional($surgery->patient)->first_name }} {{ optional($surgery->patient)->last_name }}</div>
                                    <div class="text-xs text-gray-500">Dr. {{ optional($surgery->doctor)->first_name }} {{ optional($surgery->doctor)->last_name }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">₹{{ number_format($finalAmount, 2) }}</div>
                                    <div class="text-xs text-green-600">Paid: ₹{{ number_format($paidAmount, 2) }}</div>
                                    @if($balance > 0)
                                        <div class="text-xs text-red-600">Due: ₹{{ number_format($balance, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badge[0] }}">
                                        <i class="fas {{ $badge[1] }} mr-1"></i>{{ $badge[2] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center space-y-2">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('surgery-payments.show', $surgery) }}" class="text-blue-600 hover:text-blue-800 font-semibold text-xs">View</a>
                                        <a href="{{ route('surgeries.invoice-pdf', $surgery) }}" target="_blank"
                                           class="text-red-600 hover:text-red-800 font-semibold text-xs flex items-center gap-1">
                                            <i class="fas fa-file-pdf"></i> Invoice PDF
                                        </a>
                                    </div>
                                    @if($statusKey !== 'paid')
                                        <a href="{{ route('surgery-payments.show', $surgery) }}"
                                           class="inline-flex items-center justify-center px-3 py-1 text-xs font-semibold bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                                            <i class="fas fa-credit-card mr-1"></i>Collect Payment
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    <i class="fas fa-clipboard text-3xl mb-2"></i>
                                    <p>No surgery payments match this filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @php
            $appointmentPaymentsForReceptionist = $appointmentPaymentsForReceptionist ?? collect();
            $radiologyPaymentsForReceptionist = $radiologyPaymentsForReceptionist ?? collect();
            $admissionPaymentsForReceptionist = $admissionPaymentsForReceptionist ?? collect();
            $emergencyBillingsForReceptionist = $emergencyBillingsForReceptionist ?? collect();
        @endphp

        @if($paymentType === 'all' || $paymentType === 'appointment')
        <div class="bg-white rounded-lg shadow border border-gray-100 mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Appointment Payments</h2>
                    <p class="text-sm text-gray-500">Showing {{ $statusLabel }} appointments</p>
                </div>
                <a href="{{ route('appointments.index') }}" class="text-blue-600 hover:text-blue-800 font-semibold text-sm">
                    Manage all appointments →
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Appointment</th>
                            <th class="px-4 py-3 text-left">Patient & Doctor</th>
                            <th class="px-4 py-3 text-left">Amount</th>
                            <th class="px-4 py-3 text-left">Payment Status</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 text-sm">
                        @forelse($appointmentPaymentsForReceptionist as $appointment)
                            @php
                                /** @var \App\Models\Appointment $appointment */
                                $consultationFee = $appointment->consultation_fee ?? 0;
                                $amountPaid = $appointment->amount_paid ?? 0;
                                $balance = max(0, $consultationFee - $amountPaid);
                                
                                $statusKey = match($appointment->payment_status) {
                                    'Paid', 'Free' => 'paid',
                                    'Partial' => 'partial',
                                    default => 'unpaid',
                                };
                                
                                $badge = [
                                    'paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                    'partial' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                    'unpaid' => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                                ][$statusKey];
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">#{{ $appointment->id }}</div>
                                    <div class="text-xs text-gray-500">{{ optional($appointment->appointment_date)->format('M d, Y h:i A') }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">{{ optional($appointment->patient)->first_name }} {{ optional($appointment->patient)->last_name }}</div>
                                    <div class="text-xs text-gray-500">Dr. {{ optional($appointment->doctor)->first_name }} {{ optional($appointment->doctor)->last_name }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">₹{{ number_format($consultationFee, 2) }}</div>
                                    @if($amountPaid > 0)
                                        <div class="text-xs text-green-600">Paid: ₹{{ number_format($amountPaid, 2) }}</div>
                                    @endif
                                    @if($balance > 0)
                                        <div class="text-xs text-red-600">Due: ₹{{ number_format($balance, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badge[0] }}">
                                        <i class="fas {{ $badge[1] }} mr-1"></i>{{ $badge[2] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <a href="{{ route('appointments.show', $appointment) }}" class="text-blue-600 hover:text-blue-800 font-semibold text-xs">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    <i class="fas fa-calendar text-3xl mb-2"></i>
                                    <p>No appointments match this filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @if($paymentType === 'all' || $paymentType === 'radiology')
        <div class="bg-white rounded-lg shadow border border-gray-100 mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Radiology Payments</h2>
                    <p class="text-sm text-gray-500">Showing {{ $statusLabel }} radiology requests</p>
                </div>
                <a href="{{ route('radiology.requests.index') }}" class="text-blue-600 hover:text-blue-800 font-semibold text-sm">
                    Manage all radiology requests →
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Request</th>
                            <th class="px-4 py-3 text-left">Patient & Test</th>
                            <th class="px-4 py-3 text-left">Amount</th>
                            <th class="px-4 py-3 text-left">Payment Status</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 text-sm">
                        @forelse($radiologyPaymentsForReceptionist as $radiology)
                            @php
                                /** @var \App\Models\RadiologyRequest $radiology */
                                $totalAmount = $radiology->total_amount ?? 0;
                                $discount = $radiology->discount ?? 0;
                                $finalAmount = max(0, $totalAmount - $discount);
                                $paidAmount = $radiology->amount_paid ?? 0;
                                $balance = max(0, $finalAmount - $paidAmount);
                                
                                $statusKey = match($radiology->payment_status) {
                                    'Paid' => 'paid',
                                    'Partial' => 'partial',
                                    default => 'unpaid',
                                };
                                
                                $badge = [
                                    'paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                    'partial' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                    'unpaid' => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                                ][$statusKey];
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">#{{ $radiology->id }}</div>
                                    <div class="text-xs text-gray-500">{{ optional($radiology->requested_at)->format('M d, Y') }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">{{ optional($radiology->patient)->first_name }} {{ optional($radiology->patient)->last_name }}</div>
                                    <div class="text-xs text-gray-500">{{ optional($radiology->radiologyTest)->name ?? 'N/A' }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">₹{{ number_format($finalAmount, 2) }}</div>
                                    @if($paidAmount > 0)
                                        <div class="text-xs text-green-600">Paid: ₹{{ number_format($paidAmount, 2) }}</div>
                                    @endif
                                    @if($balance > 0)
                                        <div class="text-xs text-red-600">Due: ₹{{ number_format($balance, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badge[0] }}">
                                        <i class="fas {{ $badge[1] }} mr-1"></i>{{ $badge[2] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <a href="{{ route('radiology.requests.show', $radiology) }}" class="text-blue-600 hover:text-blue-800 font-semibold text-xs">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    <i class="fas fa-x-ray text-3xl mb-2"></i>
                                    <p>No radiology requests match this filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @if($paymentType === 'all' || $paymentType === 'admission')
        <div class="bg-white rounded-lg shadow border border-gray-100 mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Admission Payments</h2>
                    <p class="text-sm text-gray-500">Showing {{ $statusLabel }} admissions</p>
                </div>
                <a href="{{ route('admissions.index') }}" class="text-blue-600 hover:text-blue-800 font-semibold text-sm">
                    Manage all admissions →
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Admission</th>
                            <th class="px-4 py-3 text-left">Patient & Ward</th>
                            <th class="px-4 py-3 text-left">Amount</th>
                            <th class="px-4 py-3 text-left">Payment Status</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 text-sm">
                        @forelse($admissionPaymentsForReceptionist as $admission)
                            @php
                                /** @var \App\Models\Admission $admission */
                                $totalAmount = $admission->total_amount ?? 0;
                                $discount = $admission->discount ?? 0;
                                $finalAmount = max(0, $totalAmount - $discount);
                                $paidAmount = $admission->amount_paid ?? 0;
                                $balance = max(0, $finalAmount - $paidAmount);
                                
                                $statusKey = match($admission->payment_status) {
                                    'Paid' => 'paid',
                                    'Partial' => 'partial',
                                    default => 'unpaid',
                                };
                                
                                $badge = [
                                    'paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                    'partial' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                    'unpaid' => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                                ][$statusKey];
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">#{{ $admission->id }}</div>
                                    <div class="text-xs text-gray-500">{{ optional($admission->admission_date)->format('M d, Y') }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">{{ optional($admission->patient)->first_name }} {{ optional($admission->patient)->last_name }}</div>
                                    <div class="text-xs text-gray-500">{{ optional($admission->ward)->name ?? 'N/A' }} / Bed {{ $admission->bed_number ?? 'N/A' }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">₹{{ number_format($finalAmount, 2) }}</div>
                                    @if($paidAmount > 0)
                                        <div class="text-xs text-green-600">Paid: ₹{{ number_format($paidAmount, 2) }}</div>
                                    @endif
                                    @if($balance > 0)
                                        <div class="text-xs text-red-600">Due: ₹{{ number_format($balance, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badge[0] }}">
                                        <i class="fas {{ $badge[1] }} mr-1"></i>{{ $badge[2] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <a href="{{ route('admissions.show', $admission) }}" class="text-blue-600 hover:text-blue-800 font-semibold text-xs">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    <i class="fas fa-bed text-3xl mb-2"></i>
                                    <p>No admissions match this filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @if($paymentType === 'all' || $paymentType === 'emergency')
        <div class="bg-white rounded-lg shadow border border-gray-100 mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Emergency Payments</h2>
                    <p class="text-sm text-gray-500">Showing {{ $statusLabel }} emergency billings</p>
                </div>
                <a href="{{ route('emergency-billings.index') }}" class="text-blue-600 hover:text-blue-800 font-semibold text-sm">
                    Manage all emergency billings →
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Billing</th>
                            <th class="px-4 py-3 text-left">Patient & Services</th>
                            <th class="px-4 py-3 text-left">Amount</th>
                            <th class="px-4 py-3 text-left">Payment Status</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 text-sm">
                        @forelse($emergencyBillingsForReceptionist as $emergency)
                            @php
                                /** @var \App\Models\EmergencyBilling $emergency */
                                $totalAmount = $emergency->total_amount ?? 0;
                                $paidAmount = $emergency->amount_paid ?? 0;
                                $balance = $emergency->remaining_balance ?? 0;
                                
                                $statusKey = match($emergency->payment_status) {
                                    'Paid' => 'paid',
                                    'Partial' => 'partial',
                                    default => 'unpaid',
                                };
                                
                                $badge = [
                                    'paid' => ['bg-green-100 text-green-800', 'fa-check-circle', 'Paid'],
                                    'partial' => ['bg-amber-100 text-amber-800', 'fa-hourglass-half', 'Partial'],
                                    'unpaid' => ['bg-red-100 text-red-800', 'fa-exclamation-circle', 'Unpaid'],
                                ][$statusKey];
                                $serviceNames = $emergency->services->pluck('service_name')->take(2)->implode(', ');
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">#{{ $emergency->id }}</div>
                                    <div class="text-xs text-gray-500">{{ optional($emergency->created_at)->format('M d, Y') }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">{{ optional($emergency->patient)->first_name }} {{ optional($emergency->patient)->last_name }}</div>
                                    <div class="text-xs text-gray-500">{{ $serviceNames ?: 'N/A' }}{{ $emergency->services->count() > 2 ? '...' : '' }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-gray-900">₹{{ number_format($totalAmount, 2) }}</div>
                                    @if($paidAmount > 0)
                                        <div class="text-xs text-green-600">Paid: ₹{{ number_format($paidAmount, 2) }}</div>
                                    @endif
                                    @if($balance > 0)
                                        <div class="text-xs text-red-600">Due: ₹{{ number_format($balance, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badge[0] }}">
                                        <i class="fas {{ $badge[1] }} mr-1"></i>{{ $badge[2] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <a href="{{ route('emergency-billings.show', $emergency) }}" class="text-blue-600 hover:text-blue-800 font-semibold text-xs">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    <i class="fas fa-ambulance text-3xl mb-2"></i>
                                    <p>No emergency billings match this filter.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

