@extends('layouts.app')

@section('content')
<div class="py-6">
	<div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
		<h1 class="text-2xl font-bold mb-6">Create Invoice</h1>
		<form method="POST" action="{{ route('invoices.store') }}" id="invoice-form">
			@csrf
			<div class="bg-white shadow rounded-lg p-6 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
					<div>
						<label class="block text-sm font-medium text-gray-700 mb-1">Patient</label>
                        <input type="text" name="patient_name" placeholder="Type patient name" class="w-full border rounded px-3 py-2" />
                        <p class="text-xs text-gray-500 mt-1">You can type a new patient name; we'll create it if it doesn't exist.</p>
                        @error('patient_name')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
					</div>
					<div>
						<label class="block text-sm font-medium text-gray-700 mb-1">Due Date</label>
						<input type="date" name="due_date" class="w-full border rounded px-3 py-2">
					</div>
					<div>
						<label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
						<select name="status" id="status" class="w-full border rounded px-3 py-2">
							<option value="unpaid">Unpaid</option>
							<option value="partial">Partial</option>
							<option value="paid">Paid</option>
						</select>
					</div>
				</div>

				<div>
					<label class="block text-sm font-medium text-gray-700 mb-2">Line Items</label>
					<table class="min-w-full border rounded" id="items-table">
						<thead class="bg-gray-50">
							<tr>
								<th class="px-3 py-2 text-left text-xs font-semibold">Description</th>
								<th class="px-3 py-2 text-right text-xs font-semibold">Qty</th>
								<th class="px-3 py-2 text-right text-xs font-semibold">Unit Price</th>
								<th class="px-3 py-2 text-right text-xs font-semibold">Total</th>
								<th class="px-3 py-2"></th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
					<button type="button" id="add-row" class="mt-3 px-3 py-2 bg-gray-700 text-white rounded">Add Item</button>
					@error('items')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
				</div>

				<div class="grid grid-cols-1 md:grid-cols-4 gap-4">
					<div>
						<label class="block text-sm font-medium">Discount</label>
						<input type="number" step="0.01" min="0" name="discount" id="discount" class="w-full border rounded px-3 py-2" value="0">
					</div>
					<div>
						<label class="block text-sm font-medium">Tax</label>
						<input type="number" step="0.01" min="0" name="tax" id="tax" class="w-full border rounded px-3 py-2" value="0">
					</div>
					<div>
						<label class="block text-sm font-medium">Amount Paid (for Partial/Paid)</label>
						<input type="number" step="0.01" min="0" name="amount_paid" id="amount_paid" class="w-full border rounded px-3 py-2">
						<p class="text-xs text-gray-500 mt-1">Required when status = Partial. Auto-filled when status = Paid.</p>
					</div>
					<div>
						<label class="block text-sm font-medium">Payment Method</label>
						<select name="payment_method" class="w-full border rounded px-3 py-2">
							<option>Cash</option>
							<option>Card</option>
							<option>Insurance</option>
							<option>Check</option>
							<option>Online</option>
						</select>
					</div>
				</div>

				<div class="text-right">
					<button type="submit" class="px-5 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Save Invoice</button>
				</div>
			</div>
		</form>
	</div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
	const tbody = document.querySelector('#items-table tbody');
	const addRowBtn = document.getElementById('add-row');
	const statusEl = document.getElementById('status');
	const amountPaidEl = document.getElementById('amount_paid');

	function addRow(desc='', qty=1, price=0) {
		const tr = document.createElement('tr');
		tr.innerHTML = `
			<td class="px-3 py-2"><input name="items[][description]" class="w-full border rounded px-2 py-1" value="${desc}" required></td>
			<td class="px-3 py-2 text-right"><input name="items[][qty]" type="number" min="1" class="w-24 border rounded px-2 py-1 text-right" value="${qty}" required></td>
			<td class="px-3 py-2 text-right"><input name="items[][unit_price]" type="number" step="0.01" min="0" class="w-28 border rounded px-2 py-1 text-right" value="${price}" required></td>
			<td class="px-3 py-2 text-right text-gray-600">—</td>
			<td class="px-3 py-2"><button type="button" class="text-red-600 remove-row">Remove</button></td>
		`;
		tbody.appendChild(tr);
		tr.querySelector('.remove-row').addEventListener('click', () => tr.remove());
	}
	addRow();
	addRowBtn.addEventListener('click', () => addRow());

	statusEl.addEventListener('change', () => {
		if (statusEl.value === 'paid') {
			amountPaidEl.placeholder = 'Auto = Total';
		}
	});
});
</script>
@endpush
