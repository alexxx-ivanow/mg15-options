<?php

namespace Mg15\Options;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\BooleanField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\TextField;
use Bitrix\Main\ORM\Fields\Validators\LengthValidator;
use Bitrix\Main\Entity;

/**
 * Class OptionsTable
 *
 * Fields:
 * <ul>
 * <li> ID int mandatory
 * <li> NAME string(255) optional
 * <li> VALUE string(255) optional
 * <li> DESCRIPTION text optional
 * <li> PICTURE int optional
 * <li> ACTIVE bool ('N', 'Y') optional default 'Y'
 * <li> SORT int optional default 500
 * </ul>
 *
 * @package Bitrix\Mg15
 **/
class OptionsTable extends DataManager
{
    /**
     * Returns DB table name for entity.
     *
     * @return string
     */
    public static function getTableName()
    {
        return 'b_mg15_options';
    }

    /**
     * Returns entity map definition.
     *
     * @return array
     */
    public static function getMap()
    {
        return [
            new IntegerField(
                'ID',
                [
                    'primary' => true,
                    'autocomplete' => true,
                    'title' => Loc::getMessage('OPTIONS_ENTITY_ID_FIELD'),
                ]
            ),
            new StringField(
                'NAME',
                [
                    'required' => true,
                    'validation' => function () {
                        return [
                            new LengthValidator(null, 255),
                        ];
                    },
                    'title' => Loc::getMessage('OPTIONS_ENTITY_NAME_FIELD'),
                ]
            ),
            new StringField(
                'VALUE',
                [
                    'validation' => function () {
                        return [
                            new LengthValidator(null, 255),
                        ];
                    },
                    'title' => Loc::getMessage('OPTIONS_ENTITY_VALUE_FIELD'),
                ]
            ),
            new TextField(
                'DESCRIPTION',
                [
                    'title' => Loc::getMessage('OPTIONS_ENTITY_DESCRIPTION_FIELD'),
                ]
            ),
            (new IntegerField('PICTURE', ['title' => Loc::getMessage('OPTIONS_ENTITY_PICTURE_FIELD')]
            ))->configureNullable(true),
            /*(new IntegerField(
                'PICTURE',
                [
                    'default' => null,
                    'title' => Loc::getMessage('OPTIONS_ENTITY_PICTURE_FIELD'),
                ]
            ))->configureNullable(true)   // Разрешаем NULL
             ->setDefaultValue(null),*/
            new BooleanField(
                'ACTIVE',
                [
                    'values' => ['Y', 'N'],
                    'default_value' => 'N',
                    'title' => Loc::getMessage('OPTIONS_ENTITY_ACTIVE_FIELD'),
                ]
            ),
            //(new IntegerField('SORT', ['title' => Loc::getMessage('OPTIONS_ENTITY_SORT_FIELD')]))->configureDefaultValue(500),
            new IntegerField('SORT', [
                'default_value' => 500,
                'title' => Loc::getMessage('OPTIONS_ENTITY_SORT_FIELD')
            ]),
            /*(new Entity\IntegerField('SORT'))
            ->configureDefaultValue(500)
            ->configureTitle(Loc::getMessage('OPTIONS_ENTITY_SORT_FIELD')),*/
        ];
    }
}