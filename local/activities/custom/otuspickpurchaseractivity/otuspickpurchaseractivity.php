<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Bizproc\Activity\BaseActivity;
use Bitrix\Bizproc\Activity\PropertiesDialog;
use Bitrix\Bizproc\FieldType;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UserGroupTable;

/**
 * «Выбрать закупщика»: первый участник группы закупщиков, который не отсутствует
 * и начал рабочий день. Если таких нет — начальник отдела закупок.
 * Результат (Approver) подставляется в «Утверждение документа».
 */
class CBPOtusPickPurchaserActivity extends BaseActivity
{
    public function __construct($name)
    {
        parent::__construct($name);

        $this->arProperties = [
            'GroupId' => 17,
            'Head' => null,

            // return
            'Approver' => null,
        ];

        $this->SetPropertiesTypes([
            'Approver' => ['Type' => FieldType::USER],
        ]);
    }

    protected static function getFileName(): string
    {
        return __FILE__;
    }

    protected function internalExecute(): ErrorCollection
    {
        $errors = parent::internalExecute();

        foreach ($this->purchaserIds((int)$this->GroupId) as $userId) {
            if ($this->isAvailable($userId)) {
                $this->preparedProperties['Approver'] = 'user_' . $userId;
                $this->log('Одобряет закупщик ID ' . $userId);
                return $errors;
            }
        }

        // Head может прийти как ['user_3'], константа или переменная — ExtractUsers приводит к ID.
        $headId = (int)\CBPHelper::ExtractUsers($this->Head, $this->GetDocumentId(), true);
        $this->preparedProperties['Approver'] = 'user_' . $headId;
        $this->log('Свободных закупщиков нет, одобряет начальник ID ' . $headId);

        return $errors;
    }

    /**
     * @return int[]
     */
    private function purchaserIds(int $groupId): array
    {
        $rows = UserGroupTable::getList([
            'select' => ['USER_ID'],
            'filter' => [
                '=GROUP_ID' => $groupId,
                '=USER.ACTIVE' => 'Y',
            ],
        ])->fetchAll();

        return array_map('intval', array_column($rows, 'USER_ID'));
    }

    /**
     * Доступен = не в отпуске/больничном/командировке и рабочий день начат.
     */
    private function isAvailable(int $userId): bool
    {
        if (Loader::includeModule('intranet') && \CIntranetUtils::IsUserAbsent($userId)) {
            return false;
        }

        if (Loader::includeModule('timeman')) {
            $workday = new \CTimeManUser($userId);
            return $workday->State() === 'OPENED';
        }

        return true;
    }

    public static function getPropertiesDialogMap(?PropertiesDialog $dialog = null): array
    {
        return [
            'GroupId' => [
                'Name' => Loc::getMessage('OTUS_PICK_PURCHASER_FIELD_GROUP'),
                'FieldName' => 'group_id',
                'Type' => FieldType::INT,
                'Required' => true,
                'Default' => 17,
            ],
            'Head' => [
                'Name' => Loc::getMessage('OTUS_PICK_PURCHASER_FIELD_HEAD'),
                'FieldName' => 'head',
                'Type' => FieldType::USER,
                'Required' => true,
            ],
        ];
    }
}
