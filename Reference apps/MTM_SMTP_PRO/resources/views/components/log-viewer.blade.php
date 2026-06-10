<div class="log-viewer-component">
    <div class="mb-4">
        <h3 class="text-lg font-medium text-gray-900 mb-2">Process Log</h3>
        
        <!-- Log Viewer -->
        <div id="logViewer" class="hidden">
            <div class="bg-gray-900 text-green-400 p-4 rounded-lg font-mono text-sm h-64 overflow-y-auto">
                <div id="logContent"></div>
            </div>
            <div class="mt-2 flex justify-between items-center">
                <button onclick="clearLog()" class="text-sm text-gray-600 hover:text-gray-800">
                    Clear Log
                </button>
                <button onclick="toggleLogViewer()" class="text-sm text-gray-600 hover:text-gray-800">
                    Hide Log
                </button>
            </div>
        </div>
        
        <!-- Show Log Button -->
        <button onclick="toggleLogViewer()" id="showLogBtn" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm">
            Show Process Log
        </button>
    </div>
</div>

<script>
    // Log viewer functionality
    function toggleLogViewer() {
        const logViewer = document.getElementById('logViewer');
        const showLogBtn = document.getElementById('showLogBtn');
        
        if (logViewer.classList.contains('hidden')) {
            logViewer.classList.remove('hidden');
            showLogBtn.textContent = 'Hide Process Log';
            // Start polling for logs
            startLogPolling();
        } else {
            logViewer.classList.add('hidden');
            showLogBtn.textContent = 'Show Process Log';
            // Stop polling
            stopLogPolling();
        }
    }

    function clearLog() {
        document.getElementById('logContent').innerHTML = '';
    }

    function addLogEntry(message, type = 'info') {
        const logContent = document.getElementById('logContent');
        const timestamp = new Date().toLocaleTimeString();
        const color = type === 'error' ? 'text-red-400' : type === 'warning' ? 'text-yellow-400' : 'text-green-400';
        
        logContent.innerHTML += `<div class="${color}">[${timestamp}] ${message}</div>`;
        logContent.scrollTop = logContent.scrollHeight;
    }

    let logPollingInterval;

    function startLogPolling() {
        addLogEntry('Log viewer started. Monitoring for process activity...');
        logPollingInterval = setInterval(() => {
            // Poll for new log entries (this would need a backend endpoint)
            fetch('/api/logs/latest')
                .then(response => response.json())
                .then(data => {
                    if (data.logs && data.logs.length > 0) {
                        data.logs.forEach(log => {
                            addLogEntry(log.message, log.level);
                        });
                    }
                })
                .catch(error => {
                    // Silently handle errors for polling
                });
        }, 2000);
    }

    function stopLogPolling() {
        if (logPollingInterval) {
            clearInterval(logPollingInterval);
            logPollingInterval = null;
        }
    }

    // Make functions globally available
    window.toggleLogViewer = toggleLogViewer;
    window.clearLog = clearLog;
    window.addLogEntry = addLogEntry;
    window.startLogPolling = startLogPolling;
    window.stopLogPolling = stopLogPolling;
</script> 