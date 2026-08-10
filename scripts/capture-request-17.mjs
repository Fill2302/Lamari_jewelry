import { chromium } from 'playwright';
import { mkdir } from 'node:fs/promises';

await mkdir('evidence/request-17', { recursive: true });
const browser = await chromium.launch({ headless: true });
const page = await browser.newPage({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 1 });
const errors = [];
page.on('console', message => { if (message.type() === 'error') errors.push(`console: ${message.text()}`); });
page.on('pageerror', error => errors.push(`page: ${error.message}`));
page.on('response', response => { if (response.status() >= 400) errors.push(`HTTP ${response.status()}: ${response.url()}`); });
const response = await page.goto('http://127.0.0.1:8092/products/request-13-product-1', { waitUntil: 'networkidle' });
if (!response?.ok()) throw new Error(`HTTP ${response?.status()}`);
await page.locator('.buy-panel').waitFor({ state: 'visible' });
await page.locator('.buy-panel img').first().waitFor({ state: 'visible' });
await page.locator('.buy-panel').screenshot({ path: 'evidence/request-17/request-17-after-mobile-390x844.png' });
await page.locator('.installment-box select').selectOption('3');
await page.locator('.installment-box').screenshot({ path: 'evidence/request-17/request-17-installments-3-mobile-390x844.png' });
if (errors.length) throw new Error(errors.join('\n'));
await browser.close();
