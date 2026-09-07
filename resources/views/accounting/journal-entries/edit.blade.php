@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.partials.journal-entry-tabs')

        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Edit Journal Entry</h1>
                <p class="text-sm text-gray-500 mt-1">{{ $journalEntry->entry_number }} · {{ ucfirst($journalEntry->status) }}</p>
            </div>
            <a href="{{ route('accounting.journal-entries.show', $journalEntry) }}" class="text-sm text-gray-600 hover:text-gray-900">
                <i class="fas fa-arrow-left mr-1"></i>Back
            </a>
        </div>

        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg mb-4 text-sm">
                {!! session('success') !!}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-4">
                <ul class="list-disc list-inside text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @include('accounting.journal-entries.partials.form', [
            'formAction' => route('accounting.journal-entries.update', $journalEntry),
            'formMethod' => 'PUT',
            'journalEntry' => $journalEntry,
        ])
    </div>
</div>

@include('accounting.journal-entries.partials.modals')
@include('accounting.journal-entries.partials.scripts')
@endsection
