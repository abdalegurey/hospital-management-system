<!-- Modal for Accounts Receivable Details -->
<div id="accountsReceivableModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white max-h-[80vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-900">Accounts Receivable - Details</h3>
            <button onclick="closeAccountsReceivableModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="mb-4 bg-gray-50 p-3 rounded">
            <div class="flex items-end gap-3 mb-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" id="arFromDate" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" id="arToDate" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                </div>
                <button onclick="filterAccountsReceivable()" class="px-4 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 text-sm">
                    <i class="fas fa-filter mr-1"></i>Filter
                </button>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Search Transactions</label>
                <input type="text" id="arSearchInput" placeholder="Search by description, reference, patient name..." 
                       class="w-full px-3 py-1 border border-gray-300 rounded-md text-sm" 
                       onkeyup="searchAccountsReceivable()">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient/Customer</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Amount</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Paid</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                    </tr>
                </thead>
                <tbody id="accountsReceivableTableBody" class="bg-white divide-y divide-gray-200">
                    <tr>
                        <td colspan="10" class="text-center py-4">Loading...</td>
                    </tr>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="5" class="px-6 py-3 text-right font-bold">Total:</td>
                        <td id="arTotalAmount" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="arTotalPaid" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="arTotalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="arTotalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="arTotalBalance" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="mt-4 flex justify-end">
            <button onclick="closeAccountsReceivableModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Modal for Accounts Payable Details -->
<div id="accountsPayableModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white max-h-[80vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-900">Accounts Payable - Details</h3>
            <button onclick="closeAccountsPayableModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="mb-4 bg-gray-50 p-3 rounded">
            <div class="flex items-end gap-3 mb-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" id="apFromDate" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" id="apToDate" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                </div>
                <button onclick="filterAccountsPayable()" class="px-4 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 text-sm">
                    <i class="fas fa-filter mr-1"></i>Filter
                </button>
            </div>
            <div class="mb-2">
                <label class="block text-xs font-medium text-gray-700 mb-1">Search Transactions</label>
                <input type="text" id="apSearchInput" placeholder="Search by description, reference, supplier..." 
                       class="w-full px-3 py-1 border border-gray-300 rounded-md text-sm" 
                       onkeyup="searchAccountsPayable()">
            </div>
            <p class="text-sm text-gray-600 mt-2">Current Balance: <span id="apCurrentBalance" class="font-bold font-mono text-green-600">$0.00</span></p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                    </tr>
                </thead>
                <tbody id="accountsPayableTableBody" class="bg-white divide-y divide-gray-200">
                    <tr>
                        <td colspan="5" class="text-center py-4">Loading...</td>
                    </tr>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="2" class="px-6 py-3 text-right font-bold">Total:</td>
                        <td id="apTotalDebit" class="px-6 py-3 text-right font-bold font-mono text-blue-600">$0.00</td>
                        <td id="apTotalCredit" class="px-6 py-3 text-right font-bold font-mono text-purple-600">$0.00</td>
                        <td id="apTotalBalance" class="px-6 py-3 text-right font-bold font-mono text-green-600">$0.00</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="mt-4 flex justify-end">
            <button onclick="closeAccountsPayableModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Modal for Inventory Details -->
<div id="inventoryModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white max-h-[80vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-900">Inventory Details</h3>
            <button onclick="closeInventoryModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="mb-4 bg-gray-50 p-3 rounded">
            <div class="flex items-end gap-3 mb-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" id="invFromDate" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" id="invToDate" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                </div>
                <button onclick="filterInventory()" class="px-4 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 text-sm">
                    <i class="fas fa-filter mr-1"></i>Filter
                </button>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Search Inventory</label>
                <input type="text" id="invSearchInput" placeholder="Search by medicine name, category..." 
                       class="w-full px-3 py-1 border border-gray-300 rounded-md text-sm" 
                       onkeyup="searchInventory()">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Medicine Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Quantity</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Unit Price</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Value</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                    </tr>
                </thead>
                <tbody id="inventoryTableBody" class="bg-white divide-y divide-gray-200">
                    <!-- Inventory items will be loaded here -->
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="4" class="px-6 py-3 text-right font-bold">Total Inventory Value:</td>
                        <td id="inventoryTotalValue" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="inventoryTotalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="inventoryTotalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="mt-4 flex justify-end">
            <button onclick="closeInventoryModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Modal for Account Transactions -->
<div id="accountTransactionsModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white max-h-[80vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-900" id="accountTransactionsTitle">Account Transactions</h3>
            <button onclick="closeAccountTransactionsModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="mb-4 bg-gray-50 p-3 rounded">
            <div class="flex items-end gap-3 mb-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" id="atFromDate" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" id="atToDate" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                </div>
                <button onclick="filterAccountTransactions()" class="px-4 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 text-sm">
                    <i class="fas fa-filter mr-1"></i>Filter
                </button>
            </div>
            <div class="mb-2">
                <label class="block text-xs font-medium text-gray-700 mb-1">Search Transactions</label>
                <input type="text" id="atSearchInput" placeholder="Search by description, reference, type..." 
                       class="w-full px-3 py-1 border border-gray-300 rounded-md text-sm" 
                       onkeyup="searchAccountTransactions()">
            </div>
            <p class="text-sm text-gray-600 mt-2">Current Balance: <span id="atCurrentBalance" class="font-bold font-mono">$0.00</span></p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                    </tr>
                </thead>
                <tbody id="accountTransactionsTableBody" class="bg-white divide-y divide-gray-200">
                    <!-- Transactions will be loaded here -->
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="4" class="px-6 py-3 text-right font-bold">Total:</td>
                        <td id="atTotalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="atTotalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="mt-4 flex justify-end">
            <button onclick="closeAccountTransactionsModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Modal for Equity Details (Retained Earnings / Unallocated Earnings) -->
<div id="equityDetailsModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white max-h-[80vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-900" id="equityDetailsTitle">Equity Details</h3>
            <button onclick="closeEquityDetailsModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="mb-4 bg-gray-50 p-3 rounded">
            <div class="flex items-end gap-3 mb-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" id="eqFromDate" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" id="eqToDate" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                </div>
                <button onclick="filterEquityDetails()" class="px-4 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 text-sm">
                    <i class="fas fa-filter mr-1"></i>Filter
                </button>
            </div>
            <div class="mb-2">
                <label class="block text-xs font-medium text-gray-700 mb-1">Search Transactions</label>
                <input type="text" id="eqSearchInput" placeholder="Search by description, reference, type..." 
                       class="w-full px-3 py-1 border border-gray-300 rounded-md text-sm" 
                       onkeyup="searchEquityDetails()">
            </div>
            <p class="text-sm text-gray-600 mt-2">Total Amount: <span id="equityTotalAmount" class="font-bold font-mono">$0.00</span></p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                    </tr>
                </thead>
                <tbody id="equityDetailsTableBody" class="bg-white divide-y divide-gray-200">
                    <tr>
                        <td colspan="7" class="text-center py-4">Loading...</td>
                    </tr>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="4" class="px-6 py-3 text-right font-bold">Total:</td>
                        <td id="equityTotalAmountFooter" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="equityTotalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="equityTotalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="mt-4 flex justify-end">
            <button onclick="closeEquityDetailsModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Modal for Current Liabilities Details -->
<div id="currentLiabilitiesModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white max-h-[80vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-900">Current Liabilities - Details</h3>
            <button onclick="closeCurrentLiabilitiesModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="mb-4 bg-gray-50 p-3 rounded">
            <div class="flex items-end gap-3 mb-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" id="clFromDate" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" id="clToDate" class="px-3 py-1 border border-gray-300 rounded-md text-sm">
                </div>
                <button onclick="filterCurrentLiabilities()" class="px-4 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 text-sm">
                    <i class="fas fa-filter mr-1"></i>Filter
                </button>
            </div>
            <div class="mb-2">
                <label class="block text-xs font-medium text-gray-700 mb-1">Search Transactions</label>
                <input type="text" id="clSearchInput" placeholder="Search by description, reference, account..." 
                       class="w-full px-3 py-1 border border-gray-300 rounded-md text-sm" 
                       onkeyup="searchCurrentLiabilities()">
            </div>
            <p class="text-sm text-gray-600 mt-2">Current Balance: <span id="clCurrentBalance" class="font-bold font-mono text-green-600">$0.00</span></p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                    </tr>
                </thead>
                <tbody id="currentLiabilitiesTableBody" class="bg-white divide-y divide-gray-200">
                    <tr>
                        <td colspan="7" class="text-center py-4">Loading...</td>
                    </tr>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="4" class="px-6 py-3 text-right font-bold">Total:</td>
                        <td id="clTotalDebit" class="px-6 py-3 text-right font-bold font-mono text-blue-600">$0.00</td>
                        <td id="clTotalCredit" class="px-6 py-3 text-right font-bold font-mono text-purple-600">$0.00</td>
                        <td id="clTotalBalance" class="px-6 py-3 text-right font-bold font-mono text-green-600">$0.00</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="mt-4 flex justify-end">
            <button onclick="closeCurrentLiabilitiesModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Modal for Journal Entry Details -->
<div id="journalEntryDetailsModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full" style="z-index: 9999;">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white max-h-[80vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-900" id="journalEntryDetailsTitle">Journal Entry Details</h3>
            <button onclick="window.closeJournalEntryDetailsModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="journalEntryDetailsContent" class="mb-4">
            <div class="text-center py-8">
                <p class="text-gray-500">Loading journal entry details...</p>
            </div>
        </div>
        <div class="mt-4 flex justify-end">
            <button onclick="window.closeJournalEntryDetailsModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Close
            </button>
        </div>
    </div>
</div>
