@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('accounting.partials.journal-entry-tabs')

        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-2xl font-bold text-gray-900">Create Journal Entry</h1>
            <a href="{{ route('accounting.journal-entries.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
                <i class="fas fa-arrow-left mr-1"></i>Back to list
            </a>
        </div>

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
            'formAction' => route('accounting.journal-entries.store'),
            'formMethod' => 'POST',
            'journalEntry' => null,
        ])
    </div>
</div>

@include('accounting.journal-entries.partials.modals')
@include('accounting.journal-entries.partials.scripts')
@endsection
