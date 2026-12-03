# AC Print + Email
**Contributors:** absolutewebdev
**Tags:** print, email, sharing, accessibility, privacy
**Requires WordPress:** 6.0
**Requires PHP:** 7.4
**Tested up to:** 7.2
**Stable version:** 1.3.2
**License:** GPLv2 or later
**License URI:** https://www.gnu.org/licenses/gpl-2.0.html

A clean, privacy-first Print and Email toolbar for WordPress. No tracking, no third-party services, no UI bloat.

## Description

AC Print + Email adds a simple Print link and a lightweight Email dropdown to posts, pages, and archive views.

It is designed for sites that value clarity, accessibility, and user trust over analytics-heavy sharing widgets and third-party services.

The plugin uses:
* The browser’s native print dialog
* The visitor’s own email provider or mail client
* A copy-link fallback for universal compatibility

No emails are sent from your server.  
No tracking pixels are injected.  
No external APIs are required.

## Philosophy: Human-first sharing

Most sharing plugins today are built around tracking, engagement metrics, and external networks.

AC Print + Email is built around people.

This plugin follows a few simple principles:

* **Use tools users already trust**  
  Print / Save opens a clean article view. Use its print button to choose a printer or save a PDF where your browser offers that option. You can also download HTML or plain text. Email opens in the visitor’s own mail provider or app.

* **Avoid third-party services**  
  No URL shorteners, redirect chains, or external dashboards.

* **Respect privacy by default**  
  No analytics, no tracking pixels, no background requests.

* **Separate user intent**  
  Printing and emailing are distinct actions with different expectations and behaviors.

* **Stay out of the way**  
  The toolbar is minimal, theme-agnostic, and designed to blend into content.

This approach mirrors how the early web worked: direct, understandable, and user-controlled.

## Features

* Clean article view for printing or saving as PDF through the browser
* HTML and UTF-8 plain-text downloads for public, non-password-protected posts and pages
* Current-listing printing on category and tag archives
* Email options:
  - Gmail
  - Yahoo Mail
  - Outlook / Hotmail
  - AOL Mail
  - Default mail client (mailto)
  - Copy link fallback
* Fully accessible:
  - Keyboard navigation
  - Accessible names, disclosure state, and copy status
  - Screen-reader friendly feedback
* Display modes:
  - Icons + labels
  - Icons only
  - Labels only
* Per-content controls:
  - Enable on posts
  - Enable on pages
  - Enable on category archives
  - Enable on tag archives
* Placement control:
  - Automatic injection
  - Shortcode-only mode for manual placement [ac_print_email]
* Live admin preview panel
* No dependencies
* No tracking
* No advertisements

## Placement & Theme Compatibility

By default, the toolbar is automatically injected into supported content.

For older or heavily customized themes, you may prefer **Shortcode only** placement, which gives you full control over where the toolbar appears.

Use the shortcode: [ac_print_email]


This mode avoids layout conflicts and is recommended for legacy or custom templates.

## Why this plugin does NOT send email from your server

Sending email from a WordPress server introduces complexity, privacy concerns, and deliverability issues.

AC Print + Email intentionally avoids server-side email so that:
* Emails are sent by the user, not your site
* SPF and DKIM issues are avoided
* User expectations are respected
* Privacy is preserved

If you need server-side email campaigns, this plugin is not designed to replace that functionality.

## Accessibility

Accessibility is treated as a first-class feature.

The toolbar supports:
* Full keyboard navigation
* Proper focus management
* Accessible labels in Icons Only mode, visible focus, and clipboard announcements
* Screen-reader friendly labels and feedback

## Install from GitHub

1. Download and extract the [GitHub ZIP](https://github.com/absolutewebdev/AC-Print-Email/archive/refs/heads/main.zip).
2. Rename the extracted folder to `ac-print-email` and compress that folder into `ac-print-email.zip`.
3. In WordPress, go to **Plugins → Add Plugin → Upload Plugin**, choose the ZIP, and activate **AC Print + Email**. If WordPress offers to replace the existing plugin, check that the uploaded version is the one you want to install.

## Usage

The toolbar can be automatically injected into content, or placed manually using a shortcode: [ac_print_email]

Open Print / Save from a public article to print or download it. The HTML download preserves text structure and links. Images linked to the original site may require an internet connection. Interactive embeds and controls are omitted from the article view. Browser-generated PDF accessibility depends on the browser and its output.

Use Toolbar borders in the plugin settings to show or hide the borders around the Print and Email controls.


## Screenshots

1. Toolbar displayed on a post
2. Email dropdown menu
3. Clean print output
4. Plugin settings page
5. Plugin settings page live preview and shortcode

## Changelog

### 1.3.2

* Added an option to hide borders around the Print and Email controls.
* Renamed the toolbar action to Print / Save to reflect the available download formats.
* Included the author and original publication date in print, HTML, and plain-text exports.

### 1.3.1

* Fixed toolbar styling and Email menu behavior on sites serving outdated plugin assets from cache.
* Replaced the Email menu triangle with a chevron that changes direction when the menu opens.

### 1.3.0

* Added an article-only print view with browser PDF saving and HTML or plain-text downloads.
* Improved keyboard navigation, icon-only labels, focus visibility, and clipboard feedback.
* Updated email drafts to use the current site name and made the toolbar settings preview live.
* Scoped print styles to plugin actions and removed global Bootstrap-style print overrides.

### 1.2.4
* Compatibility: Updated class prefix to be plugin-specific (ACPE_) and added safe class guard to satisfy WordPress naming conventions.
* Maintenance: Minor internal housekeeping for standards compliance.

### 1.2.3
* Fixed: Auto-injected toolbar could fail to appear on single posts/pages due to global render lock.
* Improved: Removed overly aggressive duplicate-render prevention and replaced it with safer content-level checks.
* Stability: Ensured consistent toolbar output across posts, pages, archives, and shortcode placement.
* Improved: Admin preview now accurately reflects toolbar color settings

### 1.2.2
* Added Placement setting (Auto inject vs Shortcode only)
* Prevented duplicate toolbar output in custom and legacy themes
* Improved archive toolbar handling
* Hardened rendering logic for safer theme compatibility
* Minor internal refactoring for clarity and maintainability

### 1.2.1
* Improved output sanitization to meet WordPress Plugin Check requirements
* Hardened inline SVG handling and attribute allowlists
* Internal security and standards compliance improvements

### 1.2.0
* Added display mode setting (icons, labels, or both)
* Added per-taxonomy controls (categories and tags)
* Added admin preview panel
* Improved accessibility and keyboard navigation

### 1.1.0
* Initial public release


## License

This plugin is licensed under the GPLv2 or later.
