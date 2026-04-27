# Implementation Plan: WP Analytics Dashboard

## Overview

Incrementally build the Dashsneak analytics dashboard plugin on top of the existing WordPress plugin scaffold. Each task extends the scaffold with new PHP classes, REST endpoints, and frontend assets — wiring everything together at the end. Property-based tests use eris/PHPUnit; WordPress functions are mocked with Brain Monkey.

## Tasks

- [x] 1. Set up test infrastructure and helper function
  - [x] 1.1 Create `composer.json` with dev dependencies for `phpunit/phpunit`, `giorgiosironi/eris`, `brain/monkey`, and `phpunit` configuration
    - Add autoload-dev PSR-4 mapping for `Tests\` → `tests/`
    - Configure PHPUnit to use `tests/` directory
    - _Requirements: Design Testing Strategy_

  - [x] 1.2 Create PHPUnit configuration file `phpunit.xml` and base test case class `tests/TestCase.php`
    - Base test case sets up and tears down Brain Monkey in `setUp()` / `tearDown()`
    - Configure test suites for `Unit` and `Integration` directories
    - _Requirements: Design Testing Strategy_

  - [x] 1.3 Create `includes/dashsneak-helpers.php` with the `dashsneak_user_has_access()` function
    - Accept optional `$user_id` parameter, default to `get_current_user_id()`
    - Read permitted roles from `get_option('dashsneak_permitted_roles', [])`
    - Return `true` if user holds `administrator` role OR any permitted role
    - Return `false` otherwise
    - _Requirements: 3.3, 3.4, 3.5_

  - [ ]* 1.4 Write property tests for `dashsneak_user_has_access()` in `tests/Unit/RoleAccessTest.php`
    - **Property 7: Administrator Role Always Permitted**
    - **Validates: Requirements 3.3**

  - [ ]* 1.5 Write property tests for role-based access control in `tests/Unit/RoleAccessTest.php`
    - **Property 8: Role-Based Access Control**
    - **Validates: Requirements 3.4, 3.5**

- [x] 2. Implement `Dashsneak_Settings` class
  - [x] 2.1 Create `admin/class-dashsneak-settings.php` with settings page registration and rendering
    - Register settings page under `admin_menu` requiring `manage_options` capability
    - Render textarea for service account JSON, text input for GA4 property ID, role checklist for all registered roles
    - Handle form submission via `admin_post_dashsneak_save_settings` with nonce validation
    - Implement `validate_credentials( $json_string )` — parse JSON, check for `type`, `project_id`, `private_key`, `client_email`
    - Implement `validate_property_id( $id )` — numeric-only regex, non-empty
    - Store values with `update_option()` for keys: `dashsneak_service_account_json`, `dashsneak_ga4_property_id`, `dashsneak_permitted_roles`
    - Display field-level errors on validation failure; do not save invalid values
    - Never output the `private_key` value in rendered HTML
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 2.1, 2.2, 2.3, 2.4, 3.1, 3.2, 11.1, 11.2, 11.3, 11.4_

  - [ ]* 2.2 Write property tests for credential validation in `tests/Unit/SettingsValidationTest.php`
    - **Property 1: Credential Validation Correctness**
    - **Validates: Requirements 1.2, 1.3**

  - [ ]* 2.3 Write property test for credential round-trip persistence in `tests/Unit/SettingsValidationTest.php`
    - **Property 2: Credential Round-Trip Persistence**
    - **Validates: Requirements 1.4**

  - [ ]* 2.4 Write property test for private key never exposed in `tests/Unit/SettingsValidationTest.php`
    - **Property 3: Private Key Never Exposed in Output**
    - **Validates: Requirements 1.5**

  - [ ]* 2.5 Write property test for GA4 property ID validation in `tests/Unit/SettingsValidationTest.php`
    - **Property 4: GA4 Property ID Validation Correctness**
    - **Validates: Requirements 2.2, 2.3, 2.4**

  - [ ]* 2.6 Write property test for role checklist completeness in `tests/Unit/RoleAccessTest.php`
    - **Property 5: Role Checklist Completeness**
    - **Validates: Requirements 3.1**

  - [ ]* 2.7 Write property test for role configuration round-trip in `tests/Unit/RoleAccessTest.php`
    - **Property 6: Role Configuration Round-Trip Persistence**
    - **Validates: Requirements 3.2**

  - [ ]* 2.8 Write property test for nonce enforcement in `tests/Unit/SettingsValidationTest.php`
    - **Property 20: Settings Form Nonce Enforcement**
    - **Validates: Requirements 11.3, 11.4**

- [x] 3. Checkpoint — Settings and access control
  - Ensure all tests pass, ask the user if questions arise.

- [x] 4. Implement `Dashsneak_GA4_Client` class
  - [x] 4.1 Create `includes/class-dashsneak-ga4-client.php`
    - Constructor accepts service account JSON array
    - Implement `get_access_token()` — build JWT with `iss`, `scope`, `aud`, `iat`, `exp` (+1 hour); sign with RS256 via `openssl_sign()`; exchange JWT for access token via `wp_remote_post()` to Google OAuth2 token endpoint; cache token in transient `dashsneak_ga4_token` for 55 minutes
    - Implement `run_report( array $params ) : array|WP_Error` — POST to `https://analyticsdata.googleapis.com/v1beta/properties/{propertyId}:runReport` with Bearer token
    - Implement `run_realtime_report( array $params ) : array|WP_Error` — POST to `https://analyticsdata.googleapis.com/v1beta/properties/{propertyId}:runRealtimeReport` with Bearer token
    - Return `WP_Error` on HTTP failure with code `ga4_auth_failed` or `ga4_report_failed`
    - _Requirements: 10.1, 10.2_

  - [ ]* 4.2 Write unit tests for GA4 client JWT generation and token caching in `tests/Unit/GA4ClientTest.php`
    - Test JWT structure, RS256 signing, token transient caching at 55 minutes
    - Test `WP_Error` returned on HTTP failure
    - _Requirements: 10.1_

- [x] 5. Implement `Dashsneak_Layout_Controller` class
  - [x] 5.1 Create `includes/class-dashsneak-layout-controller.php`
    - Define known widget IDs: `['realtime', 'page-views', 'page-search', 'file-downloads', 'country']`
    - Implement `get_layout( int $user_id ) : array` — read `wp_analytics_dashboard_layout` user meta; JSON-decode; return default order if absent or invalid
    - Implement `save_layout( int $user_id, array $widget_ids ) : bool` — validate all IDs are in the known set and array length matches; JSON-encode and call `update_user_meta()`
    - Default order: `['realtime', 'page-views', 'page-search', 'file-downloads', 'country']`
    - _Requirements: 9.3, 9.4, 9.5, 9.6_

  - [ ]* 5.2 Write property tests for layout round-trip in `tests/Unit/LayoutControllerTest.php`
    - **Property 15: Layout Round-Trip Persistence**
    - **Validates: Requirements 9.3, 9.4, 9.6**

  - [ ]* 5.3 Write property test for default layout in `tests/Unit/LayoutControllerTest.php`
    - **Property 16: Default Layout for New Users**
    - **Validates: Requirements 9.5**

- [x] 6. Implement `Dashsneak_REST_Controller` class
  - [x] 6.1 Create `includes/class-dashsneak-rest-controller.php` with route registration and permission callback
    - Register routes under namespace `wp-analytics-dashboard/v1` via `rest_api_init`
    - Shared `permission_callback` checks `is_user_logged_in()` and `dashsneak_user_has_access()`
    - Return `WP_Error` with 403 status when permission check fails
    - _Requirements: 10.1, 10.2, 10.3_

  - [x] 6.2 Implement `GET /page-views` endpoint handler
    - Call `Dashsneak_GA4_Client::run_report()` with dimensions `pagePath`, `pageTitle`, metric `screenPageViews`, descending order, limit 10, date range last 30 days
    - Apply transient cache with md5-based key, 5-minute TTL
    - Return JSON with `data` array and `cached_at` ISO 8601 timestamp
    - On GA4 error return 500 with message "Unable to load page views data"
    - _Requirements: 4.1, 4.2, 4.4, 4.5, 10.4, 10.5_

  - [x] 6.3 Implement `GET /page-search` endpoint handler
    - Validate `q` parameter is at least 2 characters; return 400 with "Please enter at least 2 characters" if not
    - Call `run_report()` with `pagePath` dimension filter containing the query, metric `screenPageViews`, last 30 days
    - Return matching page paths and view counts; "No results found for the given search term." if empty
    - On GA4 error return "Unable to retrieve search results."
    - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5, 5.6_

  - [x] 6.4 Implement `GET /file-downloads` endpoint handler
    - Call `run_report()` with `eventName` filter `file_download`, `linkUrl` dimension, `eventCount` metric, descending, limit 10, last 30 days
    - Apply transient cache with 5-minute TTL
    - Return JSON with `data` array and `cached_at` timestamp
    - On GA4 error return "Unable to load file download data."
    - _Requirements: 6.1, 6.2, 6.3, 6.4, 6.5_

  - [x] 6.5 Implement `GET /country-analytics` endpoint handler
    - Call `run_report()` with `country` dimension, `sessions` metric, descending, limit 10, last 30 days
    - Apply transient cache with 5-minute TTL
    - Return JSON with `data` array and `cached_at` timestamp
    - On GA4 error return "Unable to load country data."
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5_

  - [x] 6.6 Implement `GET /realtime` endpoint handler
    - Call `Dashsneak_GA4_Client::run_realtime_report()` with `unifiedScreenName` dimension, `activeUsers` metric
    - No caching — always call GA4 API
    - Return `activeUsers` total and `topPages` array (max 5 entries)
    - On GA4 error return "Unable to load realtime data"
    - _Requirements: 8.1, 8.2, 8.4, 8.5, 10.6_

  - [x] 6.7 Implement `POST /layout` endpoint handler
    - Delegate to `Dashsneak_Layout_Controller::save_layout()` with current user ID and request body `layout` array
    - Return 400 with "Invalid widget layout provided." on validation failure
    - _Requirements: 9.3, 9.6_

- [x] 7. Checkpoint — REST endpoints and GA4 client
  - Ensure all tests pass, ask the user if questions arise.

- [x] 8. Write integration tests for REST endpoints
  - [ ]* 8.1 Write property test for unauthorized REST requests in `tests/Integration/RestEndpointsTest.php`
    - **Property 17: Unauthorized REST Requests Return 403 Without GA4 Call**
    - **Validates: Requirements 10.2, 10.3**

  - [ ]* 8.2 Write property test for historical endpoint response ordering and limit in `tests/Integration/RestEndpointsTest.php`
    - **Property 9: Historical Endpoint Response Ordering and Limit**
    - **Validates: Requirements 4.1, 6.1, 7.1**

  - [ ]* 8.3 Write property test for error response sanitization in `tests/Integration/RestEndpointsTest.php`
    - **Property 10: Error Response Sanitization**
    - **Validates: Requirements 4.4, 5.6, 6.4, 7.4, 8.5**

  - [ ]* 8.4 Write property test for cached timestamp presence in `tests/Integration/RestEndpointsTest.php`
    - **Property 11: Cached Timestamp Presence**
    - **Validates: Requirements 4.5, 6.5, 7.5**

  - [ ]* 8.5 Write property test for page search minimum length enforcement in `tests/Integration/RestEndpointsTest.php`
    - **Property 12: Page Search Query Minimum Length Enforcement**
    - **Validates: Requirements 5.4**

  - [ ]* 8.6 Write property test for page search filter propagation in `tests/Integration/RestEndpointsTest.php`
    - **Property 13: Page Search Filter Propagation**
    - **Validates: Requirements 5.2**

  - [ ]* 8.7 Write property test for realtime response structure in `tests/Integration/RestEndpointsTest.php`
    - **Property 14: Realtime Response Structure**
    - **Validates: Requirements 8.1, 8.4**

  - [ ]* 8.8 Write property test for historical endpoint caching idempotence in `tests/Integration/RestEndpointsTest.php`
    - **Property 18: Historical Endpoint Caching Idempotence**
    - **Validates: Requirements 10.4, 10.5**

  - [ ]* 8.9 Write property test for realtime endpoint never cached in `tests/Integration/RestEndpointsTest.php`
    - **Property 19: Realtime Endpoint Never Cached**
    - **Validates: Requirements 10.6**

  - [ ]* 8.10 Write integration example tests for settings page HTML structure in `tests/Integration/SettingsPageTest.php`
    - Verify textarea, property ID input, role checkboxes, and nonce field are present in rendered output
    - _Requirements: 1.1, 2.1, 11.1_

- [x] 9. Implement `Dashsneak_Dashboard_Page` and frontend assets
  - [x] 9.1 Create `admin/class-dashsneak-dashboard-page.php`
    - Register dashboard admin page under `admin_menu`
    - Check `dashsneak_user_has_access()` before rendering; show "Access denied" notice if unauthorized
    - Enqueue `dashsneak-dashboard.js`, `dashsneak-dashboard.css`, SortableJS, and Chart.js
    - Use `wp_localize_script` to pass `restUrl`, `nonce`, `layout` (from `Dashsneak_Layout_Controller`), and widget labels — no credentials
    - _Requirements: 3.4, 3.5, 9.1, 9.4, 9.5_

  - [x] 9.2 Create `admin/css/dashsneak-dashboard.css`
    - CSS Grid layout for widget cards
    - Widget card styles with header, body, loading spinner, and error state
    - Responsive grid adjustments
    - _Requirements: 9.1_

  - [x] 9.3 Create `admin/js/dashsneak-dashboard.js`
    - On `DOMContentLoaded`: read `dashsneakData.layout`, render widget shells in layout order
    - Implement `fetchWidget( widgetId )` — call corresponding REST endpoint with nonce header, render data into widget shell
    - Page Views widget: render Chart.js bar chart with page titles and view counts
    - Page Search widget: render search input, button, and results table; enforce 2-char minimum client-side
    - File Downloads widget: render table with file URL and download count
    - Country widget: render table with country name and session count
    - Realtime widget: display total active users and top 5 pages; `setInterval` refresh every 30 seconds
    - Each widget shows "Last updated" timestamp where applicable
    - Each widget shows its specific error message on fetch failure
    - _Requirements: 4.1, 4.3, 4.4, 4.5, 5.1, 5.3, 5.4, 5.5, 6.1, 6.3, 6.5, 7.1, 7.3, 7.5, 8.1, 8.3, 8.4, 8.5_

  - [x] 9.4 Implement drag-and-drop layout with SortableJS in `dashsneak-dashboard.js`
    - Initialize SortableJS on the widget grid container
    - On drag-drop end: collect new widget order, POST to `/layout` endpoint with nonce
    - Update visual layout immediately on drop
    - _Requirements: 9.1, 9.2, 9.3_

- [x] 10. Wire everything into the existing plugin scaffold
  - [x] 10.1 Update `includes/class-dashsneak.php` `load_dependencies()` to require all new class files
    - Require `includes/dashsneak-helpers.php`
    - Require `includes/class-dashsneak-ga4-client.php`
    - Require `includes/class-dashsneak-layout-controller.php`
    - Require `includes/class-dashsneak-rest-controller.php`
    - Require `admin/class-dashsneak-settings.php`
    - Require `admin/class-dashsneak-dashboard-page.php`
    - _Requirements: Design Architecture_

  - [x] 10.2 Update `includes/class-dashsneak.php` `define_admin_hooks()` to instantiate and register hooks for `Dashsneak_Settings`, `Dashsneak_Dashboard_Page`, and `Dashsneak_REST_Controller`
    - Add `admin_menu` hooks for settings and dashboard pages
    - Add `admin_post_dashsneak_save_settings` hook
    - Add `rest_api_init` hook for REST controller
    - _Requirements: 10.1, 11.1_

- [x] 11. Final checkpoint — Full integration
  - Ensure all tests pass, ask the user if questions arise.

## Notes

- Tasks marked with `*` are optional and can be skipped for faster MVP
- Each task references specific requirements for traceability
- Checkpoints ensure incremental validation
- Property tests validate the 20 universal correctness properties from the design using eris (100 iterations minimum)
- Unit tests validate specific examples and edge cases
- All WordPress functions are mocked with Brain Monkey — no live WordPress or GA4 API calls in tests

- [x] 12. Update REST endpoints to support date range parameters
  - [x] 12.1 Add optional `startDate` and `endDate` args to historical route registrations in `Dashsneak_REST_Controller::register_routes()`
    - Register `startDate` and `endDate` as optional string args on `/page-views`, `/page-search`, `/file-downloads`, and `/country-analytics` routes
    - _Requirements: 12.7, 12.8_

  - [x] 12.2 Implement date parameter validation and defaulting in each historical endpoint handler
    - Read `startDate` and `endDate` from `$request`; default to `'30daysAgo'` / `'today'` when absent
    - Validate both params against `YYYY-MM-DD` regex when present; return `WP_Error` HTTP 400 with message `"Invalid date range parameters."` on failure
    - Pass validated dates into the `dateRanges` array of the GA4 `$params` array
    - _Requirements: 12.8, 12.9_

  - [x] 12.3 Update transient cache key generation to include `startDate` and `endDate`
    - Ensure the md5 hash input for each historical endpoint includes the resolved `startDate` and `endDate` values so different date ranges produce distinct cache keys
    - _Requirements: 12.10; Properties 21, 22_

- [x] 13. Add Date Range Filter UI to the dashboard
  - [x] 13.1 Pass `defaultStartDate` and `defaultEndDate` from PHP to JS via `wp_localize_script` in `Dashsneak_Dashboard_Page::enqueue_assets()`
    - Compute `defaultStartDate` as `date('Y-m-d', strtotime('-30 days'))` and `defaultEndDate` as `date('Y-m-d')`
    - Add both values to the `dashsneakData` array passed to `wp_localize_script`
    - _Requirements: 12.2_

  - [x] 13.2 Render the Date_Range_Filter UI above the widget grid in `dashsneak-dashboard.js`
    - On `DOMContentLoaded`, insert a toolbar `<div>` above `#dashsneak-widget-grid` containing:
      - A start-date `<input type="date">` initialised from `dashsneakData.defaultStartDate`
      - An end-date `<input type="date">` initialised from `dashsneakData.defaultEndDate`
      - An "Apply" `<button>`
      - A validation message `<div>` (hidden by default)
    - _Requirements: 12.1, 12.2_

  - [x] 13.3 Maintain `activeDateRange` state and implement client-side validation on apply
    - Initialise `activeDateRange = { startDate: dashsneakData.defaultStartDate, endDate: dashsneakData.defaultEndDate }`
    - On "Apply" click: read input values; if `startDate > endDate` show `"Start date must be before end date"` and abort; if `endDate` is in the future show `"End date cannot be in the future"` and abort
    - On valid apply: update `activeDateRange` and call `fetchWidget()` for all historical widgets (`page-views`, `page-search`, `file-downloads`, `country`)
    - _Requirements: 12.3, 12.4, 12.5_

  - [x] 13.4 Pass `startDate` and `endDate` query params in `fetchWidget()` for historical widgets only
    - Update `fetchWidget()` to append `activeDateRange.startDate` and `activeDateRange.endDate` as query parameters when calling historical endpoints
    - Ensure the `realtime` widget fetch path does NOT include date params
    - _Requirements: 12.6, 12.7_

- [x] 14. Add Export CSV button to the dashboard
  - [x] 14.1 Render the Export_Button in the dashboard toolbar in `dashsneak-dashboard.js`
    - Add an "Export CSV" `<button>` to the toolbar `<div>` alongside the date range filter
    - Add a `<div>` for the "No data available to export." message (hidden by default)
    - _Requirements: 13.1_

  - [x] 14.2 Implement `widgetStates` map and `updateExportButton()` in `dashsneak-dashboard.js`
    - Initialise `widgetStates = { 'page-views': 'loading', 'page-search': 'loading', 'file-downloads': 'loading', 'country': 'loading' }`
    - Update `widgetStates[widgetId]` to `'loading'` on fetch start, `'loaded'` on success, `'error'` on failure for all historical widgets
    - Implement `updateExportButton()`: disable the button if any historical widget is `'loading'`; disable and show "No data available to export." if all historical widgets are `'error'`; otherwise enable the button and hide the message
    - Call `updateExportButton()` after every state change
    - _Requirements: 13.5, 13.6; Properties 24_

  - [x] 14.3 Implement in-memory widget data store and populate it on successful fetches
    - Maintain a `widgetData` map (`{ widgetId: data }`) updated on each successful `fetchWidget()` response
    - Store the raw response data object for `page-views`, `file-downloads`, and `country`; store the last search results for `page-search` if present
    - _Requirements: 13.2, 13.7_

  - [x] 14.4 Implement `escapeCsvField()` and `exportCSV()` in `dashsneak-dashboard.js`
    - `escapeCsvField(value)`: if the string value contains `,`, `"`, or `\n`, wrap in double-quotes and double any internal `"` characters per RFC 4180
    - `exportCSV()`: build a CSV string from `widgetData` — for each widget with loaded data include a section label row, a column header row, and one data row per record; use `activeDateRange` for the filename `analytics-export-{startDate}-{endDate}.csv`; trigger download via a temporary `<a download>` element with a `data:text/csv;charset=utf-8` URL; make no additional API calls
    - Wire the Export_Button `click` event to `exportCSV()`
    - _Requirements: 13.2, 13.3, 13.4, 13.7, 13.8; Properties 25, 26, 27_

- [ ]* 15. Write property tests for date range and export features
  - [ ]* 15.1 Write property test for date parameter validation correctness in `tests/Unit/DateRangeValidationTest.php`
    - **Property 21: Date Parameter Validation Correctness**
    - **Validates: Requirements 12.8, 12.9**

  - [ ]* 15.2 Write property test for date range cache key independence in `tests/Unit/DateRangeValidationTest.php`
    - **Property 22: Date Range Cache Key Independence**
    - **Validates: Requirements 12.10**

  - [ ]* 15.3 Write property test for date range filter propagation in `tests/Integration/RestEndpointsTest.php`
    - **Property 23: Date Range Filter Propagation to Historical Endpoints**
    - **Validates: Requirements 12.3, 12.6, 12.7**

  - [ ]* 15.4 Write property test for export button disabled state in `tests/Unit/CsvExportTest.php`
    - **Property 24: Export Button Disabled State**
    - **Validates: Requirements 13.5, 13.6**

  - [ ]* 15.5 Write property test for CSV RFC 4180 field escaping in `tests/Unit/CsvExportTest.php`
    - **Property 25: CSV RFC 4180 Field Escaping**
    - **Validates: Requirements 13.8**

  - [ ]* 15.6 Write property test for CSV export filename in `tests/Unit/CsvExportTest.php`
    - **Property 26: CSV Export Filename**
    - **Validates: Requirements 13.4**

  - [ ]* 15.7 Write property test for CSV export containing all loaded widget data in `tests/Unit/CsvExportTest.php`
    - **Property 27: CSV Export Contains All Loaded Widget Data**
    - **Validates: Requirements 13.2, 13.3**

- [x] 16. Final checkpoint — Date range and export integration
  - Ensure all tests pass, verify date range filter and export button work end-to-end.

---

## Phase 2: New Cards, Sidebar, and Strategic Insights

- [x] 17. Extend `Dashsneak_Layout_Controller` with visibility support
  - [x] 17.1 Add `get_visibility( int $user_id ) : array` method
    - Read `wp_analytics_dashboard_visibility` user meta; JSON-decode
    - Return default visibility (all known widget IDs mapped to `true`) if absent or invalid
    - _Requirements: 16.4, 16.5_

  - [x] 17.2 Add `save_visibility( int $user_id, array $visibility_map ) : bool` method
    - Validate all keys are in the extended known widget ID set
    - Validate all values are booleans
    - JSON-encode and call `update_user_meta()`; return `false` on validation failure
    - _Requirements: 16.3, 16.8; Properties 32, 33, 34_

  - [x] 17.3 Extend `KNOWN_WIDGET_IDS` constant to include all new widget IDs
    - Add: `landing-webinars`, `landing-publications`, `landing-blogs`, `landing-ta-guide`, `landing-inclusion-resources`, `landing-perception-study`, `landing-press-releases`, `assets-webinar-replays`, `assets-publications`, `assets-blogs`, `assets-ta-guide`, `assets-inclusion-resources`, `assets-perception-study`, `assets-press-releases`, `highlights-top-publications`, `highlights-top-blogs`, `highlights-top-press-releases`, `highlights-traffic-sources`, `strategic-insight-summary`
    - Update `save_layout()` to accept any subset of the extended set (not require exact permutation of all IDs — layout may contain only visible cards)
    - _Requirements: 16.3_

  - [ ]* 17.4 Write property tests for visibility round-trip in `tests/Unit/LayoutControllerTest.php`
    - **Property 32: Visibility Round-Trip Persistence**
    - **Validates: Requirements 16.3, 16.4**

  - [ ]* 17.5 Write property test for default visibility in `tests/Unit/LayoutControllerTest.php`
    - **Property 33: Default Visibility for New Users**
    - **Validates: Requirements 16.5**

  - [ ]* 17.6 Write property test for visibility map validation in `tests/Unit/LayoutControllerTest.php`
    - **Property 34: Visibility Map Validation Rejects Unknown Widget IDs**
    - **Validates: Requirements 16.4**

- [x] 18. Extend `POST /layout` REST endpoint to accept visibility
  - [x] 18.1 Update `Dashsneak_REST_Controller::save_layout()` handler
    - Read optional `visibility` parameter from request body
    - If present, delegate to `Dashsneak_Layout_Controller::save_visibility()`; return 400 with `"Invalid visibility map provided."` on failure
    - Layout array validation remains unchanged
    - _Requirements: 16.8_

- [x] 19. Add new REST endpoints for landing page views and aggregate asset views
  - [x] 19.1 Implement `GET /landing-page-views` endpoint handler
    - Register route with `page`, `startDate`, `endDate` args
    - Validate `page` against known slugs; return 400 with `"Invalid page parameter."` on failure
    - Map slug to `pagePath` prefix; call `run_report()` with `BEGINS_WITH` filter, `screenPageViews` metric, date range
    - Apply 5-minute transient cache; return `{ "views": <int>, "page": "<slug>", "cached_at": "<iso>" }`
    - On GA4 error return 500 with `"Unable to load landing page views data."`
    - _Requirements: 14.2, 14.3, 14.5; Properties 28, 30_

  - [x] 19.2 Implement `GET /aggregate-asset-views` endpoint handler
    - Register route with `section`, `startDate`, `endDate` args
    - Validate `section` against known slugs; return 400 with `"Invalid section parameter."` on failure
    - Map section to event filter strategy (see design); call `run_report()` with appropriate filters, `eventCount` metric, date range; sum all rows
    - Apply 5-minute transient cache; return `{ "totalClicks": <int>, "section": "<slug>", "cached_at": "<iso>" }`
    - On GA4 error return 500 with `"Unable to load asset views data."`
    - _Requirements: 15.2, 15.3, 15.5; Properties 29, 31_

  - [ ]* 19.3 Write property tests for landing page views slug validation in `tests/Integration/RestEndpointsTest.php`
    - **Property 28: Landing Page Views Endpoint Slug Validation**
    - **Validates: Requirements 14.3**

  - [ ]* 19.4 Write property test for landing page views pagePath filter in `tests/Integration/RestEndpointsTest.php`
    - **Property 30: Landing Page Views pagePath Filter Correctness**
    - **Validates: Requirements 14.2**

  - [ ]* 19.5 Write property tests for aggregate asset views slug validation in `tests/Integration/RestEndpointsTest.php`
    - **Property 29: Aggregate Asset Views Endpoint Slug Validation**
    - **Validates: Requirements 15.3**

  - [ ]* 19.6 Write property test for aggregate asset views event filter in `tests/Integration/RestEndpointsTest.php`
    - **Property 31: Aggregate Asset Views Event Filter Correctness**
    - **Validates: Requirements 15.2**

- [x] 20. Add new REST endpoints for key highlights
  - [x] 20.1 Implement `GET /top-content` endpoint handler
    - Register route with `type`, `startDate`, `endDate` args
    - Validate `type` against `publications`, `blogs`, `press-releases`; return 400 with `"Invalid type parameter."` on failure
    - Map type to `pagePath` prefix; call `run_report()` with `pagePath`, `pageTitle` dimensions, `screenPageViews` metric, descending, limit 5, date range
    - Apply 5-minute transient cache; return `{ "data": [...], "cached_at": "<iso>" }`
    - On GA4 error return 500 with `"Unable to load top content data."`
    - _Requirements: 18.4, 18.5; Property 38_

  - [x] 20.2 Implement `GET /traffic-sources` endpoint handler
    - Register route with `startDate`, `endDate` args
    - Call `run_report()` with `sessionSource`, `sessionMedium` dimensions, `sessions` metric, date range
    - Apply 5-minute transient cache; return `{ "data": [...], "cached_at": "<iso>" }`
    - On GA4 error return 500 with `"Unable to load traffic source data."`
    - _Requirements: 18.7_

  - [ ]* 20.3 Write property test for top-content type validation in `tests/Integration/RestEndpointsTest.php`
    - **Property 38: Top Content Endpoint Type Validation**
    - **Validates: Requirements 18.5**

- [x] 21. Update `Dashsneak_Dashboard_Page` to pass visibility to JS
  - [x] 21.1 Call `Dashsneak_Layout_Controller::get_visibility()` in `enqueue_assets()`
    - Add `visibility` key to the `dashsneakData` `wp_localize_script` array
    - Add all new widget labels to `widgetLabels` array
    - _Requirements: 16.4, 16.5_

- [x] 22. Implement Sidebar Card Manager in `dashsneak-dashboard.js`
  - [x] 22.1 Add `visibilityState` initialisation from `dashsneakData.visibility`
    - Initialise `visibilityState` from `dashsneakData.visibility` on `DOMContentLoaded`
    - _Requirements: 16.4, 16.5_

  - [x] 22.2 Render sidebar toggle button in toolbar
    - Add `<button id="dashsneak-sidebar-toggle">` with a "Manage Cards" label/icon to the toolbar
    - _Requirements: 16.1_

  - [x] 22.3 Build and render the sidebar panel
    - Create `<div id="dashsneak-sidebar">` with close button, heading, and scrollable checkbox list
    - Each list item: widget label + `<input type="checkbox">` checked state from `visibilityState`
    - Toggle button and close button open/close the sidebar (CSS class toggle)
    - _Requirements: 16.1, 16.7_

  - [x] 22.4 Implement visibility toggle handler
    - On checkbox change: update `visibilityState[widgetId]`, show/hide `.dashsneak-widget[data-widget-id]` in grid, call `saveLayoutAndVisibility()`
    - _Requirements: 16.2; Property 35_

  - [x] 22.5 Implement `saveLayoutAndVisibility()` replacing old layout-only POST
    - Collect current DOM order from grid; POST `{ layout: [...], visibility: { ...visibilityState } }` to `/layout`
    - Call this from both drag-drop end handler and sidebar toggle handler
    - _Requirements: 16.2, 16.3_

  - [x] 22.6 Skip fetching hidden cards on page load
    - In the initial `layout.forEach(fetchWidget)` loop, skip `fetchWidget(widgetId)` if `visibilityState[widgetId] === false`
    - _Requirements: 16.6; Property 36_

  - [ ]* 22.7 Write property test for sidebar toggle persistence in `tests/Integration/RestEndpointsTest.php`
    - **Property 35: Sidebar Toggle Persists Visibility Immediately**
    - **Validates: Requirements 16.2**

  - [ ]* 22.8 Write property test for hidden cards not fetched in `tests/Unit/LayoutControllerTest.php`
    - **Property 36: Hidden Cards Are Not Fetched**
    - **Validates: Requirements 16.6**

- [x] 23. Implement new metric card renderers in `dashsneak-dashboard.js`
  - [x] 23.1 Add new widget IDs to `endpoints` map and `historicalWidgets` array
    - Map all `landing-*` IDs to `/landing-page-views?page={slug}`
    - Map all `assets-*` IDs to `/aggregate-asset-views?section={slug}`
    - Map `highlights-top-publications`, `highlights-top-blogs`, `highlights-top-press-releases` to `/top-content?type={type}`
    - Map `highlights-traffic-sources` to `/traffic-sources`
    - Add all new IDs to `historicalWidgets`
    - Do NOT add `strategic-insight-summary` to `endpoints` or `historicalWidgets`
    - _Requirements: 14.1, 15.1, 18.1, 18.6_

  - [x] 23.2 Implement `renderLandingPageViews( body, tsEl, data )` renderer
    - Display `data.views` as a large number with the page label and "Last updated" timestamp
    - _Requirements: 14.4_

  - [x] 23.3 Implement `renderAggregateAssetViews( body, tsEl, data )` renderer
    - Display `data.totalClicks` as a large number with the section label and "Last updated" timestamp
    - _Requirements: 15.4_

  - [x] 23.4 Implement `renderTopContent( body, tsEl, data )` renderer
    - Render a ranked table with columns: Rank, Page Title, Views
    - _Requirements: 18.1, 18.2, 18.3_

  - [x] 23.5 Implement `renderTrafficSources( body, tsEl, data )` renderer
    - Bucket `data.data` rows into Newsletter, LinkedIn, Email by source/medium matching
    - Render a Chart.js bar chart with the three channel labels and session counts
    - _Requirements: 18.6, 18.7_

  - [x] 23.6 Wire new renderers into `fetchWidget()` dispatcher
    - Add cases for all new widget ID prefixes in the `switch` / dispatch logic
    - Add error messages for all new widget types to `errorMessages` map
    - _Requirements: 14.5, 15.5, 18.8_

  - [x] 23.7 Add new widget IDs to `widgetStates` initialisation
    - Initialise all new historical widget IDs to `'loading'` in `widgetStates`
    - Initialise `strategic-insight-summary` to `'pending'`
    - _Requirements: 17.2_

- [x] 24. Implement Strategic Insight Summary card in `dashsneak-dashboard.js`
  - [x] 24.1 Implement `maybeComputeInsights()` trigger function
    - Called after every `widgetStates` update
    - Check if all historical widget IDs (excluding `strategic-insight-summary`) are `'loaded'` or `'error'`
    - If true, call `computeInsights()` and render result into the summary card body
    - _Requirements: 17.2, 17.3_

  - [x] 24.2 Implement `computeInsights()` function
    - Top Performing Assets: merge all `landing-*` and `assets-*` `widgetData` values, rank by numeric count, return top 3
    - Top Formats: sum totals per content type across landing views + asset clicks, rank four types
    - Channels: read `widgetData['highlights-traffic-sources']` bucketed totals, rank Newsletter / LinkedIn / Email
    - Return structured object `{ topAssets, topFormats, topChannels }`
    - _Requirements: 17.5, 17.6, 17.7_

  - [x] 24.3 Implement `renderStrategicInsights( body, insights )` renderer
    - Render three labelled sections with `<ul>` bullet lists
    - If `insights` is null (all source cards errored), render "Insufficient data to generate insights."
    - _Requirements: 17.1, 17.8_

  - [ ]* 24.4 Write property test for strategic insight no REST calls in `tests/Integration/RestEndpointsTest.php`
    - **Property 37: Strategic Insight Summary Never Makes REST Calls**
    - **Validates: Requirements 17.4**

- [x] 25. Add sidebar and new card CSS to `dashsneak-dashboard.css`
  - [x] 25.1 Add sidebar panel styles
    - Fixed right-side panel, `width: 320px`, slide-in CSS transition (`transform: translateX(100%)` → `translateX(0)`)
    - Semi-transparent backdrop overlay when sidebar is open
    - Sidebar toggle button style in toolbar
    - _Requirements: 16.1_

  - [x] 25.2 Add large metric number style for landing page and asset views cards
    - Reuse `.dashsneak-realtime-count` pattern or add `.dashsneak-metric-count` class
    - _Requirements: 14.4, 15.4_

  - [x] 25.3 Add Strategic Insight Summary card styles
    - Three-section layout with section headings and `<ul>` bullet lists
    - _Requirements: 17.1_

- [x] 26. Checkpoint — Phase 2 integration
  - Verify all new REST endpoints respond correctly with mocked GA4 data
  - Verify sidebar opens/closes and toggles persist via `/layout` POST
  - Verify new metric cards render with correct data
  - Verify Strategic Insight Summary computes after all cards load
  - Ensure all existing tests still pass

## Notes (Phase 2)

- Tasks marked with `*` are optional property-based tests and can be skipped for faster delivery
- All new REST endpoints follow the same date validation, caching, and permission patterns as existing endpoints
- The `save_layout()` validation is relaxed in task 17.3 to accept any valid subset of known IDs (not a strict permutation), since users may hide cards and the layout only contains visible cards
- The Strategic Insight Summary card is purely client-side computed — no PHP changes needed beyond the new widget ID being in the known set
- GA4 event tracking for aggregate asset views depends on the site having GA4 enhanced measurement or custom events configured for outbound clicks and file downloads; the endpoint returns 0 if no matching events exist
