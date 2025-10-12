@props(['text' => 0, 'textColor' => 'text-green-200', 'desc' => '', 'icon' => 'fa fa-eye', 'bg' => 'bg-green-600'])

<div class="flex items-center p-6 bg-white rounded-xl shadow-xl hover:shadow-2xl transition-shadow duration-300 transform hover:scale-105">
    <!-- Icon Container -->
    <div class="flex items-center justify-center {{$bg}} h-20 w-20 rounded-full shadow-lg transition duration-300 ease-in-out transform hover:scale-110">
        <span class="{{$icon}} {{$textColor}} text-4xl"></span>
    </div>
    <!-- Text Content -->
    <div class="flex-grow flex flex-col ml-6 text-left">
        <span class="text-2xl font-semibold text-gray-900">{{$text}}</span>
        <span class="text-gray-600 mt-2 text-sm">{{$desc}}</span>
    </div>
</div>
