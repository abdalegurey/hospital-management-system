<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <title>{{ $OtherServices ?? 'Hospital  Management System' }}</title>

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.bunny.net">
  <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
 

  <!-- Alpine.js -->
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

  
  <!-- Scripts -->
 <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{asset('assets/css/fontawesome.css')}}" />
    <link rel="stylesheet" href="{{asset('assets/css/style.css')}}" /> 
    <script src="{{asset('assets/js/script.js')}}"></script>
    <script src="{{asset('assets/js/all.min.js')}}"></script> 
    @vite('resources/css/app.css')

      <!-- Scripts -->
  @vite(['resources/css/app.css', 'resources/js/app.js'])

  
  <style>
    :root {
      font-family: 'Source Sans Pro';
    }
    main#dashboard-main::-webkit-scrollbar {
      width: 8px;
      height: 8px;
    }
    main#dashboard-main::-webkit-scrollbar-thumb {
      border-radius: 9999px;
      background-color: rgb(156 163 175 / 0.75);
    }
    main#dashboard-main::-webkit-scrollbar-track {
      box-shadow: inset 0 0 5px rgb(156 163 175 / 0.75);
      border-radius: 10px;
    }
  </style>
</head>
<body class="font-sans antialiased bg-slate-200">

<div class="flex h-screen">
  <!-- Sidebar -->
  @include("layouts.admin-sidebar")

  <!-- Main Layout -->
  <div class="flex h-full w-full flex-col">
    <!-- Navbar -->
  @include('layouts.navigation')

    <!-- Content -->
    <div class="h-full overflow-hidden pt-20" style="">
      <main id="dashboard-main" class="h-[calc(100vh-10rem)] overflow-auto px-4 py-10">
        <!-- Flash Messages -->
        @if(session('success'))
          <div x-data="{ show: true }" 
               x-show="show" 
               x-init="setTimeout(() => show = false, 5000)"
               class="mb-6 bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg shadow-lg flex items-start justify-between"
               role="alert">
            <div class="flex items-center">
              <i class="fas fa-check-circle text-2xl mr-3"></i>
              <div>
                <p class="font-bold">Success!</p>
                <p class="text-sm">{{ session('success') }}</p>
              </div>
            </div>
            <button @click="show = false" class="text-green-700 hover:text-green-900">
              <i class="fas fa-times"></i>
            </button>
          </div>
        @endif

        @if(session('error'))
          <div x-data="{ show: true }" 
               x-show="show" 
               x-init="setTimeout(() => show = false, 7000)"
               class="mb-6 bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg shadow-lg flex items-start justify-between"
               role="alert">
            <div class="flex items-center">
              <i class="fas fa-exclamation-circle text-2xl mr-3"></i>
              <div>
                <p class="font-bold">Error!</p>
                <p class="text-sm">{{ session('error') }}</p>
              </div>
            </div>
            <button @click="show = false" class="text-red-700 hover:text-red-900">
              <i class="fas fa-times"></i>
            </button>
          </div>
        @endif

        @if(session('warning'))
          <div x-data="{ show: true }" 
               x-show="show" 
               x-init="setTimeout(() => show = false, 6000)"
               class="mb-6 bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded-lg shadow-lg flex items-start justify-between"
               role="alert">
            <div class="flex items-center">
              <i class="fas fa-exclamation-triangle text-2xl mr-3"></i>
              <div>
                <p class="font-bold">Warning!</p>
                <p class="text-sm">{{ session('warning') }}</p>
              </div>
            </div>
            <button @click="show = false" class="text-yellow-700 hover:text-yellow-900">
              <i class="fas fa-times"></i>
            </button>
          </div>
        @endif

        @if(session('info'))
          <div x-data="{ show: true }" 
               x-show="show" 
               x-init="setTimeout(() => show = false, 5000)"
               class="mb-6 bg-blue-100 border-l-4 border-blue-500 text-blue-700 p-4 rounded-lg shadow-lg flex items-start justify-between"
               role="alert">
            <div class="flex items-center">
              <i class="fas fa-info-circle text-2xl mr-3"></i>
              <div>
                <p class="font-bold">Info</p>
                <p class="text-sm">{{ session('info') }}</p>
              </div>
            </div>
            <button @click="show = false" class="text-blue-700 hover:text-blue-900">
              <i class="fas fa-times"></i>
            </button>
          </div>
        @endif

        @yield('content')
        {{ $slot ?? '' }}
      </main>
    </div>
  </div>
</div>

<script>
  const menuButton = document.getElementById('menu-button');
  const sidebar = document.querySelector('aside');

  menuButton.addEventListener('click', () => {
    sidebar.classList.toggle('-translate-x-full');
  });

  document.addEventListener("DOMContentLoaded", function() {
   
   const queryField = document.getElementById('query');
   if (queryField) {
       queryField.value = '';
   }

   // Global currency symbol normalization: show $ everywhere in UI.
   const normalizeCurrencySymbols = (root = document.body) => {
     if (!root) return;
     const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
     let node;
     while ((node = walker.nextNode())) {
       if (node.nodeValue && node.nodeValue.includes('₹')) {
         node.nodeValue = node.nodeValue.replaceAll('₹', '$');
       }
     }
   };

   normalizeCurrencySymbols();

   const observer = new MutationObserver((mutations) => {
     for (const mutation of mutations) {
       if (mutation.type === 'characterData' && mutation.target.nodeValue?.includes('₹')) {
         mutation.target.nodeValue = mutation.target.nodeValue.replaceAll('₹', '$');
       } else if (mutation.type === 'childList') {
         mutation.addedNodes.forEach((addedNode) => {
           if (addedNode.nodeType === Node.TEXT_NODE && addedNode.nodeValue?.includes('₹')) {
             addedNode.nodeValue = addedNode.nodeValue.replaceAll('₹', '$');
           } else if (addedNode.nodeType === Node.ELEMENT_NODE) {
             normalizeCurrencySymbols(addedNode);
           }
         });
       }
     }
   });

   observer.observe(document.body, {
     childList: true,
     subtree: true,
     characterData: true,
   });
  })
</script>

@stack('scripts')

</body>
</html>
