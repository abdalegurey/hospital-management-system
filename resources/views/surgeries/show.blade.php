@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold">Surgery Details</h1>
            <div class="flex gap-2">
                <a href="{{ route('surgeries.letter-print', $surgery) }}" target="_blank" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">
                    <i class="fas fa-file-alt mr-2"></i>Print Letter
                </a>
                <a href="{{ route('surgeries.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Surgeries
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
                    <p class="text-gray-600"><strong>Scheduled Date:</strong> {{ $surgery->scheduled_date->format('M d, Y H:i') }}</p>
                    <p class="text-gray-600"><strong>Doctor:</strong> Dr. {{ $surgery->doctor->first_name }} {{ $surgery->doctor->last_name }}</p>
                    <p class="text-gray-600"><strong>Status:</strong> 
                        <span class="px-2 py-1 rounded-full text-xs font-medium
                            @if($surgery->status === 'Scheduled') bg-blue-100 text-blue-800
                            @elseif($surgery->status === 'In Progress') bg-orange-100 text-orange-800
                            @elseif($surgery->status === 'Completed') bg-green-100 text-green-800
                            @elseif($surgery->status === 'Cancelled') bg-red-100 text-red-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ $surgery->status }}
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

            <!-- Action Buttons -->
            <div class="mt-8 flex gap-2 mb-6">
                @can('is_surgery_staff')
                    @if($surgery->status !== 'Completed' && $surgery->status !== 'Cancelled')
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
</script>
@endsection

















