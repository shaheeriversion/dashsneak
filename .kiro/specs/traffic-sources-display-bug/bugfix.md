# Bugfix Requirements Document

## Introduction

The "Traffic Sources" widget in the DashSneak analytics dashboard displays no data despite the REST API returning a valid response. The widget renders a bar chart bucketed into hardcoded categories (Newsletter, LinkedIn, Email), but the actual API data contains sources such as `(direct)`, `google`, `chatgpt.com`, `m.facebook.com`, and others — none of which match those buckets. As a result, all bucket totals remain zero and the chart appears empty to the user.

## Bug Analysis

### Current Behavior (Defect)

1.1 WHEN the `/traffic-sources` API returns a non-empty `data` array containing entries with `sessionSource` and `sessionMedium` values that do not match "linkedin", "newsletter", or medium "email" THEN the system renders a bar chart where all bucket values are zero, showing no visible data.

1.2 WHEN the traffic sources data includes common sources such as `(direct)`, `google` (organic), or referral sources like `chatgpt.com` and `m.facebook.com` THEN the system silently discards all of those sessions and displays an empty-looking chart.

### Expected Behavior (Correct)

2.1 WHEN the `/traffic-sources` API returns a non-empty `data` array THEN the system SHALL render the traffic sources chart using the actual source/medium data returned by the API, so that sessions are visible and accurately represented.

2.2 WHEN the traffic sources data includes entries with `sessionSource` and `sessionMedium` values THEN the system SHALL display each source/medium combination (or a meaningful grouping derived from the actual data) with its corresponding session count, ensuring no valid sessions are silently discarded.

### Unchanged Behavior (Regression Prevention)

3.1 WHEN the `/traffic-sources` API returns an empty `data` array THEN the system SHALL CONTINUE TO display the "No traffic source data available." message.

3.2 WHEN the `/traffic-sources` API request fails or returns an error THEN the system SHALL CONTINUE TO display the appropriate error message in the widget body.

3.3 WHEN the traffic sources widget is loaded alongside other dashboard widgets THEN the system SHALL CONTINUE TO store the fetched data in `widgetData['highlights-traffic-sources']` and update `widgetStates['highlights-traffic-sources']` to `'loaded'`, so that the Strategic Insight Summary widget can still consume the traffic data for its channel analysis.

3.4 WHEN the dashboard date range filter is applied THEN the system SHALL CONTINUE TO pass `startDate` and `endDate` parameters to the `/traffic-sources` endpoint and re-render the widget with the refreshed data.
