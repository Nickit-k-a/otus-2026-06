<?php

namespace Otus\Garage;

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\ORM\Fields\IntegerField;

// Единый лексикон модуля: lang/ru/messages.php (см. install/index.php).
Loc::loadMessages(Application::getDocumentRoot() . '/local/modules/otus.garage/messages.php');

/**
 * Class CarUserField
 *
 * Кастомный тип пользовательского свойства Bitrix ("Автомобиль (Гараж)"),
 * который добавляется на карточку Сделки CRM полем UF_CRM_GARAGE_CAR
 * (см. otus_garage::InstallUserField() в install/index.php).
 *
 * Поле хранит ID записи из otus_garage_cars (целое число). В режиме редактирования
 * выводится select со списком "Марка Модель — Гос.номер" по всем автомобилям таблицы
 * otus_garage_cars. В режиме просмотра значение выводится ссылкой на карточку
 * Контакта-владельца этой машины с открытием вкладки "Гараж"
 * (см. GarageTabHandler::TAB_ID = 'otus_garage_tab').
 *
 * Регистрируется статически через EventManager::registerEventHandler() на событие
 * main::OnUserTypeBuildList (см. install/index.php), поэтому тип поля пропадает
 * из списка доступных типов при удалении модуля.
 *
 * @package Otus\Garage
 */
class CarUserField
{
    /** Символьный код типа пользовательского поля. */
    public const USER_TYPE_ID = 'otus_garage_car';

    /**
     * Обработчик события main::OnUserTypeBuildList. Описывает кастомный тип поля
     * для системы пользовательских свойств Bitrix (CUserTypeManager).
     *
     * @return array
     */
    public static function GetUserTypeDescription(): array
    {
        return [
            'USER_TYPE_ID' => self::USER_TYPE_ID,
            'CLASS_NAME' => __CLASS__,
            'DESCRIPTION' => Loc::getMessage('OTUS_GARAGE_UF_TYPE_NAME'),
            'BASE_TYPE' => \CUserTypeManager::BASE_TYPE_INT,
            'VIEW_CALLBACK' => [__CLASS__, 'GetPublicView'],
            'EDIT_CALLBACK' => [__CLASS__, 'GetPublicEdit'],
        ];
    }

    /**
     * Просмотр значения в карточке CRM (CUserTypeManager::getPublicView).
     *
     * @param array $arUserField Описание поля, текущее значение в VALUE.
     * @param array $arAdditionalParameters
     *
     * @return string
     */
    public static function GetPublicView($arUserField, $arAdditionalParameters = []): string
    {
        $html = self::renderCarLink(self::extractCarId($arUserField['VALUE'] ?? null), true);

        return $html !== ''
            ? $html
            : htmlspecialcharsbx((string)Loc::getMessage('OTUS_GARAGE_UF_SELECT_EMPTY'));
    }

    /**
     * Редактирование значения в карточке CRM (CUserTypeManager::getPublicEdit).
     *
     * @param array $arUserField Описание поля, текущее значение в VALUE.
     * @param array $arAdditionalParameters Может содержать NAME — имя поля формы.
     *
     * @return string
     */
    public static function GetPublicEdit($arUserField, $arAdditionalParameters = []): string
    {
        if (!Loader::includeModule('otus.garage')) {
            return '';
        }

        // Стили штатных списков карточки CRM ("Тип сделки", "Источник").
        Extension::load('ui.forms');

        $fieldName = (string)($arAdditionalParameters['NAME'] ?? $arUserField['FIELD_NAME']);
        $selectedId = self::extractCarId($arUserField['VALUE'] ?? null);

        return '<div class="ui-ctl ui-ctl-after-icon ui-ctl-dropdown ui-ctl-w100">'
            . '<div class="ui-ctl-after ui-ctl-icon-angle"></div>'
            . self::buildCarSelect($fieldName, $selectedId, 'ui-ctl-element')
            . '</div>';
    }

    /**
     * Строит select со списком автомобилей.
     *
     * @param string $name Имя поля формы.
     * @param int $selectedId ID выбранного автомобиля.
     * @param string $cssClass CSS-класс select'а.
     *
     * @return string
     */
    private static function buildCarSelect(string $name, int $selectedId, string $cssClass): string
    {
        $html = '<select name="' . htmlspecialcharsbx($name) . '" class="' . htmlspecialcharsbx($cssClass) . '">';
        $html .= '<option value="">' . htmlspecialcharsbx((string)Loc::getMessage('OTUS_GARAGE_UF_SELECT_EMPTY')) . '</option>';

        foreach (GarageTable::getAllCarsForSelector() as $car) {
            $selected = ($selectedId > 0 && $selectedId === (int)$car['ID']) ? ' selected' : '';
            $html .= '<option value="' . (int)$car['ID'] . '"' . $selected . '>'
                . htmlspecialcharsbx(self::formatCarLabel($car)) . '</option>';
        }

        return $html . '</select>';
    }

    /**
     * Значение UF может прийти скаляром или массивом (в зависимости от места вызова).
     *
     * @param mixed $value
     *
     * @return int
     */
    private static function extractCarId($value): int
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        return (int)$value;
    }

    /**
     * Возвращает тип столбца БД (b_uts_crm_deal.UF_CRM_GARAGE_CAR) — целое число
     * (хранится ID записи otus_garage_cars).
     *
     * @param array $arUserField
     *
     * @return string
     */
    public static function GetDBColumnType($arUserField): string
    {
        // Значение подставляется прямо в "ALTER TABLE b_uts_crm_deal ADD UF_... <тип>",
        // поэтому здесь нужен настоящий SQL-тип столбца, а не код базового типа ('N').
        $sqlHelper = Application::getConnection()->getSqlHelper();

        if (method_exists($sqlHelper, 'getColumnTypeByField')) {
            return $sqlHelper->getColumnTypeByField(new IntegerField('VALUE'));
        }

        return 'int(18)';
    }

    /**
     * Приводит значение поля из формы к виду для сохранения в БД.
     *
     * @param array $arUserField
     * @param array $value
     *
     * @return array
     */
    public static function ConvertToDB($arUserField, $value): array
    {
        $carId = (int)($value['VALUE'] ?? 0);
        $value['VALUE'] = $carId > 0 ? $carId : false;

        return $value;
    }

    /**
     * Приводит значение поля, полученное из БД, к виду для использования в коде/шаблонах.
     *
     * @param array $arUserField
     * @param array $value
     *
     * @return array
     */
    public static function ConvertFromDB($arUserField, $value): array
    {
        $value['VALUE'] = (int)($value['VALUE'] ?? 0);

        return $value;
    }

    /**
     * Выводит HTML формы редактирования поля: select со списком автомобилей
     * ("Марка Модель — Гос.номер") из таблицы otus_garage_cars.
     *
     * @param array $arUserField
     * @param array $arHtmlControl Содержит NAME (имя input'а формы) и VALUE (текущее значение).
     *
     * @return string
     */
    public static function GetEditFormHTML($arUserField, $arHtmlControl): string
    {
        if (!Loader::includeModule('otus.garage')) {
            return '';
        }

        return self::buildCarSelect(
            (string)$arHtmlControl['NAME'],
            (int)($arHtmlControl['VALUE'] ?? 0),
            'otus-garage-car-select'
        );
    }

    /**
     * Алиас GetEditFormHTML для публичного (не административного) режима редактирования,
     * который использует карточка Сделки CRM.
     *
     * @param array $arUserField
     * @param array $arHtmlControl
     *
     * @return string
     */
    public static function GetPublicEditHTML($arUserField, $arHtmlControl): string
    {
        return self::GetEditFormHTML($arUserField, $arHtmlControl);
    }

    /**
     * Выводит значение поля в карточке Сделки CRM (публичный режим просмотра):
     * ссылкой на карточку Контакта-владельца машины с открытием вкладки "Гараж".
     *
     * @param array $arUserField
     * @param array $arHtmlControl Содержит VALUE (ID записи otus_garage_cars).
     *
     * @return string
     */
    public static function GetPublicViewHTML($arUserField, $arHtmlControl): string
    {
        return self::renderCarLink((int)($arHtmlControl['VALUE'] ?? 0), true);
    }

    /**
     * Выводит значение поля в административных списках/гридах Bitrix
     * (например, список сделок в административном разделе).
     *
     * @param array $arUserField
     * @param array $arHtmlControl
     *
     * @return string
     */
    public static function GetAdminListViewHTML($arUserField, $arHtmlControl): string
    {
        return self::renderCarLink((int)($arHtmlControl['VALUE'] ?? 0));
    }

    /**
     * Строит подпись автомобиля для select'а: "Марка Модель — Гос.номер".
     *
     * @param array $car Запись из GarageTable (CAR_BRAND, CAR_MODEL, CAR_PLATE_NUMBER).
     *
     * @return string
     */
    private static function formatCarLabel(array $car): string
    {
        $title = trim((string)$car['CAR_BRAND'] . ' ' . (string)$car['CAR_MODEL']);

        return $title . ' — ' . (string)$car['CAR_PLATE_NUMBER'];
    }

    /**
     * Строит HTML-ссылку на выбранный автомобиль. Если у машины есть владелец —
     * Контакт CRM (ENTITY_TYPE_ID === \CCrmOwnerType::Contact), ссылка ведёт на его
     * карточку с открытием вкладки "Гараж" (якорь #otus_garage_tab совпадает с
     * идентификатором вкладки, который использует GarageTabHandler::TAB_ID).
     *
     * @param int $carId Идентификатор записи otus_garage_cars.
     * @param bool $withDetails Выводить под ссылкой все характеристики (карточка сделки).
     *
     * @return string
     */
    private static function renderCarLink(int $carId, bool $withDetails = false): string
    {
        if ($carId <= 0 || !Loader::includeModule('otus.garage')) {
            return '';
        }

        $car = GarageTable::getCarById($carId);

        if (!$car) {
            return '';
        }

        $title = self::formatCarLabel($car);
        $entityTypeId = (int)$car['ENTITY_TYPE_ID'];
        $entityId = (int)$car['ENTITY_ID'];

        $isContactOwner = Loader::includeModule('crm')
            && $entityTypeId === \CCrmOwnerType::Contact
            && $entityId > 0;

        $details = $withDetails ? self::renderCarDetails($car) : '';

        if (!$isContactOwner) {
            return htmlspecialcharsbx($title) . $details;
        }

        $url = '/crm/contact/details/' . $entityId . '/';

        // Группам, которым вкладка "Гараж" скрыта, ссылка открывает обычную карточку контакта.
        if (!GarageAccess::canSeeGarageTab()) {
            return '<a href="' . htmlspecialcharsbx($url) . '" target="_top"'
                . ' title="' . htmlspecialcharsbx((string)Loc::getMessage('OTUS_GARAGE_UF_GO_TO_CONTACT')) . '">'
                . htmlspecialcharsbx($title) . '</a>' . $details;
        }

        return '<a href="' . htmlspecialcharsbx($url) . '" target="_top"'
            . ' data-slider-ignore-autobinding="true"'
            . ' onclick="' . htmlspecialcharsbx(self::buildOpenGarageTabScript($entityId)) . '"'
            . ' title="' . htmlspecialcharsbx((string)Loc::getMessage('OTUS_GARAGE_UF_GO_TO_OWNER')) . '">'
            . htmlspecialcharsbx($title) . '</a>' . $details;
    }

    /**
     * Список характеристик автомобиля под ссылкой: "Марка: …", "Модель: …" и т.д.
     * Пустые характеристики не выводятся.
     *
     * @param array $car Запись из GarageTable::getCarById().
     *
     * @return string
     */
    private static function renderCarDetails(array $car): string
    {
        $mileage = (int)($car['CAR_MILEAGE'] ?? 0);

        $rows = [
            'OTUS_GARAGE_UF_LABEL_BRAND' => (string)($car['CAR_BRAND'] ?? ''),
            'OTUS_GARAGE_UF_LABEL_MODEL' => (string)($car['CAR_MODEL'] ?? ''),
            'OTUS_GARAGE_UF_LABEL_PLATE' => (string)($car['CAR_PLATE_NUMBER'] ?? ''),
            'OTUS_GARAGE_UF_LABEL_YEAR' => (int)($car['CAR_YEAR'] ?? 0) > 0 ? (string)(int)$car['CAR_YEAR'] : '',
            'OTUS_GARAGE_UF_LABEL_COLOR' => (string)($car['CAR_COLOR'] ?? ''),
            'OTUS_GARAGE_UF_LABEL_MILEAGE' => $mileage > 0
                ? number_format($mileage, 0, '', ' ') . ' ' . Loc::getMessage('OTUS_GARAGE_UF_MILEAGE_UNIT')
                : '',
        ];

        $html = '';

        foreach ($rows as $labelCode => $value) {
            if (trim($value) === '') {
                continue;
            }

            $html .= '<div><span style="color:#828b95;">'
                . htmlspecialcharsbx((string)Loc::getMessage($labelCode)) . ':</span> '
                . htmlspecialcharsbx($value) . '</div>';
        }

        return $html !== '' ? '<div style="margin-top:6px;line-height:1.6;">' . $html . '</div>' : '';
    }

    /**
     * JS для onclick: открывает карточку контакта в слайдере и, когда она загрузится,
     * нажимает на вкладку "Гараж" (data-id = GarageTabHandler::TAB_ID).
     * Скрипт инлайновый, потому что редактор карточки CRM вставляет HTML поля
     * без выполнения тегов <script>.
     *
     * @param int $contactId
     *
     * @return string
     */
    private static function buildOpenGarageTabScript(int $contactId): string
    {
        $tabId = 'otus_garage_tab';
        $tabSelector = json_encode('[data-id="' . $tabId . '"] .main-buttons-item-link');
        $fallbackEvent = json_encode('contact_' . $contactId . '_details_click_' . $tabId);

        return 'var h=(window.top&&window.top.BX&&window.top.BX.SidePanel)?window.top.BX:window.BX;'
            . 'if(!h||!h.SidePanel){return true;}'
            . 'event.preventDefault();event.stopPropagation();'
            . 'h.SidePanel.Instance.open(this.href,{events:{onLoad:function(e){'
            . 'var w=e.getSlider().getFrameWindow(),n=0,t=setInterval(function(){'
            . 'var b=w.document.querySelector(' . $tabSelector . ');'
            . 'if(b){clearInterval(t);b.click();}'
            . 'else if(++n>50){clearInterval(t);if(w.BX){w.BX.onCustomEvent(' . $fallbackEvent . ');}}'
            . '},100);}}});return false;';
    }
}
