import { GraphAccountDb, GraphAccountRecord, query } from './database';
import { refreshMicrosoftGraphAccessToken, sendMicrosoftGraphEmailWithAccessToken } from './microsoftGraph';
import { createOperationLogger } from '../utils/logger';
import Redis from 'ioredis';

const logger = createOperationLogger('GraphMailService');

const GRAPH_EMAILS_PER_MINUTE_PER_ACCOUNT = Math.max(1, Math.min(10_000, Number(process.env.GRAPH_EMAILS_PER_MINUTE_PER_ACCOUNT || 20)));
const GRAPH_RATE_LIMIT_COOLDOWN_MS = Math.max(5000, Math.min(30 * 60_000, Number(process.env.GRAPH_RATE_LIMIT_COOLDOWN_MS || 60_000)));
const sleep = (ms: number) => new Promise((r) => setTimeout(r, ms));
const withJitter = (baseMs: number, jitterMs = 500) => baseMs + (jitterMs > 0 ? Math.floor(Math.random() * (jitterMs + 1)) : 0);

const graphTokenCache = new Map<string, { token: string; expiresAt: number; refreshToken: string }>();

let redisClient: Redis | null = null;
let redisWarned = false;
const getRedisClient = () => {
  if (redisClient) return redisClient;
  const url = process.env.REDIS_URL || '';
  if (!url) return null;
  try {
    redisClient = new Redis(url, { lazyConnect: true, connectTimeout: 2000, maxRetriesPerRequest: 0, retryStrategy: () => null });
    redisClient.on('error', () => {
      if (!redisWarned) { redisWarned = true; logger.warn('Redis unavailable — using in-memory state'); }
    });
  } catch { redisClient = null; }
  return redisClient;
};

const isGraphAccountCooledDown = async (accountId: string) => {
  const redis = getRedisClient();
  if (!redis) return false;
  try {
    await redis.connect();
    const raw = await redis.get(`cd:graph:${accountId}`);
    return raw ? Number(raw) > Date.now() : false;
  } catch (e: any) {
    return false;
  }
};

const setGraphAccountCooldown = async (accountId: string, ms: number) => {
  const redis = getRedisClient();
  if (!redis) return;
  try {
    await redis.connect();
    const until = Date.now() + Math.max(0, Number(ms || 0));
    await redis.set(`cd:graph:${accountId}`, String(until), 'PX', Math.max(1000, ms));
  } catch (e: any) {}
};

const tryTakeGraphAccountMinuteLimit = async (accountId: string, limitPerMinute: number) => {
  const redis = getRedisClient();
  if (!redis) return true;
  try {
    await redis.connect();
    const minuteBucket = Math.floor(Date.now() / 60000);
    const key = `rl:graph:acct:${accountId}:${minuteBucket}`;
    const next = await redis.incr(key);
    if (next === 1) await redis.expire(key, 90);
    if (next > limitPerMinute) {
      await redis.decr(key);
      return false;
    }
    return true;
  } catch (e: any) {
    return true; // Fail open
  }
};

const takeGraphAccountSlot = async (accounts: GraphAccountRecord[], startIndex: number, limitPerMinute: number): Promise<{ account: GraphAccountRecord; nextIndex: number } | null> => {
  if (!accounts.length) return null;
  for (let i = 0; i < accounts.length; i++) {
    const idx = (startIndex + i) % accounts.length;
    const acc = accounts[idx];
    const id = String(acc.id || '').trim();
    if (!id) continue;
    if (await isGraphAccountCooledDown(id)) continue;
    const ok = await tryTakeGraphAccountMinuteLimit(id, limitPerMinute);
    if (ok) return { account: acc, nextIndex: idx + 1 };
  }
  return null;
};

export const classifyGraphSendError = (err: any) => {
  const status = err?.response?.status != null ? Number(err.response.status) : 0;
  const msgRaw = String(err?.response?.data?.error?.message || err?.response?.data?.message || err?.message || 'unknown_error');
  const msg = status ? `HTTP ${status}: ${msgRaw}` : msgRaw;
  if (status === 401 || status === 403) return { type: 'auth', retryable: false, message: msg };
  if (status === 429) return { type: 'rate_limit', retryable: true, message: msg, delayMs: withJitter(5000, 25_000) };
  if (status === 503) return { type: 'rate_limit', retryable: true, message: msg, delayMs: withJitter(3000, 12_000) };
  return { type: 'unknown', retryable: true, message: msg, delayMs: withJitter(1500, 3000) };
};

let accountIndex = 0;

export const sendMailFromPool = async (toEmail: string, subject: string, html: string, options: { accountIds?: string[] } = {}): Promise<{ success: true; from: string }> => {
  let accounts = await GraphAccountDb.getActive();
  if (options.accountIds && options.accountIds.length > 0) {
    const allowedIds = new Set(options.accountIds);
    accounts = accounts.filter((a) => allowedIds.has(a.id));
  }

  if (!accounts.length) {
    throw new Error('No active Microsoft Graph accounts available for sending.');
  }

  let selection: { account: GraphAccountRecord; nextIndex: number } | null = null;
  let attempts = 0;
  while (!selection && attempts < accounts.length * 2) {
    selection = await takeGraphAccountSlot(accounts, accountIndex, GRAPH_EMAILS_PER_MINUTE_PER_ACCOUNT);
    if (!selection) {
      await sleep(withJitter(800, 1500));
    }
    attempts++;
  }

  if (!selection) {
    throw new Error('All available sending accounts are currently on cooldown or rate-limited.');
  }

  const acc = selection.account;
  accountIndex = selection.nextIndex;
  const senderLabel = String(acc.email || 'microsoft_graph');

  try {
    const cacheKey = String(acc.id || '');
    const now = Date.now();
    const cached = cacheKey ? graphTokenCache.get(cacheKey) : null;
    let accessToken = cached && cached.expiresAt > now + 30_000 ? cached.token : '';
    let refreshToken = String(acc.refresh_token || '');

    if (!accessToken) {
      const refreshed = await refreshMicrosoftGraphAccessToken(String(acc.tenant || 'common'), String(acc.client_id || ''), refreshToken);
      accessToken = String(refreshed.access_token || '');
      const nextRefresh = String(refreshed.refresh_token || refreshToken);
      const expiresIn = Number(refreshed.expires_in || 0);
      if (!accessToken) throw new Error('Missing access_token after refresh');

      if (refreshToken !== nextRefresh) {
        logger.info(`Refresh token updated for ${acc.email}`);
        await query('UPDATE graph_accounts SET refresh_token = $2, updated_at = CURRENT_TIMESTAMP WHERE id = $1', [String(acc.id), nextRefresh]);
      }

      if (cacheKey) graphTokenCache.set(cacheKey, { token: accessToken, expiresAt: now + Math.max(60, expiresIn) * 1000, refreshToken: nextRefresh });
    }

    await sendMicrosoftGraphEmailWithAccessToken(accessToken, toEmail, subject, html);
    await GraphAccountDb.setLastError(acc.id, null);
    return { success: true, from: senderLabel };
  } catch (err: any) {
    const classified = classifyGraphSendError(err);
    await GraphAccountDb.setLastError(acc.id, classified.message);

    if (classified.type === 'rate_limit') {
      await setGraphAccountCooldown(acc.id, GRAPH_RATE_LIMIT_COOLDOWN_MS);
    } else if (classified.type === 'auth') {
      await GraphAccountDb.setStatus(acc.id, 'disabled');
    }

    const newError = new Error(classified.message) as any;
    newError.type = classified.type;
    newError.retryable = classified.retryable;
    newError.senderEmail = senderLabel;
    throw newError;
  }
};