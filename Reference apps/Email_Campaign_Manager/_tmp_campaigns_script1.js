const CSRF_TOKEN = 'x';

function postAction(url, fields) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = url;
    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = 'csrf_token';
    csrf.value = CSRF_TOKEN;
    form.appendChild(csrf);
    if (fields) {
        Object.keys(fields).forEach(key => {
            const val = fields[key];
            if (Array.isArray(val)) {
                val.forEach(v => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key;
                    input.value = String(v);
                    form.appendChild(input);
                });
            } else {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = String(val);
                form.appendChild(input);
            }
        });
    }
    document.body.appendChild(form);
    form.submit();
}

// Core action handlers (kept small to survive partial script errors)
window.startCampaign = function(campaignId) { if (confirm('Are you sure you want to start this campaign?')) { postAction('/start_campaign/' + campaignId); } };
window.pauseCampaign = function(campaignId) { if (confirm('Are you sure you want to pause this campaign?')) { postAction('/pause_campaign/' + campaignId); } };
window.resumeCampaign = function(campaignId) { if (confirm('Are you sure you want to resume this campaign?')) { postAction('/resume_campaign/' + campaignId); } };
window.stopCampaign = function(campaignId) { if (confirm('Are you sure you want to stop this campaign?')) { postAction('/stop_campaign/' + campaignId); } };
window.cloneCampaign = function(campaignId) { if (confirm('Clone this campaign into a new draft for editing?')) { postAction('/clone_campaign/' + campaignId); } };
window.toggleSmtpList = function(index) {
  var listDiv = document.getElementById('smtpList' + index);
  var toggleBtn = document.getElementById('toggleSmtpBtn' + index);
  if (!listDiv || !toggleBtn) return
  if (listDiv.style.display === 'none') { listDiv.style.display = 'block'; toggleBtn.innerHTML = '<i class="fas fa-chevron-up"></i> Hide' }
  else { listDiv.style.display = 'none'; toggleBtn.innerHTML = '<i class="fas fa-chevron-down"></i> Show' }
};
