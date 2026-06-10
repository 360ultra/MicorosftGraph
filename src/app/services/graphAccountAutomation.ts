import crypto from 'crypto';
import axios from 'axios';
import { startMicrosoftGraphDeviceCode, pollMicrosoftGraphDeviceCode, getMicrosoftGraphMe } from './microsoftGraph';
import { query } from './database';
import { createOperationLogger } from '../utils/logger';

console.log('[AutoConnect] Module loaded');

const logger = createOperationLogger('GraphAccountAutomation');

type _Browser = any;
type _Page = any;

let browserInstance: _Browser | null = null;

function randomUA() {
  const versions = ['124', '125', '126', '127', '128'];
  const v = versions[Math.floor(Math.random() * versions.length)];
  return `Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/${v}.0.0.0 Safari/537.36`;
}

async function getBrowser(): Promise<_Browser> {
  if (browserInstance && browserInstance.connected) return browserInstance;
  console.log('[AutoConnect] Launching browser...');
  const puppeteer: any = (await import('puppeteer-extra')).default;
  const stealth: any = (await import('puppeteer-extra-plugin-stealth')).default;
  if (!puppeteer.__stealthApplied) { puppeteer.use(stealth()); puppeteer.__stealthApplied = true; }
  browserInstance = await puppeteer.launch({
    headless: false,
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage', '--window-size=1280,800'],
    defaultViewport: { width: 1280, height: 800 }
  });
  console.log('[AutoConnect] Browser launched');
  return browserInstance;
}

async function waitForSelector(page: _Page, selectors: string[], timeout = 8000): Promise<string | null> {
  const start = Date.now();
  while (Date.now() - start < timeout) {
    for (const sel of selectors) {
      try { const el = await page.$(sel); if (el) return sel; } catch {}
    }
    await new Promise(r => setTimeout(r, 200));
  }
  return null;
}

async function typeField(page: _Page, selector: string, value: string) {
  const el = await page.$(selector).catch(() => null);
  if (!el) return false;
  try {
    await el.click();
    await el.type(value, { delay: 25 });
    return true;
  } catch {
    try {
      await page.$eval(selector, (e: any, v: string) => { e.value = v; e.dispatchEvent(new Event('input', { bubbles: true })); }, value);
      return true;
    } catch { return false; }
  }
}

async function clickMatchingText(page: _Page, keywords: string[]) {
  return page.evaluate((kws: string[]) => {
    for (const tag of ['a', 'button', 'input[type="submit"]', 'input[type="button"]', 'span', 'div']) {
      const all = document.querySelectorAll(tag);
      for (const el of all) {
        const txt = ((el as HTMLElement).innerText || (el as HTMLInputElement).value || (el as HTMLElement).textContent || '').trim().toLowerCase();
        for (const kw of kws) {
          if (txt.includes(kw)) { (el as HTMLElement).click(); return true; }
        }
      }
    }
    return false;
  }, keywords);
}

async function clickContinueButton(page: _Page) {
  await page.evaluate(() => {
    for (const tag of ['input[type="submit"]', 'input[type="button"]', 'button']) {
      const all = document.querySelectorAll(tag);
      for (const el of all) {
        const txt = ((el as HTMLElement).innerText || (el as HTMLInputElement).value || '').trim().toLowerCase();
        if (txt === 'continue') { (el as HTMLElement).click(); return; }
      }
    }
    const all = document.querySelectorAll('*');
    for (const el of all) {
      const txt = ((el as HTMLElement).innerText || '').trim().toLowerCase();
      if (txt === 'continue' && el.children.length === 0) { (el as HTMLElement).click(); return; }
    }
  });
}

async function autoConnectAccount(
  email: string, password: string, tenant: string, clientId: string
): Promise<{ status: string; error?: string }> {
  const context = await (await getBrowser()).createBrowserContext();
  try {
    const page = await context.newPage();
    await page.setUserAgent(randomUA());
    await page.setDefaultNavigationTimeout(25000);

    // Block Windows Hello / WebAuthn
    await page.evaluateOnNewDocument(() => {
      const orig = navigator.credentials?.get?.bind(navigator.credentials);
      if (orig) {
        navigator.credentials.get = (opts?: any) => {
          if (opts?.publicKey) return Promise.reject(new Error('Blocked'));
          return orig(opts);
        };
      }
    });

    const dc = await startMicrosoftGraphDeviceCode(tenant, clientId);
    const userCode = String((dc as any).user_code || '').trim();
    const deviceCode = String((dc as any).device_code || '').trim();
    const completeUrl = String((dc as any).verification_uri_complete || '').trim();
    const verifyUrl = String((dc as any).verification_uri || 'https://login.microsoft.com/device').trim();
    if (!userCode || !deviceCode) return { status: 'failed', error: 'Device code start returned empty code' };

    const gotoUrl = completeUrl || verifyUrl;
    console.log('[AutoConnect] Navigating to:', gotoUrl);

    try {
      await page.goto(gotoUrl, { waitUntil: 'load', timeout: 25000 });
    } catch {
      return { status: 'failed', error: 'Failed to load verification page' };
    }
    await new Promise(r => setTimeout(r, 4000));

    // Enter device code if needed
    const codeSel = await waitForSelector(page, ['input[name="otc"]', '#otc', 'input[id="otc"]', 'input[type="text"]'], 3000);
    if (codeSel) {
      const existing = await page.$eval(codeSel, (el: any) => el.value || '').catch(() => '');
      if (!existing) {
        await typeField(page, codeSel, userCode);
        await new Promise(r => setTimeout(r, 800));
        try { await page.keyboard.press('Enter'); } catch {}
        try { await page.$eval('input[type="submit"], button[type="submit"]', (el: any) => el.click()); } catch {}
        await new Promise(r => setTimeout(r, 2000));
      }
    }

    // Wait for email input
    const emailInput = await waitForSelector(page, ['input[name="loginfmt"]', 'input[type="email"]'], 10000);
    if (!emailInput) {
      const body = await page.evaluate(() => document.body.innerText).catch(() => '');
      console.log('[AutoConnect] No email field. Body:', body.slice(0, 300));
      return { status: 'failed', error: 'Login page did not load' };
    }

    // Enter email
    await typeField(page, emailInput, email);
    await new Promise(r => setTimeout(r, 1500));
    try { await page.keyboard.press('Enter'); } catch {}
    try { await page.$eval('input[type="submit"]', (el: any) => el.click()); } catch {}
    await new Promise(r => setTimeout(r, 3000));

    // Handle disambiguation screen
    const disambText = await page.evaluate(() => document.body.innerText).catch(() => '');
    if (/more than one account/i.test(disambText)) {
      const isPersonal = tenant === 'consumers';
      await page.evaluate((personal: boolean) => {
        const all = document.querySelectorAll('a, button, div[role="link"], div[role="button"]');
        for (const el of all) {
          const txt = ((el as HTMLElement).innerText || '').trim();
          if (personal && /^(Personal|Outlook|Hotmail|Live)/i.test(txt)) { (el as HTMLElement).click(); return; }
          if (!personal && /^(Work|School|Organization)/i.test(txt)) { (el as HTMLElement).click(); return; }
        }
      }, tenant === 'consumers');
      await new Promise(r => setTimeout(r, 3000));
    }

    // Find the password field — handle Windows Hello / passkey / phone verify screens
    let passInput = await waitForSelector(page, ['input[name="passwd"]', 'input[type="password"]'], 4000);

    if (!passInput) {
      // Click "Use your password" first (most direct), then "Sign in another way" as fallback
      await clickMatchingText(page, ['use your password', 'use a password']);
      await new Promise(r => setTimeout(r, 2000));
      passInput = await waitForSelector(page, ['input[name="passwd"]', 'input[type="password"]'], 2000);
    }

    if (!passInput) {
      await clickMatchingText(page, ['sign in another way', 'try another way']);
      await new Promise(r => setTimeout(r, 2000));
      await clickMatchingText(page, ['use your password', 'use a password']);
      await new Promise(r => setTimeout(r, 2000));
      passInput = await waitForSelector(page, ['input[name="passwd"]', 'input[type="password"]'], 3000);
    }

    if (!passInput) {
      // Check if we're already on the "Continue if you see this code" screen
      const pageTxt = await page.evaluate(() => document.body.innerText).catch(() => '');
      if (/continue if you see this code/i.test(pageTxt)) {
        console.log('[AutoConnect] Already on "Continue" screen — clicking Continue');
        await clickContinueButton(page);
        await new Promise(r => setTimeout(r, 2000));
      } else if (/incorrect|doesn't exist|not found/i.test(pageTxt)) {
        return { status: 'failed', error: 'Invalid credentials' };
      } else {
        console.log('[AutoConnect] Password field and Continue not found. Page text:', pageTxt.slice(0, 300));
        return { status: 'failed', error: 'Could not find password field' };
      }
    } else {
      // Enter password
      await typeField(page, passInput, password);
      await new Promise(r => setTimeout(r, 1000));
      try { await page.$eval('input[type="submit"]', (el: any) => el.click()); } catch {}
      try { await page.keyboard.press('Enter'); } catch {}
      await new Promise(r => setTimeout(r, 2000));

      // Handle "Continue if you see this code" — after password sign-in
      const confirmText = await page.evaluate(() => document.body.innerText).catch(() => '');
      if (/continue if you see this code/i.test(confirmText)) {
        console.log('[AutoConnect] Clicking Continue on code confirmation screen');
        await clickContinueButton(page);
        await new Promise(r => setTimeout(r, 2000));
      }

      // Check for login errors
      const loginErr = await waitForSelector(page, ['#passwordError', '#usernameError'], 2000);
      if (loginErr) {
        const errTxt = await page.evaluate(() => document.body.innerText).catch(() => '');
        if (/incorrect|wrong/i.test(errTxt)) return { status: 'failed', error: 'Wrong password' };
        return { status: 'failed', error: 'Invalid credentials' };
      }

      // Check for MFA
      const mfaEl = await waitForSelector(page, ['input[name="appcode"]', 'input[autocomplete="one-time-code"]'], 3000);
      if (mfaEl) return { status: 'failed', error: 'MFA/2FA required' };
    }

    // Common flow: Stay signed in, consent, poll, save
    // Click "No" on "Stay signed in?" if present
    try {
      const noBtn = await page.$('input[id="idBtn_Back"]');
      if (noBtn) await noBtn.click();
    } catch {}
    await new Promise(r => setTimeout(r, 1000));

    // Consent screen
    try {
      const accept = await page.$('input[value="Accept"]');
      if (accept) await accept.click();
    } catch {}
    await new Promise(r => setTimeout(r, 1000));

    // Poll for token (max 40s of polling)
    console.log('[AutoConnect] Starting token poll...');
    let tokenResp: any;
    for (let i = 0; i < 20; i++) {
      await new Promise(r => setTimeout(r, 2000));
      try {
        tokenResp = await pollMicrosoftGraphDeviceCode(tenant, clientId, deviceCode);
        if (tokenResp?.access_token) break;
      } catch (e: any) {
        const code = String(e?.code || '').toLowerCase();
        if (!['authorization_pending', 'slow_down'].includes(code)) {
          return { status: 'failed', error: String(e?.message || 'Poll failed') };
        }
      }
    }

    if (!tokenResp?.access_token) return { status: 'failed', error: 'Authorization timeout' };

    const me = await getMicrosoftGraphMe(tokenResp.access_token);
    const resolvedEmail = String(me?.mail || me?.userPrincipalName || email).toLowerCase();
    const refreshToken = String(tokenResp.refresh_token || '').trim();

    // Save to database
    const existing = await query('SELECT id FROM graph_accounts WHERE email = $1', [resolvedEmail]);
    const existingId = (existing as any)?.rows?.[0]?.id;
    if (existingId) {
      await query(
        `UPDATE graph_accounts SET status = 'active', tenant = $2, client_id = $3, refresh_token = $4, last_error = NULL, last_authed_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = $1`,
        [existingId, tenant, clientId, refreshToken]
      );
    } else {
      const id = `ga-${crypto.randomUUID()}`;
      await query(
        `INSERT INTO graph_accounts (id, email, status, tenant, client_id, refresh_token, last_error, last_authed_at, created_at, updated_at) VALUES ($1, $2, 'active', $3, $4, $5, NULL, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)`,
        [id, resolvedEmail, tenant, clientId, refreshToken]
      );
    }

    return { status: 'connected' };
  } catch (e: any) {
    return { status: 'failed', error: String(e?.message || 'Unknown error').slice(0, 200) };
  } finally {
    await context.close().catch(() => {});
  }
}

export async function autoConnectBatch(
  accounts: Array<{ email: string; password: string; tenant: string }>,
  clientId: string,
  concurrency: number = 2,
  onResult?: (result: { email: string; status: string; error?: string }) => void,
  shouldPause?: () => boolean,
  shouldStop?: () => boolean
): Promise<Array<{ email: string; status: string; error?: string }>> {
  concurrency = Math.max(1, Math.min(3, concurrency));
  const results: Array<{ email: string; status: string; error?: string }> = [];
  console.log(`[AutoConnect] batch started: ${accounts.length} accounts, concurrency=${concurrency}, clientId="${clientId?.slice(0, 10)}..."`);

  let idx = 0;
  let working = 0;
  const queue = [...accounts];

  async function runWorker() {
    while (true) {
      if (shouldStop?.()) break;
      if (shouldPause?.()) {
        await new Promise<void>(resolve => {
          const check = setInterval(() => {
            if (!shouldPause?.() || shouldStop?.()) { clearInterval(check); resolve(); }
          }, 500);
        });
        if (shouldStop?.()) break;
      }
      const pos = idx++;
      if (pos >= queue.length) break;
      const acc = queue[pos];
      working++;

      const delay = 2000 + Math.floor(Math.random() * 4000);
      await new Promise(r => setTimeout(r, delay));
      console.log(`[AutoConnect] Processing ${acc.email} (${pos + 1}/${queue.length})...`);

      try {
        const r = await Promise.race([
          autoConnectAccount(acc.email, acc.password, acc.tenant, clientId),
          new Promise<{ status: string; error?: string }>((_, reject) =>
            setTimeout(() => reject(new Error('Timed out (120s)')), 120000)
          )
        ]);
        const result = { email: acc.email, ...r };
        results.push(result);
        onResult?.(result);
        console.log(`[AutoConnect] Result for ${acc.email}: ${r.status}${r.error ? ' - ' + r.error : ''}`);
      } catch (e: any) {
        const msg = String(e?.message || 'Unknown error').slice(0, 150);
        console.log(`[AutoConnect] Error for ${acc.email}: ${msg}`);
        results.push({ email: acc.email, status: 'failed', error: msg });
        onResult?.({ email: acc.email, status: 'failed', error: msg });
      } finally {
        working--;
      }
    }
    while (working > 0) await new Promise(r => setTimeout(r, 200));
  }

  await Promise.all(Array.from({ length: concurrency }, () => runWorker()));
  return results;
}
