@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8">
            <a href="{{ route('radiology.radiology-departments.index') }}" class="text-blue-600 hover:text-blue-800 mb-4 inline-block">
                <i class="fas fa-arrow-left mr-2"></i>Back to Departments
            </a>
            <h1 class="text-3xl font-bold text-gray-900 mt-2">👁️ Radiology Department Details</h1>
        </div>

        <!-- Department Card -->
        <div class="bg-white shadow-lg rounded-lg overflow-hidden">
            <!-- Header -->
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-600 to-purple-600 flex justify-between items-center">
                <h2 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-hospital mr-3"></i>
                    {{ $radiologyDepartment->name }}
                </h2>
                <div class="flex space-x-3">
                    <a href="{{ route('radiology.radiology-departments.edit', ['department' => $radiologyDepartment]) }}" class="px-4 py-2 bg-white text-indigo-600 rounded-lg hover:bg-gray-100 transition font-semibold">
                        <i class="fas fa-edit mr-1"></i>Edit
                    </a>
                    <form action="{{ route('radiology.radiology-departments.destroy', ['department' => $radiologyDepartment]) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this department?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition font-semibold">
                            <i class="fas fa-trash mr-1"></i>Delete
                        </button>
                    </form>
                </div>
            </div>

            <!-- Content -->
            <div class="p-8">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Left Column -->
                    <div class="space-y-6">
                        <!-- Department Code -->
                        <div class="bg-blue-50 p-6 rounded-lg border-l-4 border-blue-500">
                            <h3 class="text-sm font-semibold text-gray-600 uppercase mb-2">Department Code</h3>
                            <p class="text-2xl font-bold text-blue-600">{{ $radiologyDepartment->code }}</p>
                        </div>

                        <!-- Status -->
                        <div class="bg-gray-50 p-6 rounded-lg border-l-4 border-gray-500">
                            <h3 class="text-sm font-semibold text-gray-600 uppercase mb-2">Status</h3>
                            @if($radiologyDepartment->is_active)
                                <span class="px-4 py-2 inline-flex items-center text-sm font-bold rounded-full bg-green-100 text-green-800">
                                    <i class="fas fa-check-circle mr-2"></i> Active
                                </span>
                            @else
                                <span class="px-4 py-2 inline-flex items-center text-sm font-bold rounded-full bg-red-100 text-red-800">
                                    <i class="fas fa-times-circle mr-2"></i> Inactive
                                </span>
                            @endif
                        </div>

                        <!-- Sort Order -->
                        <div class="bg-purple-50 p-6 rounded-lg border-l-4 border-purple-500">
                            <h3 class="text-sm font-semibold text-gray-600 uppercase mb-2">Sort Order</h3>
                            <p class="text-2xl font-bold text-purple-600">{{ $radiologyDepartment->sort_order ?? 'N/A' }}</p>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="space-y-6">
                        <!-- Description -->
                        <div class="bg-gray-50 p-6 rounded-lg border-l-4 border-gray-500">
                            <h3 class="text-sm font-semibold text-gray-600 uppercase mb-3">Description</h3>
                            <p class="text-gray-700 leading-relaxed">
                                {{ $radiologyDepartment->description ?? 'No description provided.' }}
                            </p>
                        </div>

                        <!-- Timestamps -->
                        <div class="bg-gray-50 p-6 rounded-lg space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-600">
                                    <i class="fas fa-calendar-plus text-blue-500 mr-2"></i>Created At:
                                </span>
                                <span class="text-sm font-semibold text-gray-900">
                                    {{ $radiologyDepartment->created_at->format('M d, Y H:i') }}
                                </span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-600">
                                    <i class="fas fa-calendar-check text-green-500 mr-2"></i>Last Updated:
                                </span>
                                <span class="text-sm font-semibold text-gray-900">
                                    {{ $radiologyDepartment->updated_at->format('M d, Y H:i') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Related Tests Section -->
                @if($radiologyDepartment->radiologyTests && $radiologyDepartment->radiologyTests->count() > 0)
                <div class="mt-8 pt-8 border-t">
                    <h3 class="text-xl font-bold text-gray-900 mb-4 flex items-center">
                        <i class="fas fa-x-ray text-indigo-600 mr-2"></i>
                        Related Radiology Tests ({{ $radiologyDepartment->radiologyTests->count() }})
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($radiologyDepartment->radiologyTests->take(6) as $test)
                        <div class="bg-indigo-50 p-4 rounded-lg border border-indigo-200">
                            <p class="font-semibold text-indigo-900">{{ $test->name }}</p>
                            <p class="text-sm text-indigo-600 mt-1">${{ number_format($test->price, 2) }}</p>
                        </div>
                        @endforeach
                    </div>
                    @if($radiologyDepartment->radiologyTests->count() > 6)
                    <p class="text-sm text-gray-500 mt-4">
                        And {{ $radiologyDepartment->radiologyTests->count() - 6 }} more tests...
                    </p>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

