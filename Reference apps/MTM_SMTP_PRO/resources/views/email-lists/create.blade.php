@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Import Email List</h1>
                        <p class="text-gray-600 mt-1">Create a new email list by importing contacts</p>
                    </div>
                    <a href="{{ route('email-lists.index') }}" 
                       class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition duration-200">
                        Back to Email Lists
                    </a>
                </div>

                <form action="{{ route('email-lists.store') }}" method="POST" enctype="multipart/form-data" x-data="emailListForm()">
                    @csrf
                    
                    @if($errors->any())
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                            <ul class="list-disc list-inside">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- List Details -->
                    <div class="mb-8">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">List Details</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                                    List Name *
                                </label>
                                <input type="text" id="name" name="name" value="{{ old('name') }}" required
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="Enter list name">
                            </div>

                            <div>
                                <label for="category" class="block text-sm font-medium text-gray-700 mb-2">
                                    Category
                                </label>
                                <select id="category" name="category"
                                        class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select category</option>
                                    <option value="fresh" {{ old('category') == 'fresh' ? 'selected' : '' }}>Fresh</option>
                                    <option value="clean" {{ old('category') == 'clean' ? 'selected' : '' }}>Clean</option>
                                    <option value="openers" {{ old('category') == 'openers' ? 'selected' : '' }}>Openers</option>
                                    <option value="clickers" {{ old('category') == 'clickers' ? 'selected' : '' }}>Clickers</option>
                                    <option value="unsubscribers" {{ old('category') == 'unsubscribers' ? 'selected' : '' }}>Unsubscribers</option>
                                    <option value="leads" {{ old('category') == 'leads' ? 'selected' : '' }}>Leads</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                            <div>
                                <label for="isp_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    ISP *
                                </label>
                                <select id="isp_id" name="isp_id" required x-model="selectedIsp" @change="updateIspInfo()"
                                        class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select ISP</option>
                                    @foreach($isps as $isp)
                                        <option value="{{ $isp->id }}" {{ old('isp_id') == $isp->id ? 'selected' : '' }}
                                                data-domain="{{ $isp->domain }}" 
                                                data-domain-type="{{ $isp->domain_type }}">
                                            {{ $isp->name }} ({{ $isp->country_code }})
                                        </option>
                                    @endforeach
                                </select>
                                <div x-show="selectedIsp" class="mt-2 p-3 bg-blue-50 border border-blue-200 rounded-md">
                                    <p class="text-sm text-blue-800">
                                        <strong>Domain Policy:</strong> <span x-text="ispDomainInfo"></span>
                                    </p>
                                    <p x-show="ispDomainRestriction" class="text-sm text-orange-600 mt-1">
                                        <strong>Note:</strong> Only emails from the specified domain will be accepted.
                                    </p>
                                </div>
                            </div>

                            <div>
                                <label for="geo_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    Geographic Location *
                                </label>
                                <select id="geo_id" name="geo_id" required
                                        class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select Geographic Location</option>
                                    @foreach($geos as $geo)
                                        <option value="{{ $geo->id }}" {{ old('geo_id') == $geo->id ? 'selected' : '' }}>
                                            {{ $geo->name }} ({{ $geo->country_code }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mt-6">
                            <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                                Description
                            </label>
                            <textarea id="description" name="description" rows="3"
                                      class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                      placeholder="Describe this email list">{{ old('description') }}</textarea>
                        </div>
                    </div>

                    <!-- Import Method -->
                    <div class="mb-8">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Import Method</h3>
                        
                        <div class="space-y-4">
                            <div class="flex items-center">
                                <input id="method_file" name="import_method" type="radio" value="file" x-model="importMethod"
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                <label for="method_file" class="ml-3 block text-sm font-medium text-gray-700">
                                    Upload File (CSV, TXT, XLSX)
                                </label>
                            </div>
                            
                            <div class="flex items-center">
                                <input id="method_manual" name="import_method" type="radio" value="manual" x-model="importMethod"
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                <label for="method_manual" class="ml-3 block text-sm font-medium text-gray-700">
                                    Manual Entry
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- File Upload -->
                    <div class="mb-8" x-show="importMethod === 'file'">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">File Upload</h3>
                        
                        <div class="mb-6">
                            <label for="email_file" class="block text-sm font-medium text-gray-700 mb-2">
                                Email File *
                            </label>
                            <input type="file" id="email_file" name="email_file" accept=".csv,.txt,.xlsx,.xls"
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <p class="mt-1 text-sm text-gray-500">
                                Supported formats: CSV, TXT, XLSX. File should contain one email per line or column.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="delimiter" class="block text-sm font-medium text-gray-700 mb-2">
                                    Delimiter (for CSV)
                                </label>
                                <select id="delimiter" name="delimiter"
                                        class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                    <option value=",">Comma (,)</option>
                                    <option value=";">Semicolon (;)</option>
                                    <option value="\t">Tab</option>
                                    <option value="|">Pipe (|)</option>
                                </select>
                            </div>

                            <div>
                                <label for="email_column" class="block text-sm font-medium text-gray-700 mb-2">
                                    Email Column (0-based)
                                </label>
                                <input type="number" id="email_column" name="email_column" value="{{ old('email_column', 0) }}" min="0"
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            </div>
                        </div>
                    </div>

                    <!-- Manual Entry -->
                    <div class="mb-8" x-show="importMethod === 'manual'">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Manual Email Entry</h3>
                        
                        <div class="mb-6">
                            <label for="emails_text" class="block text-sm font-medium text-gray-700 mb-2">
                                Email Addresses *
                            </label>
                            <textarea id="emails_text" name="emails_text" rows="10"
                                      class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                      placeholder="Enter email addresses, one per line:&#10;john@example.com&#10;jane@example.com&#10;bob@example.com">{{ old('emails_text') }}</textarea>
                            <p class="mt-1 text-sm text-gray-500">
                                Enter one email address per line. You can also include names in format: "Name &lt;email@example.com&gt;"
                            </p>
                        </div>
                    </div>

                    <!-- Import Options -->
                    <div class="mb-8">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Import Options</h3>
                        
                        <div class="space-y-4">
                            <div class="flex items-center">
                                <input id="skip_duplicates" name="skip_duplicates" type="checkbox" value="1" checked
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="skip_duplicates" class="ml-3 block text-sm font-medium text-gray-700">
                                    Skip duplicate email addresses
                                </label>
                            </div>
                            
                            <div class="flex items-center">
                                <input id="validate_emails" name="validate_emails" type="checkbox" value="1" checked
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="validate_emails" class="ml-3 block text-sm font-medium text-gray-700">
                                    Validate email addresses during import
                                </label>
                            </div>
                            
                            <div class="flex items-center">
                                <input id="send_welcome" name="send_welcome" type="checkbox" value="1"
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="send_welcome" class="ml-3 block text-sm font-medium text-gray-700">
                                    Send welcome email to new subscribers
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex justify-end space-x-3">
                        <a href="{{ route('email-lists.index') }}" 
                           class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded-md">
                            Cancel
                        </a>
                        <button type="submit" 
                                class="bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded-md">
                            Import Email List
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function emailListForm() {
        return {
            importMethod: 'file',
            selectedIsp: '',
            ispDomainInfo: '',
            ispDomainRestriction: false,
            
            init() {
                // Initialize form logic here
                this.updateIspInfo();
            },

            updateIspInfo() {
                if (!this.selectedIsp) {
                    this.ispDomainInfo = '';
                    this.ispDomainRestriction = false;
                    return;
                }

                const select = document.getElementById('isp_id');
                const selectedOption = select.options[select.selectedIndex];
                
                if (selectedOption) {
                    const domain = selectedOption.getAttribute('data-domain');
                    const domainType = selectedOption.getAttribute('data-domain-type');
                    
                    if (domain && domain !== 'null') {
                        this.ispDomainInfo = `Only accepts emails from: ${domain}`;
                        this.ispDomainRestriction = true;
                    } else {
                        this.ispDomainInfo = 'Accepts emails from all domains';
                        this.ispDomainRestriction = false;
                    }
                }
            }
        }
    }
</script>
@endsection 