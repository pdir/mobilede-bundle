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

class VehicleMigration extends AbstractMigration
{
    /**
     * @var Connection
     */
    private $connection;

    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    public function shouldRun(): bool
    {
        $schemaManager = $this->connection->createSchemaManager();

        // If the database table itself does not exist we should do nothing
        if (!$schemaManager->tablesExist(['tl_mobile_ad'])) {
            return false;
        }

        return true;
    }

    public function run(): MigrationResult
    {
        // Statement::execute() is not public anymore in Doctrine DBAL 4
        $this->connection->executeStatement('RENAME TABLE tl_mobile_ad TO tl_vehicle');
        $this->connection->executeStatement('ALTER TABLE tl_vehicle RENAME COLUMN ad_id TO vehicle_id');

        return new MigrationResult(
            true,
            'Table tl_mobile_ad renamed to tl_vehicle and column ad_id renamed to vehicle_id'
        );
    }
}
