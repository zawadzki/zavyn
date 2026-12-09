// Customer walkthrough on the demo site (scripts/demo.sh, port 8891). Run by scripts/walkthrough.sh, one phase at a time.
import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: '.',
    testMatch: ['walkthrough.spec.mjs'],
    outputDir: './.playwright',
    workers: 1,
    retries: 0,
    timeout: 600_000,
    reporter: 'line',
    use: {
        baseURL: 'http://localhost:8891',
        headless: true,
        viewport: { width: 1440, height: 900 },
        actionTimeout: 15_000,
        navigationTimeout: 30_000,
    },
});
