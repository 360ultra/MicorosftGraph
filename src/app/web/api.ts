export const apiFetch = async (input: RequestInfo | URL, init?: RequestInit) => {
  const url = String(input);
  const isApi = url.startsWith('/api/');
  if (!isApi) return await fetch(input, init);

  const tryFetch = async (base: string) => fetch(`${base}${url}`, init);
  const isViteDev = window.location.hostname === 'localhost' && String(window.location.port) === '5173';

  // In development, try the current origin first, then fallback to localhost:3000
  if (isViteDev) {
    try {
      const res = await tryFetch('');
      const ct = String(res.headers.get('content-type') || '').toLowerCase();
      const looksLikeHtml = ct.includes('text/html');
      if (res.status !== 404 && !looksLikeHtml) return res;
    } catch (error) {
      // If the first attempt fails (network error), continue to fallback
    }
    return await tryFetch('http://localhost:3099');
  }

  // In production, use the current origin
  return await tryFetch('');
};