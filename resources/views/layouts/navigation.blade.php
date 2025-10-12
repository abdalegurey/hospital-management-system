<header class="fixed top-0 left-0 z-50 w-full bg-white shadow md:h-20">
      <div class="relative flex items-center justify-between px-4 py-4 md:px-6">
        <!-- Menu Button (Mobile) -->
        <button id="menu-button" class="text-gray-700 lg:hidden">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
          </svg>
        </button>
        <!-- Profile -->
        <div class="ml-auto">
          <a href="{{ route('profile.edit') }}" class="text-gray-700">Profile</a>
        </div>
        <!-- Logout -->
        <form method="POST" action="{{ route('logout') }}" class="ml-4">
          @csrf
          <button type="submit" class="text-gray-700">Log Out</button>
        </form>
      </div>
    </header>