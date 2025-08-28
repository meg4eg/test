<?

namespace ChelBit\FileModeration\Controller;

use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Engine\Response\AjaxJson;
use Bitrix\Main\Type;
use ChelBit\Bpmn\Dictionary;
use Chelbit\FileModeration\Orm\FileModerationTable;


class Docs extends Controller
{
    public function getCustomDocsAction($files = [])
    {

        if (empty($files)) return AjaxJson::createError();

        $filesCheck = FileModerationTable::getList([
            'filter' => ['FILE_ID' => $files, 'FILE_CHECKED' => 'Y'],
        ]);

        $result = [];
        while ($file = $filesCheck->fetch()) {
            if ($file['IS_SHOW'] == 'Y') {
                $result[$file['FILE_ID']] = ['doubleGreenCheck' => true];
            } else {
                $result[$file['FILE_ID']] = ['greenCheck' => true];
            }

        }

        return AjaxJson::createSuccess($result);
    }

}
