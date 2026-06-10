@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">{{ $emailList->name }}</h1>
                        <p class="text-gray-600 mt-1">Email List Details</p>
                    </div>
                    <div class="flex space-x-3">
                        <a href="{{ route('email-lists.edit', $emailList) }}" 
                           class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
                            Edit List
                        </a>
                        <a href="{{ route('email-lists.index') }}" 
                           class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                            Back to Lists
                        </a>
                    </div>
                </div>

                <!-- List Information Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    <!-- Basic Info -->
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Basic Information</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-600">List Name</label>
                                <p class="text-gray-900">{{ $emailList->name }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Category</label>
                                <p class="text-gray-900">{{ $emailList->category ? ucfirst($emailList->category) : 'No category' }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">ISP</label>
                                <p class="text-gray-900">
                                    @if($emailList->isp)
                                        {{ $emailList->isp->name }} ({{ $emailList->isp->country_code }})
                                        @if($emailList->isp->domain)
                                            <br><span class="text-sm text-gray-500">Domain: {{ $emailList->isp->domain }}</span>
                                        @else
                                            <br><span class="text-sm text-gray-500">All domains accepted</span>
                                        @endif
                                    @else
                                        No ISP assigned
                                    @endif
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Geographic Location</label>
                                <p class="text-gray-900">
                                    @if($emailList->geo)
                                        {{ $emailList->geo->name }} ({{ $emailList->geo->country_code }})
                                    @else
                                        No location assigned
                                    @endif
                                </p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Description</label>
                                <p class="text-gray-900">{{ $emailList->description ?: 'No description' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Statistics -->
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Statistics</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-600">Total Emails</label>
                                <p class="text-gray-900">{{ $emailList->emails()->count() }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Valid Emails</label>
                                <p class="text-gray-900">{{ $emailList->emails()->where('is_valid', true)->count() }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Invalid Emails</label>
                                <p class="text-gray-900">{{ $emailList->emails()->where('is_valid', false)->count() }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Validation Rate</label>
                                <p class="text-gray-900">
                                    @php
                                        $total = $emailList->emails()->count();
                                        $valid = $emailList->emails()->where('is_valid', true)->count();
                                        $rate = $total > 0 ? round(($valid / $total) * 100, 1) : 0;
                                    @endphp
                                    {{ $rate }}%
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Metadata -->
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Metadata</h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-gray-600">Created</label>
                                <p class="text-gray-900">{{ $emailList->created_at->format('M j, Y g:i A') }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Last Updated</label>
                                <p class="text-gray-900">{{ $emailList->updated_at->format('M j, Y g:i A') }}</p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-gray-600">Last Validated</label>
                                <p class="text-gray-900">{{ $emailList->last_validated_at ? $emailList->last_validated_at->format('M j, Y g:i A') : 'Never' }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Email List Table -->
                <div class="mb-8">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Email Addresses</h3>
                        <div class="flex space-x-2">
                            <button onclick="exportList()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition duration-200">
                                Export List
                            </button>
                            <button onclick="validateList()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
                                Validate All
                            </button>
                        </div>
                    </div>

                    @if($emailList->emails()->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ISP</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Geo</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Added</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($emailList->emails()->paginate(50) as $email)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900">{{ $email->email }}</div>
                                                @if($email->name)
                                                    <div class="text-sm text-gray-500">{{ $email->name }}</div>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                    @if($email->is_valid) bg-green-100 text-green-800
                                                    @else bg-red-100 text-red-800
                                                    @endif">
                                                    {{ $email->is_valid ? 'Valid' : 'Invalid' }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $email->isp ?? 'Unknown' }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $email->geo ?? 'Unknown' }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $email->created_at->format('M d, Y') }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <button onclick="validateEmail({{ $email->id }})" class="text-blue-600 hover:text-blue-900 mr-3">
                                                    Validate
                                                </button>
                                                <button onclick="removeEmail({{ $email->id }})" class="text-red-600 hover:text-red-900">
                                                    Remove
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-4">
                            {{ $emailList->emails()->paginate(50)->links() }}
                        </div>
                    @else
                        <div class="text-center py-8">
                            <div class="text-gray-500 text-lg mb-4">No emails in this list</div>
                            <p class="text-sm text-gray-400">Add some email addresses to get started</p>
                        </div>
                    @endif
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-wrap gap-3">
                    <form action="{{ route('email-lists.destroy', $emailList) }}" method="POST" class="inline" 
                          onsubmit="return confirm('Are you sure you want to delete this email list?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg transition duration-200">
                            Delete List
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function exportList() {
        if (confirm('Export this email list?')) {
            window.location.href = "{{ route('email-lists.export', $emailList) }}";
        }
    }

    function validateList() {
        if (confirm('Validate all emails in this list?')) {
            fetch("{{ route('email-lists.validate', $emailList) }}", {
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
                    alert('Validation failed: ' + data.message);
                }
            });
        }
    }

    function validateEmail(emailId) {
        fetch(`/email-lists/validate-email/${emailId}`, {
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
                alert('Validation failed: ' + data.message);
            }
        });
    }

    function removeEmail(emailId) {
        if (confirm('Remove this email from the list?')) {
            fetch(`/email-lists/remove-email/${emailId}`, {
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
                    alert('Failed to remove email: ' + data.message);
                }
            });
        }
    }
</script>
@endsection 