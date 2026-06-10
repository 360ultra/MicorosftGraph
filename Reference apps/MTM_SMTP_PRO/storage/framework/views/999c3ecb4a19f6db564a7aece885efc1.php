

<?php $__env->startSection('content'); ?>
<div class="py-12">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Edit Offer</h1>
                        <p class="text-gray-600 mt-1">Update offer details and content</p>
                    </div>
                    <a href="<?php echo e(route('offers.show', $offer)); ?>" 
                       class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        Back to Offer
                    </a>
                </div>

                <form action="<?php echo e(route('offers.update', $offer)); ?>" method="POST" x-data="offerForm()">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PUT'); ?>
                    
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
                                <input type="text" id="name" name="name" value="<?php echo e(old('name', $offer->name)); ?>" required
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
                                    <option value="discount" <?php echo e(old('category', $offer->category) == 'discount' ? 'selected' : ''); ?>>Discount</option>
                                    <option value="free_trial" <?php echo e(old('category', $offer->category) == 'free_trial' ? 'selected' : ''); ?>>Free Trial</option>
                                    <option value="bonus" <?php echo e(old('category', $offer->category) == 'bonus' ? 'selected' : ''); ?>>Bonus</option>
                                    <option value="limited_time" <?php echo e(old('category', $offer->category) == 'limited_time' ? 'selected' : ''); ?>>Limited Time</option>
                                    <option value="exclusive" <?php echo e(old('category', $offer->category) == 'exclusive' ? 'selected' : ''); ?>>Exclusive</option>
                                    <option value="referral" <?php echo e(old('category', $offer->category) == 'referral' ? 'selected' : ''); ?>>Referral</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-6">
                            <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                                Description
                            </label>
                            <textarea id="description" name="description" rows="3"
                                      class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                      placeholder="Describe this offer"><?php echo e(old('description', $offer->description)); ?></textarea>
                        </div>
                    </div>

                    <!-- Offer Content -->
                    <div class="mb-8">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Offer Content</h3>
                        
                        <div class="mb-6">
                            <label for="headline" class="block text-sm font-medium text-gray-700 mb-2">
                                Headline *
                            </label>
                            <input type="text" id="headline" name="headline" value="<?php echo e(old('headline', $offer->headline)); ?>" required
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Enter compelling headline">
                        </div>

                        <div class="mb-6">
                            <label for="subheadline" class="block text-sm font-medium text-gray-700 mb-2">
                                Subheadline
                            </label>
                            <input type="text" id="subheadline" name="subheadline" value="<?php echo e(old('subheadline', $offer->subheadline)); ?>"
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Supporting text">
                        </div>

                        <div class="mb-6">
                            <label for="offer_text" class="block text-sm font-medium text-gray-700 mb-2">
                                Offer Text *
                            </label>
                            <textarea id="offer_text" name="offer_text" rows="4" required
                                      class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                      placeholder="Describe the offer details..."><?php echo e(old('offer_text', $offer->offer_text)); ?></textarea>
                        </div>

                        <div class="mb-6">
                            <label for="call_to_action" class="block text-sm font-medium text-gray-700 mb-2">
                                Call to Action *
                            </label>
                            <input type="text" id="call_to_action" name="call_to_action" value="<?php echo e(old('call_to_action', $offer->call_to_action)); ?>" required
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
                                <input type="number" id="discount_percentage" name="discount_percentage" value="<?php echo e(old('discount_percentage', $offer->discount_percentage)); ?>" min="0" max="100"
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="e.g., 20">
                                <p class="mt-1 text-sm text-gray-500">Leave empty if not a percentage discount</p>
                            </div>

                            <div>
                                <label for="discount_amount" class="block text-sm font-medium text-gray-700 mb-2">
                                    Discount Amount
                                </label>
                                <input type="number" id="discount_amount" name="discount_amount" value="<?php echo e(old('discount_amount', $offer->discount_amount)); ?>" min="0" step="0.01"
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
                                <input type="datetime-local" id="valid_from" name="valid_from" 
                                       value="<?php echo e(old('valid_from', $offer->valid_from ? $offer->valid_from->format('Y-m-d\TH:i') : '')); ?>"
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>

                            <div>
                                <label for="valid_until" class="block text-sm font-medium text-gray-700 mb-2">
                                    Valid Until
                                </label>
                                <input type="datetime-local" id="valid_until" name="valid_until" 
                                       value="<?php echo e(old('valid_until', $offer->valid_until ? $offer->valid_until->format('Y-m-d\TH:i') : '')); ?>"
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                        </div>

                        <div class="mt-6">
                            <label for="max_uses" class="block text-sm font-medium text-gray-700 mb-2">
                                Maximum Uses
                            </label>
                            <input type="number" id="max_uses" name="max_uses" value="<?php echo e(old('max_uses', $offer->max_uses)); ?>" min="0"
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
                                <input type="text" id="tracking_code" name="tracking_code" value="<?php echo e(old('tracking_code', $offer->tracking_code)); ?>"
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
                                    <option value="low" <?php echo e(old('priority', $offer->priority) == 'low' ? 'selected' : ''); ?>>Low</option>
                                    <option value="medium" <?php echo e(old('priority', $offer->priority) == 'medium' ? 'selected' : ''); ?>>Medium</option>
                                    <option value="high" <?php echo e(old('priority', $offer->priority) == 'high' ? 'selected' : ''); ?>>High</option>
                                    <option value="urgent" <?php echo e(old('priority', $offer->priority) == 'urgent' ? 'selected' : ''); ?>>Urgent</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-6 space-y-4">
                            <div class="flex items-center">
                                <input id="is_active" name="is_active" type="checkbox" value="1" <?php echo e(old('is_active', $offer->is_active) ? 'checked' : ''); ?>

                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="is_active" class="ml-3 block text-sm font-medium text-gray-700">
                                    Active offer
                                </label>
                            </div>
                            
                            <div class="flex items-center">
                                <input id="requires_optin" name="requires_optin" type="checkbox" value="1" <?php echo e(old('requires_optin', $offer->requires_optin) ? 'checked' : ''); ?>

                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="requires_optin" class="ml-3 block text-sm font-medium text-gray-700">
                                    Requires opt-in confirmation
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex justify-end space-x-3">
                        <a href="<?php echo e(route('offers.show', $offer)); ?>" 
                           class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-md">
                            Cancel
                        </a>
                        <button type="submit" name="action" value="draft"
                                class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md">
                            Save as Draft
                        </button>
                        <button type="submit" name="action" value="update"
                                class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">
                            Update Offer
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
</script>
<?php $__env->stopSection(); ?> 
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\Users\hp\Desktop\MTM_SMTP_PRO\resources\views/offers/edit.blade.php ENDPATH**/ ?>