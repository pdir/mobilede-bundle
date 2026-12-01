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

namespace Pdir\MobileDeBundle\Vehicle;

use Contao\ContentModel;
use Contao\StringUtil;

/**
 * Settings of a vehicle list content element.
 */
final class VehicleListCriteria
{
    /**
     * @param array<string> $fields   columns to load (empty or "*" = all columns)
     * @param array<int>    $accounts accounts to show (empty = all accounts)
     */
    public function __construct(
        public readonly array $fields = [],
        public readonly string $where = '',
        public readonly string $type = '',
        public readonly array $accounts = [],
        public readonly string $sort = '',
        public readonly int $limit = 0,
        public readonly int|string $elementId = 0,
    ) {
    }

    public static function fromContentModel(ContentModel $model): self
    {
        $account = (int) $model->pdirVehicleFilterByAccount;

        return new self(
            StringUtil::trimsplit(',', (string) $model->pdirVehicleFilterFields),
            (string) $model->pdirVehicleFilterWhere,
            (string) $model->pdirVehicleFilterByType,
            $account > 0 ? [$account] : [],
            (string) $model->pdirVehicleFilterSort,
            max(0, (int) $model->pdirVehicleFilterMaxItems),
            (int) $model->id,
        );
    }
}
