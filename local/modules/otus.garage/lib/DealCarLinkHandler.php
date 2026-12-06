<?php

namespace Otus\Garage;

use Bitrix\Main\Loader;

/**
 * Class DealCarLinkHandler
 *
 * Обработчик старых событий CRM OnAfterCrmDealAdd / OnAfterCrmDealUpdate
 * (регистрируются через registerEventHandlerCompatible, получают &$arFields).
 * Когда в сделке выбран автомобиль (UF_CRM_GARAGE_CAR), ID сделки дописывается
 * в множественное поле DEAL_IDS этой машины в таблице otus_garage_cars.
 *
 * @package Otus\Garage
 */
class DealCarLinkHandler
{
    public const DEAL_CAR_FIELD_NAME = 'UF_CRM_GARAGE_CAR';

    /**
     * @param array $arFields Поля сохранённой сделки.
     *
     * @return void
     */
    public static function onAfterDealSave(&$arFields): void
    {
        $dealId = (int)($arFields['ID'] ?? 0);

        // При обновлении в $arFields приходят только изменённые поля:
        // если "Автомобиль" не трогали, делать ничего не нужно.
        if ($dealId <= 0 || !array_key_exists(self::DEAL_CAR_FIELD_NAME, $arFields)) {
            return;
        }

        if (!Loader::includeModule('otus.garage')) {
            return;
        }

        self::linkDeal($dealId);
    }

    /**
     * Читает сохранённое значение поля "Автомобиль" из БД и записывает сделку в машину.
     *
     * @param int $dealId
     *
     * @return void
     */
    public static function linkDeal(int $dealId): void
    {
        global $USER_FIELD_MANAGER;

        $carId = $USER_FIELD_MANAGER->GetUserFieldValue('CRM_DEAL', self::DEAL_CAR_FIELD_NAME, $dealId);

        if (is_array($carId)) {
            $carId = reset($carId);
        }

        GarageTable::attachDeal((int)$carId, $dealId);
    }
}
