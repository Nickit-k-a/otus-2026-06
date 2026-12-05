<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Otus\Garage\GarageTable;

Loc::loadMessages(__FILE__);

/**
 * Class GarageTabComponent
 *
 * Компонент otus:garage.tab. Выводит в грид (bitrix:main.ui.grid) список автомобилей
 * из таблицы otus_garage_cars, привязанных к переданной сущности CRM (ENTITY_TYPE_ID + ENTITY_ID),
 * и форму добавления нового автомобиля в эту сущность.
 *
 * Вызывается двумя способами:
 * 1. напрямую через $APPLICATION->IncludeComponent() из ajax.php вкладки карточки CRM;
 * 2. вручную на любой странице с явно переданными параметрами ENTITY_ID/ENTITY_TYPE_ID.
 */
class GarageTabComponent extends CBitrixComponent
{
    /** Путь к ajax-обработчику этого же компонента (рендер вкладки + добавление автомобиля). */
    private const COMPONENT_AJAX_PATH = '/local/components/otus/garage.tab/ajax.php';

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
            ['id' => 'DATE_CREATE', 'name' => Loc::getMessage('OTUS_GARAGE_GRID_HEADER_DATE'), 'default' => true],
        ];
    }

    /**
     * Преобразует записи таблицы otus_garage_cars в формат строк грида main.ui.grid.
     *
     * @param array $items Записи, полученные из GarageTable::getListByEntity().
     *
     * @return array
     */
    private function getGridRows(array $items): array
    {
        $rows = [];

        foreach ($items as $item) {
            $rows[] = [
                'id' => $item['ID'],
                'data' => [
                    'CAR_BRAND' => $item['CAR_BRAND'],
                    'CAR_MODEL' => $item['CAR_MODEL'],
                    'CAR_PLATE_NUMBER' => $item['CAR_PLATE_NUMBER'],
                    'CAR_YEAR' => $item['CAR_YEAR'],
                    'DATE_CREATE' => (string)$item['DATE_CREATE'],
                ],
            ];
        }

        return $rows;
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

        $this->includeComponentTemplate();
    }
}
