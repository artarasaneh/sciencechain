# Test-suite performance rescue

Test/config files only — no application code changed.

## 1. Diagnosis (before any change)

Ran 4 representative spec files individually with `--reporter=list` under the
*old* config (60s global timeout, no expect timeout, no fail-fast):

| File | Tests | Time | Top finding |
|---|---|---|---|
| `structure-picker.spec.mjs` | 5 | 16.4s | 2 pre-existing failures (see §6) |
| `admin-menu-manager.spec.mjs` | 5 | 24.3s | Healthy baseline — ~4.9s/test, mostly `php artisan tinker` bootstrap (~0.34s/call × 178 call-sites suite-wide ≈ 60s total) |
| `account-and-seller-theme.spec.mjs` | 8 | **1.5m** | Test 4 alone burned ~60s on `page.waitForNavigation()` — the click it paired with fires an AJAX submit, not a full navigation, so the wait ran to its full timeout every time |
| `aggregator-legacy-botble-import.spec.mjs` | — | **2.0h × 2** in the original marathon run | See below — root-caused separately since re-running it blind would repeat the multi-hour hang |

**Top time sinks identified, with numbers:**

1. **`page.waitForNavigation()` races (36 call-sites across 12 files).** Not
   in scope for this task (task 3 only covers `waitForTimeout`), but flagged
   here since it's the single biggest *design* risk for exactly the
   "global timeout waits on elements that never appear" failure mode the
   audit asked about — confirmed reproducing in
   `account-and-seller-theme.spec.mjs` test 4.
2. **104 unconditional `waitForTimeout` calls, 6 files, ~43 seconds of pure
   sleep if every call fires once.** This is real but *not* the dominant
   cost (43s vs. the reported 9.9h full-suite runtime) — it matters for
   flakiness and for shaving the easy, obvious fat, not for the multi-hour
   problem.
3. **The actual multi-hour hangs (`aggregator-legacy-botble-import.spec.mjs`
   tests 1 and 6, each logged at "2.0h" in the marathon run) were
   investigated directly**: ran the underlying
   `php artisan aggregator:import-legacy-botble-catalog` command standalone,
   outside Playwright, with process monitoring. It completed in **~90
   seconds**, processed all 2127 products, verified 2028 images with **0
   broken** and 0 hangs. `lsof` during the run showed the expected handful
   of concurrent HTTPS connections (`Http::pool`), all resolving normally.
   **Conclusion: the command itself is not inherently slow or hanging.**
   The 2-hour figures in the original marathon run are best explained by
   resource contention after ~10 hours of continuous Chromium + PHP
   execution in the same run (see §5) — not a bug in this specific test.
4. Per-test `php artisan tinker`/`artisan` bootstrap cost (~0.34s per call,
   178 call-sites suite-wide) is a real, structural ~60s of the runtime but
   is inherent to how these tests seed/read state — out of scope to remove
   without redesigning fixtures.

## 2. Config: global timeout 15s, expect timeout 5s

`playwright.config.mjs`: `timeout: 15000`, `expect: { timeout: 5000 }`
(was `timeout: 60000`, no `expect.timeout` — defaulted to 5000 already, so
only the global timeout actually tightened).

**Tests that already opt out with their own longer `test.setTimeout(...)`
(left untouched, not silently raised — these were already there):**

| File | Line | Timeout | Why (from the test's own context) |
|---|---|---|---|
| `aggregator-primary-store-phase04.spec.mjs` | 288 | 120s | queued-job CSV import test, polls a background job to completion |
| `aggregator-legacy-botble-import.spec.mjs` | 89 | 240s | runs the real `aggregator:import-legacy-botble-catalog` artisan command (2127 rows + image verification) |
| `aggregator-legacy-botble-import.spec.mjs` | 197 | 240s | same command, idempotency re-run |
| `aggregator-legacy-botble-import.spec.mjs` | 225 | 240s | same command, missing-image scenario |
| `aggregator-legacy-botble-import.spec.mjs` | 277 | 180s | same command family, lighter scenario |

No other test file has its own override — every other test in the suite is
now held to the 15s/5s defaults. Section 6 lists what that exposed.

## 3. `waitForTimeout` → condition-based waits

104 calls across 6 files, all builder/Alpine-UI specs. Replaced with
`expect(locator).toBeVisible()/toHaveClass()/toHaveValue()/toHaveCSS()/
toHaveAttribute()/toHaveCount()`, `expect.poll(...)`, or
`page.waitForFunction(...)` polling the actual Alpine reactive state —
whichever was the real signal the following code depended on. Full
before/after diff is in the commit; file-level tally:

| File | Before | After | Notes |
|---|---|---|---|
| `e2e/builder-audit-verification.spec.mjs` | 37 | 0 | 13/13 tests still pass; file runs in 17-19s (was 25-26s) |
| `e2e/structure-picker.spec.mjs` | 20 | 0 | Same 2 pre-existing failures reproduce (§6), now in 4.7s (was 16.4s) |
| `e2e/resize-test.spec.mjs` | 19 | **3 (kept, documented)** | See below |
| `e2e/empty-column-context-menu.spec.mjs` | 16 | 0 | Same 3 pre-existing failures reproduce (§6) |
| `e2e/public-render-flex.spec.mjs` | 7 | 0 | 6.8s → 2.9s |
| `e2e/fix-width-gap-resize.spec.mjs` | 5 | 0 | all 5 pass, 3.3s total |

**One genuine exception, kept as a fixed wait and documented in the code**
(`e2e/resize-test.spec.mjs`, `dragHandle()`): the interact.js pointer-drag
simulation is paced with small real-time waits between `pointerdown`/
`pointermove`×10/`pointerup` events. This was tried as
`requestAnimationFrame`-based pacing first (a real browser signal, not a
guessed duration) — it hung indefinitely waiting for a width change that
never came, because interact.js's gesture recognition depends on actual
elapsed wall-clock time between events, not frame ticks. There is no
app-observable condition to wait for mid-gesture; the delay *is* the thing
being simulated. Reverted to `page.waitForTimeout(100/100/30×10)`, with a
comment explaining why.

Also fixed one real bug found while rewriting (not a timing issue, a
locator-drift bug): two tests used `page.locator('.pb-container-wrapper').last()`
to reference a newly-created container, then re-used that *same lazy
locator* after a preset added children — since children are also
`.pb-container-wrapper` elements, `.last()` silently started resolving to
the last **child** instead of the parent. Fixed by anchoring on the new
container's `data-container-id` instead of a positional locator.

## 4. Fail-fast on page-load errors

Added `e2e/_fixtures.mjs` — a `test`/`expect` re-export that wraps the
`page` fixture with a `response` listener racing the test body via
`Promise.race`. If any response is a `5xx`, or a `404` on a `.js`/`.css`
asset, the test fails **immediately** (verified: ~450-500ms, via a
synthetic test with `page.route()`-mocked 500 and 404-bundle responses —
both aborted correctly; a normal HTML 404 on an unrelated route correctly
does *not* trip it). All 24 `e2e/*.spec.mjs` files now import
`test`/`expect` from `./_fixtures.mjs` instead of `@playwright/test`
directly (mechanical import-line swap, verified no other file still
imports the old way).

## 5. Dev-server death — investigation (documented, not implemented)

Confirmed in this session: `php artisan serve` is Laravel's wrapper around
PHP's **built-in development server** (`php -S`, explicitly documented by
PHP as unsuitable for production/sustained load), single-worker by default.

- `.env` already sets `PHP_CLI_SERVER_WORKERS=4`, and the `pcntl` extension
  needed for that is installed — but the currently-running server shows no
  forked worker children (`pgrep -P <pid>` empty), so it's unclear whether
  the multi-worker mode is actually active for however this project
  normally starts it. Worth confirming separately.
- RSS memory was sampled every 5s (40 samples, ~200s) while running a real
  batch of 5 spec files. It stayed flat at **43-45 MB**, no growth trend
  visible at this timescale. This does **not** rule out a slow leak over
  the full ~10-hour marathon — it only rules out a dramatic per-request
  leak.
- File descriptor limit on this machine is very high (`ulimit -n` =
  1,048,576) and the server currently holds ~61 open FDs — FD exhaustion is
  an unlikely culprit here, though may differ in a real deployment
  environment with lower default limits.
- The single-worker (or under-utilized multi-worker) nature means **one
  slow/hanging request can block the entire server** for its duration —
  this is a more likely explanation for cascading timeouts across
  *unrelated* tests during the marathon run than a memory leak: once one
  request stalls, everything else queued behind it on the same worker
  stalls too, and Playwright's own default 60s timeout (at the time) gave
  each stuck request a very long time to compound the backlog.
- There is no health-check or auto-restart for `php artisan serve` — once
  it dies or wedges, every subsequent test fails with connection-refused
  until a human restarts it, which is exactly what happened at the tail of
  the original marathon run.

**Proposed alternatives (not implemented — config/infra decisions, not
mine to make unilaterally):**

1. **Confirm and fix `PHP_CLI_SERVER_WORKERS`** actually taking effect
   (env loading order, or whether the project's normal start command reads
   `.env` at all) — cheapest fix, already half-configured.
2. **Restart the server between spec files via `globalSetup`/`globalTeardown`**
   (or a small wrapper script) — bounds any single spec's damage to that
   spec, and guarantees a clean process for the next file regardless of
   what happened before.
3. **One server per worker**, keyed by `process.env.TEST_WORKER_INDEX`, if
   the suite ever moves off `--workers=1` — avoids shared-state and
   single-point-of-failure entirely, at the cost of running N separate
   PHP processes.
4. **A supervising watchdog** (even a simple shell loop that curls the
   server every few seconds and restarts it on failure) around the whole
   suite run, so a mid-run death doesn't take out every remaining test.
5. Longer-term: run the suite against `php-fpm` + nginx/Caddy (or Octane)
   instead of `php artisan serve` for anything beyond quick local iteration
   — the built-in server was never meant for this kind of sustained load.

## 6. Full suite run

See commit for the actual run output. Tests failing **only** because the
new strict timeouts exposed pre-existing brokenness (verified: same
pass/fail signature reproduced before *and* after this session's changes,
just faster) — **not fixed in this session**:

- `e2e/structure-picker.spec.mjs` — Test 1, Test 5 (child structure pickers
  expected to show after a preset creates children; code intentionally sets
  `structurePickerDismissed = true` on preset-created children, so 0 show
  instead of the expected 3/2). Confirmed pre-dating all recent builder
  work via `git show <old-commit>:public/js/builder.js` diff.
- `e2e/empty-column-context-menu.spec.mjs` — Test 1 (same
  `structurePickerDismissed` root cause manifesting as a wrong border
  class), Test 3 (right-click is intercepted by an already-open context
  menu's own subtree — a real interaction bug, unrelated to timing), Test 4
  (paste doesn't add a container — likely downstream of the same context
  menu state issue as Test 3).

Both files reproduce the *identical* pass/fail signature before and after
this session's edits (verified via a baseline run captured before touching
either file) — confirming these are pre-existing application/test-logic
bugs, not regressions introduced by the timing rewrite, and not newly
"broken" by the strict timeout (Test 3's failure mode changed from a 60s
hang to a ~15s fail, but the failure itself is the same).
