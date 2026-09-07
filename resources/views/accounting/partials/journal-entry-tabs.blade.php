<div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
    <div class="border-b border-gray-200 px-4">
        <nav class="flex flex-wrap gap-1 -mb-px" aria-label="Accounting navigation">
            <a href="{{ route('accounting.dashboard') }}"
               class="py-3 px-4 text-sm border-b-2 {{ request()->routeIs('accounting.dashboard') ? 'border-indigo-600 text-indigo-700 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                Overview
            </a>
            <a href="{{ route('accounting.chart-of-accounts') }}"
               class="py-3 px-4 text-sm border-b-2 {{ request()->routeIs('accounting.chart-of-accounts') ? 'border-indigo-600 text-indigo-700 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                Chart of Accounts
            </a>
            <a href="{{ route('financial-accounts.index') }}"
               class="py-3 px-4 text-sm border-b-2 {{ request()->routeIs('financial-accounts.*') ? 'border-indigo-600 text-indigo-700 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                Financial Accounts
            </a>
            <a href="{{ route('account-transfers.index') }}"
               class="py-3 px-4 text-sm border-b-2 {{ request()->routeIs('account-transfers.*') ? 'border-indigo-600 text-indigo-700 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                Transfer
            </a>
            <a href="{{ route('accounting.journal-entries.index') }}"
               class="py-3 px-4 text-sm border-b-2 {{ request()->routeIs('accounting.journal-entries*') ? 'border-indigo-600 text-indigo-700 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                Journal
            </a>
            <a href="{{ route('accounting.income-statement') }}"
               class="py-3 px-4 text-sm border-b-2 {{ request()->routeIs('accounting.income-statement*') ? 'border-indigo-600 text-indigo-700 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                Reports
            </a>
        </nav>
    </div>
</div>
