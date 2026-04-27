# Traffic Sources Display Bug — Bugfix Design

## Overview

The Traffic Sources widget in the DashSneak analytics dashboard renders an empty bar chart despite the REST API returning valid session data. The root cause is that `renderTrafficSources()` in `admin/js/dashsneak-dashboard.js` hardcodes three buckets — Newsletter, LinkedIn, and Email — and only increments them when `sessionSource` or `sessionMedium` matches those specific strings. Real API responses contain sources like `(direct)`, `google`, `chatgpt.com`, and `m.facebook.com`, none of which match, so every bucket stays at zero.

The fix replaces the hardcoded bucket logic with dynamic rendering: iterate over the actual API rows and render each `sessionSource` / `sessionMedium` combination directly as a chart label, using the `sessions` value as-is.

The same hardcoded bucket logic is duplicated in `computeInsights()` for the Strategic Insight Summary widget's "Top Channels" section and must be fixed there as well.

## Glossary

- **Bug_Condition (C)**: The condition that triggers the bug — `renderTrafficSources()` receives a non-empty `data` array whose `sessionSource` / `sessionMedium` values do not match the hardcoded buckets (LinkedIn / Newsletter / Email), causing all bucket totals to remain zero.
- **Property (P)**: The desired behavior — every row in `data` contributes its `sessions` count to a visible chart label derived from the actual `sessionSource` and `sessionMedium` values.
- **Preservation**: Existing behaviors that must remain unchanged: the empty-state message, error handling, `widgetData` / `widgetStates` storage, date-range parameter passing, and CSV export output.
- **`renderTrafficSources(body, tsEl, data)`**: The function in `admin/js/dashsneak-dashboard.js` responsible for rendering the traffic sources bar chart.
- **`computeInsights()`**: The function in `admin/js/dashsneak-dashboard.js` that aggregates traffic source data into "Top Channels" for the Strategic Insight Summary widget — contains the same hardcoded bucket logic.
- **`sessionSource`**: GA4 field identifying the traffic source (e.g. `google`, `(direct)`, `chatgpt.com`).
- **`sessionMedium`**: GA4 field identifying the traffic medium (e.g. `organic`, `referral`, `(none)`).
- **`sessions`**: GA4 field with the integer session count for a given source/medium row.

## Bug Details

### Bug Condition

The bug manifests when `renderTrafficSources()` receives a `data` array containing rows whose `sessionSource` and `sessionMedium` values do not match `"linkedin"`, `"newsletter"`, or `"email"`. The function iterates over the rows but never increments any bucket, so the rendered chart shows three bars all at zero.

**Formal Specification:**
```
FUNCTION isBugCondition(data)
  INPUT: data — array of { sessionSource, sessionMedium, sessions } objects
  OUTPUT: boolean

  IF data IS empty THEN RETURN false   // empty-state path, not the bug

  FOR EACH row IN data DO
    src := LOWERCASE(row.sessionSource)
    med := LOWERCASE(row.sessionMedium)
    IF src CONTAINS "linkedin"    THEN RETURN false  // at least one row matches
    IF src CONTAINS "newsletter"  THEN RETURN false
    IF med = "email"              THEN RETURN false
  END FOR

  RETURN true   // all rows were silently discarded → bug condition holds
END FUNCTION
```

### Examples

- **`(direct)` / `(none)`** — 1,200 sessions: expected bar labelled "(direct) / (none)" with height 1200; actual: all buckets stay at 0, bar chart appears empty.
- **`google` / `organic`** — 850 sessions: expected bar labelled "google / organic" with height 850; actual: silently discarded.
- **`chatgpt.com` / `referral`** — 310 sessions: expected bar labelled "chatgpt.com / referral" with height 310; actual: silently discarded.
- **`m.facebook.com` / `referral`** — 95 sessions: expected bar labelled "m.facebook.com / referral" with height 95; actual: silently discarded.
- **Empty `data` array** — not the bug; the "No traffic source data available." message should continue to display.

## Expected Behavior

### Preservation Requirements

**Unchanged Behaviors:**
- When `data` is empty, the widget SHALL continue to display "No traffic source data available."
- When the API request fails, the widget SHALL continue to display the error message "Unable to load highlights data."
- The fetched response SHALL continue to be stored in `widgetData['highlights-traffic-sources']` and `widgetStates['highlights-traffic-sources']` SHALL continue to be set to `'loaded'`, so the Strategic Insight Summary widget can consume it.
- The `startDate` and `endDate` parameters SHALL continue to be appended to the `/traffic-sources` request when the date range filter is applied.
- The CSV export SHALL continue to output raw `sessionSource`, `sessionMedium`, and `sessions` columns for traffic sources (this path reads directly from `widgetData` and is unaffected by the rendering change).

**Scope:**
All inputs that do NOT involve the hardcoded bucket matching path should be completely unaffected by this fix. This includes:
- Mouse interactions with other widgets
- All other widget fetch/render flows
- The date range toolbar and export button state management
- The sidebar visibility toggle

## Hypothesized Root Cause

Based on code inspection of `renderTrafficSources()` (lines ~340–370 of `admin/js/dashsneak-dashboard.js`):

1. **Hardcoded bucket keys**: The function initialises `var buckets = { Newsletter: 0, LinkedIn: 0, Email: 0 }` and only increments a bucket when `sessionSource` contains `"linkedin"` or `"newsletter"`, or `sessionMedium` equals `"email"`. Real GA4 data never matches these strings, so all buckets remain zero.

2. **Duplicate logic in `computeInsights()`**: The same three-bucket pattern is repeated in `computeInsights()` for the "Top Channels" section of the Strategic Insight Summary widget, meaning that widget also shows zeroed channel data.

3. **No fallback / catch-all bucket**: There is no `Other` or dynamic bucket to capture unrecognised sources, so sessions are silently dropped rather than surfaced.

4. **Chart still renders**: Because `buckets` is always a valid object (just with zero values), no error is thrown and no empty-state guard is triggered — the chart renders with three zero-height bars, making the bug invisible without inspecting the data.

## Correctness Properties

Property 1: Bug Condition — Dynamic Source Rendering

_For any_ `data` array where the bug condition holds (all rows have `sessionSource` / `sessionMedium` values that do not match the hardcoded buckets), the fixed `renderTrafficSources` function SHALL render a bar chart whose labels and bar heights are derived directly from the actual `sessionSource` / `sessionMedium` values and `sessions` counts in the API response, so that no valid sessions are silently discarded and at least one non-zero bar is visible.

**Validates: Requirements 2.1, 2.2**

Property 2: Preservation — Empty State and Error Handling

_For any_ input where the bug condition does NOT hold — specifically when `data` is empty or the API returns an error — the fixed function SHALL produce the same result as the original function, preserving the "No traffic source data available." empty-state message and the error display behaviour.

**Validates: Requirements 3.1, 3.2, 3.3, 3.4**

## Fix Implementation

### Changes Required

**File**: `admin/js/dashsneak-dashboard.js`

#### Change 1 — `renderTrafficSources()`: replace hardcoded buckets with dynamic labels

**Current code (to remove):**
```js
var buckets = { Newsletter: 0, LinkedIn: 0, Email: 0 };
data.data.forEach(function(r) {
    var src = (r.sessionSource || '').toLowerCase();
    var med = (r.sessionMedium || '').toLowerCase();
    var sessions = parseInt(r.sessions, 10) || 0;
    if (src.indexOf('linkedin') !== -1) {
        buckets.LinkedIn += sessions;
    } else if (med === 'email' || src.indexOf('newsletter') !== -1) {
        buckets.Newsletter += sessions;
    } else if (med === 'email') {
        buckets.Email += sessions;
    }
});
```

**Replacement:**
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

Then update the `Chart` call to use `labels` and `counts` instead of `Object.keys(buckets)` / `Object.values(buckets)`.

#### Change 2 — `computeInsights()`: replace hardcoded channel buckets with dynamic aggregation

**Current code (to remove):**
```js
var channels = { Newsletter: 0, LinkedIn: 0, Email: 0 };
if (widgetData['highlights-traffic-sources'] && widgetData['highlights-traffic-sources'].data) {
    widgetData['highlights-traffic-sources'].data.forEach(function(r) {
        var src = (r.sessionSource || '').toLowerCase();
        var med = (r.sessionMedium || '').toLowerCase();
        var s = parseInt(r.sessions, 10) || 0;
        if (src.indexOf('linkedin') !== -1) { channels.LinkedIn += s; }
        else if (src.indexOf('newsletter') !== -1 || med === 'email') { channels.Newsletter += s; }
        else if (med === 'email') { channels.Email += s; }
    });
}
var topChannels = Object.keys(channels).map(function(k) { return { label: k, count: channels[k] }; });
```

**Replacement:**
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

### Scope

No changes are required to PHP files, REST endpoints, CSS, or any other widget renderer. The fix is entirely contained within the two JavaScript functions above.

## Testing Strategy

### Validation Approach

The testing strategy follows a two-phase approach: first, surface counterexamples that demonstrate the bug on the unfixed code, then verify the fix works correctly and preserves existing behaviour.

### Exploratory Bug Condition Checking

**Goal**: Surface counterexamples that demonstrate the bug BEFORE implementing the fix. Confirm or refute the root cause analysis. If we refute, we will need to re-hypothesize.

**Test Plan**: Write unit tests that call `renderTrafficSources()` with a mock `data` array containing real-world source/medium values (e.g. `(direct)`, `google`, `chatgpt.com`) and assert that the rendered Chart receives non-zero data values. Run these tests against the UNFIXED code to observe failures.

**Test Cases**:
1. **Direct traffic test**: Call `renderTrafficSources()` with `[{ sessionSource: '(direct)', sessionMedium: '(none)', sessions: '500' }]` — assert Chart data contains 500 (will fail on unfixed code).
2. **Organic search test**: Call with `[{ sessionSource: 'google', sessionMedium: 'organic', sessions: '300' }]` — assert Chart data contains 300 (will fail on unfixed code).
3. **Referral test**: Call with `[{ sessionSource: 'chatgpt.com', sessionMedium: 'referral', sessions: '120' }]` — assert Chart data contains 120 (will fail on unfixed code).
4. **Mixed sources test**: Call with multiple rows of varied sources — assert total sessions across all Chart data values equals the sum of all `sessions` fields (will fail on unfixed code).

**Expected Counterexamples**:
- Chart is constructed with all-zero data values even though the input array is non-empty.
- Confirmed cause: hardcoded bucket matching discards all rows that don't contain "linkedin", "newsletter", or medium "email".

### Fix Checking

**Goal**: Verify that for all inputs where the bug condition holds, the fixed function produces the expected behaviour.

**Pseudocode:**
```
FOR ALL data WHERE isBugCondition(data) DO
  result := renderTrafficSources_fixed(body, tsEl, data)
  ASSERT Chart was constructed with labels derived from sessionSource/sessionMedium
  ASSERT sum(Chart.data.datasets[0].data) = sum(row.sessions FOR row IN data)
END FOR
```

### Preservation Checking

**Goal**: Verify that for all inputs where the bug condition does NOT hold, the fixed function produces the same result as the original function.

**Pseudocode:**
```
FOR ALL data WHERE NOT isBugCondition(data) DO
  ASSERT renderTrafficSources_original(body, tsEl, data)
       = renderTrafficSources_fixed(body, tsEl, data)
END FOR
```

**Testing Approach**: Property-based testing is recommended for preservation checking because:
- It generates many test cases automatically across the input domain.
- It catches edge cases that manual unit tests might miss.
- It provides strong guarantees that behaviour is unchanged for all non-buggy inputs.

**Test Plan**: Observe behaviour on UNFIXED code first for empty-data and error paths, then write property-based tests capturing that behaviour.

**Test Cases**:
1. **Empty data preservation**: Verify `renderTrafficSources()` with `data: []` still renders "No traffic source data available." after the fix.
2. **Error path preservation**: Verify the fetch error handler still sets `widgetStates` to `'error'` and renders the error message.
3. **`widgetData` storage preservation**: Verify `widgetData['highlights-traffic-sources']` is still populated with the raw API response after the fix.
4. **Date range parameter preservation**: Verify `startDate` / `endDate` are still appended to the `/traffic-sources` fetch URL after the fix.

### Unit Tests

- Test `renderTrafficSources()` with real-world source/medium values and assert Chart labels and data match the input rows.
- Test `renderTrafficSources()` with an empty `data` array and assert the empty-state message is rendered.
- Test `computeInsights()` with traffic source data containing non-hardcoded sources and assert `topChannels` contains entries with non-zero counts.
- Test edge cases: `sessions` field as string `"0"`, missing `sessionSource`, missing `sessionMedium`.

### Property-Based Tests

- Generate random arrays of `{ sessionSource, sessionMedium, sessions }` objects where no source/medium matches the old hardcoded buckets, and verify the fixed renderer produces a Chart whose total data sum equals the sum of all `sessions` values.
- Generate random non-empty `data` arrays and verify that every row's session count appears in the Chart data (no sessions are silently discarded).
- Generate inputs with `data: []` across many random `tsEl` and `body` states and verify the empty-state message is always rendered.

### Integration Tests

- Load the full dashboard with a mocked `/traffic-sources` response containing `(direct)`, `google`, and `chatgpt.com` sources and verify the chart renders visible bars.
- Apply a date range filter and verify the widget re-fetches and re-renders with the new data.
- Verify the Strategic Insight Summary "Top Channels" section reflects the actual source labels after the fix.
