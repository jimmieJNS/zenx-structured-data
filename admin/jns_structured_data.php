<?php
/** Tools > Structured Data: zenX schema.org JSON-LD settings. */
require 'includes/application_top.php';
global $db, $messageStack;

function jns_sd_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function jns_sd_values(): array
{
    global $db;
    $values = [];
    $rows = $db->Execute("SELECT configuration_key, configuration_value FROM " . TABLE_CONFIGURATION
        . " WHERE configuration_group_title = 'zenX Structured Data' LIMIT 1");
    while (!$rows->EOF) {
        $values[$rows->fields['configuration_key']] = (string)$rows->fields['configuration_value'];
        $rows->MoveNext();
    }
    return $values;
}

function jns_sd_save(string $key, string $value): void
{
    global $db;
    $check = $db->Execute("SELECT configuration_id FROM " . TABLE_CONFIGURATION
        . " WHERE configuration_key = '" . zen_db_input($key) . "' LIMIT 1");
    if ($check->EOF) {
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION
            . " (configuration_title, configuration_key, configuration_value, configuration_description,"
            . " configuration_group_id, sort_order, date_added) VALUES ('" . zen_db_input($key) . "', '"
            . zen_db_input($key) . "', '" . zen_db_input($value)
            . "', 'Managed on Tools > Structured Data.', (SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP . " WHERE configuration_group_title = 'zenX Structured Data' LIMIT 1), 10, NOW())");
    } else {
        $db->Execute("UPDATE " . TABLE_CONFIGURATION . " SET configuration_value = '"
            . zen_db_input($value) . "' WHERE configuration_key = '" . zen_db_input($key) . "'");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['securityToken'])
        || !hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)$_POST['securityToken'])) {
        $messageStack->add_session('Security token mismatch. Please try again.', 'error');
        zen_redirect(zen_href_link(FILENAME_JNS_STRUCTURED_DATA));
    }
    foreach (['JNS_SD_ENABLED', 'JNS_SD_PRODUCT', 'JNS_SD_BREADCRUMB', 'JNS_SD_ORGANIZATION',
                 'JNS_SD_LOCAL_BUSINESS', 'JNS_SD_FAQ', 'JNS_SD_REVIEW', 'JNS_SD_WEBSITE_SEARCH'] as $key) {
        jns_sd_save($key, !empty($_POST[strtolower($key)]) ? '1' : '0');
    }
    $type = (string)($_POST['jns_sd_business_type'] ?? 'LocalBusiness');
    $allowedTypes = ['LocalBusiness', 'Store', 'HomeAndConstructionBusiness', 'HardwareStore',
        'FurnitureStore', 'GeneralContractor', 'ProfessionalService'];
    jns_sd_save('JNS_SD_BUSINESS_TYPE', in_array($type, $allowedTypes, true) ? $type : 'LocalBusiness');

    foreach (['JNS_SD_BUSINESS_NAME', 'JNS_SD_STREET', 'JNS_SD_CITY', 'JNS_SD_REGION', 'JNS_SD_POSTAL',
                 'JNS_SD_COUNTRY', 'JNS_SD_PHONE', 'JNS_SD_EMAIL', 'JNS_SD_LOGO_URL', 'JNS_SD_SAME_AS',
                 'JNS_SD_AREA_SERVED', 'JNS_SD_PRICE_RANGE', 'JNS_SD_OPENING_HOURS',
                 'JNS_SD_FAQ_ITEMS', 'JNS_SD_FAQ_PAGES'] as $key) {
        jns_sd_save($key, trim((string)($_POST[strtolower($key)] ?? '')));
    }
    foreach (['JNS_SD_GEO_LAT', 'JNS_SD_GEO_LNG'] as $key) {
        $value = trim((string)($_POST[strtolower($key)] ?? ''));
        jns_sd_save($key, is_numeric($value) ? $value : '');
    }
    $availability = (string)($_POST['jns_sd_qty0_availability'] ?? 'InStock');
    jns_sd_save('JNS_SD_QTY0_AVAILABILITY',
        in_array($availability, ['InStock', 'OutOfStock', 'PreOrder', 'BackOrder'], true) ? $availability : 'InStock');
    jns_sd_save('JNS_SD_PRICE_VALID_DAYS',
        (string)max(1, min(365, (int)($_POST['jns_sd_price_valid_days'] ?? 30))));
    jns_sd_save('JNS_SD_REVIEW_LIMIT',
        (string)max(1, min(20, (int)($_POST['jns_sd_review_limit'] ?? 5))));

    $db->Execute("DELETE FROM " . TABLE_DB_CACHE);
    $messageStack->add_session('Structured data settings saved.', 'success');
    zen_redirect(zen_href_link(FILENAME_JNS_STRUCTURED_DATA));
}

$v = jns_sd_values();
$val = static function (string $key, string $default = '') use ($v): string {
    return $v[$key] ?? $default;
};
$checked = static function (string $key) use ($val): string {
    return $val($key, '1') === '1' ? ' checked' : '';
};
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>zenX Structured Data</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid">
<h1>zenX Structured Data (Schema.org JSON-LD)</h1>
<p>Product + Offer, BreadcrumbList, Organization, LocalBusiness, FAQPage and
Review/AggregateRating markup, injected in the page head. Reviews come from
approved store reviews only; FAQ comes from the lines below — nothing is invented.</p>

<form method="post" action="<?php echo zen_href_link(FILENAME_JNS_STRUCTURED_DATA); ?>">
<input type="hidden" name="securityToken" value="<?php echo jns_sd_e($_SESSION['securityToken'] ?? ''); ?>">

<h2>Schema types</h2>
<?php
$toggles = [
    'JNS_SD_ENABLED' => 'Structured data enabled (master switch)',
    'JNS_SD_PRODUCT' => 'Product + Offer (product pages)',
    'JNS_SD_BREADCRUMB' => 'BreadcrumbList (category / product / manufacturer)',
    'JNS_SD_ORGANIZATION' => 'Organization (homepage + contact)',
    'JNS_SD_LOCAL_BUSINESS' => 'LocalBusiness (homepage + contact)',
    'JNS_SD_FAQ' => 'FAQPage (pages listed below)',
    'JNS_SD_REVIEW' => 'Review / AggregateRating (approved reviews)',
    'JNS_SD_WEBSITE_SEARCH' => 'WebSite SearchAction (homepage)',
];
foreach ($toggles as $key => $label) {
    echo '<div><label><input type="checkbox" name="' . strtolower($key) . '" value="1"'
        . $checked($key) . '> ' . jns_sd_e($label) . '</label></div>';
}
?>

<h2>Business identity</h2>
<table class="table">
<?php
$fields = [
    'JNS_SD_BUSINESS_NAME' => 'Business name (blank = store name)',
    'JNS_SD_STREET' => 'Street address',
    'JNS_SD_CITY' => 'City',
    'JNS_SD_REGION' => 'State / region',
    'JNS_SD_POSTAL' => 'Postal code',
    'JNS_SD_COUNTRY' => 'Country code',
    'JNS_SD_PHONE' => 'Phone',
    'JNS_SD_EMAIL' => 'Email',
    'JNS_SD_LOGO_URL' => 'Logo URL',
    'JNS_SD_PRICE_RANGE' => 'Price range (e.g. $$)',
    'JNS_SD_GEO_LAT' => 'Geo latitude',
    'JNS_SD_GEO_LNG' => 'Geo longitude',
];
foreach ($fields as $key => $label) {
    echo '<tr><td style="width:280px">' . jns_sd_e($label) . '</td>'
        . '<td><input type="text" class="form-control" name="' . strtolower($key)
        . '" value="' . jns_sd_e($val($key)) . '"></td></tr>';
}
?>
<tr><td>Business schema type</td><td>
<select name="jns_sd_business_type" class="form-control">
<?php foreach (['LocalBusiness', 'Store', 'HomeAndConstructionBusiness', 'HardwareStore',
    'FurnitureStore', 'GeneralContractor', 'ProfessionalService'] as $type) {
    echo '<option value="' . $type . '"'
        . ($val('JNS_SD_BUSINESS_TYPE', 'LocalBusiness') === $type ? ' selected' : '')
        . '>' . $type . '</option>';
} ?>
</select></td></tr>
<?php
$areas = [
    'JNS_SD_SAME_AS' => 'sameAs profile URLs (one per line)',
    'JNS_SD_AREA_SERVED' => 'Area served (one per line)',
    'JNS_SD_OPENING_HOURS' => 'Opening hours, schema format (e.g. Mo-Fr 07:30-16:00, one per line)',
];
foreach ($areas as $key => $label) {
    echo '<tr><td>' . jns_sd_e($label) . '</td>'
        . '<td><textarea class="form-control" rows="4" name="' . strtolower($key) . '">'
        . jns_sd_e($val($key)) . '</textarea></td></tr>';
}
?>
</table>

<h2>FAQ</h2>
<p>One per line: <code>Question | Answer</code>. Leave empty for no FAQ markup.</p>
<textarea class="form-control" rows="6" name="jns_sd_faq_items"><?php echo jns_sd_e($val('JNS_SD_FAQ_ITEMS')); ?></textarea>
<p style="margin-top:8px">FAQ pages (main_page list, comma separated; index = homepage only):</p>
<input type="text" class="form-control" name="jns_sd_faq_pages"
       value="<?php echo jns_sd_e($val('JNS_SD_FAQ_PAGES', 'index,contact_us')); ?>">

<h2>Product offers &amp; reviews</h2>
<table class="table">
<tr><td style="width:280px">Zero-quantity availability</td><td>
<select name="jns_sd_qty0_availability" class="form-control">
<?php foreach (['InStock', 'OutOfStock', 'PreOrder', 'BackOrder'] as $option) {
    echo '<option value="' . $option . '"'
        . ($val('JNS_SD_QTY0_AVAILABILITY', 'InStock') === $option ? ' selected' : '')
        . '>' . $option . '</option>';
} ?>
</select>
<small>Use InStock when zero-quantity products still ship from a vendor (drop-ship).</small>
</td></tr>
<tr><td>Offer price valid (days)</td><td>
<input type="number" min="1" max="365" class="form-control" name="jns_sd_price_valid_days"
       value="<?php echo jns_sd_e($val('JNS_SD_PRICE_VALID_DAYS', '30')); ?>"></td></tr>
<tr><td>Reviews shown in schema</td><td>
<input type="number" min="1" max="20" class="form-control" name="jns_sd_review_limit"
       value="<?php echo jns_sd_e($val('JNS_SD_REVIEW_LIMIT', '5')); ?>"></td></tr>
</table>

<button type="submit" class="btn btn-primary">Save settings</button>
</form>
</div>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
