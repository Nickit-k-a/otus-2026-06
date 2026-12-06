<?php

namespace Otus\Garage;

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(Application::getDocumentRoot() . '/local/modules/otus.garage/messages.php');

/**
 * Class DealOpenGuard
 *
 * Запрещает создать заказ-наряд (сделку) по автомобилю, у которого уже есть незакрытая сделка.
 *
 * Старые события crm::OnBeforeCrmDealAdd / OnBeforeCrmDealUpdate
 * (registerEventHandlerCompatible, получают &$arFields). Вернуть false + RESULT_MESSAGE —
 * CRM не сохранит сделку и покажет текст пользователю.
 *
 * Открытость определяется не по названию/коду стадии (они разные в каждой воронке),
 * а по семантике стадии STAGE_SEMANTIC_ID: P — в работе, S — успех, F — провал.
 * Кандидаты берутся из поля DEAL_IDS автомобиля (то, что видно во вкладке «Гараж»).
 *
 * @package Otus\Garage
 */
class DealOpenGuard
{
    private const SEMANTIC_IN_PROCESS = 'P';

    /**
     * @param array $arFields
     *
     * @return bool|void
     */
    public static function onBeforeDealAdd(&$arFields)
    {
        $carId = self::extractCarId($arFields[DealCarLinkHandler::DEAL_CAR_FIELD_NAME] ?? null);

        return self::check($arFields, $carId, 0);
    }

    /**
     * Сделку без машины создали, а машину выбрали потом — проверяем и это.
     *
     * @param array $arFields
     *
     * @return bool|void
     */
    public static function onBeforeDealUpdate(&$arFields)
    {
        if (!array_key_exists(DealCarLinkHandler::DEAL_CAR_FIELD_NAME, $arFields)) {
            return;
        }

        global $USER_FIELD_MANAGER;

        $dealId = (int)($arFields['ID'] ?? 0);
        $carId = self::extractCarId($arFields[DealCarLinkHandler::DEAL_CAR_FIELD_NAME]);

        // Машину в сделке не меняли (форма прислала то же значение) — не мешаем редактировать.
        $storedCarId = self::extractCarId(
            $USER_FIELD_MANAGER->GetUserFieldValue('CRM_DEAL', DealCarLinkHandler::DEAL_CAR_FIELD_NAME, $dealId)
        );
        if ($dealId > 0 && $carId === $storedCarId) {
            return;
        }

        return self::check($arFields, $carId, $dealId);
    }

    /**
     * @param array $arFields
     * @param int $carId
     * @param int $currentDealId Сама сохраняемая сделка (при обновлении) — не считается.
     *
     * @return bool|void
     */
    private static function check(array &$arFields, int $carId, int $currentDealId)
    {
        if ($carId <= 0 || !Loader::includeModule('crm')) {
            return;
        }

        $openDeals = self::findOpenDeals($carId, $currentDealId);
        if (!$openDeals) {
            return;
        }

        $car = GarageTable::getCarById($carId);
        $carLabel = $car
            ? trim($car['CAR_BRAND'] . ' ' . $car['CAR_MODEL']) . ' — ' . $car['CAR_PLATE_NUMBER']
            : '#' . $carId;

        self::notifyResponsibles($openDeals, $carLabel);

        $titles = array_map(static function (array $deal): string {
            return '«' . $deal['TITLE'] . '» (ID ' . $deal['ID'] . ')';
        }, $openDeals);

        $arFields['RESULT_MESSAGE'] = Loc::getMessage('OTUS_GARAGE_GUARD_ERROR', [
            '#CAR#' => $carLabel,
            '#DEALS#' => implode(', ', $titles),
        ]);

        return false;
    }

    /**
     * Сделки из DEAL_IDS машины, которые всё ещё в работе и всё ещё по этой машине
     * (в сделке могли сменить автомобиль — тогда старая ссылка в DEAL_IDS неактуальна).
     *
     * @return array<int, array{ID: int, TITLE: string, ASSIGNED_BY_ID: int}>
     */
    private static function findOpenDeals(int $carId, int $excludeDealId): array
    {
        $row = GarageTable::getList([
            'select' => ['DEAL_IDS'],
            'filter' => ['=ID' => $carId],
        ])->fetch();

        $dealIds = array_diff(GarageTable::normalizeDealIds($row['DEAL_IDS'] ?? null), [$excludeDealId]);
        if (!$dealIds) {
            return [];
        }

        $result = [];
        $dbDeals = \CCrmDeal::GetListEx(
            ['ID' => 'ASC'],
            [
                'ID' => array_values($dealIds),
                'STAGE_SEMANTIC_ID' => self::SEMANTIC_IN_PROCESS,
                '=' . DealCarLinkHandler::DEAL_CAR_FIELD_NAME => $carId,
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            false,
            ['ID', 'TITLE', 'ASSIGNED_BY_ID']
        );

        while ($deal = $dbDeals->Fetch()) {
            $result[] = [
                'ID' => (int)$deal['ID'],
                'TITLE' => (string)$deal['TITLE'],
                'ASSIGNED_BY_ID' => (int)$deal['ASSIGNED_BY_ID'],
            ];
        }

        return $result;
    }

    /**
     * Уведомление в колокольчик ответственному за незакрытую сделку.
     */
    private static function notifyResponsibles(array $openDeals, string $carLabel): void
    {
        if (!Loader::includeModule('im')) {
            return;
        }

        global $USER;
        $fromUserId = (is_object($USER) && $USER->IsAuthorized()) ? (int)$USER->GetID() : 0;

        foreach ($openDeals as $deal) {
            if ($deal['ASSIGNED_BY_ID'] <= 0) {
                continue;
            }

            \CIMNotify::Add([
                'TO_USER_ID' => $deal['ASSIGNED_BY_ID'],
                'FROM_USER_ID' => $fromUserId,
                'NOTIFY_TYPE' => IM_NOTIFY_SYSTEM,
                'NOTIFY_MODULE' => 'otus.garage',
                'NOTIFY_EVENT' => 'open_deal_exists',
                'NOTIFY_TAG' => 'OTUS_GARAGE|OPEN_DEAL|' . $deal['ID'],
                'NOTIFY_MESSAGE' => Loc::getMessage('OTUS_GARAGE_GUARD_NOTIFY', [
                    '#CAR#' => $carLabel,
                    '#DEAL#' => '[URL=/crm/deal/details/' . $deal['ID'] . '/]' . $deal['TITLE'] . '[/URL]',
                ]),
            ]);
        }
    }

    /**
     * @param mixed $value
     */
    private static function extractCarId($value): int
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        return (int)$value;
    }
}
