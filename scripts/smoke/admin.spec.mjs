// Admin screens in a real browser, in order, as one admin session. smoke.sh resets the state first: first-run
// notice not dismissed, no licence, stub licence server on host.docker.internal:8899.
import { test, expect } from '@playwright/test';
import { expectAccessible, expectAccessibleTabs } from './a11y.mjs';

const PRO_KEY = 'ABCD-EFGH-IJKL-MNOP'; // the stub server answers "valid" for any well-formed key
const SETTINGS = '/wp-admin/admin.php?page=zavyn';
const SECURITY = SETTINGS + "#security"; // the screen reopens the last tab; a hash picks one
const TOOLS = SETTINGS + "#tools"; // licence box, export and import, handover, library, reports, diagnostics

test.describe.configure({ mode: 'serial' });

/** @type {import('@playwright/test').Page} */
let page;

/** Clicks a link that sends a file and returns the parsed JSON. */
async function downloadJson(name) {
    const [download] = await Promise.all([page.waitForEvent('download'), page.getByRole('link', { name }).click()]);
    const chunks = [];
    for await (const chunk of await download.createReadStream()) chunks.push(chunk);
    return { file: download.suggestedFilename(), json: JSON.parse(Buffer.concat(chunks).toString('utf8')) };
}

/** Uploads JSON through the file input of the form named by its submit button. */
async function uploadJson(input, button, data) {
    await page.locator(`input[type=file][name=${input}]`).setInputFiles({ name: 'upload.json', mimeType: 'application/json', buffer: Buffer.from(JSON.stringify(data)) });
    await page.getByRole('button', { name: button }).click();
}

const headersToggle = () => page.locator('input[type=checkbox][name="zavyn_security[headers]"]');
/** The switch the admin clicks: the label drawn over the visually hidden checkbox. */
async function flipHeaders() {
    await page.locator('td label[for="headers"]').click(); // the th has a label for it too
}
const stateText = () => headersToggle().locator('xpath=..').locator('.z-toggle-state > span:visible');
const saveSecurity = () => headersToggle().locator('xpath=ancestor::form').getByRole('button', { name: 'Save Changes' }).click();

test.beforeAll(async ({ browser }) => {
    page = await (await browser.newContext()).newPage(); // axe needs a page from a context
    // Log in with the form POST (cookies are shared with the page): typing races wp-login.php's own script,
    // which clears and refocuses the username field shortly after load.
    await page.goto('/wp-login.php'); // sets the test cookie
    const r = await page.request.post('/wp-login.php', { form: { log: 'admin', pwd: 'password', testcookie: '1', 'wp-submit': 'Log In' } });
    expect(r.ok()).toBeTruthy();
    await page.goto('/wp-admin/');
    await expect(page.locator('#wpadminbar')).toBeVisible();
});

test.afterAll(async () => {
    await page.close();
});

test('fonts are self-hosted: no font host is contacted from the login screen or wp-admin', async ({ browser }) => {
    const hosts = /fonts\.(googleapis|gstatic)\.com/;
    const login = await (await browser.newContext()).newPage(); // logged out
    const seen = [];
    for (const p of [login, page]) p.on('request', (r) => hosts.test(r.url()) && seen.push(r.url()));
    await login.goto('/wp-login.php', { waitUntil: 'networkidle' });
    await page.goto('/wp-admin/', { waitUntil: 'networkidle' });
    await page.goto(SETTINGS, { waitUntil: 'networkidle' });
    for (const p of [login, page]) {
        // The bundled files load: the browser has Nunito ready (a broken URL leaves it unloaded).
        expect(await p.evaluate(async () => { await document.fonts.ready; return [...document.fonts].some((f) => f.family.replace(/"/g, '') === 'Nunito' && f.status === 'loaded'); })).toBe(true);
    }
    await login.context().close();
    expect(seen).toEqual([]);
});

test('a11y: first-run notice', async () => {
    await page.goto('/wp-admin/');
    await expect(page.locator('.z-setup-notice')).toBeVisible();
    await expectAccessible(page, '.z-setup-notice');
});

test('free site: no site-care dashboard widget', async () => {
    await page.goto('/wp-admin/');
    await expect(page.locator('#wpbody-content')).toBeVisible();
    await expect(page.locator('#zavyn_site_care')).toHaveCount(0);
});

test('first-run notice shows on the dashboard and Dismiss hides it for good', async () => {
    await page.goto('/wp-admin/');
    const notice = page.locator('.notice', { hasText: 'Welcome to Zavyn.' });
    await expect(notice).toBeVisible();
    await expect(notice.getByRole('link', { name: 'Apply recommended hardening' })).toBeVisible();

    await notice.getByRole('link', { name: 'Dismiss' }).click();
    await page.goto('/wp-admin/');
    await expect(page.locator('.notice', { hasText: 'Welcome to Zavyn.' })).toHaveCount(0);
});

test('security settings save a toggle and keep it after reload', async () => {
    await page.goto(SECURITY);
    const before = await headersToggle().isChecked();

    await flipHeaders();
    expect(await headersToggle().isChecked()).toBe(!before);
    // The text after the switch says its state and changes with the click (not "Enabled" whatever the value).
    await expect(stateText()).toHaveText(before ? 'Off' : 'On');
    await saveSecurity();
    await expect(page.locator('#setting-error-settings_updated')).toContainText('Settings saved.');
    await page.goto(SECURITY);
    expect(await headersToggle().isChecked()).toBe(!before);

    await flipHeaders();
    await saveSecurity();
    await page.goto(SECURITY);
    expect(await headersToggle().isChecked()).toBe(before);
});

test('a11y: settings page on a free site, every tab (security, admin theme, content builder, licence box, export)', async () => {
    await page.goto(SETTINGS);
    expect(await expectAccessibleTabs(page, '#wpbody-content')).toEqual(['Security', 'Admin theme', 'Content builder', 'Licence and tools']);
});

test('free site: export works, import and handover apply are Pro', async () => {
    await page.goto(TOOLS);
    await expect(page.locator('.z-settings-transfer')).toContainText('Importing settings is a Zavyn Pro feature.');
    await expect(page.locator('input[type=file][name=zavyn_import]')).toHaveCount(0);
    await expect(page.locator('input[type=file][name=zavyn_handover]')).toHaveCount(0);

    const { file, json } = await downloadJson('Export settings');
    expect(file).toMatch(/^zavyn-settings-localhost-\d{4}-\d{2}-\d{2}\.json$/);
    expect(json.zavyn_export).toBe(1);
    expect(Object.keys(json.options)).toContain('zavyn_security');
    expect(JSON.stringify(json)).not.toContain('zavyn_license_key');
});

test('licence box activates a key against the stub store and never shows it', async () => {
    await page.goto(TOOLS);
    const box = page.locator('.z-license');
    await expect(box).toContainText('Enter your licence key');

    await box.locator('#zavyn-license-key').fill(PRO_KEY);
    await box.getByRole('button', { name: 'Activate' }).click();

    await expect(page.locator('.z-license-status')).toHaveText(/^Active\./);
    await expect(page.locator('#zavyn-license-key')).toHaveAttribute('placeholder', '••••MNOP');
    expect(await page.content()).not.toContain(PRO_KEY);
});

test('Pro: site-care dashboard widget shows hardening, licence, updates and recent activity', async () => {
    await page.goto('/wp-admin/');
    const widget = page.locator('#zavyn_site_care');
    await expect(widget).toBeVisible();
    await expect(widget.locator('h2')).toContainText('Site care');
    for (const heading of ['Hardening', 'Licence', 'WordPress updates', 'Recent activity']) {
        await expect(widget.locator('h3', { hasText: heading })).toBeVisible();
    }
    await expect(widget).toContainText('Login throttle: On');
    await expect(widget.locator('p').filter({ hasText: /^Active\./ })).toHaveCount(1); // the licence line
    await expect(widget).toContainText(/WordPress [0-9.]+ is (up to date|available)|WordPress has not checked for updates yet\./);
    await expect(widget.locator('.z-site-care li').last()).toBeVisible(); // the audit log has events by now
    await expectAccessible(page, '#zavyn_site_care');
});

test('a11y: settings page with Pro (licence box, import, handover apply, diagnostics download)', async () => {
    await page.goto(TOOLS);
    await expect(page.locator('.z-diagnostics')).toBeVisible();
    console.log('a11y tabs checked:', (await expectAccessibleTabs(page, '#wpbody-content')).join(', '));
});

test('Pro: settings import goes through the sanitizer', async () => {
    await page.goto(TOOLS);
    const { json } = await downloadJson('Export settings');
    json.options.zavyn_security.headers = 0;
    json.options.zavyn_security.audit_max = 9999;

    await uploadJson('zavyn_import', 'Import settings', json);
    await expect(page.locator('.z-settings-transfer .notice-success')).toHaveText('Settings imported.');
    await expect(headersToggle()).not.toBeChecked();
    await expect(page.locator('input[name="zavyn_security[audit_max]"]')).toHaveValue('200'); // Pro maximum

    json.options.zavyn_security.headers = 1;
    json.options.zavyn_security.audit_max = 50;
    await uploadJson('zavyn_import', 'Import settings', json);
    await expect(headersToggle()).toBeChecked();
});

test('Pro: a file that is not an export is refused', async () => {
    await page.goto(TOOLS);
    await uploadJson('zavyn_import', 'Import settings', { hello: 'world' });
    await expect(page.locator('.z-settings-transfer .notice-error')).toHaveText('The file is not a valid settings export.');
});

test('Pro: handover profile exports and applies branding and hardening', async () => {
    await page.goto(TOOLS);
    const { json } = await downloadJson('Export handover profile');
    expect(json.profile).toBe('handover');
    expect(Object.keys(json.options).sort()).toEqual(['zavyn_admin_theme', 'zavyn_security']);

    json.options.zavyn_admin_theme = { ...json.options.zavyn_admin_theme, default_admin_footer: 'Built by Playwright Agency<script>alert(1)</script>' };
    json.options.zavyn_security = { ...json.options.zavyn_security, headers: 0 };
    await uploadJson('zavyn_handover', 'Apply handover profile', json);

    await expect(page.locator('.z-handover .notice-success')).toHaveText('Handover profile applied.');
    await expect(page.locator('#footer-left')).toContainText('Built by Playwright Agency');
    expect(await page.locator('#footer-left').innerHTML()).not.toContain('<script');
    await expect(headersToggle()).toBeChecked(); // the recommended hardening is applied on top of the profile
});

test('Agency: save the current settings to the library, apply the saved profile, delete it', async () => {
    await page.goto(TOOLS);
    const library = page.locator('.z-handover');
    await expect(library).toContainText('No saved profiles yet.');
    await library.locator('#zavyn-library-name').fill('Client <b>A</b>');
    await library.getByRole('button', { name: 'Save to library' }).click();
    await expect(library.locator('.notice-success')).toHaveText('Profile saved.');
    await expect(library.locator('.z-handover-library tbody tr')).toHaveCount(1);
    await expect(library.locator('.z-handover-library td').first()).toHaveText('Client A');
    await expectAccessible(page, '.z-handover');

    await library.getByRole('button', { name: 'Apply Client A' }).click();
    await expect(library.locator('.notice-success')).toHaveText('Saved profile applied.');
    await page.goto('/wp-admin/admin.php?page=zavyn-audit');
    await expect(page.locator('.z-audit tbody tr').first()).toContainText('profile=Client A');

    // Round trip: the downloaded file is a normal handover profile, applied through Apply handover profile.
    await page.goto(TOOLS);
    const [download] = await Promise.all([page.waitForEvent('download'), library.getByRole('button', { name: 'Download Client A' }).click()]);
    expect(download.suggestedFilename()).toMatch(/^zavyn-handover-client-a-localhost-\d{4}-\d{2}-\d{2}\.json$/);
    const chunks = [];
    for await (const chunk of await download.createReadStream()) chunks.push(chunk);
    const json = JSON.parse(Buffer.concat(chunks).toString('utf8'));
    expect(json.profile).toBe('handover');
    json.options.zavyn_admin_theme = { ...json.options.zavyn_admin_theme, default_admin_footer: 'From the saved library' };
    await uploadJson('zavyn_handover', 'Apply handover profile', json);
    await expect(page.locator('.z-handover .notice-success').first()).toHaveText('Handover profile applied.');
    await expect(page.locator('#footer-left')).toContainText('From the saved library');

    await page.goto(TOOLS); // drop the apply notice from the URL
    await library.getByRole('button', { name: 'Delete Client A' }).click();
    await expect(library.locator('.notice-success')).toHaveText('Profile deleted.');
    await expect(library).toContainText('No saved profiles yet.');
});

test('audit log page lists events, including the handover', async () => {
    await page.goto(SECURITY);
    await page.getByRole('link', { name: 'View the audit log' }).click();
    await expect(page.locator('h1')).toHaveText('Audit log');
    await expect(page.locator('.z-audit table tbody tr').first()).toBeVisible();
    await expect(page.locator('.z-audit')).toContainText('Handover profile applied');
    await expect(page.locator('.z-audit')).toContainText('Login');
});

test('a11y: audit log page', async () => {
    await page.goto('/wp-admin/admin.php?page=zavyn-audit');
    await expectAccessible(page, '#wpbody-content');
});

test('a11y: Content Builder with the layout library in the editor (Pro)', async () => {
    await page.goto('/wp-admin/edit.php?post_type=page&s=Layout+library');
    await page.locator('a.row-title', { hasText: 'Layout library' }).first().click();
    const field = page.locator('.acf-field-flexible-content').first();
    await expect(field.locator('.layout[data-layout="content__cta"]').first()).toBeAttached();
    await expectAccessible(page, '.acf-field-flexible-content');
    await field.locator('a[data-name="add-layout"]').last().click(); // the Add block menu with the library layouts
    await expect(page.locator('.acf-fc-popup a[data-layout="content__faq"]')).toBeVisible();
    await expectAccessible(page, '.acf-fc-popup');
});

test('Content Builder on the site: base styles load and a FAQ answer opens on click', async () => {
    await page.goto('/?pagename=layout-library');
    await expect(page.locator('link#zavyn-content-builder-css')).toBeAttached();
    const answer = page.locator('.l-faq .l-accordion__panel', { hasText: 'Smoke answer.' });
    await expect(answer).toBeHidden();
    expect((await page.locator('.l-faq input[type=checkbox]').first().boundingBox())?.width ?? 0).toBeLessThanOrEqual(1); // no bare checkbox (visually hidden)
    await page.locator('.l-faq label', { hasText: 'Smoke question?' }).click();
    await expect(answer).toBeVisible();
    await page.locator('.l-faq label', { hasText: 'Smoke question?' }).click();
    await expect(answer).toBeHidden();
});

test('licence box deactivates and Pro features close again', async () => {
    await page.goto(TOOLS);
    await page.locator('.z-license').getByRole('button', { name: 'Deactivate' }).click();
    await expect(page.locator('.z-license-status')).not.toHaveText(/^Active\./);
    await expect(page.locator('.z-license').getByRole('button', { name: 'Deactivate' })).toHaveCount(0);
    await expect(page.locator('input[type=file][name=zavyn_import]')).toHaveCount(0);
});
