<?php

/**
 * ajax.php — единственная точка входа, которую Битрикс дергает лениво при клике на вкладку
 * "Гараж" в карточке CRM (см. ключ "loader.serviceUrl" в GarageTabHandler::onEntityDetailsTabsInitialized),
 * а также форма добавления автомобиля из шаблона компонента (OtusGarage.showAddPopup/reloadTab).
 *
 * GET  action=view (или без action) + ENTITY_ID/ENTITY_TYPE_ID
 *      — рендерит HTML вкладки (кнопка "Добавить автомобиль" + грид) и отдаёт его как есть.
 *      Используется при первой ленивой загрузке вкладки и при OtusGarage.reloadTab()
 *      после успешного добавления машины.
 *
 * POST action=add + ENTITY_ID/ENTITY_TYPE_ID/CAR_BRAND/CAR_MODEL/CAR_PLATE_NUMBER/CAR_YEAR/
 *      CAR_COLOR/CAR_MILEAGE/sessid
 *      — добавляет автомобиль через GarageTable::addCar() и отдаёт JSON вида
 *      {"success": bool, "errors": string[]}. Именно такой формат разбирает
 *      OtusGarage.showAddPopup в шаблоне компонента — HTML здесь отдавать нельзя.
 */

define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Web\Json;
use Otus\Garage\GarageTable;

/**
 * @global CMain $APPLICATION
 */

/*
 * тексты
 * OTUS_GARAGE_SESSID_ERROR / OTUS_GARAGE_MODULE_NOT_INSTALLED / OTUS_GARAGE_INVALID_ENTITY
 * лежат в lang/ru/class.php (рядом с class.php компонента).
 */
Loc::loadMessages(__DIR__ . '/class.php');


$componentParams = $_REQUEST['PARAMS']['params'] ?? null;

if (is_array($componentParams)) {
    $entityId = (int)($componentParams['ENTITY_ID'] ?? 0);
    $entityTypeId = (int)($componentParams['ENTITY_TYPE_ID'] ?? 0);
} else {
    $entityId = (int)($_REQUEST['ENTITY_ID'] ?? 0);
    $entityTypeId = (int)($_REQUEST['ENTITY_TYPE_ID'] ?? 0);
}

$action = (string)($_REQUEST['action'] ?? 'view');

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];

    if (!check_bitrix_sessid()) {
        $errors[] = Loc::getMessage('OTUS_GARAGE_SESSID_ERROR');
    } elseif (!Loader::includeModule('otus.garage')) {
        $errors[] = Loc::getMessage('OTUS_GARAGE_MODULE_NOT_INSTALLED');
    } elseif ($entityId <= 0 || $entityTypeId <= 0) {
        $errors[] = Loc::getMessage('OTUS_GARAGE_INVALID_ENTITY');
    } else {
        $addResult = GarageTable::addCar($entityTypeId, $entityId, [
            'CAR_BRAND' => $_POST['CAR_BRAND'] ?? '',
            'CAR_MODEL' => $_POST['CAR_MODEL'] ?? '',
            'CAR_PLATE_NUMBER' => $_POST['CAR_PLATE_NUMBER'] ?? '',
            'CAR_YEAR' => $_POST['CAR_YEAR'] ?? '',
            'CAR_COLOR' => $_POST['CAR_COLOR'] ?? '',
            'CAR_MILEAGE' => $_POST['CAR_MILEAGE'] ?? '',
        ]);

        if (!$addResult->isSuccess()) {
            $errors = $addResult->getErrorMessages();
        }
    }

    header('Content-Type: application/json; charset=utf-8');
    echo Json::encode([
        'success' => empty($errors),
        'errors' => $errors,
    ]);
} else {
    /*
     * otus:garage.tab подключает bitrix:main.ui.grid, которому для инициализации на
     * клиенте нужен JS-модуль "main.grid". 
     */
    $APPLICATION->ShowAjaxHead();

    ob_start();
    $APPLICATION->IncludeComponent(
        'otus:garage.tab',
        '',
        [
            'ENTITY_ID' => $entityId,
            'ENTITY_TYPE_ID' => $entityTypeId,
        ],
        false,
        ['HIDE_ICONS' => true]
    );
    echo ob_get_clean();
}

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php';
