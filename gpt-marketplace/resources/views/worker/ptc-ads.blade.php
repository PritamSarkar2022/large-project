@extends('layouts.app')

@section('title', 'PTC Ads - GigMarket Pro')

@section('content')
<div class="min-h-screen bg-gray-50 dark:bg-gray-900">
    <div class="max-w-4xl mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-6">Paid-To-Click Ads</h1>
        
        @if(session('success'))
            <div class="mb-6 bg-green-50 dark:bg-green-900/20 border-l-4 border-green-500 p-4">
                <p class="text-green-700 dark:text-green-400">{{ session('success') }}</p>
            </div>
        @endif

        <div class="grid gap-6">
            @forelse($ads as $ad)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="text-xl font-semibold mb-2">{{ $ad->title }}</h3>
                        <p class="text-gray-600 dark:text-gray-400 mb-4">{{ Str::limit($ad->description, 150) }}</p>
                        <div class="flex items-center space-x-4 text-sm">
                            <span class="text-green-600 font-semibold">${{ number_format($ad->reward, 2) }}</span>
                            <span class="text-gray-500">⏱️ {{ $ad->view_time }} seconds</span>
                        </div>
                    </div>
                    <a href="{{ route('worker.ptc-ads.view', $ad) }}" 
                       class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-blue-600 transition-colors">
                        View Ad
                    </a>
                </div>
            </div>
            @empty
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-12 text-center">
                <p class="text-gray-500 dark:text-gray-400 text-lg">No active PTC ads available at the moment.</p>
                <p class="text-gray-400 dark:text-gray-500 mt-2">Check back later for new opportunities!</p>
            </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
