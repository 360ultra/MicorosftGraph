

<?php $__env->startSection('header'); ?>
<h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <?php echo e(__('Create Offer')); ?>

        </h2>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <!-- Header -->
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-900">Create Offer</h1>
                            <p class="text-gray-600 mt-1">Add a new offer to your campaign arsenal</p>
                        </div>
                        <a href="<?php echo e(route('offers.index')); ?>" 
                           class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                            Back to Offers
                        </a>
                    </div>

                    <!-- Network Import Section -->
                    <?php if($networks->count() > 0): ?>
                        <div class="mb-8 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                            <h3 class="text-lg font-medium text-blue-900 mb-4">Import from Network</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="import_network" class="block text-sm font-medium text-blue-700">Select Network</label>
                                    <select id="import_network" class="mt-1 block w-full border-blue-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">Choose a network to import from...</option>
                                        <?php $__currentLoopData = $networks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $network): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($network->id); ?>"><?php echo e($network->name); ?> (<?php echo e(ucfirst($network->type)); ?>)</option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                </div>
                                <div>
                                    <label for="import_offer_ids" class="block text-sm font-medium text-blue-700">Offer IDs (comma-separated)</label>
                                    <input type="text" id="import_offer_ids" placeholder="123, 456, 789" 
                                           class="mt-1 block w-full border-blue-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                </div>
                            </div>
                            <div class="mt-4">
                                <button type="button" id="import_offers" 
                                        class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                    Import Offers
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Import Log Viewer -->
                    <div class="mb-8 p-4 bg-gray-50 border border-gray-200 rounded-lg">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Import Log</h3>
                        
                        <!-- Log Viewer -->
                        <div id="logViewer" class="hidden">
                            <div class="bg-gray-900 text-green-400 p-4 rounded-lg font-mono text-sm h-64 overflow-y-auto">
                                <div id="logContent"></div>
                            </div>
                            <div class="mt-2 flex justify-between items-center">
                                <button onclick="clearLog()" class="text-sm text-gray-600 hover:text-gray-800">
                                    Clear Log
                                </button>
                                <button onclick="toggleLogViewer()" class="text-sm text-gray-600 hover:text-gray-800">
                                    Hide Log
                                </button>
                            </div>
                        </div>
                        
                        <!-- Show Log Button -->
                        <button onclick="toggleLogViewer()" id="showLogBtn" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm">
                            Show Import Log
                        </button>
                    </div>

                    <form action="<?php echo e(route('offers.store')); ?>" method="POST" x-data="offerForm()">
                        <?php echo csrf_field(); ?>
                        
                        <?php if($errors->any()): ?>
                            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                                <ul class="list-disc list-inside">
                                    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <li><?php echo e($error); ?></li>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <!-- Offer Details -->
                        <div class="mb-8">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Offer Details</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                                        Offer Name *
                                    </label>
                                    <input type="text" id="name" name="name" value="<?php echo e(old('name')); ?>" required
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                           placeholder="Enter offer name">
                                </div>

                                <div>
                                    <label for="category" class="block text-sm font-medium text-gray-700 mb-2">
                                        Category
                                    </label>
                                    <select id="category" name="category"
                                            class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">Select category</option>
                                        <option value="discount" <?php echo e(old('category') == 'discount' ? 'selected' : ''); ?>>Discount</option>
                                        <option value="free_trial" <?php echo e(old('category') == 'free_trial' ? 'selected' : ''); ?>>Free Trial</option>
                                        <option value="bonus" <?php echo e(old('category') == 'bonus' ? 'selected' : ''); ?>>Bonus</option>
                                        <option value="limited_time" <?php echo e(old('category') == 'limited_time' ? 'selected' : ''); ?>>Limited Time</option>
                                        <option value="exclusive" <?php echo e(old('category') == 'exclusive' ? 'selected' : ''); ?>>Exclusive</option>
                                        <option value="referral" <?php echo e(old('category') == 'referral' ? 'selected' : ''); ?>>Referral</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mt-6">
                                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                                    Description
                                </label>
                                <textarea id="description" name="description" rows="3"
                                          class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                          placeholder="Describe this offer"><?php echo e(old('description')); ?></textarea>
                            </div>
                        </div>

                        <!-- Offer Content -->
                        <div class="mb-8">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Offer Content</h3>
                            
                            <div class="mb-6">
                                <label for="headline" class="block text-sm font-medium text-gray-700 mb-2">
                                    Headline *
                                </label>
                                <input type="text" id="headline" name="headline" value="<?php echo e(old('headline')); ?>" required
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="Enter compelling headline">
                            </div>

                            <div class="mb-6">
                                <label for="subheadline" class="block text-sm font-medium text-gray-700 mb-2">
                                    Subheadline
                                </label>
                                <input type="text" id="subheadline" name="subheadline" value="<?php echo e(old('subheadline')); ?>"
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="Supporting text">
                            </div>

                            <div class="mb-6">
                                <label for="offer_text" class="block text-sm font-medium text-gray-700 mb-2">
                                    Offer Text *
                                </label>
                                <textarea id="offer_text" name="offer_text" rows="4" required
                                          class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                          placeholder="Describe the offer details..."><?php echo e(old('offer_text')); ?></textarea>
                            </div>

                            <div class="mb-6">
                                <label for="call_to_action" class="block text-sm font-medium text-gray-700 mb-2">
                                    Call to Action *
                                </label>
                                <input type="text" id="call_to_action" name="call_to_action" value="<?php echo e(old('call_to_action')); ?>" required
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="e.g., Get Started Now, Claim Offer, Learn More">
                            </div>
                        </div>

                        <!-- Offer Settings -->
                        <div class="mb-8">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Offer Settings</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="discount_percentage" class="block text-sm font-medium text-gray-700 mb-2">
                                        Discount Percentage
                                    </label>
                                    <input type="number" id="discount_percentage" name="discount_percentage" value="<?php echo e(old('discount_percentage')); ?>" min="0" max="100"
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                           placeholder="e.g., 20">
                                    <p class="mt-1 text-sm text-gray-500">Leave empty if not a percentage discount</p>
                                </div>

                                <div>
                                    <label for="discount_amount" class="block text-sm font-medium text-gray-700 mb-2">
                                        Discount Amount
                                    </label>
                                    <input type="number" id="discount_amount" name="discount_amount" value="<?php echo e(old('discount_amount')); ?>" min="0" step="0.01"
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                           placeholder="e.g., 50.00">
                                    <p class="mt-1 text-sm text-gray-500">Leave empty if not a fixed amount discount</p>
                                </div>
                            </div>

                            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="valid_from" class="block text-sm font-medium text-gray-700 mb-2">
                                        Valid From
                                    </label>
                                    <input type="datetime-local" id="valid_from" name="valid_from" value="<?php echo e(old('valid_from')); ?>"
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                </div>

                                <div>
                                    <label for="valid_until" class="block text-sm font-medium text-gray-700 mb-2">
                                        Valid Until
                                    </label>
                                    <input type="datetime-local" id="valid_until" name="valid_until" value="<?php echo e(old('valid_until')); ?>"
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                </div>
                            </div>

                            <div class="mt-6">
                                <label for="max_uses" class="block text-sm font-medium text-gray-700 mb-2">
                                    Maximum Uses
                                </label>
                                <input type="number" id="max_uses" name="max_uses" value="<?php echo e(old('max_uses')); ?>" min="0"
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="Leave empty for unlimited">
                                <p class="mt-1 text-sm text-gray-500">Leave empty for unlimited uses</p>
                            </div>
                        </div>

                        <!-- Tracking & Analytics -->
                        <div class="mb-8">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Tracking & Analytics</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="tracking_code" class="block text-sm font-medium text-gray-700 mb-2">
                                        Tracking Code
                                    </label>
                                    <input type="text" id="tracking_code" name="tracking_code" value="<?php echo e(old('tracking_code')); ?>"
                                           class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                           placeholder="e.g., SUMMER2024, WELCOME10">
                                    <p class="mt-1 text-sm text-gray-500">Optional tracking code for analytics</p>
                                </div>

                                <div>
                                    <label for="priority" class="block text-sm font-medium text-gray-700 mb-2">
                                        Priority
                                    </label>
                                    <select id="priority" name="priority"
                                            class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                        <option value="low" <?php echo e(old('priority') == 'low' ? 'selected' : ''); ?>>Low</option>
                                        <option value="medium" <?php echo e(old('priority') == 'medium' ? 'selected' : ''); ?>>Medium</option>
                                        <option value="high" <?php echo e(old('priority') == 'high' ? 'selected' : ''); ?>>High</option>
                                        <option value="urgent" <?php echo e(old('priority') == 'urgent' ? 'selected' : ''); ?>>Urgent</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mt-6 space-y-4">
                                <div class="flex items-center">
                                    <input id="is_active" name="is_active" type="checkbox" value="1" checked
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                    <label for="is_active" class="ml-3 block text-sm font-medium text-gray-700">
                                        Active offer
                                    </label>
                                </div>
                                
                                <div class="flex items-center">
                                    <input id="requires_optin" name="requires_optin" type="checkbox" value="1"
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                    <label for="requires_optin" class="ml-3 block text-sm font-medium text-gray-700">
                                        Requires opt-in confirmation
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="flex justify-end space-x-3">
                            <a href="<?php echo e(route('offers.index')); ?>" 
                               class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-md">
                                Cancel
                            </a>
                            <button type="submit" name="action" value="draft"
                                    class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md">
                                Save as Draft
                            </button>
                            <button type="submit" name="action" value="publish"
                                    class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-md">
                                Create Offer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function offerForm() {
            return {
                init() {
                    // Initialize form logic here
                }
            }
        }

        // Log viewer functionality
        function toggleLogViewer() {
            const logViewer = document.getElementById('logViewer');
            const showLogBtn = document.getElementById('showLogBtn');
            
            if (logViewer.classList.contains('hidden')) {
                logViewer.classList.remove('hidden');
                showLogBtn.textContent = 'Hide Import Log';
                // Start polling for logs
                startLogPolling();
            } else {
                logViewer.classList.add('hidden');
                showLogBtn.textContent = 'Show Import Log';
                // Stop polling
                stopLogPolling();
            }
        }

        function clearLog() {
            document.getElementById('logContent').innerHTML = '';
        }

        function addLogEntry(message, type = 'info') {
            const logContent = document.getElementById('logContent');
            const timestamp = new Date().toLocaleTimeString();
            const color = type === 'error' ? 'text-red-400' : type === 'warning' ? 'text-yellow-400' : 'text-green-400';
            
            logContent.innerHTML += `<div class="${color}">[${timestamp}] ${message}</div>`;
            logContent.scrollTop = logContent.scrollHeight;
        }

        let logPollingInterval;

        function startLogPolling() {
            addLogEntry('Log viewer started. Monitoring for import activity...');
            logPollingInterval = setInterval(() => {
                // Poll for new log entries (this would need a backend endpoint)
                fetch('/api/logs/latest')
                    .then(response => response.json())
                    .then(data => {
                        if (data.logs && data.logs.length > 0) {
                            data.logs.forEach(log => {
                                addLogEntry(log.message, log.level);
                            });
                        }
                    })
                    .catch(error => {
                        // Silently handle errors for polling
                    });
            }, 2000);
        }

        function stopLogPolling() {
            if (logPollingInterval) {
                clearInterval(logPollingInterval);
                logPollingInterval = null;
            }
        }

        <?php if($networks->count() > 0): ?>
            document.getElementById('import_offers').addEventListener('click', function() {
                const networkId = document.getElementById('import_network').value;
                const offerIds = document.getElementById('import_offer_ids').value;
                
                if (!networkId || !offerIds) {
                    alert('Please select a network and enter offer IDs');
                    return;
                }
                
                // Show log viewer and start logging
                if (document.getElementById('logViewer').classList.contains('hidden')) {
                    toggleLogViewer();
                }
                
                addLogEntry('Starting offer import process...');
                addLogEntry(`Network ID: ${networkId}`);
                addLogEntry(`Offer IDs: ${offerIds}`);
                
                if (confirm('Are you sure you want to import these offers?')) {
                    addLogEntry('User confirmed import. Proceeding...');
                    
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '<?php echo e(route("offers.import")); ?>';
                    
                    const csrfToken = document.createElement('input');
                    csrfToken.type = 'hidden';
                    csrfToken.name = '_token';
                    csrfToken.value = '<?php echo e(csrf_token()); ?>';
                    form.appendChild(csrfToken);
                    
                    const networkInput = document.createElement('input');
                    networkInput.type = 'hidden';
                    networkInput.name = 'network_id';
                    networkInput.value = networkId;
                    form.appendChild(networkInput);
                    
                    const offerIdsArray = offerIds.split(',').map(id => id.trim()).filter(id => id);
                    addLogEntry(`Processing ${offerIdsArray.length} offer IDs...`);
                    
                    offerIdsArray.forEach((offerId, index) => {
                        const offerInput = document.createElement('input');
                        offerInput.type = 'hidden';
                        offerInput.name = 'offer_ids[]';
                        offerInput.value = offerId;
                        form.appendChild(offerInput);
                        addLogEntry(`Added offer ID ${index + 1}: ${offerId}`);
                    });
                    
                    addLogEntry('Submitting import request...');
                    document.body.appendChild(form);
                    form.submit();
                } else {
                    addLogEntry('Import cancelled by user.', 'warning');
                }
            });
        <?php endif; ?>
    </script>
<?php $__env->stopSection(); ?> 
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\Users\hp\Desktop\MTM_SMTP_PRO\resources\views/offers/create.blade.php ENDPATH**/ ?>