<?php
/**
 * @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE
 */
return [
    'pluginVersion' => 'v1.0.6',
    'pluginName' => 'zenX Structured Data',
    'pluginDescription' => 'Schema.org JSON-LD structured data: Product with Offer, VideoObject for enabled product videos, BreadcrumbList, Organization, LocalBusiness, FAQPage, and product Review/AggregateRating, plus WebSite SearchAction. Settings in Tools > Structured Data.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'minZcVersion' => '2.0.0',
    'zcVersions' => ['v200', 'v201', 'v202', 'v210', 'v211', 'v220', 'v221', 'v222', 'v223'],
    'changelog' => 'v1.0.6 2026-12-30: VideoObject schema for enabled product videos (YouTube, Vimeo and uploaded files; multiple videos emit multiple VideoObjects), behind a Schema Types toggle defaulting on and guarded when the product-videos plugin/table is absent. v1.0.5 2026-12-30: direct-access guards on plugin PHP files (typing a plugin file URL now shows Illegal Access instead of a server error); uninstall configuration-group cleanup. v1.0.4 2026-12-26: Product schema sku/mpn identifiers no longer contain whitespace - Google Merchant listings reject a sku with spaces (Search Console: Invalid value in field sku) and model numbers legitimately contain them, so schema sku/mpn join words with hyphens (ECO 399-4G becomes ECO-399-4G); stored model/MPN data unchanged. Manifest zcVersions completed to all nine claimed releases (v200-v223) and minZcVersion 2.0.0 added. No settings or data changes. v1.0.3 2026-12-23: compatibility widened to Zen Cart 2.0.0-2.2.3 (manifest zcVersions now v200/v201/v210/v221/v222/v223; installer configuration key writes/deletes now fall back to direct DB writes on 2.0.0; no settings or data changes). v1.0.2 2026-12-21: admin layout cleanup only (tabs, cards, search, sticky save) - no settings, handler or schema output changes; v1.0.1 2026-12-17: renamed to zenX (ZenxStructuredData folder, zenx_structured_data admin page/functions; ZENX_SD_* settings dual-read legacy JNS_ keys), with installer migration from the pre-rename registration, admin page and stored setting helpers - settings, tables and data preserved, delete the old plugin folder after installing; v1.0.0 initial release 2026-12-10',
    'pluginGroups' => [],
];
