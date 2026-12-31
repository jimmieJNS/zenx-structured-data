<?php
if (!defined('IS_ADMIN_FLAG') && !is_file('includes/application_top.php')) { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
/** Tools > Structured Data: zenX schema.org JSON-LD settings. */
require 'includes/application_top.php';
global $db, $messageStack;

function zenx_sd_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function zenx_sd_values(): array
{
    global $db;
    $values = [];
    $rows = $db->Execute("SELECT configuration_key, configuration_value FROM " . TABLE_CONFIGURATION
        . " WHERE configuration_group_id = 906");
    while (!$rows->EOF) {
        $k = (string)$rows->fields['configuration_key'];
        $values[$k] = (string)$rows->fields['configuration_value'];
        // Dual-read: surface pre-rename legacy JNS_ values under ZENX_.
        if (strpos($k, 'JNS_') === 0) {
            $zenxKey = 'ZENX_' . substr($k, 4);
            if (!isset($values[$zenxKey])) $values[$zenxKey] = $values[$k];
        }
        $rows->MoveNext();
    }
    return $values;
}

function zenx_sd_save(string $key, string $value): void
{
    global $db;
    // Dual-write: keep any pre-rename legacy JNS_ row in sync.
    if (strpos($key, 'ZENX_') === 0) {
        $legacy = 'JNS_' . substr($key, 5);
        $db->Execute("UPDATE " . TABLE_CONFIGURATION . " SET configuration_value = '"
            . zen_db_input($value) . "', last_modified = NOW() WHERE configuration_key = '"
            . zen_db_input($legacy) . "'");
    }
    $check = $db->Execute("SELECT configuration_id FROM " . TABLE_CONFIGURATION
        . " WHERE configuration_key = '" . zen_db_input($key) . "' LIMIT 1");
    if ($check->EOF) {
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION
            . " (configuration_title, configuration_key, configuration_value, configuration_description,"
            . " configuration_group_id, sort_order, date_added) VALUES ('" . zen_db_input($key) . "', '"
            . zen_db_input($key) . "', '" . zen_db_input($value)
            . "', 'Managed on Tools > Structured Data.', 906, 10, NOW())");
    } else {
        $db->Execute("UPDATE " . TABLE_CONFIGURATION . " SET configuration_value = '"
            . zen_db_input($value) . "' WHERE configuration_key = '" . zen_db_input($key) . "'");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['securityToken'])
        || !hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)$_POST['securityToken'])) {
        $messageStack->add_session('Security token mismatch. Please try again.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_STRUCTURED_DATA));
    }
    foreach (['ZENX_SD_ENABLED', 'ZENX_SD_PRODUCT', 'ZENX_SD_BREADCRUMB', 'ZENX_SD_ORGANIZATION',
                 'ZENX_SD_LOCAL_BUSINESS', 'ZENX_SD_FAQ', 'ZENX_SD_REVIEW', 'ZENX_SD_WEBSITE_SEARCH',
                 'ZENX_SD_VIDEO'] as $key) {
        zenx_sd_save($key, !empty($_POST[strtolower($key)]) ? '1' : '0');
    }
    $type = (string)($_POST['zenx_sd_business_type'] ?? 'LocalBusiness');
    $allowedTypes = ['LocalBusiness', 'Store', 'HomeAndConstructionBusiness', 'HardwareStore',
        'FurnitureStore', 'GeneralContractor', 'ProfessionalService'];
    zenx_sd_save('ZENX_SD_BUSINESS_TYPE', in_array($type, $allowedTypes, true) ? $type : 'LocalBusiness');

    foreach (['ZENX_SD_BUSINESS_NAME', 'ZENX_SD_STREET', 'ZENX_SD_CITY', 'ZENX_SD_REGION', 'ZENX_SD_POSTAL',
                 'ZENX_SD_COUNTRY', 'ZENX_SD_PHONE', 'ZENX_SD_EMAIL', 'ZENX_SD_LOGO_URL', 'ZENX_SD_SAME_AS',
                 'ZENX_SD_AREA_SERVED', 'ZENX_SD_PRICE_RANGE', 'ZENX_SD_OPENING_HOURS',
                 'ZENX_SD_FAQ_ITEMS', 'ZENX_SD_FAQ_PAGES'] as $key) {
        zenx_sd_save($key, trim((string)($_POST[strtolower($key)] ?? '')));
    }
    foreach (['ZENX_SD_GEO_LAT', 'ZENX_SD_GEO_LNG'] as $key) {
        $value = trim((string)($_POST[strtolower($key)] ?? ''));
        zenx_sd_save($key, is_numeric($value) ? $value : '');
    }
    $availability = (string)($_POST['zenx_sd_qty0_availability'] ?? 'InStock');
    zenx_sd_save('ZENX_SD_QTY0_AVAILABILITY',
        in_array($availability, ['InStock', 'OutOfStock', 'PreOrder', 'BackOrder'], true) ? $availability : 'InStock');
    zenx_sd_save('ZENX_SD_PRICE_VALID_DAYS',
        (string)max(1, min(365, (int)($_POST['zenx_sd_price_valid_days'] ?? 30))));
    zenx_sd_save('ZENX_SD_REVIEW_LIMIT',
        (string)max(1, min(20, (int)($_POST['zenx_sd_review_limit'] ?? 5))));

    $db->Execute("DELETE FROM " . TABLE_DB_CACHE);
    $messageStack->add_session('Structured data settings saved.', 'success');
    zen_redirect(zen_href_link(FILENAME_ZENX_STRUCTURED_DATA));
}

$v = zenx_sd_values();
$val = static function (string $key, string $default = '') use ($v): string {
    return $v[$key] ?? $default;
};
$checked = static function (string $key) use ($val): string {
    return $val($key, '1') === '1' ? ' checked' : '';
};
$masterOn = $val('ZENX_SD_ENABLED', '1') === '1';
$typesOn = 0;
foreach (['ZENX_SD_PRODUCT', 'ZENX_SD_BREADCRUMB', 'ZENX_SD_ORGANIZATION', 'ZENX_SD_LOCAL_BUSINESS',
             'ZENX_SD_FAQ', 'ZENX_SD_REVIEW', 'ZENX_SD_WEBSITE_SEARCH', 'ZENX_SD_VIDEO'] as $typeKey) {
    if ($val($typeKey, '1') === '1') $typesOn++;
}
$faqCount = 0;
foreach (preg_split('/\r\n|\r|\n/', $val('ZENX_SD_FAQ_ITEMS')) as $faqLine) {
    if (trim($faqLine) !== '') $faqCount++;
}
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>zenX Structured Data</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
<style>
.zxsd{--zx-card:#fff;--zx-text:#1c2b3a;--zx-muted:#5b6b7b;--zx-border:#cfdbe6;--zx-head:#eef4fa;--zx-accent:#1769c2;--zx-input:#fff}
.zxsd h1{margin-bottom:8px}
.zxsd-badges{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 12px}
.zxsd-badge{display:inline-block;padding:3px 11px;border-radius:999px;font-weight:700;font-size:12px;border:1px solid var(--zx-border);background:var(--zx-head);color:var(--zx-text)}
.zxsd-badge.on{background:#e9f9ef;color:#147a39;border-color:#1a9e4b}
.zxsd-badge.off{background:#eef2f6;color:#43586b}
.zxsd-badge.warn{background:#fff4e5;color:#92400e;border-color:#d97706}
.zxsd-card{background:var(--zx-card);color:var(--zx-text);border:1px solid var(--zx-border);border-radius:10px;padding:14px 16px;margin:0 0 14px}
.zxsd-card p{color:var(--zx-text)}
.zxsd-toolbar{position:sticky;top:0;z-index:30;background:var(--zx-card);border:1px solid var(--zx-border);border-radius:10px;padding:10px 12px;margin:0 0 14px;box-shadow:0 2px 8px rgba(0,0,0,.08)}
.zxsd-tabs{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 10px}
.zxsd-tab{appearance:none;border:1px solid var(--zx-accent);background:var(--zx-card);color:var(--zx-accent);border-radius:999px;padding:7px 15px;font-weight:700;cursor:pointer}
.zxsd-tab:hover{background:var(--zx-head)}
.zxsd-tab.active{background:var(--zx-accent);color:#fff}
.zxsd-tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.zxsd-tools input[type=search]{flex:1 1 220px;max-width:420px;padding:7px 10px;border:1px solid var(--zx-border);border-radius:8px;background:var(--zx-input);color:var(--zx-text)}
.zxsd-unsaved{display:none;font-weight:700;color:#92400e}
.zxsd-unsaved.show{display:inline}
.zxsd-pane{display:none}
.zxsd-pane.active{display:block}
.zxsd.show-all .zxsd-pane{display:block}
.zxsd h2.zxsd-sec{font-size:17px;margin:0 0 4px;padding:8px 12px;background:var(--zx-head);color:var(--zx-text);border:1px solid var(--zx-border);border-radius:8px}
.zxsd-sec-help{color:var(--zx-muted);margin:8px 2px 12px}
.zxsd-row{display:grid;grid-template-columns:290px 1fr;gap:8px 18px;padding:10px 2px;border-bottom:1px solid var(--zx-border);align-items:start}
.zxsd-row:last-child{border-bottom:0}
.zxsd-label{font-weight:700;color:var(--zx-text)}
.zxsd-help{display:block;font-weight:400;color:var(--zx-muted);font-size:12px;margin-top:3px;line-height:1.45}
.zxsd-field input[type=text],.zxsd-field input[type=number],.zxsd-field select,.zxsd-field textarea{max-width:100%;padding:7px 9px;border:1px solid var(--zx-border);border-radius:8px;background:var(--zx-input);color:var(--zx-text)}
.zxsd-field label{font-weight:400;color:var(--zx-text);margin-right:14px}
.zxsd-empty{display:none}
@media(max-width:760px){.zxsd-row{grid-template-columns:1fr}}
@media (prefers-color-scheme:dark){
.zxsd{--zx-card:#232b35;--zx-text:#e8eef5;--zx-muted:#a9b8c7;--zx-border:#3d4c5e;--zx-head:#2b3644;--zx-accent:#5b9bd9;--zx-input:#1b222c}
.zxsd-badge.on{background:#14301f;color:#7ee2a3;border-color:#1a9e4b}
.zxsd-badge.off{background:#2b3644;color:#c3d2e0}
.zxsd-badge.warn{background:#3a2a12;color:#f5c177;border-color:#d97706}
.zxsd-tab.active{background:#2f6fb3;color:#fff}
.zxsd-unsaved{color:#f5c177}
}
html[data-theme="dark"] .zxsd,body.dark .zxsd{--zx-card:#232b35;--zx-text:#e8eef5;--zx-muted:#a9b8c7;--zx-border:#3d4c5e;--zx-head:#2b3644;--zx-accent:#5b9bd9;--zx-input:#1b222c}
html[data-theme="dark"] .zxsd .zxsd-badge.on,body.dark .zxsd .zxsd-badge.on{background:#14301f;color:#7ee2a3}
html[data-theme="dark"] .zxsd .zxsd-badge.warn,body.dark .zxsd .zxsd-badge.warn{background:#3a2a12;color:#f5c177}
html[data-theme="dark"] .zxsd .zxsd-tab.active,body.dark .zxsd .zxsd-tab.active{background:#2f6fb3;color:#fff}
</style>
<noscript><style>.zxsd-pane{display:block}</style></noscript>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid zxsd" id="zxsdWrap">
<h1>zenX Structured Data (Schema.org JSON-LD) <span class="zxsd-badge">v1.0.6</span></h1>
<div class="zxsd-badges">
<span class="zxsd-badge <?php echo $masterOn ? 'on' : 'off'; ?>">Structured data <?php echo $masterOn ? 'ON' : 'off'; ?></span>
<span class="zxsd-badge <?php echo $typesOn > 0 ? 'on' : 'off'; ?>">Schema types on: <?php echo (int)$typesOn; ?> of 8</span>
<span class="zxsd-badge"><?php echo zenx_sd_e($val('ZENX_SD_BUSINESS_TYPE', 'LocalBusiness')); ?></span>
<span class="zxsd-badge <?php echo $faqCount > 0 ? 'on' : 'warn'; ?>">FAQ items: <?php echo (int)$faqCount; ?></span>
</div>
<div class="zxsd-card">
<p style="margin:0">Product + Offer, VideoObject, BreadcrumbList, Organization, LocalBusiness, FAQPage and
Review/AggregateRating markup, injected in the page head. Reviews come from
approved store reviews only; FAQ comes from the lines on the FAQ tab; videos come
from enabled product videos when that plugin is installed — nothing is invented.
Blank fields are simply left out.</p>
</div>
<div class="alert alert-<?php echo $masterOn ? 'success' : 'info'; ?>">
Structured data is <?php echo $masterOn ? 'ON' : 'OFF'; ?>; <?php echo (int)$typesOn; ?> of 8 schema types are on.
</div>

<div class="zxsd-toolbar">
<nav class="zxsd-tabs" role="tablist" aria-label="Structured Data sections">
<button type="button" class="zxsd-tab" role="tab" data-zxsd-tab="types">Schema Types</button>
<button type="button" class="zxsd-tab" role="tab" data-zxsd-tab="business">Business Identity</button>
<button type="button" class="zxsd-tab" role="tab" data-zxsd-tab="faq">FAQ</button>
<button type="button" class="zxsd-tab" role="tab" data-zxsd-tab="offers">Product Offers &amp; Reviews</button>
<button type="button" class="zxsd-tab" role="tab" data-zxsd-tab="help">Help</button>
</nav>
<div class="zxsd-tools">
<input type="search" id="zxsdSearch" placeholder="Search settings…" aria-label="Search settings">
<button type="button" class="btn btn-default" id="zxsdExpand">Expand all</button>
<button type="button" class="btn btn-default" id="zxsdCollapse" style="display:none">Collapse to tabs</button>
<span class="zxsd-unsaved" id="zxsdUnsaved">Unsaved changes</span>
<button type="submit" form="zxsdSettingsForm" class="btn btn-primary" style="margin-left:auto">Save Structured Data Settings</button>
</div>
</div>

<form id="zxsdSettingsForm" method="post" action="<?php echo zen_href_link(FILENAME_ZENX_STRUCTURED_DATA); ?>">
<input type="hidden" name="securityToken" value="<?php echo zenx_sd_e($_SESSION['securityToken'] ?? ''); ?>">

<section class="zxsd-pane zxsd-card" id="types" role="tabpanel">
<h2 class="zxsd-sec">Schema types</h2>
<p class="zxsd-sec-help">Turn each kind of schema.org markup on or off. The master switch turns all of it off at once.</p>
<?php
$toggles = [
    'ZENX_SD_ENABLED' => ['Structured data enabled (master switch)', 'Master switch for all structured data output.'],
    'ZENX_SD_PRODUCT' => ['Product + Offer (product pages)', 'Product name, description, image, SKU/model, brand, category and Offer price on product pages. Call-for-Price products get no Offer.'],
    'ZENX_SD_BREADCRUMB' => ['BreadcrumbList (category / product / manufacturer)', 'Breadcrumb trail built from the real category tree.'],
    'ZENX_SD_ORGANIZATION' => ['Organization (homepage + contact)', 'Organization markup on the homepage and contact page, from the Business Identity tab.'],
    'ZENX_SD_LOCAL_BUSINESS' => ['LocalBusiness (homepage + contact)', 'Local business markup on the homepage and contact page, from the Business Identity tab.'],
    'ZENX_SD_FAQ' => ['FAQPage (pages listed below)', 'FAQ markup from the FAQ tab, on the pages listed there. Empty FAQ list = no FAQ markup.'],
    'ZENX_SD_REVIEW' => ['Review / AggregateRating (approved reviews)', 'Inside Product, from approved reviews only. Nothing is emitted when a product has no approved reviews.'],
    'ZENX_SD_WEBSITE_SEARCH' => ['WebSite SearchAction (homepage)', 'WebSite markup with site search action on the homepage.'],
    'ZENX_SD_VIDEO' => ['VideoObject (product videos)', 'One VideoObject for each enabled product video (YouTube, Vimeo or uploaded file), using its title/poster when set. Requires the product-videos data; stores without it emit nothing. Default: On.'],
];
foreach ($toggles as $key => [$label, $help]) {
    echo '<div class="zxsd-row"><div class="zxsd-label">' . zenx_sd_e($label)
        . '<span class="zxsd-help">' . zenx_sd_e($help) . '</span></div>'
        . '<div class="zxsd-field"><label><input type="checkbox" name="' . strtolower($key) . '" value="1"'
        . $checked($key) . '> ' . zenx_sd_e($label) . '</label></div></div>';
}
?>
</section>

<section class="zxsd-pane zxsd-card" id="business" role="tabpanel">
<h2 class="zxsd-sec">Business identity</h2>
<p class="zxsd-sec-help">Your business name, address and contact details for Organization and LocalBusiness markup. Blank fields are simply left out — nothing is invented.</p>
<?php
$fields = [
    'ZENX_SD_BUSINESS_NAME' => ['Business name (blank = store name)', 'Leave blank to use the store name.', '640px'],
    'ZENX_SD_STREET' => ['Street address', 'Street address for LocalBusiness markup.', '640px'],
    'ZENX_SD_CITY' => ['City', 'City for the business address.', '360px'],
    'ZENX_SD_REGION' => ['State / region', 'State or region for the business address.', '360px'],
    'ZENX_SD_POSTAL' => ['Postal code', 'ZIP / postal code for the business address.', '200px'],
    'ZENX_SD_COUNTRY' => ['Country code', 'Country code, e.g. US.', '200px'],
    'ZENX_SD_PHONE' => ['Phone', 'Business phone number shown in markup.', '360px'],
    'ZENX_SD_EMAIL' => ['Email', 'Business email shown in markup.', '420px'],
    'ZENX_SD_LOGO_URL' => ['Logo URL', 'Absolute or site-relative logo URL.', '640px'],
    'ZENX_SD_PRICE_RANGE' => ['Price range (e.g. $$)', 'Price range symbol for LocalBusiness, e.g. $$.', '200px'],
    'ZENX_SD_GEO_LAT' => ['Geo latitude', 'Latitude for geo markup. Numbers only; anything else is saved blank.', '240px'],
    'ZENX_SD_GEO_LNG' => ['Geo longitude', 'Longitude for geo markup. Numbers only; anything else is saved blank.', '240px'],
];
foreach ($fields as $key => [$label, $help, $width]) {
    $name = strtolower($key);
    echo '<div class="zxsd-row"><div class="zxsd-label"><label for="' . $name . '">' . zenx_sd_e($label) . '</label>'
        . '<span class="zxsd-help">' . zenx_sd_e($help) . '</span></div>'
        . '<div class="zxsd-field"><input type="text" class="form-control" id="' . $name . '" name="' . $name
        . '" style="max-width:' . $width . '" value="' . zenx_sd_e($val($key)) . '"></div></div>';
}
?>
<div class="zxsd-row"><div class="zxsd-label"><label for="zenx_sd_business_type">Business schema type</label><span class="zxsd-help">The schema.org type used for the local business markup.</span></div>
<div class="zxsd-field"><select name="zenx_sd_business_type" id="zenx_sd_business_type" class="form-control" style="max-width:420px">
<?php foreach (['LocalBusiness', 'Store', 'HomeAndConstructionBusiness', 'HardwareStore',
    'FurnitureStore', 'GeneralContractor', 'ProfessionalService'] as $type) {
    echo '<option value="' . $type . '"'
        . ($val('ZENX_SD_BUSINESS_TYPE', 'LocalBusiness') === $type ? ' selected' : '')
        . '>' . $type . '</option>';
} ?>
</select></div></div>
<?php
$areas = [
    'ZENX_SD_SAME_AS' => ['sameAs profile URLs (one per line)', 'Profile URLs for this business (social pages etc.), one per line.'],
    'ZENX_SD_AREA_SERVED' => ['Area served (one per line)', 'Areas the business serves, one per line.'],
    'ZENX_SD_OPENING_HOURS' => ['Opening hours, schema format (e.g. Mo-Fr 07:30-16:00, one per line)', 'Schema.org opening hours format, one range per line, e.g. Mo-Fr 07:30-16:00.'],
];
foreach ($areas as $key => [$label, $help]) {
    $name = strtolower($key);
    echo '<div class="zxsd-row"><div class="zxsd-label"><label for="' . $name . '">' . zenx_sd_e($label) . '</label>'
        . '<span class="zxsd-help">' . zenx_sd_e($help) . '</span></div>'
        . '<div class="zxsd-field"><textarea class="form-control" rows="4" id="' . $name . '" name="' . $name
        . '" style="max-width:760px">' . zenx_sd_e($val($key)) . '</textarea></div></div>';
}
?>
</section>

<section class="zxsd-pane zxsd-card" id="faq" role="tabpanel">
<h2 class="zxsd-sec">FAQ</h2>
<p class="zxsd-sec-help">One per line: <code>Question | Answer</code>. Leave empty for no FAQ markup — nothing is invented.</p>
<div class="zxsd-row"><div class="zxsd-label"><label for="zenx_sd_faq_items">FAQ items</label><span class="zxsd-help">Question | Answer, one per line.</span></div>
<div class="zxsd-field"><textarea class="form-control" rows="6" id="zenx_sd_faq_items" name="zenx_sd_faq_items" style="max-width:760px"><?php echo zenx_sd_e($val('ZENX_SD_FAQ_ITEMS')); ?></textarea></div></div>
<div class="zxsd-row"><div class="zxsd-label"><label for="zenx_sd_faq_pages">FAQ pages</label><span class="zxsd-help">main_page list, comma separated; index = homepage only.</span></div>
<div class="zxsd-field"><input type="text" class="form-control" id="zenx_sd_faq_pages" name="zenx_sd_faq_pages" style="max-width:640px"
       value="<?php echo zenx_sd_e($val('ZENX_SD_FAQ_PAGES', 'index,contact_us')); ?>"></div></div>
</section>

<section class="zxsd-pane zxsd-card" id="offers" role="tabpanel">
<h2 class="zxsd-sec">Product offers &amp; reviews</h2>
<p class="zxsd-sec-help">How product Offers and reviews are described in markup.</p>
<div class="zxsd-row"><div class="zxsd-label"><label for="zenx_sd_qty0_availability">Zero-quantity availability</label><span class="zxsd-help">Use InStock when zero-quantity products still ship from a vendor (drop-ship).</span></div>
<div class="zxsd-field"><select name="zenx_sd_qty0_availability" id="zenx_sd_qty0_availability" class="form-control" style="max-width:280px">
<?php foreach (['InStock', 'OutOfStock', 'PreOrder', 'BackOrder'] as $option) {
    echo '<option value="' . $option . '"'
        . ($val('ZENX_SD_QTY0_AVAILABILITY', 'InStock') === $option ? ' selected' : '')
        . '>' . $option . '</option>';
} ?>
</select></div></div>
<div class="zxsd-row"><div class="zxsd-label"><label for="zenx_sd_price_valid_days">Offer price valid (days)</label><span class="zxsd-help">How many days the Offer price stays valid (1–365).</span></div>
<div class="zxsd-field"><input type="number" min="1" max="365" class="form-control" id="zenx_sd_price_valid_days" name="zenx_sd_price_valid_days" style="max-width:160px"
       value="<?php echo zenx_sd_e($val('ZENX_SD_PRICE_VALID_DAYS', '30')); ?>"></div></div>
<div class="zxsd-row"><div class="zxsd-label"><label for="zenx_sd_review_limit">Reviews shown in schema</label><span class="zxsd-help">Most approved reviews included in Product markup (1–20).</span></div>
<div class="zxsd-field"><input type="number" min="1" max="20" class="form-control" id="zenx_sd_review_limit" name="zenx_sd_review_limit" style="max-width:160px"
       value="<?php echo zenx_sd_e($val('ZENX_SD_REVIEW_LIMIT', '5')); ?>"></div></div>
</section>

<section class="zxsd-pane zxsd-card" id="help" role="tabpanel">
<h2 class="zxsd-sec">Help</h2>
<p class="zxsd-sec-help">What this emits, and how to check it.</p>
<div class="zxsd-row"><div class="zxsd-label">What it emits<span class="zxsd-help">Product + Offer and one VideoObject per enabled product video on product pages, BreadcrumbList on category/product/manufacturer pages, Organization + WebSite SearchAction + LocalBusiness on the homepage, Organization + LocalBusiness on the contact page, and FAQPage on the pages chosen on the FAQ tab.</span></div>
<div class="zxsd-field"><p style="margin:0">Schema.org JSON-LD injected in the page head. No core or template files are modified.</p></div></div>
<div class="zxsd-row"><div class="zxsd-label">Prices in markup<span class="zxsd-help">Special price is used when active. Call-for-Price products get no Offer; MAP products advertise the MAP price, never the hidden price.</span></div>
<div class="zxsd-field"><p style="margin:0">Call-for-Price products get no Offer. MAP products advertise the MAP price only.</p></div></div>
<div class="zxsd-row"><div class="zxsd-label">Blank fields<span class="zxsd-help">Blank business fields and an empty FAQ list are simply left out — nothing is invented.</span></div>
<div class="zxsd-field"><p style="margin:0">Leave a field blank and it is left out of the markup.</p></div></div>
<div class="zxsd-row"><div class="zxsd-label">Check the output<span class="zxsd-help">View your homepage and a product page source and look for application/ld+json, then validate with Google's Rich Results Test.</span></div>
<div class="zxsd-field"><p style="margin:0">Look for <code>application/ld+json</code> in the homepage and product page source, then run Google's Rich Results Test.</p></div></div>
</section>

<p class="zxsd-empty" id="zxsdNoMatch">No settings match that search.</p>
<button type="submit" class="btn btn-primary">Save Structured Data Settings</button>
</form>
</div>
<script>
(function(){
  var wrap=document.getElementById('zxsdWrap');
  var tabs=[].slice.call(document.querySelectorAll('.zxsd-tab'));
  var panes=[].slice.call(document.querySelectorAll('.zxsd-pane'));
  var search=document.getElementById('zxsdSearch');
  var expandBtn=document.getElementById('zxsdExpand');
  var collapseBtn=document.getElementById('zxsdCollapse');
  var current='types';
  function show(id){
    if(!panes.some(function(p){return p.id===id;})) id='types';
    current=id;
    wrap.classList.remove('show-all');
    expandBtn.style.display=''; collapseBtn.style.display='none';
    panes.forEach(function(p){p.style.display='';p.classList.toggle('active',p.id===id);});
    tabs.forEach(function(t){var on=t.getAttribute('data-zxsd-tab')===id;t.classList.toggle('active',on);t.setAttribute('aria-selected',on?'true':'false');});
  }
  tabs.forEach(function(t){t.addEventListener('click',function(){
    var id=t.getAttribute('data-zxsd-tab');
    if(search.value){search.value='';applySearch('');}
    if(history.replaceState) history.replaceState(null,'','#'+id); else location.hash=id;
    show(id);
  });});
  expandBtn.addEventListener('click',function(){
    wrap.classList.add('show-all');
    panes.forEach(function(p){p.classList.add('active');});
    expandBtn.style.display='none'; collapseBtn.style.display='';
  });
  collapseBtn.addEventListener('click',function(){show(current);});
  function applySearch(q){
    q=(q||'').trim().toLowerCase();
    var rows=[].slice.call(document.querySelectorAll('.zxsd-row'));
    if(!q){
      rows.forEach(function(r){r.style.display='';});
      document.getElementById('zxsdNoMatch').style.display='none';
      show(current);
      return;
    }
    wrap.classList.add('show-all');
    expandBtn.style.display='none'; collapseBtn.style.display='';
    var any=false;
    panes.forEach(function(p){
      var hit=false;
      [].slice.call(p.querySelectorAll('.zxsd-row')).forEach(function(r){
        var m=r.textContent.toLowerCase().indexOf(q)>-1;
        r.style.display=m?'':'none';
        if(m) hit=true;
      });
      var headHit=(p.querySelector('.zxsd-sec')||{textContent:''}).textContent.toLowerCase().indexOf(q)>-1;
      if(headHit){hit=true;[].slice.call(p.querySelectorAll('.zxsd-row')).forEach(function(r){r.style.display='';});}
      p.classList.toggle('active',hit);
      p.style.display=hit?'':'none';
      if(hit) any=true;
    });
    document.getElementById('zxsdNoMatch').style.display=any?'none':'block';
  }
  search.addEventListener('input',function(){
    if(!search.value.trim()){panes.forEach(function(p){p.style.display='';});}
    applySearch(search.value);
  });
  var form=document.getElementById('zxsdSettingsForm');
  var dirty=false;
  function markDirty(){dirty=true;document.getElementById('zxsdUnsaved').classList.add('show');}
  form.addEventListener('input',markDirty);
  form.addEventListener('change',markDirty);
  form.addEventListener('submit',function(){dirty=false;});
  window.addEventListener('beforeunload',function(e){if(dirty){e.preventDefault();e.returnValue='';}});
  window.addEventListener('hashchange',function(){show(location.hash.replace('#',''));});
  show(location.hash.replace('#',''));
})();
</script>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
