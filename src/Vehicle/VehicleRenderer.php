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

/**
 * The renderer of a vehicle content element.
 *
 * Existing elements keep the legacy PHP templates (no visual change in a minor
 * version), new elements use Twig. The legacy renderer will be removed in version 4.
 */
final class VehicleRenderer
{
    public const FIELD = 'pdirVehicleRenderer';

    public const TWIG = 'twig';

    /**
     * @deprecated since 3.11, will be removed in version 4
     */
    public const LEGACY = 'legacy';

    public static function isTwig(ContentModel|array $model): bool
    {
        $value = \is_array($model) ? ($model[self::FIELD] ?? null) : $model->{self::FIELD};

        return self::TWIG === $value;
    }

    /**
     * Maps a legacy template name (e.g. "ce_mobilede_reader_redesign") to the Twig
     * variant (e.g. "content_element/vehicle_reader/redesign").
     */
    public static function toTwigTemplate(string $template, string $element): string
    {
        if ('' === $template || str_contains($template, '/')) {
            return $template;
        }

        $base = 'content_element/'.$element;

        return str_ends_with($template, '_redesign') ? $base.'/redesign' : '';
    }

    /**
     * Maps a Twig variant (e.g. "content_element/vehicle_reader/redesign") to the
     * legacy template (e.g. "ce_mobilede_reader_redesign").
     */
    public static function toLegacyTemplate(string $template, string $prefix): string
    {
        if (!str_contains($template, '/')) {
            return $template;
        }

        return str_ends_with($template, '/redesign') ? $prefix.'_redesign' : '';
    }
}
