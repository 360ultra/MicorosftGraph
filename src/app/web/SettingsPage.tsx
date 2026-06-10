import React, { useEffect, useMemo, useState } from 'react';
import { Badge, Button, Card, Col, Form, Row, Spinner } from 'react-bootstrap';
import { apiFetch } from './api';

type SettingsResponse = {
  apiBaseUrl?: string;
  frontendBaseUrl?: string;
  suppressionAllowHosts?: string;
  msGraphClientId?: string;
  msGraphTenant?: string;
  graphEmailsPerMinutePerAccount?: string;
  graphRateLimitCooldownMs?: string;
  hasOptizmoApiKey?: boolean;
  hasAffiliateAccessKeyToken?: boolean;
  optizmoApiKeySource?: 'env' | 'db' | 'none';
  affiliateAccessKeyTokenSource?: 'env' | 'db' | 'none';
  msGraphClientIdSource?: 'env' | 'db' | 'none';
};

export const SettingsPage: React.FC = () => {
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [data, setData] = useState<SettingsResponse | null>(null);
  const [graphHelpOpen, setGraphHelpOpen] = useState(false);

  const [apiBaseUrl, setApiBaseUrl] = useState('');
  const [frontendBaseUrl, setFrontendBaseUrl] = useState('');
  const [suppressionAllowHosts, setSuppressionAllowHosts] = useState('');

  const [msGraphClientId, setMsGraphClientId] = useState('');
  const [msGraphTenant, setMsGraphTenant] = useState('');
  const [graphEmailsPerMinutePerAccount, setGraphEmailsPerMinutePerAccount] = useState('');
  const [graphRateLimitCooldownMs, setGraphRateLimitCooldownMs] = useState('');

  const [optizmoApiKey, setOptizmoApiKey] = useState('');
  const [affiliateAccessKeyToken, setAffiliateAccessKeyToken] = useState('');

  const [clearOptizmoApiKey, setClearOptizmoApiKey] = useState(false);
  const [clearAffiliateAccessKeyToken, setClearAffiliateAccessKeyToken] = useState(false);

  const hasOptizmoApiKey = Boolean(data?.hasOptizmoApiKey);
  const hasAffiliateAccessKeyToken = Boolean(data?.hasAffiliateAccessKeyToken);
  const optizmoSource = String(data?.optizmoApiKeySource || 'none');
  const affiliateSource = String(data?.affiliateAccessKeyTokenSource || 'none');
  const graphClientIdSource = String(data?.msGraphClientIdSource || 'none');

  const fetchSettings = async () => {
    setLoading(true);
    try {
      const res = await apiFetch('/api/admin/settings', { headers: { 'x-api-key': 'default-dev-key' } });
      const json = (await res.json().catch(() => ({}))) as any;
      if (!res.ok) throw new Error(String(json?.error || 'Failed to load settings'));
      const next: SettingsResponse = json || {};
      setData(next);

      setApiBaseUrl(String(next.apiBaseUrl || ''));
      setFrontendBaseUrl(String(next.frontendBaseUrl || ''));
      setSuppressionAllowHosts(String(next.suppressionAllowHosts || ''));

      setMsGraphClientId(String(next.msGraphClientId || ''));
      setMsGraphTenant(String(next.msGraphTenant || ''));
      setGraphEmailsPerMinutePerAccount(String(next.graphEmailsPerMinutePerAccount || ''));
      setGraphRateLimitCooldownMs(String(next.graphRateLimitCooldownMs || ''));
      const incomingGraphId = String(next.msGraphClientId || '').trim();
      if (incomingGraphId) {
        try {
          localStorage.setItem('msGraphClientId', incomingGraphId);
        } catch {}
      } else {
        try {
          const cached = String(localStorage.getItem('msGraphClientId') || '').trim();
          if (cached) setMsGraphClientId(cached);
        } catch {}
      }

      setOptizmoApiKey('');
      setAffiliateAccessKeyToken('');
      setClearOptizmoApiKey(false);
      setClearAffiliateAccessKeyToken(false);
    } catch (e: any) {
      alert(e.message || 'Failed to load settings');
      setData(null);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchSettings().catch(() => {});
  }, []);

  const save = async () => {
    setSaving(true);
    try {
      const payload: any = {
        apiBaseUrl,
        frontendBaseUrl,
        suppressionAllowHosts,
        msGraphClientId,
        msGraphTenant,
        graphEmailsPerMinutePerAccount,
        graphRateLimitCooldownMs
      };

      if (clearOptizmoApiKey) payload.optizmoApiKey = '';
      else if (optizmoApiKey.trim()) payload.optizmoApiKey = optizmoApiKey.trim();

      if (clearAffiliateAccessKeyToken) payload.affiliateAccessKeyToken = '';
      else if (affiliateAccessKeyToken.trim()) payload.affiliateAccessKeyToken = affiliateAccessKeyToken.trim();

      const res = await apiFetch('/api/admin/settings', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify(payload)
      });
      const json = (await res.json().catch(() => ({}))) as any;
      if (!res.ok) throw new Error(String(json?.error || 'Failed to save settings'));
      try {
        const cached = String(msGraphClientId || '').trim();
        if (cached) localStorage.setItem('msGraphClientId', cached);
      } catch {}
      await fetchSettings();
      alert('Saved');
    } catch (e: any) {
      alert(e.message || 'Failed to save');
    } finally {
      setSaving(false);
    }
  };

  const graphConfigured = useMemo(() => Boolean(String(msGraphClientId || '').trim()), [msGraphClientId]);

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      <header className="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
          <h2 className="display-6 fw-bold text-dark mb-1">Settings</h2>
          <p className="text-muted fw-medium mb-0">Platform configuration</p>
        </div>
        <div className="d-flex gap-2">
          <Button variant="outline-secondary" disabled={loading || saving} onClick={fetchSettings}>
            Refresh
          </Button>
          <Button variant="primary" disabled={loading || saving} onClick={save}>
            {saving ? <Spinner size="sm" animation="border" /> : 'Save'}
          </Button>
        </div>
      </header>

      <Card className="border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <Card.Body className="p-4">
          <div className="d-flex align-items-center justify-content-between mb-3">
            <div className="fw-bold">Microsoft Graph</div>
            <Badge bg={graphConfigured ? 'success' : 'warning'}>{graphConfigured ? 'Configured' : 'Missing client id'}</Badge>
          </div>
          <div className="d-flex justify-content-end mb-3">
            <Button size="sm" variant="outline-secondary" onClick={() => setGraphHelpOpen((v) => !v)}>
              {graphHelpOpen ? 'Hide Help' : 'How to get Client ID'}
            </Button>
          </div>
          {graphHelpOpen ? (
            <div className="border rounded p-3 bg-light">
              <div className="fw-bold mb-2">Step-by-step</div>
              <ol className="small mb-3">
                <li>
                  Open Azure Portal:{' '}
                  <a href="https://portal.azure.com/" target="_blank" rel="noreferrer">
                    https://portal.azure.com/
                  </a>
                </li>
                <li>Search for “App registrations” (Microsoft Entra ID) and open it.</li>
                <li>Click “New registration”.</li>
                <li>
                  Set account type to allow both:
                  <div className="mt-1 small text-muted">Accounts in any organizational directory + personal Microsoft accounts</div>
                </li>
                <li>Create the app.</li>
                <li>
                  Copy “Application (client) ID” and paste it here as MS Graph Client ID.
                </li>
                <li>
                  Open “Authentication” → enable “Allow public client flows” (Device Code flow).
                </li>
                <li>
                  Open “API permissions” → Microsoft Graph → Delegated permissions:
                  <div className="mt-1 small text-muted">Mail.Send, User.Read, offline_access</div>
                </li>
                <li>Click Save here, then go to Accounts and connect Outlook mailboxes.</li>
              </ol>
              <div className="small text-muted">
                Tip: For Outlook/Hotmail pick tenant “consumers”. For work/school pick “common” (or tenant domain).
              </div>
            </div>
          ) : null}
          <Row className="g-3">
            <Col md={6}>
              <Form.Group>
                <Form.Label>MS Graph Client ID</Form.Label>
                <Form.Control value={msGraphClientId} onChange={(e) => setMsGraphClientId(e.target.value)} placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" />
                <div className="small text-muted mt-2">Source: {graphClientIdSource}</div>
              </Form.Group>
            </Col>
            <Col md={6}>
              <Form.Group>
                <Form.Label>Default Tenant</Form.Label>
                <Form.Control value={msGraphTenant} onChange={(e) => setMsGraphTenant(e.target.value)} placeholder="common / consumers / tenant domain" />
              </Form.Group>
            </Col>
            <Col md={6}>
              <Form.Group>
                <Form.Label>Emails / minute / account</Form.Label>
                <Form.Control
                  value={graphEmailsPerMinutePerAccount}
                  onChange={(e) => setGraphEmailsPerMinutePerAccount(e.target.value)}
                  placeholder="20"
                />
              </Form.Group>
            </Col>
            <Col md={6}>
              <Form.Group>
                <Form.Label>Rate limit cooldown (ms)</Form.Label>
                <Form.Control
                  value={graphRateLimitCooldownMs}
                  onChange={(e) => setGraphRateLimitCooldownMs(e.target.value)}
                  placeholder="60000"
                />
              </Form.Group>
            </Col>
          </Row>
        </Card.Body>
      </Card>

      <Card className="border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <Card.Body className="p-4">
          <div className="fw-bold mb-3">Integrations</div>
          <Row className="g-3">
            <Col md={6}>
              <Form.Group>
                <Form.Label>Optizmo API Key</Form.Label>
                <Form.Control
                  type="password"
                  value={optizmoApiKey}
                  onChange={(e) => setOptizmoApiKey(e.target.value)}
                  placeholder={hasOptizmoApiKey ? '(set)' : ''}
                />
                <div className="small text-muted mt-2">Source: {optizmoSource}</div>
                <Form.Check className="mt-2" type="checkbox" label="Clear" checked={clearOptizmoApiKey} onChange={(e) => setClearOptizmoApiKey(e.target.checked)} />
              </Form.Group>
            </Col>
            <Col md={6}>
              <Form.Group>
                <Form.Label>Affiliate Access Key Token</Form.Label>
                <Form.Control
                  type="password"
                  value={affiliateAccessKeyToken}
                  onChange={(e) => setAffiliateAccessKeyToken(e.target.value)}
                  placeholder={hasAffiliateAccessKeyToken ? '(set)' : ''}
                />
                <div className="small text-muted mt-2">Source: {affiliateSource}</div>
                <Form.Check
                  className="mt-2"
                  type="checkbox"
                  label="Clear"
                  checked={clearAffiliateAccessKeyToken}
                  onChange={(e) => setClearAffiliateAccessKeyToken(e.target.checked)}
                />
              </Form.Group>
            </Col>
          </Row>
        </Card.Body>
      </Card>

      <Card className="border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <Card.Body className="p-4">
          <div className="fw-bold mb-3">URLs</div>
          <Row className="g-3">
            <Col md={6}>
              <Form.Group>
                <Form.Label>API Base URL</Form.Label>
                <Form.Control value={apiBaseUrl} onChange={(e) => setApiBaseUrl(e.target.value)} placeholder="https://api.example.com" />
              </Form.Group>
            </Col>
            <Col md={6}>
              <Form.Group>
                <Form.Label>Frontend Base URL</Form.Label>
                <Form.Control value={frontendBaseUrl} onChange={(e) => setFrontendBaseUrl(e.target.value)} placeholder="https://app.example.com" />
              </Form.Group>
            </Col>
            <Col md={12}>
              <Form.Group>
                <Form.Label>Suppression Allow Hosts</Form.Label>
                <Form.Control value={suppressionAllowHosts} onChange={(e) => setSuppressionAllowHosts(e.target.value)} placeholder="example.com,another.com" />
              </Form.Group>
            </Col>
          </Row>
        </Card.Body>
      </Card>

      
    </div>
  );
};
