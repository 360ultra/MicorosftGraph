

<?php $__env->startSection('content'); ?>
<div class="py-12">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Add SMTP Account</h1>
                        <p class="text-gray-600 mt-1">Configure email sending accounts</p>
                    </div>
                    <a href="<?php echo e(route('smtp-accounts.index')); ?>" 
                       class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        Back to SMTP Accounts
                    </a>
                </div>

                <!-- Tabs -->
                <div class="mb-6" x-data="{ activeTab: '<?php echo e(request()->get('tab', 'single')); ?>' }">
                    <div class="border-b border-gray-200">
                        <nav class="-mb-px flex space-x-8">
                            <button @click="activeTab = 'single'" 
                                    :class="activeTab === 'single' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                    class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                                Single Account
                            </button>
                            <button @click="activeTab = 'bulk'" 
                                    :class="activeTab === 'bulk' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                    class="whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                                Bulk Import
                            </button>
                        </nav>
                    </div>

                    <!-- Single Account Tab -->
                    <div x-show="activeTab === 'single'" x-transition>
                        <form action="<?php echo e(route('smtp-accounts.store')); ?>" method="POST" x-data="smtpForm()">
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

                            <!-- Provider Selection -->
                            <div class="mb-6">
                                <label for="provider" class="block text-sm font-medium text-gray-700 mb-2">
                                    Email Provider
                                </label>
                                <select id="provider" name="provider" x-model="selectedProvider" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select a provider</option>
                                    <?php $__currentLoopData = $providers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($key); ?>"><?php echo e($name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>

                            <!-- Email -->
                            <div class="mb-6">
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                    Email Address
                                </label>
                                <input type="email" id="email" name="email" value="<?php echo e(old('email')); ?>" required
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="your-email@example.com">
                            </div>

                            <!-- Password -->
                            <div class="mb-6">
                                <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                                    Password / App Password
                                </label>
                                <input type="password" id="password" name="password" required
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="Enter your password or app password">
                                <p class="mt-1 text-sm text-gray-500">
                                    For Gmail, use an App Password. For Office 365, use your regular password.
                                </p>
                            </div>

                            <!-- SMTP Host -->
                            <div class="mb-6">
                                <label for="smtp_host" class="block text-sm font-medium text-gray-700 mb-2">
                                    SMTP Host
                                </label>
                                <input type="text" id="smtp_host" name="smtp_host" x-model="smtpHost" required
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="smtp.gmail.com">
                            </div>

                            <!-- SMTP Port -->
                            <div class="mb-6">
                                <label for="smtp_port" class="block text-sm font-medium text-gray-700 mb-2">
                                    SMTP Port
                                </label>
                                <input type="number" id="smtp_port" name="smtp_port" x-model="smtpPort" required
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="587">
                            </div>

                            <!-- Sending Limits -->
                            <div class="mb-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Sending Limits</h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="daily_limit" class="block text-sm font-medium text-gray-700 mb-2">
                                            Daily Limit
                                        </label>
                                        <input type="number" id="daily_limit" name="daily_limit" value="<?php echo e(old('daily_limit', 1000)); ?>"
                                               class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                    <div>
                                        <label for="hourly_limit" class="block text-sm font-medium text-gray-700 mb-2">
                                            Hourly Limit
                                        </label>
                                        <input type="number" id="hourly_limit" name="hourly_limit" value="<?php echo e(old('hourly_limit', 100)); ?>"
                                               class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                    <div>
                                        <label for="weekly_limit" class="block text-sm font-medium text-gray-700 mb-2">
                                            Weekly Limit
                                        </label>
                                        <input type="number" id="weekly_limit" name="weekly_limit" value="<?php echo e(old('weekly_limit', 5000)); ?>"
                                               class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                    <div>
                                        <label for="monthly_limit" class="block text-sm font-medium text-gray-700 mb-2">
                                            Monthly Limit
                                        </label>
                                        <input type="number" id="monthly_limit" name="monthly_limit" value="<?php echo e(old('monthly_limit', 25000)); ?>"
                                               class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                </div>
                            </div>

                            <!-- Notes -->
                            <div class="mb-6">
                                <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                                    Notes (Optional)
                                </label>
                                <textarea id="notes" name="notes" rows="3"
                                          class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                          placeholder="Any additional notes about this account"><?php echo e(old('notes')); ?></textarea>
                            </div>

                            <!-- Provider Info -->
                            <div class="mb-6" x-show="selectedProvider">
                                <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
                                    <h4 class="text-sm font-medium text-blue-900 mb-2">Provider Information</h4>
                                    <div x-show="selectedProvider === 'gmail'" class="text-sm text-blue-800">
                                        <p><strong>Gmail Setup:</strong></p>
                                        <ul class="list-disc list-inside mt-1">
                                            <li>Enable 2-factor authentication</li>
                                            <li>Generate an App Password</li>
                                            <li>Use the App Password instead of your regular password</li>
                                        </ul>
                                    </div>
                                    <div x-show="selectedProvider === 'office365'" class="text-sm text-blue-800">
                                        <p><strong>Office 365 Setup:</strong></p>
                                        <ul class="list-disc list-inside mt-1">
                                            <li>Use your regular email password</li>
                                            <li>Make sure SMTP is enabled in your account</li>
                                            <li>Consider using App Passwords for better security</li>
                                        </ul>
                                    </div>
                                    <div x-show="selectedProvider === 'outlook'" class="text-sm text-blue-800">
                                        <p><strong>Outlook Setup:</strong></p>
                                        <ul class="list-disc list-inside mt-1">
                                            <li>Use your regular email password</li>
                                            <li>May require enabling "Less secure app access"</li>
                                        </ul>
                                    </div>
                                    <div x-show="selectedProvider === 'yahoo'" class="text-sm text-blue-800">
                                        <p><strong>Yahoo Setup:</strong></p>
                                        <ul class="list-disc list-inside mt-1">
                                            <li>Generate an App Password</li>
                                            <li>Use the App Password instead of your regular password</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Submit Buttons -->
                            <div class="flex justify-end space-x-3">
                                <a href="<?php echo e(route('smtp-accounts.index')); ?>" 
                                   class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-md">
                                    Cancel
                                </a>
                                <button type="submit" name="action" value="test"
                                        class="bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded-md">
                                    Test Connection
                                </button>
                                <button type="submit" name="action" value="save"
                                        class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">
                                    Add SMTP Account
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Bulk Import Tab -->
                    <div x-show="activeTab === 'bulk'" x-transition>
                        <form action="<?php echo e(route('smtp-accounts.bulk-import')); ?>" method="POST" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>
                            
                            <div class="mb-6">
                                <label for="bulk_file" class="block text-sm font-medium text-gray-700 mb-2">
                                    CSV File
                                </label>
                                <input type="file" id="bulk_file" name="bulk_file" accept=".csv" required
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <p class="mt-1 text-sm text-gray-500">
                                    Upload a CSV file with columns: email, password, provider, smtp_host, smtp_port, daily_limit
                                </p>
                            </div>

                            <div class="mb-6">
                                <label for="bulk_template" class="block text-sm font-medium text-gray-700 mb-2">
                                    Download Template
                                </label>
                                <a href="<?php echo e(route('smtp-accounts.template')); ?>" 
                                   class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-md">
                                    Download CSV Template
                                </a>
                            </div>

                            <div class="flex justify-end space-x-3">
                                <a href="<?php echo e(route('smtp-accounts.index')); ?>" 
                                   class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-md">
                                    Cancel
                                </a>
                                <button type="submit" 
                                        class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-md">
                                    Import Accounts
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function smtpForm() {
        return {
            selectedProvider: '',
            smtpHost: '',
            smtpPort: '',
            
            init() {
                this.updateSmtpSettings();
            },
            
            updateSmtpSettings() {
                const providerSettings = {
                    'gmail': { host: 'smtp.gmail.com', port: '587' },
                    'office365': { host: 'smtp.office365.com', port: '587' },
                    'outlook': { host: 'smtp-mail.outlook.com', port: '587' },
                    'yahoo': { host: 'smtp.mail.yahoo.com', port: '587' },
                    'custom': { host: '', port: '' }
                };
                
                if (this.selectedProvider && providerSettings[this.selectedProvider]) {
                    this.smtpHost = providerSettings[this.selectedProvider].host;
                    this.smtpPort = providerSettings[this.selectedProvider].port;
                }
            }
        }
    }
</script>
<?php $__env->stopSection(); ?> 
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\Users\hp\Desktop\MTM_SMTP_PRO\resources\views/smtp-accounts/create.blade.php ENDPATH**/ ?>