import axios from 'axios';
import AdmZip from 'adm-zip';
import { AppSettingsDb, OfferDb } from './database';

const normalizeEmail = (v: string) => String(v || '').trim().toLowerCase();

const extractEmailsFromText = (input: string): string[] => {
  const txt = String(input || '');
  const matches = txt.match(/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/gi) || [];
  return matches.map((e) => normalizeEmail(e)).filter(Boolean);
};

export const assertSuppressionHostAllowed = (hostname: string) => {
  const defaultAllow = [
    'api.eflow.team',
    'offershub.com',
    'digitalmedia.offershub.com',
    'gasmobi.com',
    'affise.com',
    'affiliateaccesskey.com',
    'optizmo.net',
    'temp-storage.optizmo.com',
    'optizmo.com',
    'optizmo.io',
    's3.amazonaws.com',
    'amazonaws.com',
    'dropbox.com',
    'dl.dropboxusercontent.com',
    'drive.google.com',
    'docs.google.com',
    'storage.googleapis.com'
  ];
  return assertSuppressionHostAllowedWithAllowList(hostname, defaultAllow);
};

const getSuppressionAllowList = async () => {
  const defaultAllow = [
    'api.eflow.team',
    'offershub.com',
    'digitalmedia.offershub.com',
    'gasmobi.com',
    'affise.com',
    'affiliateaccesskey.com',
    'optizmo.net',
    'temp-storage.optizmo.com',
    'optizmo.com',
    'optizmo.io',
    's3.amazonaws.com',
    'amazonaws.com',
    'dropbox.com',
    'dl.dropboxusercontent.com',
    'drive.google.com',
    'docs.google.com',
    'storage.googleapis.com'
  ];
  const dbAllow = String((await AppSettingsDb.get('SUPPRESSION_ALLOW_HOSTS')) || '').trim();
  const envAllow = String(process.env.SUPPRESSION_ALLOW_HOSTS || '').trim();
  const raw = dbAllow || envAllow;
  const configured = raw
    .split(',')
    .map((x) => x.trim().toLowerCase())
    .filter(Boolean);
  const allow = configured.length ? configured : defaultAllow;
  return allow;
};

const assertSuppressionHostAllowedWithAllowList = (hostname: string, allow: string[]) => {
  const wildcard = allow.includes('*');
  const allowed = allow.some((h) => hostname === h || hostname.endsWith(`.${h}`));
  if (!wildcard && !allowed) throw new Error(`Suppression host not allowed: ${hostname}`);
};

const fetchSuppressionFile = async (url: URL, allow: string[]) => {
  const hostname = url.hostname.toLowerCase();
  const timeout = 20000;

  const optizmoKey = String((await AppSettingsDb.get('OPTIZMO_API_KEY')) || process.env.OPTIZMO_API_KEY || '').trim();
  const accessKey = String((await AppSettingsDb.get('AFFILIATE_ACCESS_KEY_TOKEN')) || process.env.AFFILIATE_ACCESS_KEY_TOKEN || '').trim();
  const isOptizmo =
    hostname === 'api.optizmo.com' ||
    hostname.endsWith('.optizmo.com') ||
    hostname.endsWith('.optizmo.io') ||
    hostname === 'mailer-api.optizmo.net' ||
    hostname.endsWith('.optizmo.net') ||
    hostname === 'mailer.optizmo.net' ||
    hostname.endsWith('.mailer.optizmo.net') ||
    hostname === 'www.affiliateaccesskey.com' ||
    hostname.endsWith('.affiliateaccesskey.com');

  const baseHeaders: Record<string, string> = {};
  const bearer = accessKey || optizmoKey;
  if (bearer && isOptizmo) baseHeaders.Authorization = `Bearer ${bearer}`;

  const requestOnce = async (u: URL, headers: Record<string, string>) => {
    return axios.get(u.toString(), { responseType: 'arraybuffer', maxRedirects: 0, timeout, headers, validateStatus: () => true });
  };

  const follow = async (h: Record<string, string>) => {
    let current = new URL(url.toString());
    for (let i = 0; i < 6; i++) {
      const res = await requestOnce(current, h);
      const status = Number(res.status || 0);
      if ([301, 302, 303, 307, 308].includes(status)) {
        const loc = String(res.headers?.location || '');
        if (!loc) throw new Error('Suppression redirect missing location');
        const next = new URL(loc, current);
        assertSuppressionHostAllowedWithAllowList(next.hostname.toLowerCase(), allow);
        current = next;
        continue;
      }
      if (status >= 200 && status < 300) {
        return { buf: Buffer.from(res.data), contentType: res.headers['content-type'] || 'application/octet-stream' };
      }
      const message = (res.data as any)?.error?.message || (res.data as any)?.message || (res.data as any)?.error || res.statusText;
      const msg = typeof message === 'string' ? message : '';
      if ((status === 401 || status === 403) && isOptizmo) throw new Error('Suppression auth failed (check OPTIZMO_API_KEY / AFFILIATE_ACCESS_KEY_TOKEN)');
      if (status === 404 && isOptizmo) throw new Error('Suppression download not ready or invalid (404)');
      throw new Error(msg || `Suppression download failed (${status})`);
    }
    throw new Error('Suppression redirect loop');
  };

  try {
    return await follow(baseHeaders);
  } catch (err: any) {
    const msg = String(err?.message || '');
    if (!msg.includes('auth failed') && isOptizmo && optizmoKey) {
      const fallbackHeaders: Record<string, string> = { ...baseHeaders };
      fallbackHeaders['x-api-key'] = optizmoKey;
      delete fallbackHeaders.Authorization;
      return await follow(fallbackHeaders);
    }
    if (isOptizmo && !optizmoKey && !accessKey) throw new Error('Optizmo API key missing (set OPTIZMO_API_KEY)');
    throw err;
  }
};

const extractMd5FromText = (text: string) => {
  const out: string[] = [];
  const parts = text.split(/\r?\n/);
  for (const p of parts) {
    const v = String(p || '').trim().toLowerCase();
    if (/^[a-f0-9]{32}$/.test(v)) out.push(v);
  }
  return out;
};

const parseSuppressionBuffer = (buf: Buffer, contentType?: string) => {
  const ct = String(contentType || '').toLowerCase();
  const looksZip = ct.includes('zip') || (buf.length >= 4 && buf[0] === 0x50 && buf[1] === 0x4b);
  if (looksZip) {
    const zip = new AdmZip(buf);
    const entries = zip.getEntries().filter((e) => !e.isDirectory);
    const best =
      entries.find((e) => /suppression_list/i.test(e.entryName)) ||
      entries.find((e) => e.entryName.toLowerCase().endsWith('.txt')) ||
      entries[0];
    const content = best ? best.getData().toString('utf-8') : '';
    return {
      emails: Array.from(new Set(extractEmailsFromText(content))),
      md5s: Array.from(new Set(extractMd5FromText(content)))
    };
  }
  const content = buf.toString('utf-8');
  return {
    emails: Array.from(new Set(extractEmailsFromText(content))),
    md5s: Array.from(new Set(extractMd5FromText(content)))
  };
};

export const downloadOfferSuppression = async (offerId: string) => {
  const offer = await OfferDb.getOffer(offerId);
  if (!offer) throw new Error('Offer not found');
  if (!offer.supression_link) throw new Error('No suppression link on this offer');
  const urlStr = String(offer.supression_link);
  let url: URL;
  try {
    url = new URL(urlStr);
  } catch {
    throw new Error('Invalid suppression link URL');
  }
  const allow = await getSuppressionAllowList();
  const hostname = url.hostname.toLowerCase();
  assertSuppressionHostAllowedWithAllowList(hostname, allow);

  const isOptizmoAccessKeyLink = () => {
    const h = hostname;
    return h.endsWith('affiliateaccesskey.com') || h === 'app.optizmo.com' || h === 'mailer.optizmo.net' || h === 'mailer-api.optizmo.net';
  };

  const extractOptizmoAccessKey = () => {
    if (hostname === 'app.optizmo.com') {
      const mak = url.searchParams.get('mak');
      return mak ? String(mak).trim() : '';
    }
    if (hostname === 'mailer-api.optizmo.net' && url.pathname.startsWith('/accesskey/download/')) {
      const rest = url.pathname.replace('/accesskey/download/', '');
      return rest ? rest.split('/')[0] : '';
    }
    const path = url.pathname.replace(/^\/+/, '').replace(/\/+$/, '');
    if (!path) return '';
    const last = path.split('/').pop() || '';
    return last.trim();
  };

  const fetchOptizmoSuppressionByAccessKey = async (campaignAccessKey: string) => {
    const token = String((await AppSettingsDb.get('OPTIZMO_API_KEY')) || process.env.OPTIZMO_API_KEY || '').trim();
    if (!token) throw new Error('Optizmo API key missing (set OPTIZMO_API_KEY)');

    const apiUrl = new URL(`https://mailer-api.optizmo.net/accesskey/download/${encodeURIComponent(campaignAccessKey)}`);
    apiUrl.searchParams.set('token', token);
    apiUrl.searchParams.set('format', 'md5');

    const resp = await axios.get(apiUrl.toString(), { timeout: 20000, validateStatus: () => true });
    if (resp.status < 200 || resp.status >= 300) {
      throw new Error(`Suppression auth failed (status ${resp.status})`);
    }
    const data = resp.data || {};
    const downloadLink = String((data as any).download_link || (data as any).downloadLink || '').trim();
    if (!downloadLink) throw new Error('Suppression download link missing from Optizmo response');

    const dlUrl = new URL(downloadLink);
    assertSuppressionHostAllowedWithAllowList(dlUrl.hostname.toLowerCase(), allow);
    const file = await fetchSuppressionFile(dlUrl, allow);
    const parsed = parseSuppressionBuffer(file.buf, file.contentType);
    return { ...file, ...parsed };
  };

  const accessKeyCandidate = isOptizmoAccessKeyLink() ? extractOptizmoAccessKey() : '';
  if (accessKeyCandidate) {
    const r = await fetchOptizmoSuppressionByAccessKey(accessKeyCandidate);
    return { emails: r.emails, md5s: r.md5s, contentType: r.contentType };
  }

  const { buf, contentType } = await fetchSuppressionFile(url, allow);
  const parsed = parseSuppressionBuffer(buf, contentType);
  return { emails: parsed.emails, md5s: parsed.md5s, contentType };
};
