@extends('layouts.app')

@section('title', 'Create ISP')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">Create New ISP</h2>
                        <p class="text-gray-600 mt-1">Add a new Internet Service Provider to your system</p>
                    </div>
                    <a href="{{ route('isps.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md transition duration-200">
                        Back to ISPs
                    </a>
                </div>

                @if($errors->any())
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                        <ul class="list-disc list-inside">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('isps.store') }}" method="POST" class="space-y-6">
                    @csrf
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Basic Information -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-medium text-gray-900 border-b border-gray-200 pb-2">Basic Information</h3>
                            
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">ISP Name *</label>
                                <input type="text" name="name" id="name" value="{{ old('name') }}" required
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="e.g., Comcast, Verizon, AT&T">
                            </div>

                            <div>
                                <label for="domain" class="block text-sm font-medium text-gray-700 mb-1">Domain (Optional)</label>
                                <input type="text" name="domain" id="domain" value="{{ old('domain') }}"
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="e.g., comcast.com, verizon.com">
                                <p class="text-xs text-gray-500 mt-1">Leave blank to accept emails from all domains. If specified, only emails from this domain will be accepted.</p>
                            </div>

                            <div>
                                <label for="country_code" class="block text-sm font-medium text-gray-700 mb-1">Country *</label>
                                <select name="country_code" id="country_code" required
                                        class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Country</option>
                                    @foreach($countries as $code => $name)
                                        <option value="{{ $code }}" {{ old('country_code') == $code ? 'selected' : '' }}>
                                            {{ $name }} ({{ $code }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                                <textarea name="description" id="description" rows="3"
                                          class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                          placeholder="Brief description of the ISP...">{{ old('description') }}</textarea>
                            </div>
                        </div>

                        <!-- Performance Metrics -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-medium text-gray-900 border-b border-gray-200 pb-2">Performance Metrics</h3>
                            
                            <div>
                                <label for="deliverability_score" class="block text-sm font-medium text-gray-700 mb-1">Deliverability Score</label>
                                <div class="relative">
                                    <input type="number" name="deliverability_score" id="deliverability_score" 
                                           value="{{ old('deliverability_score', 0.00) }}" step="0.01" min="0" max="1"
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 pr-8">
                                    <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                                        <span class="text-gray-500 text-sm">%</span>
                                    </div>
                                </div>
                                <p class="text-xs text-gray-500 mt-1">Value between 0.00 and 1.00 (0-100%)</p>
                            </div>

                            <div>
                                <label for="bounce_rate" class="block text-sm font-medium text-gray-700 mb-1">Bounce Rate</label>
                                <div class="relative">
                                    <input type="number" name="bounce_rate" id="bounce_rate" 
                                           value="{{ old('bounce_rate', 0.00) }}" step="0.01" min="0" max="1"
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 pr-8">
                                    <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                                        <span class="text-gray-500 text-sm">%</span>
                                    </div>
                                </div>
                                <p class="text-xs text-gray-500 mt-1">Value between 0.00 and 1.00 (0-100%)</p>
                            </div>

                            <div>
                                <label for="spam_score" class="block text-sm font-medium text-gray-700 mb-1">Spam Score</label>
                                <div class="relative">
                                    <input type="number" name="spam_score" id="spam_score" 
                                           value="{{ old('spam_score', 0.00) }}" step="0.01" min="0" max="1"
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 pr-8">
                                    <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                                        <span class="text-gray-500 text-sm">%</span>
                                    </div>
                                </div>
                                <p class="text-xs text-gray-500 mt-1">Value between 0.00 and 1.00 (0-100%)</p>
                            </div>
                        </div>
                    </div>

                    <!-- Limits -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="daily_limit" class="block text-sm font-medium text-gray-700 mb-1">Daily Limit</label>
                            <input type="number" name="daily_limit" id="daily_limit" 
                                   value="{{ old('daily_limit', 0) }}" min="0"
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="0 for unlimited">
                            <p class="text-xs text-gray-500 mt-1">Maximum emails per day (0 = unlimited)</p>
                        </div>

                        <div>
                            <label for="monthly_limit" class="block text-sm font-medium text-gray-700 mb-1">Monthly Limit</label>
                            <input type="number" name="monthly_limit" id="monthly_limit" 
                                   value="{{ old('monthly_limit', 0) }}" min="0"
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="0 for unlimited">
                            <p class="text-xs text-gray-500 mt-1">Maximum emails per month (0 = unlimited)</p>
                        </div>
                    </div>

                    <!-- Additional Information -->
                    <div>
                        <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <textarea name="notes" id="notes" rows="3"
                                  class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                  placeholder="Additional notes or comments...">{{ old('notes') }}</textarea>
                    </div>

                    <!-- Status -->
                    <div class="flex items-center">
                        <input type="checkbox" name="is_active" id="is_active" value="1" 
                               {{ old('is_active', true) ? 'checked' : '' }}
                               class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        <label for="is_active" class="ml-2 block text-sm text-gray-900">
                            Active ISP
                        </label>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex justify-end space-x-3 pt-6 border-t border-gray-200">
                        <a href="{{ route('isps.index') }}" 
                           class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md transition duration-200">
                            Cancel
                        </a>
                        <button type="submit" 
                                class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md transition duration-200">
                            Create ISP
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-format percentage inputs
document.querySelectorAll('input[type="number"]').forEach(input => {
    input.addEventListener('blur', function() {
        if (this.name.includes('score') || this.name.includes('rate')) {
            const value = parseFloat(this.value);
            if (!isNaN(value) && value >= 0 && value <= 1) {
                this.value = value.toFixed(2);
            }
        }
    });
});

// Auto-generate domain from name
document.getElementById('name').addEventListener('blur', function() {
    const name = this.value.toLowerCase().replace(/[^a-z0-9]/g, '');
    const domainField = document.getElementById('domain');
    if (name && !domainField.value) {
        domainField.value = name + '.com';
    }
});
</script>
@endsection 