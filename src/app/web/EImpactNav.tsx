import React from 'react';
import { Nav } from 'react-bootstrap';
import { Link, useLocation } from 'react-router-dom';

type NavItem = { path: string; label: string };

const items: NavItem[] = [
  { path: '/networks', label: 'Sponsors' },
  { path: '/offers', label: 'Offers' },
  { path: '/leads', label: 'Leads' },
  { path: '/email-lists', label: 'Email Lists' },
  { path: '/suppression', label: 'Download suppression file' },
  { path: '/offer-settings', label: 'Settings' },
  { path: '/offer-logs', label: 'Logs' }
];

export const EImpactNav: React.FC = () => {
  const location = useLocation();
  return (
    <div className="d-flex justify-content-center mb-4">
      <Nav variant="pills" className="gap-2 flex-wrap">
        {items.map((it) => {
          const active = location.pathname === it.path;
          return (
            <Nav.Item key={it.path}>
              <Link
                to={it.path}
                className={`nav-link rounded-pill px-4 py-2 ${active ? 'active' : ''}`}
                style={{ fontWeight: 600 }}
              >
                {it.label}
              </Link>
            </Nav.Item>
          );
        })}
      </Nav>
    </div>
  );
};
