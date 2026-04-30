@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-xl" role="alert" id="success-message" style="animation: slideDown 0.5s ease-out;">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-4 text-green-500 text-2xl"></i>
                    <div class="flex-1">
                        <span class="font-bold text-lg block">{{ session('success') }}</span>
                    </div>
                </div>
            </div>
            <style>
                @keyframes slideDown {
                    from {
                        opacity: 0;
                        transform: translateY(-20px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
            </style>
            <script>
                // Scroll to top immediately to ensure message is visible
                window.scrollTo({ top: 0, behavior: 'smooth' });
                // Highlight the message
                setTimeout(function() {
                    const msg = document.getElementById('success-message');
                    if (msg) {
                        msg.style.transition = 'all 0.3s';
                        msg.style.boxShadow = '0 10px 25px rgba(34, 197, 94, 0.3)';
                    }
                }, 100);
            </script>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded shadow-lg" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500 text-xl"></i>
                    <span class="font-semibold">{{ session('error') }}</span>
                </div>
            </div>
        @endif

        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-3xl font-bold">Prescription #{{ $prescription->id }}</h1>
                <p class="text-sm text-gray-600 mt-1">
                    Created {{ $prescription->created_at->format('M d, Y h:i A') }}
                    @if($prescription->status === 'Completed')
                        • Completed {{ $prescription->completed_at->format('M d, Y h:i A') }}
                    @endif
                </p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('prescriptions.pdf', $prescription) }}" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700 transition">
                    <i class="fas fa-file-pdf mr-1"></i>PDF
                </a>
                
                @can('update', $prescription)
                    @if((auth()->user()->role ?? '') === 'Pharmacist')
                        <a href="{{ route('pharmacist.prescriptions.edit', $prescription) }}" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 transition">
                            <i class="fas fa-edit mr-1"></i>Edit
                        </a>
                    @else
                        <a href="{{ route('prescriptions.edit', $prescription) }}" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 transition">
                            <i class="fas fa-edit mr-1"></i>Edit
                        </a>
                    @endif
                @endcan
                
                @can('delete', $prescription)
                    <form action="{{ route('prescriptions.destroy', $prescription) }}" 
                          method="POST" 
                          class="inline-block"
                          onsubmit="return confirm('⚠️ DELETE CONFIRMATION\n\nAre you sure you want to permanently delete Prescription #{{ $prescription->id }}?\n\n✗ This will remove:\n  • Patient: {{ $prescription->patient->first_name }} {{ $prescription->patient->last_name }}\n  • Diagnosis: {{ Str::limit($prescription->diagnosis, 50) }}\n  • All prescribed medicines\n  • All notes and details\n\n❗ This action CANNOT be undone!\n\nClick OK to confirm deletion.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700 transition">
                            <i class="fas fa-trash mr-1"></i>Delete
                        </button>
                    </form>
                @endcan
                
                <a href="{{ route('prescriptions.index') }}" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-1"></i>Back
                </a>
            </div>
        </div>

        <!-- Patient & Doctor Info -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <!-- Patient Card -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold mb-4">Patient Information</h3>
                <div class="space-y-2 text-sm">
                    <p><strong>Name:</strong> {{ $prescription->patient->first_name }} {{ $prescription->patient->last_name }}</p>
                    <p><strong>Email:</strong> {{ $prescription->patient->email ?? 'N/A' }}</p>
                    <p><strong>Phone:</strong> {{ $prescription->patient->phone }}</p>
                    <p><strong>Blood Group:</strong> {{ $prescription->patient->blood_group ?? 'N/A' }}</p>
                </div>
            </div>

            <!-- Doctor Card -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold mb-4">Prescribing Doctor</h3>
                <div class="space-y-2 text-sm">
                    <p><strong>Name:</strong> Dr. {{ $prescription->doctor->first_name }} {{ $prescription->doctor->last_name }}</p>
                    <p><strong>Email:</strong> {{ $prescription->doctor->email }}</p>
                    <p><strong>Specialization:</strong> {{ $prescription->doctor->specialization }}</p>
                    <p><strong>License:</strong> {{ $prescription->doctor->license_number }}</p>
                </div>
            </div>
        </div>

        <!-- Prescription Details -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h3 class="text-lg font-bold">Prescription Information</h3>
                </div>
                <span class="px-3 py-1 text-sm font-semibold rounded-full
                    @if($prescription->status === 'Pending') bg-yellow-100 text-yellow-800
                    @elseif($prescription->status === 'Dispensed') bg-green-100 text-green-800
                    @elseif($prescription->status === 'Partial') bg-blue-100 text-blue-800
                    @else bg-red-100 text-red-800 @endif">
                    {{ $prescription->status }}
                </span>
            </div>

            <div class="space-y-3 text-sm">
                <p><strong>Diagnosis:</strong> {{ $prescription->diagnosis }}</p>
                <p><strong>Notes:</strong> {{ $prescription->notes ?? 'No additional notes' }}</p>
                <p><strong>Created:</strong> {{ $prescription->created_at->format('M d, Y H:i') }}</p>
            </div>
        </div>

        <!-- Medicines -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="border-b border-gray-200 p-6">
                <h3 class="text-lg font-bold">Prescribed Medicines</h3>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Medicine</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dosage</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Qty</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Instructions</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @if($prescription->medicines_data && is_array($prescription->medicines_data) && count($prescription->medicines_data) > 0)
                            @foreach($prescription->medicines_data as $medicine)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div>{{ $medicine['name'] ?? 'N/A' }}</div>
                                        @if(isset($medicine['type_name']))
                                            <div class="text-xs text-gray-500 mt-1">
                                                <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full">{{ $medicine['type_name'] }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        {{ $medicine['dosage'] ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        {{ $medicine['quantity'] ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm max-w-xs">
                                        @if(!empty($medicine['instructions']))
                                            {{ $medicine['instructions'] }}
                                        @elseif(!empty($medicine['frequency']))
                                            Frequency: {{ $medicine['frequency'] }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                            Pending
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        @elseif($prescription->medicines && $prescription->medicines->count() > 0)
                            @foreach($prescription->medicines as $medicine)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        {{ $medicine->name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        {{ $medicine->pivot->dosage ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        {{ $medicine->pivot->quantity ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm max-w-xs">
                                        {{ $medicine->pivot->instructions ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full
                                            @if($medicine->pivot->status === 'Pending') bg-yellow-100 text-yellow-800
                                            @elseif($medicine->pivot->status === 'Dispensed') bg-green-100 text-green-800
                                            @else bg-blue-100 text-blue-800 @endif">
                                            {{ $medicine->pivot->status ?? 'Pending' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-pills text-gray-400 text-2xl mb-2"></i>
                                    <p>No medicines prescribed yet.</p>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Dispensing Section (Pharmacist Only) -->
        @can('is_pharmacist')
            @if($prescription->status !== 'Dispensed')
                <div class="mt-6 bg-blue-50 rounded-lg border border-blue-200 p-6">
                    <h3 class="text-lg font-bold text-blue-900 mb-4">Dispense Medicine</h3>
                    <form method="POST" action="{{ route('prescriptions.markDispensed', $prescription) }}" class="space-y-4">
                        @csrf

                        <div class="overflow-x-auto">
                            <table class="min-w-full">
                                <thead class="bg-blue-100">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-sm font-medium">Medicine</th>
                                        <th class="px-4 py-2 text-left text-sm font-medium">Ordered</th>
                                        <th class="px-4 py-2 text-left text-sm font-medium">Available</th>
                                        <th class="px-4 py-2 text-left text-sm font-medium">Dispense Qty</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if($prescription->medicines_data && is_array($prescription->medicines_data) && count($prescription->medicines_data) > 0)
                                        @foreach($prescription->medicines_data as $index => $medicine)
                                            @php
                                                // Try to find medicine in inventory by name
                                                $medicineModel = \App\Models\Medicine::where('name', 'like', '%' . $medicine['name'] . '%')->first();
                                            @endphp
                                            <tr class="border-b border-gray-200">
                                                <td class="px-4 py-2 text-sm">{{ $medicine['name'] ?? 'N/A' }}</td>
                                                <td class="px-4 py-2 text-sm">{{ $medicine['quantity'] ?? '-' }}</td>
                                                <td class="px-4 py-2 text-sm">
                                                    @if($medicineModel)
                                                        <span class="font-semibold
                                                            @if($medicineModel->stock_quantity < ($medicine['quantity'] ?? 0)) text-red-600
                                                            @else text-green-600 @endif">
                                                            {{ $medicineModel->stock_quantity }}
                                                        </span>
                                                    @else
                                                        <span class="text-gray-500">N/A</span>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-2 text-sm">
                                                    <input type="hidden" name="medicines[{{ $index }}][name]" value="{{ $medicine['name'] ?? '' }}">
                                                    <input type="number" 
                                                           name="medicines[{{ $index }}][quantity_dispensed]" 
                                                           min="0" 
                                                           max="{{ $medicine['quantity'] ?? 0 }}"
                                                           value="{{ $medicine['quantity'] ?? 0 }}"
                                                           class="w-20 px-2 py-1 border border-gray-300 rounded">
                                                </td>
                                            </tr>
                                        @endforeach
                                    @elseif($prescription->medicines && $prescription->medicines->count() > 0)
                                        @foreach($prescription->medicines as $medicine)
                                            <tr class="border-b border-gray-200">
                                                <td class="px-4 py-2 text-sm">{{ $medicine->name }}</td>
                                                <td class="px-4 py-2 text-sm">{{ $medicine->pivot->quantity ?? '-' }}</td>
                                                <td class="px-4 py-2 text-sm">
                                                    <span class="font-semibold
                                                        @if($medicine->stock_quantity < ($medicine->pivot->quantity ?? 0)) text-red-600
                                                        @else text-green-600 @endif">
                                                        {{ $medicine->stock_quantity }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-2 text-sm">
                                                    <input type="hidden" name="medicines[{{ $loop->index }}][id]" value="{{ $medicine->id }}">
                                                    <input type="number" 
                                                           name="medicines[{{ $loop->index }}][quantity_dispensed]" 
                                                           min="0" 
                                                           max="{{ $medicine->pivot->quantity ?? 0 }}"
                                                           value="{{ $medicine->pivot->quantity ?? 0 }}"
                                                           class="w-20 px-2 py-1 border border-gray-300 rounded">
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="4" class="px-4 py-4 text-center text-gray-500">
                                                No medicines to dispense.
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        <div class="pt-4">
                            <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded hover:bg-green-700">
                                <i class="fas fa-check mr-2"></i>Mark as Dispensed
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="mt-6 bg-green-50 rounded-lg border border-green-200 p-6">
                    <i class="fas fa-check-circle text-green-600 text-2xl mr-2"></i>
                    <span class="text-green-800 font-semibold">This prescription has been fully dispensed.</span>
                </div>
            @endif
        @endcan
    </div>
</div>
@endsection










