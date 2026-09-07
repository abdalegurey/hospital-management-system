@php
    $purchase = $purchase ?? null;
    $layout = $layout ?? 'card';
@endphp

@if($purchase && $purchase->stock_type === 'purchased')
    @if($layout === 'inline')
        <span class="inline-flex flex-wrap items-center gap-2">
            <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $purchase->isCashPurchase() ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                {{ $purchase->paymentTypeLabel() }}
            </span>
            @if($purchase->isCashPurchase() && $purchase->paymentAccountLabel())
                <span class="px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                    <i class="fas fa-wallet mr-1"></i>{{ $purchase->paymentAccountLabel() }}
                </span>
            @endif
        </span>
    @else
        <div>
            <p class="text-sm text-gray-500">{{ $label ?? 'Payment' }}</p>
            <div class="mt-1 flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $purchase->isCashPurchase() ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $purchase->paymentTypeLabel() }}
                </span>
                @if($purchase->isCashPurchase())
                    @if($account = $purchase->paymentAccountLabel())
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                            <i class="fas fa-university mr-1"></i>{{ $account }}
                        </span>
                    @else
                        <span class="text-xs text-gray-500 italic">Account not recorded</span>
                    @endif
                @endif
            </div>
        </div>
    @endif
@endif
