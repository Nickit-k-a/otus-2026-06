<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
/** @var array $arParams */

$item = $arResult['ITEM'];
?>

<div class="currency-bar">
    <?php if ($item): ?>
        <span class="currency-bar__code"><?= htmlspecialcharsbx($item['CURRENCY']) ?></span>
        <span class="currency-bar__amount"><?= htmlspecialcharsbx(number_format((float)$item['AMOUNT'], 2, ',', ' ')) ?></span>
        <span class="currency-bar__date">
            обновлено: <?= htmlspecialcharsbx($item['DATE_UPDATE']->format('d.m.Y H:i')) ?>
            (<?= htmlspecialcharsbx($item['DATE_UPDATE']->getTimezone()->getName()) ?>)
        </span>
    <?php else: ?>
        <span class="currency-bar__empty">Нет данных по валюте «<?= htmlspecialcharsbx($arParams['CURRENCY']) ?>»</span>
    <?php endif; ?>
</div>

<style>
    .currency-bar {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
        width: 100%;
        padding: 6px 12px;
        box-sizing: border-box;
        background: #1f2937;
        color: #f9fafb;
        font-size: 13px;
        line-height: 1.4;
    }
    .currency-bar__code { font-weight: 700; letter-spacing: .5px; }
    .currency-bar__amount { font-variant-numeric: tabular-nums; }
    .currency-bar__date { opacity: .75; }
    .currency-bar__empty { opacity: .75; font-style: italic; }

    @media (max-width: 480px) {
        .currency-bar {
            flex-direction: column;
            gap: 2px;
            text-align: center;
        }
    }
</style>