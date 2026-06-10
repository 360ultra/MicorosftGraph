import React, { useState } from 'react';
import { Button, Card, Form } from 'react-bootstrap';
import { EImpactNav } from './EImpactNav';
import { apiFetch } from './api';

export const SuppressionPage: React.FC<{ embedded?: boolean }> = ({ embedded }) => {
  const [offerId, setOfferId] = useState('');

  const download = async () => {
    const id = offerId.trim();
    if (!id) return;
    const res = await apiFetch(`/api/offers/${encodeURIComponent(id)}/suppression-file`, { headers: { 'x-api-key': 'default-dev-key' } });
    if (!res.ok) {
      const data = await res.json().catch(() => ({}));
      alert(data.error || 'Download failed');
      return;
    }

    const blob = await res.blob();
    const cd = res.headers.get('content-disposition') || '';
    const m = cd.match(/filename="([^"]+)"/i);
    const filename = m?.[1] || `suppression-${id}.bin`;

    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    window.URL.revokeObjectURL(url);
  };

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      {!embedded && <EImpactNav />}
      <Card className="border-0 shadow-sm rounded-4 overflow-hidden">
        <Card.Body className="p-4">
          <h4 className="fw-bold mb-3">Download suppression file</h4>
          <div className="d-flex gap-2">
            <Form.Control placeholder="Offer ID (internal id)" value={offerId} onChange={(e) => setOfferId(e.target.value)} />
            <Button variant="primary" className="fw-bold" onClick={download}>
              Download
            </Button>
          </div>
        </Card.Body>
      </Card>
    </div>
  );
};
