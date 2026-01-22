<!-- Header with Navigation Tabs -->
<div class="bg-white rounded-lg shadow mb-4">
    <div class="border-b border-gray-200">
        <nav class="flex -mb-px space-x-8 px-6" aria-label="Tabs">
            <div class="flex items-center space-x-2 py-4">
                <i class="fas fa-calendar text-gray-500"></i>
                <select onchange="changeYear(this.value)" class="border-0 border-b-2 border-transparent focus:border-blue-500 focus:outline-none text-gray-600 font-medium cursor-pointer bg-transparent">
                    @for($year = now()->year; $year >= now()->year - 5; $year--)
                        <option value="{{ $year }}" {{ \Carbon\Carbon::parse(request('start_date', now()->startOfMonth()->format('Y-m-d')))->format('Y') == $year ? 'selected' : '' }}>
                            {{ $year }}
                        </option>
                    @endfor
                </select>
            </div>
            <a href="{{ route('accounting.income-statement.comparison', request()->all()) }}" 
               class="py-4 px-3 border-b-2 {{ request()->routeIs('accounting.income-statement.comparison') ? 'border-blue-500 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-chart-line mr-2"></i>% Comparison
            </a>
            <a href="{{ route('accounting.income-statement.journals', request()->all()) }}" 
               class="py-4 px-3 border-b-2 {{ request()->routeIs('accounting.income-statement.journals') ? 'border-blue-500 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-file-alt mr-2"></i>All Journals
            </a>
            <a href="{{ route('accounting.income-statement.posted-entries', request()->all()) }}" 
               class="py-4 px-3 border-b-2 {{ request()->routeIs('accounting.income-statement.posted-entries') ? 'border-blue-500 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-list mr-2"></i>Posted Entries
            </a>
            <a href="{{ route('accounting.income-statement', request()->all()) }}" 
               class="py-4 px-3 border-b-2 {{ request()->routeIs('accounting.income-statement') && !request()->routeIs('accounting.income-statement.*') ? 'border-blue-500 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-file-invoice-dollar mr-2"></i>Report: Profit and Loss (US)
            </a>
            <a href="{{ route('accounting.income-statement.budget', request()->all()) }}" 
               class="py-4 px-3 border-b-2 {{ request()->routeIs('accounting.income-statement.budget') ? 'border-blue-500 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-chart-bar mr-2"></i>Budget
            </a>
            <a href="{{ route('accounting.income-statement.currency', request()->all()) }}" 
               class="py-4 px-3 border-b-2 {{ request()->routeIs('accounting.income-statement.currency') ? 'border-blue-500 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-dollar-sign mr-2"></i>$ In.$
            </a>
        </nav>
    </div>
</div>

<script>
function changeYear(year) {
    const url = new URL(window.location.href);
    const startDate = year + '-01-01';
    const endDate = year + '-12-31';
    url.searchParams.set('start_date', startDate);
    url.searchParams.set('end_date', endDate);
    window.location.href = url.toString();
}
</script>







