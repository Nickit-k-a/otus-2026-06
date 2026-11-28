<?php

/**
 * Одноразовый скрипт создания физической таблицы app_appointment.
 */

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/local/App/Tables/AppointmentTable.php';

use Local\App\Tables\AppointmentTable;

if (!AppointmentTable::getEntity()->getConnection()->isTableExists(AppointmentTable::getTableName())) {
    AppointmentTable::getEntity()->createDbTable();
    echo 'Таблица app_appointment успешно создана.';
} else {
    echo 'Таблица app_appointment уже существует, повторное создание не требуется.';
}