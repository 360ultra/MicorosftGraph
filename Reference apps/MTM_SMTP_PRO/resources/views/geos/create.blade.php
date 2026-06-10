@extends('layouts.app')

@section('header')
<h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Add New Geographic Location') }}
        </h2>
@endsection

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <!-- Header -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">Add New Geographic Location</h2>
                        <p class="text-gray-600 mt-1">Create a new geographic location for email targeting</p>
                    </div>
                    <a href="{{ route('geos.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2 px-4 rounded-lg transition duration-200">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Geos
                    </a>
                </div>

                <!-- Form -->
                <form action="{{ route('geos.store') }}" method="POST" class="space-y-6">
                    @csrf
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Name -->
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                                Location Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" 
                                   id="name" 
                                   name="name" 
                                   value="{{ old('name') }}"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('name') border-red-500 @enderror"
                                   placeholder="e.g., United States, Europe, Asia-Pacific"
                                   required>
                            @error('name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                            <!-- Country Code -->
                        <div>
                                <label for="country_code" class="block text-sm font-medium text-gray-700 mb-2">
                                    Country Code <span class="text-red-500">*</span>
                            </label>
                                <div class="relative">
                                    <button type="button" 
                                            id="country-dropdown-button"
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-left bg-white @error('country_code') border-red-500 @enderror">
                                        <span id="selected-country-text">Select Country</span>
                                    </button>
                                    <input type="hidden" id="country_code" name="country_code" value="{{ old('country_code') }}" required>
                                    
                                    <div id="country-dropdown" class="absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-y-auto hidden">
                                        <div class="p-2">
                            <input type="text" 
                                                   id="country-search" 
                                                   placeholder="Search countries..." 
                                                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        </div>
                                        <div id="country-list" class="max-h-48 overflow-y-auto">
                                            <!-- Countries will be populated by JavaScript -->
                                        </div>
                        </div>
                        </div>
                                @error('country_code')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Description -->
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                            Description
                        </label>
                        <textarea id="description" 
                                  name="description" 
                                  rows="3"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('description') border-red-500 @enderror"
                                  placeholder="Optional description of this geographic location">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="flex items-center">
                            <input type="checkbox" 
                                   name="is_active" 
                                   value="1" 
                                   {{ old('is_active', true) ? 'checked' : '' }}
                                   class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                            <span class="ml-2 text-sm text-gray-700">Active (available for use in email lists)</span>
                        </label>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                        <a href="{{ route('geos.index') }}" 
                           class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2 px-6 rounded-lg transition duration-200">
                            Cancel
                        </a>
                        <button type="submit" 
                                class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-lg transition duration-200">
                            <i class="fas fa-save mr-2"></i>Create Geo
                        </button>
                    </div>
                </form>

                <!-- Quick Add Examples -->
                <div class="mt-8 p-4 bg-gray-50 rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900 mb-3">Quick Add Examples</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div class="p-3 bg-white rounded border">
                                <div class="font-medium text-sm">🇺🇸 North America</div>
                            <div class="text-xs text-gray-500">US, Canada, Mexico</div>
                        </div>
                        <div class="p-3 bg-white rounded border">
                                <div class="font-medium text-sm">🇪🇺 Europe</div>
                            <div class="text-xs text-gray-500">EU countries</div>
                        </div>
                        <div class="p-3 bg-white rounded border">
                                <div class="font-medium text-sm">🌏 Asia-Pacific</div>
                            <div class="text-xs text-gray-500">Japan, Australia, Singapore</div>
                        </div>
                        <div class="p-3 bg-white rounded border">
                                <div class="font-medium text-sm">🇺🇸 United States</div>
                            <div class="text-xs text-gray-500">US only</div>
                        </div>
                        <div class="p-3 bg-white rounded border">
                                <div class="font-medium text-sm">🇬🇧 United Kingdom</div>
                            <div class="text-xs text-gray-500">UK only</div>
                        </div>
                        <div class="p-3 bg-white rounded border">
                                <div class="font-medium text-sm">🌍 Global</div>
                            <div class="text-xs text-gray-500">Worldwide</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

<script>
document.addEventListener('DOMContentLoaded', function() {
    const countries = [
        { code: 'US', name: 'United States' },
        { code: 'CA', name: 'Canada' },
        { code: 'GB', name: 'United Kingdom' },
        { code: 'DE', name: 'Germany' },
        { code: 'FR', name: 'France' },
        { code: 'IT', name: 'Italy' },
        { code: 'ES', name: 'Spain' },
        { code: 'NL', name: 'Netherlands' },
        { code: 'BE', name: 'Belgium' },
        { code: 'CH', name: 'Switzerland' },
        { code: 'AT', name: 'Austria' },
        { code: 'SE', name: 'Sweden' },
        { code: 'NO', name: 'Norway' },
        { code: 'DK', name: 'Denmark' },
        { code: 'FI', name: 'Finland' },
        { code: 'PL', name: 'Poland' },
        { code: 'CZ', name: 'Czech Republic' },
        { code: 'HU', name: 'Hungary' },
        { code: 'RO', name: 'Romania' },
        { code: 'BG', name: 'Bulgaria' },
        { code: 'HR', name: 'Croatia' },
        { code: 'SI', name: 'Slovenia' },
        { code: 'SK', name: 'Slovakia' },
        { code: 'LT', name: 'Lithuania' },
        { code: 'LV', name: 'Latvia' },
        { code: 'EE', name: 'Estonia' },
        { code: 'IE', name: 'Ireland' },
        { code: 'PT', name: 'Portugal' },
        { code: 'GR', name: 'Greece' },
        { code: 'CY', name: 'Cyprus' },
        { code: 'MT', name: 'Malta' },
        { code: 'LU', name: 'Luxembourg' },
        { code: 'IS', name: 'Iceland' },
        { code: 'LI', name: 'Liechtenstein' },
        { code: 'MC', name: 'Monaco' },
        { code: 'SM', name: 'San Marino' },
        { code: 'VA', name: 'Vatican City' },
        { code: 'AD', name: 'Andorra' },
        { code: 'AU', name: 'Australia' },
        { code: 'NZ', name: 'New Zealand' },
        { code: 'JP', name: 'Japan' },
        { code: 'KR', name: 'South Korea' },
        { code: 'CN', name: 'China' },
        { code: 'IN', name: 'India' },
        { code: 'BR', name: 'Brazil' },
        { code: 'MX', name: 'Mexico' },
        { code: 'AR', name: 'Argentina' },
        { code: 'CL', name: 'Chile' },
        { code: 'CO', name: 'Colombia' },
        { code: 'PE', name: 'Peru' },
        { code: 'VE', name: 'Venezuela' },
        { code: 'EC', name: 'Ecuador' },
        { code: 'BO', name: 'Bolivia' },
        { code: 'PY', name: 'Paraguay' },
        { code: 'UY', name: 'Uruguay' },
        { code: 'ZA', name: 'South Africa' },
        { code: 'EG', name: 'Egypt' },
        { code: 'NG', name: 'Nigeria' },
        { code: 'KE', name: 'Kenya' },
        { code: 'GH', name: 'Ghana' },
        { code: 'ET', name: 'Ethiopia' },
        { code: 'TZ', name: 'Tanzania' },
        { code: 'UG', name: 'Uganda' },
        { code: 'DZ', name: 'Algeria' },
        { code: 'MA', name: 'Morocco' },
        { code: 'TN', name: 'Tunisia' },
        { code: 'LY', name: 'Libya' },
        { code: 'SD', name: 'Sudan' },
        { code: 'CM', name: 'Cameroon' },
        { code: 'CI', name: 'Ivory Coast' },
        { code: 'BF', name: 'Burkina Faso' },
        { code: 'ML', name: 'Mali' },
        { code: 'NE', name: 'Niger' },
        { code: 'TD', name: 'Chad' },
        { code: 'SN', name: 'Senegal' },
        { code: 'GN', name: 'Guinea' },
        { code: 'SL', name: 'Sierra Leone' },
        { code: 'LR', name: 'Liberia' },
        { code: 'TG', name: 'Togo' },
        { code: 'BJ', name: 'Benin' },
        { code: 'GW', name: 'Guinea-Bissau' },
        { code: 'CV', name: 'Cape Verde' },
        { code: 'GM', name: 'Gambia' },
        { code: 'MR', name: 'Mauritania' },
        { code: 'DJ', name: 'Djibouti' },
        { code: 'SO', name: 'Somalia' },
        { code: 'ER', name: 'Eritrea' },
        { code: 'RW', name: 'Rwanda' },
        { code: 'BI', name: 'Burundi' },
        { code: 'MG', name: 'Madagascar' },
        { code: 'MU', name: 'Mauritius' },
        { code: 'SC', name: 'Seychelles' },
        { code: 'KM', name: 'Comoros' },
        { code: 'MZ', name: 'Mozambique' },
        { code: 'ZW', name: 'Zimbabwe' },
        { code: 'ZM', name: 'Zambia' },
        { code: 'MW', name: 'Malawi' },
        { code: 'BW', name: 'Botswana' },
        { code: 'NA', name: 'Namibia' },
        { code: 'LS', name: 'Lesotho' },
        { code: 'SZ', name: 'Eswatini' },
        { code: 'AO', name: 'Angola' },
        { code: 'CG', name: 'Republic of the Congo' },
        { code: 'CD', name: 'Democratic Republic of the Congo' },
        { code: 'GA', name: 'Gabon' },
        { code: 'GQ', name: 'Equatorial Guinea' },
        { code: 'ST', name: 'São Tomé and Príncipe' },
        { code: 'CF', name: 'Central African Republic' },
        { code: 'SS', name: 'South Sudan' },
        { code: 'RU', name: 'Russia' },
        { code: 'UA', name: 'Ukraine' },
        { code: 'BY', name: 'Belarus' },
        { code: 'MD', name: 'Moldova' },
        { code: 'GE', name: 'Georgia' },
        { code: 'AM', name: 'Armenia' },
        { code: 'AZ', name: 'Azerbaijan' },
        { code: 'KZ', name: 'Kazakhstan' },
        { code: 'UZ', name: 'Uzbekistan' },
        { code: 'TM', name: 'Turkmenistan' },
        { code: 'KG', name: 'Kyrgyzstan' },
        { code: 'TJ', name: 'Tajikistan' },
        { code: 'MN', name: 'Mongolia' },
        { code: 'TR', name: 'Turkey' },
        { code: 'IL', name: 'Israel' },
        { code: 'JO', name: 'Jordan' },
        { code: 'LB', name: 'Lebanon' },
        { code: 'SY', name: 'Syria' },
        { code: 'IQ', name: 'Iraq' },
        { code: 'IR', name: 'Iran' },
        { code: 'KW', name: 'Kuwait' },
        { code: 'SA', name: 'Saudi Arabia' },
        { code: 'QA', name: 'Qatar' },
        { code: 'BH', name: 'Bahrain' },
        { code: 'AE', name: 'United Arab Emirates' },
        { code: 'OM', name: 'Oman' },
        { code: 'YE', name: 'Yemen' },
        { code: 'AF', name: 'Afghanistan' },
        { code: 'PK', name: 'Pakistan' },
        { code: 'BD', name: 'Bangladesh' },
        { code: 'LK', name: 'Sri Lanka' },
        { code: 'NP', name: 'Nepal' },
        { code: 'BT', name: 'Bhutan' },
        { code: 'MV', name: 'Maldives' },
        { code: 'MY', name: 'Malaysia' },
        { code: 'SG', name: 'Singapore' },
        { code: 'TH', name: 'Thailand' }
    ];

    const dropdownButton = document.getElementById('country-dropdown-button');
    const dropdown = document.getElementById('country-dropdown');
    const countryList = document.getElementById('country-list');
    const countrySearch = document.getElementById('country-search');
    const selectedCountryText = document.getElementById('selected-country-text');
    const countryCodeInput = document.getElementById('country_code');

    // Populate country list
    function populateCountryList(filteredCountries = countries) {
        countryList.innerHTML = '';
        filteredCountries.forEach(country => {
            const item = document.createElement('div');
            item.className = 'flex items-center px-3 py-2 hover:bg-gray-100 cursor-pointer';
            item.innerHTML = `
                <span class="fi fi-${country.code.toLowerCase()} mr-3" style="font-size: 1.2rem;"></span>
                <span class="flex-1">${country.name}</span>
                <span class="text-gray-500 text-sm">${country.code}</span>
            `;
            item.addEventListener('click', () => selectCountry(country));
            countryList.appendChild(item);
        });
    }

    // Select country
    function selectCountry(country) {
        selectedCountryText.innerHTML = `
            <span class="fi fi-${country.code.toLowerCase()} mr-2" style="font-size: 1.1rem;"></span>
            ${country.name}
        `;
        countryCodeInput.value = country.code;
        dropdown.classList.add('hidden');
    }

    // Toggle dropdown
    dropdownButton.addEventListener('click', () => {
        dropdown.classList.toggle('hidden');
        if (!dropdown.classList.contains('hidden')) {
            countrySearch.focus();
        }
    });

    // Search functionality
    countrySearch.addEventListener('input', (e) => {
        const searchTerm = e.target.value.toLowerCase();
        const filteredCountries = countries.filter(country => 
            country.name.toLowerCase().includes(searchTerm) || 
            country.code.toLowerCase().includes(searchTerm)
        );
        populateCountryList(filteredCountries);
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', (e) => {
        if (!dropdownButton.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.classList.add('hidden');
        }
    });

    // Initialize with all countries
    populateCountryList();

    // Set initial value if there's an old value
    const oldValue = countryCodeInput.value;
    if (oldValue) {
        const country = countries.find(c => c.code === oldValue);
        if (country) {
            selectCountry(country);
        }
    }
});
</script> 