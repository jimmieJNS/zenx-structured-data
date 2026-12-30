<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
class zcObserverZenxStructuredData extends base
{
    public function __construct()
    {
        $this->attach($this, ['NOTIFY_HTML_HEAD_END']);
    }

    public function updateNotifyHtmlHeadEnd(&$class, $eventID, $paramsArray)
    {
        require_once dirname(__DIR__) . '/ZenxStructuredDataManager.php';
        echo ZenxStructuredDataManager::render();
    }
}
