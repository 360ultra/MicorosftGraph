@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">{{ $campaign->name }}</h1>
                        <p class="text-gray-600 mt-1">Campaign Details</p>
                    </div>
                    <div class="flex space-x-3">
                        <a href="{{ route('campaigns.edit', $campaign) }}" 
                           class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
                            Edit Campaign
                        </a>
                        <a href="{{ route('campaigns.index') }}" 
                           class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                            Back to Campaigns
                        </a>
                    </div>
                </div>

                <!-- Campaign Status -->
                <div class="mb-6">
                    <div class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                        @if($campaign->status === 'draft') bg-gray-100 text-gray-800
                        @elseif($campaign->status === 'scheduled') bg-yellow-100 text-yellow-800
                        @elseif($campaign->status === 'sending') bg-blue-100 text-blue-800
                        @elseif($campaign->status === 'completed') bg-green-100 text-green-800
                        @elseif($campaign->status === 'paused') bg-red-100 text-red-800
                        @endif">
                        <span class="w-2 h-2 rounded-full mr-2
                            @if($campaign->status === 'draft') bg-gray-400
                            @elseif($campaign->status === 'scheduled') bg-yellow-400
                            @elseif($campaign->status === 'sending') bg-blue-400
                            @elseif($campaign->status === 'completed') bg-green-400
                            @elseif($campaign->status === 'paused') bg-red-400
                            @endif"></span>
                        {{ ucfirst($campaign->status) }}
                    </div>
                </div>

                <!-- Campaign Information Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    <!-- Basic Info -->
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Basic Information</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-600">Campaign Name</label>
                                <p class="text-gray-900">{{ $campaign->name }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Subject Line</label>
                                <p class="text-gray-900">{{ $campaign->subject }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">From Name</label>
                                <p class="text-gray-900">{{ $campaign->from_name }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">From Email</label>
                                <p class="text-gray-900">{{ $campaign->from_email }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Targeting -->
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Targeting</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-600">Email List</label>
                                <p class="text-gray-900">{{ $campaign->emailList->name ?? 'N/A' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Target ISPs</label>
                                <p class="text-gray-900">{{ $campaign->target_isps ?: 'All ISPs' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Target Geos</label>
                                <p class="text-gray-900">{{ $campaign->target_geos ?: 'All Locations' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Offer</label>
                                <p class="text-gray-900">{{ $campaign->offer->name ?? 'No Offer' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Schedule & Settings -->
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Schedule & Settings</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-600">Scheduled At</label>
                                <p class="text-gray-900">{{ $campaign->scheduled_at ? $campaign->scheduled_at->format('M j, Y g:i A') : 'Not scheduled' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Sending Speed</label>
                                <p class="text-gray-900">{{ $campaign->sending_speed }} emails/hour</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Created</label>
                                <p class="text-gray-900">{{ $campaign->created_at->format('M j, Y g:i A') }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Last Updated</label>
                                <p class="text-gray-900">{{ $campaign->updated_at->format('M j, Y g:i A') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Email Content Preview -->
                <div class="mb-8">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Email Content</h3>
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <div class="prose max-w-none">
                            {!! $campaign->content !!}
                        </div>
                    </div>
                </div>

                <!-- Campaign Statistics -->
                <div class="mb-8">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Campaign Statistics</h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="bg-blue-50 p-4 rounded-lg text-center">
                            <div class="text-2xl font-bold text-blue-600">{{ $campaign->total_emails ?? 0 }}</div>
                            <div class="text-sm text-blue-600">Total Emails</div>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg text-center">
                            <div class="text-2xl font-bold text-green-600">{{ $campaign->sent_emails ?? 0 }}</div>
                            <div class="text-sm text-green-600">Sent</div>
                        </div>
                        <div class="bg-yellow-50 p-4 rounded-lg text-center">
                            <div class="text-2xl font-bold text-yellow-600">{{ $campaign->opened_emails ?? 0 }}</div>
                            <div class="text-sm text-yellow-600">Opened</div>
                        </div>
                        <div class="bg-purple-50 p-4 rounded-lg text-center">
                            <div class="text-2xl font-bold text-purple-600">{{ $campaign->clicked_emails ?? 0 }}</div>
                            <div class="text-sm text-purple-600">Clicked</div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-wrap gap-3">
                    @if($campaign->status === 'draft')
                        <button class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            Send Now
                        </button>
                        <button class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            Schedule Send
                        </button>
                    @elseif($campaign->status === 'scheduled')
                        <button class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            Send Now
                        </button>
                        <button class="bg-yellow-600 hover:bg-yellow-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            Edit Schedule
                        </button>
                    @elseif($campaign->status === 'sending')
                        <button class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            Pause Campaign
                        </button>
                    @elseif($campaign->status === 'paused')
                        <button class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            Resume Campaign
                        </button>
                    @endif

                    @if($campaign->status !== 'draft')
                        <button class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            View Reports
                        </button>
                    @endif

                    <form action="{{ route('campaigns.destroy', $campaign) }}" method="POST" class="inline" 
                          onsubmit="return confirm('Are you sure you want to delete this campaign?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            Delete Campaign
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 