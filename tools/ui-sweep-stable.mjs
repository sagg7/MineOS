import fs from 'node:fs/promises';
import path from 'node:path';

const playwrightPackage = process.env.MINEOS_PLAYWRIGHT_PACKAGE || 'playwright';
const { chromium } = await import(playwrightPackage);

const baseUrl = process.env.MINEOS_UI_BASE_URL || 'https://mine.codeshore.net';
const email = process.env.MINEOS_UI_EMAIL || 'admin@mining-erp.test';
const password = process.env.MINEOS_UI_PASSWORD || 'password';
const outDir = process.env.MINEOS_UI_SWEEP_DIR
  || 'C:/Users/garci/.codex/visualizations/2026/05/13/019e21e5-5104-7962-a825-04461155c467/mineos-stable-ui-sweep';
const executablePath = process.env.MINEOS_CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const routeLimit = Number(process.env.MINEOS_UI_ROUTE_LIMIT || 18);

const seedRoutes = [
  { name: 'login', path: '/login', auth: false },
  { name: 'home', path: '/', auth: true },
  { name: 'admin', path: '/admin', auth: true },
];

async function login(page) {
  await page.goto(`${baseUrl}/login`, { waitUntil: 'domcontentloaded', timeout: 30000 });
  await page.waitForTimeout(700);

  const emailInput = page
    .locator('input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"])')
    .nth(0);
  const passwordInput = page
    .locator('input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"])')
    .nth(1);

  if (await emailInput.count()) {
    await emailInput.fill(email);
  }

  if (await passwordInput.count()) {
    await passwordInput.fill(password);
  }

  const submit = page.locator('button[type="submit"], input[type="submit"]').first();

  if (await submit.count()) {
    await submit.click();
    await page.waitForLoadState('domcontentloaded', { timeout: 15000 }).catch(() => {});
    await page.waitForTimeout(700);
  }

  if (page.url().includes('/login')) {
    await passwordInput.press('Enter').catch(() => {});
    await page.waitForLoadState('domcontentloaded', { timeout: 15000 }).catch(() => {});
    await page.waitForTimeout(700);
  }
}

async function inspectRoute(browser, route, viewportName, viewport) {
  const context = await browser.newContext({ viewport, ignoreHTTPSErrors: true });
  const page = await context.newPage();
  const consoleMessages = [];
  const pageErrors = [];

  page.on('console', (message) => {
    if (['error', 'warning'].includes(message.type())) {
      consoleMessages.push(`${message.type()}: ${message.text()}`);
    }
  });
  page.on('pageerror', (error) => pageErrors.push(error.message));

  if (route.auth) {
    await login(page);
  }

  let response = null;

  try {
    response = await page.goto(`${baseUrl}${route.path}`, { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForTimeout(700);
  } catch (error) {
    await context.close();

    return {
      route: route.name,
      path: route.path,
      viewport: viewportName,
      error: error.message,
    };
  }

  const screenshotPath = path.join(outDir, `${viewportName}-${route.name}.png`).replaceAll('\\', '/');
  await page.screenshot({ path: screenshotPath, fullPage: true });

  const metrics = await page.evaluate(() => {
    const text = document.body?.innerText || '';
    const h1 = [...document.querySelectorAll('h1')]
      .map((element) => element.innerText.trim())
      .filter(Boolean)
      .slice(0, 3);
    const headings = [...document.querySelectorAll('h1,h2,h3')]
      .map((element) => element.innerText.trim())
      .filter(Boolean)
      .slice(0, 12);
    const overflowers = [...document.querySelectorAll('body *')]
      .filter((element) => {
        const rect = element.getBoundingClientRect();

        return rect.width > window.innerWidth + 1 || rect.right > window.innerWidth + 1;
      })
      .slice(0, 8)
      .map((element) => {
        const rect = element.getBoundingClientRect();

        return {
          tag: element.tagName,
          className: String(element.className).slice(0, 80),
          text: (element.innerText || '').trim().slice(0, 80),
          width: Math.round(rect.width),
          right: Math.round(rect.right),
        };
      });
    const englishHits = (text.match(/\b(Dashboard|Security|System|Logs|Audit|Reporting|Operations|Create|Edit|Delete|Save|Cancel|Search|Filter|Status|Users|Roles|Permissions|Settings|Sign out|Profile|Action|Center|Payroll|Warehouse|Purchase)\b/g) || [])
      .slice(0, 50);
    const tableSurfaces = [...document.querySelectorAll('table, [role="table"], .fi-ta, .forge-table-wrap')]
      .map((element) => {
        const styles = getComputedStyle(element);

        return {
          tag: element.tagName,
          className: String(element.className).slice(0, 80),
          background: styles.backgroundColor,
          color: styles.color,
        };
      })
      .slice(0, 10);

    return {
      title: document.title,
      url: location.href,
      h1,
      headings,
      bodyChars: text.length,
      hasHorizontalOverflow: document.documentElement.scrollWidth > window.innerWidth + 1,
      scrollWidth: document.documentElement.scrollWidth,
      innerWidth: window.innerWidth,
      overflowers,
      englishHits: [...new Set(englishHits)],
      tableSurfaces,
      visibleTextSample: text.replace(/\s+/g, ' ').trim().slice(0, 320),
    };
  });

  await context.close();

  return {
    route: route.name,
    path: route.path,
    viewport: viewportName,
    status: response?.status(),
    screenshotPath,
    consoleMessages,
    pageErrors,
    ...metrics,
  };
}

await fs.mkdir(outDir, { recursive: true });

const browser = await chromium.launch({
  headless: true,
  executablePath,
});
const results = [];
const routes = [...seedRoutes];

const discoveryContext = await browser.newContext({
  viewport: { width: 1440, height: 900 },
  ignoreHTTPSErrors: true,
});
const discoveryPage = await discoveryContext.newPage();
await login(discoveryPage);
await discoveryPage.goto(`${baseUrl}/admin`, { waitUntil: 'domcontentloaded', timeout: 30000 });
await discoveryPage.waitForTimeout(1000);

const discoveredRoutes = await discoveryPage.evaluate(({ origin, limit }) => {
  const seen = new Set();

  return [...document.querySelectorAll('a[href]')]
    .map((link) => new URL(link.href, origin))
    .filter((url) => url.origin === origin && url.pathname.startsWith('/admin'))
    .map((url) => url.pathname)
    .filter((pathname) => {
      if (seen.has(pathname)) {
        return false;
      }

      seen.add(pathname);

      return !pathname.includes('/create')
        && !pathname.includes('/edit')
        && !pathname.match(/\/\\d+$/);
    })
    .slice(0, limit);
}, { origin: baseUrl, limit: routeLimit });

await discoveryContext.close();

for (const discoveredPath of discoveredRoutes) {
  if (routes.some((route) => route.path === discoveredPath)) {
    continue;
  }

  const name = discoveredPath
    .replace(/^\/admin\/?/, '')
    .replaceAll('/', '-')
    || 'admin-discovered';

  routes.push({ name, path: discoveredPath, auth: true });
}

for (const [viewportName, viewport] of [
  ['desktop', { width: 1440, height: 900 }],
  ['mobile', { width: 390, height: 844 }],
]) {
  for (const route of routes) {
    results.push(await inspectRoute(browser, route, viewportName, viewport));
  }
}

await browser.close();

await fs.writeFile(path.join(outDir, 'stable-ui-sweep.json'), JSON.stringify(results, null, 2), 'utf8');

const summary = results.map((result) => ({
  viewport: result.viewport,
  route: result.route,
  status: result.status,
  url: result.url,
  h1: result.h1,
  overflow: result.hasHorizontalOverflow,
  overflowers: result.overflowers?.length || 0,
  englishHits: result.englishHits,
  consoleMessages: result.consoleMessages?.slice(0, 3),
  pageErrors: result.pageErrors,
  screenshot: result.screenshotPath,
  sample: result.visibleTextSample,
  error: result.error,
}));

console.log(JSON.stringify({ baseUrl, outDir, summary }, null, 2));
