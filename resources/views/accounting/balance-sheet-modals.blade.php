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
            <div class="text-xs text-gray-600 mb-2">
                <span class="font-semibold">Legend:</span> REV = Invoice, RCPT = Payment, DISC = Discount
            </div>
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
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Entry</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient/Customer</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Amount</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Discount</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Paid</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                    </tr>
                </thead>
                <tbody id="accountsReceivableTableBody" class="bg-white divide-y divide-gray-200">
                    <tr>
                        <td colspan="11" class="text-center py-4">Loading...</td>
                    </tr>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="5" class="px-6 py-3 text-right font-bold">Total:</td>
                        <td id="arTotalAmount" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="arTotalDiscount" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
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
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Search Transactions</label>
                <input type="text" id="apSearchInput" placeholder="Search by description, reference, supplier name..."
                       class="w-full px-3 py-1 border border-gray-300 rounded-md text-sm"
                       onkeyup="searchAccountsPayable()">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Company/Supplier</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reference</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Balance</th>
                    </tr>
                </thead>
                <tbody id="accountsPayableTableBody" class="bg-white divide-y divide-gray-200">
                    <tr>
                        <td colspan="8" class="text-center py-4">Loading...</td>
                    </tr>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="5" class="px-6 py-3 text-right font-bold">Total:</td>
                        <td id="apTotalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="apTotalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="apTotalBalance" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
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
            <h3 class="text-lg font-bold text-gray-900">Inventory Valuation - Details</h3>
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
                <label class="block text-xs font-medium text-gray-700 mb-1">Search Transactions</label>
                <input type="text" id="invSearchInput" placeholder="Search by medicine name, category..."
                       class="w-full px-3 py-1 border border-gray-300 rounded-md text-sm"
                       onkeyup="searchInventory()">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Medicine</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Quantity</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Purchase Price</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Value</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Credit</th>
                    </tr>
                </thead>
                <tbody id="inventoryTableBody" class="bg-white divide-y divide-gray-200">
                    <tr>
                        <td colspan="7" class="text-center py-4">Loading...</td>
                    </tr>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="4" class="px-6 py-3 text-right font-bold">Total:</td>
                        <td id="invTotalValue" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="invTotalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="invTotalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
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
        <div class="mb-4">
            <p class="text-sm text-gray-600">Current Balance: <span id="atCurrentBalance" class="font-semibold">$0.00</span></p>
            <p class="text-xs text-gray-500 mt-1" id="atBalanceFormula"></p>
            <p class="text-xs text-indigo-600 mt-1 hidden" id="atFilterHint"></p>
            <p id="atUnjournaledOpeningWarning" class="hidden text-xs text-orange-800 bg-orange-50 border border-orange-300 rounded-md px-3 py-2 mt-2">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                Opening stock was entered in inventory but is <strong>not on the Balance Sheet</strong> until you create and <strong>post</strong> a journal entry
                (Debit: Inventory Valuation, Credit: Capital). Post a new journal for each additional opening stock batch.
            </p>
        </div>
        <div id="atJournalEntriesSection" class="hidden mb-6 space-y-4"></div>
        <div id="atInventoryFilters" class="hidden mb-4 p-3 bg-slate-50 border border-slate-200 rounded-lg">
            <p class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">Filter transactions</p>
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="atFilterStart" class="block text-xs font-medium text-gray-600 mb-1">From</label>
                    <input type="date" id="atFilterStart" class="px-3 py-1.5 border border-gray-300 rounded-md text-sm">
                </div>
                <div>
                    <label for="atFilterEnd" class="block text-xs font-medium text-gray-600 mb-1">To</label>
                    <input type="date" id="atFilterEnd" class="px-3 py-1.5 border border-gray-300 rounded-md text-sm">
                </div>
                <div class="flex-1 min-w-[180px]">
                    <label for="atSearchQuery" class="block text-xs font-medium text-gray-600 mb-1">Search</label>
                    <input type="search" id="atSearchQuery" placeholder="Description or reference…"
                           class="w-full px-3 py-1.5 border border-gray-300 rounded-md text-sm">
                </div>
                <button type="button" id="atApplyFilter"
                        class="px-4 py-1.5 bg-blue-600 text-white text-sm rounded hover:bg-blue-700">
                    <i class="fas fa-filter mr-1"></i>Apply
                </button>
                <button type="button" id="atResetFilter"
                        class="px-4 py-1.5 bg-gray-200 text-gray-800 text-sm rounded hover:bg-gray-300">
                    Reset
                </button>
            </div>
        </div>
        <h4 id="atActivityHeading" class="hidden text-sm font-bold text-gray-800 uppercase tracking-wide mb-2">
            Inventory activity (purchases, sales COGS, returns)
        </h4>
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
                        <th id="atBalanceColHeader" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase hidden">Balance</th>
                    </tr>
                </thead>
                <tbody id="accountTransactionsTableBody" class="bg-white divide-y divide-gray-200">
                    <tr>
                        <td colspan="7" class="text-center py-4">Loading...</td>
                    </tr>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="4" class="px-6 py-3 text-right font-bold">Total:</td>
                        <td id="atTotalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="atTotalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="atEndingBalance" class="px-6 py-3 text-right font-bold font-mono hidden">$0.00</td>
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

<!-- Modal for Equity Details -->
<div id="equityDetailsModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white max-h-[80vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-900" id="equityDetailsTitle">Equity Details</h3>
            <button onclick="closeEquityDetailsModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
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
                        <td id="equityTotalAmount" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="equityTotalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="equityTotalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                    </tr>
                    <tr>
                        <td colspan="7" class="px-6 py-3 text-center">
                            <span id="equityTotalAmountFooter" class="text-lg font-bold text-gray-900">$0.00</span>
                        </td>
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
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Search Transactions</label>
                <input type="text" id="clSearchInput" placeholder="Search by description, reference, supplier name..."
                       class="w-full px-3 py-1 border border-gray-300 rounded-md text-sm"
                       onkeyup="searchCurrentLiabilities()">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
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
                        <td colspan="8" class="text-center py-4">Loading...</td>
                    </tr>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="5" class="px-6 py-3 text-right font-bold">Total:</td>
                        <td id="clTotalDebit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="clTotalCredit" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
                        <td id="clCurrentBalance" class="px-6 py-3 text-right font-bold font-mono">$0.00</td>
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

<!-- Modal for Cash / Prepayment Account Summary -->
<div id="accountListSummaryModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-2/3 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 id="accountListSummaryTitle" class="text-lg font-bold text-gray-900">Accounts</h3>
            <button type="button" onclick="closeAccountListSummaryModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <p class="text-sm text-gray-500 mb-4">Click an account to view its transaction history.</p>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-600 uppercase">Account</th>
                        <th class="px-6 py-3 text-right text-xs font-bold text-gray-600 uppercase">Balance</th>
                    </tr>
                </thead>
                <tbody id="accountListSummaryTableBody" class="bg-white divide-y divide-gray-200"></tbody>
                <tfoot class="bg-gray-100">
                    <tr>
                        <td class="px-6 py-3 text-right font-bold text-gray-800">Total:</td>
                        <td id="accountListSummaryTotal" class="px-6 py-3 text-right font-bold font-mono text-gray-900">$0.00</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="mt-4 flex justify-end">
            <button type="button" onclick="closeAccountListSummaryModal()" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Modal for Journal Entry Details -->
<div id="journalEntryDetailsModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full" style="z-index: 9999;">
    <div class="relative top-10 mx-auto p-6 border w-11/12 md:w-4/5 lg:w-3/4 xl:w-2/3 shadow-lg rounded-md bg-gray-50 max-h-[90vh] overflow-y-auto">
        <div id="journalEntryDetailsContent">
            <div class="text-center py-8">
                <p class="text-gray-500">Loading journal entry details...</p>
            </div>
        </div>
    </div>
</div>
