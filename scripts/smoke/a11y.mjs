// Accessibility assertion for the Playwright smoke tests: no serious or critical axe-core violations inside the
// Zavyn markup of a screen. WordPress core's TinyMCE editor (toolbar buttons, the editor iframe) is excluded: its
// violations are WordPress's, not Zavyn's. Moderate and minor findings are recorded in dev/tasks.md (T-38).
import { expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

/**
 * @param {import('@playwright/test').Page} page a page from browser.newContext() (axe needs one)
 * @param {string} scope CSS selector of the Zavyn markup to check
 */
export async function expectAccessible(page, scope) {
    const result = await new AxeBuilder({ page }).include(scope).exclude('.mce-tinymce').exclude('iframe').analyze();
    const blocking = result.violations
        .filter((v) => v.impact === 'serious' || v.impact === 'critical')
        .map((v) => `${v.impact} ${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`);
    expect(blocking, `axe violations in ${scope} on ${page.url()}`).toEqual([]);
}
