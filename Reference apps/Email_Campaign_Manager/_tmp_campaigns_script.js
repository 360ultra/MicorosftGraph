const bs = window.bootstrap;
// secondary definitions kept for backward compatibility
function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function checkStatus(campaignId) {
    fetch(`/campaign_status/${campaignId}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert('Error: ' + data.error);
                return;
            }
            
            const progressBar = document.getElementById(`progress-${campaignId}`);
            const progressText = document.getElementById(`progress-text-${campaignId}`);
            
            if (progressBar && progressText) {
                const percentage = data.total > 0 ? (data.sent / data.total) * 100 : 0;
                progressBar.style.width = percentage + '%';
                progressText.textContent = `${data.sent}/${data.total}`;
            }
        })
        .catch(() => {});
}

function viewCampaign(campaignId) {
    const modalElement = document.getElementById('campaignModal');
    const contentElement = document.getElementById('campaignContent');
    
    if (!modalElement || !contentElement) {
        let existingModal = document.getElementById('campaignModal');
        if (!existingModal) {
            const modal = document.createElement('div');
            modal.id = 'campaignModal';
            modal.className = 'modal fade';
            modal.setAttribute('tabindex', '-1');
            modal.setAttribute('aria-labelledby', 'campaignModalLabel');
            modal.setAttribute('aria-hidden', 'true');
            modal.innerHTML = `
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="campaignModalLabel">Campaign Details</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div id="campaignContent"></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>`;
            document.body.appendChild(modal);
        }
        let cc = document.getElementById('campaignContent');
        if (!cc) {
            const bodyEl = document.querySelector('#campaignModal .modal-body');
            const div = document.createElement('div');
            div.id = 'campaignContent';
            bodyEl && bodyEl.appendChild(div);
        }
    }
    
    // Show loading state
    contentElement.innerHTML = '<div class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>';
    
    // Show modal first
    var modal = bs ? new bs.Modal(modalElement) : null;
    if (modal) { modal.show(); }
    
    // Make an AJAX call to get campaign details
    fetch(`/campaign_status/${campaignId}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                contentElement.innerHTML = `
                    <div class="alert alert-danger">
                        <h5>Error</h5>
                        <p>${data.error}</p>
                    </div>
                `;
            } else {
                const progress = data.total > 0 ? Math.round((data.sent / data.total) * 100) : 0;
                contentElement.innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Campaign Status</h6>
                            <p><strong>Status:</strong> <span class="badge bg-${getStatusColor(data.status)}">${data.status.charAt(0).toUpperCase() + data.status.slice(1)}</span></p>
                            <p><strong>Total Emails:</strong> ${data.total.toLocaleString()}</p>
                            <p><strong>Sent:</strong> ${data.sent.toLocaleString()}</p>
                            <p><strong>Failed:</strong> ${data.failed.toLocaleString()}</p>
                        </div>
                        <div class="col-md-6">
                            <h6>Progress</h6>
                            <div class="progress mb-2">
                                <div class="progress-bar" role="progressbar" style="width: ${progress}%">${progress}%</div>
                            </div>
                            <p><strong>Success Rate:</strong> ${data.total > 0 ? Math.round((data.sent / data.total) * 100) : 0}%</p>
                        </div>
                    </div>
                `;
            }
        })
        .catch(() => {
            contentElement.innerHTML = `
                <div class="alert alert-danger">
                    <h5>Error Loading Campaign Details</h5>
                    <p>Failed to fetch campaign details.</p>
                </div>
            `;
        });
}

function cloneCampaign(campaignId) {
    if (confirm('Clone this campaign into a new draft for editing?')) {
        postAction(`/clone_campaign/${campaignId}`);
    }
}

function getStatusColor(status) {
    switch(status) {
        case 'draft': return 'secondary';
        case 'running': return 'primary';
        case 'paused': return 'warning';
        case 'completed': return 'success';
        case 'stopped': return 'danger';
        case 'failed': return 'danger';
        default: return 'secondary';
    }
}

function deleteCampaign(campaignId) {
    if (confirm('Are you sure you want to delete this campaign?')) {
        postAction(`/delete_campaign/${campaignId}`);
    }
}

// Multi-select functionality for campaigns
function updateSelectedCampaignsCount() {
    const checkboxes = document.querySelectorAll('.campaign-checkbox:checked');
    const count = checkboxes.length;
    const deleteBtn = document.getElementById('deleteSelectedCampaignsBtn');
    const selectedCount = document.getElementById('selectedCampaignsCount');
    
    selectedCount.textContent = count;
    deleteBtn.disabled = count === 0;
    
    // Update select all checkbox state
    const selectAllCheckbox = document.getElementById('selectAllCampaignsCheckbox');
    const allCheckboxes = document.querySelectorAll('.campaign-checkbox');
    
    if (count === 0) {
        selectAllCheckbox.indeterminate = false;
        selectAllCheckbox.checked = false;
    } else if (count === allCheckboxes.length) {
        selectAllCheckbox.indeterminate = false;
        selectAllCheckbox.checked = true;
    } else {
        selectAllCheckbox.indeterminate = true;
    }
}

function toggleSelectAllCampaigns() {
    const selectAllCheckbox = document.getElementById('selectAllCampaignsCheckbox');
    const checkboxes = document.querySelectorAll('.campaign-checkbox');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
    });
    
    updateSelectedCampaignsCount();
}

function selectAllCampaigns() {
    const checkboxes = document.querySelectorAll('.campaign-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
    updateSelectedCampaignsCount();
}

function deselectAllCampaigns() {
    const checkboxes = document.querySelectorAll('.campaign-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
    });
    updateSelectedCampaignsCount();
}

function deleteSelectedCampaigns() {
    const checkboxes = document.querySelectorAll('.campaign-checkbox:checked');
    const selectedIds = Array.from(checkboxes).map(cb => cb.value);
    
    if (selectedIds.length === 0) {
        alert('Please select at least one campaign to delete.');
        return;
    }
    
    if (confirm(`Are you sure you want to delete ${selectedIds.length} campaign(s)? This action cannot be undone.`)) {
        postAction('/delete_multiple_campaigns', { campaign_ids: selectedIds });
    }
}

function pauseCampaign(campaignId) {
    if (confirm('Are you sure you want to pause this campaign?')) {
        postAction(`/pause_campaign/${campaignId}`);
    }
}

function resumeCampaign(campaignId) {
    if (confirm('Are you sure you want to resume this campaign?')) {
        postAction(`/resume_campaign/${campaignId}`);
    }
}

function stopCampaign(campaignId) {
    if (confirm('Are you sure you want to stop this campaign?')) {
        postAction(`/stop_campaign/${campaignId}`);
    }
}

// Auto-refresh progress for running campaigns
setInterval(() => {
    const progressBars = document.querySelectorAll('.progress-bar[id^="progress-"]');
    progressBars.forEach(element => {
        const campaignId = element.id.replace('progress-', '');
        // Only call for numeric campaign IDs
        if (/^\d+$/.test(campaignId)) {
            checkStatus(campaignId);
        }
    });
}, 5000); // Refresh every 5 seconds

// Distribution is fixed: Burst per SMTP. No rotation selector.
document.addEventListener('DOMContentLoaded', function() {
    // Random delay toggle
    const useRandomDelay = document.getElementById('use_random_delay');
    const randomDelayRange = document.getElementById('random_delay_range');
    const delayBetweenEmails = document.getElementById('delay_between_emails');
    
    if (useRandomDelay) {
        useRandomDelay.addEventListener('change', function() {
            if (this.checked) {
                randomDelayRange.style.display = 'block';
                delayBetweenEmails.disabled = true;
                delayBetweenEmails.placeholder = 'Disabled (using random)';
            } else {
                randomDelayRange.style.display = 'none';
                delayBetweenEmails.disabled = false;
                delayBetweenEmails.placeholder = 'Fixed delay';
            }
        });
    }
    
    // No rotation description to update; single method enforced.
    
    // Preview tags functionality
    window.previewTags = function() {
        const content = document.getElementById('content').value;
        const subject = document.getElementById('subject').value;
        
        if (!content && !subject) {
            alert('Please enter some content to preview tags.');
            return;
        }
        
        // Create a sample preview
        const sampleEmail = 'john.doe@gmail.com';
        const previewContent = content.replace(/\{[^}]+\}/g, function(tag) {
            return replaceTagPreview(tag, sampleEmail);
        });
        const previewSubject = subject.replace(/\{[^}]+\}/g, function(tag) {
            return replaceTagPreview(tag, sampleEmail);
        });
        
        // Show preview modal
        const modalHtml = `
            <div class="modal fade" id="previewModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Tag Preview</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <h6>Subject Preview:</h6>
                                <div class="alert alert-info">${previewSubject || '<em>No subject</em>'}</div>
                            </div>
                            <div class="mb-3">
                                <h6>Content Preview:</h6>
                                <div class="alert alert-light border" style="white-space: pre-wrap;">${previewContent || '<em>No content</em>'}</div>
                            </div>
                            <div class="text-muted small">
                                <i class="fas fa-info-circle"></i> This preview uses sample email "john.doe@gmail.com" for demonstration.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Remove existing modal if any
        const existingModal = document.getElementById('previewModal');
        if (existingModal) {
            existingModal.remove();
        }
        
        // Add new modal
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        
        // Show modal
        var pmEl = document.getElementById('previewModal');
        var pm = (window.bootstrap) ? new window.bootstrap.Modal(pmEl) : null;
        if (pm) { pm.show(); }
    };
    
    function replaceTagPreview(tag, email) {
        const username = email.split('@')[0];
        const domain = email.split('@')[1];
        const isp = domain.split('.')[0];
        const now = new Date();
        
        const replacements = {
            '{email}': email,
            '{username}': username,
            '{domain}': domain,
            '{isp}': isp,
            '{username@isp}': `${username}@${isp}.tld`,
            '{username@domain}': email,
            '{geo}': 'Sample City',
            '{geo_name}': 'Sample City',
            '{isp_name}': 'Sample ISP',
            '{isp_provider}': 'Sample ISP',
            '{date}': now.toISOString().split('T')[0],
            '{date_dd_mm_yyyy}': now.toLocaleDateString('en-GB'),
            '{date_mm_dd_yyyy}': now.toLocaleDateString('en-US'),
            '{time}': now.toTimeString().split(' ')[0],
            '{time_12h}': now.toLocaleTimeString(),
            '{datetime}': now.toISOString().replace('T', ' ').split('.')[0],
            '{year}': now.getFullYear().toString(),
            '{month}': (now.getMonth() + 1).toString().padStart(2, '0'),
            '{day}': now.getDate().toString().padStart(2, '0'),
            '{hour}': now.getHours().toString().padStart(2, '0'),
            '{minute}': now.getMinutes().toString().padStart(2, '0'),
            '{second}': now.getSeconds().toString().padStart(2, '0'),
            '{random_number}': '123456',
            '{random_number_1_100}': '42',
            '{random_letter}': 'A',
            '{random_string_5}': 'AbC12',
            '{random_string_10}': 'AbCdEfGhIj',
            '{random_hex_8}': 'a1b2c3d4',
            '{fixed_random_number}': '789012'
        };
        
        return replacements[tag] || tag;
    }
    
    // Update email count when list is selected
    window.updateEmailCount = function() {
        const select = document.getElementById('email_list_id');
        const info = document.getElementById('email-count-info');
        const maxInput = document.getElementById('max_emails_to_send');
        const startInput = document.getElementById('start_position');
        const endInput = document.getElementById('end_position');
        
        if (select.value) {
            const selectedOption = select.selectedOptions[0];
            const count = parseInt(selectedOption.getAttribute('data-count'));
            info.textContent = `Total emails in list: ${count}. Use Start/End for range (e.g., 2000-5000) or Max Emails for limit (e.g., first 5000)`;
            maxInput.max = count;
            startInput.max = count;
            endInput.max = count;
            
            // Set placeholder examples
            startInput.placeholder = `1 to ${count}`;
            endInput.placeholder = `1 to ${count}`;
            maxInput.placeholder = `1 to ${count}`;
        } else {
            info.textContent = 'Select an email list first';
            maxInput.max = '';
            startInput.max = '';
            endInput.max = '';
            startInput.placeholder = 'From';
            endInput.placeholder = 'To';
            maxInput.placeholder = 'Limit';
        }
    };
    
    // Test draft functionality
    window.testDraft = function() {
        window.runTestDraft({
            testUrl: '{{ url_for("test_campaign") }}',
            smtpId: 'selectedSmtp',
            buttonSelector: 'button[onclick="testDraft()"]'
        });
    };
    
    // Show test results function
function showTestResults(data) {
        const resultsArea = document.getElementById('testResultsArea');
        const resultsContent = document.getElementById('testResultsContent');
        
        // Show the results area
        resultsArea.style.display = 'block';
        
        // Create timestamp
        const timestamp = new Date().toLocaleString();
        
        // Create result entry
    const safeMessage = escapeHtml(data.message || 'No message');
    let resultHtml = `<div class="mb-3 p-3 border rounded shadow-sm ${data.success ? 'border-success bg-light' : 'border-danger bg-light'}">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong class="text-primary">
                    <i class="fas fa-clock"></i> Test Results - ${timestamp}
                </strong>
                <span class="badge ${data.success ? 'bg-success' : 'bg-danger'} fs-6">
                    <i class="fas fa-check-circle"></i> ${data.success_count || 0} Success / 
                    <i class="fas fa-times-circle"></i> ${data.failed_count || 0} Failed
                </span>
            </div>
        <div class="alert ${data.success ? 'alert-success' : 'alert-warning'} mb-2">
            <i class="fas fa-info-circle"></i> <strong>Status:</strong> ${safeMessage}
        </div>`;
        
        // Add detailed results in a compact table
        if (data.detailed_results) {
            resultHtml += `<div class="mt-3">
                <h6 class="text-secondary">
                    <i class="fas fa-list-ul"></i> Detailed Results:
                </h6>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Recipient</th>
                                <th>SMTP</th>
                                <th>Status</th>
                                <th>Message</th>
                            </tr>
                        </thead>
                        <tbody>`;
        data.detailed_results.forEach(result => {
            const statusBadge = result.success ? '<span class="badge bg-success">Success</span>' : '<span class="badge bg-danger">Failed</span>';
            resultHtml += `<tr>
                <td>${escapeHtml(result.email)}</td>
                <td>${escapeHtml(result.smtp || '-')}</td>
                <td>${statusBadge}</td>
                <td>${escapeHtml(result.message)}</td>
            </tr>`;
        });
            resultHtml += `</tbody></table></div></div>`;
        }
        
        resultHtml += `</div>`;
        
        // Add to results content
        resultsContent.innerHTML = resultHtml + resultsContent.innerHTML;
        
        // Scroll to top
        resultsArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    
    // Clear test results function - Make it global
    window.clearTestResults = function() {
        const resultsContent = document.getElementById('testResultsContent');
        resultsContent.innerHTML = '';
        document.getElementById('testResultsArea').style.display = 'none';
    };
    // Stop current test - Make it global
    window.stopCurrentTest = function() {
        try {
            if (window.currentTestController) {
                window.currentTestController.abort();
            }
        } catch(e) {}
    };
    
    // SMTP Dual List Box Functions - Make them global
    window.addSelectedSmtp = function() {
        const availableList = document.getElementById('availableSmtp');
        const selectedList = document.getElementById('selectedSmtp');
        
        if (!availableList || !selectedList) {
            return;
        }
        
        const selectedOptions = Array.from(availableList.selectedOptions);
        
        selectedOptions.forEach(option => { selectedList.appendChild(option); });
        
        updateSmtpCounts();
    };
    
    window.addAllSmtp = function() {
        const availableList = document.getElementById('availableSmtp');
        const selectedList = document.getElementById('selectedSmtp');
        
        if (!availableList || !selectedList) { return; }
        
        const allOptions = Array.from(availableList.options);
        
        allOptions.forEach(option => { selectedList.appendChild(option); });
        
        updateSmtpCounts();
    };
    
    window.removeSelectedSmtp = function() {
        const availableList = document.getElementById('availableSmtp');
        const selectedList = document.getElementById('selectedSmtp');
        
        if (!availableList || !selectedList) { return; }
        
        const selectedOptions = Array.from(selectedList.selectedOptions);
        
        selectedOptions.forEach(option => { availableList.appendChild(option); });
        
        updateSmtpCounts();
    };
    
    window.removeAllSmtp = function() {
        const availableList = document.getElementById('availableSmtp');
        const selectedList = document.getElementById('selectedSmtp');
        
        if (!availableList || !selectedList) { return; }
        
        const allOptions = Array.from(selectedList.options);
        
        allOptions.forEach(option => { availableList.appendChild(option); });
        
        updateSmtpCounts();
    };
    
    // Update SMTP counts
    function updateSmtpCounts() {
        const availableList = document.getElementById('availableSmtp');
        const selectedList = document.getElementById('selectedSmtp');
        const availableCount = document.getElementById('availableCount');
        const selectedCount = document.getElementById('selectedCount');
        
        if (availableList && selectedList && availableCount && selectedCount) {
            availableCount.textContent = availableList.options.length;
            selectedCount.textContent = selectedList.options.length;
        }
    }
    
    // Resize controls
    window.resetSmtpListSize = function() {
        const availableList = document.getElementById('availableSmtp');
        const selectedList = document.getElementById('selectedSmtp');
        
        if (availableList && selectedList) {
            availableList.style.height = '300px';
            selectedList.style.height = '300px';
        }
    };
    
    window.toggleSmtpListSize = function() {
        const availableList = document.getElementById('availableSmtp');
        const selectedList = document.getElementById('selectedSmtp');
        
        if (availableList && selectedList) {
            const currentHeight = availableList.style.height;
            if (currentHeight === '300px' || currentHeight === '') {
                availableList.style.height = '150px';
                selectedList.style.height = '150px';
            } else {
                availableList.style.height = '300px';
                selectedList.style.height = '300px';
            }
        }
    };
    
    // Simple resize handling - just ensure proper spacing
    function handleSmtpListResize() {
        // Simple function to ensure buttons stay below resized lists
        const resizeControls = document.querySelector('.resize-controls');
        if (resizeControls) {
            resizeControls.style.marginTop = '30px';
        }
    }
    
    // Ensure SMTP IDs are properly submitted on form submit
    const form = document.getElementById('createCampaignForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const selectedSmtpList = document.getElementById('selectedSmtp');
            if (selectedSmtpList && selectedSmtpList.options.length === 0) {
                alert('Please select at least one SMTP configuration.');
                e.preventDefault();
                return;
            }
            if (selectedSmtpList) {
                for (let i = 0; i < selectedSmtpList.options.length; i++) {
                    selectedSmtpList.options[i].selected = true;
                }
            }
        });
    }
    
    // SMTP Search functionality
    const searchInput = document.getElementById('smtpSearch');
    const availableList = document.getElementById('availableSmtp');
    updateSmtpCounts();
    if (searchInput && availableList) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const options = availableList.options;
            for (let i = 0; i < options.length; i++) {
                const option = options[i];
                const text = option.text.toLowerCase();
                option.style.display = text.includes(searchTerm) ? '' : 'none';
            }
        });
    }
    
    // Show alert function
function showAlert(message, type) {
        // Remove existing alerts
        const existingAlerts = document.querySelectorAll('.alert-dismissible');
        existingAlerts.forEach(alert => alert.remove());
        
        // Create new alert
        const alertClass = type === 'success' ? 'alert-success' : 
                          type === 'warning' ? 'alert-warning' : 'alert-danger';
    const safeMessage = escapeHtml(message);
    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            ${safeMessage}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
        
        // Insert at top of content - try multiple selectors
        let content = document.querySelector('.container-fluid');
        if (!content) {
            content = document.querySelector('.container');
        }
        if (!content) {
            content = document.querySelector('body');
        }
        
        if (content) {
            content.insertAdjacentHTML('afterbegin', alertHtml);
        } else {
            // Fallback: create alert in a simple way
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert ${alertClass} alert-dismissible fade show`;
        alertDiv.innerHTML = `${safeMessage} <button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
        document.body.insertBefore(alertDiv, document.body.firstChild);
    }
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            const alert = document.querySelector('.alert-dismissible');
            if (alert) {
            if (bs) { const bsAlert = new bs.Alert(alert); bsAlert.close(); }
            }
        }, 5000);
    }

    // Test monitor toggle logic
    const testToggle = document.getElementById('test_monitor_enabled');
    const testSettings = document.getElementById('testMonitorSettings');
    const testMode = document.getElementById('test_monitor_mode');
    const testSmtpPicker = document.getElementById('testMonitorSmtpPicker');
    function updateTestMonitorUI() {
        if (testToggle && testToggle.checked) {
            testSettings.style.display = '';
        } else if (testSettings) {
            testSettings.style.display = 'none';
        }
        if (testMode && testSmtpPicker) {
            testSmtpPicker.style.display = (testMode.value === 'single') ? '' : 'none';
        }
    }
    if (testToggle) testToggle.addEventListener('change', updateTestMonitorUI);
    if (testMode) testMode.addEventListener('change', updateTestMonitorUI);
    updateTestMonitorUI();
    
    // Test email form validation
    const testForm = document.getElementById('testForm');
    if (testForm) {
        testForm.addEventListener('submit', function(e) {
            const campaignId = document.getElementById('campaign_id').value;
            const testEmails = document.getElementById('test_emails').value.trim();
            
            if (!campaignId) {
                alert('Please select a campaign to test.');
                e.preventDefault();
                return false;
            }
            
            if (!testEmails) {
                alert('Please enter test email addresses.');
                e.preventDefault();
                return false;
            }
            
            // Basic email validation
            const emails = testEmails.replace(/\n/g, ',').split(',').map(e => e.trim()).filter(e => e);
            const validEmails = emails.filter(email => email.includes('@') && email.includes('.'));
            
            if (validEmails.length === 0) {
                alert('Please enter valid email addresses.');
                e.preventDefault();
                return false;
            }
            
            // Confirm test email sending
            const confirmMessage = `Send test email to ${validEmails.length} address(es)?\n\n${validEmails.join(', ')}`;
            if (!confirm(confirmMessage)) {
                e.preventDefault();
                return false;
            }
        });
    }
    
    // Toggle SMTP list display
    window.toggleSmtpList = function(index) {
        const listDiv = document.getElementById('smtpList' + index);
        const toggleBtn = document.getElementById('toggleSmtpBtn' + index);
        
        if (listDiv.style.display === 'none') {
            listDiv.style.display = 'block';
            toggleBtn.innerHTML = '<i class="fas fa-chevron-up"></i> Hide';
        } else {
            listDiv.style.display = 'none';
            toggleBtn.innerHTML = '<i class="fas fa-chevron-down"></i> Show';
        }
    }
});
function fmtRate(r) { try { return (r || 0).toFixed(2) + ' /s'; } catch(e) { return '0 /s'; } }
function fmtEta(s) { if (!s || s <= 0) return '0s'; var m = Math.floor(s/60); var rem = Math.floor(s%60); return (m>0? m+'m ':'') + rem + 's'; }
function statusBadge(st) { var map = {draft:'secondary',running:'primary',paused:'warning',completed:'success',stopped:'danger',failed:'danger'}; var cls = map[st]||'secondary'; return '<span class="badge bg-'+cls+'">'+st.charAt(0).toUpperCase()+st.slice(1)+'</span>'; }
function renderLive(rows) {
    var tbody = document.querySelector('#liveTable tbody');
    if (!tbody) return;
    tbody.innerHTML = '';
    var list = rows && (rows.active_campaigns || rows.active);
    if (!list || list.length === 0) {
        var ac = document.getElementById('liveActiveCount');
        if (ac) ac.textContent = '0 Active';
        return;
    }
    var ac = document.getElementById('liveActiveCount');
    if (ac) ac.textContent = list.length + ' Active';
    list.forEach(function(c){
        var tr = document.createElement('tr');
        tr.innerHTML = '<td>'+c.campaign_id+'</td>'+
                       '<td>'+ (c.name || '-') +'</td>'+
                       '<td>'+ statusBadge(c.status) +'</td>'+
                       '<td>'+ fmtRate(c.rate_emails_per_sec) +'</td>'+
                       '<td>'+ (c.sent||0) +'</td>'+
                       '<td>'+ (c.total||0) +'</td>'+
                       '<td>'+ fmtEta(c.eta_seconds) +'</td>'+
                       '<td><button class="btn btn-sm btn-outline-info" onclick="checkStatus('+c.campaign_id+')"><i class="fas fa-sync"></i></button></td>';
        tbody.appendChild(tr);
    });
}
function fetchLive() { fetch('/realtime_stats').then(function(r){return r.json()}).then(function(data){renderLive(data)}).catch(function(){}) }
document.addEventListener('DOMContentLoaded', function(){
    var liveBtn = document.getElementById('liveRefreshBtn');
    if (liveBtn) liveBtn.addEventListener('click', fetchLive);
    fetchLive();
    setInterval(fetchLive, 3000);
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(function(el){ if (bs) { new bs.Tooltip(el); } });
});
