<!-- Header with Navigation Tabs -->
<div class="bg-white rounded-lg shadow mb-4">
    <div class="border-b border-gray-200">
        <nav class="flex -mb-px space-x-8 px-6" aria-label="Tabs">
            <div class="flex items-center space-x-2 py-4">
                <i class="fas fa-calendar text-gray-500"></i>
                <span class="text-gray-600 font-medium">As of {{ \Carbon\Carbon::parse(request('as_of_date', now()->format('Y-m-d')))->format('m/d/Y') }}</span>
            </div>
            <a href="{{ route('accounting.balance-sheet', request()->all()) }}" 
               class="py-4 px-3 border-b-2 {{ request()->routeIs('accounting.balance-sheet') && !request()->routeIs('accounting.balance-sheet.*') ? 'border-blue-500 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-balance-scale mr-2"></i>Report: Balance Sheet
            </a>
            <a href="{{ route('accounting.balance-sheet.comparison', request()->all()) }}" 
               class="py-4 px-3 border-b-2 {{ request()->routeIs('accounting.balance-sheet.comparison') ? 'border-blue-500 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-chart-line mr-2"></i>% Comparison
            </a>
            <a href="{{ route('accounting.balance-sheet.journals', request()->all()) }}" 
               class="py-4 px-3 border-b-2 {{ request()->routeIs('accounting.balance-sheet.journals') ? 'border-blue-500 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-file-alt mr-2"></i>All Journals
            </a>
            <a href="{{ route('accounting.balance-sheet.analytic', request()->all()) }}" 
               class="py-4 px-3 border-b-2 {{ request()->routeIs('accounting.balance-sheet.analytic') ? 'border-blue-500 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-chart-pie mr-2"></i>Analytic
            </a>
            <a href="{{ route('accounting.balance-sheet.posted-entries', request()->all()) }}" 
               class="py-4 px-3 border-b-2 {{ request()->routeIs('accounting.balance-sheet.posted-entries') ? 'border-blue-500 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-list mr-2"></i>Posted Entries
            </a>
            <a href="{{ route('accounting.balance-sheet.currency', request()->all()) }}" 
               class="py-4 px-3 border-b-2 {{ request()->routeIs('accounting.balance-sheet.currency') ? 'border-blue-500 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                <i class="fas fa-dollar-sign mr-2"></i>In .$
            </a>
        </nav>
    </div>
</div>

