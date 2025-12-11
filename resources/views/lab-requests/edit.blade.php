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
                            <tr class="hover:bg-gray-50">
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
                                                class="px-3 py-1 bg-blue-600 text-white text-xs font-medium rounded hover:bg-blue-700 transition"
                                                title="Edit Test">
                                            <i class="fas fa-edit mr-1"></i>Edit
                                        </button>
                                        <button type="button" 
                                                onclick="removeTest({{ $test->id }})"
                                                class="px-3 py-1 bg-red-600 text-white text-xs font-medium rounded hover:bg-red-700 transition"
                                                title="Remove Test">
                                            <i class="fas fa-times-circle mr-1"></i>Remove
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

// Function to remove test from selection
function removeTest(testId) {
    if (confirm('Are you sure you want to remove this test from the selection?')) {
        const checkbox = document.querySelector(`input[type="checkbox"][value="${testId}"]`);
        if (checkbox) {
            checkbox.checked = false;
            checkbox.dispatchEvent(new Event('change'));
            
            // Reload page to update table
            setTimeout(() => {
                window.location.reload();
            }, 300);
        }
    }
}

// Function to edit test (scroll to test in selection area and highlight it)
function editTest(testId) {
    const checkbox = document.querySelector(`input[type="checkbox"][value="${testId}"]`);
    if (checkbox) {
        // Scroll to the test checkbox
        checkbox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        // Highlight the test label
        const label = checkbox.closest('label');
        if (label) {
            label.style.backgroundColor = '#dbeafe';
            label.style.borderColor = '#3b82f6';
            label.style.borderWidth = '3px';
            
            // Remove highlight after 3 seconds
            setTimeout(() => {
                label.style.backgroundColor = '';
                label.style.borderColor = '';
                label.style.borderWidth = '';
            }, 3000);
        }
        
        // Focus on the checkbox
        checkbox.focus();
    } else {
        alert('Test not found in the selection area.');
    }
}
</script>
@endsection

