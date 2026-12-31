# zenX Structured Data

Schema.org JSON-LD for Zen Cart 2.0.0-2.2.3, injected in the page head via the
`NOTIFY_HTML_HEAD_END` observer. No core or template files are modified.

## What it emits

- **Product + Offer** on product pages: name, description, image, SKU/model,
  MPN, GTIN (when the barcode is a valid GTIN length), brand, category,
  price (special price when active), currency, availability, price validity.
  Call-for-Price products get no Offer; MAP products advertise the MAP price,
  never the hidden price.
- **VideoObject** on product pages, one per enabled product video
  (YouTube, Vimeo, or uploaded MP4/WebM) when product-video data is
  present. Title/poster fall back only to the product name/image and
  the YouTube thumbnail; upload date and duration are emitted only
  when stored. Stores without product videos emit nothing.
- **Review / AggregateRating** inside Product, from approved reviews only.
  Nothing is emitted when a product has no approved reviews.
- **BreadcrumbList** on category, product, and manufacturer pages, built from
  the real category tree.
- **Organization + WebSite (SearchAction) + LocalBusiness** on the homepage;
  Organization + LocalBusiness on the contact page.
- **FAQPage** on the pages chosen in settings, from admin-entered
  `Question | Answer` lines. Empty FAQ list = no FAQ markup (never invented).

## Settings

Tools > zenX Structured Data: per-type on/off toggles, business name/type/address/
phone/email/logo/sameAs/area served/price range/opening hours/geo, FAQ items
and pages, zero-quantity availability, price-validity days, review limit.

Opening hours use schema.org format, one range per line, e.g.
`Mo-Fr 07:30-16:00`.

Settings are `ZENX_SD_*` on fresh installs; pre-rename `JNS_SD_*`
rows are dual-read and preserved.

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
  Guarded when the product-videos plugin/table is absent.
