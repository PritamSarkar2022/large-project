@extends('layouts.app')

@section('title', 'Admin Dashboard - GigMarket Pro')

@section('content')
<div class="min-h-screen bg-gray-900 text-white">
    <!-- Top Navigation -->
    <nav class="bg-gray-800 border-b border-gray-700">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold text-red-500">🛡️ Admin Panel</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-300">{{ Auth::user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="text-sm text-red-400 hover:text-red-300">Logout</button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Profit -->
            <div class="bg-gray-800 rounded-lg shadow p-6 border border-gray-700">
                <div class="flex items-center">
                    <div class="flex-shrink-0 bg-green-900/30 rounded-md p-3">
                        <svg class="h-6 w-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-400">Total Profit</p>
                        <p class="text-2xl font-semibold text-green-500">${{ number_format($totalProfit, 2) }}</p>
                    </div>
                </div>
            </div>

            <!-- Pending Withdrawals -->
            <div class="bg-gray-800 rounded-lg shadow p-6 border border-gray-700">
                <div class="flex items-center">
                    <div class="flex-shrink-0 bg-yellow-900/30 rounded-md p-3">
                        <svg class="h-6 w-6 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-400">Pending Withdrawals</p>
                        <p class="text-2xl font-semibold text-yellow-500">{{ $pendingWithdrawals }}</p>
                    </div>
                </div>
            </div>

            <!-- Fraud Alerts -->
            <div class="bg-gray-800 rounded-lg shadow p-6 border border-gray-700">
                <div class="flex items-center">
                    <div class="flex-shrink-0 bg-red-900/30 rounded-md p-3">
                        <svg class="h-6 w-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-400">Fraud Alerts</p>
                        <p class="text-2xl font-semibold text-red-500">{{ $fraudAlerts }}</p>
                    </div>
                </div>
            </div>

            <!-- Active Campaigns -->
            <div class="bg-gray-800 rounded-lg shadow p-6 border border-gray-700">
                <div class="flex items-center">
                    <div class="flex-shrink-0 bg-blue-900/30 rounded-md p-3">
                        <svg class="h-6 w-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-400">Active Campaigns</p>
                        <p class="text-2xl font-semibold text-blue-500">{{ $activeCampaigns }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <a href="{{ route('admin.users') }}" class="block bg-gray-800 rounded-lg shadow p-6 border border-gray-700 hover:border-gray-600 transition-colors">
                <h3 class="text-lg font-semibold mb-2">👥 Manage Users</h3>
                <p class="text-gray-400 text-sm">View and manage user accounts</p>
            </a>
            <a href="{{ route('admin.campaigns') }}" class="block bg-gray-800 rounded-lg shadow p-6 border border-gray-700 hover:border-gray-600 transition-colors">
                <h3 class="text-lg font-semibold mb-2">📋 Review Campaigns</h3>
                <p class="text-gray-400 text-sm">Approve or reject pending campaigns</p>
            </a>
            <a href="{{ route('admin.withdrawals') }}" class="block bg-gray-800 rounded-lg shadow p-6 border border-gray-700 hover:border-gray-600 transition-colors">
                <h3 class="text-lg font-semibold mb-2">💰 Process Withdrawals</h3>
                <p class="text-gray-400 text-sm">Review and approve withdrawal requests</p>
            </a>
            <a href="{{ route('admin.settings') }}" class="block bg-gray-800 rounded-lg shadow p-6 border border-gray-700 hover:border-gray-600 transition-colors">
                <h3 class="text-lg font-semibold mb-2">⚙️ Site Settings</h3>
                <p class="text-gray-400 text-sm">Configure appearance and features</p>
            </a>
            <a href="{{ route('admin.cache') }}" class="block bg-gray-800 rounded-lg shadow p-6 border border-gray-700 hover:border-gray-600 transition-colors">
                <h3 class="text-lg font-semibold mb-2">🗑️ Cache Management</h3>
                <p class="text-gray-400 text-sm">Clear application cache</p>
            </a>
            <a href="{{ route('admin.blog.index') }}" class="block bg-gray-800 rounded-lg shadow p-6 border border-gray-700 hover:border-gray-600 transition-colors">
                <h3 class="text-lg font-semibold mb-2">📝 Blog & CMS</h3>
                <p class="text-gray-400 text-sm">Manage blog posts and pages</p>
            </a>
        </div>

        <!-- Recent Activity -->
        <div class="bg-gray-800 rounded-lg shadow border border-gray-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-700">
                <h3 class="text-lg font-semibold">Recent System Activity</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-700">
                    <thead class="bg-gray-900/50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Activity</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">IP Address</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Time</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700">
                        @forelse($recentActivity as $activity)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-300">{{ $activity->description }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-300">{{ $activity->user?->name ?? 'System' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-400 font-mono">{{ $activity->ip_address }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-400">{{ $activity->created_at->diffForHumans() }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-6 py-4 text-center text-gray-400">No recent activity</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
