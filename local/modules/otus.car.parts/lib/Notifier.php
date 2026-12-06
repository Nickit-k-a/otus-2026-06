<?php

namespace Otus\CarParts;

use Bitrix\Crm\Service\Container;
use Bitrix\Main\Loader;
use Bitrix\Main\UserGroupTable;

/**
 * Уведомление закупщикам об автоматической закупке.
 * Вызывается только из PurchaseRequest::createForProduct() (агент); ручные заявки уведомлений не шлют.
 * Получатели — все активные пользователи группы «Закупщики»
 * (Настройки → Пользователи → Группы пользователей).
 */
class Notifier
{
    public const PURCHASERS_GROUP_ID = 17;  // группа пользователей «Закупщики»

    public static function autoPurchased(int $itemId, string $productName, int $quantity): void
    {
        if (self::PURCHASERS_GROUP_ID <= 0 || !Loader::includeModule('im')) {
            return;
        }

        $url = Container::getInstance()->getRouter()
            ->getItemDetailUrl(PurchaseRequest::ENTITY_TYPE_ID, $itemId);

        $message = 'Запчасть «' . $productName . '» закончилась. '
            . 'Автоматически закуплено ' . $quantity . ' шт. '
            . '[URL=' . $url . ']Заявка на закупку №' . $itemId . '[/URL]';

        foreach (self::purchaserIds() as $userId) {
            \CIMNotify::Add([
                'TO_USER_ID' => $userId,
                'FROM_USER_ID' => 0,                      // системное уведомление
                'NOTIFY_TYPE' => IM_NOTIFY_SYSTEM,
                'NOTIFY_MODULE' => 'otus.car.parts',
                'NOTIFY_EVENT' => 'auto_purchase',
                'NOTIFY_TAG' => 'OTUS_CAR_PARTS|' . $itemId,
                'NOTIFY_MESSAGE' => $message,
            ]);
        }
    }

    /**
     * @return int[]
     */
    private static function purchaserIds(): array
    {
        $rows = UserGroupTable::getList([
            'select' => ['USER_ID'],
            'filter' => [
                '=GROUP_ID' => self::PURCHASERS_GROUP_ID,
                '=USER.ACTIVE' => 'Y',
            ],
        ])->fetchAll();

        return array_map('intval', array_column($rows, 'USER_ID'));
    }
}
