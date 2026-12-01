<?php

declare(strict_types=1);

/*
 * mobile.de bundle for Contao Open Source CMS
 *
 * Copyright (c) 2026 pdir / digital agentur // pdir GmbH
 *
 * @package    mobilede-bundle
 * @link       https://pdir.de/mobilede.html
 * @license    proprietary / pdir license - All-rights-reserved - commercial extension
 * @author     Mathias Arzberger <support@pdir.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Pdir\MobileDeBundle\Model;

use Contao\Model;
use Contao\StringUtil;
use Contao\System;

class VehicleModel extends Model
{
    protected static $strTable = 'tl_vehicle';

    /**
     * Generates a unique alias from the given name.
     *
     * The record with the ID $excludeId (usually the record itself) is ignored,
     * so the alias of an existing record does not change if the name is unchanged.
     */
    public function generateAliasByName(mixed $varValue, int $excludeId = 0): string
    {
        $connection = System::getContainer()->get('database_connection');
        $alias = StringUtil::standardize(StringUtil::restoreBasicEntities((string) $varValue));

        if ('' === $alias) {
            $alias = 'vehicle';
        }

        $candidate = $alias;
        $i = 1;

        while (false !== $connection->fetchOne('SELECT id FROM tl_vehicle WHERE alias=? AND id!=?', [$candidate, $excludeId])) {
            $candidate = $alias.'-'.++$i;
        }

        return $candidate;
    }
}
