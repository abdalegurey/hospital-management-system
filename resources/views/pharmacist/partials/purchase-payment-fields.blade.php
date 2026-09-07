@php
    $wrapId = $wrapId ?? 'purchase-payment-fields';
    $cashWrapId = $cashWrapId ?? 'purchase-cash-account-wrap';
    $cashSelectId = $cashSelectId ?? 'purchase-financial-account';
    $toggleFunction = $toggleFunction ?? 'togglePurchasePaymentFields';
    $defaultPaymentType = $defaultPaymentType ?? 'on_account';
    $selectedFinancialAccountId = (string) old('financial_account_id', $selectedFinancialAccountId ?? '');
    /** @var \Illuminate\Support\Collection<int, \App\Models\FinancialAccount> $financialAccountOptions */
    $financialAccountOptions = collect($financialAccounts ?? []);
    $selectedPaymentType = old('payment_type', $defaultPaymentType);
@endphp

<div class="md:col-span-2 {{ $wrapperClass ?? '' }}" id="{{ $wrapId }}">
    <label class="block text-sm font-medium text-gray-700 mb-2">Payment Type <span class="text-red-500">*</span></label>
    <div class="flex flex-wrap gap-4">
        <label class="inline-flex items-center gap-2 cursor-pointer">
            <input type="radio" name="payment_type" value="cash" class="text-green-600 focus:ring-green-500"
                   @checked($selectedPaymentType === 'cash') onchange="{{ $toggleFunction }}()">
            <span class="text-sm text-gray-800">Cash / Bank (paid now — does not increase Accounts Payable)</span>
        </label>
        <label class="inline-flex items-center gap-2 cursor-pointer">
            <input type="radio" name="payment_type" value="on_account" class="text-green-600 focus:ring-green-500"
                   @checked($selectedPaymentType === 'on_account') onchange="{{ $toggleFunction }}()">
            <span class="text-sm text-gray-800">On Account (owe supplier — increases Accounts Payable)</span>
        </label>
    </div>
    @error('payment_type')
        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
    @enderror
</div>

<div class="md:col-span-2 {{ $selectedPaymentType === 'cash' ? '' : 'hidden' }}" id="{{ $cashWrapId }}">
    <label for="{{ $cashSelectId }}" class="block text-sm font-medium text-gray-700 mb-1">
        Cash / Bank Account <span class="text-red-500">*</span>
    </label>
    <select name="financial_account_id" id="{{ $cashSelectId }}"
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
        <option value="">-- Select Account --</option>
        @foreach($financialAccountOptions as $account)
            @php
                $displayBalance = $account->display_balance ?? $account->current_balance ?? 0;
            @endphp
            <option value="{{ $account->id }}" @selected($selectedFinancialAccountId === (string) $account->id)>
                {{ $account->account_name }} (${{ number_format((float) $displayBalance, 2) }})
            </option>
        @endforeach
    </select>
    @error('financial_account_id')
        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
    @enderror
</div>
