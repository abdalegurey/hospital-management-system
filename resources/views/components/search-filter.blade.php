@props(['route', 'filters' => [], 'statusOptions' => [], 'placeholders' => []])

<div class="bg-white rounded-lg shadow p-6 mb-6">
    <form method="GET" action="{{ $route }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
        <!-- Search -->
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" 
                   placeholder="{{ $placeholders['search'] ?? 'Search...' }}" 
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
        </div>

        <!-- Status Filter -->
        @if(!empty($statusOptions))
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    @foreach($statusOptions as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['status'] ?? '') == $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <!-- Start Date -->
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
            <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" 
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
        </div>

        <!-- End Date -->
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
            <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" 
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500">
        </div>

        <!-- Action Buttons -->
        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                <i class="fas fa-search mr-2"></i>Filter
            </button>
            <a href="{{ $route }}" class="flex-1 text-center bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700 transition">
                Reset
            </a>
        </div>
    </form>
</div>

















