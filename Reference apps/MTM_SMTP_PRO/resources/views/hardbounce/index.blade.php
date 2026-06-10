@extends('layouts.app')

@section('header')
    <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Hard Bounces') }}
        </h2>
        <div class="flex space-x-2">
            <a href="{{ route('hardbounce.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                <i class="fas fa-plus mr-2"></i>Add Bounce
            </a>
            <a href="{{ route('hardbounce.export') }}" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                <i class="fas fa-download mr-2"></i>Export
            </a>
        </div>
    </div>
@endsection

@section('content')
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Filters and Actions -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <form method="GET" action="{{ route('hardbounce.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label for="bounce_type" class="block text-sm font-medium text-gray-700">Bounce Type</label>
                            <select name="bounce_type" id="bounce_type" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">All Types</option>
                                <option value="hard" {{ request('bounce_type') == 'hard' ? 'selected' : '' }}>Hard Bounce</option>
                                <option value="soft" {{ request('bounce_type') == 'soft' ? 'selected' : '' }}>Soft Bounce</option>
                                <option value="blocked" {{ request('bounce_type') == 'blocked' ? 'selected' : '' }}>Blocked</option>
                                <option value="spam" {{ request('bounce_type') == 'spam' ? 'selected' : '' }}>Spam</option>
                                <option value="complaint" {{ request('bounce_type') == 'complaint' ? 'selected' : '' }}>Complaint</option>
                                <option value="unsubscribed" {{ request('bounce_type') == 'unsubscribed' ? 'selected' : '' }}>Unsubscribed</option>
                            </select>
                        </div>
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                            <select name="status" id="status" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">All Status</option>
                                <option value="processed" {{ request('status') == 'processed' ? 'selected' : '' }}>Processed</option>
                                <option value="unprocessed" {{ request('status') == 'unprocessed' ? 'selected' : '' }}>Unprocessed</option>
                            </select>
                        </div>
                        <div>
                            <label for="search" class="block text-sm font-medium text-gray-700">Search</label>
                            <input type="text" name="search" id="search" value="{{ request('search') }}" 
                                   placeholder="Email or domain..." 
                                   class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">
                                <i class="fas fa-search mr-2"></i>Filter
                            </button>
                        </div>
                    </form>

                    <!-- Bulk Actions -->
                    <div class="mt-4 flex flex-wrap gap-2">
                        <form action="{{ route('hardbounce.bulk-process') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="bg-yellow-600 hover:bg-yellow-700 text-white font-bold py-2 px-4 rounded">
                                <i class="fas fa-cogs mr-2"></i>Process Selected
                            </button>
                        </form>
                        <form action="{{ route('hardbounce.bulk-remove') }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to remove selected bounces?')">
                            @csrf
                            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded">
                                <i class="fas fa-trash mr-2"></i>Remove Selected
                            </button>
                        </form>
                        <form action="{{ route('hardbounce.auto-process') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded">
                                <i class="fas fa-magic mr-2"></i>Auto Process All
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Bounces Table -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @if($hardBounces->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            <input type="checkbox" id="select-all" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bounced At</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($hardBounces as $bounce)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <input type="checkbox" name="selected[]" value="{{ $bounce->id }}" 
                                                       class="bounce-checkbox rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900">{{ $bounce->email }}</div>
                                                <div class="text-sm text-gray-500">{{ $bounce->domain }}</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                                    {{ $bounce->bounce_type == 'hard' ? 'bg-red-100 text-red-800' : 
                                                       ($bounce->bounce_type == 'soft' ? 'bg-yellow-100 text-yellow-800' : 
                                                       ($bounce->bounce_type == 'blocked' ? 'bg-gray-100 text-gray-800' : 
                                                       ($bounce->bounce_type == 'spam' ? 'bg-purple-100 text-purple-800' : 
                                                       ($bounce->bounce_type == 'complaint' ? 'bg-orange-100 text-orange-800' : 
                                                       'bg-blue-100 text-blue-800')))) }}">
                                                    {{ $bounce->bounce_type_label }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $bounce->bounce_category_label }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                                    {{ $bounce->is_processed ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                                    {{ $bounce->status_badge }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $bounce->bounced_at ? $bounce->bounced_at->format('M d, Y H:i') : '-' }}
                                                @if($bounce->bounced_at)
                                                    <div class="text-xs text-gray-400">{{ $bounce->days_since_bounce }} days ago</div>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex space-x-2">
                                                    @if(!$bounce->is_processed)
                                                        <form action="{{ route('hardbounce.process-bounce', $bounce) }}" method="POST" class="inline">
                                                            @csrf
                                                            <button type="submit" class="text-green-600 hover:text-green-900">
                                                                <i class="fas fa-check mr-1"></i>Process
                                                            </button>
                                                        </form>
                                                    @endif
                                                    <form action="{{ route('hardbounce.toggle-processed', $bounce) }}" method="POST" class="inline">
                                                        @csrf
                                                        <button type="submit" class="text-blue-600 hover:text-blue-900">
                                                            <i class="fas fa-sync mr-1"></i>{{ $bounce->is_processed ? 'Mark Unprocessed' : 'Mark Processed' }}
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('hardbounce.destroy', $bounce) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-600 hover:text-red-900">
                                                            <i class="fas fa-trash mr-1"></i>Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-4">
                            {{ $hardBounces->links() }}
                        </div>
                    @else
                        <div class="text-center py-8">
                            <div class="text-gray-500 text-lg mb-4">No hard bounces found</div>
                            <a href="{{ route('hardbounce.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                <i class="fas fa-plus mr-2"></i>Add Your First Bounce
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        // Select all functionality
        document.getElementById('select-all').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.bounce-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });

        // Update select all when individual checkboxes change
        document.querySelectorAll('.bounce-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const allCheckboxes = document.querySelectorAll('.bounce-checkbox');
                const checkedCheckboxes = document.querySelectorAll('.bounce-checkbox:checked');
                document.getElementById('select-all').checked = allCheckboxes.length === checkedCheckboxes.length;
            });
        });
    </script>
@endsection 