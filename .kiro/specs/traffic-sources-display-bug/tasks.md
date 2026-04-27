# Implementation Plan

- [x] 1. Write bug condition exploration test
  - **Property 1: Bug Condition** - Hardcoded Bucket Discards Real Sources
  - **CRITICAL**: This test MUST FAIL on unfixed code — failure confirms the bug exists
  - **DO NOT attempt to fix the test or the code when it fails**
  - **NOTE**: This test encodes the expected behavior — it will validate the fix when it passes after implementation
  - **GOAL**: Surface counterexamples that demonstrate all-zero Chart data despite non-empty input
  - **Scoped PBT Approach**: Scope the property to concrete failing cases — rows whose `sessionSource` / `sessionMedium` do not contain "linkedin", "newsletter", or medium "email"
  - Mock `Chart` constructor to capture the `data` argument passed to it
  - Call `renderTrafficSources(body, tsEl, data)` with each of the following inputs and assert the Chart receives non-zero data values:
    - `[{ sessionSource: '(direct)', sessionMedium: '(none)', sessions: '500' }]` — assert Chart data contains 500
    - `[{ sessionSource: 'google', sessionMedium: 'organic', sessions: '300' }]` — assert Chart data contains 300
    - `[{ sessionSource: 'chatgpt.com', sessionMedium: 'referral', sessions: '120' }]` — assert Chart data contains 120
    - Mixed: multiple rows of varied non-matching sources — assert `sum(Chart.data.datasets[0].data)` equals sum of all `sessions` values
  - Run test on UNFIXED code
  - **EXPECTED OUTCOME**: Test FAILS — Chart is constructed with all-zero data values even though input is non-empty (confirms hardcoded bucket matching discards all rows)
  - Document counterexamples found (e.g. "renderTrafficSources with (direct)/(none)/500 sessions → Chart data is [0,0,0]")
  - Mark task complete when test is written, run, and failure is documented
  - _Requirements: 1.1, 1.2_

- [x] 2. Write preservation property tests (BEFORE implementing fix)
  - **Property 2: Preservation** - Empty State, Error Handling, and Storage Behavior
  - **IMPORTANT**: Follow observation-first methodology — observe behavior on UNFIXED code first
  - Observe: `renderTrafficSources(body, tsEl, { data: [] })` renders "No traffic source data available." on unfixed code
  - Observe: fetch error handler sets `widgetStates['highlights-traffic-sources']` to `'error'` and renders error message on unfixed code
  - Observe: successful fetch stores raw response in `widgetData['highlights-traffic-sources']` and sets `widgetStates` to `'loaded'`
  - Observe: `startDate` / `endDate` are appended to the `/traffic-sources` fetch URL
  - Write property-based tests capturing these observed behaviors:
    - For all empty `data` arrays (varying `tsEl` / `body` states): assert "No traffic source data available." is always rendered
    - For all error responses: assert `widgetStates['highlights-traffic-sources']` is set to `'error'`
    - For all successful responses: assert `widgetData['highlights-traffic-sources']` equals the raw API response and state is `'loaded'`
    - For all date range values: assert both `startDate` and `endDate` appear in the constructed fetch URL
  - Verify all tests PASS on UNFIXED code
  - **EXPECTED OUTCOME**: Tests PASS — confirms baseline behavior to preserve
  - Mark task complete when tests are written, run, and passing on unfixed code
  - _Requirements: 3.1, 3.2, 3.3, 3.4_

- [x] 3. Fix hardcoded bucket logic in renderTrafficSources() and computeInsights()

  - [x] 3.1 Implement the fix in renderTrafficSources()
    - In `admin/js/dashsneak-dashboard.js`, locate `renderTrafficSources()`
    - Remove the hardcoded `var buckets = { Newsletter: 0, LinkedIn: 0, Email: 0 }` block and its `forEach` loop
    - Replace with dynamic label/count generation:
      ```js
      var labels = [];
      var counts = [];
      data.data.forEach(function(r) {
          var src = r.sessionSource || '(direct)';
          var med = r.sessionMedium || '(none)';
          labels.push(src + ' / ' + med);
          counts.push(parseInt(r.sessions, 10) || 0);
      });
      ```
    - Update the `Chart` constructor call to use `labels` and `counts` instead of `Object.keys(buckets)` / `Object.values(buckets)`
    - _Bug_Condition: isBugCondition(data) — all rows have sessionSource/sessionMedium values that do not match "linkedin", "newsletter", or medium "email"_
    - _Expected_Behavior: Chart is constructed with labels derived from actual sessionSource/sessionMedium values; sum(Chart.data.datasets[0].data) equals sum(row.sessions for row in data)_
    - _Preservation: empty-state message, error handling, widgetData/widgetStates storage, date-range params, CSV export are all unaffected_
    - _Requirements: 2.1, 2.2, 3.1, 3.2, 3.3, 3.4_

  - [x] 3.2 Implement the fix in computeInsights()
    - In `admin/js/dashsneak-dashboard.js`, locate `computeInsights()`
    - Remove the hardcoded `var channels = { Newsletter: 0, LinkedIn: 0, Email: 0 }` block and its `forEach` loop
    - Replace with dynamic `channelMap` aggregation:
      ```js
      var channelMap = {};
      if (widgetData['highlights-traffic-sources'] && widgetData['highlights-traffic-sources'].data) {
          widgetData['highlights-traffic-sources'].data.forEach(function(r) {
              var key = (r.sessionSource || '(direct)') + ' / ' + (r.sessionMedium || '(none)');
              channelMap[key] = (channelMap[key] || 0) + (parseInt(r.sessions, 10) || 0);
          });
      }
      var topChannels = Object.keys(channelMap).map(function(k) { return { label: k, count: channelMap[k] }; });
      ```
    - _Bug_Condition: same as 3.1 — hardcoded bucket matching in computeInsights() also discards all non-matching rows_
    - _Expected_Behavior: topChannels contains entries with labels and non-zero counts derived from actual traffic source data_
    - _Preservation: topAssets and topFormats computation in computeInsights() is unaffected; Strategic Insight Summary still renders_
    - _Requirements: 2.1, 2.2, 3.3_

  - [x] 3.3 Verify bug condition exploration test now passes
    - **Property 1: Expected Behavior** - Dynamic Source Rendering
    - **IMPORTANT**: Re-run the SAME test from task 1 — do NOT write a new test
    - The test from task 1 encodes the expected behavior (Chart data matches actual session counts)
    - Run bug condition exploration test from step 1 against the FIXED code
    - **EXPECTED OUTCOME**: Test PASSES — confirms the fix correctly renders all source/medium rows with their actual session counts
    - _Requirements: 2.1, 2.2_

  - [x] 3.4 Verify preservation tests still pass
    - **Property 2: Preservation** - Empty State and Error Handling
    - **IMPORTANT**: Re-run the SAME tests from task 2 — do NOT write new tests
    - Run preservation property tests from step 2 against the FIXED code
    - **EXPECTED OUTCOME**: Tests PASS — confirms no regressions in empty-state, error handling, storage, date-range, or CSV export behavior
    - Confirm all tests still pass after fix (no regressions)

- [x] 4. Checkpoint — Ensure all tests pass
  - Run the full test suite and confirm all tests pass
  - Verify the bug condition exploration test (task 1) now passes after the fix
  - Verify all preservation tests (task 2) still pass
  - Ask the user if any questions arise
