<?php
class zcObserverJnsStructuredData extends base
{
    public function __construct()
    {
        $this->attach($this, ['NOTIFY_HTML_HEAD_END']);
    }

    public function updateNotifyHtmlHeadEnd(&$class, $eventID, $paramsArray)
    {
        require_once dirname(__DIR__) . '/JnsStructuredDataManager.php';
        echo JnsStructuredDataManager::render();
    }
}
