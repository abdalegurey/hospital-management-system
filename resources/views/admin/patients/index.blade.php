@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Patients</h1>
            <a href="{{ route('patients.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                <i class="fas fa-plus mr-2"></i>Register Patient
            </a>
        </div>

        <div class="bg-white shadow rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Gender</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($patients as $patient)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $patient->first_name }} {{ $patient->last_name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $patient->email ?? 'N/A' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $patient->phone }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $patient->gender }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            @can('patient.view')
                            <a href="{{ route('patients.show', $patient) }}" class="text-blue-600 hover:text-blue-900 mr-3">View</a>
                            @endcan
                            @can('patient.edit')
                            <a href="{{ route('patients.edit', $patient) }}" class="text-green-600 hover:text-green-900 mr-3">Edit</a>
                            @endcan
                            @can('patient.pdf')
                            <a href="{{ route('patients.pdf', $patient) }}" class="text-red-600 hover:text-red-900 mr-3" title="Download PDF">
                                <i class="fas fa-file-pdf"></i> PDF
                            </a>
                            @endcan
                            @can('patient.delete')
                                @if($patient->hasServiceRecords())
                                    <span class="text-gray-400 cursor-not-allowed" title="Cannot delete — patient has linked service records.">Delete</span>
                                @else
                                    <form action="{{ route('patients.destroy', $patient) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                    </form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">No patients found</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $patients->links() }}
        </div>
    </div>
</div>
@endsection
