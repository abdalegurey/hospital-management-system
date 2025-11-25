<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                <i class="fas fa-bell mr-2"></i>{{ __('Notifications') }}
            </h2>
            <div class="flex gap-2">
                <form method="POST" action="{{ route('notifications.mark-all-as-read') }}" class="inline">
                    @csrf
                    <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                        <i class="fas fa-check-double mr-1"></i>Mark All as Read
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif

            <!-- Filter Tabs -->
            <div class="bg-white rounded-lg shadow-sm mb-6">
                <div class="border-b border-gray-200">
                    <nav class="flex -mb-px" aria-label="Tabs">
                        <a href="{{ route('notifications.index') }}"
                           class="px-6 py-3 border-b-2 font-medium text-sm {{ $filter === 'all' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                            All ({{ $notifications->total() }})
                        </a>
                        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
                           class="px-6 py-3 border-b-2 font-medium text-sm {{ $filter === 'unread' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                            Unread ({{ $unreadCount }})
                        </a>
                        <a href="{{ route('notifications.index', ['filter' => 'read']) }}"
                           class="px-6 py-3 border-b-2 font-medium text-sm {{ $filter === 'read' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                            Read
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Notifications List -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                @if ($notifications->count() > 0)
                    <div class="divide-y divide-gray-200">
                        @foreach ($notifications as $notification)
                            <div class="p-4 hover:bg-gray-50 transition {{ !$notification->is_read ? 'bg-blue-50' : '' }}">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-2">
                                            <!-- Priority Badge -->
                                            @if ($notification->priority === 'urgent')
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                    <i class="fas fa-exclamation-circle"></i> Urgent
                                                </span>
                                            @elseif ($notification->priority === 'high')
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-orange-100 text-orange-800">
                                                    <i class="fas fa-exclamation-triangle"></i> High
                                                </span>
                                            @endif

                                            <!-- Unread Indicator -->
                                            @if (!$notification->is_read)
                                                <span class="w-2 h-2 bg-blue-500 rounded-full"></span>
                                            @endif

                                            <!-- Type Badge -->
                                            @if ($notification->type === 'lab_request_created')
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-purple-100 text-purple-800">
                                                    Lab Request
                                                </span>
                                            @elseif ($notification->type === 'lab_request_paid')
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                    Payment Confirmed
                                                </span>
                                            @elseif ($notification->type === 'lab_result_ready')
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                                    Results Ready
                                                </span>
                                            @elseif ($notification->type === 'prescription' || $notification->type === 'prescription_created' || $notification->type === 'prescription_updated')
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-orange-100 text-orange-800">
                                                    <i class="fas fa-pills mr-1"></i>Prescription
                                                </span>
                                            @elseif ($notification->type === 'surgery_payment' || $notification->type === 'surgery')
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                                    <i class="fas fa-stethoscope mr-1"></i>Surgery
                                                </span>
                                            @elseif ($notification->type === 'payment')
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                    <i class="fas fa-money-bill-wave mr-1"></i>Payment
                                                </span>
                                            @endif
                                        </div>

                                        <h3 class="text-lg font-semibold text-gray-900 mb-1">
                                            {{ $notification->title }}
                                        </h3>
                                        <p class="text-gray-700 mb-2">{{ $notification->message }}</p>

                                        <div class="flex items-center gap-4 text-sm text-gray-500 flex-wrap">
                                            <span><i class="far fa-clock mr-1"></i>{{ $notification->created_at->diffForHumans() }}</span>
                                            
                                            @if ($notification->data && isset($notification->data['patient_name']))
                                                <span><i class="fas fa-user mr-1"></i>{{ $notification->data['patient_name'] }}</span>
                                            @endif
                                            
                                            @if ($notification->data && isset($notification->data['booking_id']))
                                                <span><i class="fas fa-hashtag mr-1"></i>Booking #{{ $notification->data['booking_id'] }}</span>
                                            @elseif ($notification->data && isset($notification->data['lab_request_id']))
                                                <span><i class="fas fa-hashtag mr-1"></i>Request #{{ $notification->data['lab_request_id'] }}</span>
                                            @endif
                                            
                                            @if ($notification->data && isset($notification->data['amount_paid']))
                                                <span><i class="fas fa-dollar-sign mr-1"></i>₹{{ number_format($notification->data['amount_paid'], 2) }}</span>
                                            @elseif ($notification->data && isset($notification->data['paid_amount']))
                                                <span><i class="fas fa-dollar-sign mr-1"></i>₹{{ number_format($notification->data['paid_amount'], 2) }}</span>
                                            @elseif ($notification->data && isset($notification->data['amount']))
                                                <span><i class="fas fa-dollar-sign mr-1"></i>₹{{ number_format($notification->data['amount'], 2) }}</span>
                                            @endif
                                            
                                            @if ($notification->data && isset($notification->data['payment_method']))
                                                <span><i class="fas fa-credit-card mr-1"></i>{{ $notification->data['payment_method'] }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex flex-col items-end gap-2 ml-4">
                                        @if ($notification->action_url)
                                            <a href="{{ $notification->action_url }}"
                                               class="bg-blue-500 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded"
                                               onclick="markAsRead({{ $notification->id }})">
                                                <i class="fas fa-arrow-right mr-1"></i>View
                                            </a>
                                        @endif

                                        <div class="flex gap-2">
                                            @if (!$notification->is_read)
                                                <form method="POST" action="{{ route('notifications.mark-as-read', $notification) }}" class="inline">
                                                    @csrf
                                                    <button type="submit" class="text-blue-600 hover:text-blue-800 text-sm">
                                                        <i class="fas fa-check mr-1"></i>Mark as Read
                                                    </button>
                                                </form>
                                            @endif

                                            <form method="POST" action="{{ route('notifications.destroy', $notification) }}" class="inline"
                                                  onsubmit="return confirm('Are you sure you want to delete this notification?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                                                    <i class="fas fa-trash mr-1"></i>Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Pagination -->
                    <div class="p-4 border-t border-gray-200">
                        {{ $notifications->links() }}
                    </div>
                @else
                    <div class="p-8 text-center text-gray-500">
                        <i class="fas fa-bell-slash text-4xl mb-4"></i>
                        <p class="text-lg">No notifications found</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        function markAsRead(notificationId) {
            fetch(`/notifications/${notificationId}/mark-as-read`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Content-Type': 'application/json',
                },
            }).then(response => {
                if (response.ok) {
                    // Reload the page to update the notification status
                    window.location.reload();
                }
            });
        }
    </script>
</x-app-layout>
