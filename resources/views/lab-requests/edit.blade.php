@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">🔬 Edit Lab Request #{{ $labRequest->id }}</h1>
            <p class="text-gray-600 mt-2">Modify tests and update lab request details</p>
            <p class="text-sm text-yellow-600 mt-1">
                <i class="fas fa-exclamation-triangle"></i> Note: You can only edit requests that haven't been paid yet.
            </p>
        </div>

        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded mb-6">
                <h3 class="font-bold">Please fix the following errors:</h3>
                <ul class="list-disc list-inside mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('lab-requests.update', $labRequest) }}" id="lab-request-form">
            @csrf
            @method('PUT')
            
            <!-- Patient Selection -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h2 class="text-xl font-bold mb-4 text-blue-600">Patient Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Select Patient <span class="text-red-500">*</span></label>
                        <select name="patient_id" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Select Patient --</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" @selected(old('patient_id', $labRequest->patient_id) == $patient->id)>
                                    {{ $patient->first_name }} {{ $patient->last_name }} (ID: {{ $patient->id }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Requested Date</label>
                        <input type="text" value="{{ $labRequest->requested_at->format('M d, Y h:i A') }}" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg bg-gray-100" 
                               readonly>
                    </div>
                </div>

                <!-- Appointment Linking (Optional) -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Appointment (Optional)</label>
                        <select name="appointment_id"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('appointment_id') border-red-500 @enderror">
                            <option value="">-- No Appointment --</option>
                            @foreach(($appointments ?? collect()) as $appt)
                                <option value="{{ $appt->id }}" @selected(old('appointment_id', $labRequest->appointment_id) == $appt->id)>
                                    #{{ $appt->id }}
                                    @if(!empty($appt->appointment_date))
                                        - {{ \Illuminate\Support\Carbon::parse($appt->appointment_date)->format('M d, Y') }}
                                    @endif
                                    @if($appt->doctor)
                                        - Dr. {{ $appt->doctor->first_name }} {{ $appt->doctor->last_name }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @error('appointment_id')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    @if(auth()->user()->role === 'transplant_hear_doctor')
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Transplant Appointment (Optional)</label>
                        <select name="transplant_appointment_id"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 @error('transplant_appointment_id') border-red-500 @enderror">
                            <option value="">-- No Transplant Appointment --</option>
                            @foreach(($transplantAppointments ?? collect()) as $tx)
                                <option value="{{ $tx->id }}" @selected(old('transplant_appointment_id', $labRequest->transplant_appointment_id) == $tx->id)>
                                    Appointment #{{ $tx->id }}
                                    @if($tx->patient)
                                        - {{ $tx->patient->first_name }} {{ $tx->patient->last_name }}
                                    @endif
                                    @if(!empty($tx->appointment_date))
                                        - {{ \Illuminate\Support\Carbon::parse($tx->appointment_date)->format('M d, Y') }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @error('transplant_appointment_id')
                            <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-1">
                            If you select a transplant appointment, it will override the patient and normal appointment.
                        </p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Currently Selected Tests Table -->
            @php
                $selectedTests = old('selected_tests', $labRequest->selected_tests ?? []);
                $selectedTestObjects = \App\Models\LabTestManagement::whereIn('id', $selectedTests)->get();
            @endphp
            
            @if($selectedTestObjects->count() > 0)
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-bold text-blue-600">Currently Selected Tests</h2>
                    <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full font-semibold">
                        {{ $selectedTestObjects->count() }} Test(s)
                    </span>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">#</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Test Name</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Category</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Price</th>
                                <th class="px-6 py-3 text-center text-xs font-bold text-gray-700 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($selectedTestObjects as $index => $test)
                            <tr class="hover:bg-gray-50 transition-colors" data-test-id="{{ $test->id }}">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">{{ $test->test_name }}</div>
                                    @if($test->code)
                                        <div class="text-xs text-gray-500">Code: {{ $test->code }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-purple-100 text-purple-800">
                                        {{ $test->category ?? 'General' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    ${{ number_format($test->price, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button type="button" 
                                                onclick="editTest({{ $test->id }})"
                                                class="px-3 py-1 bg-blue-600 text-white text-xs font-medium rounded hover:bg-blue-700 transition shadow-sm"
                                                title="Edit Test - Scroll to test in selection">
                                            <i class="fas fa-edit mr-1"></i>Edit
                                        </button>
                                        <button type="button" 
                                                onclick="deleteTest({{ $test->id }}, '{{ addslashes($test->test_name) }}')"
                                                class="px-3 py-1 bg-red-600 text-white text-xs font-medium rounded hover:bg-red-700 transition shadow-sm"
                                                title="Delete Test from Selection">
                                            <i class="fas fa-trash mr-1"></i>Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            <!-- Test Selection -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-bold text-blue-600">Select Laboratory Tests <span class="text-red-500">*</span></h2>
                    <div class="relative">
                        <input type="text" 
                               id="test-search" 
                               placeholder="Search tests..." 
                               class="px-4 py-2 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 w-64">
                        <i class="fas fa-search absolute right-3 top-3 text-gray-400"></i>
                    </div>
                </div>
                
                <div id="no-results" class="hidden text-center py-8 text-gray-500">
                    <i class="fas fa-search text-4xl mb-2"></i>
                    <p class="font-medium">No tests found matching your search</p>
                </div>
                
                @foreach($tests as $category => $categoryTests)
                    <div class="mb-6 border-2 border-gray-200 rounded-lg p-4">
                        <h3 class="font-bold text-lg bg-gradient-to-r from-purple-500 to-purple-600 text-white px-4 py-2 rounded mb-3">
                            {{ $category }}
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach($categoryTests as $test)
                                <label class="flex items-center p-3 border-2 border-gray-300 rounded-lg hover:bg-blue-50 hover:border-blue-500 cursor-pointer transition">
                                    <input type="checkbox" name="selected_tests[]" value="{{ $test->id }}" 
                                           data-price="{{ $test->price }}"
                                           data-name="{{ $test->test_name }}"
                                           data-category="{{ $test->category ?? 'General' }}"
                                           data-code="{{ $test->code ?? '' }}"
                                           class="h-5 w-5 text-blue-600 test-checkbox rounded focus:ring-2 focus:ring-blue-500"
                                           @checked(in_array($test->id, $selectedTests))>
                                    <span class="ml-3 flex-1">
                                        <span class="font-medium text-gray-900 block">{{ $test->test_name }}</span>
                                        <!-- <span class="text-green-600 font-bold text-lg">${{ number_format($test->price, 2) }}</span> -->
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                @error('selected_tests')
                    <p class="text-red-500 text-sm mt-2">{{ $message }}</p>
                @enderror
            </div>

            <!-- Clinical Notes & Summary -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-700 mb-2">Clinical Notes / Reason for Tests</label>
                    <textarea name="doctor_notes" rows="4" 
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                              placeholder="Enter clinical reason for requesting these tests...">{{ old('doctor_notes', $labRequest->doctor_notes) }}</textarea>
                </div>
                
                <!-- Summary Box -->
                <div class="bg-gradient-to-r from-blue-50 to-purple-50 border-2 border-blue-300 rounded-lg p-6">
                    <h3 class="font-bold text-lg mb-4 text-blue-800">Request Summary</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-gray-700">Selected Tests: <span id="test-count" class="font-bold text-blue-600 text-xl">0</span></p>
                            <div id="test-list" class="mt-2 text-sm text-gray-600"></div>
                        </div>
                        <!-- <div class="text-right">
                            <p class="text-gray-700 mb-2">Total Amount:</p>
                            <p class="text-4xl font-bold text-green-600">$<span id="total-amount">0.00</span></p>
                        </div> -->
                    </div>
                </div>
            </div>

            <!-- Follow-Up Section (OPTIONAL - Only for Doctors) -->
            @if(in_array(auth()->user()->role, ['Doctor', 'transplant_hear_doctor'], true))
                @php
                    $hasFollowUp = $labRequest->followUp && $labRequest->followUp->follow_up_days;
                    $followUpDays = old('follow_up_days', $labRequest->followUp ? $labRequest->followUp->follow_up_days : null);
                    $followUpInstructions = old('follow_up_instructions', $labRequest->followUp ? $labRequest->followUp->instructions : '');
                @endphp
                @include('components.follow-up-form', [
                    'showByDefault' => $hasFollowUp ? true : false,
                    'helpText' => 'If the patient needs to return to review lab results, specify the number of days. Free consultation within the period.',
                    'followUpDays' => $followUpDays,
                    'followUpInstructions' => $followUpInstructions,
                ])
            @endif

            <!-- Action Buttons -->
            <div class="flex gap-3">
                <button type="submit" class="bg-green-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-green-700 transition">
                    <i class="fas fa-save mr-2"></i>Update Lab Request
                </button>
                <a href="{{ route('lab-requests.my-requests') }}" class="bg-gray-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-gray-700 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('.test-checkbox');
    const testCountEl = document.getElementById('test-count');
    const totalAmountEl = document.getElementById('total-amount');
    const testListEl = document.getElementById('test-list');
    const searchInput = document.getElementById('test-search');
    const noResultsEl = document.getElementById('no-results');

    function updateSummary() {
        let count = 0;
        let total = 0;
        let tests = [];

        checkboxes.forEach(checkbox => {
            if (checkbox.checked) {
                count++;
                total += parseFloat(checkbox.dataset.price);
                tests.push(checkbox.dataset.name);
            }
        });

        testCountEl.textContent = count;
        if (totalAmountEl) {
            totalAmountEl.textContent = total.toFixed(2);
        }
        
        if (tests.length > 0) {
            testListEl.innerHTML = tests.map(test => `• ${test}`).join('<br>');
        } else {
            testListEl.innerHTML = '<em class="text-gray-400">No tests selected</em>';
        }
    }

    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateSummary);
    });

    // Search functionality
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const categories = document.querySelectorAll('.mb-6.border-2');
            let visibleTests = 0;

            categories.forEach(category => {
                const testLabels = category.querySelectorAll('label');
                let categoryHasVisible = false;

                testLabels.forEach(label => {
                    const testNameEl = label.querySelector('.font-medium');
                    if (!testNameEl) return;
                    
                    const testName = testNameEl.textContent.toLowerCase();
                    
                    // Check if test name matches search
                    if (testName.includes(searchTerm)) {
                        label.style.display = '';
                        categoryHasVisible = true;
                        visibleTests++;
                    } else {
                        label.style.display = 'none';
                    }
                });

                // Show/hide entire category
                if (categoryHasVisible || searchTerm === '') {
                    category.style.display = '';
                } else {
                    category.style.display = 'none';
                }
            });

            // Show/hide no results message
            if (visibleTests === 0 && searchTerm !== '') {
                noResultsEl.classList.remove('hidden');
            } else {
                noResultsEl.classList.add('hidden');
            }
        });
    }

    // Initial calculation
    updateSummary();
});

// Function to delete test from selection
function deleteTest(testId, testName) {
    const confirmMessage = `Are you sure you want to delete "${testName}" from the selection?\n\nThis will remove the test from the lab request. This action cannot be undone.`;
    
    if (confirm(confirmMessage)) {
        const checkbox = document.querySelector(`input[type="checkbox"][value="${testId}"]`);
        if (checkbox) {
            // Uncheck the checkbox
            checkbox.checked = false;
            checkbox.dispatchEvent(new Event('change'));
            
            // Find and remove the table row
            const testRow = document.querySelector(`tr[data-test-id="${testId}"]`);
            if (testRow) {
                // Add fade-out animation
                testRow.style.transition = 'opacity 0.3s ease-out, transform 0.3s ease-out';
                testRow.style.opacity = '0';
                testRow.style.transform = 'translateX(-20px)';
                
                // Remove row after animation
                setTimeout(() => {
                    testRow.remove();
                    updateSummary();
                    
                    // Show success message
                    showNotification(`Test "${testName}" has been removed from the selection.`, 'success');
                    
                    // Reload page to sync with backend
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                }, 300);
            } else {
                // If row not found, just update and reload
                updateSummary();
                showNotification(`Test "${testName}" has been removed from the selection.`, 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 300);
            }
        } else {
            alert('Test checkbox not found. Please refresh the page and try again.');
        }
    }
}

// Function to show notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 ${
        type === 'success' ? 'bg-green-500 text-white' : 
        type === 'error' ? 'bg-red-500 text-white' : 
        'bg-blue-500 text-white'
    }`;
    notification.innerHTML = `
        <div class="flex items-center gap-2">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    document.body.appendChild(notification);
    
    // Remove after 3 seconds
    setTimeout(() => {
        notification.style.transition = 'opacity 0.3s';
        notification.style.opacity = '0';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Function to remove test from selection (kept for backward compatibility)
function removeTest(testId) {
    const checkbox = document.querySelector(`input[type="checkbox"][value="${testId}"]`);
    const testName = checkbox ? checkbox.dataset.name || 'Test' : 'Test';
    deleteTest(testId, testName);
}

// Function to edit test (scroll to test in selection area and highlight it)
function editTest(testId) {
    const checkbox = document.querySelector(`input[type="checkbox"][value="${testId}"]`);
    if (checkbox) {
        // Scroll to the test checkbox smoothly
        checkbox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        // Highlight the test label with animation
        const label = checkbox.closest('label');
        if (label) {
            // Add highlight styles
            label.style.transition = 'all 0.3s ease';
            label.style.backgroundColor = '#dbeafe';
            label.style.borderColor = '#3b82f6';
            label.style.borderWidth = '3px';
            label.style.boxShadow = '0 0 10px rgba(59, 130, 246, 0.5)';
            
            // Pulse animation
            let pulseCount = 0;
            const pulseInterval = setInterval(() => {
                if (pulseCount < 2) {
                    label.style.transform = 'scale(1.02)';
                    setTimeout(() => {
                        label.style.transform = 'scale(1)';
                    }, 200);
                    pulseCount++;
                } else {
                    clearInterval(pulseInterval);
                }
            }, 400);
            
            // Remove highlight after 3 seconds
            setTimeout(() => {
                label.style.transition = 'all 0.5s ease';
                label.style.backgroundColor = '';
                label.style.borderColor = '';
                label.style.borderWidth = '';
                label.style.boxShadow = '';
                label.style.transform = '';
            }, 3000);
        }
        
        // Focus on the checkbox
        checkbox.focus();
        
        // Show notification
        const testName = checkbox.dataset.name || 'Test';
        showNotification(`Editing: ${testName} - Scroll to test in selection area`, 'info');
    } else {
        showNotification('Test not found in the selection area.', 'error');
    }
}
</script>
@endsection

