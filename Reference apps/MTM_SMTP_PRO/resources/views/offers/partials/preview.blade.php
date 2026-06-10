<div class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($details as $label => $value)
            <div>
                <span class="font-semibold">{{ $label }}:</span>
                @if(Str::contains(strtolower($label), 'link') && $value)
                    <a href="{{ $value }}" target="_blank" class="text-blue-600 underline break-all">{{ $value }}</a>
                @else
                    <span class="break-all">{{ $value ?: 'N/A' }}</span>
                @endif
            </div>
        @endforeach
    </div>

    <div class="mt-6">
        <h4 class="font-semibold text-lg mb-2">Creatives ({{ $creatives->count() }})</h4>
        @if($creatives->count())
            <div class="space-y-3">
                @foreach($creatives as $creative)
                    <div class="border rounded p-3 bg-gray-50">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="font-semibold">Creative #{{ $loop->iteration }}</span>
                                @if($creative->file_name)
                                    <span class="ml-2 text-sm text-gray-600">({{ $creative->file_name }})</span>
                                @endif
                                @if($creative->type)
                                    <span class="ml-2 text-sm text-gray-500">{{ ucfirst($creative->type) }}</span>
                                @endif
                            </div>
                            <div class="flex space-x-2">
                                @if($creative->content)
                                    <button onclick="copyCreativeCode({{ $creative->id }})" 
                                            class="bg-blue-600 hover:bg-blue-700 text-white text-xs px-3 py-1 rounded">
                                        Copy Code
                                    </button>
                                    <button onclick="previewCreativeHtml({{ $creative->id }})" 
                                            class="bg-green-600 hover:bg-green-700 text-white text-xs px-3 py-1 rounded">
                                        Preview HTML
                                    </button>
                                @endif
                                @if($creative->file_path)
                                    <a href="{{ Storage::url($creative->file_path) }}" target="_blank"
                                       class="bg-purple-600 hover:bg-purple-700 text-white text-xs px-3 py-1 rounded">
                                        Download
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-gray-500">No creatives found for this offer.</div>
        @endif
    </div>
</div>

<!-- Creative Preview Modal -->
<div id="creativePreviewModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-10 mx-auto p-5 border w-11/12 md:w-4/5 lg:w-3/4 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">Creative Preview</h3>
                <button onclick="closeCreativePreviewModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <div id="creativePreviewContent" class="bg-white border rounded max-h-96 overflow-y-auto">
                <!-- Creative HTML will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
function copyCreativeCode(creativeId) {
    fetch(`/offers/creatives/${creativeId}/content`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                navigator.clipboard.writeText(data.content).then(() => {
                    // Show success message
                    showNotification('Creative code copied to clipboard!', 'success');
                }).catch(() => {
                    // Fallback for older browsers
                    const textArea = document.createElement('textarea');
                    textArea.value = data.content;
                    document.body.appendChild(textArea);
                    textArea.select();
                    document.execCommand('copy');
                    document.body.removeChild(textArea);
                    showNotification('Creative code copied to clipboard!', 'success');
                });
            } else {
                showNotification('Error loading creative content: ' + data.message, 'error');
            }
        })
        .catch(error => {
            showNotification('Error loading creative content', 'error');
        });
}

function previewCreativeHtml(creativeId) {
    document.getElementById('creativePreviewContent').innerHTML = '<div class="text-center py-8">Loading...</div>';
    document.getElementById('creativePreviewModal').classList.remove('hidden');
    
    fetch(`/offers/creatives/${creativeId}/content`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('creativePreviewContent').innerHTML = data.content;
            } else {
                document.getElementById('creativePreviewContent').innerHTML = 
                    '<div class="text-red-600 p-4">Error loading creative content: ' + data.message + '</div>';
            }
        })
        .catch(error => {
            document.getElementById('creativePreviewContent').innerHTML = 
                '<div class="text-red-600 p-4">Error loading creative content</div>';
        });
}

function closeCreativePreviewModal() {
    document.getElementById('creativePreviewModal').classList.add('hidden');
}

// Close modal when clicking outside
document.getElementById('creativePreviewModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeCreativePreviewModal();
    }
});

function showNotification(message, type) {
    // Create notification element
    const notification = document.createElement('div');
    const bgColor = type === 'success' ? 'bg-green-600' : 'bg-red-600';
    notification.className = 'fixed top-4 right-4 z-50 px-6 py-3 rounded-lg text-white ' + bgColor;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Remove after 3 seconds
    setTimeout(() => {
        document.body.removeChild(notification);
    }, 3000);
}
</script> 