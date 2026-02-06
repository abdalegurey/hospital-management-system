@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">My Prescriptions</h1>
                <p class="text-sm text-gray-500">Prescriptions linked to your transplant appointments.</p>
            </div>
            <a href="{{ route('transplant-doctor.dashboard') }}" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                Back to Dashboard
            </a>
        </div>

        <div class="bg-white shadow rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Appointment</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Medicines</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($prescriptions as $prescription)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ $prescription->patient->first_name ?? '' }} {{ $prescription->patient->last_name ?? '' }}
                                    </div>
                                    <div class="text-xs text-gray-500">Prescription #{{ $prescription->id }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    @if($prescription->transplant_appointment_id)
                                        TX #{{ $prescription->transplant_appointment_id }}
                                    @elseif($prescription->appointment_id)
                                        #{{ $prescription->appointment_id }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    @php
                                        $meds = is_array($prescription->medicines_data ?? null) ? $prescription->medicines_data : [];
                                        $names = collect($meds)->map(fn($m) => $m['name'] ?? null)->filter()->values();
                                    @endphp
                                    @if($names->count() > 0)
                                        <div class="flex flex-wrap gap-2">
                                            @foreach($names->take(3) as $name)
                                                <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">
                                                    {{ $name }}
                                                </span>
                                            @endforeach
                                            @if($names->count() > 3)
                                                <span class="text-xs text-gray-500">+{{ $names->count() - 3 }} more</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-500">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ optional($prescription->created_at)->format('M d, Y') ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    <div class="flex items-center justify-end gap-2">
                                        @if(\Illuminate\Support\Facades\Route::has('prescriptions.show'))
                                            <a href="{{ route('prescriptions.show', $prescription) }}"
                                               class="px-3 py-1.5 border border-gray-300 rounded-lg hover:bg-gray-50">
                                                View
                                            </a>
                                        @endif

                                        @if(\Illuminate\Support\Facades\Route::has('prescriptions.pdf'))
                                            <a href="{{ route('prescriptions.pdf', $prescription) }}"
                                               target="_blank"
                                               class="px-3 py-1.5 border border-red-300 text-red-700 rounded-lg hover:bg-red-50">
                                                PDF
                                            </a>
                                        @endif

                                        @if(\Illuminate\Support\Facades\Route::has('prescriptions.edit'))
                                            <a href="{{ route('prescriptions.edit', $prescription) }}"
                                               class="px-3 py-1.5 border border-green-300 text-green-700 rounded-lg hover:bg-green-50">
                                                Edit
                                            </a>
                                        @endif

                                        @if(\Illuminate\Support\Facades\Route::has('prescriptions.destroy'))
                                            <form action="{{ route('prescriptions.destroy', $prescription) }}"
                                                  method="POST"
                                                  class="inline"
                                                  onsubmit="return confirm('Are you sure you want to delete this prescription? This action cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="px-3 py-1.5 border border-red-300 text-red-700 rounded-lg hover:bg-red-50">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif

                                        @if(!\Illuminate\Support\Facades\Route::has('prescriptions.show') && !\Illuminate\Support\Facades\Route::has('prescriptions.pdf') && !\Illuminate\Support\Facades\Route::has('prescriptions.edit') && !\Illuminate\Support\Facades\Route::has('prescriptions.destroy'))
                                            <span class="text-xs text-gray-500">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500">
                                    No prescriptions found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-100">
                {{ $prescriptions->links() }}
            </div>
        </div>
    </div>
</div>
@endsection


