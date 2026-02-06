@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">My Radiology Requests</h1>
                <p class="text-sm text-gray-500">Radiology requests linked to your transplant appointments.</p>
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
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tests</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Result</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($radiologyRequests as $req)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ $req->patient->first_name ?? '' }} {{ $req->patient->last_name ?? '' }}
                                    </div>
                                    <div class="text-xs text-gray-500">Request #{{ $req->id }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    @if($req->transplant_appointment_id)
                                        TX #{{ $req->transplant_appointment_id }}
                                    @elseif($req->appointment_id)
                                        #{{ $req->appointment_id }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    @php
                                        $tests = ($req->radiologyTests && $req->radiologyTests->count() > 0)
                                            ? $req->radiologyTests
                                            : ($req->radiologyTest ? collect([$req->radiologyTest]) : collect());
                                        $names = $tests->map(fn($t) => $t->test_name ?? $t->name ?? null)->filter()->values();
                                    @endphp
                                    @if($names->count() > 0)
                                        <div class="flex flex-wrap gap-2">
                                            @foreach($names->take(3) as $name)
                                                <span class="px-2 py-1 text-xs rounded-full bg-indigo-100 text-indigo-800">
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
                                    {{ optional($req->created_at)->format('M d, Y H:i') ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    @php $hasResult = !empty($req->result) || (!empty($req->results) && $req->results->count() > 0); @endphp
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $hasResult ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                        {{ $hasResult ? 'Available' : 'Pending' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    <div class="flex items-center justify-end gap-2">
                                        @if(\Illuminate\Support\Facades\Route::has('radiology.requests.show'))
                                            <a href="{{ route('radiology.requests.show', $req) }}"
                                               class="px-3 py-1.5 border border-gray-300 rounded-lg hover:bg-gray-50">
                                                View
                                            </a>
                                        @endif

                                        @if(\Illuminate\Support\Facades\Route::has('radiology.requests.doctor-pdf'))
                                            <a href="{{ route('radiology.requests.doctor-pdf', ['radiologyRequest' => $req->id]) }}"
                                               target="_blank"
                                               class="px-3 py-1.5 border border-red-300 text-red-700 rounded-lg hover:bg-red-50">
                                                PDF
                                            </a>
                                        @endif

                                        @if(!empty($req->result) && ($req->result->report_status ?? null) === 'Final' && \Illuminate\Support\Facades\Route::has('radiology.requests.result-pdf'))
                                            <a href="{{ route('radiology.requests.result-pdf', ['radiologyRequest' => $req->id]) }}"
                                               target="_blank"
                                               class="px-3 py-1.5 border border-emerald-300 text-emerald-700 rounded-lg hover:bg-emerald-50">
                                                Result PDF
                                            </a>
                                        @endif

                                        @if(\Illuminate\Support\Facades\Route::has('radiology.requests.edit'))
                                            <a href="{{ route('radiology.requests.edit', $req) }}"
                                               class="px-3 py-1.5 border border-green-300 text-green-700 rounded-lg hover:bg-green-50">
                                                Edit
                                            </a>
                                        @endif

                                        @if(\Illuminate\Support\Facades\Route::has('radiology.requests.destroy'))
                                            <form action="{{ route('radiology.requests.destroy', $req) }}"
                                                  method="POST"
                                                  class="inline"
                                                  onsubmit="return confirm('Are you sure you want to delete this radiology request? This action cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="redirect_to" value="{{ route('transplant-doctor.radiology-requests') }}">
                                                <button type="submit"
                                                        class="px-3 py-1.5 border border-red-300 text-red-700 rounded-lg hover:bg-red-50">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif

                                        @if(!\Illuminate\Support\Facades\Route::has('radiology.requests.show') && !\Illuminate\Support\Facades\Route::has('radiology.requests.doctor-pdf') && !\Illuminate\Support\Facades\Route::has('radiology.requests.edit') && !\Illuminate\Support\Facades\Route::has('radiology.requests.destroy'))
                                            <span class="text-xs text-gray-500">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">
                                    No radiology requests found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-100">
                {{ $radiologyRequests->links() }}
            </div>
        </div>
    </div>
</div>
@endsection


