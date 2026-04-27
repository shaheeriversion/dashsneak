# Requirements Document

## Introduction

A WordPress plugin that integrates with the Google Analytics Data API (via Google Cloud) to display a customizable analytics dashboard. The plugin provides role-based access control so administrators can configure which WordPress user roles can view the dashboard. The dashboard presents real-time and historical analytics data including page views, file download events, and country-based breakdowns, with drag-and-drop widgets that persist layout preferences per user session. Dashboard_Users can filter historical report widgets by a custom date range using a min/max date picker, and can export the currently displayed analytics data to a CSV file for offline analysis.

**v2 additions**: A Sidebar Card Manager lets users toggle individual cards on/off with per-user persistence. New metric cards cover NICSA landing page views, aggregate asset click/download counts, key content highlights (top publications, blogs, press releases, traffic sources), and a Strategic Insight Summary card that computes cross-card insights client-side without additional API calls.

## Glossary

- **Plugin**: The WordPress plugin described in this document, referred to as "WP Analytics Dashboard".
- **Admin**: A WordPress user with the `administrator` role who manages plugin settings.
- **Dashboard_User**: A WordPress user whose role has been granted access to the analytics dashboard by an Admin.
- **Settings_Page**: The WordPress admin settings page where Admins configure the plugin.
- **Dashboard**: The analytics dashboard page visible to Dashboard_Users.
- **Widget** / **Card**: A self-contained UI panel on the Dashboard displaying a specific analytics metric.
- **GA_API**: The Google Analytics Data API v1 accessed via Google Cloud service account credentials.
- **Service_Account**: A Google Cloud service account whose JSON key credentials are stored in the plugin settings.
- **Layout**: The arrangement and position of Widgets on the Dashboard as configured by a Dashboard_User.
- **Visibility**: A per-user map of widget IDs to boolean values indicating whether each card is shown on the Dashboard.
- **Session**: A WordPress login session for a Dashboard_User.
- **Realtime_Report**: A GA_API report using the `runRealtimeReport` endpoint returning data for the last 30 minutes.
- **Historical_Report**: A GA_API report using the `runReport` endpoint returning data for a configurable date range.
- **Date_Range_Filter**: A UI control on the Dashboard consisting of a start-date input and an end-date input that constrains the date range used by all historical report Widget requests.
- **Export_Button**: A UI control on the Dashboard that triggers a client-side download of the currently displayed historical analytics data as a CSV file.
- **CSV**: Comma-Separated Values — a plain-text tabular data format where each row is a newline-delimited record and each field is comma-delimited.
- **Sidebar_Card_Manager**: A slide-in panel opened by a toolbar icon that lets Dashboard_Users toggle individual cards on/off.
- **Landing_Page_Views_Card**: A Widget showing the total `screenPageViews` for a specific NICSA landing page path.
- **Aggregate_Asset_Views_Card**: A Widget showing the total event count (clicks or file downloads) for assets on a specific NICSA landing page.
- **Key_Highlights_Card**: A Widget showing ranked top-performing content (publications, blogs, press releases) or traffic source breakdown.
- **Strategic_Insight_Summary_Card**: A computed Widget that aggregates data from other loaded cards to surface top assets, top formats, and top engagement channels — no additional API calls.

## Requirements

### Requirement 1: Plugin Settings — Google Cloud API Credentials

**User Story:** As an Admin, I want to input and save Google Cloud service account credentials, so that the plugin can authenticate with the Google Analytics Data API.

#### Acceptance Criteria

1. THE Settings_Page SHALL provide a textarea input field for the Admin to paste the Service_Account JSON key.
2. WHEN the Admin submits the credentials form, THE Plugin SHALL validate that the submitted value is a well-formed JSON object containing the required fields: `type`, `project_id`, `private_key`, and `client_email`.
3. IF the submitted credentials JSON is malformed or missing required fields, THEN THE Settings_Page SHALL display a descriptive error message identifying the missing or invalid fields without saving the credentials.
4. WHEN valid credentials are submitted, THE Plugin SHALL store the Service_Account JSON key in the WordPress options table using WordPress nonce-protected form submission.
5. THE Plugin SHALL never expose the stored Service_Account private key in any rendered HTML output or client-side JavaScript.

---

### Requirement 2: Plugin Settings — Google Analytics Property Configuration

**User Story:** As an Admin, I want to configure the Google Analytics property ID, so that the plugin queries the correct GA4 property.

#### Acceptance Criteria

1. THE Settings_Page SHALL provide a text input field for the Admin to enter the GA4 Property ID (numeric string, e.g., `"123456789"`).
2. WHEN the Admin submits the property configuration, THE Plugin SHALL validate that the GA4 Property ID consists only of numeric characters.
3. IF the GA4 Property ID contains non-numeric characters or is empty, THEN THE Settings_Page SHALL display a descriptive error message and SHALL NOT save the value.
4. WHEN a valid GA4 Property ID is submitted, THE Plugin SHALL store it in the WordPress options table.

---

### Requirement 3: Plugin Settings — Role-Based Access Control

**User Story:** As an Admin, I want to configure which WordPress user roles can access the analytics dashboard, so that only authorized users see analytics data.

#### Acceptance Criteria

1. THE Settings_Page SHALL display a checklist of all currently registered WordPress user roles.
2. WHEN the Admin saves the role configuration, THE Plugin SHALL store the list of permitted role slugs in the WordPress options table.
3. THE Plugin SHALL always include the `administrator` role as a permitted role regardless of the saved configuration.
4. WHEN a WordPress user navigates to the Dashboard, THE Plugin SHALL verify that the current user holds at least one permitted role before rendering dashboard content.
5. IF the current user does not hold a permitted role, THEN THE Plugin SHALL display a WordPress-standard "Access denied" notice and SHALL NOT render any analytics data.

---

### Requirement 4: Dashboard — Page Views Widget

**User Story:** As a Dashboard_User, I want to see the highest-viewed pages with their view counts, so that I can identify the most popular content.

#### Acceptance Criteria

1. THE Dashboard SHALL display a Page_Views_Widget showing the top 10 pages ranked by `screenPageViews` metric from the GA_API Historical_Report for the last 30 days.
2. WHEN the Page_Views_Widget loads, THE Plugin SHALL request a Historical_Report from GA_API with dimensions `pagePath` and `pageTitle` and metric `screenPageViews`, ordered descending by `screenPageViews`, limited to 10 rows.
3. THE Page_Views_Widget SHALL render the results as a bar chart displaying page titles on one axis and view counts on the other axis.
4. IF the GA_API request fails, THEN THE Page_Views_Widget SHALL display an error message stating "Unable to load page views data" without exposing raw API error details to the Dashboard_User.
5. THE Page_Views_Widget SHALL display a "Last updated" timestamp reflecting when the data was last fetched.

---

### Requirement 5: Dashboard — Page Search Widget

**User Story:** As a Dashboard_User, I want to search for a specific page and see its view count, so that I can look up analytics for any page on demand.

#### Acceptance Criteria

1. THE Dashboard SHALL display a Page_Search_Widget containing a text input field and a search button.
2. WHEN the Dashboard_User submits a search query of at least 2 characters, THE Plugin SHALL request a Historical_Report from GA_API filtering by `pagePath` containing the search query string, returning the `screenPageViews` metric for the last 30 days.
3. THE Page_Search_Widget SHALL display the matching page paths and their corresponding `screenPageViews` counts in a tabular format.
4. IF the search query is fewer than 2 characters, THEN THE Page_Search_Widget SHALL display a validation message "Please enter at least 2 characters" and SHALL NOT submit a GA_API request.
5. IF no pages match the search query, THEN THE Page_Search_Widget SHALL display the message "No results found for the given search term."
6. IF the GA_API request fails, THEN THE Page_Search_Widget SHALL display an error message stating "Unable to retrieve search results."

---

### Requirement 6: Dashboard — File Download Events Widget

**User Story:** As a Dashboard_User, I want to see file download event counts, so that I can track how often files are being downloaded.

#### Acceptance Criteria

1. THE Dashboard SHALL display a File_Downloads_Widget showing the top 10 file download events ranked by event count.
2. WHEN the File_Downloads_Widget loads, THE Plugin SHALL request a Historical_Report from GA_API with `eventName` dimension filtered to `file_download`, `linkUrl` dimension, and `eventCount` metric for the last 30 days, ordered descending by `eventCount`, limited to 10 rows.
3. THE File_Downloads_Widget SHALL render the results as a table displaying the file URL and its corresponding download click count.
4. IF the GA_API request fails, THEN THE File_Downloads_Widget SHALL display an error message stating "Unable to load file download data."
5. THE File_Downloads_Widget SHALL display a "Last updated" timestamp reflecting when the data was last fetched.

---

### Requirement 7: Dashboard — Country Analytics Widget

**User Story:** As a Dashboard_User, I want to see analytics broken down by country, so that I can understand the geographic distribution of my audience.

#### Acceptance Criteria

1. THE Dashboard SHALL display a Country_Widget showing the top 10 countries ranked by `sessions` metric.
2. WHEN the Country_Widget loads, THE Plugin SHALL request a Historical_Report from GA_API with `country` dimension and `sessions` metric for the last 30 days, ordered descending by `sessions`, limited to 10 rows.
3. THE Country_Widget SHALL render the results as a table displaying country name and session count.
4. IF the GA_API request fails, THEN THE Country_Widget SHALL display an error message stating "Unable to load country data."
5. THE Country_Widget SHALL display a "Last updated" timestamp reflecting when the data was last fetched.

---

### Requirement 8: Dashboard — Realtime Analytics Widget

**User Story:** As a Dashboard_User, I want to see real-time analytics data, so that I can monitor current site activity.

#### Acceptance Criteria

1. THE Dashboard SHALL display a Realtime_Widget showing the current number of active users and the top 5 active pages from the GA_API Realtime_Report.
2. WHEN the Realtime_Widget loads, THE Plugin SHALL request a Realtime_Report from GA_API with `unifiedScreenName` dimension and `activeUsers` metric.
3. THE Realtime_Widget SHALL automatically refresh its data every 30 seconds without requiring a full page reload.
4. THE Realtime_Widget SHALL display the count of total active users in the last 30 minutes prominently.
5. IF the GA_API Realtime_Report request fails, THEN THE Realtime_Widget SHALL display an error message stating "Unable to load realtime data" and SHALL retry the request after 30 seconds.

---

### Requirement 9: Dashboard — Drag-and-Drop Widget Layout

**User Story:** As a Dashboard_User, I want to drag and drop widgets to customize the dashboard layout, so that I can arrange the information in the order most useful to me.

#### Acceptance Criteria

1. THE Dashboard SHALL render all Widgets in a grid layout that supports drag-and-drop repositioning.
2. WHEN a Dashboard_User drags a Widget to a new position and releases it, THE Dashboard SHALL update the visual layout to reflect the new Widget position immediately.
3. WHEN a Dashboard_User repositions a Widget, THE Plugin SHALL persist the updated Layout to server-side storage associated with the Dashboard_User's WordPress user ID.
4. WHEN a Dashboard_User begins a new Session, THE Dashboard SHALL restore the Dashboard_User's most recently saved Layout.
5. IF no saved Layout exists for a Dashboard_User, THE Dashboard SHALL render Widgets in the following default order: Realtime_Widget, Page_Views_Widget, Page_Search_Widget, File_Downloads_Widget, Country_Widget.
6. THE Plugin SHALL store each Dashboard_User's Layout as a JSON array of widget identifiers in the WordPress user meta table under the key `wp_analytics_dashboard_layout`.

---

### Requirement 10: API Proxy — Server-Side GA_API Requests

**User Story:** As a Dashboard_User, I want dashboard data to load via secure server-side requests, so that my Google Cloud credentials are never exposed in the browser.

#### Acceptance Criteria

1. THE Plugin SHALL expose WordPress REST API endpoints under the namespace `wp-analytics-dashboard/v1` to serve analytics data to the Dashboard.
2. WHEN a REST API endpoint receives a request, THE Plugin SHALL verify that the requesting WordPress user is authenticated and holds a permitted role before forwarding the request to GA_API.
3. IF the requesting user is not authenticated or does not hold a permitted role, THEN THE Plugin SHALL return an HTTP 403 response.
4. THE Plugin SHALL cache GA_API Historical_Report responses using the WordPress Transients API with a time-to-live of 5 minutes per unique query.
5. WHEN a cached response exists for a GA_API Historical_Report query, THE Plugin SHALL return the cached response without making a new GA_API request.
6. THE Plugin SHALL NOT cache GA_API Realtime_Report responses.

---

### Requirement 11: Settings Page — Access and Security

**User Story:** As an Admin, I want the plugin settings page to be accessible only to administrators, so that sensitive credentials cannot be modified by other users.

#### Acceptance Criteria

1. THE Settings_Page SHALL be registered under the WordPress admin menu and SHALL require the `manage_options` capability to access.
2. WHEN a user without the `manage_options` capability attempts to access the Settings_Page URL directly, THE Plugin SHALL respond with a WordPress-standard access denied error.
3. WHEN the Admin submits any settings form, THE Plugin SHALL validate the WordPress nonce before processing the submitted data.
4. IF the nonce validation fails, THEN THE Plugin SHALL reject the form submission and display the message "Security check failed. Please refresh the page and try again."

---

### Requirement 12: Dashboard — Date Range Filter

**User Story:** As a Dashboard_User, I want to filter the analytics data by a custom date range using a start and end date picker, so that I can analyse historical data for any time period I choose.

#### Acceptance Criteria

1. THE Dashboard SHALL display a Date_Range_Filter consisting of a start-date input and an end-date input above the widget grid.
2. THE Date_Range_Filter SHALL default to a start date of 30 days before the current date and an end date of the current date on initial page load.
3. WHEN the Dashboard_User sets a start date and an end date and applies the filter, THE Plugin SHALL re-fetch data for all historical report Widgets (Page_Views_Widget, Page_Search_Widget, File_Downloads_Widget, and Country_Widget) using the selected date range.
4. IF the Dashboard_User sets a start date that is later than the end date, THEN THE Date_Range_Filter SHALL display a validation message "Start date must be before end date" and SHALL NOT submit any GA_API requests.
5. IF the Dashboard_User sets an end date that is in the future, THEN THE Date_Range_Filter SHALL display a validation message "End date cannot be in the future" and SHALL NOT submit any GA_API requests.
6. THE Date_Range_Filter SHALL NOT affect the Realtime_Widget, which always displays live data independent of any date range selection.
7. WHEN the Dashboard_User applies a new date range, THE Plugin SHALL pass the selected start date and end date as `startDate` and `endDate` query parameters to the corresponding REST API endpoints.
8. WHEN a REST API endpoint receives `startDate` and `endDate` query parameters, THE Plugin SHALL validate that both values are well-formed dates in `YYYY-MM-DD` format before forwarding them to the GA_API.
9. IF either `startDate` or `endDate` is not a well-formed date in `YYYY-MM-DD` format, THEN THE Plugin SHALL return an HTTP 400 response with the message "Invalid date range parameters."
10. THE Plugin SHALL include the active date range values in the transient cache key so that responses for different date ranges are cached independently.

---

### Requirement 13: Dashboard — Export Analytics Data

**User Story:** As a Dashboard_User, I want to export the currently displayed analytics report data to a CSV file, so that I can analyse or share the data outside of WordPress.

#### Acceptance Criteria

1. THE Dashboard SHALL display an Export_Button that is visible to Dashboard_Users with access to the Dashboard.
2. WHEN the Dashboard_User clicks the Export_Button, THE Plugin SHALL generate a CSV file containing the data currently displayed across all historical report Widgets (Page_Views_Widget, Page_Search_Widget results if present, File_Downloads_Widget, and Country_Widget).
3. THE generated CSV file SHALL include a header row for each widget section identifying the column names, and a section label row identifying which widget the data belongs to.
4. WHEN the CSV file is generated, THE Plugin SHALL trigger a client-side file download with the filename `analytics-export-{startDate}-{endDate}.csv`, where `{startDate}` and `{endDate}` reflect the currently active Date_Range_Filter values.
5. THE Export_Button SHALL be disabled and display a loading indicator while any historical report Widget is still fetching data, and SHALL become enabled once all historical report Widgets have loaded their data.
6. IF no historical report Widget has loaded any data (e.g., all widgets are in an error state), THEN THE Export_Button SHALL remain disabled and THE Plugin SHALL display the message "No data available to export."
7. THE CSV export SHALL be performed entirely client-side using the data already loaded in the browser; THE Plugin SHALL NOT make additional GA_API or REST API requests solely for the purpose of export.
8. THE exported CSV file SHALL use UTF-8 encoding and SHALL escape any field values that contain commas, double-quotes, or newline characters according to RFC 4180.

---

### Requirement 14: Dashboard — Landing Page Views Cards

**User Story:** As a Dashboard_User, I want to see the total view count for each NICSA landing page, so that I can quickly gauge the reach of each content section.

#### Acceptance Criteria

1. THE Dashboard SHALL display a Landing_Page_Views_Card for each of the following pages: Webinars (`/webinars/`), Publications (`/publications/`), Blogs (`/blogs/`), TA Guide (`/ta-guide/`), Inclusion in Finance Resources (`/inclusion-in-finance-na-content/`), Perception Study (`/inclusion-in-finance-na-perception-study/`), and Press Releases (`/press-release/`).
2. WHEN a Landing_Page_Views_Card loads, THE Plugin SHALL request a Historical_Report from GA_API with a `pagePath` dimension filter using `BEGINS_WITH` the mapped path prefix and the `screenPageViews` metric for the active date range.
3. THE Plugin SHALL validate the `page` query parameter against the seven known slugs; IF the slug is unknown THEN the endpoint SHALL return HTTP 400 with `"Invalid page parameter."` without invoking the GA4 client.
4. THE Landing_Page_Views_Card SHALL render the total view count as a single prominent number with the page label and a "Last updated" timestamp.
5. IF the GA_API request fails, THEN THE Landing_Page_Views_Card SHALL display an error message stating "Unable to load landing page views data."
6. THE Landing_Page_Views_Card SHALL respect the active Date_Range_Filter.

---

### Requirement 15: Dashboard — Aggregate Asset Views Cards

**User Story:** As a Dashboard_User, I want to see the aggregate click or download count for assets on each NICSA landing page, so that I can measure content engagement beyond page views.

#### Acceptance Criteria

1. THE Dashboard SHALL display an Aggregate_Asset_Views_Card for each of the following sections: Webinar Replays (Watch button clicks on `/webinars/`), Publications (PDF downloads on `/publications/`), Blogs (outbound link clicks on `/blogs/`), TA Guide (file downloads for "Access the Guide"), Inclusion in Finance Resources (PDF downloads on `/inclusion-in-finance-na-content/`), Perception Study PDF (file downloads for "View the Latest Study"), and Press Releases (outbound link clicks on `/press-release/`).
2. WHEN an Aggregate_Asset_Views_Card loads, THE Plugin SHALL request a Historical_Report from GA_API using the appropriate event filter strategy for that section (see design for filter details) and the `eventCount` metric for the active date range.
3. THE Plugin SHALL validate the `section` query parameter against the seven known section slugs; IF the slug is unknown THEN the endpoint SHALL return HTTP 400 with `"Invalid section parameter."` without invoking the GA4 client.
4. THE Aggregate_Asset_Views_Card SHALL render the total event count as a single prominent number with the section label and a "Last updated" timestamp.
5. IF the GA_API request fails, THEN THE Aggregate_Asset_Views_Card SHALL display an error message stating "Unable to load asset views data."
6. THE Aggregate_Asset_Views_Card SHALL respect the active Date_Range_Filter.

---

### Requirement 16: Dashboard — Sidebar Card Manager

**User Story:** As a Dashboard_User, I want to show or hide individual dashboard cards using a sidebar panel, so that I can focus on the metrics most relevant to me.

#### Acceptance Criteria

1. THE Dashboard toolbar SHALL display a "Manage Cards" icon button that opens the Sidebar_Card_Manager panel.
2. WHEN the Dashboard_User toggles a card's checkbox in the Sidebar_Card_Manager, THE Dashboard SHALL immediately show or hide that card in the grid and SHALL persist the updated Visibility to the server.
3. THE Plugin SHALL store each Dashboard_User's Visibility as a JSON object mapping widget IDs to booleans in the WordPress user meta table under the key `wp_analytics_dashboard_visibility`.
4. WHEN a Dashboard_User begins a new Session, THE Dashboard SHALL restore the Dashboard_User's most recently saved Visibility so that previously hidden cards remain hidden.
5. IF no saved Visibility exists for a Dashboard_User, THE Dashboard SHALL default to showing all cards.
6. WHEN a card is hidden (Visibility = `false`), THE Dashboard SHALL NOT fetch data for that card on page load.
7. THE Sidebar_Card_Manager SHALL list all known widget IDs with their human-readable labels and a checkbox indicating current visibility.
8. THE `POST /layout` endpoint SHALL be extended to accept an optional `visibility` object alongside the `layout` array; IF `visibility` is provided and contains an unknown widget ID or a non-boolean value, THE endpoint SHALL return HTTP 400 with `"Invalid visibility map provided."`.

---

### Requirement 17: Dashboard — Strategic Insight Summary Card

**User Story:** As a Dashboard_User, I want a summary card that surfaces the top-performing assets, formats, and engagement channels, so that I can quickly understand what content strategy is working best.

#### Acceptance Criteria

1. THE Dashboard SHALL display a Strategic_Insight_Summary_Card that shows three sections: "Top Performing Assets", "Top Formats", and "Channels Driving Highest Engagement".
2. THE Strategic_Insight_Summary_Card SHALL display a "Waiting for data..." placeholder until all other historical cards have finished loading (reached `'loaded'` or `'error'` state).
3. WHEN all other historical cards have settled, THE Strategic_Insight_Summary_Card SHALL compute its content from the in-memory `widgetData` store without making any additional REST or GA4 API calls.
4. THE Plugin SHALL NOT register a REST endpoint for the Strategic_Insight_Summary_Card; all computation SHALL occur client-side in JavaScript.
5. THE "Top Performing Assets" section SHALL rank all Landing_Page_Views_Card and Aggregate_Asset_Views_Card values by their numeric count and display the top 3 with label and count.
6. THE "Top Formats" section SHALL sum totals per content type (webinars, publications, blogs, press-releases) across both landing page views and asset clicks and rank the four types.
7. THE "Channels Driving Highest Engagement" section SHALL read the traffic sources data, bucket results into Newsletter, LinkedIn, and Email, and rank the three channels by session count.
8. IF all source cards are in `'error'` state, THE Strategic_Insight_Summary_Card SHALL display "Insufficient data to generate insights."

---

### Requirement 18: Dashboard — Key Highlights Cards

**User Story:** As a Dashboard_User, I want to see the top-performing individual publications, blogs, and press releases, and understand which traffic channels drive the most engagement, so that I can identify high-value content and acquisition channels.

#### Acceptance Criteria

1. THE Dashboard SHALL display a Top_Publications_Card showing the top 5 publication pages ranked by `screenPageViews` for the active date range.
2. THE Dashboard SHALL display a Top_Blogs_Card showing the top 5 blog pages ranked by `screenPageViews` for the active date range.
3. THE Dashboard SHALL display a Top_Press_Releases_Card showing the top 5 press release pages ranked by `screenPageViews` for the active date range.
4. WHEN a top-content card loads, THE Plugin SHALL request a Historical_Report from GA_API with dimensions `pagePath` and `pageTitle`, metric `screenPageViews`, filtered by the appropriate `pagePath` prefix, ordered descending, limited to 5 rows.
5. THE Plugin SHALL validate the `type` query parameter on `GET /top-content` against `publications`, `blogs`, and `press-releases`; IF the type is unknown THEN the endpoint SHALL return HTTP 400 with `"Invalid type parameter."` without invoking the GA4 client.
6. THE Dashboard SHALL display a Traffic_Sources_Card showing session counts bucketed into Newsletter, LinkedIn, and Email channels as a bar chart.
7. WHEN the Traffic_Sources_Card loads, THE Plugin SHALL request a Historical_Report from GA_API with dimensions `sessionSource` and `sessionMedium` and metric `sessions` for the active date range; the JS SHALL bucket results into the three channels.
8. IF the GA_API request fails for any Key_Highlights_Card, THEN that card SHALL display an appropriate error message without exposing raw API error details.
9. All Key_Highlights_Cards SHALL respect the active Date_Range_Filter.
