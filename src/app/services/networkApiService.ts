import axios from 'axios';
import { createOperationLogger } from '../utils/logger';
import { NetworkDb, OfferDb, OfferCreativeDb } from './database';
import AdmZip from 'adm-zip';

type NetworkCredentials = {
  api_key?: string;
  api_secret?: string;
  username?: string;
  password?: string;
  affiliate_id?: string;
};

type NetworkWithCreds = {
  id: string;
  name: string;
  api_driver: string;
  api_url?: string;
  affiliate_id?: string;
  credentials?: NetworkCredentials;
};

type NormalizedOffer = {
  network_offer_id: string;
  name?: string;
  description?: string;
  restriction?: string;
  category?: string;
  vertical?: string;
  payout?: number;
  payout_type?: string;
  currency?: string;
  unit_of_measure?: string;
  geo_targeting?: any;
  daily_cap?: number;
  total_cap?: number;
  status?: string;
  approval_status?: string;
  lead_link?: string;
  unsub_link?: string;
  supression_link?: string;
  preview_url?: string;
  subject_lines?: string;
  from_lines?: string;
  network_data?: any;
  creatives?: Array<{ content: string; type?: string; filename?: string; metadata?: any }>;
};

type ConnectionTestResult = {
  success: boolean;
  message: string;
  debug_info?: any;
  response_time?: number;
};

const logger = createOperationLogger('NetworkApiService');

const trimTrailingSlash = (s: string) => s.replace(/\/+$/, '');

const asBaseUrl = (apiUrl?: string) => {
  if (!apiUrl) return '';
  if (apiUrl.startsWith('http://') || apiUrl.startsWith('https://')) return trimTrailingSlash(apiUrl);
  return `https://${trimTrailingSlash(apiUrl)}`;
};

const driverKey = (driver: string) => driver.toLowerCase().trim();

const makeOfferId = (networkId: string, networkOfferId: string) => `offer-${networkId}-${networkOfferId}`;

const getDefaultApiBaseUrl = (driver: string) => {
  const d = driverKey(driver);
  if (d === 'everflow') return 'https://api.eflow.team';
  if (d === 'hitpath') return 'https://api.hitpath.com';
  if (d === 'cake') return 'https://api.hitpath.com';
  if (d === 'hasoffers') return 'https://api.hasoffers.com';
  if (d === 'customoffers') return '';
  if (d === 'offershub') return 'https://digitalmedia.offershub.com';
  if (d === 'gasmobi') return 'http://api.gasmobi.com';
  if (d === 'affise') return 'http://api.affise.com';
  return '';
};

const getNetworkBaseUrl = (net: NetworkWithCreds) => {
  const configured = asBaseUrl(net.api_url);
  if (configured) return configured;
  return getDefaultApiBaseUrl(net.api_driver);
};

const supportsBulkSync = (driver: string) => {
  const d = driverKey(driver);
  return d === 'everflow' || d === 'hitpath' || d === 'cake' || d === 'hasoffers' || d === 'customoffers';
};

const requiresOfferIdsForSync = (driver: string) => {
  const d = driverKey(driver);
  return d === 'affise' || d === 'gasmobi' || d === 'offershub';
};

const sleep = (ms: number) => new Promise((r) => setTimeout(r, ms));

const isActiveStatus = (driver: string, status: any) => {
  const d = driverKey(driver);
  const s = String(status || '').toLowerCase().trim();
  if (d === 'everflow') return s === 'active' || s === 'approved' || s === 'live';
  if (d === 'hitpath') return s === 'active' || s === 'approved' || s === 'live';
  if (d === 'hasoffers') return s === 'active' || s === 'approved' || s === 'live';
  if (d === 'cake') return s === 'active' || s === 'approved' || s === 'live' || Number(status) === 1;
  if (d === 'customoffers') return s === 'active' || s === 'approved' || s === 'live';
  return true;
};

const decodeTextSmart = (buf: Buffer) => {
  const hasManyNulls = buf.length > 0 && buf.subarray(0, Math.min(buf.length, 2048)).includes(0);
  if (hasManyNulls) return buf.toString('utf16le');
  return buf.toString('utf8');
};

const extractHtmlFromZip = async (zipUrl: string) => {
  const res = await axios.get(zipUrl, { responseType: 'arraybuffer', maxRedirects: 3 });
  const zip = new AdmZip(Buffer.from(res.data));
  const entries = zip.getEntries();
  return entries
    .filter((e) => !e.isDirectory && (e.entryName.toLowerCase().endsWith('.html') || e.entryName.toLowerCase().endsWith('.htm')))
    .map((e) => ({
      filename: e.name,
      content: decodeTextSmart(e.getData())
    }))
    .filter((x) => x.content && x.content.trim().length > 0);
};

export class NetworkApiService {
  private network: NetworkWithCreds;

  constructor(network: NetworkWithCreds) {
    this.network = network;
  }

  async testConnection(): Promise<ConnectionTestResult> {
    const startTime = Date.now();

    try {
      logger.info('Testing network API connection', {
        network_id: this.network.id,
        network_name: this.network.name,
        api_driver: this.network.api_driver,
        api_url: this.network.credentials?.api_key ? '[REDACTED]' : 'not set',
        has_api_key: !!this.network.credentials?.api_key,
        has_affiliate_id: !!this.network.affiliate_id,
      });

      let result: ConnectionTestResult;

      switch (driverKey(this.network.api_driver)) {
        case 'everflow':
          result = await this.testEverflowConnection();
          break;
        case 'hitpath':
          result = await this.testHitPathConnection();
          break;
        case 'cake':
          result = await this.testCakeConnection();
          break;
        case 'hasoffers':
          result = await this.testHasOffersConnection();
          break;
        case 'customoffers':
          result = await this.testCustomOffersConnection();
          break;
        default:
          result = {
            success: false,
            message: `Unknown network type: ${this.network.api_driver}`,
            debug_info: { api_driver: this.network.api_driver }
          };
      }

      result.response_time = Date.now() - startTime;
      return result;

    } catch (error: any) {
      logger.error('Network API connection test failed', {
        network_id: this.network.id,
        network_name: this.network.name,
        api_driver: this.network.api_driver,
        error: error.message,
        trace: error.stack
      });

      return {
        success: false,
        message: `Connection test failed: ${error.message}`,
        debug_info: {
          error: error.message,
          api_driver: this.network.api_driver,
          api_url: getNetworkBaseUrl(this.network)
        },
        response_time: Date.now() - startTime
      };
    }
  }

  async getOfferById(networkOfferId: string): Promise<NormalizedOffer | null> {
    try {
      logger.info('Fetching offer by ID from network API', {
        network_id: this.network.id,
        network_name: this.network.name,
        api_driver: this.network.api_driver,
        network_offer_id: networkOfferId
      });

      switch (driverKey(this.network.api_driver)) {
        case 'everflow':
          return await fetchEverflowOfferById(this.network, networkOfferId);
        case 'hitpath':
          return await fetchHitpathOfferById(this.network, networkOfferId);
        case 'cake':
          return await fetchCakeOfferById(this.network, networkOfferId);
        case 'hasoffers':
          return await fetchHasOffersOfferById(this.network, networkOfferId);
        case 'offershub':
          return await fetchOffersHubOfferById(this.network, networkOfferId);
        case 'gasmobi':
          return await fetchGasmobiOfferById(this.network, networkOfferId);
        case 'affise':
          return await fetchAffiseOfferById(this.network, networkOfferId);
        default:
          throw new Error(`Unsupported network type for offer fetch: ${this.network.api_driver}`);
      }
    } catch (error: any) {
      logger.error('Failed to fetch offer by ID', {
        network_id: this.network.id,
        network_name: this.network.name,
        api_driver: this.network.api_driver,
        network_offer_id: networkOfferId,
        error: error.message,
        trace: error.stack
      });
      throw error;
    }
  }

  async fetchOffers(): Promise<NormalizedOffer[]> {
    try {
      logger.info('Fetching offers from network API', {
        network_id: this.network.id,
        network_name: this.network.name,
        api_driver: this.network.api_driver
      });

      switch (driverKey(this.network.api_driver)) {
        case 'everflow':
          return await fetchEverflowOffers(this.network);
        case 'hitpath':
          return await fetchHitpathOffers(this.network);
        case 'cake':
          return await fetchCakeOffers(this.network);
        case 'hasoffers':
          return await fetchHasOffersOffers(this.network);
        default:
          throw new Error(`Unsupported network type for offers fetch: ${this.network.api_driver}`);
      }
    } catch (error: any) {
      logger.error('Failed to fetch offers', {
        network_id: this.network.id,
        network_name: this.network.name,
        api_driver: this.network.api_driver,
        error: error.message,
        trace: error.stack
      });
      throw error;
    }
  }

  private async testEverflowConnection(): Promise<ConnectionTestResult> {
    try {
      const apiKey = this.network.credentials?.api_key;
      if (!apiKey) {
        return {
          success: false,
          message: 'Everflow API key is required',
          debug_info: { missing: 'api_key' }
        };
      }

      const baseUrl = getNetworkBaseUrl(this.network);
      if (!baseUrl) {
        return {
          success: false,
          message: 'Everflow API URL is required',
          debug_info: { missing: 'api_url' }
        };
      }

      const url = `${baseUrl}/api/v1/affiliate/offers`;
      const headers = {
        'Authorization': `Bearer ${apiKey}`,
        'Content-Type': 'application/json',
      };
      const params = { limit: 1 };

      logger.info('Testing Everflow connection', {
        url,
        headers: Object.keys(headers),
        has_api_key: !!apiKey,
        has_affiliate_id: !!this.network.affiliate_id,
      });

      const response = await axios.get(url, { headers, params, timeout: 30000 });

      logger.info('Everflow connection response', {
        status_code: response.status,
        successful: response.status >= 200 && response.status < 300,
        body_length: JSON.stringify(response.data).length,
        response_headers: response.headers,
      });

      if (response.status >= 200 && response.status < 300) {
        return {
          success: true,
          message: 'Connection successful',
          debug_info: {
            status_code: response.status,
            offers_count: Array.isArray(response.data?.data) ? response.data.data.length : 0,
            api_url: baseUrl
          }
        };
      } else {
        return {
          success: false,
          message: `Connection failed with status ${response.status}`,
          debug_info: {
            status_code: response.status,
            response_body: response.data,
            api_url: baseUrl
          }
        };
      }
    } catch (error: any) {
      logger.error('Everflow connection test exception', {
        error: error.message,
        trace: error.stack,
      });

      return {
        success: false,
        message: `Everflow connection failed: ${error.message}`,
        debug_info: {
          error: error.message,
          api_url: getNetworkBaseUrl(this.network)
        }
      };
    }
  }

  private async testHitPathConnection(): Promise<ConnectionTestResult> {
    try {
      const apiKey = this.network.credentials?.api_key;
      const apiUrl = getNetworkBaseUrl(this.network);

      if (!apiKey) {
        return {
          success: false,
          message: 'HitPath API key is required',
          debug_info: { missing: 'api_key' }
        };
      }

      if (!apiUrl) {
        return {
          success: false,
          message: 'HitPath API URL is required',
          debug_info: { missing: 'api_url' }
        };
      }

      const url = `${apiUrl}/api/v1/offers`;
      const response = await axios.get(url, {
        headers: { 'Api-Key': apiKey },
        params: { limit: 1 },
        timeout: 30000
      });

      return {
        success: response.status >= 200 && response.status < 300,
        message: response.status >= 200 && response.status < 300 ? 'Connection successful' : `Connection failed with status ${response.status}`,
        debug_info: {
          status_code: response.status,
          api_url: apiUrl
        }
      };
    } catch (error: any) {
      return {
        success: false,
        message: `HitPath connection failed: ${error.message}`,
        debug_info: {
          error: error.message,
          api_url: getNetworkBaseUrl(this.network)
        }
      };
    }
  }

  private async testCakeConnection(): Promise<ConnectionTestResult> {
    try {
      const username = this.network.credentials?.username;
      const password = this.network.credentials?.password;
      const apiUrl = getNetworkBaseUrl(this.network);
      const affiliateId = this.network.affiliate_id;

      if (!username || !password) {
        return {
          success: false,
          message: 'Cake username and password are required',
          debug_info: { missing: 'username,password' }
        };
      }

      if (!apiUrl) {
        return {
          success: false,
          message: 'Cake API URL is required',
          debug_info: { missing: 'api_url' }
        };
      }

      if (!affiliateId) {
        return {
          success: false,
          message: 'Cake affiliate ID is required',
          debug_info: { missing: 'affiliate_id' }
        };
      }

      const url = `${apiUrl}/affiliates/api/Offers/Campaign`;
      const auth = Buffer.from(`${username}:${password}`).toString('base64');

      const response = await axios.get(url, {
        headers: {
          'Authorization': `Basic ${auth}`,
          'Content-Type': 'application/json'
        },
        params: { limit: 1 },
        timeout: 30000
      });

      return {
        success: response.status >= 200 && response.status < 300,
        message: response.status >= 200 && response.status < 300 ? 'Connection successful' : `Connection failed with status ${response.status}`,
        debug_info: {
          status_code: response.status,
          api_url: apiUrl,
          affiliate_id: affiliateId
        }
      };
    } catch (error: any) {
      return {
        success: false,
        message: `Cake connection failed: ${error.message}`,
        debug_info: {
          error: error.message,
          api_url: getNetworkBaseUrl(this.network),
          affiliate_id: this.network.affiliate_id
        }
      };
    }
  }

  private async testHasOffersConnection(): Promise<ConnectionTestResult> {
    try {
      const apiKey = this.network.credentials?.api_key;
      const apiUrl = getNetworkBaseUrl(this.network);

      if (!apiKey) {
        return {
          success: false,
          message: 'HasOffers API key is required',
          debug_info: { missing: 'api_key' }
        };
      }

      if (!apiUrl) {
        return {
          success: false,
          message: 'HasOffers API URL is required',
          debug_info: { missing: 'api_url' }
        };
      }

      const url = `${apiUrl}/Apiv3/json`;
      const response = await axios.get(url, {
        params: {
          api_key: apiKey,
          Target: 'Affiliate_Offer',
          Method: 'findAll',
          limit: 1
        },
        timeout: 30000
      });

      return {
        success: response.status >= 200 && response.status < 300,
        message: response.status >= 200 && response.status < 300 ? 'Connection successful' : `Connection failed with status ${response.status}`,
        debug_info: {
          status_code: response.status,
          api_url: apiUrl
        }
      };
    } catch (error: any) {
      return {
        success: false,
        message: `HasOffers connection failed: ${error.message}`,
        debug_info: {
          error: error.message,
          api_url: getNetworkBaseUrl(this.network)
        }
      };
    }
  }

  private async testCustomOffersConnection(): Promise<ConnectionTestResult> {
    // Custom offers typically don't have API testing
    return {
      success: true,
      message: 'Custom offers network - no API testing available',
      debug_info: {
        note: 'Custom offers networks do not have standard API endpoints for testing'
      }
    };
  }

  getConnectionDebugInfo(): any {
    return {
      network_id: this.network.id,
      network_name: this.network.name,
      api_driver: this.network.api_driver,
      api_url: getNetworkBaseUrl(this.network),
      has_api_key: !!this.network.credentials?.api_key,
      has_api_secret: !!this.network.credentials?.api_secret,
      has_username: !!this.network.credentials?.username,
      has_password: !!this.network.credentials?.password,
      has_affiliate_id: !!this.network.affiliate_id,
      base_url: getNetworkBaseUrl(this.network)
    };
  }

  getRequiredFields(): string[] {
    switch (driverKey(this.network.api_driver)) {
      case 'everflow':
        return ['api_key'];
      case 'hitpath':
        return ['api_key', 'api_url'];
      case 'cake':
        return ['username', 'password', 'api_url', 'affiliate_id'];
      case 'hasoffers':
        return ['api_key', 'api_url'];
      case 'customoffers':
        return ['api_key'];
      default:
        return [];
    }
  }

  getNetworkInfo(): any {
    const driver = driverKey(this.network.api_driver);
    const info: any = {
      name: this.network.name,
      driver: this.network.api_driver,
      required_fields: this.getRequiredFields(),
      supports_bulk_sync: supportsBulkSync(this.network.api_driver),
      requires_offer_ids: requiresOfferIdsForSync(this.network.api_driver)
    };

    switch (driver) {
      case 'everflow':
        info.documentation = {
          name: 'Everflow',
          api_url: 'https://api.eflow.team',
          auth_method: 'Bearer Token',
          rate_limit: '1000 requests per hour',
          endpoints: [
            '/api/v1/affiliate/offers - Get offers',
            '/api/v1/affiliate/offers/{id} - Get specific offer',
            '/api/v1/affiliate/creatives - Get creatives'
          ]
        };
        break;
      case 'hitpath':
        info.documentation = {
          name: 'HitPath',
          auth_method: 'API Key',
          rate_limit: '100 requests per minute',
          endpoints: [
            '/api/v1/offers - Get offers',
            '/api/v1/offers/{id} - Get specific offer',
            '/api/v1/creatives - Get creatives'
          ]
        };
        break;
      case 'cake':
        info.documentation = {
          name: 'Cake',
          auth_method: 'Basic Auth',
          rate_limit: 'Varies by instance',
          endpoints: [
            '/affiliates/api/Offers/Campaign - Get offers',
            '/affiliates/api/Offers/Campaign/{id} - Get specific offer'
          ]
        };
        break;
      case 'hasoffers':
        info.documentation = {
          name: 'HasOffers',
          auth_method: 'API Key in URL',
          rate_limit: 'Varies by plan',
          endpoints: [
            '/Affiliate_Offer - Get offers',
            '/Affiliate_Offer/findById - Get specific offer'
          ]
        };
        break;
    }

    return info;
  }
}

async function fetchEverflowOfferById(net: NetworkWithCreds, networkOfferId: string): Promise<NormalizedOffer> {
  const apiKey = net.credentials?.api_key;
  if (!apiKey) throw new Error('Everflow missing api_key');
  const base = getNetworkBaseUrl(net);
  if (!base) throw new Error('Everflow missing api_url');

  const url = `${base}/v1/affiliates/offers/${encodeURIComponent(networkOfferId)}`;
  const res = await axios.get(url, {
    headers: { 'X-Eflow-API-Key': apiKey, Accept: 'application/json' }
  });

  const info = res.data || {};
  const relationship = info.relationship || {};

  let supression_link: string | undefined;
  let unsub_link: string | undefined;

  if (relationship.integrations?.optizmo) {
    supression_link = relationship.integrations.optizmo.mailer_access_key;
    unsub_link = relationship.integrations.optizmo.optout_link;
  } else if (relationship.email_optout) {
    supression_link = relationship.email_optout.suppression_file_link;
    unsub_link = relationship.email_optout.unsub_link;
  }

  const creatives: NormalizedOffer['creatives'] = [];
  if (Array.isArray(relationship.creatives?.entries)) {
    for (const entry of relationship.creatives.entries) {
      if (entry.html_code) {
        creatives.push({
          content: entry.html_code,
          type: 'html',
          filename: entry.name || `creative_${entry.id}.html`
        });
      } else if (entry.resource_url && String(entry.resource_url).toLowerCase().endsWith('.zip')) {
        try {
          const files = await extractHtmlFromZip(entry.resource_url);
          files.forEach(f => creatives.push({ content: f.content, type: 'html', filename: f.filename }));
        } catch (e) {
          logger.warn(`Failed to extract Everflow ZIP creative: ${e}`);
        }
      }
    }
  }

  // If no creatives found in relationship, check top-level creatives field
  if (creatives.length === 0 && Array.isArray(info.creatives)) {
    for (const entry of info.creatives) {
      if (entry.html_code) {
        creatives.push({
          content: entry.html_code,
          type: 'html',
          filename: entry.name || `creative_${entry.id}.html`
        });
      }
    }
  }

  // Check relationship.creatives for a direct html_code field (sometimes happens)
  if (creatives.length === 0 && relationship.creatives?.html_code) {
    creatives.push({
      content: relationship.creatives.html_code,
      type: 'html',
      filename: 'creative.html'
    });
  }

  // Check top-level creatives for a direct html_code field
  if (creatives.length === 0 && info.creatives?.html_code) {
    creatives.push({
      content: info.creatives.html_code,
      type: 'html',
      filename: 'creative.html'
    });
  }

  let payout = 0;
  let unit_of_measure = '';
  if (Array.isArray(relationship.payouts?.entries) && relationship.payouts.entries.length > 0) {
    payout = Number(relationship.payouts.entries[0].payout_amount || 0);
    unit_of_measure = relationship.payouts.entries[0].payout_type || '';
  }

  const subject_lines = relationship.email?.subject_lines || info.subject_lines || info.email?.subject_lines;
  const from_lines = relationship.email?.from_lines || info.from_lines || info.email?.from_lines;

  return {
    network_offer_id: String(info.network_offer_id ?? networkOfferId),
    name: info.name,
    description: info.html_description ?? info.description,
    vertical: relationship.category?.name || info.category,
    payout,
    unit_of_measure,
    currency: info.currency_id,
    lead_link: (info.tracking_url || '').replace(/\?$/, ''),
    preview_url: info.preview_url,
    status: info.offer_status || 'unknown',
    approval_status: relationship.approval_status ?? relationship.offer_affiliate_status ?? info.approval_status,
    supression_link,
    unsub_link,
    from_lines,
    subject_lines,
    creatives,
    network_data: info
  };
}

async function fetchHitpathOfferById(net: NetworkWithCreds, networkOfferId: string): Promise<NormalizedOffer> {
  const apiKey = net.credentials?.api_key;
  if (!apiKey) throw new Error('Hitpath missing api_key');
  const base = getNetworkBaseUrl(net);
  if (!base) throw new Error('Hitpath missing api_url');

  const url = `${base}/api/campaigns/${encodeURIComponent(networkOfferId)}`;
  const res = await axios.get(url, {
    headers: { Accept: 'application/json', Authorization: `Bearer ${apiKey}` }
  });

  const info = res.data?.data;
  if (!info) throw new Error('Offer not found');

  let supression_link: string | undefined;
  try {
    const suppressionRes = await axios.get(`${base}/api/campaigns/${encodeURIComponent(networkOfferId)}/suppression`, {
      headers: { Accept: 'application/json', Authorization: `Bearer ${apiKey}` }
    });
    supression_link = suppressionRes.data?.data?.download_url;
  } catch {}

  const creatives = await fetchHitpathCreatives(base, apiKey, networkOfferId).catch(() => []);

  return {
    network_offer_id: String(info.id ?? networkOfferId),
    name: info.name,
    description: info.description,
    restriction: info.notice,
    payout: info.payout ? Number(info.payout) : undefined,
    currency: info.currency?.name ?? info.currency,
    unit_of_measure: info.unit,
    vertical: Array.isArray(String(info.name ?? '').split('-')) ? String(info.name ?? '').split('-')[0] : undefined,
    preview_url: info.preview,
    status: info.status,
    approval_status: info.availability ?? info.approval_status,
    lead_link: info.redirect[0].url,
    unsub_link: info.optout,
    from_lines: info.from_lines,
    subject_lines: info.subject_lines,
    supression_link,
    creatives,
    network_data: info
  };
}

async function fetchCakeOfferById(net: NetworkWithCreds, networkOfferId: string): Promise<NormalizedOffer> {
  const apiKey = net.credentials?.api_key;
  if (!apiKey) throw new Error('Cake missing api_key');
  const affiliateId = net.affiliate_id;
  if (!affiliateId) throw new Error('Cake missing affiliate_id');
  const base = getNetworkBaseUrl(net);
  if (!base) throw new Error('Cake missing api_url');

  const url = `${base}/affiliates/api/Offers/Campaign/${encodeURIComponent(networkOfferId)}`;
  const res = await axios.get(url, { params: { api_key: apiKey, affiliate_id: affiliateId } });
  const info = res.data?.data;
  if (!info) throw new Error('Offer not found');

  let creatives: NormalizedOffer['creatives'] = [];
  const creativesZipUrl = info.creatives_download_url;
  if (creativesZipUrl) {
    try {
      const files = await extractHtmlFromZip(String(creativesZipUrl));
      creatives = files.map((f) => ({ content: f.content, type: 'html', filename: f.filename }));
    } catch {}
  }

  return {
    network_offer_id: String(info.campaign_id ?? networkOfferId),
    name: info.campaign_name ?? info.name,
    description: info.campaign_description ?? info.description,
    restriction: info.campaign_restrictions ?? info.restrictions,
    currency: info.currency ?? 'USD',
    unit_of_measure: info.payout_type ?? info.price_format ?? 'CPA',
    payout: info.payout != null ? Number(info.payout) : undefined,
    lead_link: info.tracking_url,
    vertical: info.vertical ?? info.vertical_name,
    preview_url: info.preview_url,
    unsub_link: info.unsub_link,
    supression_link: info.suppression_link,
    subject_lines: typeof info.subject_lines === 'string' ? info.subject_lines : Array.isArray(info.subject_lines) ? info.subject_lines.join('\n') : undefined,
    from_lines: typeof info.from_lines === 'string' ? info.from_lines : Array.isArray(info.from_lines) ? info.from_lines.join('\n') : undefined,
    status: 'active',
    approval_status: info.approval_status ?? info.status_name,
    network_data: info,
    creatives
  };
}

async function fetchHasOffersOfferById(net: NetworkWithCreds, networkOfferId: string): Promise<NormalizedOffer> {
  const apiKey = net.credentials?.api_key;
  if (!apiKey) throw new Error('HasOffers missing api_key');
  const base = getNetworkBaseUrl(net);
  if (!base) throw new Error('HasOffers missing api_url');

  const apiUrl = `${base}/Apiv3`;
  const findRes = await axios.get(`${apiUrl}/json`, {
    params: { api_key: apiKey, Target: 'Affiliate_Offer', Method: 'findById', id: networkOfferId }
  });

  const info = findRes.data?.response?.data?.Offer;
  if (!info) throw new Error('Offer not found');

  const trackingRes = await axios.get(`${apiUrl}/json`, {
    params: { api_key: apiKey, Target: 'Affiliate_Offer', Method: 'generateTrackingLink', offer_id: networkOfferId }
  });
  const clickUrl = trackingRes.data?.response?.data?.click_url;

  let vertical: string | undefined;
  try {
    const categoryRes = await axios.get(`${apiUrl}/json`, {
      params: { api_key: apiKey, Target: 'Affiliate_Offer', Method: 'getCategories', 'ids[]': networkOfferId }
    });
    const categories = categoryRes.data?.response?.data?.[0]?.categories;
    if (categories) {
      const firstCategory = Array.isArray(categories) ? categories[0] : Object.values(categories)[0];
      vertical = (firstCategory as any)?.name;
    }
  } catch {}

  const emailFromLines =
    typeof info.email_instructions_from === 'string'
      ? info.email_instructions_from.split(/\r\n|\n|\r/).map((x: string) => x.trim()).filter(Boolean).join('\n')
      : '';
  const emailSubjectLines =
    typeof info.email_instructions_subject === 'string'
      ? info.email_instructions_subject.split(/\r\n|\n|\r/).map((x: string) => x.trim()).filter(Boolean).join('\n')
      : '';

  let impressionUrl: string | undefined;
  if (typeof findRes.data?.response?.data?.impression_pixel === 'string') {
    const html = findRes.data.response.data.impression_pixel as string;
    const m = html.match(/<img[^>]+src=["']([^"']+)["']/i);
    impressionUrl = m?.[1];
  }

  let creatives: NormalizedOffer['creatives'] = [];
  try {
    const creativesRes = await axios.get(`${apiUrl}/json`, {
      params: { api_key: apiKey, Target: 'Affiliate_OfferFile', Method: 'findAll', 'filters[offer_id]': networkOfferId }
    });
    const data = creativesRes.data?.response?.data?.data;
    const rows = Array.isArray(data) ? data : [];
    creatives = rows
      .map((row: any) => row?.OfferFile)
      .filter((x: any) => x && String(x.type || '').toLowerCase() === 'email creative' && x.code)
      .map((x: any) => ({ content: String(x.code), type: 'html', metadata: { offer_file_id: x.id } }));
  } catch {}

  return {
    network_offer_id: String(info.id ?? networkOfferId),
    name: info.name,
    description: info.description,
    restriction: info.notice,
    currency: info.currency ?? 'USD',
    payout_type: info.payout_type,
    unit_of_measure: info.payout_type ?? 'CPA',
    payout: info.default_payout != null ? Number(info.default_payout) : undefined,
    lead_link: clickUrl,
    vertical: vertical || 'General',
    unsub_link: info.dne_unsubscribe_url,
    supression_link: info.dne_download_url,
    from_lines: emailFromLines,
    subject_lines: emailSubjectLines,
    preview_url: info.preview_url,
    status: info.status || 'unknown',
    approval_status: info.approval_status,
    network_data: { ...info, impression_url: impressionUrl },
    creatives
  };
}

async function fetchEverflowOffers(net: NetworkWithCreds): Promise<NormalizedOffer[]> {
  const apiKey = net.credentials?.api_key;
  if (!apiKey) throw new Error('Everflow missing api_key');
  const base = getNetworkBaseUrl(net);
  if (!base) throw new Error('Everflow missing api_url');

  const url = `${base}/v1/affiliates/alloffers`;
  const res = await axios.get(url, {
    headers: { 'X-Eflow-API-Key': apiKey, Accept: 'application/json' },
    params: { page_size: 1000 }
  });

  const first = res.data || {};
  const paging = first.paging || {};
  const pageSize = Number(paging.page_size || 50);
  const totalPagesReported = Number(paging.total_pages || 1);
  const totalCount = Number(paging.total_count || 0);

  const mapOffer = async (offer: any): Promise<NormalizedOffer | null> => {
    const networkOfferId = String(offer?.network_offer_id ?? '');
    if (!networkOfferId) return null;
    try {
      // For Everflow, we MUST fetch each offer individually to get creatives, email lines, and suppression links
      // as they are not available in the bulk 'alloffers' endpoint.
      return await fetchEverflowOfferById(net, networkOfferId);
    } catch (e) {
      logger.warn(`Failed to fetch full Everflow offer details for ${networkOfferId}: ${e}`);
      // Fallback to basic data if full fetch fails
      const relationship = offer?.relationship || {};
      return {
        network_offer_id: networkOfferId,
        name: offer?.name,
        description: offer?.html_description ?? offer?.description,
        vertical: offer?.category,
        payout: offer?.payout != null ? Number(offer.payout) : undefined,
        currency: offer?.currency_id,
        lead_link: offer?.tracking_url,
        preview_url: offer?.preview_url,
        status: offer?.offer_status,
        approval_status: offer?.approval_status ?? relationship?.approval_status ?? relationship?.offer_affiliate_status,
        network_data: offer
      };
    }
  };

  const offers: NormalizedOffer[] = [];

  const firstOffers = Array.isArray(first.offers) ? first.offers : [];
  for (const o of firstOffers) {
    const mapped = await mapOffer(o);
    if (mapped) offers.push(mapped);
    await sleep(50); // Small delay to avoid rate limiting
  }

  let totalPages = totalPagesReported;
  if (totalPagesReported === 1 && totalCount > pageSize && pageSize > 0) {
    totalPages = Math.ceil(totalCount / pageSize);
  }

  for (let page = 2; page <= totalPages; page++) {
    const pageRes = await axios.get(url, {
      headers: { 'X-Eflow-API-Key': apiKey, Accept: 'application/json' },
      params: { page, page_size: pageSize }
    });
    const pageData = pageRes.data || {};
    const pageOffers = Array.isArray(pageData.offers) ? pageData.offers : [];
    for (const o of pageOffers) {
      const mapped = await mapOffer(o);
      if (mapped) offers.push(mapped);
      await sleep(50);
    }
  }

  return offers;
}

async function fetchHasOffersOffers(net: NetworkWithCreds): Promise<NormalizedOffer[]> {
  const apiKey = net.credentials?.api_key;
  if (!apiKey) throw new Error('HasOffers missing api_key');
  const base = getNetworkBaseUrl(net);
  if (!base) throw new Error('HasOffers missing api_url');

  const url = `${base}/Apiv3`;
  const res = await axios.get(url, {
    headers: { 'X-HasOffers-ApiKey': apiKey, Accept: 'application/json' },
    params: { Target: 'Offer', Method: 'findAll', api_key: apiKey }
  });

  const items = res.data?.response?.data ?? [];
  const offers = (Array.isArray(items) ? items : Object.values(items))
    .map((x: any) => x?.Offer ?? x?.offer ?? x)
    .filter(Boolean);

  return offers.map((o: any) => ({
    network_offer_id: String(o.id ?? ''),
    name: o.name,
    description: o.description,
    payout_type: o.payout_type,
    currency: o.currency,
    payout: o.default_payout ? Number(o.default_payout) : undefined,
    approval_status: o.approval_status,
    status: o.status,
    unsub_link: o.dne_unsubscribe_url,
    supression_link: o.dne_download_url,
    preview_url: o.preview_url,
    network_data: o
  })).filter((o: NormalizedOffer) => o.network_offer_id);
}

async function fetchCakeOffers(net: NetworkWithCreds): Promise<NormalizedOffer[]> {
  const apiKey = net.credentials?.api_key;
  if (!apiKey) throw new Error('Cake missing api_key');
  const affiliateId = net.affiliate_id;
  if (!affiliateId) throw new Error('Cake missing affiliate_id');
  const base = getNetworkBaseUrl(net);
  if (!base) throw new Error('Cake missing api_url');

  const url = `${base}/affiliates/api/Offers/Campaign`;
  const res = await axios.get(url, {
    params: { api_key: apiKey, affiliate_id: affiliateId }
  });

  const items = res.data?.data ?? [];
  return (Array.isArray(items) ? items : []).map((o: any) => ({
    network_offer_id: String(o.campaign_id ?? ''),
    name: o.campaign_name ?? o.name,
    description: o.campaign_description ?? o.description,
    vertical: o.vertical,
    payout: o.payout != null ? Number(o.payout) : undefined,
    currency: o.currency,
    lead_link: o.tracking_url,
    preview_url: o.preview_url,
    status: String(o.offer_status_id ?? o.status_name ?? o.status ?? ''),
    approval_status: o.approval_status ?? o.status_name,
    network_data: o
  })).filter((o: NormalizedOffer) => o.network_offer_id);
}

async function fetchHitpathOffers(net: NetworkWithCreds): Promise<NormalizedOffer[]> {
  const apiKey = net.credentials?.api_key;
  if (!apiKey) throw new Error('Hitpath missing api_key');
  const base = getNetworkBaseUrl(net);
  if (!base) throw new Error('Hitpath missing api_url');

  const url = `${base}/api/campaigns`;
  const res = await axios.get(url, {
    headers: { Accept: 'application/json', Authorization: `Bearer ${apiKey}` }
  });

  const data = res.data?.data ?? res.data?.campaigns ?? [];
  return (Array.isArray(data) ? data : []).map((c: any) => ({
    network_offer_id: String(c.id ?? ''),
    name: c.name,
    description: c.description,
    restriction: c.notice,
    payout: c.payout ? Number(c.payout) : undefined,
    currency: c.currency?.name ?? c.currency,
    unit_of_measure: c.unit,
    vertical: Array.isArray(String(c.name ?? '').split('-')) ? String(c.name ?? '').split('-')[0] : undefined,
    preview_url: c.preview,
    status: c.status,
    approval_status: c.availability,
    lead_link: Array.isArray(c.redirect) && c.redirect[0]?.url ? c.redirect[0].url : undefined,
    unsub_link: c.optout,
    from_lines: c.from_lines,
    subject_lines: c.subject_lines,
    network_data: c
  })).filter((o: NormalizedOffer) => o.network_offer_id);
}

async function fetchHitpathCreatives(baseUrl: string, apiKey: string, campaignId: string) {
  const url = `${baseUrl}/api/campaigns/${encodeURIComponent(campaignId)}/emails`;
  const res = await axios.get(url, {
    headers: { Accept: 'application/json', Authorization: `Bearer ${apiKey}` }
  });

  const data = res.data?.data ?? [];
  const items = Array.isArray(data) ? data : [];
  return items
    .map((e: any) => ({
      content: String(e.body ?? ''),
      type: 'html',
      metadata: {
        from_lines: e.from_lines,
        subjects: e.subjects
      }
    }))
    .filter((c: any) => c.content);
}

async function fetchOffersHubOfferById(net: NetworkWithCreds, networkOfferId: string): Promise<NormalizedOffer> {
  const apiKey = net.credentials?.api_key;
  if (!apiKey) throw new Error('OffersHub missing api_key');
  const base = getNetworkBaseUrl(net);
  if (!base) throw new Error('OffersHub missing api_url');

  const url = `${base}/affiliate/api/v1/offers/${encodeURIComponent(networkOfferId)}`;
  const res = await axios.get(url, { params: { key: apiKey } });
  const data = res.data || {};
  if (data.message === 'No offers found') throw new Error('Offer not found');
  if (!data.tracking_url) throw new Error('Offer does not have a lead link');

  return {
    network_offer_id: String(data.id ?? networkOfferId),
    name: data.name,
    description: data.description,
    payout: data.payout != null ? Number(data.payout) : undefined,
    currency: data.offer_currency,
    lead_link: data.tracking_url,
    preview_url: data.preview_url,
    supression_link: data.suppression_list_url,
    unsub_link: data.opt_int_list_url,
    status: 'active',
    approval_status: data.offer_access,
    network_data: data
  };
}

async function fetchGasmobiOfferById(net: NetworkWithCreds, networkOfferId: string): Promise<NormalizedOffer> {
  const apiKey = net.credentials?.api_key;
  if (!apiKey) throw new Error('Gasmobi missing api_key');
  const base = getNetworkBaseUrl(net);
  if (!base) throw new Error('Gasmobi missing api_url');

  const url = `${base}/offersrunnable`;
  const res = await axios.get(url, { params: { offer_id: networkOfferId, token: apiKey } });
  const list = Array.isArray(res.data) ? res.data : [];
  const info = list[0];
  if (!info) throw new Error('Offer not found');
  if (!info.tracking_url) throw new Error('Offer does not have a lead link');

  let creatives: NormalizedOffer['creatives'] = [];
  if (info.creative_url) {
    try {
      const files = await extractHtmlFromZip(String(info.creative_url));
      creatives = files.map((f) => ({ content: f.content, type: 'html', filename: f.filename }));
    } catch {}
  }

  return {
    network_offer_id: String(info.offer_id ?? networkOfferId),
    name: info.name,
    description: info.description,
    payout: info.payout != null ? Number(info.payout) : undefined,
    currency: 'USD',
    lead_link: info.tracking_url,
    preview_url: info.preview_url,
    supression_link: info.suppression_list_url,
    unsub_link: info.opt_int_list_url,
    vertical: info.vertical?.name,
    subject_lines: typeof info.subject_lines === 'string' ? info.subject_lines.replace(/\n/g, ',') : undefined,
    from_lines: typeof info.from_lines === 'string' ? info.from_lines.replace(/\n/g, ',') : undefined,
    status: 'active',
    approval_status: 'approved',
    network_data: info,
    creatives
  };
}

async function fetchAffiseOfferById(net: NetworkWithCreds, networkOfferId: string): Promise<NormalizedOffer> {
  const apiKey = net.credentials?.api_key;
  if (!apiKey) throw new Error('Affise missing api_key');
  const base = getNetworkBaseUrl(net);
  if (!base) throw new Error('Affise missing api_url');

  const url = `${base}/3.0/offer/${encodeURIComponent(networkOfferId)}`;
  const res = await axios.get(url, { headers: { 'API-Key': apiKey } });
  const data = res.data || {};
  if (data.status !== 1) throw new Error('Offer is not active');
  const offer = data.offer || {};
  if (!offer.link) throw new Error('Offer does not have a lead link');

  let payout: number | undefined;
  let currency: string | undefined;
  const payments = Array.isArray(offer.payments) ? offer.payments : [];
  for (const p of payments) {
    if (p?.revenue > 0) {
      payout = Number(p.revenue);
      currency = p.currency;
      break;
    }
  }

  return {
    network_offer_id: String(offer.id ?? networkOfferId),
    name: offer.title,
    description: offer.description_lang?.en,
    restriction: offer.restriction_isp,
    currency: currency || 'USD',
    unit_of_measure: Array.isArray(offer.categories) ? offer.categories[0] : undefined,
    payout,
    lead_link: offer.link,
    preview_url: offer.preview_url,
    status: 'active',
    approval_status: 'approved',
    network_data: data
  };
}

// Legacy export removed - using class-based NetworkApiService instead
/*
export const NetworkApiService = {
  testConnection: async (networkId: string) => {
    const net = await NetworkDb.getNetworkWithCredentials(networkId);
    if (!net) throw new Error('Network not found');

    const driver = driverKey(net.api_driver);
    const start = Date.now();

    if (supportsBulkSync(driver)) {
      if (driver === 'everflow') await fetchEverflowOffers(net as any);
      else if (driver === 'hitpath') await fetchHitpathOffers(net as any);
      else if (driver === 'hasoffers') await fetchHasOffersOffers(net as any);
      else if (driver === 'cake') await fetchCakeOffers(net as any);
      else throw new Error(`Unsupported api_driver: ${net.api_driver}`);
    } else {
      const base = getNetworkBaseUrl(net as any);
      if (!base) throw new Error(`Missing api_url for driver: ${driver}`);
    }

    return { ok: true, ms: Date.now() - start };
  },

  syncOffers: async (networkId: string, options?: { offerIds?: string[] }) => {
    const net = await NetworkDb.getNetworkWithCredentials(networkId);
    if (!net) throw new Error('Network not found');
    if (!(net as any).is_active) throw new Error('Network is disabled');

    const driver = driverKey(net.api_driver);
    logger.info('Starting network sync', { networkId, driver });

    let offers: NormalizedOffer[] = [];
    const offerIds = (options?.offerIds || []).map((x) => String(x).trim()).filter(Boolean);

    if (offerIds.length > 0) {
      for (const offerId of offerIds) {
        try {
          if (driver === 'offershub') offers.push(await fetchOffersHubOfferById(net as any, offerId));
          else if (driver === 'gasmobi') offers.push(await fetchGasmobiOfferById(net as any, offerId));
          else if (driver === 'affise') offers.push(await fetchAffiseOfferById(net as any, offerId));
          else if (driver === 'hitpath') offers.push(await fetchHitpathOfferById(net as any, offerId));
          else if (driver === 'everflow') offers.push(await fetchEverflowOfferById(net as any, offerId));
          else if (driver === 'hasoffers') offers.push(await fetchHasOffersOfferById(net as any, offerId));
          else if (driver === 'cake') offers.push(await fetchCakeOfferById(net as any, offerId));
          else throw new Error(`Unsupported api_driver: ${net.api_driver}`);
        } catch (e: any) {
          logger.warn(`Failed to sync offer ${offerId} for network ${networkId}: ${e.message}`);
        }
      }
    } else if (supportsBulkSync(driver)) {
      if (driver === 'everflow') offers = await fetchEverflowOffers(net as any);
      else if (driver === 'hitpath') offers = await fetchHitpathOffers(net as any);
      else if (driver === 'hasoffers') offers = await fetchHasOffersOffers(net as any);
      else if (driver === 'cake') offers = await fetchCakeOffers(net as any);
      else throw new Error(`Unsupported api_driver: ${net.api_driver}`);
    } else {
      const existing = await OfferDb.getOfferRefsByNetwork(networkId);
      if (existing.length === 0) throw new Error(`Driver ${driver} requires offerIds for import`);
      for (const row of existing) {
        const ref = String(row.network_offer_id);
        try {
          if (driver === 'offershub') offers.push(await fetchOffersHubOfferById(net as any, ref));
          else if (driver === 'gasmobi') offers.push(await fetchGasmobiOfferById(net as any, ref));
          else if (driver === 'affise') offers.push(await fetchAffiseOfferById(net as any, ref));
          else throw new Error(`Unsupported api_driver: ${net.api_driver}`);
        } catch (e: any) {
          await OfferDb.upsertOffer({
            id: row.id,
            status: 'inactive',
            is_active: false,
            approval_status: e?.message || 'inactive',
            last_synced_at: new Date()
          } as any);
        }
      }
    }

    let upsertedOffers = 0;
    let upsertedCreatives = 0;

    for (const o of offers) {
      const offerId = makeOfferId(net.id, o.network_offer_id);

      let offerToSave: NormalizedOffer = o;
      if (driver === 'everflow') {
        const nd: any = offerToSave.network_data;
        const rel: any = nd?.relationship;
        const email: any = rel?.email;

        const subject_lines =
          typeof offerToSave.subject_lines === 'string' && offerToSave.subject_lines.trim()
            ? offerToSave.subject_lines
            : typeof email?.subject_lines === 'string' && email.subject_lines.trim()
              ? email.subject_lines
              : undefined;

        const from_lines =
          typeof offerToSave.from_lines === 'string' && offerToSave.from_lines.trim()
            ? offerToSave.from_lines
            : typeof email?.from_lines === 'string' && email.from_lines.trim()
              ? email.from_lines
              : undefined;

        const optizmo: any = rel?.integrations?.optizmo;
        const emailOptout: any = rel?.email_optout;

        const supression_link =
          offerToSave.supression_link ||
          (typeof optizmo?.mailer_access_key === 'string' ? optizmo.mailer_access_key : undefined) ||
          (typeof emailOptout?.suppression_file_link === 'string' ? emailOptout.suppression_file_link : undefined) ||
          (typeof nd?.suppression_link === 'string' ? nd.suppression_link : undefined) ||
          (typeof nd?.supression_link === 'string' ? nd.supression_link : undefined);

        const unsub_link =
          offerToSave.unsub_link ||
          (typeof optizmo?.optout_link === 'string' ? optizmo.optout_link : undefined) ||
          (typeof emailOptout?.unsub_link === 'string' ? emailOptout.unsub_link : undefined) ||
          (typeof nd?.unsub_link === 'string' ? nd.unsub_link : undefined);

        let creatives = offerToSave.creatives || [];
        if (creatives.length === 0 && Array.isArray(rel?.creatives?.entries)) {
          const built: Array<{ content: string; type?: string; filename?: string; metadata?: any }> = [];
          for (const entry of rel.creatives.entries) {
            if (entry?.html_code) {
              built.push({
                content: String(entry.html_code),
                type: 'html',
                filename: entry?.name ? String(entry.name) : entry?.id != null ? `creative_${entry.id}.html` : undefined
              });
            } else if (entry?.resource_url && String(entry.resource_url).toLowerCase().endsWith('.zip')) {
              try {
                const files = await extractHtmlFromZip(String(entry.resource_url));
                for (const f of files) built.push({ content: f.content, type: 'html', filename: f.filename });
              } catch {}
            }
          }
          creatives = built;
        }

        offerToSave = { ...offerToSave, subject_lines, from_lines, supression_link, unsub_link, creatives };
      }

      await OfferDb.upsertOffer({
        id: offerId,
        network_id: net.id,
        network_offer_id: offerToSave.network_offer_id,
        name: offerToSave.name,
        description: offerToSave.description,
        restriction: offerToSave.restriction,
        category: offerToSave.category,
        vertical: offerToSave.vertical,
        payout: offerToSave.payout,
        payout_type: offerToSave.payout_type,
        currency: offerToSave.currency,
        unit_of_measure: offerToSave.unit_of_measure,
        geo_targeting: offerToSave.geo_targeting,
        daily_cap: offerToSave.daily_cap,
        total_cap: offerToSave.total_cap,
        status: offerToSave.status,
        approval_status: offerToSave.approval_status,
        lead_link: offerToSave.lead_link,
        unsub_link: offerToSave.unsub_link,
        supression_link: offerToSave.supression_link,
        preview_url: offerToSave.preview_url,
        subject_lines: offerToSave.subject_lines,
        from_lines: offerToSave.from_lines,
        network_data: offerToSave.network_data,
        last_synced_at: new Date(),
        is_active: isActiveStatus(driver, offerToSave.status)
      });
      upsertedOffers++;

      if (offerToSave.creatives && offerToSave.creatives.length > 0) {
        // Delete existing creatives for this offer to avoid duplicates or stale data
        await OfferCreativeDb.deleteOfferCreatives(offerId);
        
        for (let i = 0; i < offerToSave.creatives.length; i++) {
          const c = offerToSave.creatives[i];
          const creativeId = `creative-${offerId}-${i}`;
          await OfferCreativeDb.upsertCreative({
            id: creativeId,
            offer_id: offerId,
            content: c.content,
            type: c.type || 'html',
            filename: c.filename,
            metadata: c.metadata,
            is_active: true
          });
          upsertedCreatives++;
        }
      }
    }

    await NetworkDb.markSynced(net.id);
    logger.info('Network sync complete', { networkId, offers: upsertedOffers, creatives: upsertedCreatives });

    return { success: true, offers: upsertedOffers, creatives: upsertedCreatives };
  }
// };
*/
