@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">My Service Records</h1>
                <p class="text-sm text-gray-500">Transplant services you recorded.</p>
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
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Services</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($serviceRecords as $record)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ $record->patient->first_name ?? '' }} {{ $record->patient->last_name ?? '' }}
                                    </div>
                                    <div class="text-xs text-gray-500">Record #{{ $record->id }}</div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    @if($record->services && $record->services->count() > 0)
                                        <div class="flex flex-wrap gap-2">
                                            @foreach($record->services->take(3) as $service)
                                                <span class="px-2 py-1 text-xs rounded-full bg-purple-100 text-purple-800">
                                                    {{ $service->service_name ?? 'Service' }}
                                                </span>
                                            @endforeach
                                            @if($record->services->count() > 3)
                                                <span class="text-xs text-gray-500">+{{ $record->services->count() - 3 }} more</span>
                                            @endif
                                        </div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    ${{ number_format((float)($record->total_amount ?? 0), 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                                        {{ ($record->payment_status ?? 'Unpaid') === 'Paid' ? 'bg-green-100 text-green-800' :
                                           (($record->payment_status ?? 'Unpaid') === 'Partial' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                        {{ $record->payment_status ?? 'Unpaid' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ optional($record->created_at)->format('M d, Y') ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    @if(\Illuminate\Support\Facades\Route::has('transplant-service-records.show'))
                                        <a href="{{ route('transplant-service-records.show', $record) }}"
                                           class="px-3 py-1.5 border border-gray-300 rounded-lg hover:bg-gray-50">
                                            View
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-500">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">
                                    No service records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-100">
                {{ $serviceRecords->links() }}
            </div>
        </div>
    </div>
</div>
@endsection


