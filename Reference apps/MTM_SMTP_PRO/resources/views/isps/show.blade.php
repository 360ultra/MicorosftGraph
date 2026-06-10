@extends('layouts.app')

@section('header')
<div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('ISP Details') }}: {{ $isp->name }}
            </h2>
            <div class="flex space-x-2">
                <a href="{{ route('isps.edit', $isp) }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    Edit ISP
                </a>
                <a href="{{ route('isps.index') }}" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    Back to ISPs
                </a>
            </div>
        </div>
@endsection

@section('content')
<div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- ISP Information -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <!-- Basic Info -->
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Basic Information</h3>
                            <dl class="space-y-3">
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Name</dt>
                                    <dd class="text-sm text-gray-900">{{ $isp->name }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Domain</dt>
                                    <dd class="text-sm text-gray-900">
                                        @if($isp->domain)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                {{ $isp->domain }}
                                            </span>
                                            <p class="text-xs text-gray-500 mt-1">Accepts emails from this specific domain only</p>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                All Domains
                                            </span>
                                            <p class="text-xs text-gray-500 mt-1">Accepts emails from any domain</p>
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Country</dt>
                                    <dd class="text-sm text-gray-900">{{ $isp->country_code }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Status</dt>
                                    <dd class="text-sm text-gray-900">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $isp->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                            {{ $isp->status_badge }}
                                        </span>
                                    </dd>
                                </div>
                                @if($isp->description)
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Description</dt>
                                        <dd class="text-sm text-gray-900">{{ $isp->description }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </div>

                        <!-- Performance Metrics -->
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Performance Metrics</h3>
                            <dl class="space-y-3">
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Deliverability Score</dt>
                                    <dd class="text-sm text-gray-900">
                                        <div class="flex items-center">
                                            <span class="mr-2">{{ $isp->deliverability_percentage }}%</span>
                                            <div class="flex-1 bg-gray-200 rounded-full h-2">
                                                <div class="bg-blue-600 h-2 rounded-full" style="width: {{ $isp->deliverability_percentage }}%"></div>
                                            </div>
                                        </div>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Bounce Rate</dt>
                                    <dd class="text-sm text-gray-900">
                                        <div class="flex items-center">
                                            <span class="mr-2">{{ $isp->bounce_rate_percentage }}%</span>
                                            <div class="flex-1 bg-gray-200 rounded-full h-2">
                                                <div class="bg-red-600 h-2 rounded-full" style="width: {{ $isp->bounce_rate_percentage }}%"></div>
                                            </div>
                                        </div>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Spam Score</dt>
                                    <dd class="text-sm text-gray-900">
                                        <div class="flex items-center">
                                            <span class="mr-2">{{ $isp->spam_score_percentage }}%</span>
                                            <div class="flex-1 bg-gray-200 rounded-full h-2">
                                                <div class="bg-yellow-600 h-2 rounded-full" style="width: {{ $isp->spam_score_percentage }}%"></div>
                                            </div>
                                        </div>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Health Status</dt>
                                    <dd class="text-sm text-gray-900">
                                        @php
                                            $healthStatus = $isp->getHealthStatus();
                                            $healthColors = [
                                                'healthy' => 'bg-green-100 text-green-800',
                                                'at_risk' => 'bg-red-100 text-red-800',
                                                'warning' => 'bg-yellow-100 text-yellow-800'
                                            ];
                                        @endphp
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $healthColors[$healthStatus] }}">
                                            {{ ucfirst(str_replace('_', ' ', $healthStatus)) }}
                                        </span>
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <!-- Limits -->
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Sending Limits</h3>
                            <dl class="space-y-3">
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Daily Limit</dt>
                                    <dd class="text-sm text-gray-900">
                                        @if($isp->daily_limit > 0)
                                            {{ number_format($isp->daily_limit) }} emails
                                        @else
                                            <span class="text-gray-500">No limit</span>
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Monthly Limit</dt>
                                    <dd class="text-sm text-gray-900">
                                        @if($isp->monthly_limit > 0)
                                            {{ number_format($isp->monthly_limit) }} emails
                                        @else
                                            <span class="text-gray-500">No limit</span>
                                        @endif
                                    </dd>
                                </div>
                                @if($isp->notes)
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Notes</dt>
                                        <dd class="text-sm text-gray-900">{{ $isp->notes }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Email Lists</dt>
                                    <dd class="text-lg font-medium text-gray-900">{{ $stats['email_lists_count'] }}</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-8 w-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Total Emails</dt>
                                    <dd class="text-lg font-medium text-gray-900">{{ number_format($stats['emails_count']) }}</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-8 w-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                                </svg>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Total Sent</dt>
                                    <dd class="text-lg font-medium text-gray-900">{{ number_format($stats['total_sent']) }}</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-8 w-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Total Bounced</dt>
                                    <dd class="text-lg font-medium text-gray-900">{{ number_format($stats['total_bounced']) }}</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Related Data -->
            @if($isp->emailLists->count() > 0 || $isp->emails->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Related Data</h3>
                        
                        @if($isp->emailLists->count() > 0)
                            <div class="mb-6">
                                <h4 class="text-md font-medium text-gray-700 mb-3">Email Lists ({{ $isp->emailLists->count() }})</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                    @foreach($isp->emailLists->take(6) as $emailList)
                                        <div class="border border-gray-200 rounded-lg p-4">
                                            <h5 class="font-medium text-gray-900">{{ $emailList->name }}</h5>
                                            <p class="text-sm text-gray-500">{{ $emailList->emails_count ?? 0 }} emails</p>
                                        </div>
                                    @endforeach
                                </div>
                                @if($isp->emailLists->count() > 6)
                                    <p class="text-sm text-gray-500 mt-2">And {{ $isp->emailLists->count() - 6 }} more...</p>
                                @endif
                            </div>
                        @endif

                        @if($isp->emails->count() > 0)
                            <div>
                                <h4 class="text-md font-medium text-gray-700 mb-3">Recent Emails ({{ $isp->emails->count() }})</h4>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            @foreach($isp->emails->take(5) as $email)
                                                <tr>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $email->email }}</td>
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $email->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                                            {{ $email->is_active ? 'Active' : 'Inactive' }}
                                                        </span>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $email->created_at->format('M d, Y') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                @if($isp->emails->count() > 5)
                                    <p class="text-sm text-gray-500 mt-2">And {{ $isp->emails->count() - 5 }} more emails...</p>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection