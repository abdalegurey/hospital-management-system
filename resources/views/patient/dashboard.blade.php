@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <h1 class="text-3xl font-bold mb-6">My Health Portal</h1>
        
        <!-- Welcome Card -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-lg shadow p-6 text-white mb-6">
            <h2 class="text-2xl font-bold mb-2">Welcome, {{ auth()->user()->name }}</h2>
            <p class="text-blue-100">Your personal health management center</p>
        </div>

        <!-- Quick Stats -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">My Prescriptions</div>
                <div class="text-3xl font-bold text-blue-600">-</div>
                <a href="#" class="text-blue-600 hover:text-blue-900 text-sm mt-2">View Details</a>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Lab Results</div>
                <div class="text-3xl font-bold text-green-600">-</div>
                <a href="#" class="text-blue-600 hover:text-blue-900 text-sm mt-2">View Results</a>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 uppercase">Payment Due</div>
                <div class="text-3xl font-bold text-yellow-600">₨ -</div>
                <a href="#" class="text-blue-600 hover:text-blue-900 text-sm mt-2">Pay Now</a>
            </div>
        </div>

        <!-- Appointments Section -->
        <div class="bg-white rounded-lg shadow mb-6">
            <div class="border-b border-gray-200 p-6">
                <h2 class="text-xl font-bold">My Appointments</h2>
            </div>
            <div class="p-6">
                <p class="text-gray-500 text-center py-8">No appointments scheduled</p>
            </div>
        </div>

        <!-- Prescriptions Section -->
        <div class="bg-white rounded-lg shadow mb-6">
            <div class="border-b border-gray-200 p-6">
                <h2 class="text-xl font-bold">My Prescriptions</h2>
            </div>
            <div class="p-6">
                <p class="text-gray-500 text-center py-8">No prescriptions available</p>
            </div>
        </div>

        <!-- Lab Results Section -->
        <div class="bg-white rounded-lg shadow mb-6">
            <div class="border-b border-gray-200 p-6">
                <h2 class="text-xl font-bold">Lab Results</h2>
            </div>
            <div class="p-6">
                <p class="text-gray-500 text-center py-8">No lab results available</p>
            </div>
        </div>

        <!-- Payment History Section -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200 p-6">
                <h2 class="text-xl font-bold">Payment History</h2>
            </div>
            <div class="p-6">
                <p class="text-gray-500 text-center py-8">No payment history</p>
            </div>
        </div>
    </div>
</div>
@endsection

















