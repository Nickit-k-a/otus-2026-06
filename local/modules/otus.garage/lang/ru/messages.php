<?php
/**
 * Единый файл локализации всего модуля otus.garage (install/index.php + lib/*.php).
 * Все файлы модуля (кроме компонента — у него своя, отдельная lang-папка внутри
 * install/components/otus/garage.tab/, см. README) грузят этот файл одним и тем же
 * "виртуальным" путём через Loc::loadMessages(), поэтому отдельные под-папки
 * install/ и lib/ внутри lang/ru/ больше не нужны.
 */

// install/index.php — название и описание модуля в списке "Настройки → Модули"
$MESS['OTUS_GARAGE_MODULE_NAME'] = 'Гараж в CRM';
$MESS['OTUS_GARAGE_MODULE_DESCRIPTION'] = 'Добавляет на карточку Контакта (клиента) CRM вкладку "Гараж" со списком автомобилей, привязанных к этому клиенту.';

// lib/GarageTable.php — заголовки полей ORM-модели Otus\Garage\GarageTable
$MESS['OTUS_GARAGE_ENTITY_ID_FIELD'] = 'Идентификатор записи';
$MESS['OTUS_GARAGE_ENTITY_TYPE_ID_FIELD'] = 'Тип сущности CRM';
$MESS['OTUS_GARAGE_ENTITY_ELEMENT_ID_FIELD'] = 'Идентификатор сущности CRM';
$MESS['OTUS_GARAGE_CAR_BRAND_FIELD'] = 'Марка автомобиля';
$MESS['OTUS_GARAGE_CAR_MODEL_FIELD'] = 'Модель автомобиля';
$MESS['OTUS_GARAGE_CAR_PLATE_NUMBER_FIELD'] = 'Государственный номер';
$MESS['OTUS_GARAGE_CAR_YEAR_FIELD'] = 'Год выпуска';
$MESS['OTUS_GARAGE_CAR_COLOR_FIELD'] = 'Цвет автомобиля';
$MESS['OTUS_GARAGE_CAR_MILEAGE_FIELD'] = 'Пробег, км';
$MESS['OTUS_GARAGE_DATE_CREATE_FIELD'] = 'Дата добавления';
$MESS['OTUS_GARAGE_DEAL_IDS_FIELD'] = 'Сделки';
$MESS['OTUS_GARAGE_VALIDATION_BRAND_REQUIRED'] = 'Поле "Марка автомобиля" обязательно для заполнения';
$MESS['OTUS_GARAGE_VALIDATION_PLATE_REQUIRED'] = 'Поле "Государственный номер" обязательно для заполнения';

// lib/GarageTabHandler.php — название вкладки на карточке CRM
$MESS['OTUS_GARAGE_TAB_NAME'] = 'Гараж';

// lib/CarUserField.php — кастомное поле "Автомобиль" на карточке Сделки CRM
$MESS['OTUS_GARAGE_UF_TYPE_NAME'] = 'Автомобиль (Гараж)';
$MESS['OTUS_GARAGE_UF_FIELD_LABEL'] = 'Автомобиль';
$MESS['OTUS_GARAGE_UF_SELECT_EMPTY'] = '(не выбран)';
$MESS['OTUS_GARAGE_UF_GO_TO_OWNER'] = 'Перейти к владельцу и его гаражу';
$MESS['OTUS_GARAGE_UF_GO_TO_CONTACT'] = 'Перейти к владельцу';
$MESS['OTUS_GARAGE_UF_LABEL_BRAND'] = 'Марка';
$MESS['OTUS_GARAGE_UF_LABEL_MODEL'] = 'Модель';
$MESS['OTUS_GARAGE_UF_LABEL_PLATE'] = 'Гос. номер';
$MESS['OTUS_GARAGE_UF_LABEL_YEAR'] = 'Год выпуска';
$MESS['OTUS_GARAGE_UF_LABEL_COLOR'] = 'Цвет';
$MESS['OTUS_GARAGE_UF_LABEL_MILEAGE'] = 'Пробег';
$MESS['OTUS_GARAGE_UF_MILEAGE_UNIT'] = 'км';

// lib/DealOpenGuard.php — запрет второй незакрытой сделки по автомобилю
$MESS['OTUS_GARAGE_GUARD_ERROR'] = 'По автомобилю #CAR# уже есть незакрытый заказ-наряд: #DEALS#. Закройте его, прежде чем создавать новый.';
$MESS['OTUS_GARAGE_GUARD_NOTIFY'] = 'Попытка создать новый заказ-наряд по автомобилю #CAR#, пока не закрыта ваша сделка #DEAL#.';
