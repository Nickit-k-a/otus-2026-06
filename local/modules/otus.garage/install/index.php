<?php

use Bitrix\Main\Application;
use Bitrix\Main\EventManager;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Otus\Garage\GarageTable;
use Otus\Garage\GarageTabHandler;

// Единый лексикон модуля: lang/ru/messages.php (без под-папок install/ и lib/).
Loc::loadMessages(Application::getDocumentRoot() . '/local/modules/otus.garage/messages.php');

/**
 * Class otus_garage
 *
 * Класс установки/удаления модуля "Гараж в CRM". Модуль:
 * 1. создает таблицу otus_garage_cars через D7 ORM (GarageTable);
 * 2. копирует в боевую зону компонент otus:garage.tab, который рендерит содержимое вкладки;
 * 3. статически регистрирует обработчик события crm::onEntityDetailsTabsInitialized,
 *    который добавляет вкладку "Гараж" на карточку любой сущности CRM.
 *
 * Регистрация события выполнена через Bitrix\Main\EventManager::registerEventHandler() /
 * unRegisterEventHandler(), а не через init.php — благодаря этому вкладка автоматически
 * пропадает при удалении модуля.
 *
 */
class otus_garage extends CModule
{
    /** @var string Символьный код модуля. */
    public $MODULE_ID = 'otus.garage';

    /** @var string Версия модуля. */
    public $MODULE_VERSION;

    /** @var string Дата версии модуля. */
    public $MODULE_VERSION_DATE;

    /** @var string Название модуля. */
    public $MODULE_NAME;

    /** @var string Описание модуля. */
    public $MODULE_DESCRIPTION;

/** @var string Описание МЕННННННННННННННННЯ. */
    public $PARTNER_NAME;

    /** @var string Класс-обработчик события отрисовки вкладок карточки CRM. */
    private const TAB_HANDLER_CLASS = GarageTabHandler::class;

    /** @var string Метод класса-обработчика события отрисовки вкладок карточки CRM. */
    private const TAB_HANDLER_METHOD = 'onEntityDetailsTabsInitialized';

    /**
     * otus_garage constructor.
     *
     * Заполняет метаданные модуля, отображаемые в административном разделе "Модули".
     */
    public function __construct()
    {
        $this->MODULE_VERSION = '1.0.0';
        $this->MODULE_VERSION_DATE = '2026-12-01';
        $this->MODULE_NAME = Loc::getMessage('OTUS_GARAGE_MODULE_NAME');
        $this->PARTNER_NAME = 'Ниииииикита Лемешевский';
        $this->MODULE_DESCRIPTION = Loc::getMessage('OTUS_GARAGE_MODULE_DESCRIPTION');
    }

    /**
     * Возвращает абсолютный путь до каталога модуля.
     *
     * @param bool $notDocumentRoot Вернуть путь относительно корня сайта, а не абсолютный.
     *
     * @return string
     */
    public function GetPath($notDocumentRoot = false)
    {
        if ($notDocumentRoot) {
            return str_ireplace(Application::getDocumentRoot(), '', dirname(__DIR__));
        }

        return dirname(__DIR__);
    }

    /**
     * Точка входа установки модуля. Регистрирует модуль, создает таблицу БД,
     * копирует файлы компонента и регистрирует обработчик события.
     *
     * @return bool
     */
    public function DoInstall()
    {
        RegisterModule($this->MODULE_ID);
        $this->InstallDB();
        $this->InstallFiles();
        $this->InstallEvents();

        return true;
    }

    /**
     * Точка входа удаления модуля. Снимает обработчик события, удаляет файлы
     * компонента, удаляет таблицу БД и снимает регистрацию модуля.
     *
     * @return bool
     */
    public function DoUninstall()
    {
        $this->UnInstallEvents();
        $this->UnInstallFiles();
        $this->UnInstallDB();
        UnRegisterModule($this->MODULE_ID);

        return true;
    }

    /**
     * Создает физическую таблицу БД для ORM-модели GarageTable, если она еще не создана.
     *
     * @return bool
     */
    public function InstallDB()
    {
        if (Loader::includeModule($this->MODULE_ID)) {
            $connection = Application::getInstance()->getConnection();
            $entity = GarageTable::getEntity();

            if (!$connection->isTableExists($entity->getDBTableName())) {
                $entity->createDbTable();
            }
        }

        return true;
    }

    /**
     * Удаляет физическую таблицу БД, созданную модулем.
     * Я реализовал удаление БД НО НЕ ХОЧУ ЕГО ИСПОЛЬЗОВАТЬ, жалко бд убивать
     * @return bool
     */ 
    public function UnInstallDB()
    {
        if (Loader::includeModule($this->MODULE_ID)) {
            $connection = Application::getInstance()->getConnection();
            $entity = GarageTable::getEntity();

            if ($connection->isTableExists($entity->getDBTableName())) {
                $connection->dropTable($entity->getDBTableName());
            }
        }

        return true;
    }

    /**
     * Копирует компонент otus:garage.tab из install/components в боевую зону local/components.
     *
     * @return bool
     */
    public function InstallFiles()
    {
        $source = $this->GetPath() . '/install/components';
        $destination = Application::getDocumentRoot() . '/local/components';

        if (Directory::isDirectoryExists($source)) {
            CopyDirFiles($source, $destination, true, true);
        }

        return true;
    }

    /**
     * Удаляет ранее скопированный компонент otus:garage.tab из local/components.
     *
     * @return bool
     */
    public function UnInstallFiles()
    {
        $componentPath = Application::getDocumentRoot() . '/local/components/otus/garage.tab';

        if (Directory::isDirectoryExists($componentPath)) {
            Directory::deleteDirectory($componentPath);
        }

        return true;
    }

    /**
     * Статически регистрирует обработчик события crm::onEntityDetailsTabsInitialized
     * через EventManager::registerEventHandler() (режим VERSION = 2: обработчик получает
     * объект Bitrix\Main\Event). Запись сохраняется в таблице b_module_to_module и
     * действует, пока модуль установлен.
     *
     * @return bool
     */
    public function InstallEvents()
    {
        EventManager::getInstance()->registerEventHandler(
            'crm',
            'onEntityDetailsTabsInitialized',
            $this->MODULE_ID,
            self::TAB_HANDLER_CLASS,
            self::TAB_HANDLER_METHOD
        );

        return true;
    }

    /**
     * Снимает регистрацию обработчика события crm::onEntityDetailsTabsInitialized.
     *
     * @return bool
     */
    public function UnInstallEvents()
    {
        EventManager::getInstance()->unRegisterEventHandler(
            'crm',
            'onEntityDetailsTabsInitialized',
            $this->MODULE_ID,
            self::TAB_HANDLER_CLASS,
            self::TAB_HANDLER_METHOD
        );

        return true;
    }
}
