# zenX Structured Data — Instructions

## Install
1. Copy `ZenxStructuredData` into `zc_plugins/` so the plugin lives at
   `zc_plugins/ZenxStructuredData/v1.0.2/`.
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
Offer), Review/AggregateRating from approved reviews, BreadcrumbList,
Organization, LocalBusiness, FAQPage, and WebSite SearchAction.
Optional product columns (barcode, MAP fields) are used only when
your store has them.

## Uninstall / purge
Uninstall removes the admin page and settings; there are no plugin
tables to purge.

## License
GPL-2.0 — see LICENSE.
