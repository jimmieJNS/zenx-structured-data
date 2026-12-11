# zenX Structured Data — Instructions

Version v1.0.0 · Requires Zen Cart 2.2.0, 2.2.1 or 2.2.2 · Author: zenX

## What it does

Schema.org JSON-LD structured data for search engines: Product with Offer, BreadcrumbList, Organization, LocalBusiness, FAQPage, product Review/AggregateRating, and WebSite SearchAction. Settings live at **Tools > Structured Data**.

## Requirements

Zen Cart 2.2.x only. No other plugin required. It adds invisible JSON-LD to pages; it does not change how pages look.

## Install

1. In your Zen Cart admin, go to **Modules > Plugin Manager**.
2. If the plugin is already listed, skip to step 4. Otherwise, upload the
   plugin folder (`JnsStructuredData`) into your store's
   `zc_plugins/` directory, keeping the version folder inside it
   (`zc_plugins/JnsStructuredData/v1.0.0/`).
3. In **Modules > Plugin Manager**, find the plugin in the list and click
   **Install**. The installer creates the tables and settings it needs.
4. If your admin profile does not see the new menu item, go to
   **Admin > Admins > Admin Profiles**, edit your profile, and tick the
   new page.
5. Test on a copy of your store first if you can, and take a backup
   (files + database) before installing any plugin.

## Uninstall

Go to **Modules > Plugin Manager**, select the plugin and click
**Uninstall**. Uninstalling removes the plugin's files from the store
and its admin pages. Check the plugin's own notes below for anything
it stores in the database that uninstalling does or does not remove.

## Configure

Settings live at **Tools > Structured Data** (configuration keys start with `JNS_SD_`):
- **Structured Data Enabled** (default on), and one on/off switch per schema type: Product + Offer, BreadcrumbList, Organization, LocalBusiness, FAQPage, Review / AggregateRating, WebSite SearchAction.
- **Business Schema Type** — default `LocalBusiness`.
- **Business Name** — blank means your store name.
- **Street Address, City, State / Region, Postal Code, Country Code** (default US).
- **Business Phone, Business Email, Logo URL** (absolute or site-relative).
- **sameAs Profile URLs** — one per line (your social profiles).
- **Area Served** — one per line.
- **Price Range** — for example `$$`.
- **Opening Hours** — schema format, one per line.
- **Geo Latitude / Geo Longitude**.
- **FAQ Items** — `Question | Answer`, one per line.

## How to use it

1. Fill in your business details on **Tools > Structured Data** and save.
2. View a product page, view the page source, and check the JSON-LD block is present and correct.
3. Use Google's Rich Results Test on a product page to confirm Google reads it.

Day to day: update it when your address, hours or phone number change, and when you add FAQs.

## Notes and conflicts

Fill in only information that is true for your store. Wrong opening hours or an old phone number in structured data will be shown in search results.
## Tested on a clean store

Test-installed Dec 11, 2026 on a fresh Zen Cart 2.2.2 store with only the demo catalog. The Product schema query originally selected `products_barcode` and the Numinix MAP columns (`map_enabled`, `map_price`) unconditionally, which crashed every product page on a stock store. Fixed: those columns are only selected when they exist, with harmless stand-ins otherwise. Verified: Product JSON-LD renders on product pages with the demo catalog.

---
*zenX plugin for Zen Cart. Install on a test copy of your store first, and keep a backup.*
