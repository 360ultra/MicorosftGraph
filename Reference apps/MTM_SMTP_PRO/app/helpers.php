<?php

use App\Helpers\CountryHelper;

if (!function_exists('getCountryFlag')) {
    /**
     * Convert country code to flag emoji
     */
    function getCountryFlag($countryCode) {
        return CountryHelper::getCountryFlag($countryCode);
    }
}

if (!function_exists('getCountryName')) {
    /**
     * Get country name from country code
     */
    function getCountryName($countryCode) {
        return CountryHelper::getCountryName($countryCode);
    }
} 