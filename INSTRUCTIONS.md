# zenX Structured Data — Instructions

## Install
1. Copy `ZenxStructuredData` into `zc_plugins/` so the plugin lives at
   `zc_plugins/ZenxStructuredData/v1.0.6/`.
2. Admin > Modules > Plugin Manager > install **zenX Structured Data**.
3. Admin > Tools > zenX Structured Data: turn each schema type on/off
   and fill in your business name/type/address/phone/email/logo,
   sameAs profiles, area served, price range, opening hours
   (schema.org format, one range per line, e.g. `Mo-Fr 07:30-16:00`),
   geo, and FAQ items (`Question | Answer`, one per line) with the
   pages they belong on. Blank fields are simply left out — nothing
   is invented.
4. View your homepage and a product page source and look for
   `application/ld+json` to confirm output, then validate with
   Google's Rich Results Test.

## What it emits
Product + Offer (special/MAP-aware; Call-for-Price products get no
Offer), one VideoObject per enabled product video (YouTube, Vimeo, or
uploaded file; nothing when no product-video data exists),
Review/AggregateRating from approved reviews, BreadcrumbList,
Organization, LocalBusiness, FAQPage, and WebSite SearchAction.
Optional product columns (barcode, MAP fields) are used only when
your store has them.

## Uninstall / purge
Uninstall removes the admin page and settings; there are no plugin
tables to purge.

## License
GPL-2.0 — see LICENSE.

## v1.0.3 (2026-12-23)

Compatibility widened to Zen Cart 2.0.0-2.2.3 (PHP 8.0+). Installer configuration key writes/deletes now fall back to direct DB writes on 2.0.0. No settings or data changes; upgrade via Plugin Manager as usual and delete the old version folder afterwards.

## v1.0.4 (2026-12-26)

Product schema `sku`/`mpn` identifiers no longer contain whitespace.
Google Merchant listings reject a `sku` with spaces (Search Console:
"Invalid value in field \"sku\""), and model numbers legitimately contain
them, so the schema identifier joins words with hyphens
(`ECO 399-4G` becomes `ECO-399-4G`). Stored model/MPN data is unchanged.
Manifest `zcVersions` completed to all nine claimed releases (2.0.0-2.2.3)
and `minZcVersion` added. No settings or data changes; upgrade via Plugin
Manager as usual and delete the old version folder afterwards.


## v1.0.5 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
- Uninstall now removes the plugin's Configuration section once its settings are deleted (a shared section is kept while another plugin still uses it), so no empty section is left behind.

## v1.0.6 (2026-12-30)

- VideoObject schema for enabled product videos, with a Schema Types
  toggle (default On). Multiple videos emit multiple VideoObjects.
