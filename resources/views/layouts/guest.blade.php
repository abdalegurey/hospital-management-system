<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
       

  <!-- Alpine.js -->
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>


  <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{asset('assets/css/fontawesome.css')}}" />
    <link rel="stylesheet" href="{{asset('assets/css/style.css')}}" /> 
    <script src="{{asset('assets/js/script.js')}}"></script>
    <script src="{{asset('assets/js/all.min.js')}}"></script> 
    @vite('resources/css/app.css')

      <!-- Scripts -->
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  
  <!-- Scripts -->
  @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100 dark:bg-gray-900">
            <div>
                <a href="/">
                    <!-- <x-application-logo class="w-20 h-20 fill-current text-gray-500" /> -->
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white dark:bg-gray-800 shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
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
            });
        </script>
    </body>
</html>
