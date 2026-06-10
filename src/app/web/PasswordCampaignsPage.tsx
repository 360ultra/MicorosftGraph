import React, { useEffect, useMemo, useState } from 'react';
import { Badge, Button, Card, Col, Form, Modal, Nav, Row, Spinner, Table } from 'react-bootstrap';
import { EmailListSelectionModal } from './EmailListSelectionModal';
import { apiFetch } from './api';

type EmailListGroupRow = {
  id: string;
  name: string;
  isp?: string;
  geo?: string;
  segments: Record<string, number>;
};

type OfferRow = {
  id: string;
  name?: string;
  sponsor?: string;
  reference?: string;
  supression_link?: string;
};

type OfferDetail = {
  id: string;
  name?: string;
  subject_lines?: string;
  creatives?: Array<{ id: string; filename?: string; type?: string; content: string }>;
};

type GraphAccountRow = {
  id: string;
  email: string;
  status: string;
  tenant: string;
  client_id: string;
  last_error?: string | null;
  last_authed_at?: string | null;
  created_at?: string | null;
};

type TestResult = {
  accountEmail: string;
  email: string;
  status: 'success' | 'failed';
  message: string;
};

const segmentTypes = ['fresh', 'clean', 'opners', 'clickers', 'unsub', 'lead', 'othergeo'];

export const PasswordCampaignsPage: React.FC = () => {
  const [view, setView] = useState<'list' | 'create'>('list');
  const [busy, setBusy] = useState(false);

  const [groups, setGroups] = useState<EmailListGroupRow[]>([]);
  const [selectionsByGroup, setSelectionsByGroup] = useState<Record<string, string[]>>({});

  const [offerQ, setOfferQ] = useState('');
  const [offers, setOffers] = useState<OfferRow[]>([]);
  const [selectedOfferId, setSelectedOfferId] = useState('');
  const [offerDetail, setOfferDetail] = useState<OfferDetail | null>(null);
  const [skipSuppression, setSkipSuppression] = useState(false);
  const [suppressionCheck, setSuppressionCheck] = useState<{ state: 'idle' | 'running' | 'ok' | 'error' | 'skipped'; data?: any; error?: string }>({ state: 'idle' });
  const [suppressionChoice, setSuppressionChoice] = useState<'undecided' | 'process' | 'skip'>('undecided');

  const [templateMode, setTemplateMode] = useState<'offer_creative' | 'custom'>('offer_creative');
  const [offerCreativeId, setOfferCreativeId] = useState('');
  const [subject, setSubject] = useState('');
  const [offerTemplateHtml, setOfferTemplateHtml] = useState('');
  const [offerTemplateEdited, setOfferTemplateEdited] = useState(false);
  const [html, setHtml] = useState('');

  const [campaignName, setCampaignName] = useState('');
  const [emailsPerMinute, setEmailsPerMinute] = useState(2);
  const [maxEmails, setMaxEmails] = useState(5000);
  const [testEmail, setTestEmail] = useState('');
  const [testSending, setTestSending] = useState(false);
  const [showTestResultsModal, setShowTestResultsModal] = useState(false);
  const [testSendResults, setTestSendResults] = useState<TestResult[]>([]);
  const [showListSelectionModal, setShowListSelectionModal] = useState(false);
  const [showOfferSelectionModal, setShowOfferSelectionModal] = useState(false);

  const [createdCampaignId, setCreatedCampaignId] = useState('');
  const [showDetail, setShowDetail] = useState(false);
  const [progress, setProgress] = useState<any>(null);
  const [appMetrics, setAppMetrics] = useState<any>(null);
  const [campaigns, setCampaigns] = useState<any[]>([]);
  const [campaignsLoading, setCampaignsLoading] = useState(false);
  const [selectedCampaignIds, setSelectedCampaignIds] = useState<string[]>([]);
  const [failedLogOpen, setFailedLogOpen] = useState(false);
  const [failedLogLoading, setFailedLogLoading] = useState(false);
  const [failedTotal, setFailedTotal] = useState(0);
  const [failedRows, setFailedRows] = useState<any[]>([]);
  const [failedLogSupported, setFailedLogSupported] = useState(true);
  const [graphAccounts, setGraphAccounts] = useState<GraphAccountRow[]>([]);
  const [selectedGraphAccountIds, setSelectedGraphAccountIds] = useState<string[]>([]);

  const groupsById = useMemo(() => {
    const m = new Map<string, EmailListGroupRow>();
    for (const g of groups) m.set(g.id, g);
    return m;
  }, [groups]);

  const selections = useMemo(() => {
    return Object.entries(selectionsByGroup)
      .map(([groupId, segmentTypes]) => ({ groupId, segmentTypes: Array.isArray(segmentTypes) ? segmentTypes.filter(Boolean) : [] }))
      .filter((x) => x.groupId && x.segmentTypes.length > 0);
  }, [selectionsByGroup]);

  const selectedSegmentCount = useMemo(() => {
    let total = 0;
    for (const s of selections) {
      const g = groupsById.get(s.groupId);
      if (!g) continue;
      for (const t of s.segmentTypes) total += Number(g.segments?.[t] || 0);
    }
    return total;
  }, [selections, groupsById]);

  const toggleGroup = (groupId: string, enabled: boolean) => {
    setSelectionsByGroup((prev) => {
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
    setSelectionsByGroup((prev) => {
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

  const fetchGroups = async () => {
    const res = await apiFetch('/api/email-lists', { headers: { 'x-api-key': 'default-dev-key' } });
    const data = await res.json();
    setGroups(Array.isArray(data) ? data : []);
  };

  const fetchOffers = async () => {
    const params = new URLSearchParams();
    if (offerQ.trim()) params.set('q', offerQ.trim());
    params.set('limit', '50');
    params.set('offset', '0');
    const res = await apiFetch(`/api/offers?${params.toString()}`, { headers: { 'x-api-key': 'default-dev-key' } });
    const data = await res.json().catch(() => ({}));
    const rows = Array.isArray(data.offers) ? data.offers : [];
    setOffers(rows);
  };

  const fetchOfferDetail = async (id: string) => {
    try {
      const res = await apiFetch(`/api/offers/${encodeURIComponent(id)}`, { headers: { 'x-api-key': 'default-dev-key' } });
      if (!res.ok) {
        console.warn(`Failed to fetch offer details for ${id}: ${res.status} ${res.statusText}`);
        return null;
      }
      const data = await res.json().catch(() => null);
      return data as OfferDetail;
    } catch (error) {
      console.error(`Error fetching offer details for ${id}:`, error);
      return null;
    }
  };

  const fetchGraphAccounts = async () => {
    try {
      const res = await apiFetch('/api/graph/accounts', { headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json().catch(() => []);
      if (!res.ok) throw new Error(String((data as any).error || 'Failed to load accounts'));
      setGraphAccounts(Array.isArray(data) ? data : []);
    } catch (e: any) {
      setGraphAccounts([]);
    }
  };

  useEffect(() => {
    fetchGroups().catch(() => {});
    fetchOffers().catch(() => {});
    fetchGraphAccounts().catch(() => {});
  }, []);

  const fetchCampaigns = async () => {
    setCampaignsLoading(true);
    try {
      const res = await apiFetch('/api/password-campaigns', { headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json().catch(() => []);
      if (!res.ok) throw new Error(String((data as any).error || 'Failed to load campaigns'));
      setCampaigns(Array.isArray(data) ? data : []);
    } catch {
      setCampaigns([]);
    } finally {
      setCampaignsLoading(false);
    }
  };

  const toggleSelectedCampaign = (id: string) => {
    const cid = String(id || '').trim();
    if (!cid) return;
    setSelectedCampaignIds((prev) => (prev.includes(cid) ? prev.filter((x) => x !== cid) : [...prev, cid]));
  };

  const clearSelectedCampaigns = () => setSelectedCampaignIds([]);

  useEffect(() => {
    if (view !== 'list') return;
    fetchCampaigns().catch(() => {});
    const t = setInterval(() => {
      fetchCampaigns().catch(() => {});
    }, 5000);
    return () => clearInterval(t);
  }, [view]);

  useEffect(() => {
    if (!showDetail) return;
    if (!createdCampaignId) return;
    let mounted = true;
    const load = async () => {
      try {
        const res = await apiFetch(`/api/password-campaigns/${encodeURIComponent(createdCampaignId)}/app-metrics`, { headers: { 'x-api-key': 'default-dev-key' } });
        const data = await res.json().catch(() => ({} as any));
        if (!mounted) return;
        if (!res.ok) throw new Error(String((data as any).error || 'Failed to load app metrics'));
        setAppMetrics(data);
      } catch {
        if (!mounted) return;
        setAppMetrics(null);
      }
    };

    void load();
    const timer = setInterval(load, 5000);
    return () => {
      mounted = false;
      clearInterval(timer);
    };
  }, [showDetail, createdCampaignId]);

  const fetchFailedLog = async () => {
    if (!createdCampaignId) return;
    setFailedLogLoading(true);
    try {
      const params = new URLSearchParams({ limit: '200', offset: '0' });
      const res = await apiFetch(`/api/password-campaigns/${encodeURIComponent(createdCampaignId)}/failed?${params.toString()}`, {
        headers: { 'x-api-key': 'default-dev-key' }
      });
      if (res.status === 404) {
        setFailedLogSupported(false);
        let expectedFailed = 0;
        try {
          const progRes = await apiFetch(`/api/password-campaigns/${encodeURIComponent(createdCampaignId)}/progress`, { headers: { 'x-api-key': 'default-dev-key' } });
          const progData = await progRes.json().catch(() => ({} as any));
          expectedFailed = Number((progData as any)?.details?.failed || 0);
        } catch {
          expectedFailed = 0;
        }

        const pageSize = 200;
        const maxScan = 5000;
        const found: any[] = [];
        for (let offset = 0; offset < maxScan; offset += pageSize) {
          const recRes = await apiFetch(`/api/password-campaigns/${encodeURIComponent(createdCampaignId)}/recipients?limit=${pageSize}&offset=${offset}`, {
            headers: { 'x-api-key': 'default-dev-key' }
          });
          const recData = await recRes.json().catch(() => []);
          const page = Array.isArray(recData) ? recData : [];
          if (!page.length) break;
          for (const r of page) {
            if (String((r as any)?.status || '') === 'failed') found.push(r);
          }
          if (found.length >= Math.min(200, expectedFailed || 200)) break;
        }

        setFailedTotal(expectedFailed || found.length);
        setFailedRows(found.slice(0, 200));
        return;
      }
      const data = await res.json().catch(() => ({} as any));
      if (!res.ok) throw new Error(String((data as any).error || 'Failed to load failed log'));
      setFailedLogSupported(true);
      setFailedTotal(Number((data as any).total || 0));
      setFailedRows(Array.isArray((data as any).rows) ? (data as any).rows : []);
    } catch {
      setFailedTotal(0);
      setFailedRows([]);
    } finally {
      setFailedLogLoading(false);
    }
  };

  useEffect(() => {
    if (!showDetail) return;
    if (!createdCampaignId) return;
    fetchFailedLog().catch(() => {});
    const t = setInterval(() => {
      fetchFailedLog().catch(() => {});
    }, 8000);
    return () => clearInterval(t);
  }, [showDetail, createdCampaignId]);

  const resetWizard = () => {
    setSelectionsByGroup({});
    setOfferQ('');
    setOffers([]);
    setSelectedOfferId('');
    setOfferDetail(null);
    setSkipSuppression(false);
    setSuppressionCheck({ state: 'idle' });
    setSuppressionChoice('undecided');
    setTemplateMode('offer_creative');
    setOfferCreativeId('');
    setSubject('');
    setOfferTemplateHtml('');
    setOfferTemplateEdited(false);
    setHtml('');
    setCampaignName('');
    setEmailsPerMinute(2);
    setMaxEmails(5000);
    setCreatedCampaignId('');
    setProgress(null);
    setAppMetrics(null);
    fetchGroups().catch(() => {});
    fetchOffers().catch(() => {});
    fetchGraphAccounts().catch(() => {});
  };

  useEffect(() => {
    if (!selectedOfferId) {
      setOfferDetail(null);
      return;
    }
    fetchOfferDetail(selectedOfferId).then((d) => {
      if (d) {
        setOfferDetail(d);
        const first = d?.creatives?.[0]?.id || '';
        setOfferCreativeId((prev) => prev || first);
        const subj = String(d?.subject_lines || '')
          .split(/\r?\n/)
          .map((x) => x.trim())
          .filter(Boolean)[0] || '';
        setSubject((prev) => prev || subj);
      } else {
        // Offer detail not found, reset related state
        setOfferDetail(null);
        setOfferCreativeId('');
        console.warn(`Offer details not found for ID: ${selectedOfferId}`);
      }
    }).catch((error) => {
      console.error('Error fetching offer details:', error);
      setOfferDetail(null);
      setOfferCreativeId('');
    });
  }, [selectedOfferId]);

  useEffect(() => {
    if (!offerCreativeId) return;
    if (templateMode !== 'offer_creative') return;
    if (offerTemplateEdited) return;
    const c = offerDetail?.creatives?.find((x) => x.id === offerCreativeId);
    const next = String(c?.content || '');
    setOfferTemplateHtml(next);
  }, [offerCreativeId, offerDetail?.creatives, offerTemplateEdited, templateMode]);

  useEffect(() => {
    if (!selectedOfferId || selections.length === 0) {
      setSuppressionChoice('undecided');
      setSkipSuppression(false);
      setSuppressionCheck({ state: 'idle' });
      return;
    }
    setSuppressionChoice('undecided');
    setSkipSuppression(false);
    setSuppressionCheck({ state: 'idle' });
  }, [selectedOfferId, selections]);

  useEffect(() => {
    if (!campaignName) {
      const parts = [];
      if (selections.length === 1) {
        const g = groupsById.get(selections[0].groupId);
        if (g) parts.push(g.name);
      }
      if (selections.length > 1) parts.push(`${selections.length} lists`);
      if (offerDetail?.name) parts.push(offerDetail.name);
      const next = parts.filter(Boolean).join(' → ');
      if (next) setCampaignName(next);
    }
  }, [selections, offerDetail?.name, groupsById]);

  const canGoToStep2 = selections.length > 0 && !!selectedOfferId;
  const templateReady = templateMode === 'offer_creative' ? Boolean(offerTemplateHtml.trim()) : Boolean(String(html || '').trim());
  const canGoToStep3 = canGoToStep2 && templateReady;
  const canGoToStep4 = canGoToStep3 && !!campaignName && selectedGraphAccountIds.length > 0;

  async function runSuppressionCheck(): Promise<{ ok: boolean; data?: any; error?: string }> {
    if (!selections.length || !selectedOfferId) return;
    setSuppressionChoice('process');
    setSkipSuppression(false);
    setSuppressionCheck({ state: 'running' });
    try {
      const res = await apiFetch('/api/password-campaigns/preview', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({ selections, offerId: selectedOfferId })
      });
      const raw = await res.text();
      const data = (() => {
        try {
          return raw ? JSON.parse(raw) : {};
        } catch {
          return {};
        }
      })();
      if (!res.ok) {
        const msg = String(data?.error || raw || `Suppression failed (HTTP ${res.status})`);
        setSuppressionCheck({ state: 'error', error: msg });
        return { ok: false, error: msg };
      }
      setSuppressionCheck({ state: 'ok', data });
      return { ok: true, data };
    } catch (e: any) {
      const msg = String(e.message || 'Suppression failed');
      setSuppressionCheck({ state: 'error', error: msg });
      return { ok: false, error: msg };
    }
  }

  const getTemplateHtml = () => {
    if (templateMode === 'offer_creative') {
      return offerTemplateHtml;
    }
    return html;
  };

  const sendWizardTest = async () => {
    if (!testEmail.trim()) return alert('Please enter a test email address');
    if (selectedGraphAccountIds.length === 0) return alert('Please select at least one account in Step 3');
    
    setTestSending(true);
    try {
      const currentHtml = getTemplateHtml();
      const currentSubject = subject || (offerDetail?.subject_lines?.split('\n')[0] || 'Message');
      
      const res = await apiFetch('/api/password-campaigns/test-raw', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({
          email: testEmail.trim(),
          subject: currentSubject,
          html: currentHtml,
          graphAccountIds: selectedGraphAccountIds,
          offerId: selectedOfferId
        })
      });
      
      const data = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(data.error || 'Test send failed');

      if (Array.isArray(data.results)) {
        setTestSendResults(data.results);
        setShowTestResultsModal(true);
      } else {
        alert('Test sent, but no detailed results were returned.');
      }
    } catch (e: any) {
      alert(e.message || 'Test send failed');
    } finally {
      setTestSending(false);
    }
  };

  const fetchJsonWithTimeout = async (url: string, init: RequestInit, timeoutMs: number = 20000) => {
    const ctrl = new AbortController();
    const t = window.setTimeout(() => ctrl.abort(), timeoutMs);
    try {
      const res = await apiFetch(url, { ...init, signal: ctrl.signal });
      const data = await res.json().catch(() => ({}));
      return { res, data };
    } finally {
      window.clearTimeout(t);
    }
  };

  const createCampaign = async (): Promise<string | null> => {
    if (!selections.length || !selectedOfferId) return;
    setBusy(true);
    try {
      const effectiveTemplateMode = templateMode === 'offer_creative' && offerTemplateEdited ? 'custom' : templateMode;
      const effectiveHtml = templateMode === 'offer_creative' && offerTemplateEdited ? offerTemplateHtml : (templateMode === 'custom' ? html : undefined);
      const res = await apiFetch('/api/password-campaigns', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({
          name: campaignName || `Campaign ${new Date().toISOString()}`,
          sendProvider: 'microsoft_graph',
          graphAccountIds: selectedGraphAccountIds,
          selections,
          offerId: selectedOfferId,
          skipSuppression,
          templateMode: effectiveTemplateMode,
          offerCreativeId: effectiveTemplateMode === 'offer_creative' ? offerCreativeId : undefined,
          subject: subject || undefined,
          html: effectiveTemplateMode === 'custom' ? effectiveHtml : undefined,
          emailsPerMinute
        })
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Create campaign failed');
        return null;
      }
      const id = String((data as any).id || '');
      return id || null;
    } finally {
      setBusy(false);
    }
  };

  const startCampaign = async () => {
    if (!createdCampaignId) return;
    setBusy(true);
    try {
      const { res, data } = await fetchJsonWithTimeout(`/api/password-campaigns/${encodeURIComponent(createdCampaignId)}/start`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({ maxEmails })
      });
      if (!res.ok) {
        alert((data as any).error || 'Start failed');
        return;
      }
    } catch (e: any) {
      if (String(e?.name || '') === 'AbortError') return alert('Start request timed out. The API may be down or stuck.');
      alert(e.message || 'Start failed');
    } finally {
      setBusy(false);
    }
  };

  const startCampaignById = async (id: string) => {
    const cid = String(id || '').trim();
    if (!cid) return false;
    setBusy(true);
    try {
      const { res, data } = await fetchJsonWithTimeout(`/api/password-campaigns/${encodeURIComponent(cid)}/start`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({ maxEmails })
      });
      if (!res.ok) {
        alert((data as any).error || 'Start failed');
        return false;
      }
      return true;
    } catch (e: any) {
      if (String(e?.name || '') === 'AbortError') alert('Start request timed out. The API may be down or stuck.');
      else alert(e.message || 'Start failed');
      return false;
    } finally {
      setBusy(false);
    }
  };

  const stopCampaignById = async (id: string) => {
    const cid = String(id || '').trim();
    if (!cid) return false;
    setBusy(true);
    try {
      const { res, data } = await fetchJsonWithTimeout(`/api/password-campaigns/${encodeURIComponent(cid)}/stop`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' }
      });
      if (!res.ok || !(data as any).ok) {
        alert(String((data as any).error || 'Stop failed'));
        return false;
      }
      await fetchCampaigns();
      return true;
    } catch (e: any) {
      if (String(e?.name || '') === 'AbortError') alert('Stop request timed out. The API may be down or stuck.');
      else alert(e.message || 'Stop failed');
      return false;
    } finally {
      setBusy(false);
    }
  };

  const deleteCampaignById = async (id: string) => {
    const cid = String(id || '').trim();
    if (!cid) return false;
    setBusy(true);
    try {
      const { res, data } = await fetchJsonWithTimeout(`/api/password-campaigns/${encodeURIComponent(cid)}`, {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' }
      });
      if (!res.ok || !(data as any).ok) {
        alert(String((data as any).error || 'Delete failed'));
        return false;
      }
      if (createdCampaignId === cid) {
        setShowDetail(false);
        setCreatedCampaignId('');
        setProgress(null);
        setAppMetrics(null);
        setFailedLogOpen(false);
        setFailedTotal(0);
        setFailedRows([]);
      }
      setSelectedCampaignIds((prev) => prev.filter((x) => x !== cid));
      await fetchCampaigns();
      return true;
    } catch (e: any) {
      if (String(e?.name || '') === 'AbortError') alert('Delete request timed out. The API may be down or stuck.');
      else alert(e.message || 'Delete failed');
      return false;
    } finally {
      setBusy(false);
    }
  };

  const deleteSelectedCampaigns = async () => {
    const ids = selectedCampaignIds.slice();
    if (!ids.length) return;
    if (!confirm(`Delete ${ids.length} campaign(s)? This cannot be undone.`)) return;
    setBusy(true);
    try {
      const { res, data } = await fetchJsonWithTimeout(`/api/password-campaigns/bulk-delete`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({ ids })
      });
      if (!res.ok || !(data as any).ok) throw new Error(String((data as any).error || 'Bulk delete failed'));
      clearSelectedCampaigns();
      await fetchCampaigns();
    } catch (e: any) {
      if (String(e?.name || '') === 'AbortError') alert('Request timed out. The API may be down or stuck.');
      else alert(e.message || 'Bulk delete failed');
    } finally {
      setBusy(false);
    }
  };

  const stopSelectedCampaigns = async () => {
    const ids = selectedCampaignIds.slice();
    if (!ids.length) return;
    if (!confirm(`Stop ${ids.length} campaign(s)?`)) return;
    setBusy(true);
    try {
      for (const id of ids) {
        const cid = String(id || '').trim();
        if (!cid) continue;
        const { res, data } = await fetchJsonWithTimeout(`/api/password-campaigns/${encodeURIComponent(cid)}/stop`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' }
        });
        if (!res.ok || !(data as any).ok) throw new Error(String((data as any).error || `Stop failed (${cid})`));
      }
      await fetchCampaigns();
    } catch (e: any) {
      if (String(e?.name || '') === 'AbortError') alert('Request timed out. The API may be down or stuck.');
      else alert(e.message || 'Stop failed');
    } finally {
      setBusy(false);
    }
  };

  const retryFailed = async () => {
    if (!createdCampaignId) return;
    setBusy(true);
    try {
      const { res, data } = await fetchJsonWithTimeout(`/api/password-campaigns/${encodeURIComponent(createdCampaignId)}/retry-failed`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({ limit: 5000 })
      });
      if (!res.ok || !(data as any).ok) {
        alert(String((data as any).error || 'Retry failed'));
        return;
      }
      setFailedLogOpen(true);
      await fetchFailedLog();
    } catch (e: any) {
      if (String(e?.name || '') === 'AbortError') return alert('Retry request timed out. The API may be down or stuck.');
      alert(e.message || 'Retry failed');
    } finally {
      setBusy(false);
    }
  };

  const pauseCampaign = async (minutes: number) => {
    if (!createdCampaignId) return;
    setBusy(true);
    try {
      const { res, data } = await fetchJsonWithTimeout(`/api/password-campaigns/${encodeURIComponent(createdCampaignId)}/pause`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({ minutes })
      });
      if (!res.ok) throw new Error(String((data as any).error || 'Pause failed'));
    } catch (e: any) {
      if (String(e?.name || '') === 'AbortError') return alert('Request timed out. The API may be down or stuck.');
      alert(e.message || 'Pause failed');
    } finally {
      setBusy(false);
    }
  };

  const resumeCampaign = async () => {
    if (!createdCampaignId) return;
    setBusy(true);
    try {
      const { res, data } = await fetchJsonWithTimeout(`/api/password-campaigns/${encodeURIComponent(createdCampaignId)}/resume`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' }
      });
      if (!res.ok) throw new Error(String((data as any).error || 'Resume failed'));
    } catch (e: any) {
      if (String(e?.name || '') === 'AbortError') return alert('Request timed out. The API may be down or stuck.');
      alert(e.message || 'Resume failed');
    } finally {
      setBusy(false);
    }
  };

  useEffect(() => {
    if (!showDetail) return;
    if (!createdCampaignId) return;
    const poll = async () => {
      const res = await apiFetch(`/api/password-campaigns/${encodeURIComponent(createdCampaignId)}/progress`, { headers: { 'x-api-key': 'default-dev-key' } });
      if (!res.ok) return;
      const data = await res.json();
      setProgress(data);
    };
    poll();
    const t = setInterval(poll, 1500);
    return () => clearInterval(t);
  }, [showDetail, createdCampaignId]);

  const currentCampaign = useMemo(() => {
    const id = String(createdCampaignId || '').trim();
    if (!id) return null;
    return (campaigns || []).find((x: any) => String(x?.id || '').trim() === id) || null;
  }, [campaigns, createdCampaignId]);
  const currentCampaignStatus = String((currentCampaign as any)?.status || '');

  const iframeHtml = useMemo(() => {
    const doc = String(getTemplateHtml() || '');
    const sampleLink = 'https://example.com/reset?token=TEST';
    const sampleEmail = 'test@example.com';
    const filled = doc
      .replace(/\{\{\s*LINK\s*\}\}/g, sampleLink)
      .replace(/\{\{\s*EMAIL\s*\}\}/g, sampleEmail);
    return filled || '<div style="padding:24px;font-family:Arial">No template content</div>';
  }, [templateMode, offerCreativeId, html, offerDetail?.creatives]);

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      <header className="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h2 className="fw-black mb-1">Invitation Campaigns</h2>
          <div className="text-muted small">Pick list → offer → suppression → invite → send</div>
        </div>
        <div className="d-flex gap-2">
          <Button
            variant={view === 'list' ? 'primary' : 'outline-primary'}
            onClick={() => {
              setShowDetail(false);
              setCreatedCampaignId('');
              setProgress(null);
              setAppMetrics(null);
              setView('list');
            }}
            disabled={busy}
          >
            Campaigns
          </Button>
          <Button
            variant={view === 'create' ? 'primary' : 'outline-primary'}
            onClick={() => {
              resetWizard();
              setView('create');
            }}
            disabled={busy}
          >
            <i className="bi bi-plus-lg me-2"></i>New Campaign
          </Button>
          {view === 'list' ? (
            <Button variant="outline-secondary" onClick={fetchCampaigns} disabled={campaignsLoading}>
              {campaignsLoading ? <Spinner size="sm" animation="border" /> : 'Refresh'}
            </Button>
          ) : (
            <Button variant="outline-secondary" onClick={() => { fetchGroups(); fetchOffers(); fetchGraphAccounts(); }} disabled={busy}>
              Refresh
            </Button>
          )}
        </div>
      </header>

      {view === 'list' && (
        <Card className="border-0 shadow-sm rounded-4 overflow-hidden mb-3">
          <Card.Body className="p-4">
            <div className="d-flex justify-content-between align-items-center mb-3">
              <div>
                <div className="fw-bold">Campaigns</div>
                <div className="small text-muted">Draft • Running • Completed</div>
              </div>
              <div className="d-flex align-items-center gap-2">
                {selectedCampaignIds.length ? (
                  <>
                    <div className="small text-muted">{selectedCampaignIds.length} selected</div>
                    <Button size="sm" variant="outline-secondary" disabled={busy} onClick={clearSelectedCampaigns}>
                      Clear
                    </Button>
                    <Button size="sm" variant="outline-warning" disabled={busy} onClick={stopSelectedCampaigns}>
                      Stop Selected
                    </Button>
                    <Button size="sm" variant="outline-danger" disabled={busy} onClick={deleteSelectedCampaigns}>
                      Delete Selected
                    </Button>
                  </>
                ) : (
                  <div className="small text-muted">{campaigns.length} campaign(s)</div>
                )}
              </div>
            </div>

            <Table hover responsive striped className="mb-0 align-middle">
              <thead className="bg-light">
                <tr>
                  <th>ID</th>
                  <th>Name</th>
                  <th>Status</th>
                  <th>Targeted</th>
                  <th>Sent</th>
                  <th>Failed</th>
                  <th>Remaining</th>
                  <th>Created</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                {campaigns.map((c) => {
                  const total = Number((c as any).total_targeted || 0);
                  const sent = Number((c as any).total_sent || 0);
                  const failed = Number((c as any).total_failed || 0);
                  const opened = Number((c as any).total_opened || 0);
                  const remaining = Math.max(0, total - sent - failed - opened);
                  const status = String((c as any).status || 'draft');
                  const createdAt = (c as any).created_at ? new Date(String((c as any).created_at)) : null;
                  const cid = String((c as any).id || '');
                  const selected = selectedCampaignIds.includes(cid);

                  return (
                    <tr
                      key={cid}
                      onClick={() => toggleSelectedCampaign(cid)}
                      style={{ cursor: 'pointer', background: selected ? 'rgba(13,110,253,0.08)' : undefined }}
                    >
                      <td className="font-monospace small">{String((c as any).id).slice(0, 18)}…</td>
                      <td className="fw-semibold">{String((c as any).name || '')}</td>
                      <td>
                        <Badge bg={status === 'completed' ? 'success' : status === 'running' ? 'primary' : status === 'draft' ? 'secondary' : 'warning'}>
                          {status}
                        </Badge>
                      </td>
                      <td>{total}</td>
                      <td>{sent + opened}</td>
                      <td>{failed}</td>
                      <td>{remaining}</td>
                      <td className="small text-muted">{createdAt ? createdAt.toLocaleString() : '-'}</td>
                      <td className="text-end">
                        <div className="d-flex justify-content-end gap-2">
                          <Button
                            size="sm"
                            variant="outline-primary"
                            onClick={(e) => {
                              e.stopPropagation();
                              setCreatedCampaignId(cid);
                              setProgress(null);
                              setAppMetrics(null);
                              setFailedLogOpen(false);
                              setFailedTotal(0);
                              setFailedRows([]);
                              setShowDetail(true);
                            }}
                          >
                            View
                          </Button>
                          <Button
                            size="sm"
                            variant="outline-warning"
                            disabled={busy || status === 'completed' || status === 'stopped'}
                            onClick={(e) => {
                              e.stopPropagation();
                              void stopCampaignById(cid);
                            }}
                          >
                            Stop
                          </Button>
                          <Button
                            size="sm"
                            variant="outline-danger"
                            disabled={busy}
                            onClick={(e) => {
                              e.stopPropagation();
                              if (!confirm('Delete this campaign? This cannot be undone.')) return;
                              void deleteCampaignById(cid);
                            }}
                          >
                            Delete
                          </Button>
                        </div>
                      </td>
                    </tr>
                  );
                })}
                {!campaigns.length ? (
                  <tr>
                    <td colSpan={9} className="text-center text-muted py-4">
                      No campaigns yet. Click “New Campaign”.
                    </td>
                  </tr>
                ) : null}
              </tbody>
            </Table>
          </Card.Body>
        </Card>
      )}

      {view === 'create' && (
        <>
          <div className="d-flex justify-content-center mb-4">
            <div className="text-center">
              <h2 className="fw-bold text-dark mb-2">Create New Campaign</h2>
              <p className="text-muted">Configure your campaign settings and launch it in one place</p>
            </div>
          </div>

          {/* Step 1: Define Your Audience */}
          <Card className="border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <Card.Header className="bg-primary text-white">
              <h5 className="mb-0 fw-bold">📧 Step 1: Define Your Audience</h5>
            </Card.Header>
            <Card.Body className="p-4">
              <Row className="g-4">
                <Col md={6}>
                  <Card className="border-0 shadow-sm rounded-4 overflow-hidden h-100">
                    <Card.Body className="p-4 d-flex flex-column">
                      <div className="d-flex justify-content-between align-items-center mb-3">
                        <div>
                          <h5 className="fw-bold mb-0">Data Lists</h5>
                          <div className="small text-muted">
                            {selections.length > 0
                              ? `${selections.length} list(s) selected, ~${selectedSegmentCount.toLocaleString()} emails`
                              : 'No lists selected'}
                          </div>
                        </div>
                        <Button variant="outline-primary" onClick={() => setShowListSelectionModal(true)}>
                          Select Lists
                        </Button>
                      </div>
                      <div className="small text-muted mt-auto pt-2">Select one or more email lists and segments to target.</div>
                    </Card.Body>
                  </Card>
                </Col>
                <Col md={6}>
                  <Card className="border-0 shadow-sm rounded-4 overflow-hidden h-100">
                    <Card.Body className="p-4 d-flex flex-column">
                      <div className="d-flex justify-content-between align-items-center mb-3">
                        <div>
                          <h5 className="fw-bold mb-0">Offer</h5>
                          {selectedOfferId ? (
                            <div className="small text-muted">
                              Selected: {offers.find((o) => o.id === selectedOfferId)?.name || selectedOfferId}
                            </div>
                          ) : (
                            <div className="small text-muted">No offer selected</div>
                          )}
                        </div>
                        <Button variant="outline-primary" onClick={() => setShowOfferSelectionModal(true)}>
                          Select Offer
                        </Button>
                      </div>
                      <div className="small text-muted mt-auto pt-2">Choose the offer you want to promote in this campaign.</div>
                    </Card.Body>
                  </Card>
                </Col>
              </Row>
            </Card.Body>
          </Card>

          {/* Step 2: Compose Your Template */}
          <Card className="border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <Card.Header className="bg-success text-white">
              <h5 className="mb-0 fw-bold">📝 Step 2: Compose Your Template</h5>
            </Card.Header>
            <Card.Body className="p-4">
              <Row className="g-4">
                <Col md={6}>
                  <div className="d-flex flex-column h-100">
                  <Form.Group className="mb-3">
                    <Form.Label className="fw-bold">Template Source</Form.Label>
                    <Form.Select
                      value={templateMode}
                      onChange={(e) => setTemplateMode(e.target.value === 'custom' ? 'custom' : 'offer_creative')}
                      className="form-select-lg"
                    >
                      <option value="offer_creative">📄 Use Offer Template</option>
                      <option value="custom">✏️ Custom HTML</option>
                    </Form.Select>
                  </Form.Group>

                  <Form.Group className="mb-3">
                    <Form.Label className="fw-bold">Subject Line</Form.Label>
                    <Form.Control
                      value={subject}
                      onChange={(e) => setSubject(e.target.value)}
                      placeholder="Enter your email subject line"
                    />
                  </Form.Group>

                  {templateMode === 'offer_creative' ? (
                    <>
                      {offerDetail?.creatives && offerDetail.creatives.length > 1 ? (
                        <Form.Group className="mb-3">
                          <Form.Label className="fw-bold">Choose Template</Form.Label>
                          <Form.Select
                            value={offerCreativeId}
                            onChange={(e) => {
                              setOfferCreativeId(e.target.value);
                              setOfferTemplateEdited(false);
                            }}
                            size="sm"
                          >
                            {offerDetail.creatives.map((c) => (
                              <option key={c.id} value={c.id}>
                                {c.filename || c.id} {c.type ? `(${c.type})` : ''}
                              </option>
                            ))}
                          </Form.Select>
                          <div className="small text-muted mt-1">
                            {offerDetail.creatives.length} templates available
                          </div>
                        </Form.Group>
                      ) : offerDetail?.creatives && offerDetail.creatives.length === 1 ? (
                        <div className="mb-3">
                          <div className="small text-muted">
                            Using template: {offerDetail.creatives[0].filename || offerDetail.creatives[0].id}
                          </div>
                        </div>
                      ) : !offerDetail ? (
                        <div className="mb-3">
                          <div className="small text-warning">
                            ⚠️ Unable to load offer templates. You can still use custom HTML below.
                          </div>
                        </div>
                      ) : null}

                      <Form.Group className="mb-3 flex-grow-1 d-flex flex-column">
                        <Form.Label className="fw-bold">Email Content</Form.Label>
                        <Form.Control
                          as="textarea"
                          className="font-monospace small flex-grow-1"
                          value={offerTemplateHtml}
                          onChange={(e) => {
                            setOfferTemplateHtml(e.target.value);
                            setOfferTemplateEdited(true);
                          }}
                          style={{ minHeight: '300px', resize: 'vertical' }}
                          placeholder={offerDetail ? "Edit the offer template content..." : "Enter your custom HTML content..."}
                        />
                        <div className="small text-muted mt-2 d-flex align-items-center justify-content-between">
                          <span>Optional: {'{{LINK}}'} • {'{{EMAIL}}'}</span>
                          <Badge bg={offerTemplateEdited ? 'warning' : 'secondary'}>
                            {offerTemplateEdited ? 'Edited' : (offerDetail ? 'Original' : 'Custom')}
                          </Badge>
                        </div>
                      </Form.Group>

                      {offerTemplateEdited ? (
                        <div className="d-flex gap-2 mb-3">
                          <Button
                            variant="outline-secondary"
                            size="sm"
                            onClick={() => {
                              if (offerDetail?.creatives && offerCreativeId) {
                                const c = offerDetail.creatives.find((x) => x.id === offerCreativeId);
                                setOfferTemplateHtml(String(c?.content || ''));
                              } else {
                                setOfferTemplateHtml('');
                              }
                              setOfferTemplateEdited(false);
                            }}
                          >
                            Reset to {offerDetail ? 'Original' : 'Empty'}
                          </Button>
                        </div>
                      ) : null}
                    </>
                  ) : (
                    <Form.Group className="mb-3 flex-grow-1 d-flex flex-column">
                      <Form.Label className="fw-bold">HTML Content</Form.Label>
                      <Form.Control
                        as="textarea"
                        className="font-monospace small flex-grow-1"
                        value={html}
                        onChange={(e) => setHtml(e.target.value)}
                        placeholder="Enter your custom HTML here..."
                        style={{ minHeight: '400px', resize: 'vertical' }}
                      />
                      <div className="small text-muted mt-2">
                        Optional: {'{{LINK}}'} • {'{{EMAIL}}'}
                      </div>
                    </Form.Group>
                  )}
                  </div>
                </Col>
                <Col md={6}>
                  <div className="d-flex flex-column h-100">
                    <Form.Label className="fw-bold mb-3">📱 Live Preview</Form.Label>
                    <div className="border rounded flex-grow-1" style={{ background: '#fff', minHeight: '500px' }}>
                      <iframe
                        title="template-preview"
                        srcDoc={iframeHtml}
                        style={{ width: '100%', height: '100%', border: '0', minHeight: '500px' }}
                        className="rounded"
                      />
                    </div>
                    <div className="small text-muted mt-2 text-center">
                      Preview updates automatically as you type
                    </div>
                  </div>
                </Col>
              </Row>
            </Card.Body>
          </Card>

          {/* Step 3: Configure Settings */}
          <Card className="border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <Card.Header className="bg-warning text-dark">
              <h5 className="mb-0 fw-bold">⚙️ Step 3: Configure Settings</h5>
            </Card.Header>
            <Card.Body className="p-4">
              <Row className="g-3">
                <Col md={6}>
                  <Form.Group>
                    <Form.Label className="fw-bold">Campaign Name</Form.Label>
                    <Form.Control value={campaignName} onChange={(e) => setCampaignName(e.target.value)} />
                  </Form.Group>
                </Col>
                <Col md={6}>
                  <Form.Group>
                    <Form.Label className="fw-bold">Send Provider</Form.Label>
                    <Form.Control value="Microsoft Graph" disabled />
                    <div className="small text-muted mt-2 d-flex align-items-center justify-content-between">
                      <span>Connect Outlook accounts in Accounts.</span>
                      <Button size="sm" variant="outline-secondary" onClick={() => (window.location.href = '/accounts')}>
                        Open Accounts
                      </Button>
                    </div>
                  </Form.Group>
                </Col>
              </Row>

              <div className="mt-4">
                <div className="fw-bold">Sending Accounts</div>
                <div className="d-flex align-items-center justify-content-between mb-2">
                  <div className="small text-muted">Select which accounts to use for sending.</div>
                  <Button size="sm" variant="outline-secondary" onClick={fetchGraphAccounts}>Refresh Accounts</Button>
                </div>
                <div style={{ maxHeight: 200, overflowY: 'auto' }} className="border rounded p-3 bg-light">
                  {graphAccounts.map((acc) => (
                    <Form.Check
                      key={acc.id}
                      type="checkbox"
                      label={
                        <span>
                          {acc.email} {acc.status !== 'active' && <Badge bg="warning" text="dark" className="ms-2">{acc.status}</Badge>}
                        </span>
                      }
                      checked={selectedGraphAccountIds.includes(acc.id)}
                      disabled={acc.status !== 'active'}
                      onChange={(e) => {
                        const { checked } = e.target;
                        setSelectedGraphAccountIds((prev) => {
                          if (checked) return [...prev, acc.id];
                          return prev.filter((id) => id !== acc.id);
                        });
                      }}
                    />
                  ))}
                  {graphAccounts.length === 0 ? <div className="small text-muted">No accounts found. Please connect them in Accounts page.</div> : null}
                </div>
              </div>

              <Row className="g-3 mt-3">
                <Col md={6}>
                  <Form.Group>
                    <Form.Label className="fw-bold">Emails / minute</Form.Label>
                    <Form.Control type="number" value={emailsPerMinute} onChange={(e) => setEmailsPerMinute(parseInt(e.target.value || '2', 10))} />
                  </Form.Group>
                </Col>
                <Col md={6}>
                  <Form.Group>
                    <Form.Label className="fw-bold">Max Emails to Send</Form.Label>
                    <Form.Control type="number" value={maxEmails} onChange={(e) => setMaxEmails(parseInt(e.target.value || '5000', 10))} />
                  </Form.Group>
                </Col>
              </Row>
            </Card.Body>
          </Card>

          {/* Step 4: Review and Launch */}
          <Card className="border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <Card.Header className="bg-danger text-white">
              <h5 className="mb-0 fw-bold">🚀 Step 4: Review and Launch</h5>
            </Card.Header>
            <Card.Body className="p-4">
              <h5 className="fw-bold mb-3">Suppression Check</h5>
              <div className="mt-3">
                {!selectedOfferId ? (
                  <div className="small text-muted">Pick an offer to continue.</div>
                ) : suppressionChoice === 'undecided' ? (
                  <div className="small text-muted">Choose: process suppression (recommended) or skip and continue.</div>
                ) : suppressionChoice === 'skip' ? (
                  <div className="small text-warning">Suppression skipped.</div>
                ) : suppressionCheck.state === 'running' ? (
                  <div className="small text-muted d-flex align-items-center gap-2">
                    <Spinner size="sm" animation="border" /> Processing suppression…
                  </div>
                ) : suppressionCheck.state === 'error' ? (
                  <div className="small text-danger">Suppression failed: {suppressionCheck.error}</div>
                ) : suppressionCheck.state === 'ok' ? (
                  <Row className="g-3">
                    <Col md={4}>
                      <div className="p-3 bg-light border rounded">
                        <div className="small text-muted">In Segment</div>
                        <div className="h5 mb-0">{suppressionCheck.data?.total_in_segment ?? 0}</div>
                      </div>
                    </Col>
                    <Col md={4}>
                      <div className="p-3 bg-light border rounded">
                        <div className="small text-muted">Suppressed</div>
                        <div className="h5 mb-0">{suppressionCheck.data?.total_suppressed_in_segment ?? 0}</div>
                      </div>
                    </Col>
                    <Col md={4}>
                      <div className="p-3 bg-light border rounded">
                        <div className="small text-muted d-flex align-items-center justify-content-between">
                          <span>Targeted</span>
                          <Badge bg={(suppressionCheck.data?.total_targeted ?? 0) > 0 ? 'success' : 'danger'}>
                            {(suppressionCheck.data?.total_targeted ?? 0) > 0 ? 'Passed' : 'Failed'}
                          </Badge>
                        </div>
                        <div className="h5 mb-0">{suppressionCheck.data?.total_targeted ?? 0}</div>
                      </div>
                    </Col>
                  </Row>
                ) : null}
              </div>
              <div className="d-flex justify-content-end mt-3 gap-2">
                {suppressionCheck.state !== 'ok' && suppressionCheck.state !== 'skipped' && (<Button
                  variant="outline-danger"
                  disabled={!selectedOfferId || busy}
                  onClick={() => {
                    const ok = confirm('Skip suppression for this campaign? This may increase complaints and reduce deliverability.');
                    if (!ok) return;
                    setSuppressionChoice('skip');
                    setSkipSuppression(true);
                    setSuppressionCheck({
                      state: 'skipped',
                      data: {
                        total_in_segment: selectedSegmentCount,
                        total_suppressed_in_segment: 0,
                        total_targeted: selectedSegmentCount
                      }
                    });
                  }}
                >
                  Skip Suppression
                </Button>)}
                {suppressionCheck.state !== 'ok' && (<Button
                  disabled={!selectedOfferId || busy}
                  onClick={async () => {
                    setSuppressionChoice('process');
                    await runSuppressionCheck();
                  }}
                >
                  Process Suppression
                </Button>)}
              </div>

              <hr className="my-4" />

              <h5 className="fw-bold mb-3">Test Send</h5>
              <div className="border rounded p-3 mb-3 bg-light">
                <div className="d-flex gap-2">
                  <Form.Control
                    size="sm"
                    placeholder="test@example.com"
                    value={testEmail}
                    onChange={(e) => setTestEmail(e.target.value)}
                  />
                  <Button
                    size="sm"
                    variant="primary"
                    disabled={testSending || !testEmail.trim() || selectedGraphAccountIds.length === 0}
                    onClick={sendWizardTest}
                  >
                    {testSending ? <Spinner size="sm" animation="border" /> : 'Send Test'}
                  </Button>
                </div>
                {selectedGraphAccountIds.length === 0 && (
                  <div className="text-danger small mt-1">Select accounts in Step 3 first.</div>
                )}
              </div>
            </Card.Body>
          </Card>

          <div className="d-flex justify-content-between align-items-center mt-4">
            <Button variant="outline-secondary" onClick={() => setView('list')}>
              Cancel
            </Button>
            <div className="d-flex gap-2">
              <Button
                variant="outline-primary"
                disabled={busy || (suppressionCheck.state !== 'ok' && suppressionCheck.state !== 'skipped') || (suppressionCheck.data?.total_targeted ?? 0) === 0}
                onClick={async () => {
                  const id = await createCampaign();
                  if (!id) return;
                  await fetchCampaigns();
                  setView('list');
                }}
              >
                {busy ? <Spinner size="sm" animation="border" /> : 'Save Draft'}
              </Button>
              <Button
                variant="success"
                disabled={busy || (suppressionCheck.state !== 'ok' && suppressionCheck.state !== 'skipped') || (suppressionCheck.data?.total_targeted ?? 0) === 0}
                onClick={async () => {
                  const id = await createCampaign();
                  if (!id) return;
                  await startCampaignById(id);
                  await fetchCampaigns();
                  setView('list');
                }}
              >
                {busy ? <Spinner size="sm" animation="border" /> : 'Create & Send'}
              </Button>
            </div>
          </div>
        </>
      )}

      {/* MODALS ARE UNCHANGED, BUT KEPT FOR COMPLETENESS */}

      <Modal show={showTestResultsModal} onHide={() => setShowTestResultsModal(false)} size="lg" centered>
        <Modal.Header closeButton>
          <Modal.Title>Test Send Results</Modal.Title>
        </Modal.Header>
        <Modal.Body>
          {testSendResults.length === 0 ? (
            <p className="text-muted">No test results to display.</p>
          ) : (
            <Table striped bordered hover responsive size="sm">
              <thead>
                <tr>
                  <th>Account</th>
                  <th>Recipient</th>
                  <th>Status</th>
                  <th>Message</th>
                </tr>
              </thead>
              <tbody>
                {testSendResults.map((result, index) => (
                  <tr key={index}>
                    <td>{result.accountEmail}</td>
                    <td>{result.email}</td>
                    <td>
                      <Badge bg={result.status === 'success' ? 'success' : 'danger'}>
                        {result.status.charAt(0).toUpperCase() + result.status.slice(1)}
                      </Badge>
                    </td>
                    <td>
                      <span className={result.status === 'failed' ? 'text-danger' : 'text-success'}>
                        {result.message}
                      </span>
                    </td>
                  </tr>
                ))}
              </tbody>
            </Table>
          )}
        </Modal.Body>
        <Modal.Footer>
          <Button variant="secondary" onClick={() => setShowTestResultsModal(false)}>Close</Button>
        </Modal.Footer>
      </Modal>

      <EmailListSelectionModal
        show={showListSelectionModal}
        onHide={() => setShowListSelectionModal(false)}
        groups={groups}
        initialSelectionsByGroup={selectionsByGroup}
        onSave={(selections) => {
          setSelectionsByGroup(selections);
        }}
      />

      <Modal show={showOfferSelectionModal} onHide={() => setShowOfferSelectionModal(false)} size="lg" centered>
        <Modal.Header closeButton>
          <Modal.Title>Select Offer</Modal.Title>
        </Modal.Header>
        <Modal.Body>
          <Row className="g-3 align-items-end mb-3">
            <Col md={8}>
              <Form.Group>
                <Form.Label>Offer Search</Form.Label>
                <Form.Control value={offerQ} onChange={(e) => setOfferQ(e.target.value)} placeholder="Search offers" />
              </Form.Group>
            </Col>
            <Col md={4} className="d-flex gap-2">
              <Button variant="outline-primary" onClick={fetchOffers} disabled={busy}>
                Search
              </Button>
              <Button variant="outline-secondary" onClick={() => { setOfferQ(''); fetchOffers(); }} disabled={busy}>
                Clear
              </Button>
            </Col>
          </Row>

          <div style={{ maxHeight: 400, overflowY: 'auto' }}>
            <Table hover responsive className="mb-0 align-middle">
              <thead className="bg-light sticky-top">
                <tr>
                  <th>Pick</th>
                  <th>Sponsor</th>
                  <th>Name</th>
                  <th>Reference</th>
                  <th>Supp</th>
                </tr>
              </thead>
              <tbody>
                {offers.map((o) => (
                  <tr key={o.id} onClick={() => setSelectedOfferId(o.id)} style={{ cursor: 'pointer' }}>
                    <td><Form.Check type="radio" name="offerPick" readOnly checked={selectedOfferId === o.id} /></td>
                    <td className="small">{o.sponsor || '-'}</td>
                    <td className="small fw-semibold">{o.name || '-'}</td>
                    <td className="small font-monospace">{o.reference || '-'}</td>
                    <td>{o.supression_link ? <Badge bg="success">Yes</Badge> : <Badge bg="secondary">No</Badge>}</td>
                  </tr>
                ))}
              </tbody>
            </Table>
          </div>
        </Modal.Body>
        <Modal.Footer>
          <Button variant="secondary" onClick={() => setShowOfferSelectionModal(false)}>
            Cancel
          </Button>
          <Button variant="primary" disabled={!selectedOfferId} onClick={() => setShowOfferSelectionModal(false)}>
            Select
          </Button>
        </Modal.Footer>
      </Modal>

      <Modal
        show={showDetail}
        onHide={() => {
          setShowDetail(false);
          setCreatedCampaignId('');
          setProgress(null);
          setAppMetrics(null);
          setFailedLogOpen(false);
          setFailedTotal(0);
          setFailedRows([]);
        }}
        size="lg"
        centered
      >
        <Modal.Header closeButton>
          <Modal.Title>Campaign Details</Modal.Title>
        </Modal.Header>
        <Modal.Body>
          <div className="d-flex justify-content-between align-items-center">
            <div>
              <div className="fw-bold">Campaign</div>
              <div className="small text-muted font-monospace">{createdCampaignId || '-'}</div>
            </div>
            <div className="d-flex gap-2">
                <Button
                  variant="outline-secondary"
                  disabled={!createdCampaignId}
                  onClick={() => {
                    window.open(`/api/password-campaigns/${encodeURIComponent(createdCampaignId)}/export-invites`, '_blank');
                  }}
                >
                  Export Invites CSV
                </Button>
              <Button
                variant="outline-secondary"
                disabled={!createdCampaignId || busy}
                onClick={async () => {
                  const email = prompt('Send a test to which email address?');
                  if (!email) return;
                  const res = await apiFetch(`/api/password-campaigns/${encodeURIComponent(createdCampaignId)}/test`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
                    body: JSON.stringify({ email })
                  });
                  const data = await res.json().catch(() => ({}));
                  if (!res.ok) return alert(String(data.error || 'Test send failed'));
                  alert(`Test sent to ${email} from ${data.from}`);
                }}>
                Send Test
              </Button>
              <Button
                variant="outline-danger"
                disabled={!createdCampaignId || busy}
                onClick={async () => {
                  if (!createdCampaignId) return;
                  if (!confirm('Delete this campaign? This cannot be undone.')) return;
                  await deleteCampaignById(createdCampaignId);
                }}
              >
                Delete
              </Button>
              {appMetrics?.campaignPausedUntil && Number(appMetrics.campaignPausedUntil) > Date.now() ? (
                <Button variant="outline-success" disabled={busy} onClick={resumeCampaign}>
                  Resume
                </Button>
              ) : (
                <Button variant="outline-warning" disabled={busy} onClick={() => pauseCampaign(60)}>
                  Pause 60m
                </Button>
              )}
              <Button
                variant="outline-warning"
                disabled={!createdCampaignId || busy || currentCampaignStatus === 'completed' || currentCampaignStatus === 'stopped'}
                onClick={async () => {
                  if (!createdCampaignId) return;
                  await stopCampaignById(createdCampaignId);
                }}
              >
                Stop
              </Button>
              <Button disabled={!createdCampaignId || busy || currentCampaignStatus === 'completed'} onClick={startCampaign}>
                {busy ? <Spinner size="sm" animation="border" /> : 'Start Sending'}
              </Button>
            </div>
          </div>

          <div className="mt-3">
            <div className="d-flex justify-content-between">
              <div className="small text-muted">{progress?.stage || 'idle'}</div>
              <div className="small text-muted">{progress?.progress || 0}%</div>
            </div>
            <div className="progress mt-2" style={{ height: 10 }}>
              <div className="progress-bar" style={{ width: `${progress?.progress || 0}%` }} />
            </div>
            {progress?.details && (
              <div className="small text-muted mt-2">
                sent: {progress.details.sent || 0} • failed: {progress.details.failed || 0} • remaining:{' '}
                {Math.max(0, Number(progress.details.total || 0) - (Number(progress.details.sent || 0) + Number(progress.details.failed || 0) + Number(progress.details.opened || 0)))} • total:{' '}
                {progress.details.total || 0}
              </div>
            )}
            {progress?.error && <div className="text-danger small mt-2">{progress.error}</div>}
          </div>

          <div className="mt-4">
            <div className="d-flex align-items-center justify-content-between">
              <div className="fw-bold">Sending Apps</div>
              {appMetrics?.paused ? (
                <Badge bg="warning" text="dark">
                  Paused
                </Badge>
              ) : appMetrics?.mode === 'local' ? (
                <Badge bg="info">Local</Badge>
              ) : appMetrics?.redis?.configured && appMetrics?.redis?.ok ? (
                <Badge bg="success">Live</Badge>
              ) : appMetrics?.redis?.configured ? (
                <Badge bg="danger">Redis error</Badge>
              ) : (
                <Badge bg="secondary">Redis not configured</Badge>
              )}
            </div>

            {appMetrics?.mode !== 'local' && appMetrics?.redis?.configured && !appMetrics?.redis?.ok ? (
              <div className="small text-muted mt-2">
                Sending is blocked because Redis is down. Start Redis on the REDIS_URL host/port, then click Resume or Start Sending again.
              </div>
            ) : null}

            {appMetrics?.paused && appMetrics?.pausedUntil ? (
              <div className="small text-muted mt-2">Global pause active until {new Date(Number(appMetrics.pausedUntil)).toLocaleString()}.</div>
            ) : null}

            {Array.isArray(appMetrics?.apps) ? (
              <div className="mt-3">
                <Table size="sm" bordered hover responsive>
                  <thead>
                    <tr>
                      <th>Sender</th>
                      <th>Status</th>
                      <th>Remaining/hr</th>
                      <th>Sent</th>
                      <th>Failed</th>
                      <th>Sending</th>
                      <th>Top errors</th>
                    </tr>
                  </thead>
                  <tbody>
                    {appMetrics.apps.map((a: any) => {
                      const top = Array.isArray(a.topFailureTypes)
                        ? a.topFailureTypes
                            .slice(0, 3)
                            .map((x: any) => `${String(x.type)} (${Number(x.count || 0)})`)
                            .join(', ')
                        : '';
                      return (
                        <tr key={String(a.id)}>
                          <td className="fw-semibold">{String(a.name || a.id)}</td>
                          <td>
                            <Badge bg={String(a.status) === 'active' ? 'success' : 'secondary'}>{String(a.status || 'unknown')}</Badge>
                          </td>
                          <td>{a.remainingThisHour == null ? '-' : Number(a.remainingThisHour)}</td>
                          <td>{Number(a?.counts?.sent || 0) + Number(a?.counts?.opened || 0)}</td>
                          <td>{Number(a?.counts?.failed || 0)}</td>
                          <td>{Number(a?.counts?.sending || 0)}</td>
                          <td className="small text-muted">{top || '-'}</td>
                        </tr>
                      );
                    })}
                  </tbody>
                </Table>
              </div>
            ) : (
              <div className="small text-muted mt-2">No app metrics available yet.</div>
            )}
          </div>

          <div className="mt-4">
            <div className="d-flex align-items-center justify-content-between">
              <div className="fw-bold">Failed Log</div>
              <div className="d-flex gap-2">
                <Button size="sm" variant="outline-secondary" disabled={failedLogLoading} onClick={fetchFailedLog}>
                  {failedLogLoading ? <Spinner size="sm" animation="border" /> : 'Refresh'}
                </Button>
                <Button size="sm" variant="outline-danger" disabled={busy || failedTotal === 0 || !failedLogSupported} onClick={retryFailed}>
                  {busy ? <Spinner size="sm" animation="border" /> : `Retry Failed (${failedTotal})`}
                </Button>
                <Button size="sm" variant="outline-primary" onClick={() => setFailedLogOpen((v) => !v)}>
                  {failedLogOpen ? 'Hide' : 'Show'}
                </Button>
              </div>
            </div>

            {failedLogOpen ? (
              <div className="mt-3">
                {!failedLogSupported ? (
                  <div className="small text-muted mb-2">
                    Failed log endpoint not found (404). Showing a partial view by scanning recipients pages. Restart the API server to enable full failed log + retry.
                  </div>
                ) : null}
                <Table size="sm" bordered hover responsive>
                  <thead>
                    <tr>
                      <th>Email</th>
                      <th>Sender</th>
                      <th>Retries</th>
                      <th>Type</th>
                      <th>Error</th>
                      <th>Last Attempt</th>
                    </tr>
                  </thead>
                  <tbody>
                    {failedRows.map((r: any, idx: number) => {
                      const ts = r.last_attempt_at || r.created_at;
                      const when = ts ? new Date(String(ts)).toLocaleString() : '-';
                      return (
                        <tr key={`${String(r.email)}-${idx}`}>
                          <td className="small">{String(r.email || '')}</td>
                          <td className="small font-monospace">{String(r.clerk_app_id || '-')}</td>
                          <td>{Number(r.retries || 0)}</td>
                          <td className="small">{String(r.last_error_type || 'unknown')}</td>
                          <td className="small text-muted">{String(r.error || '-')}</td>
                          <td className="small text-muted">{when}</td>
                        </tr>
                      );
                    })}
                    {failedRows.length === 0 ? (
                      <tr>
                        <td colSpan={6} className="text-center text-muted py-3">
                          No failed recipients.
                        </td>
                      </tr>
                    ) : null}
                  </tbody>
                </Table>
              </div>
            ) : null}
          </div>
        </Modal.Body>
      </Modal>
    </div>
  );
};
