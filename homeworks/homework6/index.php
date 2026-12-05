<?

use Bitrix\Main\Page\Asset;

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php"); ?>
<?php
$APPLICATION->SetTitle("ДЗ #6: Написание своего модуля");

Asset::getInstance()->addCss('//cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css');


?>
<h1 class="mb-3"><? $APPLICATION->ShowTitle() ?></h1>

<h4 class="mb-3">Пояснительная записка</h4>
<div>
    Реализован модуль <code>otus.garage</code> ("Гараж") — кастомная сущность и компонент для карточки CRM.
    <br><br>
    Что сделано:
    <ul>
        <li>
            Своя таблица БД <code>otus_garage_cars</code> и ORM-модель <code>GarageTable</code>
            (D7 Data Manager) — хранит автомобили клиента: марка, модель, госномер, год.
            Таблица связана с сущностью CRM через пару полей <code>ENTITY_TYPE_ID</code>/<code>ENTITY_ID</code>,
            то есть один клиент (контакт/компания) может иметь несколько автомобилей.
        </li>
        <li>
            Обработчик события <code>onEntityDetailsTabsInitialized</code> модуля <code>crm</code>
            (класс <code>GarageTabHandler</code>) — добавляет вкладку "Гараж" в карточку CRM-сущности,
            не трогая код самой CRM.
        </li>
        <li>
            Компонент <code>otus:garage.tab</code> — главный файл <code>class.php</code> готовит данные
            (список автомобилей клиента через <code>GarageTable</code>) и передаёт их в шаблон, который
            выводит список через стандартный <code>bitrix:main.ui.grid</code>, а также форму добавления
            автомобиля и попап с деталями конкретной машины.
        </li>
        <li>
            <code>ajax.php</code> компонента — отдаёт HTML фрагмент вкладки при её ленивой подгрузке
            (первое открытие вкладки) и обрабатывает добавление нового автомобиля (POST, с проверкой
            <code>check_bitrix_sessid()</code>), возвращая JSON с результатом.
        </li>
        <li>
            Установка/удаление модуля — <code>install/index.php</code>: создаёт/удаляет таблицу БД
            при установке/удалении модуля, регистрирует обработчик события CRM.
        </li>
    </ul>
</div>
<br>
<br>
<hr>

<div class="card shadow-sm mt-4">
    <div class="card-header bg-success text-white">
        Файлы проекта
    </div>
    <ul class="list-group list-group-flush">

        <li class="list-group-item list-group-item-action">
            <a href="/crm/deal/details/5/"
               class="d-flex justify-content-between align-items-center">
                <span>
                    Ссылка на тестовую страницу с компонентом (вкладка "Гараж" в карточке CRM)
                </span>
                <span class="badge bg-warning">
                    Ссылка на просмотр
                </span>
            </a>
        </li>

        <li class="list-group-item list-group-item-action">
            <a href="/bitrix/admin/partner_modules.php?lang=ru"
               class="d-flex justify-content-between align-items-center">
                <span>
                    Ссылка на установленные решения, модуль: otus.garage (Гараж)
                </span>
                <span class="badge bg-warning">
                    Ссылка на просмотр в админке
                </span>
            </a>
        </li>

        <li class="list-group-item list-group-item-action">
            <a href="/bitrix/admin/perfmon_table.php?lang=ru&table_name=otus_garage_cars"
               class="d-flex justify-content-between align-items-center">
                <span>
                    Ссылка на таблицу otus_garage_cars
                </span>
                <span class="badge bg-warning">
                    Ссылка на просмотр в админке
                </span>
            </a>
        </li>

        <li class="list-group-item list-group-item-action">
            <a href="/bitrix/admin/fileman_file_view.php?path=%2Flocal%2Fmodules%2Fotus.garage%2Finstall%2Findex.php&site=s1&lang=ru"
               class="d-flex justify-content-between align-items-center">
                <span>
                    install/index.php — класс установки и удаления модуля
                </span>
                <span class="badge bg-warning">
                    файл в админке
                </span>
            </a>
        </li>

        <li class="list-group-item list-group-item-action">
            <a href="/bitrix/admin/fileman_file_view.php?path=%2Flocal%2Fmodules%2Fotus.garage%2Finstall%2Fcomponents%2Fotus%2Fgarage.tab%2Fclass.php&site=s1&lang=ru"
               class="d-flex justify-content-between align-items-center">
                <span>
                    class.php — главный файл компонента, выводит в грид (bitrix:main.ui.grid) список автомобилей
                </span>
                <span class="badge bg-warning">
                    файл в админке
                </span>
            </a>
        </li>

        <li class="list-group-item list-group-item-action">
            <a href="/bitrix/admin/fileman_file_view.php?path=%2Flocal%2Fmodules%2Fotus.garage%2Flib%2FGarageTable.php&site=s1&lang=ru"
               class="d-flex justify-content-between align-items-center">
                <span>
                    GarageTable.php — ORM-модель таблицы "Гараж"
                </span>
                <span class="badge bg-warning">
                    файл в админке
                </span>
            </a>
        </li>

        <li class="list-group-item list-group-item-action">
            <a href="/bitrix/admin/fileman_file_view.php?path=%2Flocal%2Fmodules%2Fotus.garage%2Flib%2FGarageTabHandler.php&site=s1&lang=ru"
               class="d-flex justify-content-between align-items-center">
                <span>
                    GarageTabHandler.php — обработчик события onEntityDetailsTabsInitialized модуля crm
                </span>
                <span class="badge bg-warning">
                    файл в админке
                </span>
            </a>
        </li>
    </ul>
</div>

<? require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php"); ?>
