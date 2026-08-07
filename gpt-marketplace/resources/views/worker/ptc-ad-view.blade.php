@extends('layouts.app')

@section('title', 'View Ad - GigMarket Pro')

@section('content')
<div class="min-h-screen bg-gray-50 dark:bg-gray-900 flex items-center justify-center p-4">
    <div class="max-w-2xl w-full">
        <!-- Warning Banner -->
        <div id="warningBanner" class="hidden mb-6 bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 p-4 animate-pulse">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-red-500" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-red-700 dark:text-red-400 font-bold">Keep this window active!</p>
                    <p class="text-sm text-red-600 dark:text-red-500">Switching tabs or minimizing will reset the timer.</p>
                </div>
            </div>
        </div>

        <!-- Ad Content -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl overflow-hidden">
            <div class="bg-gradient-to-r from-blue-500 to-purple-600 px-6 py-4">
                <h2 class="text-2xl font-bold text-white">{{ $ad->title }}</h2>
            </div>
            
            <div class="p-8">
                <div class="prose dark:prose-invert max-w-none mb-8">
                    {!! $ad->description !!}
                </div>

                @if($ad->link_url)
                <a href="{{ $ad->link_url }}" target="_blank" rel="noopener noreferrer" 
                   class="inline-block px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors mb-6">
                    Visit Website ↗
                </a>
                @endif

                <!-- Timer Progress -->
                <div class="mb-6">
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-gray-600 dark:text-gray-400">Time remaining</span>
                        <span id="timeRemaining" class="font-mono font-bold text-2xl text-primary">{{ $ad->view_time }}</span>
                    </div>
                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-4 overflow-hidden">
                        <div id="progressBar" class="bg-gradient-to-r from-green-400 to-blue-500 h-4 rounded-full transition-all duration-1000 ease-linear" style="width: 100%"></div>
                    </div>
                </div>

                <!-- Completion Message -->
                <div id="completionMessage" class="hidden text-center py-8">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-green-100 dark:bg-green-900/30 rounded-full mb-4">
                        <svg class="w-8 h-8 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-green-600 dark:text-green-400 mb-2">Task Completed!</h3>
                    <p class="text-gray-600 dark:text-gray-400">You earned ${{ number_format($ad->reward, 2) }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-500 mt-2">Redirecting you back...</p>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    let timeLeft = {{ $ad->view_time }};
    const totalTime = {{ $ad->view_time }};
    const warningBanner = document.getElementById('warningBanner');
    const progressBar = document.getElementById('progressBar');
    const timeDisplay = document.getElementById('timeRemaining');
    const completionMessage = document.getElementById('completionMessage');
    
    let isActive = true;
    let timerInterval;
    
    // Page Visibility API - Detect tab switching
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            handleInactive();
        } else {
            handleActive();
        }
    });
    
    // Window blur - Detect clicking away
    window.addEventListener('blur', handleInactive);
    window.addEventListener('focus', handleActive);
    
    function handleInactive() {
        isActive = false;
        warningBanner.classList.remove('hidden');
        clearInterval(timerInterval);
        
        // Flash warning
        setTimeout(() => {
            if (!isActive) {
                alert('⚠️ You switched tabs! The timer has been paused. Please return to this tab to continue.');
            }
        }, 500);
    }
    
    function handleActive() {
        if (!isActive && timeLeft > 0) {
            isActive = true;
            warningBanner.classList.add('hidden');
            startTimer();
        }
    }
    
    function startTimer() {
        timerInterval = setInterval(() => {
            if (!isActive) return;
            
            timeLeft--;
            const progress = (timeLeft / totalTime) * 100;
            progressBar.style.width = progress + '%';
            timeDisplay.textContent = timeLeft;
            
            if (timeLeft <= 0) {
                completeTask();
            }
        }, 1000);
    }
    
    function completeTask() {
        clearInterval(timerInterval);
        isActive = false;
        
        // Submit completion via AJAX
        fetch('{{ route("worker.ptc-ads.complete", $ad) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                completionMessage.classList.remove('hidden');
                progressBar.parentElement.classList.add('hidden');
                timeDisplay.parentElement.classList.add('hidden');
                
                setTimeout(() => {
                    window.location.href = '{{ route("worker.ptc-ads") }}';
                }, 3000);
            } else {
                alert('Error: ' + data.message);
                window.location.href = '{{ route("worker.ptc-ads") }}';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
        });
    }
    
    // Start the timer
    startTimer();
});
</script>
@endpush
@endsection
