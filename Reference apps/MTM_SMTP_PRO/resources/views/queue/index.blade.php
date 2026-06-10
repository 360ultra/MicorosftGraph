@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Queue Management</h1>
                <p class="text-gray-600 mt-1">Monitor and manage email sending queue</p>
            </div>
            <button onclick="refreshQueue()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">
                Refresh
            </button>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        <!-- Queue Stats -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 bg-yellow-500 rounded-md flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Pending</dt>
                                <dd class="text-lg font-medium text-gray-900">{{ $queueStats['pending'] ?? 0 }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 bg-blue-500 rounded-md flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Processing</dt>
                                <dd class="text-lg font-medium text-gray-900">{{ $queueStats['processing'] ?? 0 }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 bg-green-500 rounded-md flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Completed</dt>
                                <dd class="text-lg font-medium text-gray-900">{{ $queueStats['completed'] ?? 0 }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 bg-red-500 rounded-md flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </div>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Failed</dt>
                                <dd class="text-lg font-medium text-gray-900">{{ $queueStats['failed'] ?? 0 }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Queue Controls -->
        <div class="bg-white shadow rounded-lg mb-8">
            <div class="px-4 py-5 sm:p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Queue Controls</h3>
                <div class="flex flex-wrap gap-4">
                    <button onclick="startQueue()" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-md">
                        Start Queue
                    </button>
                    <button onclick="pauseQueue()" class="bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded-md">
                        Pause Queue
                    </button>
                    <button onclick="clearFailed()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-md">
                        Clear Failed
                    </button>
                    <button onclick="retryFailed()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">
                        Retry Failed
                    </button>
                </div>
            </div>
        </div>

        <!-- Queue Items -->
        <div class="bg-white shadow overflow-hidden sm:rounded-md">
            <div class="px-4 py-5 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">Queue Items</h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">Monitor and manage email sending queue</p>
            </div>
            
            @if(isset($queueItems) && $queueItems->count() > 0)
                <ul class="divide-y divide-gray-200">
                    @foreach($queueItems as $item)
                        <li class="px-4 py-4 sm:px-6">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        @if($item->status === 'pending')
                                            <div class="w-3 h-3 bg-blue-400 rounded-full"></div>
                                        @elseif($item->status === 'processing')
                                            <div class="w-3 h-3 bg-yellow-400 rounded-full"></div>
                                        @elseif($item->status === 'completed')
                                            <div class="w-3 h-3 bg-green-400 rounded-full"></div>
                                        @else
                                            <div class="w-3 h-3 bg-red-400 rounded-full"></div>
                                        @endif
                                    </div>
                                    <div class="ml-4">
                                        <div class="flex items-center">
                                            <p class="text-sm font-medium text-gray-900">{{ $item->email }}</p>
                                            <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                                @if($item->status === 'pending') bg-blue-100 text-blue-800
                                                @elseif($item->status === 'processing') bg-yellow-100 text-yellow-800
                                                @elseif($item->status === 'completed') bg-green-100 text-green-800
                                                @else bg-red-100 text-red-800 @endif">
                                                {{ ucfirst($item->status) }}
                                            </span>
                                        </div>
                                        <div class="mt-1 flex items-center text-sm text-gray-500">
                                            <span>Campaign: {{ $item->campaign->name ?? 'N/A' }}</span>
                                            <span class="mx-2">•</span>
                                            <span>SMTP: {{ $item->smtpAccount->email ?? 'Auto' }}</span>
                                            <span class="mx-2">•</span>
                                            <span>Attempts: {{ $item->attempts ?? 0 }}</span>
                                            @if($item->scheduled_at)
                                                <span class="mx-2">•</span>
                                                <span>Scheduled: {{ $item->scheduled_at->format('M j, Y H:i') }}</span>
                                            @endif
                                        </div>
                                        @if($item->error_message)
                                            <div class="mt-1 text-sm text-red-600">
                                                Error: {{ $item->error_message }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    @if($item->status === 'failed')
                                        <button onclick="retryItem({{ $item->id }})" class="text-blue-600 hover:text-blue-900 text-sm font-medium">
                                            Retry
                                        </button>
                                    @endif
                                    <button onclick="deleteItem({{ $item->id }})" class="text-red-600 hover:text-red-900 text-sm font-medium">
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                
                <div class="px-4 py-3 bg-gray-50 text-right sm:px-6">
                    {{ $queueItems->links() }}
                </div>
            @else
                <div class="px-4 py-8 text-center">
                    <div class="text-gray-500 text-lg mb-4">No queue items found</div>
                    <p class="text-gray-400">The queue is currently empty.</p>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
    function refreshQueue() {
        window.location.reload();
    }

    function startQueue() {
        if (confirm('Start the email queue?')) {
            fetch('/queue/start', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json',
                }
            }).then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert('Failed to start queue: ' + data.message);
                }
            });
        }
    }

    function pauseQueue() {
        if (confirm('Pause the email queue?')) {
            fetch('/queue/pause', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json',
                }
            }).then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert('Failed to pause queue: ' + data.message);
                }
            });
        }
    }

    function clearFailed() {
        if (confirm('Clear all failed items from the queue?')) {
            fetch('/queue/clear-failed', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json',
                }
            }).then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert('Failed to clear failed items: ' + data.message);
                }
            });
        }
    }

    function retryFailed() {
        if (confirm('Retry all failed items in the queue?')) {
            fetch('/queue/retry-failed', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json',
                }
            }).then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert('Failed to retry failed items: ' + data.message);
                }
            });
        }
    }

    function retryItem(itemId) {
        if (confirm('Retry this item?')) {
            fetch(`/queue/retry/${itemId}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json',
                }
            }).then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert('Failed to retry item: ' + data.message);
                }
            });
        }
    }

    function deleteItem(itemId) {
        if (confirm('Delete this item from the queue?')) {
            fetch(`/queue/delete/${itemId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json',
                }
            }).then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert('Failed to delete item: ' + data.message);
                }
            });
        }
    }

    // Auto-refresh every 30 seconds
    setInterval(refreshQueue, 30000);
</script>
@endsection 