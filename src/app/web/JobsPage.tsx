
import React, { useState, useEffect } from 'react';
import { Card, Row, Col, Button, Badge, Form, Table, InputGroup, ProgressBar, Modal } from 'react-bootstrap';
import { io } from 'socket.io-client';
import { apiFetch } from './api';

export const JobsPage: React.FC = () => {
  const [activeTab, setActiveTab] = useState<'project' | 'settings' | 'full-list'>('project');
  const [projects, setProjects] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [emailStats, setEmailStats] = useState({ today: 0, yesterday: 0, this_month: 0, last_month: 0 });
  const [jobStats, setJobStats] = useState<any[]>([]);
  
  // Settings State
  const [settings, setSettings] = useState({
    importMaxProjects: 8,
    importMaxPython: 10,
    useGoWorker: true,
    goTimeout: 600,
    goChunkSize: 1000,
    emailSpeed: 5000,
    maxQueueWorkers: 10,
    deleteBatchSize: 20,
    resetBatchSize: 50
  });

  // Project Details Modal State
  const [showDetails, setShowDetails] = useState(false);
  const [selectedProject, setSelectedProject] = useState<any>(null);
  const [projectJobs, setProjectJobs] = useState<any[]>([]);

  useEffect(() => {
    fetchData();
    
    // Connect WebSocket
    const socket = io();
    socket.on('job-status', (data) => {
       console.log('Job Update:', data);
       // We can just trigger a re-fetch of data to keep it simple,
       // or we could optimistically update the state.
       // For a dashboard, a quick refetch on status change is fine.
       if (data.status === 'completed' || data.status === 'failed' || data.status === 'failed_permanent') {
           fetchData();
           if (showDetails && selectedProject) {
               openDetails(selectedProject);
           }
       }
    });

    return () => {
        socket.disconnect();
    };
  }, []);

  const fetchData = async () => {
    try {
      const [accRes, statsRes, jobsRes] = await Promise.all([
        apiFetch('/api/accounts', { headers: { 'x-api-key': 'default-dev-key' } }),
        apiFetch('/api/stats/emails', { headers: { 'x-api-key': 'default-dev-key' } }),
        apiFetch('/api/stats/jobs', { headers: { 'x-api-key': 'default-dev-key' } })
      ]);

      const accData = await accRes.json();
      const statsData = await statsRes.json();
      const jobsData = await jobsRes.json(); // Array of { google_account_id, total, done, running, pending }

      setEmailStats(statsData);
      setJobStats(jobsData);
      
      // Flatten projects from accounts and merge with job stats
      const allProjects = accData.flatMap((acc: any) => {
        // Find stats for this account
        const accountStats = jobsData.find((j: any) => j.google_account_id === acc.id) || { done: 0, running: 0, pending: 0, total: 0 };
        
        return (acc.projects || []).map((p: any) => ({
          ...p,
          accountName: acc.email,
          accountId: acc.id,
          // Distribute account-level stats to projects? 
          // Or just show account stats on each project card for now since we grouped by account in DB
          jobStats: accountStats
        }));
      });
      setProjects(allProjects);
    } catch (e) {
      console.error(e);
    } finally {
      setLoading(false);
    }
  };

  const openDetails = async (project: any) => {
    setSelectedProject(project);
    setShowDetails(true);
    setProjectJobs([]); // Clear previous
    
    // Fetch jobs for this account (since our DB structure links jobs to account mostly)
    // If we had project_id in jobs table populated, we could filter by that.
    // For now, fetch account jobs.
    try {
        const res = await apiFetch(`/api/accounts/${project.accountId}/jobs`, { headers: { 'x-api-key': 'default-dev-key' } });
        const data = await res.json();
        setProjectJobs(data);
    } catch (e) {
        console.error('Failed to load project jobs', e);
    }
  };

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700 pb-5">
      {/* Top Stats Bar */}
      <div className="bg-dark text-white p-4 rounded-4 shadow-sm mb-4">
        <Row className="text-center divide-x divide-white divide-opacity-10">
          <Col>
            <p className="text-uppercase fw-bold text-muted mb-1" style={{ fontSize: '0.7rem' }}>Today</p>
            <h3 className="fw-black mb-0">{emailStats.today} <span className="fs-6 fw-normal text-muted">emails</span></h3>
          </Col>
          <Col className="border-start border-secondary border-opacity-25">
            <p className="text-uppercase fw-bold text-muted mb-1" style={{ fontSize: '0.7rem' }}>Yesterday</p>
            <h3 className="fw-black mb-0">{emailStats.yesterday} <span className="fs-6 fw-normal text-muted">emails</span></h3>
          </Col>
          <Col className="border-start border-secondary border-opacity-25">
            <p className="text-uppercase fw-bold text-muted mb-1" style={{ fontSize: '0.7rem' }}>This Month</p>
            <h3 className="fw-black mb-0">{emailStats.this_month} <span className="fs-6 fw-normal text-muted">emails</span></h3>
          </Col>
          <Col className="border-start border-secondary border-opacity-25">
            <p className="text-uppercase fw-bold text-muted mb-1" style={{ fontSize: '0.7rem' }}>Last Month</p>
            <h3 className="fw-black mb-0">{emailStats.last_month} <span className="fs-6 fw-normal text-muted">emails</span></h3>
          </Col>
        </Row>
        <div className="border-top border-secondary border-opacity-25 mt-3 pt-3 d-flex justify-content-between text-muted small font-monospace">
          <span>Sum of list (total sent): {parseInt(String(emailStats.today)) + parseInt(String(emailStats.yesterday)) + parseInt(String(emailStats.this_month))} emails -- TODAY = sent today; list = total sent by these jobs.</span>
          <span>Real speed (this min): 0 emails/min (updated {new Date().toLocaleTimeString()})</span>
        </div>
      </div>

      {/* Main Controls */}
      <div className="bg-dark p-2 rounded-top-4 d-flex align-items-center justify-content-between mb-0">
        <div className="d-flex align-items-center px-3">
          <h5 className="fw-bold text-white mb-0 me-3"><i className="bi bi-layers-half me-2"></i>View by project</h5>
          <Badge bg="success" className="me-2 text-uppercase" style={{ fontSize: '0.6rem' }}>Go: OK</Badge>
          <Badge bg="success" className="text-uppercase" style={{ fontSize: '0.6rem' }}>Queue: OK</Badge>
        </div>
        <div className="d-flex gap-2 p-2">
          <Button variant="outline-light" size="sm" className="fw-bold"><i className="bi bi-lightning-charge me-1"></i> Check / Start workers</Button>
          <Button variant="outline-light" size="sm" className="fw-bold" onClick={fetchData}><i className="bi bi-arrow-clockwise me-1"></i> Refresh</Button>
          <Button variant="primary" size="sm" className="fw-bold" style={{ backgroundColor: '#6f42c1', borderColor: '#6f42c1' }}>Send Password Resets</Button>
          <Button variant={activeTab === 'settings' ? 'light' : 'outline-secondary'} size="sm" className="fw-bold" onClick={() => setActiveTab(activeTab === 'settings' ? 'project' : 'settings')}><i className="bi bi-gear-fill me-1"></i> Settings</Button>
          <Button variant="outline-secondary" size="sm" className="fw-bold"><i className="bi bi-list-ul me-1"></i> Full list</Button>
          <Button variant="outline-danger" size="sm" className="fw-bold"><i className="bi bi-trash3 me-1"></i> Delete all jobs</Button>
        </div>
      </div>

      {/* Content Area */}
      <div className="bg-light border border-top-0 rounded-bottom-4 p-4 shadow-sm" style={{ minHeight: '600px' }}>
        
        {/* Project View Tab */}
        {activeTab === 'project' && (
          <div>
            <div className="text-muted small mb-4">
              <i className="bi bi-info-circle me-1"></i>
              Running = in progress. Running 0 = pending. Auto start every minute, or immediately. Full list → Start all pending, or Details → start. Go: OK / Queue: OK = workers active. If a job stays stuck: Details or Check / Start workers.
            </div>

            {projects.length === 0 ? (
               <div className="text-center py-5 text-muted">No projects found.</div>
            ) : (
              <div className="d-flex flex-column gap-3">
                {projects.map((p, idx) => (
                  <Card key={idx} className="bg-dark text-white border-0 shadow-sm">
                    <Card.Body className="d-flex justify-content-between align-items-center">
                      <div>
                        <h5 className="fw-bold mb-2">{p.project_id} <span className="text-muted fs-6 ms-2">({p.accountName})</span></h5>
                        <div className="d-flex gap-2 mb-2">
                          <Badge bg="success" className="rounded-pill px-3">Done {p.jobStats.done}</Badge>
                          <Badge bg="primary" className="rounded-pill px-3">Running {p.jobStats.running}</Badge>
                          <Badge bg="secondary" className="rounded-pill px-3">Pending {p.jobStats.pending}</Badge>
                        </div>
                        <div className="small text-muted font-monospace">
                          Remaining: {p.jobStats.pending} <span className="mx-2">|</span> This min: 0 <span className="mx-2">|</span> Tenants: {p.jobStats.total}
                        </div>
                      </div>
                      <Button variant="outline-light" className="px-4 fw-bold rounded-pill" onClick={() => openDetails(p)}>
                        <i className="bi bi-eye me-2"></i> Details
                      </Button>
                    </Card.Body>
                  </Card>
                ))}
              </div>
            )}
          </div>
        )}

        {/* Settings Tab */}
        {activeTab === 'settings' && (
          <div className="animate-in fade-in">
            {/* Import Users Settings */}
            <Card className="border-0 shadow-sm mb-4">
              <Card.Header className="bg-white fw-bold py-3 border-bottom"><i className="bi bi-cloud-upload me-2 text-primary"></i> Import Users From Campaigns</Card.Header>
              <Card.Body>
                <p className="text-muted small mb-4">When importing emails from a campaign, how many projects and processes run at once.</p>
                <Row className="g-4">
                  <Col md={6}>
                    <Form.Group>
                      <Form.Label className="fw-bold small">Max projects to import at the same time</Form.Label>
                      <Form.Control type="number" value={settings.importMaxProjects} onChange={e => setSettings({...settings, importMaxProjects: parseInt(e.target.value)})} />
                      <Form.Text className="text-muted small">Higher = faster import if the server can handle it.</Form.Text>
                    </Form.Group>
                  </Col>
                  <Col md={6}>
                    <Form.Group>
                      <Form.Label className="fw-bold small">Max parallel Python processes per project</Form.Label>
                      <Form.Control type="number" value={settings.importMaxPython} onChange={e => setSettings({...settings, importMaxPython: parseInt(e.target.value)})} />
                      <Form.Text className="text-muted small">1-16.</Form.Text>
                    </Form.Group>
                  </Col>
                  <Col md={6}>
                    <Form.Group>
                      <Form.Label className="fw-bold small">Import Go chunk size (emails per request)</Form.Label>
                      <Form.Control type="number" value={settings.goChunkSize} onChange={e => setSettings({...settings, goChunkSize: parseInt(e.target.value)})} />
                    </Form.Group>
                  </Col>
                  <Col md={6}>
                    <Form.Group>
                      <Form.Label className="fw-bold small">Import Go worker timeout (seconds)</Form.Label>
                      <Form.Control type="number" value={settings.goTimeout} onChange={e => setSettings({...settings, goTimeout: parseInt(e.target.value)})} />
                    </Form.Group>
                  </Col>
                  <Col md={12}>
                    <Form.Check 
                      type="checkbox" 
                      label="Use Go worker for import" 
                      className="fw-bold text-primary"
                      checked={settings.useGoWorker} 
                      onChange={e => setSettings({...settings, useGoWorker: e.target.checked})} 
                    />
                  </Col>
                </Row>
              </Card.Body>
            </Card>

            {/* Bulk Sending Settings */}
            <Card className="border-0 shadow-sm mb-4">
              <Card.Header className="bg-white fw-bold py-3 border-bottom"><i className="bi bi-send me-2 text-primary"></i> Bulk Delete & Password Reset Sending</Card.Header>
              <Card.Body>
                <p className="text-muted small mb-4">Batch sizes and sending speed to avoid hitting provider limits.</p>
                <Row className="g-4">
                  <Col md={6}>
                    <Form.Group>
                      <Form.Label className="fw-bold small">Speed - Emails per minute (all jobs)</Form.Label>
                      <Form.Control type="number" value={settings.emailSpeed} onChange={e => setSettings({...settings, emailSpeed: parseInt(e.target.value)})} />
                      <Form.Text className="text-muted small">0 = no limit (max speed). Or set a number to cap the rate (e.g. 2000).</Form.Text>
                    </Form.Group>
                  </Col>
                  <Col md={6}>
                    <Form.Group>
                      <Form.Label className="fw-bold small">Max queue workers per project</Form.Label>
                      <Form.Control type="number" value={settings.maxQueueWorkers} onChange={e => setSettings({...settings, maxQueueWorkers: parseInt(e.target.value)})} />
                      <Form.Text className="text-muted small">2 = up to 2 jobs run at the same time per project.</Form.Text>
                    </Form.Group>
                  </Col>
                  <Col md={6}>
                    <Form.Group>
                      <Form.Label className="fw-bold small">Bulk delete batch size</Form.Label>
                      <Form.Control type="number" value={settings.deleteBatchSize} onChange={e => setSettings({...settings, deleteBatchSize: parseInt(e.target.value)})} />
                      <Form.Text className="text-muted small">Lower = less pressure on the API.</Form.Text>
                    </Form.Group>
                  </Col>
                  <Col md={6}>
                    <Form.Group>
                      <Form.Label className="fw-bold small">Password reset batch size</Form.Label>
                      <Form.Control type="number" value={settings.resetBatchSize} onChange={e => setSettings({...settings, resetBatchSize: parseInt(e.target.value)})} />
                      <Form.Text className="text-muted small">Emails per batch sent to the worker.</Form.Text>
                    </Form.Group>
                  </Col>
                </Row>
              </Card.Body>
            </Card>
          </div>
        )}
      </div>

      {/* Details Modal */}
      <Modal show={showDetails} onHide={() => setShowDetails(false)} size="xl" centered>
        <Modal.Header closeButton className="bg-dark text-white border-0">
          <Modal.Title className="fw-bold"><i className="bi bi-folder2-open me-2"></i> Details - {selectedProject?.project_id}</Modal.Title>
        </Modal.Header>
        <Modal.Body className="bg-dark p-0">
          <Table variant="dark" hover responsive className="mb-0 align-middle text-center">
            <thead>
              <tr className="text-muted small text-uppercase" style={{ fontSize: '0.7rem' }}>
                <th className="py-3">#</th>
                <th className="py-3 text-start">Operation</th>
                <th className="py-3">Stats</th>
                <th className="py-3" style={{ width: '200px' }}>Progress</th>
                <th className="py-3">Status</th>
                <th className="py-3">Action</th>
              </tr>
            </thead>
            <tbody>
              {projectJobs.length === 0 ? (
                 <tr><td colSpan={6} className="text-center text-muted py-4">No jobs found for this project.</td></tr>
              ) : (
                projectJobs.map((job, i) => (
                <tr key={job.id || i} style={{ borderBottomColor: '#333' }}>
                  <td className="py-3 text-muted fw-bold">{i + 1}</td>
                  <td className="py-3 text-start">
                    <div className="fw-bold text-white">{job.operation_type}</div>
                    <div className="text-muted font-monospace small">ID: {job.id.substring(0, 8)}...</div>
                  </td>
                  <td className="py-3">
                    <div className="d-flex justify-content-center gap-3 small fw-bold">
                      <span className={job.status === 'completed' ? 'text-success' : 'text-secondary'}>
                        {job.status.toUpperCase()}
                      </span>
                    </div>
                    <div className="text-muted small mt-1">{new Date(job.created_at).toLocaleString()}</div>
                  </td>
                  <td className="py-3">
                    <div className="d-flex align-items-center">
                      <ProgressBar 
                        now={job.status === 'completed' ? 100 : (job.status === 'running' ? 50 : 0)} 
                        variant={job.status === 'completed' ? 'success' : 'primary'} 
                        className="w-100" 
                        style={{ height: '6px' }} 
                      />
                      <span className="ms-2 small fw-bold text-primary">{job.status === 'completed' ? '100%' : (job.status === 'running' ? '50%' : '0%')}</span>
                    </div>
                  </td>
                  <td className="py-3">
                    <Badge bg={job.status === 'failed' ? 'danger' : (job.status === 'completed' ? 'success' : 'secondary')} text="white" className="text-uppercase fw-bold" style={{ fontSize: '0.65rem' }}>
                      {job.status}
                    </Badge>
                  </td>
                  <td className="py-3">
                    <div className="d-flex justify-content-center gap-1">
                      {job.status === 'failed' && <Button variant="success" size="sm" className="py-0 px-2" title="Retry"><i className="bi bi-arrow-repeat"></i></Button>}
                      <Button variant="outline-secondary" size="sm" className="py-0 px-2 border-0"><i className="bi bi-trash3"></i></Button>
                    </div>
                  </td>
                </tr>
              )))}
            </tbody>
          </Table>
        </Modal.Body>
      </Modal>
    </div>
  );
};
