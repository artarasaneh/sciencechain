import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './e2e',
    // Global per-test timeout. A test that legitimately needs more than this
    // must opt in explicitly via its own test.setTimeout(...) — see
    // TEST-SUITE-PERFORMANCE.md for the current list of tests that do.
    timeout: 15000,
    expect: {
        // Auto-retrying expect(...) assertion timeout (separate from the
        // overall per-test timeout above).
        timeout: 5000,
    },
    use: {
        baseURL: 'http://127.0.0.1:8000',
        headless: true,
        viewport: { width: 1400, height: 900 },
    },
});
