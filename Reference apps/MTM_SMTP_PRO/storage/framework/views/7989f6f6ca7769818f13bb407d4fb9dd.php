<?php $__env->startSection('header'); ?>
<div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                <?php echo e(__('Campaigns')); ?>

            </h2>
            <a href="<?php echo e(route('campaigns.create')); ?>" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                Create Campaign
            </a>
        </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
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

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <?php if($campaigns->count() > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sent/Total</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Open Rate</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php $__currentLoopData = $campaigns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $campaign): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo e($campaign->name); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo e($campaign->subject); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                    <?php if($campaign->status === 'draft'): ?> bg-gray-100 text-gray-800
                                                    <?php elseif($campaign->status === 'scheduled'): ?> bg-yellow-100 text-yellow-800
                                                    <?php elseif($campaign->status === 'running'): ?> bg-green-100 text-green-800
                                                    <?php elseif($campaign->status === 'paused'): ?> bg-orange-100 text-orange-800
                                                    <?php else: ?> bg-red-100 text-red-800
                                                    <?php endif; ?>">
                                                    <?php echo e(ucfirst($campaign->status)); ?>

                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo e($campaign->sent_emails); ?>/<?php echo e($campaign->total_emails); ?>

                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo e($campaign->delivery_rate); ?>%
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo e($campaign->created_at->format('M d, Y')); ?>

                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex space-x-2">
                                                    <a href="<?php echo e(route('campaigns.show', $campaign)); ?>" class="text-blue-600 hover:text-blue-900">View</a>
                                                    <a href="<?php echo e(route('campaigns.edit', $campaign)); ?>" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                                    
                                                    <?php if($campaign->status === 'draft' || $campaign->status === 'scheduled'): ?>
                                                        <form action="<?php echo e(route('campaigns.start', $campaign)); ?>" method="POST" class="inline">
                                                            <?php echo csrf_field(); ?>
                                                            <button type="submit" class="text-green-600 hover:text-green-900">Start</button>
                                                        </form>
                                                    <?php endif; ?>
                                                    
                                                    <?php if($campaign->status === 'running'): ?>
                                                        <form action="<?php echo e(route('campaigns.pause', $campaign)); ?>" method="POST" class="inline">
                                                            <?php echo csrf_field(); ?>
                                                            <button type="submit" class="text-orange-600 hover:text-orange-900">Pause</button>
                                                        </form>
                                                    <?php endif; ?>
                                                    
                                                    <form action="<?php echo e(route('campaigns.duplicate', $campaign)); ?>" method="POST" class="inline">
                                                        <?php echo csrf_field(); ?>
                                                        <button type="submit" class="text-purple-600 hover:text-purple-900">Duplicate</button>
                                                    </form>
                                                    
                                                    <form action="<?php echo e(route('campaigns.destroy', $campaign)); ?>" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
                                                        <?php echo csrf_field(); ?>
                                                        <?php echo method_field('DELETE'); ?>
                                                        <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-4">
                            <?php echo e($campaigns->links()); ?>

                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <div class="text-gray-500 text-lg mb-4">No campaigns found</div>
                            <a href="<?php echo e(route('campaigns.create')); ?>" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                Create Your First Campaign
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\Users\hp\Desktop\MTM_SMTP_PRO\resources\views/campaigns/index.blade.php ENDPATH**/ ?>