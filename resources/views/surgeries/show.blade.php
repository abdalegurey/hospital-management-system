@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-xl" role="alert" id="success-message" style="animation: slideDown 0.5s ease-out;">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-4 text-green-500 text-2xl"></i>
                    <div class="flex-1">
                        <span class="font-bold text-lg block">{{ session('success') }}</span>
                    </div>
                </div>
            </div>
            <style>
                @keyframes slideDown {
                    from {
                        opacity: 0;
                        transform: translateY(-20px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
            </style>
            <script>
                // Scroll to top immediately to ensure message is visible
                window.scrollTo({ top: 0, behavior: 'smooth' });
                // Highlight the message
                setTimeout(function() {
                    const msg = document.getElementById('success-message');
                    if (msg) {
                        msg.style.transition = 'all 0.3s';
                        msg.style.boxShadow = '0 10px 25px rgba(34, 197, 94, 0.3)';
                    }
                }, 100);
            </script>
        @endif
        @if(session('error'))
            <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded shadow-lg" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500 text-xl"></i>
                    <span class="font-semibold">{{ session('error') }}</span>
                </div>
            </div>
        @endif

        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold">Surgery Details</h1>
            <div class="flex gap-2">
                <a href="{{ route('surgeries.patient-letter-pdf', $surgery) }}" target="_blank" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-user-check mr-2"></i> Patient Letter (With Signatures)
                </a>
                <a href="{{ route('surgeries.receptionist-invoice-pdf', $surgery) }}" target="_blank" class="px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700">
                    <i class="fas fa-receipt mr-2"></i> Receptionist Invoice
                </a>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="grid grid-cols-2 gap-6 mb-6">
                <!-- Patient Info -->
                <div>
                    <h2 class="text-lg font-semibold mb-4">Patient Information</h2>
                    <p class="text-gray-600"><strong>Name:</strong> {{ $surgery->patient->first_name }} {{ $surgery->patient->last_name }}</p>
                    <p class="text-gray-600"><strong>Patient ID:</strong> {{ $surgery->patient->id }}</p>
                    <p class="text-gray-600"><strong>Email:</strong> {{ $surgery->patient->email }}</p>
                    <p class="text-gray-600"><strong>Phone:</strong> {{ $surgery->patient->phone }}</p>
                </div>

                <!-- Surgery Info -->
                <div>
                    <h2 class="text-lg font-semibold mb-4">Surgery Information</h2>
                    <p class="text-gray-600"><strong>Surgery Type:</strong> {{ $surgery->surgery_type }}</p>
                    <p class="text-gray-600"><strong>Scheduled Date:</strong> {{ $surgery->scheduled_date ? $surgery->scheduled_date->format('M d, Y H:i') : ($surgery->surgery_date ? $surgery->surgery_date->format('M d, Y') : 'Not scheduled') }}</p>
                    <p class="text-gray-600"><strong>Doctor:</strong> Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}</p>
                    <p class="text-gray-600"><strong>Status:</strong> 
                        <span class="px-2 py-1 rounded-full text-xs font-medium
                            @if($surgery->status === 'Scheduled') bg-blue-100 text-blue-800
                            @elseif($surgery->status === 'In Progress') bg-orange-100 text-orange-800
                            @elseif($surgery->status === 'Completed') bg-green-100 text-green-800
                            @elseif($surgery->status === 'cancelled' || $surgery->status === 'Cancelled') bg-red-100 text-red-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ ucfirst(str_replace('_', ' ', $surgery->status)) }}
                        </span>
                    </p>
                </div>
            </div>

            <!-- Surgery Description -->
            @if($surgery->description)
                <div class="mb-6">
                    <h3 class="text-lg font-semibold mb-2">Description</h3>
                    <p class="text-gray-600">{{ $surgery->description }}</p>
                </div>
            @endif

            <!-- Pre-Op Notes -->
            @if($surgery->pre_op_notes)
                <div class="mb-6">
                    <h3 class="text-lg font-semibold mb-2">Pre-Operative Notes</h3>
                    <p class="text-gray-600">{{ $surgery->pre_op_notes }}</p>
                </div>
            @endif

            <!-- Cancellation Details (Read-only for Doctor) -->
            @if($surgery->status === 'cancelled' || $surgery->status === 'Cancelled')
                <div class="bg-red-50 border-l-4 border-red-500 p-6 rounded-lg mb-6">
                    <div class="flex items-start">
                        <i class="fas fa-ban text-3xl text-red-600 mr-4 mt-1"></i>
                        <div class="flex-1">
                            <h3 class="font-bold text-lg text-red-900 mb-3">⚠️ Request Cancelled</h3>
                            <div class="space-y-2 text-sm">
                                @if($surgery->cancelledBy)
                                    <p class="text-red-800">
                                        <strong><i class="fas fa-user-times mr-2"></i>Cancelled by:</strong> 
                                        {{ $surgery->cancelledBy->name }} (Receptionist)
                                    </p>
                                @endif
                                @if($surgery->cancelled_at)
                                    <p class="text-red-800">
                                        <strong><i class="fas fa-calendar-times mr-2"></i>Cancelled on:</strong> 
                                        {{ $surgery->cancelled_at->format('M d, Y h:i A') }}
                                    </p>
                                @endif
                                @if($surgery->cancellation_reason)
                                    <div class="mt-3 p-3 bg-white rounded border border-red-200">
                                        <p class="text-red-900 font-semibold mb-1">
                                            <i class="fas fa-comment-alt mr-2"></i>Cancellation Reason:
                                        </p>
                                        <p class="text-red-800">{{ $surgery->cancellation_reason }}</p>
                                    </div>
                                @endif
                                @if(auth()->user()->role === 'Doctor')
                                    <p class="text-red-600 text-xs mt-3 italic">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        This request was cancelled by a Receptionist. You cannot edit or reverse this cancellation.
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Payment Information Section -->
            @if(in_array(auth()->user()->role, ['Receptionist', 'Admin', 'Accountant']))
                @php
                    $finalAmount = $surgery->final_amount ?? (($surgery->surgery_cost ?? $surgery->price ?? 0) - ($surgery->discount ?? 0));
                    $amountPaid = $surgery->amount_paid ?? 0;
                    $remainingBalance = max(0, $finalAmount - $amountPaid);
                    $paymentStatus = strtolower($surgery->payment_status ?? 'pending');
                @endphp
                <div class="bg-white rounded-lg shadow p-6 mb-6 border {{ $paymentStatus === 'paid' ? 'border-green-300' : ($paymentStatus === 'partially_paid' ? 'border-yellow-300' : 'border-gray-300') }}">
                    <h3 class="text-lg font-semibold mb-4 text-gray-800">
                        <i class="fas fa-dollar-sign text-green-600 mr-2"></i>
                        Payment Information
                    </h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
                        <div>
                            <div class="text-sm text-gray-600">Total Amount</div>
                            <div class="text-lg font-semibold text-gray-800">${{ number_format($finalAmount, 2) }}</div>
                        </div>
                        <div>
                            <div class="text-sm text-gray-600">Amount Paid</div>
                            <div class="text-lg font-semibold {{ $amountPaid > 0 ? 'text-green-600' : 'text-gray-500' }}">${{ number_format($amountPaid, 2) }}</div>
                        </div>
                        <div>
                            <div class="text-sm text-gray-600">Balance</div>
                            <div class="text-lg font-semibold {{ $remainingBalance > 0 ? 'text-red-600' : 'text-green-600' }}">${{ number_format($remainingBalance, 2) }}</div>
                        </div>
                        <div>
                            <div class="text-sm text-gray-600">Status</div>
                            <div class="text-lg font-semibold {{ $paymentStatus === 'paid' ? 'text-green-600' : ($paymentStatus === 'partially_paid' ? 'text-yellow-600' : 'text-red-600') }}">
                                {{ ucfirst(str_replace('_', ' ', $paymentStatus)) }}
                            </div>
                        </div>
                    </div>
                    @if($surgery->paymentReceivedBy)
                    <div class="text-xs text-gray-500 mb-3">
                        <i class="fas fa-user mr-1"></i>Collected by: {{ $surgery->paymentReceivedBy->name }} 
                        @if($surgery->payment_date)
                            on {{ $surgery->payment_date->format('M d, Y h:i A') }}
                        @endif
                    </div>
                    @endif
                    @if(in_array(auth()->user()->role, ['Receptionist', 'Admin']) && ($amountPaid > 0 || $paymentStatus === 'partially_paid'))
                    <div class="mt-4 pt-4 border-t">
                        <a href="{{ route('payments.edit-surgery', $surgery) }}" 
                           class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-semibold inline-block">
                            <i class="fas fa-edit mr-1"></i>Edit Payment
                        </a>
                    </div>
                    @endif
                </div>
            @endif

            <!-- Action Buttons -->
            <div class="mt-8 flex gap-2 mb-6">
                @can('is_surgery_staff')
                    @if(auth()->user()->role === 'Receptionist' && $surgery->canBeCancelled())
                        <button onclick="openCancelModal({{ $surgery->id }}, 'surgery')" 
                                class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg shadow-lg transition">
                            <i class="fas fa-times-circle mr-2"></i>Cancel Surgery Request
                        </button>
                    @endif
                    @if($surgery->status !== 'Completed' && $surgery->status !== 'cancelled' && $surgery->status !== 'Cancelled')
                        <form method="POST" action="{{ route('surgeries.status', $surgery) }}" class="inline">
                            @csrf
                            <input type="hidden" name="status" value="@if($surgery->status === 'Scheduled') In Progress @else Completed @endif">
                            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                                @if($surgery->status === 'Scheduled')
                                    Mark as In Progress
                                @else
                                    Mark as Completed
                                @endif
                            </button>
                        </form>
                    @endif
                    
                    <button class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700" data-toggle-form="upload-form">
                        Upload Surgery File
                    </button>
                @endcan
            </div>

            <!-- Upload Files Form -->
            @can('is_surgery_staff')
                <div id="upload-form" class="hidden bg-gray-50 p-4 rounded-lg mb-6">
                    <h3 class="text-lg font-semibold mb-4">Upload Surgery File</h3>
                    <form method="POST" action="{{ route('surgeries.uploadFile', $surgery) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">File Type</label>
                            <select name="file_type" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                                <option value="">-- Select File Type --</option>
                                <option value="report">Report</option>
                                <option value="image">Image</option>
                                <option value="video">Video</option>
                                <option value="document">Document</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">File</label>
                            <input type="file" name="file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.mp4,.avi">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                            <textarea name="description" rows="2" placeholder="Describe the file..."></textarea>
                        </div>

                        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                            Upload File
                        </button>
                    </form>
                </div>
            @endcan

            <!-- Uploaded Files -->
            @if($surgery->files && $surgery->files->count() > 0)
                <div class="mt-6">
                    <h3 class="text-lg font-semibold mb-4">Uploaded Files</h3>
                    <div class="space-y-2">
                        @foreach($surgery->files as $file)
                            <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                                <div>
                                    <p class="font-medium">{{ $file->file_name }}</p>
                                    <p class="text-sm text-gray-600">{{ ucfirst($file->file_type) }} - {{ $file->created_at->format('M d, Y') }}</p>
                                </div>
                                <div class="flex gap-2">
                                    <a href="{{ $file->file_url }}" class="text-blue-600 hover:text-blue-900" download>Download</a>
                                    @can('is_surgery_staff')
                                        <form method="POST" action="{{ route('surgeries.deleteFile', $file) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900" onclick="return confirm('Delete this file?')">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('[data-toggle-form]').forEach(btn => {
        btn.addEventListener('click', function() {
            const formId = this.getAttribute('data-toggle-form');
            const form = document.getElementById(formId);
            form.classList.toggle('hidden');
        });
    });

    // Cancel Modal Functions
    function openCancelModal(requestId, requestType) {
        document.getElementById('cancelRequestId').value = requestId;
        document.getElementById('cancelRequestType').value = requestType;
        const form = document.getElementById('cancelForm');
        
        if (requestType === 'lab-request') {
            form.action = "{{ url('/lab-requests') }}/" + requestId + "/cancel";
        } else if (requestType === 'surgery') {
            form.action = "{{ url('/surgeries') }}/" + requestId + "/cancel";
        }
        
        document.getElementById('cancelModal').classList.remove('hidden');
    }

    function closeCancelModal() {
        document.getElementById('cancelModal').classList.add('hidden');
        document.getElementById('cancelForm').reset();
    }

    window.onclick = function(event) {
        const cancelModal = document.getElementById('cancelModal');
        if (event.target === cancelModal) {
            closeCancelModal();
        }
    }
</script>

<!-- Cancel Request Modal -->
<div id="cancelModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-red-900">⚠️ Cancel Surgery Request</h3>
                <button onclick="closeCancelModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="cancelForm" method="POST" action="" class="space-y-4">
                @csrf
                <input type="hidden" id="cancelRequestId" name="request_id">
                <input type="hidden" id="cancelRequestType" name="request_type">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Cancellation Reason <span class="text-red-500">*</span>
                    </label>
                    <textarea name="cancellation_reason" 
                              rows="4" 
                              required
                              minlength="10"
                              maxlength="1000"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500"
                              placeholder="Please provide a detailed reason for cancellation (minimum 10 characters)..."></textarea>
                    <p class="mt-1 text-xs text-gray-500">Minimum 10 characters required</p>
                </div>
                
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-3 mb-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-yellow-700">
                                <strong>Warning:</strong> This action cannot be undone. The surgery will be marked as cancelled.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" 
                            onclick="closeCancelModal()" 
                            class="flex-1 bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </button>
                    <button type="submit" 
                            class="flex-1 bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">
                        <i class="fas fa-ban mr-2"></i>Confirm Cancellation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

















