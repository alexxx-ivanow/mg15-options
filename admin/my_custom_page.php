<?php

require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_admin_before.php");

use Bitrix\Main\Localization\Loc;
use Mg15\Options\OptionsTable;
use Bitrix\Main\Grid\Options as GridOptions;
use Bitrix\Main\UI\PageNavigation;
use Bitrix\UI\Toolbar\Facade\Toolbar;
use Bitrix\UI\Buttons\Button;
use Bitrix\Main\Loader;

Loc::loadMessages(__FILE__);

Loader::includeModule('mg15.options');

// Определяем константу для модуля, чтобы работала кнопка "Настройки модуля"
// Это необязательно, но является хорошей практикой
define("ADMIN_MODULE_NAME", "mg15.options");

// 3. Проверяем права доступа текущего пользователя
// Например, разрешим доступ тем, у кого есть право 'R' (чтение) на наш модуль
if ($APPLICATION->GetGroupRight("mg15.options") === "D") {
    $APPLICATION->AuthForm(Loc::getMessage("ACCESS_DENIED"));
}

$list_id = 'mg15_options_list'; // id грида

$request = \Bitrix\Main\Context::getCurrent()->getRequest();
if (
    $request->isPost()
    && check_bitrix_sessid()
    && $request->get('grid_id') == $list_id
) {
    // групповое удаление с селектом
    $actionMulti = $request->get('controls');
    $ids = $request->get('rows');
    if (is_array($actionMulti) && array_key_exists('action_button_' . $list_id, $actionMulti)) {
        switch ($actionMulti['action_button_' . $list_id]) {
            // удаление записи
            case 'delete':
                foreach ($ids as $id) {
                    OptionsTable::delete($id);
                }
                break;
            case 'activate':
                foreach ($ids as $id) {
                    OptionsTable::update($id, ['ACTIVE' => 'Y']);
                }
                break;
            case 'deactivate':
                foreach ($ids as $id) {
                    OptionsTable::update($id, ['ACTIVE' => 'N']);
                }
                break;
        }
    }

    // групповое удаление с кнопки
    $action = $request->get('action_button_' . $list_id);
    $ids = $request->get('ID');

    if ($action === 'delete' && is_array($ids)) {
        foreach ($ids as $id) {
            OptionsTable::delete($id);
        }
    }

    // удаление записи из контекстного меню
    if ($request->get('action') === 'delete' && (int)$request->get('id')) {
        OptionsTable::delete($request->get('id'));

        $output = [
            'success' => true
        ];

        // запрос идет с отдельного скрипта, поэтому так
        header('Content-Type: application/json');
        echo json_encode($output);
        die();
    }
}

$APPLICATION->SetTitle("Моя кастомная таблица");

// 5. Подключаем визуальную часть пролога (шапку админки, меню)
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_admin_after.php");

// добавляем верхний тулбар
Loader::includeModule('ui');

$APPLICATION->IncludeComponent('bitrix:ui.toolbar', '', []);

// Создаем кнопку для добавления новой записи
$addButton = new Button([
    "text" => "Добавить запись",                // Текст на кнопке
    "link" => "my_custom_form.php?lang=" . LANGUAGE_ID, // Ссылка для перехода
    "color" => \Bitrix\UI\Buttons\Color::PRIMARY // Цвет кнопки (зеленый)
]);

Toolbar::hideTitle();

// Добавляем кнопку в тулбар
Toolbar::addButton($addButton);

$grid_options = new GridOptions($list_id);
$sort = $grid_options->GetSorting(['sort' => ['ID' => 'DESC'], 'vars' => ['by' => 'by', 'order' => 'order']]);
$nav_params = $grid_options->GetNavParams();

$nav = new PageNavigation($list_id);
$nav->allowAllRecords(false)
    ->setPageSize($nav_params['nPageSize'])
    ->initFromUri();


$ui_filter = [
    ['id' => 'NAME', 'name' => 'Название', 'type' => 'text', 'default' => true],
    ['id' => 'VALUE', 'name' => 'Значение', 'type' => 'text', 'default' => true],
];

// вставляем фильтр в тулбар
Toolbar::addFilter([
    //$APPLICATION->IncludeComponent('bitrix:main.ui.filter', '', [
    'FILTER_ID' => $list_id,
    'GRID_ID' => $list_id,
    'FILTER' => $ui_filter,
    'ENABLE_LIVE_SEARCH' => true,
    'ENABLE_LABEL' => true
]);

$filterOption = new Bitrix\Main\UI\Filter\Options($list_id);
$filterData = $filterOption->getFilter([]);

$filter = [];
foreach ($filterData as $k => $v) {
    // Тут разбор массива $filterData из формата, в котором его формирует main.ui.filter в формат, который подойдет для вашей выборки.
    // Обратите внимание на поле "FIND", это содержимое поисковой строки   
    if ($k === 'FIND' && $v !== '') {
        $filter['NAME'] = "%" . $filterData['FIND'] . "%";
    }
    if ($k === 'NAME' && $v !== '') {
        $filter['NAME'] = "%" . $filterData['NAME'] . "%";
    }
    if ($k === 'VALUE' && $v !== '') {
        $filter['VALUE'] = "%" . $filterData['VALUE'] . "%";
    }
}

// колонки грида
$columns = [];
foreach (OptionsTable::getMap() as $item) {
    //if($item->getName() === 'DESCRIPTION') continue;
    $columns[] = [
        'id' => $item->getName(),
        'name' => $item->getTitle(),
        'sort' => $item->getName(),
        'default' => true
    ];
}

$rows = [];
$order = $sort['sort'];

// все строки выборки для пагинации
$totalCount = OptionsTable::getCount($filter);

// добавляем общее количество для пагинации
$nav->setRecordCount($totalCount);

// Выборка данных
$res = OptionsTable::getList([
    'order' => $order,
    'filter' => $filter,
    'limit' => $nav->getLimit(),
    'offset' => $nav->getOffset(),
]);

while ($item = $res->fetch()) {
    /*echo '<pre>';
    print_r($item);
    echo '</pre>';*/

    if ($item['PICTURE']) {
        $imgHtml = '';
        $imagePath = CFile::GetPath($item['PICTURE']);
        if ($imagePath) {
            $item['PICTURE'] = '<img src="' . $imagePath . '" style="max-width: 50px; max-height: 50px;" />';
        }
    }

    if ($item['ACTIVE']) {
        $item['ACTIVE'] = ($item['ACTIVE'] === 'Y') ? '<span style="color: green;">Да</span>' : '<span style="color: red;">Нет</span>';
    }

    if ($item['NAME']) {
        $item['NAME'] = '<a href="my_custom_form.php?ID=' . $item['ID'] . '&lang=' . LANGUAGE_ID . '">' . $item['NAME'] . '</a>';
    }

    $rows[] = [
        'data' => $item, // «Сырые» данные для JS-обработчиков
        'actions' => [
            [
                'text' => 'Изменить',
                'default' => true,
                'onclick' => "document.location.href='my_custom_form.php?ID=" . $item['ID'] . "'"
            ],
            [
                'text' => 'Удалить',
                'default' => false,
                'onclick' => "deleteRow({$item['ID']});"
            ]
        ]
    ];
}
?>

    <script>
        function deleteRow(id) {
            if (!confirm('Будет удалена вся информация, связанная с этой записью! Продолжить?')) return;

            let grid = BX.Main.gridManager.getInstanceById('<?=$list_id?>');

            BX.ajax({
                url: window.location.href,
                data: {
                    action: 'delete',
                    id: id,
                    grid_id: '<?=$list_id?>',
                    sessid: BX.message('bitrix_sessid')
                },
                method: 'POST',
                dataType: 'json',
                onsuccess: function (data) {
                    if (data.success) {
                        if (grid) grid.reloadTable();
                    }
                }
            });
        }
    </script>


<?
/*echo '<pre>';
'<br>' . print_r($rows);
echo '</pre>';*/

$params = [
    'GRID_ID' => $list_id,
    'COLUMNS' => $columns,
    'ROWS' => $rows,
    'SHOW_ROW_CHECKBOXES' => true,
    'NAV_OBJECT' => $nav,
    'AJAX_MODE' => 'Y',
    'AJAX_ID' => \CAjax::getComponentID('bitrix:main.ui.grid', '.default', ''),
    'PAGE_SIZES' => [
        ['NAME' => '1', 'VALUE' => '1'],
        ['NAME' => '20', 'VALUE' => '20'],
        ['NAME' => '50', 'VALUE' => '50'],
        ['NAME' => '100', 'VALUE' => '100']
    ],
    'TOTAL_ROWS_COUNT' => $totalCount,
    'AJAX_OPTION_JUMP' => 'N',
    'SHOW_CHECK_ALL_CHECKBOXES' => true,
    'SHOW_ROW_ACTIONS_MENU' => true,
    'SHOW_GRID_SETTINGS_MENU' => true,
    'SHOW_NAVIGATION_PANEL' => true,
    'SHOW_PAGINATION' => true,
    'SHOW_SELECTED_COUNTER' => true,
    'SHOW_TOTAL_COUNTER' => true,
    'SHOW_PAGESIZE' => true,
    'SHOW_ACTION_PANEL' => true,
    'ACTION_PANEL' => [
        'GROUPS' => [
            'TYPE' => [
                'ITEMS' => [
                    [
                        'TYPE' => \Bitrix\Main\Grid\Panel\Types::BUTTON,
                        'ID' => 'remove_button',
                        'CLASS' => 'remove',
                        'TEXT' => 'Удалить',
                        'ONCHANGE' => [
                            [
                                'ACTION' => \Bitrix\Main\Grid\Panel\Actions::CALLBACK,
                                'CONFIRM' => true,
                                'CONFIRM_APPLY_BUTTON' => 'Подтвердить',
                                'CONFIRM_MESSAGE' => 'Подтвердите удаление выбранных элементов',
                                'DATA' => [
                                    ['JS' => "Grid.removeSelected()"]
                                ]
                            ]
                        ]
                    ],
                    [
                        'TYPE' => \Bitrix\Main\Grid\Panel\Types::DROPDOWN,
                        'ID' => 'action_button_' . $list_id, // ID селекта действий
                        'NAME' => 'action_button_' . $list_id,
                        'ITEMS' => [
                            ['NAME' => '(выберите действие)', 'VALUE' => 'none'],
                            ['NAME' => 'Активировать', 'VALUE' => 'activate'],
                            ['NAME' => 'Деактивировать', 'VALUE' => 'deactivate'],
                            //['NAME' => 'Удалить', 'VALUE' => 'delete'],
                        ]
                    ],
                    [
                        'TYPE' => \Bitrix\Main\Grid\Panel\Types::BUTTON,
                        'ID' => 'apply_button',
                        'CLASS' => 'apply',
                        'TEXT' => 'Применить',
                        'ONCHANGE' => [
                            [
                                'ACTION' => \Bitrix\Main\Grid\Panel\Actions::CALLBACK,
                                'DATA' => [
                                    ['JS' => "Grid.sendSelected()"] // Отправка формы грида
                                ]
                            ]
                        ]
                    ],
                ]
            ]
        ]
    ],
    'ALLOW_COLUMNS_SORT' => true,
    'ALLOW_COLUMNS_RESIZE' => true,
    'ALLOW_HORIZONTAL_SCROLL' => true,
    'ALLOW_SORT' => true,
    'ALLOW_PIN_HEADER' => true,
    'AJAX_OPTION_HISTORY' => 'N'
];

if ($nav->getLimit() >= $totalCount) {
    $params['SHOW_PAGINATION'] = false;
}

$APPLICATION->IncludeComponent('bitrix:main.ui.grid', '', $params);
?>

<?
// 6. Подключаем эпилог (подвал админки, панель отладки)
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/epilog_admin.php");