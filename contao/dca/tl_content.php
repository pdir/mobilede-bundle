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

use Contao\System;

$strTable = 'tl_content';

/*
 * Add palette to tl_content.
 */

// The fields of the renderer are adjusted in DataContainerListener::adjustRendererPalettes()
$GLOBALS['TL_DCA'][$strTable]['palettes']['mobileDeList'] = '{type_legend},type,headline;{md_settings_legend},pdirVehicleFilterByAccount,pdir_md_readerPage,pdir_md_listingPage,pdir_md_show_gross_price,pdir_md_show_net_price,size,pdirVehicleEagerImages;{md_filters_legend},pdirVehicleFilterFields,pdirVehicleFilterWhere,pdirVehicleFilterMaxItems,pdirVehicleFilterPerPage,pdirVehicleFilterSort,pdir_md_hideFilters,pdir_open_filter,pdir_md_combine_filter,pdir_md_list_shuffle,pdir_md_priceSlider,pdir_md_powerSlider,pdir_md_mileageSlider,pdir_md_only_filter;{md_template_legend},pdirVehicleRenderer,customTpl,pdir_md_listTemplate,pdir_md_itemTemplate,pdir_md_removeModuleCss,pdir_md_removeModuleJs;{md_debug_legend},pdir_md_enableDebugMode;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop;';
$GLOBALS['TL_DCA'][$strTable]['palettes']['mobileDeReader'] = '{type_legend},type,headline;{md_settings_legend},pdirVehicleFilterByAccount,pdirVehicleReaderForm;{source_legend},size,fullsize;{md_template_legend},pdirVehicleRenderer,customTpl,pdir_md_removeModuleCss,pdir_md_removeModuleJs;{md_debug_legend},pdir_md_enableDebugMode;{expert_legend:hide},cssID;{invisible_legend:hide},invisible,start,stop;';

/*
 * Add fields to tl_content
 */
// New elements use Twig, existing elements keep the legacy templates (sql default)
$GLOBALS['TL_DCA'][$strTable]['fields']['pdirVehicleRenderer'] = [
    'exclude' => true,
    'inputType' => 'select',
    'options' => ['twig', 'legacy'],
    'reference' => &$GLOBALS['TL_LANG'][$strTable]['pdirVehicleRendererOptions'],
    'default' => 'twig',
    'eval' => ['submitOnChange' => true, 'tl_class' => 'w50'],
    'sql' => "varchar(8) NOT NULL default 'legacy'",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_readerPage'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_readerPage'],
    'exclude' => true,
    'inputType' => 'pageTree',
    'reference' => &$GLOBALS['TL_LANG']['tl_module'],
    'eval' => [
        'includeBlankOption' => true,
        'mandatory' => true,
        'tl_class' => 'w50',
        'fieldType' => 'radio',
    ],
    'sql' => "int(10) unsigned NOT NULL default '0'",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_listingPage'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_listingPage'],
    'exclude' => true,
    'inputType' => 'pageTree',
    'reference' => &$GLOBALS['TL_LANG']['tl_module'],
    'eval' => [
        'includeBlankOption' => true,
        'tl_class' => 'w50',
        'fieldType' => 'radio',
    ],
    'sql' => "int(10) unsigned NOT NULL default '0'",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_listTemplate'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_listTemplate'],
    'exclude' => true,
    'inputType' => 'select',
    'reference' => &$GLOBALS['TL_LANG']['tl_module'],
    'eval' => [
        'includeBlankOption' => true,
        'tl_class' => 'w50 clr',
    ],
    'sql' => "varchar(64) NOT NULL default ''",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_itemTemplate'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_itemTemplate'],
    'exclude' => true,
    'inputType' => 'select',
    'reference' => &$GLOBALS['TL_LANG']['tl_module'],
    'eval' => [
        'includeBlankOption' => true,
        'tl_class' => 'w50',
    ],
    'sql' => "varchar(64) NOT NULL default ''",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_hideFilters'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_hideFilters'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50',
    ],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_list_shuffle'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_list_shuffle'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50',
    ],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_removeModuleJs'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_removeModuleJs'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50 m12',
    ],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_removeModuleCss'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_removeModuleCss'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50 m12',
    ],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_enableDebugMode'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_enableDebugMode'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50 m12',
    ],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_priceSlider'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_priceSlider'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50',
    ],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_powerSlider'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_powerSlider'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50',
    ],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_mileageSlider'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_mileageSlider'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50',
    ],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_only_filter'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_only_filter'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50',
    ],
    'sql' => "char(1) NOT NULL default '0'",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_open_filter'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_open_filter'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50',
    ],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_combine_filter'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_combine_filter'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50',
    ],
    'sql' => "char(1) NOT NULL default '1'",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_show_net_price'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_show_net_price'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50',
    ],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdir_md_show_gross_price'] = [
    'label' => &$GLOBALS['TL_LANG'][$strTable]['pdir_md_show_gross_price'],
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => [
        'tl_class' => 'w50 clr',
    ],
    'sql' => "char(1) NOT NULL default '1'",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdirVehicleFilterByAccount'] = [
    'inputType' => 'select',
    'sorting' => true,
    'foreignKey' => 'tl_vehicle_account.description',
    'eval' => [
        'tl_class' => 'w50',
    ],
    'sql' => 'int(10) unsigned',
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdirVehicleFilterFields'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['mandatory' => true, 'decodeEntities' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
    'sql' => [
        'type' => 'text',
        'notnull' => false,
    ],
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdirVehicleFilterWhere'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['preserveTags' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
    'sql' => [
        'type' => 'text',
        'notnull' => false,
    ],
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdirVehicleFilterSort'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['decodeEntities' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
    'sql' => [
        'type' => 'text',
        'notnull' => false,
    ],
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdirVehicleFilterMaxItems'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['rgxp' => 'natural', 'maxlength' => 10, 'tl_class' => 'w50'],
    'sql' => "int(10) unsigned NOT NULL default 0",
];

// The first images of the list are loaded immediately (above the fold, Largest Contentful Paint)
$GLOBALS['TL_DCA'][$strTable]['fields']['pdirVehicleEagerImages'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['rgxp' => 'natural', 'maxlength' => 2, 'tl_class' => 'w50'],
    'sql' => "smallint(5) unsigned NOT NULL default 0",
];

// The vehicles are paginated in the browser together with the filters (vehicle-list.js, vehicle_module.js)
$GLOBALS['TL_DCA'][$strTable]['fields']['pdirVehicleFilterPerPage'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['rgxp' => 'natural', 'maxlength' => 5, 'tl_class' => 'w50'],
    'sql' => "smallint(5) unsigned NOT NULL default 0",
];

$GLOBALS['TL_DCA'][$strTable]['fields']['pdirVehicleReaderForm'] = [
    'inputType' => 'select',
    'foreignKey' => 'tl_form.title',
    'eval' => ['includeBlankOption' => true, 'chosen' => true, 'submitOnChange' => true, 'tl_class' => 'w50'],
    'sql' => "int(10) unsigned NOT NULL default 0",
    'relation' => ['type' => 'hasOne', 'load' => 'lazy']
];
