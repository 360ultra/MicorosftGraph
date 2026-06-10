import React from 'react';
import { Card } from 'react-bootstrap';
import { EImpactNav } from './EImpactNav';

export const OfferSettingsPage: React.FC<{ embedded?: boolean }> = ({ embedded }) => {
  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      {!embedded && <EImpactNav />}
      <Card className="border-0 shadow-sm rounded-4 overflow-hidden">
        <Card.Body className="p-4">
          <h4 className="fw-bold mb-2">Settings</h4>
          <p className="text-muted mb-0">
            Sponsor credentials live under Sponsors. Offer-specific link edits are available in Offer Details.
          </p>
        </Card.Body>
      </Card>
    </div>
  );
};
