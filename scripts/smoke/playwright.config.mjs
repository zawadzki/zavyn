// Playwright admin smoke test, run by scripts/smoke.sh after the WP-CLI checks against the wp-env site.
// Run alone (site up with scripts/smoke.sh --keep): npx playwright test -c scripts/smoke/playwright.config.mjs
import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: '.',
    testMatch: ['admin.spec.mjs', 'network.spec.mjs'], // smoke.sh runs network.spec.mjs after the multisite checks
    outputDir: './.playwright', // traces and screenshots of failures
    workers: 1,
    retries: 0,
    timeout: 60_000,
    reporter: 'line',
    use: {
        baseURL: 'http://localhost:8890',
        headless: true,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
});
