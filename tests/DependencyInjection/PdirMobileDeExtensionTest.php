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

namespace Pdir\MobileDeBundle\Tests\DependencyInjection;

use Pdir\MobileDeBundle\DependencyInjection\PdirMobileDeExtension;
use Pdir\MobileDeBundle\Import\VehicleImporterInterface;
use Pdir\MobileDeBundle\Import\VehicleImportResult;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

class PdirMobileDeExtensionTest extends TestCase
{
    public function testTagsImportersOfOtherBundles(): void
    {
        $container = new ContainerBuilder();
        (new PdirMobileDeExtension())->load([], $container);

        // An importer of an import bundle, registered without resource loading
        $definition = (new Definition(TestVehicleImporter::class))->setAutoconfigured(true);
        $container->setDefinition('test.importer', $definition);

        $instanceof = $container->getAutoconfiguredInstanceof();

        $this->assertArrayHasKey(VehicleImporterInterface::class, $instanceof);
        $this->assertArrayHasKey(VehicleImporterInterface::TAG, $instanceof[VehicleImporterInterface::class]->getTags());
    }
}

final class TestVehicleImporter implements VehicleImporterInterface
{
    public function getLabel(): string
    {
        return 'Test';
    }

    public function importManually(): VehicleImportResult
    {
        return new VehicleImportResult(1);
    }
}
