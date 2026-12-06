<?php

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;

Loc::loadMessages(dirname(__DIR__) . '/messages.php');

class otus_car_parts extends CModule
{
    public $MODULE_ID = 'otus.car.parts';
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;
    public $PARTNER_NAME;

    private const AGENT_NAME = '\Otus\CarParts\StockAgent::run();';
    private const AGENT_INTERVAL = 86400;

    public function __construct()
    {
        $arModuleVersion = [];
        include __DIR__ . '/version.php';

        $this->MODULE_VERSION = Loc::getMessage('VERSION');
        $this->MODULE_VERSION_DATE = Loc::getMessage('VERSION_DATE');
        $this->MODULE_NAME = Loc::getMessage('OTUS_CAR_PARTS_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('OTUS_CAR_PARTS_MODULE_DESCRIPTION');
        $this->PARTNER_NAME = Loc::getMessage('OTUS_CAR_PARTS_PARTNER_NAME');
    }

    public function DoInstall()
    {
        ModuleManager::registerModule($this->MODULE_ID);
        $this->InstallAgents();
    }

    public function DoUninstall()
    {
        $this->UnInstallAgents();
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }

    public function InstallAgents()
    {
        $agent = CAgent::GetList([], [
            '=NAME' => self::AGENT_NAME,
            'MODULE_ID' => $this->MODULE_ID,
        ])->Fetch();

        if ($agent) {
            return;
        }

        CAgent::AddAgent(
            self::AGENT_NAME,      // имя функции
            $this->MODULE_ID,      // модуль
            'N',                   // непериодический: следующий запуск считается от окончания предыдущего
            self::AGENT_INTERVAL,  // интервал между выполнениями — сутки
            '',                    // первая проверка времени выполнения
            'Y',                   // активен
            '',                    // время первого выполнения — сразу
            100                    // сортировка
        );
    }

    public function UnInstallAgents()
    {
        CAgent::RemoveAgent(self::AGENT_NAME, $this->MODULE_ID);
    }
}
