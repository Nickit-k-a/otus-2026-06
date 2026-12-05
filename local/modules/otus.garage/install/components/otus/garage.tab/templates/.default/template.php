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

$this->setFrameMode(true);

$tabRootId = 'otus_garage_tab_root_' . $arResult['ENTITY_TYPE_ID'] . '_' . $arResult['ENTITY_ID'];
$addDialogId = 'otus_garage_add_dialog_' . $arResult['ENTITY_TYPE_ID'] . '_' . $arResult['ENTITY_ID'];
$detailsDialogId = 'otus_garage_details_dialog_' . $arResult['ENTITY_TYPE_ID'] . '_' . $arResult['ENTITY_ID'];

$rows = $arResult['GRID_ROWS'];
foreach ($rows as $key => $row) {
    $carData = \CUtil::PhpToJSObject([
        'brand' => $row['data']['CAR_BRAND'],
        'model' => $row['data']['CAR_MODEL'],
        'plate' => $row['data']['CAR_PLATE_NUMBER'],
        'year' => $row['data']['CAR_YEAR'],
        'dateCreate' => $row['data']['DATE_CREATE'],
    ]);

    $rows[$key]['actions'] = [
        [
            'text' => Loc::getMessage('OTUS_GARAGE_ROW_ACTION_DETAILS'),
            'onclick' => sprintf(
                'OtusGarage.showCarPopup(%s, %s)',
                \CUtil::PhpToJSObject($detailsDialogId),
                $carData
            ),
        ],
    ];
}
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

    #<?= htmlspecialcharsbx($tabRootId) ?> .otus-garage-dialog__row {
        margin-bottom: 4px;
        color: #333333;
    }

    #<?= htmlspecialcharsbx($tabRootId) ?> .otus-garage-dialog__row:last-of-type {
        margin-bottom: 16px;
    }
</style>
<div
    class="otus-garage-tab"
    id="<?= htmlspecialcharsbx($tabRootId) ?>"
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
        /*
         * bitrix:main.ui.grid — JS-компонент отображения
         */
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
        Форма добавления сделана по образцу обычный <dialog> + showModal()/close(),
        submit перехватывается JS и отправляется
        через fetch на тот же ajax.php?action=add, а значение sessid передаётся прямо
        в скрытом поле формы (bitrix_sessid_post()), как в домашке — без обращения
        к BX.bitrix_sessid() из JS.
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
            <div class="otus-garage-dialog__field otus-garage-dialog__field--last">
                <label class="otus-garage-dialog__label"><?= Loc::getMessage('OTUS_GARAGE_FIELD_YEAR') ?></label>
                <input type="number" name="CAR_YEAR" class="otus-garage-dialog__input">
            </div>
            <div class="otus-garage-dialog__footer">
                <button type="button" class="ui-btn ui-btn-sm" data-garage-cancel><?= Loc::getMessage('OTUS_GARAGE_ADD_CANCEL') ?></button>
                <button type="submit" class="ui-btn ui-btn-primary ui-btn-sm" data-garage-submit><?= Loc::getMessage('OTUS_GARAGE_ADD_SUBMIT') ?></button>
            </div>
        </form>
    </dialog>

    <dialog id="<?= htmlspecialcharsbx($detailsDialogId) ?>" class="otus-garage-dialog otus-garage-dialog--details">
        <div class="otus-garage-dialog__title" data-garage-car-title></div>
        <div class="otus-garage-dialog__row"><?= Loc::getMessage('OTUS_GARAGE_DETAILS_PLATE') ?>: <span data-garage-car-plate></span></div>
        <div class="otus-garage-dialog__row"><?= Loc::getMessage('OTUS_GARAGE_DETAILS_YEAR') ?>: <span data-garage-car-year></span></div>
        <div class="otus-garage-dialog__row"><?= Loc::getMessage('OTUS_GARAGE_DETAILS_DATE') ?>: <span data-garage-car-date></span></div>
        <div class="otus-garage-dialog__footer">
            <button type="button" class="ui-btn ui-btn-sm" data-garage-close><?= Loc::getMessage('OTUS_GARAGE_ADD_CANCEL') ?></button>
        </div>
    </dialog>
</div>

<script>
    // Логика вкладки "Гараж" карточки CRM: показ попапа с деталями автомобиля,
    // показ и отправка формы добавления, перезагрузка вкладки после успеха.
    //
    // Диалоги лежат прямо в HTML вкладки и переживают OtusGarage.reloadTab() вместе
    // со всем остальным содержимым — при каждой перезагрузке вкладки это уже новый
    // DOM-узел с собственным, ещё ни разу не навешенным набором обработчиков, поэтому
    // достаточно простого флага data-garage-wired на самом диалоге, чтобы не навешивать
    // обработчики дважды на один и тот же узел (при повторном открытии/закрытии без
    // перезагрузки вкладки).
    window.OtusGarage = window.OtusGarage || {
        showCarPopup: function (dialogId, car) {
            var dialog = document.getElementById(dialogId);
            if (!dialog) {
                return;
            }

            dialog.querySelector('[data-garage-car-title]').textContent = (car.brand + ' ' + car.model).trim();
            dialog.querySelector('[data-garage-car-plate]').textContent = car.plate || '-';
            dialog.querySelector('[data-garage-car-year]').textContent = car.year || '-';
            dialog.querySelector('[data-garage-car-date]').textContent = car.dateCreate || '-';

            if (!dialog.dataset.garageWired) {
                dialog.dataset.garageWired = '1';
                dialog.querySelector('[data-garage-close]').addEventListener('click', function () {
                    dialog.close();
                });
            }

            dialog.showModal();
        },

        // Открывает форму добавления машины. При сабмите форма целиком (вместе со
        // скрытыми action/ENTITY_ID/ENTITY_TYPE_ID/sessid) отправляется через
        // ajax.php?action=add (ajax.php того же компонента), после успешного
        // добавления вкладка перезагружается через reloadTab() без перезагрузки
        // всей карточки CRM.
        showAddPopup: function (dialogId) {
            var dialog = document.getElementById(dialogId);
            if (!dialog) {
                console.log('[v0] otus.garage: диалог добавления не найден, id=', dialogId);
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

                    console.log('[v0] otus.garage: отправка формы добавления автомобиля');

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

                    // form уже содержит все нужные поля (видимые + скрытые sessid/action/ENTITY_*),
                    // поэтому достаточно взять их напрямую из самой формы.
                    var formData = new FormData(form);

                    fetch(ajaxUrl, {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin',
                    })
                        .then(function (response) {
                            return response.json();
                        })
                        .then(function (result) {
                            submitBtn.disabled = false;
                            console.log('[v0] otus.garage: ответ сервера на добавление', result);

                            if (!result || !result.success) {
                                var errors = (result && result.errors) || [];
                                errorNode.innerHTML = errors.length
                                    ? errors.join('<br>')
                                    : <?= \CUtil::PhpToJSObject(Loc::getMessage('OTUS_GARAGE_ADD_ERROR_GENERIC')) ?>;
                                errorNode.classList.add('otus-garage-dialog__error--visible');

                                return;
                            }

                            dialog.close();
                            OtusGarage.reloadTab(ajaxUrl, tabRootId);
                        })
                        .catch(function (error) {
                            submitBtn.disabled = false;
                            console.log('[v0] otus.garage: ошибка запроса добавления', error);
                            errorNode.textContent = <?= \CUtil::PhpToJSObject(Loc::getMessage('OTUS_GARAGE_ADD_ERROR_GENERIC')) ?>;
                            errorNode.classList.add('otus-garage-dialog__error--visible');
                        });
                });
            }

            dialog.showModal();
        },

        // Перезагружает содержимое вкладки (GET action=view) после успешного добавления машины,
        // заменяя корневой div вкладки на свежий HTML, без перезагрузки всей карточки CRM.
        reloadTab: function (ajaxUrl, tabRootId) {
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
                })
                .catch(function (error) {
                    console.log('[v0] otus.garage: ошибка перезагрузки вкладки', error);
                });
        },
    };
</script>
