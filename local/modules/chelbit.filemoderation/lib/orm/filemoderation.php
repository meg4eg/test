<?php

namespace Chelbit\FileModeration\Orm;

use Bitrix\Main\ORM;

class FileModerationTable extends ORM\Data\DataManager
{
    public static function getTableName(): string
    {
        return 'chelbit_file_moderation';
    }

    public static function getMap(): array
    {
        return [
            'ID' => new ORM\Fields\IntegerField('ID', [
                'primary' => true,
                'autocomplete' => true,
                'title' => 'Идентификатор',
            ]),
            'FILE_ID' => new ORM\Fields\IntegerField('FILE_ID', [
                'required' => true,
                'title' => 'Идентификатор файла',
            ]),
            'TASK_ID' => new ORM\Fields\IntegerField('TASK_ID', [
                'title' => 'Идентификатор задачи',
            ]),
            'FILE_CHECKED' => new ORM\Fields\EnumField('FILE_CHECKED', [
                'required' => true,
                'values' => ["Y", "N"],
                'title' => 'Файл проверен',
                'default_value' => 'N'
            ]),
            'IS_SHOW' => new ORM\Fields\EnumField('IS_SHOW', [
                'required' => true,
                'values' => ["Y", "N"],
                'title' => 'Выводить в лк',
                'default_value' => 'Y'
            ]),
        ];
    }
}