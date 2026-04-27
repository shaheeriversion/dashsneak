# Requirements Document

## Introduction

The DashSneak analytics dashboard allows admin users to export all visible widget data as a CSV file via the "Export CSV" button. Currently, the exported file name already includes the active date range (e.g. `analytics-export-2025-01-01-2025-01-31.csv`), but the report content itself contains no date context. This feature adds a date stamp — reflecting the active date range used to query the data — directly into the CSV report content, so that anyone opening the file can immediately see what period the data covers without relying solely on the filename.

## Glossary

- **Dashboard**: The DashSneak WordPress admin analytics dashboard rendered by `dashsneak-dashboard.js`.
- **CSV_Exporter**: The `exportCSV` JavaScript function responsible for building and triggering the CSV file download.
- **Date_Range**: The active start and end dates selected by the user in the dashboard toolbar, stored in `activeDateRange.startDate` and `activeDateRange.endDate`.
- **Report_Header**: A metadata block written at the top of the exported CSV file, before any section data.
- **Section**: A named block of rows within the CSV representing one analytics widget (e.g. "Top Pages/Screens").

## Requirements

### Requirement 1: Date Range Header in Exported CSV

**User Story:** As an admin user, I want the exported CSV report to show the date range the data covers, so that I can understand the reporting period without relying on the filename.

#### Acceptance Criteria

1. WHEN the user clicks "Export CSV", THE CSV_Exporter SHALL prepend a Report_Header row to the CSV content containing the label `"Report Date Range"` and the active Date_Range in the format `"YYYY-MM-DD to YYYY-MM-DD"`.
2. WHEN the user clicks "Export CSV", THE CSV_Exporter SHALL insert one blank separator row between the Report_Header and the first Section.
3. THE CSV_Exporter SHALL place the Report_Header as the very first row of the exported file, before any Section data.
4. WHEN the Date_Range start date equals the end date, THE CSV_Exporter SHALL still render the Report_Header with both dates shown (e.g. `"2025-06-01 to 2025-06-01"`).

### Requirement 2: Export Filename Retains Date Stamp

**User Story:** As an admin user, I want the exported CSV filename to continue including the date range, so that files saved to disk are identifiable by period at a glance.

#### Acceptance Criteria

1. THE CSV_Exporter SHALL name the downloaded file using the pattern `analytics-export-{startDate}-{endDate}.csv` where `{startDate}` and `{endDate}` are the active Date_Range values in `YYYY-MM-DD` format.
2. WHEN the Date_Range has not been changed from the default, THE CSV_Exporter SHALL use the default start and end dates in the filename.

### Requirement 3: Date Stamp Consistency Across All Sections

**User Story:** As an admin user, I want the date stamp in the report to reflect the same period shown in the dashboard, so that the exported data is not misleading.

#### Acceptance Criteria

1. THE CSV_Exporter SHALL derive the Report_Header date values exclusively from `activeDateRange.startDate` and `activeDateRange.endDate` — the same values used to fetch widget data.
2. WHEN the user applies a new date range and then exports, THE CSV_Exporter SHALL reflect the updated Date_Range in the Report_Header, not any previously exported range.
