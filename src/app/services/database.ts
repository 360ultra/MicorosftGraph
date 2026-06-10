
import { Pool } from 'pg';
import SQLite from 'better-sqlite3';
import path from 'path';
import fs from 'fs';
import crypto from 'crypto';
import { createOperationLogger } from '../utils/logger';
import { EncryptionUtils } from '../utils/encryption';

const logger = createOperationLogger('Database');

// Database State
let useSQLite = false;
let sqlite: SQLite.Database | null = null;

export const isUsingSQLite = () => useSQLite;

export const pool = new Pool({
  connectionString: process.env.DATABASE_URL || 'postgresql://postgres:postgres@localhost:5432/graph_email_platform',
  connectionTimeoutMillis: process.env.PG_CONNECT_TIMEOUT_MS ? Number(process.env.PG_CONNECT_TIMEOUT_MS) : 2500
});

/**
 * Unified query interface for both PostgreSQL and SQLite
 */
export const query = async (text: string, params: any[] = []) => {
  if (useSQLite && sqlite) {
    try {
      // Handle PostgreSQL style parameters ($1, $2, etc) for SQLite
      // We need to map them to positional parameters (?) and reorder values accordingly
      let sqliteQuery = text;
      const sqliteParams: any[] = [];
      
      // Find all parameter references like $1, $2, etc
      const paramMatches = [...text.matchAll(/\$(\d+)/g)];
      
      if (paramMatches.length > 0) {
        // Replace each $N with ?
        sqliteQuery = text.replace(/\$\d+/g, '?');
        
        // Build the new parameters array in the order they appear in the query
        for (const match of paramMatches) {
          const paramIndex = parseInt(match[1]) - 1; // $1 is index 0
          if (paramIndex >= 0 && paramIndex < params.length) {
            let val = params[paramIndex];
            // Apply sanitization for SQLite
            if (val === undefined) val = null;
            if (val instanceof Date) val = val.toISOString();
            if (typeof val === 'boolean') val = val ? 1 : 0;
            // Automatically stringify objects and arrays for JSON/JSONB columns in SQLite
            if (val !== null && typeof val === 'object' && !(val instanceof Date) && !Buffer.isBuffer(val)) {
              val = JSON.stringify(val);
            }
            sqliteParams.push(val);
          } else {
             // Parameter index out of bounds
             sqliteParams.push(null); 
             logger.warn(`Query references $${paramIndex + 1} but only ${params.length} params provided`, { query: text });
          }
        }
      } else {
         // No parameters, or user passed ? manually (unlikely given our codebase)
         // Just copy and sanitize
         params.forEach(p => {
            let val = p;
            if (val === undefined) val = null;
            if (val instanceof Date) val = val.toISOString();
            if (typeof val === 'boolean') val = val ? 1 : 0;
            // Automatically stringify objects and arrays for JSON/JSONB columns in SQLite
            if (val !== null && typeof val === 'object' && !(val instanceof Date) && !Buffer.isBuffer(val)) {
              val = JSON.stringify(val);
            }
            sqliteParams.push(val);
         });
      }

      // Debug logging for SQLite params mismatch
      const placeholderCount = (sqliteQuery.match(/\?/g) || []).length;
      if (placeholderCount !== sqliteParams.length) {
        logger.error(`SQLite Params Mismatch: Query has ${placeholderCount} placeholders but received ${sqliteParams.length} prepared params (original: ${params.length}).`, {
             query: sqliteQuery,
             sqliteParams,
             originalParams: params
        });
      }

      const stmt = sqlite.prepare(sqliteQuery);
      
      if (text.trim().toUpperCase().startsWith('SELECT')) {
        const rows = stmt.all(...sqliteParams);
        return { rows, rowCount: rows.length };
      } else {
        const result = stmt.run(...sqliteParams);
        return { rows: [], rowCount: result.changes };
      }
    } catch (err: any) {
      logger.error('SQLite Query Error', { query: text, error: err.message });
      throw err;
    }
  } else {
    return await pool.query(text, params);
  }
};

export const withTransaction = async <T>(fn: (client: any) => Promise<T>): Promise<T> => {
  if (useSQLite && sqlite) {
    const transaction = sqlite.transaction(async () => {
      // In SQLite better-sqlite3, transactions are handled differently
      // This is a simplified wrapper
      return await fn({
        query: async (text: string, params: any[] = []) => {
          const sqliteQuery = text.replace(/\$\d+/g, '?');
          const sanitizedParams = params.map(p => {
              let val = p;
              if (val === undefined) val = null;
              if (val instanceof Date) val = val.toISOString();
              if (typeof val === 'boolean') val = val ? 1 : 0;
              if (val !== null && typeof val === 'object' && !(val instanceof Date) && !Buffer.isBuffer(val)) {
                val = JSON.stringify(val);
              }
              return val;
            });
          const stmt = sqlite!.prepare(sqliteQuery);
          if (text.trim().toUpperCase().startsWith('SELECT')) {
            return { rows: stmt.all(...sanitizedParams) };
          } else {
            const result = stmt.run(...sanitizedParams);
            return { rows: [], rowCount: result.changes };
          }
        }
      });
    });
    return await transaction();
  }

  const client = await pool.connect();
  try {
    await client.query('BEGIN');
    const result = await fn(client);
    await client.query('COMMIT');
    return result;
  } catch (e) {
    await client.query('ROLLBACK');
    throw e;
  } finally {
    client.release();
  }
};

export const initDb = async () => {
  try {
    // 1. Try PostgreSQL first
    await pool.query('SELECT 1');
    logger.info('Connected to PostgreSQL successfully.');
  } catch (err: any) {
    logger.warn('PostgreSQL connection failed. Falling back to local SQLite...', { error: err.message });
    useSQLite = true;
    sqlite = new SQLite(path.join(process.cwd(), 'database.db'));
    logger.info('SQLite database initialized at database.db');
  }

  const schema = `
    CREATE TABLE IF NOT EXISTS campaigns (
      id TEXT PRIMARY KEY,
      name TEXT NOT NULL,
      from_email TEXT,
      reply_to TEXT,
      status TEXT DEFAULT 'draft',
      total_emails INTEGER DEFAULT 0,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS email_templates (
      id TEXT PRIMARY KEY,
      name TEXT NOT NULL,
      subject TEXT NOT NULL,
      html TEXT NOT NULL,
      is_active BOOLEAN DEFAULT TRUE,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS app_settings (
      key TEXT PRIMARY KEY,
      encrypted_value TEXT NOT NULL,
      encryption_iv TEXT NOT NULL,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS clerk_apps (
      id TEXT PRIMARY KEY,
      name TEXT NOT NULL,
      secret_key_encrypted TEXT NOT NULL,
      encryption_iv TEXT NOT NULL,
      redirect_url TEXT,
      template_slug TEXT DEFAULT 'invitation',
      status TEXT DEFAULT 'active',
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS sending_app_events (
      id TEXT PRIMARY KEY,
      app_id TEXT REFERENCES clerk_apps(id) ON DELETE CASCADE,
      event_type TEXT NOT NULL,
      status TEXT NOT NULL,
      http_status INTEGER,
      error_type TEXT,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS networks (
      id TEXT PRIMARY KEY,
      name TEXT NOT NULL,
      api_driver TEXT NOT NULL,
      api_url TEXT,
      affiliate_id TEXT,
      api_key TEXT,
      api_secret TEXT,
      username TEXT,
      password TEXT,
      credentials_encrypted TEXT,
      credentials_iv TEXT,
      api_settings JSONB,
      sync_settings JSONB,
      is_active BOOLEAN DEFAULT TRUE,
      last_sync_at TIMESTAMP,
      notes TEXT,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS offers (
      id TEXT PRIMARY KEY,
      network_id TEXT REFERENCES networks(id) ON DELETE SET NULL,
      network_offer_id TEXT,
      name TEXT,
      description TEXT,
      restriction TEXT,
      category TEXT,
      vertical TEXT,
      payout NUMERIC,
      payout_type TEXT,
      currency TEXT,
      unit_of_measure TEXT,
      redowload_suppfile BOOLEAN DEFAULT FALSE,
      geo_targeting JSONB,
      daily_cap INTEGER,
      total_cap INTEGER,
      daily_clicks INTEGER DEFAULT 0,
      total_clicks INTEGER DEFAULT 0,
      daily_conversions INTEGER DEFAULT 0,
      total_conversions INTEGER DEFAULT 0,
      conversion_rate NUMERIC DEFAULT 0,
      status TEXT,
      approval_status TEXT,
      approval_notes TEXT,
      approved_at TIMESTAMP,
      approved_by TEXT,
      is_active BOOLEAN DEFAULT TRUE,
      lead_link TEXT,
      unsub_link TEXT,
      supression_link TEXT,
      preview_url TEXT,
      subject_lines TEXT,
      from_lines TEXT,
      network_data JSONB,
      last_synced_at TIMESTAMP,
      settings JSONB,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      UNIQUE (network_id, network_offer_id)
    );

    CREATE TABLE IF NOT EXISTS offer_creatives (
      id TEXT PRIMARY KEY,
      offer_id TEXT REFERENCES offers(id) ON DELETE CASCADE,
      content TEXT NOT NULL,
      type TEXT DEFAULT 'html',
      filename TEXT,
      metadata JSONB,
      is_active BOOLEAN DEFAULT TRUE,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS leads (
      id TEXT PRIMARY KEY,
      network_id TEXT REFERENCES networks(id) ON DELETE SET NULL,
      offer_id TEXT REFERENCES offers(id) ON DELETE SET NULL,
      email TEXT,
      status TEXT DEFAULT 'new',
      meta JSONB,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS email_list_groups (
      id TEXT PRIMARY KEY,
      name TEXT NOT NULL UNIQUE,
      provider TEXT,
      isp_id TEXT REFERENCES isps(id) ON DELETE SET NULL,
      geo_id TEXT REFERENCES geos(id) ON DELETE SET NULL,
      isp TEXT,
      geo TEXT,
      status BOOLEAN DEFAULT TRUE,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS geos (
      id TEXT PRIMARY KEY,
      name TEXT NOT NULL UNIQUE,
      code TEXT NOT NULL,
      description TEXT,
      status BOOLEAN DEFAULT TRUE,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS isps (
      id TEXT PRIMARY KEY,
      name TEXT NOT NULL UNIQUE,
      domain_allow TEXT,
      case_type TEXT DEFAULT 'lower',
      ignore_period BOOLEAN DEFAULT TRUE,
      status BOOLEAN DEFAULT TRUE,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS email_list_segments (
      id TEXT PRIMARY KEY,
      group_id TEXT REFERENCES email_list_groups(id) ON DELETE CASCADE,
      segment_type TEXT NOT NULL,
      status BOOLEAN DEFAULT TRUE,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      UNIQUE(group_id, segment_type)
    );

    CREATE TABLE IF NOT EXISTS email_list_emails (
      id TEXT PRIMARY KEY,
      segment_id TEXT REFERENCES email_list_segments(id) ON DELETE CASCADE,
      email TEXT NOT NULL,
      email_md5 TEXT,
      fname TEXT,
      lname TEXT,
      address TEXT,
      ip_address TEXT,
      country TEXT,
      city TEXT,
      state TEXT,
      geocode TEXT,
      zip_code TEXT,
      phone TEXT,
      tags TEXT,
      status TEXT,
      language TEXT,
      platform TEXT,
      browser TEXT,
      device_type TEXT,
      count_send INTEGER DEFAULT 0,
      last_action TIMESTAMP,
      found_in_supp_file INTEGER,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS email_blacklist (
      email TEXT PRIMARY KEY,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS email_hardbounces (
      email TEXT PRIMARY KEY,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS email_upload_results (
      id TEXT PRIMARY KEY,
      group_id TEXT REFERENCES email_list_groups(id) ON DELETE CASCADE,
      segment_type TEXT,
      inserted_count INTEGER DEFAULT 0,
      already_exists INTEGER DEFAULT 0,
      black_listed INTEGER DEFAULT 0,
      duplicated INTEGER DEFAULT 0,
      bounced INTEGER DEFAULT 0,
      other_domains INTEGER DEFAULT 0,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS password_campaigns (
      id TEXT PRIMARY KEY,
      name TEXT NOT NULL,
      status TEXT DEFAULT 'draft',
      tenant_id TEXT REFERENCES tenants(id) ON DELETE SET NULL,
      project_id TEXT,
      project_ids JSONB,
      clerk_app_id TEXT REFERENCES clerk_apps(id) ON DELETE SET NULL,
      clerk_app_ids JSONB,
      clerk_redirect_url TEXT,
      clerk_template_slug TEXT,
      clerk_notify BOOLEAN DEFAULT TRUE,
      send_provider TEXT DEFAULT 'microsoft_graph',
      skip_suppression BOOLEAN DEFAULT FALSE,
      tenants_per_project INTEGER,
      tenant_prefix TEXT,
      min_projects_required INTEGER DEFAULT 3,
      max_project_share REAL DEFAULT 0.3,
      email_list_group_id TEXT REFERENCES email_list_groups(id) ON DELETE SET NULL,
      segment_type TEXT,
      list_group_ids JSONB,
      segment_types JSONB,
      selections JSONB,
      offer_id TEXT REFERENCES offers(id) ON DELETE SET NULL,
      template_mode TEXT DEFAULT 'custom',
      offer_creative_id TEXT,
      subject TEXT,
      html TEXT,
      token_ttl_minutes INTEGER DEFAULT 60,
      invitation_expires_in_days INTEGER DEFAULT 30,
      emails_per_minute INTEGER DEFAULT 120,
      total_in_segment INTEGER DEFAULT 0,
      total_suppressed INTEGER DEFAULT 0,
      total_targeted INTEGER DEFAULT 0,
      total_sent INTEGER DEFAULT 0,
      total_failed INTEGER DEFAULT 0,
      total_opened INTEGER DEFAULT 0,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      started_at TIMESTAMP,
      completed_at TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS password_campaign_recipients (
      id TEXT PRIMARY KEY,
      campaign_id TEXT REFERENCES password_campaigns(id) ON DELETE CASCADE,
      email TEXT NOT NULL,
      status TEXT DEFAULT 'queued',
      project_id TEXT,
      clerk_app_id TEXT,
      clerk_invitation_id TEXT,
      clerk_invitation_url TEXT,
      tenant_id TEXT,
      retries INTEGER DEFAULT 0,
      created_user BOOLEAN DEFAULT FALSE,
      last_error_type TEXT,
      error TEXT,
      last_attempt_at TIMESTAMP,
      sent_at TIMESTAMP,
      opened_at TIMESTAMP,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      UNIQUE(campaign_id, email)
    );

    CREATE TABLE IF NOT EXISTS graph_accounts (
      id TEXT PRIMARY KEY,
      email TEXT NOT NULL UNIQUE,
      status TEXT DEFAULT 'active',
      tenant TEXT DEFAULT 'common',
      client_id TEXT DEFAULT '',
      refresh_token TEXT NOT NULL,
      last_error TEXT,
      last_authed_at TIMESTAMP,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS graph_tenants (
      id TEXT PRIMARY KEY,
      tenant TEXT NOT NULL UNIQUE,
      status TEXT DEFAULT 'active',
      admin_consented INTEGER DEFAULT 0,
      admin_consented_at TIMESTAMP,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS email_reputation (
      email TEXT PRIMARY KEY,
      fail_count INTEGER DEFAULT 0,
      success_count INTEGER DEFAULT 0,
      last_status TEXT,
      last_error_type TEXT,
      last_attempt_at TIMESTAMP,
      cooldown_until TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS activity_logs (
      id ${useSQLite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'SERIAL PRIMARY KEY'},
      timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      operation TEXT NOT NULL,
      email TEXT,
      project_id TEXT,
      result TEXT,
      error TEXT
    );
  `;

  if (useSQLite && sqlite) {
    sqlite.exec(schema);
    logger.info('SQLite schema initialized.');
    try { sqlite.exec('ALTER TABLE offers ADD COLUMN redowload_suppfile BOOLEAN DEFAULT FALSE'); } catch {}
    try { sqlite.exec('ALTER TABLE email_list_groups ADD COLUMN isp_id TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE email_list_groups ADD COLUMN geo_id TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE password_campaigns ADD COLUMN list_group_ids TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE password_campaigns ADD COLUMN segment_types TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE password_campaigns ADD COLUMN selections TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE password_campaigns ADD COLUMN skip_suppression INTEGER DEFAULT 0'); } catch {}
    try { sqlite.exec('ALTER TABLE password_campaigns ADD COLUMN invitation_expires_in_days INTEGER DEFAULT 30'); } catch {}
    try { sqlite.exec('ALTER TABLE password_campaigns ADD COLUMN graph_account_ids TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE networks ADD COLUMN api_key TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE networks ADD COLUMN api_secret TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE networks ADD COLUMN username TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE networks ADD COLUMN password TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE networks ADD COLUMN credentials_encrypted TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE networks ADD COLUMN credentials_iv TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE networks ADD COLUMN api_settings TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE networks ADD COLUMN sync_settings TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE networks ADD COLUMN is_active INTEGER DEFAULT 1'); } catch {}
    try { sqlite.exec('ALTER TABLE networks ADD COLUMN last_sync_at TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE networks ADD COLUMN updated_at TEXT DEFAULT CURRENT_TIMESTAMP'); } catch {}
    try { sqlite.exec('ALTER TABLE offers ADD COLUMN network_id TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE offers ADD COLUMN network_offer_id TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE offers ADD COLUMN supression_link TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE offer_creatives ADD COLUMN network_id TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE offer_creatives ADD COLUMN network_offer_id TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE password_campaign_recipients ADD COLUMN retries INTEGER DEFAULT 0'); } catch {}
    try { sqlite.exec('ALTER TABLE password_campaign_recipients ADD COLUMN created_user INTEGER DEFAULT 0'); } catch {}
    try { sqlite.exec('ALTER TABLE password_campaign_recipients ADD COLUMN last_error_type TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE password_campaign_recipients ADD COLUMN last_attempt_at TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE password_campaign_recipients ADD COLUMN clerk_app_id TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE password_campaign_recipients ADD COLUMN clerk_invitation_id TEXT'); } catch {}
    try { sqlite.exec('ALTER TABLE password_campaign_recipients ADD COLUMN clerk_invitation_url TEXT'); } catch {}
    try { sqlite.exec(`CREATE TABLE IF NOT EXISTS app_settings (key TEXT PRIMARY KEY, encrypted_value TEXT NOT NULL, encryption_iv TEXT NOT NULL, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)`); } catch {}
    try { sqlite.exec(`CREATE TABLE IF NOT EXISTS clerk_apps (id TEXT PRIMARY KEY, name TEXT NOT NULL, secret_key_encrypted TEXT NOT NULL, encryption_iv TEXT NOT NULL, redirect_url TEXT, template_slug TEXT DEFAULT 'invitation', status TEXT DEFAULT 'active', created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)`); } catch {}
    try { sqlite.exec(`CREATE TABLE IF NOT EXISTS sending_app_events (id TEXT PRIMARY KEY, app_id TEXT NOT NULL, event_type TEXT NOT NULL, status TEXT NOT NULL, http_status INTEGER, error_type TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP)`); } catch {}
    try { sqlite.exec(`CREATE TABLE IF NOT EXISTS email_reputation (email TEXT PRIMARY KEY, fail_count INTEGER DEFAULT 0, success_count INTEGER DEFAULT 0, last_status TEXT, last_error_type TEXT, last_attempt_at TEXT, cooldown_until TEXT)`); } catch {}
  } else {
    const client = await pool.connect();
    try {
      await client.query(schema);
      logger.info('PostgreSQL schema initialized.');
      await client.query(
        `
          CREATE TABLE IF NOT EXISTS app_settings (
            key TEXT PRIMARY KEY,
            encrypted_value TEXT NOT NULL,
            encryption_iv TEXT NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
          )
        `
      );
      await client.query(
        `
          CREATE TABLE IF NOT EXISTS clerk_apps (
            id TEXT PRIMARY KEY,
            name TEXT NOT NULL,
            secret_key_encrypted TEXT NOT NULL,
            encryption_iv TEXT NOT NULL,
            redirect_url TEXT,
            template_slug TEXT DEFAULT 'invitation',
            status TEXT DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
          )
        `
      );
      await client.query(
        `
          CREATE TABLE IF NOT EXISTS sending_app_events (
            id TEXT PRIMARY KEY,
            app_id TEXT REFERENCES clerk_apps(id) ON DELETE CASCADE,
            event_type TEXT NOT NULL,
            status TEXT NOT NULL,
            http_status INTEGER,
            error_type TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
          )
        `
      );
      await client.query(
        `
          CREATE TABLE IF NOT EXISTS graph_accounts (
            id TEXT PRIMARY KEY,
            email TEXT NOT NULL UNIQUE,
            status TEXT DEFAULT 'active',
            tenant TEXT DEFAULT 'common',
            client_id TEXT DEFAULT '',
            refresh_token TEXT NOT NULL,
            last_error TEXT,
            last_authed_at TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
          )
        `
      );
      await client.query(
        `
          CREATE TABLE IF NOT EXISTS graph_tenants (
            id TEXT PRIMARY KEY,
            tenant TEXT NOT NULL UNIQUE,
            status TEXT DEFAULT 'active',
            admin_consented BOOLEAN DEFAULT FALSE,
            admin_consented_at TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
          )
        `
      );
      await client.query('ALTER TABLE offers ADD COLUMN IF NOT EXISTS redowload_suppfile BOOLEAN DEFAULT FALSE');
      await client.query('ALTER TABLE email_list_groups ADD COLUMN IF NOT EXISTS isp_id TEXT');
      await client.query('ALTER TABLE email_list_groups ADD COLUMN IF NOT EXISTS geo_id TEXT');
      await client.query('ALTER TABLE password_campaigns ADD COLUMN IF NOT EXISTS skip_suppression BOOLEAN DEFAULT FALSE');
      await client.query('ALTER TABLE password_campaigns ADD COLUMN IF NOT EXISTS invitation_expires_in_days INTEGER DEFAULT 30');
      await client.query('ALTER TABLE password_campaigns ADD COLUMN IF NOT EXISTS graph_account_ids JSONB');
      await client.query('ALTER TABLE password_campaign_recipients ADD COLUMN IF NOT EXISTS retries INTEGER DEFAULT 0');
      await client.query('ALTER TABLE password_campaign_recipients ADD COLUMN IF NOT EXISTS created_user BOOLEAN DEFAULT FALSE');
      await client.query('ALTER TABLE password_campaign_recipients ADD COLUMN IF NOT EXISTS last_error_type TEXT');
      await client.query('ALTER TABLE password_campaign_recipients ADD COLUMN IF NOT EXISTS last_attempt_at TIMESTAMP');
      await client.query('ALTER TABLE password_campaign_recipients ADD COLUMN IF NOT EXISTS clerk_app_id TEXT');
      await client.query('ALTER TABLE password_campaign_recipients ADD COLUMN IF NOT EXISTS clerk_invitation_id TEXT');
      await client.query('ALTER TABLE password_campaign_recipients ADD COLUMN IF NOT EXISTS clerk_invitation_url TEXT');
      await client.query(
        `
          CREATE TABLE IF NOT EXISTS email_reputation (
            email TEXT PRIMARY KEY,
            fail_count INTEGER DEFAULT 0,
            success_count INTEGER DEFAULT 0,
            last_status TEXT,
            last_error_type TEXT,
            last_attempt_at TIMESTAMP,
            cooldown_until TIMESTAMP
          )
        `
      );
    } catch (err: any) {
      logger.error('Failed to initialize PostgreSQL schema', { error: err.message });
    } finally {
      client.release();
    }
  }
};

export interface ClerkAppRecord {
  id: string;
  name: string;
  redirect_url?: string;
  template_slug?: string;
  status: 'active' | 'disabled';
  created_at: Date;
  updated_at: Date;
}

export interface CampaignRecord {
  id: string;
  name: string;
  from_email?: string;
  reply_to?: string;
  status: string;
  total_emails: number;
  created_at: Date;
}

export interface EmailTemplateRecord {
  id: string;
  name: string;
  subject: string;
  html: string;
  is_active: boolean;
  created_at: Date;
  updated_at: Date;
}

export interface PasswordCampaignRecord {
  id: string;
  name: string;
  status: string;
  tenant_id?: string;
  project_id?: string;
  project_ids?: any;
  clerk_app_id?: string;
  clerk_app_ids?: any;
  clerk_redirect_url?: string;
  clerk_template_slug?: string;
  clerk_notify?: boolean;
  send_provider?: string;
  skip_suppression?: boolean;
  tenants_per_project?: number;
  tenant_prefix?: string;
  min_projects_required?: number;
  max_project_share?: number;
  email_list_group_id?: string;
  segment_type?: string;
  list_group_ids?: any;
  segment_types?: any;
  selections?: any;
  offer_id?: string;
  template_mode?: string;
  offer_creative_id?: string;
  subject?: string;
  html?: string;
  token_ttl_minutes: number;
  invitation_expires_in_days: number;
  emails_per_minute: number;
  total_in_segment: number;
  total_suppressed: number;
  total_targeted: number;
  total_sent: number;
  total_failed: number;
  total_opened: number;
  graph_account_ids?: any;
  created_at: Date;
  started_at?: Date;
  completed_at?: Date;
}

export interface PasswordCampaignRecipientRecord {
  id: string;
  campaign_id: string;
  email: string;
  status: string;
  clerk_app_id?: string;
  clerk_invitation_id?: string;
  clerk_invitation_url?: string;
  tenant_id?: string;
  retries?: number;
  created_user?: boolean;
  error?: string;
  sent_at?: Date;
  opened_at?: Date;
  created_at: Date;
}

export interface GraphAccountRecord {
  id: string;
  email: string;
  status: 'active' | 'disabled' | string;
  tenant: string;
  client_id: string;
  refresh_token?: string;
  last_error?: string | null;
  last_authed_at?: Date | null;
  created_at?: Date;
  updated_at?: Date;
}

export interface GraphTenantRecord {
  id: string;
  tenant: string;
  status: 'active' | 'disabled' | string;
  admin_consented?: boolean;
  admin_consented_at?: Date | null;
  created_at?: Date;
  updated_at?: Date;
}

export interface ProxyRecord {
  id: string;
  url: string;
  status: 'active' | 'inactive' | 'error';
  last_used_at?: Date;
  created_at: Date;
}

export interface NetworkRecord {
  id: string;
  name: string;
  api_driver: string;
  api_url?: string;
  affiliate_id?: string;
  credentials_encrypted?: string;
  credentials_iv?: string;
  api_settings?: any;
  sync_settings?: any;
  is_active: boolean;
  last_sync_at?: Date;
  notes?: string;
  created_at: Date;
}

export interface OfferRecord {
  id: string;
  network_id?: string;
  network_offer_id?: string;
  name?: string;
  description?: string;
  restriction?: string;
  category?: string;
  vertical?: string;
  payout?: number;
  payout_type?: string;
  currency?: string;
  unit_of_measure?: string;
  redowload_suppfile?: boolean;
  geo_targeting?: any;
  daily_cap?: number;
  total_cap?: number;
  daily_clicks?: number;
  total_clicks?: number;
  daily_conversions?: number;
  total_conversions?: number;
  conversion_rate?: number;
  status?: string;
  approval_status?: string;
  approval_notes?: string;
  approved_at?: Date;
  approved_by?: string;
  is_active?: boolean;
  lead_link?: string;
  unsub_link?: string;
  supression_link?: string;
  preview_url?: string;
  subject_lines?: string;
  from_lines?: string;
  network_data?: any;
  last_synced_at?: Date;
  settings?: any;
  created_at: Date;
}

export interface OfferCreativeRecord {
  id: string;
  offer_id: string;
  content: string;
  type: string;
  filename?: string;
  metadata?: any;
  is_active: boolean;
  created_at: Date;
}

export interface LeadRecord {
  id: string;
  network_id?: string;
  offer_id?: string;
  email?: string;
  status: string;
  meta?: any;
  created_at: Date;
}

export interface EmailListGroupRecord {
  id: string;
  name: string;
  provider?: string;
  isp_id?: string;
  geo_id?: string;
  isp?: string;
  geo?: string;
  status: boolean;
  created_at: Date;
}

export interface GeoRecord {
  id: string;
  name: string;
  code: string;
  description?: string;
  status: boolean;
  created_at: Date;
}

export interface IspRecord {
  id: string;
  name: string;
  domain_allow?: string;
  case_type?: string;
  ignore_period?: boolean;
  status: boolean;
  created_at: Date;
}

export interface EmailListSegmentRecord {
  id: string;
  group_id: string;
  segment_type: string;
  status: boolean;
  created_at: Date;
}

export interface EmailListEmailRecord {
  id: string;
  segment_id: string;
  email: string;
  email_md5?: string;
  fname?: string;
  lname?: string;
  address?: string;
  ip_address?: string;
  country?: string;
  city?: string;
  state?: string;
  geocode?: string;
  zip_code?: string;
  phone?: string;
  tags?: string;
  status?: string;
  language?: string;
  platform?: string;
  browser?: string;
  device_type?: string;
  count_send?: number;
  last_action?: Date;
  found_in_supp_file?: number;
  created_at: Date;
}

export interface EmailUploadResultRecord {
  id: string;
  group_id: string;
  segment_type: string;
  inserted_count: number;
  already_exists: number;
  black_listed: number;
  duplicated: number;
  bounced: number;
  other_domains: number;
  created_at: Date;
}

export interface ActivityLogRecord {
  id: number;
  timestamp: Date;
  operation: string;
  email?: string;
  project_id?: string;
  result?: string;
  error?: string;
}

export const AppSettingsDb = {
  get: async (key: string): Promise<string | null> => {
    const res = await query('SELECT encrypted_value, encryption_iv FROM app_settings WHERE key = $1', [key]);
    if (res.rows.length === 0) return null;
    const { encrypted_value, encryption_iv } = res.rows[0];
    return EncryptionUtils.decrypt(encrypted_value, encryption_iv);
  },
  set: async (key: string, value: string | null) => {
    if (value === null || value.trim() === '') {
      await query('DELETE FROM app_settings WHERE key = $1', [key]);
      return;
    }
    const { encryptedData: encrypted, iv } = EncryptionUtils.encrypt(value);
    await query(
      'INSERT INTO app_settings (key, encrypted_value, encryption_iv) VALUES ($1, $2, $3) ON CONFLICT (key) DO UPDATE SET encrypted_value = $2, encryption_iv = $3, updated_at = CURRENT_TIMESTAMP',
      [key, encrypted, iv]
    );
  },
  getAllClerkApps: async () => {
    const res = await query('SELECT * FROM clerk_apps ORDER BY created_at DESC');
    return res.rows;
  },
  createClerkApp: async (data: { name: string; secretKey: string; redirectUrl?: string; templateSlug?: string }) => {
    const id = `clk-${crypto.randomUUID()}`;
    await query(
      `INSERT INTO clerk_apps (id, name, secret_key_encrypted, encryption_iv, redirect_url, template_slug, created_at, updated_at)
       VALUES ($1, $2, $3, $4, $5, $6, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)`,
      [id, data.name, data.secretKey, '', data.redirectUrl || null, data.templateSlug || 'invitation']
    );
    return { id, ...data };
  },
  updateClerkApp: async (id: string, data: { name?: string; secretKey?: string; redirectUrl?: string; templateSlug?: string; status?: string }) => {
    const sets: string[] = [];
    const params: any[] = [];
    if (data.name !== undefined) { sets.push('name = $' + (params.length + 1)); params.push(data.name); }
    if (data.secretKey !== undefined) { sets.push('secret_key_encrypted = $' + (params.length + 1)); params.push(data.secretKey); }
    if (data.redirectUrl !== undefined) { sets.push('redirect_url = $' + (params.length + 1)); params.push(data.redirectUrl); }
    if (data.templateSlug !== undefined) { sets.push('template_slug = $' + (params.length + 1)); params.push(data.templateSlug); }
    if (data.status !== undefined) { sets.push('status = $' + (params.length + 1)); params.push(data.status); }
    sets.push('updated_at = CURRENT_TIMESTAMP');
    params.push(id);
    await query(`UPDATE clerk_apps SET ${sets.join(', ')} WHERE id = $${params.length}`, params);
    return { id, ...data };
  },
  deleteClerkApp: async (id: string) => {
    await query('DELETE FROM clerk_apps WHERE id = $1', [id]);
  }
};

export const GeoIspDb = {
  getGeos: async (): Promise<GeoRecord[]> => {
    const res = await query('SELECT * FROM geos ORDER BY name');
    return res.rows as GeoRecord[];
  },
  createGeo: async (geo: Omit<GeoRecord, 'created_at'>) => {
    const { id, name, code, description, status } = geo;
    await query(
      'INSERT INTO geos (id, name, code, description, status) VALUES ($1, $2, $3, $4, $5)',
      [id, name, code, description, status]
    );
  },
  ensureDefaultGeos: async () => {
    const parseReferenceGeoList = (): Array<{ code: string; name: string }> => {
      try {
        const filePath = path.resolve(process.cwd(), 'subscribers-e-impact-pro', 'app', 'Http', 'Controllers', 'geo_controller.php');
        if (!fs.existsSync(filePath)) return [];
        const source = fs.readFileSync(filePath, 'utf-8');
        const countries: Array<{ code: string; name: string }> = [];
        const regex = /"([a-z]{2})\"\s*=>\s*\"([^\"]+)\"/g;
        let match: RegExpExecArray | null = null;
        while ((match = regex.exec(source)) !== null) {
          countries.push({ code: match[1].toLowerCase(), name: match[2] });
        }
        return countries;
      } catch {
        return [];
      }
    };

    const fallbackGeoList: Array<{ code: string; name: string }> = [
      { code: 'us', name: 'United States' }, { code: 'ca', name: 'Canada' }, { code: 'mx', name: 'Mexico' },
      { code: 'gb', name: 'United Kingdom' }, { code: 'ie', name: 'Ireland' }, { code: 'au', name: 'Australia' },
      { code: 'nz', name: 'New Zealand' }, { code: 'de', name: 'Germany' }, { code: 'fr', name: 'France' },
      { code: 'es', name: 'Spain' }, { code: 'it', name: 'Italy' }, { code: 'nl', name: 'Netherlands' },
      { code: 'be', name: 'Belgium' }, { code: 'ch', name: 'Switzerland' }, { code: 'at', name: 'Austria' },
      { code: 'se', name: 'Sweden' }, { code: 'no', name: 'Norway' }, { code: 'dk', name: 'Denmark' },
      { code: 'fi', name: 'Finland' }, { code: 'pt', name: 'Portugal' }, { code: 'pl', name: 'Poland' },
      { code: 'cz', name: 'Czech Republic' }, { code: 'hu', name: 'Hungary' }, { code: 'gr', name: 'Greece' },
      { code: 'ro', name: 'Romania' }, { code: 'bg', name: 'Bulgaria' }, { code: 'hr', name: 'Croatia' },
      { code: 'si', name: 'Slovenia' }, { code: 'sk', name: 'Slovakia' }, { code: 'ee', name: 'Estonia' },
      { code: 'lv', name: 'Latvia' }, { code: 'lt', name: 'Lithuania' }, { code: 'jp', name: 'Japan' },
      { code: 'kr', name: 'South Korea' }, { code: 'sg', name: 'Singapore' }, { code: 'hk', name: 'Hong Kong' },
      { code: 'ae', name: 'United Arab Emirates' }, { code: 'sa', name: 'Saudi Arabia' }, { code: 'qa', name: 'Qatar' },
      { code: 'kw', name: 'Kuwait' }, { code: 'bh', name: 'Bahrain' }, { code: 'om', name: 'Oman' },
      { code: 'il', name: 'Israel' }, { code: 'za', name: 'South Africa' }, { code: 'ng', name: 'Nigeria' },
      { code: 'eg', name: 'Egypt' }, { code: 'ma', name: 'Morocco' }, { code: 'tn', name: 'Tunisia' },
      { code: 'tr', name: 'Turkey' }, { code: 'in', name: 'India' }, { code: 'pk', name: 'Pakistan' },
      { code: 'bd', name: 'Bangladesh' }, { code: 'id', name: 'Indonesia' }, { code: 'ph', name: 'Philippines' },
      { code: 'my', name: 'Malaysia' }, { code: 'th', name: 'Thailand' }, { code: 'vn', name: 'Vietnam' },
      { code: 'br', name: 'Brazil' }, { code: 'ar', name: 'Argentina' }, { code: 'cl', name: 'Chile' },
      { code: 'co', name: 'Colombia' }, { code: 'pe', name: 'Peru' }, { code: 'uy', name: 'Uruguay' }
    ];

    const getDefaultGeos = () => {
      const parsed = parseReferenceGeoList();
      return parsed.length ? parsed : fallbackGeoList;
    };

    const existing = await GeoIspDb.getGeos();
    if (existing.length > 0) return 0;
    let inserted = 0;
    for (const c of getDefaultGeos()) {
      try {
        await GeoIspDb.createGeo({ id: `geo-${crypto.randomUUID()}`, name: c.name, code: c.code, status: false });
        inserted++;
      } catch {}
    }
    return inserted;
  }
};

export const OfferDb = {
  getOffer: async (id: string): Promise<OfferRecord | null> => {
    const offerId = String(id || '').trim();
    if (!offerId) return null;
    const res = await query('SELECT * FROM offers WHERE id = $1', [offerId]);
    return (res.rows?.[0] as any) ? (res.rows[0] as OfferRecord) : null;
  }
};

export const GraphAccountDb = {
  getActiveAccounts: async (): Promise<GraphAccountRecord[]> => {
    const res = await query(`SELECT * FROM graph_accounts WHERE status = 'active' ORDER BY created_at DESC`);
    return res.rows as GraphAccountRecord[];
  },
  getActive: async (): Promise<GraphAccountRecord[]> => {
    const res = await query(`SELECT * FROM graph_accounts WHERE status = 'active' ORDER BY created_at DESC`);
    return res.rows as GraphAccountRecord[];
  },
  setLastError: async (id: string, error: string | null) => {
    if (error === null) {
      await query('UPDATE graph_accounts SET last_error = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = $1', [id]);
    } else {
      await query('UPDATE graph_accounts SET last_error = $2, updated_at = CURRENT_TIMESTAMP WHERE id = $1', [id, error]);
    }
  },
  setStatus: async (id: string, status: string) => {
    await query('UPDATE graph_accounts SET status = $2, updated_at = CURRENT_TIMESTAMP WHERE id = $1', [id, status]);
  }
};

export const EmailReputationDb = {
  get: async (email: string) => {
    const e = String(email || '').trim().toLowerCase();
    if (!e) return null;
    const res = await query('SELECT * FROM email_reputation WHERE email = $1 LIMIT 1', [e]);
    return (res.rows?.[0] as any) || null;
  },
  recordSuccess: async (email: string) => {
    const e = String(email || '').trim().toLowerCase();
    if (!e) return;
    await query(
      `
        INSERT INTO email_reputation (email, fail_count, success_count, last_status, last_error_type, last_attempt_at, cooldown_until)
        VALUES ($1, 0, 1, 'success', NULL, CURRENT_TIMESTAMP, NULL)
        ON CONFLICT (email) DO UPDATE SET
          success_count = COALESCE(email_reputation.success_count, 0) + 1,
          last_status = 'success',
          last_error_type = NULL,
          last_attempt_at = CURRENT_TIMESTAMP,
          cooldown_until = NULL
      `,
      [e]
    );
  },
  recordFailure: async (email: string, errorType: string, cooldownUntilIso: string) => {
    const e = String(email || '').trim().toLowerCase();
    if (!e) return;
    const typ = String(errorType || 'unknown').trim();
    const until = String(cooldownUntilIso || '').trim() || null;
    await query(
      `
        INSERT INTO email_reputation (email, fail_count, success_count, last_status, last_error_type, last_attempt_at, cooldown_until)
        VALUES ($1, 1, 0, 'failed', $2, CURRENT_TIMESTAMP, $3)
        ON CONFLICT (email) DO UPDATE SET
          fail_count = COALESCE(email_reputation.fail_count, 0) + 1,
          last_status = 'failed',
          last_error_type = $2,
          last_attempt_at = CURRENT_TIMESTAMP,
          cooldown_until = $3
      `,
      [e, typ, until]
    );
  }
};

export const EmailListDb = {
  getSegmentByType: async (groupId: string, segmentType: string) => {
    const res = await query(
      'SELECT id, group_id, segment_type FROM email_list_segments WHERE group_id = $1 AND segment_type = $2 LIMIT 1',
      [groupId, segmentType]
    );
    return res.rows?.[0] || null;
  },
  getGroupById: async (id: string) => {
    const res = await query('SELECT * FROM email_list_groups WHERE id = $1 LIMIT 1', [id]);
    return (res.rows?.[0] as any) || null;
  }
};

export const LogDb = {
  addLog: async (entry: { operation: string; projectId?: string; email?: string; result?: string; error?: string }) => {
    const { operation, projectId, email, result, error } = entry;
    await query(
      `INSERT INTO activity_logs (id, operation, email, project_id, result, error, timestamp)
       VALUES (gen_random_uuid(), $1, $2, $3, $4, $5, CURRENT_TIMESTAMP)`,
      [operation, email || null, projectId || null, result || null, error || null]
    );
  }
};

export const PasswordCampaignDb = {
  getCampaign: async (id: string): Promise<PasswordCampaignRecord | null> => {
    const campaignId = String(id || '').trim();
    if (!campaignId) return null;
    const res = await query('SELECT * FROM password_campaigns WHERE id = $1 LIMIT 1', [campaignId]);
    return (res.rows?.[0] as any) ? (res.rows[0] as PasswordCampaignRecord) : null;
  },
  deleteCampaign: async (id: string) => {
    const campaignId = String(id || '').trim();
    if (!campaignId) return 0;
    const res = await query('DELETE FROM password_campaigns WHERE id = $1', [campaignId]);
    return (res as any).rowCount ?? 0;
  },
  deleteCampaigns: async (ids: string[]) => {
    const normalized = Array.isArray(ids) ? ids.map((x) => String(x || '').trim()).filter(Boolean).slice(0, 500) : [];
    if (!normalized.length) return 0;
    const placeholders = normalized.map((_, i) => `$${i + 1}`).join(', ');
    const res = await query(`DELETE FROM password_campaigns WHERE id IN (${placeholders})`, normalized);
    return (res as any).rowCount ?? 0;
  }
};

export const NetworkDb = {
  getNetworkWithCredentials: async (id: string) => {
    const res = await query(
      `SELECT id, name, api_driver, api_url, affiliate_id, api_key, api_secret, username, password FROM networks WHERE id = $1`,
      [id]
    );
    return res.rows?.[0] || null;
  },
  markSynced: async (id: string) => {
    await query('UPDATE networks SET last_sync_at = CURRENT_TIMESTAMP WHERE id = $1', [id]);
  }
};

export const OfferCreativeDb = {
  deleteOfferCreatives: async (offerId: string) => {
    await query('DELETE FROM offer_creatives WHERE offer_id = $1', [offerId]);
  },
  upsertCreative: async (data: { offer_id: string; content: string; type?: string; filename?: string; metadata?: any }) => {
    const id = `crt-${crypto.randomUUID()}`;
    await query(
      `INSERT INTO offer_creatives (id, offer_id, content, type, filename, metadata, created_at)
       VALUES ($1, $2, $3, $4, $5, $6, CURRENT_TIMESTAMP)`,
      [id, data.offer_id, data.content, data.type || 'html', data.filename || null, data.metadata || {}]
    );
    return { id, ...data };
  }
};
