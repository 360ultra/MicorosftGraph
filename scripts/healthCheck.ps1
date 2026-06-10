$ErrorActionPreference = 'Stop'

$ApiBase = if ($env:API_BASE_URL) { $env:API_BASE_URL } else { 'http://localhost:3000' }
$Headers = @{ 'x-api-key' = if ($env:API_KEY) { $env:API_KEY } else { 'default-dev-key' } }

Write-Host ("API Base: {0}" -f $ApiBase)

try {
  $accounts = Invoke-RestMethod -Method Get -Uri ("{0}/api/accounts" -f $ApiBase) -Headers $Headers
} catch {
  Write-Host ("API unreachable or auth failed: {0}" -f $_.Exception.Message)
  exit 2
}

$projects = @()
foreach ($acc in @($accounts)) {
  $accEmail = ''
  if ($acc.PSObject.Properties.Name -contains 'email') { $accEmail = [string]$acc.email }
  $accProjects = @()
  if ($acc.PSObject.Properties.Name -contains 'projects') { $accProjects = @($acc.projects) }
  foreach ($p in $accProjects) {
    $projectIdVal = ''
    if ($p.PSObject.Properties.Name -contains 'projectId') { $projectIdVal = [string]$p.projectId }
    elseif ($p.PSObject.Properties.Name -contains 'project_id') { $projectIdVal = [string]$p.project_id }
    if (-not $projectIdVal) { continue }
    $projects += [pscustomobject]@{ projectId = $projectIdVal; accountEmail = $accEmail }
  }
}

if ($projects.Count -eq 0) {
  Write-Host "No projects found under /api/accounts."
  exit 0
}

Write-Host ("Projects found: {0}" -f $projects.Count)

$results = @()
foreach ($row in $projects) {
  $projectIdVal = [string]$row.projectId
  try {
    $resp = Invoke-RestMethod -Method Get -Uri ("{0}/api/projects/{1}/validate" -f $ApiBase, [uri]::EscapeDataString($projectIdVal)) -Headers $Headers
    $st = $resp.status
    $results += [pscustomobject]@{
      projectId        = $projectIdVal
      accountEmail     = $row.accountEmail
      isValid          = [bool]$resp.isValid
      sdk_connectivity = [bool]$st.sdk_connectivity
      token_validity   = [bool]$st.token_validity
      auth_enabled     = [bool]$st.auth_enabled
      error            = [string]$st.error
    }
  } catch {
    $results += [pscustomobject]@{
      projectId        = $projectIdVal
      accountEmail     = $row.accountEmail
      isValid          = $false
      sdk_connectivity = $false
      token_validity   = $false
      auth_enabled     = $false
      error            = ("HTTP error: {0}" -f $_.Exception.Message)
    }
  }
}

$fail = @($results | Where-Object { -not $_.isValid })

Write-Host ""
Write-Host "Failed projects (with reasons):"
$fail |
  Sort-Object -Property projectId |
  Format-Table -Wrap -AutoSize projectId, isValid, sdk_connectivity, token_validity, auth_enabled, error

Write-Host ""
Write-Host ("Failed: {0} / {1}" -f $fail.Count, $results.Count)
