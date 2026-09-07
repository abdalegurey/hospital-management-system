@php
  $navUserRole = strtolower(trim(auth()->user()->role ?? ''));
  $navIsGuard = in_array($navUserRole, ['guard', 'security', 'watchman'], true);
@endphp
<header class="fixed top-0 left-0 z-50 w-full bg-white shadow h-16">
      <div class="relative flex h-16 items-center justify-between gap-3 px-4 md:px-6">
        @if(!$navIsGuard)
        <button type="button"
                id="menu-button"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-gray-700 hover:bg-gray-100 lg:hidden"
                aria-label="Open menu"
                aria-expanded="false"
                aria-controls="app-sidebar">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
          </svg>
        </button>
        @else
        <div class="w-10 shrink-0 lg:hidden" aria-hidden="true"></div>
        @endif
        
        <div class="ml-auto flex items-center gap-3 sm:gap-4">
          <!-- Notifications -->
          <div class="relative notification-bell" x-data="{ open: false }">
            <button @click="open = !open" class="relative text-gray-700 hover:text-gray-900 focus:outline-none">
              <i class="fas fa-bell text-xl"></i>
              @php
                $unreadCount = \Illuminate\Support\Facades\Cache::remember(
                    'nav.unread_count.' . Auth::id() . '.' . strtolower(trim(Auth::user()->role ?? '')),
                    30,
                    fn () => \App\Models\Notification::unreadCountForRole(Auth::id(), Auth::user()->role)
                );
              @endphp
              <span class="notification-badge absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center font-bold {{ $unreadCount > 0 ? '' : 'hidden' }}">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
              </span>
            </button>

            <!-- Notification Dropdown -->
            <div x-show="open" 
                 @click.away="open = false"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 transform scale-95"
                 x-transition:enter-end="opacity-100 transform scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 transform scale-100"
                 x-transition:leave-end="opacity-0 transform scale-95"
                 class="absolute right-0 mt-2 w-80 bg-white rounded-lg shadow-xl border border-gray-200 z-50"
                 style="display: none;">
              
              <div class="p-4 border-b border-gray-200 flex justify-between items-center">
                <h3 class="font-semibold text-gray-800">Notifications</h3>
                <a href="{{ route('notifications.index') }}" class="text-blue-600 hover:text-blue-800 text-sm">
                  View All
                </a>
              </div>

              <div class="max-h-96 overflow-y-auto">
                @php
                  // Filter notifications by role - each role only sees their relevant notifications
                  $recentNotifications = \App\Models\Notification::where('user_id', Auth::id())
                    ->forRole(Auth::user()->role)
                    ->orderBy('created_at', 'desc')
                    ->limit(30)
                    ->get()
                    ->unique(function ($notification) {
                        if ($notification->type === 'lab_request_paid' && isset($notification->data['lab_request_id'])) {
                            return $notification->type . '_' . $notification->data['lab_request_id'];
                        }

                        return $notification->id;
                    })
                    ->take(5)
                    ->values();
                @endphp

                @if($recentNotifications->count() > 0)
                  @foreach($recentNotifications as $notification)
                    @if($notification->action_url)
                      <a href="{{ $notification->action_url }}" class="block p-4 border-b border-gray-100 hover:bg-gray-50 {{ !$notification->is_read ? 'bg-blue-50' : '' }} transition">
                    @else
                      <div class="p-4 border-b border-gray-100 hover:bg-gray-50 {{ !$notification->is_read ? 'bg-blue-50' : '' }}">
                    @endif
                      <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0">
                          @if($notification->type === 'lab_request_created')
                            <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center">
                              <i class="fas fa-vial text-purple-600 text-sm"></i>
                            </div>
                          @elseif($notification->type === 'lab_request_paid')
                            <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                              <i class="fas fa-check-circle text-green-600 text-sm"></i>
                            </div>
                          @elseif($notification->type === 'lab_result_ready')
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                              <i class="fas fa-flask text-blue-600 text-sm"></i>
                            </div>
                          @elseif($notification->type === 'appointment')
                            <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                              <i class="fas fa-calendar-check text-green-600 text-sm"></i>
                            </div>
                          @elseif($notification->type === 'lab_request')
                            <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center">
                              <i class="fas fa-flask text-purple-600 text-sm"></i>
                            </div>
                          @elseif($notification->type === 'lab_result')
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                              <i class="fas fa-file-medical text-blue-600 text-sm"></i>
                            </div>
                          @elseif($notification->type === 'prescription' || $notification->type === 'prescription_created' || $notification->type === 'prescription_updated')
                            <div class="w-8 h-8 bg-orange-100 rounded-full flex items-center justify-center">
                              <i class="fas fa-pills text-orange-600 text-sm"></i>
                            </div>
                          @elseif($notification->type === 'surgery_payment' || $notification->type === 'surgery')
                            <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                              <i class="fas fa-stethoscope text-red-600 text-sm"></i>
                            </div>
                          @elseif($notification->type === 'payment')
                            <div class="w-8 h-8 bg-yellow-100 rounded-full flex items-center justify-center">
                              <i class="fas fa-money-bill-wave text-yellow-600 text-sm"></i>
                            </div>
                          @endif
                        </div>
                        <div class="flex-1 min-w-0">
                          @if(isset($notification->title))
                            <p class="text-sm font-semibold text-gray-800 mb-1">
                              {{ $notification->title }}
                            </p>
                          @endif
                          <p class="text-sm text-gray-800 {{ !$notification->is_read ? 'font-semibold' : '' }}">
                            {{ Str::limit($notification->message, 80) }}
                          </p>
                          <p class="text-xs text-gray-500 mt-1">
                            {{ $notification->created_at->diffForHumans() }}
                          </p>
                        </div>
                      </div>
                    @if($notification->action_url)
                      </a>
                    @else
                      </div>
                    @endif
                  @endforeach
                @else
                  <div class="p-8 text-center text-gray-500">
                    <i class="fas fa-bell-slash text-3xl mb-2"></i>
                    <p class="text-sm">No notifications</p>
                  </div>
                @endif
              </div>

              @if($recentNotifications->count() > 0)
                <div class="p-3 border-t border-gray-200 text-center">
                  <a href="{{ route('notifications.index') }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                    View All Notifications
                  </a>
                </div>
              @endif
            </div>
          </div>

          <!-- Profile -->
          <div>
            <a href="{{ route('profile.edit') }}" class="text-gray-700 hover:text-gray-900">Profile</a>
          </div>
          
          <!-- Logout -->
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-gray-700 hover:text-gray-900">Log Out</button>
          </form>
        </div>
      </div>
    </header>