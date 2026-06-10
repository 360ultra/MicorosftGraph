@extends('layouts.app')

@section('title', 'Geographic Locations')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">Geographic Locations</h2>
                        <p class="text-gray-600 mt-1">Manage geographic locations for email targeting</p>
                    </div>
                    <a href="{{ route('geos.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200">
                        Add New Geo
                    </a>
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                    <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                        <div class="flex items-center">
                            <div class="p-2 bg-blue-100 rounded-lg">
                                <span class="text-blue-600">🌍</span>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-blue-600">Total Geos</p>
                                <p class="text-2xl font-bold text-blue-900">{{ $geos->count() }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                        <div class="flex items-center">
                            <div class="p-2 bg-green-100 rounded-lg">
                                <span class="text-green-600">✅</span>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-green-600">Active</p>
                                <p class="text-2xl font-bold text-green-900">{{ $geos->where('is_active', true)->count() }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                        <div class="flex items-center">
                            <div class="p-2 bg-yellow-100 rounded-lg">
                                <span class="text-yellow-600">⏸️</span>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-yellow-600">Inactive</p>
                                <p class="text-2xl font-bold text-yellow-900">{{ $geos->where('is_active', false)->count() }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                        <div class="flex items-center">
                            <div class="p-2 bg-purple-100 rounded-lg">
                                <span class="text-purple-600">👥</span>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-purple-600">Used in Lists</p>
                                <p class="text-2xl font-bold text-purple-900">{{ $geos->sum('email_lists_count') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Success/Error Messages -->
                @if(session('success'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                        {{ session('error') }}
                    </div>
                @endif

                <!-- Geos Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Location
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Country Code
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Description
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Status
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Email Lists
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Created
                                </th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($geos as $geo)
                            <tr class="hover:bg-gray-50 transition duration-150">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10">
                                            <div class="h-10 w-10 rounded-full bg-gray-100 flex items-center justify-center overflow-hidden">
                                                @if(in_array(strtolower($geo->country_code), ['us', 'ca', 'mx', 'gb', 'de', 'fr', 'it', 'es', 'nl', 'be', 'ch', 'at', 'se', 'no', 'dk', 'fi', 'pl', 'cz', 'hu', 'ro', 'au', 'nz', 'jp', 'kr', 'cn', 'in', 'sg', 'my', 'th', 'ph', 'br', 'ar', 'cl', 'co', 'pe', 'za', 'eg', 'ng', 'ke', 'gh', 'il', 'sa', 'ae', 'tr', 'na', 'eu', 'ap', 'la', 'me', 'af', 'gl']))
                                                    <span class="fi fi-{{ strtolower($geo->country_code) }}" style="font-size: 1.5rem;"></span>
                                                @else
                                                    <span style="font-size: 1.5rem;">🏳️</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900">{{ $geo->name }}</div>
                                            <div class="text-sm text-gray-500">{{ $geo->country_code }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div class="flex items-center">
                                        @if(in_array(strtolower($geo->country_code), ['us', 'ca', 'mx', 'gb', 'de', 'fr', 'it', 'es', 'nl', 'be', 'ch', 'at', 'se', 'no', 'dk', 'fi', 'pl', 'cz', 'hu', 'ro', 'au', 'nz', 'jp', 'kr', 'cn', 'in', 'sg', 'my', 'th', 'ph', 'br', 'ar', 'cl', 'co', 'pe', 'za', 'eg', 'ng', 'ke', 'gh', 'il', 'sa', 'ae', 'tr', 'na', 'eu', 'ap', 'la', 'me', 'af', 'gl']))
                                            <span class="fi fi-{{ strtolower($geo->country_code) }} mr-2" style="font-size: 1.2rem;"></span>
                                        @else
                                            <span class="mr-2">🏳️</span>
                                        @endif
                                        <span class="font-mono">{{ $geo->country_code }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $geo->description ?? 'No description' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <form action="{{ route('geos.toggle-status', $geo) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium transition duration-200 {{ $geo->is_active ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-red-100 text-red-800 hover:bg-red-200' }}">
                                            {{ $geo->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        {{ $geo->email_lists_count ?? 0 }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $geo->created_at->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex items-center justify-end space-x-2">
                                        <a href="{{ route('geos.edit', $geo) }}" class="text-blue-600 hover:text-blue-900 transition duration-200">
                                            Edit
                                        </a>
                                        <form action="{{ route('geos.destroy', $geo) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this geo?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900 transition duration-200">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center">
                                    <div class="text-gray-500">
                                        <span style="font-size: 3rem;">🌍</span>
                                        <p class="text-lg font-medium">No geographic locations found</p>
                                        <p class="text-sm">Get started by adding your first geographic location.</p>
                                        <a href="{{ route('geos.create') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition duration-200">
                                            Add First Geo
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                @if($geos->hasPages())
                    <div class="mt-6">
                        {{ $geos->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection 