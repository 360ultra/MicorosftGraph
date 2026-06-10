import React, { useEffect, useMemo, useState } from 'react';
import { Badge, Button, Card, Form, Modal, Spinner, Table } from 'react-bootstrap';
import { apiFetch } from './api';
import { useAutoConnect } from './AutoConnectContext';

type GraphAccountRow = {
  id: string;
  email: string;
  status: string;
  tenant: string;
  client_id: string;
  last_error?: string | null;
  last_authed_at?: string | null;
  created_at?: string | null;
};

export const GraphAccountsPage: React.FC = () => {
  const [rows, setRows] = useState<GraphAccountRow[]>([]);
  const [loading, setLoading] = useState(false);
  const [connectOpen, setConnectOpen] = useState(false);
  const [connectTenant, setConnectTenant] = useState<'common' | 'consumers'>('consumers');
  const [workTenant, setWorkTenant] = useState('');
  const [device, setDevice] = useState<{
    tenant: string;
    clientId: string;
    deviceCode: string;
    userCode: string;
    verificationUri: string;
    verificationUriComplete?: string;
    message?: string;
    interval: number;
  } | null>(null);
  const [polling, setPolling] = useState(false);
  const [showAutoModal, setShowAutoModal] = useState(false);
  const auto = useAutoConnect();

  const activeCount = useMemo(() => rows.filter((r) => r.status === 'active').length, [rows]);
  const connectTenantValue = useMemo(() => {
    if (connectTenant === 'consumers') return 'consumers';
    const t = String(workTenant || '').trim();
    return t || 'common';
  }, [connectTenant, workTenant]);

  const fetchAccounts = async () => {
    setLoading(true);
    try {
      const res = await apiFetch('/api/graph/accounts', { headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json().catch(() => []);
      if (!res.ok) throw new Error(String((data as any).error || 'Failed to load accounts'));
      setRows(Array.isArray(data) ? data : []);
    } catch (e: any) {
      alert(e.message || 'Failed to load accounts');
      setRows([]);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchAccounts().catch(() => {});
  }, []);

  const parseAutoConnect = (raw: string) => {
    const lines = String(raw || '').split(/\r?\n/).map((x) => x.trim()).filter(Boolean);
    const entries: Array<{ email: string; password: string; error?: string }> = [];
    for (const line of lines) {
      const sep = line.includes(':') ? ':' : line.includes('|') ? '|' : line.includes(';') ? ';' : '';
      if (!sep) { entries.push({ email: line, password: '', error: 'Missing separator (use email:password)' }); continue; }
      const parts = line.split(sep);
      const email = (parts[0] || '').trim().toLowerCase();
      if (!email || !email.includes('@')) { entries.push({ email: email || '?', password: '', error: 'Invalid email' }); continue; }
      const password = (parts.slice(1).join(sep) || '').trim();
      if (!password) { entries.push({ email, password: '', error: 'Missing password' }); continue; }
      entries.push({ email, password });
    }
    return entries;
  };

  const startDeviceCode = async (tenant: string) => {
    setPolling(false);
    setDevice(null);
    let clientId = '';
    try {
      clientId = String(localStorage.getItem('msGraphClientId') || '').trim();
    } catch {
      clientId = '';
    }
    const res = await apiFetch('/api/graph/accounts/device-code/start', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
      body: JSON.stringify({ tenant, clientId: clientId || undefined })
    });
    const data = await res.json().catch(() => ({} as any));
    if (!res.ok || !(data as any).ok) throw new Error(String((data as any).error || 'Failed to start device code'));
    setDevice({
      tenant: String((data as any).tenant || tenant),
      clientId: String((data as any).clientId || ''),
      deviceCode: String((data as any).deviceCode || ''),
      userCode: String((data as any).userCode || ''),
      verificationUri: String((data as any).verificationUri || ''),
      verificationUriComplete: String((data as any).verificationUriComplete || ''),
      message: String((data as any).message || ''),
      interval: Number((data as any).interval || 5)
    });
  };

  const pollOnce = async () => {
    if (!device) return;
    const res = await apiFetch('/api/graph/accounts/device-code/poll', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
      body: JSON.stringify({ tenant: device.tenant, clientId: device.clientId, deviceCode: device.deviceCode })
    });
    const data = await res.json().catch(() => ({} as any));
    if ((data as any).ok) {
      setPolling(false);
      setDevice(null);
      setConnectOpen(false);
      await fetchAccounts();
      return;
    }
    if ((data as any).pending) return;
    throw new Error(String((data as any).error || 'Auth failed'));
  };

  useEffect(() => {
    if (!polling) return;
    if (!device) return;
    let alive = true;
    const tick = async () => {
      if (!alive) return;
      try {
        await pollOnce();
      } catch (e: any) {
        setPolling(false);
        alert(e.message || 'Auth failed');
      }
    };
    const t = window.setInterval(tick, Math.max(2, device.interval) * 1000);
    tick();
    return () => {
      alive = false;
      window.clearInterval(t);
    };
  }, [polling, device]);

  const toggleStatus = async (id: string, current: string) => {
    const next = current === 'active' ? 'disabled' : 'active';
    const res = await apiFetch(`/api/graph/accounts/${encodeURIComponent(id)}`, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
      body: JSON.stringify({ status: next })
    });
    const data = await res.json().catch(() => ({} as any));
    if (!res.ok || !(data as any).ok) throw new Error(String((data as any).error || 'Failed to update'));
    await fetchAccounts();
  };

  const deleteAccount = async (id: string) => {
    if (!confirm('Remove this account?')) return;
    const res = await apiFetch(`/api/graph/accounts/${encodeURIComponent(id)}`, { method: 'DELETE', headers: { 'x-api-key': 'default-dev-key' } });
    const data = await res.json().catch(() => ({} as any));
    if (!res.ok || !(data as any).ok) throw new Error(String((data as any).error || 'Failed to delete'));
    await fetchAccounts();
  };

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      <header className="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
          <h2 className="display-6 fw-bold text-dark mb-1">Accounts</h2>
          <p className="text-muted fw-medium mb-0">Microsoft Graph sender accounts ({activeCount} active)</p>
        </div>
        <div className="d-flex gap-2">
          <Button variant="outline-secondary" disabled={loading} onClick={fetchAccounts}>
            Refresh
          </Button>
          <Button
            variant="success"
            onClick={() => {
              setShowAutoModal(true);
              auto.setMinimized(false);
              auto.setInput('');
              auto.reset();
            }}
          >
            Auto Connect
          </Button>
          <Button
            variant="primary"
            onClick={() => {
              setConnectOpen(true);
              setDevice(null);
              setPolling(false);
              setBulkActive(false);
            }}
          >
            Add Account
          </Button>
        </div>
      </header>

      <Card className="border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <Card.Body className="p-4">
          {loading ? (
            <div className="text-center py-5">
              <Spinner animation="border" />
            </div>
          ) : rows.length ? (
            <Table size="sm" bordered hover responsive className="mb-0">
              <thead>
                <tr>
                  <th>Email</th>
                  <th>Status</th>
                  <th>Tenant</th>
                  <th>Last Error</th>
                  <th>Last Authed</th>
                  <th className="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((r) => {
                  const last = r.last_authed_at ? new Date(String(r.last_authed_at)).toLocaleString() : '-';
                  return (
                    <tr key={r.id}>
                      <td className="small">{r.email}</td>
                      <td>
                        <Badge bg={r.status === 'active' ? 'success' : 'secondary'}>{r.status}</Badge>
                      </td>
                      <td className="small">{r.tenant}</td>
                      <td className="small text-muted">{String(r.last_error || '')}</td>
                      <td className="small text-muted">{last}</td>
                      <td className="text-end">
                        <div className="d-flex gap-2 justify-content-end">
                          <Button size="sm" variant="outline-secondary" onClick={() => toggleStatus(r.id, r.status)}>
                            {r.status === 'active' ? 'Disable' : 'Enable'}
                          </Button>
                          <Button size="sm" variant="outline-danger" onClick={() => deleteAccount(r.id)}>
                            Remove
                          </Button>
                        </div>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </Table>
          ) : (
            <div className="text-muted">No Microsoft Graph accounts connected yet.</div>
          )}
        </Card.Body>
      </Card>

      <Modal
        show={connectOpen}
        onHide={() => {
          setConnectOpen(false);
          setPolling(false);
          setDevice(null);
        }}
        centered
      >
        <Modal.Header closeButton>
          <Modal.Title>Connect Outlook Account</Modal.Title>
        </Modal.Header>
        <Modal.Body>
          <Form.Group className="mb-3">
            <Form.Label>Account Type</Form.Label>
            <Form.Select
              value={connectTenant}
              onChange={(e) => setConnectTenant(e.target.value === 'common' ? 'common' : 'consumers')}
              disabled={Boolean(device)}
            >
              <option value="consumers">Outlook.com / Hotmail</option>
              <option value="common">Microsoft 365 (work/school)</option>
            </Form.Select>
          </Form.Group>
          {connectTenant === 'common' ? (
            <Form.Group className="mb-3">
              <Form.Label>Tenant (optional)</Form.Label>
              <Form.Control
                value={workTenant}
                onChange={(e) => setWorkTenant(e.target.value)}
                placeholder="phuyen.itrithuc.vn (recommended) or leave empty"
                disabled={Boolean(device)}
              />
            </Form.Group>
          ) : null}

          {device ? (
            <div className="border rounded p-3">
              <div className="fw-bold mb-2">Step 1</div>
              <div className="small text-muted mb-2">Open the verification link and enter the code.</div>
              <div className="small text-muted mb-2">
                Tip: Browsers will reuse the last signed-in Microsoft account. To connect a different account, open the link in an incognito/private window.
              </div>
              <div className="d-flex flex-column gap-2">
                <div className="d-flex gap-2">
                  <Button
                    variant="outline-primary"
                    onClick={() => window.open(device.verificationUriComplete || device.verificationUri, '_blank', 'noopener,noreferrer')}
                  >
                    Open Verification Page
                  </Button>
                  <Button
                    variant="outline-secondary"
                    onClick={async () => {
                      try {
                        await navigator.clipboard.writeText(String(device.verificationUriComplete || device.verificationUri || ''));
                      } catch {}
                      alert('Copy the link and open it in an incognito/private window.');
                    }}
                  >
                    Copy Link
                  </Button>
                </div>
                <div className="d-flex gap-2">
                  <Form.Control value={device.userCode} readOnly className="font-monospace" />
                  <Button
                    size="sm"
                    variant="outline-secondary"
                    onClick={async () => {
                      try {
                        await navigator.clipboard.writeText(String(device.userCode || ''));
                      } catch {}
                    }}
                  >
                    Copy Code
                  </Button>
                </div>
                <div className="small text-muted">{device.message || ''}</div>
              </div>
              <div className="fw-bold mt-3 mb-2">Step 2</div>
              <div className="d-flex gap-2">
                <Button variant="primary" disabled={polling} onClick={() => setPolling(true)}>
                  {polling ? <Spinner size="sm" animation="border" /> : 'I Authorized'}
                </Button>
                <Button
                  variant="outline-secondary"
                  disabled={polling}
                  onClick={async () => {
                    try {
                      await startDeviceCode(connectTenantValue);
                    } catch (e: any) {
                      alert(e.message || 'Failed to restart');
                    }
                  }}
                >
                  Restart
                </Button>
              </div>
            </div>
          ) : (
            <div className="border rounded p-3">
              <div className="small text-muted mb-2">Click Start to generate a device code.</div>
              <Button
                variant="primary"
                onClick={async () => {
                  try {
                    await startDeviceCode(connectTenantValue);
                  } catch (e: any) {
                    alert(e.message || 'Failed to start device code');
                  }
                }}
              >
                Start
              </Button>
            </div>
          )}
        </Modal.Body>
      </Modal>

      <Modal
        show={showAutoModal && !auto.state.minimized}
        onHide={() => {
          if (auto.state.running) return;
          setShowAutoModal(false);
          auto.reset();
        }}
        centered
        size="lg"
      >
        <Modal.Header closeButton={!auto.state.running}>
          <Modal.Title>{auto.state.running ? 'Auto Connect — Running' : 'Auto Connect Outlook Accounts'}</Modal.Title>
        </Modal.Header>
        <Modal.Body>
          {!auto.state.running && !auto.state.results.length ? (
            <>
              <Form.Group className="mb-3">
                <Form.Label>Paste accounts (email:password)</Form.Label>
                <Form.Control
                  as="textarea"
                  rows={8}
                  value={auto.state.input}
                  placeholder={'user1@outlook.com:mypassword123\nuser2@hotmail.com:anotherpass456\nuser3@company.com:workpass789'}
                  onChange={(e) => {
                    auto.setInput(e.target.value);
                    auto.setParsed(parseAutoConnect(e.target.value));
                  }}
                />
                <div className="small text-muted mt-2">
                  Each line: <code>email:password</code>. Processes up to 2 at a time in background. No browser windows will open.
                </div>
              </Form.Group>
              {auto.state.parsed.length > 0 ? (
                <div className="mb-3">
                  <div className="small fw-bold mb-1">Validation ({auto.state.parsed.length} entries)</div>
                  <div style={{ maxHeight: 160, overflowY: 'auto' }} className="border rounded p-2 small">
                    {auto.state.parsed.map((e, i) => (
                      <div key={i} className={`d-flex justify-content-between py-1 border-bottom border-light ${e.error ? 'text-danger' : 'text-muted'}`}>
                        <span>{e.email}</span>
                        <span>{e.error || 'OK'}</span>
                      </div>
                    ))}
                  </div>
                  <div className="mt-2 small">{auto.state.parsed.filter(e => e.error).length} invalid will be skipped.</div>
                </div>
              ) : null}
            </>
          ) : null}

          {/* Show progress whenever running OR results exist */}
          {(auto.state.running || auto.state.results.length > 0) ? (
            <div className="mb-3">
              <div className="d-flex justify-content-between align-items-center mb-1">
                <span className="small fw-bold">
                  {auto.state.running ? 'Processing' : 'Complete'} — {auto.state.results.filter(r => r.status === 'connected').length} success, {auto.state.results.filter(r => r.status === 'failed').length} failed
                </span>
                <span className="small text-muted">{auto.state.done}/{auto.state.total}</span>
              </div>
              <div className="progress mb-2" style={{ height: 6 }}>
                <div className="progress-bar bg-success" style={{ width: auto.state.total > 0 ? `${(auto.state.done / auto.state.total) * 100}%` : '0%' }} />
              </div>
              <div style={{ maxHeight: 260, overflowY: 'auto' }} className="border rounded p-2 small">
                {auto.state.results.length === 0 ? (
                  <div className="text-muted text-center py-3">Waiting for results...</div>
                ) : auto.state.results.map((r, i) => {
                  const ok = r.status === 'connected';
                  return (
                    <div key={i} className={`d-flex justify-content-between align-items-center py-1 border-bottom border-light ${ok ? 'text-success' : 'text-danger'}`}>
                      <span>{r.email}</span>
                      <span>{ok ? '✓ Connected' : '✗ ' + (r.error || 'Failed')}</span>
                    </div>
                  );
                })}
              </div>
            </div>
          ) : null}

          <div className="d-flex gap-2 justify-content-end align-items-center">
            {auto.state.running ? (
              <>
                <Button variant="outline-warning" size="sm" onClick={async () => {
                  if (!auto.state.batchId) return;
                  const paused = !auto.state.paused;
                  const ep = paused ? 'pause' : 'resume';
                  await fetch(`http://localhost:3099/api/graph/accounts/auto-connect/${auto.state.batchId}/${ep}`, {
                    method: 'POST', headers: { 'x-api-key': 'default-dev-key' }
                  }).catch(() => {});
                  auto.setPaused(paused);
                }}>
                  {auto.state.paused ? '▶ Resume' : '⏸ Pause'}
                </Button>
                <Button variant="outline-danger" size="sm" onClick={async () => {
                  if (!auto.state.batchId) return;
                  await fetch(`http://localhost:3099/api/graph/accounts/auto-connect/${auto.state.batchId}/stop`, {
                    method: 'POST', headers: { 'x-api-key': 'default-dev-key' }
                  }).catch(() => {});
                  auto.setRunning(false);
                }}>
                  ⏹ Stop
                </Button>
                <Button variant="outline-secondary" size="sm" onClick={() => auto.setMinimized(true)}>
                  Hide
                </Button>
                <div className="d-flex align-items-center gap-2 text-muted small ms-2">
                  <Spinner size="sm" animation="border" /> {auto.state.done}/{auto.state.total}
                </div>
              </>
            ) : (
              <Button
                variant="success"
                disabled={auto.state.parsed.filter(e => !e.error).length === 0}
                onClick={async () => {
                  const valid = auto.state.parsed.filter(e => !e.error);
                  if (!valid.length) return;
                  auto.setRunning(true);
                  auto.setPaused(false);
                  auto.setTotal(valid.length);
                  const updateList = (item: { email: string; status: string; error?: string }, batchId?: string) => {
                    auto.addResult(item);
                    setRows(prev => {
                      const exists = prev.some(r => r.email === item.email);
                      if (exists) return prev.map(r => r.email === item.email ? { ...r, status: item.status === 'connected' ? 'active' : r.status, last_error: item.error || r.last_error } : r);
                      if (item.status === 'connected') return [{ id: `new-${Date.now()}`, email: item.email, status: 'active', tenant: '', client_id: '', last_error: null, last_authed_at: new Date().toISOString(), created_at: new Date().toISOString() }, ...prev];
                      return prev;
                    });
                  };
                  try {
                    const res = await fetch('http://localhost:3099/api/graph/accounts/auto-connect', {
                      method: 'POST',
                      headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
                      body: JSON.stringify({ accounts: valid.map(e => ({ email: e.email, password: e.password })), concurrency: 2 })
                    });
                    const reader = res.body?.getReader();
                    if (!reader) throw new Error('No response body');
                    const decoder = new TextDecoder();
                    let buf = '';
                    let lastEvent = '';
                    while (true) {
                      const { done, value } = await reader.read();
                      if (done) break;
                      buf += decoder.decode(value, { stream: true });
                      const lines = buf.split('\n');
                      buf = lines.pop() || '';
                      for (const line of lines) {
                        if (line.startsWith('event: ')) { lastEvent = line.slice(7).trim(); continue; }
                        if (line.startsWith('data: ')) {
                          try {
                            const item = JSON.parse(line.slice(6));
                            if (item.batchId) { auto.setBatchId(item.batchId); continue; }
                            if (item.email) updateList(item, item.batchId || auto.state.batchId);
                          } catch {}
                          continue;
                        }
                      }
                    }
                    await fetchAccounts();
                  } catch (e: any) {
                    alert(e.message || 'Auto-connect failed');
                  } finally {
                    auto.setRunning(false);
                  }
                }}
              >
                Start Auto Connect
              </Button>
            )}
          </div>
        </Modal.Body>
      </Modal>

    </div>
  );
};