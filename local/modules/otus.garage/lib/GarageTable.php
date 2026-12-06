<?php

namespace Otus\Garage;

use Bitrix\Main\Application;
use Bitrix\Main\Entity\DatetimeField;
use Bitrix\Main\Entity\IntegerField;
use Bitrix\Main\Entity\StringField;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ORM\Data\AddResult;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\ArrayField;
use Bitrix\Main\ORM\Fields\Validators\LengthValidator;
use Bitrix\Main\Type\DateTime;

// Единый лексикон модуля: lang/ru/messages.php (см. install/index.php).
Loc::loadMessages(Application::getDocumentRoot() . '/local/modules/otus.garage/messages.php');

/**
 * Class GarageTable
 *
 * ORM-модель таблицы "Гараж": хранит список автомобилей, привязанных к сущности CRM
 * через пару полей ENTITY_TYPE_ID + ENTITY_ID. Вкладка "Гараж" выводится только для
 * клиентов (карточек Контактов), см. GarageTabHandler.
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

            'CAR_COLOR' => (new StringField('CAR_COLOR', [
                'validation' => function () {
                    return [new LengthValidator(null, 50)];
                },
            ]))->configureTitle(Loc::getMessage('OTUS_GARAGE_CAR_COLOR_FIELD')),

            'CAR_MILEAGE' => (new IntegerField('CAR_MILEAGE', []))
                ->configureTitle(Loc::getMessage('OTUS_GARAGE_CAR_MILEAGE_FIELD')),

            'DATE_CREATE' => (new DatetimeField('DATE_CREATE', [
                'default_value' => function () {
                    return new DateTime();
                },
            ]))->configureTitle(Loc::getMessage('OTUS_GARAGE_DATE_CREATE_FIELD')),

            // Множественное поле: ID сделок CRM, в которых выбран этот автомобиль.
            // Хранится JSON-массивом в колонке TEXT, заполняется DealCarLinkHandler.
            'DEAL_IDS' => (new ArrayField('DEAL_IDS'))
                ->configureSerializationJson()
                ->configureTitle(Loc::getMessage('OTUS_GARAGE_DEAL_IDS_FIELD')),
        ];
    }

    /** SQL-описание колонки DEAL_IDS для добавления в уже существующую таблицу. */
    public const DEAL_IDS_COLUMN_SQL = 'DEAL_IDS TEXT NULL';

    /**
     * Приводит значение DEAL_IDS (массив, JSON-строка или NULL) к списку уникальных ID.
     *
     * @param mixed $value
     *
     * @return int[]
     */
    public static function normalizeDealIds($value): array
    {
        if (is_string($value) && $value !== '') {
            $value = json_decode($value, true);
        }

        if (!is_array($value)) {
            return [];
        }

        $ids = array_filter(array_map('intval', $value), static function (int $id): bool {
            return $id > 0;
        });

        return array_values(array_unique($ids));
    }

    /**
     * Добавляет ID сделки в поле DEAL_IDS автомобиля (если его там ещё нет).
     *
     * @param int $carId
     * @param int $dealId
     *
     * @return void
     */
    public static function attachDeal(int $carId, int $dealId): void
    {
        if ($carId <= 0 || $dealId <= 0) {
            return;
        }

        $row = static::getList([
            'select' => ['ID', 'DEAL_IDS'],
            'filter' => ['=ID' => $carId],
        ])->fetch();

        if (!$row) {
            return;
        }

        $dealIds = static::normalizeDealIds($row['DEAL_IDS']);

        if (in_array($dealId, $dealIds, true)) {
            return;
        }

        $dealIds[] = $dealId;
        static::update($carId, ['DEAL_IDS' => $dealIds]);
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
            'select' => [
                'ID', 'CAR_BRAND', 'CAR_MODEL', 'CAR_PLATE_NUMBER', 'CAR_YEAR',
                'CAR_COLOR', 'CAR_MILEAGE', 'DATE_CREATE', 'DEAL_IDS',
            ],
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
     * Возвращает одну запись автомобиля по его идентификатору вместе с привязкой
     * к сущности CRM (ENTITY_TYPE_ID/ENTITY_ID). Используется кастомным полем
     * "Автомобиль" (см. Otus\Garage\CarUserField), чтобы по выбранной в сделке
     * машине определить её владельца (Контакт) и построить ссылку на его "Гараж".
     *
     * @param int $id Идентификатор записи otus_garage_cars.
     *
     * @return array|null
     */
    public static function getCarById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $row = static::getList([
            'select' => [
                'ID', 'ENTITY_TYPE_ID', 'ENTITY_ID', 'CAR_BRAND', 'CAR_MODEL', 'CAR_PLATE_NUMBER',
                'CAR_YEAR', 'CAR_COLOR', 'CAR_MILEAGE',
            ],
            'filter' => ['=ID' => $id],
        ])->fetch();

        return $row ?: null;
    }

    /**
     * Возвращает список всех автомобилей (всех сущностей CRM) для построения
     * выпадающего списка выбора в кастомном поле "Автомобиль" (см. CarUserField).
     *
     * @return array
     */
    public static function getAllCarsForSelector(): array
    {
        $items = [];

        $dbResult = static::getList([
            'select' => ['ID', 'CAR_BRAND', 'CAR_MODEL', 'CAR_PLATE_NUMBER'],
            'order' => ['CAR_BRAND' => 'ASC', 'CAR_MODEL' => 'ASC', 'CAR_PLATE_NUMBER' => 'ASC'],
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
     * @param array  $fields       Поля автомобиля: CAR_BRAND, CAR_MODEL, CAR_PLATE_NUMBER, CAR_YEAR,
     *                              CAR_COLOR, CAR_MILEAGE.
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
            'CAR_COLOR' => trim((string)($fields['CAR_COLOR'] ?? '')) ?: null,
            'CAR_MILEAGE' => (int)($fields['CAR_MILEAGE'] ?? 0) ?: null,
        ]);
    }
}
