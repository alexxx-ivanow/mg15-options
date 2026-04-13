<?php

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

// Добавляем пункт в меню только если у пользователя есть права на наш модуль
if ($APPLICATION->GetGroupRight("mg15.options") >= "R") {
    $aMenu = [
        [
            "parent_menu" => "global_menu_content", // Привязываем к глобальному разделу "Сервисы"
            "sort" => 500,
            "text" => "Моя кастомная таблица",
            "title" => "Страница с моей кастомной таблицей",
            "url" => "my_custom_page.php?lang=" . LANGUAGE_ID,
            "icon" => "fileman_sticker_icon", // Стандартная иконка
            "page_icon" => "fileman_sticker_icon",
            "items_id" => "menu_mg15_options", // Уникальный ID ветки меню
            "items" => [] // Здесь могут быть вложенные пункты
        ]
    ];
    return $aMenu;
}
return false;