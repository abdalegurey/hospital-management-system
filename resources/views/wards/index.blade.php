@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Ward Management</h1>
            <div class="flex gap-3">
                @if(auth()->user()->role === 'Admin')
                    <form action="{{ route('wards.delete-all') }}" method="POST" onsubmit="return confirm('⚠️ WARNING: This will delete ALL wards and admissions. This action cannot be undone. Are you absolutely sure?');">
                        @csrf
                        <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">
                            <i class="fas fa-trash mr-2"></i>Delete All (Reset)
                        </button>
                    </form>
                @endif
                <a href="{{ route('wards.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    <i class="fas fa-plus mr-2"></i>Add Ward
                </a>
            </div>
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
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Price/Day</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($wards as $ward)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">{{ $ward->name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $ward->type }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold">{{ $ward->capacity }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $ward->occupied_beds > 0 ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-600' }}">
                                {{ $ward->occupied_beds }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $ward->available_beds > 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $ward->available_beds }} remaining
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-green-700">
                            ${{ number_format($ward->price_per_day ?? 5.00, 2) }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <div class="flex items-center gap-2 flex-wrap">
                                <a href="{{ route('wards.show', $ward) }}" 
                                   class="px-3 py-1.5 bg-blue-600 text-white text-xs font-medium rounded hover:bg-blue-700 transition shadow-sm flex items-center"
                                   title="View Ward Details">
                                    <i class="fas fa-eye mr-1"></i>View
                                </a>
                                <a href="{{ route('wards.edit', $ward) }}" 
                                   class="px-3 py-1.5 bg-green-600 text-white text-xs font-medium rounded hover:bg-green-700 transition shadow-sm flex items-center"
                                   title="Edit Ward">
                                    <i class="fas fa-edit mr-1"></i>Edit
                                </a>
                                @if(in_array(auth()->user()->role, ['Admin', 'HR_Manager', 'Accountant']))
                                <form action="{{ route('wards.destroy', $ward) }}" 
                                      method="POST" 
                                      onsubmit="return confirm('⚠️ Are you sure you want to delete {{ addslashes($ward->name) }}? This will also affect all related admissions. This action cannot be undone.');" 
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="px-3 py-1.5 bg-red-600 text-white text-xs font-medium rounded hover:bg-red-700 transition shadow-sm flex items-center"
                                            title="Delete Ward">
                                        <i class="fas fa-trash mr-1"></i>Delete
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-6 py-4 text-center text-gray-500">No wards found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $wards->links() }}</div>
    </div>
</div>
@endsection























