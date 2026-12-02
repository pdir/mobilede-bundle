<?php

declare(strict_types=1);

/*
 * mobile.de bundle for Contao Open Source CMS
 *
 * Copyright (c) 2022 pdir / digital agentur // pdir GmbH
 *
 * @package    mobilede-bundle
 * @link       https://pdir.de/mobilede.html
 * @license    proprietary / pdir license - All-rights-reserved - commercial extension
 * @author     Mathias Arzberger <support@pdir.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Contao\DataContainer;
use Contao\DC_Table;

$strTable = 'tl_vehicle_account';

$GLOBALS['TL_DCA'][$strTable] = [
    // Config
    'config' => [
        'dataContainer' =>  DC_Table::class,
        'switchToEdit' => true,
        // No versioning, otherwise the API credentials are stored in tl_version
        'enableVersioning' => false,
        'sql' => [
            'keys' => [
                'id' => 'primary',
            ],
        ],
    ],

    // List
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTABLE,
            'fields' => ['description'],
            'flag' => DataContainer::SORT_INITIAL_LETTER_ASC,
            'panelLayout' => 'sort,search,limit',
        ],
        'label' => [
            'fields' => ['description', 'id', 'webCron'],
            'format' => '%s [%s] - Cron %s',
        ],

        'global_operations' => [
            'all' => [
                'href' => 'act=select',
                'class' => 'header_edit_all',
                'attributes' => 'onclick="Backend.getScrollOffset()" accesskey="e"',
            ],
        ],

        'operations' => [
            'edit' => [
                'href' => 'act=edit',
                'icon' => 'edit.svg',
            ],
            'copy' => [
                'href' => 'act=copy',
                'icon' => 'copy.svg',
            ],
            'delete' => [
                'href' => 'act=delete',
                'icon' => 'delete.svg',
                'attributes' => 'onclick="if(!confirm(\''.($GLOBALS['TL_LANG']['MSC']['deleteConfirm'] ?? null).'\'))return false;Backend.getScrollOffset()"',
            ],
            'toggle' => [
                'href' => 'act=toggle&amp;field=visible',
                'icon' => 'visible.svg'
            ],
            'show' => [
                'label' => &$GLOBALS['TL_LANG'][$strTable]['show'],
                'href' => 'act=show',
                'icon' => 'show.svg',
            ],
        ],
    ],

    // Palettes
    'palettes' => [
        '__selector__' => ['apiType'],
        'default' => '{title_legend},description,apiType',
    ],

    // Subpalettes
    'subpalettes' => [
        'apiType_man' => 'man_explanation',
        // The trailing ";" is required: it moves [EOF] into an empty box, which Contao drops.
        // Without it, the edit view fails with "Cannot go up - already at root level".
        'apiType_mobilede' => '{credentials_legend},api_explanation,api_user_key,api_user_secret,api_mobilede_customer_number;'.
            '{sync_legend},webCron,visible;',
        'apiType_convertTo' => '{convertTo_legend};',
    ],

    // Fields
    'fields' => [
        'id' => [
            'sql' => 'int(10) unsigned NOT NULL auto_increment',
        ],
        'tstamp' => [
            'sql' => "int(10) unsigned NOT NULL default '0'",
        ],
        'description' => [
            'exclude' => true,
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'unique' => true, 'tl_class' => 'w50'],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'apiType' => [
            'exclude' => true,
            'inputType' => 'select',
            'options' => &$GLOBALS['TL_LANG'][$strTable]['apiTypeOptions'],
            'eval' => ['includeBlankOption' => true, 'tl_class' => 'w50', 'submitOnChange' => true],
            'sql' => "varchar(64) NOT NULL default ''",
        ],
        'api_explanation' => [
            'exclude' => true,
            'input_field_callback' => static function (DataContainer $dc) {
                return sprintf(
                    '<div class="widget" style="margin-top:15px;"><p class="tl_info">%s</p></div>',
                    $GLOBALS['TL_LANG']['tl_vehicle_account']['api_explanation']
                );
            },
        ],
        'man_explanation' => [
            'exclude' => true,
            'input_field_callback' => static function (DataContainer $dce) {
                return sprintf(
                    '<div class="widget" style="margin-top:15px;"><p class="tl_info">%s</p></div>',
                    $GLOBALS['TL_LANG']['tl_vehicle_account']['man_explanation']
                );
            },
        ],
        'api_user_key' => [
            'exclude' => true,
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50', 'preserveTags' => true, 'decodeEntities' => true, 'doNotCopy' => true],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'api_user_secret' => [
            'exclude' => true,
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50', 'preserveTags' => true, 'decodeEntities' => true, 'hideInput' => true, 'doNotShow' => true, 'doNotCopy' => true],
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'api_mobilede_customer_number' => [
            'exclude' => true,
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 64, 'tl_class' => 'w50', 'preserveTags' => true],
            'sql' => "varchar(64) NOT NULL default ''",
        ],
        'webCron' => [
            'exclude' => true,
            'filter' => true,
            'inputType' => 'checkbox',
            'eval' => ['doNotCopy' => true],
            'sql' => "char(1) NOT NULL default ''",
        ],
        'visible' => [
            'exclude'  => true,
            'toggle' => true,
            #'reverseToggle' => true,
            'filter' => true,
            'inputType' => 'checkbox',
            'sql' => ['type' => 'boolean', 'default' => false]
        ],
    ],
];
