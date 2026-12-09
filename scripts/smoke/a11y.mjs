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
        .map((v) => `${v.impact} ${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')} (first: ${v.nodes[0]?.failureSummary ?? ''})`);
    for (const v of result.violations.filter((v) => v.impact !== 'serious' && v.impact !== 'critical')) {
        console.log(`axe ${v.impact} ${v.id} on ${page.url()}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`); // for the task note
    }
    expect(blocking, `axe violations in ${scope} on ${page.url()}`).toEqual([]);
}

/**
 * Runs expectAccessible on each tab of a Zavyn tabbed screen: axe skips hidden panels, so every tab is opened first.
 * Returns the tab names it checked.
 * @param {import('@playwright/test').Page} page
 * @param {string} scope
 */
export async function expectAccessibleTabs(page, scope) {
    const tabs = page.locator(".z-tabs [role='tab']");
    const names = [];
    for (let i = 0; i < (await tabs.count()); i++) {
        const tab = tabs.nth(i);
        names.push((await tab.innerText()).trim());
        await tab.click();
        await expect(tab).toHaveAttribute('aria-selected', 'true');
        await expectAccessible(page, scope);
    }
    await tabs.first().click(); // the screen remembers the open tab; leave it as later tests expect
    return names;
}
