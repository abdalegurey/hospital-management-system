@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white rounded-lg shadow-lg p-8 mb-8">
            <h1 class="text-4xl font-bold mb-2">🎯 Follow-Up System - Testing Guide</h1>
            <p class="text-blue-100 text-lg">Complete guide to test the OPTIONAL follow-up feature across all doctor actions</p>
        </div>

        <!-- Quick Test Button -->
        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-6 mb-8">
            <div class="flex items-start">
                <i class="fas fa-lightbulb text-yellow-400 text-3xl mr-4 mt-1"></i>
                <div class="flex-1">
                    <h3 class="text-xl font-bold text-yellow-800 mb-2">Quick Test - Lab Request</h3>
                    <p class="text-yellow-700 mb-4">The follow-up feature is already implemented for Lab Requests. Click below to test it:</p>
                    <a href="{{ route('lab-requests.create') }}" class="inline-flex items-center px-6 py-3 bg-yellow-600 text-white rounded-lg font-semibold shadow hover:bg-yellow-700 transition">
                        <i class="fas fa-vial mr-2"></i>Create Lab Request (Test Follow-Up)
                    </a>
                </div>
            </div>
        </div>

        <!-- System Status -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-database text-blue-600 mr-2"></i>
                    Database Status
                </h3>
                <div class="space-y-3">
                    @php
                        $followUpsTableExists = Schema::hasTable('follow_ups');
                        $followUpsCount = $followUpsTableExists ? \App\Models\FollowUp::count() : 0;
                    @endphp
                    <div class="flex items-center justify-between">
                        <span class="text-gray-700">Follow-Ups Table:</span>
                        @if($followUpsTableExists)
                            <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                                <i class="fas fa-check-circle"></i> Created
                            </span>
                        @else
                            <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-semibold">
                                <i class="fas fa-times-circle"></i> Missing
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-700">Total Follow-Ups:</span>
                        <span class="text-2xl font-bold text-blue-600">{{ $followUpsCount }}</span>
                    </div>
                    @if($followUpsTableExists)
                        @php
                            $validCount = \App\Models\FollowUp::valid()->count();
                            $expiredCount = \App\Models\FollowUp::expired()->count();
                            $completedCount = \App\Models\FollowUp::where('status', 'completed')->count();
                        @endphp
                        <div class="pt-3 border-t border-gray-200 space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Valid:</span>
                                <span class="font-semibold text-green-600">{{ $validCount }}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Expired:</span>
                                <span class="font-semibold text-orange-600">{{ $expiredCount }}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Completed:</span>
                                <span class="font-semibold text-gray-600">{{ $completedCount }}</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-check-square text-green-600 mr-2"></i>
                    Implementation Status
                </h3>
                <div class="space-y-2">
                    <div class="flex items-center text-sm">
                        <i class="fas fa-check text-green-600 mr-2"></i>
                        <span class="text-gray-700">FollowUp Model</span>
                    </div>
                    <div class="flex items-center text-sm">
                        <i class="fas fa-check text-green-600 mr-2"></i>
                        <span class="text-gray-700">FollowUpService</span>
                    </div>
                    <div class="flex items-center text-sm">
                        <i class="fas fa-check text-green-600 mr-2"></i>
                        <span class="text-gray-700">Follow-Up Form Component</span>
                    </div>
                    <div class="flex items-center text-sm">
                        <i class="fas fa-check text-green-600 mr-2"></i>
                        <span class="text-gray-700">Lab Request Integration</span>
                    </div>
                    <div class="flex items-center text-sm">
                        <i class="fas fa-hourglass-half text-yellow-600 mr-2"></i>
                        <span class="text-gray-700">Prescription (Pending)</span>
                    </div>
                    <div class="flex items-center text-sm">
                        <i class="fas fa-hourglass-half text-yellow-600 mr-2"></i>
                        <span class="text-gray-700">Surgery (Pending)</span>
                    </div>
                    <div class="flex items-center text-sm">
                        <i class="fas fa-hourglass-half text-yellow-600 mr-2"></i>
                        <span class="text-gray-700">Radiology (Pending)</span>
                    </div>
                    <div class="flex items-center text-sm">
                        <i class="fas fa-hourglass-half text-yellow-600 mr-2"></i>
                        <span class="text-gray-700">Admission (Pending)</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Testing Steps -->
        <div class="bg-white rounded-lg shadow p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                <i class="fas fa-clipboard-list text-blue-600 mr-3"></i>
                Step-by-Step Testing Guide
            </h2>

            <!-- Step 1 -->
            <div class="mb-8 pb-8 border-b border-gray-200">
                <div class="flex items-start">
                    <div class="bg-blue-600 text-white rounded-full w-12 h-12 flex items-center justify-center font-bold text-xl mr-4 flex-shrink-0">1</div>
                    <div class="flex-1">
                        <h3 class="text-xl font-bold text-gray-800 mb-3">Create Lab Request WITH Follow-Up</h3>
                        <div class="bg-blue-50 p-4 rounded-lg mb-3">
                            <p class="text-sm text-gray-700 mb-2"><strong>Action:</strong></p>
                            <ol class="list-decimal list-inside space-y-1 text-sm text-gray-700 ml-2">
                                <li>Go to <a href="{{ route('lab-requests.create') }}" class="text-blue-600 hover:underline font-semibold">Create Lab Request</a></li>
                                <li>Select a patient and tests</li>
                                <li>Scroll down to "Follow-Up (Optional)" section</li>
                                <li>Click "Add Follow-Up" button</li>
                                <li>Select "7 Days (1 Week)" from dropdown</li>
                                <li>Add instructions: "Come back to review results"</li>
                                <li>Click "Send to Reception for Payment"</li>
                            </ol>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg">
                            <p class="text-sm font-semibold text-green-800 mb-2"><i class="fas fa-check-circle mr-1"></i> Expected Result:</p>
                            <ul class="list-disc list-inside space-y-1 text-sm text-green-700 ml-2">
                                <li>Success message includes: "Follow-up set for [date]"</li>
                                <li>Database: New record in <code class="bg-green-200 px-1 rounded">follow_ups</code> table</li>
                                <li>Status: "valid"</li>
                                <li>Follow-up date: Today + 7 days</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 2 -->
            <div class="mb-8 pb-8 border-b border-gray-200">
                <div class="flex items-start">
                    <div class="bg-blue-600 text-white rounded-full w-12 h-12 flex items-center justify-center font-bold text-xl mr-4 flex-shrink-0">2</div>
                    <div class="flex-1">
                        <h3 class="text-xl font-bold text-gray-800 mb-3">Create Lab Request WITHOUT Follow-Up</h3>
                        <div class="bg-blue-50 p-4 rounded-lg mb-3">
                            <p class="text-sm text-gray-700 mb-2"><strong>Action:</strong></p>
                            <ol class="list-decimal list-inside space-y-1 text-sm text-gray-700 ml-2">
                                <li>Go to <a href="{{ route('lab-requests.create') }}" class="text-blue-600 hover:underline font-semibold">Create Lab Request</a></li>
                                <li>Select a patient and tests</li>
                                <li><strong>DO NOT</strong> open the "Follow-Up (Optional)" section</li>
                                <li>Click "Send to Reception for Payment" directly</li>
                            </ol>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg">
                            <p class="text-sm font-semibold text-green-800 mb-2"><i class="fas fa-check-circle mr-1"></i> Expected Result:</p>
                            <ul class="list-disc list-inside space-y-1 text-sm text-green-700 ml-2">
                                <li>Success message: "Lab request created successfully!"</li>
                                <li>Database: NO record in <code class="bg-green-200 px-1 rounded">follow_ups</code> table for this request</li>
                                <li>This patient will require PAID appointment next time</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 3 -->
            <div class="mb-8 pb-8 border-b border-gray-200">
                <div class="flex items-start">
                    <div class="bg-blue-600 text-white rounded-full w-12 h-12 flex items-center justify-center font-bold text-xl mr-4 flex-shrink-0">3</div>
                    <div class="flex-1">
                        <h3 class="text-xl font-bold text-gray-800 mb-3">Check Follow-Up in Database</h3>
                        <div class="bg-blue-50 p-4 rounded-lg mb-3">
                            <p class="text-sm text-gray-700 mb-2"><strong>Action:</strong></p>
                            <ol class="list-decimal list-inside space-y-1 text-sm text-gray-700 ml-2">
                                <li>Open your database tool (phpMyAdmin, TablePlus, etc.)</li>
                                <li>Go to <code class="bg-blue-200 px-1 rounded">follow_ups</code> table</li>
                                <li>Find the record for the lab request you created</li>
                            </ol>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg">
                            <p class="text-sm font-semibold text-green-800 mb-2"><i class="fas fa-check-circle mr-1"></i> Expected Fields:</p>
                            <ul class="list-disc list-inside space-y-1 text-sm text-green-700 ml-2">
                                <li><code class="bg-green-200 px-1 rounded">followupable_type</code>: "App\Models\LabRequest"</li>
                                <li><code class="bg-green-200 px-1 rounded">followupable_id</code>: ID of your lab request</li>
                                <li><code class="bg-green-200 px-1 rounded">follow_up_days</code>: 7</li>
                                <li><code class="bg-green-200 px-1 rounded">status</code>: "valid"</li>
                                <li><code class="bg-green-200 px-1 rounded">follow_up_instructions</code>: Your text</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 4 -->
            <div>
                <div class="flex items-start">
                    <div class="bg-blue-600 text-white rounded-full w-12 h-12 flex items-center justify-center font-bold text-xl mr-4 flex-shrink-0">4</div>
                    <div class="flex-1">
                        <h3 class="text-xl font-bold text-gray-800 mb-3">Test Follow-Up Service Methods</h3>
                        <div class="bg-blue-50 p-4 rounded-lg mb-3">
                            <p class="text-sm text-gray-700 mb-2"><strong>Action (via Tinker):</strong></p>
                            <pre class="bg-gray-800 text-green-400 p-3 rounded text-xs overflow-x-auto">php artisan tinker

// Get a patient ID (replace 1 with actual patient ID)
$patientId = 1;

// Check follow-up status
$service = app(\App\Services\FollowUpService::class);
$status = $service->getFollowUpStatus($patientId);
print_r($status);

// Expected output:
// [
//     'has_follow_up' => true,
//     'status' => 'valid',
//     'action_type' => 'Lab Request',
//     'is_valid' => true,
//     'days_remaining' => 7,
//     ...
// ]</pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Current Follow-Ups List -->
        @if($followUpsTableExists && $followUpsCount > 0)
        <div class="bg-white rounded-lg shadow p-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                <i class="fas fa-list text-purple-600 mr-3"></i>
                Current Follow-Ups in System
            </h2>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Action Type</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Action Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Follow-Up Date</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Days</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach(\App\Models\FollowUp::with(['patient', 'doctor'])->latest()->take(10)->get() as $followUp)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">#{{ $followUp->id }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ $followUp->patient->first_name ?? 'N/A' }} {{ $followUp->patient->last_name ?? '' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                Dr. {{ $followUp->doctor->first_name ?? 'N/A' }} {{ $followUp->doctor->last_name ?? '' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs font-semibold">
                                    {{ $followUp->action_type }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                {{ $followUp->action_date->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 font-semibold">
                                {{ $followUp->follow_up_date->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                <span class="px-2 py-1 bg-purple-100 text-purple-800 rounded font-bold">
                                    {{ $followUp->follow_up_days }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($followUp->status === 'valid')
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">
                                        <i class="fas fa-check-circle"></i> {{ $followUp->getStatusText() }}
                                    </span>
                                @elseif($followUp->status === 'expired')
                                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs font-semibold">
                                        <i class="fas fa-times-circle"></i> {{ $followUp->getStatusText() }}
                                    </span>
                                @else
                                    <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">
                                        {{ ucfirst($followUp->status) }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- API Test Section -->
        <div class="bg-white rounded-lg shadow p-8 mt-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                <i class="fas fa-code text-indigo-600 mr-3"></i>
                Test Follow-Up Status (Live)
            </h2>
            
            <div class="bg-indigo-50 p-6 rounded-lg">
                <label class="block text-sm font-medium text-gray-700 mb-2">Enter Patient ID to Check Follow-Up:</label>
                <div class="flex gap-3">
                    <input 
                        type="number" 
                        id="test_patient_id" 
                        class="flex-1 px-4 py-2 border border-gray-300 rounded-lg"
                        placeholder="e.g., 1"
                    >
                    <button 
                        onclick="checkFollowUpStatus()" 
                        class="px-6 py-2 bg-indigo-600 text-white rounded-lg font-semibold hover:bg-indigo-700 transition"
                    >
                        <i class="fas fa-search mr-2"></i>Check Status
                    </button>
                </div>
                
                <div id="followup_result" class="mt-4 hidden">
                    <!-- Results will be displayed here -->
                </div>
            </div>
        </div>
    </div>
</div>

<script>
async function checkFollowUpStatus() {
    const patientId = document.getElementById('test_patient_id').value;
    const resultDiv = document.getElementById('followup_result');
    
    if (!patientId) {
        alert('Please enter a patient ID');
        return;
    }
    
    resultDiv.classList.remove('hidden');
    resultDiv.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-2xl text-indigo-600"></i><p class="mt-2 text-gray-600">Checking...</p></div>';
    
    try {
        // Call the service directly (you may need to create an API endpoint)
        const response = await fetch(`/api/check-follow-up-status?patient_id=${patientId}`);
        const data = await response.json();
        
        if (data.has_follow_up) {
            const statusColor = data.is_valid ? 'green' : 'red';
            const statusIcon = data.is_valid ? 'check-circle' : 'times-circle';
            
            resultDiv.innerHTML = `
                <div class="bg-white border-2 border-${statusColor}-200 rounded-lg p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="text-lg font-bold text-gray-800">Follow-Up Found!</h4>
                        <span class="px-3 py-1 bg-${statusColor}-100 text-${statusColor}-800 rounded-full text-sm font-semibold">
                            <i class="fas fa-${statusIcon}"></i> ${data.status.toUpperCase()}
                        </span>
                    </div>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Action Type:</span>
                            <span class="font-semibold text-blue-600">${data.action_type}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Action Date:</span>
                            <span class="font-semibold">${new Date(data.action_date).toLocaleDateString()}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Follow-Up Date:</span>
                            <span class="font-semibold">${new Date(data.follow_up_date).toLocaleDateString()}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Days Remaining:</span>
                            <span class="font-semibold text-${statusColor}-600">${data.days_remaining} days</span>
                        </div>
                        ${data.instructions ? `
                        <div class="mt-3 pt-3 border-t border-gray-200">
                            <p class="text-gray-600 mb-1">Instructions:</p>
                            <p class="italic text-gray-800">"${data.instructions}"</p>
                        </div>
                        ` : ''}
                    </div>
                </div>
            `;
        } else {
            resultDiv.innerHTML = `
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-6 text-center">
                    <i class="fas fa-info-circle text-3xl text-gray-400 mb-2"></i>
                    <p class="text-gray-600 font-medium">No follow-up found for this patient.</p>
                    <p class="text-sm text-gray-500 mt-1">Patient will require a paid appointment.</p>
                </div>
            `;
        }
    } catch (error) {
        resultDiv.innerHTML = `
            <div class="bg-red-50 border border-red-200 rounded-lg p-6">
                <p class="text-red-800 font-medium"><i class="fas fa-exclamation-triangle mr-2"></i>Error checking status</p>
                <p class="text-sm text-red-600 mt-1">Make sure the API endpoint is set up: /api/check-follow-up-status</p>
            </div>
        `;
    }
}
</script>
@endsection















