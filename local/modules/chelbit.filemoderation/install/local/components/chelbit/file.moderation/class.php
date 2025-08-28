<?php

use Bitrix\Disk\Driver;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Disk\Internals\FolderTable;
use Bitrix\Disk\Storage;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Engine\Response\AjaxJson;
use Bitrix\Main\Entity\ReferenceField;
use Bitrix\Main\Loader;
use Bitrix\Main\UI\PageNavigation;
use Bitrix\Main\Grid\Options;
use Bitrix\Main\UI\Filter\Options as FilterOptions;
use Bitrix\Main\UI\Filter\Type;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Application;
use Chelbit\FileModeration\Orm\FileModerationTable;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

class FileModerationComponent extends CBitrixComponent implements Controllerable
{
    public const GRID_ID = "file_moderation_grid";
    public const FILTER_ID = "file_moderation_filter";
    public const PAGE_NAVIGATION_ID = "file_moderation_grid_navigation";
    protected $request;

    public function configureActions(): array
    {
        return [
            'createTask' => ['prefilters' => []],
            'fileChecked' => ['prefilters' => []],
            'fileCheckedLk' => ['prefilters' => []],
            'checkFiles' => ['prefilters' => []],
            'returnToModerate' => ['prefilters' => []],
        ];
    }

    public function checkFilesAction(): AjaxJson
    {
        Loader::includeModule('chelbit.filemoderation');

        foreach ($this->request['rows'] as $fileId) {

            $isExist = FileModerationTable::getList(['filter' => ['FILE_ID' => $fileId]])->fetch();

            if ($isExist) {
                FileModerationTable::update($isExist['ID'], ['FILE_CHECKED' => 'Y']);
            } else {
                FileModerationTable::add(['FILE_CHECKED' => 'Y', 'FILE_ID' => $fileId]);
            }

        }

        return AjaxJson::createSuccess();
    }

    public function returnToModerateAction(): AjaxJson
    {
        Loader::includeModule('chelbit.filemoderation');
        $isExist = FileModerationTable::getList(['filter' => ['FILE_ID' => $this->request['fileId']]])->fetch();

        if ($isExist) {
            FileModerationTable::update($isExist['ID'], ['FILE_CHECKED' => 'N']);
        } else {
            FileModerationTable::add(['FILE_CHECKED' => 'N', 'FILE_ID' => $this->request['fileId']]);
        }

        return AjaxJson::createSuccess();
    }

    public function fileCheckedAction(): AjaxJson
    {
        Loader::includeModule('chelbit.filemoderation');
        $isExist = FileModerationTable::getList(['filter' => ['FILE_ID' => $this->request['fileId']]])->fetch();

        if ($isExist) {
            FileModerationTable::update($isExist['ID'], ['FILE_CHECKED' => 'Y']);
        } else {
            FileModerationTable::add(['FILE_CHECKED' => 'Y', 'FILE_ID' => $this->request['fileId']]);
        }

        return AjaxJson::createSuccess();
    }

    public function fileCheckedLkAction(): AjaxJson
    {
        Loader::includeModule('chelbit.filemoderation');
        $isExist = FileModerationTable::getList(['filter' => ['FILE_ID' => $this->request['fileId']]])->fetch();

        if ($isExist) {
            FileModerationTable::update($isExist['ID'], ['FILE_CHECKED' => 'Y', 'IS_SHOW' => 'N']);
        } else {
            FileModerationTable::add(['FILE_CHECKED' => 'Y', 'IS_SHOW' => 'N', 'FILE_ID' => $this->request['fileId']]);
        }

        return AjaxJson::createSuccess();
    }

    public function createTaskAction(): AjaxJson
    {
        global $USER;
        Loader::IncludeModule("tasks");
        Loader::includeModule('chelbit.filemoderation');

        $urlManager = Driver::getInstance()->getUrlManager();

        // fix конфликта кавычек, если в названии клиента они есть
        $description = <<<HTML
<a target='_blank' href="{$urlManager->getPathFileDetail(Bitrix\Disk\File::getById($this->request['fileId']))}">{$this->request['fileName']}</a><br>
HTML;

        $newTask = [
            "TITLE" => "Исправить ошибку по загруженному файлу {$this->request['fileName']}",
            "DESCRIPTION" => $description . $this->request['comment'],
            "TAGS" => ["File moderation"],
            "CREATED_BY" => $USER->GetId(),
            "RESPONSIBLE_ID" => $this->request["fileCreatedBy"]
        ];

        $task = \CTaskItem::add($newTask, 1);
        $addFile = FileModerationTable::add(['FILE_ID' => $this->request['fileId'], 'TASK_ID' => $task->getId(), 'FILE_CHECKED' => 'N']);

        return AjaxJson::createSuccess();
    }


    /**
     * @throws \Bitrix\Main\LoaderException
     * @throws Exception
     */
    public function executeComponent(): void
    {
        if (!Loader::includeModule('disk')) $this->arResult['ERRORS'][] = 'Не подключен модуль Диск';
        if (!Loader::includeModule('chelbit.filemoderation')) $this->arResult['ERRORS'][] = 'Не подключен модуль chelbit.filemoderation';

        global $USER;
        $this->request = Application::getInstance()->getContext()->getRequest();

        $gridOptions = new Options(self::GRID_ID);
        $gridSorting = $gridOptions->GetSorting(['sort' => ['ID' => 'desc'], 'vars' => ['by' => 'by', 'order' => 'order'],]);
        $navParams = $gridOptions->GetNavParams();

        $obPageNav = new PageNavigation(self::PAGE_NAVIGATION_ID);
        $obPageNav->allowAllRecords(false)
            ->setPageSize($navParams['nPageSize'])
            ->initFromUri();

        $this->arResult['NAV'] = $obPageNav;
        $this->arResult['GRID']['ID'] = self::GRID_ID;
        $this->arResult['GRID']['FILTER_ID'] = self::FILTER_ID;
        $this->arResult['GRID']['COLUMNS'] = [
            ['id' => 'ID', 'name' => 'ID', 'sort' => 'ID', 'default' => true,],
            ['id' => 'NUMBER', 'name' => 'Номер договора лизинга', 'default' => true, 'sort' => 'NUMBER'],
            ['id' => 'NAME', 'name' => 'Название файла', 'default' => true,],
            ['id' => 'TASK_STATUS', 'name' => 'Статус задачи', 'default' => true,],
        ];
        $this->arResult['GRID']['FILTER_FIELDS'] = $this->getFilterFields();

        $parentFolders = $this->getParentFolders();
        $urlManager = Driver::getInstance()->getUrlManager();

        $filter = ['TYPE' => FolderTable::TYPE_FILE, 'PARENT_ID' => $parentFolders, 'DELETED_TYPE' => '0'];

        if ($this->arParams['IS_MODERATED'] == 'N') {
            $filter[] = ["LOGIC" => "OR", ["FILE_CHECKED" => "N"], ["FILE_CHECKED" => ""],];
        } else {
            $filter[] = ["FILE_CHECKED" => "Y"];
        }
        $filter[] = $this->getFilter();

        $obFiles = FolderTable::getList([
            'select' => ['ID', 'NAME', 'PARENT_ID', 'CREATED_BY', 'TASK_ID' => 'MODERATION.TASK_ID',
                'FILE_CHECKED' => 'MODERATION.FILE_CHECKED', 'NUMBER' => 'PARENT.NAME', 'ETAG'],
            'filter' => $filter,
            'order' => $gridSorting['sort'],
            'offset' => $obPageNav->getOffset(),
            'limit' => $obPageNav->getLimit(),
            'count_total' => true,
            'runtime' => [
                new ReferenceField(
                    'MODERATION',
                    FileModerationTable::class,
                    ['=this.ID' => 'ref.FILE_ID'],
                    ['join_type' => 'LEFT']
                ),
                new ReferenceField(
                    'PARENT',
                    FolderTable::class,
                    ['=this.PARENT_ID' => 'ref.ID'],
                    ['join_type' => 'LEFT']
                ),
            ]
        ]);

        $obPageNav->setRecordCount($obFiles->getCount());
        $this->arResult['GRID']['COUNT'] = $obFiles->getCount();

        while ($file = $obFiles->fetch()) {

            if ($file['TASK_ID']) {
                $task = CTasks::GetByID($file['TASK_ID'])->fetch();
                $taskStatus = $task['STATUS_COMPLETE'] == '2' ? "Задача завершена" :
                    "Задача поставлена";
            } else {
                $taskStatus = "";
            }

            $link = $urlManager->getPathFileDetail(Bitrix\Disk\File::getById($file['ID']));

            $fileNameUrl = urlencode($file['NAME']);
            $nameLink = <<<HTML
<a onclick="event.preventDefault()" href="{$link}" data-viewer data-viewer-type="document" data-src="/disk/downloadFile/{$file['ID']}/?&ncc=1&filename={$fileNameUrl}" data-object-id="{$file['ID']}" data-title="{$file['NAME']}" data-action="[{'type': 'download'}]" class="disk-detail-sidebar-editor-item disk-detail-sidebar-editor-item-show">{$file['NAME']}</a>
HTML;

            $this->arResult['GRID']['ROWS'][$file['ID']] = [
                "id" => $file['ID'],
                "columns" => [
                    'ID' => $file['ID'],
                    'NUMBER' => $file['NUMBER'],
                    'NAME' => $nameLink,
                    'TASK_STATUS' => "<a href='/company/personal/user/{$USER->GetID()}/tasks/task/view/{$file['TASK_ID']}/'>$taskStatus</a>",
                ],
            ];

            if ($this->arParams['IS_MODERATED'] == 'N') {
                $this->arResult['GRID']['ROWS'][$file['ID']]["actions"] = [
                    [
                        "TITLE" => "Подробнее",
                        "TEXT" => "Подробнее",
                        "ONCLICK" => "window.open(`$link`, '_blank')",
                    ],
                    [
                        "TITLE" => "Файл проверен",
                        "TEXT" => "Файл проверен",
                        "ONCLICK" => "fileChecked({$file['ID']})",
                    ],
                    [
                        "TITLE" => "Файл проверен, не показывать в ЛК",
                        "TEXT" => "Файл проверен, не показывать в ЛК",
                        "ONCLICK" => "fileCheckedLk({$file['ID']})",
                    ],
                    [
                        "TITLE" => "Создать задачу на исправление",
                        "TEXT" => "Создать задачу на исправление",
                        "ONCLICK" => "createTask({$file['ID']}, '{$file['NAME']}', {$file['CREATED_BY']})",
                    ],
                ];
            } else {
                $this->arResult['GRID']['ROWS'][$file['ID']]["actions"] = [
                    [
                        "TITLE" => "Подробнее",
                        "TEXT" => "Подробнее",
                        "ONCLICK" => "window.open(`$link`, '_blank')",
                    ],
                    [
                        "TITLE" => "Вернуть на модерацию",
                        "TEXT" => "Вернуть на модерацию",
                        "ONCLICK" => "returnToModerate({$file['ID']})",
                    ],
                ];
            }
        }


        $this->includeComponentTemplate();
    }

    private function getFilterFields()
    {
        return [
            [
                'id' => 'PARENT.NAME',
                'name' => 'Номер договора лизинга',
                'type' => 'string',
            ],
        ];
    }

    private function getFilter(): array
    {
        $filterOption = new FilterOptions(self::FILTER_ID);
        $filter = $filterOption->getFilter();
        $grid_filter = $this->getFilterFields();

        return Type::getLogicFilter($filter, $grid_filter);
    }

    /**
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private function getParentFolders(): bool|array
    {
        $diskStorageId = Option::get('chelbit.filemoderation', 'disk_name_id');
        if (!$diskStorageId) {
            $this->arResult['ERRORS'][] = 'Необходимо выбрать название диска в настройках модуля';
            return false;
        }

        $diskFolderName = Option::get('chelbit.filemoderation', 'disk_folder_name');
        if (!$diskFolderName) {
            $this->arResult['ERRORS'][] = 'Необходимо выбрать название папки в настройках модуля';
            return false;
        }

        $lizingFolders = FolderTable::getList([
            'select' => ['ID', 'NAME', 'CHILD' => 'CHILDREN.ID'],
            'filter' => ['=NAME' => $diskFolderName, 'TYPE' => FolderTable::TYPE_FOLDER, 'STORAGE_ID' => $diskStorageId],
            'runtime' => [
                new ReferenceField(
                    'CHILDREN',
                    FolderTable::class,
                    ['=this.ID' => 'ref.PARENT_ID'],
                    ['join_type' => 'LEFT']
                ),
            ],
        ])->fetchAll();

        return array_column($lizingFolders, 'CHILD');
    }


}