<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Localization\Loc;

$arActivityDescription = [
    'NAME' => Loc::getMessage('OTUS_PICK_PURCHASER_DESCR_NAME'),
    'DESCRIPTION' => Loc::getMessage('OTUS_PICK_PURCHASER_DESCR_DESCR'),
    'TYPE' => 'activity',
    'CLASS' => 'OtusPickPurchaserActivity',
    'JSCLASS' => 'BizProcActivity',
    'CATEGORY' => [
        'ID' => 'other',
    ],
    'RETURN' => [
        'Approver' => [
            'NAME' => Loc::getMessage('OTUS_PICK_PURCHASER_DESCR_FIELD_APPROVER'),
            'TYPE' => 'user',
        ],
    ],
];
