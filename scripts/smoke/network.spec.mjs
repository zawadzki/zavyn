// Network admin screens in a real browser, run by scripts/smoke.sh after checks-multisite.php has turned the site
// into a network with Zavyn network-activated.
import { test, expect } from '@playwright/test';
import { expectAccessible } from './a11y.mjs';

test('a11y: Network Admin → Settings → Handover profile', async ({ browser }) => {
    const page = await (await browser.newContext()).newPage();
    await page.goto('/wp-login.php');
    const r = await page.request.post('/wp-login.php', { form: { log: 'admin', pwd: 'password', testcookie: '1', 'wp-submit': 'Log In' } });
    expect(r.ok()).toBeTruthy();

    await page.goto('/wp-admin/network/settings.php?page=zavyn-network-handover');
    await expect(page.locator('input[type=file][name=zavyn_handover]')).toBeVisible();
    await expectAccessible(page, '#wpbody-content');
});
