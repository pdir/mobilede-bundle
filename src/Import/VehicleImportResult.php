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

/**
 * Result of a manual import (see VehicleImporterInterface).
 */
final class VehicleImportResult
{
    /**
     * @param int          $vehicles number of imported or updated vehicles
     * @param list<string> $errors   errors for the back end message (plain text)
     * @param bool         $skipped  true if the import was skipped, e.g. because another import is running
     */
    public function __construct(
        public readonly int $vehicles = 0,
        public readonly array $errors = [],
        public readonly bool $skipped = false,
    ) {
    }
}
