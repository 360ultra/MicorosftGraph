<?php $__env->startSection('header'); ?>
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                <?php echo e(__('Offers')); ?>

            </h2>
            <div class="flex space-x-2">
                <button onclick="openImportModal()" class="bg-purple-600 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded">
                    Import Offers
                </button>
                <a href="<?php echo e(route('networks.index')); ?>" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                    Manage Networks
                </a>
                <a href="<?php echo e(route('offers.create')); ?>" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    Create Offer
                </a>
            </div>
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
                    <?php if($offers->count() > 0): ?>
                        <!-- Bulk Actions Bar -->
                        <div id="bulkActionsBar" class="hidden mb-4 p-4 bg-gray-50 rounded-lg border">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-4">
                                    <span id="selectedCount" class="text-sm font-medium text-gray-700">0 offers selected</span>
                                    <button onclick="selectAll()" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Select All</button>
                                    <button onclick="deselectAll()" class="text-gray-600 hover:text-gray-800 text-sm font-medium">Deselect All</button>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <button onclick="deleteSelected()" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm">
                                        Delete Selected
                                    </button>
                                    <button onclick="deleteAll()" class="bg-red-800 hover:bg-red-900 text-white px-3 py-1 rounded text-sm">
                                        Delete All
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Filters -->
                        <div class="mb-4 p-4 bg-gray-50 rounded-lg border">
                            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                                <div>
                                    <label for="networkFilter" class="block text-sm font-medium text-gray-700 mb-1">Network</label>
                                    <select id="networkFilter" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">All Networks</option>
                                        <?php $__currentLoopData = $networks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $network): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($network->id); ?>"><?php echo e($network->name); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                </div>
                                <div>
                                    <label for="statusFilter" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                                    <select id="statusFilter" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">All Status</option>
                                        <option value="active">Active</option>
                                        <option value="paused">Paused</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="approvalFilter" class="block text-sm font-medium text-gray-700 mb-1">Approval</label>
                                    <select id="approvalFilter" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">All Approval</option>
                                        <option value="approved">Approved</option>
                                        <option value="pending">Pending</option>
                                        <option value="rejected">Rejected</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="offerIdFilter" class="block text-sm font-medium text-gray-700 mb-1">Offer ID</label>
                                    <input type="text" id="offerIdFilter" placeholder="Search by ID..." class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div>
                                    <label for="searchFilter" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                                    <input type="text" id="searchFilter" placeholder="Search offers..." class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-3 text-left">
                                            <input type="checkbox" id="selectAllCheckbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Network ID</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Network</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Commission</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Approval</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Clicks</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Conversions</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php $__currentLoopData = $offers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $offer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <tr class="offer-row" data-network="<?php echo e($offer->network_id); ?>" data-status="<?php echo e($offer->status); ?>" data-approval="<?php echo e($offer->approval_status ?? 'pending'); ?>" data-offer-id="<?php echo e($offer->id); ?>" data-network-offer-id="<?php echo e($offer->network_offer_id ?? ''); ?>">
                                            <td class="px-3 py-4 whitespace-nowrap">
                                                <input type="checkbox" class="offer-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500" value="<?php echo e($offer->id); ?>">
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <span class="font-mono text-xs"><?php echo e($offer->id); ?></span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php if($offer->network_offer_id): ?>
                                                    <span class="font-mono text-xs bg-gray-100 px-2 py-1 rounded"><?php echo e($offer->network_offer_id); ?></span>
                                                <?php else: ?>
                                                    <span class="text-gray-400">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo e($offer->name); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo e(Str::limit($offer->description, 50)); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php if($offer->network): ?>
                                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                                        <?php echo e($offer->network->name); ?>

                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-sm text-gray-500">Manual</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo e($offer->category ?? 'N/A'); ?>

                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                $<?php echo e(number_format($offer->payout, 2)); ?> <?php echo e(strtoupper($offer->payout_type ?? 'CPA')); ?>

                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                    <?php if($offer->status === 'active'): ?> bg-green-100 text-green-800
                                                    <?php elseif($offer->status === 'paused'): ?> bg-yellow-100 text-yellow-800
                                                    <?php else: ?> bg-red-100 text-red-800
                                                    <?php endif; ?>">
                                                    <?php echo e(ucfirst($offer->status)); ?>

                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                    <?php if(($offer->approval_status ?? 'pending') === 'approved'): ?> bg-green-100 text-green-800
                                                    <?php elseif(($offer->approval_status ?? 'pending') === 'rejected'): ?> bg-red-100 text-red-800
                                                    <?php else: ?> bg-yellow-100 text-yellow-800
                                                    <?php endif; ?>">
                                                    <?php echo e(ucfirst($offer->approval_status ?? 'pending')); ?>

                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo e($offer->daily_clicks ?? 0); ?>

                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo e($offer->daily_conversions ?? 0); ?>

                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo e($offer->created_at->format('M d, Y')); ?>

                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex space-x-2">
                                                    <a href="<?php echo e(route('offers.show', $offer)); ?>" class="text-blue-600 hover:text-blue-900">View</a>
                                                    <a href="<?php echo e(route('offers.edit', $offer)); ?>" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                                    <button type="button" class="text-cyan-600 hover:text-cyan-900" onclick="previewOffer(<?php echo e($offer->id); ?>)">Preview</button>
                                                    
                                                    <?php if($offer->isFromNetwork()): ?>
                                                        <form action="<?php echo e(route('offers.sync', $offer)); ?>" method="POST" class="inline">
                                                            <?php echo csrf_field(); ?>
                                                            <button type="submit" class="text-green-600 hover:text-green-900">Sync</button>
                                                        </form>
                                                    <?php endif; ?>
                                                    
                                                    <form action="<?php echo e(route('offers.toggle-status', $offer)); ?>" method="POST" class="inline">
                                                        <?php echo csrf_field(); ?>
                                                        <button type="submit" class="text-yellow-600 hover:text-yellow-900">
                                                            <?php echo e($offer->status === 'active' ? 'Deactivate' : 'Activate'); ?>

                                                        </button>
                                                    </form>
                                                    
                                                    <form action="<?php echo e(route('offers.duplicate', $offer)); ?>" method="POST" class="inline">
                                                        <?php echo csrf_field(); ?>
                                                        <button type="submit" class="text-purple-600 hover:text-purple-900">Duplicate</button>
                                                    </form>
                                                    
                                                    <form action="<?php echo e(route('offers.destroy', $offer)); ?>" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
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
                            <?php echo e($offers->links()); ?>

                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <div class="text-gray-500 text-lg mb-4">No offers found</div>
                            <div class="flex justify-center space-x-4">
                                <a href="<?php echo e(route('networks.index')); ?>" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                                    Add Network First
                                </a>
                                <a href="<?php echo e(route('offers.create')); ?>" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                    Create Manual Offer
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Import Modal -->
    <div id="importModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-gray-900">Import Offers from Network</h3>
                    <button onclick="closeImportModal()" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Import Tabs -->
                <div class="border-b border-gray-200 mb-4">
                    <nav class="-mb-px flex space-x-8">
                        <button onclick="switchTab('single')" id="single-tab" class="tab-button border-b-2 border-blue-500 text-blue-600 py-2 px-1 text-sm font-medium">
                            Single Offer
                        </button>
                        <button onclick="switchTab('multiple')" id="multiple-tab" class="tab-button border-b-2 border-transparent text-gray-500 hover:text-gray-700 py-2 px-1 text-sm font-medium">
                            Multiple Offers
                        </button>
                        <button onclick="switchTab('all')" id="all-tab" class="tab-button border-b-2 border-transparent text-gray-500 hover:text-gray-700 py-2 px-1 text-sm font-medium">
                            All Offers
                        </button>
                    </nav>
                </div>

                <!-- Import Info Note -->
                <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded-md">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-blue-700">
                                <strong>Import Policy:</strong> Only active and approved offers will be imported. Offers requiring approval requests will be skipped automatically.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Single Offer Import -->
                <div id="single-import" class="import-section">
                    <form id="singleImportForm" class="space-y-4">
                        <?php echo csrf_field(); ?>
                        <div>
                            <label for="single-network" class="block text-sm font-medium text-gray-700">Network</label>
                            <select id="single-network" name="network_id" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select Network</option>
                                <?php $__currentLoopData = auth()->user()->networks()->where('is_active', true)->get(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $network): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($network->id); ?>"><?php echo e($network->name); ?> (<?php echo e($network->type); ?>)</option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div>
                            <label for="single-offer-id" class="block text-sm font-medium text-gray-700">Offer ID</label>
                            <input type="text" id="single-offer-id" name="offer_id" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Enter offer ID from network">
                        </div>
                        <div class="flex items-center">
                            <input type="checkbox" id="single-update-existing" name="update_existing" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="single-update-existing" class="ml-2 block text-sm text-gray-900">
                                Update existing offers
                            </label>
                        </div>
                        <div class="flex justify-end space-x-3">
                            <button type="button" onclick="closeImportModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded">
                                Cancel
                            </button>
                            <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                                Import Offer
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Multiple Offers Import -->
                <div id="multiple-import" class="import-section hidden">
                    <form id="multipleImportForm" class="space-y-4">
                        <?php echo csrf_field(); ?>
                        <div>
                            <label for="multiple-network" class="block text-sm font-medium text-gray-700">Network</label>
                            <select id="multiple-network" name="network_id" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select Network</option>
                                <?php $__currentLoopData = auth()->user()->networks()->where('is_active', true)->get(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $network): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($network->id); ?>"><?php echo e($network->name); ?> (<?php echo e($network->type); ?>)</option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div>
                            <label for="multiple-offer-ids" class="block text-sm font-medium text-gray-700">Offer IDs (one per line)</label>
                            <textarea id="multiple-offer-ids" name="offer_ids" rows="4" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Enter offer IDs, one per line:&#10;12345&#10;67890&#10;11111"></textarea>
                        </div>
                        <div class="flex items-center">
                            <input type="checkbox" id="multiple-update-existing" name="update_existing" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="multiple-update-existing" class="ml-2 block text-sm text-gray-900">
                                Update existing offers
                            </label>
                        </div>
                        <div class="flex justify-end space-x-3">
                            <button type="button" onclick="closeImportModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded">
                                Cancel
                            </button>
                            <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                                Import Offers
                            </button>
                        </div>
                    </form>
                </div>

                <!-- All Offers Import -->
                <div id="all-import" class="import-section hidden">
                    <form id="allImportForm" class="space-y-4">
                        <?php echo csrf_field(); ?>
                        <div>
                            <label for="all-network" class="block text-sm font-medium text-gray-700">Network</label>
                            <select id="all-network" name="network_id" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select Network</option>
                                <?php $__currentLoopData = auth()->user()->networks()->where('is_active', true)->get(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $network): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($network->id); ?>"><?php echo e($network->name); ?> (<?php echo e($network->type); ?>)</option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div>
                            <label for="all-category" class="block text-sm font-medium text-gray-700">Category Filter (optional)</label>
                            <input type="text" id="all-category" name="category" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="e.g., email, dating, gaming">
                        </div>
                        <div class="flex items-center">
                            <input type="checkbox" id="all-update-existing" name="update_existing" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="all-update-existing" class="ml-2 block text-sm text-gray-900">
                                Update existing offers
                            </label>
                        </div>
                        <div class="flex justify-end space-x-3">
                            <button type="button" onclick="closeImportModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded">
                                Cancel
                            </button>
                            <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                                Import All Offers
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Offer Preview Modal -->
    <div id="offerPreviewModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-gray-900">Offer Preview</h3>
                    <button onclick="closeOfferPreviewModal()" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <div id="offerPreviewContent" class="bg-gray-50 p-4 rounded max-h-96 overflow-y-auto">
                    <!-- Offer details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script>
        function openImportModal() {
            document.getElementById('importModal').classList.remove('hidden');
        }

        function closeImportModal() {
            document.getElementById('importModal').classList.add('hidden');
        }

        function switchTab(tab) {
            // Hide all sections
            document.querySelectorAll('.import-section').forEach(section => {
                section.classList.add('hidden');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('border-blue-500', 'text-blue-600');
                button.classList.add('border-transparent', 'text-gray-500');
            });
            
            // Show selected section
            document.getElementById(tab + '-import').classList.remove('hidden');

            // Add active class to selected tab
            document.getElementById(tab + '-tab').classList.remove('border-transparent', 'text-gray-500');
            document.getElementById(tab + '-tab').classList.add('border-blue-500', 'text-blue-600');
        }

        // Handle form submissions
        document.getElementById('singleImportForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            console.log('Single offer import form submitted');
            console.log('Form data:', new FormData(this));
            
            const formData = new FormData(this);
            const submitButton = this.querySelector('button[type="submit"]');
            const originalText = submitButton.textContent;
            
            submitButton.disabled = true;
            submitButton.textContent = 'Importing...';
            
            console.log('Calling offers.import-single endpoint');
            
            fetch('<?php echo e(route("offers.import-single")); ?>', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);
                if (data.success) {
                    alert('Import completed successfully!');
                    closeImportModal();
                    location.reload();
                } else {
                    alert('Import failed: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Import failed: ' + error.message);
            })
            .finally(() => {
                submitButton.disabled = false;
                submitButton.textContent = originalText;
            });
        });

        document.getElementById('multipleImportForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            console.log('Multiple offers import form submitted');
            console.log('Form data:', new FormData(this));
            
            const formData = new FormData(this);
            const submitButton = this.querySelector('button[type="submit"]');
            const originalText = submitButton.textContent;
            
            submitButton.disabled = true;
            submitButton.textContent = 'Importing...';
            
            console.log('Calling offers.import-all endpoint');
            
            fetch('<?php echo e(route("offers.import-all")); ?>', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);
                if (data.success) {
                    alert('Import completed successfully!');
                    closeImportModal();
                    location.reload();
                } else {
                    alert('Import failed: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Import failed: ' + error.message);
            })
            .finally(() => {
                submitButton.disabled = false;
                submitButton.textContent = originalText;
            });
        });

        document.getElementById('allImportForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            console.log('All offers import form submitted');
            console.log('Form data:', new FormData(this));
            
            const formData = new FormData(this);
            const submitButton = this.querySelector('button[type="submit"]');
            const originalText = submitButton.textContent;
            
            submitButton.disabled = true;
            submitButton.textContent = 'Importing...';
            
            console.log('Calling offers.import-all endpoint');
            
            fetch('<?php echo e(route("offers.import-all")); ?>', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);
                if (data.success) {
                    alert('Import completed successfully!');
                    closeImportModal();
                    location.reload();
                } else {
                    alert('Import failed: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Import failed: ' + error.message);
            })
            .finally(() => {
                submitButton.disabled = false;
                submitButton.textContent = originalText;
            });
        });

        function previewOffer(offerId) {
            document.getElementById('offerPreviewContent').innerHTML = '<div class="text-center py-8">Loading...</div>';
            document.getElementById('offerPreviewModal').classList.remove('hidden');
            fetch(`/offers/${offerId}/preview`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('offerPreviewContent').innerHTML = data.html;
                    } else {
                        document.getElementById('offerPreviewContent').innerHTML = '<div class="text-red-600">Error loading offer preview: ' + data.message + '</div>';
                    }
                })
                .catch(error => {
                    document.getElementById('offerPreviewContent').innerHTML = '<div class="text-red-600">Error loading offer preview</div>';
                });
        }

        function closeOfferPreviewModal() {
            document.getElementById('offerPreviewModal').classList.add('hidden');
        }

        // Close modal when clicking outside
        document.getElementById('offerPreviewModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeOfferPreviewModal();
            }
        });

        // Multi-select functionality
        let selectedOffers = new Set();

        // Initialize checkboxes
        document.addEventListener('DOMContentLoaded', function() {
            initializeCheckboxes();
            initializeFilters();
        });

        function initializeCheckboxes() {
            const selectAllCheckbox = document.getElementById('selectAllCheckbox');
            const offerCheckboxes = document.querySelectorAll('.offer-checkbox');

            // Select all checkbox
            selectAllCheckbox.addEventListener('change', function() {
                const visibleOfferCheckboxes = document.querySelectorAll('.offer-row:not([style*="display: none"]) .offer-checkbox');
                visibleOfferCheckboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                    if (this.checked) {
                        selectedOffers.add(checkbox.value);
                    } else {
                        selectedOffers.delete(checkbox.value);
                    }
                });
                updateBulkActionsBar();
            });

            // Individual checkboxes
            offerCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    if (this.checked) {
                        selectedOffers.add(this.value);
                    } else {
                        selectedOffers.delete(this.value);
                    }
                    updateSelectAllCheckbox();
                    updateBulkActionsBar();
                });
            });
        }

        function updateSelectAllCheckbox() {
            const selectAllCheckbox = document.getElementById('selectAllCheckbox');
            const visibleOfferCheckboxes = document.querySelectorAll('.offer-row:not([style*="display: none"]) .offer-checkbox');
            const checkedVisibleCheckboxes = document.querySelectorAll('.offer-row:not([style*="display: none"]) .offer-checkbox:checked');
            
            selectAllCheckbox.checked = checkedVisibleCheckboxes.length === visibleOfferCheckboxes.length && visibleOfferCheckboxes.length > 0;
            selectAllCheckbox.indeterminate = checkedVisibleCheckboxes.length > 0 && checkedVisibleCheckboxes.length < visibleOfferCheckboxes.length;
        }

        function updateBulkActionsBar() {
            const bulkActionsBar = document.getElementById('bulkActionsBar');
            const selectedCount = document.getElementById('selectedCount');
            
            if (selectedOffers.size > 0) {
                bulkActionsBar.classList.remove('hidden');
                selectedCount.textContent = `${selectedOffers.size} offer${selectedOffers.size === 1 ? '' : 's'} selected`;
            } else {
                bulkActionsBar.classList.add('hidden');
            }
        }

        function selectAll() {
            const visibleOfferCheckboxes = document.querySelectorAll('.offer-row:not([style*="display: none"]) .offer-checkbox');
            visibleOfferCheckboxes.forEach(checkbox => {
                checkbox.checked = true;
                selectedOffers.add(checkbox.value);
            });
            document.getElementById('selectAllCheckbox').checked = true;
            updateBulkActionsBar();
        }

        function deselectAll() {
            const offerCheckboxes = document.querySelectorAll('.offer-checkbox');
            offerCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
                selectedOffers.delete(checkbox.value);
            });
            document.getElementById('selectAllCheckbox').checked = false;
            updateBulkActionsBar();
        }

        function deleteSelected() {
            if (selectedOffers.size === 0) {
                alert('Please select offers to delete');
                return;
            }

            if (!confirm(`Are you sure you want to delete ${selectedOffers.size} offer${selectedOffers.size === 1 ? '' : 's'}?`)) {
                return;
            }

            const formData = new FormData();
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
            formData.append('offer_ids', JSON.stringify(Array.from(selectedOffers)));

            console.log('Deleting offers:', Array.from(selectedOffers));

            fetch('<?php echo e(route("offers.bulk-delete")); ?>', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);
                if (data.success) {
                    alert(`Successfully deleted ${data.deleted_count} offer${data.deleted_count === 1 ? '' : 's'}`);
                    location.reload();
                } else {
                    alert('Error deleting offers: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error deleting offers: ' + error.message);
            });
        }

        function deleteAll() {
            if (!confirm('Are you sure you want to delete ALL offers? This action cannot be undone.')) {
                return;
            }

            const formData = new FormData();
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));

            console.log('Deleting all offers');

            fetch('<?php echo e(route("offers.delete-all")); ?>', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);
                if (data.success) {
                    alert(`Successfully deleted ${data.deleted_count} offer${data.deleted_count === 1 ? '' : 's'}`);
                    location.reload();
                } else {
                    alert('Error deleting offers: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error deleting offers: ' + error.message);
            });
        }

        function initializeFilters() {
            const networkFilter = document.getElementById('networkFilter');
            const statusFilter = document.getElementById('statusFilter');
            const approvalFilter = document.getElementById('approvalFilter');
            const offerIdFilter = document.getElementById('offerIdFilter');
            const searchFilter = document.getElementById('searchFilter');

            function applyFilters() {
                const networkValue = networkFilter.value;
                const statusValue = statusFilter.value;
                const approvalValue = approvalFilter.value;
                const offerIdValue = offerIdFilter.value.toLowerCase();
                const searchValue = searchFilter.value.toLowerCase();

                const rows = document.querySelectorAll('.offer-row');
                
                rows.forEach(row => {
                    const network = row.getAttribute('data-network');
                    const status = row.getAttribute('data-status');
                    const approval = row.getAttribute('data-approval');
                    const offerId = row.getAttribute('data-offer-id');
                    const networkOfferId = row.getAttribute('data-network-offer-id');
                    const text = row.textContent.toLowerCase();

                    let show = true;

                    // Network filter
                    if (networkValue && network !== networkValue) {
                        show = false;
                    }

                    // Status filter
                    if (statusValue && status !== statusValue) {
                        show = false;
                    }

                    // Approval filter
                    if (approvalValue && approval !== approvalValue) {
                        show = false;
                    }

                    // Offer ID filter - search both internal ID and network offer ID
                    if (offerIdValue) {
                        const offerIdMatch = offerId && offerId.toLowerCase().includes(offerIdValue);
                        const networkOfferIdMatch = networkOfferId && networkOfferId.toLowerCase().includes(offerIdValue);
                        if (!offerIdMatch && !networkOfferIdMatch) {
                            show = false;
                        }
                    }

                    // Search filter
                    if (searchValue && !text.includes(searchValue)) {
                        show = false;
                    }

                    row.style.display = show ? '' : 'none';
                });

                // Update select all checkbox after filtering
                updateSelectAllCheckbox();
            }

            networkFilter.addEventListener('change', applyFilters);
            statusFilter.addEventListener('change', applyFilters);
            approvalFilter.addEventListener('change', applyFilters);
            offerIdFilter.addEventListener('input', applyFilters);
            searchFilter.addEventListener('input', applyFilters);
        }
    </script>
<?php $__env->stopSection(); ?> 
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\Users\hp\Desktop\MTM_SMTP_PRO\resources\views/offers/index.blade.php ENDPATH**/ ?>