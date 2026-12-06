<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UserTable;
use Otus\Garage\GarageTable;

Loc::loadMessages(__FILE__);

/**
 * Class GarageTabComponent
 *
 * Компонент otus:garage.tab. Выводит в грид (bitrix:main.ui.grid) список автомобилей
 * (марка, модель, гос. номер, год, цвет, пробег) из таблицы otus_garage_cars,
 * привязанных к переданной сущности CRM (ENTITY_TYPE_ID + ENTITY_ID),
 * и форму добавления нового автомобиля в эту сущность.
 *
 * По клику на марку открывается штатный попап BX.PopupWindow: характеристики
 * автомобиля слева, связанные сделки (из поля DEAL_IDS) справа. Данные для попапа
 * собираются здесь и кладутся в arResult['CARS_POPUP_DATA'].
 *
 * Вызывается двумя способами:
 * 1. напрямую через $APPLICATION->IncludeComponent() из ajax.php вкладки карточки CRM;
 * 2. вручную на любой странице с явно переданными параметрами ENTITY_ID/ENTITY_TYPE_ID.
 */
class GarageTabComponent extends CBitrixComponent
{
    /** Путь к ajax-обработчику этого же компонента (рендер вкладки + добавление автомобиля). */
    private const COMPONENT_AJAX_PATH = '/local/components/otus/garage.tab/ajax.php';

    private const SEMANTIC_IN_PROCESS = 'P';

    /**
     * Подготавливает входные параметры компонента, приводя их к нужным типам.
     *
     * @param array $arParams Параметры, переданные при вызове компонента.
     *
     * @return array
     */
    public function onPrepareComponentParams($arParams)
    {
        $arParams['ENTITY_ID'] = (int)($arParams['ENTITY_ID'] ?? 0);
        $arParams['ENTITY_TYPE_ID'] = (int)($arParams['ENTITY_TYPE_ID'] ?? 0);
        $arParams['ERROR_MESSAGE'] = (string)($arParams['ERROR_MESSAGE'] ?? '');

        return $arParams;
    }

    /**
     * Формирует описание колонок грида для вывода автомобилей.
     * Колонки со сделками нет — сделки показываются в попапе по клику на марку.
     *
     * @return array
     */
    private function getGridHeaders(): array
    {
        return [
            ['id' => 'CAR_BRAND', 'name' => Loc::getMessage('OTUS_GARAGE_GRID_HEADER_BRAND'), 'default' => true],
            ['id' => 'CAR_MODEL', 'name' => Loc::getMessage('OTUS_GARAGE_GRID_HEADER_MODEL'), 'default' => true],
            ['id' => 'CAR_PLATE_NUMBER', 'name' => Loc::getMessage('OTUS_GARAGE_GRID_HEADER_PLATE'), 'default' => true],
            ['id' => 'CAR_YEAR', 'name' => Loc::getMessage('OTUS_GARAGE_GRID_HEADER_YEAR'), 'default' => true],
            ['id' => 'CAR_COLOR', 'name' => Loc::getMessage('OTUS_GARAGE_GRID_HEADER_COLOR'), 'default' => true],
            ['id' => 'CAR_MILEAGE', 'name' => Loc::getMessage('OTUS_GARAGE_GRID_HEADER_MILEAGE'), 'default' => true],
            ['id' => 'DATE_CREATE', 'name' => Loc::getMessage('OTUS_GARAGE_GRID_HEADER_DATE'), 'default' => true],
        ];
    }

    /**
     * Преобразует записи таблицы otus_garage_cars в формат строк грида main.ui.grid.
     * Марка выводится ссылкой, которая открывает попап автомобиля.
     *
     * @param array $items Записи, полученные из GarageTable::getListByEntity().
     *
     * @return array
     */
    private function getGridRows(array $items): array
    {
        $rows = [];

        foreach ($items as $item) {
            $carId = (int)$item['ID'];

            $rows[] = [
                'id' => $carId,
                'columns' => [
                    'CAR_BRAND' => '<a href="#" onclick="OtusGarage.showCarPopup(this, ' . $carId . '); return false;">'
                        . htmlspecialcharsbx((string)$item['CAR_BRAND'])
                        . '</a>',
                ],
                'data' => [
                    'CAR_BRAND' => $item['CAR_BRAND'],
                    'CAR_MODEL' => $item['CAR_MODEL'],
                    'CAR_PLATE_NUMBER' => $item['CAR_PLATE_NUMBER'],
                    'CAR_YEAR' => $item['CAR_YEAR'],
                    'CAR_COLOR' => $item['CAR_COLOR'],
                    'CAR_MILEAGE' => $item['CAR_MILEAGE'],
                    'DATE_CREATE' => (string)$item['DATE_CREATE'],
                ],
            ];
        }

        return $rows;
    }

    /**
     * Данные для попапа каждого автомобиля: заголовок, характеристики и список сделок.
     * Ключ — ID автомобиля. Значения — уже готовые строки, JS только раскладывает их по DOM.
     *
     * @param array $items Записи автомобилей.
     *
     * @return array
     */
    private function getCarsPopupData(array $items): array
    {
        $deals = $this->getDealsInfo($items);
        $clientName = $this->getClientName((int)$this->arParams['ENTITY_TYPE_ID'], (int)$this->arParams['ENTITY_ID']);

        $result = [];

        foreach ($items as $item) {
            $carDeals = [];
            $inWork = false;

            foreach (GarageTable::normalizeDealIds($item['DEAL_IDS'] ?? null) as $dealId) {
                if (!isset($deals[$dealId])) {
                    continue;
                }

                $carDeals[] = $deals[$dealId];
                $inWork = $inWork || $deals[$dealId]['inWork'];
            }

            usort($carDeals, static function (array $a, array $b): int {
                return $b['id'] <=> $a['id'];
            });

            $title = trim($item['CAR_BRAND'] . ' ' . $item['CAR_MODEL']) . ' - ' . $item['CAR_PLATE_NUMBER'];
            if ($clientName !== '') {
                $title .= ' (' . $clientName . ')';
            }

            $result[(int)$item['ID']] = [
                'title' => $title,
                'status' => Loc::getMessage($inWork ? 'OTUS_GARAGE_POPUP_STATUS_IN_WORK' : 'OTUS_GARAGE_POPUP_STATUS_FREE'),
                'inWork' => $inWork,
                'fields' => [
                    ['label' => Loc::getMessage('OTUS_GARAGE_DETAILS_BRAND'), 'value' => (string)$item['CAR_BRAND']],
                    ['label' => Loc::getMessage('OTUS_GARAGE_DETAILS_MODEL'), 'value' => (string)$item['CAR_MODEL']],
                    ['label' => Loc::getMessage('OTUS_GARAGE_DETAILS_PLATE'), 'value' => (string)$item['CAR_PLATE_NUMBER']],
                    ['label' => Loc::getMessage('OTUS_GARAGE_DETAILS_YEAR'), 'value' => (string)$item['CAR_YEAR']],
                    ['label' => Loc::getMessage('OTUS_GARAGE_DETAILS_COLOR'), 'value' => (string)$item['CAR_COLOR']],
                    ['label' => Loc::getMessage('OTUS_GARAGE_DETAILS_MILEAGE'), 'value' => (string)$item['CAR_MILEAGE']],
                    ['label' => Loc::getMessage('OTUS_GARAGE_DETAILS_DATE'), 'value' => (string)$item['DATE_CREATE']],
                ],
                'deals' => $carDeals,
            ];
        }

        return $result;
    }

    /**
     * Одним запросом получает все сделки, упомянутые в поле DEAL_IDS автомобилей.
     * Сделки выбираются с учётом прав текущего пользователя: недоступные в попап не попадут.
     *
     * @param array $items Записи автомобилей.
     *
     * @return array<int, array> Ключ — ID сделки.
     */
    private function getDealsInfo(array $items): array
    {
        $dealIds = [];

        foreach ($items as $item) {
            foreach (GarageTable::normalizeDealIds($item['DEAL_IDS'] ?? null) as $dealId) {
                $dealIds[$dealId] = $dealId;
            }
        }

        if (empty($dealIds) || !Loader::includeModule('crm')) {
            return [];
        }

        $rows = [];
        $userIds = [];

        $dbDeals = \CCrmDeal::GetListEx(
            [],
            ['ID' => array_values($dealIds)],
            false,
            false,
            [
                'ID', 'TITLE', 'STAGE_ID', 'CATEGORY_ID', 'STAGE_SEMANTIC_ID',
                'DATE_CREATE', 'OPPORTUNITY', 'CURRENCY_ID', 'ASSIGNED_BY_ID',
            ]
        );

        while ($deal = $dbDeals->Fetch()) {
            $rows[] = $deal;
            $userIds[(int)$deal['ASSIGNED_BY_ID']] = (int)$deal['ASSIGNED_BY_ID'];
        }

        $userNames = $this->getUserNames(array_values($userIds));

        $deals = [];
        foreach ($rows as $deal) {
            $dealId = (int)$deal['ID'];
            $assignedId = (int)$deal['ASSIGNED_BY_ID'];

            $deals[$dealId] = [
                'id' => $dealId,
                'title' => (string)$deal['TITLE'],
                'url' => '/crm/deal/details/' . $dealId . '/',
                'stage' => $this->getStageName((string)$deal['STAGE_ID'], (int)$deal['CATEGORY_ID']),
                'inWork' => $deal['STAGE_SEMANTIC_ID'] === self::SEMANTIC_IN_PROCESS,
                'dateCreate' => (string)$deal['DATE_CREATE'],
                'sum' => \CCrmCurrency::MoneyToString((float)$deal['OPPORTUNITY'], (string)$deal['CURRENCY_ID']),
                'assignedName' => $userNames[$assignedId] ?? '',
                'assignedUrl' => $assignedId > 0 ? '/company/personal/user/' . $assignedId . '/' : '',
            ];
        }

        return $deals;
    }

    /**
     * Имена ответственных одним запросом через D7 UserTable.
     *
     * @param int[] $userIds
     *
     * @return array<int, string>
     */
    private function getUserNames(array $userIds): array
    {
        $userIds = array_filter($userIds);
        if (!$userIds) {
            return [];
        }

        $names = [];
        $users = UserTable::getList([
            'select' => ['ID', 'NAME', 'LAST_NAME', 'SECOND_NAME', 'LOGIN'],
            'filter' => ['@ID' => $userIds],
        ]);

        while ($user = $users->fetch()) {
            $names[(int)$user['ID']] = \CUser::FormatName(\CSite::GetNameFormat(false), $user, true, false);
        }

        return $names;
    }

    /**
     * Имя клиента для заголовка попапа: ФИО контакта или название компании.
     */
    private function getClientName(int $entityTypeId, int $entityId): string
    {
        if ($entityId <= 0 || !Loader::includeModule('crm')) {
            return '';
        }

        if ($entityTypeId === \CCrmOwnerType::Contact) {
            $contact = \CCrmContact::GetByID($entityId, false);

            return $contact ? trim((string)$contact['FULL_NAME']) : '';
        }

        if ($entityTypeId === \CCrmOwnerType::Company) {
            $company = \CCrmCompany::GetByID($entityId, false);

            return $company ? trim((string)$company['TITLE']) : '';
        }

        return '';
    }

    /**
     * Название стадии сделки с учётом воронки; если не удалось — код стадии.
     *
     * @param string $stageId
     * @param int    $categoryId
     *
     * @return string
     */
    private function getStageName(string $stageId, int $categoryId): string
    {
        if ($stageId !== '' && method_exists(\CCrmDeal::class, 'GetStageName')) {
            $name = (string)\CCrmDeal::GetStageName($stageId, $categoryId);

            if ($name !== '') {
                return $name;
            }
        }

        return $stageId;
    }

    /**
     * Точка входа компонента: проверяет наличие модуля, запрашивает список автомобилей
     * по сущности CRM и подключает шаблон с гридом и формой добавления.
     *
     * @return void
     */
    public function executeComponent()
    {
        if (!Loader::includeModule('otus.garage')) {
            ShowError(Loc::getMessage('OTUS_GARAGE_MODULE_NOT_INSTALLED'));

            return;
        }

        $entityTypeId = (int)$this->arParams['ENTITY_TYPE_ID'];
        $entityId = (int)$this->arParams['ENTITY_ID'];

        $this->arResult['ENTITY_TYPE_ID'] = $entityTypeId;
        $this->arResult['ENTITY_ID'] = $entityId;
        $this->arResult['AJAX_URL'] = self::COMPONENT_AJAX_PATH;
        $this->arResult['ERROR_MESSAGE'] = (string)$this->arParams['ERROR_MESSAGE'];
        $this->arResult['ITEMS'] = GarageTable::getListByEntity($entityTypeId, $entityId);
        $this->arResult['GRID_HEADERS'] = $this->getGridHeaders();
        $this->arResult['GRID_ROWS'] = $this->getGridRows($this->arResult['ITEMS']);
        $this->arResult['CARS_POPUP_DATA'] = $this->getCarsPopupData($this->arResult['ITEMS']);

        $this->includeComponentTemplate();
    }
}
