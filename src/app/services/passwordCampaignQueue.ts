import crypto from 'crypto';
import { Queue, Worker } from 'bullmq';
import { EmailReputationDb, GraphAccountDb, PasswordCampaignDb, query } from './database';
import { downloadOfferSuppression } from './suppressionService'; 
import { sendMailFromPool, classifyGraphSendError } from './graphMailService';

const normalizeEmail = (v: string) => String(v || '').trim().toLowerCase();
const QUEUE_NAME = 'password_campaign_queue';

const GLOBAL_EMAILS_PER_SECOND = Math.max(1, Math.min(5000, Number(process.env.GLOBAL_EMAILS_PER_SECOND || 5)));
const JITTER_MAX_MS = Math.max(0, Math.min(2000, Number(process.env.SEND_JITTER_MAX_MS || 500)));
const FAILSAFE_FAILURE_RATE = Math.max(0.01, Math.min(0.9, Number(process.env.FAILSAFE_FAILURE_RATE || 0.3)));
const FAILSAFE_MIN_SAMPLES = Math.max(10, Math.min(100000, Number(process.env.FAILSAFE_MIN_SAMPLES || 100)));
const FAILSAFE_PAUSE_MS = Math.max(5000, Math.min(30 * 60_000, Number(process.env.FAILSAFE_PAUSE_MS || 60_000)));
const BACKPRESSURE_WAITING_THRESHOLD = Math.max(0, Math.min(1_000_000, Number(process.env.BACKPRESSURE_WAITING_THRESHOLD || 50_000)));
const BACKPRESSURE_MAX_DELAY_MS = Math.max(0, Math.min(60_000, Number(process.env.BACKPRESSURE_MAX_DELAY_MS || 5000)));
const EMAIL_REP_FAIL_THRESHOLD = Math.max(1, Math.min(100, Number(process.env.EMAIL_REP_FAIL_THRESHOLD || 5)));
const EMAIL_REP_LONG_COOLDOWN_DAYS = Math.max(1, Math.min(365, Number(process.env.EMAIL_REP_LONG_COOLDOWN_DAYS || 7)));
const EMAIL_REP_INVALID_COOLDOWN_DAYS = Math.max(1, Math.min(365, Number(process.env.EMAIL_REP_INVALID_COOLDOWN_DAYS || 30)));

const sleep = (ms: number) => new Promise((r) => setTimeout(r, ms));
const withJitter = (baseMs: number, jitterMs = JITTER_MAX_MS) => baseMs + (jitterMs > 0 ? Math.floor(Math.random() * (jitterMs + 1)) : 0);

const chunk = <T,>(arr: T[], size: number) => {
  const out: T[][] = [];
  for (let i = 0; i < arr.length; i += size) out.push(arr.slice(i, i + size));
  return out;
};

const chunkRandom = <T,>(arr: T[], size: number) => {
  const copy = [...arr];
  for (let i = copy.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [copy[i], copy[j]] = [copy[j], copy[i]];
  }
  return chunk(copy, size);
};

const getRedisConnectionOptions = () => {
  const url = process.env.REDIS_URL || '';
  if (!url) return null;
  const u = new URL(url);
  const host = u.hostname;
  const port = u.port ? parseInt(u.port, 10) : 6379;
  const password = u.password ? decodeURIComponent(u.password) : undefined;
  const db = u.pathname && u.pathname !== '/' ? parseInt(u.pathname.replace('/', ''), 10) : undefined;
  const tls = u.protocol === 'rediss:' ? {} : undefined;
  return { host, port, password, db, tls } as any;
};

let normalQueue: Queue | null = null;
const getNormalQueue = () => {
  if (!normalQueue) {
    const connectionOptions = getRedisConnectionOptions();
    if (connectionOptions) {
      normalQueue = new Queue(QUEUE_NAME, { connection: connectionOptions });
    }
  }
  return normalQueue;
};

let redisClientPromise: Promise<any> | null = null;
const getRedisClient = async () => {
  if (!redisClientPromise) {
    const q = getNormalQueue();
    if (q) {
      redisClientPromise = (q as any).client;
    }
  }
  return redisClientPromise;
};

export const enqueuePasswordCampaignBatches = async (campaignId: string, emails: string[]) => {
  const unique = Array.from(new Set(emails.map(normalizeEmail).filter(Boolean)));
  const batches = chunkRandom(unique, 100);
  const jobs = batches.map((batch) => {
    const hash = crypto.createHash('sha1').update(batch.join('\n')).digest('hex');
    return {
      name: 'password_campaign_batch',
      data: { campaignId, emails: batch },
      opts: {
        jobId: `pwc:${campaignId}:${hash}`,
        attempts: 3,
        backoff: { type: 'exponential', delay: 1000 },
        removeOnComplete: { age: 60 * 60, count: 1000 },
        removeOnFail: { age: 24 * 60 * 60, count: 2000 }
      }
    };
  });
  const queue = getNormalQueue();
  if (queue) {
    await queue.addBulk(jobs as any);
  }
  return { batches: batches.length, recipients: unique.length };
};

const ensureNotPaused = async (redis: any, campaignId?: string) => {
  const rawGlobal = await redis.get('global_pause_until');
  const globalUntil = rawGlobal ? Number(rawGlobal) : 0;
  let campaignUntil = 0;
  if (campaignId) {
    const rawCampaign = await redis.get(`cmp_pause_until:${campaignId}`);
    campaignUntil = rawCampaign ? Number(rawCampaign) : 0;
  }
  const until = Math.max(globalUntil || 0, campaignUntil || 0);
  const now = Date.now();
  if (until > now) await sleep(withJitter(Math.min(10_000, until - now), 250));
};

const takeGlobalRateLimit = async (redis: any) => {
  const limit = GLOBAL_EMAILS_PER_SECOND;
  if (!limit || limit <= 0) return;
  while (true) {
    await ensureNotPaused(redis);
    const sec = Math.floor(Date.now() / 1000);
    const key = `rl:global:${sec}`;
    const val = await redis.incr(key);
    if (val === 1) await redis.expire(key, 2);
    if (val <= limit) return;
    await sleep(withJitter(150, 350));
  }
};

const takeCampaignRateLimit = async (redis: any, campaignId: string, limitPerMinute: number) => {
  const limit = Math.max(1, Math.min(500_000, Number(limitPerMinute || 120)));
  while (true) {
    await ensureNotPaused(redis, campaignId);
    const minute = Math.floor(Date.now() / 60000);
    const key = `rl:cmp:${campaignId}:${minute}`;
    const val = await redis.incr(key);
    if (val === 1) await redis.expire(key, 90);
    if (val <= limit) return;
    await sleep(withJitter(500, 1500));
  }
};

const isRecipientCompleted = async (campaignId: string, email: string) => {
  const res = await query(
    `
      SELECT status
      FROM password_campaign_recipients
      WHERE campaign_id = $1 AND email = $2
      LIMIT 1
    `,
    [campaignId, email]
  );
  const st = String(res.rows?.[0]?.status || '');
  return st === 'sent' || st === 'opened';
};

const markRecipientSending = async (campaignId: string, email: string) => {
  const res = await query(
    `
      UPDATE password_campaign_recipients
      SET status = 'sending',
          retries = COALESCE(retries, 0) + 1,
          last_attempt_at = CURRENT_TIMESTAMP
      WHERE campaign_id = $1
        AND email = $2
        AND status NOT IN ('sent','opened')
    `,
    [campaignId, email]
  );
  return (res as any).rowCount > 0;
};

const markRecipientSent = async (campaignId: string, email: string, clerkAppId: string, invitationId: string, invitationUrl?: string | null) => {
  const res = await query(
    `
      UPDATE password_campaign_recipients
      SET status = CASE WHEN status = 'opened' THEN status ELSE 'sent' END,
          clerk_app_id = $3,
          clerk_invitation_id = $4,
          clerk_invitation_url = COALESCE($5, clerk_invitation_url),
          sent_at = COALESCE(sent_at, CURRENT_TIMESTAMP),
          last_error_type = NULL,
          error = NULL
      WHERE campaign_id = $1 AND email = $2 AND status NOT IN ('sent','opened')
    `,
    [campaignId, email, clerkAppId, invitationId, invitationUrl || null]
  );
  return (res as any).rowCount > 0;
};

const markRecipientSentBasic = async (campaignId: string, email: string, providerId: string) => {
  const res = await query(
    `
      UPDATE password_campaign_recipients
      SET status = CASE WHEN status = 'opened' THEN status ELSE 'sent' END,
          clerk_app_id = $3,
          sent_at = COALESCE(sent_at, CURRENT_TIMESTAMP),
          last_error_type = NULL,
          error = NULL
      WHERE campaign_id = $1 AND email = $2 AND status NOT IN ('sent','opened')
    `,
    [campaignId, email, providerId]
  );
  return (res as any).rowCount > 0;
};

const markRecipientFailed = async (campaignId: string, email: string, clerkAppId: string, errorType: string, error: string) => {
  await query(
    `
      UPDATE password_campaign_recipients
      SET status = 'failed',
          clerk_app_id = $3,
          last_error_type = $4,
          error = $5
      WHERE campaign_id = $1 AND email = $2 AND status NOT IN ('sent','opened')
    `,
    [campaignId, email, clerkAppId, errorType, error]
  );
};

const maybeUpdateFailsafe = async (redis: any, ok: boolean) => {
  const bucket = Math.floor(Date.now() / 300_000);
  const okKey = `fs:${bucket}:ok`;
  const failKey = `fs:${bucket}:fail`;
  const key = ok ? okKey : failKey;
  const val = await redis.incr(key);
  if (val === 1) await redis.expire(key, 600);

  const okVal = Number((await redis.get(okKey)) || 0);
  const failVal = Number((await redis.get(failKey)) || 0);
  const total = okVal + failVal;
  if (total < FAILSAFE_MIN_SAMPLES) return;
  const failureRate = total ? failVal / total : 0;
  if (failureRate > FAILSAFE_FAILURE_RATE) {
    const until = Date.now() + FAILSAFE_PAUSE_MS;
    await redis.set('global_pause_until', String(until), 'PX', FAILSAFE_PAUSE_MS);
  }
};

let lastBackpressureCheck = 0;
const applyBackpressure = async (redis: any) => {
  const now = Date.now();
  if (now - lastBackpressureCheck < 5000) return;
  lastBackpressureCheck = now;
  try {
    const q = getNormalQueue();
    if (!q) return;
    const counts = await q.getJobCounts('waiting', 'active', 'delayed');
    const waiting = Number((counts as any).waiting || 0);
    if (waiting <= BACKPRESSURE_WAITING_THRESHOLD) return;
    const ratio = Math.min(1, (waiting - BACKPRESSURE_WAITING_THRESHOLD) / Math.max(1, BACKPRESSURE_WAITING_THRESHOLD));
    const delay = Math.floor(BACKPRESSURE_MAX_DELAY_MS * ratio);
    if (delay > 0) await sleep(withJitter(delay, 500));
  } catch {}
};

const suppressionCache = new Map<string, { expiresAt: number; emails: Set<string>; md5s: Set<string> }>();
const getSuppressionSets = async (offerId: string) => {
  const cached = suppressionCache.get(offerId);
  const now = Date.now();
  if (cached && cached.expiresAt > now) return cached;
  const res = await downloadOfferSuppression(offerId);
  const md5Arr = (Array.isArray((res as any).md5s) ? (res as any).md5s : [])
    .map((x: any) => String(x).trim().toLowerCase())
    .filter((x: any): x is string => Boolean(x));
  const next = {
    expiresAt: now + 5 * 60_000,
    emails: new Set((res.emails || []).map((e) => normalizeEmail(e)).filter(Boolean)),
    md5s: new Set<string>(md5Arr)
  };
  suppressionCache.set(offerId, next);
  return next;
};

const isSuppressed = (email: string, suppression: { emails: Set<string>; md5s: Set<string> } | null, bl: Set<string>, hb: Set<string>) => {
  const e = normalizeEmail(email);
  if (!e) return true;
  if (bl.has(e) || hb.has(e)) return true;
  if (!suppression) return false;
  if (suppression.emails.has(e)) return true;
  if (suppression.md5s.size) {
    const md5 = crypto.createHash('md5').update(e).digest('hex');
    if (suppression.md5s.has(md5)) return true;
  }
  return false;
};

const getEmailReputationCached = async (cache: Map<string, any>, email: string) => {
  const e = normalizeEmail(email);
  if (!e) return null;
  const cached = cache.get(e);
  if (cached) return cached;
  const rep = await EmailReputationDb.get(e);
  cache.set(e, rep || null);
  return rep || null;
};

const shouldSkipByEmailReputation = async (email: string, rep: any) => {
  const e = normalizeEmail(email);
  if (!e) return { skip: true, reason: 'invalid_email' };
  if (!rep) return { skip: false, reason: '' };
  const cooldownUntil = rep.cooldown_until ? new Date(rep.cooldown_until).getTime() : 0;
  if (cooldownUntil && cooldownUntil > Date.now()) return { skip: true, reason: 'cooldown' };
  const failCount = Number(rep.fail_count || 0);
  if (failCount >= EMAIL_REP_FAIL_THRESHOLD) return { skip: true, reason: 'too_many_failures' };
  return { skip: false, reason: '' };
};

const recordEmailSuccess = async (cache: Map<string, any>, email: string) => {
  const e = normalizeEmail(email);
  if (!e) return;
  cache.delete(e);
  await EmailReputationDb.recordSuccess(e);
};

const recordEmailFailure = async (cache: Map<string, any>, email: string, errorType: string) => {
  const e = normalizeEmail(email);
  if (!e) return;
  cache.delete(e);
  const days = errorType === 'invalid_email' ? EMAIL_REP_INVALID_COOLDOWN_DAYS : EMAIL_REP_LONG_COOLDOWN_DAYS;
  const until = new Date(Date.now() + days * 24 * 60 * 60_000).toISOString();
  await EmailReputationDb.recordFailure(e, errorType, until);
};

const parseJsonArray = (v: any) => {
  if (Array.isArray(v)) return v;
  if (typeof v !== 'string') return [];
  const s = v.trim();
  if (!s) return [];
  try {
    const parsed = JSON.parse(s);
    return Array.isArray(parsed) ? parsed : [];
  } catch {
    return [];
  }
};

export const startPasswordCampaignWorker = () => {
  const connection = getRedisConnectionOptions();
  if (!connection) return null;
  const worker = new Worker(
    QUEUE_NAME,
    async (job) => {
      const redis = await getRedisClient();
      if (job.name !== 'password_campaign_batch') return;
      const campaignId = String((job.data as any)?.campaignId || '');
      const emails = Array.isArray((job.data as any)?.emails) ? (job.data as any).emails : [];
      if (!campaignId || !emails.length) return;

      await applyBackpressure(redis);

      const campaign = await PasswordCampaignDb.getCampaign(campaignId);
      if (!campaign) throw new Error('Campaign not found');

      const campaignLimitPerMinute =
        (campaign as any).max_emails_per_minute != null
          ? Number((campaign as any).max_emails_per_minute)
          : Number((campaign as any).emails_per_minute || 2);
      const effectiveCampaignLimitPerMinute = Math.max(1, Math.min(2000, campaignLimitPerMinute));

      const offerId = String((campaign as any).offer_id || '');
      const skipSuppression = Boolean((campaign as any).skip_suppression);
      const suppression = !skipSuppression && offerId ? await getSuppressionSets(offerId) : null;
      let blRows: any[] = [];
      let hbRows: any[] = [];
      try {
        const blRes = await query('SELECT email FROM email_blacklist');
        blRows = Array.isArray(blRes.rows) ? (blRes.rows as any[]) : [];
      } catch {
        blRows = [];
      }
      try {
        const hbRes = await query('SELECT email FROM email_hardbounces');
        hbRows = Array.isArray(hbRes.rows) ? (hbRes.rows as any[]) : [];
      } catch {
        hbRows = [];
      }
      const bl = new Set(blRows.map((r) => normalizeEmail(r.email)).filter(Boolean));
      const hb = new Set(hbRows.map((r) => normalizeEmail(r.email)).filter(Boolean));

      const emailRepCache = new Map<string, any>();
      let sentDelta = 0;
      let failedDelta = 0;

      const graphAccountIds = parseJsonArray((campaign as any).graph_account_ids);

      const subject = String((campaign as any).subject || '').trim() || 'Message';
      const baseHtml = String((campaign as any).html || '');
      let offerLink = '';
      if (offerId) {
        try {
          const offerRes = await query('SELECT lead_link, preview_url FROM offers WHERE id = $1', [offerId]);
          const row = offerRes.rows?.[0] as any;
          offerLink = String(row?.lead_link || row?.preview_url || '').trim();
        } catch {
          offerLink = '';
        }
      }

      let lastStatusCheckAt = 0;
      for (const rawEmail of emails) {
        const email = normalizeEmail(rawEmail);
        if (!email) continue;

        const nowStatus = Date.now();
        if (nowStatus - lastStatusCheckAt > 1500) {
          lastStatusCheckAt = nowStatus;
          const cur = await PasswordCampaignDb.getCampaign(campaignId);
          const st = String((cur as any)?.status || '');
          if (st && st !== 'running' && st !== 'paused') break;
          if (st === 'paused') {
            await sleep(1000);
            continue;
          }
        }

        if (await isRecipientCompleted(campaignId, email)) continue;
        if (isSuppressed(email, suppression, bl, hb)) continue;

        const rep = await getEmailReputationCached(emailRepCache, email);
        const repCheck = await shouldSkipByEmailReputation(email, rep);
        if (repCheck.skip) {
          failedDelta++;
          await markRecipientFailed(campaignId, email, 'microsoft_graph', 'email_reputation', repCheck.reason || 'Email reputation');
          continue;
        }

        const ok = await markRecipientSending(campaignId, email);
        if (!ok) continue;

        try {
          await ensureNotPaused(redis, campaignId);
          await takeGlobalRateLimit(redis);
          await takeCampaignRateLimit(redis, campaignId, effectiveCampaignLimitPerMinute);

          const html = baseHtml
            .replace(/\{\{\s*EMAIL\s*\}\}/gi, email)
            .replace(/\{\{\s*LINK\s*\}\}/gi, offerLink || '');

          const result = await sendMailFromPool(email, subject, html, { accountIds: graphAccountIds });

          sentDelta++;
          await markRecipientSentBasic(campaignId, email, result.from);
          await recordEmailSuccess(emailRepCache, email);
          await maybeUpdateFailsafe(redis, true);
        } catch (err: any) {
          const classified = err.type ? err : classifyGraphSendError(err);
          const senderLabel = (err as any).senderEmail || 'microsoft_graph';

          failedDelta++;
          await markRecipientFailed(campaignId, email, senderLabel, classified.type, classified.message);
          await recordEmailFailure(emailRepCache, email, classified.type);
          await maybeUpdateFailsafe(redis, false);
          if (classified.retryable && classified.delayMs) await sleep(classified.delayMs);
        }
      }

      if (sentDelta || failedDelta) {
        await query(
          `
            UPDATE password_campaigns
            SET total_sent = total_sent + $2,
                total_failed = total_failed + $3
            WHERE id = $1
          `,
          [campaignId, sentDelta, failedDelta]
        );
      }

      const pendingRes = await query(
        `
          SELECT COUNT(*) AS c
          FROM password_campaign_recipients
          WHERE campaign_id = $1 AND status NOT IN ('sent','opened','failed')
        `,
        [campaignId]
      );
      const pending = Number((pendingRes.rows?.[0] as any)?.c || 0);
      if (pending === 0) {
        await query(`UPDATE password_campaigns SET status = 'completed', completed_at = CURRENT_TIMESTAMP WHERE id = $1`, [campaignId]);
      }
    },
    { connection: connection as any }
  );

  return worker;
};

let passwordCampaignWorker: Worker | null = null;
export const ensurePasswordCampaignWorker = () => {
  if (!getRedisConnectionOptions()) return null;
  if (passwordCampaignWorker) return passwordCampaignWorker;
  passwordCampaignWorker = startPasswordCampaignWorker();
  return passwordCampaignWorker;
};
