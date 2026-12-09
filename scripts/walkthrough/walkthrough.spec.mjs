// Customer walkthrough: a buyer's path through Zavyn on the demo site, one screenshot per screen into dev/walkthrough/
// (named <phase>-<nn>-<step>.png) and a log of what each step saw or could not do (dev/walkthrough/<phase>.log).
// Steps never stop the run: a failed action is logged and the walkthrough goes on, so one broken screen still leaves
// the rest documented. PHASE (free, pro, agency, report, uninstall, network) picks the steps; scripts/walkthrough.sh
// starts the demo at the right tier before each phase.
import { test } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const out = path.join(root, 'dev/walkthrough');
const PHASE = process.env.PHASE ?? 'free';
const SETTINGS = '/wp-admin/admin.php?page=zavyn';
const KEYS = { pro: 'DEMO-PRO1-0000-0000', agency: 'DEMO-AGCY-0000-0000' };

fs.mkdirSync(out, { recursive: true });
const logFile = path.join(out, `${PHASE}.log`);
fs.writeFileSync(logFile, '');
const log = (line) => fs.appendFileSync(logFile, line + '\n');

/** @type {import('@playwright/test').Page} */
let page;
let n = 0;

/** Runs one step, screenshots the page after it, logs OK or the error and any PHP or JS error seen on the page. */
async function step(name, fn) {
    n++;
    const file = `${PHASE}-${String(n).padStart(2, '0')}-${name}.png`;
    const errors = [];
    const onError = (e) => errors.push(`js: ${e.message}`);
    page.on('pageerror', onError);
    try {
        await fn();
        log(`OK   ${file}`);
    } catch (e) {
        log(`FAIL ${file}: ${String(e.message).split('\n')[0]}`);
    }
    page.off('pageerror', onError);
    await page.waitForLoadState('networkidle', { timeout: 5000 }).catch(() => {});
    const body = await page.locator('body').innerText().catch(() => '');
    for (const m of body.matchAll(/(Fatal error|Warning|Notice|Deprecated): .{0,160}/g)) errors.push(`php: ${m[0]}`);
    if (/critical error on this website/i.test(body)) errors.push('php: WordPress critical error screen');
    for (const e of errors) log(`     ${e}`);
    await page.screenshot({ path: path.join(out, file), fullPage: true }).catch((e) => log(`     screenshot failed: ${e.message}`));
}

/** Notices on the current screen, for the log. */
async function notices() {
    const texts = await page.locator('.notice, .updated, .error').allInnerTexts().catch(() => []);
    for (const t of texts.filter((t) => t.trim() !== '')) log(`     notice: ${t.replace(/\s+/g, ' ').trim().slice(0, 200)}`);
}

async function login(p = page) {
    await p.goto('/wp-login.php');
    await p.request.post('/wp-login.php', { form: { log: 'admin', pwd: 'password', testcookie: '1', 'wp-submit': 'Log In' } });
}

async function tab(name) {
    await page.goto(SETTINGS);
    await page.locator(".z-tabs [role='tab']", { hasText: name }).click();
}

async function section(heading) {
    await page.goto(SETTINGS + '#tools'); // the Licence and tools tab
    await page.locator('h2, h3', { hasText: heading }).first().scrollIntoViewIfNeeded();
}

/** Sets an Admin theme field and saves the tab. */
async function saveAdminTheme(fill) {
    await tab('Admin theme');
    await fill();
    await page.locator("[role='tabpanel']:visible").getByRole('button', { name: 'Save Changes' }).click();
    await notices();
}

test.beforeAll(async ({ browser }) => {
    page = await (await browser.newContext({ acceptDownloads: true })).newPage();
    page.on('dialog', (d) => d.accept()); // plugin delete asks to confirm
});

test(`walkthrough: ${PHASE}`, async ({ browser }) => {
    log(`== ${PHASE} ${new Date().toISOString()}`);

    if (PHASE === 'free') {
        await step('login-screen', () => page.goto('/wp-login.php'));
        await login();
        await step('dashboard-first-run', async () => { await page.goto('/wp-admin/'); await notices(); });
        await step('plugins', () => page.goto('/wp-admin/plugins.php'));
        // Install as a buyer would: remove Content Builder, upload its zip, activate it.
        await step('plugin-deactivate', async () => {
            await page.locator('tr[data-slug="zavyn-content-builder"] .deactivate a').click();
            await notices();
        });
        await step('plugin-delete', async () => {
            await page.locator('tr[data-slug="zavyn-content-builder"] .delete a').click();
            await page.waitForTimeout(3000);
            await page.goto('/wp-admin/plugins.php');
        });
        await step('plugin-upload', async () => {
            await page.goto('/wp-admin/plugin-install.php?tab=upload');
            const zip = fs.readdirSync(path.join(root, 'scripts/demo/zips')).find((f) => f.startsWith('zavyn-content-builder-'));
            await page.locator('input[name=pluginzip]').setInputFiles(path.join(root, 'scripts/demo/zips', zip));
            await page.getByRole('button', { name: 'Install Now' }).click();
            await page.waitForLoadState();
        });
        await step('plugin-activate', async () => {
            await page.getByRole('link', { name: 'Activate Plugin' }).click();
            await notices();
        });
        await step('settings-security', () => tab('Security'));
        await step('settings-admin-theme', () => tab('Admin theme'));
        await step('settings-content-builder', () => tab('Content builder'));
        await step('settings-export-import', () => section('Export and import'));
        await step('settings-handover', () => section('Handover profile'));
        await step('licence-box-empty', () => section('licence'));
        await step('audit-log', () => page.goto('/wp-admin/admin.php?page=zavyn-audit'));
        await step('debug-panel', () => page.goto('/wp-admin/tools.php?page=zavyn-debug'));
        await step('demo-page', () => page.goto('/zavyn-demo/'));
        await step('demo-page-editor', async () => {
            await page.goto('/wp-admin/edit.php?post_type=page');
            await page.locator('a.row-title', { hasText: 'Zavyn demo' }).click();
        });
        await step('licence-invalid-key', async () => {
            await page.goto(SETTINGS + '#tools');
            await page.locator('#zavyn-license-key').first().fill('not-a-key');
            await page.locator('.z-license').first().getByRole('button', { name: 'Activate', exact: true }).click();
            await notices();
        });
        await step('licence-activate-pro', async () => {
            await page.goto(SETTINGS + '#tools');
            await page.locator('#zavyn-license-key').first().fill(KEYS.pro);
            await page.locator('.z-license').first().getByRole('button', { name: 'Activate', exact: true }).click();
            await notices();
            log(`     status: ${await page.locator('.z-license-status').first().innerText().catch(() => 'none')}`);
        });
        await step('updates-after-activation', async () => {
            await page.goto('/wp-admin/update-core.php');
            log(`     plugins section: ${(await page.locator('#update-plugins-table, .wrap h2:has-text("Plugins") + p').first().innerText().catch(() => 'none')).replace(/\s+/g, ' ').slice(0, 200)}`);
        });
    }

    if (PHASE === 'pro') {
        await login();
        await step('dashboard-site-care', () => page.goto('/wp-admin/'));
        await step('settings-licence-active', () => section('licence'));
        await step('settings-security', () => tab('Security'));
        await step('settings-admin-theme', () => tab('Admin theme'));
        await step('settings-content-builder', () => tab('Content builder'));
        await step('white-label-on', () => saveAdminTheme(async () => {
            await page.locator('label[for="white_label"]').last().click();
            await page.locator('input[name="zavyn_admin_theme[white_label_name]"]').fill('Demo Agency');
        }));
        await step('white-label-menu', () => page.goto('/wp-admin/'));
        await step('settings-export-import', () => section('Export and import'));
        await step('handover-export', async () => {
            await section('Handover profile');
            const [d] = await Promise.all([page.waitForEvent('download'), page.locator('.z-handover').first().getByRole('link').first().click()]);
            log(`     downloaded ${d.suggestedFilename()}`);
            await d.saveAs(path.join(out, 'pro-handover.json'));
        });
        await step('handover-apply', async () => {
            await section('Handover profile');
            await page.locator('input[type=file][name=zavyn_handover]').first().setInputFiles(path.join(out, 'pro-handover.json'));
            await page.locator('.z-handover').first().getByRole('button', { name: 'Apply handover profile' }).click();
            await notices();
        });
        await step('diagnostics', async () => {
            await page.goto(SETTINGS + '#tools');
            await page.locator('.z-diagnostics').first().scrollIntoViewIfNeeded();
            const [d] = await Promise.all([page.waitForEvent('download'), page.locator('.z-diagnostics').first().getByRole('link').first().click()]);
            log(`     downloaded ${d.suggestedFilename()}`);
        });
        await step('audit-log', () => page.goto('/wp-admin/admin.php?page=zavyn-audit'));
        await step('demo-page-pro-layouts', () => page.goto('/zavyn-demo/'));
        await step('login-screen-branded', async () => {
            const p = await (await browser.newContext()).newPage();
            await p.goto('/wp-login.php');
            await p.screenshot({ path: path.join(out, `${PHASE}-${String(n).padStart(2, '0')}-login-screen-branded-logged-out.png`) });
            await p.context().close();
        });
        await step('updates', async () => { await page.goto('/wp-admin/update-core.php?force-check=1'); });
        await step('plugin-update', async () => {
            await page.goto('/wp-admin/plugins.php');
            await page.locator('tr.plugin-update-tr[data-slug="zavyn-security"] a.update-link').click();
            await page.waitForTimeout(8000);
            log(`     row: ${(await page.locator('tr.plugin-update-tr[data-slug="zavyn-security"]').innerText().catch(() => '')).replace(/\s+/g, ' ')}`);
        });
        await step('licence-deactivate', async () => {
            await page.goto(SETTINGS + '#tools');
            await page.locator('.z-license').first().getByRole('button', { name: 'Deactivate' }).click();
            await notices();
        });
        await step('after-deactivate-dashboard', () => page.goto('/wp-admin/'));
    }

    if (PHASE === 'agency') {
        await login();
        await step('settings-licence-agency', () => section('licence'));
        await step('library-empty', () => section('Saved handover profiles'));
        await step('library-save', async () => {
            await section('Saved handover profiles');
            await page.locator('#zavyn-library-name').fill('Client A');
            await page.getByRole('button', { name: 'Save to library' }).click();
            await notices();
        });
        await step('library-apply', async () => {
            await page.getByRole('button', { name: 'Apply Client A' }).click();
            await notices();
        });
        await step('library-download', async () => {
            await section('Saved handover profiles');
            const [d] = await Promise.all([page.waitForEvent('download'), page.getByRole('button', { name: 'Download Client A' }).click()]);
            log(`     downloaded ${d.suggestedFilename()}`);
        });
        await step('simplified-menu-setting', () => saveAdminTheme(async () => {
            await page.locator('input[name="zavyn_admin_theme[simplified_menu_roles]"]').fill('administrator');
        }));
        await step('simplified-menu-result', () => page.goto('/wp-admin/'));
        await step('simplified-menu-off', () => saveAdminTheme(async () => {
            await page.locator('input[name="zavyn_admin_theme[simplified_menu_roles]"]').fill('');
        }));
        await step('report-settings', () => section('Hardening report emails'));
        await step('report-enable', async () => {
            await section('Hardening report emails');
            await page.locator('input[name=report_enabled]').check();
            await page.locator('select[name=report_frequency]').selectOption({ index: 0 });
            await page.locator('textarea[name=report_recipients]').fill('client@example.com\nagency@example.com');
            await page.locator('input[name=report_enabled]').locator('xpath=ancestor::form').locator('[type=submit]').click();
            await notices();
        });
        await step('library-delete', async () => {
            await section('Saved handover profiles');
            await page.getByRole('button', { name: 'Delete Client A' }).click();
            await notices();
        });
    }

    if (PHASE === 'report') { // after scripts/walkthrough.sh ran the report cron event
        await login();
        await step('audit-log-report-sent', () => page.goto('/wp-admin/admin.php?page=zavyn-audit'));
        await step('report-settings-after-send', () => section('Hardening report emails'));
    }

    if (PHASE === 'uninstall') {
        await login();
        for (const slug of ['zavyn-content-builder', 'zavyn-admin-theme', 'zavyn-security', 'zavyn-core']) {
            await step(`deactivate-${slug}`, async () => {
                await page.goto('/wp-admin/plugins.php');
                await page.locator(`tr[data-slug="${slug}"] .deactivate a`).click();
                await notices();
            });
        }
        for (const slug of ['zavyn-content-builder', 'zavyn-admin-theme', 'zavyn-security', 'zavyn-core']) {
            await step(`delete-${slug}`, async () => {
                await page.goto('/wp-admin/plugins.php');
                await page.locator(`tr[data-slug="${slug}"] .delete a`).click();
                await page.waitForTimeout(4000);
            });
        }
        await step('plugins-after-uninstall', () => page.goto('/wp-admin/plugins.php'));
        await step('dashboard-after-uninstall', () => page.goto('/wp-admin/'));
    }

    if (PHASE === 'network') {
        await login();
        await step('network-dashboard', () => page.goto('/wp-admin/network/'));
        await step('network-plugins', () => page.goto('/wp-admin/network/plugins.php'));
        await step('network-sites', () => page.goto('/wp-admin/network/sites.php'));
        await step('network-handover', () => page.goto('/wp-admin/network/settings.php?page=zavyn-network-handover'));
        await step('network-handover-apply', async () => {
            await page.goto('/wp-admin/network/settings.php?page=zavyn-network-handover');
            await page.locator('select[name=library_profile]').selectOption({ label: 'Client handover' });
            for (const box of await page.locator('input[type=checkbox][name^=sites]').all()) await box.check();
            await page.locator('select[name=library_profile]').locator('xpath=ancestor::form').locator('[type=submit]').click();
            await notices();
        });
        await step('client-a-dashboard', () => page.goto('/client-a/wp-admin/'));
        await step('client-a-settings', () => page.goto('/client-a' + SETTINGS));
        await step('client-a-audit', () => page.goto('/client-a/wp-admin/admin.php?page=zavyn-audit'));
        await step('client-b-dashboard', () => page.goto('/client-b/wp-admin/'));
        await step('client-b-settings', () => page.goto('/client-b' + SETTINGS));
    }
});
