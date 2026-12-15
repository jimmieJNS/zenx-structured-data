<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    public static function settingDefs()
    {
        // key => [title, default]. Generic/universal defaults; a store
        // fills in its own business details in Tools > Structured Data.
        return [
            'JNS_SD_ENABLED' => ['Structured Data Enabled', '1'],
            'JNS_SD_PRODUCT' => ['Product + Offer Schema', '1'],
            'JNS_SD_BREADCRUMB' => ['BreadcrumbList Schema', '1'],
            'JNS_SD_ORGANIZATION' => ['Organization Schema', '1'],
            'JNS_SD_LOCAL_BUSINESS' => ['LocalBusiness Schema', '1'],
            'JNS_SD_FAQ' => ['FAQPage Schema', '1'],
            'JNS_SD_REVIEW' => ['Review / AggregateRating Schema', '1'],
            'JNS_SD_WEBSITE_SEARCH' => ['WebSite SearchAction Schema', '1'],
            'JNS_SD_BUSINESS_TYPE' => ['Business Schema Type', 'LocalBusiness'],
            'JNS_SD_BUSINESS_NAME' => ['Business Name (blank = store name)', ''],
            'JNS_SD_STREET' => ['Street Address', ''],
            'JNS_SD_CITY' => ['City', ''],
            'JNS_SD_REGION' => ['State / Region', ''],
            'JNS_SD_POSTAL' => ['Postal Code', ''],
            'JNS_SD_COUNTRY' => ['Country Code', 'US'],
            'JNS_SD_PHONE' => ['Business Phone', ''],
            'JNS_SD_EMAIL' => ['Business Email', ''],
            'JNS_SD_LOGO_URL' => ['Logo URL (absolute or site-relative)', ''],
            'JNS_SD_SAME_AS' => ['sameAs Profile URLs (one per line)', ''],
            'JNS_SD_AREA_SERVED' => ['Area Served (one per line)', ''],
            'JNS_SD_PRICE_RANGE' => ['Price Range (e.g. $$)', ''],
            'JNS_SD_OPENING_HOURS' => ['Opening Hours (schema format, one per line)', ''],
            'JNS_SD_GEO_LAT' => ['Geo Latitude', ''],
            'JNS_SD_GEO_LNG' => ['Geo Longitude', ''],
            'JNS_SD_FAQ_ITEMS' => ['FAQ Items (Question | Answer, one per line)', ''],
            'JNS_SD_FAQ_PAGES' => ['FAQ Pages (main_page list, comma separated)', 'index,contact_us'],
            'JNS_SD_QTY0_AVAILABILITY' => ['Zero-Quantity Availability', 'InStock'],
            'JNS_SD_PRICE_VALID_DAYS' => ['Offer Price Valid Days', '30'],
            'JNS_SD_REVIEW_LIMIT' => ['Reviews Shown In Schema', '5'],
        ];
    }

    protected function executeInstall()
    {
        global $db;
        // Resolve the configuration group by title so a preferred id already
        // used by another plugin on a vanilla store is never hijacked.
        $groupId = 0;
        $check = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
            . " WHERE configuration_group_title = 'zenX Structured Data' LIMIT 1");
        if (!$check->EOF) {
            $groupId = (int)$check->fields['configuration_group_id'];
        } else {
            $idCheck = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
                . " WHERE configuration_group_id = 906 LIMIT 1");
            if ($idCheck->EOF) {
                $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP
                    . " (configuration_group_id, configuration_group_title, configuration_group_description, sort_order, visible)"
                    . " VALUES (906, 'zenX Structured Data', 'Schema.org JSON-LD settings (Tools > Structured Data)', 906, 0)");
                $groupId = 906;
            } else {
                $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP
                    . " (configuration_group_title, configuration_group_description, sort_order, visible)"
                    . " VALUES ('zenX Structured Data', 'Schema.org JSON-LD settings (Tools > Structured Data)', 906, 0)");
                $groupId = (int)$db->Insert_ID();
            }
        }
        $db->Execute("UPDATE " . TABLE_CONFIGURATION_GROUP . " SET visible = 0 WHERE configuration_group_id = " . $groupId);
        $sort = 10;
        foreach (self::settingDefs() as $key => [$title, $default]) {
            $this->addConfigurationKey($key, [
                'configuration_title' => $title,
                'configuration_value' => $default,
                'configuration_description' => 'Managed on Tools > Structured Data.',
                'configuration_group_id' => $groupId,
                'sort_order' => $sort++,
            ]);
        }
        zen_deregister_admin_pages(['toolsJnsStructuredData']);
        zen_register_admin_page('toolsJnsStructuredData', 'BOX_TOOLS_JNS_STRUCTURED_DATA',
            'FILENAME_JNS_STRUCTURED_DATA', '', 'tools', 'Y', 21);
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key) VALUES (1, 'toolsJnsStructuredData')");
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES
            . " (profile_id, page_key) SELECT DISTINCT profile_id, 'toolsJnsStructuredData'"
            . " FROM " . TABLE_ADMIN_PAGES_TO_PROFILES
            . " WHERE page_key IN ('toolsJnsTemplateSettings', 'toolsJnsBackup')");
        parent::executeInstall();
    }

    protected function executeUninstall()
    {
        zen_deregister_admin_pages(['toolsJnsStructuredData']);
        $this->deleteConfigurationKeys(array_keys(self::settingDefs()));
        parent::executeUninstall();
    }
}
