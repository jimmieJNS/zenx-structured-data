<?php
/**
 * @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE
 */
return [
    'pluginVersion' => 'v1.0.2',
    'pluginName' => 'zenX Structured Data',
    'pluginDescription' => 'Schema.org JSON-LD structured data: Product with Offer, BreadcrumbList, Organization, LocalBusiness, FAQPage, and product Review/AggregateRating, plus WebSite SearchAction. Settings in Tools > Structured Data.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v220', 'v221', 'v222'],
    'changelog' => 'v1.0.2 2026-12-21: admin layout cleanup only (tabs, cards, search, sticky save) - no settings, handler or schema output changes; v1.0.1 2026-12-17: renamed to zenX (ZenxStructuredData folder, zenx_structured_data admin page/functions; ZENX_SD_* settings dual-read legacy JNS_ keys), with installer migration from the pre-rename registration, admin page and stored setting helpers - settings, tables and data preserved, delete the old plugin folder after installing; v1.0.0 initial release 2026-12-10',
    'pluginGroups' => [],
];
