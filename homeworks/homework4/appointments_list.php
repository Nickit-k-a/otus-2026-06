<?php

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php');

require_once $_SERVER['DOCUMENT_ROOT'] . '/local/App/Tables/AppointmentTable.php';

use Bitrix\Main\Application;
use Bitrix\Main\Type\DateTime;
use Bitrix\Iblock\Elements\ElementdocTable;
use Bitrix\Iblock\Elements\ElementProcsTable;
use Local\App\Tables\AppointmentTable;

$APPLICATION->SetTitle('Список записей на приём');

$request = Application::getInstance()->getContext()->getRequest();

/**
 * Достаёт и сразу удаляет одноразовое сообщение из сессии.
 * Используется для паттерна Post-Redirect-Get.
 *
 * @return array{type: string, text: string}|null
 */
function getAppointmentFlash(): ?array
{
    if (!empty($_SESSION['APPOINTMENT_FLASH'])) {
        $flash = $_SESSION['APPOINTMENT_FLASH'];
        unset($_SESSION['APPOINTMENT_FLASH']);
        return $flash;
    }

    return null;
}

/**
 * Кладёт одноразовое сообщение в сессию для показа после редиректа.
 *
 * @param string $type success|error
 * @param string $text Текст сообщения
 * @return void
 */
function setAppointmentFlash(string $type, string $text): void
{
    $_SESSION['APPOINTMENT_FLASH'] = [
        'type' => $type,
        'text' => $text,
    ];
}

/**
 * Проверяет данные формы и возвращает текст ошибки
 * либо null, если всё корректно.
 *
 * @param array $postData
 * @return string|null
 */
function validateAppointmentForm(array $postData): ?string
{
    $doctorId = (int)($postData['DOCTOR_ID'] ?? 0);
    $procedureId = (int)($postData['PROCEDURE_ID'] ?? 0);
    $date = trim((string)($postData['APPOINTMENT_DATE'] ?? ''));

    if ($doctorId <= 0) {
        return 'Выберите доктора.';
    }

    if ($procedureId <= 0) {
        return 'Выберите процедуру.';
    }

    if ($date === '') {
        return 'Укажите дату и время записи.';
    }

    return null;
}

$formError = null;

// Обработка отправки формы добавления записи (POST + проверка CSRF-токена)
if ($request->isPost() && check_bitrix_sessid() && $request->getPost('ACTION') === 'ADD_APPOINTMENT') {
    $postData = $request->getPostList()->toArray();
    $formError = validateAppointmentForm($postData);

    if ($formError === null) {
        $phpDate = \DateTime::createFromFormat('Y-m-d\TH:i', (string)$postData['APPOINTMENT_DATE']);

        if (!$phpDate) {
            $formError = 'Некорректный формат даты и времени.';
        } else {
            AppointmentTable::add([
                'DOCTOR_ID' => (int)$postData['DOCTOR_ID'],
                'PROCEDURE_ID' => (int)$postData['PROCEDURE_ID'],
                'COMMENT' => trim((string)($postData['COMMENT'] ?? '')),
                'APPOINTMENT_DATE' => DateTime::createFromPhp($phpDate),
            ]);

            setAppointmentFlash('success', 'Запись на приём успешно добавлена.');

            // Post-Redirect-Get: после успешного сохранения уходим
            // на чистый GET-адрес, чтобы повторная отправка формы
            // (F5) не создавала дубликат записи.
            LocalRedirect('/homeworks/homework4/appointments_list.php');
        }
    }
}

$flash = getAppointmentFlash();

// Списки для выпадающих меню формы доктора
$doctors = ElementdocTable::getList([
    'select' => ['ID', 'NAME'],
    'filter' => ['=ACTIVE' => 'Y'],
    'order' => ['NAME' => 'ASC'],
])->fetchAll();
// Списки для выпадающих меню формы процедур
$procedures = ElementProcsTable::getList([
    'select' => ['ID', 'NAME'],
    'filter' => ['=ACTIVE' => 'Y'],
    'order' => ['NAME' => 'ASC'],
])->fetchAll();

/**
 * Выборка собственных полей таблицы вместе со свойствами
 * связанных элементов инфоблоков "Доктора" и "Процедуры"
 * (через точку: 'DOCTOR.NAME', 'PROCEDURE.NAME').
 */
$appointments = AppointmentTable::getList([
    'select' => [
        'ID',
        'APPOINTMENT_DATE',
        'COMMENT',
        'DOCTOR_NAME' => 'DOCTOR.NAME',
        'PROCEDURE_NAME' => 'PROCEDURE.NAME',
    ],
    'order' => ['APPOINTMENT_DATE' => 'ASC'],
])->fetchAll();

?>

<style>
    .appt-layout {
        display: flex;
        flex-wrap: wrap;
        gap: 24px;
        align-items: flex-start;
        margin-top: 20px;
    }
    .appt-form-section {
        flex: 0 0 320px;
    }
    .appt-list-section {
        flex: 1 1 400px;
        min-width: 0;
    }
    .appt-form {
        padding: 16px;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
    }
    .appt-field { margin-bottom: 12px; }
    .appt-field label { display: block; margin-bottom: 4px; font-weight: 600; }
    .appt-field select,
    .appt-field input,
    .appt-field textarea { width: 100%; padding: 6px 8px; box-sizing: border-box; }
    .appt-message { padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }
    .appt-message--success { background: #e6f6ec; color: #1a7a3c; }
    .appt-message--error { background: #fdecea; color: #b42318; }
    .appt-list-section table { width: 100%; }

    @media (max-width: 720px) {
        .appt-layout { flex-direction: column; }
        .appt-form-section { flex: 1 1 auto; }
    }
</style>

<h1><?php $APPLICATION->ShowTitle(); ?></h1>

<?php if ($flash): ?>
    <p class="appt-message appt-message--<?= htmlspecialcharsbx($flash['type']) ?>">
        <?= htmlspecialcharsbx($flash['text']) ?>
    </p>
<?php endif; ?>

<div class="appt-layout">
    <div class="appt-form-section">
        <h3>Добавить запись на приём</h3>

        <form method="POST" class="appt-form">
            <?= bitrix_sessid_post() ?>
            <input type="hidden" name="ACTION" value="ADD_APPOINTMENT">

            <?php if ($formError !== null): ?>
                <p class="appt-message appt-message--error"><?= htmlspecialcharsbx($formError) ?></p>
            <?php endif; ?>

            <div class="appt-field">
                <label for="appt-doctor">Доктор:</label>
                <select id="appt-doctor" name="DOCTOR_ID" required>
                    <option value="">— выберите доктора —</option>
                    <?php foreach ($doctors as $doctor): ?>
                        <option value="<?= (int)$doctor['ID'] ?>">
                            <?= htmlspecialcharsbx($doctor['NAME']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="appt-field">
                <label for="appt-procedure">Процедура:</label>
                <select id="appt-procedure" name="PROCEDURE_ID" required>
                    <option value="">— выберите процедуру —</option>
                    <?php foreach ($procedures as $procedure): ?>
                        <option value="<?= (int)$procedure['ID'] ?>">
                            <?= htmlspecialcharsbx($procedure['NAME']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="appt-field">
                <label for="appt-date">Дата и время:</label>
                <input type="datetime-local" id="appt-date" name="APPOINTMENT_DATE" required>
            </div>

            <div class="appt-field">
                <label for="appt-comment">Комментарий:</label>
                <textarea id="appt-comment" name="COMMENT" rows="3" maxlength="500" placeholder="Необязательно"></textarea>
            </div>

            <button type="submit">Сохранить запись</button>
        </form>
    </div>

    <div class="appt-list-section">
        <h3>Список записей на приём</h3>

        <?php if (empty($appointments)): ?>
            <p>Записей на приём пока нет. Добавьте первую через форму слева.</p>
        <?php else: ?>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Доктор</th>
                        <th>Процедура</th>
                        <th>Комментарий</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td><?= htmlspecialcharsbx((string)$appointment['APPOINTMENT_DATE']) ?></td>
                            <td><?= htmlspecialcharsbx((string)$appointment['DOCTOR_NAME']) ?></td>
                            <td><?= htmlspecialcharsbx((string)$appointment['PROCEDURE_NAME']) ?></td>
                            <td><?= htmlspecialcharsbx((string)$appointment['COMMENT']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php'); ?>