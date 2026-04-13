<?php

use Bitrix\Main\ModuleManager;
use Bitrix\Main\Application;
use \Bitrix\Main\Loader;
use \Bitrix\Main\Entity\Base;

class mg15_options extends CModule
{
    public $MODULE_ID = "mg15.options";
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;
    public $PARTNER_NAME;
    public $ERRORS;

    function __construct()
    {
        // создаем пустой массив для файла version.php
        $arModuleVersion = [];
        include(__DIR__ . '/version.php');

        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = "Mg15 Options";
        $this->MODULE_DESCRIPTION = "Модуль для работы с кастомной таблицей";
        $this->PARTNER_NAME = "Mg15";
    }


    public function DoInstall(): bool
    {
        ModuleManager::registerModule($this->MODULE_ID);

        $this->InstallDB();

        /*CopyDirFiles(
            $_SERVER['DOCUMENT_ROOT'] . '/local/modules/mg15.options/install/components/',
            $_SERVER['DOCUMENT_ROOT'] . '/local/components',
            true,
            true
        );*/

        CopyDirFiles(
            $_SERVER["DOCUMENT_ROOT"] . "/local/modules/mg15.options/install/admin",
            $_SERVER["DOCUMENT_ROOT"] . "/bitrix/admin",
            true,
            true
        );

        return true;
    }

    function DoUninstall(): bool
    {
        $this->UnInstallDB();

        ModuleManager::unRegisterModule($this->MODULE_ID);

        //DeleteDirFilesEx('/local/components/mg15.options');

        DeleteDirFiles(
            $_SERVER["DOCUMENT_ROOT"] . "/local/modules/mg15.options/install/admin",
            $_SERVER["DOCUMENT_ROOT"] . "/bitrix/admin"
        );

        return true;
    }

    function InstallDB()
    {
        // подключаем модуль для того что бы был видем класс ORM
        Loader::includeModule($this->MODULE_ID);

        $connection = Bitrix\Main\Application::getConnection();
        $instance = Base::getInstance('Mg15\Options\OptionsTable');
        $tableName = $instance->getDBTableName();

        if (!$connection->isTableExists($tableName)) {
            $instance->createDbTable();
            // ALTER TABLE b_mg15_options MODIFY SORT IN DEFAULT 500;
        }
        // добавляем в поле таблицы SORT значение по умолчанию, из модели не устанавливается
        global $DB;

        $this->ERRORS = $DB->RunSQLBatch(
            $_SERVER["DOCUMENT_ROOT"] . "/local/modules/mg15.options/install/db/mysql/install.sql"
        );

        if ($this->ERRORS !== false) {
            throw new \Exception(implode("", $this->ERRORS));
        }
    }

    function UnInstallDB()
    {
        Loader::includeModule($this->MODULE_ID);

        $connection = Bitrix\Main\Application::getConnection();
        $instance = Base::getInstance('Mg15\Options\OptionsTable');
        $tableName = $instance->getDBTableName();

        if ($connection->isTableExists($tableName)) {
            $connection->dropTable($tableName);
        }
    }
}