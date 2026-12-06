<?php

use Bitrix\Main\Application;
use Bitrix\Main\EventManager;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Otus\Garage\CarUserField;
use Otus\Garage\DealCarLinkHandler;
use Otus\Garage\DealOpenGuard;
use Otus\Garage\GarageTable;
use Otus\Garage\GarageTabHandler;

// Единый лексикон модуля: lang/ru/messages.php (без под-папок install/ и lib/).
Loc::loadMessages(Application::getDocumentRoot() . '/local/modules/otus.garage/messages.php');

/**
 * Class otus_garage
 *
 * Класс установки/удаления модуля "Гараж в CRM". Модуль:
 * 1. создает таблицу otus_garage_cars (с полями CAR_COLOR/CAR_MILEAGE) через D7 ORM (GarageTable);
 * 2. копирует в боевую зону компонент otus:garage.tab, который рендерит содержимое вкладки;
 * 3. статически регистрирует обработчик события crm::onEntityDetailsTabsInitialized,
 *    который добавляет вкладку "Гараж" на карточку Контакта (клиента) CRM.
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

    /** @var string Класс-обработчик события построения списка типов пользовательских полей. */
    private const UF_TYPE_HANDLER_CLASS = CarUserField::class;

    /** @var string Метод класса-обработчика построения списка типов пользовательских полей. */
    private const UF_TYPE_HANDLER_METHOD = 'GetUserTypeDescription';

    /** @var string Класс-обработчик сохранения сделки (заполняет DEAL_IDS автомобиля). */
    private const DEAL_LINK_HANDLER_CLASS = DealCarLinkHandler::class;

    /** @var string Метод класса-обработчика сохранения сделки. */
    private const DEAL_LINK_HANDLER_METHOD = 'onAfterDealSave';

    /** @var string[] События CRM, после которых сделка записывается в выбранный автомобиль. */
    private const DEAL_LINK_EVENTS = ['OnAfterCrmDealAdd', 'OnAfterCrmDealUpdate'];

    /** @var array<string, string> События "до сохранения" сделки => метод DealOpenGuard (запрет второй открытой сделки). */
    private const DEAL_GUARD_EVENTS = [
        'OnBeforeCrmDealAdd' => 'onBeforeDealAdd',
        'OnBeforeCrmDealUpdate' => 'onBeforeDealUpdate',
    ];

    /** @var string Код сущности CRM "Сделка" для пользовательских полей (b_user_field.ENTITY_ID). */
    private const DEAL_UF_ENTITY_ID = 'CRM_DEAL';

    /** @var string Символьный код кастомного поля "Автомобиль" на карточке Сделки. */
    private const DEAL_CAR_FIELD_NAME = 'UF_CRM_GARAGE_CAR';

    /**
     * otus_garage constructor.
     *
     * Заполняет метаданные модуля, отображаемые в административном разделе "Модули".
     */
    public function __construct()
    {
        $this->MODULE_VERSION = '1.0.0';
        $this->MODULE_VERSION_DATE = '2026-12-06';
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
        $this->InstallUserField();
        $this->InstallDealLink();

        return true;
    }

    /**
     * Включает поле "Сделки" автомобиля: добавляет колонку DEAL_IDS в otus_garage_cars,
     * регистрирует обработчики crm::OnAfterCrmDealAdd/OnAfterCrmDealUpdate и записывает
     * в машины сделки, где автомобиль уже выбран.
     *
     * @return bool
     */
    public function InstallDealLink()
    {
        if (!Loader::includeModule($this->MODULE_ID)) {
            return false;
        }

        $this->InstallDB();

        $eventManager = EventManager::getInstance();

        foreach (self::DEAL_LINK_EVENTS as $eventName) {
            $eventManager->unRegisterEventHandler(
                'crm',
                $eventName,
                $this->MODULE_ID,
                self::DEAL_LINK_HANDLER_CLASS,
                self::DEAL_LINK_HANDLER_METHOD
            );
            $eventManager->registerEventHandlerCompatible(
                'crm',
                $eventName,
                $this->MODULE_ID,
                self::DEAL_LINK_HANDLER_CLASS,
                self::DEAL_LINK_HANDLER_METHOD
            );
        }

        foreach (self::DEAL_GUARD_EVENTS as $eventName => $method) {
            $eventManager->unRegisterEventHandler('crm', $eventName, $this->MODULE_ID, DealOpenGuard::class, $method);
            $eventManager->registerEventHandlerCompatible('crm', $eventName, $this->MODULE_ID, DealOpenGuard::class, $method);
        }

        if (Loader::includeModule('crm')) {
            $deals = \CCrmDeal::GetListEx(
                [],
                ['>' . self::DEAL_CAR_FIELD_NAME => 0, 'CHECK_PERMISSIONS' => 'N'],
                false,
                false,
                ['ID']
            );

            while ($deal = $deals->Fetch()) {
                DealCarLinkHandler::linkDeal((int)$deal['ID']);
            }
        }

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
        // Поле удаляется, пока тип "otus_garage_car" ещё зарегистрирован (нужен
        // для GetDBColumnType при удалении столбца UF_CRM_GARAGE_CAR), поэтому
        // UnInstallUserField() должен выполняться до UnInstallEvents().
        $this->UnInstallUserField();
        $this->UnInstallEvents();
        $this->UnInstallFiles();
        // UnInstallDB() намеренно НЕ вызывается: таблица otus_garage_cars хранит
        // данные пользователей (список машин), и удаление модуля не должно их
        // стирать. 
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

            $tableName = $entity->getDBTableName();

            if (!$connection->isTableExists($tableName)) {
                $entity->createDbTable();
            } elseif (!array_key_exists('DEAL_IDS', $connection->getTableFields($tableName))) {
                // Таблица создана прошлой версией модуля — добавляем новую колонку, данные сохраняются.
                $connection->queryExecute(
                    'ALTER TABLE ' . $connection->getSqlHelper()->quote($tableName)
                    . ' ADD ' . GarageTable::DEAL_IDS_COLUMN_SQL
                );
                $connection->clearCaches();
            }
        }

        return true;
    }

    /**
     * Удаляет физическую таблицу БД, созданную модулем.
     * Я реализовал удаление БД НО НЕ ХОЧУ ЕГО ИСПОЛЬЗОВАТЬ, жалко бд убивать каждый раз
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

        // Регистрирует кастомный тип пользовательского поля "Автомобиль (Гараж)"
        // (Otus\Garage\CarUserField), который используется полем UF_CRM_GARAGE_CAR
        // на карточке Сделки CRM, см. InstallUserField().
        EventManager::getInstance()->registerEventHandler(
            'main',
            'OnUserTypeBuildList',
            $this->MODULE_ID,
            self::UF_TYPE_HANDLER_CLASS,
            self::UF_TYPE_HANDLER_METHOD
        );

        return true;
    }

    /**
     * Снимает регистрацию обработчиков событий crm::onEntityDetailsTabsInitialized
     * и main::OnUserTypeBuildList.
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

        EventManager::getInstance()->unRegisterEventHandler(
            'main',
            'OnUserTypeBuildList',
            $this->MODULE_ID,
            self::UF_TYPE_HANDLER_CLASS,
            self::UF_TYPE_HANDLER_METHOD
        );

        foreach (self::DEAL_LINK_EVENTS as $eventName) {
            EventManager::getInstance()->unRegisterEventHandler(
                'crm',
                $eventName,
                $this->MODULE_ID,
                self::DEAL_LINK_HANDLER_CLASS,
                self::DEAL_LINK_HANDLER_METHOD
            );
        }

        foreach (self::DEAL_GUARD_EVENTS as $eventName => $method) {
            EventManager::getInstance()->unRegisterEventHandler('crm', $eventName, $this->MODULE_ID, DealOpenGuard::class, $method);
        }

        return true;
    }

    /**
     * Создает на карточке Сделки CRM кастомное пользовательское поле "Автомобиль"
     * (UF_CRM_GARAGE_CAR) типа otus_garage_car (Otus\Garage\CarUserField).
     * Поле хранит ID записи из otus_garage_cars; выбор машины и переход к её
     * владельцу (вкладка "Гараж" карточки Контакта) реализован в CarUserField.
     *
     * Требует установленного модуля crm — без него пользовательские поля CRM
     * не имеют смысла, поэтому в этом случае метод ничего не делает.
     *
     * @return bool
     */
    public function InstallUserField()
    {
        if (!Loader::includeModule('crm')) {
            return true;
        }

        $userTypeEntity = new \CUserTypeEntity();

        $existingField = $userTypeEntity->GetList(
            [],
            ['ENTITY_ID' => self::DEAL_UF_ENTITY_ID, 'FIELD_NAME' => self::DEAL_CAR_FIELD_NAME]
        )->Fetch();

        if ($existingField) {
            return true;
        }

        // CUserTypeEntity::Add() проверяет USER_TYPE_ID через $USER_FIELD_MANAGER->GetUserType(),
        // а список типов кэшируется при первом обращении. В запросе установки он мог быть
        // собран ещё до регистрации OnUserTypeBuildList, и тогда Add() молча вернёт false.
        // Поэтому добавляем обработчик и в рантайм и сбрасываем кэш типов.
        global $USER_FIELD_MANAGER, $APPLICATION;

        EventManager::getInstance()->addEventHandlerCompatible(
            'main',
            'OnUserTypeBuildList',
            [self::UF_TYPE_HANDLER_CLASS, self::UF_TYPE_HANDLER_METHOD]
        );

        if (is_object($USER_FIELD_MANAGER)) {
            $USER_FIELD_MANAGER->CleanCache();

            // Если после CleanCache() тип всё ещё не виден (зависит от версии ядра),
            // сбрасываем protected-кэш типов через привязанное к классу замыкание.
            if (!$USER_FIELD_MANAGER->GetUserType(CarUserField::USER_TYPE_ID)) {
                $resetUserTypes = function () {
                    if (property_exists($this, 'arUserTypes')) {
                        $this->arUserTypes = false;
                    }
                };
                \Closure::bind($resetUserTypes, $USER_FIELD_MANAGER, \CUserTypeManager::class)();
            }
        }

        $fieldLabel = ['ru' => Loc::getMessage('OTUS_GARAGE_UF_FIELD_LABEL') ?: 'Автомобиль'];

        $fieldId = $userTypeEntity->Add([
            'ENTITY_ID' => self::DEAL_UF_ENTITY_ID,
            'FIELD_NAME' => self::DEAL_CAR_FIELD_NAME,
            'USER_TYPE_ID' => CarUserField::USER_TYPE_ID,
            'XML_ID' => 'OTUS_GARAGE_CAR',
            'SORT' => 150,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
            'SHOW_FILTER' => 'N',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => [],
            'EDIT_FORM_LABEL' => $fieldLabel,
            'LIST_COLUMN_LABEL' => $fieldLabel,
            'LIST_FILTER_LABEL' => $fieldLabel,
            'ERROR_MESSAGE' => ['ru' => ''],
            'HELP_MESSAGE' => ['ru' => ''],
        ]);

        if (!$fieldId) {
            $exception = $APPLICATION->GetException();
            $errorText = $exception ? $exception->GetString() : 'неизвестная ошибка';

            \CEventLog::Add([
                'SEVERITY' => 'ERROR',
                'AUDIT_TYPE_ID' => 'OTUS_GARAGE_UF_ADD',
                'MODULE_ID' => $this->MODULE_ID,
                'DESCRIPTION' => 'Не удалось создать поле ' . self::DEAL_CAR_FIELD_NAME . ': ' . $errorText,
            ]);

            return false;
        }

        return true;
    }

    /**
     * Удаляет кастомное пользовательское поле "Автомобиль" (UF_CRM_GARAGE_CAR)
     * с карточки Сделки CRM, созданное в InstallUserField().
     *
     * @return bool
     */
    public function UnInstallUserField()
    {
        if (!Loader::includeModule('crm')) {
            return true;
        }

        $userTypeEntity = new \CUserTypeEntity();

        $existingField = $userTypeEntity->GetList(
            [],
            ['ENTITY_ID' => self::DEAL_UF_ENTITY_ID, 'FIELD_NAME' => self::DEAL_CAR_FIELD_NAME]
        )->Fetch();

        if ($existingField) {
            $userTypeEntity->Delete($existingField['ID']);
        }

        return true;
    }
}
