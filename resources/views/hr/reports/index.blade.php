@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">📊 HR Reports</h1>
            <p class="text-gray-600 mt-1">Generate and export HR reports</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <a href="{{ route('hr.reports.employee-list') }}" class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition transform hover:scale-105">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Employee List</h3>
                        <p class="text-sm text-gray-500 mt-1">View all employees</p>
                    </div>
                    <i class="fas fa-users text-blue-500 text-3xl"></i>
                </div>
            </a>

            <a href="{{ route('hr.reports.attendance') }}" class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition transform hover:scale-105">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Attendance Report</h3>
                        <p class="text-sm text-gray-500 mt-1">Monthly attendance</p>
                    </div>
                    <i class="fas fa-calendar-check text-green-500 text-3xl"></i>
                </div>
            </a>

            <a href="{{ route('hr.reports.salary') }}" class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition transform hover:scale-105">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Salary Report</h3>
                        <p class="text-sm text-gray-500 mt-1">Paid & unpaid salaries</p>
                    </div>
                    <i class="fas fa-money-bill-wave text-yellow-500 text-3xl"></i>
                </div>
            </a>

            <a href="{{ route('hr.reports.volunteer') }}" class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition transform hover:scale-105">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Volunteer Payments</h3>
                        <p class="text-sm text-gray-500 mt-1">Volunteer payments</p>
                    </div>
                    <i class="fas fa-hand-holding-heart text-purple-500 text-3xl"></i>
                </div>
            </a>
        </div>
    </div>
</div>
@endsection






