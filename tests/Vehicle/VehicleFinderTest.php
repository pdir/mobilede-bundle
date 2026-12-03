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
namespace Pdir\MobileDeBundle\Tests\Vehicle;

use Contao\CoreBundle\InsertTag\InsertTagParser;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\AbstractSchemaManager;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\Types;
use Pdir\MobileDeBundle\Vehicle\VehicleFinder;
use Pdir\MobileDeBundle\Vehicle\VehicleListCriteria;
use Pdir\MobileDeBundle\Vehicle\VehicleRenderer;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class VehicleFinderTest extends TestCase
{
    public function testBuildsASafeListQuery(): void
    {
        [$sql, $params] = $this->createFinder()->buildListQuery(new VehicleListCriteria(
            ['name', 'unknown', 'specifics_fuel'],
            "specifics_fuel=&#039;DIESEL&#039;",
            'sync',
            [3, 5],
            'consumer_price_amount desc',
            10,
        ));

        $this->assertSame(
            "SELECT `name`, `specifics_fuel`, `id`, `alias`, `published`, `type`, `account` FROM tl_vehicle WHERE published='1' AND (specifics_fuel='DIESEL') AND type=? AND account IN (?, ?) ORDER BY `consumer_price_amount` DESC LIMIT 10",
            $sql,
        );
        $this->assertSame(['sync', 3, 5], $params);
    }

    public function testRejectsInvalidConditionsAndSortColumns(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        [$sql, $params] = $this->createFinder($logger)->buildListQuery(new VehicleListCriteria(
            ['*'],
            '1=1; DROP TABLE tl_vehicle',
            '',
            [],
            'SLEEP(5)',
        ));

        $this->assertSame("SELECT * FROM tl_vehicle WHERE published='1' AND (1=0)", $sql);
        $this->assertSame([], $params);
    }

    public function testMapsTemplatesBetweenRenderers(): void
    {
        $this->assertSame('content_element/vehicle_reader/redesign', VehicleRenderer::toTwigTemplate('ce_mobilede_reader_redesign', 'vehicle_reader'));
        $this->assertSame('', VehicleRenderer::toTwigTemplate('ce_mobilede_reader_custom', 'vehicle_reader'));
        $this->assertSame('content_element/vehicle_list/foo', VehicleRenderer::toTwigTemplate('content_element/vehicle_list/foo', 'vehicle_list'));
        $this->assertSame('ce_mobilede_list_redesign', VehicleRenderer::toLegacyTemplate('content_element/vehicle_list/redesign', 'ce_mobilede_list'));
        $this->assertSame('', VehicleRenderer::toLegacyTemplate('content_element/vehicle_list/foo', 'ce_mobilede_list'));
        $this->assertTrue(VehicleRenderer::isTwig(['pdirVehicleRenderer' => 'twig']));
        $this->assertFalse(VehicleRenderer::isTwig(['pdirVehicleRenderer' => 'legacy']));
    }

    private function createFinder(LoggerInterface|null $logger = null): VehicleFinder
    {
        $columns = array_map(
            static fn (string $name) => new Column($name, Type::getType(Types::STRING)),
            ['id', 'alias', 'published', 'type', 'account', 'name', 'specifics_fuel', 'consumer_price_amount'],
        );

        $schemaManager = $this->createMock(AbstractSchemaManager::class);
        $schemaManager->method('listTableColumns')->willReturn($columns);

        $connection = $this->createMock(Connection::class);
        $connection->method('createSchemaManager')->willReturn($schemaManager);
        // quoteSingleIdentifier() exists since Doctrine DBAL 4.3 (Contao 5.3 may use DBAL 3)
        /** @var string $quoteMethod */
        $quoteMethod = method_exists(Connection::class, 'quoteSingleIdentifier') ? 'quoteSingleIdentifier' : 'quoteIdentifier';
        $connection->method($quoteMethod)->willReturnCallback(static fn (string $id) => '`'.$id.'`');

        $parser = $this->createMock(InsertTagParser::class);
        $parser->method('replaceInline')->willReturnArgument(0);

        return new VehicleFinder($connection, $parser, $logger);
    }
}
