@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Edit Ward</h1>
            <a href="{{ route('wards.index') }}" class="text-blue-600 hover:text-blue-800">Back to Wards</a>
        </div>

        <div class="bg-white shadow rounded-lg p-6">
            @if ($errors->any())
                <div class="mb-4 rounded border border-red-200 bg-red-50 p-4 text-red-700">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('wards.update', $ward) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-sm font-medium text-gray-700">Name</label>
                    <input type="text" name="name" value="{{ old('name', $ward->name) }}" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Type</label>
                    <select name="type" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        <option value="">Select type</option>
                        <option value="General" @selected(old('type', $ward->type)==='General')>General</option>
                        <option value="ICU" @selected(old('type', $ward->type)==='ICU')>ICU</option>
                        <option value="Emergency" @selected(old('type', $ward->type)==='Emergency')>Emergency</option>
                        <option value="Private" @selected(old('type', $ward->type)==='Private')>Private</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Capacity</label>
                        <input type="number" name="capacity" value="{{ old('capacity', $ward->capacity) }}" min="0" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Price Per Day ($)</label>
                        <input type="number" name="price_per_day" value="{{ old('price_per_day', $ward->price_per_day ?? 5.00) }}" min="0" step="0.01" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required />
                        <p class="mt-1 text-xs text-gray-500">Mandatory field. This price will be used to calculate admission costs.</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Occupied Beds</label>
                    <input type="number" name="occupied_beds" value="{{ old('occupied_beds', $ward->occupied_beds) }}" min="0" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Location</label>
                    <input type="text" name="location" value="{{ old('location', $ward->location) }}" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea name="description" rows="4" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description', $ward->description) }}</textarea>
                </div>

                <div class="flex items-center">
                    <input id="is_active" name="is_active" type="checkbox" value="1" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500" @checked(old('is_active', $ward->is_active)) />
                    <label for="is_active" class="ml-2 block text-sm text-gray-700">Active</label>
                </div>

                <div class="pt-4 flex gap-3">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Update Ward
                    </button>
                    @if(auth()->user()->role === 'Admin')
                        <form action="{{ route('wards.destroy', $ward) }}" method="POST" onsubmit="return confirm('⚠️ Are you sure you want to delete this ward? This will also affect all related admissions. This action cannot be undone.');" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">
                                <i class="fas fa-trash mr-2"></i>Delete Ward
                            </button>
                        </form>
                    @endif
                </div>
            </form>
        </div>

        <!-- Admissions Table -->
        @if(isset($admissions) && $admissions->count() > 0)
        <div class="bg-white shadow rounded-lg p-6 mt-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-gray-800">Admissions in this Ward</h2>
                <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full font-semibold text-sm">
                    {{ $admissions->count() }} Admission(s)
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bed #</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Admission Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($admissions as $index => $admission)
                        <tr class="hover:bg-gray-50 transition-colors" data-admission-id="{{ $admission->id }}">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    {{ $admission->patient->first_name }} {{ $admission->patient->last_name }}
                                </div>
                                @if($admission->patient->phone)
                                    <div class="text-xs text-gray-500">{{ $admission->patient->phone }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                Dr. {{ $admission->doctor->first_name }} {{ $admission->doctor->last_name }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $admission->bed_number ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $admission->admission_date->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php
                                    $statusColors = [
                                        'Admitted' => 'bg-blue-100 text-blue-800',
                                        'Under Observation' => 'bg-yellow-100 text-yellow-800',
                                        'Recovering' => 'bg-green-100 text-green-800',
                                        'Ready for Discharge' => 'bg-purple-100 text-purple-800',
                                        'Discharged' => 'bg-gray-100 text-gray-800',
                                        'Early Discharge' => 'bg-orange-100 text-orange-800',
                                        'Transferred' => 'bg-indigo-100 text-indigo-800',
                                    ];
                                    $colorClass = $statusColors[$admission->status] ?? 'bg-gray-100 text-gray-800';
                                @endphp
                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $colorClass }}">
                                    {{ $admission->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('admissions.edit', $admission) }}" 
                                       class="px-3 py-1 bg-blue-600 text-white text-xs font-medium rounded hover:bg-blue-700 transition shadow-sm"
                                       title="Edit Admission">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </a>
                                    @if(auth()->user()->role === 'Admin')
                                        <form action="{{ route('admissions.destroy', $admission) }}" 
                                              method="POST" 
                                              onsubmit="return confirm('⚠️ Are you sure you want to delete this admission? This action cannot be undone.');" 
                                              class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="px-3 py-1 bg-red-600 text-white text-xs font-medium rounded hover:bg-red-700 transition shadow-sm"
                                                    title="Delete Admission">
                                                <i class="fas fa-trash mr-1"></i>Delete
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @else
        <div class="bg-white shadow rounded-lg p-6 mt-6">
            <div class="text-center py-8 text-gray-500">
                <i class="fas fa-bed text-4xl mb-2"></i>
                <p class="font-medium">No admissions found for this ward</p>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection



















