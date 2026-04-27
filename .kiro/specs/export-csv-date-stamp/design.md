# Design Document

## Feature: export-csv-date-stamp

---

## Overview

The `exportCSV` function in `admin/js/dashsneak-dashboard.js` builds a multi-section CSV file and triggers a browser download. Currently the file name encodes the active date range, but the file content itself carries no date context. This feature prepends a two-row metadata block — a **Report_Header** row followed by one blank separator row — to the top of every exported CSV, so the reporting period is visible to anyone who opens the file.

The change is intentionally minimal: a single insertion at the start of the `sections` array inside `exportCSV`, using the already-available `activeDateRange` object and the existing `escapeCsvField` helper.

---

## Architecture

The dashboard is a self-contained IIFE (`admin/js/dashsneak-dashboard.js`). All state lives in closure variables; there is no module system or build step. The relevant pieces are:

```
activeDateRange  ──►  exportCSV()  ──►  sections[]  ──►  CSV string  ──►  <a download>
```

`activeDateRange.startDate` and `activeDateRange.endDate` are set at init time from `config.defaultStartDate` / `config.defaultEndDate` and updated whenever the user clicks "Apply". They are the single source of truth for the date range used in both data fetches and the export filename — the Report_Header will read from the same source.

---

## Components and Interfaces

### `exportCSV` (modified)

Location: `admin/js/dashsneak-dashboard.js`

Current behaviour: builds `sections[]` from widget data, joins with `\n`, triggers download.

New behaviour: before any widget sections are pushed, prepend:

1. A header row: `"Report Date Range","<startDate> to <endDate>"`
2. A blank row: `""`

```
sections = []
sections.push(headerRow)   // "Report Date Range","2025-01-01 to 2025-01-31"
sections.push('')          // blank separator
... existing addSection() calls ...
```

No other functions, files, or interfaces are affected.

### `escapeCsvField` (unchanged)

Existing helper that wraps values containing commas, quotes, or newlines in double-quotes. Used as-is for the new header row values.

### `activeDateRange` (unchanged)

Existing closure variable `{ startDate: string, endDate: string }`. The Report_Header reads from this object directly — no new state is introduced.

---

## Data Models

No new data structures are required.

The Report_Header row is a plain CSV row with two fields:

| Field 0 | Field 1 |
|---|---|
| `Report Date Range` | `<startDate> to <endDate>` |

Example rendered row:

```
Report Date Range,2025-01-01 to 2025-01-31
```

If either value contains a comma (not possible for ISO dates, but handled defensively by `escapeCsvField`), it will be quoted automatically.

---

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Report_Header is the first row and contains the active date range

*For any* valid date range (startDate, endDate), the first row of the exported CSV content SHALL be the Report_Header row containing the label `"Report Date Range"` and the string `"<startDate> to <endDate>"`, appearing before any section data — including when startDate equals endDate.

**Validates: Requirements 1.1, 1.3, 1.4**

### Property 2: Blank separator row follows the Report_Header

*For any* export that produces at least one data section, the second row of the exported CSV content SHALL be a blank row (empty string), separating the Report_Header from the first section title.

**Validates: Requirements 1.2**

### Property 3: Date range round-trip — header and filename both reflect activeDateRange

*For any* date range set on `activeDateRange`, both the Report_Header content in the CSV body and the download filename SHALL contain exactly those start and end date values, with no stale or previously-used values appearing.

**Validates: Requirements 2.1, 3.1**

---

## Error Handling

- **No data available**: the existing guard (`if (!sections.length) { alert(...); return; }`) runs *after* the header rows are pushed. The header rows are always added first; the guard only fires if no widget sections were added. This is correct — the header should not appear in an empty export that never triggers a download.
- **Missing date values**: `activeDateRange.startDate` and `activeDateRange.endDate` are initialised from `config.defaultStartDate` / `config.defaultEndDate` and default to `''` if absent. The header row will render as `" to "` in that degenerate case, which is acceptable and consistent with the existing filename behaviour.
- **CSV injection**: `escapeCsvField` is applied to all header values, providing the same protection as the rest of the export.

---

## Testing Strategy

The test suite uses **Jest 29** with `jest-environment-jsdom`. Tests live in `tests/js/` and load the dashboard source via `eval` after patching the IIFE to expose internals (see existing test files for the established pattern).

### Unit / Example Tests

- Verify the Report_Header row is present with a known date range.
- Verify the blank separator row is at index 1.
- Verify the filename still matches `analytics-export-{startDate}-{endDate}.csv`.
- Verify that changing `activeDateRange` before export updates the header (not stale).
- Verify same-day ranges render correctly (`"2025-06-01 to 2025-06-01"`).

### Property-Based Tests

Jest does not ship a property-based testing library. The project uses **jest-fast-check** (fast-check adapter for Jest) for property tests.

Each property test runs a minimum of **100 iterations**.

Tag format: `Feature: export-csv-date-stamp, Property {N}: {property_text}`

**Property 1 test** — generate arbitrary ISO date pairs where startDate ≤ endDate (including equal dates), set them on `activeDateRange`, call the CSV builder, assert `lines[0]` contains `"Report Date Range"` and `"{startDate} to {endDate}"`.

**Property 2 test** — generate arbitrary date pairs and at least one non-empty widget data set, build the CSV, assert `lines[1] === ''`.

**Property 3 test** — generate two distinct date pairs A and B, export with A, export with B, assert the second export's header and filename both reflect B and not A.
