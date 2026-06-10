

<?php $__env->startSection('content'); ?>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">SMTP Accounts</h1>
                    <p class="text-gray-600 mt-1">Manage your email sending accounts</p>
                </div>
                <div class="flex space-x-3">
                    <a href="<?php echo e(route('smtp-accounts.create')); ?>" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">
                        Add SMTP Account
                    </a>
                    <a href="<?php echo e(route('smtp-accounts.create')); ?>?tab=bulk" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-md">
                        Bulk Import
                    </a>
                </div>
            </div>

            <?php if(session('success')): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo e(session('success')); ?>

                </div>
            <?php endif; ?>

            <?php if(session('error')): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo e(session('error')); ?>

                </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-blue-500 rounded-md flex items-center justify-center">
                                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Total Accounts</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?php echo e($smtpAccounts->total()); ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-green-500 rounded-md flex items-center justify-center">
                                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Active Accounts</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?php echo e($smtpAccounts->where('is_active', true)->count()); ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-yellow-500 rounded-md flex items-center justify-center">
                                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Low Health</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?php echo e($smtpAccounts->where('health_score', '<', 0.5)->count()); ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-red-500 rounded-md flex items-center justify-center">
                                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Inactive</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?php echo e($smtpAccounts->where('is_active', false)->count()); ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SMTP Accounts Table -->
            <div class="bg-white shadow overflow-hidden sm:rounded-md">
                <div class="px-4 py-5 sm:px-6">
                    <h3 class="text-lg leading-6 font-medium text-gray-900">SMTP Accounts</h3>
                    <p class="mt-1 max-w-2xl text-sm text-gray-500">Manage your email sending accounts</p>
                </div>
                
                <?php if($smtpAccounts->count() > 0): ?>
                    <ul class="divide-y divide-gray-200">
                        <?php $__currentLoopData = $smtpAccounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li class="px-4 py-4 sm:px-6">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0">
                                            <?php if($account->is_active): ?>
                                                <div class="w-3 h-3 bg-green-400 rounded-full"></div>
                                            <?php else: ?>
                                                <div class="w-3 h-3 bg-gray-400 rounded-full"></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="ml-4">
                                            <div class="flex items-center">
                                                <p class="text-sm font-medium text-gray-900"><?php echo e($account->email); ?></p>
                                                <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                    <?php echo e(ucfirst($account->provider)); ?>

                                                </span>
                                            </div>
                                            <div class="mt-1 flex items-center text-sm text-gray-500">
                                                <span><?php echo e($account->smtp_host); ?>:<?php echo e($account->smtp_port); ?></span>
                                                <span class="mx-2">•</span>
                                                <span>Health: <?php echo e(number_format($account->health_score * 100, 1)); ?>%</span>
                                                <span class="mx-2">•</span>
                                                <span>Daily: <?php echo e($account->daily_sent); ?>/<?php echo e($account->daily_limit); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <button onclick="testAccount(<?php echo e($account->id); ?>)" class="text-blue-600 hover:text-blue-900 text-sm font-medium">
                                            Test
                                        </button>
                                        <button onclick="toggleStatus(<?php echo e($account->id); ?>)" class="text-green-600 hover:text-green-900 text-sm font-medium">
                                            <?php echo e($account->is_active ? 'Deactivate' : 'Activate'); ?>

                                        </button>
                                        <a href="<?php echo e(route('smtp-accounts.show', $account)); ?>" class="text-gray-600 hover:text-gray-900 text-sm font-medium">
                                            View
                                        </a>
                                        <a href="<?php echo e(route('smtp-accounts.edit', $account)); ?>" class="text-indigo-600 hover:text-indigo-900 text-sm font-medium">
                                            Edit
                                        </a>
                                        <form action="<?php echo e(route('smtp-accounts.destroy', $account)); ?>" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this SMTP account?')">
                                            <?php echo csrf_field(); ?>
                                            <?php echo method_field('DELETE'); ?>
                                            <button type="submit" class="text-red-600 hover:text-red-900 text-sm font-medium">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                    
                    <!-- Pagination -->
                    <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
                        <?php echo e($smtpAccounts->links()); ?>

                    </div>
                <?php else: ?>
                    <div class="text-center py-12">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No SMTP accounts</h3>
                        <p class="mt-1 text-sm text-gray-500">Get started by adding your first SMTP account.</p>
                        <div class="mt-6">
                            <a href="<?php echo e(route('smtp-accounts.create')); ?>" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                                Add SMTP Account
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function testAccount(accountId) {
            // Implementation for testing SMTP account
            console.log('Testing account:', accountId);
        }

        function toggleStatus(accountId) {
            // Implementation for toggling account status
            console.log('Toggling status for account:', accountId);
        }
    </script>
<?php $__env->stopSection(); ?> 
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\Users\hp\Desktop\MTM_SMTP_PRO\resources\views/smtp-accounts/index.blade.php ENDPATH**/ ?>