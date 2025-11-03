@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Patient Admissions</h1>
            <a href="{{ route('admissions.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                <i class="fas fa-plus mr-2"></i>Admit Patient
            </a>
        </div>

        <div class="bg-white shadow rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ward</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bed #</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Admission Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($admissions as $admission)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $admission->patient->first_name }} {{ $admission->patient->last_name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">Dr. {{ $admission->doctor->first_name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $admission->ward->name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $admission->bed_number ?? 'N/A' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $admission->admission_date->format('M d, Y') }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                {{ $admission->status }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <a href="{{ route('admissions.show', $admission) }}" class="text-blue-600 hover:text-blue-900">View</a>
                            <a href="{{ route('admissions.edit', $admission) }}" class="text-green-600 hover:text-green-900 ml-3">Edit</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-6 py-4 text-center text-gray-500">No admissions found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $admissions->links() }}</div>
    </div>
</div>
@endsection























