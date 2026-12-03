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

namespace Pdir\MobileDeBundle\Import;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Importer of an interface (mobile.de, Syscara, …) for the manual import in the
 * back end ("Import starten" in the vehicle manager).
 *
 * The import bundles implement this interface; the services are tagged automatically
 * (autoconfigure) and run one after the other by VehicleImportController.
 * Each importer must only change the vehicles of its own type (sync, sysc, …).
 */
#[AutoconfigureTag(self::TAG)]
interface VehicleImporterInterface
{
    public const TAG = 'pdir_mobilede.vehicle_importer';

    /**
     * Name of the interface in the back end messages, e.g. "mobile.de".
     */
    public function getLabel(): string;

    /**
     * Imports the vehicles of all visible accounts of this interface.
     *
     * Expected errors (API, account) are returned in the result and must not be
     * thrown, so the other importers still run.
     */
    public function importManually(): VehicleImportResult;
}
