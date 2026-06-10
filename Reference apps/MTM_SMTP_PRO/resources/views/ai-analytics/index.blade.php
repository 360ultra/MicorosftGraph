@extends('layouts.app')

@section('header')
<h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('AI Analytics') }}
        </h2>
@endsection

@section('content')
<div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">AI Analytics</h1>
                    <p class="text-gray-600 mt-1">AI-powered insights and performance analytics</p>
                </div>
                <button onclick="refreshAnalytics()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">
                    Refresh
                </button>
            </div>

            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Key Metrics -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-blue-500 rounded-md flex items-center justify-center">
                                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Delivery Rate</dt>
                                    <dd class="text-lg font-medium text-gray-900">{{ number_format($analytics['delivery_rate'] ?? 0, 1) }}%</dd>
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
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Open Rate</dt>
                                    <dd class="text-lg font-medium text-gray-900">{{ number_format($analytics['open_rate'] ?? 0, 1) }}%</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-purple-500 rounded-md flex items-center justify-center">
                                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Click Rate</dt>
                                    <dd class="text-lg font-medium text-gray-900">{{ number_format($analytics['click_rate'] ?? 0, 1) }}%</dd>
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
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Conversion Rate</dt>
                                    <dd class="text-lg font-medium text-gray-900">{{ number_format($analytics['conversion_rate'] ?? 0, 1) }}%</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <!-- Email Performance Chart -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Email Performance Over Time</h3>
                        <canvas id="emailPerformanceChart" width="400" height="200"></canvas>
                    </div>
                </div>

                <!-- SMTP Account Performance -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">SMTP Account Performance</h3>
                        <canvas id="smtpPerformanceChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>

            <!-- AI Insights -->
            <div class="bg-white shadow rounded-lg mb-8">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">AI Insights & Recommendations</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Performance Insights -->
                        <div>
                            <h4 class="text-md font-medium text-gray-900 mb-3">Performance Insights</h4>
                            <div class="space-y-3">
                                @if(isset($insights['performance']))
                                    @foreach($insights['performance'] as $insight)
                                        <div class="bg-blue-50 border border-blue-200 rounded-md p-3">
                                            <div class="flex">
                                                <div class="flex-shrink-0">
                                                    <svg class="h-5 w-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                    </svg>
                                                </div>
                                                <div class="ml-3">
                                                    <p class="text-sm text-blue-800">{{ $insight }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="bg-gray-50 border border-gray-200 rounded-md p-3">
                                        <p class="text-sm text-gray-600">No performance insights available yet.</p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Recommendations -->
                        <div>
                            <h4 class="text-md font-medium text-gray-900 mb-3">Recommendations</h4>
                            <div class="space-y-3">
                                @if(isset($insights['recommendations']))
                                    @foreach($insights['recommendations'] as $recommendation)
                                        <div class="bg-green-50 border border-green-200 rounded-md p-3">
                                            <div class="flex">
                                                <div class="flex-shrink-0">
                                                    <svg class="h-5 w-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                                                    </svg>
                                                </div>
                                                <div class="ml-3">
                                                    <p class="text-sm text-green-800">{{ $recommendation }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="bg-gray-50 border border-gray-200 rounded-md p-3">
                                        <p class="text-sm text-gray-600">No recommendations available yet.</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- AI Content Generation -->
            <div class="bg-white shadow rounded-lg mb-8">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">AI Content Generation</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Subject Line Generator -->
                        <div class="border border-gray-200 rounded-lg p-4">
                            <h4 class="text-md font-medium text-gray-900 mb-3">Subject Line Generator</h4>
                            <div class="space-y-3">
                                <input type="text" id="subjectPrompt" placeholder="Enter your topic or product" 
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <button onclick="generateSubject()" class="w-full bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">
                                    Generate Subject Lines
                                </button>
                                <div id="subjectResults" class="space-y-2"></div>
                            </div>
                        </div>

                        <!-- Email Content Generator -->
                        <div class="border border-gray-200 rounded-lg p-4">
                            <h4 class="text-md font-medium text-gray-900 mb-3">Email Content Generator</h4>
                            <div class="space-y-3">
                                <textarea id="contentPrompt" rows="3" placeholder="Describe your email content needs" 
                                          class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"></textarea>
                                <button onclick="generateContent()" class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-md">
                                    Generate Content
                                </button>
                                <div id="contentResults" class="space-y-2"></div>
                            </div>
                        </div>

                        <!-- Offer Generator -->
                        <div class="border border-gray-200 rounded-lg p-4">
                            <h4 class="text-md font-medium text-gray-900 mb-3">Offer Generator</h4>
                            <div class="space-y-3">
                                <input type="text" id="offerPrompt" placeholder="Enter your product/service" 
                                       class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <button onclick="generateOffer()" class="w-full bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded-md">
                                    Generate Offers
                                </button>
                                <div id="offerResults" class="space-y-2"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Performance Trends -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Performance Trends</h3>
                    <canvas id="trendsChart" width="400" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>
@endsection

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Initialize charts
    document.addEventListener('DOMContentLoaded', function() {
        // Email Performance Chart
        const emailCtx = document.getElementById('emailPerformanceChart').getContext('2d');
        new Chart(emailCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Delivery Rate',
                    data: [95, 92, 88, 94, 91, 96],
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.1
                }, {
                    label: 'Open Rate',
                    data: [25, 28, 22, 30, 26, 32],
                    borderColor: 'rgb(34, 197, 94)',
                    backgroundColor: 'rgba(34, 197, 94, 0.1)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });

        // SMTP Performance Chart
        const smtpCtx = document.getElementById('smtpPerformanceChart').getContext('2d');
        new Chart(smtpCtx, {
            type: 'doughnut',
            data: {
                labels: ['Gmail', 'Outlook', 'Yahoo', 'Custom'],
                datasets: [{
                    data: [40, 25, 20, 15],
                    backgroundColor: [
                        'rgb(59, 130, 246)',
                        'rgb(16, 185, 129)',
                        'rgb(245, 158, 11)',
                        'rgb(239, 68, 68)'
                    ]
                }]
            },
            options: {
                responsive: true
            }
        });

        // Trends Chart
        const trendsCtx = document.getElementById('trendsChart').getContext('2d');
        new Chart(trendsCtx, {
            type: 'bar',
            data: {
                labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
                datasets: [{
                    label: 'Emails Sent',
                    data: [1200, 1400, 1100, 1600],
                    backgroundColor: 'rgba(59, 130, 246, 0.8)'
                }, {
                    label: 'Conversions',
                    data: [48, 56, 44, 64],
                    backgroundColor: 'rgba(34, 197, 94, 0.8)'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    });

    function refreshAnalytics() {
        window.location.reload();
    }

    function generateSubject() {
        const prompt = document.getElementById('subjectPrompt').value;
        if (!prompt) {
            alert('Please enter a topic or product');
            return;
        }

        // Simulate AI generation
        const results = [
            `🔥 Limited Time: ${prompt} - Don't Miss Out!`,
            `Your ${prompt} is Ready - Claim Now`,
            `Exclusive ${prompt} Offer - Today Only`,
            `Transform Your Results with ${prompt}`,
            `The ${prompt} Secret You Need to Know`
        ];

        const container = document.getElementById('subjectResults');
        container.innerHTML = results.map(result => 
            `<div class="bg-blue-50 border border-blue-200 rounded p-2 text-sm">${result}</div>`
        ).join('');
    }

    function generateContent() {
        const prompt = document.getElementById('contentPrompt').value;
        if (!prompt) {
            alert('Please describe your email content needs');
            return;
        }

        // Simulate AI generation
        const content = `Dear Valued Customer,

I hope this email finds you well. I wanted to personally reach out about ${prompt}.

Here's what makes this opportunity special:
• Exclusive access to premium features
• Proven results from satisfied customers
• Limited-time availability
• Risk-free trial period

Don't wait - this offer won't last long!

Best regards,
Your Team`;

        const container = document.getElementById('contentResults');
        container.innerHTML = `<div class="bg-green-50 border border-green-200 rounded p-3 text-sm whitespace-pre-line">${content}</div>`;
    }

    function generateOffer() {
        const prompt = document.getElementById('offerPrompt').value;
        if (!prompt) {
            alert('Please enter your product/service');
            return;
        }

        // Simulate AI generation
        const offers = [
            `50% OFF ${prompt} - Limited Time Only`,
            `Free ${prompt} Trial - No Credit Card Required`,
            `Buy 1 ${prompt}, Get 1 Free`,
            `Exclusive ${prompt} Bundle - Save 30%`,
            `VIP Access to ${prompt} - Premium Features Included`
        ];

        const container = document.getElementById('offerResults');
        container.innerHTML = offers.map(offer => 
            `<div class="bg-purple-50 border border-purple-200 rounded p-2 text-sm">${offer}</div>`
        ).join('');
    }

    // Auto-refresh analytics every 5 minutes
    setInterval(refreshAnalytics, 300000);
</script> 