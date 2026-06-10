import React, { useEffect, useMemo, useState } from 'react';
import { Badge, Button, Card, Col, Form, Modal, Nav, Row, Spinner, Table } from 'react-bootstrap';
import { EImpactNav } from './EImpactNav';
import { apiFetch } from './api';

type NetworkRow = {
  id: string;
  name: string;
  api_driver: string;
};

export const OffersPage: React.FC<{ embedded?: boolean }> = ({ embedded }) => {
  const [offers, setOffers] = useState<any[]>([]);
  const [total, setTotal] = useState(0);
  const [loading, setLoading] = useState(true);
  const [page, setPage] = useState(1);
  const [limit] = useState(50);
  const [q, setQ] = useState('');
  const [networkId, setNetworkId] = useState('');
  const [networks, setNetworks] = useState<NetworkRow[]>([]);
  const [selectedOffer, setSelectedOffer] = useState<any>(null);
  const [detailsLoading, setDetailsLoading] = useState(false);
  const [actionBusy, setActionBusy] = useState(false);
  const [selectedOfferIds, setSelectedOfferIds] = useState<string[]>([]);
  const [editLinks, setEditLinks] = useState({ lead_link: '', unsub_link: '', supression_link: '' });
  const [activeTab, setActiveTab] = useState('info');
  const [selectedCreativeIdx, setSelectedCreativeIdx] = useState(0);

  const [showInsertOffers, setShowInsertOffers] = useState(false);
  const [insertOffersNetworkId, setInsertOffersNetworkId] = useState('');
  const [insertOffersReferences, setInsertOffersReferences] = useState('');

  const [showCustomOffer, setShowCustomOffer] = useState(false);
  const [customOffer, setCustomOffer] = useState({
    name: '',
    description: '',
    vertical: '',
    payout: '',
    currency: 'USD',
    lead_link: '',
    preview_url: '',
    subject_lines: '',
    from_lines: '',
    unsub_link: '',
    supression_link: ''
  });

  const toggleOfferSelection = (id: string, checked: boolean) => {
    setSelectedOfferIds((prev) => {
      if (checked) return prev.includes(id) ? prev : [...prev, id];
      return prev.filter((x) => x !== id);
    });
  };

  const toggleSelectAllVisible = (checked: boolean) => {
    if (!checked) {
      setSelectedOfferIds([]);
      return;
    }
    setSelectedOfferIds(offers.map((o) => o.id).filter(Boolean));
  };

  const fetchNetworks = async () => {
    const res = await apiFetch('/api/networks', { headers: { 'x-api-key': 'default-dev-key' } });
    const data = await res.json();
    setNetworks(Array.isArray(data) ? data : []);
  };

  const fetchOffers = async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      if (q.trim()) params.set('q', q.trim());
      if (networkId) params.set('networkId', networkId);
      params.set('limit', limit.toString());
      params.set('offset', ((page - 1) * limit).toString());

      const res = await apiFetch(`/api/offers?${params.toString()}`, { headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json();
      if (res.ok) {
        setOffers(Array.isArray(data.offers) ? data.offers : []);
        setTotal(data.total || 0);
      }
    } catch (e) {
      console.error('Failed to fetch offers', e);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchNetworks().catch(() => {});
  }, []);

  useEffect(() => {
    fetchOffers().catch(() => {});
  }, [page, networkId]);

  const handleSearch = (e?: React.FormEvent) => {
    if (e) e.preventDefault();
    setPage(1);
    fetchOffers();
  };

  useEffect(() => {
    if (!selectedOffer) return;
    setEditLinks({
      lead_link: selectedOffer.lead_link || '',
      unsub_link: selectedOffer.unsub_link || '',
      supression_link: selectedOffer.supression_link || ''
    });
  }, [selectedOffer]);

  const openOffer = async (id: string) => {
    setDetailsLoading(true);
    setActiveTab('info');
    setSelectedCreativeIdx(0);
    try {
      const row = offers.find((x: any) => x.id === id);
      const driver = String(row?.network_driver || row?.api_driver || '').toLowerCase().trim();
      if (driver === 'everflow') {
        await apiFetch(`/api/offers/${id}/refresh`, { method: 'POST', headers: { 'x-api-key': 'default-dev-key' } }).catch(() => {});
      }
      const res = await apiFetch(`/api/offers/${id}`, { headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json();
      if (res.ok) setSelectedOffer(data);
      else alert(data.error || 'Failed to load offer');
    } finally {
      setDetailsLoading(false);
    }
  };

  const saveOfferLinks = async () => {
    if (!selectedOffer?.id) return;
    setActionBusy(true);
    try {
      const res = await apiFetch('/api/offers/update-links', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({
          offer_id: selectedOffer.id,
          lead_link: editLinks.lead_link,
          unsub_link: editLinks.unsub_link,
          supp_link: editLinks.supression_link
        })
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Save failed');
        return;
      }
      await openOffer(selectedOffer.id);
    } finally {
      setActionBusy(false);
    }
  };

  const deleteOffer = async (id: string) => {
    if (!confirm('Delete this offer?')) return;
    setActionBusy(true);
    try {
      const res = await apiFetch(`/api/offers/${id}`, { method: 'DELETE', headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Delete failed');
        return;
      }
      setSelectedOffer(null);
      fetchOffers();
    } finally {
      setActionBusy(false);
    }
  };


  const handleUpdateOffers = async () => {
    if (!networkId) {
      alert('Select a network first');
      return;
    }
    setActionBusy(true);
    try {
      const res = await apiFetch(`/api/networks/${networkId}/sync`, { method: 'POST', headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Update failed');
        return;
      }
      alert(`Updated: ${data.offers || 0} offers, ${data.creatives || 0} creatives`);
      fetchOffers();
    } finally {
      setActionBusy(false);
    }
  };

  const handleInsertOffers = async () => {
    if (!insertOffersNetworkId) {
      alert('Pick a network first');
      return;
    }
    const refs = insertOffersReferences
      .split(/[\n,]/g)
      .map((x) => x.trim())
      .filter(Boolean);
    
    setActionBusy(true);
    try {
      const res = await apiFetch('/api/offers/import-bulk', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({ networkId: insertOffersNetworkId, references: refs })
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Import failed');
        return;
      }
      alert(`Imported: ${data.offers || 0} offers, ${data.creatives || 0} creatives`);
      setShowInsertOffers(false);
      setInsertOffersReferences('');
      setNetworkId(insertOffersNetworkId);
      fetchOffers();
    } finally {
      setActionBusy(false);
    }
  };

  const handleCreateCustomOffer = async () => {
    if (!customOffer.name.trim()) {
      alert('Name is required');
      return;
    }
    setActionBusy(true);
    try {
      const res = await apiFetch('/api/offers', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify(customOffer)
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Create failed');
        return;
      }
      setShowCustomOffer(false);
      setCustomOffer({
        name: '',
        description: '',
        vertical: '',
        payout: '',
        currency: 'USD',
        lead_link: '',
        preview_url: '',
        subject_lines: '',
        from_lines: '',
        unsub_link: '',
        supression_link: ''
      });
      fetchOffers();
    } finally {
      setActionBusy(false);
    }
  };

  const handleRefreshOffer = async (id: string) => {
    setActionBusy(true);
    try {
      const res = await apiFetch(`/api/offers/${id}/refresh`, { method: 'POST', headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Refresh failed');
        return;
      }
      fetchOffers();
    } finally {
      setActionBusy(false);
    }
  };

  const downloadSuppression = async (id: string) => {
    setActionBusy(true);
    try {
      const res = await apiFetch(`/api/offers/${id}/suppression-file`, { headers: { 'x-api-key': 'default-dev-key' } });
      if (!res.ok) {
        const data = await res.json().catch(() => ({}));
        alert(data.error || 'Download failed');
        return;
      }

      const blob = await res.blob();
      const cd = res.headers.get('content-disposition') || '';
      const m = cd.match(/filename="([^"]+)"/i);
      const filename = m?.[1] || `suppression-${id}.bin`;

      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      a.remove();
      window.URL.revokeObjectURL(url);
    } finally {
      setActionBusy(false);
    }
  };

  const networkOptions = useMemo(() => {
    return [{ id: '', name: 'All Networks', api_driver: '' }, ...networks];
  }, [networks]);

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
          <h2 className="display-6 fw-bold text-dark mb-1">Offers</h2>
          <p className="text-muted fw-medium mb-0">Imported offers and creatives</p>
        </div>
        <div className="d-flex gap-2 flex-wrap">
          <Button
            variant="success"
            className="fw-bold"
            disabled={actionBusy}
            onClick={() => {
              setShowCustomOffer(true);
            }}
          >
            New Offer
          </Button>
          <Button
            variant="primary"
            className="fw-bold"
            disabled={actionBusy}
            onClick={() => {
              setInsertOffersNetworkId(networkId || (networks[0]?.id || ''));
              setShowInsertOffers(true);
            }}
          >
            Import Offers
          </Button>
          <Button
            variant="dark"
            className="fw-bold"
            disabled={actionBusy || !networkId}
            onClick={handleUpdateOffers}
            title={!networkId ? 'Select a network first' : 'Sync all offers for the selected network'}
          >
            Update Offers
          </Button>
          <Button
            variant="outline-secondary"
            className="fw-bold"
            onClick={fetchOffers}
            disabled={actionBusy}
          >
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
          <Form.Control
            placeholder="Search by offer name or network offer id"
            value={q}
            onChange={(e) => setQ(e.target.value)}
          />
          <Button
            variant="primary"
            className="fw-bold"
            style={{ backgroundColor: '#6f42c1', borderColor: '#6f42c1' }}
            onClick={() => handleSearch()}
          >
            Search
          </Button>
        </Card.Body>
      </Card>

      <Card className="border-0 shadow-sm rounded-4 overflow-hidden">
        <Table hover responsive className="mb-0 align-middle">
          <thead className="bg-light">
            <tr>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem', width: '52px' }}>
                <Form.Check
                  checked={offers.length > 0 && selectedOfferIds.length === offers.length}
                  onChange={(e) => toggleSelectAllVisible(e.target.checked)}
                />
              </th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Sponsor</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Offer Name</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Reference</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Unit Of Measure</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Payout</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Vertical</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Status</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0 text-end" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Actions</th>
            </tr>
          </thead>
          <tbody className="border-top-0">
            {offers.map((o) => (
              <tr key={o.id}>
                <td className="px-4 py-3">
                  <Form.Check
                    checked={selectedOfferIds.includes(o.id)}
                    onChange={(e) => toggleOfferSelection(o.id, e.target.checked)}
                  />
                </td>
                <td className="px-4 py-3">
                  <div className="fw-bold text-dark">{o.network_name || o.sponsor || '-'}</div>
                  <div className="small text-muted">{o.network_driver || o.api_driver || ''}</div>
                </td>
                <td className="px-4 py-3">
                  <div className="fw-bold text-dark">{o.name || 'Unnamed'}</div>
                </td>
                <td className="px-4 py-3 small text-muted font-monospace">{o.reference || o.network_offer_id || '-'}</td>
                <td className="px-4 py-3 small text-muted">{o.unit_of_measure || '-'}</td>
                <td className="px-4 py-3 small text-muted">{o.payout != null ? `${o.payout}` : '-'} {o.currency || ''}</td>
                <td className="px-4 py-3 small text-muted">{o.vertical || '-'}</td>
                <td className="px-4 py-3">
                  <Badge bg={(o.status || '').toLowerCase() === 'active' || o.is_active ? 'success' : 'danger'} style={{ fontSize: '0.6rem' }}>
                    {(o.status || (o.is_active ? 'active' : 'inactive')) || 'unknown'}
                  </Badge>
                </td>
                <td className="px-4 py-3 text-end">
                  <div className="d-flex justify-content-end gap-2">
                    <Button variant="outline-primary" size="sm" onClick={() => openOffer(o.id)}>
                      View
                    </Button>
                    {o.supression_link && (
                      <Button variant="outline-secondary" size="sm" disabled={actionBusy} onClick={() => downloadSuppression(o.id)}>
                        Supp
                      </Button>
                    )}
                    {(o.network_id || o.sponsor_id) && (o.network_offer_id || o.reference) && (
                      <Button variant="outline-success" size="sm" disabled={actionBusy} onClick={() => handleRefreshOffer(o.id)}>
                        Update
                      </Button>
                    )}
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </Table>
        {offers.length === 0 && (
          <div className="py-5 text-center">
            <p className="text-muted italic fw-medium mb-0">No offers found.</p>
          </div>
        )}
        {total > limit && (
          <div className="card-footer bg-white border-top-0 py-3 px-4">
            <div className="d-flex justify-content-between align-items-center">
              <div className="small text-muted fw-medium">
                Showing {((page - 1) * limit) + 1} to {Math.min(page * limit, total)} of {total} offers
              </div>
              <div className="d-flex gap-2">
                <Button 
                  variant="outline-secondary" 
                  size="sm" 
                  className="fw-bold px-3"
                  disabled={page === 1} 
                  onClick={() => {
                    setPage(page - 1);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                  }}
                >
                  Previous
                </Button>
                <Button 
                  variant="outline-secondary" 
                  size="sm" 
                  className="fw-bold px-3"
                  disabled={page * limit >= total} 
                  onClick={() => {
                    setPage(page + 1);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                  }}
                >
                  Next
                </Button>
              </div>
            </div>
          </div>
        )}
      </Card>

      <Modal show={!!selectedOffer} onHide={() => setSelectedOffer(null)} centered size="xl">
        <Modal.Header closeButton className="bg-light">
          <Modal.Title className="h5 fw-bold">View Offer Data</Modal.Title>
        </Modal.Header>
        <Modal.Body className="p-0">
          {detailsLoading ? (
            <div className="d-flex align-items-center justify-content-center py-5">
              <Spinner animation="border" variant="primary" />
            </div>
          ) : (
            <div className="d-flex flex-column" style={{ minHeight: '600px' }}>
              <div className="px-4 py-3 border-bottom">
                <Nav variant="pills" className="gap-2" style={{ fontSize: '0.85rem' }}>
                  <Nav.Item>
                    <Nav.Link 
                      active={activeTab === 'info'} 
                      onClick={() => setActiveTab('info')}
                      className="d-flex align-items-center rounded-2"
                      style={{ backgroundColor: activeTab === 'info' ? '#6f42c1' : 'transparent', color: activeTab === 'info' ? '#fff' : '#6c757d' }}
                    >
                      <i className="bi bi-house-door me-2"></i> Offer Info.
                    </Nav.Link>
                  </Nav.Item>
                  <Nav.Item>
                    <Nav.Link 
                      active={activeTab === 'froms'} 
                      onClick={() => setActiveTab('froms')}
                      className="d-flex align-items-center rounded-2"
                      style={{ backgroundColor: activeTab === 'froms' ? '#6f42c1' : 'transparent', color: activeTab === 'froms' ? '#fff' : '#6c757d' }}
                    >
                      <i className="bi bi-person me-2"></i> Froms & Subjects
                    </Nav.Link>
                  </Nav.Item>
                  <Nav.Item>
                    <Nav.Link 
                      active={activeTab === 'creatives'} 
                      onClick={() => setActiveTab('creatives')}
                      className="d-flex align-items-center rounded-2"
                      style={{ backgroundColor: activeTab === 'creatives' ? '#6f42c1' : 'transparent', color: activeTab === 'creatives' ? '#fff' : '#6c757d' }}
                    >
                      <i className="bi bi-envelope me-2"></i> Creatives
                    </Nav.Link>
                  </Nav.Item>
                </Nav>
              </div>

              <div className="p-4 flex-grow-1">
                {activeTab === 'info' && (
                  <div className="animate-in fade-in duration-300">
                    <Row className="mb-4">
                      <Col md={3} className="small fw-bold text-muted">Offer Name</Col>
                      <Col md={9}>
                        <Form.Control plaintext readOnly value={selectedOffer?.name || ''} className="bg-light px-3 py-2 rounded border-0" />
                      </Col>
                    </Row>
                    <Row className="mb-4">
                      <Col md={3} className="small fw-bold text-muted">Reference</Col>
                      <Col md={9}>
                        <Form.Control plaintext readOnly value={selectedOffer?.network_offer_id || ''} className="bg-light px-3 py-2 rounded border-0 text-primary fw-bold" />
                      </Col>
                    </Row>
                    <Row className="mb-4">
                      <Col md={3} className="small fw-bold text-muted">Verticals</Col>
                      <Col md={9}>
                        <Form.Control plaintext readOnly value={selectedOffer?.vertical || ''} className="bg-light px-3 py-2 rounded border-0" />
                      </Col>
                    </Row>
                    <Row className="mb-4">
                      <Col md={3} className="small fw-bold text-muted">Description</Col>
                      <Col md={9}>
                        <Form.Control as="textarea" readOnly rows={4} value={selectedOffer?.description || ''} className="bg-light px-3 py-2 rounded border-0 small text-muted" />
                      </Col>
                    </Row>
                    <Row>
                      <Col md={3} className="small fw-bold text-muted">Offer Status</Col>
                      <Col md={9}>
                        <Badge bg={(selectedOffer?.status || '').toLowerCase() === 'active' ? 'success' : 'danger'}>
                          {selectedOffer?.status || 'Inactive'}
                        </Badge>
                      </Col>
                    </Row>
                  </div>
                )}

                {activeTab === 'froms' && (
                  <div className="animate-in fade-in duration-300">
                    <Row className="g-4">
                      <Col md={4}>
                        <Card className="h-100 border-success border-opacity-25 shadow-none rounded-3 overflow-hidden position-relative">
                          <div className="position-absolute top-0 end-0 bg-success text-white px-2 py-1 small fw-bold" style={{ borderBottomLeftRadius: '8px', fontSize: '0.6rem' }}>top</div>
                          <Card.Header className="bg-white border-0 pt-3 px-3 fw-bold text-dark h6">From Lines</Card.Header>
                          <Card.Body className="pt-0 px-3 pb-3 small text-muted">
                            {(function() {
                              const raw = String(selectedOffer?.from_lines || selectedOffer?.network_data?.from_lines || '');
                              // Split by newline OR comma
                              const lines = raw.split(/\r?\n|,/).map(l => l.trim()).filter(Boolean);
                              return lines.length > 0 ? lines.map((line, i) => (
                                <div key={i} className="mb-1">{line}</div>
                              )) : 'No from lines available';
                            })()}
                          </Card.Body>
                        </Card>
                      </Col>
                      <Col md={4}>
                        <Card className="h-100 border-warning border-opacity-25 shadow-none rounded-3 overflow-hidden position-relative">
                          <div className="position-absolute top-0 end-0 bg-warning text-white px-2 py-1 small fw-bold" style={{ borderBottomLeftRadius: '8px', fontSize: '0.6rem' }}>top</div>
                          <Card.Header className="bg-white border-0 pt-3 px-3 fw-bold text-dark h6">Subject Lines</Card.Header>
                          <Card.Body className="pt-0 px-3 pb-3 small text-muted">
                            {(function() {
                              const raw = String(selectedOffer?.subject_lines || selectedOffer?.network_data?.subject_lines || '');
                              // Split by newline OR comma
                              const lines = raw.split(/\r?\n|,/).map(l => l.trim()).filter(Boolean);
                              return lines.length > 0 ? lines.map((line, i) => (
                                <div key={i} className="mb-1">{line}</div>
                              )) : 'No subject lines available';
                            })()}
                          </Card.Body>
                        </Card>
                      </Col>
                      <Col md={4}>
                        <Card className="h-100 border-primary border-opacity-25 shadow-none rounded-3 overflow-hidden position-relative">
                          <div className="position-absolute top-0 end-0 bg-primary text-white px-2 py-1 small fw-bold" style={{ borderBottomLeftRadius: '8px', fontSize: '0.6rem' }}>top</div>
                          <Card.Header className="bg-white border-0 pt-3 px-3 fw-bold text-dark h6">All Links</Card.Header>
                          <Card.Body className="pt-0 px-3 pb-3">
                            {[
                              { label: 'Unsubscribe Link', val: editLinks.unsub_link },
                              { label: 'Suppression Link', val: editLinks.supression_link },
                              { label: 'Lead Link', val: editLinks.lead_link },
                              { label: 'Preview Link', val: selectedOffer?.preview_url },
                              { label: 'Impression Link', val: selectedOffer?.impression_url }
                            ].map((item, i) => (
                              <div key={i} className="d-flex justify-content-between align-items-center mb-2 gap-2">
                                <span className="small fw-bold text-dark text-truncate">{item.label}</span>
                                <div className="d-flex gap-1 flex-shrink-0">
                                  {item.val ? (
                                    <>
                                      <Button variant="primary" size="sm" style={{ fontSize: '0.65rem', padding: '1px 6px' }} onClick={() => window.open(item.val, '_blank')}>Show</Button>
                                      <Button variant="danger" size="sm" style={{ fontSize: '0.65rem', padding: '1px 6px' }} onClick={() => { navigator.clipboard.writeText(item.val); alert('Copied!'); }}>Copy</Button>
                                    </>
                                  ) : (
                                    <Badge bg="light" text="primary" className="border small" style={{ fontSize: '0.6rem' }}>Not Available</Badge>
                                  )}
                                </div>
                              </div>
                            ))}
                          </Card.Body>
                        </Card>
                      </Col>
                    </Row>
                  </div>
                )}

                {activeTab === 'creatives' && (
                  <div className="animate-in fade-in duration-300">
                    {Array.isArray(selectedOffer?.creatives) && selectedOffer.creatives.length > 0 ? (
                      <div className="d-flex flex-column gap-3">
                        <div className="small fw-bold text-muted">Creative #{selectedCreativeIdx + 1}:</div>
                        <div className="border rounded-3 overflow-hidden shadow-sm" style={{ height: '500px' }}>
                          <iframe
                            title={`Creative ${selectedCreativeIdx + 1}`}
                            srcDoc={selectedOffer.creatives[selectedCreativeIdx]?.content}
                            style={{ border: 'none', width: '100%', height: '100%', backgroundColor: '#fff' }}
                          />
                        </div>
                      </div>
                    ) : (
                      <div className="text-center py-5 text-muted italic">No creatives available for this offer.</div>
                    )}
                  </div>
                )}
              </div>
            </div>
          )}
        </Modal.Body>
        <Modal.Footer className="bg-light border-top d-flex justify-content-between">
          <div style={{ minWidth: '300px' }}>
            {activeTab === 'creatives' && Array.isArray(selectedOffer?.creatives) && selectedOffer.creatives.length > 1 && (
              <Form.Select 
                size="sm" 
                className="w-100" 
                value={selectedCreativeIdx} 
                onChange={(e) => setSelectedCreativeIdx(parseInt(e.target.value))}
              >
                {selectedOffer.creatives.map((_: any, idx: number) => (
                  <option key={idx} value={idx}>Creative {idx + 1}</option>
                ))}
              </Form.Select>
            )}
          </div>
          <div className="d-flex gap-2">
            {activeTab === 'creatives' && Array.isArray(selectedOffer?.creatives) && selectedOffer.creatives.length > 0 && (
              <Button 
                variant="success" 
                className="px-5 fw-bold"
                style={{ backgroundColor: '#10b981', borderColor: '#10b981' }}
                onClick={() => {
                  const content = selectedOffer.creatives[selectedCreativeIdx]?.content;
                  if (content) {
                    navigator.clipboard.writeText(content);
                    alert('HTML Copied!');
                  }
                }}
              >
                Copy
              </Button>
            )}
            <Button variant="danger" className="px-4 fw-bold" style={{ backgroundColor: '#ef4444', borderColor: '#ef4444' }} onClick={() => setSelectedOffer(null)}>
              Close
            </Button>
          </div>
        </Modal.Footer>
      </Modal>

      <Modal show={showInsertOffers} onHide={() => setShowInsertOffers(false)} centered size="lg">
        <Modal.Header closeButton>
          <Modal.Title>Import Offers</Modal.Title>
        </Modal.Header>
        <Modal.Body>
          <Form.Group className="mb-3">
            <Form.Label>Network</Form.Label>
            <Form.Select value={insertOffersNetworkId} onChange={(e) => setInsertOffersNetworkId(e.target.value)}>
              <option value="">Select a network...</option>
              {networks.map((n) => (
                <option key={n.id} value={n.id}>
                  {n.name} ({n.api_driver})
                </option>
              ))}
            </Form.Select>
          </Form.Group>
          <Form.Group className="mb-3">
            <Form.Label>Offer IDs (optional)</Form.Label>
            <Form.Control
              as="textarea"
              rows={4}
              value={insertOffersReferences}
              onChange={(e) => setInsertOffersReferences(e.target.value)}
              placeholder="Enter comma or new-line separated offer IDs. Leave blank to sync all offers from the network."
            />
          </Form.Group>
          <div className="alert alert-info small">
            If you leave the Offer IDs field blank, the system will perform a full sync and import all available offers from the selected network.
          </div>
        </Modal.Body>
        <Modal.Footer>
          <Button variant="secondary" onClick={() => setShowInsertOffers(false)}>
            Cancel
          </Button>
          <Button variant="primary" disabled={actionBusy || !insertOffersNetworkId} onClick={handleInsertOffers}>
            {actionBusy ? <Spinner size="sm" animation="border" /> : 'Start Import'}
          </Button>
        </Modal.Footer>
      </Modal>

      <Modal show={showCustomOffer} onHide={() => setShowCustomOffer(false)} centered size="lg">
        <Modal.Header closeButton>
          <Modal.Title>Custom Offer</Modal.Title>
        </Modal.Header>
        <Modal.Body>
          <Form.Group className="mb-3">
            <Form.Label>Name</Form.Label>
            <Form.Control value={customOffer.name} onChange={(e) => setCustomOffer({ ...customOffer, name: e.target.value })} />
          </Form.Group>
          <Form.Group className="mb-3">
            <Form.Label>Description</Form.Label>
            <Form.Control as="textarea" rows={3} value={customOffer.description} onChange={(e) => setCustomOffer({ ...customOffer, description: e.target.value })} />
          </Form.Group>
          <div className="d-flex gap-3">
            <Form.Group className="mb-3 flex-grow-1">
              <Form.Label>Vertical</Form.Label>
              <Form.Control value={customOffer.vertical} onChange={(e) => setCustomOffer({ ...customOffer, vertical: e.target.value })} />
            </Form.Group>
            <Form.Group className="mb-3" style={{ width: '180px' }}>
              <Form.Label>Payout</Form.Label>
              <Form.Control value={customOffer.payout} onChange={(e) => setCustomOffer({ ...customOffer, payout: e.target.value })} />
            </Form.Group>
            <Form.Group className="mb-3" style={{ width: '140px' }}>
              <Form.Label>Currency</Form.Label>
              <Form.Control value={customOffer.currency} onChange={(e) => setCustomOffer({ ...customOffer, currency: e.target.value })} />
            </Form.Group>
          </div>
          <Form.Group className="mb-3">
            <Form.Label>Lead Link</Form.Label>
            <Form.Control value={customOffer.lead_link} onChange={(e) => setCustomOffer({ ...customOffer, lead_link: e.target.value })} />
          </Form.Group>
          <Form.Group className="mb-3">
            <Form.Label>Preview URL</Form.Label>
            <Form.Control value={customOffer.preview_url} onChange={(e) => setCustomOffer({ ...customOffer, preview_url: e.target.value })} />
          </Form.Group>
          <Form.Group className="mb-3">
            <Form.Label>Subject Lines</Form.Label>
            <Form.Control value={customOffer.subject_lines} onChange={(e) => setCustomOffer({ ...customOffer, subject_lines: e.target.value })} />
          </Form.Group>
          <Form.Group className="mb-3">
            <Form.Label>From Lines</Form.Label>
            <Form.Control value={customOffer.from_lines} onChange={(e) => setCustomOffer({ ...customOffer, from_lines: e.target.value })} />
          </Form.Group>
          <Form.Group className="mb-3">
            <Form.Label>Unsub Link</Form.Label>
            <Form.Control value={customOffer.unsub_link} onChange={(e) => setCustomOffer({ ...customOffer, unsub_link: e.target.value })} />
          </Form.Group>
          <Form.Group>
            <Form.Label>Suppression Link</Form.Label>
            <Form.Control value={customOffer.supression_link} onChange={(e) => setCustomOffer({ ...customOffer, supression_link: e.target.value })} />
          </Form.Group>
        </Modal.Body>
        <Modal.Footer>
          <Button variant="secondary" onClick={() => setShowCustomOffer(false)}>
            Cancel
          </Button>
          <Button variant="warning" disabled={actionBusy} onClick={handleCreateCustomOffer}>
            {actionBusy ? <Spinner size="sm" animation="border" /> : 'Save'}
          </Button>
        </Modal.Footer>
      </Modal>
    </div>
  );
};
