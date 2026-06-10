import React, { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { apiFetch } from './api';

export const Dashboard: React.FC = () => {
  const [logs, setLogs] = useState<string[]>([]);
  const [accounts, setAccounts] = useState<any[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [jobs, setJobs] = useState<Record<string, any[]>>({});
  const [uploading, setUploading] = useState(false);

  const fetchAccounts = async () => {
    try {
      const response = await apiFetch('/api/accounts', {
        headers: { 'x-api-key': 'default-dev-key' }
      });
      const data = await response.json();
      setAccounts(data);
      data.forEach((acc: any) => fetchJobs(acc.id));
    } catch (e: any) {
      addLog(`[ERROR] Failed to fetch accounts: ${e.message}`);
    } finally {
      setLoading(false);
    }
  };

  const fetchJobs = async (accountId: string) => {
    try {
      const res = await apiFetch(`/api/accounts/${accountId}/jobs`, {
        headers: { 'x-api-key': 'default-dev-key' }
      });
      const data = await res.json();
      setJobs(prev => ({ ...prev, [accountId]: data }));
    } catch (e) {
      console.error(`Failed to fetch jobs for ${accountId}`, e);
    }
  };

  useEffect(() => {
    fetchAccounts();
    const interval = setInterval(() => {
      accounts.forEach(acc => fetchJobs(acc.id));
    }, 5000);
    return () => clearInterval(interval);
  }, [accounts.length]);

  const addLog = (message: string) => {
    const timestamp = new Date().toLocaleTimeString();
    setLogs(prev => [`[${timestamp}] ${message}`, ...prev].slice(0, 50));
  };

  const triggerAction = async (accountId: string, actionType: string) => {
    addLog(`[${accountId}] Queuing ${actionType}...`);
    try {
      const response = await apiFetch(`/api/accounts/${accountId}/${actionType}`, {
        method: 'POST',
        headers: { 'x-api-key': 'default-dev-key' }
      });
      const data = await response.json();
      addLog(`[${accountId}] Job queued: ${data.jobId}`);
    } catch (e: any) {
      addLog(`[${accountId}] Error: ${e.message}`);
    }
  };

  const handleFileUpload = async (e: React.ChangeEvent<HTMLInputElement>) => {
    if (!e.target.files?.[0]) return;
    setUploading(true);
    const formData = new FormData();
    formData.append('file', e.target.files[0]);
    try {
      const res = await apiFetch('/api/upload', {
        method: 'POST',
        headers: { 'x-api-key': 'default-dev-key' },
        body: formData
      });
      const data = await res.json();
      addLog(`[UPLOAD] ${data.message || data.error}`);
    } catch (e: any) {
      addLog(`[UPLOAD ERROR] ${e.message}`);
    } finally {
      setUploading(false);
    }
  };

  if (loading) return (
    <div className="min-h-screen bg-gray-50 flex items-center justify-center">
      <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
    </div>
  );

  return (
    <div className="min-h-screen bg-gray-50 p-6">
      {/* Header */}
      <header className="max-w-7xl mx-auto flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
          <h1 className="text-3xl font-bold text-gray-900">Control Panel</h1>
          <p className="text-gray-500">Enterprise Orchestration Dashboard</p>
        </div>
        <div className="flex items-center gap-4">
          <div className="bg-white p-3 rounded-lg shadow-sm border border-gray-200 flex items-center gap-3">
            <span className="text-xs font-semibold text-gray-500 uppercase tracking-wider">Data Import</span>
            <input 
              type="file" 
              onChange={handleFileUpload} 
              className="text-xs file:mr-4 file:py-1 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
              accept=".csv,.json"
              disabled={uploading}
            />
          </div>
          <Link to="/accounts" className="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium transition-colors shadow-sm">
            Manage Pool
          </Link>
        </div>
      </header>

      <main className="max-w-7xl mx-auto space-y-8">
        {accounts.length === 0 ? (
          <div className="bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
            <h3 className="text-xl font-semibold text-gray-900 mb-2">No Accounts Connected</h3>
            <p className="text-gray-500 mb-6">Start by adding your first account and project pool.</p>
            <Link to="/accounts" className="inline-flex items-center px-6 py-3 bg-blue-600 text-white rounded-lg font-medium hover:bg-blue-700 transition-colors">
              Get Started
            </Link>
          </div>
        ) : (
          accounts.map(acc => (
            <div key={acc.id} className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
              <div className="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                  <h2 className="text-xl font-bold text-gray-800">{acc.email}</h2>
                  <p className="text-sm text-gray-500">{acc.projects.length} Projects in Pool</p>
                </div>
                <div className="flex flex-wrap gap-2">
                  <button onClick={() => triggerAction(acc.id, 'sync')} className="px-3 py-1.5 bg-blue-50 text-blue-700 rounded-md text-sm font-semibold hover:bg-blue-100 transition-colors border border-blue-200">Sync Users</button>
                  <button onClick={() => triggerAction(acc.id, 'reset-emails')} className="px-3 py-1.5 bg-purple-50 text-purple-700 rounded-md text-sm font-semibold hover:bg-purple-100 transition-colors border border-purple-200">Reset Batch</button>
                  <button onClick={() => triggerAction(acc.id, 'verify-emails')} className="px-3 py-1.5 bg-green-50 text-green-700 rounded-md text-sm font-semibold hover:bg-green-100 transition-colors border border-green-200">Verify All</button>
                  <button onClick={() => triggerAction(acc.id, 'delete-users')} className="px-3 py-1.5 bg-red-50 text-red-700 rounded-md text-sm font-semibold hover:bg-red-100 transition-colors border border-red-200">Clean Pool</button>
                </div>
              </div>

              <div className="grid lg:grid-cols-3 divide-y lg:divide-y-0 lg:divide-x border-t border-gray-100">
                {/* Project List */}
                <div className="lg:col-span-2 p-6">
                  <h4 className="text-sm font-bold text-gray-400 uppercase tracking-widest mb-4">Project Pool Status</h4>
                  <div className="overflow-x-auto">
                    <table className="w-full text-left">
                      <thead>
                        <tr className="text-xs font-semibold text-gray-400 uppercase tracking-wider border-b border-gray-100">
                          <th className="pb-3">Project ID</th>
                          <th className="pb-3">Operation Pool</th>
                          <th className="pb-3 text-right">24h Usage</th>
                          <th className="pb-3 text-center">Status</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-gray-50">
                        {acc.projects.map((p: any) => (
                          <tr key={p.projectId} className="text-sm group hover:bg-gray-50/50 transition-colors">
                            <td className="py-3 font-medium text-gray-700">{p.projectId}</td>
                            <td className="py-3">
                              <span className="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-gray-100 text-gray-500 border border-gray-200">
                                {p.operationPool || p.poolType}
                              </span>
                            </td>
                            <td className="py-3 text-right font-mono text-xs text-gray-500">
                              {(p.requestsToday || 0).toLocaleString()} / 50,000
                            </td>
                            <td className="py-3 text-center">
                              <span className={`inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${
                                p.connectivityStatus === 'online' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
                              }`}>
                                {p.connectivityStatus || 'offline'}
                              </span>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </div>

                {/* Job History */}
                <div className="p-6 bg-gray-50/30">
                  <h4 className="text-sm font-bold text-gray-400 uppercase tracking-widest mb-4">Live Job Feed</h4>
                  <div className="space-y-3">
                    {jobs[acc.id]?.length > 0 ? (
                      jobs[acc.id].slice(0, 8).map((job: any) => (
                        <div key={job.id} className="bg-white p-3 rounded-lg border border-gray-100 shadow-sm flex items-start justify-between">
                          <div>
                            <div className="flex items-center gap-2 mb-1">
                              <span className="text-xs font-bold uppercase text-gray-700">{job.operation_type}</span>
                              <span className={`text-[10px] px-1.5 py-0.5 rounded font-bold uppercase ${
                                job.status === 'completed' ? 'text-green-600 bg-green-50' : 
                                job.status === 'failed' ? 'text-red-600 bg-red-50' : 'text-blue-600 bg-blue-50 animate-pulse'
                              }`}>
                                {job.status}
                              </span>
                            </div>
                            <p className="text-[10px] text-gray-400">{new Date(job.created_at).toLocaleString()}</p>
                          </div>
                          {job.result && (
                            <div className="text-right">
                              <span className="text-xs font-bold text-gray-700">{job.result.success}/{job.result.total}</span>
                              <p className="text-[10px] text-gray-400 uppercase font-bold tracking-tighter">Ops</p>
                            </div>
                          )}
                        </div>
                      ))
                    ) : (
                      <div className="py-8 text-center">
                        <p className="text-sm text-gray-400 italic">Waiting for jobs...</p>
                      </div>
                    )}
                  </div>
                </div>
              </div>
            </div>
          ))
        )}

        {/* Console Logs */}
        <div className="bg-slate-900 rounded-xl shadow-2xl overflow-hidden">
          <div className="px-4 py-2 bg-slate-800 flex items-center justify-between">
            <span className="text-xs font-bold text-slate-400 uppercase tracking-widest flex items-center gap-2">
              <span className="h-2 w-2 rounded-full bg-green-500 animate-pulse"></span>
              Platform Activity Stream
            </span>
            <button onClick={() => setLogs([])} className="text-[10px] text-slate-500 hover:text-white uppercase font-bold">Clear</button>
          </div>
          <div className="p-4 h-48 overflow-y-auto font-mono text-xs space-y-1">
            {logs.map((log, i) => (
              <div key={i} className="text-slate-300 border-l-2 border-slate-700 pl-3">
                <span className="text-slate-500 mr-2">{log.split(']')[0]}]</span>
                {log.split(']')[1]}
              </div>
            ))}
            {logs.length === 0 && <p className="text-slate-600 italic">No activity detected.</p>}
          </div>
        </div>
      </main>
    </div>
  );
};

const containerStyle = {}; // Not used but kept for interface compatibility
const headerStyle = {};
const btnStyle = (color: string) => ``;
const sectionStyle = {};
const tableStyle = {};
const actionBtn = (color: string) => ``;
const inputStyle = {};
const innerFormStyle = {};
const pageStyle = {};
