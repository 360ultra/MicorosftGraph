import React, { useState, useEffect } from 'react';
import { Table, Button, Badge, ProgressBar, Card, Spinner, ButtonGroup, Dropdown, Modal, Form, Row, Col } from 'react-bootstrap';
import { apiFetch } from './api';

export const ProjectsPage: React.FC = () => {
  const [projects, setProjects] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [filter, setFilter] = useState('all');
  const [validatingAll, setValidatingAll] = useState(false);
  const [showEditModal, setShowEditModal] = useState(false);
  const [editingProject, setEditingProject] = useState<any>(null);
  const [editForm, setEditForm] = useState({ 
    status: '', 
    operationPool: '', 
    dailyLimit: 50000,
    apiKey: '',
    serviceAccountJson: ''
  });

  const fetchProjects = async () => {
    try {
      const res = await apiFetch('/api/accounts', {
        headers: { 'x-api-key': 'default-dev-key' }
      });
      const accounts = await res.json();
      const allProjects = accounts.flatMap((acc: any) => 
        acc.projects.map((p: any) => ({ 
          ...p, 
          accountEmail: acc.email,
          requestsToday: p.requestsToday || 0,
          errorsToday: p.errorsToday || 0
        }))
      );
      setProjects(allProjects);
    } catch (e) {
      console.error('Failed to fetch projects', e);
    } finally {
      setLoading(false);
    }
  };

  const [validationModal, setValidationModal] = useState(false);
  const [validationResult, setValidationResult] = useState<any>(null);
  const [validatingProject, setValidatingProject] = useState<string | null>(null);

  const handleCheckProject = async (p: any) => {
    setValidationModal(true);
    setValidatingProject(p.projectId);
    setValidationResult(null);
    try {
      const res = await apiFetch(`/api/projects/${p.projectId}/validate`, {
        headers: { 'x-api-key': 'default-dev-key' }
      });
      const raw = await res.text();
      const data = (() => {
        try {
          return raw ? JSON.parse(raw) : {};
        } catch {
          return {};
        }
      })();
      if (!res.ok) {
        setValidationResult({ error: data?.error || raw || `Validation failed (HTTP ${res.status})`, projectId: p.projectId });
        return;
      }
      setValidationResult({ ...data, projectId: p.projectId });
    } catch (e) {
      setValidationResult({ error: 'Failed to run validation check', projectId: p.projectId });
    } finally {
      setValidatingProject(null);
    }
  };

  const handleValidateAll = async () => {
    setValidatingAll(true);
    try {
      const res = await apiFetch('/api/automation/validate-all', {
        method: 'POST',
        headers: { 'x-api-key': 'default-dev-key' }
      });
      if (res.ok) {
        alert('Validation of all projects started in background.');
      }
    } catch (e) {
      console.error('Failed to initiate global validation', e);
    } finally {
      setValidatingAll(false);
    }
  };

  const handleDeleteProject = async (id: string) => {
    if (!confirm('Are you sure you want to delete this project from the pool?')) return;
    try {
      const res = await apiFetch(`/api/projects/${id}`, {
        method: 'DELETE',
        headers: { 'x-api-key': 'default-dev-key' }
      });
      if (res.ok) fetchProjects();
    } catch (e) {
      console.error('Failed to delete project', e);
    }
  };

  const handleUpdateProject = async (id: string, updates: any) => {
    try {
      const res = await apiFetch(`/api/projects/${id}`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({
          status: updates.status,
          operation_pool: updates.operationPool,
          daily_limit: updates.dailyLimit,
          api_key: updates.apiKey,
          service_account_json: updates.serviceAccountJson
        })
      });
      if (res.ok) {
        fetchProjects();
        setShowEditModal(false);
      }
    } catch (e) {
      console.error('Failed to update project', e);
    }
  };

  const handleEditSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (editingProject) {
      handleUpdateProject(editingProject.id, editForm);
    }
  };

  useEffect(() => {
    fetchProjects();
  }, []);

  const filteredProjects = projects.filter(p => {
    if (filter === 'all') return true;
    return p.operationPool === filter;
  });

  if (loading) return (
    <div className="d-flex align-items-center justify-content-center vh-100">
      <Spinner animation="border" variant="primary" />
    </div>
  );

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      <header className="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-5">
        <div>
          <h2 className="display-6 fw-bold text-dark mb-1">Project Pool</h2>
          <p className="text-muted fw-medium mb-0">Global fleet management and operation routing</p>
        </div>
        <div className="d-flex align-items-center gap-3">
          <Button 
            variant="primary" 
            className="rounded-3 px-3 py-2 fw-bold small text-uppercase shadow-sm"
            style={{ fontSize: '0.65rem', backgroundColor: '#6f42c1', borderColor: '#6f42c1' }}
          >
            <i className="bi bi-check-circle-fill me-1"></i> Check Projects
          </Button>
          <Button 
            variant="outline-primary" 
            onClick={handleValidateAll}
            disabled={validatingAll}
            className="rounded-3 px-3 py-2 fw-bold small text-uppercase"
            style={{ fontSize: '0.65rem' }}
          >
            {validatingAll ? <Spinner animation="border" size="sm" /> : <i className="bi bi-shield-check me-1"></i>}
            Validate All
          </Button>
          <Button 
            variant="primary" 
            className="rounded-3 px-3 py-2 fw-bold small text-uppercase shadow-sm"
            style={{ fontSize: '0.65rem' }}
          >
            <i className="bi bi-magic me-1"></i> Delete Orphan Tenants
          </Button>
          <ButtonGroup className="shadow-sm rounded-3 overflow-hidden">
            {['all', 'user_creation', 'password_reset', 'email_verification', 'user_updates', 'general'].map((f) => (
              <Button
                key={f}
                variant={filter === f ? 'dark' : 'white'}
                onClick={() => setFilter(f)}
                className={`text-uppercase fw-bold border-light ${filter !== f ? 'text-muted' : ''}`}
                style={{ fontSize: '0.65rem', letterSpacing: '0.05rem', padding: '0.75rem 1.25rem' }}
              >
                {f.replace('_', ' ')}
              </Button>
            ))}
          </ButtonGroup>
        </div>
      </header>

      <Card className="border-0 shadow-sm rounded-4 overflow-hidden">
        <Table hover responsive className="mb-0 align-middle">
          <thead className="bg-light">
            <tr>
                <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Project ID</th>
                <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Pool</th>
                <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0 text-center" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Usage (24h)</th>
                <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Health</th>
                <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0 text-center" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Status</th>
                <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0 text-end" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Actions</th>
              </tr>
          </thead>
          <tbody className="border-top-0">
            {filteredProjects.map((p) => (
              <tr key={p.projectId} className="group transition-all">
                <td className="px-4 py-3">
                  <div className="d-flex flex-column">
                    <span className="fw-bold text-dark">{p.projectId}</span>
                    <span className="text-uppercase fw-bold text-muted mt-1" style={{ fontSize: '0.6rem' }}>{p.accountEmail}</span>
                  </div>
                </td>
                <td className="px-4 py-3 text-center">
                  <Badge bg="light" text="dark" className="border text-uppercase fw-bold px-2 py-1" style={{ fontSize: '0.6rem' }}>
                    {p.operationPool}
                  </Badge>
                </td>
                <td className="px-4 py-3 text-center" style={{ minWidth: '180px' }}>
                  <div className="d-flex flex-column align-items-center">
                    <div className="d-flex gap-2 mb-1">
                      <span className="small fw-black text-dark">{p.requestsToday.toLocaleString()} / {p.dailyLimit?.toLocaleString() || '50,000'}</span>
                      <span className="small fw-bold text-danger">({p.errorsToday} err)</span>
                    </div>
                    <div className="small text-muted mb-1" style={{ fontSize: '0.6rem' }}>Users: {p.userCount?.toLocaleString() || 0}</div>
                    <ProgressBar 
                      now={(p.requestsToday / (p.dailyLimit || 50000)) * 100} 
                      variant={p.requestsToday > (p.dailyLimit || 50000) * 0.8 ? 'warning' : 'primary'} 
                      style={{ height: '4px', width: '100px' }} 
                      className="bg-light"
                    />
                  </div>
                </td>
                <td className="px-4 py-3">
                  <div className="d-flex flex-column gap-1">
                    <Badge bg={
                      p.validationStatus?.sdk_connectivity && p.validationStatus?.token_validity && p.validationStatus?.auth_enabled ? 'success' : 'danger'
                    } pill style={{ fontSize: '0.6rem' }}>
                      {p.validationStatus?.sdk_connectivity && p.validationStatus?.token_validity && p.validationStatus?.auth_enabled ? 'Healthy' : 'Unhealthy'}
                    </Badge>
                    {p.validationStatus?.error && (
                      <span className="small text-danger" style={{ fontSize: '0.6rem' }}>{p.validationStatus.error}</span>
                    )}
                  </div>
                </td>
                <td className="px-4 py-3 text-center">
                  <Badge bg={
                    p.status === 'active' ? 'success' : 
                    p.status === 'cooldown' ? 'warning' : 
                    p.status === 'retiring' ? 'info' :
                    p.status === 'identity-blocked' ? 'dark' :
                    p.status === 'disabled' ? 'danger' : 'secondary'
                  } pill className="text-uppercase px-3 py-2" style={{ fontSize: '0.6rem' }}>
                    {p.status}
                  </Badge>
                </td>
                <td className="px-4 py-3 text-end">
                  <Dropdown align="end">
                    <Dropdown.Toggle variant="link" className="text-muted p-0 border-0 shadow-none no-caret">
                      <i className="bi bi-three-dots-vertical"></i>
                    </Dropdown.Toggle>
                    <Dropdown.Menu className="border-0 shadow-sm rounded-3 small">
                      <Dropdown.Item onClick={() => {
                        handleCheckProject(p);
                      }}>
                        <i className="bi bi-stethoscope me-2 text-info"></i> Check Health
                      </Dropdown.Item>
                      <Dropdown.Divider />
                      <Dropdown.Item onClick={() => {
                        setEditingProject(p);
                        setEditForm({
                          status: p.status,
                          operationPool: p.operationPool,
                          dailyLimit: p.dailyLimit || 50000,
                          apiKey: p.api_key || '',
                          serviceAccountJson: p.service_account_json || ''
                        });
                        setShowEditModal(true);
                      }}>
                        <i className="bi bi-pencil me-2"></i> Edit Project
                      </Dropdown.Item>
                      <Dropdown.Item onClick={() => handleUpdateProject(p.id, { ...p, status: p.status === 'active' ? 'disabled' : 'active' })}>
                        <i className={`bi bi-${p.status === 'active' ? 'pause-circle' : 'play-circle'} me-2`}></i>
                        {p.status === 'active' ? 'Deactivate' : 'Activate'}
                      </Dropdown.Item>
                      <Dropdown.Divider />
                      <Dropdown.Item className="text-danger" onClick={() => handleDeleteProject(p.id)}>
                        <i className="bi bi-trash3 me-2"></i> Delete
                      </Dropdown.Item>
                    </Dropdown.Menu>
                  </Dropdown>
                </td>
              </tr>
            ))}
          </tbody>
        </Table>
        {filteredProjects.length === 0 && (
          <div className="py-5 text-center">
            <p className="text-muted italic fw-medium mb-0">No projects found in this pool.</p>
          </div>
        )}
      </Card>

      {/* Validation Modal */}
      <Modal show={validationModal} onHide={() => setValidationModal(false)} size="lg" centered>
        <Modal.Header closeButton className="bg-primary text-white border-0">
          <Modal.Title className="fw-bold"><i className="bi bi-check-circle me-2"></i> Check Projects (Batch vs One-by-one)</Modal.Title>
        </Modal.Header>
        <Modal.Body className="p-0">
          <div className="p-3 bg-light border-bottom">
            <p className="small text-muted mb-0">Admin SDK config, access token, and Identity Platform status. Batch = fast (~1000+/min), One-by-one = slow (~250/min).</p>
          </div>
          
          <Table responsive hover className="mb-0 align-middle">
            <thead className="bg-white text-secondary small text-uppercase">
              <tr>
                <th className="px-4 py-3">ID</th>
                <th className="px-4 py-3">Project</th>
                <th className="px-4 py-3 text-center">Admin SDK</th>
                <th className="px-4 py-3 text-center">Access Token</th>
                <th className="px-4 py-3 text-center">Identity Platform</th>
                <th className="px-4 py-3 text-center">Mode</th>
              </tr>
            </thead>
            <tbody>
              {validatingProject ? (
                <tr>
                  <td colSpan={6} className="text-center py-5">
                    <Spinner animation="border" variant="primary" />
                    <div className="mt-2 small text-muted">Running diagnostics...</div>
                  </td>
                </tr>
              ) : validationResult ? (
                <tr>
                  <td className="px-4 py-3 fw-bold">{validationResult.projectId?.substring(0, 8)}...</td>
                  <td className="px-4 py-3 fw-medium">{validationResult.projectId}</td>
                  <td className="px-4 py-3 text-center">
                    <Badge bg={validationResult.status?.sdk_connectivity ? 'success' : 'danger'} className="rounded-1">
                      {validationResult.status?.sdk_connectivity ? 'OK' : 'FAIL'}
                    </Badge>
                  </td>
                  <td className="px-4 py-3 text-center">
                    <Badge bg={validationResult.status?.token_validity ? 'success' : 'danger'} className="rounded-1">
                      {validationResult.status?.token_validity ? 'OK' : 'FAIL'}
                    </Badge>
                  </td>
                  <td className="px-4 py-3 text-center">
                    <Badge bg={validationResult.status?.auth_enabled ? 'success' : 'danger'} className="rounded-1">
                      {validationResult.status?.auth_enabled ? 'OK' : 'FAIL'}
                    </Badge>
                  </td>
                  <td className="px-4 py-3 text-center">
                    <Badge bg="success" className="rounded-1">Batch</Badge>
                  </td>
                </tr>
              ) : (
                <tr><td colSpan={6} className="text-center text-muted py-4">Select a project to check</td></tr>
              )}
            </tbody>
          </Table>
          
          {validationResult && (
            <div className={`p-3 text-white fw-bold ${validationResult.isValid ? 'bg-success' : 'bg-danger'}`}>
              Summary: {validationResult.isValid ? '1 Batch ready. 0 One-by-one (slow). Identity Platform = OK means the project can create tenants.' : `Error: ${validationResult.error || validationResult.status?.error || 'Unknown error'}`}
            </div>
          )}
        </Modal.Body>
      </Modal>

      {/* Edit Project Modal */}
      <Modal show={showEditModal} onHide={() => setShowEditModal(false)} centered className="rounded-4">
        <Modal.Body className="p-4 p-md-5">
          <h2 className="h4 fw-black text-dark mb-2">Edit Project Details</h2>
          <p className="text-muted small mb-4">Update connectivity and operational settings for {editingProject?.projectId}.</p>
          
          <Form onSubmit={handleEditSubmit} className="d-flex flex-column gap-4">
            <Row className="g-3">
              <Col md={6}>
                <Form.Group>
                  <Form.Label className="text-uppercase fw-bold text-muted mb-2" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Daily Limit</Form.Label>
                  <Form.Control 
                    type="number"
                    value={editForm.dailyLimit}
                    onChange={e => setEditForm({...editForm, dailyLimit: parseInt(e.target.value)})}
                    className="rounded-3 py-2 px-3 bg-light border-light"
                    required
                  />
                </Form.Group>
              </Col>
              <Col md={6}>
                <Form.Group>
                  <Form.Label className="text-uppercase fw-bold text-muted mb-2" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Operation Pool</Form.Label>
                  <Form.Select 
                    value={editForm.operationPool}
                    onChange={e => setEditForm({...editForm, operationPool: e.target.value})}
                    className="rounded-3 py-2 px-3 bg-light border-light"
                  >
                    <option value="general">General Pool</option>
                    <option value="user_creation">User Creation</option>
                    <option value="password_reset">Password Reset</option>
                    <option value="email_verification">Email Verification</option>
                    <option value="user_updates">User Updates</option>
                  </Form.Select>
                </Form.Group>
              </Col>
            </Row>

            <Form.Group>
              <Form.Label className="text-uppercase fw-bold text-muted mb-2" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>API Key (Web API Key)</Form.Label>
              <Form.Control 
                type="text"
                placeholder="Paste the Web API Key"
                className="rounded-3 py-3 px-4 bg-light border-light"
                value={editForm.apiKey}
                onChange={e => setEditForm({...editForm, apiKey: e.target.value})}
              />
            </Form.Group>

            <Form.Group>
              <Form.Label className="text-uppercase fw-bold text-muted mb-2" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Service Account JSON</Form.Label>
              <Form.Control 
                as="textarea"
                rows={4}
                placeholder="Paste the Service Account JSON contents" 
                className="rounded-3 py-3 px-4 bg-light border-light font-monospace small"
                value={editForm.serviceAccountJson}
                onChange={e => setEditForm({...editForm, serviceAccountJson: e.target.value})}
              />
            </Form.Group>

            <div className="d-flex justify-content-end gap-3 pt-2">
              <Button variant="link" className="text-decoration-none text-muted fw-bold" onClick={() => setShowEditModal(false)}>Cancel</Button>
              <Button variant="primary" type="submit" className="rounded-3 px-4 py-2 fw-bold shadow-sm">Save Changes</Button>
            </div>
          </Form>
        </Modal.Body>
      </Modal>
    </div>
  );
};
