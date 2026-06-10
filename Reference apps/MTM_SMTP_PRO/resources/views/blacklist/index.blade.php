@extends('layouts.app')

@section('title', 'Blacklist Management')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">Blacklist Management</h2>
                        <p class="text-gray-600">Manage your email blacklist to prevent sending to problematic addresses</p>
                    </div>
                    <div class="flex space-x-3">
                        <a href="{{ route('blacklist.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                            Add to Blacklist
                        </a>
                        <a href="{{ route('blacklist.export') }}" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                            Export CSV
                        </a>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4 mb-6">
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <div class="text-2xl font-bold text-blue-600">{{ $stats['total'] }}</div>
                        <div class="text-sm text-blue-600">Total</div>
                    </div>
                    <div class="bg-red-50 p-4 rounded-lg">
                        <div class="text-2xl font-bold text-red-600">{{ $stats['active'] }}</div>
                        <div class="text-sm text-red-600">Active</div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="text-2xl font-bold text-gray-600">{{ $stats['inactive'] }}</div>
                        <div class="text-sm text-gray-600">Inactive</div>
                    </div>
                    <div class="bg-yellow-50 p-4 rounded-lg">
                        <div class="text-2xl font-bold text-yellow-600">{{ $stats['expired'] }}</div>
                        <div class="text-sm text-yellow-600">Expired</div>
                    </div>
                    <div class="bg-purple-50 p-4 rounded-lg">
                        <div class="text-2xl font-bold text-purple-600">{{ $stats['permanent'] }}</div>
                        <div class="text-sm text-purple-600">Permanent</div>
                    </div>
                    <div class="bg-orange-50 p-4 rounded-lg">
                        <div class="text-2xl font-bold text-orange-600">{{ $stats['temporary'] }}</div>
                        <div class="text-sm text-orange-600">Temporary</div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="bg-gray-50 p-4 rounded-lg mb-6">
                    <form method="GET" action="{{ route('blacklist.index') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                            <input type="text" name="search" id="search" value="{{ request('search') }}" 
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Email, domain, or reason...">
                        </div>
                        <div>
                            <label for="source" class="block text-sm font-medium text-gray-700 mb-1">Source</label>
                            <select name="source" id="source" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">All Sources</option>
                                <option value="manual" {{ request('source') === 'manual' ? 'selected' : '' }}>Manual</option>
                                <option value="bounce" {{ request('source') === 'bounce' ? 'selected' : '' }}>Bounce</option>
                                <option value="complaint" {{ request('source') === 'complaint' ? 'selected' : '' }}>Complaint</option>
                                <option value="unsubscribe" {{ request('source') === 'unsubscribe' ? 'selected' : '' }}>Unsubscribe</option>
                                <option value="spam" {{ request('source') === 'spam' ? 'selected' : '' }}>Spam</option>
                                <option value="api" {{ request('source') === 'api' ? 'selected' : '' }}>API</option>
                                <option value="import" {{ request('source') === 'import' ? 'selected' : '' }}>Import</option>
                            </select>
                        </div>
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                            <select name="status" id="status" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">All Status</option>
                                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                            </select>
                        </div>
                        <div>
                            <label for="domain" class="block text-sm font-medium text-gray-700 mb-1">Domain</label>
                            <select name="domain" id="domain" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">All Domains</option>
                                @foreach($domains as $domain)
                                    <option value="{{ $domain }}" {{ request('domain') === $domain ? 'selected' : '' }}>{{ $domain }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="lg:col-span-4 flex space-x-2">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                                Filter
                            </button>
                            <a href="{{ route('blacklist.index') }}" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                                Clear
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Bulk Actions -->
                <div class="mb-4" x-data="{ selectedAll: false, selectedItems: [] }">
                    <div class="flex items-center space-x-4 mb-4">
                        <label class="flex items-center">
                            <input type="checkbox" x-model="selectedAll" @change="selectedAll ? selectedItems = {{ $blacklistedEmails->pluck('id') }} : selectedItems = []" class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                            <span class="ml-2 text-sm text-gray-700">Select All</span>
                        </label>
                        <div x-show="selectedItems.length > 0" class="flex space-x-2">
                            <form method="POST" action="{{ route('blacklist.bulk-remove') }}" class="inline">
                                @csrf
                                <input type="hidden" name="email_ids" x-bind:value="JSON.stringify(selectedItems)">
                                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm" 
                                        onclick="return confirm('Are you sure you want to remove these emails from blacklist?')">
                                    Remove Selected
                                </button>
                            </form>
                            <form method="POST" action="{{ route('blacklist.bulk-activate') }}" class="inline">
                                @csrf
                                <input type="hidden" name="email_ids" x-bind:value="JSON.stringify(selectedItems)">
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm">
                                    Activate Selected
                                </button>
                            </form>
                            <form method="POST" action="{{ route('blacklist.bulk-deactivate') }}" class="inline">
                                @csrf
                                <input type="hidden" name="email_ids" x-bind:value="JSON.stringify(selectedItems)">
                                <button type="submit" class="bg-yellow-600 hover:bg-yellow-700 text-white px-3 py-1 rounded text-sm">
                                    Deactivate Selected
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Blacklist Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <input type="checkbox" x-model="selectedAll" @change="selectedAll ? selectedItems = {{ $blacklistedEmails->pluck('id') }} : selectedItems = []" class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'email', 'sort_order' => request('sort_by') === 'email' && request('sort_order') === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-700">
                                        Email
                                        @if(request('sort_by') === 'email')
                                            <span class="ml-1">{{ request('sort_order') === 'asc' ? '↑' : '↓' }}</span>
                                        @endif
                                    </a>
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Domain</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reason</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Source</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'blacklisted_at', 'sort_order' => request('sort_by') === 'blacklisted_at' && request('sort_order') === 'asc' ? 'desc' : 'asc']) }}" class="hover:text-gray-700">
                                        Blacklisted At
                                        @if(request('sort_by') === 'blacklisted_at')
                                            <span class="ml-1">{{ request('sort_order') === 'asc' ? '↑' : '↓' }}</span>
                                        @endif
                                    </a>
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expires At</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($blacklistedEmails as $blacklist)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <input type="checkbox" x-model="selectedItems" value="{{ $blacklist->id }}" class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">{{ $blacklist->email }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">{{ $blacklist->domain }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900">{{ $blacklist->reason ?: 'No reason provided' }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                        @if($blacklist->source === 'manual') bg-blue-100 text-blue-800
                                        @elseif($blacklist->source === 'bounce') bg-red-100 text-red-800
                                        @elseif($blacklist->source === 'complaint') bg-orange-100 text-orange-800
                                        @elseif($blacklist->source === 'unsubscribe') bg-purple-100 text-purple-800
                                        @elseif($blacklist->source === 'spam') bg-yellow-100 text-yellow-800
                                        @else bg-gray-100 text-gray-800
                                        @endif">
                                        {{ ucfirst($blacklist->source) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                        @if($blacklist->status_color === 'red') bg-red-100 text-red-800
                                        @elseif($blacklist->status_color === 'yellow') bg-yellow-100 text-yellow-800
                                        @else bg-gray-100 text-gray-800
                                        @endif">
                                        {{ $blacklist->status_badge }}
                                    </span>
                                    @if($blacklist->is_temporary && $blacklist->days_until_expiry !== null)
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ $blacklist->days_until_expiry > 0 ? $blacklist->days_until_expiry . ' days left' : 'Expired' }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $blacklist->blacklisted_at ? $blacklist->blacklisted_at->format('M j, Y H:i') : 'N/A' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    @if($blacklist->expires_at)
                                        {{ $blacklist->expires_at->format('M j, Y H:i') }}
                                    @else
                                        <span class="text-gray-500">Never</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex justify-end space-x-2">
                                        <a href="{{ route('blacklist.edit', $blacklist) }}" class="text-blue-600 hover:text-blue-900">Edit</a>
                                        <form method="POST" action="{{ route('blacklist.toggle-status', $blacklist) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-yellow-600 hover:text-yellow-900">
                                                {{ $blacklist->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                        @if($blacklist->is_temporary)
                                            <form method="POST" action="{{ route('blacklist.extend-expiry', $blacklist) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="days" value="30">
                                                <button type="submit" class="text-green-600 hover:text-green-900">Extend</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('blacklist.remove-expiry', $blacklist) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="text-purple-600 hover:text-purple-900">Make Permanent</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('blacklist.destroy', $blacklist) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900" 
                                                    onclick="return confirm('Are you sure you want to remove this email from blacklist?')">
                                                Remove
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="px-6 py-4 text-center text-gray-500">
                                    No blacklisted emails found.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="mt-6">
                    {{ $blacklistedEmails->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 