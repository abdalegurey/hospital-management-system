@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow rounded-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h1 class="text-2xl font-bold">{{ $equipment->name }}</h1>
                <a href="{{ route('equipment.index') }}" class="text-blue-600 hover:text-blue-800 text-sm">
                    &larr; Back to Equipment List
                </a>
            </div>

            <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="font-medium text-gray-700">Category</dt>
                    <dd class="text-gray-900">{{ $equipment->category ?? '—' }}</dd>
                </div>

                <div>
                    <dt class="font-medium text-gray-700">Rental Price Type</dt>
                    <dd class="text-gray-900">
                        {{ \App\Models\Equipment::priceTypeOptions()[$equipment->rental_price_type] ?? $equipment->rental_price_type }}
                    </dd>
                </div>

                <div>
                    <dt class="font-medium text-gray-700">Rental Price</dt>
                    <dd class="text-gray-900">${{ number_format($equipment->rental_price, 2) }}</dd>
                </div>

                <div>
                    <dt class="font-medium text-gray-700">Status</dt>
                    <dd class="text-gray-900">{{ $equipment->status }}</dd>
                </div>

                <div class="md:col-span-2">
                    <dt class="font-medium text-gray-700">Notes</dt>
                    <dd class="text-gray-900 whitespace-pre-line">{{ $equipment->notes ?? '—' }}</dd>
                </div>
            </dl>

            <div class="mt-6 flex justify-end gap-3">
                @can('update', $equipment)
                    <a href="{{ route('equipment.edit', $equipment) }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        Edit
                    </a>
                @endcan
                @can('delete', $equipment)
                    <form method="POST" action="{{ route('equipment.destroy', $equipment) }}" onsubmit="return confirm('Delete this equipment?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                            Delete
                        </button>
                    </form>
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection





