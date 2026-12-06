<?php

namespace Otus\CarParts;

use Bitrix\Catalog\Model\Product;
use Bitrix\Catalog\ProductTable;
use Bitrix\Crm\Product\Catalog;
use Bitrix\Main\Loader;
use Bitrix\Main\Web\HttpClient;

/**
 * Агент: раз в сутки получает из внешнего сервиса текущий остаток каждого товара
 * каталога CRM и записывает его в b_catalog_product.QUANTITY.
 * Если остаток обнулился — создаёт заявку на закупку.
 */
class StockAgent
{
    private const SERVICE_URL = 'https://www.random.org/integers/?num=1&min=0&max=9&col=1&base=10&format=plain&rnd=new';

    public static function run(): string
    {
        if (Loader::includeModule('catalog') && Loader::includeModule('crm')) {
            self::updateQuantities();
        }

        // Агент должен вернуть строку своего вызова, иначе Битрикс удалит его из расписания.
        return '\\' . __METHOD__ . '();';
    }

    private static function updateQuantities(): void
    {
        $products = ProductTable::getList([
            'select' => ['ID', 'NAME' => 'IBLOCK_ELEMENT.NAME'],
            'filter' => [
                '=IBLOCK_ELEMENT.IBLOCK_ID' => Catalog::getDefaultId(),
                '=TYPE' => ProductTable::TYPE_PRODUCT,
            ],
        ]);

        $http = new HttpClient([
            'socketTimeout' => 10,
            'streamTimeout' => 10,
        ]);

        while ($product = $products->fetch()) {
            $response = trim((string)$http->get(self::SERVICE_URL));

            if ($http->getStatus() !== 200 || !ctype_digit($response)) {
                continue;
            }

            $quantity = (int)$response;

            Product::update((int)$product['ID'], ['QUANTITY' => $quantity]);

            if ($quantity === 0) {
                PurchaseRequest::createForProduct((int)$product['ID'], (string)$product['NAME']);
            }
        }
    }
}
