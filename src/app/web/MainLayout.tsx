import React, { useMemo } from 'react';
import { Link, useLocation, Outlet } from 'react-router-dom';
import { Container, Nav, Spinner } from 'react-bootstrap';
import { useAutoConnect } from './AutoConnectContext';

const navItems = [
  { path: '/', label: 'Overview', icon: 'bi-speedometer2' },
  { path: '/accounts', label: 'Accounts', icon: 'bi-people' },
  { path: '/campaigns', label: 'Campaigns', icon: 'bi-megaphone' },
  { path: '/email-lists', label: 'Email Lists', icon: 'bi-card-checklist' },
  { path: '/settings', label: 'Settings', icon: 'bi-gear' },
  { path: '/metrics', label: 'System Metrics', icon: 'bi-graph-up' },
];

export const MainLayout: React.FC = () => {
  const location = useLocation();
  const networksSectionActive = useMemo(() => {
    return location.pathname === '/networks';
  }, [location.pathname]);
  const { state, setMinimized } = useAutoConnect();

  return (
    <Container fluid className="p-0 vh-100 d-flex flex-column flex-md-row overflow-hidden bg-light">
      {/* Sidebar */}
      <div
        className="bg-dark text-white d-flex flex-column shadow-lg"
        style={{ width: '280px', minWidth: '280px', overflowX: 'hidden' }}
      >
        <div className="p-4 border-bottom border-secondary text-center">
          <h1 className="h4 fw-bold mb-0 text-primary tracking-tighter">
            GRAPH<span className="text-white">PLATFORM</span>
          </h1>
          <small className="text-muted fw-bold text-uppercase" style={{ fontSize: '0.65rem', letterSpacing: '0.1rem' }}>
            Enterprise v3.0
          </small>
        </div>

        <Nav variant="pills" className="flex-column mb-auto p-3 gap-2 overflow-auto sidebar-scroll" style={{ overflowX: 'hidden' }}>
          {navItems.map((item) => {
            const isActive = location.pathname === item.path;
            return (
              <Nav.Item key={item.path}>
                <Link
                  to={item.path}
                  className={`nav-link d-flex align-items-center gap-3 py-2 px-3 rounded-3 transition-all ${
                    isActive ? 'active bg-primary shadow' : 'text-light opacity-75 hover-opacity-100 hover-bg-secondary'
                  }`}
                  style={{ fontSize: '0.9rem', fontWeight: '500' }}
                >
                  <i className={`bi ${item.icon} fs-5`}></i>
                  {item.label}
                </Link>
              </Nav.Item>
            );
          })}

          <Nav.Item className="mt-2">
            <Link
              to="/networks"
              className={`nav-link d-flex align-items-center gap-3 py-2 px-3 rounded-3 transition-all ${
                networksSectionActive ? 'active bg-primary shadow' : 'text-light opacity-75 hover-opacity-100 hover-bg-secondary'
              }`}
              style={{ fontSize: '0.9rem', fontWeight: '500' }}
            >
              <i className="bi bi-diagram-3 fs-5"></i>
              Network
            </Link>
          </Nav.Item>
        </Nav>

        <div className="p-3 border-top border-secondary bg-dark bg-opacity-50">
          <div className="d-flex align-items-center gap-3 p-2 rounded-3 bg-secondary bg-opacity-25 border border-secondary border-opacity-50">
            <div className="bg-primary rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-sm" style={{ width: '32px', height: '32px', fontSize: '0.75rem' }}>
              AD
            </div>
            <div className="overflow-hidden">
              <p className="mb-0 text-white fw-bold truncate small" style={{ maxWidth: '160px' }}>Administrator</p>
              <p className="mb-0 text-muted small" style={{ fontSize: '0.65rem' }}>Platform Controller</p>
            </div>
          </div>
        </div>
      </div>

      {/* Content Area */}
      <main className="flex-grow-1 overflow-auto bg-light p-4 p-md-5">
        <Container fluid="xl" className="mx-auto">
          <Outlet />
        </Container>
      </main>

      {state.running && state.minimized ? (
        <div
          className="position-fixed bottom-0 end-0 m-4 p-3 bg-dark text-white rounded-4 shadow-lg d-flex align-items-center gap-3"
          style={{ zIndex: 9999, cursor: 'pointer', minWidth: 220 }}
          onClick={() => setMinimized(false)}
        >
          <Spinner size="sm" animation="border" variant="light" />
          <div>
            <div className="small fw-bold">Auto Connect Running</div>
            <div className="small text-muted">{state.done}/{state.total} done — click to view</div>
          </div>
        </div>
      ) : null}
    </Container>
  );
};
