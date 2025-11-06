@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-2xl font-bold">✏️ Edit Surgery</h1>
        </div>

        @if ($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded mb-6">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('surgeries.update', $surgery) }}">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Patient</label>
                        <input type="text" value="{{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}" class="w-full px-4 py-2 border border-gray-300 rounded-md" disabled>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Doctor</label>
                        <input type="text" value="Dr. {{ $surgery->doctor->first_name ?? '' }} {{ $surgery->doctor->last_name ?? '' }}" class="w-full px-4 py-2 border border-gray-300 rounded-md" disabled>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Surgery Name</label>
                    <input type="text" name="surgery_type" value="{{ old('surgery_type', $surgery->surgery_type) }}" class="w-full px-4 py-2 border border-gray-300 rounded-md" required>
                </div>
                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Surgery Description</label>
                    <textarea name="surgery_description" rows="4" class="w-full px-4 py-2 border border-gray-300 rounded-md">{{ old('surgery_description', $surgery->surgery_description ?? $surgery->description) }}</textarea>
                </div>
                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Surgery Cost ($) <span class="text-red-500">*</span></label>
                    <input type="number" name="price" step="0.01" min="0.01" value="{{ old('price', $surgery->cost ?? $surgery->price ?? 0) }}" class="w-full px-4 py-2 border border-gray-300 rounded-md" required>
                </div>
                <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Surgery Date</label>
                        <input type="date" name="surgery_date" value="{{ old('surgery_date', optional($surgery->surgery_date)->format('Y-m-d')) }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Scheduled Time</label>
                        <input type="time" name="scheduled_time" value="{{ old('scheduled_time', optional($surgery->scheduled_time)->format('H:i')) }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Scheduled Date & Time (Alternative)</label>
                        <input type="datetime-local" name="scheduled_date" value="{{ old('scheduled_date', optional($surgery->scheduled_date)->format('Y-m-d\TH:i')) }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Operation Room</label>
                        <input type="text" name="operation_room" value="{{ old('operation_room', $surgery->operation_room) }}" placeholder="e.g., Room 3A" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Estimated Duration (mins)</label>
                        <input type="number" name="estimated_duration" min="15" value="{{ old('estimated_duration', $surgery->estimated_duration) }}" class="w-full px-4 py-2 border border-gray-300 rounded-md">
                    </div>
                </div>
                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea name="notes" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-md">{{ old('notes', $surgery->notes) }}</textarea>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <a href="{{ route('surgeries.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded">Cancel</a>
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection



