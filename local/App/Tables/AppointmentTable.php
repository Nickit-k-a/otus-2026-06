<?php

namespace Local\App\Tables;

use Bitrix\Main\Entity\DataManager;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\Relations\Reference;
use Bitrix\Main\ORM\Query\Join;
use Bitrix\Iblock\Elements\ElementdocTable;
use Bitrix\Iblock\Elements\ElementProcsTable;

/**
 * Модель таблицы записей на приём.
 *
 * Связывает инфоблок "Доктора" (ElementdocTable) и инфоблок
 * "Процедуры" (ElementProcsTable) по первичному ключу каждого
 * элемента через поля DOCTOR_ID / PROCEDURE_ID.
 */
class AppointmentTable extends DataManager
{
    /**
     * Имя физической таблицы в базе данных.
     *
     * @return string
     */
    public static function getTableName(): string
    {
        return 'app_appointment';
    }

    /**
     * Карта полей таблицы: числовые поля, строковое поле,
     * поле даты и две связи (Reference) с инфоблоками.
     *
     * @return array
     */
    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary(true)
                ->configureAutocomplete(true)
                ->configureTitle('Идентификатор записи'),

            // числовой тип — хранит ID доктора
            (new IntegerField('DOCTOR_ID'))
                ->configureRequired(true)
                ->configureTitle('Идентификатор доктора'),

            // числовой тип — хранит ID процедуры
            (new IntegerField('PROCEDURE_ID'))
                ->configureRequired(true)
                ->configureTitle('Идентификатор процедуры'),

            // строковый тип — комментарий пациента
            (new StringField('COMMENT'))
                ->configureSize(500)
                ->configureTitle('Комментарий пациента'),

            (new DatetimeField('APPOINTMENT_DATE'))
                ->configureRequired(true)
                ->configureTitle('Дата и время записи'),

            // связываемый тип — связь с инфоблоком "Доктора" по первичному ключу
            new Reference(
                'DOCTOR',
                ElementdocTable::class,
                Join::on('this.DOCTOR_ID', 'ref.ID')
            ),

            // связываемый тип — связь с инфоблоком "Процедуры" по первичному ключу
            new Reference(
                'PROCEDURE',
                ElementProcsTable::class,
                Join::on('this.PROCEDURE_ID', 'ref.ID')
            ),
        ];
    }
}