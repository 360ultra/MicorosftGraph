import React, { createContext, useContext, useState, useCallback, useRef } from 'react';

export type AutoResult = {
  email: string;
  status: string;
  error?: string;
};

type AutoConnectState = {
  running: boolean;
  minimized: boolean;
  paused: boolean;
  batchId: string;
  input: string;
  results: AutoResult[];
  total: number;
  done: number;
  parsed: Array<{ email: string; password: string; error?: string }>;
};

type AutoConnectContextType = {
  state: AutoConnectState;
  setRunning: (v: boolean) => void;
  setMinimized: (v: boolean) => void;
  setPaused: (v: boolean) => void;
  setBatchId: (v: string) => void;
  setInput: (v: string) => void;
  setParsed: (v: Array<{ email: string; password: string; error?: string }>) => void;
  addResult: (r: AutoResult) => void;
  reset: () => void;
  setTotal: (n: number) => void;
};

const defaultState: AutoConnectState = {
  running: false,
  minimized: false,
  paused: false,
  batchId: '',
  input: '',
  results: [],
  total: 0,
  done: 0,
  parsed: [],
};

const AutoConnectContext = createContext<AutoConnectContextType | null>(null);

export const useAutoConnect = () => {
  const ctx = useContext(AutoConnectContext);
  if (!ctx) throw new Error('useAutoConnect must be used within AutoConnectProvider');
  return ctx;
};

export const AutoConnectProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [state, setState] = useState<AutoConnectState>(defaultState);

  const setRunning = useCallback((v: boolean) => setState(prev => ({ ...prev, running: v })), []);
  const setMinimized = useCallback((v: boolean) => setState(prev => ({ ...prev, minimized: v })), []);
  const setPaused = useCallback((v: boolean) => setState(prev => ({ ...prev, paused: v })), []);
  const setBatchId = useCallback((v: string) => setState(prev => ({ ...prev, batchId: v })), []);
  const setInput = useCallback((v: string) => setState(prev => ({ ...prev, input: v })), []);
  const setParsed = useCallback((v: Array<{ email: string; password: string; error?: string }>) => setState(prev => ({ ...prev, parsed: v })), []);
  const setTotal = useCallback((n: number) => setState(prev => ({ ...prev, total: n })), []);
  const addResult = useCallback((r: AutoResult) => setState(prev => ({ ...prev, results: [...prev.results, r], done: prev.done + 1 })), []);
  const reset = useCallback(() => setState(defaultState), []);

  return (
    <AutoConnectContext.Provider value={{ state, setRunning, setMinimized, setPaused, setBatchId, setInput, setParsed, addResult, reset, setTotal }}>
      {children}
    </AutoConnectContext.Provider>
  );
};
