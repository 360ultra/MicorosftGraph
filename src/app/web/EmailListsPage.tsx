import React, { useEffect, useMemo, useState } from 'react';
import { Button, Card, Form, Modal, Spinner, Table } from 'react-bootstrap';
import { apiFetch } from './api';

type GroupRow = {
  id: string;
  name: string;
  provider?: string;
  isp_id?: string;
  geo_id?: string;
  isp?: string;
  geo?: string;
  status: boolean;
  segments: Record<string, number>;
  created_at: string;
};

type GeoRow = {
  id: string;
  name: string;
  code: string;
  description?: string;
  status: boolean;
};

type IspRow = {
  id: string;
  name: string;
  domain_allow?: string;
  case_type: 'lower' | 'upper';
  ignore_period: boolean;
  status: boolean;
};

const segmentTypes = ['fresh', 'clean', 'opners', 'clickers', 'unsub', 'lead', 'othergeo'];
const flagUrl = (code: string) => {
  const normalized = (code || '').toLowerCase().replace(/[^a-z]/g, '').slice(0, 2);
  if (!normalized) return '';
  return `https://flagcdn.com/24x18/${normalized}.png`;
};

export const EmailListsPage: React.FC = () => {
  const [groups, setGroups] = useState<GroupRow[]>([]);
  const [geos, setGeos] = useState<GeoRow[]>([]);
  const [isps, setIsps] = useState<IspRow[]>([]);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [activeView, setActiveView] = useState<'lists' | 'geos' | 'isps'>('lists');

  const [showCreate, setShowCreate] = useState(false);
  const [createForm, setCreateForm] = useState({ name: '', provider: '', isp_id: '', geo_id: '', status: true });
  const [geoForm, setGeoForm] = useState({ name: '', code: '', description: '', status: true });
  const [ispForm, setIspForm] = useState({ name: '', domain_allow: '', case_type: 'lower' as 'lower' | 'upper', ignore_period: true, status: true });
  const [editingGeoId, setEditingGeoId] = useState<string>('');
  const [editingIspId, setEditingIspId] = useState<string>('');
  const [geoModalMode, setGeoModalMode] = useState<'create' | 'edit' | 'view'>('create');

  const [showUpload, setShowUpload] = useState(false);
  const [uploadTarget, setUploadTarget] = useState<GroupRow | null>(null);
  const [uploadForm, setUploadForm] = useState({
    segmentType: 'fresh',
    duplicatePolicy: 'keep_existing' as 'keep_existing' | 'move_to_new' | 'keep_all',
    file: ''
  });
  const [uploadFile, setUploadFile] = useState<File | null>(null);
  const [uploadFileName, setUploadFileName] = useState('');
  const [uploadResult, setUploadResult] = useState<any>(null);
  const [uploadHistory, setUploadHistory] = useState<any[]>([]);
  const [uploadJobId, setUploadJobId] = useState<string>('');
  const [uploadProgress, setUploadProgress] = useState<{ status: string; progress: number; stage: string; details?: any; error?: string } | null>(null);
  const [blacklistInput, setBlacklistInput] = useState('');
  const [hardbounceInput, setHardbounceInput] = useState('');
  const [blacklistFileName, setBlacklistFileName] = useState('');
  const [hardbounceFileName, setHardbounceFileName] = useState('');
  const [blacklistRows, setBlacklistRows] = useState<any[]>([]);
  const [hardbounceRows, setHardbounceRows] = useState<any[]>([]);
  const [blacklistQ, setBlacklistQ] = useState('');
  const [hardbounceQ, setHardbounceQ] = useState('');
  const [blacklistTotal, setBlacklistTotal] = useState(0);
  const [hardbounceTotal, setHardbounceTotal] = useState(0);
  const [geoSearch, setGeoSearch] = useState('');
  const [geoOnlyActive, setGeoOnlyActive] = useState(false);
  const [geoPage, setGeoPage] = useState(1);
  const [geoPageSize, setGeoPageSize] = useState(25);

  const fetchGroups = async () => {
    setLoading(true);
    try {
      const [gRes, geoRes, ispRes] = await Promise.all([
        apiFetch('/api/email-lists', { headers: { 'x-api-key': 'default-dev-key' } }),
        apiFetch('/api/email-lists/geos', { headers: { 'x-api-key': 'default-dev-key' } }),
        apiFetch('/api/email-lists/isps', { headers: { 'x-api-key': 'default-dev-key' } })
      ]);
      const [gData, geoData, ispData] = await Promise.all([
        gRes.ok ? gRes.json().catch(() => []) : Promise.resolve([]),
        geoRes.ok ? geoRes.json().catch(() => []) : Promise.resolve([]),
        ispRes.ok ? ispRes.json().catch(() => []) : Promise.resolve([])
      ]);
      setGroups(Array.isArray(gData) ? gData : []);
      setGeos(Array.isArray(geoData) ? geoData : []);
      setIsps(Array.isArray(ispData) ? ispData : []);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchGroups();
  }, []);

  useEffect(() => {
    const fetchUploadHistory = async () => {
      if (!uploadTarget) return;
      const res = await apiFetch(`/api/email-lists/upload-results?groupId=${encodeURIComponent(uploadTarget.id)}`, { headers: { 'x-api-key': 'default-dev-key' } });
      if (!res.ok) return;
      const data = await res.json();
      setUploadHistory(Array.isArray(data) ? data : []);
    };
    if (showUpload && uploadTarget) {
      fetchUploadHistory();
      const timer = setInterval(fetchUploadHistory, 3000);
      return () => clearInterval(timer);
    }
  }, [showUpload, uploadTarget]);

  useEffect(() => {
    if (!uploadJobId) return;
    const poll = async () => {
      const res = await apiFetch(`/api/email-lists/upload-progress/${uploadJobId}`, { headers: { 'x-api-key': 'default-dev-key' } });
      if (!res.ok) return;
      const data = await res.json();
      setUploadProgress(data);
      if (data.status === 'completed' && data.details) {
        setUploadResult(data.details);
        const historyRes = await apiFetch(`/api/email-lists/upload-results?groupId=${encodeURIComponent(uploadTarget?.id || '')}`, { headers: { 'x-api-key': 'default-dev-key' } });
        if (historyRes.ok) {
          const h = await historyRes.json();
          setUploadHistory(Array.isArray(h) ? h : []);
        }
        await fetchGroups();
        setUploadJobId('');
      }
      if (data.status === 'failed') {
        alert(data.error || 'Background upload failed');
        setUploadJobId('');
      }
    };
    poll();
    const timer = setInterval(poll, 1200);
    return () => clearInterval(timer);
  }, [uploadJobId, uploadTarget]);

  useEffect(() => {
    const run = async () => {
      const [bRes, hRes, bsRes, hsRes] = await Promise.all([
        apiFetch(`/api/email-lists/blacklist?q=${encodeURIComponent(blacklistQ)}`, { headers: { 'x-api-key': 'default-dev-key' } }),
        apiFetch(`/api/email-lists/hardbounces?q=${encodeURIComponent(hardbounceQ)}`, { headers: { 'x-api-key': 'default-dev-key' } }),
        apiFetch('/api/email-lists/blacklist/stats', { headers: { 'x-api-key': 'default-dev-key' } }),
        apiFetch('/api/email-lists/hardbounces/stats', { headers: { 'x-api-key': 'default-dev-key' } })
      ]);
      if (bRes.ok) setBlacklistRows(await bRes.json());
      if (hRes.ok) setHardbounceRows(await hRes.json());
      if (bsRes.ok) {
        const data = await bsRes.json();
        setBlacklistTotal(Number(data.total || 0));
      }
      if (hsRes.ok) {
        const data = await hsRes.json();
        setHardbounceTotal(Number(data.total || 0));
      }
    };
    run();
  }, [blacklistQ, hardbounceQ]);

  const totals = useMemo(() => {
    let total = 0;
    for (const g of groups) {
      for (const t of segmentTypes) total += Number(g.segments?.[t] || 0);
    }
    return total;
  }, [groups]);

  const geoSummary = useMemo(() => {
    const map = new Map<string, { geo: string; groups: number; emails: number }>();
    for (const g of groups) {
      const key = (g.geo || 'unknown').toLowerCase();
      if (!map.has(key)) map.set(key, { geo: g.geo || 'Unknown', groups: 0, emails: 0 });
      const row = map.get(key)!;
      row.groups += 1;
      row.emails += segmentTypes.reduce((acc, t) => acc + Number(g.segments?.[t] || 0), 0);
    }
    return Array.from(map.values()).sort((a, b) => b.emails - a.emails);
  }, [groups]);

  const filteredGeos = useMemo(() => {
    const q = geoSearch.trim().toLowerCase();
    return geos.filter((g) => {
      if (geoOnlyActive && !g.status) return false;
      if (!q) return true;
      const name = String(g.name || '').toLowerCase();
      const code = String(g.code || '').toLowerCase();
      return name.includes(q) || code.includes(q);
    });
  }, [geos, geoSearch, geoOnlyActive]);

  const geoPageCount = useMemo(() => {
    const size = Math.max(1, geoPageSize);
    return Math.max(1, Math.ceil(filteredGeos.length / size));
  }, [filteredGeos.length, geoPageSize]);

  useEffect(() => {
    if (activeView !== 'geos') return;
    setGeoPage(1);
  }, [geoSearch, geoPageSize, geoOnlyActive, activeView]);

  useEffect(() => {
    if (geoPage > geoPageCount) setGeoPage(geoPageCount);
    if (geoPage < 1) setGeoPage(1);
  }, [geoPage, geoPageCount]);

  const pagedGeos = useMemo(() => {
    const size = Math.max(1, geoPageSize);
    const start = (Math.max(1, geoPage) - 1) * size;
    return filteredGeos.slice(start, start + size);
  }, [filteredGeos, geoPage, geoPageSize]);

  const ispSummary = useMemo(() => {
    const map = new Map<string, { isp: string; groups: number; emails: number }>();
    for (const g of groups) {
      const key = (g.isp || 'unknown').toLowerCase();
      if (!map.has(key)) map.set(key, { isp: g.isp || 'Unknown', groups: 0, emails: 0 });
      const row = map.get(key)!;
      row.groups += 1;
      row.emails += segmentTypes.reduce((acc, t) => acc + Number(g.segments?.[t] || 0), 0);
    }
    return Array.from(map.values()).sort((a, b) => b.emails - a.emails);
  }, [groups]);

  const createGroup = async () => {
    if (!createForm.name.trim()) return;
    setBusy(true);
    try {
      const res = await apiFetch('/api/email-lists', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify(createForm)
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Failed to create list');
        return;
      }
      setShowCreate(false);
      setCreateForm({ name: '', provider: '', isp_id: '', geo_id: '', status: true });
      await fetchGroups();
    } finally {
      setBusy(false);
    }
  };

  const createGeo = async () => {
    if (!geoForm.name.trim() || !geoForm.code.trim()) return;
    setBusy(true);
    try {
      const res = await apiFetch('/api/email-lists/geos', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify(geoForm)
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Failed to create GEO');
        return;
      }
      setGeoForm({ name: '', code: '', description: '', status: true });
      await fetchGroups();
    } finally {
      setBusy(false);
    }
  };

  const saveGeo = async () => {
    if (editingGeoId) {
      setBusy(true);
      try {
        const res = await apiFetch(`/api/email-lists/geos/${editingGeoId}`, {
          method: 'PUT',
          headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
          body: JSON.stringify(geoForm)
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
          alert(data.error || 'Failed to update GEO');
          return;
        }
        setShowCreate(false);
        setEditingGeoId('');
        setGeoForm({ name: '', code: '', description: '', status: true });
        await fetchGroups();
      } finally {
        setBusy(false);
      }
      return;
    }
    await createGeo();
  };

  const editGeo = (g: GeoRow) => {
    setEditingGeoId(g.id);
    setGeoModalMode('edit');
    setGeoForm({
      name: g.name || '',
      code: (g.code || '').toLowerCase(),
      description: g.description || '',
      status: !!g.status
    });
    setShowCreate(true);
  };

  const viewGeo = (g: GeoRow) => {
    setEditingGeoId(g.id);
    setGeoModalMode('view');
    setGeoForm({
      name: g.name || '',
      code: (g.code || '').toLowerCase(),
      description: g.description || '',
      status: !!g.status
    });
    setShowCreate(true);
  };

  const removeGeo = async (id: string) => {
    if (!confirm('Delete this GEO?')) return;
    setBusy(true);
    try {
      const res = await apiFetch(`/api/email-lists/geos/${id}`, { method: 'DELETE', headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Delete GEO failed');
        return;
      }
      await fetchGroups();
    } finally {
      setBusy(false);
    }
  };

  const seedGeos = async () => {
    setBusy(true);
    try {
      const res = await apiFetch('/api/email-lists/geos/seed-all', { method: 'POST', headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Seed failed');
        return;
      }
      alert(`Inserted ${data.inserted || 0} GEO records`);
      await fetchGroups();
    } finally {
      setBusy(false);
    }
  };

  const createIsp = async () => {
    if (!ispForm.name.trim()) return;
    setBusy(true);
    try {
      const res = await apiFetch('/api/email-lists/isps', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify(ispForm)
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Failed to create ISP');
        return;
      }
      setIspForm({ name: '', domain_allow: '', case_type: 'lower', ignore_period: true, status: true });
      await fetchGroups();
    } finally {
      setBusy(false);
    }
  };

  const saveIsp = async () => {
    if (editingIspId) {
      setBusy(true);
      try {
        const res = await apiFetch(`/api/email-lists/isps/${editingIspId}`, {
          method: 'PUT',
          headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
          body: JSON.stringify(ispForm)
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
          alert(data.error || 'Failed to update ISP');
          return;
        }
        setShowCreate(false);
        setEditingIspId('');
        setIspForm({ name: '', domain_allow: '', case_type: 'lower', ignore_period: true, status: true });
        await fetchGroups();
      } finally {
        setBusy(false);
      }
      return;
    }
    await createIsp();
  };

  const editIsp = (i: IspRow) => {
    setEditingIspId(i.id);
    setIspForm({
      name: i.name || '',
      domain_allow: i.domain_allow || '',
      case_type: i.case_type === 'upper' ? 'upper' : 'lower',
      ignore_period: !!i.ignore_period,
      status: !!i.status
    });
    setShowCreate(true);
  };

  const removeIsp = async (id: string) => {
    if (!confirm('Delete this ISP?')) return;
    setBusy(true);
    try {
      const res = await apiFetch(`/api/email-lists/isps/${id}`, { method: 'DELETE', headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Delete ISP failed');
        return;
      }
      await fetchGroups();
    } finally {
      setBusy(false);
    }
  };

  const removeGroup = async (groupId: string) => {
    if (!confirm('Delete this list group and all its segments?')) return;
    setBusy(true);
    try {
      const res = await apiFetch(`/api/email-lists/${groupId}`, { method: 'DELETE', headers: { 'x-api-key': 'default-dev-key' } });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Delete failed');
        return;
      }
      await fetchGroups();
    } finally {
      setBusy(false);
    }
  };

  const runUpload = async () => {
    if (!uploadTarget) return;
    setBusy(true);
    try {
      let res: Response;
      if (uploadFile) {
        const form = new FormData();
        form.set('groupId', uploadTarget.id);
        form.set('segmentType', uploadForm.segmentType);
        form.set('duplicatePolicy', uploadForm.duplicatePolicy);
        form.set('background', 'true');
        form.set('file', uploadFile, uploadFile.name);
        res = await apiFetch('/api/email-lists/upload-file', {
          method: 'POST',
          headers: { 'x-api-key': 'default-dev-key' },
          body: form
        });
      } else {
        if (!uploadForm.file.trim()) {
          alert('Paste emails or CSV content first');
          return;
        }
        res = await apiFetch('/api/email-lists/upload', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
          body: JSON.stringify({
            groupId: uploadTarget.id,
            ...uploadForm,
            background: true
          })
        });
      }

      if (uploadFile && res.status === 404) {
        alert('Upload-file endpoint not found. Restart the API server (npm run dev) and try again.');
        return;
      }

      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.message || data.error || 'Upload failed');
        return;
      }
      if (data.uploadId) {
        setUploadProgress({ status: 'running', progress: 0, stage: 'queued' });
        setUploadJobId(data.uploadId);
        setUploadResult(null);
      } else if (data.details) {
        setUploadResult(data.details);
        const historyRes = await apiFetch(`/api/email-lists/upload-results?groupId=${encodeURIComponent(uploadTarget.id)}`, { headers: { 'x-api-key': 'default-dev-key' } });
        if (historyRes.ok) {
          const h = await historyRes.json();
          setUploadHistory(Array.isArray(h) ? h : []);
        }
        await fetchGroups();
      }
    } finally {
      setBusy(false);
    }
  };

  const importBlacklist = async () => {
    if (!blacklistInput.trim()) return;
    setBusy(true);
    try {
      const res = await apiFetch('/api/email-lists/blacklist', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({ content: blacklistInput })
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Import failed');
        return;
      }
      setBlacklistInput('');
      setBlacklistFileName('');
      setBlacklistQ('');
      const refresh = await apiFetch('/api/email-lists/blacklist', { headers: { 'x-api-key': 'default-dev-key' } });
      if (refresh.ok) setBlacklistRows(await refresh.json());
    } finally {
      setBusy(false);
    }
  };

  const importHardbounces = async () => {
    if (!hardbounceInput.trim()) return;
    setBusy(true);
    try {
      const res = await apiFetch('/api/email-lists/hardbounces', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({ content: hardbounceInput })
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Import failed');
        return;
      }
      setHardbounceInput('');
      setHardbounceFileName('');
      setHardbounceQ('');
      const refresh = await apiFetch('/api/email-lists/hardbounces', { headers: { 'x-api-key': 'default-dev-key' } });
      if (refresh.ok) setHardbounceRows(await refresh.json());
    } finally {
      setBusy(false);
    }
  };

  const removeBlacklistRow = async (email: string) => {
    setBusy(true);
    try {
      const res = await apiFetch('/api/email-lists/blacklist', {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({ email })
      });
      if (!res.ok) return;
      setBlacklistRows((prev) => prev.filter((r) => r.email !== email));
    } finally {
      setBusy(false);
    }
  };

  const removeHardbounceRow = async (email: string) => {
    setBusy(true);
    try {
      const res = await apiFetch('/api/email-lists/hardbounces', {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({ email })
      });
      if (!res.ok) return;
      setHardbounceRows((prev) => prev.filter((r) => r.email !== email));
    } finally {
      setBusy(false);
    }
  };

  const clearBlacklistAll = async () => {
    if (!confirm('Clear all blacklist emails?')) return;
    setBusy(true);
    try {
      const res = await apiFetch('/api/email-lists/blacklist/all', { method: 'DELETE', headers: { 'x-api-key': 'default-dev-key' } });
      if (!res.ok) return;
      setBlacklistRows([]);
      setBlacklistTotal(0);
    } finally {
      setBusy(false);
    }
  };

  const clearHardbounceAll = async () => {
    if (!confirm('Clear all hardbounce emails?')) return;
    setBusy(true);
    try {
      const res = await apiFetch('/api/email-lists/hardbounces/all', { method: 'DELETE', headers: { 'x-api-key': 'default-dev-key' } });
      if (!res.ok) return;
      setHardbounceRows([]);
      setHardbounceTotal(0);
    } finally {
      setBusy(false);
    }
  };

  const downloadSuppression = async (kind: 'blacklist' | 'hardbounces') => {
    const res = await apiFetch(`/api/email-lists/${kind}/export`, { headers: { 'x-api-key': 'default-dev-key' } });
    if (!res.ok) {
      const data = await res.json().catch(() => ({}));
      alert(data.error || 'Download failed');
      return;
    }
    const blob = await res.blob();
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = kind === 'blacklist' ? 'blacklist.txt' : 'hardbounces.txt';
    document.body.appendChild(a);
    a.click();
    a.remove();
    window.URL.revokeObjectURL(url);
  };

  const downloadGroup = async (groupId: string, mode: 'regular' | 'md5') => {
    const res = await apiFetch(`/api/email-lists/${groupId}/download?mode=${mode}`, { headers: { 'x-api-key': 'default-dev-key' } });
    if (!res.ok) {
      const data = await res.json().catch(() => ({}));
      alert(data.error || 'Download failed');
      return;
    }
    const blob = await res.blob();
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `${groupId}-${mode}.txt`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    window.URL.revokeObjectURL(url);
  };

  const removeDuplicates = async (groupId: string) => {
    setBusy(true);
    try {
      const res = await apiFetch(`/api/email-lists/${groupId}/remove-duplicates`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({})
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Failed');
        return;
      }
      alert(`Removed ${data.removed || 0} duplicates`);
      await fetchGroups();
    } finally {
      setBusy(false);
    }
  };

  const splitGroup = async (groupId: string) => {
    const parts = prompt('Split fresh list into how many parts? (1-10)', '2');
    if (!parts) return;
    setBusy(true);
    try {
      const res = await apiFetch(`/api/email-lists/${groupId}/split`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-api-key': 'default-dev-key' },
        body: JSON.stringify({ parts: Number(parts) })
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        alert(data.error || 'Split failed');
        return;
      }
      alert(`Created ${data.created} list parts, moved ${data.moved} emails`);
      await fetchGroups();
    } finally {
      setBusy(false);
    }
  };

  if (loading) {
    return (
      <div className="d-flex align-items-center justify-content-center vh-100">
        <Spinner animation="border" variant="primary" />
      </div>
    );
  }

  return (
    <div className="fade-in animate-in slide-in-from-bottom-4 duration-700">
      <header className="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h2 className="display-6 fw-bold text-dark mb-1">Email Lists</h2>
          <p className="text-muted fw-medium mb-0">{groups.length} groups · {totals} total emails</p>
        </div>
        <div className="d-flex gap-2">
          <Button variant="outline-secondary" className="fw-bold" onClick={fetchGroups} disabled={busy}>
            Refresh
          </Button>
          {activeView === 'geos' && (
            <Button variant="outline-primary" className="fw-bold" onClick={seedGeos} disabled={busy}>
              Seed GEOs
            </Button>
          )}
          <Button
            variant="primary"
            className="fw-bold"
            onClick={() => {
              setEditingGeoId('');
              setEditingIspId('');
              if (activeView === 'geos') {
                setGeoModalMode('create');
                setGeoForm({ name: '', code: '', description: '', status: true });
              }
              if (activeView === 'isps') setIspForm({ name: '', domain_allow: '', case_type: 'lower', ignore_period: true, status: true });
              setShowCreate(true);
            }}
            disabled={busy}
          >
            {activeView === 'lists' ? 'New List Group' : activeView === 'geos' ? 'New GEO' : 'New ISP'}
          </Button>
        </div>
      </header>

      <Card className="border-0 shadow-sm rounded-4 overflow-hidden">
        <Card.Header className="bg-white border-bottom">
          <div className="btn-group" role="group" aria-label="email-list-views">
            <Button size="sm" variant={activeView === 'lists' ? 'primary' : 'outline-primary'} onClick={() => setActiveView('lists')}>
              Lists
            </Button>
            <Button size="sm" variant={activeView === 'geos' ? 'primary' : 'outline-primary'} onClick={() => setActiveView('geos')}>
              GEOs
            </Button>
            <Button size="sm" variant={activeView === 'isps' ? 'primary' : 'outline-primary'} onClick={() => setActiveView('isps')}>
              ISPs
            </Button>
          </div>
        </Card.Header>

        {activeView === 'lists' && (
        <Table hover responsive className="mb-0 align-middle">
          <thead className="bg-light">
            <tr>
              <th className="px-3 py-3">List ID</th>
              <th className="px-3 py-3">Provider / ISP / GEO</th>
              <th className="px-3 py-3">Segments</th>
              <th className="px-3 py-3">Actions</th>
            </tr>
          </thead>
          <tbody>
            {groups.map((g) => (
              <tr key={g.id}>
                <td className="px-3 py-3">
                  <div className="fw-bold">{g.name}</div>
                  <div className="small text-muted">{g.id}</div>
                </td>
                <td className="px-3 py-3 small">
                  <div>Provider: {g.provider || '-'}</div>
                  <div>ISP: {g.isp || '-'}</div>
                  <div>GEO: {g.geo || '-'}</div>
                </td>
                <td className="px-3 py-3">
                  <div className="d-flex flex-wrap gap-1">
                    {segmentTypes.map((t) => (
                      <span key={t} className="badge bg-secondary">
                        {t}: {Number(g.segments?.[t] || 0)}
                      </span>
                    ))}
                  </div>
                </td>
                <td className="px-3 py-3">
                  <div className="d-flex flex-wrap gap-2">
                    <Button
                      size="sm"
                      variant="outline-primary"
                      onClick={() => {
                        setUploadTarget(g);
                        setUploadResult(null);
                        setShowUpload(true);
                      }}
                    >
                      Upload
                    </Button>
                    <Button size="sm" variant="outline-success" onClick={() => downloadGroup(g.id, 'regular')}>
                      Download
                    </Button>
                    <Button size="sm" variant="outline-dark" onClick={() => downloadGroup(g.id, 'md5')}>
                      Download MD5
                    </Button>
                    <Button size="sm" variant="outline-warning" onClick={() => removeDuplicates(g.id)}>
                      Remove Duplicates
                    </Button>
                    <Button size="sm" variant="outline-info" onClick={() => splitGroup(g.id)}>
                      Split
                    </Button>
                    <Button size="sm" variant="outline-danger" onClick={() => removeGroup(g.id)}>
                      Delete
                    </Button>
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </Table>
        )}

        {activeView === 'lists' && groups.length === 0 && (
          <div className="py-5 text-center text-muted">No email list groups yet</div>
        )}

        {activeView === 'geos' && (
          <>
          <div className="p-3 border-bottom bg-white d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <div className="d-flex gap-2 align-items-center flex-wrap">
              <Form.Control
                size="sm"
                style={{ maxWidth: 320 }}
                placeholder="Search GEO by name or code"
                value={geoSearch}
                onChange={(e) => setGeoSearch(e.target.value)}
              />
              <Form.Check
                type="switch"
                id="geo-only-active"
                className="ms-1"
                label="Only active"
                checked={geoOnlyActive}
                onChange={(e) => setGeoOnlyActive(e.target.checked)}
              />
              <Form.Select
                size="sm"
                style={{ width: 110 }}
                value={geoPageSize}
                onChange={(e) => setGeoPageSize(parseInt(e.target.value, 10) || 25)}
              >
                {[10, 25, 50, 100].map((n) => (
                  <option key={n} value={n}>
                    {n}/page
                  </option>
                ))}
              </Form.Select>
              <div className="small text-muted">
                {filteredGeos.length} items
              </div>
            </div>
            <div className="d-flex gap-2 align-items-center">
              <Button size="sm" variant="outline-secondary" disabled={geoPage <= 1} onClick={() => setGeoPage((p) => Math.max(1, p - 1))}>
                Prev
              </Button>
              <div className="small text-muted">
                Page {geoPage} / {geoPageCount}
              </div>
              <Button size="sm" variant="outline-secondary" disabled={geoPage >= geoPageCount} onClick={() => setGeoPage((p) => Math.min(geoPageCount, p + 1))}>
                Next
              </Button>
            </div>
          </div>
          <Table hover responsive className="mb-0 align-middle">
            <thead className="bg-light">
              <tr>
                <th className="px-3 py-3">GEO</th>
                <th className="px-3 py-3">Code</th>
                <th className="px-3 py-3">Status</th>
                <th className="px-3 py-3">List Groups</th>
                <th className="px-3 py-3">Total Emails</th>
                <th className="px-3 py-3">Actions</th>
              </tr>
            </thead>
            <tbody>
              {pagedGeos.map((g) => {
                const sum = geoSummary.find((x) => x.geo.toLowerCase() === g.name.toLowerCase());
                const img = flagUrl(g.code);
                return (
                <tr key={g.id}>
                  <td className="px-3 py-3 fw-semibold">
                    <span className="d-inline-flex align-items-center">
                      {img ? (
                        <img src={img} alt={g.code} width={20} height={14} style={{ objectFit: 'cover' }} className="me-2 border rounded" loading="lazy" />
                      ) : (
                        <span className="me-2 border rounded" style={{ width: 20, height: 14, display: 'inline-block' }} />
                      )}
                      {g.name}
                    </span>
                  </td>
                  <td className="px-3 py-3"><span className="badge bg-light text-dark border text-uppercase">{g.code}</span></td>
                  <td className="px-3 py-3"><span className={`badge ${g.status ? 'bg-success' : 'bg-secondary'}`}>{g.status ? 'Active' : 'Inactive'}</span></td>
                  <td className="px-3 py-3">{sum?.groups || 0}</td>
                  <td className="px-3 py-3">{sum?.emails || 0}</td>
                  <td className="px-3 py-3">
                    <div className="d-flex gap-2">
                      <Button size="sm" variant="outline-secondary" onClick={() => viewGeo(g)}>Show</Button>
                      <Button size="sm" variant="outline-primary" onClick={() => editGeo(g)}>Edit</Button>
                    </div>
                  </td>
                </tr>
              )})}
            </tbody>
          </Table>
          </>
        )}

        {activeView === 'isps' && (
          <Table hover responsive className="mb-0 align-middle">
            <thead className="bg-light">
              <tr>
                <th className="px-3 py-3">ISP</th>
                <th className="px-3 py-3">Domain Allow</th>
                <th className="px-3 py-3">Case</th>
                <th className="px-3 py-3">Ignore Period</th>
                <th className="px-3 py-3">List Groups</th>
                <th className="px-3 py-3">Total Emails</th>
                <th className="px-3 py-3">Actions</th>
              </tr>
            </thead>
            <tbody>
              {isps.map((i) => {
                const sum = ispSummary.find((x) => x.isp.toLowerCase() === i.name.toLowerCase());
                return (
                <tr key={i.id}>
                  <td className="px-3 py-3 fw-semibold">{i.name}</td>
                  <td className="px-3 py-3 small">{i.domain_allow || '-'}</td>
                  <td className="px-3 py-3"><span className="badge bg-light text-dark border text-uppercase">{i.case_type}</span></td>
                  <td className="px-3 py-3">
                    <span className={`badge ${i.ignore_period ? 'bg-success' : 'bg-secondary'}`}>{i.ignore_period ? 'Yes' : 'No'}</span>
                  </td>
                  <td className="px-3 py-3">{sum?.groups || 0}</td>
                  <td className="px-3 py-3">{sum?.emails || 0}</td>
                  <td className="px-3 py-3">
                    <div className="d-flex gap-2">
                      <Button size="sm" variant="outline-primary" onClick={() => editIsp(i)}>Edit</Button>
                      <Button size="sm" variant="outline-danger" onClick={() => removeIsp(i.id)}>Delete</Button>
                    </div>
                  </td>
                </tr>
              )})}
            </tbody>
          </Table>
        )}
      </Card>

      <div className="row g-3 mt-1">
        <div className="col-12 col-lg-6">
          <Card className="border-0 shadow-sm rounded-4">
            <Card.Body>
              <div className="d-flex justify-content-between align-items-center mb-2">
                <h5 className="fw-bold mb-0">Blacklist</h5>
                <span className="badge bg-danger">{blacklistTotal}</span>
              </div>
              <div className="d-flex gap-2 mb-2">
                <Form.Control placeholder="Search email" value={blacklistQ} onChange={(e) => setBlacklistQ(e.target.value)} />
              </div>
              <Form.Control
                type="file"
                accept=".txt,.csv,text/plain,text/csv"
                className="mb-2"
                onChange={(e) => {
                  const f = e.target.files?.[0];
                  if (!f) return;
                  setBlacklistFileName(f.name);
                  const reader = new FileReader();
                  reader.onload = () => {
                    const txt = typeof reader.result === 'string' ? reader.result : '';
                    setBlacklistInput(txt);
                  };
                  reader.readAsText(f);
                }}
              />
              {blacklistFileName && <div className="small text-muted mb-2">{blacklistFileName}</div>}
              <Form.Control
                as="textarea"
                rows={4}
                className="font-monospace small mb-2"
                placeholder={'Paste emails (newline/comma/semicolon)'}
                value={blacklistInput}
                onChange={(e) => setBlacklistInput(e.target.value)}
              />
              <div className="d-flex flex-wrap gap-2">
                <Button size="sm" variant="outline-danger" onClick={importBlacklist} disabled={busy}>Import to Blacklist</Button>
                <Button size="sm" variant="outline-secondary" onClick={() => downloadSuppression('blacklist')}>Download</Button>
                <Button size="sm" variant="outline-dark" onClick={clearBlacklistAll} disabled={busy}>Clear All</Button>
              </div>
              <div style={{ maxHeight: 180, overflowY: 'auto' }} className="mt-3">
                <Table size="sm" className="mb-0">
                  <tbody>
                    {blacklistRows.map((r) => (
                      <tr key={r.email}>
                        <td className="small font-monospace">{r.email}</td>
                        <td className="text-end">
                          <Button size="sm" variant="outline-secondary" onClick={() => removeBlacklistRow(r.email)}>x</Button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </Table>
              </div>
            </Card.Body>
          </Card>
        </div>
        <div className="col-12 col-lg-6">
          <Card className="border-0 shadow-sm rounded-4">
            <Card.Body>
              <div className="d-flex justify-content-between align-items-center mb-2">
                <h5 className="fw-bold mb-0">Hardbounces</h5>
                <span className="badge bg-warning text-dark">{hardbounceTotal}</span>
              </div>
              <div className="d-flex gap-2 mb-2">
                <Form.Control placeholder="Search email" value={hardbounceQ} onChange={(e) => setHardbounceQ(e.target.value)} />
              </div>
              <Form.Control
                type="file"
                accept=".txt,.csv,text/plain,text/csv"
                className="mb-2"
                onChange={(e) => {
                  const f = e.target.files?.[0];
                  if (!f) return;
                  setHardbounceFileName(f.name);
                  const reader = new FileReader();
                  reader.onload = () => {
                    const txt = typeof reader.result === 'string' ? reader.result : '';
                    setHardbounceInput(txt);
                  };
                  reader.readAsText(f);
                }}
              />
              {hardbounceFileName && <div className="small text-muted mb-2">{hardbounceFileName}</div>}
              <Form.Control
                as="textarea"
                rows={4}
                className="font-monospace small mb-2"
                placeholder={'Paste emails (newline/comma/semicolon)'}
                value={hardbounceInput}
                onChange={(e) => setHardbounceInput(e.target.value)}
              />
              <div className="d-flex flex-wrap gap-2">
                <Button size="sm" variant="outline-warning" onClick={importHardbounces} disabled={busy}>Import to Hardbounces</Button>
                <Button size="sm" variant="outline-secondary" onClick={() => downloadSuppression('hardbounces')}>Download</Button>
                <Button size="sm" variant="outline-dark" onClick={clearHardbounceAll} disabled={busy}>Clear All</Button>
              </div>
              <div style={{ maxHeight: 180, overflowY: 'auto' }} className="mt-3">
                <Table size="sm" className="mb-0">
                  <tbody>
                    {hardbounceRows.map((r) => (
                      <tr key={r.email}>
                        <td className="small font-monospace">{r.email}</td>
                        <td className="text-end">
                          <Button size="sm" variant="outline-secondary" onClick={() => removeHardbounceRow(r.email)}>x</Button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </Table>
              </div>
            </Card.Body>
          </Card>
        </div>
      </div>

      <Modal show={showCreate} onHide={() => setShowCreate(false)} centered>
        <Modal.Header closeButton>
          <Modal.Title>
            {activeView === 'lists'
              ? 'Create Email List Group'
              : activeView === 'geos'
                ? (editingGeoId ? 'Edit GEO' : 'Create GEO')
                : (editingIspId ? 'Edit ISP' : 'Create ISP')}
          </Modal.Title>
        </Modal.Header>
        <Modal.Body>
          {activeView === 'lists' && (
            <>
              <Form.Group className="mb-3">
                <Form.Label>List Name</Form.Label>
                <Form.Control value={createForm.name} onChange={(e) => setCreateForm({ ...createForm, name: e.target.value })} />
              </Form.Group>
              <Form.Group className="mb-3">
                <Form.Label>Provider</Form.Label>
                <Form.Control value={createForm.provider} onChange={(e) => setCreateForm({ ...createForm, provider: e.target.value })} />
              </Form.Group>
              <Form.Group className="mb-3">
                <Form.Label>ISP</Form.Label>
                <Form.Select value={createForm.isp_id} onChange={(e) => setCreateForm({ ...createForm, isp_id: e.target.value })}>
                  <option value="">Select ISP</option>
                  {isps.map((i) => <option key={i.id} value={i.id}>{i.name}</option>)}
                </Form.Select>
              </Form.Group>
              <Form.Group className="mb-3">
                <Form.Label>GEO</Form.Label>
                <Form.Select value={createForm.geo_id} onChange={(e) => setCreateForm({ ...createForm, geo_id: e.target.value })}>
                  <option value="">Select GEO</option>
                  {geos
                    .filter((g) => g.status || g.id === createForm.geo_id)
                    .map((g) => <option key={g.id} value={g.id}>{g.name} ({g.code})</option>)}
                </Form.Select>
                {createForm.geo_id && (() => {
                  const selected = geos.find((x) => x.id === createForm.geo_id);
                  if (!selected) return null;
                  const img = flagUrl(selected.code);
                  return (
                    <div className="small text-muted mt-2 d-flex align-items-center gap-2">
                      {img && <img src={img} alt={selected.code} width={20} height={14} style={{ objectFit: 'cover' }} className="border rounded" loading="lazy" />}
                      <span>{selected.name} ({selected.code})</span>
                    </div>
                  );
                })()}
              </Form.Group>
              <Form.Check
                type="switch"
                label="Active"
                checked={createForm.status}
                onChange={(e) => setCreateForm({ ...createForm, status: e.target.checked })}
              />
            </>
          )}

          {activeView === 'geos' && (
            <>
              <Form.Group className="mb-3">
                <Form.Label>Name</Form.Label>
                <Form.Control disabled={geoModalMode === 'view'} value={geoForm.name} onChange={(e) => setGeoForm({ ...geoForm, name: e.target.value })} />
              </Form.Group>
              <Form.Group className="mb-3">
                <Form.Label>Code</Form.Label>
                <Form.Control disabled={geoModalMode === 'view'} value={geoForm.code} onChange={(e) => setGeoForm({ ...geoForm, code: e.target.value.toLowerCase() })} />
              </Form.Group>
              <Form.Group className="mb-3">
                <Form.Label>Description</Form.Label>
                <Form.Control disabled={geoModalMode === 'view'} value={geoForm.description} onChange={(e) => setGeoForm({ ...geoForm, description: e.target.value })} />
              </Form.Group>
              <Form.Check
                type="switch"
                label="Active"
                disabled={geoModalMode === 'view'}
                checked={geoForm.status}
                onChange={(e) => setGeoForm({ ...geoForm, status: e.target.checked })}
              />
            </>
          )}

          {activeView === 'isps' && (
            <>
              <Form.Group className="mb-3">
                <Form.Label>Name</Form.Label>
                <Form.Control value={ispForm.name} onChange={(e) => setIspForm({ ...ispForm, name: e.target.value })} />
              </Form.Group>
              <Form.Group className="mb-3">
                <Form.Label>Domain Allow</Form.Label>
                <Form.Control value={ispForm.domain_allow} onChange={(e) => setIspForm({ ...ispForm, domain_allow: e.target.value })} placeholder="gmail.com,yahoo.com" />
              </Form.Group>
              <Form.Group className="mb-3">
                <Form.Label>Case Type</Form.Label>
                <Form.Select value={ispForm.case_type} onChange={(e) => setIspForm({ ...ispForm, case_type: (e.target.value === 'upper' ? 'upper' : 'lower') })}>
                  <option value="lower">lower</option>
                  <option value="upper">upper</option>
                </Form.Select>
              </Form.Group>
              <Form.Check
                type="switch"
                label="Ignore Period"
                checked={ispForm.ignore_period}
                onChange={(e) => setIspForm({ ...ispForm, ignore_period: e.target.checked })}
                className="mb-2"
              />
              <Form.Check
                type="switch"
                label="Active"
                checked={ispForm.status}
                onChange={(e) => setIspForm({ ...ispForm, status: e.target.checked })}
              />
            </>
          )}
        </Modal.Body>
        <Modal.Footer>
          <Button variant="secondary" onClick={() => setShowCreate(false)}>Cancel</Button>
          {activeView !== 'geos' || geoModalMode !== 'view' ? (
            <Button
              variant="primary"
              disabled={busy}
              onClick={activeView === 'lists' ? createGroup : activeView === 'geos' ? saveGeo : saveIsp}
            >
              {activeView === 'lists' ? 'Create' : activeView === 'geos' ? (editingGeoId ? 'Save' : 'Create') : (editingIspId ? 'Save' : 'Create')}
            </Button>
          ) : (
            <Button variant="primary" onClick={() => setShowCreate(false)}>Close</Button>
          )}
        </Modal.Footer>
      </Modal>

      <Modal show={showUpload} onHide={() => setShowUpload(false)} size="lg" centered>
        <Modal.Header closeButton>
          <Modal.Title>Upload Emails {uploadTarget ? `→ ${uploadTarget.name}` : ''}</Modal.Title>
        </Modal.Header>
        <Modal.Body>
          {uploadTarget && (() => {
            const isp = isps.find((x) => x.id === uploadTarget.isp_id) || null;
            const domains = String(isp?.domain_allow || '').split(',').map((d) => d.trim()).filter(Boolean);
            return (
              <div className="mb-3 p-2 border rounded bg-light small">
                <div><span className="fw-semibold">ISP:</span> {isp?.name || uploadTarget.isp || '-'}</div>
                <div><span className="fw-semibold">Allowed domains:</span> {domains.length ? domains.join(', ') : 'all'}</div>
                <div><span className="fw-semibold">Ignore period:</span> {isp ? (isp.ignore_period ? 'Yes' : 'No') : '-'}</div>
              </div>
            );
          })()}
          <Form.Group className="mb-3">
            <Form.Label>Segment</Form.Label>
            <Form.Select value={uploadForm.segmentType} onChange={(e) => setUploadForm({ ...uploadForm, segmentType: e.target.value })}>
              {segmentTypes.map((t) => <option key={t} value={t}>{t}</option>)}
            </Form.Select>
          </Form.Group>
          <Form.Group className="mb-3">
            <Form.Label>Duplicates policy</Form.Label>
            <Form.Select
              value={uploadForm.duplicatePolicy}
              onChange={(e) => setUploadForm({ ...uploadForm, duplicatePolicy: (e.target.value as any) })}
            >
              <option value="keep_existing">Keep original lists (skip duplicates in this upload)</option>
              <option value="move_to_new">Move duplicates to this list (remove from other lists)</option>
              <option value="keep_all">Keep duplicates everywhere (do not remove)</option>
            </Form.Select>
          </Form.Group>
          <Form.Group>
            <Form.Label>Email file content</Form.Label>
            <div className="d-flex gap-2 mb-2">
              <Form.Control
                type="file"
                accept=".txt,.csv,text/plain,text/csv"
                onChange={(e) => {
                  const f = e.target.files?.[0];
                  if (!f) {
                    setUploadFile(null);
                    setUploadFileName('');
                    return;
                  }
                  setUploadFile(f);
                  setUploadFileName(f.name);
                }}
              />
            </div>
            {uploadFileName && <div className="small text-muted mb-2">{uploadFileName}</div>}
            <Form.Control
              as="textarea"
              rows={12}
              value={uploadForm.file}
              onChange={(e) => setUploadForm({ ...uploadForm, file: e.target.value })}
              placeholder={'email@example.com\nanother@example.com\nor CSV with email column'}
              className="font-monospace small"
            />
          </Form.Group>
          {uploadResult && (
            <div className="mt-3 p-3 bg-light rounded border small">
              <div>Inserted: {uploadResult.inserted}</div>
              <div>Already Exists: {uploadResult.already_exists}</div>
              <div>Blacklist: {uploadResult.blacklist}</div>
              <div>Hardbounces: {uploadResult.hardbounces}</div>
              <div>Duplicates: {uploadResult.duplicats}</div>
              <div>Other Domains: {uploadResult.other_domains}</div>
            </div>
          )}
          {uploadProgress && uploadProgress.status === 'running' && (
            <div className="mt-3 p-3 bg-light rounded border small">
              <div className="d-flex justify-content-between">
                <span>Background upload</span>
                <span>{uploadProgress.progress}%</span>
              </div>
              <div className="progress mt-2" style={{ height: 10 }}>
                <div className="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style={{ width: `${uploadProgress.progress}%` }} />
              </div>
              <div className="text-muted mt-1">{uploadProgress.stage}</div>
            </div>
          )}
          {uploadHistory.length > 0 && (
            <div className="mt-3 p-2 bg-white border rounded" style={{ maxHeight: 180, overflowY: 'auto' }}>
              <div className="fw-bold small mb-2">Recent upload runs</div>
              <Table size="sm" className="mb-0">
                <thead>
                  <tr>
                    <th>Time</th>
                    <th>Segment</th>
                    <th>Inserted</th>
                    <th>Dup</th>
                    <th>BL</th>
                    <th>HB</th>
                  </tr>
                </thead>
                <tbody>
                  {uploadHistory.map((h) => (
                    <tr key={h.id}>
                      <td className="small">{h.created_at ? new Date(h.created_at).toLocaleTimeString() : '-'}</td>
                      <td className="small">{h.segment_type}</td>
                      <td className="small">{h.inserted_count}</td>
                      <td className="small">{h.duplicated}</td>
                      <td className="small">{h.black_listed}</td>
                      <td className="small">{h.bounced}</td>
                    </tr>
                  ))}
                </tbody>
              </Table>
            </div>
          )}
        </Modal.Body>
        <Modal.Footer>
          <Button variant="secondary" onClick={() => setShowUpload(false)}>Close</Button>
          <Button variant="primary" disabled={busy} onClick={runUpload}>Upload</Button>
        </Modal.Footer>
      </Modal>
    </div>
  );
};
