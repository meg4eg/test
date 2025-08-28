<?
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php");
$APPLICATION->SetTitle("Модерация файлов");

?>

<?php
$APPLICATION->IncludeComponent(
    "chelbit:file.moderation",
    "",
    [
        'IS_MODERATED' => 'N',
    ]
);

?>

<? require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php"); ?>
