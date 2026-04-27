# Implementation Plan: export-csv-date-stamp

## Overview

Prepend a two-row metadata block (Report_Header + blank separator) to the top of every exported CSV inside `exportCSV()` in `admin/js/dashsneak-dashboard.js`, using the existing `activeDateRange` object and `escapeCsvField` helper. Property-based tests are written with jest-fast-check.

## Tasks

- [x] 1. Modify `exportCSV` to prepend the Report_Header and blank separator row
  - In `admin/js/dashsneak-dashboard.js`, inside `exportCSV()`, push two entries to `sections` before any `addSection()` calls:
    1. `escapeCsvField('Report Date Range') + ',' + escapeCsvField(activeDateRange.startDate + ' to ' + activeDateRange.endDate)`
    2. `''` (blank separator row)
  - The existing `if (!sections.length)` guard must remain after the `addSection()` calls — the header rows are always added first and must not count toward the "no data" check; restructure the guard to only fire when no widget sections were added
  - _Requirements: 1.1, 1.2, 1.3, 1.4, 3.1_

- [ ] 2. Write tests for the Report_Header feature
  - [x] 2.1 Write unit / example tests for `exportCSV` header behaviour
    - Create `tests/js/exportCsvDateStamp.test.js` using the established IIFE-eval pattern (see `tests/js/renderTrafficSources.bug-condition.test.js` for the loader pattern)
    - Expose `exportCSV` and `activeDateRange` via the `__exposeForTest` hook
    - Capture the generated CSV by spying on `document.createElement('a')` and reading `href`
    - Test cases:
      - First row contains `"Report Date Range"` and `"2025-01-01 to 2025-01-31"` for a known date range
      - Second row is an empty string (blank separator)
      - Filename still matches `analytics-export-{startDate}-{endDate}.csv`
      - Changing `activeDateRange` before a second export updates the header (no stale values)
      - Same-day range renders as `"2025-06-01 to 2025-06-01"`
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 2.1, 3.1, 3.2_

  - [ ]* 2.2 Write property test for Property 1 — Report_Header is first row with active date range
    - **Property 1: Report_Header is the first row and contains the active date range**
    - **Validates: Requirements 1.1, 1.3, 1.4**
    - Use `jest-fast-check` (`fc.assert` / `fc.property`) with `fc.date()` arbitraries to generate valid ISO date pairs where startDate ≤ endDate (including equal dates)
    - Set generated dates on `activeDateRange`, call `exportCSV`, decode the `href` from the anchor spy, split on `\n`, assert `lines[0]` contains both `"Report Date Range"` and `"{startDate} to {endDate}"`
    - Run a minimum of 100 iterations

  - [ ]* 2.3 Write property test for Property 2 — blank separator row follows Report_Header
    - **Property 2: Blank separator row follows the Report_Header**
    - **Validates: Requirements 1.2**
    - Use `jest-fast-check` with arbitrary date pairs and at least one non-empty widget data set injected into `widgetData`
    - Build the CSV, assert `lines[1] === ''`
    - Run a minimum of 100 iterations

  - [ ]* 2.4 Write property test for Property 3 — header and filename both reflect activeDateRange (no stale values)
    - **Property 3: Date range round-trip — header and filename both reflect activeDateRange**
    - **Validates: Requirements 2.1, 3.1**
    - Use `jest-fast-check` to generate two distinct date pairs A and B
    - Export with A, then set `activeDateRange` to B and export again
    - Assert the second export's `lines[0]` and the anchor `download` attribute both contain B's dates and not A's dates
    - Run a minimum of 100 iterations

- [x] 3. Checkpoint — Ensure all tests pass
  - Ensure all tests pass, ask the user if questions arise.

## Notes

- Tasks marked with `*` are optional and can be skipped for a faster MVP
- Each task references specific requirements for traceability
- The IIFE-eval loader pattern is already established in `tests/js/renderTrafficSources.bug-condition.test.js` — reuse it
- Property tests use `jest-fast-check`; run with `npx jest --testPathPattern=exportCsvDateStamp --run` (or `--runInBand` if needed)
