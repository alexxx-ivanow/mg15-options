<?php

require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_admin.php");

use Bitrix\Main\Localization\Loc;
use Mg15\Options\OptionsTable;
use Bitrix\Main\Loader;

Loc::loadMessages(__FILE__);

Loader::includeModule('mg15.options');

// Определяем константу для модуля, чтобы работала кнопка "Настройки модуля"
define("ADMIN_MODULE_NAME", "mg15.options");

// Проверяем права доступа текущего пользователя
// Например, разрешим доступ тем, у кого есть право 'R' (чтение) на наш модуль
if ($APPLICATION->GetGroupRight("mg15.options") === "D") {
    $APPLICATION->AuthForm(Loc::getMessage("ACCESS_DENIED"));
}

$request = \Bitrix\Main\Context::getCurrent()->getRequest();
$ID = intval($request->get('ID')); // ID из URL

// Получение данных для редактирования
$arItem = OptionsTable::getById($ID)->fetch();

// Обработка сохранения формы
if (
    $request->isPost()
    && (check_bitrix_sessid())
    && ($request->get('save') || $request->get('apply'))
) {
    /*echo '<pre>';
    print_r($request->get('SORT'));
    echo '</pre>';*/

    $arFields = [
        "NAME" => $request->get('NAME'),
        "VALUE" => $request->get('VALUE'),
        "ACTIVE" => $request->get('ACTIVE') === 'Y' ? 'Y' : 'N',
        "DESCRIPTION" => $request->get('DESCRIPTION'),
        "SORT" => $request->get('SORT'),
    ];

    if (!$request->get('SORT')) {
        $arFields["SORT"] = 500;
    }

    if ((int)$_REQUEST['PICTURE'] && $_REQUEST['PICTURE_del'] === 'Y') {
        CFile::Delete($_REQUEST['PICTURE']);
        $arFields['PICTURE'] = 0;
    } elseif (!empty($_REQUEST["PICTURE"])) {
        $fileId = null;

        $fileData = $_REQUEST["PICTURE"];

        if (is_string($fileData)) {
            $fileId = (int)$fileData;
        } elseif (is_array($fileData) && $fileData['tmp_name']) {
            // если есть ранее загруженный файл - удаляем
            if ((int)$arItem['PICTURE']) {
                CFile::Delete($arItem['PICTURE']);
            }

            // определяем путь ко временной папке
            $tmpPath = $_SERVER['DOCUMENT_ROOT'] . '/upload/tmp';

            if (defined('BX_TEMPORARY_FILES_DIRECTORY')) {
                $tmpPath = BX_TEMPORARY_FILES_DIRECTORY;

                // удаляем последний слеш в строке
                if (substr($tmpPath, -1) === '/') {
                    $tmpPath = substr($tmpPath, 0, -1);
                }
            }

            echo $tmpPath . $fileData['tmp_name'];

            // вычисляем путь к загруженному файлу, сохраняем в таблицу b_file, получаем его ID    
            if (file_exists($tmpPath . $fileData['tmp_name'])) {
                $fileData['tmp_name'] = $tmpPath . $fileData['tmp_name'];

                $fileId = \CFile::SaveFile($fileData, 'mg15_options_uploads');

                if ((int)$fileId) {
                    $arFields['PICTURE'] = $fileId;
                }
            }
        }
    } else {
        $arFields["PICTURE"] = null;
    }

    if ($ID > 0) {
        $res = OptionsTable::update($ID, $arFields);
    } else {
        $res = OptionsTable::add($arFields);
        $ID = $res->getId();
    }

    // если обновление прошло успешно
    if ($res->isSuccess()) {
        if ($request->get('save')) {
            // если была нажата кнопка Сохранить, отправляем обратно на форму
            LocalRedirect('my_custom_page.php' . "?lang=" . LANGUAGE_ID);
        }
        if ($request->get('apply')) {
            // если была нажата кнопка Сохранить, отправляем обратно на форму
            // перенаправим на новую страницу, в целях защиты от повторной отправки формы нажатием кнопки Обновить в браузере
            LocalRedirect($APPLICATION->GetCurPage() . "?mess=ok&ID=" . $ID . "&lang=" . LANGUAGE_ID);
        }
    } else {
        $message = '';
        // если в процессе сохранения возникли ошибки - получаем текст ошибки
        if ($e = $APPLICATION->GetException()) {
            $message = new CAdminMessage("Ошибка сохранения: ", $e);
        } else {
            $mess = $res->getErrorMessages();
            $message = new CAdminMessage(implode('<br>', $mess));
        }
    }
}

// eсли есть сообщения об успешном сохранении, выведем их
if ($_REQUEST["mess"] == "ok") {
    CAdminMessage::ShowMessage(array("MESSAGE" => "Сохранено успешно", "TYPE" => "OK"));
}

// eсли есть сообщения об не успешном сохранении, выведем их
if ($message) {
    echo $message->Show();
}

// Настройка вкладок
$aTabs = [
    ["DIV" => "edit1", "TAB" => "Основное", "TITLE" => "Основные параметры"],
    ["DIV" => "edit2", "TAB" => "Описание", "TITLE" => "Описание"],
];
$tabControl = new CAdminForm("mg15_options_edit", $aTabs);

// Контент ДО вкладок (пролог) - кнопка "Назад"
$tabControl->BeginPrologContent();
?>
    <div class="adm-detail-toolbar">
        <span style="position:absolute;"></span>
        <a href="my_custom_page.php?lang=<?= LANGUAGE_ID ?>" class="adm-detail-toolbar-btn" title="К списку"
           id="btn_list" style="text-decoration:none;">
            <span class="adm-detail-toolbar-btn-l"></span>
            <span class="adm-detail-toolbar-btn-text" style="margin-right: -4px!important;margin-left: -4px!important;">К списку</span>
            <span class="adm-detail-toolbar-btn-r"></span>
        </a>
    </div>
<?php
$tabControl->EndPrologContent();

// Вывод формы
$APPLICATION->SetTitle($ID > 0 ? "Редактирование записи №" . $ID : "Добавление записи");
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_admin_after.php");
$tabControl->Begin(
    ["FORM_ACTION" => $APPLICATION->GetCurPage() . "?ID=" . $ID . "&lang=" . LANGUAGE_ID]
);

$tabControl->BeginNextFormTab(); // Переключаемся на первую вкладку

// Описание полей
$tabControl->AddCheckBoxField("ACTIVE", "Активность:", false, "Y", ($arItem['ACTIVE'] == "Y"));
$tabControl->AddEditField("SORT", "Сортировка:", false, ['size' => 10], $arItem['SORT']);
$tabControl->AddEditField('NAME', 'Название:', true, ['size' => 80], $arItem['NAME']);
$tabControl->AddEditField("VALUE", "Значение:", false, ['size' => 80], $arItem['VALUE']);

// поле для картинки
$tabControl->BeginCustomField(
    "PICTURE",
    GetMessage("IBLOCK_FIELD_PICTURE"),
    $arIBlock["FIELDS"]["PICTURE"]["IS_REQUIRED"] === "Y"
);
if (!array_key_exists("PICTURE", $_REQUEST) && $arItem["PICTURE"]) {
    $str_PICTURE = intval($arItem["PICTURE"]);
} else {
    $str_PICTURE = intval($arItem["PICTURE"]);
}
?>
    <tr>
        <td width="40%"><?= $tabControl->GetCustomLabelHTML("PICTURE") ?>:</td>
        <td width="60%">
            <?
            echo \Bitrix\Main\UI\FileInput::createInstance(array(
                "name" => "PICTURE",
                "description" => false,
                "upload" => true,
                "allowUpload" => "F",
                "medialib" => false,
                "fileDialog" => false,
                "cloud" => false,
                "delete" => true,
                "maxCount" => 1
            ))->show(
                ($str_PICTURE),
                $str_PICTURE
            );
            ?>
        </td>
    </tr>
<?
$tabControl->EndCustomField("PICTURE", "");


$tabControl->BeginNextFormTab(); // Переключаемся на следующую вкладку

// Описание полей
//$tabControl->AddTextField('DESCRIPTION', 'Описание:', $arItem['DESCRIPTION'], ['cols' => 80, 'rows' => 5], false);

$tabControl->BeginCustomField('DESCRIPTION', 'Описание', false);
?>
    <tr class="heading">
        <td colspan="2">
            <?= $tabControl->GetCustomLabelHTML() ?>
        </td>
    </tr>
    <tr>
        <td class="adm-detail-content-cell-r">
            <?
            // Инициализация и отображение визуального редактора
            CFileMan::AddHTMLEditorFrame(
                'DESCRIPTION',
                $arItem['DESCRIPTION'],      // Текущее значение поля
                'DESCRIPTION_TYPE',
                //$arItem['DETAIL_TEXT_TYPE'], // 'html' или 'text'
                'html', // 'html' или 'text'
                ['height' => 450, 'width' => '100%']
            );
            ?>
        </td>
    </tr>
<?
// Завершаем кастомное поле
$tabControl->EndCustomField('DESCRIPTION');

// добавляем поле с сессией для проверки при сохранении
$tabControl->BeginEpilogContent(); // Или сразу перед концом страницы
echo bitrix_sessid_post();
$tabControl->EndEpilogContent();

// Панель с кнопками
$tabControl->Buttons(["back_url" => "my_custom_form.php?lang=" . LANGUAGE_ID]);
$tabControl->Show();


require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/epilog_admin.php");