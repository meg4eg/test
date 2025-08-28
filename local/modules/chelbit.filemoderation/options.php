<?php

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\HttpApplication;
use Bitrix\Main\Loader;
use Bitrix\Main\Config\Option;
use Bitrix\Disk\Internals\StorageTable;

$request = HttpApplication::getInstance()->getContext()->getRequest();
$module_id = htmlspecialcharsbx($request["mid"] != "" ? $request["mid"] : $request["id"]);

Loader::includeModule($module_id);

$POST_RIGHT = $APPLICATION->GetGroupRight($module_id);

if ($POST_RIGHT < "S") {
    $APPLICATION->AuthForm(Loc::getMessage("Доступ запрешён"));
}

$aTabs = [
    [
        'DIV' => 'general',
        'TAB' => 'Основные настройки',
        'TITLE' => 'Основные настройки',
        "OPTIONS" => [
            'Настройки диска для модерации',
            [
                "disk_name",
                'Название диска',
                "",
                ["text", 50],
            ],
            [
                "disk_folder_name",
                'Название папки',
                "",
                ["text", 50],
            ],
        ],
    ],
];

$tabControl = new CAdminTabControl("tabControl", $aTabs);
?>
<?php $tabControl->Begin(); ?>
    <form method="post" action="<?= $APPLICATION->GetCurPage() ?>?mid=<?= $module_id ?>&lang=<?= LANG ?>">
        <?php foreach ($aTabs as $aTab) {

            if ($aTab["OPTIONS"]) {
                $tabControl->BeginNextTab();
                __AdmSettingsDrawList($module_id, $aTab["OPTIONS"]);
            }
        }

        $tabControl->Buttons();
        ?>
        <input type="submit" name="apply" value="Применить" class="adm-btn-save">
        <input type="submit" name="default" value="Сбросить">
        <?php
        echo(bitrix_sessid_post());
        ?>
    </form>

<?php
$tabControl->End();

if ($request->isPost() && check_bitrix_sessid()) {

    foreach ($aTabs as $aTab) {

        foreach ($aTab["OPTIONS"] as $arOption) {

            if (!is_array($arOption)) continue;
            if ($arOption['note']) continue;

            if ($request["apply"]) {

                $optionValue = $request->getPost($arOption[0]);

                if ($arOption[0] == 'disk_name') {
                    $storage = StorageTable::getList([
                        'select' => ['*'],
                        'filter' => ['=NAME' => $optionValue]
                    ])->fetch();

                    Option::set($module_id, 'disk_name_id', $storage['ID']);
                    Option::set($module_id, 'disk_name_path', unserialize($storage['ENTITY_MISC_DATA'])['BASE_URL']);
                }

                Option::set($module_id, $arOption[0], is_array($optionValue) ? implode(",", $optionValue) : $optionValue);
            } elseif ($request["default"]) {
                Option::set($module_id, $arOption[0], $arOption[2]);
                Option::set($module_id, 'disk_folder_id', $arOption[2]);
            }

        }

    }

    LocalRedirect($APPLICATION->GetCurPage() . "?mid=" . $module_id . "&lang=" . LANG);
}