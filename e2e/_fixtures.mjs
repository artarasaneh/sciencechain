import { test as base, expect } from '@playwright/test';

// Fail-fast page fixture: if the page under test 500s, or a JS/CSS bundle
// asset 404s, abort the test immediately instead of grinding through
// unrelated waits until the normal per-test timeout. This is what
// e2e/*.spec.mjs should import `test`/`expect` from instead of
// '@playwright/test' directly — see TEST-SUITE-PERFORMANCE.md.
export const test = base.extend({
    page: async ({ page }, use) => {
        let tripFailFast = null;
        const failFast = new Promise((_resolve, reject) => {
            tripFailFast = (err) => reject(err);
        });

        page.on('response', (response) => {
            if (!tripFailFast) return; // already tripped once, or test finished
            const status = response.status();
            const url = response.url();

            if (status >= 500) {
                const trip = tripFailFast;
                tripFailFast = null;
                trip(new Error(`Fail-fast: ${status} response from ${url}`));
                return;
            }

            if (status === 404) {
                let pathname;
                try {
                    pathname = new URL(url).pathname;
                } catch {
                    pathname = url;
                }
                if (/\.(js|css)$/i.test(pathname)) {
                    const trip = tripFailFast;
                    tripFailFast = null;
                    trip(new Error(`Fail-fast: 404 on bundle asset ${url}`));
                }
            }
        });

        // Race the test body against the fail-fast trip so a 500/404 aborts
        // the test within the next tick, not after its own eventual timeout.
        await Promise.race([use(page), failFast]);
        tripFailFast = null;
    },
});

export { expect };
