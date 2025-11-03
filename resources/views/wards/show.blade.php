@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Ward Details</h1>
            <div>
                <a href="{{ route('wards.edit', $ward) }}" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">Edit</a>
                <a href="{{ route('wards.index') }}" class="ml-3 text-blue-600 hover:text-blue-800">Back</a>
            </div>
        </div>

        <div class="bg-white shadow rounded-lg p-6 space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <div class="text-sm text-gray-500">Name</div>
                    <div class="text-base font-medium">{{ $ward->name }}</div>
                </div>
                <div>
                    <div class="text-sm text-gray-500">Type</div>
                    <div class="text-base font-medium">{{ $ward->type }}</div>
                </div>
                <div>
                    <div class="text-sm text-gray-500">Location</div>
                    <div class="text-base font-medium">{{ $ward->location ?? 'N/A' }}</div>
                </div>
                <div>
                    <div class="text-sm text-gray-500">Active</div>
                    <div class="text-base font-medium">{{ $ward->is_active ? 'Yes' : 'No' }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4">
                <div class="rounded bg-blue-50 p-4 text-blue-800">
                    <div class="text-xs uppercase">Capacity</div>
                    <div class="text-2xl font-bold">{{ $ward->capacity }}</div>
                </div>
                <div class="rounded bg-yellow-50 p-4 text-yellow-800">
                    <div class="text-xs uppercase">Occupied</div>
                    <div class="text-2xl font-bold">{{ $ward->occupied_beds }}</div>
                </div>
                <div class="rounded bg-green-50 p-4 text-green-800">
                    <div class="text-xs uppercase">Available</div>
                    <div class="text-2xl font-bold">{{ $ward->available_beds }}</div>
                </div>
            </div>

            @if ($ward->description)
                <div class="pt-4">
                    <div class="text-sm text-gray-500">Description</div>
                    <div class="text-base">{{ $ward->description }}</div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection



















