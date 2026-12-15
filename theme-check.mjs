// Theme verification: screenshot landing + book, sample computed colors.
import { createRequire } from 'node:module';
const require = createRequire(import.meta.url);
let chromium;
try {
    ({ chromium } = require('playwright-core'));
} catch {
    ({ chromium } = require('C:/Users/ASUS/AppData/Local/npm-cache/_npx/e41f203b7505f1fb/node_modules/playwright-core'));
}

const BASE = process.argv[2] ?? 'http://127.0.0.1:8088';
const browser = await chromium.launch({ channel: 'msedge', headless: true });
const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });

await page.goto(`${BASE}/`, { waitUntil: 'networkidle', timeout: 30000 });
await page.waitForTimeout(1200);
await page.screenshot({ path: 'storage/app/book-sim/landing-white.png' });

await page.goto(`${BASE}/book`, { waitUntil: 'networkidle', timeout: 30000 });
await page.waitForTimeout(1200);
await page.screenshot({ path: 'storage/app/book-sim/book-white.png', fullPage: false });

const probes = await page.evaluate(() => {
    const gs = (sel, prop) => {
        const el = document.querySelector(sel);
        return el ? getComputedStyle(el)[prop] : '(none)';
    };
    return {
        firstAvailableBg: gs('button[wire\\:click="selectFirstAvailable"]', 'backgroundColor'),
        occupancyPillBg: gs('[aria-label="Courts right now"] span.rounded-full', 'backgroundColor'),
        selectedChipRing: gs('button[aria-pressed="true"]', 'backgroundColor'),
        bodyColor: gs('body', 'color'),
    };
});
console.log(JSON.stringify(probes, null, 2));
await browser.close();
