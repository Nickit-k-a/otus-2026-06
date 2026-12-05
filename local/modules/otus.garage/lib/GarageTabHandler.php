<?php

namespace Otus\Garage;

use Bitrix\Main\Application;
use Bitrix\Main\Event;
use Bitrix\Main\EventResult;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

// Единый лексикон модуля: lang/ru/messages.php
Loc::loadMessages(Application::getDocumentRoot() . '/local/modules/otus.garage/messages.php');

/**
 * Class GarageTabHandler
 *
 * Обработчик события модуля crm "onEntityDetailsTabsInitialized". Добавляет в карточку
 * любой сущности CRM (сделка, лид, контакт, компания) вкладку "Гараж", содержимое которой
 * подгружается лениво (по клику на вкладку) через собственный ajax.php компонента.
 *
 * Регистрируется и снимается "статически" через EventManager::registerEventHandler() /
 * unRegisterEventHandler() в install/index.php модуля otus.garage, поэтому вкладка
 * перестает появляться автоматически после удаления модуля — без правок init.php.
 *
 * @package Otus\Garage
 */
class GarageTabHandler
{
    /** Идентификатор добавляемой вкладки в карточке CRM. */
    private const TAB_ID = 'otus_garage_tab';

    /** Путь к ajax-обработчику компонента вкладки (рендер вкладки + добавление автомобиля). */
    private const COMPONENT_AJAX_PATH = '/local/components/otus/garage.tab/ajax.php';

    /**
     * Обработчик события onEntityDetailsTabsInitialized модуля crm.
     *
     * @param Event $event Событие с параметрами tabs, entityID, entityTypeID, guid.
     *
     * @return EventResult
     */
    public static function onEntityDetailsTabsInitialized(Event $event): EventResult
    {
        $tabs = (array)$event->getParameter('tabs');

        if (!Loader::includeModule('otus.garage')) {
            return new EventResult(EventResult::SUCCESS, ['tabs' => $tabs]);
        }

        $entityId = (int)$event->getParameter('entityID');
        $entityTypeId = (int)$event->getParameter('entityTypeID');

        $tabs[] = [
            'id' => self::TAB_ID,
            'name' => Loc::getMessage('OTUS_GARAGE_TAB_NAME'),
            'enabled' => $entityId > 0,
            'loader' => [
                'serviceUrl' => self::COMPONENT_AJAX_PATH . '?' . bitrix_sessid_get(),
                'componentData' => [
                    'template' => '',
                    'params' => [
                        'ENTITY_ID' => $entityId,
                        'ENTITY_TYPE_ID' => $entityTypeId,
                    ],
                ],
            ],
        ];

        return new EventResult(EventResult::SUCCESS, ['tabs' => $tabs]);
    }
}
