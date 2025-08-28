<?php

namespace ChelBit\FileModeration\Events;

use Bitrix\Main\Event;
use Bitrix\Main\EventResult;
use Bitrix\Main\Config\Option;
use Bitrix\Main\UI\Extension;
use CComponentEngine;

class Main
{
    public static function OnBeforeEndBufferContent()
    {

        $path = Option::get('chelbit.filemoderation', 'disk_name_path');
        if (\CSite::InDir($path) && $path) {
            Extension::load('chelbit.disk-extensions');
        }

    }
}