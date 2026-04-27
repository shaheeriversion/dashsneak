# Design Document: WP Analytics Dashboard

## Overview

WP Analytics Dashboard (plugin slug: `dashsneak`) is a WordPress admin plugin that integrates with the Google Analytics Data API v1 to surface GA4 analytics data inside the WordPress admin area. It provides a customizable, drag-and-drop dashboard of widgets, a settings page for credential and role management, and a secure server-side REST API proxy so that Google Cloud service account credentials are never exposed to the browser.

The plugin is built on the existing Dashsneak plugin scaffold (class prefix `Dashsneak_`, text domain `dashsneak`) and extends it with new classes for settings management, GA4 API communication, REST endpoint registration, and the dashboard admin page.

**v1 features** include: a Date Range Filter, an Export CSV button, and five core widgets (Realtime, Page Views, Page Search, File Downloads, Country Analytics).

**v2 additions** extend the dashboard with:
- A **Sidebar Card Manager** — a slide-in panel opened by a toolbar icon that lets users toggle individual cards on/off. Visibility state is persisted per-user in WordPress user meta alongside the layout order.
- **Landing Page Views cards** — one card per NICSA landing page (Webinars, Publications, Blogs, TA Guide, Inclusion in Finance Resources, Perception Study, Press Releases) showing `screenPageViews` for that specific `pagePath`.
- **Aggregate Asset Views cards** — one card per content section showing the aggregate `eventCount` for outbound clicks / file downloads originating from that landing page (filtered by `linkDomain` or `pagePath` context).
- **Key Highlights cards** — top-performing publications, blogs, and press releases by views; key traffic sources (Newsletter vs LinkedIn vs Email) by session source/medium.
- **Strategic Insight Summary card** — a computed card that aggregates data already loaded by other cards to surface the top-performing assets, top formats, and highest-quality engagement channels. No additional GA4 API calls are made for this card.

### Key Design Goals

- Credentials stay server-side at all times — the private key is never serialized into HTML or JS
- All analytics data flows through WordPress REST API endpoints with nonce + capability checks
- Historical GA4 responses are cached via WordPress Transients (5-minute TTL) to reduce API quota usage; cache keys include the active date range so different ranges are cached independently
- Widget layout order and per-card visibility are both persisted per-user in WordPress user meta, restored on each session
- Date range filtering is applied uniformly to all historical widgets; the Realtime widget is unaffected
- CSV export is entirely client-side — no extra API calls are made at export time
- The Sidebar Card Manager persists visibility state immediately on toggle via the existing `/layout` REST endpoint (extended to carry a `visibility` map)
- The Strategic Insight Summary card is computed client-side from already-loaded card data — zero extra API calls
- The feature integrates cleanly into the existing plugin scaffold without breaking existing hooks or completed tasks

---

## Architecture

The plugin follows the standard WordPress plugin architecture already established in the scaffold, extended with new layers for settings, API proxy, and dashboard rendering.

```mermaid
graph TD
    subgraph Browser
        A[Dashboard Page JS] -->|REST fetch + nonce + date params| B[WP REST API]
        A -->|drag-drop layout save| B
        A -->|sidebar visibility save| B
        DF[Date_Range_Filter] -->|startDate / endDate| A
        EB[Export_Button] -->|reads loaded widget data| A
        EB -->|triggers download| CSV[CSV File]
        SB[Sidebar_Card_Manager] -->|toggle visibility| A
        SI[Strategic_Insight_Summary] -->|reads widgetData| A
    end

    subgraph WordPress PHP
        B --> C[Dashsneak_REST_Controller]
        C --> D{Permission Check}
        D -->|fail| E[HTTP 403]
        D -->|pass| V{Date Validation}
        V -->|invalid| E400[HTTP 400]
        V -->|valid| F[Dashsneak_GA4_Client]
        F -->|cache hit| G[WP Transients]
        F -->|cache miss| H[Google Analytics Data API v1]
        H --> G
        G --> C
        C --> A

        I[Dashsneak_Settings] -->|save/read| J[WP Options Table]
        K[Dashsneak_Dashboard_Page] -->|render| L[Admin Dashboard HTML]
        M[Dashsneak_Layout_Controller] -->|save/read layout + visibility| N[WP User Meta]
    end
```

### Request Flow — Widget Data

1. Dashboard page loads; JS reads the saved layout order and visibility map from a `wp_localize_script` payload (layout array + visibility object, no credentials).
2. For each visible widget, JS fires a `fetch()` to the corresponding REST endpoint with the WP REST nonce.
3. `Dashsneak_REST_Controller` validates the nonce and checks the user's role.
4. On success, `Dashsneak_GA4_Client` checks the Transients cache; on a miss it calls the GA4 API and stores the result.
5. JSON response is returned to the browser and rendered by the widget JS.
6. The Strategic Insight Summary card listens for all other cards to finish loading, then computes its output from `widgetData` — no additional fetch.

### Request Flow — Layout + Visibility Save

1. After a drag-drop reorder or sidebar toggle, JS POSTs the new widget order array **and** the visibility map to `wp-analytics-dashboard/v1/layout`.
2. `Dashsneak_Layout_Controller` validates the payload, then writes both to `wp_usermeta`.

---

## Components and Interfaces

### PHP Classes

#### `Dashsneak_Settings`
- Registers the Settings Page under `admin_menu` (requires `manage_options`)
- Renders credential textarea, GA4 property ID field, and role checklist
- Handles `admin_post_dashsneak_save_settings` with nonce validation
- Validates JSON credentials (checks `type`, `project_id`, `private_key`, `client_email`)
- Validates GA4 property ID (numeric-only regex)
- Stores values via `update_option()`; reads via `get_option()`
- Option keys:
  - `dashsneak_service_account_json` — raw JSON string (never output to client)
  - `dashsneak_ga4_property_id` — numeric string
  - `dashsneak_permitted_roles` — serialized array of role slugs

#### `Dashsneak_GA4_Client`
- Wraps the Google Analytics Data API v1 HTTP calls
- Uses the stored service account JSON to generate a short-lived OAuth2 access token via JWT (RS256) — no external SDK required; uses WordPress `wp_remote_post()`
- Public methods:
  - `run_report( array $params ) : array|WP_Error` — calls `runReport` endpoint
  - `run_realtime_report( array $params ) : array|WP_Error` — calls `runRealtimeReport` endpoint
- Caching is handled by the caller (`Dashsneak_REST_Controller`), not inside this class

#### `Dashsneak_REST_Controller`
- Registers REST routes under namespace `wp-analytics-dashboard/v1` via `rest_api_init`
- **Existing routes** (unchanged):
  - `GET /page-views?startDate={date}&endDate={date}` → `get_page_views()`
  - `GET /page-search?q={query}&startDate={date}&endDate={date}` → `get_page_search()`
  - `GET /file-downloads?startDate={date}&endDate={date}` → `get_file_downloads()`
  - `GET /country-analytics?startDate={date}&endDate={date}` → `get_country_analytics()`
  - `GET /realtime` → `get_realtime()` (no date params)
  - `POST /layout` → `save_layout()` *(extended — see below)*
- **New routes**:
  - `GET /landing-page-views?page={slug}&startDate={date}&endDate={date}` → `get_landing_page_views()`
  - `GET /aggregate-asset-views?section={slug}&startDate={date}&endDate={date}` → `get_aggregate_asset_views()`
  - `GET /top-content?type={publications|blogs|press-releases}&startDate={date}&endDate={date}` → `get_top_content()`
  - `GET /traffic-sources?startDate={date}&endDate={date}` → `get_traffic_sources()`
- All GET routes share a `permission_callback` that checks `is_user_logged_in()` and `dashsneak_user_has_access()`
- Historical report routes accept optional `startDate` and `endDate` query parameters (YYYY-MM-DD format); when absent they default to `30daysAgo` / `today`
- Historical report routes validate `startDate` and `endDate` with a `YYYY-MM-DD` regex before use; invalid values return HTTP 400 with `"Invalid date range parameters."`
- Historical report routes apply a 5-minute Transients cache keyed by a hash of the endpoint slug plus all query parameters (including date range)
- Realtime route bypasses the cache and accepts no date parameters

**`GET /landing-page-views` handler**:
- Accepts `page` parameter (one of: `webinars`, `publications`, `blogs`, `ta-guide`, `inclusion-resources`, `perception-study`, `press-releases`)
- Maps slug to `pagePath` prefix: `webinars` → `/webinars/`, `publications` → `/publications/`, `blogs` → `/blogs/`, `ta-guide` → `/ta-guide/`, `inclusion-resources` → `/inclusion-in-finance-na-content/`, `perception-study` → `/inclusion-in-finance-na-perception-study/`, `press-releases` → `/press-release/`
- Calls `run_report()` with `pagePath` dimension filter `BEGINS_WITH` the mapped path, metric `screenPageViews`, date range, limit 1 (single aggregate row)
- Returns `{ "views": <int>, "page": "<slug>", "cached_at": "<iso>" }`
- Returns 400 with `"Invalid page parameter."` if slug is not in the known set

**`GET /aggregate-asset-views` handler**:
- Accepts `section` parameter (one of: `webinar-replays`, `publications`, `blogs`, `ta-guide`, `inclusion-resources`, `perception-study`, `press-releases`)
- Maps section to GA4 event filter strategy:
  - `webinar-replays`: `eventName = click` AND `pagePath BEGINS_WITH /webinars/` AND `linkText CONTAINS Watch`
  - `publications`: `eventName = file_download` AND `pagePath BEGINS_WITH /publications/`
  - `blogs`: `eventName = click` AND `pagePath BEGINS_WITH /blogs/` AND `outboundClick = true`
  - `ta-guide`: `eventName = file_download` AND `linkText CONTAINS Access the Guide`
  - `inclusion-resources`: `eventName = file_download` AND `pagePath BEGINS_WITH /inclusion-in-finance-na-content/`
  - `perception-study`: `eventName = file_download` AND `linkText CONTAINS View the Latest Study`
  - `press-releases`: `eventName = click` AND `pagePath BEGINS_WITH /press-release/` AND `outboundClick = true`
- Calls `run_report()` with `eventCount` metric, sums all matching rows
- Returns `{ "totalClicks": <int>, "section": "<slug>", "cached_at": "<iso>" }`
- Returns 400 with `"Invalid section parameter."` if slug is not in the known set

**`GET /top-content` handler**:
- Accepts `type` parameter: `publications`, `blogs`, or `press-releases`
- Maps type to `pagePath` prefix filter
- Calls `run_report()` with dimensions `pagePath`, `pageTitle`, metric `screenPageViews`, descending, limit 5
- Returns `{ "data": [{ "pagePath", "pageTitle", "screenPageViews" }], "cached_at": "<iso>" }`
- Returns 400 with `"Invalid type parameter."` if type is not in the known set

**`GET /traffic-sources` handler**:
- Calls `run_report()` with dimensions `sessionSource`, `sessionMedium`, metric `sessions`, date range
- Returns raw `{ "data": [{ "sessionSource", "sessionMedium", "sessions" }], "cached_at": "<iso>" }` — bucketing into Newsletter / LinkedIn / Email is done client-side in JS

**`POST /layout` handler (extended)**:
- Now accepts `{ "layout": [...], "visibility": { "widgetId": true|false, ... } }` in the request body
- Delegates layout array to existing `Dashsneak_Layout_Controller::save_layout()`
- Delegates visibility map to new `Dashsneak_Layout_Controller::save_visibility()`
- Returns 400 with `"Invalid widget layout provided."` on layout validation failure
- Returns 400 with `"Invalid visibility map provided."` on visibility validation failure

#### `Dashsneak_Layout_Controller`
- Handles reading and writing the widget layout order and visibility map for a given user
- `get_layout( int $user_id ) : array` — reads `wp_analytics_dashboard_layout` user meta; returns default order if absent
- `save_layout( int $user_id, array $widget_ids ) : bool` — validates widget IDs against the extended known set, then calls `update_user_meta()`
- `get_visibility( int $user_id ) : array` — reads `wp_analytics_dashboard_visibility` user meta; returns default visibility (all `true`) if absent
- `save_visibility( int $user_id, array $visibility_map ) : bool` — validates all keys are known widget IDs and all values are booleans; calls `update_user_meta()`
- **Extended known widget IDs** (all existing + new):
  ```
  realtime, page-views, page-search, file-downloads, country,
  landing-webinars, landing-publications, landing-blogs, landing-ta-guide,
  landing-inclusion-resources, landing-perception-study, landing-press-releases,
  assets-webinar-replays, assets-publications, assets-blogs, assets-ta-guide,
  assets-inclusion-resources, assets-perception-study, assets-press-releases,
  highlights-top-publications, highlights-top-blogs, highlights-top-press-releases,
  highlights-traffic-sources, strategic-insight-summary
  ```
- Default layout order: existing 5 cards first, then new cards in the order listed above
- Default visibility: all cards `true`

#### `Dashsneak_Dashboard_Page`
- Registers the Dashboard admin page under `admin_menu` (requires at least one permitted role)
- Enqueues dashboard JS/CSS
- Uses `wp_localize_script` to pass to JS:
  - `restUrl` — REST API base URL
  - `nonce` — `wp_create_nonce('wp_rest')`
  - `layout` — current user's widget order array
  - `visibility` — current user's visibility map object (all widget IDs → boolean)
  - `defaultStartDate` — PHP-computed date string for 30 days ago (`Y-m-d` format)
  - `defaultEndDate` — PHP-computed date string for today (`Y-m-d` format)
  - `widgetLabels` — map of all widget IDs to human-readable labels (no credentials, no GA data)

#### Updated `Dashsneak_Admin` (existing class)
- Extended to register hooks for `Dashsneak_Settings` and `Dashsneak_Dashboard_Page`

#### Updated `Dashsneak` core class (existing)
- `load_dependencies()` extended to require new class files
- `define_admin_hooks()` extended to instantiate and wire new classes

### JavaScript Modules

#### `dashsneak-dashboard.js` (extended)

**Existing functionality** (unchanged):
- SortableJS drag-and-drop grid
- Date range filter with `activeDateRange` state
- `fetchWidget()` dispatcher for existing 5 widgets
- Export CSV button and `exportCSV()`
- Realtime auto-refresh every 30 seconds

**New: Sidebar Card Manager**
- A `<button id="dashsneak-sidebar-toggle">` in the toolbar opens/closes the sidebar panel
- The sidebar is a `<div id="dashsneak-sidebar">` positioned as a fixed right-side panel, containing:
  - A close button (`<button id="dashsneak-sidebar-close">`)
  - A heading "Manage Cards"
  - A scrollable list of all known widget IDs with their labels and a `<input type="checkbox">` per card
- `visibilityState` is initialised from `dashsneakData.visibility`
- On checkbox toggle: update `visibilityState[widgetId]`, show/hide the corresponding `.dashsneak-widget[data-widget-id]` card in the grid, then call `saveLayoutAndVisibility()`
- `saveLayoutAndVisibility()` collects current DOM order from the grid and current `visibilityState`, then POSTs `{ layout: [...], visibility: {...} }` to `/layout`
- Sidebar open/close state is purely UI (not persisted)

**New: Landing Page Views cards**
- Widget IDs: `landing-webinars`, `landing-publications`, `landing-blogs`, `landing-ta-guide`, `landing-inclusion-resources`, `landing-perception-study`, `landing-press-releases`
- Slug map: `landing-webinars` → `webinars`, `landing-publications` → `publications`, etc.
- Each fetches `GET /landing-page-views?page={slug}&startDate=...&endDate=...`
- Renders a single large number (total views) with the page label and a "Last updated" timestamp
- Included in `historicalWidgets` array for date range and export purposes

**New: Aggregate Asset Views cards**
- Widget IDs: `assets-webinar-replays`, `assets-publications`, `assets-blogs`, `assets-ta-guide`, `assets-inclusion-resources`, `assets-perception-study`, `assets-press-releases`
- Slug map: `assets-webinar-replays` → `webinar-replays`, etc.
- Each fetches `GET /aggregate-asset-views?section={slug}&startDate=...&endDate=...`
- Renders a single large number (total clicks/downloads) with the section label and timestamp
- Included in `historicalWidgets`

**New: Key Highlights cards**
- `highlights-top-publications`, `highlights-top-blogs`, `highlights-top-press-releases`: fetch `GET /top-content?type={type}&startDate=...&endDate=...`; render a ranked table (rank, pageTitle, views)
- `highlights-traffic-sources`: fetches `GET /traffic-sources?startDate=...&endDate=...`; JS buckets results into Newsletter (source/medium contains `newsletter` or `email`), LinkedIn (source contains `linkedin`), Email (medium = `email`); renders a bar chart via Chart.js
- All included in `historicalWidgets`

**New: Strategic Insight Summary card**
- Widget ID: `strategic-insight-summary`
- Does NOT fetch any REST endpoint — no `endpoints` entry
- `fetchWidget('strategic-insight-summary')` renders a "Waiting for data..." placeholder and sets state to `'pending'`
- After every `widgetStates` update, `maybeComputeInsights()` checks if all other historical cards are `'loaded'` or `'error'`; when true, calls `computeInsights()` and renders the result
- `computeInsights()` produces:
  1. **Top performing assets overall** — merges landing page view counts and asset click counts, ranks all by numeric value, returns top 3 with label and count
  2. **Top formats** — sums totals per content type (webinars, publications, blogs, press-releases) across both landing views and asset clicks; ranks the four types
  3. **Channels driving highest engagement** — reads `widgetData['highlights-traffic-sources']` bucketed totals; ranks Newsletter / LinkedIn / Email by session count
- Renders a card with three labelled sections, each showing a short ranked list
- `widgetStates['strategic-insight-summary']` uses `'computed'` on success, `'error'` if all source cards errored
- Excluded from CSV export (summary is narrative, not tabular)

**Updated `saveLayoutAndVisibility()`** replaces the old `apiPost('/layout', { layout })` call:
- Called after drag-drop reorder AND after sidebar visibility toggle
- POSTs `{ layout: [...], visibility: { ...visibilityState } }` to `/layout`

#### `dashsneak-dashboard.css` (extended)
- Sidebar panel: fixed right-side panel, `width: 320px`, slide-in CSS transition, semi-transparent backdrop overlay
- Sidebar toggle button in toolbar
- Large metric number style for landing page views and aggregate asset views cards (reuses `.dashsneak-realtime-count` pattern)
- Strategic Insight Summary card: three-section layout with `<ul>` bullet lists and section headings

### Helper Function

```php
function dashsneak_user_has_access( int $user_id = 0 ) : bool
```
Returns `true` if the given user (defaults to `get_current_user_id()`) holds at least one role from `dashsneak_permitted_roles`, or is an administrator.

---

## Data Models

### WordPress Options

| Option Key | Type | Description |
|---|---|---|
| `dashsneak_service_account_json` | `string` | Raw Google Cloud service account JSON key |
| `dashsneak_ga4_property_id` | `string` | Numeric GA4 property ID |
| `dashsneak_permitted_roles` | `array` | Serialized array of permitted role slugs |

### WordPress User Meta

| Meta Key | Type | Description |
|---|---|---|
| `wp_analytics_dashboard_layout` | `string` | JSON-encoded array of widget ID strings representing the user's saved layout order |
| `wp_analytics_dashboard_visibility` | `string` | JSON-encoded object mapping each widget ID to a boolean (true = visible) |

### Landing Page Slug → Path Map

| Slug | pagePath prefix |
|---|---|
| `webinars` | `/webinars/` |
| `publications` | `/publications/` |
| `blogs` | `/blogs/` |
| `ta-guide` | `/ta-guide/` |
| `inclusion-resources` | `/inclusion-in-finance-na-content/` |
| `perception-study` | `/inclusion-in-finance-na-perception-study/` |
| `press-releases` | `/press-release/` |

### REST API Payloads

#### GET `/wp-analytics-dashboard/v1/page-views?startDate=2024-01-01&endDate=2024-01-31` Response
```json
{
  "data": [
    { "pagePath": "/about/", "pageTitle": "About Us", "screenPageViews": 1240 }
  ],
  "cached_at": "2024-01-15T10:30:00Z"
}
```

#### GET `/wp-analytics-dashboard/v1/page-search?q=contact&startDate=2024-01-01&endDate=2024-01-31` Response
```json
{
  "data": [
    { "pagePath": "/contact/", "screenPageViews": 320 }
  ]
}
```

#### GET `/wp-analytics-dashboard/v1/file-downloads?startDate=2024-01-01&endDate=2024-01-31` Response
```json
{
  "data": [
    { "linkUrl": "https://example.com/brochure.pdf", "eventCount": 87 }
  ],
  "cached_at": "2024-01-15T10:30:00Z"
}
```

#### GET `/wp-analytics-dashboard/v1/country-analytics?startDate=2024-01-01&endDate=2024-01-31` Response
```json
{
  "data": [
    { "country": "United States", "sessions": 4200 }
  ],
  "cached_at": "2024-01-15T10:30:00Z"
}
```

#### GET `/wp-analytics-dashboard/v1/landing-page-views?page=webinars&startDate=2024-01-01&endDate=2024-01-31` Response
```json
{
  "views": 3820,
  "page": "webinars",
  "cached_at": "2024-01-15T10:30:00Z"
}
```

#### GET `/wp-analytics-dashboard/v1/aggregate-asset-views?section=publications&startDate=2024-01-01&endDate=2024-01-31` Response
```json
{
  "totalClicks": 512,
  "section": "publications",
  "cached_at": "2024-01-15T10:30:00Z"
}
```

#### GET `/wp-analytics-dashboard/v1/top-content?type=publications&startDate=2024-01-01&endDate=2024-01-31` Response
```json
{
  "data": [
    { "pagePath": "/publications/report-2024/", "pageTitle": "2024 Annual Report", "screenPageViews": 980 }
  ],
  "cached_at": "2024-01-15T10:30:00Z"
}
```

#### GET `/wp-analytics-dashboard/v1/traffic-sources?startDate=2024-01-01&endDate=2024-01-31` Response
```json
{
  "data": [
    { "sessionSource": "newsletter.nicsa.org", "sessionMedium": "email", "sessions": 1200 },
    { "sessionSource": "linkedin.com", "sessionMedium": "social", "sessions": 870 }
  ],
  "cached_at": "2024-01-15T10:30:00Z"
}
```

#### Date Validation Error Response (HTTP 400)
```json
{
  "code": "invalid_date_range",
  "message": "Invalid date range parameters."
}
```

#### GET `/wp-analytics-dashboard/v1/realtime` Response
```json
{
  "activeUsers": 42,
  "topPages": [
    { "unifiedScreenName": "/blog/post-1/", "activeUsers": 12 }
  ]
}
```

#### POST `/wp-analytics-dashboard/v1/layout` Request Body (extended)
```json
{
  "layout": ["realtime", "page-views", "landing-webinars", "strategic-insight-summary"],
  "visibility": {
    "realtime": true,
    "page-views": true,
    "landing-webinars": true,
    "landing-publications": false,
    "strategic-insight-summary": true
  }
}
```

### Transient Cache Keys

Cache keys are generated as:
```php
'dashsneak_' . md5( $endpoint_slug . serialize( $query_params ) )
```
where `$query_params` includes `startDate` and `endDate` for historical endpoints (defaulting to `'30daysAgo'` and `'today'` when not supplied). This ensures responses for different date ranges are cached independently.

TTL: 300 seconds (5 minutes). Realtime endpoint is never cached.

### GA4 OAuth2 Token

The plugin generates a short-lived JWT to exchange for a Google OAuth2 access token:
- JWT claims: `iss` (client_email), `scope` (`https://www.googleapis.com/auth/analytics.readonly`), `aud`, `iat`, `exp` (+1 hour)
- Signed with the service account `private_key` using RS256 via PHP `openssl_sign()`
- Token is cached in a WordPress transient (`dashsneak_ga4_token`) for 55 minutes

---

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*


### Property 1: Credential Validation Correctness

*For any* string submitted as service account credentials, the validator SHALL accept it if and only if it is a well-formed JSON object containing all four required fields (`type`, `project_id`, `private_key`, `client_email`), and when validation fails the stored option value SHALL remain unchanged.

**Validates: Requirements 1.2, 1.3**

---

### Property 2: Credential Round-Trip Persistence

*For any* valid service account JSON string, after a successful save operation, reading the stored option SHALL return the same JSON string.

**Validates: Requirements 1.4**

---

### Property 3: Private Key Never Exposed in Output

*For any* stored service account JSON, rendering all plugin-generated HTML pages and `wp_localize_script` payloads SHALL produce output that does not contain the `private_key` value from the stored credentials.

**Validates: Requirements 1.5**

---

### Property 4: GA4 Property ID Validation Correctness

*For any* string submitted as a GA4 Property ID, the validator SHALL accept it if and only if it consists entirely of numeric characters and is non-empty, and when validation fails the stored option value SHALL remain unchanged.

**Validates: Requirements 2.2, 2.3, 2.4**

---

### Property 5: Role Checklist Completeness

*For any* set of registered WordPress user roles, the rendered settings page HTML SHALL contain a checkbox element for every role slug in that set.

**Validates: Requirements 3.1**

---

### Property 6: Role Configuration Round-Trip Persistence

*For any* array of role slugs, after saving the permitted roles configuration, reading the stored option SHALL return an array containing all the same role slugs.

**Validates: Requirements 3.2**

---

### Property 7: Administrator Role Always Permitted

*For any* saved permitted roles configuration (including configurations that omit `administrator`), `dashsneak_user_has_access()` SHALL return `true` for any user holding the `administrator` role.

**Validates: Requirements 3.3**

---

### Property 8: Role-Based Access Control

*For any* WordPress user and *any* permitted roles configuration, `dashsneak_user_has_access()` SHALL return `true` if and only if the user holds at least one role from the permitted set (or holds `administrator`), and when access is denied the dashboard render output SHALL contain no analytics data.

**Validates: Requirements 3.4, 3.5**

---

### Property 9: Historical Endpoint Response Ordering and Limit

*For any* mocked GA4 Historical_Report response with N rows, the REST endpoint SHALL return at most 10 rows ordered descending by the primary metric (screenPageViews, eventCount, or sessions respectively).

**Validates: Requirements 4.1, 6.1, 7.1**

---

### Property 10: Error Response Sanitization

*For any* GA4 API error (network failure, HTTP error, malformed response), all REST endpoints SHALL return a response containing only the specified user-facing error message string and SHALL NOT include raw API error details, stack traces, or credential information.

**Validates: Requirements 4.4, 5.6, 6.4, 7.4, 8.5**

---

### Property 11: Cached Timestamp Presence

*For any* successful response from a historical REST endpoint (page-views, file-downloads, country-analytics), the response SHALL contain a `cached_at` field with a valid ISO 8601 timestamp.

**Validates: Requirements 4.5, 6.5, 7.5**

---

### Property 12: Page Search Query Minimum Length Enforcement

*For any* search query string of length less than 2, the page-search REST endpoint SHALL return a validation error response and SHALL NOT invoke the GA4 client.

**Validates: Requirements 5.4**

---

### Property 13: Page Search Filter Propagation

*For any* search query string of length ≥ 2, the page-search REST endpoint SHALL invoke the GA4 client with a `pagePath` dimension filter whose value contains the submitted query string.

**Validates: Requirements 5.2**

---

### Property 14: Realtime Response Structure

*For any* mocked GA4 Realtime_Report response, the realtime REST endpoint SHALL return a response containing an `activeUsers` integer equal to the sum of `activeUsers` across all page rows, and a `topPages` array of at most 5 entries.

**Validates: Requirements 8.1, 8.4**

---

### Property 15: Layout Round-Trip Persistence

*For any* WordPress user ID and *any* valid widget order array, after `save_layout()` is called, `get_layout()` for the same user SHALL return an array equal to the saved array, and the raw user meta value stored under `wp_analytics_dashboard_layout` SHALL be a valid JSON-encoded array of widget ID strings.

**Validates: Requirements 9.3, 9.4, 9.6**

---

### Property 16: Default Layout for New Users

*For any* WordPress user ID with no saved layout in user meta, `get_layout()` SHALL return the default order `['realtime', 'page-views', 'page-search', 'file-downloads', 'country']`.

**Validates: Requirements 9.5**

---

### Property 17: Unauthorized REST Requests Return 403 Without GA4 Call

*For any* REST endpoint request from a user who is not authenticated or does not hold a permitted role, the endpoint SHALL return an HTTP 403 response and SHALL NOT invoke the GA4 client.

**Validates: Requirements 10.2, 10.3**

---

### Property 18: Historical Endpoint Caching Idempotence

*For any* historical REST endpoint, making two identical requests in sequence SHALL result in the GA4 client being invoked exactly once (the second request is served from the Transients cache).

**Validates: Requirements 10.4, 10.5**

---

### Property 19: Realtime Endpoint Never Cached

*For any* realtime REST endpoint request made twice in sequence, the GA4 client SHALL be invoked on both requests (no caching applied).

**Validates: Requirements 10.6**

---

### Property 20: Settings Form Nonce Enforcement

*For any* settings form submission that carries an invalid, missing, or expired WordPress nonce, no option values SHALL be updated and the response SHALL contain the message "Security check failed. Please refresh the page and try again."

**Validates: Requirements 11.3, 11.4**

---

### Property 21: Date Parameter Validation Correctness

*For any* string pair submitted as `startDate` and `endDate` to a historical REST endpoint, the endpoint SHALL accept the pair if and only if both strings match the `YYYY-MM-DD` format regex, and when validation fails the endpoint SHALL return HTTP 400 with the message "Invalid date range parameters." without invoking the GA4 client.

**Validates: Requirements 12.8, 12.9**

---

### Property 22: Date Range Cache Key Independence

*For any* two distinct valid date ranges `(s1, e1)` and `(s2, e2)` where `(s1, e1) ≠ (s2, e2)`, the transient cache keys generated for the same historical endpoint SHALL be different, so that a cached response for one date range is never returned for a different date range.

**Validates: Requirements 12.10**

---

### Property 23: Date Range Filter Propagation to Historical Endpoints

*For any* valid date pair `(startDate, endDate)` where `startDate ≤ endDate ≤ today`, applying the Date_Range_Filter SHALL cause all four historical widget fetch calls (page-views, page-search, file-downloads, country-analytics) to include `startDate` and `endDate` as query parameters matching the selected values, and the Realtime widget fetch SHALL NOT include those parameters.

**Validates: Requirements 12.3, 12.6, 12.7**

---

### Property 24: Export Button Disabled State

*For any* combination of historical widget loading states, the Export_Button SHALL be disabled if and only if at least one historical widget is in the `'loading'` state, or all historical widgets are in the `'error'` state.

**Validates: Requirements 13.5, 13.6**

---

### Property 25: CSV RFC 4180 Field Escaping

*For any* field value string, the CSV escaping function SHALL produce output that wraps the value in double-quotes if and only if the value contains a comma, double-quote, or newline character, and any double-quote characters within the value SHALL be escaped by doubling them.

**Validates: Requirements 13.8**

---

### Property 26: CSV Export Filename

*For any* active date range `(startDate, endDate)`, the filename of the generated CSV download SHALL be `analytics-export-{startDate}-{endDate}.csv`.

**Validates: Requirements 13.4**

---

### Property 27: CSV Export Contains All Loaded Widget Data

*For any* set of historical widget data states where at least one widget has loaded data, the generated CSV SHALL contain a section label row and a column header row for each widget that has data, followed by one data row per record in that widget's loaded data.

**Validates: Requirements 13.2, 13.3**

---

### Property 28: Landing Page Views Endpoint Slug Validation

*For any* string submitted as the `page` parameter to `GET /landing-page-views`, the endpoint SHALL accept it if and only if it is one of the seven known slugs (`webinars`, `publications`, `blogs`, `ta-guide`, `inclusion-resources`, `perception-study`, `press-releases`), and when validation fails the endpoint SHALL return HTTP 400 with `"Invalid page parameter."` without invoking the GA4 client.

**Validates: Requirements 14.3**

---

### Property 29: Aggregate Asset Views Endpoint Slug Validation

*For any* string submitted as the `section` parameter to `GET /aggregate-asset-views`, the endpoint SHALL accept it if and only if it is one of the seven known section slugs, and when validation fails the endpoint SHALL return HTTP 400 with `"Invalid section parameter."` without invoking the GA4 client.

**Validates: Requirements 15.3**

---

### Property 30: Landing Page Views pagePath Filter Correctness

*For any* known landing page slug, the `GET /landing-page-views` endpoint SHALL invoke the GA4 client with a `pagePath` dimension filter using `BEGINS_WITH` and the exact path prefix mapped to that slug (e.g., `webinars` → `/webinars/`).

**Validates: Requirements 14.2**

---

### Property 31: Aggregate Asset Views Event Filter Correctness

*For any* known section slug, the `GET /aggregate-asset-views` endpoint SHALL invoke the GA4 client with the correct `eventName` filter (`file_download` for PDF sections, `click` for outbound link sections) and the correct `pagePath` or `linkText` filter mapped to that section.

**Validates: Requirements 15.2**

---

### Property 32: Visibility Round-Trip Persistence

*For any* WordPress user ID and *any* valid visibility map (all keys are known widget IDs, all values are booleans), after `save_visibility()` is called, `get_visibility()` for the same user SHALL return a map equal to the saved map, and the raw user meta value stored under `wp_analytics_dashboard_visibility` SHALL be a valid JSON-encoded object.

**Validates: Requirements 16.3, 16.4**

---

### Property 33: Default Visibility for New Users

*For any* WordPress user ID with no saved visibility in user meta, `get_visibility()` SHALL return a map where every known widget ID maps to `true`.

**Validates: Requirements 16.5**

---

### Property 34: Visibility Map Validation Rejects Unknown Widget IDs

*For any* visibility map containing at least one key that is not a known widget ID, `save_visibility()` SHALL return `false` and SHALL NOT update user meta.

**Validates: Requirements 16.4**

---

### Property 35: Sidebar Toggle Persists Visibility Immediately

*For any* widget ID toggle in the Sidebar Card Manager, the JS SHALL call `saveLayoutAndVisibility()` with the updated `visibilityState` immediately after the toggle, and the POST body SHALL contain a `visibility` object reflecting the new state.

**Validates: Requirements 16.2**

---

### Property 36: Hidden Cards Are Not Fetched

*For any* widget ID where `visibilityState[widgetId] === false` on page load, `fetchWidget(widgetId)` SHALL NOT be called and no REST request SHALL be made for that widget.

**Validates: Requirements 16.6**

---

### Property 37: Strategic Insight Summary Never Makes REST Calls

*For any* invocation of `fetchWidget('strategic-insight-summary')`, no `fetch()` call to any REST endpoint SHALL be made; the card SHALL only read from the in-memory `widgetData` store.

**Validates: Requirements 17.4**

---

### Property 38: Top Content Endpoint Type Validation

*For any* string submitted as the `type` parameter to `GET /top-content`, the endpoint SHALL accept it if and only if it is one of `publications`, `blogs`, or `press-releases`, and when validation fails the endpoint SHALL return HTTP 400 with `"Invalid type parameter."` without invoking the GA4 client.

**Validates: Requirements 18.3**

## Error Handling

### Credential Validation Errors
- Missing or malformed JSON → display field-level error listing missing keys; do not save
- Valid JSON but missing required fields → display error naming each missing field; do not save

### GA4 API Errors
- OAuth2 token fetch failure → log to PHP error log; return `WP_Error` with code `ga4_auth_failed`; REST endpoint returns 500 with sanitized message
- GA4 `runReport` / `runRealtimeReport` HTTP error → log response code and body (server-side only); return `WP_Error`; REST endpoint returns 500 with widget-specific user-facing message
- All error messages shown to Dashboard_Users are hardcoded strings — raw API responses are never forwarded

### REST API Errors
- Unauthenticated request → 401 (WordPress default)
- Authenticated but no permitted role → 403 with `{ "code": "rest_forbidden", "message": "You do not have permission to access this resource." }`
- Invalid search query (< 2 chars) → 400 with `{ "code": "invalid_query", "message": "Please enter at least 2 characters" }`
- Invalid date range parameters (malformed `startDate` or `endDate`) → 400 with `{ "code": "invalid_date_range", "message": "Invalid date range parameters." }`
- Invalid layout payload → 400 with `{ "code": "invalid_layout", "message": "Invalid widget layout provided." }`
- Invalid visibility payload → 400 with `{ "code": "invalid_visibility", "message": "Invalid visibility map provided." }`
- Invalid `page` parameter on `/landing-page-views` → 400 with `{ "code": "invalid_page", "message": "Invalid page parameter." }`
- Invalid `section` parameter on `/aggregate-asset-views` → 400 with `{ "code": "invalid_section", "message": "Invalid section parameter." }`
- Invalid `type` parameter on `/top-content` → 400 with `{ "code": "invalid_type", "message": "Invalid type parameter." }`
- GA4 error on `/landing-page-views` → 500 with `"Unable to load landing page views data."`
- GA4 error on `/aggregate-asset-views` → 500 with `"Unable to load asset views data."`
- GA4 error on `/top-content` → 500 with `"Unable to load top content data."`
- GA4 error on `/traffic-sources` → 500 with `"Unable to load traffic source data."`

### Settings Form Errors
- Nonce failure → reject submission, display "Security check failed. Please refresh the page and try again."
- Capability failure (non-admin accessing settings) → WordPress standard `wp_die()` access denied

### Date Range Filter Errors (Client-Side)
- `startDate > endDate` → display "Start date must be before end date"; do not fetch
- `endDate` is in the future → display "End date cannot be in the future"; do not fetch

### Sidebar Card Manager Errors (Client-Side)
- `saveLayoutAndVisibility()` POST failure → silently fail; the visual state is already updated; log a console warning

### Strategic Insight Summary Errors (Client-Side)
- All source cards in `'error'` state → render "Insufficient data to generate insights." in the summary card

### Caching Errors
- Transient read/write failure → silently fall through to a live GA4 API call; log a notice server-side

---

## Testing Strategy

### Dual Testing Approach

This feature uses both unit/example-based tests and property-based tests:

- **Unit tests** cover specific examples, integration wiring, and UI structural checks
- **Property-based tests** verify the 38 correctness properties above across a wide range of generated inputs

### Property-Based Testing Library

For PHP, the plugin uses **[eris](https://github.com/giorgiosironi/eris)** (a QuickCheck-style PBT library for PHP/PHPUnit). Each property test runs a minimum of **100 iterations**.

Each property test is tagged with a comment in the format:
```
// Feature: wp-analytics-dashboard, Property N: <property_text>
```

### Test Structure

```
tests/
  Unit/
    SettingsValidationTest.php       # Properties 1, 2, 3, 4, 20
    RoleAccessTest.php               # Properties 5, 6, 7, 8
    LayoutControllerTest.php         # Properties 15, 16, 32, 33, 34
    GA4ClientTest.php                # Unit tests for OAuth2 JWT generation
    DateRangeValidationTest.php      # Properties 21, 22
    CsvExportTest.php                # Properties 25, 26, 27
  Integration/
    RestEndpointsTest.php            # Properties 9-14, 17-19, 21-23, 28-31, 38
    SettingsPageTest.php             # Examples: 1.1, 2.1, 11.1
    DashboardPageTest.php            # Examples: 12.1, 12.2, 13.1, sidebar present
```

### Unit Test Focus Areas
- `Dashsneak_Settings::validate_credentials()` — property tests with generated strings
- `Dashsneak_Settings::validate_property_id()` — property tests with generated strings
- `dashsneak_user_has_access()` — property tests with generated user/role combinations
- `Dashsneak_Layout_Controller::get_layout()` / `save_layout()` — property tests with generated widget orders (extended set)
- `Dashsneak_Layout_Controller::get_visibility()` / `save_visibility()` — property tests with generated visibility maps (Properties 32, 33, 34)
- REST endpoint permission callbacks — property tests with generated user states
- Caching behavior — property tests verifying GA4 client call counts
- Date range parameter validation (`YYYY-MM-DD` regex) — property tests with generated strings (Property 21)
- Cache key generation with date range — property tests verifying key distinctness across date ranges (Property 22)
- CSV field escaping function — property tests with generated strings containing special characters (Property 25)
- CSV filename generation — property tests with generated date pairs (Property 26)
- CSV content completeness — property tests with generated widget data sets (Property 27)

### Integration Test Focus Areas
- REST route registration for all new endpoints (example-based)
- Settings page HTML structure (example-based)
- Dashboard page HTML structure — sidebar toggle button, date range inputs, export button present (example-based)
- End-to-end: settings save → GA4 client → REST response (example-based with mocked GA4)
- Date range parameter propagation to GA4 client (example-based with mocked GA4)
- Landing page views slug → pagePath filter mapping (Properties 28, 30)
- Aggregate asset views section → event filter mapping (Properties 29, 31)
- Top content type validation (Property 38)

### Mocking Strategy
- WordPress functions (`get_option`, `update_option`, `get_user_meta`, `update_user_meta`, `wp_verify_nonce`, `current_user_can`) are mocked using [Brain Monkey](https://brain-wp.github.io/BrainMonkey/)
- GA4 HTTP calls are mocked using WordPress `pre_http_request` filter or a test double for `Dashsneak_GA4_Client`
- No real GA4 API calls are made in any automated test
