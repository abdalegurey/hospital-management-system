<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Notifications') }}
            </h2>
            @if($unreadCount > 0)
                <form action="{{ route('notifications.mark-all-read') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                        <i class="fas fa-check-double mr-1"></i>Mark All as Read
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Filter Tabs -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex space-x-4">
                        <a href="{{ route('notifications.index', ['filter' => 'all']) }}" 
                           class="px-4 py-2 rounded {{ $filter === 'all' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                            All ({{ $notifications->total() }})
                        </a>
                        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" 
                           class="px-4 py-2 rounded {{ $filter === 'unread' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                            Unread ({{ $unreadCount }})
                        </a>
                        <a href="{{ route('notifications.index', ['filter' => 'read']) }}" 
                           class="px-4 py-2 rounded {{ $filter === 'read' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                            Read
                        </a>
                    </div>
                </div>
            </div>

            <!-- Notifications List -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if($notifications->count() > 0)
                        <div class="space-y-4">
                            @foreach($notifications as $notification)
                                <div class="border rounded-lg p-4 {{ $notification->status === 'unread' ? 'bg-blue-50 border-blue-300' : 'bg-white border-gray-200' }}">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <!-- Notification Icon -->
                                            <div class="flex items-start space-x-3">
                                                <div class="flex-shrink-0">
                                                    @if($notification->type === 'appointment')
                                                        <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                                                            <i class="fas fa-calendar-check text-green-600"></i>
                                                        </div>
                                                    @elseif($notification->type === 'lab_request')
                                                        <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center">
                                                            <i class="fas fa-flask text-purple-600"></i>
                                                        </div>
                                                    @elseif($notification->type === 'lab_result')
                                                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                                            <i class="fas fa-file-medical text-blue-600"></i>
                                                        </div>
                                                    @elseif($notification->type === 'prescription')
                                                        <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center">
                                                            <i class="fas fa-pills text-orange-600"></i>
                                                        </div>
                                                    @else
                                                        <div class="w-10 h-10 bg-gray-100 rounded-full flex items-center justify-center">
                                                            <i class="fas fa-bell text-gray-600"></i>
                                                        </div>
                                                    @endif
                                                </div>
                                                
                                                <div class="flex-1">
                                                    <!-- Message -->
                                                    <p class="text-gray-800 {{ $notification->status === 'unread' ? 'font-semibold' : '' }}">
                                                        {{ $notification->message }}
                                                    </p>
                                                    
                                                    <!-- Timestamp -->
                                                    <p class="text-sm text-gray-500 mt-1">
                                                        <i class="fas fa-clock mr-1"></i>{{ $notification->created_at->diffForHumans() }}
                                                    </p>

                                                    <!-- Action Links -->
                                                    @if($notification->data)
                                                        <div class="mt-2 flex space-x-3">
                                                            @if($notification->type === 'appointment' && isset($notification->data['appointment_id']))
                                                                <a href="{{ route('appointments.show', $notification->data['appointment_id']) }}" 
                                                                   class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                                                    <i class="fas fa-eye mr-1"></i>View Appointment
                                                                </a>
                                                            @elseif($notification->type === 'lab_request' && isset($notification->data['lab_request_id']))
                                                                <a href="{{ route('lab-requests.show', $notification->data['lab_request_id']) }}" 
                                                                   class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                                                    <i class="fas fa-eye mr-1"></i>View Lab Request
                                                                </a>
                                                            @elseif($notification->type === 'lab_result' && isset($notification->data['lab_request_id']))
                                                                <a href="{{ route('lab-requests.show', $notification->data['lab_request_id']) }}" 
                                                                   class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                                                    <i class="fas fa-eye mr-1"></i>View Results
                                                                </a>
                                                            @elseif($notification->type === 'prescription' && isset($notification->data['prescription_id']))
                                                                <a href="{{ route('prescriptions.show', $notification->data['prescription_id']) }}" 
                                                                   class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                                                    <i class="fas fa-eye mr-1"></i>View Prescription
                                                                </a>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Actions -->
                                        <div class="flex items-center space-x-2 ml-4">
                                            @if($notification->status === 'unread')
                                                <form action="{{ route('notifications.mark-read', $notification) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" 
                                                            class="text-blue-600 hover:text-blue-800"
                                                            title="Mark as read">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </form>
                                            @endif
                                            
                                            <form action="{{ route('notifications.destroy', $notification) }}" method="POST" 
                                                  onsubmit="return confirm('Are you sure you want to delete this notification?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" 
                                                        class="text-red-600 hover:text-red-800"
                                                        title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Pagination -->
                        <div class="mt-6">
                            {{ $notifications->links() }}
                        </div>
                    @else
                        <div class="text-center py-12">
                            <i class="fas fa-bell-slash text-gray-400 text-6xl mb-4"></i>
                            <p class="text-gray-500 text-lg">No notifications found</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>




