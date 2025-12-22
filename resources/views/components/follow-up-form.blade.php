{{-- 
    Reusable Follow-Up Form Component
    
    Usage:
    @include('components.follow-up-form', [
        'showByDefault' => false, // Optional: Set to true to show by default
        'helpText' => 'Optional: Custom help text',
    ])
--}}

<div class="border border-gray-200 rounded-lg p-6 bg-white mb-6" x-data="{ showFollowUp: {{ $showByDefault ? 'true' : 'false' }} }">
    <div class="flex items-start justify-between mb-4">
        <div class="flex items-start flex-1">
            <input type="checkbox" 
                   :checked="showFollowUp" 
                   @click="showFollowUp = !showFollowUp" 
                   class="mt-1 mr-3 h-5 w-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500 cursor-pointer"
                   style="accent-color: #2563eb;">
            <div class="flex-1">
                <h3 class="text-lg font-semibold text-gray-800">
                    Follow-Up (Optional)
                </h3>
                <p class="text-sm text-gray-600 mt-1">
                    {{ $helpText ?? 'Set a follow-up date if the patient needs to return for a checkup. If left blank, no follow-up will be created.' }}
                </p>
            </div>
        </div>
        <button 
            type="button" 
            @click="showFollowUp = !showFollowUp"
            class="px-4 py-2 text-sm font-medium text-blue-700 bg-blue-100 rounded-lg hover:bg-blue-200 transition whitespace-nowrap ml-4 flex items-center"
            x-show="showFollowUp"
        >
            <i class="fas fa-minus mr-2"></i>
            <span>Hide Follow-Up</span>
        </button>
        <button 
            type="button" 
            @click="showFollowUp = !showFollowUp"
            class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 transition whitespace-nowrap ml-4 flex items-center"
            x-show="!showFollowUp"
        >
            <i class="fas fa-plus mr-2"></i>
            <span>Add Follow-Up</span>
        </button>
    </div>

    <div x-show="showFollowUp" x-transition class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Follow-Up Days -->
            <div>
                <label for="follow_up_days" class="block text-sm font-medium text-gray-700 mb-1">
                    Follow-Up After (Days)
                    <span class="text-gray-500 font-normal">(Optional)</span>
                </label>
                <select 
                    name="follow_up_days" 
                    id="follow_up_days" 
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                >
                    <option value="">-- No Follow-Up --</option>
                    <option value="3" {{ old('follow_up_days', $followUpDays ?? null) == 3 ? 'selected' : '' }}>3 Days</option>
                    <option value="7" {{ old('follow_up_days', $followUpDays ?? null) == 7 ? 'selected' : '' }}>7 Days (1 Week)</option>
                    <option value="10" {{ old('follow_up_days', $followUpDays ?? null) == 10 ? 'selected' : '' }}>10 Days</option>
                    <option value="14" {{ old('follow_up_days', $followUpDays ?? null) == 14 ? 'selected' : '' }}>14 Days (2 Weeks)</option>
                    <option value="21" {{ old('follow_up_days', $followUpDays ?? null) == 21 ? 'selected' : '' }}>21 Days (3 Weeks)</option>
                    <option value="30" {{ old('follow_up_days', $followUpDays ?? null) == 30 ? 'selected' : '' }}>30 Days (1 Month)</option>
                    <option value="60" {{ old('follow_up_days', $followUpDays ?? null) == 60 ? 'selected' : '' }}>60 Days (2 Months)</option>
                    <option value="90" {{ old('follow_up_days', $followUpDays ?? null) == 90 ? 'selected' : '' }}>90 Days (3 Months)</option>
                </select>
                <p class="text-xs text-gray-500 mt-1">
                    Leave blank if no follow-up is needed. Patient will require a new appointment.
                </p>
                @error('follow_up_days')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Follow-Up Date Display (calculated) -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Follow-Up Date
                </label>
                <div 
                    id="follow_up_date_display" 
                    class="w-full px-4 py-3 border border-gray-300 rounded-md bg-gray-50 text-gray-700 flex items-center transition-all"
                >
                    <span class="text-gray-400">Not set</span>
                </div>
                <p class="text-xs text-gray-500 mt-1">
                    Automatically calculated based on days selected.
                </p>
            </div>
        </div>

        <!-- Follow-Up Instructions -->
        <div>
            <label for="follow_up_instructions" class="block text-sm font-medium text-gray-700 mb-1">
                Follow-Up Instructions
                <span class="text-gray-500 font-normal">(Optional)</span>
            </label>
            <textarea 
                name="follow_up_instructions" 
                id="follow_up_instructions" 
                rows="3" 
                class="w-full px-4 py-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                placeholder="E.g., Come back for wound inspection, check blood pressure, review test results, etc."
            >{{ old('follow_up_instructions', $followUpInstructions ?? '') }}</textarea>
            <p class="text-xs text-gray-500 mt-1">
                Provide specific instructions for the follow-up visit.
            </p>
            @error('follow_up_instructions')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Info Box -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
            <div class="flex items-start">
                <i class="fas fa-info-circle text-blue-500 mr-3 mt-0.5 text-lg"></i>
                <div class="flex-1">
                    <p class="text-sm text-blue-800 font-semibold mb-2">How Follow-Ups Work:</p>
                    <ul class="text-xs text-blue-700 space-y-1.5 ml-1">
                        <li class="flex items-start">
                            <span class="mr-2">•</span>
                            <span><strong>Valid Follow-Up:</strong> If the patient returns within the specified days, they will NOT be charged a consultation fee.</span>
                        </li>
                        <li class="flex items-start">
                            <span class="mr-2">•</span>
                            <span><strong>Expired Follow-Up:</strong> If the patient returns after the specified days, they will be charged the regular consultation fee.</span>
                        </li>
                        <li class="flex items-start">
                            <span class="mr-2">•</span>
                            <span><strong>No Follow-Up:</strong> If you leave this blank, the patient will always require a new paid appointment.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const followUpDaysSelect = document.getElementById('follow_up_days');
        const followUpDateDisplay = document.getElementById('follow_up_date_display');

        if (followUpDaysSelect && followUpDateDisplay) {
            followUpDaysSelect.addEventListener('change', function() {
                const days = parseInt(this.value);
                
                if (days > 0) {
                    const today = new Date();
                    const followUpDate = new Date(today);
                    followUpDate.setDate(today.getDate() + days);
                    
                    const options = { 
                        year: 'numeric', 
                        month: 'long', 
                        day: 'numeric',
                        weekday: 'long'
                    };
                    const formattedDate = followUpDate.toLocaleDateString('en-US', options);
                    
                    // Update with green background and checkmark
                    followUpDateDisplay.className = 'w-full px-4 py-3 border border-green-300 rounded-md bg-green-50 text-green-700 flex items-center transition-all';
                    followUpDateDisplay.innerHTML = `<i class="fas fa-calendar-check text-green-600 mr-2"></i><span class="font-semibold">${formattedDate}</span>`;
                } else {
                    // Reset to default
                    followUpDateDisplay.className = 'w-full px-4 py-3 border border-gray-300 rounded-md bg-gray-50 text-gray-700 flex items-center transition-all';
                    followUpDateDisplay.innerHTML = '<span class="text-gray-400">Not set</span>';
                }
            });

            // Trigger change event if there's an old value
            if (followUpDaysSelect.value) {
                followUpDaysSelect.dispatchEvent(new Event('change'));
            }
        }
    });
</script>
@endpush

