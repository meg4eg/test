<?php

use Bitrix\UI\Toolbar\Facade\Toolbar;
use Bitrix\Main\Grid\Panel\Actions;
use Bitrix\Main\UI;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

CJSCore::Init(['popup']);
UI\Extension::load([
    'ui.forms',
    'ui.alerts',
]);

Toolbar::addFilter([
    'GRID_ID' => $arResult['GRID']['ID'],
    'FILTER_ID' => $arResult['GRID']['FILTER_ID'],
    'FILTER' => $arResult['GRID']['FILTER_FIELDS'],
    'ENABLE_LIVE_SEARCH' => true,
    'ENABLE_LABEL' => true,
]);

if (empty($arResult['ERRORS'])) {

    $APPLICATION->IncludeComponent("bitrix:main.ui.grid", "", [
        'GRID_ID' => $arResult['GRID']['ID'],
        'COLUMNS' => $arResult['GRID']['COLUMNS'],
        'ROWS' => $arResult['GRID']['ROWS'],
        'TOTAL_ROWS_COUNT' => $arResult["GRID"]["COUNT"],
        'SHOW_ROW_CHECKBOXES' => true,
        'NAV_OBJECT' => $arResult['NAV'],
        'AJAX_MODE' => 'Y',
        'AJAX_ID' => \CAjax::getComponentID('bitrix:main.ui.grid', '.default', ''),
        'PAGE_SIZES' => [
            ['NAME' => '10', 'VALUE' => '10'],
            ['NAME' => '25', 'VALUE' => '25'],
            ['NAME' => '50', 'VALUE' => '50'],
        ],
        'AJAX_OPTION_JUMP' => 'N',
        'SHOW_CHECK_ALL_CHECKBOXES' => true,
        'SHOW_ROW_ACTIONS_MENU' => true,
        'SHOW_GRID_SETTINGS_MENU' => true,
        'SHOW_TOTAL_COUNTER' => true,
        "DEFAULT_PAGE_SIZE" => 10,
        'SHOW_PAGESIZE' => true,
        'SHOW_ACTION_PANEL' => true,
        'ALLOW_COLUMNS_SORT' => true,
        'ALLOW_COLUMNS_RESIZE' => true,
        'ALLOW_HORIZONTAL_SCROLL' => true,
        'ALLOW_SORT' => true,
        'ALLOW_PIN_HEADER' => true,
        'AJAX_OPTION_HISTORY' => 'N',
        'ACTION_PANEL' => [
            'GROUPS' => [
                [
                    'CLASS' => '',
                    'ITEMS' => [
                        [
                            'ID' => 'files-checked',
                            'TYPE' => 'BUTTON',
                            'TEXT' => 'Файлы проверены',
                            'TITLE' => 'Пометить файлы как проверенные',
                            'ONCHANGE' => [
                                [
                                    'ACTION' => Actions::CALLBACK,
                                    'DATA' => [
                                        ['JS' => "checkFiles()"]
                                    ]
                                ]
                            ]
                        ],
                    ],
                ],
            ],
        ],
    ]);

    ?>

    <script>
        const gridId = "<?= $arResult['GRID']['ID'] ?>";
    </script>

<?php } else {
    foreach ($arResult['ERRORS'] as $error) { ?>
        <div class="ui-alert ui-alert-danger">
            <span class="ui-alert-message"><?= $error ?></span>
        </div>
    <?php }
}
