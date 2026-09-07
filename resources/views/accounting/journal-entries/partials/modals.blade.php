{{-- Create Account Modal --}}
<div id="createAccountModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-10 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-gray-900">Create New Financial Account</h3>
            <button type="button" onclick="closeCreateAccountModal()" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times text-xl"></i></button>
        </div>
        <form id="createAccountForm" onsubmit="saveAccount(event)">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Account Name *</label>
                    <input type="text" id="account_name_input" name="account_name" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Account Number</label>
                    <input type="text" id="account_number_input" name="account_number" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
                <input type="hidden" name="status" value="active">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Account Type *</label>
                    <select id="account_type_input" name="account_type" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">Select Type</option>

                        <option value="" disabled>Assets</option>
                        <option value="Receivable">&nbsp;&nbsp;&nbsp;&nbsp;Receivable</option>
                        <option value="Bank and Cash">&nbsp;&nbsp;&nbsp;&nbsp;Bank and Cash</option>
                        <option value="Current Assets">&nbsp;&nbsp;&nbsp;&nbsp;Current Assets</option>
                        <option value="Non-current Assets">&nbsp;&nbsp;&nbsp;&nbsp;Non-current Assets</option>
                        <option value="Prepayments">&nbsp;&nbsp;&nbsp;&nbsp;Prepayments</option>
                        <option value="Fixed Assets">&nbsp;&nbsp;&nbsp;&nbsp;Fixed Assets</option>

                        <option value="" disabled>Liabilities</option>
                        <option value="Payable">&nbsp;&nbsp;&nbsp;&nbsp;Payable</option>
                        <option value="Credit Card">&nbsp;&nbsp;&nbsp;&nbsp;Credit Card</option>
                        <option value="Current Liability">&nbsp;&nbsp;&nbsp;&nbsp;Current Liability</option>
                        <option value="Non-current Liability">&nbsp;&nbsp;&nbsp;&nbsp;Non-current Liability</option>

                        <option value="" disabled>Equity</option>
                        <option value="Equity">&nbsp;&nbsp;&nbsp;&nbsp;Equity</option>
                        <option value="Current Year Earnings">&nbsp;&nbsp;&nbsp;&nbsp;Current Year Earnings</option>

                        <option value="" disabled>Profit &amp; Loss</option>
                        <option value="" disabled>Income</option>
                        <option value="Income">&nbsp;&nbsp;&nbsp;&nbsp;Income</option>
                        <option value="Other Income">&nbsp;&nbsp;&nbsp;&nbsp;Other Income</option>

                        <option value="" disabled>Expense</option>
                        <option value="Expenses">&nbsp;&nbsp;&nbsp;&nbsp;Expenses</option>
                        <option value="Other Expenses">&nbsp;&nbsp;&nbsp;&nbsp;Other Expenses</option>
                        <option value="Depreciation">&nbsp;&nbsp;&nbsp;&nbsp;Depreciation</option>
                        <option value="Cost of Revenue">&nbsp;&nbsp;&nbsp;&nbsp;Cost of Revenue</option>

                        <option value="" disabled>Other</option>
                        <option value="Off-Balance Sheet">&nbsp;&nbsp;&nbsp;&nbsp;Off-Balance Sheet</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Account Category *</label>
                    <select id="account_category_input" name="account_category" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">Select Category</option>
                        <option value="Asset">Asset</option>
                        <option value="Liability">Liability</option>
                        <option value="Equity">Equity</option>
                        <option value="Income">Income</option>
                        <option value="Expense">Expense</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Currency *</label>
                    <input type="text" id="currency_input" name="currency" value="USD" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Opening Balance *</label>
                    <input type="number" id="opening_balance_input" name="opening_balance" value="0" step="0.01" min="0" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
            </div>
            <div id="account_form_errors" class="hidden mt-4 bg-red-50 border border-red-200 rounded p-3 text-sm text-red-700"></div>
            <div class="flex gap-3 justify-end mt-6">
                <button type="button" onclick="closeCreateAccountModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">Cancel</button>
                <button type="submit" id="submitAccountBtn" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">Create Account</button>
            </div>
        </form>
    </div>
</div>
