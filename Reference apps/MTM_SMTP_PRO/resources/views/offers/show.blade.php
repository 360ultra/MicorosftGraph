@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">{{ $offer->name }}</h1>
                        <p class="text-gray-600 mt-1">Offer Details & Performance</p>
                    </div>
                    <div class="flex space-x-3">
                        <a href="{{ route('offers.edit', $offer) }}" 
                           class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
                            Edit Offer
                        </a>
                        <a href="{{ route('offers.index') }}" 
                           class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                            Back to Offers
                        </a>
                    </div>
                </div>

                <!-- Offer Information Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    <!-- Basic Info -->
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Basic Information</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-600">Offer Name</label>
                                <p class="text-gray-900">{{ $offer->name }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Category</label>
                                <p class="text-gray-900">{{ $offer->category ? ucfirst($offer->category) : 'No category' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Status</label>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    @if($offer->status === 'active') bg-green-100 text-green-800
                                    @elseif($offer->status === 'inactive') bg-red-100 text-red-800
                                    @else bg-yellow-100 text-yellow-800
                                    @endif">
                                    {{ ucfirst($offer->status) }}
                                </span>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Description</label>
                                <p class="text-gray-900">{{ $offer->description ?: 'No description' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Performance Stats -->
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Performance Statistics</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-600">Total Opens</label>
                                <p class="text-gray-900">{{ $offer->getSendHistory()->where('opened', true)->count() }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Total Clicks</label>
                                <p class="text-gray-900">{{ $offer->getSendHistory()->where('clicked', true)->count() }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Total Unsubscribes</label>
                                <p class="text-gray-900">{{ $offer->getSendHistory()->where('unsubscribed', true)->count() }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Open Rate</label>
                                <p class="text-gray-900">
                                    @php
                                        $total_sent = $offer->getSendHistory()->count();
                                        $opens = $offer->getSendHistory()->where('opened', true)->count();
                                        $open_rate = $total_sent > 0 ? round(($opens / $total_sent) * 100, 2) : 0;
                                    @endphp
                                    {{ $open_rate }}%
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Click Rate</label>
                                <p class="text-gray-900">
                                    @php
                                        $clicks = $offer->getSendHistory()->where('clicked', true)->count();
                                        $click_rate = $total_sent > 0 ? round(($clicks / $total_sent) * 100, 2) : 0;
                                    @endphp
                                    {{ $click_rate }}%
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Unsubscribe Rate</label>
                                <p class="text-gray-900">
                                    @php
                                        $unsubscribes = $offer->getSendHistory()->where('unsubscribed', true)->count();
                                        $unsubscribe_rate = $total_sent > 0 ? round(($unsubscribes / $total_sent) * 100, 2) : 0;
                                    @endphp
                                    {{ $unsubscribe_rate }}%
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Offer Details -->
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Offer Details</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-600">Commission Rate</label>
                                <p class="text-gray-900">{{ $offer->commission_rate }}%</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Priority</label>
                                <p class="text-gray-900">{{ ucfirst($offer->priority ?? 'medium') }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Created</label>
                                <p class="text-gray-900">{{ $offer->created_at->format('M j, Y g:i A') }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Last Updated</label>
                                <p class="text-gray-900">{{ $offer->updated_at->format('M j, Y g:i A') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Offer Content -->
                <div class="mb-8">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Offer Content</h3>
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="text-sm font-medium text-gray-600">Headline</label>
                                <p class="text-gray-900 font-medium">{{ $offer->headline }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Subheadline</label>
                                <p class="text-gray-900">{{ $offer->subheadline ?: 'No subheadline' }}</p>
                            </div>
                        </div>
                        <div class="mt-6">
                            <label class="text-sm font-medium text-gray-600">Offer Text</label>
                            <p class="text-gray-900 mt-2">{{ $offer->offer_text }}</p>
                        </div>
                        <div class="mt-6">
                            <label class="text-sm font-medium text-gray-600">Call to Action</label>
                            <p class="text-gray-900 font-medium">{{ $offer->call_to_action }}</p>
                        </div>
                    </div>
                </div>

                <!-- Campaigns Using This Offer -->
                <div class="mb-8">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Campaigns Using This Offer</h3>
                    @if($offer->campaigns()->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Campaign</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Emails Sent</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($offer->campaigns()->paginate(10) as $campaign)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900">{{ $campaign->name }}</div>
                                                <div class="text-sm text-gray-500">{{ $campaign->subject }}</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                    @if($campaign->status === 'active') bg-green-100 text-green-800
                                                    @elseif($campaign->status === 'draft') bg-gray-100 text-gray-800
                                                    @else bg-yellow-100 text-yellow-800
                                                    @endif">
                                                    {{ ucfirst($campaign->status) }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $campaign->sendHistory()->count() }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $campaign->created_at->format('M d, Y') }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <a href="{{ route('campaigns.show', $campaign) }}" class="text-blue-600 hover:text-blue-900">
                                                    View
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-4">
                            {{ $offer->campaigns()->paginate(10)->links() }}
                        </div>
                    @else
                        <div class="text-center py-8">
                            <div class="text-gray-500 text-lg mb-4">No campaigns using this offer</div>
                            <p class="text-sm text-gray-400">This offer hasn't been used in any campaigns yet</p>
                        </div>
                    @endif
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-wrap gap-3">
                    <form action="{{ route('offers.toggle-status', $offer) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="bg-yellow-600 hover:bg-yellow-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            {{ $offer->status === 'active' ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>
                    
                    <form action="{{ route('offers.duplicate', $offer) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            Duplicate Offer
                        </button>
                    </form>
                    
                    <form action="{{ route('offers.destroy', $offer) }}" method="POST" class="inline" 
                          onsubmit="return confirm('Are you sure you want to delete this offer?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            Delete Offer
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 