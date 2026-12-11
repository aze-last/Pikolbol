// /book interaction simulation — drives a real browser (system Edge) against the local app.
// Usage: node book-sim.mjs [baseUrl]
// Reports: console errors, page errors, failed/4xx-5xx requests, and whether each
// booking interaction actually changes state (duration, preference, date, slot, sheet).

import { createRequire } from 'node:module';
import { mkdirSync } from 'node:fs';

// Resolve playwright-core: local node_modules first, then the npx cache copy.
const require = createRequire(import.meta.url);
let chromium;
try {
    ({ chromium } = require('playwright-core'));
} catch {
    ({ chromium } = require('C:/Users/ASUS/AppData/Local/npm-cache/_npx/e41f203b7505f1fb/node_modules/playwright-core'));
}

const BASE = process.argv[2] ?? 'http://127.0.0.1:8088';
const STRIP_BOOST = process.argv.includes('--strip-boost');
const SHOT_DIR = 'storage/app/book-sim';
mkdirSync(SHOT_DIR, { recursive: true });

const consoleErrors = [];
const pageErrors = [];
const badResponses = [];
const failedRequests = [];
const report = [];

function log(step, ok, detail = '') {
    report.push({ step, ok, detail });
    console.log(`${ok ? 'PASS' : 'FAIL'} | ${step}${detail ? ' | ' + detail : ''}`);
}

async function wireGet(page, prop) {
    return page.evaluate((p) => {
        try {
            const comp = window.Livewire?.all?.()[0];
            return comp?.$wire?.get?.(p) ?? 'NO_WIRE_API';
        } catch (e) {
            return 'ERR: ' + e.message;
        }
    }, prop);
}

async function settle(page, ms = 1200) {
    await page.waitForLoadState('networkidle').catch(() => {});
    await page.waitForTimeout(ms);
}

const browser = await chromium.launch({ channel: 'msedge', headless: true });
const page = await browser.newPage({ viewport: { width: 390, height: 900 } });

if (STRIP_BOOST) {
    await page.route('**/book', async (route) => {
        const response = await route.fetch();
        const body = (await response.text())
            .replace(/<script id="browser-logger-active">[\s\S]*?<\/script>/g, '');
        await route.fulfill({ response, body });
    });
}

// Capture error origin (file:line) even for thrown non-Error strings
await page.addInitScript(() => {
    window.__errLog = [];
    window.addEventListener('error', (e) => {
        window.__errLog.push({ msg: String(e.message ?? e.error), file: e.filename, line: e.lineno, col: e.colno, stack: String(e.error?.stack ?? '').slice(0, 500) });
    });
    window.addEventListener('unhandledrejection', (e) => {
        window.__errLog.push({ msg: 'REJECTION: ' + String(e.reason), file: '(promise)', line: 0, col: 0, stack: String(e.reason?.stack ?? '').slice(0, 500) });
    });
});

const livewireRequests = [];
page.on('request', (r) => {
    if (r.url().includes('/livewire')) livewireRequests.push(`${r.method()} ${r.url().slice(0, 120)}`);
});

page.on('console', (m) => {
    if (m.type() === 'error') consoleErrors.push(m.text().slice(0, 300));
});
page.on('pageerror', (e) => pageErrors.push(`msg=${e.message?.slice(0, 120)} stack=${e.stack?.split('\n').slice(0, 4).join(' | ').slice(0, 400)}`));
page.on('requestfailed', (r) => failedRequests.push(`${r.method()} ${r.url()} :: ${r.failure()?.errorText ?? '?'}`));
page.on('response', async (r) => {
    if (r.status() >= 400) {
        let body = '';
        try { body = (await r.text()).slice(0, 500); } catch {}
        badResponses.push(`${r.status()} ${r.url().slice(0, 120)} :: ${body}`);
    }
});

try {
    await page.goto(`${BASE}/book`, { waitUntil: 'networkidle', timeout: 30000 });
    await settle(page, 1500);

    // 0. Environment sanity
    const hasLivewire = await page.evaluate(() => typeof window.Livewire !== 'undefined');
    log('Livewire JS loaded', hasLivewire, hasLivewire ? 'window.Livewire present' : 'window.Livewire UNDEFINED');
    await page.screenshot({ path: `${SHOT_DIR}/0-initial.png`, fullPage: true });

    // 0b. DOM structure sanity — are the controls nested inside the confirm-sheet <form>?
    const structure = await page.evaluate(() => {
        const chain = (el) => {
            const parts = [];
            let n = el;
            while (n && n !== document.body) {
                let label = n.tagName.toLowerCase();
                if (n.getAttribute?.('wire:click')) label += `[wire:click=${n.getAttribute('wire:click').slice(0, 24)}]`;
                if (n.tagName === 'FORM') label += '(FORM action=' + (n.getAttribute('wire:submit') ?? n.action) + ')';
                if (n.id) label += '#' + n.id;
                parts.unshift(label);
                n = n.parentElement;
            }
            return parts.join(' > ');
        };
        const chip = document.querySelector('button[wire\\:click^="selectDate"]');
        const slot = document.querySelector('button[wire\\:click^="selectTime"]');
        const dur = document.querySelector('button[aria-label="Increase duration"]');
        const forms = document.querySelectorAll('form').length;
        return {
            forms,
            chipInForm: chip?.closest('form') !== null,
            chipChain: chip ? chain(chip) : '(no chip)',
            slotInForm: slot?.closest('form') !== null,
            slotChain: slot ? chain(slot).slice(0, 300) : '(no slot)',
            durChain: dur ? chain(dur).slice(0, 300) : '(no duration btn)',
        };
    });
    console.log('\n=== DOM STRUCTURE ===');
    console.log(`forms on page: ${structure.forms}`);
    console.log(`date chip inside <form>: ${structure.chipInForm}`);
    console.log(`chip chain: ${structure.chipChain}`);
    console.log(`slot inside <form>: ${structure.slotInForm}`);
    console.log(`slot chain: ${structure.slotChain}`);
    console.log(`duration chain: ${structure.durChain}`);

    // 1. Duration stepper
    const durBefore = await wireGet(page, 'durationMinutes');
    await page.getByRole('button', { name: 'Increase duration' }).click();
    await settle(page);
    const durAfter = await wireGet(page, 'durationMinutes');
    const durDom = await page.locator('#book-slots').getByText(/^\d+ min$/).first().textContent().catch(() => '(missing)');
    log('Increase duration', durAfter !== durBefore, `state: ${durBefore} -> ${durAfter}, DOM: ${String(durDom).trim()}`);

    console.log(`\nlivewire requests so far: ${livewireRequests.length}`);
    livewireRequests.slice(0, 8).forEach((r) => console.log('  [lw] ' + r));
    const errLog = await page.evaluate(() => window.__errLog ?? []);
    console.log(`captured errors: ${errLog.length}`);
    errLog.slice(0, 6).forEach((e, i) => console.log(`  [err${i}] ${e.msg} @ ${e.file}:${e.line}:${e.col} ${e.stack ? '\n         ' + e.stack.replace(/\n/g, '\n         ') : ''}`));
    console.log(`Livewire components registered: ${await page.evaluate(() => window.Livewire?.all?.().length ?? -1)}`);

    // 2. Preference toggle
    await page.getByRole('button', { name: 'Indoor', exact: true }).click();
    await settle(page);
    const pref = await wireGet(page, 'preference');
    const indoorPressed = await page.getByRole('button', { name: 'Indoor', exact: true }).getAttribute('aria-pressed');
    log('Set preference Indoor', pref === 'indoor', `state: ${pref}, aria-pressed: ${indoorPressed}`);

    // 3. Date chip (Tomorrow)
    const tomorrow = page.getByRole('button', { name: /Tomorrow/ }).first();
    const hasTomorrow = (await tomorrow.count()) > 0;
    if (hasTomorrow) {
        await tomorrow.click();
        await settle(page);
        const date = await wireGet(page, 'selectedDate');
        const pressed = await tomorrow.getAttribute('aria-pressed');
        log('Select date chip (Tomorrow)', date !== 'NO_WIRE_API' && pressed === 'true', `selectedDate: ${date}, chip aria-pressed: ${pressed}`);
    } else {
        log('Select date chip (Tomorrow)', false, 'No Tomorrow chip rendered (single-day window?)');
    }

    // 4. Slot selection
    const slots = page.locator('button[wire\\:click^="selectTime"]');
    const slotCount = await slots.count();
    if (slotCount > 0) {
        await slots.first().click();
        await settle(page);
        const start = await wireGet(page, 'selectedStartAt');
        const pressed = await slots.first().getAttribute('aria-pressed');
        log('Select time slot', Boolean(start) && start !== 'NO_WIRE_API', `selectedStartAt: ${start}, slot aria-pressed: ${pressed} (slots: ${slotCount})`);
    } else {
        log('Select time slot', false, 'No slot buttons rendered for selected day');
    }

    // 5. Confirm sheet
    const continueBtn = page.getByRole('button', { name: /Continue/i }).first();
    if ((await continueBtn.count()) > 0) {
        await continueBtn.click();
        await settle(page);
        const sheetVisible = await page.getByText('Hold your court').isVisible().catch(() => false);
        log('Open confirm sheet', sheetVisible, sheetVisible ? 'sheet rendered' : 'sheet did NOT appear');
        await page.screenshot({ path: `${SHOT_DIR}/1-confirm-sheet.png`, fullPage: true });

        // 6. Guest submit should redirect to login (auth gate)
        const nameInput = page.locator('#customerName');
        if (await nameInput.isVisible().catch(() => false)) {
            await nameInput.fill('Sim Tester');
            await page.locator('#customerPhone').fill('09170000001');
            await page.getByRole('button', { name: /Hold my court/i }).click();
            await settle(page, 2000);
            const url = page.url();
            log('Guest submit -> login redirect', url.includes('/login'), `landed on: ${url}`);
            await page.screenshot({ path: `${SHOT_DIR}/2-after-hold.png`, fullPage: true });
        }
    } else {
        log('Open confirm sheet', false, 'No Continue button (no slot selected or button missing)');
    }

    // 7. First available (baseline control the user says works)
    const faBtn = page.getByRole('button', { name: /First available/i }).first();
    if ((await faBtn.count()) > 0) {
        const before = await wireGet(page, 'selectedStartAt');
        await faBtn.click();
        await settle(page);
        const after = await wireGet(page, 'selectedStartAt');
        log('First available (control)', after !== before, `selectedStartAt: ${before} -> ${after}`);
    }
} catch (e) {
    log('Script crashed', false, String(e).slice(0, 400));
}

console.log('\n=== DIAGNOSTICS ===');
console.log(`Console errors (${consoleErrors.length}):`);
consoleErrors.slice(0, 10).forEach((e) => console.log('  [console] ' + e));
console.log(`Page errors (${pageErrors.length}):`);
pageErrors.slice(0, 10).forEach((e) => console.log('  [pageerror] ' + e));
console.log(`Bad responses (${badResponses.length}):`);
badResponses.slice(0, 10).forEach((r) => console.log('  [http] ' + r));
console.log(`Failed requests (${failedRequests.length}):`);
failedRequests.slice(0, 10).forEach((r) => console.log('  [net] ' + r));

await browser.close();
