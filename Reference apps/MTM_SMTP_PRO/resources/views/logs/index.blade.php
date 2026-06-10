@extends('layouts.app')

@section('header')
<div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('System Logs') }}
            </h2>
            <div class="flex space-x-3">
                <button onclick="clearLogs()" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-md text-sm">
                    Clear Logs
                </button>
                <button onclick="toggleAutoRefresh()" id="autoRefreshBtn" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm">
                    Auto Refresh: ON
                </button>
            </div>
        </div>
@endsection

@section('content')
<div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <!-- Log Filter -->
                    <div class="mb-4 flex space-x-4">
                        <label class="flex items-center">
                            <input type="checkbox" id="showInfo" checked class="mr-2">
                            <span class="text-sm">Info</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" id="showWarning" checked class="mr-2">
                            <span class="text-sm">Warning</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" id="showError" checked class="mr-2">
                            <span class="text-sm">Error</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" id="showDebug" class="mr-2">
                            <span class="text-sm">Debug</span>
                        </label>
                    </div>

                    <!-- Log Viewer -->
                    <div class="bg-gray-900 text-green-400 p-4 rounded-lg font-mono text-sm h-96 overflow-y-auto">
                        <div id="logContent"></div>
                    </div>

                    <!-- Log Stats -->
                    <div class="mt-4 grid grid-cols-4 gap-4 text-sm">
                        <div class="bg-blue-100 p-2 rounded">
                            <span class="font-medium">Info:</span> <span id="infoCount">0</span>
                        </div>
                        <div class="bg-yellow-100 p-2 rounded">
                            <span class="font-medium">Warning:</span> <span id="warningCount">0</span>
                        </div>
                        <div class="bg-red-100 p-2 rounded">
                            <span class="font-medium">Error:</span> <span id="errorCount">0</span>
                        </div>
                        <div class="bg-gray-100 p-2 rounded">
                            <span class="font-medium">Total:</span> <span id="totalCount">0</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

<script>
let autoRefresh = true;
let refreshInterval;

function toggleAutoRefresh() {
    autoRefresh = !autoRefresh;
    const btn = document.getElementById('autoRefreshBtn');
    
    if (autoRefresh) {
        btn.textContent = 'Auto Refresh: ON';
        btn.className = 'bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-sm';
        startAutoRefresh();
    } else {
        btn.textContent = 'Auto Refresh: OFF';
        btn.className = 'bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm';
        stopAutoRefresh();
    }
}

function startAutoRefresh() {
    if (refreshInterval) clearInterval(refreshInterval);
    refreshInterval = setInterval(loadLogs, 2000);
}

function stopAutoRefresh() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
        refreshInterval = null;
    }
}

function clearLogs() {
    if (confirm('Are you sure you want to clear all logs?')) {
        fetch('/logs/clear', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('logContent').innerHTML = '';
                updateCounts();
            }
        });
    }
}

function loadLogs() {
    fetch('/logs/latest')
        .then(response => response.json())
        .then(data => {
            const logContent = document.getElementById('logContent');
            logContent.innerHTML = '';
            
            let infoCount = 0, warningCount = 0, errorCount = 0;
            
            data.logs.forEach(log => {
                const showInfo = document.getElementById('showInfo').checked;
                const showWarning = document.getElementById('showWarning').checked;
                const showError = document.getElementById('showError').checked;
                const showDebug = document.getElementById('showDebug').checked;
                
                let shouldShow = false;
                let color = 'text-green-400';
                
                switch (log.level) {
                    case 'info':
                        shouldShow = showInfo;
                        color = 'text-green-400';
                        infoCount++;
                        break;
                    case 'warning':
                        shouldShow = showWarning;
                        color = 'text-yellow-400';
                        warningCount++;
                        break;
                    case 'error':
                        shouldShow = showError;
                        color = 'text-red-400';
                        errorCount++;
                        break;
                    case 'debug':
                        shouldShow = showDebug;
                        color = 'text-blue-400';
                        break;
                }
                
                if (shouldShow) {
                    logContent.innerHTML += `<div class="${color}">[${log.timestamp}] ${log.message}</div>`;
                }
            });
            
            document.getElementById('infoCount').textContent = infoCount;
            document.getElementById('warningCount').textContent = warningCount;
            document.getElementById('errorCount').textContent = errorCount;
            document.getElementById('totalCount').textContent = data.logs.length;
            
            logContent.scrollTop = logContent.scrollHeight;
        })
        .catch(error => {
            console.error('Error loading logs:', error);
        });
}

function updateCounts() {
    document.getElementById('infoCount').textContent = '0';
    document.getElementById('warningCount').textContent = '0';
    document.getElementById('errorCount').textContent = '0';
    document.getElementById('totalCount').textContent = '0';
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    loadLogs();
    startAutoRefresh();
    
    // Add event listeners for filters
    document.getElementById('showInfo').addEventListener('change', loadLogs);
    document.getElementById('showWarning').addEventListener('change', loadLogs);
    document.getElementById('showError').addEventListener('change', loadLogs);
    document.getElementById('showDebug').addEventListener('change', loadLogs);
});
</script> 