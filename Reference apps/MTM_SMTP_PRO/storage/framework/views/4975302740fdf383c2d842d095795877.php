<?php $__env->startSection('header'); ?>
<h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <?php echo e(__('Edit Network')); ?>

        </h2>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="<?php echo e(route('networks.update', $network)); ?>">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PUT'); ?>

                        <div class="space-y-6">
                            <!-- API Driver Selection -->
                            <div>
                                <label for="api_driver" class="block text-sm font-medium text-gray-700">API Driver</label>
                                <select name="api_driver" id="api_driver" required
                                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                        onchange="changeApiDriver()">
                                    <option value="">None</option>
                                    <option value="cake" <?php echo e(old('api_driver', $network->api_driver) == 'cake' ? 'selected' : ''); ?>>Cake</option>
                                    <option value="hitpath" <?php echo e(old('api_driver', $network->api_driver) == 'hitpath' ? 'selected' : ''); ?>>Hitpath</option>
                                    <option value="everflow" <?php echo e(old('api_driver', $network->api_driver) == 'everflow' ? 'selected' : ''); ?>>Everflow</option>
                                    <option value="hasoffers" <?php echo e(old('api_driver', $network->api_driver) == 'hasoffers' ? 'selected' : ''); ?>>HasOffers</option>
                                    <option value="affise" <?php echo e(old('api_driver', $network->api_driver) == 'affise' ? 'selected' : ''); ?>>Affise</option>
                                    <option value="customoffers" <?php echo e(old('api_driver', $network->api_driver) == 'customoffers' ? 'selected' : ''); ?>>CustomOffers</option>
                                    <option value="gasmobi" <?php echo e(old('api_driver', $network->api_driver) == 'gasmobi' ? 'selected' : ''); ?>>Gasmobi</option>
                                    <option value="offershub" <?php echo e(old('api_driver', $network->api_driver) == 'offershub' ? 'selected' : ''); ?>>OffersHub</option>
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

                            <hr>

                            <!-- Main Fields -->
                            <div id="all_container" class="space-y-4">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div id="sponsor_name_container">
                                        <label for="name" class="block text-sm font-medium text-gray-700">Sponsor Name <span style="color: red">*</span></label>
                                        <input type="text" name="name" id="name" value="<?php echo e(old('name', $network->name)); ?>"
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                               placeholder="Sponsor Name">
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

                                    <div id="url_domaine_container">
                                        <label for="api_url" class="block text-sm font-medium text-gray-700">Url Domaine</label>
                                        <input type="text" name="api_url" id="api_url" value="<?php echo e(old('api_url', $network->api_url)); ?>"
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                               placeholder="exemple.com">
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

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div id="affiliate_number_container">
                                        <label for="affiliate_id" class="block text-sm font-medium text-gray-700">Affiliate Number</label>
                                        <input type="text" name="affiliate_id" id="affiliate_id" value="<?php echo e(old('affiliate_id', $network->affiliate_id)); ?>"
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                               placeholder="affiliate number">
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

                                    <div id="api_key_container">
                                        <label for="api_key" class="block text-sm font-medium text-gray-700">API Key</label>
                                        <input type="text" name="api_key" id="api_key" value="<?php echo e(old('api_key', $network->getApiKeyForEdit())); ?>"
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                               placeholder="api key">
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
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                                        <select name="status" id="status" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                            <option value="on" <?php echo e(old('status', $network->status ? 'on' : 'off') == 'on' ? 'selected' : ''); ?>>Active</option>
                                            <option value="off" <?php echo e(old('status', $network->status ? 'on' : 'off') == 'off' ? 'selected' : ''); ?>>Not Active</option>
                                        </select>
                                        <?php $__errorArgs = ['status'];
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

                            <hr>

                            <!-- Optional Fields -->
                            <div id="optional_fields_container" class="space-y-4">
                                <h3 class="text-lg font-medium text-gray-900">Optional fields</h3>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="login_url" class="block text-sm font-medium text-gray-700">Login page link</label>
                                        <input type="text" name="login_url" id="login_url" value="<?php echo e(old('login_url', $network->login_url)); ?>"
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                               placeholder="https://exemple.com/">
                                        <?php $__errorArgs = ['login_url'];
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
                                        <label for="notes" class="block text-sm font-medium text-gray-700">Description</label>
                                        <input type="text" name="notes" id="notes" value="<?php echo e(old('notes', $network->notes)); ?>"
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                               placeholder="description">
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

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
                                        <input type="text" name="username" id="username" value="<?php echo e(old('username', $network->username)); ?>"
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                               placeholder="username">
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

                                    <div>
                                        <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                                        <input type="password" name="password" id="password" value="<?php echo e(old('password')); ?>"
                                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                               placeholder="password" autocomplete="off">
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
                        </div>

                        <div class="mt-6 flex justify-end space-x-3">
                            <a href="<?php echo e(route('networks.index')); ?>" 
                               class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                                Cancel
                            </a>
                            <button type="submit" 
                                    class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                Save changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function changeApiDriver() {
            let api_driver = document.getElementById('api_driver').value;

            // Add required indicators
            if (document.querySelector('#url_domaine_container label span') === null) {
                document.querySelector('#url_domaine_container label').innerHTML += '<span style="color: red"> *</span>';
            }
            if (document.querySelector('#affiliate_number_container label span') === null) {
                document.querySelector('#affiliate_number_container label').innerHTML += '<span style="color: red"> *</span>';
            }
            if (document.querySelector('#api_key_container label span') === null) {
                document.querySelector('#api_key_container label').innerHTML += '<span style="color: red"> *</span>';
            }

            if (api_driver == 'everflow') {
                document.querySelector('#url_domaine_container label span').remove();
                document.querySelector('#affiliate_number_container label span').remove();
                document.getElementById('api_url').value = 'api.eflow.team';
            } else if (api_driver == 'hitpath') {
                document.querySelector('#affiliate_number_container label span').remove();
            } else if (api_driver == 'hasoffers') {
                document.querySelector('#affiliate_number_container label span').remove();
            } else if (api_driver == 'customoffers') {
                document.querySelector('#url_domaine_container label span').remove();
                document.querySelector('#affiliate_number_container label span').remove();
            } else if (api_driver == 'gasmobi') {
                document.querySelector('#affiliate_number_container label span').remove();
                document.getElementById('api_url').value = 'gasmobi.com';
            } else if (api_driver == 'offershub') {
                document.querySelector('#affiliate_number_container label span').remove();
                document.getElementById('api_url').value = 'offershub.com';
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const api_driver = document.getElementById('api_driver').value;
            if (api_driver) {
                changeApiDriver();
            }
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\Users\hp\Desktop\MTM_SMTP_PRO\resources\views/networks/edit.blade.php ENDPATH**/ ?>