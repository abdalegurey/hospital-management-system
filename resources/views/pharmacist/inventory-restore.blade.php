@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">🔄 Restore Inventory</h1>
                <p class="text-gray-600 mt-1">Full or partial restore for <span class="font-semibold">{{ $medicine->name }}</span></p>
            </div>
            <a href="{{ route('pharmacist.inventory') }}"
               class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-arrow-left mr-1"></i> Back to Inventory
            </a>
        </div>

        @if ($errors->any())
            <div class="mb-4 bg-red-50 border-l-4 border-red-500 p-4 rounded">
                <p class="text-sm font-semibold text-red-800">Please fix the errors below:</p>
                <ul class="mt-2 text-sm text-red-700 list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('success'))
            <div class="mb-4 bg-green-50 border-l-4 border-green-500 p-4 rounded">
                <p class="text-sm text-green-800 font-medium">{{ session('success') }}</p>
            </div>
        @endif

        <!-- Info Card -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Medicine Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
                <div>
                    <p class="text-gray-500">Name</p>
                    <p class="font-semibold text-gray-900">{{ $medicine->name }}</p>
                </div>
                <div>
                    <p class="text-gray-500">Current Stock</p>
                    <p class="font-semibold text-blue-700 text-lg">{{ $medicine->stock_quantity }}</p>
                </div>
                <div>
                    <p class="text-gray-500">Min Stock Level</p>
                    <p class="font-semibold text-gray-900">{{ $medicine->min_stock_level ?? 0 }}</p>
                </div>
                <div>
                    <p class="text-gray-500">Total Cost</p>
                    <p class="font-semibold text-green-700 text-lg">
                        ${{ number_format($medicine->total_cost ?? 0, 2) }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Restore Form -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Restore Stock</h2>

            <form method="POST" action="{{ route('pharmacist.inventory.restore.process', $medicine->id) }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Restore Type -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Restore Type <span class="text-red-500">*</span>
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center gap-2">
                                <input type="radio" name="restore_type" value="partial"
                                       class="text-blue-600 border-gray-300"
                                       {{ old('restore_type', 'partial') === 'partial' ? 'checked' : '' }}>
                                <span class="text-sm text-gray-800">Partial Restore</span>
                            </label>
                            <label class="flex items-center gap-2">
                                <input type="radio" name="restore_type" value="full"
                                       class="text-blue-600 border-gray-300"
                                       {{ old('restore_type') === 'full' ? 'checked' : '' }}
                                       {{ $userRole !== 'Admin' ? 'disabled' : '' }}>
                                <span class="text-sm text-gray-800">
                                    Full Restore
                                    @if($userRole !== 'Admin')
                                        <span class="text-xs text-red-500">(Admin only)</span>
                                    @endif
                                </span>
                            </label>
                        </div>
                    </div>

                    <!-- Quantity -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Return Quantity <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="quantity" min="1"
                               value="{{ old('quantity', 1) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('quantity') border-red-500 @enderror">
                        <p class="text-xs text-gray-500 mt-1">
                            Enter the quantity to remove from current stock (cannot exceed current stock).
                        </p>
                        @error('quantity')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Reason for Return -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Reason for Return
                    </label>
                    <select name="reason" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('reason') border-red-500 @enderror">
                        <option value="">Select a reason...</option>
                        <option value="Defective Items" {{ old('reason') == 'Defective Items' ? 'selected' : '' }}>Defective Items</option>
                        <option value="Wrong Item Received" {{ old('reason') == 'Wrong Item Received' ? 'selected' : '' }}>Wrong Item Received</option>
                        <option value="Expired/Expiring Soon" {{ old('reason') == 'Expired/Expiring Soon' ? 'selected' : '' }}>Expired/Expiring Soon</option>
                        <option value="Overstocked" {{ old('reason') == 'Overstocked' ? 'selected' : '' }}>Overstocked</option>
                        <option value="Quality Issues" {{ old('reason') == 'Quality Issues' ? 'selected' : '' }}>Quality Issues</option>
                        <option value="Damaged During Transport" {{ old('reason') == 'Damaged During Transport' ? 'selected' : '' }}>Damaged During Transport</option>
                        <option value="Sale Return" {{ old('reason') == 'Sale Return' ? 'selected' : '' }}>Sale Return</option>
                        <option value="Other" {{ old('reason') == 'Other' ? 'selected' : '' }}>Other</option>
                    </select>
                    @error('reason')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Notes (Optional) -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Notes (Optional)
                    </label>
                    <textarea name="notes" rows="3"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('notes') border-red-500 @enderror"
                              placeholder="Any additional information about this restore...">{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
                    <a href="{{ route('pharmacist.inventory') }}"
                       class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </a>
                    <button type="submit"
                            class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-undo mr-1"></i> Restore Stock
                    </button>
                </div>
            </form>
        </div>

        <!-- Restore History -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Restore History</h2>

            @if($restores->count() === 0)
                <div class="p-8 text-center">
                    <i class="fas fa-history text-4xl text-gray-300 mb-3"></i>
                    <p class="text-sm text-gray-500">No restore actions recorded for this medicine yet.</p>
                </div>
            @else
                <div class="mb-4 flex items-center justify-between">
                    <p class="text-sm text-gray-600">
                        Showing <span class="font-semibold">{{ $restores->count() }}</span> restore record{{ $restores->count() !== 1 ? 's' : '' }}
                    </p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">DATE</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">TYPE</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">QUANTITY</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">STOCK FROM → TO</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">COST FROM → TO</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">PERFORMED BY</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">NOTES</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($restores as $restore)
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <div class="font-medium">{{ $restore->created_at->format('M d, Y') }}</div>
                                        <div class="text-xs text-gray-500">{{ $restore->created_at->format('H:i') }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($restore->restore_type === 'full')
                                            <span class="px-3 py-1 bg-purple-100 text-purple-800 rounded-full text-xs font-semibold">
                                                Full
                                            </span>
                                        @else
                                            <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                                Partial
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right font-semibold text-red-600">
                                        <span class="px-2 py-1 bg-red-100 rounded">-{{ $restore->restored_quantity }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm">
                                        <span class="font-medium text-gray-900">{{ $restore->previous_quantity }}</span>
                                        <span class="mx-2 text-gray-400">→</span>
                                        <span class="font-medium text-gray-900">{{ $restore->new_quantity }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-right text-sm">
                                        <span class="font-medium text-gray-900">₹{{ number_format($restore->previous_total_cost ?? 0, 2) }}</span>
                                        <span class="mx-2 text-gray-400">→</span>
                                        <span class="font-medium text-gray-900">₹{{ number_format($restore->new_total_cost ?? 0, 2) }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        {{ $restore->reason ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <div class="flex items-center gap-2">
                                            <i class="fas fa-user-circle text-gray-400"></i>
                                            <span>{{ $restore->performedBy->name ?? 'System' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        {{ $restore->notes ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection


