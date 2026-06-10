import React, { useState, useEffect } from 'react';
import { Table, Button, Badge, Card, Spinner, Modal } from 'react-bootstrap';
import { apiFetch } from './api';

export const AccountsPage: React.FC = () => {
  const [graphAccounts, setGraphAccounts] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  // Graph Device Code Modal State
  const [showGraphModal, setShowGraphModal] = useState(false);
  const [deviceCode, setDeviceCode] = useState('');
  const [userCode, setUserCode] = useState('');
  const [verificationUrl, setVerificationUrl] = useState('');
  const [status, setStatus] = useState('');
  const [isPolling, setIsPolling] = useState(false);

  const fetchAccounts = async () => {
    try {
      const res = await apiFetch('/api/graph/accounts/status', {
        headers: { 'x-api-key': 'default-dev-key' }
      });
      const data = await res.json();
      if (data.ok) {
        setGraphAccounts(data.accounts || []);
      }
    } catch (e) {
      console.error('Failed to fetch graph accounts', e);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchAccounts();
  }, []);

  const startDeviceCodeAuth = async () => {
    setStatus('Starting...');
    try {
      const res = await apiFetch('/api/graph/accounts/device-code/start', { 
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' }
      });
      const data = await res.json();
      
      if (data.ok) {
        setDeviceCode(data.deviceCode);
        setUserCode(data.userCode);
        setVerificationUrl(data.verificationUri);
        setStatus('Pending authorization...');
        setIsPolling(true);
      } else {
        setStatus('Error: ' + data.error);
      }
    } catch (err) {
      setStatus('Failed to start device code flow.');
    }
  };

  useEffect(() => {
    if (!isPolling || !deviceCode) return;

    const interval = setInterval(async () => {
      try {
        const res = await apiFetch('/api/graph/accounts/device-code/poll', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
          body: JSON.stringify({ deviceCode })
        });
        const data = await res.json();

        if (data.ok) {
          clearInterval(interval);
          setIsPolling(false);
          setStatus('Microsoft Account connected successfully!');
          fetchAccounts();
          setTimeout(() => {
            setShowGraphModal(false);
            setUserCode('');
            setDeviceCode('');
          }, 2000);
        } else if (!data.pending) {
          clearInterval(interval);
          setIsPolling(false);
          setStatus('Error: ' + (data.error || 'Authorization failed'));
        }
      } catch (err) {
        // keep polling
      }
    }, 5000);

    return () => clearInterval(interval);
  }, [isPolling, deviceCode]);

  const handleDeleteAccount = async (id: string) => {
    if (!confirm('Remove this Graph account?')) return;
    try {
      const res = await apiFetch(`/api/graph/accounts/${id}`, {
        method: 'DELETE',
        headers: { 'x-api-key': 'default-dev-key' }
      });
      if (res.ok) fetchAccounts();
    } catch (e) {
      console.error(e);
    }
  };

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      <header className="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-5">
        <div>
          <h2 className="display-6 fw-bold text-dark mb-1">Graph Accounts</h2>
          <p className="text-muted fw-medium mb-0">Manage connected Microsoft Graph accounts for sending</p>
        </div>
        <div className="d-flex align-items-center gap-3">
          <Button 
            variant="primary" 
            onClick={() => {
              setUserCode('');
              setDeviceCode('');
              setStatus('');
              setIsPolling(false);
              setShowGraphModal(true);
            }}
            className="rounded-3 px-3 py-2 fw-bold small text-uppercase shadow-sm"
          >
            <i className="bi bi-microsoft me-1"></i> Add Account with Code
          </Button>
        </div>
      </header>

      <Card className="border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <Table hover responsive className="mb-0 align-middle">
          <thead className="bg-light">
            <tr>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0">Email</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0 text-center">Status</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0 text-end">Actions</th>
            </tr>
          </thead>
          <tbody className="border-top-0">
            {loading ? (
              <tr>
                <td colSpan={3} className="text-center py-5">
                  <Spinner animation="border" variant="primary" />
                </td>
              </tr>
            ) : graphAccounts.length === 0 ? (
              <tr>
                <td colSpan={3} className="text-center py-5 text-muted fw-medium">
                  No Graph accounts connected
                </td>
              </tr>
            ) : (
              graphAccounts.map((acc: any) => (
                <tr key={acc.id}>
                  <td className="px-4 py-3 fw-bold">{acc.email}</td>
                  <td className="px-4 py-3 text-center">
                    <Badge bg={acc.status === 'active' ? 'success' : 'danger'} pill className="px-3 py-2 text-uppercase" style={{ fontSize: '0.65rem' }}>
                      {acc.status}
                    </Badge>
                  </td>
                  <td className="px-4 py-3 text-end">
                    <Button variant="outline-danger" size="sm" onClick={() => handleDeleteAccount(acc.id)}>
                      <i className="bi bi-trash3"></i>
                    </Button>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </Table>
      </Card>

      {/* Graph Device Auth Modal */}
      <Modal show={showGraphModal} onHide={() => { setShowGraphModal(false); setIsPolling(false); }} centered backdrop="static">
        <Modal.Header closeButton className="border-0 pb-0">
          <Modal.Title className="fw-bold"><i className="bi bi-microsoft text-primary me-2"></i> Connect Microsoft Account</Modal.Title>
        </Modal.Header>
        <Modal.Body className="p-4 text-center">
          {!userCode ? (
            <>
              <p className="text-muted mb-4">Authorize this application to send emails using Microsoft Graph. This uses the secure device code flow.</p>
              <Button variant="primary" size="lg" onClick={startDeviceCodeAuth} disabled={status === 'Starting...'}>
                {status === 'Starting...' ? <Spinner size="sm" animation="border" className="me-2" /> : null}
                Generate Auth Code
              </Button>
            </>
          ) : (
            <div className="auth-instructions">
              <div className="mb-4">
                <span className="d-block text-muted mb-2 fw-bold text-uppercase" style={{ fontSize: '0.75rem', letterSpacing: '0.05rem' }}>Step 1: Open Link</span>
                <a href={verificationUrl} target="_blank" rel="noreferrer" className="btn btn-outline-dark fw-bold px-4 py-2 rounded-3">
                  {verificationUrl} <i className="bi bi-box-arrow-up-right ms-1"></i>
                </a>
              </div>
              
              <div className="mb-4">
                <span className="d-block text-muted mb-2 fw-bold text-uppercase" style={{ fontSize: '0.75rem', letterSpacing: '0.05rem' }}>Step 2: Enter Code</span>
                <div className="display-4 fw-black letter-spacing-lg text-primary bg-light py-3 rounded-4 border">
                  {userCode}
                </div>
              </div>
              
              <div className={`alert ${status.includes('Error') ? 'alert-danger' : status.includes('success') ? 'alert-success' : 'alert-primary'} d-flex align-items-center justify-content-center gap-2 mb-0 border-0 rounded-3`}>
                {isPolling && <Spinner animation="border" size="sm" />}
                <span className="fw-medium">{status}</span>
              </div>
            </div>
          )}
        </Modal.Body>
      </Modal>
    </div>
  );
};