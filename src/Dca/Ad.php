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

namespace Pdir\MobileDeBundle\Dca;

use Contao\Database;
use Contao\DataContainer;
use Contao\StringUtil;

class Ad
{
    private $Database;

    public function __construct()
    {
        $this->Database = Database::getInstance();
    }

    /**
     * Auto-generate an alias if it has not been set yet.
     *
     * @throws \RuntimeException
     */
    public function generateAlias($varValue, DataContainer $dc)
    {
        $autoAlias = false;
        // Generate an alias if there is none
        if ('' === $varValue) {
            $autoAlias = true;
            $varValue = StringUtil::standardize(StringUtil::restoreBasicEntities($dc->activeRecord->name));
        }
        $objAlias = $this->Database->prepare('SELECT id FROM tl_vehicle WHERE (id=? OR alias=?)')
            ->execute($dc->id, $varValue)
        ;
        // Check whether the page alias exists
        if ($objAlias->numRows > 1) {
            if (!$autoAlias) {
                throw new \RuntimeException(sprintf($GLOBALS['TL_LANG']['ERR']['aliasExists'], $varValue));
            }
            $varValue .= '-'.$dc->id;
        }

        return $varValue;
    }

    /**
     * Generates a unique alias from the given name.
     */
    public function generateAliasByName($varValue)
    {
        $varValue = StringUtil::standardize(StringUtil::restoreBasicEntities($varValue));

        $objAlias = $this->Database->prepare('SELECT id FROM tl_vehicle WHERE alias=?')
            ->execute($varValue)
        ;
        // Check whether the page alias exists
        if ($objAlias->numRows > 0) {
            $varValue .= '-'.random_int(0, 1000000);
        }

        return $varValue;
    }

    /**
     * get vehicle category options by vehicle class.
     *
     * @param  $dc
     *
     * @return array
     */
    public function categoryOptionsCallback(DataContainer $dc)
    {
        if (!isset($dc->activeRecord->vehicle_class)) {
            return [];
        }

        return $GLOBALS['TL_LANG']['tl_vehicle']['vehicle_category_'.$dc->activeRecord->vehicle_class]['options'] ?? [];
    }

    /**
     * get vehicle features options by vehicle class.
     *
     * @param  $dc
     *
     * @return array
     */
    public function featuresOptionsCallback(DataContainer $dc)
    {
        if (!isset($dc->activeRecord->vehicle_class)) {
            return [];
        }

        return $GLOBALS['TL_LANG']['tl_vehicle']['features']['options'] ?? [];
    }
}
