@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">👥 Employers</h1>
                <p class="text-gray-600 mt-1">Manage all active users in the system</p>
            </div>
        </div>

        @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ session('success') }}
        </div>
        @endif

        @if(session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            {{ session('error') }}
        </div>
        @endif

        <!-- Search & Filters -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 mb-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-search text-blue-600 mr-2"></i>Search & Filter Employers
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">Search by name, email, phone, or ID · filter by role</p>
                </div>
                <p class="text-sm text-gray-600">
                    <span class="font-semibold text-gray-900">{{ $users->count() }}</span>
                    employer{{ $users->count() === 1 ? '' : 's' }} found
                </p>
            </div>

            <form method="GET" action="{{ route('employers.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-2">
                    <label for="employer-search" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 pointer-events-none">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="search"
                               id="employer-search"
                               name="search"
                               value="{{ $filters['search'] ?? '' }}"
                               placeholder="Name, email, phone, or ID..."
                               class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <div>
                    <label for="employer-role" class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                    @include('hr.partials.role-search-combobox', [
                        'selectedValue' => $filters['role'] ?? null,
                        'fieldId' => 'employer_role',
                    ])
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit"
                            class="flex-1 px-4 py-2.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium shadow-sm">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <a href="{{ route('employers.index') }}"
                       class="px-4 py-2.5 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition"
                       title="Clear filters">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>

        @if($users->count() > 0)
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <h2 class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-users text-blue-600 mr-2"></i>Active Employers
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Full Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created Date</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($users as $user)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                #{{ $user->id }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ $user->name ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $user->hrStaff->phone ?? ($user->phone ?? 'N/A') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $user->email }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                    {{ $user->role ?? 'N/A' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $user->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ ucfirst($user->status ?? 'N/A') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $user->created_at->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                @if(in_array(auth()->user()->role, ['Admin', 'HR_Manager'], true))
                                    @if(auth()->user()->role === 'HR_Manager' && $user->role === 'Admin')
                                        <span class="text-gray-400 text-xs">Cannot delete Admin</span>
                                    @elseif($user->id === auth()->id())
                                        <span class="text-gray-400 text-xs">Cannot delete yourself</span>
                                    @else
                                        <form action="{{ route('employers.destroy', $user->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900">
                                                <i class="fas fa-trash mr-1"></i>Delete
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @else
        <div class="bg-white rounded-lg shadow p-12 text-center">
            <i class="fas fa-search text-6xl text-gray-400 mb-4"></i>
            @if(!empty($filters['search']) || !empty($filters['role']))
                <h2 class="text-2xl font-bold text-gray-700 mb-2">No Employers Match Your Search</h2>
                <p class="text-gray-500 mb-4">Try different keywords or clear your filters.</p>
                <a href="{{ route('employers.index') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-redo mr-2"></i>Clear Filters
                </a>
            @else
                <h2 class="text-2xl font-bold text-gray-700 mb-2">No Active Users</h2>
                <p class="text-gray-500">There are no active users in the system.</p>
            @endif
        </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.RoleSearchCombobox) {
        RoleSearchCombobox.initIn();
    }
});
</script>
@endsection
