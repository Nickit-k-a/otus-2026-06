<?php

use Bitrix\Main\Loader;

// Для ID модуля из трёх частей (otus.car.parts) стандартная автозагрузка lib/ не строит namespace,
// поэтому регистрируем его явно.
Loader::registerNamespace('Otus\\CarParts', __DIR__ . '/lib');
