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

/**
 * Builds the filter options of the vehicle list from the formatted list items.
 */
class VehicleFilterBuilder
{
    /**
     * Facets that are shown as select menus in this order.
     */
    public const SELECT_FACETS = ['make', 'model', 'category', 'fuel', 'gearbox', 'usage'];

    /**
     * Facets that are shown as checkboxes.
     */
    public const CHECKBOX_FACETS = ['color'];

    public const RANGES = ['price', 'power', 'mileage'];

    public function __construct(private readonly VehicleFormatter $formatter)
    {
    }

    /**
     * @param array<array<string, mixed>> $items formatted list items
     *
     * @return array{selects: array<string, mixed>, checkboxes: array<string, mixed>, ranges: array<string, array{min: int, max: int}>}
     */
    public function build(array $items): array
    {
        $facets = [];
        $ranges = [];

        foreach ($items as $item) {
            foreach ($item['facets'] ?? [] as $facet => $value) {
                if (!isset($facets[$facet][$value])) {
                    $facets[$facet][$value] = [
                        'value' => $value,
                        'label' => $this->formatter->getFacetLabel($facet, $value),
                        'count' => 0,
                    ];
                }

                ++$facets[$facet][$value]['count'];
            }

            foreach (self::RANGES as $range) {
                $value = $item['sort'][$range] ?? null;

                if (null === $value || $value <= 0) {
                    continue;
                }

                $ranges[$range]['min'] = (int) floor(min($ranges[$range]['min'] ?? $value, $value));
                $ranges[$range]['max'] = (int) ceil(max($ranges[$range]['max'] ?? $value, $value));
            }
        }

        $filters = ['selects' => [], 'checkboxes' => [], 'ranges' => []];

        foreach (self::SELECT_FACETS as $facet) {
            if (!empty($facets[$facet])) {
                $filters['selects'][$facet] = $this->sortOptions($facets[$facet]);
            }
        }

        foreach (self::CHECKBOX_FACETS as $facet) {
            if (!empty($facets[$facet])) {
                $filters['checkboxes'][$facet] = $this->sortOptions($facets[$facet]);
            }
        }

        foreach (self::RANGES as $range) {
            // A range is only useful if the values differ
            if (isset($ranges[$range]) && $ranges[$range]['min'] < $ranges[$range]['max']) {
                $filters['ranges'][$range] = $ranges[$range];
            }
        }

        return $filters;
    }

    /**
     * @param array<string, array{value: string, label: string, count: int}> $options
     *
     * @return list<array{value: string, label: string, count: int}>
     */
    private function sortOptions(array $options): array
    {
        uasort($options, static fn ($a, $b) => strnatcasecmp($a['label'], $b['label']));

        return array_values($options);
    }
}
