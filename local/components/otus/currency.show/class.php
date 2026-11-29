<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/local/App/Tables/CurrencyTable.php';

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Main\SystemException;
use Local\App\Tables\CurrencyTable as AppCurrencyTable;

/**
 * Компонент вывода курса выбранной валюты.
 *
 * Список доступных валют берётся из модуля "currency" (для параметров
 * компонента), а само значение курса — из собственной таблицы
 * Local\App\Tables\CurrencyTable (для вывода на странице).
 */
class CurrencyShowComponent extends \CBitrixComponent
{
    /**
     * Объект текущего HTTP-запроса.
     *
     * @var \Bitrix\Main\HttpRequest
     */
    protected $request;

    /**
     * Подготовка параметров компонента.
     *
     * @param array $arParams Входные параметры компонента
     * @return array Подготовленные параметры
     */
    public function onPrepareComponentParams($arParams)
    {
        $currency = trim((string)($arParams['CURRENCY'] ?? ''));
        $arParams['CURRENCY'] = $currency !== '' ? $currency : 'BYN';

        return $arParams;
    }

    /**
     * Возвращает список кодов всех валют, подключённых в модуле "currency".
     * Метод статический и публичный, чтобы его можно было переиспользовать
     * в .parameters.php для построения выпадающего списка выбора валюты,
     * не дублируя запрос.
     *
     * @return array<string, string> Массив вида ['BYN' => 'BYN', 'USD' => 'USD', ...]
     */
    public static function getCurrencyList(): array
    {
        $currencies = [];

        if (Loader::includeModule('currency')) {
            $result = \Bitrix\Currency\CurrencyTable::getList([
                'select' => ['CURRENCY'],
                'order' => ['SORT' => 'ASC'],
            ]);

            while ($row = $result->fetch()) {
                $currencies[$row['CURRENCY']] = $row['CURRENCY'];
            }
        }

        return $currencies;
    }

    /**
     * Возвращает последнюю запись по выбранной валюте: код, сумму
     * и дату обновления — только эти три параметра, без лишних полей.
     *
     * @param string $currency Код валюты, например "BYN"
     * @return array{CURRENCY: string, AMOUNT: string, DATE_UPDATE: \Bitrix\Main\Type\DateTime}|null
     */
    public function getList(string $currency): ?array
    {
        $row = AppCurrencyTable::getList([
            'select' => ['CURRENCY', 'AMOUNT', 'DATE_UPDATE'],
            'filter' => ['=CURRENCY' => $currency],
            'order' => ['DATE_UPDATE' => 'DESC'],
            'limit' => 1,
        ])->fetch();

        return $row ?: null;
    }

    /**
     * Точка входа компонента: собирает данные и подключает шаблон.
     *
     * @return void
     */
    public function executeComponent()
    {
        try {
            $this->request = Application::getInstance()->getContext()->getRequest();

            $this->arResult['CURRENCY_LIST'] = self::getCurrencyList();
            $this->arResult['ITEM'] = $this->getList($this->arParams['CURRENCY']);

            $this->IncludeComponentTemplate();
        } catch (SystemException $e) {
            ShowError($e->getMessage());
        }
    }
}