@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">{{ $smtpAccount->email }}</h1>
                        <p class="text-gray-600 mt-1">SMTP Account Details</p>
                    </div>
                    <div class="flex space-x-3">
                        <a href="{{ route('smtp-accounts.edit', $smtpAccount) }}" 
                           class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
                            Edit Account
                        </a>
                        <a href="{{ route('smtp-accounts.index') }}" 
                           class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                            Back to Accounts
                        </a>
                    </div>
                </div>

                <!-- Account Information Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    <!-- Basic Info -->
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Basic Information</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-600">Email Address</label>
                                <p class="text-gray-900">{{ $smtpAccount->email }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Provider</label>
                                <p class="text-gray-900">{{ ucfirst($smtpAccount->provider) }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Status</label>
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    @if($smtpAccount->is_active) bg-green-100 text-green-800
                                    @else bg-red-100 text-red-800
                                    @endif">
                                    {{ $smtpAccount->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Health Score</label>
                                <div class="flex items-center">
                                    <div class="w-full bg-gray-200 rounded-full h-2 mr-2">
                                        <div class="bg-blue-600 h-2 rounded-full" style="width: {{ $smtpAccount->health_score * 100 }}%"></div>
                                    </div>
                                    <span class="text-sm text-gray-600">{{ round($smtpAccount->health_score * 100, 1) }}%</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SMTP Configuration -->
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">SMTP Configuration</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-600">SMTP Host</label>
                                <p class="text-gray-900">{{ $smtpAccount->smtp_host }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">SMTP Port</label>
                                <p class="text-gray-900">{{ $smtpAccount->smtp_port }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Encryption</label>
                                <p class="text-gray-900">{{ $smtpAccount->encryption ?: 'TLS' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Authentication</label>
                                <p class="text-gray-900">{{ $smtpAccount->auth_method ?: 'Username/Password' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Sending Statistics -->
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Sending Statistics</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-600">Daily Sent</label>
                                <p class="text-gray-900">{{ $smtpAccount->daily_sent }} / {{ $smtpAccount->daily_limit }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Weekly Sent</label>
                                <p class="text-gray-900">{{ $smtpAccount->weekly_sent }} / {{ $smtpAccount->weekly_limit }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Monthly Sent</label>
                                <p class="text-gray-900">{{ $smtpAccount->monthly_sent }} / {{ $smtpAccount->monthly_limit }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Total Sent</label>
                                <p class="text-gray-900">{{ $smtpAccount->total_sent }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Metrics -->
                <div class="mb-8">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Performance Metrics</h3>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                        <div class="bg-white p-4 rounded-lg border">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-blue-600">{{ $smtpAccount->delivery_rate ?? 0 }}%</div>
                                <div class="text-sm text-gray-600">Delivery Rate</div>
                            </div>
                        </div>
                        <div class="bg-white p-4 rounded-lg border">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-green-600">{{ $smtpAccount->open_rate ?? 0 }}%</div>
                                <div class="text-sm text-gray-600">Open Rate</div>
                            </div>
                        </div>
                        <div class="bg-white p-4 rounded-lg border">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-purple-600">{{ $smtpAccount->click_rate ?? 0 }}%</div>
                                <div class="text-sm text-gray-600">Click Rate</div>
                            </div>
                        </div>
                        <div class="bg-white p-4 rounded-lg border">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-yellow-600">{{ $smtpAccount->bounce_rate ?? 0 }}%</div>
                                <div class="text-sm text-gray-600">Bounce Rate</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="mb-8">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Activity</h3>
                    @if($smtpAccount->sendHistory()->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Campaign</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sent At</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($smtpAccount->sendHistory()->latest()->take(10)->get() as $history)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900">{{ $history->email }}</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900">{{ $history->campaign->name ?? 'N/A' }}</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                    @if($history->status === 'delivered') bg-green-100 text-green-800
                                                    @elseif($history->status === 'failed') bg-red-100 text-red-800
                                                    @else bg-yellow-100 text-yellow-800
                                                    @endif">
                                                    {{ ucfirst($history->status) }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $history->created_at->format('M d, Y H:i') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-8">
                            <div class="text-gray-500 text-lg mb-4">No recent activity</div>
                            <p class="text-sm text-gray-400">This account hasn't sent any emails yet</p>
                        </div>
                    @endif
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-wrap gap-3">
                    <button onclick="testAccount()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition duration-200">
                        Test Connection
                    </button>
                    
                    <form action="{{ route('smtp-accounts.toggle-status', $smtpAccount) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="bg-yellow-600 hover:bg-yellow-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            {{ $smtpAccount->is_active ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>
                    
                    <form action="{{ route('smtp-accounts.reset-counters', $smtpAccount) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            Reset Counters
                        </button>
                    </form>
                    
                    <form action="{{ route('smtp-accounts.destroy', $smtpAccount) }}" method="POST" class="inline" 
                          onsubmit="return confirm('Are you sure you want to delete this SMTP account?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            Delete Account
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function testAccount() {
        if (confirm('Test this SMTP account?')) {
            fetch("{{ route('smtp-accounts.test', $smtpAccount) }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json',
                }
            }).then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Test email sent successfully!');
                } else {
                    alert('Test failed: ' + data.message);
                }
            });
        }
    }
</script>
@endsection 