import React, { useState, useEffect } from 'react';
import { Row, Col, Card, Button, Form, Spinner, ListGroup } from 'react-bootstrap';
import { apiFetch } from './api';

export const OperationsPage: React.FC = () => {
  const [accounts, setAccounts] = useState<any[]>([]);
  const [uploading, setUploading] = useState(false);
  const [loading, setLoading] = useState(true);
  const [logs, setLogs] = useState<string[]>([]);

  const fetchAccounts = async () => {
    try {
      const response = await apiFetch('/api/accounts', {
        headers: { 'x-api-key': 'default-dev-key' }
      });
      const data = await response.json();
      setAccounts(data);
    } catch (e: any) {
      addLog(`[ERROR] Failed to fetch accounts: ${e.message}`);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { fetchAccounts(); }, []);

  const addLog = (message: string) => {
    const timestamp = new Date().toLocaleTimeString();
    setLogs(prev => [`[${timestamp}] ${message}`, ...prev].slice(0, 50));
  };

  const triggerAction = async (accountId: string, actionType: string) => {
    addLog(`[${accountId}] Queuing ${actionType}...`);
    try {
      const response = await apiFetch(`/api/accounts/${accountId}/${actionType}`, {
        method: 'POST',
        headers: { 'x-api-key': 'default-dev-key' }
      });
      const data = await response.json();
      addLog(`[${accountId}] Job successfully queued with ID: ${data.jobId}`);
    } catch (e: any) {
      addLog(`[${accountId}] Error: ${e.message}`);
    }
  };

  const handleFileUpload = async (e: React.ChangeEvent<HTMLInputElement>) => {
    if (!e.target.files?.[0]) return;
    setUploading(true);
    const formData = new FormData();
    formData.append('file', e.target.files[0]);

    try {
      const res = await apiFetch('/api/upload', {
        method: 'POST',
        headers: { 'x-api-key': 'default-dev-key' },
        body: formData
      });
      const data = await res.json();
      addLog(`[UPLOAD] ${data.message || data.error}`);
    } catch (e: any) {
      addLog(`[UPLOAD ERROR] ${e.message}`);
    } finally {
      setUploading(false);
    }
  };

  if (loading) return (
    <div className="d-flex align-items-center justify-content-center vh-100">
      <Spinner animation="border" variant="primary" />
    </div>
  );

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      <header className="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-5">
        <div>
          <h2 className="display-6 fw-bold text-dark mb-1">Bulk Operations</h2>
          <p className="text-muted fw-medium mb-0">Orchestrate massive automation tasks across the fleet</p>
        </div>
        <Card className="border-0 shadow-sm rounded-4 overflow-hidden bg-white">
          <Card.Body className="p-3 d-flex align-items-center gap-3">
            <div className="flex-shrink-0">
              <p className="text-uppercase fw-bold text-muted mb-1" style={{ fontSize: '0.6rem', letterSpacing: '0.05rem' }}>Global Data Import</p>
              <Form.Control 
                type="file" 
                size="sm"
                onChange={handleFileUpload} 
                className="bg-light border-0 shadow-none small"
                accept=".csv,.json"
                disabled={uploading}
              />
            </div>
            {uploading && <Spinner animation="grow" size="sm" variant="primary" />}
          </Card.Body>
        </Card>
      </header>

      <Row className="g-4">
        {/* Operation Control Panels */}
        <Col lg={7}>
          <Row className="g-4">
            {accounts.map(acc => (
              <Col xs={12} key={acc.id}>
                <Card className="border-0 shadow-sm rounded-4 overflow-hidden group hover-shadow transition-all">
                  <Card.Header className="bg-light border-0 py-3 px-4 d-flex align-items-center justify-content-between">
                    <div>
                      <h3 className="h6 fw-black text-dark mb-0 truncate" style={{ maxWidth: '250px' }}>{acc.email}</h3>
                      <p className="text-uppercase fw-bold text-muted mb-0" style={{ fontSize: '0.6rem' }}>{acc.projects.length} Active Workers</p>
                    </div>
                    <div className="bg-success rounded-circle" style={{ width: '8px', height: '8px' }}></div>
                  </Card.Header>
                  <Card.Body className="p-4">
                    <Row className="g-3">
                      {[
                        { type: 'sync', label: 'Sync Users', color: 'primary', icon: 'bi-arrow-repeat' },
                        { type: 'reset-emails', label: 'Password Reset', color: 'info', icon: 'bi-envelope-fill' },
                        { type: 'verify-emails', label: 'Verify Batch', color: 'success', icon: 'bi-check-circle-fill' },
                        { type: 'delete-users', label: 'Flush Users', color: 'danger', icon: 'bi-trash3-fill' },
                      ].map((op) => (
                        <Col sm={6} key={op.type}>
                          <Button
                            variant="light"
                            onClick={() => triggerAction(acc.id, op.type)}
                            className="w-100 h-100 text-start p-3 rounded-3 border-light hover-bg-white hover-shadow-sm transition-all d-flex align-items-center gap-3"
                          >
                            <div className={`rounded-circle bg-${op.color} bg-opacity-10 d-flex align-items-center justify-content-center text-${op.color}`} style={{ width: '42px', height: '42px' }}>
                              <i className={`bi ${op.icon} fs-5`}></i>
                            </div>
                            <div>
                              <p className="text-uppercase fw-black text-dark mb-0 small" style={{ letterSpacing: '0.02rem' }}>{op.label}</p>
                              <p className="text-uppercase fw-bold text-muted mb-0" style={{ fontSize: '0.6rem' }}>Trigger Job</p>
                            </div>
                          </Button>
                        </Col>
                      ))}
                    </Row>
                  </Card.Body>
                </Card>
              </Col>
            ))}
          </Row>
        </Col>

        {/* Live Logs Console */}
        <Col lg={5}>
          <Card className="bg-dark border-0 shadow-lg rounded-4 overflow-hidden h-100 d-flex flex-column" style={{ minHeight: '500px' }}>
            <Card.Header className="bg-dark border-bottom border-secondary border-opacity-25 py-3 px-4 d-flex align-items-center justify-content-between">
              <div className="d-flex align-items-center gap-2">
                <div className="bg-primary rounded-circle animate-pulse" style={{ width: '8px', height: '8px' }}></div>
                <h4 className="h6 fw-bold text-secondary text-uppercase mb-0" style={{ letterSpacing: '0.05rem' }}>Orchestrator Terminal</h4>
              </div>
              <Button variant="link" size="sm" onClick={() => setLogs([])} className="text-decoration-none text-muted fw-bold small p-0 hover-text-white">CLEAR</Button>
            </Card.Header>
            <Card.Body className="p-4 overflow-auto font-monospace custom-scrollbar" style={{ fontSize: '0.75rem' }}>
              {logs.map((log, i) => (
                <div key={i} className="mb-2 text-light opacity-75 border-start border-secondary border-opacity-50 ps-3 animate-in fade-in slide-in-from-left-2">
                  <span className="text-muted fw-bold me-2">{log.split(']')[0]}]</span>
                  <span className={log.includes('[ERROR]') ? 'text-danger' : log.includes('[UPLOAD]') ? 'text-info' : 'text-light'}>
                    {log.split(']')[1]}
                  </span>
                </div>
              ))}
              {logs.length === 0 && (
                <div className="h-100 d-flex flex-column align-items-center justify-content-center text-muted opacity-25 py-5">
                  <i className="bi bi-terminal fs-1 mb-2"></i>
                  <p className="mb-0 italic">Awaiting system triggers...</p>
                  <p className="text-uppercase fw-bold mt-1" style={{ fontSize: '0.6rem' }}>Ready to process global stream</p>
                </div>
              )}
            </Card.Body>
          </Card>
        </Col>
      </Row>
    </div>
  );
};
