<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * @var array $arResult
 * @var array $arParams
 * @var CBitrixComponentTemplate $this
 */

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

$this->setFrameMode(true);

// Штатные попап, кнопки и бейдж Битрикса.
Extension::load(['main.popup', 'ui.buttons', 'ui.label']);

$tabRootId = 'otus_garage_tab_root_' . $arResult['ENTITY_TYPE_ID'] . '_' . $arResult['ENTITY_ID'];
$addDialogId = 'otus_garage_add_dialog_' . $arResult['ENTITY_TYPE_ID'] . '_' . $arResult['ENTITY_ID'];

$rows = $arResult['GRID_ROWS'];
foreach ($rows as $key => $row) {
    $rows[$key]['actions'] = [
        [
            'text' => Loc::getMessage('OTUS_GARAGE_ROW_ACTION_DETAILS'),
            'onclick' => sprintf(
                'OtusGarage.showCarPopup(document.getElementById(%s), %d)',
                \CUtil::PhpToJSObject($tabRootId),
                (int)$row['id']
            ),
        ],
    ];
}

$popupMessages = [
    'popupTitle' => Loc::getMessage('OTUS_GARAGE_POPUP_TITLE'),
    'dealsTitle' => Loc::getMessage('OTUS_GARAGE_POPUP_DEALS_TITLE'),
    'dealsEmpty' => Loc::getMessage('OTUS_GARAGE_POPUP_DEALS_EMPTY'),
    'dealDate' => Loc::getMessage('OTUS_GARAGE_POPUP_DEAL_DATE'),
    'dealSum' => Loc::getMessage('OTUS_GARAGE_POPUP_DEAL_SUM'),
    'dealAssigned' => Loc::getMessage('OTUS_GARAGE_POPUP_DEAL_ASSIGNED'),
    'close' => Loc::getMessage('OTUS_GARAGE_POPUP_CLOSE'),
];
?>

<style>
    #<?= htmlspecialcharsbx($tabRootId) ?> .otus-garage-tab__toolbar {
        margin-bottom: 12px;
    }

    #<?= htmlspecialcharsbx($tabRootId) ?> .otus-garage-tab__empty {
        color: #828b95;
        padding: 8px 0;
    }

    #<?= htmlspecialcharsbx($tabRootId) ?> dialog.otus-garage-dialog {
        padding: 20px;
        border: 1px solid #d6dbe0;
        border-radius: 8px;
        width: 340px;
        max-width: 90vw;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
    }

    #<?= htmlspecialcharsbx($tabRootId) ?> dialog.otus-garage-dialog::backdrop {
        background: rgba(0, 0, 0, 0.35);
    }

    #<?= htmlspecialcharsbx($tabRootId) ?> .otus-garage-dialog__title {
        font-weight: 600;
        margin: 0 0 12px;
        color: #333333;
    }

    #<?= htmlspecialcharsbx($tabRootId) ?> .otus-garage-dialog__error {
        color: #c0392b;
        margin-bottom: 8px;
        display: none;
    }

    #<?= htmlspecialcharsbx($tabRootId) ?> .otus-garage-dialog__error--visible {
        display: block;
    }

    #<?= htmlspecialcharsbx($tabRootId) ?> .otus-garage-dialog__field {
        margin-bottom: 8px;
    }

    #<?= htmlspecialcharsbx($tabRootId) ?> .otus-garage-dialog__field--last {
        margin-bottom: 16px;
    }

    #<?= htmlspecialcharsbx($tabRootId) ?> .otus-garage-dialog__label {
        display: block;
        font-size: 13px;
        color: #525c69;
        margin-bottom: 4px;
    }

    #<?= htmlspecialcharsbx($tabRootId) ?> .otus-garage-dialog__input {
        width: 100%;
        box-sizing: border-box;
        padding: 6px 8px;
    }

    #<?= htmlspecialcharsbx($tabRootId) ?> .otus-garage-dialog__footer {
        display: flex;
        gap: 8px;
        justify-content: flex-end;
    }

    .otus-garage-car__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding-bottom: 16px;
        margin-bottom: 16px;
        border-bottom: 1px solid #edeef0;
    }

    .otus-garage-car__title {
        font-size: 18px;
        font-weight: 600;
        color: #333333;
    }

    .otus-garage-car__body {
        display: flex;
        gap: 24px;
    }

    .otus-garage-car__fields {
        flex: 0 0 280px;
        padding-right: 24px;
        border-right: 1px solid #edeef0;
    }

    .otus-garage-car__deals {
        flex: 1 1 auto;
        min-width: 0;
    }

    .otus-garage-car__row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 6px 0;
        color: #525c69;
    }

    .otus-garage-car__row-value {
        color: #333333;
        text-align: right;
    }

    .otus-garage-car__deals-title {
        font-size: 15px;
        font-weight: 600;
        color: #333333;
        margin-bottom: 12px;
    }

    .otus-garage-car__deal {
        padding: 12px;
        border-radius: 8px;
        background: #f5f7f8;
    }

    .otus-garage-car__deal + .otus-garage-car__deal {
        margin-top: 8px;
    }

    .otus-garage-car__deal-head {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 8px;
    }

    .otus-garage-car__deal-row {
        display: flex;
        gap: 8px;
        padding: 2px 0;
        font-size: 13px;
        color: #828b95;
    }

    .otus-garage-car__deal-row span:first-child {
        flex: 0 0 120px;
    }

    .otus-garage-car__deal-row span:last-child,
    .otus-garage-car__deal-row a {
        color: #333333;
    }

    .otus-garage-car__deal-row a {
        color: #2067b0;
    }

    .otus-garage-car__empty {
        color: #828b95;
    }
</style>
<div
    class="otus-garage-tab"
    id="<?= htmlspecialcharsbx($tabRootId) ?>"
    data-garage-cars="<?= htmlspecialcharsbx(Json::encode($arResult['CARS_POPUP_DATA'])) ?>"
    data-garage-messages="<?= htmlspecialcharsbx(Json::encode($popupMessages)) ?>"
>
    <div class="otus-garage-tab__toolbar">
        <button
            type="button"
            class="otus-garage-tab__add-btn ui-btn ui-btn-primary"
            onclick="OtusGarage.showAddPopup(<?= \CUtil::PhpToJSObject($addDialogId) ?>)"
        ><?= Loc::getMessage('OTUS_GARAGE_ADD_BUTTON') ?></button>
    </div>
    <?php if (empty($arResult['ITEMS'])): ?>
        <div class="otus-garage-tab__empty"><?= Loc::getMessage('OTUS_GARAGE_EMPTY_LIST') ?></div>
    <?php else: ?>
        <?php
        $APPLICATION->IncludeComponent(
            'bitrix:main.ui.grid',
            '',
            [
                'GRID_ID' => 'otus_garage_grid_' . $arResult['ENTITY_TYPE_ID'] . '_' . $arResult['ENTITY_ID'],
                'HEADERS' => $arResult['GRID_HEADERS'],
                'ROWS' => $rows,
                'SHOW_ROW_CHECKBOXES' => false,
                'SHOW_ACTION_PANEL' => false,
                'SHOW_NAV_PANEL' => false,
                'SHOW_PAGINATION' => false,
                'AJAX_MODE' => 'N',
                'ALLOW_COLUMN_SORT' => false,
                'ALLOW_COLUMN_RESIZE' => false,
            ],
            false,
            ['HIDE_ICONS' => true]
        );
        ?>
    <?php endif; ?>

    <!--
        Форма добавления: обычный <dialog> + showModal()/close(),
        submit перехватывается JS и отправляется через fetch на ajax.php?action=add,
        sessid передаётся в скрытом поле формы (bitrix_sessid_post()).
    -->
    <dialog id="<?= htmlspecialcharsbx($addDialogId) ?>" class="otus-garage-dialog">
        <form class="otus-garage-dialog__form" data-garage-add-form novalidate>
            <?= bitrix_sessid_post() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="ENTITY_ID" value="<?= (int)$arResult['ENTITY_ID'] ?>">
            <input type="hidden" name="ENTITY_TYPE_ID" value="<?= (int)$arResult['ENTITY_TYPE_ID'] ?>">
            <h2 class="otus-garage-dialog__title"><?= Loc::getMessage('OTUS_GARAGE_ADD_POPUP_TITLE') ?></h2>
            <div class="otus-garage-dialog__error" data-garage-error></div>
            <div class="otus-garage-dialog__field">
                <label class="otus-garage-dialog__label"><?= Loc::getMessage('OTUS_GARAGE_FIELD_BRAND') ?></label>
                <input type="text" name="CAR_BRAND" class="otus-garage-dialog__input" required>
            </div>
            <div class="otus-garage-dialog__field">
                <label class="otus-garage-dialog__label"><?= Loc::getMessage('OTUS_GARAGE_FIELD_MODEL') ?></label>
                <input type="text" name="CAR_MODEL" class="otus-garage-dialog__input">
            </div>
            <div class="otus-garage-dialog__field">
                <label class="otus-garage-dialog__label"><?= Loc::getMessage('OTUS_GARAGE_FIELD_PLATE') ?></label>
                <input type="text" name="CAR_PLATE_NUMBER" class="otus-garage-dialog__input" required>
            </div>
            <div class="otus-garage-dialog__field">
                <label class="otus-garage-dialog__label"><?= Loc::getMessage('OTUS_GARAGE_FIELD_YEAR') ?></label>
                <input type="number" name="CAR_YEAR" class="otus-garage-dialog__input">
            </div>
            <div class="otus-garage-dialog__field">
                <label class="otus-garage-dialog__label"><?= Loc::getMessage('OTUS_GARAGE_FIELD_COLOR') ?></label>
                <input type="text" name="CAR_COLOR" class="otus-garage-dialog__input">
            </div>
            <div class="otus-garage-dialog__field otus-garage-dialog__field--last">
                <label class="otus-garage-dialog__label"><?= Loc::getMessage('OTUS_GARAGE_FIELD_MILEAGE') ?></label>
                <input type="number" name="CAR_MILEAGE" class="otus-garage-dialog__input" min="0">
            </div>
            <div class="otus-garage-dialog__footer">
                <button type="button" class="ui-btn ui-btn-sm" data-garage-cancel><?= Loc::getMessage('OTUS_GARAGE_ADD_CANCEL') ?></button>
                <button type="submit" class="ui-btn ui-btn-primary ui-btn-sm" data-garage-submit><?= Loc::getMessage('OTUS_GARAGE_ADD_SUBMIT') ?></button>
            </div>
        </form>
    </dialog>
</div>

<script>
    // Данные автомобилей лежат в data-атрибутах корня вкладки, а не в отдельном <script>:
    // при OtusGarage.reloadTab() HTML вставляется через innerHTML, и вложенные скрипты
    // не выполняются, а атрибуты приходят вместе с новым корнем.
    window.OtusGarage = window.OtusGarage || {};

    OtusGarage.showCarPopup = function (sourceNode, carId) {
        var root = sourceNode && sourceNode.closest ? sourceNode.closest('.otus-garage-tab') : null;
        if (!root) {
            return;
        }

        var cars = JSON.parse(root.dataset.garageCars || '{}');
        var messages = JSON.parse(root.dataset.garageMessages || '{}');
        var car = cars[carId];
        if (!car) {
            return;
        }

        var open = function () {
            OtusGarage.openCarPopup(car, messages);
        };

        if (window.BX && BX.PopupWindow) {
            open();
        } else if (window.BX && BX.Runtime && BX.Runtime.loadExtension) {
            BX.Runtime.loadExtension(['main.popup', 'ui.buttons', 'ui.label']).then(open);
        }
    };

    OtusGarage.openCarPopup = function (car, messages) {
        var el = function (tag, className, text) {
            var node = document.createElement(tag);
            if (className) {
                node.className = className;
            }
            if (text !== undefined && text !== null) {
                node.textContent = String(text);
            }
            return node;
        };

        var dash = '—';
        var content = el('div', 'otus-garage-car');

        var header = el('div', 'otus-garage-car__header');
        header.appendChild(el('div', 'otus-garage-car__title', car.title));
        header.appendChild(el(
            'span',
            'ui-label ui-label-fill ' + (car.inWork ? 'ui-label-lightblue' : 'ui-label-light'),
            null
        )).appendChild(el('span', 'ui-label-inner', car.status));
        content.appendChild(header);

        var body = el('div', 'otus-garage-car__body');

        var fields = el('div', 'otus-garage-car__fields');
        car.fields.forEach(function (field) {
            var row = el('div', 'otus-garage-car__row');
            row.appendChild(el('span', '', field.label + ':'));
            row.appendChild(el('span', 'otus-garage-car__row-value', field.value !== '' ? field.value : dash));
            fields.appendChild(row);
        });
        body.appendChild(fields);

        var deals = el('div', 'otus-garage-car__deals');
        deals.appendChild(el('div', 'otus-garage-car__deals-title', messages.dealsTitle));

        if (!car.deals.length) {
            deals.appendChild(el('div', 'otus-garage-car__empty', messages.dealsEmpty));
        }

        car.deals.forEach(function (deal) {
            var card = el('div', 'otus-garage-car__deal');

            var head = el('div', 'otus-garage-car__deal-head');
            var link = el('a', '', deal.title);
            link.href = deal.url;
            head.appendChild(link);
            head.appendChild(el('span', '', deal.stage));
            card.appendChild(head);

            var addRow = function (label, value, url) {
                var row = el('div', 'otus-garage-car__deal-row');
                row.appendChild(el('span', '', label + ':'));
                if (url) {
                    var a = el('a', '', value || dash);
                    a.href = url;
                    row.appendChild(a);
                } else {
                    row.appendChild(el('span', '', value || dash));
                }
                card.appendChild(row);
            };

            addRow(messages.dealDate, deal.dateCreate);
            addRow(messages.dealSum, deal.sum);
            addRow(messages.dealAssigned, deal.assignedName, deal.assignedUrl);

            deals.appendChild(card);
        });

        body.appendChild(deals);
        content.appendChild(body);

        var popup = new BX.PopupWindow('otus-garage-car-popup-' + Date.now(), null, {
            titleBar: messages.popupTitle,
            content: content,
            width: 780,
            maxHeight: window.innerHeight - 100,
            padding: 24,
            overlay: { opacity: 30 },
            closeIcon: true,
            closeByEsc: true,
            autoHide: true,
            draggable: true,
            buttons: [
                new BX.PopupWindowButtonLink({
                    text: messages.close,
                    className: 'popup-window-button-link-cancel',
                    events: {
                        click: function () {
                            popup.close();
                        },
                    },
                }),
            ],
            events: {
                onPopupClose: function () {
                    popup.destroy();
                },
            },
        });

        popup.show();
    };

    // Открывает форму добавления машины. При сабмите форма целиком (вместе со
    // скрытыми action/ENTITY_ID/ENTITY_TYPE_ID/sessid) отправляется на ajax.php?action=add,
    // после успешного добавления вкладка перезагружается через reloadTab().
    OtusGarage.showAddPopup = function (dialogId) {
        var dialog = document.getElementById(dialogId);
        if (!dialog) {
            return;
        }

        var form = dialog.querySelector('[data-garage-add-form]');
        var errorNode = dialog.querySelector('[data-garage-error]');
        var submitBtn = dialog.querySelector('[data-garage-submit]');

        form.reset();
        errorNode.classList.remove('otus-garage-dialog__error--visible');
        errorNode.innerHTML = '';

        if (!dialog.dataset.garageWired) {
            dialog.dataset.garageWired = '1';

            var root = dialog.closest('.otus-garage-tab');
            var tabRootId = root.id;
            var ajaxUrl = '<?= htmlspecialcharsbx($arResult['AJAX_URL']) ?>';

            dialog.querySelector('[data-garage-cancel]').addEventListener('click', function () {
                dialog.close();
            });

            form.addEventListener('submit', function (event) {
                event.preventDefault();

                errorNode.classList.remove('otus-garage-dialog__error--visible');
                errorNode.innerHTML = '';

                var brand = form.elements.CAR_BRAND.value.trim();
                var plate = form.elements.CAR_PLATE_NUMBER.value.trim();

                if (!brand || !plate) {
                    errorNode.textContent = <?= \CUtil::PhpToJSObject(Loc::getMessage('OTUS_GARAGE_ADD_ERROR_REQUIRED')) ?>;
                    errorNode.classList.add('otus-garage-dialog__error--visible');

                    return;
                }

                submitBtn.disabled = true;

                fetch(ajaxUrl, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                })
                    .then(function (response) {
                        return response.json();
                    })
                    .then(function (result) {
                        submitBtn.disabled = false;

                        if (!result || !result.success) {
                            var errors = (result && result.errors) || [];
                            errorNode.textContent = errors.length
                                ? errors.join(' ')
                                : <?= \CUtil::PhpToJSObject(Loc::getMessage('OTUS_GARAGE_ADD_ERROR_GENERIC')) ?>;
                            errorNode.classList.add('otus-garage-dialog__error--visible');

                            return;
                        }

                        dialog.close();
                        OtusGarage.reloadTab(ajaxUrl, tabRootId);
                    })
                    .catch(function () {
                        submitBtn.disabled = false;
                        errorNode.textContent = <?= \CUtil::PhpToJSObject(Loc::getMessage('OTUS_GARAGE_ADD_ERROR_GENERIC')) ?>;
                        errorNode.classList.add('otus-garage-dialog__error--visible');
                    });
            });
        }

        dialog.showModal();
    };

    // Перезагружает содержимое вкладки (GET action=view) после успешного добавления машины,
    // заменяя корневой div вкладки на свежий HTML, без перезагрузки всей карточки CRM.
    OtusGarage.reloadTab = function (ajaxUrl, tabRootId) {
        var oldRoot = document.getElementById(tabRootId);
        if (!oldRoot) {
            return;
        }

        var query = 'action=view'
            + '&ENTITY_ID=' + encodeURIComponent(oldRoot.querySelector('[name="ENTITY_ID"]').value)
            + '&ENTITY_TYPE_ID=' + encodeURIComponent(oldRoot.querySelector('[name="ENTITY_TYPE_ID"]').value);

        fetch(ajaxUrl + '?' + query, { credentials: 'same-origin' })
            .then(function (response) {
                return response.text();
            })
            .then(function (html) {
                var temp = document.createElement('div');
                temp.innerHTML = html;

                var newRoot = temp.querySelector('#' + tabRootId);

                if (newRoot && oldRoot.parentNode) {
                    oldRoot.parentNode.replaceChild(newRoot, oldRoot);
                }
            });
    };
</script>
