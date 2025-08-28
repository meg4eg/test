<?php

use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;
use Bitrix\Main\ModuleManager;
use Chelbit\FileModeration\Orm\FileModerationTable;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\EventManager;

class Chelbit_FileModeration extends CModule
{
    public $MODULE_ID = 'chelbit.filemoderation';
    public $MODULE_VERSION = "1.0.0";
    public $MODULE_VERSION_DATE = "2025-28-05 12:00:00";
    public $MODULE_NAME = "Модерация файлов";
    public $MODULE_DESCRIPTION = "Модуль предназначен для модерации новых файлов в определённой папке диска";
    public $PARTNER_URI = "";
    public $PARTNER_NAME = "";

    function __construct()
    {

    }

    function DoInstall(): bool
    {
        ModuleManager::registerModule($this->MODULE_ID);
        $this->InstallDB();
        $this->InstallEvents();
        $this->InstallFiles();
        return true;
    }

    function DoUninstall(): bool
    {
        $this->UnInstallDB();
        $this->UnInstallEvents();
        $this->UnInstallFiles();
        UnRegisterModule($this->MODULE_ID);
        return true;
    }

    public function InstallEvents()
    {
        $eventManager = EventManager::getInstance();
        $eventManager->registerEventHandler(
            "main",
            "OnBeforeEndBufferContent",
            $this->MODULE_ID,
            '\\Chelbit\\FileModeration\\Events\\Main',
            "OnBeforeEndBufferContent"
        );

        return true;
    }

    public function UnInstallEvents()
    {
        $eventManager = EventManager::getInstance();
        $eventManager->unRegisterEventHandler(
            "main",
            "OnBeforeEndBufferContent",
            $this->MODULE_ID,
            '\\Chelbit\\FileModeration\\Events\\Main',
            "OnBeforeEndBufferContent"
        );
        return true;
    }

    public function InstallFiles($arParams = array())
    {
        CopyDirFiles(
            __DIR__ . "/public/",
            $_SERVER["DOCUMENT_ROOT"],
            true, true
        );
        CopyDirFiles(
            __DIR__ . "/local/",
            $_SERVER["DOCUMENT_ROOT"] . "/local",
            true, true
        );
    }

    public function UnInstallFiles()
    {
        Directory::deleteDirectory(
            Application::getDocumentRoot() . '/local/components/chelbit/file.moderation'
        );

        Directory::deleteDirectory(
            Application::getDocumentRoot() . '/file-moderation/'
        );
    }

    /**
     * @throws \Bitrix\Main\LoaderException
     * @throws \Bitrix\Main\SystemException
     * @throws \Bitrix\Main\ArgumentException
     */
    function InstallDB(): bool
    {
        Loader::includeModule($this->MODULE_ID);
        $orm = FileModerationTable::getEntity();

        if (!Application::getConnection()->isTableExists($orm->getDBTableName())) {
            $orm->createDbTable();
        }
        return true;
    }

    function UnInstallDB(): bool
    {
        Loader::includeModule($this->MODULE_ID);

        Option::delete($this->MODULE_ID);
        $orm = FileModerationTable::getEntity();
        $connection = Application::getConnection();
        if ($connection && $connection->isTableExists($orm->getDBTableName())) {
            $connection->dropTable($orm->getDBTableName());
        }
        return true;
    }
}