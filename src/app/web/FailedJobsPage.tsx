import React, { useState, useEffect } from 'react';
import { Table, Badge, Card, Spinner, Button, Modal } from 'react-bootstrap';
import { apiFetch } from './api';

export const FailedJobsPage: React.FC = () => {
  const [jobs, setJobs] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [selectedJob, setSelectedJob] = useState<any>(null);

  const fetchFailedJobs = async () => {
    try {
      const res = await apiFetch('/api/failed-jobs', {
        headers: { 'x-api-key': process.env.REACT_APP_API_KEY || '' }
      });
      const data = await res.json();
      setJobs(data);
    } catch (e) {
      console.error('Failed to fetch failed jobs', e);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchFailedJobs();
    const interval = setInterval(fetchFailedJobs, 10000);
    return () => clearInterval(interval);
  }, []);

  const handleRetry = async (id: string) => {
    if (!confirm('Are you sure you want to retry this job?')) return;
    try {
      const res = await apiFetch(`/api/failed-jobs/${id}/retry`, {
        method: 'POST',
        headers: { 'x-api-key': process.env.REACT_APP_API_KEY || '' }
      });
      if (res.ok) {
        alert('Job queued for retry');
        fetchFailedJobs();
      }
    } catch (e: any) {
      alert(`Retry failed: ${e.message}`);
    }
  };

  const handleDiscard = async (id: string) => {
    if (!confirm('Are you sure you want to discard this job?')) return;
    try {
      const res = await apiFetch(`/api/failed-jobs/${id}`, {
        method: 'DELETE',
        headers: { 'x-api-key': process.env.REACT_APP_API_KEY || '' }
      });
      if (res.ok) {
        alert('Job discarded');
        fetchFailedJobs();
      }
    } catch (e: any) {
      alert(`Discard failed: ${e.message}`);
    }
  };

  if (loading) return (
    <div className="d-flex align-items-center justify-content-center vh-100">
      <Spinner animation="border" variant="primary" />
    </div>
  );

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      <header className="mb-5">
        <h2 className="display-6 fw-bold text-dark mb-1">Failed Jobs (DLQ)</h2>
        <p className="text-muted fw-medium mb-0">Review and investigate permanently failed operations</p>
      </header>

      <Card className="border-0 shadow-sm rounded-4 overflow-hidden">
        <Table hover responsive className="mb-0 align-middle">
          <thead className="bg-light">
            <tr>
                <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Job ID</th>
                <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Type</th>
                <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Reason</th>
                <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Error Message</th>
                <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Mode</th>
                <th className="px-4 py-3 text-uppercase fw-bold text-muted border-0 text-end" style={{ fontSize: '0.65rem', letterSpacing: '0.05rem' }}>Actions</th>
              </tr>
          </thead>
          <tbody className="border-top-0">
            {jobs.map((job) => (
              <tr key={job.id}>
                <td className="px-4 py-3 fw-bold small text-muted">{job.id}</td>
                <td className="px-4 py-3">
                  <Badge bg="secondary" className="text-uppercase" style={{ fontSize: '0.6rem' }}>{job.operation_type}</Badge>
                </td>
                <td className="px-4 py-3">
                  <Badge bg={job.failure_reason === 'api_error' ? 'danger' : 'warning'} style={{ fontSize: '0.6rem' }}>{job.failure_reason}</Badge>
                </td>
                <td className="px-4 py-3 small text-danger fw-medium" style={{ maxWidth: '400px' }}>
                  {job.error || 'Unknown Error'}
                </td>
                <td className="px-4 py-3">
                  <Badge bg="info" style={{ fontSize: '0.6rem' }}>{job.execution_mode}</Badge>
                </td>
                <td className="px-4 py-3 text-end">
                  <div className="d-flex justify-content-end gap-2">
                    <Button variant="outline-primary" size="sm" onClick={() => setSelectedJob(job)}>Inspect</Button>
                    <Button variant="outline-success" size="sm" onClick={() => handleRetry(job.id)}>Retry</Button>
                    <Button variant="outline-danger" size="sm" onClick={() => handleDiscard(job.id)}>Discard</Button>
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </Table>
        {jobs.length === 0 && (
          <div className="py-5 text-center">
            <p className="text-muted italic fw-medium mb-0">No failed jobs found in the Dead Letter Queue.</p>
          </div>
        )}
      </Card>

      {/* Inspect Payload Modal */}
      <Modal show={!!selectedJob} onHide={() => setSelectedJob(null)} centered size="lg" className="rounded-4">
        <Modal.Header closeButton className="border-0 px-4 pt-4">
          <Modal.Title className="h5 fw-black">Job Payload Inspection</Modal.Title>
        </Modal.Header>
        <Modal.Body className="p-4">
          <p className="text-muted small mb-3">Job ID: <span className="fw-bold">{selectedJob?.id}</span></p>
          <pre className="bg-dark text-success p-4 rounded-3 small overflow-auto" style={{ maxHeight: '400px' }}>
            {JSON.stringify(selectedJob?.payload, null, 2)}
          </pre>
        </Modal.Body>
        <Modal.Footer className="border-0 p-4">
          <Button variant="secondary" onClick={() => setSelectedJob(null)}>Close</Button>
        </Modal.Footer>
      </Modal>
    </div>
  );
};
