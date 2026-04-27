# Requirements Document

## Introduction

This feature replaces the client-side search filtering in each analytics card (top-pages, first-user-source, traffic-sources, new-vs-returning, blog-pages) with live API-backed search. When a user types in a card's search bar, the Dashboard sends the query string together with the active date range to the card's REST endpoint, displays a loading state while the request is in flight, and renders the API-returned results. The existing client-side `searchFn` filter is retained as a fallback only when no query is active (empty search bar).

## Glossary

- **Dashboard**: The Dashsneak analytics dashboard rendered in the WordPress admin area (`admin/js/dashsneak-dashboard.js`).
- **Card**: One of the five analytics widgets: top-pages, first-user-source, traffic-sources, new-vs-returning, blog-pages.
- **Search_Bar**: The `<input type="text">` element rendered inside each Card by `renderSearchableTable()`.
- **Active_Date_Range**: The `activeDateRange` object in the Dashboard, holding `startDate` and `endDate` values currently applied to all Cards.
- **REST_Controller**: The server-side PHP class `Dashsneak_REST_Controller` that handles all REST API requests.
- **Search_Endpoint**: The REST endpoint for a given Card that accepts a `q` query parameter in addition to `startDate` and `endDate`.
- **Debounce_Timer**: A client-side timer that delays the API call until the user has stopped typing for a configured interval.
- **Loading_State**: The visual spinner shown inside a Card body while a fetch request is in flight.
- **Search_Result**: The data array returned by the API in response to a search query.

---

## Requirements

### Requirement 1: Debounced API Search on Keystroke

**User Story:** As a dashboard user, I want the search bar in each card to query live data from the API as I type, so that I always see results that reflect the current date range rather than stale cached data.

#### Acceptance Criteria

1. WHEN a user types in a Card's Search_Bar, THE Dashboard SHALL wait 300 ms after the last keystroke before sending an API request (Debounce_Timer).
2. WHEN the Debounce_Timer fires and the search query contains at least 1 character, THE Dashboard SHALL send a GET request to the Card's Search_Endpoint with parameters `q=<query>`, `startDate=<Active_Date_Range.startDate>`, and `endDate=<Active_Date_Range.endDate>`.
3. WHEN the search query is cleared (empty string), THE Dashboard SHALL cancel any pending Debounce_Timer and render the full dataset from the most recently loaded widget data without making an API call.
4. WHILE a search API request is in flight, THE Dashboard SHALL display the Loading_State inside the Card body.
5. WHEN a search API request completes successfully, THE Dashboard SHALL replace the Card body content with the Search_Result rows rendered using the Card's existing row-builder function.
6. IF a search API request returns an error response, THEN THE Dashboard SHALL display an inline error message inside the Card body without affecting other Cards.
7. WHEN a new keystroke is received before the previous Debounce_Timer fires, THE Dashboard SHALL reset the Debounce_Timer, cancelling the previous pending call.
8. WHEN a new keystroke is received while a previous search API request is in flight, THE Dashboard SHALL abort the in-flight request before sending the new one.

---

### Requirement 2: Server-Side `q` Parameter Support on Card Endpoints

**User Story:** As a developer, I want each card's REST endpoint to accept a `q` search parameter, so that the server can filter GA4 data server-side and return only matching rows.

#### Acceptance Criteria

1. THE REST_Controller SHALL accept an optional `q` parameter (string, sanitized) on the `/top-pages`, `/first-user-source`, `/traffic-sources`, `/new-vs-returning`, and `/blog-pages` endpoints.
2. WHEN a `q` parameter is provided and is non-empty, THE REST_Controller SHALL apply a `CONTAINS` dimension filter on the primary text dimension of the endpoint (pageTitle/screenClass for top-pages and blog-pages; firstUserSource/firstUserMedium concatenation for first-user-source; sessionSource/sessionMedium concatenation for traffic-sources; date string for new-vs-returning) before querying GA4.
3. WHEN a `q` parameter is absent or empty, THE REST_Controller SHALL execute the existing query without any additional dimension filter, preserving current behaviour.
4. IF the `q` parameter value exceeds 100 characters, THEN THE REST_Controller SHALL return a 400 error with the message "Search query must not exceed 100 characters."
5. WHEN a `q` parameter is provided, THE REST_Controller SHALL NOT use the transient cache for that request, ensuring fresh results are returned.

---

### Requirement 3: Active Date Range Included in Search Requests

**User Story:** As a dashboard user, I want search results to respect the date range I have selected, so that the data I see is consistent with the rest of the dashboard.

#### Acceptance Criteria

1. WHEN the Dashboard sends a search API request, THE Dashboard SHALL include the current `Active_Date_Range.startDate` and `Active_Date_Range.endDate` values as query parameters.
2. WHEN the user changes the Active_Date_Range and a non-empty search query is present in a Card's Search_Bar, THE Dashboard SHALL re-trigger the search API request for that Card with the updated date range after the date range is applied.
3. WHEN the user changes the Active_Date_Range and the Search_Bar is empty, THE Dashboard SHALL fetch the full widget data as it currently does, with no search query parameter sent.

---

### Requirement 4: Loading State During Search

**User Story:** As a dashboard user, I want to see a loading indicator while search results are being fetched, so that I know the dashboard is working and not frozen.

#### Acceptance Criteria

1. WHEN a search API request is initiated, THE Dashboard SHALL render the Loading_State HTML inside the Card's table wrapper area.
2. WHEN the search API request completes (success or error), THE Dashboard SHALL remove the Loading_State and render the result or error message.
3. WHILE a search API request is in flight, THE Dashboard SHALL NOT disable or hide the Search_Bar, allowing the user to continue typing.

---

### Requirement 5: Empty and No-Result States

**User Story:** As a dashboard user, I want clear feedback when my search returns no results, so that I understand the query found nothing rather than assuming the dashboard is broken.

#### Acceptance Criteria

1. WHEN the search API returns an empty `data` array, THE Dashboard SHALL display the message "No results match your search." inside the Card body.
2. WHEN the search query is cleared, THE Dashboard SHALL restore the full paginated table from the last loaded widget data.
3. IF the search API returns an error, THEN THE Dashboard SHALL display "Unable to load search results." inside the Card body.

---

### Requirement 6: Pagination Reset on Search

**User Story:** As a dashboard user, I want the results page to reset to page 1 whenever I perform a new search, so that I always see results from the beginning.

#### Acceptance Criteria

1. WHEN a new search API response is rendered, THE Dashboard SHALL reset the pagination state for that Card to page 0.
2. WHEN the search query is cleared and the full dataset is restored, THE Dashboard SHALL reset the pagination state for that Card to page 0.
