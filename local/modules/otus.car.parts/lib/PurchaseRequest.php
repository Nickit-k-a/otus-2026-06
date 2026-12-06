<?php

namespace Otus\CarParts;

use Bitrix\Catalog\Model\Product;
use Bitrix\Catalog\PriceTable;
use Bitrix\Catalog\ProductTable;
use Bitrix\Crm\Item;
use Bitrix\Crm\PhaseSemantics;
use Bitrix\Crm\Service\Container;
use Bitrix\Main\Loader;

/**
 * Смарт-процесс «Заявка на закупку» (entityTypeId = 1046, воронка 9).
 *
 * - createForProduct(): агент при остатке 0 создаёт заявку на 10 шт., сразу переводит её в «Выполнено» и пополняет склад;
 * - restockByDocument(): для ручных заявок — робот на стадии «Выполнено» (через БП) прибавляет количество к остаткам.
 */
class PurchaseRequest
{
    public const ENTITY_TYPE_ID = 1046;
    public const CATEGORY_ID = 9;          // воронка из адреса /crm/type/1046/automation/9/
    public const AUTO_QUANTITY = 10;

    public static function createForProduct(int $productId, string $productName): void
    {
        $factory = Container::getInstance()->getFactory(self::ENTITY_TYPE_ID);
        if (!$factory) {
            self::log('Фабрика смарт-процесса ' . self::ENTITY_TYPE_ID . ' не найдена');
            return;
        }

        // Коды стадий берём из воронки, а не пишем руками:
        // первая стадия — «Новые заявки», стадия с семантикой «успех» — «Выполнено».
        $stages = $factory->getStages(self::CATEGORY_ID)->getAll();
        $stageNew = $stages ? reset($stages)->getStatusId() : null;
        $stageSuccess = null;
        foreach ($stages as $stage) {
            if ($stage->getSemantics() === PhaseSemantics::SUCCESS) {
                $stageSuccess = $stage->getStatusId();
            }
        }
        if (!$stageNew || !$stageSuccess) {
            self::log('В воронке ' . self::CATEGORY_ID . ' не найдены стадии');
            return;
        }

        // Базовая цена товара из каталога. Сумму карточки (цена × количество) CRM посчитает сама.
        $price = PriceTable::getRow([
            'select' => ['PRICE', 'CURRENCY'],
            'filter' => [
                '=PRODUCT_ID' => $productId,
                '=CATALOG_GROUP.BASE' => 'Y',
            ],
        ]);

        $item = $factory->createItem([
            'TITLE' => 'Автозакупка: ' . $productName,
            'CATEGORY_ID' => self::CATEGORY_ID,
            'STAGE_ID' => $stageNew,
            'CURRENCY_ID' => $price['CURRENCY'] ?? 'RUB',
        ]);
        $item->setProductRowsFromArrays([
            [
                'PRODUCT_ID' => $productId,
                'PRODUCT_NAME' => $productName,
                'QUANTITY' => self::AUTO_QUANTITY,
                'PRICE' => (float)($price['PRICE'] ?? 0),
            ],
        ]);

        // Агент работает без пользователя, поэтому проверку прав отключаем.
        $result = $factory->getAddOperation($item)->disableCheckAccess()->launch();
        if (!$result->isSuccess()) {
            self::log('Заявка не создана: ' . implode('; ', $result->getErrorMessages()));
            return;
        }

        // Автозаявка выполняется сразу, без менеджера: «Новые заявки» → «Выполнено».
        // Роботов отключаем, чтобы робот стадии «Выполнено» не пополнил склад второй раз —
        // пополняем сами строкой ниже.
        // Для смены стадии берём свежую карточку из базы, а не объект, оставшийся после добавления.
        $itemId = $item->getId();
        $savedItem = $factory->getItem($itemId);
        if (!$savedItem) {
            self::log('Заявка ' . $itemId . ' не найдена после создания');
            return;
        }

        $savedItem->setStageId($stageSuccess);
        $result = $factory->getUpdateOperation($savedItem)
            ->disableCheckAccess()               // у агента нет пользователя
            ->disableCheckFields()               // обязательные поля стадии «Успех» не требуем
            ->disableCheckRequiredUserFields()
            ->disableAutomation()                // робот стадии «Успех» не запускаем
            ->launch();
        if (!$result->isSuccess()) {
            self::log('Заявка ' . $itemId . ' не переведена в успех: ' . implode('; ', $result->getErrorMessages()));
            return;
        }

        self::restock($itemId);

        Notifier::autoPurchased($itemId, $productName, self::AUTO_QUANTITY);
    }

    /**
     * Ошибки пишутся в лог Битрикса (/bitrix/admin/event_log.php, модуль otus.car.parts).
     */
    private static function log(string $message): void
    {
        \CEventLog::Add([
            'SEVERITY' => 'ERROR',
            'AUDIT_TYPE_ID' => 'OTUS_CAR_PARTS',
            'MODULE_ID' => 'otus.car.parts',
            'DESCRIPTION' => $message,
        ]);
    }

    /**
     * Вызывается из блока «PHP-код» бизнес-процесса, который запускает робот на стадии «Выполнено».
     * $documentId — ID документа БП: ['crm', '...\Dynamic', 'DYNAMIC_1046_<ID карточки>'].
     */
    public static function restockByDocument(array $documentId): void
    {
        $itemId = (int)substr(strrchr((string)$documentId[2], '_'), 1);

        self::restock($itemId);
    }

    /**
     * Прибавляет к остаткам каталога количество каждого товара из карточки заявки.
     */
    public static function restock(int $itemId): void
    {
        if ($itemId <= 0 || !Loader::includeModule('crm') || !Loader::includeModule('catalog')) {
            return;
        }

        $factory = Container::getInstance()->getFactory(self::ENTITY_TYPE_ID);
        $item = $factory?->getItems([
            'select' => ['*', Item::FIELD_NAME_PRODUCTS],
            'filter' => ['=ID' => $itemId],
        ])[0] ?? null;

        if (!$item || !$item->getProductRows()) {
            return;
        }

        foreach ($item->getProductRows() as $row) {
            $productId = (int)$row->getProductId();
            if ($productId <= 0) {
                continue;
            }

            $product = ProductTable::getRow([
                'select' => ['QUANTITY'],
                'filter' => ['=ID' => $productId],
            ]);
            if (!$product) {
                continue;
            }

            Product::update($productId, [
                'QUANTITY' => (float)$product['QUANTITY'] + (float)$row->getQuantity(),
            ]);
        }
    }
}
