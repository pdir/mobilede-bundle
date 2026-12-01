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

use Contao\CoreBundle\File\Metadata;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Image\Studio\Figure;
use Contao\CoreBundle\Image\Studio\Studio;
use Contao\FilesModel;
use Contao\StringUtil;

/**
 * Creates figures for local vehicle images (manual vehicles, SysCara and locally
 * stored mobile.de images).
 */
class VehicleImageFactory
{
    public function __construct(
        private readonly Studio $studio,
        private readonly ContaoFramework $framework,
    ) {
    }

    /**
     * @param array<string, mixed>  $row
     * @param int|string|array|null $size
     *
     * @return list<Figure>
     */
    public function createFigures(array $row, mixed $size, bool $lightbox = false, int $limit = 0): array
    {
        $figures = [];

        foreach ($this->getUuids($row['images'] ?? null) as $uuid) {
            $figure = $this->createFigure($uuid, (string) ($row['name'] ?? ''), $size, $lightbox, (string) ($row['alias'] ?? 'vehicle'));

            if (null !== $figure) {
                $figures[] = $figure;
            }

            if ($limit > 0 && \count($figures) >= $limit) {
                break;
            }
        }

        return $figures;
    }

    /**
     * Returns the ground plan of a SysCara vehicle.
     *
     * @param array<string, mixed>  $row
     * @param int|string|array|null $size
     */
    public function createGroundPlan(array $row, mixed $size, bool $lightbox = false): Figure|null
    {
        $uuid = $this->getUuids($row['syscara_images_layout'] ?? null)[0] ?? null;

        return null !== $uuid ? $this->createFigure($uuid, (string) ($row['name'] ?? ''), $size, $lightbox, null) : null;
    }

    /**
     * @param int|string|array|null $size
     */
    private function createFigure(string $uuid, string $alt, mixed $size, bool $lightbox, string|null $lightboxGroup): Figure|null
    {
        $this->framework->initialize();

        $file = $this->framework->getAdapter(FilesModel::class)->findByUuid($uuid);

        if (null === $file) {
            return null;
        }

        $builder = $this->studio
            ->createFigureBuilder()
            ->from($file->path)
            ->setSize($size)
            ->setOverwriteMetadata(new Metadata([Metadata::VALUE_ALT => $alt]))
            ->enableLightbox($lightbox)
        ;

        if ($lightbox && null !== $lightboxGroup) {
            $builder->setLightboxGroupIdentifier('vehicle-'.$lightboxGroup);
        }

        return $builder->buildIfResourceExists();
    }

    /**
     * @return list<string>
     */
    private function getUuids(mixed $value): array
    {
        if (empty($value)) {
            return [];
        }

        return array_values(array_filter(
            StringUtil::deserialize($value, true),
            static fn ($uuid) => \is_string($uuid) && '' !== $uuid,
        ));
    }
}
