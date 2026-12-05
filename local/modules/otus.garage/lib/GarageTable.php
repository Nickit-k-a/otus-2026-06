<?php

namespace Otus\Garage;

use Bitrix\Main\Application;
use Bitrix\Main\Entity\DatetimeField;
use Bitrix\Main\Entity\IntegerField;
use Bitrix\Main\Entity\StringField;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ORM\Data\AddResult;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\Validators\LengthValidator;
use Bitrix\Main\Type\DateTime;

// Единый лексикон модуля: lang/ru/messages.php (см. install/index.php).
Loc::loadMessages(Application::getDocumentRoot() . '/local/modules/otus.garage/messages.php');

/**
 * Class GarageTable
 *
 * ORM-модель таблицы "Гараж": хранит список автомобилей, привязанных к произвольной
 * сущности CRM (сделка, лид, контакт, компания) через пару полей ENTITY_TYPE_ID + ENTITY_ID.
 *
 * @package Otus\Garage
 */
class GarageTable extends DataManager
{
    /**
     * Возвращает имя таблицы в базе данных.
     *
     * @return string
     */
    public static function getTableName(): string
    {
        return 'otus_garage_cars';
    }

    /**
     * Возвращает карту полей сущности (Entity Map).
     *
     * @return array
     */
    public static function getMap(): array
    {
        return [
            'ID' => (new IntegerField('ID', []))
                ->configureTitle(Loc::getMessage('OTUS_GARAGE_ENTITY_ID_FIELD'))
                ->configurePrimary(true)
                ->configureAutocomplete(true),

            'ENTITY_TYPE_ID' => (new IntegerField('ENTITY_TYPE_ID', [
                'required' => true,
            ]))->configureTitle(Loc::getMessage('OTUS_GARAGE_ENTITY_TYPE_ID_FIELD')),

            'ENTITY_ID' => (new IntegerField('ENTITY_ID', [
                'required' => true,
            ]))->configureTitle(Loc::getMessage('OTUS_GARAGE_ENTITY_ELEMENT_ID_FIELD')),

            'CAR_BRAND' => (new StringField('CAR_BRAND', [
                'required' => true,
                'validation' => function () {
                    return [new LengthValidator(null, 100)];
                },
            ]))->configureTitle(Loc::getMessage('OTUS_GARAGE_CAR_BRAND_FIELD')),

            'CAR_MODEL' => (new StringField('CAR_MODEL', [
                'validation' => function () {
                    return [new LengthValidator(null, 100)];
                },
            ]))->configureTitle(Loc::getMessage('OTUS_GARAGE_CAR_MODEL_FIELD')),

            'CAR_PLATE_NUMBER' => (new StringField('CAR_PLATE_NUMBER', [
                'required' => true,
                'validation' => function () {
                    return [new LengthValidator(null, 20)];
                },
            ]))->configureTitle(Loc::getMessage('OTUS_GARAGE_CAR_PLATE_NUMBER_FIELD')),

            'CAR_YEAR' => (new IntegerField('CAR_YEAR', []))
                ->configureTitle(Loc::getMessage('OTUS_GARAGE_CAR_YEAR_FIELD')),

            'DATE_CREATE' => (new DatetimeField('DATE_CREATE', [
                'default_value' => function () {
                    return new DateTime();
                },
            ]))->configureTitle(Loc::getMessage('OTUS_GARAGE_DATE_CREATE_FIELD')),
        ];
    }

    /**
     * Возвращает список автомобилей, привязанных к указанной сущности CRM.
     *
     * @param int $entityTypeId Код типа сущности CRM (\CCrmOwnerType::Deal и т.п.).
     * @param int $entityId     Идентификатор сущности CRM.
     *
     * @return array
     */
    public static function getListByEntity(int $entityTypeId, int $entityId): array
    {
        $items = [];

        if ($entityTypeId <= 0 || $entityId <= 0) {
            return $items;
        }

        $dbResult = static::getList([
            'select' => ['ID', 'CAR_BRAND', 'CAR_MODEL', 'CAR_PLATE_NUMBER', 'CAR_YEAR', 'DATE_CREATE'],
            'filter' => [
                '=ENTITY_TYPE_ID' => $entityTypeId,
                '=ENTITY_ID' => $entityId,
            ],
            'order' => ['ID' => 'DESC'],
        ]);

        while ($row = $dbResult->fetch()) {
            $items[] = $row;
        }

        return $items;
    }

    /**
     * Добавляет автомобиль в "Гараж" указанной сущности CRM.
     *
     * @param int    $entityTypeId Код типа сущности CRM.
     * @param int    $entityId     Идентификатор сущности CRM.
     * @param array  $fields       Поля автомобиля: CAR_BRAND, CAR_MODEL, CAR_PLATE_NUMBER, CAR_YEAR.
     *
     * @return AddResult
     */
    public static function addCar(int $entityTypeId, int $entityId, array $fields): AddResult
    {
        return static::add([
            'ENTITY_TYPE_ID' => $entityTypeId,
            'ENTITY_ID' => $entityId,
            'CAR_BRAND' => trim((string)($fields['CAR_BRAND'] ?? '')),
            'CAR_MODEL' => trim((string)($fields['CAR_MODEL'] ?? '')),
            'CAR_PLATE_NUMBER' => trim((string)($fields['CAR_PLATE_NUMBER'] ?? '')),
            'CAR_YEAR' => (int)($fields['CAR_YEAR'] ?? 0) ?: null,
        ]);
    }
}
