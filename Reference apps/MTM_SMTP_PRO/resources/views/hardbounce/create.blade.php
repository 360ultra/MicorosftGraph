@extends('layouts.app')

@section('header')
    <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Add Bounce Emails
        </h2>
        <a href="{{ route('hardbounce.index') }}" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
            <i class="fas fa-arrow-left mr-2"></i>Back to Bounces
        </a>
    </div>
@endsection

@section('content')
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('hardbounce.store') }}" enctype="multipart/form-data">
                        @csrf

                        <!-- Import Method Selection -->
                        <div class="mb-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">How would you like to add bounce emails?</h3>
                            <div class="mb-4">
                                <x-input-label for="import_method" :value="__('Import Method')" />
                                <select id="import_method" name="import_method" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required>
                                    <option value="bulk_paste" {{ old('import_method', 'bulk_paste') == 'bulk_paste' ? 'selected' : '' }}>Paste Emails</option>
                                    <option value="bulk_file" {{ old('import_method') == 'bulk_file' ? 'selected' : '' }}>Upload File (CSV/TXT)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Bulk Paste Section -->
                        <div id="bulk-paste-section" class="import-section mb-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Paste Bounce Emails</h3>
                            <div>
                                <x-input-label for="bulk_emails" :value="__('Bounce Email Addresses (One per line)')" />
                                <textarea id="bulk_emails" name="bulk_emails" rows="12" 
                                          class="block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 font-mono text-sm" 
                                          placeholder="bounce1@example.com&#10;bounce2@example.com&#10;bounce3@example.com&#10;...">{{ old('bulk_emails') }}</textarea>
                                <p class="mt-2 text-sm text-gray-500">Enter one bounce email address per line. Invalid emails will be automatically filtered out.</p>
                                <x-input-error :messages="$errors->get('bulk_emails')" class="mt-2" />
                            </div>
                        </div>

                        <!-- Bulk File Upload Section -->
                        <div id="bulk-file-section" class="import-section mb-6" style="display: none;">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Upload Bounce File</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <x-input-label for="bounce_file" :value="__('Upload File')" />
                                    <input type="file" id="bounce_file" name="bounce_file" accept=".csv,.txt,.xlsx,.xls" 
                                           class="block mt-1 w-full border border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                    <p class="mt-2 text-sm text-gray-500">Supported formats: CSV, TXT, Excel (XLSX, XLS)</p>
                                    <x-input-error :messages="$errors->get('bounce_file')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="file_format" :value="__('File Format')" />
                                    <select id="file_format" name="file_format" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                        <option value="auto">Auto-detect</option>
                                        <option value="csv">CSV (comma-separated)</option>
                                        <option value="txt">TXT (one email per line)</option>
                                        <option value="excel">Excel (first column)</option>
                                    </select>
                                    <p class="mt-2 text-sm text-gray-500">Select the format of your uploaded file</p>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex items-center justify-end mt-6 space-x-4">
                            <x-primary-button type="submit" name="action" value="add_only" class="bg-blue-600 hover:bg-blue-700">
                                <i class="fas fa-plus mr-2"></i>{{ __('Add Bounces Only') }}
                            </x-primary-button>
                            <x-primary-button type="submit" name="action" value="process_and_remove" class="bg-red-600 hover:bg-red-700">
                                <i class="fas fa-cogs mr-2"></i>{{ __('Process & Remove from Lists') }}
                            </x-primary-button>
                        </div>

                        <!-- Info Box -->
                        <div class="mt-6 bg-blue-50 border border-blue-200 rounded-md p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-info-circle text-blue-400"></i>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">What happens when you process bounces?</h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li>Bounce emails are added to the bounce list</li>
                                            <li>Emails are removed from all email lists</li>
                                            <li>Email list counts are automatically updated</li>
                                            <li>Future campaigns will skip these emails</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Import method toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const importMethodSelect = document.getElementById('import_method');
            const sections = {
                'bulk_paste': document.getElementById('bulk-paste-section'),
                'bulk_file': document.getElementById('bulk-file-section')
            };

            function showSection(method) {
                // Hide all sections
                Object.values(sections).forEach(section => {
                    if (section) section.style.display = 'none';
                });
                
                // Show selected section
                if (sections[method]) {
                    sections[method].style.display = 'block';
                }
            }

            // Add event listener for select change
            importMethodSelect.addEventListener('change', function() {
                showSection(this.value);
            });

            // Show initial section
            showSection(importMethodSelect.value);
        });
    </script>
@endsection 