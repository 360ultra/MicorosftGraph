import React, { useMemo, useState, useEffect } from 'react';
import { Modal, Button, Form, Table } from 'react-bootstrap';

type EmailListGroupRow = {
  id: string;
  name: string;
  isp?: string;
  geo?: string;
  segments: Record<string, number>;
};

interface EmailListSelectionModalProps {
  show: boolean;
  onHide: () => void;
  groups: EmailListGroupRow[];
  initialSelectionsByGroup: Record<string, string[]>;
  onSave: (selections: Record<string, string[]>) => void;
}

const segmentTypes = ['fresh', 'clean', 'opners', 'clickers', 'unsub', 'lead', 'othergeo'];

export const EmailListSelectionModal: React.FC<EmailListSelectionModalProps> = ({
  show,
  onHide,
  groups,
  initialSelectionsByGroup,
  onSave,
}) => {
  const [currentSelectionsByGroup, setCurrentSelectionsByGroup] = useState<Record<string, string[]>>({});

  useEffect(() => {
    if (show) {
      setCurrentSelectionsByGroup(initialSelectionsByGroup);
    }
  }, [show, initialSelectionsByGroup]);

  const handleSave = () => {
    onSave(currentSelectionsByGroup);
    onHide();
  };

  const toggleGroup = (groupId: string, enabled: boolean) => {
    setCurrentSelectionsByGroup((prev) => {
      const next = { ...prev };
      if (!enabled) {
        delete next[groupId];
        return next;
      }
      const existing = Array.isArray(prev[groupId]) ? prev[groupId] : [];
      next[groupId] = existing.length ? existing : ['fresh'];
      return next;
    });
  };

  const toggleSegmentForGroup = (groupId: string, segmentType: string, enabled: boolean) => {
    setCurrentSelectionsByGroup((prev) => {
      const existing = Array.isArray(prev[groupId]) ? prev[groupId] : [];
      const set = new Set(existing);
      if (enabled) set.add(segmentType);
      else set.delete(segmentType);
      const nextSegs = Array.from(set);
      const next = { ...prev };
      if (!nextSegs.length) {
        delete next[groupId];
        return next;
      }
      next[groupId] = nextSegs;
      return next;
    });
  };

  const selectedSegmentCount = useMemo(() => {
    let total = 0;
    for (const groupId in currentSelectionsByGroup) {
      const g = groups.find((g) => g.id === groupId);
      if (!g) continue;
      for (const t of currentSelectionsByGroup[groupId]) {
        total += Number(g.segments?.[t] || 0);
      }
    }
    return total;
  }, [currentSelectionsByGroup, groups]);

  return (
    <Modal show={show} onHide={onHide} size="xl" centered>
      <Modal.Header closeButton>
        <Modal.Title>Select Email Lists</Modal.Title>
      </Modal.Header>
      <Modal.Body>
        <div style={{ maxHeight: '60vh', overflowY: 'auto' }} className="border rounded">
          <Table hover responsive className="mb-0 align-middle">
            <thead className="bg-light sticky-top">
              <tr>
                <th style={{ width: 120 }}>Use</th>
                <th>List</th>
                <th>Segments</th>
              </tr>
            </thead>
            <tbody>
              {groups.map((g) => {
                const selectedSegs = Array.isArray(currentSelectionsByGroup[g.id]) ? currentSelectionsByGroup[g.id] : [];
                const enabled = selectedSegs.length > 0;
                return (
                  <tr key={g.id}>
                    <td className="px-3"><Form.Check type="switch" checked={enabled} onChange={(e) => toggleGroup(g.id, e.target.checked)} label={enabled ? 'On' : 'Off'} /></td>
                    <td className="px-3"><div className="fw-semibold">{g.name}</div><div className="small text-muted">{g.isp ? `ISP: ${g.isp}` : ''}{g.isp && g.geo ? ' • ' : ''}{g.geo ? `GEO: ${g.geo}` : ''}</div></td>
                    <td className="px-3"><div className="d-flex flex-wrap gap-3">{segmentTypes.map((t) => (<Form.Check key={`${g.id}-${t}`} type="checkbox" disabled={!enabled} checked={enabled && selectedSegs.includes(t)} onChange={(e) => toggleSegmentForGroup(g.id, t, e.target.checked)} label={`${t} (${Number(g.segments?.[t] || 0).toLocaleString()})`} />))}</div></td>
                  </tr>
                );
              })}
            </tbody>
          </Table>
        </div>
      </Modal.Body>
      <Modal.Footer className="d-flex justify-content-between">
        <div className="small text-muted">Estimated emails: {selectedSegmentCount.toLocaleString()}</div>
        <div><Button variant="outline-secondary" onClick={onHide} className="me-2">Cancel</Button><Button variant="primary" onClick={handleSave}>Save Selections</Button></div>
      </Modal.Footer>
    </Modal>
  );
};