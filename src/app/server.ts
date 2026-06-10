
import 'dotenv/config';
import express from 'express';
import cors from 'cors';
import path from 'path';
import fs from 'fs';
import { Server as SocketIOServer } from 'socket.io';
import http from 'http';
import { apiKeyAuth, getApiKey } from './middleware/apiKeyAuth';
import { AppSettingsDb, GraphAccountDb, isUsingSQLite, LogDb, initDb, OfferDb, query, EmailListDb, GeoIspDb, PasswordCampaignDb } from './services/database';
import { MetricsService } from './services/metricsService';
import { NetworkApiService } from './services/networkApiService';
import { sendMailFromPool } from './services/graphMailService';
import { enqueuePasswordCampaignBatches, ensurePasswordCampaignWorker } from './services/passwordCampaignQueue';
import { getMicrosoftGraphMe, pollMicrosoftGraphDeviceCode, refreshMicrosoftGraphAccessToken, sendMicrosoftGraphEmailWithAccessToken, startMicrosoftGraphDeviceCode } from './services/microsoftGraph';
import axios from 'axios';
import crypto from 'crypto';
import AdmZip from 'adm-zip';
import Redis from 'ioredis';

const app = express();
const port = process.env.PORT || 3099;
const emailUploadProgress = new Map<string, { status: 'running' | 'completed' | 'failed'; progress: number; stage: string; details?: any; error?: string }>();
const localCampaignSendState = new Map<string, { startedAt: number; total: number }>();
const localCampaignStartState = new Set<string>();
const graphAccessTokenCache = new Map<string, { token: string; expiresAt: number; refreshToken: string }>();
let redisClient: any = null;
const getRedis = () => {
  const url = String(process.env.REDIS_URL || '').trim();
  if (!url) return null;
  if (!redisClient) {
    redisClient = new (Redis as any)(url, { lazyConnect: true, maxRetriesPerRequest: 0, retryStrategy: () => null });
    redisClient.on('error', () => {});
  }
  return redisClient;
};

app.use(cors());
app.use(express.json({ limit: '200mb' }));
app.use(express.urlencoded({ extended: true, limit: '200mb' }));

const getFrontendBaseUrl = async () => String((await AppSettingsDb.get('FRONTEND_BASE_URL')) || process.env.FRONTEND_BASE_URL || 'http://localhost:5173').replace(/\/+$/, '');
const getExpectedApiKey = () => String(getApiKey() || 'default-dev-key');

// --- Serve Frontend ---
const webAppPath = path.join(process.cwd(), 'public');
app.use(express.static(webAppPath));

app.get('/ping', (req, res) => res.send('pong'));

const apiRouter = express.Router();
apiRouter.get('/stats', async (_req, res) => {
  try {
    const projects = await query('SELECT COUNT(*) as c FROM graph_accounts');
    const totalAccounts = Number((projects as any)?.rows?.[0]?.c || 0);
    res.json({ totalProjects: totalAccounts, onlineWorkers: 0, jobQueues: 0 });
  } catch { res.json({ totalProjects: 0, onlineWorkers: 0, jobQueues: 0 }); }
});

apiRouter.get('/jobs', async (_req, res) => {
  res.json([]);
});

// --- Networks / Offers / Password campaigns (minimal list endpoints) ---
// These endpoints are used by multiple pages; implement them with direct SQL
// so the UI can render even if higher-level DB helper modules are incomplete.

apiRouter.get('/networks', async (_req, res) => {
  try {
    const rows = await query(
      'SELECT id, name, api_driver, api_url, affiliate_id, is_active, last_sync_at, notes, created_at FROM networks ORDER BY created_at DESC'
    );
    res.json((rows as any)?.rows ?? []);
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to load networks') });
  }
});

apiRouter.post('/networks', async (req, res) => {
  try {
    const { name, api_driver, api_url, affiliate_id, api_key, api_secret, username, password, notes, is_active } = req.body;

    if (!name || !api_driver) {
      return res.status(400).json({ error: 'Name and API driver are required' });
    }

    // Validate based on driver (MTM_SMTP_PRO logic)
    const driver = api_driver.toLowerCase();
    if (driver === 'everflow' && (!api_key || !affiliate_id)) {
      return res.status(400).json({ error: 'Everflow requires API key and affiliate ID' });
    }
    if (driver === 'hitpath' && (!api_key || !api_secret || !api_url)) {
      return res.status(400).json({ error: 'HitPath requires API key, secret, and URL' });
    }
    if (driver === 'cake' && (!username || !password || !api_url || !affiliate_id)) {
      return res.status(400).json({ error: 'Cake requires username, password, URL, and affiliate ID' });
    }
    if (driver === 'hasoffers' && (!api_key || !api_url)) {
      return res.status(400).json({ error: 'HasOffers requires API key and URL' });
    }
    if (driver === 'customoffers' && !api_key) {
      return res.status(400).json({ error: 'Custom offers requires API key' });
    }

    const id = crypto.randomUUID();
    await query(
      `INSERT INTO networks (id, name, api_driver, api_url, affiliate_id, api_key, api_secret, username, password, notes, is_active, created_at)
       VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12)`,
      [id, name, api_driver, api_url, affiliate_id, api_key, api_secret, username, password, notes, is_active !== false, new Date()]
    );

    res.json({ id, message: 'Network created successfully' });
  } catch (err: any) {
    console.error('Failed to create network:', err);
    res.status(500).json({ error: String(err?.message || err || 'Failed to create network') });
  }
});

apiRouter.put('/networks/:id', async (req, res) => {
  try {
    const { id } = req.params;
    const { name, api_driver, api_url, affiliate_id, api_key, api_secret, username, password, notes, is_active } = req.body;

    if (!name || !api_driver) {
      return res.status(400).json({ error: 'Name and API driver are required' });
    }

    // Validate based on driver (MTM_SMTP_PRO logic)
    const driver = api_driver.toLowerCase();
    if (driver === 'everflow' && (!api_key || !affiliate_id)) {
      return res.status(400).json({ error: 'Everflow requires API key and affiliate ID' });
    }
    if (driver === 'hitpath' && (!api_key || !api_secret || !api_url)) {
      return res.status(400).json({ error: 'HitPath requires API key, secret, and URL' });
    }
    if (driver === 'cake' && (!username || !password || !api_url || !affiliate_id)) {
      return res.status(400).json({ error: 'Cake requires username, password, URL, and affiliate ID' });
    }
    if (driver === 'hasoffers' && (!api_key || !api_url)) {
      return res.status(400).json({ error: 'HasOffers requires API key and URL' });
    }
    if (driver === 'customoffers' && !api_key) {
      return res.status(400).json({ error: 'Custom offers requires API key' });
    }

    await query(
      `UPDATE networks SET
        name = $1, api_driver = $2, api_url = $3, affiliate_id = $4,
        api_key = $5, api_secret = $6, username = $7, password = $8,
        notes = $9, is_active = $10, updated_at = $11
       WHERE id = $12`,
      [name, api_driver, api_url, affiliate_id, api_key, api_secret, username, password, notes, is_active !== false, new Date(), id]
    );

    res.json({ message: 'Network updated successfully' });
  } catch (err: any) {
    console.error('Failed to update network:', err);
    res.status(500).json({ error: String(err?.message || err || 'Failed to update network') });
  }
});

apiRouter.delete('/networks/:id', async (req, res) => {
  try {
    const { id } = req.params;
    await query('DELETE FROM networks WHERE id = $1', [id]);
    res.json({ message: 'Network deleted successfully' });
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to delete network') });
  }
});

apiRouter.post('/networks/:id/test', async (req, res) => {
  try {
    const { id } = req.params;

    // Get network from database
    const networkRows = await query(
      'SELECT id, name, api_driver, api_url, affiliate_id, api_key, api_secret, username, password FROM networks WHERE id = $1',
      [id]
    );

    if (!networkRows || !(networkRows as any).rows || (networkRows as any).rows.length === 0) {
      return res.status(404).json({ success: false, message: 'Network not found' });
    }

    const network = (networkRows as any).rows[0];
    const networkWithCreds = {
      id: network.id,
      name: network.name,
      api_driver: network.api_driver,
      api_url: network.api_url,
      affiliate_id: network.affiliate_id,
      credentials: {
        api_key: network.api_key,
        api_secret: network.api_secret,
        username: network.username,
        password: network.password
      }
    };

    // Use the NetworkApiService for testing
    const networkService = new NetworkApiService(networkWithCreds);
    const result = await networkService.testConnection();

    res.json(result);
  } catch (err: any) {
    console.error('Network test failed:', err);
    res.status(500).json({
      success: false,
      message: `Test failed: ${err.message}`,
      error: err.message
    });
  }
});

apiRouter.post('/networks/:id/sync', async (req, res) => {
  try {
    const { id } = req.params;
    const { offerIds } = req.body || {};

    // Get network from database
    const networkRows = await query(
      'SELECT id, name, api_driver, api_url, affiliate_id, api_key, api_secret, username, password FROM networks WHERE id = $1',
      [id]
    );

    if (!networkRows || !(networkRows as any).rows || (networkRows as any).rows.length === 0) {
      return res.status(404).json({ error: 'Network not found' });
    }

    const network = (networkRows as any).rows[0];
    const networkWithCreds = {
      id: network.id,
      name: network.name,
      api_driver: network.api_driver,
      api_url: network.api_url,
      affiliate_id: network.affiliate_id,
      credentials: {
        api_key: network.api_key,
        api_secret: network.api_secret,
        username: network.username,
        password: network.password
      }
    };

    // Use NetworkApiService to sync offers
    const networkService = new NetworkApiService(networkWithCreds);

    // Test connection first
    const testResult = await networkService.testConnection();
    if (!testResult.success) {
      return res.status(400).json({ error: `Network connection failed: ${testResult.message}` });
    }

    // Fetch offers from the network API
    const offers = await networkService.fetchOffers();

    let offersInserted = 0;
    let creativesInserted = 0;

    // Insert/update offers in database
    for (const offer of offers) {
      // Check if offer already exists
      const existingOffer = await query('SELECT id FROM offers WHERE network_id = $1 AND network_offer_id = $2', [id, offer.network_offer_id]);

      if ((existingOffer as any)?.rows?.length > 0) {
        // Update existing offer
        await query(
          `UPDATE offers SET
            name = $1, description = $2, status = $3, payout = $4, currency = $5,
            lead_link = $6, preview_url = $7, subject_lines = $8, from_lines = $9,
            unsub_link = $10, supression_link = $11, updated_at = $12
           WHERE network_id = $13 AND network_offer_id = $14`,
          [
            offer.name, offer.description, offer.status, offer.payout, offer.currency,
            offer.lead_link, offer.preview_url, offer.subject_lines, offer.from_lines,
            offer.unsub_link, offer.supression_link, new Date(), id, offer.network_offer_id
          ]
        );
      } else {
        // Insert new offer
        const offerId = crypto.randomUUID();
        await query(
          `INSERT INTO offers (
            id, network_id, network_offer_id, name, description, status, payout, currency,
            lead_link, preview_url, subject_lines, from_lines, unsub_link, supression_link, created_at
          ) VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12, $13, $14, $15)`,
          [
            offerId, id, offer.network_offer_id, offer.name, offer.description, offer.status,
            offer.payout, offer.currency, offer.lead_link, offer.preview_url,
            offer.subject_lines, offer.from_lines, offer.unsub_link, offer.supression_link, new Date()
          ]
        );
        offersInserted++;
      }

      // Handle creatives
      if (offer.creatives && offer.creatives.length > 0) {
        for (const creative of offer.creatives) {
          // Check if creative already exists
          const existingCreative = await query(
            'SELECT id FROM offer_creatives WHERE network_id = $1 AND network_offer_id = $2 AND filename = $3',
            [id, offer.network_offer_id, creative.filename]
          );

          if ((existingCreative as any)?.rows?.length === 0) {
            // Insert new creative
            const creativeId = crypto.randomUUID();
            await query(
              `INSERT INTO offer_creatives (
                id, network_id, network_offer_id, content, type, filename, metadata, created_at
              ) VALUES ($1, $2, $3, $4, $5, $6, $7, $8)`,
              [
                creativeId, id, offer.network_offer_id, creative.content, creative.type,
                creative.filename, creative.metadata || {}, new Date()
              ]
            );
            creativesInserted++;
          }
        }
      }
    }

    // Update last sync timestamp
    await query('UPDATE networks SET last_sync_at = $1 WHERE id = $2', [new Date(), id]);

    res.json({
      offers: offersInserted,
      creatives: creativesInserted,
      message: `Network sync completed successfully. ${offersInserted} offers and ${creativesInserted} creatives added/updated.`
    });
  } catch (err: any) {
    console.error('Network sync failed:', err);
    res.status(500).json({ error: String(err?.message || err || 'Failed to sync network') });
  }
});

apiRouter.get('/offers', async (req, res) => {
  try {
    const limitRaw = req.query?.limit;
    const offsetRaw = req.query?.offset;
    const limit = Math.max(1, Number(Array.isArray(limitRaw) ? limitRaw[0] : limitRaw || 50) || 50);
    const offset = Math.max(0, Number(Array.isArray(offsetRaw) ? offsetRaw[0] : offsetRaw || 0) || 0);

    const qRaw = req.query?.q;
    const networkIdRaw = req.query?.networkId;
    const q = String(Array.isArray(qRaw) ? qRaw[0] : qRaw || '').trim().toLowerCase();
    const networkId = String(Array.isArray(networkIdRaw) ? networkIdRaw[0] : networkIdRaw || '').trim();

    const params: any[] = [];
    const whereParts: string[] = [];
    if (networkId) {
      params.push(networkId);
      whereParts.push(`o.network_id = $${params.length}`);
    }
    if (q) {
      params.push(`%${q}%`);
      const idx = params.length;
      whereParts.push(`(LOWER(o.name) LIKE $${idx} OR LOWER(o.network_offer_id) LIKE $${idx})`);
    }

    const whereSql = whereParts.length ? `WHERE ${whereParts.join(' AND ')}` : '';

    const totalRes = await query(
      `
        SELECT COUNT(*) as total
        FROM offers o
        ${whereSql}
      `,
      params
    );
    const total = Number((totalRes as any)?.rows?.[0]?.total || 0);

    const dataRes = await query(
      `
        SELECT
          o.*,
          n.name as network_name,
          n.api_driver as api_driver,
          n.api_driver as network_driver,
          o.network_offer_id as reference
        FROM offers o
        LEFT JOIN networks n ON n.id = o.network_id
        ${whereSql}
        ORDER BY o.created_at DESC
        LIMIT $${params.length + 1}
        OFFSET $${params.length + 2}
      `,
      [...params, limit, offset]
    );
    res.json({ offers: (dataRes as any)?.rows ?? [], total });
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to load offers') });
  }
});

apiRouter.post('/offers/:id/refresh', async (req, res) => {
  try {
    const { id } = req.params;

    // Get offer from database
    const offerRows = await query(
      'SELECT o.*, n.name as network_name, n.api_driver, n.api_url, n.affiliate_id, n.api_key, n.api_secret, n.username, n.password FROM offers o LEFT JOIN networks n ON n.id = o.network_id WHERE o.id = $1',
      [id]
    );

    if (!offerRows || !(offerRows as any).rows || (offerRows as any).rows.length === 0) {
      return res.status(404).json({ error: 'Offer not found' });
    }

    const offer = (offerRows as any).rows[0];
    const networkWithCreds = {
      id: offer.network_id,
      name: offer.network_name,
      api_driver: offer.api_driver,
      api_url: offer.api_url,
      affiliate_id: offer.affiliate_id,
      credentials: {
        api_key: offer.api_key,
        api_secret: offer.api_secret,
        username: offer.username,
        password: offer.password
      }
    };

    // Use NetworkApiService to refresh the offer
    const networkService = new NetworkApiService(networkWithCreds);
    const refreshedOffer = await networkService.getOfferById(offer.network_offer_id);

    if (!refreshedOffer) {
      return res.status(404).json({ error: 'Offer not found in network API' });
    }

    // Update the offer in database with refreshed data
    await query(
      `UPDATE offers SET
        name = $1,
        description = $2,
        status = $3,
        payout = $4,
        currency = $5,
        lead_link = $6,
        preview_url = $7,
        subject_lines = $8,
        from_lines = $9,
        unsub_link = $10,
        supression_link = $11,
        updated_at = $12
       WHERE id = $13`,
      [
        refreshedOffer.name,
        refreshedOffer.description,
        refreshedOffer.status,
        refreshedOffer.payout,
        refreshedOffer.currency,
        refreshedOffer.lead_link,
        refreshedOffer.preview_url,
        refreshedOffer.subject_lines,
        refreshedOffer.from_lines,
        refreshedOffer.unsub_link,
        refreshedOffer.supression_link,
        new Date(),
        id
      ]
    );

    res.json({ message: 'Offer refreshed successfully' });
  } catch (err: any) {
    console.error('Offer refresh failed:', err);
    res.status(500).json({ error: String(err?.message || err || 'Failed to refresh offer') });
  }
});

apiRouter.get('/offers/:id', async (req, res) => {
  try {
    const { id } = req.params;

    const offerRows = await query(
      `
        SELECT
          o.*,
          n.name as network_name,
          n.api_driver as api_driver,
          n.api_driver as network_driver,
          o.network_offer_id as reference
        FROM offers o
        LEFT JOIN networks n ON n.id = o.network_id
        WHERE o.id = $1
      `,
      [id]
    );

    if (!offerRows || !(offerRows as any).rows || (offerRows as any).rows.length === 0) {
      return res.status(404).json({ error: 'Offer not found' });
    }

    res.json((offerRows as any).rows[0]);
  } catch (err: any) {
    console.error('Failed to get offer:', err);
    res.status(500).json({ error: String(err?.message || err || 'Failed to get offer') });
  }
});

apiRouter.get('/offers/:id/suppression-file', async (req, res) => {
  try {
    const { id } = req.params;

    // Get offer from database
    const offerRows = await query('SELECT o.*, n.api_driver FROM offers o LEFT JOIN networks n ON n.id = o.network_id WHERE o.id = $1', [id]);

    if (!offerRows || !(offerRows as any).rows || (offerRows as any).rows.length === 0) {
      return res.status(404).json({ error: 'Offer not found' });
    }

    const offer = (offerRows as any).rows[0];

    if (!offer.supression_link) {
      return res.status(404).json({ error: 'No suppression file available for this offer' });
    }

    // For now, redirect to the suppression link
    // In a full implementation, you might want to proxy or cache the file
    res.redirect(offer.supression_link);
  } catch (err: any) {
    console.error('Failed to get suppression file:', err);
    res.status(500).json({ error: String(err?.message || err || 'Failed to get suppression file') });
  }
});

apiRouter.post('/password-campaigns/preview', async (req, res) => {
  try {
    const pairs = normalizeSelections(req.body?.selections);
    if (!pairs.length) return res.status(400).json({ error: 'selections are required' });

    const offerId = String(req.body?.offerId || '').trim();

    const emailMd5ByEmail = new Map<string, string>();
    for (const p of pairs) {
      const gid = String(p.groupId || '').trim();
      const segTypes = Array.isArray(p.segmentTypes) ? p.segmentTypes.map((x) => String(x)).filter(Boolean) : [];
      if (!gid || !segTypes.length) continue;
      const uniqueSegTypes = Array.from(new Set(segTypes));
      const placeholders = uniqueSegTypes.map((_, i) => `$${i + 2}`).join(', ');
      const segRes = await query(
        `SELECT id FROM email_list_segments WHERE group_id = $1 AND segment_type IN (${placeholders})`,
        [gid, ...uniqueSegTypes]
      );
      const segIds = (segRes.rows as any[]).map((r) => String(r.id)).filter(Boolean);
      if (!segIds.length) continue;
      for (let i = 0; i < segIds.length; i += 500) {
        const chunk = segIds.slice(i, i + 500);
        const ph = chunk.map((_, idx) => `$${idx + 1}`).join(', ');
        const emRes = await query(
          `SELECT LOWER(email) as email, LOWER(email_md5) as email_md5 FROM email_list_emails WHERE segment_id IN (${ph})`,
          chunk
        );
        for (const row of emRes.rows as any[]) {
          const email = String(row.email || '').toLowerCase();
          if (!email) continue;
          const md5 = String(row.email_md5 || '').toLowerCase();
          if (md5) emailMd5ByEmail.set(email, md5);
          else if (!emailMd5ByEmail.has(email)) emailMd5ByEmail.set(email, '');
        }
      }
    }

    const totalInSegment = emailMd5ByEmail.size;

    const blacklistRes = await query('SELECT LOWER(email) as email FROM email_blacklist');
    const hardbounceRes = await query('SELECT LOWER(email) as email FROM email_hardbounces');
    const bl = new Set((blacklistRes.rows as any[]).map((r) => String(r.email || '').toLowerCase()).filter(Boolean));
    const hb = new Set((hardbounceRes.rows as any[]).map((r) => String(r.email || '').toLowerCase()).filter(Boolean));

    let suppressionEmails = new Set<string>();
    let suppressionMd5s = new Set<string>();
    let suppressionConfigured = false;
    let suppressionNote = '';

    if (offerId) {
      const offerRes = await query('SELECT supression_link FROM offers WHERE id = $1', [offerId]);
      const supLink = String((offerRes.rows?.[0] as any)?.supression_link || '').trim();
      if (!supLink) {
        suppressionConfigured = false;
        suppressionNote = 'Offer has no suppression link';
      } else {
        suppressionConfigured = true;
        const sup = await downloadOfferSuppression(offerId);
        suppressionEmails = new Set((sup.emails || []).map((e) => String(e || '').trim().toLowerCase()).filter(Boolean));
        suppressionMd5s = new Set((sup.md5s || []).map((m) => String(m || '').trim().toLowerCase()).filter(Boolean));
      }
    }

    let suppressed = 0;
    for (const [email, md5] of emailMd5ByEmail.entries()) {
      if (bl.has(email) || hb.has(email)) {
        suppressed++;
        continue;
      }
      if (suppressionEmails.size && suppressionEmails.has(email)) {
        suppressed++;
        continue;
      }
      if (suppressionMd5s.size && md5 && suppressionMd5s.has(md5)) {
        suppressed++;
        continue;
      }
    }

    const targeted = Math.max(0, totalInSegment - suppressed);

    return res.json({
      total_in_segment: totalInSegment,
      total_suppressed_in_segment: suppressed,
      total_targeted: targeted,
      suppression_configured: suppressionConfigured,
      suppression_note: suppressionNote || undefined
    });
  } catch (err: any) {
    return res.status(500).json({ error: String(err?.message || err || 'Suppression preview failed') });
  }
});

apiRouter.post('/password-campaigns', async (req, res) => {
  try {
    const name = String(req.body?.name || '').trim() || `Campaign ${new Date().toISOString()}`;
    const offerId = String(req.body?.offerId || '').trim();
    const skipSuppression = Boolean(req.body?.skipSuppression);
    const emailsPerMinute = Math.max(1, Math.min(2000, Number(req.body?.emailsPerMinute || 120)));
    const templateMode = String(req.body?.templateMode || 'custom').trim() || 'custom';
    const offerCreativeId = String(req.body?.offerCreativeId || '').trim();
    const subject = String(req.body?.subject || '').trim() || 'Message';
    const htmlFromBody = String(req.body?.html || '');
    const graphAccountIds = Array.isArray(req.body?.graphAccountIds) ? req.body.graphAccountIds : [];

    const selections = normalizeSelections(req.body?.selections);
    if (!selections.length) return res.status(400).json({ error: 'selections are required' });
    if (!offerId) return res.status(400).json({ error: 'offerId is required' });

    let html = htmlFromBody;
    if (templateMode === 'offer_creative') {
      if (!offerCreativeId) return res.status(400).json({ error: 'offerCreativeId is required' });
      const crRes = await query('SELECT content FROM offer_creatives WHERE id = $1', [offerCreativeId]);
      html = String((crRes.rows?.[0] as any)?.content || '');
    }
    if (!html) return res.status(400).json({ error: 'html is required' });

    const allEmails = await loadEmailsFromPairs(selections);

    const blacklistRes = await query('SELECT LOWER(email) as email FROM email_blacklist');
    const hardbounceRes = await query('SELECT LOWER(email) as email FROM email_hardbounces');
    const bl = new Set((blacklistRes.rows as any[]).map((r) => String(r.email || '').toLowerCase()).filter(Boolean));
    const hb = new Set((hardbounceRes.rows as any[]).map((r) => String(r.email || '').toLowerCase()).filter(Boolean));

    let suppressionEmails = new Set<string>();
    let suppressionMd5s = new Set<string>();
    if (!skipSuppression && offerId) {
      const sup = await downloadOfferSuppression(offerId);
      suppressionEmails = new Set((sup.emails || []).map((e) => String(e || '').trim().toLowerCase()).filter(Boolean));
      suppressionMd5s = new Set((sup.md5s || []).map((m) => String(m || '').trim().toLowerCase()).filter(Boolean));
    }

    const targeted: string[] = [];
    let suppressed = 0;
    for (const email of allEmails) {
      if (bl.has(email) || hb.has(email)) {
        suppressed++;
        continue;
      }
      if (suppressionEmails.size && suppressionEmails.has(email)) {
        suppressed++;
        continue;
      }
      if (suppressionMd5s.size) {
        const md5 = crypto.createHash('md5').update(email).digest('hex');
        if (suppressionMd5s.has(md5)) {
          suppressed++;
          continue;
        }
      }
      targeted.push(email);
    }

    const id = `pcmp-${crypto.randomUUID()}`;
    await query(
      `
        INSERT INTO password_campaigns
          (id, name, status, offer_id, template_mode, offer_creative_id, subject, html, emails_per_minute, skip_suppression, selections, graph_account_ids,
           total_in_segment, total_suppressed, total_targeted, created_at)
        VALUES
          ($1,$2,'draft',$3,$4,$5,$6,$7,$8,$9,$10,$11,$12,$13,$14,CURRENT_TIMESTAMP)
      `,
      [
        id,
        name,
        offerId,
        templateMode,
        offerCreativeId || null,
        subject,
        html,
        emailsPerMinute,
        skipSuppression,
        JSON.stringify(selections),
        JSON.stringify(graphAccountIds),
        Number(allEmails.size || 0),
        Number(suppressed || 0),
        Number(targeted.length || 0)
      ]
    );

    for (let i = 0; i < targeted.length; i += 500) {
      const chunk = targeted.slice(i, i + 500);
      const values: string[] = [];
      const params: any[] = [];
      for (let j = 0; j < chunk.length; j++) {
        const rid = `pcr-${crypto.randomUUID()}`;
        values.push(`($${params.length + 1}, $${params.length + 2}, $${params.length + 3}, 'queued', CURRENT_TIMESTAMP)`);
        params.push(rid, id, chunk[j]);
      }
      await query(
        `
          INSERT INTO password_campaign_recipients (id, campaign_id, email, status, created_at)
          VALUES ${values.join(', ')}
          ON CONFLICT (campaign_id, email) DO NOTHING
        `,
        params
      );
    }

    res.json({ ok: true, id, totals: { total_in_segment: allEmails.size, total_suppressed: suppressed, total_targeted: targeted.length } });
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Create campaign failed') });
  }
});

apiRouter.delete('/password-campaigns/:id', async (req, res) => {
  try {
    const id = String(req.params?.id || '').trim();
    if (!id) return res.status(400).json({ ok: false, error: 'id is required' });
    await query('DELETE FROM password_campaigns WHERE id = $1', [id]);
    res.json({ ok: true });
  } catch (err: any) {
    res.status(500).json({ ok: false, error: String(err?.message || err || 'Delete failed') });
  }
});

apiRouter.post('/password-campaigns/:id/start', async (req, res) => {
  try {
    const id = String(req.params?.id || '').trim();
    if (!id) return res.status(400).json({ ok: false, error: 'id is required' });
    const redisUrl = String(process.env.REDIS_URL || '').trim();
    if (!redisUrl) return res.status(400).json({ ok: false, error: 'Redis not configured (set REDIS_URL)' });

    ensurePasswordCampaignWorker();

    const maxEmails = req.body?.maxEmails != null ? Number(req.body.maxEmails) : null;
    const limit = maxEmails != null ? Math.max(1, Math.min(500_000, maxEmails)) : 500_000;
    const recRes = await query(
      `
        SELECT email
        FROM password_campaign_recipients
        WHERE campaign_id = $1 AND status = 'queued'
        ORDER BY created_at ASC
        LIMIT $2
      `,
      [id, limit]
    );
    const emails = (recRes.rows as any[]).map((r) => String(r.email || '').trim().toLowerCase()).filter(Boolean);
    if (!emails.length) return res.json({ ok: true, enqueued: { batches: 0, recipients: 0 } });

    await query(`UPDATE password_campaigns SET status = 'running', started_at = COALESCE(started_at, CURRENT_TIMESTAMP) WHERE id = $1`, [id]);
    const enqueued = await enqueuePasswordCampaignBatches(id, emails);
    res.json({ ok: true, enqueued });
  } catch (err: any) {
    res.status(500).json({ ok: false, error: String(err?.message || err || 'Start failed') });
  }
});

apiRouter.post('/password-campaigns/:id/stop', async (req, res) => {
  try {
    const id = String(req.params?.id || '').trim();
    if (!id) return res.status(400).json({ ok: false, error: 'id is required' });
    await query(`UPDATE password_campaigns SET status = 'stopped', completed_at = COALESCE(completed_at, CURRENT_TIMESTAMP) WHERE id = $1`, [id]);
    const r = getRedis();
    if (r) {
      try {
        await r.connect();
        await r.del(`cmp_pause_until:${id}`);
      } catch {}
    }
    res.json({ ok: true });
  } catch (err: any) {
    res.status(500).json({ ok: false, error: String(err?.message || err || 'Stop failed') });
  }
});

apiRouter.post('/password-campaigns/:id/pause', async (req, res) => {
  try {
    const id = String(req.params?.id || '').trim();
    if (!id) return res.status(400).json({ ok: false, error: 'id is required' });
    const minutes = Math.max(1, Math.min(24 * 60, Number(req.body?.minutes || 60)));
    const until = Date.now() + minutes * 60_000;
    await query(`UPDATE password_campaigns SET status = 'paused' WHERE id = $1`, [id]);
    const r = getRedis();
    if (r) {
      await r.connect();
      await r.set(`cmp_pause_until:${id}`, String(until), 'PX', minutes * 60_000);
    }
    res.json({ ok: true, until });
  } catch (err: any) {
    res.status(500).json({ ok: false, error: String(err?.message || err || 'Pause failed') });
  }
});

apiRouter.post('/password-campaigns/:id/resume', async (req, res) => {
  try {
    const id = String(req.params?.id || '').trim();
    if (!id) return res.status(400).json({ ok: false, error: 'id is required' });
    await query(`UPDATE password_campaigns SET status = 'running' WHERE id = $1`, [id]);
    const r = getRedis();
    if (r) {
      await r.connect();
      await r.del(`cmp_pause_until:${id}`);
    }
    res.json({ ok: true });
  } catch (err: any) {
    res.status(500).json({ ok: false, error: String(err?.message || err || 'Resume failed') });
  }
});

apiRouter.get('/password-campaigns/:id/progress', async (req, res) => {
  try {
    const id = String(req.params?.id || '').trim();
    if (!id) return res.status(400).json({ error: 'id is required' });
    const cRes = await query(
      `
        SELECT status, total_targeted, total_sent, total_failed, total_opened
        FROM password_campaigns
        WHERE id = $1
        LIMIT 1
      `,
      [id]
    );
    const row = (cRes.rows?.[0] as any) || null;
    if (!row) return res.status(404).json({ error: 'Campaign not found' });

    const total = Number(row.total_targeted || 0);
    const sent = Number(row.total_sent || 0);
    const failed = Number(row.total_failed || 0);
    const opened = Number(row.total_opened || 0);
    const done = sent + failed + opened;
    const progress = total > 0 ? Math.max(0, Math.min(100, Math.round((done / total) * 100))) : 0;

    const status = String(row.status || '');
    const stage =
      status === 'running' ? 'sending' : status === 'paused' ? 'paused' : status === 'completed' ? 'completed' : status === 'stopped' ? 'stopped' : 'idle';

    res.json({ stage, progress, details: { total, sent, failed, opened } });
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Progress failed') });
  }
});

apiRouter.get('/password-campaigns/:id/recipients', async (req, res) => {
  try {
    const id = String(req.params?.id || '').trim();
    if (!id) return res.status(400).json({ error: 'id is required' });
    const limit = Math.max(1, Math.min(500, Number(req.query?.limit || 200)));
    const offset = Math.max(0, Math.min(2_000_000, Number(req.query?.offset || 0)));
    const recRes = await query(
      `
        SELECT
          email,
          status,
          clerk_app_id,
          retries,
          last_error_type,
          error,
          last_attempt_at,
          created_at
        FROM password_campaign_recipients
        WHERE campaign_id = $1
        ORDER BY created_at ASC
        LIMIT $2 OFFSET $3
      `,
      [id, limit, offset]
    );
    res.json((recRes as any).rows ?? []);
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Recipients failed') });
  }
});

apiRouter.get('/password-campaigns/:id/failed', async (req, res) => {
  try {
    const id = String(req.params?.id || '').trim();
    if (!id) return res.status(400).json({ error: 'id is required' });
    const limit = Math.max(1, Math.min(500, Number(req.query?.limit || 200)));
    const offset = Math.max(0, Math.min(2_000_000, Number(req.query?.offset || 0)));

    const totalRes = await query(`SELECT COUNT(*) as c FROM password_campaign_recipients WHERE campaign_id = $1 AND status = 'failed'`, [id]);
    const total = Number((totalRes.rows?.[0] as any)?.c || 0);

    const rowsRes = await query(
      `
        SELECT
          email,
          status,
          clerk_app_id,
          retries,
          last_error_type,
          error,
          last_attempt_at,
          created_at
        FROM password_campaign_recipients
        WHERE campaign_id = $1 AND status = 'failed'
        ORDER BY last_attempt_at DESC NULLS LAST
        LIMIT $2 OFFSET $3
      `,
      [id, limit, offset]
    );
    res.json({ total, rows: (rowsRes as any).rows ?? [] });
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed log failed') });
  }
});

apiRouter.post('/password-campaigns/:id/retry-failed', async (req, res) => {
  try {
    const id = String(req.params?.id || '').trim();
    if (!id) return res.status(400).json({ ok: false, error: 'id is required' });
    const redisUrl = String(process.env.REDIS_URL || '').trim();
    if (!redisUrl) return res.status(400).json({ ok: false, error: 'Redis not configured (set REDIS_URL)' });

    const limit = Math.max(1, Math.min(50_000, Number(req.body?.limit || 5000)));
    const failedRes = await query(
      `
        SELECT email
        FROM password_campaign_recipients
        WHERE campaign_id = $1 AND status = 'failed'
        ORDER BY last_attempt_at DESC NULLS LAST
        LIMIT $2
      `,
      [id, limit]
    );
    const emails = (failedRes.rows as any[]).map((r) => String(r.email || '').trim().toLowerCase()).filter(Boolean);
    if (!emails.length) return res.json({ ok: true, queued: 0 });

    for (let i = 0; i < emails.length; i += 1000) {
      const chunk = emails.slice(i, i + 1000);
      const ph = chunk.map((_, idx) => `$${idx + 2}`).join(', ');
      await query(
        `
          UPDATE password_campaign_recipients
          SET status = 'queued',
              last_error_type = NULL,
              error = NULL
          WHERE campaign_id = $1 AND LOWER(email) IN (${ph})
        `,
        [id, ...chunk]
      );
    }

    ensurePasswordCampaignWorker();
    await enqueuePasswordCampaignBatches(id, emails);
    res.json({ ok: true, queued: emails.length });
  } catch (err: any) {
    res.status(500).json({ ok: false, error: String(err?.message || err || 'Retry failed') });
  }
});

apiRouter.get('/password-campaigns/:id/app-metrics', async (req, res) => {
  try {
    const id = String(req.params?.id || '').trim();
    if (!id) return res.status(400).json({ error: 'id is required' });

    const url = String(process.env.REDIS_URL || '').trim();
    const r = getRedis();
    if (!url || !r) {
      return res.json({ mode: 'redis', paused: false, redis: { configured: false, ok: false }, apps: [] });
    }

    let ok = false;
    try {
      await r.connect();
      const pong = await r.ping();
      ok = String(pong || '').toLowerCase() === 'pong';
    } catch {
      ok = false;
    }

    const now = Date.now();
    let pausedUntil = 0;
    let campaignPausedUntil = 0;
    try {
      const rawGlobal = await r.get('global_pause_until');
      pausedUntil = rawGlobal ? Number(rawGlobal) : 0;
    } catch {}
    try {
      const rawCampaign = await r.get(`cmp_pause_until:${id}`);
      campaignPausedUntil = rawCampaign ? Number(rawCampaign) : 0;
    } catch {}

    const paused = Math.max(pausedUntil || 0, campaignPausedUntil || 0) > now;
    res.json({
      mode: 'redis',
      paused,
      pausedUntil: pausedUntil || undefined,
      campaignPausedUntil: campaignPausedUntil || undefined,
      redis: { configured: true, ok },
      apps: []
    });
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'App metrics failed') });
  }
});

apiRouter.get('/password-campaigns', async (_req, res) => {
  try {
    const rows = await query(
      `
        SELECT
          id,
          name,
          status,
          tenant_id,
          project_id,
          project_ids,
          clerk_app_id,
          clerk_app_ids,
          clerk_redirect_url,
          clerk_template_slug,
          send_provider,
          skip_suppression,
          email_list_group_id,
          segment_type,
          list_group_ids,
          segment_types,
          selections,
          offer_id,
          template_mode,
          offer_creative_id,
          subject,
          html,
          token_ttl_minutes,
          invitation_expires_in_days,
          emails_per_minute,
          created_at,
          started_at,
          completed_at,
          total_in_segment,
          total_suppressed,
          total_targeted,
          total_sent,
          total_failed,
          total_opened
        FROM password_campaigns
        ORDER BY created_at DESC
        LIMIT 50
      `
    );
    res.json((rows as any)?.rows ?? []);
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to load password campaigns') });
  }
});

// --- Email lists (groups/geos/isps + blacklist/hardbounces search) ---
// This is intentionally implemented with direct SQL so the page can render
// even if higher-level DB helper modules are incomplete.
apiRouter.get('/email-lists', async (_req, res) => {
  try {
    const groupsRes = await query(
      `
        SELECT
          g.id,
          g.name,
          g.provider,
          g.isp_id,
          g.geo_id,
          g.isp,
          g.geo,
          g.status,
          g.created_at,
          i.name AS isp_name,
          ge.name AS geo_name
        FROM email_list_groups g
        LEFT JOIN isps i ON i.id = g.isp_id
        LEFT JOIN geos ge ON ge.id = g.geo_id
        ORDER BY g.created_at DESC
      `
    );
    const groups = (groupsRes as any)?.rows ?? [];

    const groupIds = groups.map((g: any) => g.id).filter(Boolean);
    let segRows: any[] = [];
    if (groupIds.length) {
      // Count emails per (group_id, segment_type)
      const placeholderList = groupIds.map((_: any, i: number) => `$${i + 1}`).join(', ');
      segRows = ((await query(
        `
          SELECT s.group_id, s.segment_type, COUNT(e.id) as count
          FROM email_list_segments s
          LEFT JOIN email_list_emails e ON e.segment_id = s.id
          WHERE s.group_id IN (${placeholderList})
          GROUP BY s.group_id, s.segment_type
        `,
        groupIds
      )) as any)?.rows ?? [];
    }

    const segMap = new Map<string, Record<string, number>>();
    for (const r of segRows) {
      const gid = String(r.group_id);
      const st = String(r.segment_type);
      const cnt = Number(r.count || 0);
      if (!segMap.has(gid)) segMap.set(gid, {});
      segMap.get(gid)![st] = cnt;
    }

    const out = groups.map((g: any) => ({
      id: String(g.id),
      name: String(g.name),
      provider: g.provider ? String(g.provider) : undefined,
      isp_id: g.isp_id ? String(g.isp_id) : undefined,
      geo_id: g.geo_id ? String(g.geo_id) : undefined,
      isp: g.isp ? String(g.isp) : g.isp_name ? String(g.isp_name) : undefined,
      geo: g.geo ? String(g.geo) : g.geo_name ? String(g.geo_name) : undefined,
      status: Boolean(g.status),
      segments: segMap.get(String(g.id)) || {},
      created_at: g.created_at ? String(g.created_at) : ''
    }));

    res.json(out);
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to load email lists') });
  }
});

apiRouter.get('/email-lists/geos', async (_req, res) => {
  try {
    const rows = await query('SELECT id, name, code, description, status, created_at FROM geos ORDER BY name');
    res.json((rows as any)?.rows ?? []);
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to load geos') });
  }
});

apiRouter.get('/email-lists/isps', async (_req, res) => {
  try {
    const rows = await query('SELECT id, name, domain_allow, case_type, ignore_period, status, created_at FROM isps ORDER BY name');
    res.json((rows as any)?.rows ?? []);
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to load isps') });
  }
});

apiRouter.get('/email-lists/upload-results', async (req, res) => {
  try {
    const groupId = String((req.query?.groupId as any) || '').trim();
    if (!groupId) return res.status(400).json({ error: 'groupId is required' });
    const rows = await query(
      'SELECT id, group_id, segment_type, inserted_count, already_exists, black_listed, duplicated, bounced, other_domains, created_at FROM email_upload_results WHERE group_id = $1 ORDER BY created_at DESC LIMIT 100',
      [groupId]
    );
    res.json((rows as any)?.rows ?? []);
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to load upload results') });
  }
});

apiRouter.get('/email-lists/upload-progress/:uploadJobId', async (req, res) => {
  try {
    const uploadJobId = String(req.params?.uploadJobId || '').trim();
    if (!uploadJobId) return res.status(400).json({ error: 'uploadJobId is required' });
    const state = emailUploadProgress.get(uploadJobId);
    if (!state) return res.status(404).json({ error: 'upload job not found' });
    res.json({ status: state.status, progress: state.progress, stage: state.stage, details: state.details, error: state.error });
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to load upload progress') });
  }
});

apiRouter.get('/email-lists/blacklist', async (req, res) => {
  try {
    const q = String(req.query?.q || '').trim().toLowerCase();
    const like = q ? `%${q}%` : '%';
    const rows = await query('SELECT email FROM email_blacklist WHERE LOWER(email) LIKE $1 ORDER BY email LIMIT 200', [like]);
    res.json((rows as any)?.rows ?? []);
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to load blacklist') });
  }
});

apiRouter.get('/email-lists/hardbounces', async (req, res) => {
  try {
    const q = String(req.query?.q || '').trim().toLowerCase();
    const like = q ? `%${q}%` : '%';
    const rows = await query('SELECT email FROM email_hardbounces WHERE LOWER(email) LIKE $1 ORDER BY email LIMIT 200', [like]);
    res.json((rows as any)?.rows ?? []);
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to load hardbounces') });
  }
});

apiRouter.get('/email-lists/blacklist/stats', async (_req, res) => {
  try {
    const rows = await query('SELECT COUNT(*) as total FROM email_blacklist');
    res.json({ total: Number((rows as any)?.rows?.[0]?.total || 0) });
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to load blacklist stats') });
  }
});

apiRouter.get('/email-lists/hardbounces/stats', async (_req, res) => {
  try {
    const rows = await query('SELECT COUNT(*) as total FROM email_hardbounces');
    res.json({ total: Number((rows as any)?.rows?.[0]?.total || 0) });
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to load hardbounces stats') });
  }
});

// --- Graph accounts (Microsoft Graph device-code) ---
apiRouter.get('/graph/accounts', async (_req, res) => {
  try {
    const rows = await query(
      `
        SELECT
          id,
          email,
          status,
          tenant,
          client_id,
          last_error,
          last_authed_at,
          created_at
        FROM graph_accounts
        ORDER BY created_at DESC
      `
    );
    res.json((rows as any)?.rows ?? []);
  } catch (err: any) {
    res.status(500).json({ error: String(err?.message || err || 'Failed to load graph accounts') });
  }
});

apiRouter.post('/graph/accounts/device-code/start', async (req, res) => {
  try {
    const tenant = String(req.body?.tenant || 'common').trim();
    const clientId = String(req.body?.clientId || '').trim();
    if (!clientId) return res.status(400).json({ ok: false, error: 'clientId is required' });

    const dc = await startMicrosoftGraphDeviceCode(tenant, clientId);
    res.json({
      ok: true,
      tenant,
      clientId,
      deviceCode: String((dc as any)?.device_code || ''),
      userCode: String((dc as any)?.user_code || ''),
      verificationUri: String((dc as any)?.verification_uri || ''),
      verificationUriComplete: String((dc as any)?.verification_uri_complete || ''),
      message: String((dc as any)?.message || ''),
      interval: Number((dc as any)?.interval || 5)
    });
  } catch (err: any) {
    res.status(500).json({ ok: false, error: String(err?.message || err || 'Failed to start device code') });
  }
});

apiRouter.post('/graph/accounts/device-code/poll', async (req, res) => {
  try {
    const tenant = String(req.body?.tenant || 'common').trim();
    const clientId = String(req.body?.clientId || '').trim();
    const deviceCode = String(req.body?.deviceCode || '').trim();
    if (!clientId) return res.status(400).json({ ok: false, error: 'clientId is required' });
    if (!deviceCode) return res.status(400).json({ ok: false, error: 'deviceCode is required' });

    let tokenResp: any;
    try {
      tokenResp = await pollMicrosoftGraphDeviceCode(tenant, clientId, deviceCode);
    } catch (e: any) {
      // OAuth device flow returns "authorization_pending" until user completes sign-in.
      const code = String(e?.code || '').toLowerCase();
      const msg = String(e?.message || '').toLowerCase();
      if (code === 'authorization_pending' || msg.includes('authorization_pending') || code === 'slow_down' || msg.includes('slow_down')) {
        return res.json({ pending: true });
      }
      return res.status(400).json({ ok: false, error: String(e?.message || 'Device code poll failed') });
    }

    const accessToken = String(tokenResp?.access_token || '').trim();
    const refreshToken = String(tokenResp?.refresh_token || '').trim();
    if (!accessToken || !refreshToken) {
      return res.status(400).json({ ok: false, error: 'Missing access_token or refresh_token from device-code poll' });
    }

    const me = await getMicrosoftGraphMe(accessToken);
    const emailRaw = String(me?.mail || me?.userPrincipalName || '').trim();
    if (!emailRaw || !emailRaw.includes('@')) {
      return res.status(400).json({ ok: false, error: 'Unable to resolve email from Microsoft Graph /me' });
    }
    const email = emailRaw.toLowerCase();

    // Upsert graph account record.
    const existing = await query('SELECT id FROM graph_accounts WHERE email = $1', [email]);
    const existingId = (existing as any)?.rows?.[0]?.id;

    if (existingId) {
      await query(
        `
          UPDATE graph_accounts
          SET
            status = $1,
            tenant = $2,
            client_id = $3,
            refresh_token = $4,
            last_error = NULL,
            last_authed_at = CURRENT_TIMESTAMP,
            updated_at = CURRENT_TIMESTAMP
          WHERE id = $5
        `,
        ['active', tenant, clientId, refreshToken, String(existingId)]
      );

      return res.json({
        ok: true,
        account: { id: String(existingId), email, status: 'active', tenant, client_id: clientId }
      });
    }

    const id = `ga-${crypto.randomUUID()}`;
    await query(
      `
        INSERT INTO graph_accounts
          (id, email, status, tenant, client_id, refresh_token, last_error, last_authed_at, created_at, updated_at)
        VALUES
          ($1, $2, $3, $4, $5, $6, NULL, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
      `,
      [id, email, 'active', tenant, clientId, refreshToken]
    );

    return res.json({
      ok: true,
      account: { id, email, status: 'active', tenant, client_id: clientId }
    });
  } catch (err: any) {
    res.status(500).json({ ok: false, error: String(err?.message || err || 'Device-code poll failed') });
  }
});

apiRouter.patch('/graph/accounts/:id', async (req, res) => {
  try {
    const id = String(req.params?.id || '').trim();
    const status = String(req.body?.status || '').trim();
    if (!id) return res.status(400).json({ ok: false, error: 'id is required' });
    if (!status) return res.status(400).json({ ok: false, error: 'status is required' });

    // Only allow known values to keep the UI predictable.
    const next = status === 'disabled' ? 'disabled' : status === 'active' ? 'active' : null;
    if (!next) return res.status(400).json({ ok: false, error: 'Invalid status' });

    const result = await query('UPDATE graph_accounts SET status = $1, updated_at = CURRENT_TIMESTAMP WHERE id = $2', [next, id]);
    const changes = (result as any)?.rowCount ?? (result as any)?.rows?.[0]?.count ?? 0;

    // For SQLite fallback, `better-sqlite3` run().changes is mapped by our query wrapper into rowCount.
    if (!changes && !(result as any)?.rowCount && (result as any)?.rowCount !== 0) {
      // no-op; still return ok
    }
    res.json({ ok: true });
  } catch (err: any) {
    res.status(500).json({ ok: false, error: String(err?.message || err || 'Failed to update account') });
  }
});

apiRouter.delete('/graph/accounts/:id', async (req, res) => {
  try {
    const id = String(req.params?.id || '').trim();
    if (!id) return res.status(400).json({ ok: false, error: 'id is required' });
    await query('DELETE FROM graph_accounts WHERE id = $1', [id]);
    res.json({ ok: true });
  } catch (err: any) {
    res.status(500).json({ ok: false, error: String(err?.message || err || 'Failed to delete account') });
  }
});

const autoConnectBatches = new Map<string, { paused: boolean; stopped: boolean }>();

apiRouter.get('/graph/accounts/test-stream', async (req, res) => {
  const n = Math.max(1, Math.min(10, Number(req.query.n || 5)));
  res.setHeader('Content-Type', 'text/event-stream');
  res.setHeader('Cache-Control', 'no-cache');
  res.setHeader('Connection', 'keep-alive');
  res.flushHeaders();
  res.write(`event: start\ndata: ${JSON.stringify({ batchId: 'test', total: n })}\n\n`);
  for (let i = 1; i <= n; i++) {
    await new Promise(r => setTimeout(r, 1000));
    res.write(`data: ${JSON.stringify({ email: `test${i}@example.com`, status: 'connected' })}\n\n`);
  }
  res.write(`event: done\ndata: []\n\n`);
  res.end();
});

apiRouter.post('/graph/accounts/auto-connect', async (req, res) => {
  try {
    const raw = req.body?.accounts ?? [];
    const list = Array.isArray(raw) ? raw : [];
    if (!list.length) return res.status(400).json({ ok: false, error: 'accounts array is required' });

    const clientId = String(req.body?.clientId || (await AppSettingsDb.get('MS_GRAPH_CLIENT_ID')) || process.env.MS_GRAPH_CLIENT_ID || '').trim();
    if (!clientId) return res.status(400).json({ ok: false, error: 'MS_GRAPH_CLIENT_ID not configured' });

    const concurrency = Math.max(1, Math.min(3, Number(req.body?.concurrency || 2)));
    const batchId = `batch-${crypto.randomUUID()}`;
    const control = { paused: false, stopped: false };
    autoConnectBatches.set(batchId, control);

    res.setHeader('Content-Type', 'text/event-stream');
    res.setHeader('Cache-Control', 'no-cache');
    res.setHeader('Connection', 'keep-alive');
    res.setHeader('X-Batch-Id', batchId);
    res.flushHeaders();

    // Send the batch id so frontend can control it
    res.write(`event: start\ndata: ${JSON.stringify({ batchId, total: list.length })}\n\n`);

    const onResult = (result: any) => {
      if (control.stopped) return;
      res.write(`data: ${JSON.stringify(result)}\n\n`);
      if (typeof (res as any).flush === 'function') (res as any).flush();
    };

    const shouldStop = () => control.stopped;
    const shouldPause = () => control.paused;

    const { autoConnectBatch } = require('./services/graphAccountAutomation');
    const results = await autoConnectBatch(list, clientId, concurrency, onResult, shouldPause, shouldStop);

    if (!control.stopped) {
      res.write(`event: done\ndata: ${JSON.stringify(results)}\n\n`);
    } else {
      res.write(`event: stopped\ndata: ${JSON.stringify(results)}\n\n`);
    }
    res.end();
  } catch (err: any) {
    if (!res.headersSent) return res.status(500).json({ ok: false, error: String(err?.message || err || 'Auto-connect failed') });
    res.write(`event: error\ndata: ${JSON.stringify({ error: String(err?.message || 'Auto-connect failed') })}\n\n`);
    res.end();
  } finally {
    // Clean up batch controller
    for (const [id, _] of autoConnectBatches) {
      // Keep only recent batches, clean old ones after a delay
    }
  }
});

apiRouter.post('/graph/accounts/auto-connect/:batchId/pause', (req, res) => {
  const control = autoConnectBatches.get(req.params.batchId);
  if (!control) return res.status(404).json({ ok: false, error: 'Batch not found or already finished' });
  control.paused = true;
  res.json({ ok: true, paused: true });
});

apiRouter.post('/graph/accounts/auto-connect/:batchId/resume', (req, res) => {
  const control = autoConnectBatches.get(req.params.batchId);
  if (!control) return res.status(404).json({ ok: false, error: 'Batch not found or already finished' });
  control.paused = false;
  res.json({ ok: true, paused: false });
});

apiRouter.post('/graph/accounts/auto-connect/:batchId/stop', (req, res) => {
  const control = autoConnectBatches.get(req.params.batchId);
  if (!control) return res.status(404).json({ ok: false, error: 'Batch not found or already finished' });
  control.stopped = true;
  control.paused = false;
  res.json({ ok: true, stopped: true });
  // Clean up after delay
  setTimeout(() => autoConnectBatches.delete(req.params.batchId), 5000);
});

apiRouter.use((req, res, next) => {
  console.log(`[API ROUTER] ${req.method} ${req.url}`);
  next();
});

apiRouter.post('/password-campaigns/test-raw', async (req, res) => {
  console.log('[TEST-RAW] Hit!');
  try {
    const { email, subject, html: baseHtml, graphAccountIds, offerId } = req.body;
    if (!email) return res.status(400).json({ error: 'email is required' });
    if (!subject) return res.status(400).json({ error: 'subject is required' });
    if (!baseHtml) return res.status(400).json({ error: 'html is required' });

    const requestedAccountIds = Array.isArray(graphAccountIds) ? graphAccountIds : [];
    const accountsRes = await query(
      `
        SELECT
          id,
          email,
          status,
          tenant,
          client_id,
          refresh_token,
          last_error,
          last_authed_at,
          created_at,
          updated_at
        FROM graph_accounts
        WHERE status = 'active'
        ORDER BY created_at DESC
      `
    );
    const accounts = (accountsRes as any)?.rows ?? [];
    const selectedAccounts = requestedAccountIds.length > 0 ? accounts.filter((a: any) => requestedAccountIds.includes(a.id)) : accounts;

    if (!selectedAccounts.length) {
      return res.status(400).json({ error: 'No active accounts selected or found for testing.' });
    }

    const offer = offerId ? await OfferDb.getOffer(offerId) : null;
    const link = String((offer as any)?.lead_link || (offer as any)?.preview_url || '').trim();
    const html = baseHtml.replace(/\{\{\s*EMAIL\s*\}\}/gi, email).replace(/\{\{\s*LINK\s*\}\}/gi, link || '');

    const results: Array<{ email: string; status: 'success' | 'failed'; message: string; accountEmail: string }> = [];

    for (const sender of selectedAccounts) {
      const senderLabel = String(sender.email || 'microsoft_graph');
      const cacheKey = String(sender.id || sender.email || '');
      const now = Date.now();
      let accessToken = '';
      let refreshToken = String(sender.refresh_token || '');
      let success = false;
      let message = '';

      try {
        const cached = cacheKey ? graphAccessTokenCache.get(cacheKey) : null;
        accessToken = cached && cached.expiresAt > now + 30_000 ? cached.token : '';

        if (!accessToken) {
          const refreshed = await refreshMicrosoftGraphAccessToken(String(sender.tenant || 'common'), String(sender.client_id || ''), refreshToken);
          accessToken = String(refreshed.access_token || '');
          const nextRefresh = String(refreshed.refresh_token || refreshToken);
          const expiresIn = Number(refreshed.expires_in || 0);
          if (!accessToken) throw new Error('Missing access_token');
          refreshToken = nextRefresh;
          if (cacheKey) graphAccessTokenCache.set(cacheKey, { token: accessToken, expiresAt: now + Math.max(60, expiresIn) * 1000, refreshToken });
          await query('UPDATE graph_accounts SET refresh_token = $2, last_error = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = $1', [String(sender.id), refreshToken]);
        }

        await sendMicrosoftGraphEmailWithAccessToken(accessToken, email, subject, html);
        success = true;
        message = 'Email sent successfully.';
      } catch (e: any) {
        const statusCode = e?.response?.status != null ? Number(e.response.status) : 0;
        if (statusCode === 401 && cacheKey) graphAccessTokenCache.delete(cacheKey);
        const msgRaw = String(e?.response?.data?.error?.message || e?.response?.data?.error_description || e?.response?.data?.message || e?.message || 'unknown_error');
        message = statusCode ? `Microsoft Graph Error (HTTP ${statusCode}): ${msgRaw}` : msgRaw;
        // Update graph account with error
        await query('UPDATE graph_accounts SET last_error = $2, updated_at = CURRENT_TIMESTAMP WHERE id = $1', [String(sender.id), message]);
      }
      results.push({
        email,
        status: success ? 'success' : 'failed',
        message,
        accountEmail: senderLabel
      });
    }
    res.json({ ok: true, results });
  } catch (err: any) {
    res.status(500).json({ error: err.message });
  }
});

apiRouter.post('/password-campaigns/bulk-delete', async (req, res) => {
  try {
    const ids = Array.isArray(req.body?.ids) ? req.body.ids : [];
    const normalized = ids.map((x: any) => String(x || '').trim()).filter(Boolean).slice(0, 500);
    if (!normalized.length) return res.status(400).json({ ok: false, error: 'ids are required' });
    const deleted = await PasswordCampaignDb.deleteCampaigns(normalized);
    res.json({ ok: true, deleted });
  } catch (err: any) {
    res.status(500).json({ ok: false, error: String(err.message || 'Unknown error') });
  }
});

apiRouter.get('/health', async (_req, res) => {
  res.json({ ok: true });
});

app.use('/api', apiKeyAuth, apiRouter);

app.use((err: any, req: express.Request, res: express.Response, next: express.NextFunction) => {
  if (err?.type === 'entity.too.large') {
    return res.status(413).json({ error: 'Payload too large', message: err.message });
  }
  if (err instanceof SyntaxError && (err as any).body != null) {
    return res.status(400).json({ error: 'Invalid JSON', message: err.message });
  }
  return next(err);
});

app.use((req, res, next) => {
  const start = Date.now();
  res.on('finish', () => {
    const duration = Date.now() - start;
    console.log(`[REQUEST] ${req.method} ${req.url} -> ${res.statusCode} (${duration}ms)`);
  });
  next();
});

const normalizeEmail = (v: string) => String(v || '').trim().toLowerCase();

const extractEmailsFromText = (input: string): string[] => {
  const txt = String(input || '');
  const matches = txt.match(/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/gi) || [];
  return matches.map((e) => normalizeEmail(e)).filter(Boolean);
};

const parseJsonArray = (v: any): string[] => {
  if (!v) return [];
  if (Array.isArray(v)) return v.map((x) => String(x)).filter(Boolean);
  if (typeof v === 'string') {
    try {
      const parsed = JSON.parse(v);
      if (Array.isArray(parsed)) return parsed.map((x) => String(x)).filter(Boolean);
    } catch {}
    return [];
  }
  return [];
};

const loadEmailsFromSelection = async (groupIds: string[], segmentTypes: string[]) => {
  const groupSet = new Set(groupIds.map((x) => String(x)).filter(Boolean));
  const segSet = new Set(segmentTypes.map((x) => String(x)).filter(Boolean));
  const emails = new Set<string>();
  if (!groupSet.size || !segSet.size) return emails;

  for (const groupId of groupSet) {
    const segTypes = Array.from(segSet);
    const placeholders = segTypes.map((_, i) => `$${i + 2}`).join(', ');
    const segRes = await query(
      `SELECT id FROM email_list_segments WHERE group_id = $1 AND segment_type IN (${placeholders})`,
      [groupId, ...segTypes]
    );
    const segIds = (segRes.rows as any[]).map((r) => String(r.id)).filter(Boolean);
    if (!segIds.length) continue;
    const chunks: string[][] = [];
    for (let i = 0; i < segIds.length; i += 500) chunks.push(segIds.slice(i, i + 500));
    for (const chunk of chunks) {
      const p = chunk.map((_, i) => `$${i + 1}`).join(', ');
      const emRes = await query(`SELECT LOWER(email) as email FROM email_list_emails WHERE segment_id IN (${p})`, chunk);
      for (const row of emRes.rows as any[]) {
        const e = String(row.email || '').toLowerCase();
        if (e) emails.add(e);
      }
    }
  }
  return emails;
};

const normalizeSelections = (input: any): Array<{ groupId: string; segmentTypes: string[] }> => {
  const map = new Map<string, Set<string>>();
  const add = (groupIdRaw: any, segsRaw: any) => {
    const gid = String(groupIdRaw || '').trim();
    if (!gid) return;
    const segs = Array.isArray(segsRaw) ? segsRaw : segsRaw ? [segsRaw] : [];
    for (const s of segs) {
      const st = String(s || '').trim();
      if (!st) continue;
      if (!map.has(gid)) map.set(gid, new Set<string>());
      map.get(gid)!.add(st);
    }
  };

  if (Array.isArray(input)) {
    for (const row of input) {
      add((row as any)?.groupId, (row as any)?.segmentTypes);
    }
  }

  const out: Array<{ groupId: string; segmentTypes: string[] }> = [];
  for (const [gid, segSet] of map.entries()) {
    const segs = Array.from(segSet).filter(Boolean);
    if (segs.length) out.push({ groupId: gid, segmentTypes: segs });
  }
  return out;
};

const loadEmailsFromPairs = async (pairs: Array<{ groupId: string; segmentTypes: string[] }>) => {
  const emails = new Set<string>();
  for (const p of pairs) {
    const gid = String(p.groupId || '').trim();
    const segTypes = Array.isArray(p.segmentTypes) ? p.segmentTypes.map((x) => String(x)).filter(Boolean) : [];
    if (!gid || !segTypes.length) continue;
    const segSet = new Set(segTypes);
    const uniqueSegTypes = Array.from(segSet);
    const placeholders = uniqueSegTypes.map((_, i) => `$${i + 2}`).join(', ');
    const segRes = await query(
      `SELECT id FROM email_list_segments WHERE group_id = $1 AND segment_type IN (${placeholders})`,
      [gid, ...uniqueSegTypes]
    );
    const segIds = (segRes.rows as any[]).map((r) => String(r.id)).filter(Boolean);
    if (!segIds.length) continue;
    const chunks: string[][] = [];
    for (let i = 0; i < segIds.length; i += 500) chunks.push(segIds.slice(i, i + 500));
    for (const chunk of chunks) {
      const ph = chunk.map((_, i) => `$${i + 1}`).join(', ');
      const emRes = await query(`SELECT LOWER(email) as email FROM email_list_emails WHERE segment_id IN (${ph})`, chunk);
      for (const row of emRes.rows as any[]) {
        const e = String(row.email || '').toLowerCase();
        if (e) emails.add(e);
      }
    }
  }
  return emails;
};

const buildPasswordResetTemplate = (baseHtml: string, campaignId: string) => {
  const baseUrl = process.env.PUBLIC_BASE_URL || `http://localhost:${port}`;
  const pixel = `<img src="${baseUrl}/t/pixel.gif?cid=${encodeURIComponent(campaignId)}&e={{EMAIL}}" width="1" height="1" style="display:none" />`;
  const resetBlock = `<div style="margin:24px 0"><a href="{{LINK}}" style="display:inline-block;padding:12px 18px;background:#0d6efd;color:#fff;text-decoration:none;border-radius:8px">Reset Password</a></div>`;
  let html = String(baseHtml || '');
  if (!html.toLowerCase().includes('{{link}}')) {
    html = `${resetBlock}${html}`;
  }
  if (!html.toLowerCase().includes('pixel.gif')) {
    html = `${pixel}${html}`;
  }
  html = html.split('{{RESET_LINK}}').join('{{LINK}}');
  html = html.split('{{PASSWORD_RESET_LINK}}').join('{{LINK}}');
  return html;
};

const assertSuppressionHostAllowed = (hostname: string) => {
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
  const envAllow = String(process.env.SUPPRESSION_ALLOW_HOSTS || '')
    .split(',')
    .map((x) => x.trim().toLowerCase())
    .filter(Boolean);
  const allow = envAllow.length ? envAllow : defaultAllow;
  const wildcard = allow.includes('*');
  const allowed = allow.some((h) => hostname === h || hostname.endsWith(`.${h}`));
  if (!wildcard && !allowed) throw new Error(`Suppression host not allowed: ${hostname}`);
};

const fetchSuppressionFile = async (url: URL) => {
  const hostname = url.hostname.toLowerCase();
  const timeout = 20000;

  const optizmoKey = String(process.env.OPTIZMO_API_KEY || '').trim();
  const accessKey = String(process.env.AFFILIATE_ACCESS_KEY_TOKEN || '').trim();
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
        assertSuppressionHostAllowed(next.hostname.toLowerCase());
        current = next;
        continue;
      }
      if (status >= 200 && status < 300) {
        return { buf: Buffer.from(res.data), contentType: res.headers['content-type'] || 'application/octet-stream' };
      }
      const message = res.data?.error?.message || res.data?.message || res.data?.error || res.statusText;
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

const downloadOfferSuppression = async (offerId: string) => {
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
  const hostname = url.hostname.toLowerCase();
  assertSuppressionHostAllowed(hostname);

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

  const isOptizmoAccessKeyLink = () => {
    const h = hostname;
    return (
      h.endsWith('affiliateaccesskey.com') ||
      h === 'app.optizmo.com' ||
      h === 'mailer.optizmo.net' ||
      h === 'mailer-api.optizmo.net'
    );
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
    const token = String(process.env.OPTIZMO_API_KEY || '').trim();
    if (!token) throw new Error('Optizmo API key missing (set OPTIZMO_API_KEY)');

    const apiUrl = new URL(`https://mailer-api.optizmo.net/accesskey/download/${encodeURIComponent(campaignAccessKey)}`);
    apiUrl.searchParams.set('token', token);
    apiUrl.searchParams.set('format', 'md5');

    const resp = await axios.get(apiUrl.toString(), { timeout: 20000, validateStatus: () => true });
    if (resp.status < 200 || resp.status >= 300) {
      throw new Error(`Suppression auth failed (status ${resp.status})`);
    }
    const data = resp.data || {};
    const downloadLink = String(data.download_link || data.downloadLink || '').trim();
    if (!downloadLink) throw new Error('Suppression download link missing from Optizmo response');

    const dlUrl = new URL(downloadLink);
    assertSuppressionHostAllowed(dlUrl.hostname.toLowerCase());
    const file = await fetchSuppressionFile(dlUrl);
    const parsed = parseSuppressionBuffer(file.buf, file.contentType);
    return { ...file, ...parsed };
  };

  const accessKeyCandidate = isOptizmoAccessKeyLink() ? extractOptizmoAccessKey() : '';
  if (accessKeyCandidate) {
    const r = await fetchOptizmoSuppressionByAccessKey(accessKeyCandidate);
    return { emails: r.emails, md5s: r.md5s, contentType: r.contentType };
  }

  const { buf, contentType } = await fetchSuppressionFile(url);
  const parsed = parseSuppressionBuffer(buf, contentType);
  return { emails: parsed.emails, md5s: parsed.md5s, contentType };
};

const processEmailListUpload = async (
  input: any,
  onProgress?: (progress: number, stage: string) => void
) => {
  const { groupId, segmentType, file, duplicatePolicy } = input || {};
  if (!groupId) throw new Error('groupId is required');
  const segment = String(segmentType || 'fresh').toLowerCase();
  const segmentRow = await EmailListDb.getSegmentByType(String(groupId), segment);
  if (!segmentRow) throw new Error('Segment not found');
  const group = await EmailListDb.getGroupById(String(groupId));
  if (!group) throw new Error('Group not found');

  onProgress?.(5, 'reading-input');
  const raw = String(file || '');
  const lines = raw.split(/\r?\n/).map((x) => x.trim()).filter(Boolean);
  if (!lines.length) throw new Error('No emails provided');

  const policy = String(duplicatePolicy || 'keep_existing');

  let candidates: string[] = [];
  const hasCsv = lines[0]?.includes(',');
  if (hasCsv) {
    const header = lines[0].split(',').map((h) => h.trim().toLowerCase());
    const emailIdx = Math.max(0, header.indexOf('email'));
    for (let i = 1; i < lines.length; i++) {
      const parts = lines[i].split(',');
      if (parts[emailIdx]) candidates.push(parts[emailIdx].trim());
    }
  } else {
    candidates = lines;
  }

  onProgress?.(15, 'normalizing');
  const duplicated = candidates.length - new Set(candidates).size;
  const ispId = (group as any).isp_id ? String((group as any).isp_id) : '';
  const ispName = group.isp ? String(group.isp) : '';
  let ispDomainAllow = '';
  let ispIgnorePeriod = true;
  if (ispId) {
    const res = await query('SELECT domain_allow, ignore_period FROM isps WHERE id = $1', [ispId]);
    const row = res.rows[0] as any;
    ispDomainAllow = row?.domain_allow || '';
    ispIgnorePeriod = row?.ignore_period ?? true;
  } else if (ispName) {
    const res = await query('SELECT domain_allow, ignore_period FROM isps WHERE LOWER(name) = LOWER($1) LIMIT 1', [ispName]);
    const row = res.rows[0] as any;
    ispDomainAllow = row?.domain_allow || '';
    ispIgnorePeriod = row?.ignore_period ?? true;
  }

  const allowedDomains = String(ispDomainAllow || '')
    .split(',')
    .map((d) => d.trim().toLowerCase())
    .filter(Boolean);

  const kept: string[] = [];
  const otherDomains: string[] = [];
  for (const emailRaw of candidates) {
    const email = String(emailRaw || '').trim().toLowerCase();
    const m = email.match(/^([^@]+)@([^@]+)$/);
    if (!m) continue;
    let local = String(m[1] || '').toLowerCase();
    const domain = String(m[2] || '').toLowerCase();
    if (!local || !domain) continue;
    if (ispIgnorePeriod) local = local.replace(/\./g, '');
    const normalized = `${local}@${domain}`;
    if (!allowedDomains.length || allowedDomains.includes(domain)) kept.push(normalized);
    else otherDomains.push(normalized);
  }
  let unique = Array.from(new Set(kept));

  onProgress?.(30, 'checking-blacklist-hardbounces');
  let blacklistedSet = new Set<string>();
  let bouncedSet = new Set<string>();
  const blacklistRes = await query('SELECT email FROM email_blacklist');
  blacklistedSet = new Set((blacklistRes.rows as any[]).map((r) => String(r.email).toLowerCase()));
  const bouncedRes = await query('SELECT email FROM email_hardbounces');
  bouncedSet = new Set((bouncedRes.rows as any[]).map((r) => String(r.email).toLowerCase()));

  onProgress?.(45, 'resolving-insert-set');
  let toInsert = unique.filter((e) => !blacklistedSet.has(e) && !bouncedSet.has(e));
  let alreadyExists = 0;

  const ispWhere = ispId ? 'g.isp_id = $1' : 'g.isp = $1';
  const ispValue = ispId ? ispId : (group.isp || null);

  if (policy === 'keep_existing' || policy === 'move_to_new') {
    const chunks = [];
    for (let i = 0; i < toInsert.length; i += 800) chunks.push(toInsert.slice(i, i + 800));
    const existsOtherSet = new Set<string>();
    const existsSameSegmentSet = new Set<string>();

    for (const chunk of chunks) {
      const placeholdersOther = chunk.map((_, i) => `$${i + 3}`).join(',');
      const placeholdersSame = chunk.map((_, i) => `$${i + 2}`).join(',');
      const otherRes = await query(
        `
          SELECT DISTINCT LOWER(e.email) as email
          FROM email_list_emails e
          JOIN email_list_segments s ON s.id = e.segment_id
          JOIN email_list_groups g ON g.id = s.group_id
          WHERE ${ispWhere}
            AND g.id <> $2
            AND LOWER(e.email) IN (${placeholdersOther})
        `,
        [ispValue, groupId, ...chunk]
      );
      for (const r of otherRes.rows as any[]) existsOtherSet.add(String(r.email));

      const sameRes = await query(
        `
          SELECT DISTINCT LOWER(email) as email
          FROM email_list_emails
          WHERE segment_id = $1
            AND LOWER(email) IN (${placeholdersSame})
        `,
        [segmentRow.id, ...chunk]
      );
      for (const r of sameRes.rows as any[]) existsSameSegmentSet.add(String(r.email));
    }

    if (policy === 'keep_existing') {
      toInsert = toInsert.filter((e) => !existsOtherSet.has(e) && !existsSameSegmentSet.has(e));
      alreadyExists = existsOtherSet.size + existsSameSegmentSet.size;
    }

    if (policy === 'move_to_new') {
      const toMove = toInsert.filter((e) => existsOtherSet.has(e));
      alreadyExists = existsSameSegmentSet.size;
      if (toMove.length) {
        const moveChunks = [];
        for (let i = 0; i < toMove.length; i += 800) moveChunks.push(toMove.slice(i, i + 800));
        for (const mChunk of moveChunks) {
          const ph = mChunk.map((_, i) => `$${i + 3}`).join(',');
          await query(
            `
              DELETE FROM email_list_emails
              WHERE id IN (
                SELECT e.id
                FROM email_list_emails e
                JOIN email_list_segments s ON s.id = e.segment_id
                JOIN email_list_groups g ON g.id = s.group_id
                WHERE ${ispWhere}
                  AND g.id <> $2
                  AND LOWER(e.email) IN (${ph})
              )
            `,
            [ispValue, groupId, ...mChunk]
          );
        }
      }
      toInsert = toInsert.filter((e) => !existsSameSegmentSet.has(e));
    }
  }

  onProgress?.(55, 'inserting');
  const idUpload = `upl-${crypto.randomUUID()}`;
  let insertedCount = 0;
  const chunks = [];
  for (let i = 0; i < toInsert.length; i += 2000) chunks.push(toInsert.slice(i, i + 2000));
  for (let i = 0; i < chunks.length; i++) {
    const ch = chunks[i];
    for (const email of ch) {
      await query(
        `
          INSERT INTO email_list_emails (id, segment_id, email, email_md5)
          VALUES ($1,$2,$3,$4)
        `,
        [`lem-${crypto.randomUUID()}`, segmentRow.id, email, crypto.createHash('md5').update(email).digest('hex')]
      );
      insertedCount++;
    }
    const progress = 55 + Math.round(((i + 1) / Math.max(chunks.length, 1)) * 35);
    onProgress?.(progress, 'inserting');
  }

  onProgress?.(93, 'saving-result');
  await query(
    `
      INSERT INTO email_upload_results
      (id, group_id, segment_type, inserted_count, already_exists, black_listed, duplicated, bounced, other_domains)
      VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9)
    `,
    [
      idUpload,
      groupId,
      segment,
      insertedCount,
      alreadyExists,
      unique.filter((e) => blacklistedSet.has(e)).length,
      duplicated,
      unique.filter((e) => bouncedSet.has(e)).length,
      new Set(otherDomains).size
    ]
  );

  await LogDb.addLog({ operation: 'email_lists_upload', projectId: String(groupId), result: 'success' });
  onProgress?.(100, 'completed');
  return {
    id_upload: idUpload,
    inserted: insertedCount,
    already_exists: alreadyExists,
    blacklist: unique.filter((e) => blacklistedSet.has(e)).length,
    hardbounces: unique.filter((e) => bouncedSet.has(e)).length,
    duplicats: duplicated,
    other_domains: new Set(otherDomains).size
  };
};

// Only initialize workers if we are not running a script directly
if (process.env.NODE_ENV !== 'test') {
  // Workers are now initialized simply by importing queueService, which uses better-queue
  console.log('[SYSTEM] Background workers initialized (SQLite/Memory backed)');
}

apiRouter.get('/admin/settings', async (req, res) => {
  try {
    const apiBaseUrlDb = (await AppSettingsDb.get('API_BASE_URL')) || '';
    const frontendBaseUrlDb = (await AppSettingsDb.get('FRONTEND_BASE_URL')) || '';
    const suppressionAllowHostsDb = (await AppSettingsDb.get('SUPPRESSION_ALLOW_HOSTS')) || '';
    const msGraphClientIdDb = (await AppSettingsDb.get('MS_GRAPH_CLIENT_ID')) || '';
    const msGraphTenantDb = (await AppSettingsDb.get('MS_GRAPH_TENANT')) || '';

    const apiBaseUrl = apiBaseUrlDb || String(process.env.API_BASE_URL || '');
    const frontendBaseUrl = frontendBaseUrlDb || String(process.env.FRONTEND_BASE_URL || '');
    const suppressionAllowHosts = suppressionAllowHostsDb || String(process.env.SUPPRESSION_ALLOW_HOSTS || '');
    const msGraphClientId = msGraphClientIdDb || String(process.env.MS_GRAPH_CLIENT_ID || '');
    const msGraphTenant = msGraphTenantDb || String(process.env.MS_GRAPH_TENANT || '');
    const graphEmailsPerMinutePerAccount =
      (await AppSettingsDb.get('GRAPH_EMAILS_PER_MINUTE_PER_ACCOUNT')) || String(process.env.GRAPH_EMAILS_PER_MINUTE_PER_ACCOUNT || '');
    const graphRateLimitCooldownMs =
      (await AppSettingsDb.get('GRAPH_RATE_LIMIT_COOLDOWN_MS')) || String(process.env.GRAPH_RATE_LIMIT_COOLDOWN_MS || '');

    const optizmoApiKeyDb = await AppSettingsDb.get('OPTIZMO_API_KEY');
    const affiliateAccessKeyTokenDb = await AppSettingsDb.get('AFFILIATE_ACCESS_KEY_TOKEN');

    const hasOptizmoApiKey = Boolean(optizmoApiKeyDb || process.env.OPTIZMO_API_KEY);
    const hasAffiliateAccessKeyToken = Boolean(affiliateAccessKeyTokenDb || process.env.AFFILIATE_ACCESS_KEY_TOKEN);

    const optizmoApiKeySource = optizmoApiKeyDb ? 'db' : process.env.OPTIZMO_API_KEY ? 'env' : 'none';
    const affiliateAccessKeyTokenSource = affiliateAccessKeyTokenDb ? 'db' : process.env.AFFILIATE_ACCESS_KEY_TOKEN ? 'env' : 'none';
    const msGraphClientIdSource = msGraphClientIdDb ? 'db' : process.env.MS_GRAPH_CLIENT_ID ? 'env' : 'none';

    const optizmoApiKey = optizmoApiKeyDb || String(process.env.OPTIZMO_API_KEY || '');
    const affiliateAccessKeyToken = affiliateAccessKeyTokenDb || String(process.env.AFFILIATE_ACCESS_KEY_TOKEN || '');

    res.json({
      apiBaseUrl,
      frontendBaseUrl,
      suppressionAllowHosts,
      msGraphClientId,
      msGraphTenant,
      graphEmailsPerMinutePerAccount,
      graphRateLimitCooldownMs,
      hasOptizmoApiKey,
      hasAffiliateAccessKeyToken,
      optizmoApiKey,
      affiliateAccessKeyToken,
      optizmoApiKeySource,
      affiliateAccessKeyTokenSource,
      msGraphClientIdSource
    });
  } catch (err: any) {
    res.status(500).json({ error: err.message });
  }
});

apiRouter.put('/admin/settings', async (req, res) => {
  try {
    const body = req.body || {};
    const normalize = (v: any) => {
      if (v === undefined) return undefined;
      const s = String(v ?? '').trim();
      return s.length ? s : null;
    };

    const updates: Array<{ key: string; value: string | null }> = [];

    const apiBaseUrl = normalize(body.apiBaseUrl);
    if (apiBaseUrl !== undefined) updates.push({ key: 'API_BASE_URL', value: apiBaseUrl });

    const frontendBaseUrl = normalize(body.frontendBaseUrl);
    if (frontendBaseUrl !== undefined) updates.push({ key: 'FRONTEND_BASE_URL', value: frontendBaseUrl });

    const optizmoApiKey = normalize(body.optizmoApiKey);
    if (optizmoApiKey !== undefined) updates.push({ key: 'OPTIZMO_API_KEY', value: optizmoApiKey });

    const affiliateAccessKeyToken = normalize(body.affiliateAccessKeyToken);
    if (affiliateAccessKeyToken !== undefined) updates.push({ key: 'AFFILIATE_ACCESS_KEY_TOKEN', value: affiliateAccessKeyToken });

    const suppressionAllowHosts = normalize(body.suppressionAllowHosts);
    if (suppressionAllowHosts !== undefined) updates.push({ key: 'SUPPRESSION_ALLOW_HOSTS', value: suppressionAllowHosts });

    const msGraphClientId = normalize(body.msGraphClientId);
    if (msGraphClientId !== undefined) updates.push({ key: 'MS_GRAPH_CLIENT_ID', value: msGraphClientId });

    const msGraphTenant = normalize(body.msGraphTenant);
    if (msGraphTenant !== undefined) updates.push({ key: 'MS_GRAPH_TENANT', value: msGraphTenant });

    const graphEmailsPerMinutePerAccount = normalize(body.graphEmailsPerMinutePerAccount);
    if (graphEmailsPerMinutePerAccount !== undefined) {
      updates.push({ key: 'GRAPH_EMAILS_PER_MINUTE_PER_ACCOUNT', value: graphEmailsPerMinutePerAccount });
    }

    const graphRateLimitCooldownMs = normalize(body.graphRateLimitCooldownMs);
    if (graphRateLimitCooldownMs !== undefined) {
      updates.push({ key: 'GRAPH_RATE_LIMIT_COOLDOWN_MS', value: graphRateLimitCooldownMs });
    }

    for (const { key, value } of updates) {
      await AppSettingsDb.set(key, value);
    }

    res.json({ ok: true });
  } catch (err: any) {
    res.status(500).json({ error: err.message });
  }
});

apiRouter.get('/clerk-apps', async (req, res) => {
  try {
    const apps = await AppSettingsDb.getAllClerkApps();
    res.json(apps);
  } catch (err: any) {
    res.status(500).json({ error: err.message });
  }
});

apiRouter.post('/clerk-apps', async (req, res) => {
  try {
    const { name, secretKey, redirectUrl, templateSlug } = req.body;
    if (!name) return res.status(400).json({ error: 'name is required' });
    if (!secretKey) return res.status(400).json({ error: 'secretKey is required' });
    const app = await AppSettingsDb.createClerkApp({ name, secretKey, redirectUrl, templateSlug });
    res.status(201).json(app);
  } catch (err: any) {
    res.status(500).json({ error: err.message });
  }
});

apiRouter.put('/clerk-apps/:id', async (req, res) => {
  try {
    const { id } = req.params;
    const { name, secretKey, redirectUrl, templateSlug, status } = req.body;
    const updated = await AppSettingsDb.updateClerkApp(id, { name, secretKey, redirectUrl, templateSlug, status });
    res.json(updated);
  } catch (err: any) {
    res.status(500).json({ error: err.message });
  }
});

apiRouter.delete('/clerk-apps/:id', async (req, res) => {
  try {
    const { id } = req.params;
    await AppSettingsDb.deleteClerkApp(id);
    res.status(204).send();
  } catch (err: any) {
    res.status(500).json({ error: err.message });
  }
});

const server = http.createServer(app);
const io = new SocketIOServer(server, {
  cors: {
    origin: '*',
    methods: ['GET', 'POST']
  }
});

io.on('connection', (socket) => {
  console.log('a user connected');
  socket.on('disconnect', () => {
    console.log('user disconnected');
  });
});

export const startServer = async () => {
  await initDb();
  await GeoIspDb.ensureDefaultGeos();

  // Start background workers
  if (process.env.REDIS_URL) {
    ensurePasswordCampaignWorker();
  }

  server.listen(port, () => {
    console.log(`Server listening on port ${port}`);
  });
};
