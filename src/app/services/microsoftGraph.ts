import axios from 'axios';

export type MicrosoftGraphDeviceCodeStart = {
  device_code: string;
  user_code: string;
  verification_uri: string;
  verification_uri_complete?: string;
  expires_in: number;
  interval: number;
  message?: string;
};

export type MicrosoftGraphTokenResponse = {
  token_type?: string;
  scope?: string;
  expires_in?: number;
  ext_expires_in?: number;
  access_token?: string;
  refresh_token?: string;
  id_token?: string;
};

export const startMicrosoftGraphDeviceCode = async (tenant: string, clientId: string) => {
  const t = String(tenant || 'common').trim() || 'common';
  const cid = String(clientId || '').trim();
  if (!cid) throw new Error('Missing MS_GRAPH_CLIENT_ID');

  const url = `https://login.microsoftonline.com/${encodeURIComponent(t)}/oauth2/v2.0/devicecode`;
  const body = new URLSearchParams();
  body.set('client_id', cid);
  body.set('scope', 'offline_access openid profile email https://graph.microsoft.com/User.Read https://graph.microsoft.com/Mail.Send');

  const resp = await axios.post(url, body.toString(), {
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    validateStatus: () => true,
    timeout: 20000
  });

  if (resp.status < 200 || resp.status >= 300) {
    const msg = String((resp.data as any)?.error_description || (resp.data as any)?.error || `Device code failed (HTTP ${resp.status})`);
    throw new Error(msg);
  }
  return resp.data as MicrosoftGraphDeviceCodeStart;
};

export const pollMicrosoftGraphDeviceCode = async (tenant: string, clientId: string, deviceCode: string) => {
  const t = String(tenant || 'common').trim() || 'common';
  const cid = String(clientId || '').trim();
  const dc = String(deviceCode || '').trim();
  if (!cid) throw new Error('Missing MS_GRAPH_CLIENT_ID');
  if (!dc) throw new Error('Missing device_code');

  const url = `https://login.microsoftonline.com/${encodeURIComponent(t)}/oauth2/v2.0/token`;
  const body = new URLSearchParams();
  body.set('client_id', cid);
  body.set('grant_type', 'urn:ietf:params:oauth:grant-type:device_code');
  body.set('device_code', dc);

  const resp = await axios.post(url, body.toString(), {
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    validateStatus: () => true,
    timeout: 20000
  });

  if (resp.status >= 200 && resp.status < 300) return resp.data as MicrosoftGraphTokenResponse;

  const err = resp.data as any;
  const e: any = new Error(String(err?.error_description || err?.error || `Device code poll failed (HTTP ${resp.status})`));
  e.code = String(err?.error || '');
  e.response = resp;
  throw e;
};

export const refreshMicrosoftGraphAccessToken = async (tenant: string, clientId: string, refreshToken: string) => {
  const t = String(tenant || 'common').trim() || 'common';
  const cid = String(clientId || '').trim();
  const rt = String(refreshToken || '').trim();
  if (!cid) throw new Error('Missing MS_GRAPH_CLIENT_ID');
  if (!rt) throw new Error('Missing refresh_token');

  const url = `https://login.microsoftonline.com/${encodeURIComponent(t)}/oauth2/v2.0/token`;
  const body = new URLSearchParams();
  body.set('client_id', cid);
  body.set('grant_type', 'refresh_token');
  body.set('refresh_token', rt);
  body.set('scope', 'offline_access openid profile email https://graph.microsoft.com/User.Read https://graph.microsoft.com/Mail.Send');

  const resp = await axios.post(url, body.toString(), {
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    validateStatus: () => true,
    timeout: 20000
  });

  if (resp.status < 200 || resp.status >= 300) {
    const msg = String((resp.data as any)?.error_description || (resp.data as any)?.error || `Refresh token failed (HTTP ${resp.status})`);
    const e: any = new Error(msg);
    e.response = resp;
    throw e;
  }
  return resp.data as MicrosoftGraphTokenResponse;
};

export const getMicrosoftGraphMe = async (accessToken: string) => {
  const token = String(accessToken || '').trim();
  if (!token) throw new Error('Missing access_token');
  const resp = await axios.get('https://graph.microsoft.com/v1.0/me?$select=mail,userPrincipalName', {
    headers: { Authorization: `Bearer ${token}` },
    validateStatus: () => true,
    timeout: 20000
  });
  if (resp.status < 200 || resp.status >= 300) {
    const msg = String((resp.data as any)?.error?.message || `Graph /me failed (HTTP ${resp.status})`);
    const e: any = new Error(msg);
    e.response = resp;
    throw e;
  }
  return resp.data as any;
};

export const sendMicrosoftGraphEmailWithAccessToken = async (accessToken: string, toEmail: string, subject: string, html: string) => {
  const token = String(accessToken || '').trim();
  if (!token) throw new Error('Missing access_token');
  const payload = {
    message: {
      subject: String(subject || ''),
      body: { contentType: 'HTML', content: String(html || '') },
      toRecipients: [{ emailAddress: { address: String(toEmail || '') } }]
    },
    saveToSentItems: 'false'
  };
  const resp = await axios.post('https://graph.microsoft.com/v1.0/me/sendMail', payload, {
    headers: { Authorization: `Bearer ${token}`, 'Content-Type': 'application/json' },
    validateStatus: () => true,
    timeout: 20000
  });
  if (resp.status === 202) return { ok: true as const };

  const errText =
    (resp.data as any)?.error?.message ||
    (resp.data as any)?.error_description ||
    (resp.data as any)?.message ||
    `SendMail failed (HTTP ${resp.status})`;
  const e: any = new Error(String(errText));
  e.response = resp;
  throw e;
};
