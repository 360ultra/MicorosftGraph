

<?php $__env->startSection('content'); ?>
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Edit Campaign</h1>
                        <p class="text-gray-600 mt-1">Update campaign settings and content</p>
                    </div>
                    <a href="<?php echo e(route('campaigns.show', $campaign)); ?>" 
                       class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        Back to Campaign
                    </a>
                </div>

                <form action="<?php echo e(route('campaigns.update', $campaign)); ?>" method="POST" x-data="campaignForm()">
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

                    <!-- Campaign Details -->
                    <div class="mb-8">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Campaign Details</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                                    Campaign Name
                                </label>
                                <input type="text" id="name" name="name" value="<?php echo e(old('name', $campaign->name)); ?>"
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="Enter campaign name (leave blank to use campaign ID)">
                            </div>
                            <div>
                                <label for="network_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    Network
                                </label>
                                <select id="network_id" name="network_id" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select a network</option>
                                    <?php $__currentLoopData = $networks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $network): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($network->id); ?>" <?php echo e(old('network_id', $campaign->network_id) == $network->id ? 'selected' : ''); ?>><?php echo e($network->name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div>
                                <label for="offer_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    Offer
                                </label>
                                <select id="offer_id" name="offer_id" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select an offer</option>
                                    <?php $__currentLoopData = $offers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $offer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($offer->id); ?>" data-network="<?php echo e($offer->network_id); ?>" <?php echo e(old('offer_id', $campaign->offer_id) == $offer->id ? 'selected' : ''); ?>><?php echo e($offer->name); ?> (<?php echo e($offer->id); ?>)</option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                        </div>

                        <div class="mt-6">
                            <label for="subject" class="block text-sm font-medium text-gray-700 mb-2">
                                Email Subject *
                            </label>
                            <div class="space-y-2">
                                <div class="flex space-x-2">
                                    <input type="text" id="subject" name="subject" value="<?php echo e(old('subject', $campaign->subject)); ?>" required
                                           class="flex-1 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                           placeholder="Enter email subject">
                                    <button type="button" onclick="convertSubject()" 
                                            class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-md transition duration-200">
                                        Convert
                                    </button>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <label class="flex items-center">
                                        <input type="radio" name="subject_encoding" value="utf8" <?php echo e(old('subject_encoding', $campaign->subject_encoding ?? 'utf8') == 'utf8' ? 'checked' : ''); ?>

                                               class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                        <span class="ml-2 text-sm text-gray-700">UTF-8</span>
                                    </label>
                                    <label class="flex items-center">
                                        <input type="radio" name="subject_encoding" value="base64" <?php echo e(old('subject_encoding', $campaign->subject_encoding) == 'base64' ? 'checked' : ''); ?>

                                               class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                        <span class="ml-2 text-sm text-gray-700">Base64</span>
                                    </label>
                                    <label class="flex items-center">
                                        <input type="radio" name="subject_encoding" value="quoted_printable" <?php echo e(old('subject_encoding', $campaign->subject_encoding) == 'quoted_printable' ? 'checked' : ''); ?>

                                               class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                        <span class="ml-2 text-sm text-gray-700">Quoted Printable</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="mt-6">
                            <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                                Description
                            </label>
                            <textarea id="description" name="description" rows="3"
                                      class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                      placeholder="Campaign description"><?php echo e(old('description', $campaign->description)); ?></textarea>
                        </div>
                    </div>

                    <!-- Email Content -->
                    <div class="mb-8">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Email Content</h3>
                        
                        <div class="mb-6">
                            <label for="from_name" class="block text-sm font-medium text-gray-700 mb-2">
                                From Name
                            </label>
                            <div class="space-y-2">
                                <div class="flex space-x-2">
                                    <input type="text" id="from_name" name="from_name" value="<?php echo e(old('from_name', $campaign->from_name)); ?>"
                                           class="flex-1 border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                           placeholder="Your Name">
                                    <button type="button" onclick="convertFromName()" 
                                            class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-md transition duration-200">
                                        Convert
                                    </button>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <label class="flex items-center">
                                        <input type="radio" name="from_name_encoding" value="utf8" <?php echo e(old('from_name_encoding', $campaign->from_name_encoding ?? 'utf8') == 'utf8' ? 'checked' : ''); ?>

                                               class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                        <span class="ml-2 text-sm text-gray-700">UTF-8</span>
                                    </label>
                                    <label class="flex items-center">
                                        <input type="radio" name="from_name_encoding" value="base64" <?php echo e(old('from_name_encoding', $campaign->from_name_encoding) == 'base64' ? 'checked' : ''); ?>

                                               class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                        <span class="ml-2 text-sm text-gray-700">Base64</span>
                                    </label>
                                    <label class="flex items-center">
                                        <input type="radio" name="from_name_encoding" value="quoted_printable" <?php echo e(old('from_name_encoding', $campaign->from_name_encoding) == 'quoted_printable' ? 'checked' : ''); ?>

                                               class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                        <span class="ml-2 text-sm text-gray-700">Quoted Printable</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-6">
                            <label for="from_email" class="block text-sm font-medium text-gray-700 mb-2">
                                From Email
                            </label>
                            <input type="email" id="from_email" name="from_email" value="<?php echo e(old('from_email', $campaign->from_email)); ?>"
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="your-email@example.com">
                        </div>

                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Reply-To</label>
                            <div class="flex items-center space-x-2 mb-2">
                                <input type="checkbox" id="use_reply_to" name="use_reply_to" <?php echo e(old('use_reply_to', $campaign->use_reply_to) ? 'checked' : ''); ?> onchange="toggleReplyTo()">
                                <span class="text-sm text-gray-700">Enable Reply-To</span>
                            </div>
                            <input type="email" id="reply_to" name="reply_to" value="<?php echo e(old('reply_to', $campaign->reply_to)); ?>"
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="reply@example.com" style="display: <?php echo e(old('use_reply_to', $campaign->use_reply_to) ? 'block' : 'none'); ?>;">
                        </div>

                        <div class="mb-6">
                            <label for="email_content" class="block text-sm font-medium text-gray-700 mb-2">
                                Email Content *
                            </label>
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                                <div>
                                    <textarea id="email_content" name="email_content" rows="10" required
                                              class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                              placeholder="Enter your email content here..." oninput="updatePreview()"><?php echo e(old('email_content', $campaign->content)); ?></textarea>
                                    <p class="mt-1 text-sm text-gray-500">
                                        You can use HTML tags and variables like {{name}}, {{email}}, etc.
                                    </p>
                                    
                                    <!-- Tag Selection Button -->
                                    <div class="mt-3">
                                        <button type="button" 
                                                onclick="openTagModal()"
                                                class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-md transition duration-200">
                                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                            </svg>
                                            Insert Tags
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Live Preview -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Live Preview
                                    </label>
                                    <div id="email_preview" class="w-full border border-gray-300 rounded-md bg-white h-[400px] overflow-y-auto overflow-x-hidden resize-y">
                                        <div class="p-4 min-h-full">
                                            <p class="text-gray-500 text-sm">Preview will appear here as you type...</p>
                                        </div>
                                    </div>
                                    <div class="mt-2 flex justify-between text-xs text-gray-500">
                                        <span>HTML Preview</span>
                                        <span id="preview_info">Ready</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tag Selection Modal -->
                    <div id="tagModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
                        <div class="relative top-20 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-md bg-white">
                            <div class="mt-3">
                                <div class="flex justify-between items-center mb-4">
                                    <h3 class="text-lg font-medium text-gray-900">Available Tags</h3>
                                    <button onclick="closeTagModal()" class="text-gray-400 hover:text-gray-600">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                                    <!-- Random Tags -->
                                    <div class="border rounded-lg p-4">
                                        <h4 class="font-medium text-gray-900 mb-3">Random Values</h4>
                                        <div class="space-y-2">
                                            <button type="button" onclick="insertTag('{{random_a}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{random_a}} - Random lowercase letters
                                            </button>
                                            <button type="button" onclick="insertTag('{{random_A}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{random_A}} - Random uppercase letters
                                            </button>
                                            <button type="button" onclick="insertTag('{{random_n}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{random_n}} - Random numbers
                                            </button>
                                            <button type="button" onclick="insertTag('{{random_an}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{random_an}} - Random alphanumeric
                                            </button>
                                            <button type="button" onclick="insertTag('{{random_mixed}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{random_mixed}} - Random mixed case
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Email Tags -->
                                    <div class="border rounded-lg p-4">
                                        <h4 class="font-medium text-gray-900 mb-3">Email Information</h4>
                                        <div class="space-y-2">
                                            <button type="button" onclick="insertTag('{{email}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{email}} - Full email address
                                            </button>
                                            <button type="button" onclick="insertTag('{{username}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{username}} - Email username
                                            </button>
                                            <button type="button" onclick="insertTag('{{domain}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{domain}} - Email domain
                                            </button>
                                            <button type="button" onclick="insertTag('{{isp}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{isp}} - Email ISP
                                            </button>
                                            <button type="button" onclick="insertTag('{{smtp_email}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{smtp_email}} - SMTP account email
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Date Tags -->
                                    <div class="border rounded-lg p-4">
                                        <h4 class="font-medium text-gray-900 mb-3">Date & Time</h4>
                                        <div class="space-y-2">
                                            <button type="button" onclick="insertTag('{{date}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{date}} - Current date (Y-m-d)
                                            </button>
                                            <button type="button" onclick="insertTag('{{date_dmY}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{date_dmY}} - Date (d/m/Y)
                                            </button>
                                            <button type="button" onclick="insertTag('{{date_mdY}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{date_mdY}} - Date (m/d/Y)
                                            </button>
                                            <button type="button" onclick="insertTag('{{time}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{time}} - Current time
                                            </button>
                                            <button type="button" onclick="insertTag('{{datetime}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{datetime}} - Date and time
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Hex & Special -->
                                    <div class="border rounded-lg p-4">
                                        <h4 class="font-medium text-gray-900 mb-3">Hex & Special</h4>
                                        <div class="space-y-2">
                                            <button type="button" onclick="insertTag('{{hex_6}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{hex_6}} - 6-digit hex color
                                            </button>
                                            <button type="button" onclick="insertTag('{{hex_8}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{hex_8}} - 8-digit hex color
                                            </button>
                                            <button type="button" onclick="insertTag('{{uuid}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{uuid}} - UUID/GUID
                                            </button>
                                            <button type="button" onclick="insertTag('{{unsubscribe_url}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{unsubscribe_url}} - Unsubscribe URL
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Length Options -->
                                    <div class="border rounded-lg p-4">
                                        <h4 class="font-medium text-gray-900 mb-3">Length Options</h4>
                                        <div class="space-y-2">
                                            <button type="button" onclick="insertTag('{{random_a_5}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{random_a_5}} - 5 lowercase letters
                                            </button>
                                            <button type="button" onclick="insertTag('{{random_A_8}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{random_A_8}} - 8 uppercase letters
                                            </button>
                                            <button type="button" onclick="insertTag('{{random_n_4}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{random_n_4}} - 4 numbers
                                            </button>
                                            <button type="button" onclick="insertTag('{{random_an_10}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{random_an_10}} - 10 alphanumeric
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Campaign Tags -->
                                    <div class="border rounded-lg p-4">
                                        <h4 class="font-medium text-gray-900 mb-3">Campaign Info</h4>
                                        <div class="space-y-2">
                                            <button type="button" onclick="insertTag('{{campaign_name}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{campaign_name}} - Campaign name
                                            </button>
                                            <button type="button" onclick="insertTag('{{campaign_id}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{campaign_id}} - Campaign ID
                                            </button>
                                            <button type="button" onclick="insertTag('{{tracking_id}}')" class="block w-full text-left px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 rounded">
                                                {{tracking_id}} - Tracking ID
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex justify-end space-x-3">
                                    <button type="button" onclick="closeTagModal()" 
                                            class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-800 rounded-md">
                                        Close
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tag Modal JavaScript -->
                    <script>
                        function openTagModal() {
                            document.getElementById('tagModal').classList.remove('hidden');
                        }

                        function closeTagModal() {
                            document.getElementById('tagModal').classList.add('hidden');
                        }

                        function insertTag(tag) {
                            const textarea = document.getElementById('email_content');
                            const start = textarea.selectionStart;
                            const end = textarea.selectionEnd;
                            const text = textarea.value;
                            
                            textarea.value = text.substring(0, start) + tag + text.substring(end);
                            textarea.focus();
                            textarea.setSelectionRange(start + tag.length, start + tag.length);
                            
                            // Update preview after insertion
                            updatePreview();
                            
                            // Close modal after insertion
                            closeTagModal();
                        }

                        function updatePreview() {
                            const textarea = document.getElementById('email_content');
                            const preview = document.getElementById('email_preview');
                            const previewInfo = document.getElementById('preview_info');
                            const content = textarea.value;
                            
                            if (content.trim() === '') {
                                preview.querySelector('.p-4').innerHTML = '<p class="text-gray-500 text-sm">Preview will appear here as you type...</p>';
                                previewInfo.textContent = 'Ready';
                                return;
                            }
                            
                            // Replace tags with sample values for preview
                            let previewContent = content
                                .replace(/\{\{random_a\}\}/g, 'abc')
                                .replace(/\{\{random_A\}\}/g, 'ABC')
                                .replace(/\{\{random_n\}\}/g, '123')
                                .replace(/\{\{random_an\}\}/g, 'a1b2c3')
                                .replace(/\{\{random_mixed\}\}/g, 'AbC123')
                                .replace(/\{\{email\}\}/g, 'john.doe@example.com')
                                .replace(/\{\{username\}\}/g, 'john.doe')
                                .replace(/\{\{domain\}\}/g, 'example.com')
                                .replace(/\{\{isp\}\}/g, 'Gmail')
                                .replace(/\{\{smtp_email\}\}/g, 'noreply@yourdomain.com')
                                .replace(/\{\{date\}\}/g, '2025-06-25')
                                .replace(/\{\{date_dmY\}\}/g, '25/06/2025')
                                .replace(/\{\{date_mdY\}\}/g, '06/25/2025')
                                .replace(/\{\{time\}\}/g, '14:30:00')
                                .replace(/\{\{datetime\}\}/g, '2025-06-25 14:30:00')
                                .replace(/\{\{hex_6\}\}/g, '#ff6b35')
                                .replace(/\{\{hex_8\}\}/g, '#ff6b35ff')
                                .replace(/\{\{uuid\}\}/g, '550e8400-e29b-41d4-a716-446655440000')
                                .replace(/\{\{unsubscribe_url\}\}/g, 'https://example.com/unsubscribe?id=123')
                                .replace(/\{\{campaign_name\}\}/g, 'Sample Campaign')
                                .replace(/\{\{campaign_id\}\}/g, '12345')
                                .replace(/\{\{tracking_id\}\}/g, 'track_abc123');
                            
                            // Handle length-specific random tags
                            previewContent = previewContent
                                .replace(/\{\{random_a_5\}\}/g, 'abcde')
                                .replace(/\{\{random_A_8\}\}/g, 'ABCDEFGH')
                                .replace(/\{\{random_n_4\}\}/g, '1234')
                                .replace(/\{\{random_an_10\}\}/g, 'a1b2c3d4e5');
                            
                            preview.querySelector('.p-4').innerHTML = previewContent;
                            previewInfo.textContent = `Preview updated at ${new Date().toLocaleTimeString()}`;
                        }

                        function convertSubject() {
                            const subjectInput = document.getElementById('subject');
                            const encoding = document.querySelector('input[name="subject_encoding"]:checked').value;
                            const text = subjectInput.value;
                            
                            if (!text.trim()) {
                                alert('Please enter a subject first');
                                return;
                            }
                            
                            let converted = '';
                            switch (encoding) {
                                case 'base64':
                                    converted = btoa(unescape(encodeURIComponent(text)));
                                    break;
                                case 'quoted_printable':
                                    converted = quotedPrintableEncode(text);
                                    break;
                                case 'utf8':
                                    // For UTF-8, we need to ensure proper encoding
                                    converted = encodeURIComponent(text).replace(/%/g, '');
                                    break;
                                default:
                                    converted = text;
                            }
                            
                            subjectInput.value = converted;
                        }

                        function convertFromName() {
                            const fromNameInput = document.getElementById('from_name');
                            const encoding = document.querySelector('input[name="from_name_encoding"]:checked').value;
                            const text = fromNameInput.value;
                            
                            if (!text.trim()) {
                                alert('Please enter a from name first');
                                return;
                            }
                            
                            let converted = '';
                            switch (encoding) {
                                case 'base64':
                                    converted = btoa(unescape(encodeURIComponent(text)));
                                    break;
                                case 'quoted_printable':
                                    converted = quotedPrintableEncode(text);
                                    break;
                                case 'utf8':
                                    // For UTF-8, we need to ensure proper encoding
                                    converted = encodeURIComponent(text).replace(/%/g, '');
                                    break;
                                default:
                                    converted = text;
                            }
                            
                            fromNameInput.value = converted;
                        }

                        // Proper Quoted Printable encoding function
                        function quotedPrintableEncode(str) {
                            let result = '';
                            for (let i = 0; i < str.length; i++) {
                                const char = str.charAt(i);
                                const code = str.charCodeAt(i);
                                
                                // Printable ASCII characters (32-126) except = (61)
                                if (code >= 32 && code <= 126 && code !== 61) {
                                    result += char;
                                } else if (code === 32) {
                                    // Space at end of line becomes =20
                                    if (i === str.length - 1 || str.charAt(i + 1) === '\n' || str.charAt(i + 1) === '\r') {
                                        result += '=20';
                                    } else {
                                        result += ' ';
                                    }
                                } else if (code === 9) {
                                    // Tab becomes =09
                                    result += '=09';
                                } else if (code === 13 && i + 1 < str.length && str.charCodeAt(i + 1) === 10) {
                                    // CRLF becomes \r\n
                                    result += '\r\n';
                                    i++; // Skip the LF
                                } else if (code === 10) {
                                    // LF becomes \n
                                    result += '\n';
                                } else {
                                    // All other characters become =XX
                                    result += '=' + code.toString(16).toUpperCase().padStart(2, '0');
                                }
                            }
                            return result;
                        }

                        // Close modal when clicking outside
                        document.getElementById('tagModal').addEventListener('click', function(e) {
                            if (e.target === this) {
                                closeTagModal();
                            }
                        });

                        // Initialize preview on page load
                        document.addEventListener('DOMContentLoaded', function() {
                            updatePreview();
                        });
                    </script>

                    <!-- Target Audience -->
                    <div class="mb-8">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Target Audience</h3>
                        <div>
                            <button type="button" onclick="openEmailListModal()" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-md transition duration-200">
                                Select Email Lists
                            </button>
                            <div id="selectedEmailLists" class="mt-2 text-sm text-gray-700"></div>
                            <input type="hidden" id="email_list_ids" name="email_list_ids[]" value="">
                        </div>
                    </div>

                    <!-- Sending Settings -->
                    <div class="mb-8">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Sending Settings</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label for="smtp_accounts" class="block text-sm font-medium text-gray-700 mb-2">
                                    SMTP Accounts
                                </label>
                                <div class="border border-gray-300 rounded-md p-3 max-h-48 overflow-y-auto">
                                    <div class="space-y-2">
                                        <label class="flex items-center">
                                            <input type="checkbox" name="smtp_accounts[]" value="" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                            <span class="ml-2 text-sm text-gray-700">Auto-select (best available)</span>
                                        </label>
                                        <?php if(isset($smtpAccounts)): ?>
                                            <?php $__currentLoopData = $smtpAccounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <label class="flex items-center">
                                                    <input type="checkbox" name="smtp_accounts[]" value="<?php echo e($account->id); ?>" 
                                                           <?php echo e(in_array($account->id, old('smtp_accounts', [$campaign->smtp_account_id])) ? 'checked' : ''); ?>

                                                           class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                                    <span class="ml-2 text-sm text-gray-700">
                                                        <?php echo e($account->email); ?> (<?php echo e(ucfirst($account->provider)); ?>)
                                                    </span>
                                                </label>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <p class="mt-1 text-sm text-gray-500">
                                    Select multiple SMTP accounts for load balancing. Leave empty for auto-selection.
                                </p>
                            </div>

                            <div>
                                <label for="scheduled_at" class="block text-sm font-medium text-gray-700 mb-2">
                                    Schedule (Optional)
                                </label>
                                <input type="datetime-local" id="scheduled_at" name="scheduled_at" 
                                       value="<?php echo e(old('scheduled_at', $campaign->scheduled_at ? $campaign->scheduled_at->format('Y-m-d\TH:i') : '')); ?>"
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>

                            <div>
                                <label for="send_delay" class="block text-sm font-medium text-gray-700 mb-2">
                                    Send Delay (seconds)
                                </label>
                                <input type="number" id="send_delay" name="send_delay" value="<?php echo e(old('send_delay', $campaign->send_delay ?? 5)); ?>" min="1" max="60"
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex justify-end space-x-3">
                        <a href="<?php echo e(route('campaigns.show', $campaign)); ?>" 
                           class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-md">
                            Cancel
                        </a>
                        <button type="submit" name="action" value="draft"
                                class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md">
                            Save as Draft
                        </button>
                        <button type="submit" name="action" value="schedule"
                                class="bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded-md">
                            Update Schedule
                        </button>
                        <button type="submit" name="action" value="update"
                                class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">
                            Update Campaign
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Email List Modal -->
<div id="emailListModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">Select Email Lists</h3>
            <button onclick="closeEmailListModal()" class="text-gray-400 hover:text-gray-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        <div class="mb-4 flex space-x-4">
            <div>
                <label class="block text-xs font-medium text-gray-700">Geo</label>
                <select id="filterGeo" class="border-gray-300 rounded-md">
                    <option value="">All</option>
                    <?php $__currentLoopData = $geos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $geo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($geo->id); ?>"><?php echo e($geo->name); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700">ISP</label>
                <select id="filterIsp" class="border-gray-300 rounded-md">
                    <option value="">All</option>
                    <?php $__currentLoopData = $isps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $isp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($isp->id); ?>"><?php echo e($isp->name); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
        </div>
        <div class="max-h-80 overflow-y-auto border rounded p-2">
            <div id="emailListCheckboxes">
                <?php $__currentLoopData = $emailLists; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $list): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <label class="flex items-center space-x-2 block mb-1 email-list-row" data-geo="<?php echo e($list->geo_id); ?>" data-isp="<?php echo e($list->isp_id); ?>">
                        <input type="checkbox" class="email-list-checkbox" value="<?php echo e($list->id); ?>" <?php echo e(in_array($list->id, old('email_list_ids', $campaign->email_list_ids ?? [])) ? 'checked' : ''); ?>>
                        <span><?php echo e($list->name); ?> (<?php echo e($list->emails_count ?? 0); ?> emails)</span>
                    </label>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
        <div class="flex justify-end mt-4">
            <button type="button" onclick="applyEmailListSelection()" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md">Apply</button>
            <button type="button" onclick="closeEmailListModal()" class="ml-2 px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-800 rounded-md">Cancel</button>
        </div>
    </div>
</div>

<script>
    function campaignForm() {
        return {
            init() {
                // Initialize form logic here
            }
        }
    }

    function toggleReplyTo() {
        const cb = document.getElementById('use_reply_to');
        const field = document.getElementById('reply_to');
        field.style.display = cb.checked ? 'block' : 'none';
        if (!cb.checked) field.value = '';
    }

    document.getElementById('network_id').addEventListener('change', function() {
        const networkId = this.value;
        const offerSelect = document.getElementById('offer_id');
        offerSelect.innerHTML = '<option value="">Loading...</option>';
        fetch(`/campaigns/offers-by-network/${networkId}`)
            .then(res => res.json())
            .then(offers => {
                offerSelect.innerHTML = '<option value="">Select an offer</option>';
                offers.forEach(offer => {
                    offerSelect.innerHTML += `<option value="${offer.id}">${offer.name} (${offer.id})</option>`;
                });
            });
    });

    function openEmailListModal() {
        document.getElementById('emailListModal').classList.remove('hidden');
    }
    function closeEmailListModal() {
        document.getElementById('emailListModal').classList.add('hidden');
    }
    document.getElementById('filterGeo').addEventListener('change', filterEmailLists);
    document.getElementById('filterIsp').addEventListener('change', filterEmailLists);
    function filterEmailLists() {
        const geo = document.getElementById('filterGeo').value;
        const isp = document.getElementById('filterIsp').value;
        document.querySelectorAll('.email-list-row').forEach(row => {
            const matchGeo = !geo || row.getAttribute('data-geo') === geo;
            const matchIsp = !isp || row.getAttribute('data-isp') === isp;
            row.style.display = matchGeo && matchIsp ? '' : 'none';
        });
    }
    function applyEmailListSelection() {
        const selected = Array.from(document.querySelectorAll('.email-list-checkbox:checked')).map(cb => cb.value);
        document.getElementById('email_list_ids').value = selected.join(',');
        document.getElementById('selectedEmailLists').textContent = selected.length + ' list(s) selected';
        closeEmailListModal();
    }
</script>
<?php $__env->stopSection(); ?> 
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\Users\hp\Desktop\MTM_SMTP_PRO\resources\views/campaigns/edit.blade.php ENDPATH**/ ?>