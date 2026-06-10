<?php $__env->startSection('header'); ?>
<h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <?php echo e(__('Add Network')); ?>

        </h2>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form action="<?php echo e(route('networks.store')); ?>" method="POST">
                        <?php echo csrf_field(); ?>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Basic Information -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-medium text-gray-900">Basic Information</h3>
                                
                                <div>
                                    <label for="name" class="block text-sm font-medium text-gray-700">Network Name</label>
                                    <input type="text" name="name" id="name" value="<?php echo e(old('name')); ?>" required
                                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                        <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>

                                <div>
                                    <label for="api_driver" class="block text-sm font-medium text-gray-700">Network Type</label>
                                    <select name="api_driver" id="api_driver" required
                                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                            onchange="loadNetworkPreset()">
                                        <option value="">Select Network Type</option>
                                        <option value="everflow" <?php echo e(old('api_driver') == 'everflow' ? 'selected' : ''); ?>>Everflow</option>
                                        <option value="hitpath" <?php echo e(old('api_driver') == 'hitpath' ? 'selected' : ''); ?>>HitPath</option>
                                        <option value="cake" <?php echo e(old('api_driver') == 'cake' ? 'selected' : ''); ?>>Cake</option>
                                        <option value="hasoffers" <?php echo e(old('api_driver') == 'hasoffers' ? 'selected' : ''); ?>>HasOffers</option>
                                        <option value="customoffers" <?php echo e(old('api_driver') == 'customoffers' ? 'selected' : ''); ?>>Custom Offers</option>
                                        <option value="other" <?php echo e(old('api_driver') == 'other' ? 'selected' : ''); ?>>Other</option>
                                    </select>
                                    <?php $__errorArgs = ['api_driver'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                        <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>

                                <div id="api_url_field">
                                    <label for="api_url" class="block text-sm font-medium text-gray-700">API URL</label>
                                    <input type="url" name="api_url" id="api_url" value="<?php echo e(old('api_url')); ?>"
                                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                           placeholder="https://api.example.com">
                                    <?php $__errorArgs = ['api_url'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                        <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                            </div>

                            <!-- API Credentials -->
                            <div class="space-y-4">
                                <h3 class="text-lg font-medium text-gray-900">API Credentials</h3>
                                
                                <div>
                                    <label for="api_key" class="block text-sm font-medium text-gray-700">API Key</label>
                                    <input type="text" name="api_key" id="api_key" value="<?php echo e(old('api_key')); ?>"
                                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <?php $__errorArgs = ['api_key'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                        <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>

                                <div id="affiliate_id_field">
                                    <label for="affiliate_id" class="block text-sm font-medium text-gray-700">Affiliate ID</label>
                                    <input type="text" name="affiliate_id" id="affiliate_id" value="<?php echo e(old('affiliate_id')); ?>"
                                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                           placeholder="Your affiliate ID">
                                    <?php $__errorArgs = ['affiliate_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                        <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>

                                <div id="api_secret_field">
                                    <label for="api_secret" class="block text-sm font-medium text-gray-700">API Secret</label>
                                    <input type="password" name="api_secret" id="api_secret" value="<?php echo e(old('api_secret')); ?>"
                                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <?php $__errorArgs = ['api_secret'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                        <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>

                                <div id="username_field">
                                    <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
                                    <input type="text" name="username" id="username" value="<?php echo e(old('username')); ?>"
                                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <?php $__errorArgs = ['username'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                        <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>

                                <div id="password_field">
                                    <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                                    <input type="password" name="password" id="password" value="<?php echo e(old('password')); ?>"
                                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                        <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                            </div>
                        </div>

                        <!-- Network Preset Info -->
                        <div id="network-info" class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-lg hidden">
                            <h4 class="text-sm font-medium text-blue-900 mb-2">Network Information</h4>
                            <div id="network-details" class="text-sm text-blue-700"></div>
                        </div>

                        <!-- Additional Settings -->
                        <div class="mt-6 space-y-4">
                            <h3 class="text-lg font-medium text-gray-900">Additional Settings</h3>
                            
                            <div>
                                <label for="notes" class="block text-sm font-medium text-gray-700">Notes</label>
                                <textarea name="notes" id="notes" rows="3"
                                          class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                          placeholder="Any additional notes about this network"><?php echo e(old('notes')); ?></textarea>
                                <?php $__errorArgs = ['notes'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <p class="mt-1 text-sm text-red-600"><?php echo e($message); ?></p>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            </div>
                        </div>

                        <div class="mt-6 flex justify-end space-x-3">
                            <a href="<?php echo e(route('networks.index')); ?>" 
                               class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                                Cancel
                            </a>
                            <button type="submit" 
                                    class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                Create Network
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const networkPresets = {
            everflow: {
                name: 'Everflow',
                api_url: 'https://api.eflow.team',
                api_key: '',
                api_secret: '',
                username: '',
                password: '',
                affiliate_id: '',
                requiredFields: ['api_key', 'affiliate_id'],
                hiddenFields: ['api_secret', 'username', 'password', 'api_url'],
                info: `
                    <strong>Everflow API Requirements:</strong><br>
                    • Partner ID (API Key) - <strong>REQUIRED</strong><br>
                    • Affiliate ID - <strong>REQUIRED</strong><br>
                    • Base URL: https://api.eflow.team (auto-filled)<br>
                    • Authentication: Bearer Token<br>
                    • Rate Limit: 1000 requests per hour<br><br>
                    <strong>Available Endpoints:</strong><br>
                    • /api/v1/affiliate/offers - Get offers<br>
                    • /api/v1/affiliate/offers/{id} - Get specific offer<br>
                    • /api/v1/affiliate/creatives - Get creatives<br>
                    • /api/v1/affiliate/transactions - Get transactions
                `
            },
            hitpath: {
                name: 'HitPath',
                api_url: 'https://api.hitpath.com',
                api_key: '',
                api_secret: '',
                username: '',
                password: '',
                requiredFields: ['api_key', 'api_secret'],
                hiddenFields: ['username', 'password'],
                info: `
                    <strong>HitPath API Requirements:</strong><br>
                    • API Key (required)<br>
                    • API Secret (required)<br>
                    • Base URL: https://api.hitpath.com<br>
                    • Authentication: API Key + Secret<br>
                    • Rate Limit: 100 requests per minute<br><br>
                    <strong>Available Endpoints:</strong><br>
                    • /v1/offers - Get offers<br>
                    • /v1/offers/{id} - Get specific offer<br>
                    • /v1/creatives - Get creatives<br>
                    • /v1/transactions - Get transactions
                `
            },
            cake: {
                name: 'Cake',
                api_url: '',
                api_key: '',
                api_secret: '',
                username: '',
                password: '',
                requiredFields: ['username', 'password', 'api_url'],
                hiddenFields: ['api_key', 'api_secret'],
                info: `
                    <strong>Cake API Requirements:</strong><br>
                    • Username (required)<br>
                    • Password (required)<br>
                    • Base URL: Your Cake instance URL (required)<br>
                    • Authentication: Basic Auth<br>
                    • Rate Limit: Varies by instance<br><br>
                    <strong>Available Endpoints:</strong><br>
                    • /api/v1/offers - Get offers<br>
                    • /api/v1/offers/{id} - Get specific offer<br>
                    • /api/v1/creatives - Get creatives<br>
                    • /api/v1/transactions - Get transactions<br><br>
                    <strong>Note:</strong> You need to provide your Cake instance URL in the API URL field.
                `
            },
            hasoffers: {
                name: 'HasOffers',
                api_url: '',
                api_key: '',
                api_secret: '',
                username: '',
                password: '',
                requiredFields: ['api_key', 'api_url'],
                hiddenFields: ['api_secret', 'username', 'password'],
                info: `
                    <strong>HasOffers API Requirements:</strong><br>
                    • API Key (required)<br>
                    • Base URL: Your HasOffers instance URL (required)<br>
                    • Authentication: API Key in URL<br>
                    • Rate Limit: Varies by plan<br><br>
                    <strong>Available Endpoints:</strong><br>
                    • /Affiliate_Offer - Get offers<br>
                    • /Affiliate_Offer/findById - Get specific offer<br>
                    • /Affiliate_Creative - Get creatives<br>
                    • /Affiliate_Report - Get reports<br><br>
                    <strong>Note:</strong> You need to provide your HasOffers instance URL in the API URL field.
                `
            }
        };

        function loadNetworkPreset() {
            const type = document.getElementById('api_driver').value;
            const infoDiv = document.getElementById('network-info');
            const detailsDiv = document.getElementById('network-details');
            
            // Reset all fields to optional
            resetFieldRequirements();
            
            if (type && networkPresets[type]) {
                const preset = networkPresets[type];
                
                // Fill in the form fields
                document.getElementById('name').value = preset.name;
                document.getElementById('api_url').value = preset.api_url;
                document.getElementById('api_key').value = preset.api_key;
                document.getElementById('api_secret').value = preset.api_secret;
                document.getElementById('username').value = preset.username;
                document.getElementById('password').value = preset.password;
                document.getElementById('affiliate_id').value = preset.affiliate_id || '';
                
                // Set required fields
                preset.requiredFields.forEach(field => {
                    const input = document.getElementById(field);
                    if (input) {
                        input.required = true;
                        input.classList.add('border-red-300');
                        input.classList.remove('border-gray-300');
                    }
                });
                
                // Hide/show fields based on network type
                preset.hiddenFields.forEach(field => {
                    const fieldDiv = document.getElementById(field + '_field');
                    if (fieldDiv) {
                        fieldDiv.style.display = 'none';
                    }
                });
                
                // Show visible fields
                ['api_key', 'api_secret', 'api_url', 'username', 'password', 'affiliate_id'].forEach(field => {
                    if (!preset.hiddenFields.includes(field)) {
                        const fieldDiv = document.getElementById(field + '_field');
                        if (fieldDiv) {
                            fieldDiv.style.display = 'block';
                        }
                    }
                });
                
                // Show network information
                detailsDiv.innerHTML = preset.info;
                infoDiv.classList.remove('hidden');
            } else {
                // Clear form and hide info
                document.getElementById('name').value = '';
                document.getElementById('api_url').value = '';
                document.getElementById('api_key').value = '';
                document.getElementById('api_secret').value = '';
                document.getElementById('username').value = '';
                document.getElementById('password').value = '';
                document.getElementById('affiliate_id').value = '';
                infoDiv.classList.add('hidden');
                
                // Show all fields for "other" type
                ['api_key', 'api_secret', 'api_url', 'username', 'password', 'affiliate_id'].forEach(field => {
                    const fieldDiv = document.getElementById(field + '_field');
                    if (fieldDiv) {
                        fieldDiv.style.display = 'block';
                    }
                });
            }
        }

        function resetFieldRequirements() {
            // Reset all fields to optional and show all
            ['api_key', 'api_secret', 'api_url', 'username', 'password', 'affiliate_id'].forEach(field => {
                const input = document.getElementById(field);
                const fieldDiv = document.getElementById(field + '_field');
                if (input) {
                    input.required = false;
                    input.classList.remove('border-red-300');
                    input.classList.add('border-gray-300');
                }
                if (fieldDiv) {
                    fieldDiv.style.display = 'block';
                }
            });
        }

        // Load preset on page load if type is already selected
        document.addEventListener('DOMContentLoaded', function() {
            const type = document.getElementById('api_driver').value;
            if (type) {
                loadNetworkPreset();
            }
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\Users\hp\Desktop\MTM_SMTP_PRO\resources\views/networks/create.blade.php ENDPATH**/ ?>