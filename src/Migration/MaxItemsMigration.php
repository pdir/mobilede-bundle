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

namespace Pdir\MobileDeBundle\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\IntegerType;

/**
 * Prepares tl_content.pdirVehicleFilterMaxItems for the change from a text to an
 * integer column: empty, NULL and non-numeric values (e.g. "10, 10") would make the
 * ALTER TABLE fail in strict SQL mode. The runtime always used the integer value.
 */
class MaxItemsMigration extends AbstractMigration
{
    private const INVALID = "pdirVehicleFilterMaxItems IS NULL OR pdirVehicleFilterMaxItems NOT REGEXP '^[0-9]+$'";

    public function __construct(private readonly Connection $connection)
    {
    }

    public function shouldRun(): bool
    {
        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tablesExist(['tl_content'])) {
            return false;
        }

        $column = null;

        foreach ($schemaManager->listTableColumns('tl_content') as $candidate) {
            if ('pdirvehiclefiltermaxitems' === strtolower($candidate->getName())) {
                $column = $candidate;
                break;
            }
        }

        // Already migrated (or the field does not exist yet)
        if (null === $column || $column->getType() instanceof IntegerType) {
            return false;
        }

        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM tl_content WHERE '.self::INVALID) > 0;
    }

    public function run(): MigrationResult
    {
        $rows = $this->connection->fetchAllKeyValue('SELECT id, pdirVehicleFilterMaxItems FROM tl_content WHERE '.self::INVALID);

        foreach ($rows as $id => $value) {
            // Same conversion as the runtime: "10, 10" → 10, "" / NULL → 0
            $this->connection->update('tl_content', ['pdirVehicleFilterMaxItems' => (string) max(0, (int) $value)], ['id' => (int) $id]);
        }

        return $this->createResult(true, sprintf('Converted %d values of tl_content.pdirVehicleFilterMaxItems to integers.', \count($rows)));
    }
}
