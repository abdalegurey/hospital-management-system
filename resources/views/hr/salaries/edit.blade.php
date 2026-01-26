@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Edit Salary Record</h1>
            <p class="text-gray-600 mt-1">Update salary record for {{ $salary->employee->full_name }}</p>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('hr.salaries.update', $salary) }}">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Employee</label>
                        <input type="text" value="{{ $salary->employee->full_name }} ({{ $salary->employee->employment_type }})" disabled class="w-full border-gray-300 rounded-md bg-gray-100">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Period</label>
                        <input type="text" value="{{ $salary->month_name }} {{ $salary->year }}" disabled class="w-full border-gray-300 rounded-md bg-gray-100">
                    </div>

                    @if($salary->employee->employment_type === 'Salary')
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Salary Amount *</label>
                            <input type="number" name="salary_amount" value="{{ $salary->salary_amount }}" step="0.01" min="0" required class="w-full border-gray-300 rounded-md">
                        </div>
                    @else
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Volunteer Amount *</label>
                            <input type="number" name="volunteer_amount" value="{{ $salary->volunteer_amount }}" step="0.01" min="0" required class="w-full border-gray-300 rounded-md">
                        </div>
                    @endif

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <textarea name="notes" rows="3" class="w-full border-gray-300 rounded-md">{{ $salary->notes }}</textarea>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <a href="{{ route('hr.salaries.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Update Salary Record
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection






