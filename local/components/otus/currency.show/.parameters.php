<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

require_once __DIR__ . '/class.php';

$arComponentParameters = [
    'GROUPS' => [],
    'PARAMETERS' => [
        'CURRENCY' => [
            'PARENT' => 'BASE',
            'NAME' => 'Валюта для вывода',
            'TYPE' => 'LIST',
            'VALUES' => CurrencyShowComponent::getCurrencyList(),
            'DEFAULT' => 'BYN',
        ],
    ],
];