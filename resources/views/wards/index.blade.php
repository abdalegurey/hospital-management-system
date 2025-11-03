@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Ward Management</h1>
            <a href="{{ route('wards.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                <i class="fas fa-plus mr-2"></i>Add Ward
            </a>
        </div>

        <div class="bg-white shadow rounded-lg overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Capacity</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Occupied</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Available</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($wards as $ward)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $ward->name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $ward->type }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $ward->capacity }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $ward->occupied_beds }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $ward->capacity - $ward->occupied_beds }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <a href="{{ route('wards.show', $ward) }}" class="text-blue-600 hover:text-blue-900">View</a>
                            <a href="{{ route('wards.edit', $ward) }}" class="text-green-600 hover:text-green-900 ml-3">Edit</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-6 py-4 text-center text-gray-500">No wards found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $wards->links() }}</div>
    </div>
</div>
@endsection























