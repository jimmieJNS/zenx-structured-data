# zenX Structured Data (v1.0.0)

Schema.org JSON-LD in the page head: Product with Offer, BreadcrumbList, Organization, LocalBusiness, FAQPage, product Review/AggregateRating, and WebSite SearchAction. Optional product columns (`products_barcode`, `map_enabled`/`map_price`) are used only if present.

Requirements: Zen Cart 2.2.0–2.2.2, PHP 8.x. Encapsulated plugin — no core files are edited.

## Install

1. Back up your store files and database.
2. Unzip the package and copy the `JnsStructuredData` folder into your store so the plugin files sit at exactly `zc_plugins/JnsStructuredData/v1.0.0/` (i.e. `zc_plugins/JnsStructuredData/v1.0.0/manifest.php` must exist). Do not copy the `admin/` or `catalog/` folders into your store root — encapsulated plugins load from `zc_plugins/` only.
3. In Zen Cart admin go to **Modules > Plugin Manager**, find **zenX Structured Data** (v1.0.0), and click **Install**, then make sure it shows as enabled/installed.
4. Grant the plugin's admin page (if any) to other admin profiles under Admin Access if needed; the superuser profile is granted automatically.

## Configure

Tools > Structured Data: per-schema toggles and business details (name blank = store name, address, phone, email, logo, sameAs URLs, area served, price range, opening hours, geo, FAQ items/pages, zero-quantity availability, price-valid days, review limit). Keys are `JNS_SD_*` (29 keys, hidden group `zenX Structured Data`); business fields default blank/generic — fill in your own.

## Upgrade

1. Back up files and database.
2. Copy the new version folder alongside the old one (`zc_plugins/JnsStructuredData/<new-version>/`), then in **Modules > Plugin Manager** install/upgrade to the new version. Do not uninstall first — uninstalling removes settings (see below).
3. After Plugin Manager shows the new version installed, the old version folder may be deleted.
4. Reinstalling this same version (v1.0.0): replace the files in `zc_plugins/JnsStructuredData/v1.0.0/` and re-run Install in Plugin Manager if prompted; existing data and settings are preserved (installers are idempotent and never overwrite existing configuration values).

## Uninstall

In **Modules > Plugin Manager**, click **Uninstall** for zenX Structured Data, then optionally delete the `zc_plugins/JnsStructuredData/v1.0.0/` folder. No core files were edited, so nothing else needs reverting.

### Data retained on uninstall

No plugin tables. The `zenX Structured Data` configuration group remains; all `JNS_SD_*` keys and the admin page registration are removed.

## Purge (delete retained data permanently)

Only do this after uninstalling, with a fresh database backup. In the SQL below replace `<DB_PREFIX>` with your store's table prefix from `includes/configure.php` (`DB_PREFIX`, often empty — then just remove the placeholder).

```sql
DELETE FROM `<DB_PREFIX>configuration` WHERE configuration_key LIKE 'JNS_SD_%';
DELETE FROM `<DB_PREFIX>configuration_group` WHERE configuration_group_title = 'zenX Structured Data';
```

Also remove any leftover admin-page rows if present: `DELETE FROM `<DB_PREFIX>admin_pages` WHERE page_key LIKE 'toolsJns%';` — only for this plugin's page key, and only if you are sure no other zenX plugin uses it.

## External services

None. JSON-LD is generated locally; `schema.org` URLs in the output are vocabulary identifiers, not network calls. Logo/sameAs URLs you enter are referenced in markup only.

## Notes

No core files are edited; output hooks `NOTIFY_HTML_HEAD_END`.

## License

GPL-2.0 — see LICENSE.
