
import React, { useEffect, useState } from 'react';
import { Alert, Badge, Card, Col, Row, Spinner, Table } from 'react-bootstrap';
import { apiFetch } from './api';

type Stats = {
  totalProjects: number;
  onlineWorkers: number;
  jobQueues: number;
};

// `jobs` is whatever `SELECT * FROM jobs` returns. Keep this loose.
type JobRow = Record<string, any>;

export const NewDashboard: React.FC = () => {
  const API_KEY = 'default-dev-key';

  const [stats, setStats] = useState<Stats>({
    totalProjects: 0,
    onlineWorkers: 0,
    jobQueues: 0,
  });
  const [jobs, setJobs] = useState<JobRow[]>([]);

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [lastUpdatedAt, setLastUpdatedAt] = useState<number | null>(null);

  const formatDate = (dateString?: any) => {
    if (!dateString) return '-';
    const date = new Date(dateString);
    if (Number.isNaN(date.getTime())) return '-';
    return date.toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  };

  const getCreatedAt = (job: JobRow) => {
    return job?.createdAt ?? job?.created_at ?? job?.created ?? job?.createdAtIso ?? null;
  };

  const statusBadgeVariant = (statusRaw: any): 'success' | 'danger' | 'warning' | 'primary' | 'secondary' | 'info' => {
    const s = String(statusRaw || '').toLowerCase();
    if (!s) return 'secondary';
    if (s.includes('completed') || s === 'done' || s.includes('success')) return 'success';
    if (s.includes('failed_permanent') || s.includes('failed')) return 'danger';
    if (s.includes('running') || s.includes('in_progress') || s.includes('processing')) return 'primary';
    if (s.includes('queued') || s.includes('pending') || s.includes('waiting')) return 'warning';
    return 'info';
  };

  const statusLabel = (job: JobRow) => String(job?.status ?? job?.state ?? '').trim();

  useEffect(() => {
    let cancelled = false;

    const fetchData = async (isInitial: boolean) => {
      if (cancelled) return;
      if (isInitial) setLoading(true);
      else setRefreshing(true);
      setError(null);

      try {
        const [statsRes, jobsRes] = await Promise.all([
          apiFetch('/api/stats', { headers: { 'x-api-key': API_KEY } }),
          apiFetch('/api/jobs', { headers: { 'x-api-key': API_KEY } }),
        ]);

        const [statsJson, jobsJson] = await Promise.all([
          statsRes.json().catch(() => ({})),
          jobsRes.json().catch(() => ([])),
        ]);

        if (!statsRes.ok) {
          const msg = String((statsJson as any)?.error || (statsJson as any)?.message || statsRes.statusText || 'Failed to load stats');
          if (statsRes.status === 401) {
            throw new Error(`Unauthorized loading /api/stats. Check API key. Expected x-api-key='${API_KEY}'. Server returned: ${msg}`);
          }
          throw new Error(msg);
        }

        if (!jobsRes.ok) {
          const msg = String((jobsJson as any)?.error || (jobsJson as any)?.message || jobsRes.statusText || 'Failed to load jobs');
          if (jobsRes.status === 401) {
            throw new Error(`Unauthorized loading /api/jobs. Check API key. Expected x-api-key='${API_KEY}'. Server returned: ${msg}`);
          }
          throw new Error(msg);
        }

        if (!cancelled) {
          setStats({
            totalProjects: Number((statsJson as any)?.totalProjects ?? 0),
            onlineWorkers: Number((statsJson as any)?.onlineWorkers ?? 0),
            jobQueues: Number((statsJson as any)?.jobQueues ?? 0),
          });

          setJobs(Array.isArray(jobsJson) ? (jobsJson as JobRow[]) : []);
          setLastUpdatedAt(Date.now());
        }
      } catch (e: any) {
        console.error('Failed to fetch dashboard data:', e);
        if (!cancelled) setError(String(e?.message || e || 'Failed to load dashboard data'));
      } finally {
        if (cancelled) return;
        if (isInitial) setLoading(false);
        else setRefreshing(false);
      }
    };

    fetchData(true);
    const interval = window.setInterval(() => fetchData(false), 5000);
    return () => {
      cancelled = true;
      window.clearInterval(interval);
    };
  }, []);

  return (
    <div className="p-4">
      <Card className="border-0 shadow-sm rounded-4 mb-3">
        <Card.Body className="p-4">
          <Row className="align-items-start">
            <Col>
              <div className="d-flex align-items-center gap-2">
                <i className="bi bi-speedometer2 fs-4 text-primary" />
                <div>
                  <div className="fw-bold text-dark fs-4">Dashboard</div>
                  <div className="text-muted small">
                    {lastUpdatedAt ? `Last updated: ${new Date(lastUpdatedAt).toLocaleTimeString()}` : 'Ready'}
                    {refreshing ? ' (refreshing)' : null}
                  </div>
                </div>
              </div>
            </Col>
          </Row>

          {error ? (
            <Alert variant="danger" className="mt-3 mb-0">
              <div className="fw-bold">Could not load dashboard data</div>
              <div className="small mt-1" style={{ whiteSpace: 'pre-wrap' }}>
                {error}
              </div>
            </Alert>
          ) : null}
        </Card.Body>
      </Card>

      <Row className="g-3">
        <Col xs={12} md={4}>
          <Card className="h-100 border-0 shadow-sm rounded-4">
            <Card.Body className="p-4">
              <div className="d-flex align-items-center gap-3">
                <div className="p-2 rounded-3 bg-primary-subtle">
                  <i className="bi bi-diagram-3 fs-4 text-primary" />
                </div>
                <div>
                  <div className="text-muted small fw-semibold">Total Projects</div>
                  {loading ? <Spinner animation="border" size="sm" /> : <div className="fs-2 fw-bold text-dark">{stats.totalProjects}</div>}
                </div>
              </div>
            </Card.Body>
          </Card>
        </Col>

        <Col xs={12} md={4}>
          <Card className="h-100 border-0 shadow-sm rounded-4">
            <Card.Body className="p-4">
              <div className="d-flex align-items-center gap-3">
                <div className="p-2 rounded-3 bg-success-subtle">
                  <i className="bi bi-people fs-4 text-success" />
                </div>
                <div>
                  <div className="text-muted small fw-semibold">Online Workers</div>
                  {loading ? <Spinner animation="border" size="sm" /> : <div className="fs-2 fw-bold text-dark">{stats.onlineWorkers}</div>}
                </div>
              </div>
            </Card.Body>
          </Card>
        </Col>

        <Col xs={12} md={4}>
          <Card className="h-100 border-0 shadow-sm rounded-4">
            <Card.Body className="p-4">
              <div className="d-flex align-items-center gap-3">
                <div className="p-2 rounded-3 bg-warning-subtle">
                  <i className="bi bi-list-check fs-4 text-warning" />
                </div>
                <div>
                  <div className="text-muted small fw-semibold">Job Queues</div>
                  {loading ? <Spinner animation="border" size="sm" /> : <div className="fs-2 fw-bold text-dark">{stats.jobQueues}</div>}
                </div>
              </div>
            </Card.Body>
          </Card>
        </Col>
      </Row>

      <Card className="border-0 shadow-sm rounded-4 mt-3">
        <Card.Body className="p-4">
          <div className="d-flex align-items-center justify-content-between mb-3">
            <div>
              <div className="fw-bold text-dark fs-5">Recent Jobs</div>
              <div className="text-muted small">Most recent 10 jobs from the `jobs` table</div>
            </div>
            {refreshing ? <Spinner animation="border" size="sm" /> : null}
          </div>

          {loading ? (
            <div className="d-flex justify-content-center py-4">
              <Spinner animation="border" role="status" />
            </div>
          ) : jobs.length ? (
            <Table striped hover responsive className="mb-0 align-middle">
              <thead>
                <tr>
                  <th style={{ width: '30%' }}>Job ID</th>
                  <th style={{ width: '20%' }}>Type</th>
                  <th style={{ width: '25%' }}>Status</th>
                  <th style={{ width: '25%' }}>Created</th>
                </tr>
              </thead>
              <tbody>
                {jobs.slice(0, 10).map((job: JobRow, i: number) => {
                  const id = String(job?.id ?? job?.job_id ?? job?.queue_job_id ?? `row-${i}`);
                  // `jobs` table uses `operation_type` in this repo; older UIs might use `type/queue`.
                  const type = String(job?.operation_type ?? job?.type ?? job?.queue ?? job?.job_type ?? '');
                  const status = statusLabel(job) || 'unknown';
                  const createdAt = getCreatedAt(job);

                  return (
                    <tr key={id}>
                      <td className="text-break">{id}</td>
                      <td>{type}</td>
                      <td>
                        <Badge bg={statusBadgeVariant(job?.status)} className="text-uppercase">
                          {status}
                        </Badge>
                      </td>
                      <td>{createdAt ? formatDate(createdAt) : '-'}</td>
                    </tr>
                  );
                })}
              </tbody>
            </Table>
          ) : (
            <Alert variant="light" className="mb-0">
              No jobs found. If you expect jobs to appear, confirm worker(s) are running and that the `jobs` table is being written.
            </Alert>
          )}
        </Card.Body>
      </Card>

    </div>
  );
};
