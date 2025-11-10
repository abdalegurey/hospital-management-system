@extends('layouts.app')

@section('content')
<div class="py-8">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow-xl rounded-xl overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Edit Patient</h1>
                    <p class="text-sm text-gray-500">Update patient details and keep records accurate.</p>
                </div>
                <a href="{{ route('patients.show', $patient) }}" class="text-sm text-gray-500 hover:text-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Back to Patient
                </a>
            </div>

            <form action="{{ route('patients.update', $patient) }}" method="POST" class="px-6 py-8 space-y-6">
                @csrf
                @method('PUT')

                @include('patients._form', ['patient' => $patient])

                <div class="flex justify-end gap-4 pt-6 border-t border-gray-100">
                    <a href="{{ route('patients.show', $patient) }}"
                       class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit"
                            class="inline-flex items-center px-5 py-2 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700 transition">
                        <i class="fas fa-save mr-2"></i>
                        Update Patient
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

