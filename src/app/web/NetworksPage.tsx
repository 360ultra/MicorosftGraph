import React, { useEffect, useState } from 'react';
import { Badge, Button, Card, Form, Modal, Spinner, Table, Alert } from 'react-bootstrap';
import { EImpactNav } from './EImpactNav';
import { apiFetch } from './api';

type NetworkRow = {
  id: string;
  name: string;
  api_driver: string;
  api_url?: string;
  affiliate_id?: string;
  is_active?: boolean;
  last_sync_at?: string;
  created_at?: string;
  notes?: string;
};

type NetworkPreset = {
  name: string;
  api_url: string;
  api_key?: string;
  api_secret?: string;
  username?: string;
  password?: string;
  affiliate_id?: string;
  requiredFields: string[];
  hiddenFields: string[];
  info: string;
};

export const NetworksPage: React.FC<{ embedded?: boolean }> = ({ embedded }) => {
  const [networks, setNetworks] = useState<NetworkRow[]>([]);
  const [loading, setLoading] = useState(true);
  const [showModal, setShowModal] = useState(false);
  const [saving, setSaving] = useState(false);
  const [testingId, setTestingId] = useState<string | null>(null);
  const [syncingId, setSyncingId] = useState<string | null>(null);
  const [editingNetwork, setEditingNetwork] = useState<NetworkRow | null>(null);

  // --- ADD THESE THREE LINES HERE ---
  const [selectedNetwork, setSelectedNetwork] = useState<NetworkRow | null>(null);
  const [networkInfo, setNetworkInfo] = useState<string>('');
  const [showNetworkInfo, setShowNetworkInfo] = useState(false);

  const resetForm = () => {
    setForm({
      name: '',
      api_driver: '',
      api_url: '',
      affiliate_id: '',
      api_key: '',
      api_secret: '',
      username: '',
      password: '',
      notes: '',
      is_active: true
    });
    setValidationErrors({});
    setShowNetworkInfo(false);
  };

  const [validationErrors, setValidationErrors] = useState<Record<string, string>>({});

  const [form, setForm] = useState({
    name: '',
    api_driver: '',
    api_url: '',
    affiliate_id: '',
    api_key: '',
    api_secret: '',
    username: '',
    password: '',
    notes: '',
    is_active: true
  });

  // Network presets based on MTM_SMTP_PRO logic
  const networkPresets: Record<string, NetworkPreset> = {
    everflow: {
      name: 'Everflow',
      api_url: 'https://api.eflow.team',
      requiredFields: ['api_key'],
      hiddenFields: ['api_secret', 'username', 'password'],
      info: `
        <strong>Everflow API Requirements:</strong><br>
        • Partner ID (API Key) - <strong>REQUIRED</strong><br>
        • Affiliate ID - <strong>REQUIRED</strong><br>
        • Base URL: https://api.eflow.team (auto-filled)<br>
        • Authentication: Bearer Token<br>
        • Rate Limit: 1000 requests per hour<br><br>
        <strong>Available Endpoints:</strong><br>
        • /api/v1/affiliate/offers - Get offers<br>
        • /api/v1/affiliate/offers/{id} - Get specific offer<br>
        • /api/v1/affiliate/creatives - Get creatives<br>
        • /api/v1/affiliate/transactions - Get transactions
      `
    },
    hitpath: {
      name: 'HitPath',
      api_url: 'https://api.hitpath.com',
      requiredFields: ['api_key', 'api_url'],
      hiddenFields: ['username', 'password'],
      info: `
        <strong>HitPath API Requirements:</strong><br>
        • API Key (required)<br>
        • API Secret (required)<br>
        • Base URL: https://api.hitpath.com<br>
        • Authentication: API Key + Secret<br>
        • Rate Limit: 100 requests per minute<br><br>
        <strong>Available Endpoints:</strong><br>
        • /api/v1/offers - Get offers<br>
        • /api/v1/offers/{id} - Get specific offer<br>
        • /api/v1/creatives - Get creatives<br>
        • /api/v1/transactions - Get transactions
      `
    },
    cake: {
      name: 'Cake',
      api_url: '',
      requiredFields: ['username', 'password', 'api_url', 'affiliate_id'],
      hiddenFields: ['api_key', 'api_secret'],
      info: `
        <strong>Cake API Requirements:</strong><br>
        • Username (required)<br>
        • Password (required)<br>
        • Base URL: Your Cake instance URL (required)<br>
        • Affiliate ID (required)<br>
        • Authentication: Basic Auth<br>
        • Rate Limit: Varies by instance<br><br>
        <strong>Available Endpoints:</strong><br>
        • /affiliates/api/Offers/Campaign - Get offers<br>
        • /affiliates/api/Offers/Campaign/{id} - Get specific offer<br>
        • /affiliates/api/creatives - Get creatives<br>
        • /affiliates/api/transactions - Get transactions<br><br>
        <strong>Note:</strong> You need to provide your Cake instance URL in the API URL field.
      `
    },
    hasoffers: {
      name: 'HasOffers',
      api_url: '',
      requiredFields: ['api_key', 'api_url'],
      hiddenFields: ['api_secret', 'username', 'password'],
      info: `
        <strong>HasOffers API Requirements:</strong><br>
        • API Key (required)<br>
        • Base URL: Your HasOffers instance URL (required)<br>
        • Authentication: API Key in URL<br>
        • Rate Limit: Varies by plan<br><br>
        <strong>Available Endpoints:</strong><br>
        • /Affiliate_Offer - Get offers<br>
        • /Affiliate_Offer/findById - Get specific offer<br>
        • /Affiliate_Creative - Get creatives<br>
        • /Affiliate_Report - Get reports<br><br>
        <strong>Note:</strong> You need to provide your HasOffers instance URL in the API URL field.
      `
    },
    customoffers: {
      name: 'Custom Offers',
      api_url: '',
      requiredFields: ['api_key'],
      hiddenFields: ['api_secret', 'username', 'password', 'api_url'],
      info: `
        <strong>Custom Offers:</strong><br>
        • API Key (required for identification)<br>
        • No API URL required<br>
        • Manual offer management<br>
        • No automatic synchronization<br><br>
        <strong>Note:</strong> Offers must be added manually for custom networks.
      `
    }
  };

  const defaultApiUrlForDriver = (driver: string) => {
    const d = String(driver || '').toLowerCase().trim();
    if (d === 'everflow') return 'https://api.eflow.team';
    if (d === 'hitpath') return 'https://api.hitpath.com';
    if (d === 'cake') return '';
    if (d === 'hasoffers') return '';
    if (d === 'customoffers') return '';
    return '';
  };

  const requiresOfferIdsForSync = (driver: string) => {
    const d = String(driver || '').toLowerCase().trim();
    return d === 'affise' || d === 'gasmobi' || d === 'offershub';
  };

  const getVisibleFields = (driver: string) => {
    const d = String(driver || '').toLowerCase().trim();
    return {
      affiliateId: d === 'cake' || d === 'everflow',
      apiSecret: d === 'hitpath',
      username: d === 'cake',
      password: d === 'cake',
      apiUrl: d !== 'customoffers' // show API URL for Everflow too so custom endpoints can be used
    };
  };

  const validateNetworkForm = () => {
    const errors: Record<string, string> = {};
    const driver = form.api_driver.toLowerCase();

    if (!form.name.trim()) {
      errors.name = 'Network name is required';
    }

    if (!form.api_driver) {
      errors.api_driver = 'Please select a network type';
    }

    // Driver-specific validation based on MTM_SMTP_PRO logic
    if (driver === 'everflow') {
      if (!form.api_key.trim()) {
        errors.api_key = 'Everflow API key is required';
      }
      if (!form.affiliate_id?.trim()) {
        errors.affiliate_id = 'Everflow affiliate ID is required';
      }
    } else if (driver === 'hitpath') {
      if (!form.api_key.trim()) {
        errors.api_key = 'HitPath API key is required';
      }
      if (!form.api_secret?.trim()) {
        errors.api_secret = 'HitPath API secret is required';
      }
      if (!form.api_url.trim()) {
        errors.api_url = 'HitPath API URL is required';
      }
    } else if (driver === 'cake') {
      if (!form.username?.trim()) {
        errors.username = 'Cake username is required';
      }
      if (!form.password?.trim()) {
        errors.password = 'Cake password is required';
      }
      if (!form.api_url.trim()) {
        errors.api_url = 'Cake API URL is required';
      }
      if (!form.affiliate_id?.trim()) {
        errors.affiliate_id = 'Cake affiliate ID is required';
      }
    } else if (driver === 'hasoffers') {
      if (!form.api_key.trim()) {
        errors.api_key = 'HasOffers API key is required';
      }
      if (!form.api_url.trim()) {
        errors.api_url = 'HasOffers API URL is required';
      }
    } else if (driver === 'customoffers') {
      if (!form.api_key.trim()) {
        errors.api_key = 'Custom offers API key is required';
      }
    }

    setValidationErrors(errors);
    return Object.keys(errors).length === 0;
  };

  const loadNetworkPreset = () => {
    const driver = (form.api_driver || '').toLowerCase();
    const preset = networkPresets[driver];

    if (preset) {
      setForm(prev => ({
        ...prev,
        name: editingNetwork ? prev.name : (prev.name || preset.name),
        api_url: editingNetwork ? prev.api_url : (prev.api_url || preset.api_url || ''),
        api_key: editingNetwork ? prev.api_key : (prev.api_key || preset.api_key || ''),
        api_secret: editingNetwork ? prev.api_secret : (prev.api_secret || preset.api_secret || ''),
        username: editingNetwork ? prev.username : (prev.username || preset.username || ''),
        password: editingNetwork ? prev.password : (prev.password || preset.password || ''),
        affiliate_id: editingNetwork ? prev.affiliate_id : (prev.affiliate_id || preset.affiliate_id || '')
      }));

      setNetworkInfo(preset.info);
      setShowNetworkInfo(true);
    } else {
      setShowNetworkInfo(false);
      setNetworkInfo('');
    }
  };

  const fetchNetworks = async () => {
    try {
      const res = await apiFetch('/api/networks', { headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json();
      setNetworks(Array.isArray(data) ? data : []);
    } catch (e) {
      console.error('Failed to fetch networks', e);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchNetworks();
  }, []);

  useEffect(() => {
    if (form.api_driver) {
      loadNetworkPreset();
    }
  }, [form.api_driver]);

  const handleSave = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!validateNetworkForm()) {
      return;
    }

    setSaving(true);
    try {
      const apiUrl = form.api_url.trim() || defaultApiUrlForDriver(form.api_driver);

      const isEdit = !!editingNetwork;
      const method = isEdit ? 'PUT' : 'POST';
      const url = isEdit ? `/api/networks/${editingNetwork.id}` : '/api/networks';

      const res = await apiFetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({ ...form, api_url: apiUrl })
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        if (data.error) {
          alert(data.error);
        } else {
          alert(`Failed to ${isEdit ? 'update' : 'create'} network`);
        }
        return;
      }
      alert(`✅ Network ${isEdit ? 'updated' : 'created'} successfully`);
      setShowModal(false);
      setEditingNetwork(null);
      setForm({
        name: '',
        api_driver: '',
        api_url: '',
        affiliate_id: '',
        api_key: '',
        api_secret: '',
        username: '',
        password: '',
        notes: '',
        is_active: true
      });
      setValidationErrors({});
      setShowNetworkInfo(false);
      fetchNetworks();
    } catch (err: any) {
      alert(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (id: string) => {
    if (!confirm('Delete this network?')) return;
    try {
      const res = await apiFetch(`/api/networks/${id}`, { method: 'DELETE', headers: { 'x-api-key': 'default-dev-key' } });
      if (res.ok) fetchNetworks();
    } catch (e) {
      console.error(e);
    }
  };

  const handleTest = async (id: string) => {
    setTestingId(id);
    try {
      const res = await apiFetch(`/api/networks/${id}/test`, { method: 'POST', headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json().catch(() => ({}));
      if (res.ok && data.success) {
        alert(`✅ ${data.message}${data.response_time ? ` (${data.response_time}ms)` : ''}`);
      } else {
        alert(`❌ ${data.message || 'Test failed'}`);
      }
    } catch (err: any) {
      alert(`❌ Connection test failed: ${err.message}`);
    } finally {
      setTestingId(null);
    }
  };

  const handleSync = async (id: string) => {
    setSyncingId(id);
    try {
      const net = networks.find((n) => n.id === id);
      const needsIds = net ? requiresOfferIdsForSync(net.api_driver) : false;

      let body: any = undefined;
      if (needsIds) {
        const input = prompt('Enter offer IDs (comma separated)');
        const offerIds = String(input || '')
          .split(',')
          .map((x) => x.trim())
          .filter(Boolean);
        if (offerIds.length === 0) return;
        body = JSON.stringify({ offerIds });
      }

      const res = await apiFetch(`/api/networks/${id}/sync`, {
        method: 'POST',
        headers: { 'x-api-key': 'default-dev-key', ...(body ? { 'Content-Type': 'application/json' } : {}) },
        body
      });
      const data = await res.json().catch(() => ({}));
      if (res.ok) {
        alert(`✅ Synced: ${data.offers || 0} offers, ${data.creatives || 0} creatives`);
        fetchNetworks();
      } else {
        alert(`❌ ${data.error || 'Sync failed'}`);
      }
    } finally {
      setSyncingId(null);
    }
  };

  const handleEdit = (network: NetworkRow) => {
    setEditingNetwork(network);
    setForm({
      name: network.name,
      api_driver: network.api_driver,
      api_url: network.api_url || '',
      affiliate_id: network.affiliate_id || '',
      api_key: '',
      api_secret: '',
      username: '',
      password: '',
      notes: network.notes || '',
      is_active: network.is_active !== false
    });
    setShowModal(true);
  };

  const handleViewDetails = (network: NetworkRow) => {
    setSelectedNetwork(network);
  };

  if (loading) {
    return (
      <div className="d-flex align-items-center justify-content-center vh-100">
        <Spinner animation="border" variant="primary" />
      </div>
    );
  }

  const visibleFields = getVisibleFields(form.api_driver);

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      {!embedded && <EImpactNav />}
      <header className="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-5">
        <div>
          <h2 className="display-6 fw-bold text-dark mb-1">Sponsors</h2>
          <p className="text-muted fw-medium mb-0">Affiliate network accounts</p>
        </div>
        <div className="d-flex gap-2">
          <Button variant="outline-secondary" className="fw-bold" onClick={fetchNetworks}>
            <i className="bi bi-arrow-clockwise me-2"></i> Refresh
          </Button>
          <Button
            variant="primary"
            className="fw-bold shadow-sm"
            style={{ backgroundColor: '#6f42c1', borderColor: '#6f42c1' }}
            onClick={() => { setEditingNetwork(null); resetForm(); setShowModal(true); }}
          >
            <i className="bi bi-plus-lg me-2"></i> Add Network
          </Button>
        </div>
      </header>

      <Card className="border-0 shadow-sm rounded-4 overflow-hidden">
        <Table hover responsive className="mb-0 align-middle">
          <thead className="bg-light">
            <tr>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Name</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Driver</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Base URL</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Last Sync</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0 text-end" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Actions</th>
            </tr>
          </thead>
          <tbody className="border-top-0">
            {networks.map((n) => (
              <tr key={n.id}>
                <td className="px-4 py-3">
                  <div className="fw-bold text-dark">{n.name}</div>
                  <div className="small text-muted">{n.id}</div>
                </td>
                <td className="px-4 py-3">
                  <Badge bg="secondary" className="text-uppercase" style={{ fontSize: '0.6rem' }}>{n.api_driver}</Badge>{' '}
                  <Badge bg={n.is_active ? 'success' : 'danger'} style={{ fontSize: '0.6rem' }}>{n.is_active ? 'active' : 'disabled'}</Badge>
                </td>
                <td className="px-4 py-3 small text-muted font-monospace">{n.api_url || '-'}</td>
                <td className="px-4 py-3 small text-muted">{n.last_sync_at ? new Date(n.last_sync_at).toLocaleString() : 'Never'}</td>
                <td className="px-4 py-3 text-end">
                  <div className="d-flex justify-content-end gap-2">
                    <Button variant="outline-info" size="sm" disabled={testingId === n.id} onClick={() => handleTest(n.id)}>
                      {testingId === n.id ? <Spinner size="sm" animation="border" /> : 'Test'}
                    </Button>
                    <Button variant="outline-primary" size="sm" disabled={syncingId === n.id} onClick={() => handleSync(n.id)}>
                      {syncingId === n.id ? <Spinner size="sm" animation="border" /> : 'Sync'}
                    </Button>
                    <Button variant="outline-warning" size="sm" onClick={() => handleEdit(n)}>
                      <i className="bi bi-pencil"></i>
                    </Button>
                    <Button variant="outline-secondary" size="sm" onClick={() => handleViewDetails(n)}>
                      <i className="bi bi-eye"></i>
                    </Button>
                    <Button variant="outline-danger" size="sm" onClick={() => handleDelete(n.id)}>Delete</Button>
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </Table>
        {networks.length === 0 && (
          <div className="py-5 text-center">
            <p className="text-muted italic fw-medium mb-0">No networks configured yet.</p>
          </div>
        )}
      </Card>

      {/* Network Details Modal */}
      {selectedNetwork && (
        <Modal show={!!selectedNetwork} onHide={() => setSelectedNetwork(null)} size="lg">
          <Modal.Header closeButton>
            <Modal.Title>{selectedNetwork.name} Details</Modal.Title>
          </Modal.Header>
          <Modal.Body>
            <div className="row g-3">
              <div className="col-md-6">
                <strong>Network Name:</strong> {selectedNetwork.name}
              </div>
              <div className="col-md-6">
                <strong>Type:</strong> <Badge bg="secondary">{selectedNetwork.api_driver}</Badge>
              </div>
              <div className="col-md-6">
                <strong>Status:</strong> <Badge bg={selectedNetwork.is_active ? 'success' : 'danger'}>
                  {selectedNetwork.is_active ? 'Active' : 'Inactive'}
                </Badge>
              </div>
              <div className="col-md-6">
                <strong>API URL:</strong> <code>{selectedNetwork.api_url || 'Not set'}</code>
              </div>
              {selectedNetwork.affiliate_id && (
                <div className="col-md-6">
                  <strong>Affiliate ID:</strong> {selectedNetwork.affiliate_id}
                </div>
              )}
              <div className="col-md-6">
                <strong>Last Sync:</strong> {selectedNetwork.last_sync_at ? new Date(selectedNetwork.last_sync_at).toLocaleString() : 'Never'}
              </div>
              <div className="col-md-6">
                <strong>Created:</strong> {new Date(selectedNetwork.created_at || '').toLocaleString()}
              </div>
              {selectedNetwork.notes && (
                <div className="col-12">
                  <strong>Notes:</strong>
                  <div className="mt-2 p-3 bg-light rounded">{selectedNetwork.notes}</div>
                </div>
              )}
            </div>
          </Modal.Body>
          <Modal.Footer>
            <Button variant="secondary" onClick={() => setSelectedNetwork(null)}>Close</Button>
          </Modal.Footer>
        </Modal>
      )}

      {/* Add/Edit Network Modal */}
      <Modal show={showModal} onHide={() => { setShowModal(false); setEditingNetwork(null); resetForm(); }} centered size="lg">
        <Modal.Header closeButton>
          <Modal.Title>{editingNetwork ? 'Edit Network' : 'Add Network'}</Modal.Title>
        </Modal.Header>
        <Form onSubmit={handleSave}>
          <Modal.Body>
            {/* Network Type Selection */}
            <Form.Group className="mb-3">
              <Form.Label>Network Type *</Form.Label>
              <Form.Select
                value={form.api_driver}
                onChange={(e) => setForm({ ...form, api_driver: e.target.value })}
                isInvalid={!!validationErrors.api_driver}
                required
              >
                <option value="">Select Network Type</option>
                <option value="everflow">Everflow</option>
                <option value="hitpath">HitPath</option>
                <option value="cake">Cake</option>
                <option value="hasoffers">HasOffers</option>
                <option value="customoffers">Custom Offers</option>
              </Form.Select>
              <Form.Control.Feedback type="invalid">{validationErrors.api_driver}</Form.Control.Feedback>
            </Form.Group>

            {/* Network Information Display */}
            {showNetworkInfo && (
              <Alert variant="info" className="mb-3">
                <div dangerouslySetInnerHTML={{ __html: networkInfo }} />
              </Alert>
            )}

            {/* Edit Warning */}
            {editingNetwork && (
              <Alert variant="warning" className="mb-3">
                <strong>Security Notice:</strong> For security reasons, you need to re-enter your API credentials when editing a network.
              </Alert>
            )}

            {/* Basic Information */}
            <Form.Group className="mb-3">
              <Form.Label>Network Name *</Form.Label>
              <Form.Control
                value={form.name}
                onChange={(e) => setForm({ ...form, name: e.target.value })}
                isInvalid={!!validationErrors.name}
                required
              />
              <Form.Control.Feedback type="invalid">{validationErrors.name}</Form.Control.Feedback>
            </Form.Group>

            {/* API URL */}
            {visibleFields.apiUrl && (
              <Form.Group className="mb-3">
                <Form.Label>API URL {form.api_driver === 'cake' || form.api_driver === 'hasoffers' ? '*' : ''}</Form.Label>
                <Form.Control
                  type="url"
                  value={form.api_url}
                  onChange={(e) => setForm({ ...form, api_url: e.target.value })}
                  isInvalid={!!validationErrors.api_url}
                  required={form.api_driver === 'cake' || form.api_driver === 'hasoffers'}
                  placeholder="https://api.example.com"
                />
                <Form.Control.Feedback type="invalid">{validationErrors.api_url}</Form.Control.Feedback>
              </Form.Group>
            )}

            {/* Affiliate ID */}
            {visibleFields.affiliateId && (
              <Form.Group className="mb-3">
                <Form.Label>Affiliate ID {form.api_driver === 'cake' || form.api_driver === 'everflow' ? '*' : ''}</Form.Label>
                <Form.Control
                  value={form.affiliate_id}
                  onChange={(e) => setForm({ ...form, affiliate_id: e.target.value })}
                  isInvalid={!!validationErrors.affiliate_id}
                  required={form.api_driver === 'cake' || form.api_driver === 'everflow'}
                />
                <Form.Control.Feedback type="invalid">{validationErrors.affiliate_id}</Form.Control.Feedback>
              </Form.Group>
            )}

            {/* API Key */}
            <Form.Group className="mb-3">
              <Form.Label>API Key *</Form.Label>
              <Form.Control
                value={form.api_key}
                onChange={(e) => setForm({ ...form, api_key: e.target.value })}
                isInvalid={!!validationErrors.api_key}
                required
              />
              <Form.Control.Feedback type="invalid">{validationErrors.api_key}</Form.Control.Feedback>
            </Form.Group>

            {/* API Secret */}
            {visibleFields.apiSecret && (
              <Form.Group className="mb-3">
                <Form.Label>API Secret {form.api_driver === 'hitpath' ? '*' : ''}</Form.Label>
                <Form.Control
                  value={form.api_secret}
                  onChange={(e) => setForm({ ...form, api_secret: e.target.value })}
                  isInvalid={!!validationErrors.api_secret}
                  required={form.api_driver === 'hitpath'}
                />
                <Form.Control.Feedback type="invalid">{validationErrors.api_secret}</Form.Control.Feedback>
              </Form.Group>
            )}

            {/* Username */}
            {visibleFields.username && (
              <Form.Group className="mb-3">
                <Form.Label>Username *</Form.Label>
                <Form.Control
                  value={form.username}
                  onChange={(e) => setForm({ ...form, username: e.target.value })}
                  isInvalid={!!validationErrors.username}
                  required={form.api_driver === 'cake'}
                />
                <Form.Control.Feedback type="invalid">{validationErrors.username}</Form.Control.Feedback>
              </Form.Group>
            )}

            {/* Password */}
            {visibleFields.password && (
              <Form.Group className="mb-3">
                <Form.Label>Password *</Form.Label>
                <Form.Control
                  type="password"
                  value={form.password}
                  onChange={(e) => setForm({ ...form, password: e.target.value })}
                  isInvalid={!!validationErrors.password}
                  required={form.api_driver === 'cake'}
                />
                <Form.Control.Feedback type="invalid">{validationErrors.password}</Form.Control.Feedback>
              </Form.Group>
            )}

            {/* Notes */}
            <Form.Group className="mb-3">
              <Form.Label>Notes</Form.Label>
              <Form.Control
                as="textarea"
                rows={3}
                value={form.notes}
                onChange={(e) => setForm({ ...form, notes: e.target.value })}
                placeholder="Any additional notes about this network"
              />
            </Form.Group>

            {/* Active Status */}
            <Form.Check
              type="switch"
              id="network-active"
              label="Active"
              checked={form.is_active}
              onChange={(e) => setForm({ ...form, is_active: e.target.checked })}
            />
          </Modal.Body>
          <Modal.Footer>
            <Button variant="secondary" onClick={() => setShowModal(false)}>Cancel</Button>
            <Button type="submit" variant="primary" disabled={saving}>
              {saving ? <Spinner size="sm" animation="border" /> : (editingNetwork ? 'Save Network' : 'Create Network')}
            </Button>
          </Modal.Footer>
        </Form>
      </Modal>
    </div>
  );
};
