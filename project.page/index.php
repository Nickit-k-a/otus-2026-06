<?php

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';

/**
 * Демо-страница проекта «Автосервис»:
 * 1) пользователи по ролям из ТЗ со ссылками для входа под ними;
 * 2) ручной запуск агента обновления остатков (\Otus\CarParts\StockAgent::run());
 * 3) товары каталога CRM с текущим остатком и ссылкой на карточку в админке.
 *
 * @global CMain $APPLICATION
 * @global CUser $USER
 */

use Bitrix\Catalog\ProductTable;
use Bitrix\Crm\Product\Catalog;
use Bitrix\Main\Context;
use Bitrix\Main\Loader;
use Bitrix\Main\UI\Extension;

$APPLICATION->SetTitle('Демо: роли, агент, товары');
Extension::load(['ui.buttons', 'ui.alerts']);

/*
 * Пользователи по ТЗ. Заполните NAME и AUTH_URL (ссылку для авторизации).
 * Пустой AUTH_URL — вместо ссылки выводится «не задана».
 */
$demoUsers = [
    ['ROLE' => 'Директор', 'RIGHTS' => 'Полный доступ', 'NAME' => '', 'AUTH_URL' => ''],
    ['ROLE' => 'Менеджер', 'RIGHTS' => 'Все сделки + вкладка «Гараж» у клиентов', 'NAME' => '', 'AUTH_URL' => ''],
    ['ROLE' => 'Механик', 'RIGHTS' => 'Только свои сделки и свои клиенты', 'NAME' => '', 'AUTH_URL' => ''],
    ['ROLE' => 'Закупщик', 'RIGHTS' => 'Видит заявки на закупку, одобряет ручные заявки', 'NAME' => '', 'AUTH_URL' => ''],
    ['ROLE' => 'Начальник отдела закупок', 'RIGHTS' => 'Одобряет заявки, если закупщики недоступны', 'NAME' => '', 'AUTH_URL' => ''],
];

$request = Context::getCurrent()->getRequest();
$isAdmin = $USER->IsAdmin();
$agentError = '';

if ($request->isPost() && $request->getPost('run_agent') === 'Y') {
    if (!$isAdmin) {
        $agentError = 'Запускать агента может только администратор';
    } elseif (!check_bitrix_sessid()) {
        $agentError = 'Сессия устарела, обновите страницу';
    } elseif (!Loader::includeModule('otus.car.parts')) {
        $agentError = 'Модуль otus.car.parts не установлен';
    } else {
        try {
            \Otus\CarParts\StockAgent::run();
        } catch (\Throwable $e) {
            $agentError = 'Ошибка агента: ' . $e->getMessage();
        }

        if ($agentError === '') {
            // PRG: после F5 агент не запустится повторно.
            LocalRedirect($APPLICATION->GetCurPage() . '?agent_done=' . time());
        }
    }
}

$agentDoneAt = (int)$request->getQuery('agent_done');

$products = [];
$productsError = '';

if (Loader::includeModule('catalog') && Loader::includeModule('crm') && Loader::includeModule('iblock')) {
    $catalogIblockId = (int)Catalog::getDefaultId();
    $iblock = $catalogIblockId > 0 ? \CIBlock::GetArrayByID($catalogIblockId) : null;
    $iblockType = is_array($iblock) ? (string)$iblock['IBLOCK_TYPE_ID'] : 'CRM_PRODUCT_CATALOG';

    $dbProducts = ProductTable::getList([
        'select' => ['ID', 'QUANTITY', 'NAME' => 'IBLOCK_ELEMENT.NAME'],
        'filter' => [
            '=IBLOCK_ELEMENT.IBLOCK_ID' => $catalogIblockId,
            '=TYPE' => ProductTable::TYPE_PRODUCT,
        ],
        'order' => ['IBLOCK_ELEMENT.NAME' => 'ASC'],
    ]);

    while ($product = $dbProducts->fetch()) {
        $products[] = [
            'ID' => (int)$product['ID'],
            'NAME' => (string)$product['NAME'],
            'QUANTITY' => (float)$product['QUANTITY'],
            'ADMIN_URL' => '/bitrix/admin/cat_product_edit.php?' . http_build_query([
                'IBLOCK_ID' => $catalogIblockId,
                'type' => $iblockType,
                'ID' => (int)$product['ID'],
                'lang' => LANGUAGE_ID,
                'find_section_section' => -1,
            ]),
        ];
    }
} else {
    $productsError = 'Модули catalog / crm / iblock не подключены';
}
?>

<style>
    .otus-demo {
        display: flex;
        flex-direction: column;
        gap: 32px;
        max-width: 1100px;
    }

    .otus-demo__title {
        font-size: 18px;
        font-weight: 600;
        margin: 0 0 12px;
    }

    .otus-demo__table {
        width: 100%;
        border-collapse: collapse;
        background: #ffffff;
    }

    .otus-demo__table th,
    .otus-demo__table td {
        padding: 10px 12px;
        border-bottom: 1px solid #edeef0;
        text-align: left;
        vertical-align: top;
    }

    .otus-demo__table th {
        color: #828b95;
        font-weight: 400;
        font-size: 13px;
    }

    .otus-demo__muted {
        color: #a8adb4;
    }

    .otus-demo__right {
        text-align: right !important;
    }

    .otus-demo__zero {
        color: #d0021b;
        font-weight: 600;
    }

    .otus-demo__row {
        display: flex;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }
</style>

<div class="otus-demo">

    <section>
        <h2 class="otus-demo__title">Пользователи по ролям</h2>
        <table class="otus-demo__table">
            <thead>
                <tr>
                    <th>Роль</th>
                    <th>Права по ТЗ</th>
                    <th>Пользователь</th>
                    <th class="otus-demo__right">Вход</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($demoUsers as $demoUser): ?>
                    <tr>
                        <td><?= htmlspecialcharsbx($demoUser['ROLE']) ?></td>
                        <td><?= htmlspecialcharsbx($demoUser['RIGHTS']) ?></td>
                        <td>
                            <?php if ($demoUser['NAME'] !== ''): ?>
                                <?= htmlspecialcharsbx($demoUser['NAME']) ?>
                            <?php else: ?>
                                <span class="otus-demo__muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="otus-demo__right">
                            <?php if ($demoUser['AUTH_URL'] !== ''): ?>
                                <a href="<?= htmlspecialcharsbx($demoUser['AUTH_URL']) ?>">Войти</a>
                            <?php else: ?>
                                <span class="otus-demo__muted">не задана</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section>
        <h2 class="otus-demo__title">Агент обновления остатков</h2>

        <?php if ($agentError !== ''): ?>
            <div class="ui-alert ui-alert-danger"><span class="ui-alert-message"><?= htmlspecialcharsbx($agentError) ?></span></div>
        <?php elseif ($agentDoneAt > 0): ?>
            <div class="ui-alert ui-alert-success">
                <span class="ui-alert-message">Агент выполнен: <?= htmlspecialcharsbx(date('d.m.Y H:i:s', $agentDoneAt)) ?>. Остатки ниже обновлены.</span>
            </div>
        <?php endif; ?>

        <form method="post" class="otus-demo__row">
            <?= bitrix_sessid_post() ?>
            <button
                type="submit"
                name="run_agent"
                value="Y"
                class="ui-btn ui-btn-primary"
                <?= $isAdmin ? '' : 'disabled' ?>
            >Запустить агента</button>
            <span class="otus-demo__muted">
                Запрашивает остаток каждого товара у random.org. При нуле создаётся автозаявка на 10 шт.
                <?= $isAdmin ? '' : '(доступно только администратору)' ?>
            </span>
        </form>
    </section>

    <section>
        <h2 class="otus-demo__title">Товары каталога (<?= count($products) ?>)</h2>

        <?php if ($productsError !== ''): ?>
            <div class="ui-alert ui-alert-danger"><span class="ui-alert-message"><?= htmlspecialcharsbx($productsError) ?></span></div>
        <?php elseif (!$products): ?>
            <p class="otus-demo__muted">В каталоге CRM нет товаров.</p>
        <?php else: ?>
            <table class="otus-demo__table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Товар</th>
                        <th class="otus-demo__right">Остаток</th>
                        <th class="otus-demo__right">Админка</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= $product['ID'] ?></td>
                            <td><?= htmlspecialcharsbx($product['NAME']) ?></td>
                            <td class="otus-demo__right <?= $product['QUANTITY'] <= 0 ? 'otus-demo__zero' : '' ?>">
                                <?= htmlspecialcharsbx((string)$product['QUANTITY']) ?>
                            </td>
                            <td class="otus-demo__right">
                                <a href="<?= htmlspecialcharsbx($product['ADMIN_URL']) ?>" target="_blank" rel="noopener">Открыть</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

</div>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
