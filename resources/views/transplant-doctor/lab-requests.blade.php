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
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tests</th>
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
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    @php
                                        $ids = is_array($req->selected_tests ?? null) ? $req->selected_tests : [];
                                        $names = collect($ids)
                                            ->map(fn($id) => $testLookup[(int)$id]->test_name ?? null)
                                            ->filter()
                                            ->values();

                                        if (!empty($req->custom_test_name)) {
                                            $names->push($req->custom_test_name);
                                        }
                                    @endphp

                                    @if($names->count() > 0)
                                        <div class="flex flex-wrap gap-2">
                                            @foreach($names->take(3) as $name)
                                                <span class="px-2 py-1 text-xs rounded-full bg-purple-100 text-purple-800">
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
                                    @php $hasResults = $req->labResults && $req->labResults->count() > 0; @endphp
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $hasResults ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                        {{ $hasResults ? 'Available' : 'Pending' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    <div class="flex items-center justify-end gap-2">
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
                                        @endif

                                        @if(\Illuminate\Support\Facades\Route::has('lab-requests.request-pdf'))
                                            <a href="{{ route('lab-requests.request-pdf', $req) }}"
                                               target="_blank"
                                               class="px-3 py-1.5 border border-red-300 text-red-700 rounded-lg hover:bg-red-50">
                                                PDF
                                            </a>
                                        @endif

                                        @if(($req->status ?? null) === 'Completed' && \Illuminate\Support\Facades\Route::has('lab-requests.results-pdf'))
                                            <a href="{{ route('lab-requests.results-pdf', $req) }}"
                                               target="_blank"
                                               class="px-3 py-1.5 border border-emerald-300 text-emerald-700 rounded-lg hover:bg-emerald-50">
                                                Results PDF
                                            </a>
                                        @endif

                                        @if(\Illuminate\Support\Facades\Route::has('lab-requests.edit'))
                                            <a href="{{ route('lab-requests.edit', $req) }}"
                                               class="px-3 py-1.5 border border-green-300 text-green-700 rounded-lg hover:bg-green-50">
                                                Edit
                                            </a>
                                        @endif

                                        @if(\Illuminate\Support\Facades\Route::has('lab-requests.destroy'))
                                            <form action="{{ route('lab-requests.destroy', $req) }}"
                                                  method="POST"
                                                  class="inline"
                                                  onsubmit="return confirm('Are you sure you want to delete this lab request? This action cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="redirect_to" value="{{ route('transplant-doctor.lab-requests') }}">
                                                <button type="submit"
                                                        class="px-3 py-1.5 border border-red-300 text-red-700 rounded-lg hover:bg-red-50">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif

                                        @if(!\Illuminate\Support\Facades\Route::has('lab-requests.view-results') && !\Illuminate\Support\Facades\Route::has('lab-requests.show') && !\Illuminate\Support\Facades\Route::has('lab-requests.request-pdf') && !\Illuminate\Support\Facades\Route::has('lab-requests.edit') && !\Illuminate\Support\Facades\Route::has('lab-requests.destroy'))
                                            <span class="text-xs text-gray-500">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500">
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


