=== DashSneak ===
Contributors: infospyder
Donate link: https://infospyder.com/
Tags: analytics, google analytics, ga4, dashboard, statistics
Requires at least: 5.0
Tested up to: 6.9
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

A user-friendly Google Analytics 4 (GA4) dashboard for WordPress admins and permitted roles.

== Description ==

DashSneak brings your Google Analytics 4 data directly into the WordPress admin area. It provides a clean, customisable widget grid showing key metrics such as top pages, traffic sources, new vs returning users, and more — all without leaving your dashboard.

Key features:

* Connect via a Google Cloud service account (no OAuth flow required)
* Configurable GA4 Property ID
* Role-based access control — grant access to editors, authors, or any custom role
* Drag-and-drop widget layout saved per user
* Show/hide individual widgets
* Date range picker for all widgets

== Installation ==

1. Upload the `dashsneak` folder to the `/wp-content/plugins/` directory, or install directly through the WordPress plugin screen.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **Dashsneak > Settings** and paste your Google Cloud service account JSON key.
4. Enter your GA4 Property ID (numeric, e.g. `123456789`).
5. Optionally select which roles can view the analytics dashboard.
6. Navigate to **Dashsneak > Dashboard** to see your analytics data.

== Frequently Asked Questions ==

= Where do I get a service account JSON key? =

Create a service account in the [Google Cloud Console](https://console.cloud.google.com/), grant it the **Viewer** role on your GA4 property in Google Analytics, and download the JSON key file.

= Which roles can access the dashboard? =

Administrators always have access. You can grant access to additional roles (e.g. Editor, Author) from the Settings page.

= Is my private key stored securely? =

The key is stored in the WordPress options table. The settings page redacts the private key on display so it is never shown in plain text after saving.

== Screenshots ==

1. The analytics dashboard widget grid.
2. The settings page for credentials and role access.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release — no upgrade steps required.
