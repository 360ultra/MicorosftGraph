import React, { useMemo } from 'react';
import { Nav } from 'react-bootstrap';
import { useSearchParams } from 'react-router-dom';
import { NetworksPage } from './NetworksPage';
import { OffersPage } from './OffersPage';

type TabKey = 'sponsors' | 'offers';

const tabs: Array<{ key: TabKey; label: string }> = [
  { key: 'sponsors', label: 'Sponsors' },
  { key: 'offers', label: 'Offers' }
];

export const NetworkHubPage: React.FC = () => {
  const [params, setParams] = useSearchParams();
  const activeTab = useMemo(() => {
    const t = (params.get('tab') || 'sponsors') as TabKey;
    return tabs.some((x) => x.key === t) ? t : 'sponsors';
  }, [params]);

  const setTab = (key: TabKey) => {
    const next = new URLSearchParams(params);
    next.set('tab', key);
    setParams(next, { replace: true });
  };

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      <div className="d-flex justify-content-center mb-4">
        <Nav variant="pills" className="gap-2 flex-wrap">
          {tabs.map((t) => (
            <Nav.Item key={t.key}>
              <button
                type="button"
                onClick={() => setTab(t.key)}
                className={`nav-link rounded-pill px-4 py-2 ${activeTab === t.key ? 'active' : ''}`}
                style={{ fontWeight: 600 }}
              >
                {t.label}
              </button>
            </Nav.Item>
          ))}
        </Nav>
      </div>

      {activeTab === 'sponsors' && <NetworksPage embedded />}
      {activeTab === 'offers' && <OffersPage embedded />}
    </div>
  );
};
