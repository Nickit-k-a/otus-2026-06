<?php

namespace Otus\Garage;

use Bitrix\Main\Engine\CurrentUser;

/**
 * Class GarageAccess
 *
 * Видимость вкладки "Гараж" для групп пользователей.
 * Используется в GarageTabHandler (вкладка не добавляется в карточку контакта)
 * и в CarUserField (ссылка из сделки открывает контакт без перехода на вкладку).
 *
 * Это скрытие интерфейса, а не ограничение прав: права на контакты задаются ролями CRM.
 *
 * @package Otus\Garage
 */
class GarageAccess
{
    /**
     * ID групп пользователей, которым вкладка "Гараж" не показывается (например, "Механики").
     * ID группы: Настройки → Пользователи → Группы пользователей, колонка ID.
     */
    public const HIDDEN_TAB_GROUP_IDS = [18];

    /**
     * Показывать ли вкладку "Гараж" текущему пользователю.
     *
     * @return bool
     */
    public static function canSeeGarageTab(): bool
    {
        $currentUser = CurrentUser::get();

        if ($currentUser->getId() === null) {
            return false;
        }

        if ($currentUser->isAdmin()) {
            return true;
        }

        $hiddenGroupIds = array_filter(array_map('intval', self::HIDDEN_TAB_GROUP_IDS));
        $userGroupIds = array_map('intval', $currentUser->getUserGroups());

        return array_intersect($hiddenGroupIds, $userGroupIds) === [];
    }
}
