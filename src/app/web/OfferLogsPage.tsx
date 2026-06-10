import React, { useEffect, useState } from 'react';
import { Card, Spinner, Table } from 'react-bootstrap';
import { EImpactNav } from './EImpactNav';
import { apiFetch } from './api';

export const OfferLogsPage: React.FC<{ embedded?: boolean }> = ({ embedded }) => {
  const [logs, setLogs] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  const fetchLogs = async () => {
    setLoading(true);
    try {
      const res = await apiFetch('/api/offers/logs', { headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json();
      setLogs(Array.isArray(data) ? data : []);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchLogs();
  }, []);

  if (loading) {
    return (
      <div className="d-flex align-items-center justify-content-center vh-100">
        <Spinner animation="border" />
      </div>
    );
  }

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      {!embedded && <EImpactNav />}
      <Card className="border-0 shadow-sm rounded-4 overflow-hidden">
        <Card.Header className="bg-white border-0 d-flex align-items-center justify-content-between">
          <div className="fw-bold">Offer Logs</div>
          <button className="btn btn-outline-secondary btn-sm fw-bold" onClick={fetchLogs}>
            Refresh
          </button>
        </Card.Header>
        <Table hover responsive className="mb-0 align-middle">
          <thead className="bg-light">
            <tr>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Time</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Operation</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Ref</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Sponsor</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Result</th>
              <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Error</th>
            </tr>
          </thead>
          <tbody className="border-top-0">
            {logs.map((l) => (
              <tr key={l.id}>
                <td className="px-4 py-3 small text-muted">{l.timestamp ? new Date(l.timestamp).toLocaleString() : '-'}</td>
                <td className="px-4 py-3 small">{l.operation}</td>
                <td className="px-4 py-3 small text-muted font-monospace">{l.email || '-'}</td>
                <td className="px-4 py-3 small text-muted font-monospace">{l.project_id || '-'}</td>
                <td className="px-4 py-3">
                  <span className={`badge ${l.result === 'success' ? 'bg-success' : l.result === 'failed' ? 'bg-danger' : 'bg-secondary'}`}>
                    {l.result || '-'}
                  </span>
                </td>
                <td className="px-4 py-3 small text-muted text-break">{l.error || '-'}</td>
              </tr>
            ))}
          </tbody>
        </Table>
        {logs.length === 0 && (
          <div className="py-5 text-center">
            <p className="text-muted italic fw-medium mb-0">No logs yet.</p>
          </div>
        )}
      </Card>
    </div>
  );
};
