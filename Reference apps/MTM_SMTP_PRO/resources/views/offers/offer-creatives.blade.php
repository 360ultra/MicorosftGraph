@extends('layouts.app')

@section('header')
<div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Creative Assets for') }}: {{ $offer->name }}
            </h2>
            <div class="flex space-x-2">
                <a href="{{ route('offers.show', $offer) }}" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    Back to Offer
                </a>
                <a href="{{ route('offers.creatives') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    All Creatives
                </a>
            </div>
        </div>
@endsection

@section('content')
<div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Offer Information -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Offer Details</h3>
                            <div class="space-y-2 text-sm">
                                <p><strong>Name:</strong> {{ $offer->name }}</p>
                                <p><strong>Network:</strong> {{ $offer->network->name ?? 'N/A' }}</p>
                                <p><strong>Reference:</strong> {{ $offer->reference ?? 'N/A' }}</p>
                                <p><strong>Status:</strong> 
                                    <span class="px-2 py-1 text-xs rounded-full {{ $offer->status ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $offer->status ? 'Active' : 'Inactive' }}
                                    </span>
                                </p>
                            </div>
                        </div>
                        
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Payout Information</h3>
                            <div class="space-y-2 text-sm">
                                <p><strong>Payout:</strong> ${{ number_format($offer->payout, 2) }}</p>
                                <p><strong>Currency:</strong> {{ $offer->currency ?? 'USD' }}</p>
                                <p><strong>Type:</strong> {{ $offer->unit_of_measure ?? 'N/A' }}</p>
                            </div>
                        </div>
                        
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Creative Stats</h3>
                            <div class="space-y-2 text-sm">
                                <p><strong>Total Creatives:</strong> {{ $creatives->count() }}</p>
                                <p><strong>Last Updated:</strong> {{ $offer->updated_at->format('M j, Y H:i') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Creative Assets -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @if($creatives->count() > 0)
                        <div class="mb-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Creative Assets</h3>
                            <p class="text-sm text-gray-600">
                                Found {{ $creatives->count() }} creative assets for this offer.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @foreach($creatives as $creative)
                                <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                    <div class="flex items-center justify-between mb-3">
                                        <h4 class="font-medium text-gray-900">
                                            Creative #{{ $loop->iteration }}
                                        </h4>
                                        <span class="text-xs text-gray-500">
                                            {{ $creative->created_at->format('M j, Y H:i') }}
                                        </span>
                                    </div>

                                    @if($creative->file_name)
                                        <div class="mb-3">
                                            <p class="text-sm text-gray-600">
                                                <strong>File:</strong> {{ $creative->file_name }}
                                            </p>
                                            @if($creative->file_size)
                                                <p class="text-sm text-gray-600">
                                                    <strong>Size:</strong> {{ number_format($creative->file_size / 1024, 2) }} KB
                                                </p>
                                            @endif
                                            @if($creative->mime_type)
                                                <p class="text-sm text-gray-600">
                                                    <strong>Type:</strong> {{ $creative->mime_type }}
                                                </p>
                                            @endif
                                        </div>
                                    @endif

                                    @if($creative->content)
                                        <div class="mb-3">
                                            <p class="text-sm text-gray-600 mb-2">
                                                <strong>Content Preview:</strong>
                                            </p>
                                            <div class="bg-gray-50 p-3 rounded text-xs text-gray-700 max-h-32 overflow-y-auto">
                                                {{ Str::limit(strip_tags($creative->content), 200) }}
                                            </div>
                                        </div>
                                    @endif

                                    <div class="flex space-x-2">
                                        @if($creative->content)
                                            <button onclick="viewCreativeContent({{ $creative->id }})"
                                                    class="bg-blue-600 hover:bg-blue-700 text-white text-xs px-3 py-1 rounded">
                                                View HTML
                                            </button>
                                            <button onclick="copyCreativeContent({{ $creative->id }})"
                                                    class="bg-purple-600 hover:bg-purple-700 text-white text-xs px-3 py-1 rounded">
                                                Copy HTML
                                            </button>
                                        @endif
                                        
                                        @if($creative->file_path)
                                            <a href="{{ Storage::url($creative->file_path) }}" target="_blank"
                                               class="bg-green-600 hover:bg-green-700 text-white text-xs px-3 py-1 rounded">
                                                Download
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-12">
                            <div class="text-gray-400 mb-4">
                                <i class="fas fa-palette text-6xl"></i>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">No Creative Assets Found</h3>
                            <p class="text-gray-600 mb-6">
                                This offer doesn't have any creative assets yet. Creative assets are automatically downloaded when importing offers from networks that provide them.
                            </p>
                            <div class="flex justify-center space-x-4">
                                <button onclick="syncOfferCreatives()" 
                                        class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                    Sync from Network
                                </button>
                                <a href="{{ route('offers.index') }}" 
                                   class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                                    Back to Offers
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Creative Content Modal -->
    <div id="creativeModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900">Creative Content</h3>
                    <button onclick="closeCreativeModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div id="creativeContent" class="bg-gray-50 p-4 rounded max-h-96 overflow-y-auto">
                    <!-- Content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script>
        function viewCreativeContent(creativeId) {
            // Fetch creative content via AJAX
            fetch(`/offers/creatives/${creativeId}/content`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('creativeContent').innerHTML = data.content;
                        document.getElementById('creativeModal').classList.remove('hidden');
                    } else {
                        alert('Error loading creative content: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading creative content');
                });
        }

        function copyCreativeContent(creativeId) {
            // Fetch creative content and copy to clipboard
            fetch(`/offers/creatives/${creativeId}/content`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        navigator.clipboard.writeText(data.content).then(() => {
                            alert('Creative content copied to clipboard!');
                        }).catch(() => {
                            // Fallback for older browsers
                            const textArea = document.createElement('textarea');
                            textArea.value = data.content;
                            document.body.appendChild(textArea);
                            textArea.select();
                            document.execCommand('copy');
                            document.body.removeChild(textArea);
                            alert('Creative content copied to clipboard!');
                        });
                    } else {
                        alert('Error loading creative content: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading creative content');
                });
        }

        function syncOfferCreatives() {
            if (confirm('This will attempt to sync creative assets from the network. Continue?')) {
                // Redirect to sync action
                window.location.href = '{{ route('offers.sync', $offer) }}';
            }
        }

        function closeCreativeModal() {
            document.getElementById('creativeModal').classList.add('hidden');
        }

        // Close modal when clicking outside
        document.getElementById('creativeModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeCreativeModal();
            }
        });
    </script>
@endsection