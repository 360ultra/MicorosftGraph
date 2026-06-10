<div class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php $__currentLoopData = $details; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div>
                <span class="font-semibold"><?php echo e($label); ?>:</span>
                <?php if(Str::contains(strtolower($label), 'link') && $value): ?>
                    <a href="<?php echo e($value); ?>" target="_blank" class="text-blue-600 underline break-all"><?php echo e($value); ?></a>
                <?php else: ?>
                    <span class="break-all"><?php echo e($value ?: 'N/A'); ?></span>
                <?php endif; ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <div class="mt-6">
        <h4 class="font-semibold text-lg mb-2">Creatives (<?php echo e($creatives->count()); ?>)</h4>
        <?php if($creatives->count()): ?>
            <div class="space-y-3">
                <?php $__currentLoopData = $creatives; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $creative): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="border rounded p-3 bg-gray-50">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="font-semibold">Creative #<?php echo e($loop->iteration); ?></span>
                                <?php if($creative->file_name): ?>
                                    <span class="ml-2 text-sm text-gray-600">(<?php echo e($creative->file_name); ?>)</span>
                                <?php endif; ?>
                                <?php if($creative->type): ?>
                                    <span class="ml-2 text-sm text-gray-500"><?php echo e(ucfirst($creative->type)); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="flex space-x-2">
                                <?php if($creative->content): ?>
                                    <button onclick="copyCreativeCode(<?php echo e($creative->id); ?>)" 
                                            class="bg-blue-600 hover:bg-blue-700 text-white text-xs px-3 py-1 rounded">
                                        Copy Code
                                    </button>
                                    <button onclick="previewCreativeHtml(<?php echo e($creative->id); ?>)" 
                                            class="bg-green-600 hover:bg-green-700 text-white text-xs px-3 py-1 rounded">
                                        Preview HTML
                                    </button>
                                <?php endif; ?>
                                <?php if($creative->file_path): ?>
                                    <a href="<?php echo e(Storage::url($creative->file_path)); ?>" target="_blank"
                                       class="bg-purple-600 hover:bg-purple-700 text-white text-xs px-3 py-1 rounded">
                                        Download
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php else: ?>
            <div class="text-gray-500">No creatives found for this offer.</div>
        <?php endif; ?>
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
</script> <?php /**PATH C:\Users\hp\Desktop\MTM_SMTP_PRO\resources\views/offers/partials/preview.blade.php ENDPATH**/ ?>