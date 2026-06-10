// Email Campaign Manager - JavaScript functionality

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        if (window.bootstrap) return new window.bootstrap.Tooltip(tooltipTriggerEl);
        return null;
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            if (window.bootstrap) {
                var bsAlert = new window.bootstrap.Alert(alert);
                bsAlert.close();
            }
        });
    }, 5000);

    // File upload drag and drop
    initializeFileUpload();
    
    // Form validation
    initializeFormValidation();
    
    // SMTP configuration helpers
    initializeSMTPHelpers();
});

// CSRF helper using fetch to get token from server endpoint
let CSRF_TOKEN_PROMISE = null;
function initCSRFToken() {
    if (!CSRF_TOKEN_PROMISE) {
        CSRF_TOKEN_PROMISE = fetch('/csrf_token')
            .then(r => r.json())
            .then(j => j.token);
    }
    return CSRF_TOKEN_PROMISE;
}

function getCSRFToken() {
    return initCSRFToken();
}

// wrapper to auto-attach token
function fetchWithCSRF(url, options) {
    options = options || {};
    return getCSRFToken().then(token => {
        options.headers = options.headers || {};
        options.headers['X-CSRFToken'] = token;
        return fetch(url, options);
    });
}

function initializeFileUpload() {
    const fileInput = document.getElementById('file');
    if (fileInput) {
        const uploadArea = fileInput.closest('.card-body');
        
        if (uploadArea) {
            uploadArea.classList.add('file-upload-area');
            
            uploadArea.addEventListener('dragover', function(e) {
                e.preventDefault();
                uploadArea.classList.add('dragover');
            });
            
            uploadArea.addEventListener('dragleave', function(e) {
                e.preventDefault();
                uploadArea.classList.remove('dragover');
            });
            
            uploadArea.addEventListener('drop', function(e) {
                e.preventDefault();
                uploadArea.classList.remove('dragover');
                
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    fileInput.files = files;
                    updateFileInfo(files[0]);
                }
            });
        }
        
        fileInput.addEventListener('change', function(e) {
            if (e.target.files.length > 0) {
                updateFileInfo(e.target.files[0]);
            }
        });
    }
}

function updateFileInfo(file) {
    const fileInfo = document.getElementById('file-info');
    if (!fileInfo) {
        const fileInput = document.getElementById('file');
        const infoDiv = document.createElement('div');
        infoDiv.id = 'file-info';
        infoDiv.className = 'mt-2 text-muted';
        fileInput.parentNode.appendChild(infoDiv);
    }
    const infoDiv = document.getElementById('file-info');
    infoDiv.textContent = `File: ${file.name} (${formatBytes(file.size)})`;
}

function formatBytes(bytes, decimals = 2) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}

function initializeFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
}

function initializeSMTPHelpers() {
    // Any SMTP configuration helpers can go here
}

function showAlert(message, type) {
    const alertPlaceholder = document.getElementById('alert-placeholder') || document.querySelector('.container-fluid');
    if (!alertPlaceholder) return;
    
    const wrapper = document.createElement('div');
    const alertClass = type === 'success' ? 'alert-success' : (type === 'warning' ? 'alert-warning' : 'alert-danger');
    const alert = document.createElement('div');
    alert.className = `alert ${alertClass} alert-dismissible fade show`;
    alert.setAttribute('role', 'alert');
    const messageDiv = document.createElement('div');
    messageDiv.textContent = String(message ?? '');
    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'btn-close';
    closeBtn.setAttribute('data-bs-dismiss', 'alert');
    closeBtn.setAttribute('aria-label', 'Close');
    alert.appendChild(messageDiv);
    alert.appendChild(closeBtn);
    wrapper.appendChild(alert);

    alertPlaceholder.prepend(wrapper);
    
    // Auto-dismiss
    setTimeout(() => {
        const alert = wrapper.querySelector('.alert');
        if (alert && window.bootstrap) {
            const bsAlert = new window.bootstrap.Alert(alert);
            bsAlert.close();
        }
    }, 5000);
}

// Global test progress handlers
window.showTestProgress = function() {
    const modalId = 'testProgressModal';
    let modalEl = document.getElementById(modalId);
    if (!modalEl) {
        modalEl = document.createElement('div');
        modalEl.id = modalId;
        modalEl.className = 'modal fade';
        modalEl.setAttribute('data-bs-backdrop', 'static');
        modalEl.innerHTML = `
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center p-4">
                        <div class="spinner-border text-primary mb-3" role="status"></div>
                        <h5>Sending Test Emails...</h5>
                        <p class="text-muted mb-0">Please wait while we verify your campaign settings.</p>
                    </div>
                </div>
            </div>`;
        document.body.appendChild(modalEl);
    }
    if (window.bootstrap) {
        const modal = new window.bootstrap.Modal(modalEl);
        modal.show();
        return modal;
    }
    return null;
};

window.hideTestProgress = function() {
    const modalEl = document.getElementById('testProgressModal');
    if (modalEl && window.bootstrap) {
        const modal = window.bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
    }
};

window.renderTestResultsConsole = function(data) {
    const consoleEl = document.getElementById('testConsole');
    if (!consoleEl) return false;
    const ts = new Date().toLocaleString();
    const header = `[${ts}] ${data && data.success ? 'SUCCESS' : 'DONE'} | success=${data?.success_count || 0} failed=${data?.failed_count || 0}\n`;
    let lines = header;
    const details = data?.detailed_results || [];
    for (const r of details) {
        const smtp = r?.smtp || '-';
        const email = r?.email || '-';
        const status = r?.success ? 'OK' : 'FAIL';
        const msg = (r?.message || '').replace(/\s+/g, ' ').trim();
        lines += `[${status}] ${smtp} -> ${email}${msg ? ' | ' + msg : ''}\n`;
    }
    consoleEl.textContent = lines + '\n' + (consoleEl.textContent || '');
    return true;
};

window.runTestDraft = function(config) {
    const {
        testUrl,
        nameId = 'name',
        subjectId = 'subject',
        contentId = 'content',
        smtpId = 'selectedSmtp',
        testEmailsId = 'test_emails',
        fromNameId = 'custom_from_name',
        campaignIdId = 'campaign_id',
        buttonSelector = 'button[onclick*="testDraft"]'
    } = config;

    const name = document.getElementById(nameId)?.value;
    const subject = document.getElementById(subjectId)?.value;
    const content = document.getElementById(contentId)?.value;
    const selectedSmtp = document.getElementById(smtpId);
    const testEmailsTextarea = document.getElementById(testEmailsId);
    
    if (!subject && !content) {
        showAlert('Please enter subject and content to test the draft.', 'warning');
        return;
    }
    
    if (!selectedSmtp || selectedSmtp.options.length === 0) {
        showAlert('Please select at least one SMTP configuration to test.', 'warning');
        return;
    }
    
    const testEmails = testEmailsTextarea?.value.trim();
    if (!testEmails) {
        showAlert('Please enter test email addresses.', 'warning');
        testEmailsTextarea?.focus();
        return;
    }
    
    const testButton = document.querySelector(buttonSelector);
    const originalText = testButton ? testButton.innerHTML : '';
    if (testButton) {
        testButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        testButton.disabled = true;
    }
    
    window.showTestProgress();
    
    const payload = {
        test_emails: testEmails,
        draft_name: name || 'Draft Test',
        draft_subject: subject,
        draft_content: content,
        draft_from_name: document.getElementById(fromNameId)?.value || '',
        draft_from_address: document.getElementById('custom_from_address')?.value || '',
        draft_return_path: document.getElementById('custom_return_path')?.value || '',
        draft_smtp_config_ids: Array.from(selectedSmtp.options).map(o => o.value)
    };
    
    const campaignIdEl = document.getElementById(campaignIdId);
    if (campaignIdEl) payload.campaign_id = campaignIdEl.value;

    if (window.currentTestController) {
        try { window.currentTestController.abort(); } catch(e) {}
    }
    window.currentTestController = new AbortController();

    fetchWithCSRF(testUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
        signal: window.currentTestController.signal
    })
    .then(response => response.json())
    .then(data => {
        window.hideTestProgress();
        if (typeof window.showTestResults === 'function') {
            window.showTestResults(data);
        }
        const hasConsole = !!document.getElementById('testConsole');
        if (typeof window.renderTestResultsConsole === 'function') {
            window.renderTestResultsConsole(data);
        }
        if (!hasConsole) {
            const level = data.success ? 'success' : (data.failed_count > 0 ? 'warning' : 'error');
            showAlert(data.message || 'Test completed', level);
        }
    })
    .catch(error => {
        window.hideTestProgress();
        if (error.name === 'AbortError') return;
        showAlert('Failed to send test email. Please try again.', 'error');
    })
    .finally(() => {
        if (testButton) {
            testButton.innerHTML = originalText;
            testButton.disabled = false;
        }
    });
};

// Campaign monitoring
function updateCampaignProgress() {
    const progressBars = document.querySelectorAll('.campaign-progress-bar');
    if (progressBars.length === 0) return;

    progressBars.forEach(bar => {
        const campaignId = bar.getAttribute('data-campaign-id');
        fetch(`/campaign_status/${campaignId}`)
            .then(response => response.json())
            .then(data => {
                const percent = (data.sent / data.total) * 100;
                bar.style.width = `${percent}%`;
                bar.setAttribute('aria-valuenow', percent);
                
                const statusText = bar.closest('.card-body').querySelector('.campaign-status-text');
                if (statusText) {
                    statusText.innerText = `${data.sent} / ${data.total} sent (${Math.round(percent)}%)`;
                }
            })
            .catch(error => console.error('Error fetching campaign status:', error));
    });
}

// Update every 10 seconds if on campaigns page
if (document.querySelector('.campaign-progress-bar')) {
    setInterval(updateCampaignProgress, 10000);
}

// Export functionality
function exportData(type) {
    fetchWithCSRF(`/export/${type}`)
        .then(response => response.blob())
        .then(blob => {
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `${type}_export_${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Failed to export data', 'danger');
        });
}

// Campaign-specific export helper
function exportCampaign(campaignId) {
    fetchWithCSRF(`/campaigns/${campaignId}/export`)
        .then(response => response.blob())
        .then(blob => {
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `campaign_${campaignId}_recipients_${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
        })
        .catch(err => {
            console.error('Export campaign error:', err);
            showAlert('Failed to export campaign', 'danger');
        });
}
