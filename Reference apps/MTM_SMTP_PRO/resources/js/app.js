import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Log viewer functionality
window.LogViewer = {
    init() {
        this.logViewer = null;
        this.showLogBtn = null;
        this.logContent = null;
        this.logPollingInterval = null;
    },

    createLogViewer() {
        // Create log viewer HTML if it doesn't exist
        if (!document.getElementById('logViewer')) {
            const logViewerHTML = `
                <div id="logViewer" class="hidden mb-4">
                    <div class="bg-gray-900 text-green-400 p-4 rounded-lg font-mono text-sm h-64 overflow-y-auto">
                        <div id="logContent"></div>
                    </div>
                    <div class="mt-2 flex justify-between items-center">
                        <button onclick="LogViewer.clearLog()" class="text-sm text-gray-600 hover:text-gray-800">
                            Clear Log
                        </button>
                        <button onclick="LogViewer.toggleLogViewer()" class="text-sm text-gray-600 hover:text-gray-800">
                            Hide Log
                        </button>
                    </div>
                </div>
                <button onclick="LogViewer.toggleLogViewer()" id="showLogBtn" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm mb-4">
                    Show Process Log
                </button>
            `;
            
            // Insert before the first form or at the end of the page
            const target = document.querySelector('form') || document.body;
            target.insertAdjacentHTML('beforebegin', logViewerHTML);
        }
        
        this.logViewer = document.getElementById('logViewer');
        this.showLogBtn = document.getElementById('showLogBtn');
        this.logContent = document.getElementById('logContent');
    },

    toggleLogViewer() {
        if (!this.logViewer) {
            this.createLogViewer();
        }
        
        if (this.logViewer.classList.contains('hidden')) {
            this.logViewer.classList.remove('hidden');
            this.showLogBtn.textContent = 'Hide Process Log';
            this.startLogPolling();
        } else {
            this.logViewer.classList.add('hidden');
            this.showLogBtn.textContent = 'Show Process Log';
            this.stopLogPolling();
        }
    },

    clearLog() {
        if (this.logContent) {
            this.logContent.innerHTML = '';
        }
    },

    addLogEntry(message, type = 'info') {
        if (!this.logContent) {
            this.createLogViewer();
        }
        
        const timestamp = new Date().toLocaleTimeString();
        const color = type === 'error' ? 'text-red-400' : type === 'warning' ? 'text-yellow-400' : 'text-green-400';
        
        this.logContent.innerHTML += `<div class="${color}">[${timestamp}] ${message}</div>`;
        this.logContent.scrollTop = this.logContent.scrollHeight;
    },

    startLogPolling() {
        this.addLogEntry('Log viewer started. Monitoring for process activity...');
        this.logPollingInterval = setInterval(() => {
            fetch('/logs/latest')
                .then(response => response.json())
                .then(data => {
                    if (data.logs && data.logs.length > 0) {
                        data.logs.forEach(log => {
                            this.addLogEntry(log.message, log.level);
                        });
                    }
                })
                .catch(error => {
                    // Silently handle errors for polling
                });
        }, 2000);
    },

    stopLogPolling() {
        if (this.logPollingInterval) {
            clearInterval(this.logPollingInterval);
            this.logPollingInterval = null;
        }
    }
};

// Initialize log viewer
document.addEventListener('DOMContentLoaded', function() {
    LogViewer.init();
});
