<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{

    /** ScriptedInstallHelpers (addConfigurationKey/deleteConfigurationKeys/
     *  addConfigurationGroup) arrived in Zen Cart 2.0.1; on 2.0.0 do the
     *  same work directly. addConfigurationGroup also changed signature:
     *  2.0.1 takes (string $title, array $properties), 2.1+ takes
     *  (array $properties). */
    private function zenxAddConfigurationKey(string $key, array $properties): void
    {
        if (method_exists($this, 'addConfigurationKey')) {
            $this->addConfigurationKey($key, $properties);
            return;
        }
        global $db;
        $exists = $db->Execute("SELECT configuration_id FROM " . TABLE_CONFIGURATION
            . " WHERE configuration_key = '" . $db->prepare_input($key) . "' LIMIT 1");
        if (!$exists->EOF) return;
        $data = ['configuration_key' => $key, 'date_added' => 'now()'];
        foreach (['configuration_title', 'configuration_value', 'configuration_description',
                  'configuration_group_id', 'sort_order', 'use_function', 'set_function',
                  'val_function'] as $field) {
            if (isset($properties[$field])) $data[$field] = $properties[$field];
        }
        zen_db_perform(TABLE_CONFIGURATION, $data);
    }

    private function zenxDeleteConfigurationKeys(array $keys): void
    {
        if (method_exists($this, 'deleteConfigurationKeys')) {
            $this->deleteConfigurationKeys($keys);
            return;
        }
        if (empty($keys)) return;
        global $db;
        $list = implode("','", array_map(static fn ($v) => $db->prepare_input((string)$v), $keys));
        $db->Execute("DELETE FROM " . TABLE_CONFIGURATION
            . " WHERE configuration_key IN ('" . $list . "')");
    }
    public static function settingDefs()
    {
        // key => [title, default]. Generic/universal defaults; a store
        // fills in its own business details in Tools > Structured Data.
        return [
            'ZENX_SD_ENABLED' => ['Structured Data Enabled', '1'],
            'ZENX_SD_PRODUCT' => ['Product + Offer Schema', '1'],
            'ZENX_SD_BREADCRUMB' => ['BreadcrumbList Schema', '1'],
            'ZENX_SD_ORGANIZATION' => ['Organization Schema', '1'],
            'ZENX_SD_LOCAL_BUSINESS' => ['LocalBusiness Schema', '1'],
            'ZENX_SD_FAQ' => ['FAQPage Schema', '1'],
            'ZENX_SD_REVIEW' => ['Review / AggregateRating Schema', '1'],
            'ZENX_SD_WEBSITE_SEARCH' => ['WebSite SearchAction Schema', '1'],
            'ZENX_SD_VIDEO' => ['VideoObject Schema (product videos)', '1'],
            'ZENX_SD_BUSINESS_TYPE' => ['Business Schema Type', 'LocalBusiness'],
            'ZENX_SD_BUSINESS_NAME' => ['Business Name (blank = store name)', ''],
            'ZENX_SD_STREET' => ['Street Address', ''],
            'ZENX_SD_CITY' => ['City', ''],
            'ZENX_SD_REGION' => ['State / Region', ''],
            'ZENX_SD_POSTAL' => ['Postal Code', ''],
            'ZENX_SD_COUNTRY' => ['Country Code', 'US'],
            'ZENX_SD_PHONE' => ['Business Phone', ''],
            'ZENX_SD_EMAIL' => ['Business Email', ''],
            'ZENX_SD_LOGO_URL' => ['Logo URL (absolute or site-relative)', ''],
            'ZENX_SD_SAME_AS' => ['sameAs Profile URLs (one per line)', ''],
            'ZENX_SD_AREA_SERVED' => ['Area Served (one per line)', ''],
            'ZENX_SD_PRICE_RANGE' => ['Price Range (e.g. $$)', ''],
            'ZENX_SD_OPENING_HOURS' => ['Opening Hours (schema format, one per line)', ''],
            'ZENX_SD_GEO_LAT' => ['Geo Latitude', ''],
            'ZENX_SD_GEO_LNG' => ['Geo Longitude', ''],
            'ZENX_SD_FAQ_ITEMS' => ['FAQ Items (Question | Answer, one per line)', ''],
            'ZENX_SD_FAQ_PAGES' => ['FAQ Pages (main_page list, comma separated)', 'index,contact_us'],
            'ZENX_SD_QTY0_AVAILABILITY' => ['Zero-Quantity Availability', 'InStock'],
            'ZENX_SD_PRICE_VALID_DAYS' => ['Offer Price Valid Days', '30'],
            'ZENX_SD_REVIEW_LIMIT' => ['Reviews Shown In Schema', '5'],
        ];
    }


    /**
     * Rename migration: releases before this version shipped under the
     * legacy plugin folder/identity named in $legacy below; this release
     * ships as ZenxStructuredData with zenx_* names throughout. Configuration keys,
     * tables, settings, data and tokens are preserved (dual-read where
     * a stored key still carries the legacy prefix). This removes the
     * legacy plugin registration (plugin_control + versions), moves
     * admin-profile access to the new page key(s), deregisters the
     * legacy admin page(s), and rewrites any stored set_function
     * strings that named legacy helpers. The legacy strings in this
     * one method exist solely to find and migrate them. After
     * installing this version the old plugin folder can be deleted.
     */
    private function migrateRenamedPlugin(): void
    {
        global $db;
        $legacy = ['unique_key' => 'JnsStructuredData', 'page_keys' => ['toolsJnsStructuredData' => 'toolsZenxStructuredData'], 'set_function' => []];
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $tableExists = function (string $t) use ($db): bool {
            $r = $db->Execute("SELECT COUNT(*) AS c FROM information_schema.TABLES"
                . " WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='" . $db->prepare_input($t) . "'");
            return (int)$r->fields['c'] > 0;
        };
        foreach (['plugin_control', 'plugin_control_versions'] as $suffix) {
            $table = $prefix . $suffix;
            if ($tableExists($table)) {
                $db->Execute("DELETE FROM " . $table
                    . " WHERE unique_key = '" . $db->prepare_input($legacy['unique_key']) . "'");
            }
        }
        $profilesTable = defined('TABLE_ADMIN_PAGES_TO_PROFILES')
            ? TABLE_ADMIN_PAGES_TO_PROFILES : $prefix . 'admin_pages_to_profiles';
        foreach ($legacy['page_keys'] as $oldKey => $newKey) {
            if ($tableExists($profilesTable)) {
                if ($newKey !== '') {
                    $db->Execute("INSERT IGNORE INTO " . $profilesTable . " (profile_id, page_key)"
                        . " SELECT profile_id, '" . $db->prepare_input($newKey) . "' FROM " . $profilesTable
                        . " WHERE page_key = '" . $db->prepare_input($oldKey) . "'");
                }
                $db->Execute("DELETE FROM " . $profilesTable
                    . " WHERE page_key = '" . $db->prepare_input($oldKey) . "'");
            }
            if (function_exists('zen_deregister_admin_pages')) {
                zen_deregister_admin_pages([$oldKey]);
            }
        }
        if (!empty($legacy['set_function'])) {
            $configTable = defined('TABLE_CONFIGURATION')
                ? TABLE_CONFIGURATION : $prefix . 'configuration';
            $rows = $db->Execute("SELECT configuration_id, set_function FROM " . $configTable
                . " WHERE set_function LIKE '%jns%'");
            while (!$rows->EOF) {
                $sf = str_replace(array_keys($legacy['set_function']),
                    array_values($legacy['set_function']),
                    (string)$rows->fields['set_function']);
                if ($sf !== (string)$rows->fields['set_function']) {
                    $db->Execute("UPDATE " . $configTable . " SET set_function = '"
                        . $db->prepare_input($sf) . "' WHERE configuration_id = "
                        . (int)$rows->fields['configuration_id']);
                }
                $rows->MoveNext();
            }
        }
    }

    /** True when a pre-rename legacy JNS_ configuration row exists, so
     *  the installer must not insert a ZENX_ default that would shadow
     *  the merchant's preserved value (dual-read handles the rest). */
    private function zenxLegacyConfigExists(string $key): bool
    {
        global $db;
        if (strpos($key, 'ZENX_') !== 0) return false;
        $legacy = 'JNS_' . substr($key, 5);
        $configTable = defined('TABLE_CONFIGURATION')
            ? TABLE_CONFIGURATION
            : (defined('DB_PREFIX') ? (string)DB_PREFIX : '') . 'configuration';
        $r = $db->Execute("SELECT configuration_id FROM " . $configTable
            . " WHERE configuration_key = '" . $db->prepare_input($legacy) . "' LIMIT 1");
        return !$r->EOF;
    }

    protected function executeInstall()
    {
        $this->migrateRenamedPlugin();
        global $db;
        // Hidden configuration group 906; settings live in Tools > Structured Data.
        $check = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
            . " WHERE configuration_group_id = 906");
        if ($check->EOF) {
            $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP
                . " (configuration_group_id, configuration_group_title, configuration_group_description, sort_order, visible)"
                . " VALUES (906, 'zenX Structured Data', 'Schema.org JSON-LD settings (Tools > Structured Data)', 906, 0)");
        } else {
            $db->Execute("UPDATE " . TABLE_CONFIGURATION_GROUP
                . " SET visible = 0 WHERE configuration_group_id = 906");
        }
        $sort = 10;
        foreach (self::settingDefs() as $key => [$title, $default]) {
            if ($this->zenxLegacyConfigExists($key)) { $sort++; continue; }
            $this->zenxAddConfigurationKey($key, [
                'configuration_title' => $title,
                'configuration_value' => $default,
                'configuration_description' => 'Managed on Tools > Structured Data.',
                'configuration_group_id' => 906,
                'sort_order' => $sort++,
            ]);
        }
        zen_deregister_admin_pages(['toolsZenxStructuredData']);
        zen_register_admin_page('toolsZenxStructuredData', 'BOX_TOOLS_ZENX_STRUCTURED_DATA',
            'FILENAME_ZENX_STRUCTURED_DATA', '', 'configuration', 'Y', 915);
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES
            . " (profile_id, page_key) SELECT DISTINCT profile_id, 'toolsZenxStructuredData'"
            . " FROM " . TABLE_ADMIN_PAGES_TO_PROFILES
            . " WHERE page_key IN ('toolsZenxTemplateSettings', 'toolsJnsTemplateSettings', 'toolsZenxBackup', 'toolsJnsBackup')");
        parent::executeInstall();
    }

    protected function executeUpgrade($oldVersion = null)
    {
        // Idempotent full install (see executeInstall).
        $this->executeInstall();
        parent::executeUpgrade($oldVersion);
    }
    /** Remove this plugin's Configuration section once its keys are
     *  gone. Only deletes the group row when no configuration rows
     *  remain in it, so a shared group (e.g. the common "zenX"
     *  group) survives while another plugin still uses it. */
    private function zenxDeleteEmptyConfigurationGroup(string $title): void
    {
        global $db;
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $groupTable = defined('TABLE_CONFIGURATION_GROUP')
            ? TABLE_CONFIGURATION_GROUP : $prefix . 'configuration_group';
        $configTable = defined('TABLE_CONFIGURATION')
            ? TABLE_CONFIGURATION : $prefix . 'configuration';
        $db->Execute("DELETE FROM " . $groupTable
            . " WHERE configuration_group_title = '"
            . $db->prepare_input($title) . "'"
            . " AND NOT EXISTS (SELECT 1 FROM " . $configTable
            . " WHERE " . $configTable . ".configuration_group_id = "
            . $groupTable . ".configuration_group_id)");
    }

    /** Hide this plugin's Configuration section on uninstall while
     *  keeping its setting values for a reinstall (documented in
     *  README/INSTRUCTIONS, with purge SQL there). */
    private function zenxHideConfigurationGroup(string $title): void
    {
        global $db;
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $groupTable = defined('TABLE_CONFIGURATION_GROUP')
            ? TABLE_CONFIGURATION_GROUP : $prefix . 'configuration_group';
        $db->Execute("UPDATE " . $groupTable . " SET visible = 0"
            . " WHERE configuration_group_title = '"
            . $db->prepare_input($title) . "'");
    }



    protected function executeUninstall()
    {
        zen_deregister_admin_pages(['toolsZenxStructuredData']);
        $zenxKeys = array_keys(self::settingDefs());
        $this->zenxDeleteConfigurationKeys(array_merge($zenxKeys,
            array_map(static fn($k) => 'JNS_' . substr((string)$k, 5), $zenxKeys)));
        $this->zenxDeleteEmptyConfigurationGroup('zenX Structured Data');
        parent::executeUninstall();
    }
}
