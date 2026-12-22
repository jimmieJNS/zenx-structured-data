# zenX Structured Data

Schema.org JSON-LD for Zen Cart 2.2.x, injected in the page head via the
`NOTIFY_HTML_HEAD_END` observer. No core or template files are modified.

## What it emits

- **Product + Offer** on product pages: name, description, image, SKU/model,
  MPN, GTIN (when the barcode is a valid GTIN length), brand, category,
  price (special price when active), currency, availability, price validity.
  Call-for-Price products get no Offer; MAP products advertise the MAP price,
  never the hidden price.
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
