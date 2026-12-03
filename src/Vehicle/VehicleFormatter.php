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

use Contao\StringUtil;
use Pdir\MobileDeBundle\Util\VehicleDataEncoder;

/**
 * Converts a raw tl_vehicle row into the data of the Twig templates.
 *
 * The returned strings are NOT HTML encoded, because Twig encodes the output on its
 * own. Insert tags are always encoded, so imported data cannot execute insert tags.
 * Only the keys "description" and "footnotes" contain HTML; the description is
 * sanitized, the footnotes come from the language files.
 */
class VehicleFormatter
{
    private const TABLE = 'tl_vehicle';

    private const BRACE_OPEN = "{\u{200B}{";

    private const BRACE_CLOSE = "}\u{200B}}";

    private const DATE_FIELDS = [
        'specifics_exhaust_inspection',
        'specifics_general_inspection',
        'specifics_construction_date',
        'specifics_first_registration',
        'specifics_delivery_date',
        'specifics_first_models_production_date',
    ];

    private const FACETS = [
        'make' => 'vehicle_make',
        'model' => 'vehicle_model',
        'category' => 'vehicle_category',
        'class' => 'vehicle_class',
        'fuel' => 'specifics_fuel',
        'gearbox' => 'specifics_gearbox',
        'usage' => 'specifics_usage_type',
        'condition' => 'specifics_condition',
        'color' => 'specifics_exterior_color',
        'seats' => 'specifics_num_seats',
        'typeof' => 'syscara_typeof',
    ];

    /**
     * Returns the data of a vehicle in the list.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public function formatListItem(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'alias' => (string) ($row['alias'] ?? ''),
            'name' => $this->text($row['name'] ?? ''),
            'type' => (string) ($row['type'] ?? ''),
            'account' => (int) ($row['account'] ?? 0),
            'price' => $this->formatPrice($row),
            'facts' => $this->formatFacts($row),
            'environment' => $this->formatEnvironment($row),
            'images' => $this->getApiImages($row),
            'facets' => $this->getFacets($row),
            'sort' => [
                'price' => $this->number($row['consumer_price_amount'] ?? null) ?? 0,
                'power' => $this->number($row['specifics_power'] ?? null) ?? 0,
                'mileage' => $this->number($row['specifics_mileage'] ?? null) ?? 0,
            ],
            // Insert tag encoded raw data for custom templates
            'data' => $this->encodeRow($row),
        ];
    }

    /**
     * Returns the data of a vehicle on the detail page.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public function formatDetail(array $row): array
    {
        $item = $this->formatListItem($row);

        return [
            ...$item,
            'description' => $this->formatDescription($row),
            'features' => $this->formatFeatures($row),
            'specifics' => $this->formatSpecifics($row),
            'seller' => $this->formatSeller($row),
            'inventoryKey' => $this->text($row['sellerInventoryKey'] ?? ''),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public function formatPrice(array $row): array
    {
        $amount = $this->number($row['consumer_price_amount'] ?? null);
        $currency = $this->text($row['price_currency'] ?? '') ?: 'EUR';

        $price = [
            'amount' => $amount,
            'currency' => $currency,
            'gross' => null !== $amount ? $this->formatNumber($amount, 2).' '.$currency : '',
            'grossLabel' => '',
            'net' => '',
            'netLabel' => '',
            'pseudo' => '',
        ];

        $pseudo = $this->number($row['pseudo_price'] ?? null);

        if ($pseudo > 0) {
            $price['pseudo'] = $this->formatNumber($pseudo, 2).' '.$currency;
        }

        $vatRate = $this->number($row['price_vat_rate'] ?? null);

        // VAT rates are stored as 19 or 0.19
        if (null !== $vatRate && null !== $amount) {
            $percent = $vatRate > 1 ? $vatRate : $vatRate * 100;
            $vatLabel = $this->formatNumber($percent, 0).' %';

            $price['grossLabel'] = \sprintf($this->lang('gross_price_label', 'inkl. %s MwSt.'), $vatLabel);
            $price['netLabel'] = \sprintf($this->lang('net_price_label', 'zzgl. %s MwSt.'), $vatLabel);
            $price['net'] = $this->formatNumber($amount / (1 + $percent / 100), 2).' '.$currency;
        }

        return $price;
    }

    /**
     * The most important facts of a vehicle (list and detail header).
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, array{label: string, value: string}>
     */
    public function formatFacts(array $row): array
    {
        $facts = [];
        $power = $this->number($row['specifics_power'] ?? null);

        if ($power > 0) {
            $facts['power'] = $this->fact('power', $this->formatNumber($power, 0).' kW ('.$this->formatNumber($power * 1.35962, 0).' PS)');
        }

        $mileage = $this->number($row['specifics_mileage'] ?? null);

        if (null !== $mileage) {
            $facts['mileage'] = $this->fact('mileage', $this->formatNumber($mileage, 0).' km');
        }

        if (!empty($row['specifics_first_registration'])) {
            $facts['firstRegistration'] = $this->fact('first-registration', $this->formatDate($row['specifics_first_registration']));
        }

        $options = [
            'fuel' => ['specifics_fuel', 'fuel-type'],
            'gearbox' => ['specifics_gearbox', 'transmission'],
            'condition' => ['specifics_condition', 'condition-type'],
            'usageType' => ['specifics_usage_type', 'usage-type'],
            'exteriorColor' => ['specifics_exterior_color', 'exterior-color'],
            'class' => ['vehicle_class', 'body-type'],
        ];

        foreach ($options as $key => [$field, $labelKey]) {
            if (!empty($row[$field])) {
                $facts[$key] = $this->fact($labelKey, $this->optionLabel($field, (string) $row[$field]), $field);
            }
        }

        if (!empty($row['vehicle_make'])) {
            $facts = ['make' => $this->fact('make', $this->text($row['vehicle_make']))] + $facts;
        }

        return $facts;
    }

    /**
     * Consumption and emission values according to the Pkw-EnVKV.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public function formatEnvironment(array $row): array
    {
        $hybrid = $this->isPluginHybrid($row);
        $combined = $this->lang($hybrid ? 'weighted-combined' : 'combined', 'komb.');
        $values = [];

        if ($class = $this->text($row['emission_fuel_consumption_energy_efficiency_class'] ?? '')) {
            $values['energyEfficiencyClass'] = ['label' => $this->fieldLabel('emission_fuel_consumption_energy_efficiency_class'), 'value' => $class, 'unit' => ''];
        }

        if (null !== ($co2 = $this->number($row['emission_fuel_consumption_co2_emission'] ?? null))) {
            $values['co2Emission'] = [
                'label' => $hybrid ? $this->lang('hybrid-emissions-combined-@co2') : $this->fieldLabel('emission_fuel_consumption_co2_emission'),
                'value' => $this->formatNumber($co2, 1, true),
                'unit' => 'g/km',
                'footnote' => 1,
            ];
        }

        if (!$hybrid && null !== ($power = $this->number($row['emission_fuel_consumption_combined_power_consumption'] ?? null))) {
            $values['powerConsumption'] = [
                'label' => $this->fieldLabel('emission_fuel_consumption_combined_power_consumption'),
                'value' => $this->formatNumber($power, 1),
                'unit' => 'kWh/100km',
                'footnote' => 1,
            ];
        }

        if ($petrolType = (string) ($row['emission_fuel_consumption_petrol_type'] ?? '')) {
            $values['petrolType'] = [
                'label' => $this->fieldLabel('emission_fuel_consumption_petrol_type'),
                'value' => $GLOBALS['TL_LANG'][self::TABLE]['emission_fuel_consumption_petrol_type_options'][$petrolType] ?? $this->text($petrolType),
                'unit' => '',
            ];
        }

        // The WLTP columns are NOT NULL default 0, so 0 means "no value"
        foreach (['wltp_electric_range' => 'km', 'wltp_consumption_fuel_combined_weighted' => 'l/100km', 'wltp_consumption_power_combined_weighted' => 'kWh/100km'] as $field => $unit) {
            if (($value = $this->number($row[$field] ?? null)) > 0) {
                $values[lcfirst(str_replace('_', '', ucwords($field, '_')))] = [
                    'label' => $this->fieldLabel($field),
                    'value' => $this->formatNumber($value, 1),
                    'unit' => $unit,
                    'footnote' => 1,
                ];
            }
        }

        $co2Class = $this->text($row['emission_co2_class'] ?? '');
        $co2ClassDischarged = $this->text($row['emission_co2_class_discharged'] ?? '');

        $environment = [
            'hybrid' => $hybrid,
            'combinedLabel' => $combined,
            'values' => $values,
            'fuelConsumption' => $this->formatConsumption($row, 'emission_fuel_consumption_', $hybrid ? 'hybrid-consumptions-fuel-consumption-@combined' : 'consumptions-fuel', 'l/100km'),
            'powerConsumption' => $this->formatConsumption($row, 'emission_power_consumption_', $hybrid ? 'hybrid-consumptions-power-consumption-@combined' : 'consumptions-power', 'kWh/100km'),
            'co2Class' => null,
            'costs' => [],
            'co2Costs' => [],
            'footnotes' => [],
        ];

        if ('' !== $co2Class) {
            $environment['co2Class'] = [
                'label' => $this->lang($hybrid ? 'hybrid-emissions-combined-@co2-class' : 'emissions-combined-co2Class'),
                'value' => strtoupper($co2Class),
                'mode' => $combined,
                'discharged' => '' !== $co2ClassDischarged ? strtoupper($co2ClassDischarged) : null,
                'dischargedLabel' => $this->fieldLabel('emission_co2_class_discharged'),
                'dischargedMode' => $this->lang('discharged-combined'),
            ];
        }

        $environment['costs'] = $this->formatCosts($row);
        $environment['co2Costs'] = $this->formatCo2Costs($row);

        if ([] !== $values || [] !== $environment['fuelConsumption']['items'] || [] !== $environment['powerConsumption']['items']) {
            $environment['footnotes'][1] = $this->lang('fuel_consumption_disclaimer');
        }

        // The footnotes contain HTML, so the imported values must be encoded here
        if ([] !== $environment['co2Costs']) {
            $environment['footnotes'][2] = \sprintf(
                $this->lang('co2costs_description', '%s %s'),
                VehicleDataEncoder::escape((string) ($row['cost_model_time_frame_from'] ?? '')),
                VehicleDataEncoder::escape((string) ($row['cost_model_time_frame_till'] ?? '')),
            );
        }

        $environment['footnotes'] = array_filter($environment['footnotes']);

        return $environment;
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<array{key: string, label: string}>
     */
    public function formatFeatures(array $row): array
    {
        $features = [];

        foreach (StringUtil::deserialize($row['features'] ?? null, true) as $feature) {
            if (!\is_scalar($feature) || '' === (string) $feature) {
                continue;
            }

            $features[] = [
                'key' => $this->text((string) $feature),
                'label' => $this->optionLabel('features', (string) $feature),
            ];
        }

        return $features;
    }

    /**
     * All specifics_* fields with a value.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, array{key: string, label: string, value: string}>
     */
    public function formatSpecifics(array $row): array
    {
        $specifics = [];

        foreach ($row as $field => $value) {
            if (!str_starts_with((string) $field, 'specifics_') || 'specifics_metallic' === $field || null === $value || '' === $value || '0' === $value) {
                continue;
            }

            $key = substr((string) $field, 10);

            if (\in_array($field, self::DATE_FIELDS, true)) {
                $formatted = $this->formatDate($value);
            } elseif ('specifics_mileage' === $field) {
                $formatted = $this->formatNumber((float) $value, 0).' km';
            } elseif ('specifics_power' === $field) {
                $formatted = $this->formatFacts($row)['power']['value'] ?? '';
            } else {
                $labels = [];

                foreach (StringUtil::deserialize($value, true) as $item) {
                    if (\is_scalar($item) && '' !== (string) $item) {
                        $labels[] = $this->optionLabel((string) $field, (string) $item);
                    }
                }

                $formatted = implode(', ', $labels);
            }

            if ('' === $formatted) {
                continue;
            }

            $specifics[$key] = [
                'key' => $key,
                'label' => $this->fieldLabel((string) $field),
                'value' => $formatted,
            ];
        }

        return $specifics;
    }

    /**
     * Returns the sanitized description (HTML) or an empty string.
     *
     * @param array<string, mixed> $row
     */
    public function formatDescription(array $row): string
    {
        $description = (string) ($row['htmlDescription'] ?? '') ?: (string) ($row['vehicle_free_text'] ?? '');

        return VehicleDataEncoder::formatRichText($description);
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>|null
     */
    public function formatSeller(array $row): array|null
    {
        if (empty($row['sellerInfo']) || !\is_string($row['sellerInfo'])) {
            return null;
        }

        $seller = json_decode($row['sellerInfo'], true);

        if (!\is_array($seller)) {
            return null;
        }

        $phones = [];

        foreach ((array) ($seller['phones'] ?? []) as $phone) {
            if (!\is_array($phone)) {
                continue;
            }

            $parts = array_map(
                static fn ($part) => preg_replace('/[^0-9]/', '', (string) $part),
                [$phone['internationalPrefix'] ?? '', $phone['nationalPrefix'] ?? '', $phone['number'] ?? ''],
            );

            if ('' === $parts[2]) {
                continue;
            }

            $phones[] = [
                'type' => $this->text((string) ($phone['type'] ?? '')),
                'display' => trim(('' !== $parts[0] ? '+'.$parts[0].' ' : '').$parts[1].' '.$parts[2]),
                'tel' => ('' !== $parts[0] ? '+'.$parts[0] : '').$parts[1].$parts[2],
            ];
        }

        $email = trim((string) ($seller['email'] ?? ''));
        $logo = $seller['dealerLogo'] ?? null;
        $since = !empty($seller['mobileSellerSince']) ? strtotime((string) $seller['mobileSellerSince']) : false;

        return [
            'companyName' => $this->text((string) ($seller['companyName'] ?? '')),
            'street' => $this->text((string) ($seller['address']['street'] ?? '')),
            'zipcode' => $this->text((string) ($seller['address']['zipcode'] ?? '')),
            'city' => $this->text((string) ($seller['address']['city'] ?? '')),
            'phones' => $phones,
            'email' => false !== filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '',
            'homepage' => $this->url($seller['homepage'] ?? null),
            'logo' => \is_array($logo) ? $this->url($logo['xl'] ?? $logo['l'] ?? reset($logo) ?: null) : $this->url($logo),
            'since' => false !== $since ? $since : null,
        ];
    }

    /**
     * Normalizes the images of the mobile.de API (both storage formats) to a list of
     * size => URL maps, e.g. [['s' => '…', 'l' => '…', 'xl' => '…']].
     *
     * @param array<string, mixed> $row
     *
     * @return array<array<string, string>>
     */
    public function getApiImages(array $row): array
    {
        if (empty($row['api_images'])) {
            return [];
        }

        $data = StringUtil::deserialize($row['api_images']);

        if (!\is_array($data)) {
            return [];
        }

        $images = [];

        // Format of the XML API: images.image[].representation[]{@size, @url}
        if (isset($data['images']['image'])) {
            $list = $data['images']['image'];

            // A single image is not wrapped in a list
            if (isset($list['representation'])) {
                $list = [$list];
            }

            foreach ((array) $list as $image) {
                $sizes = [];

                foreach ((array) ($image['representation'] ?? []) as $representation) {
                    if (\is_array($representation) && isset($representation['@size'])) {
                        $sizes[strtolower((string) $representation['@size'])] = $representation['@url'] ?? null;
                    }
                }

                $images[] = $sizes;
            }
        } else {
            // Format of the search API: [{s: …, m: …, l: …, xl: …}]
            foreach ($data as $image) {
                if (\is_array($image)) {
                    $images[] = array_change_key_case($image);
                }
            }
        }

        $result = [];

        foreach ($images as $sizes) {
            $sizes = array_filter(array_map(fn ($url) => \is_string($url) ? $this->url($url) : '', $sizes));

            // The XXL image is not part of the XML response
            if (!isset($sizes['xxl']) && isset($sizes['xl']) && str_contains($sizes['xl'], '$_27.JPG')) {
                $sizes['xxl'] = str_replace('$_27.JPG', '$_57.JPG', $sizes['xl']);
            }

            if ([] !== $sizes) {
                $result[] = $sizes;
            }
        }

        return $result;
    }

    /**
     * The values of the filters, e.g. ['make' => 'BMW', 'fuel' => 'DIESEL'].
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, string>
     */
    public function getFacets(array $row): array
    {
        $facets = [];

        foreach (self::FACETS as $facet => $field) {
            if (isset($row[$field]) && \is_scalar($row[$field]) && '' !== trim((string) $row[$field])) {
                $facets[$facet] = $this->text(trim((string) $row[$field]));
            }
        }

        return $facets;
    }

    /**
     * Returns the label of a facet value.
     */
    public function getFacetLabel(string $facet, string $value): string
    {
        $field = self::FACETS[$facet] ?? null;

        if (null === $field) {
            return $value;
        }

        return $this->optionLabel($field, $value);
    }

    /**
     * Formats a date (timestamp, "2019-05", "2019-05-01") as "05/2019".
     */
    public function formatDate(mixed $value): string
    {
        if (null === $value || '' === $value) {
            return $this->lang('field_keys.first-registration-no-value', '');
        }

        if (is_numeric($value)) {
            return date('m/Y', (int) $value);
        }

        if (\is_string($value) && str_contains($value, '-') && false !== ($time = strtotime(\strlen($value) <= 7 ? $value.'-01' : $value))) {
            return date('m/Y', $time);
        }

        return $this->text((string) $value);
    }

    public function formatNumber(float $value, int $decimals, bool $trimZeroDecimal = false): string
    {
        $formatted = number_format(
            $value,
            $decimals,
            $GLOBALS['TL_LANG']['MSC']['decimalSeparator'] ?? ',',
            $GLOBALS['TL_LANG']['MSC']['thousandsSeparator'] ?? '.',
        );

        if ($trimZeroDecimal && $decimals > 0) {
            $formatted = preg_replace('/[,.]0+$/', '', $formatted);
        }

        return $formatted;
    }

    /**
     * @param array<string, mixed> $row
     */
    public function isPluginHybrid(array $row): bool
    {
        if (!empty($row['hybrid_plugin'])) {
            return true;
        }

        return \in_array('HYBRID_PLUGIN', StringUtil::deserialize($row['features'] ?? null, true), true);
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{label: string, unit: string, items: array<array{label: string, value: string}>}
     */
    private function formatConsumption(array $row, string $prefix, string $labelKey, string $unit): array
    {
        $items = [];

        foreach (['inner' => 'city', 'outer' => 'suburban', 'rural' => 'rural', 'highway' => 'highway', 'combined' => 'combined'] as $suffix => $key) {
            if (null !== ($value = $this->number($row[$prefix.$suffix] ?? null))) {
                $items[] = [
                    'label' => $this->lang('consumptions-short-'.$key, $key),
                    'value' => $this->formatNumber($value, 1),
                ];
            }
        }

        return ['label' => $this->lang($labelKey), 'unit' => $unit, 'items' => $items];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, array{label: string, value: string}>
     */
    private function formatCosts(array $row): array
    {
        $year = $this->lang('year', 'Jahr');
        $costs = [];

        if (null !== ($value = $this->number($row['cost_model_consumption_costs'] ?? null))) {
            $costs['consumption'] = ['label' => $this->fieldLabel('cost_model_consumption_costs'), 'value' => $this->formatNumber($value, 0).' €/'.$year];
        }

        $average = !empty($row['cost_model_consumption_price_year'])
            ? ' ('.$this->lang('annual-average').' '.$this->text((string) $row['cost_model_consumption_price_year']).')'
            : '';

        if (null !== ($value = $this->number($row['cost_model_fuel_price'] ?? null))) {
            $costs['fuelPrice'] = ['label' => $this->fieldLabel('cost_model_fuel_price'), 'value' => $this->formatNumber($value, 2).' €/l'.$average];
        }

        if (null !== ($value = $this->number($row['cost_model_power_price'] ?? null))) {
            $costs['powerPrice'] = ['label' => $this->fieldLabel('cost_model_power_price'), 'value' => $this->formatNumber($value, 2).' €/kWh'.$average];
        }

        if (null !== ($value = $this->number($row['cost_model_tax'] ?? null))) {
            $costs['tax'] = ['label' => $this->fieldLabel('cost_model_tax'), 'value' => $this->formatNumber($value, 0).' €/'.$year];
        }

        return $costs;
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, array{label: string, value: string}>
     */
    private function formatCo2Costs(array $row): array
    {
        $costs = [];

        foreach (['low', 'middle', 'high'] as $level) {
            $accumulated = $this->number($row['cost_model_co2costs_'.$level.'_accumulated'] ?? null);
            $basePrice = $this->number($row['cost_model_co2costs_'.$level.'_basePrice'] ?? null);

            if ($accumulated && $basePrice) {
                $costs[$level] = [
                    'label' => \sprintf($this->lang('co2costs_'.$level.'_basePrice', '%s'), $this->formatNumber($basePrice, 0)),
                    'value' => $this->formatNumber($accumulated, 0).' €',
                ];
            }
        }

        return $costs;
    }

    /**
     * @return array{label: string, value: string}
     */
    private function fact(string $labelKey, string $value, string|null $field = null): array
    {
        $label = $this->lang('field_keys.'.$labelKey, '');

        if ('' === $label && null !== $field) {
            $label = $this->fieldLabel($field);
        }

        return ['label' => $label, 'value' => $value];
    }

    private function optionLabel(string $field, string $value): string
    {
        $options = $GLOBALS['TL_LANG'][self::TABLE][$field]['options'] ?? [];

        return \is_array($options) && isset($options[$value]) && \is_string($options[$value])
            ? $options[$value]
            : ($options[strtoupper($value)] ?? $this->text($value));
    }

    private function fieldLabel(string $field): string
    {
        $label = $GLOBALS['TL_LANG'][self::TABLE][$field] ?? null;

        if (\is_array($label)) {
            $label = $label[0] ?? null;
        }

        return \is_string($label) ? $label : $field;
    }

    /**
     * Returns a label of $GLOBALS['TL_LANG']['pdirMobileDe'] (dots separate sub keys).
     */
    private function lang(string $key, string|null $default = null): string
    {
        $value = $GLOBALS['TL_LANG']['pdirMobileDe'] ?? [];

        foreach (explode('.', $key) as $part) {
            $value = \is_array($value) ? ($value[$part] ?? null) : null;
        }

        return \is_string($value) ? $value : ($default ?? $key);
    }

    private function number(mixed $value): float|null
    {
        if (null === $value || '' === $value || \is_array($value)) {
            return null;
        }

        $value = str_replace(',', '.', trim((string) $value));

        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * Imported data is plain text and encoded by Twig. Insert tags are neutralized
     * with a zero width space, because an entity (&#123;) would be encoded again by
     * Twig if the value contains quotes or angle brackets.
     */
    public static function neutralizeInsertTags(string $value): string
    {
        return str_replace(['{{', '}}'], [self::BRACE_OPEN, self::BRACE_CLOSE], $value);
    }

    private function text(mixed $value): string
    {
        return self::neutralizeInsertTags(trim((string) $value));
    }

    private function url(mixed $url): string
    {
        if (!\is_string($url) || '' === trim($url)) {
            return '';
        }

        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        // Images of the mobile.de API are sometimes delivered with http
        if (str_starts_with($url, 'http://')) {
            $url = 'https://'.substr($url, 7);
        }

        // URLs with insert tags or whitespace are not valid
        return preg_match('#^https://[^\s{}<>"\']+$#i', $url) ? $url : '';
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function encodeRow(array $row): array
    {
        foreach ($row as $key => $value) {
            if (\is_string($value)) {
                $row[$key] = self::neutralizeInsertTags($value);
            }
        }

        return $row;
    }
}
