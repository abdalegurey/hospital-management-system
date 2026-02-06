@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">My Lab Requests</h1>
                <p class="text-sm text-gray-500">Doctor-created lab requests (created by you).</p>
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
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Results</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($labRequests as $req)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ $req->patient->first_name ?? '' }} {{ $req->patient->last_name ?? '' }}
                                    </div>
                                    <div class="text-xs text-gray-500">Request #{{ $req->id }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ optional($req->created_at)->format('M d, Y H:i') ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    @php $hasResults = $req->labResults && $req->labResults->count() > 0; @endphp
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $hasResults ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                        {{ $hasResults ? 'Available' : 'Pending' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    @if(\Illuminate\Support\Facades\Route::has('lab-requests.view-results'))
                                        <a href="{{ route('lab-requests.view-results', $req) }}"
                                           class="px-3 py-1.5 border border-gray-300 rounded-lg hover:bg-gray-50">
                                            View
                                        </a>
                                    @elseif(\Illuminate\Support\Facades\Route::has('lab-requests.show'))
                                        <a href="{{ route('lab-requests.show', $req) }}"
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
                                <td colspan="4" class="px-6 py-10 text-center text-sm text-gray-500">
                                    No lab requests found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-100">
                {{ $labRequests->links() }}
            </div>
        </div>
    </div>
</div>
@endsection


