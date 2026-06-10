import React, { useEffect, useMemo, useState } from 'react';
import { Button, Card, Form, Modal, Spinner, Table } from 'react-bootstrap';
import { EImpactNav } from './EImpactNav';
import { apiFetch } from './api';

type NetworkRow = {
  id: string;
  name: string;
  api_driver: string;
};

export const LeadsPage: React.FC<{ embedded?: boolean }> = ({ embedded }) => {
  const [networks, setNetworks] = useState<NetworkRow[]>([]);
  const [leads, setLeads] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [actionBusy, setActionBusy] = useState(false);

  const [networkId, setNetworkId] = useState('');
  const [q, setQ] = useState('');
  const [start, setStart] = useState('');
  const [end, setEnd] = useState('');

  const [showNewLead, setShowNewLead] = useState(false);
  const [newLead, setNewLead] = useState({ network_id: '', email: '', status: 'new' });

  const fetchNetworks = async () => {
    const res = await apiFetch('/api/networks', { headers: { 'x-api-key': 'default-dev-key' } });
    const data = await res.json();
    setNetworks(Array.isArray(data) ? data : []);
  };

  const fetchLeads = async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      if (networkId) params.set('networkId', networkId);
      if (q.trim()) params.set('q', q.trim());
      if (start) params.set('start', start);
      if (end) params.set('end', end);
      params.set('limit', '300');

      const res = await apiFetch(`/api/leads?${params.toString()}`, { headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json();
      setLeads(Array.isArray(data) ? data : []);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    Promise.all([fetchNetworks(), fetchLeads()]).catch(() => {});
  }, []);

  const networkOptions = useMemo(() => {
    return [{ id: '', name: 'All Sponsors', api_driver: '' }, ...networks];
  }, [networks]);

  const createLead = async () => {
    if (!newLead.email.trim()) {
      alert('Email is required');
      return;
    }
    if (!newLead.network_id) {
      alert('Sponsor is required');
      return;
    }
    setActionBusy(true);
    try {
      const res = await apiFetch('/api/leads', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify(newLead)
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Create failed');
        return;
      }
      setShowNewLead(false);
      setNewLead({ network_id: newLead.network_id, email: '', status: 'new' });
      fetchLeads();
    } finally {
      setActionBusy(false);
    }
  };

  const deleteLead = async (id: string) => {
    if (!confirm('Delete this lead?')) return;
    setActionBusy(true);
    try {
      const res = await apiFetch(`/api/leads/${id}`, { method: 'DELETE', headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Delete failed');
        return;
      }
      fetchLeads();
    } finally {
      setActionBusy(false);
    }
  };

  if (loading) {
    return (
      <div className="d-flex align-items-center justify-content-center vh-100">
        <Spinner animation="border" variant="primary" />
      </div>
    );
  }

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      {!embedded && <EImpactNav />}
      <header className="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
          <h2 className="display-6 fw-bold text-dark mb-1">Leads</h2>
          <p className="text-muted fw-medium mb-0">Simple lead store and viewer</p>
        </div>
        <div className="d-flex gap-2 flex-wrap">
          <Button
            variant="success"
            className="fw-bold"
            disabled={actionBusy}
            onClick={() => {
              setNewLead({ network_id: networkId || networks[0]?.id || '', email: '', status: 'new' });
              setShowNewLead(true);
            }}
          >
            New Lead
          </Button>
          <Button variant="outline-secondary" className="fw-bold" disabled={actionBusy} onClick={fetchLeads}>
            <i className="bi bi-arrow-clockwise me-2"></i> Refresh
          </Button>
        </div>
      </header>

      <Card className="border-0 shadow-sm rounded-4 overflow-hidden mb-3">
        <Card.Body className="p-3 p-md-4 d-flex flex-column flex-md-row gap-2 gap-md-3 align-items-md-center">
          <Form.Select value={networkId} onChange={(e) => setNetworkId(e.target.value)} style={{ maxWidth: '320px' }}>
            {networkOptions.map((n) => (
              <option key={n.id} value={n.id}>
                {n.name}{n.api_driver ? ` (${n.api_driver})` : ''}
              </option>
            ))}
          </Form.Select>
          <Form.Control placeholder="Search by email or status" value={q} onChange={(e) => setQ(e.target.value)} />
          <Form.Control type="datetime-local" value={start} onChange={(e) => setStart(e.target.value)} style={{ maxWidth: '220px' }} />
          <Form.Control type="datetime-local" value={end} onChange={(e) => setEnd(e.target.value)} style={{ maxWidth: '220px' }} />
          <Button
            variant="primary"
            className="fw-bold"
            style={{ backgroundColor: '#6f42c1', borderColor: '#6f42c1' }}
            onClick={fetchLeads}
          >
            Search
          </Button>
        </Card.Body>
      </Card>

      <Card className="border-0 shadow-sm rounded-4 overflow-hidden">
        <Table hover responsive className="mb-0 align-middle">
          <thead className="bg-light">
            <tr>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Email</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Sponsor</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Offer</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Status</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Created</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0 text-end" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Actions</th>
            </tr>
          </thead>
          <tbody className="border-top-0">
            {leads.map((l) => (
              <tr key={l.id}>
                <td className="px-4 py-3 small text-muted font-monospace">{l.email || '-'}</td>
                <td className="px-4 py-3">
                  <div className="fw-bold text-dark">{l.sponsor_name || '-'}</div>
                  <div className="small text-muted">{l.sponsor_driver || ''}</div>
                </td>
                <td className="px-4 py-3">
                  <div className="fw-bold text-dark">{l.offer_name || '-'}</div>
                  <div className="small text-muted font-monospace">{l.offer_reference || ''}</div>
                </td>
                <td className="px-4 py-3">
                  <span className="badge bg-secondary">{l.status || '-'}</span>
                </td>
                <td className="px-4 py-3 small text-muted">{l.created_at ? new Date(l.created_at).toLocaleString() : '-'}</td>
                <td className="px-4 py-3 text-end">
                  <Button variant="outline-danger" size="sm" disabled={actionBusy} onClick={() => deleteLead(l.id)}>
                    Delete
                  </Button>
                </td>
              </tr>
            ))}
          </tbody>
        </Table>
        {leads.length === 0 && (
          <div className="py-5 text-center">
            <p className="text-muted italic fw-medium mb-0">No leads found.</p>
          </div>
        )}
      </Card>

      <Modal show={showNewLead} onHide={() => setShowNewLead(false)} centered>
        <Modal.Header closeButton>
          <Modal.Title>New Lead</Modal.Title>
        </Modal.Header>
        <Modal.Body>
          <Form.Group className="mb-3">
            <Form.Label>Sponsor</Form.Label>
            <Form.Select value={newLead.network_id} onChange={(e) => setNewLead({ ...newLead, network_id: e.target.value })}>
              <option value="">Select</option>
              {networks.map((n) => (
                <option key={n.id} value={n.id}>
                  {n.name} ({n.api_driver})
                </option>
              ))}
            </Form.Select>
          </Form.Group>
          <Form.Group className="mb-3">
            <Form.Label>Email</Form.Label>
            <Form.Control value={newLead.email} onChange={(e) => setNewLead({ ...newLead, email: e.target.value })} />
          </Form.Group>
          <Form.Group>
            <Form.Label>Status</Form.Label>
            <Form.Control value={newLead.status} onChange={(e) => setNewLead({ ...newLead, status: e.target.value })} />
          </Form.Group>
        </Modal.Body>
        <Modal.Footer>
          <Button variant="secondary" onClick={() => setShowNewLead(false)}>
            Cancel
          </Button>
          <Button variant="success" disabled={actionBusy} onClick={createLead}>
            {actionBusy ? <Spinner size="sm" animation="border" /> : 'Create'}
          </Button>
        </Modal.Footer>
      </Modal>
    </div>
  );
};
