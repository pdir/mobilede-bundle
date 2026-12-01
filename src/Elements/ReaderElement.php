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

namespace Pdir\MobileDeBundle\Elements;

use Contao\BackendTemplate;
use Contao\Config;
use Contao\ContentElement;
use Contao\CoreBundle\Exception\PageNotFoundException;
use Contao\CoreBundle\Routing\ResponseContext\HtmlHeadBag\HtmlHeadBag;
use Contao\CoreBundle\File\Metadata;
use Contao\Environment;
use Contao\File;
use Contao\FilesModel;
use Contao\Image;
use Contao\Input;
use Contao\StringUtil;
use Contao\System;
use Pdir\MobileDeBundle\Module\MobileDeSetup;
use Pdir\MobileDeBundle\Util\VehicleDataEncoder;
use Symfony\Component\HttpFoundation\Request;

/**
 * @deprecated since 3.11, will be removed in version 4; use the Twig renderer
 *             (Pdir\MobileDeBundle\Controller\ContentElement\VehicleReaderController)
 */
class ReaderElement extends ContentElement
{
    /**
     * Template.
     *
     * @var string
     */
    protected $strTemplate = 'ce_mobilede_reader';
    protected $strTable = 'tl_vehicle';

    protected $ad = [];

    /**
     * Unencoded database row, only used for the page metadata.
     *
     * @var array<string, mixed>
     */
    private array $rawAd = [];

    /**
     * Display a wildcard in the back end.
     *
     * @return string
     */
    public function generate()
    {
        if (System::getContainer()->get('contao.routing.scope_matcher')->isBackendRequest(System::getContainer()->get('request_stack')->getCurrentRequest() ?? Request::create(''))) {
            $objTemplate = new BackendTemplate('be_wildcard');
            $objTemplate->wildcard = '### MobileDe READER ###';
            $objTemplate->title = $this->headline;
            $objTemplate->id = $this->id;
            $objTemplate->link = $this->name;
            $objTemplate->href = System::getContainer()->get('router')->generate('contao_backend').'?do=themes&amp;table=tl_module&amp;act=edit&amp;id='.$this->id;

            return $objTemplate->parse();
        }

        // load language file
        System::loadLanguageFile($this->strTable);

        // Set auto item
        if (!isset($_GET['ad']) && Config::get('useAutoItem') && isset($_GET['auto_item'])) {
            Input::setGet('ad', Input::get('auto_item'));
        }

        // get alias from auto item
        $strAlias = Input::get('ad');

        if (!\is_string($strAlias) || '' === $strAlias) {
            throw new PageNotFoundException('Page not found: '.Environment::get('uri'));
        }

        $strQuery = 'SELECT * FROM '.$this->strTable.' WHERE alias=?';

        // Unpublished vehicles are only visible in the front end preview
        if (!System::getContainer()->get('contao.security.token_checker')->isPreviewMode()) {
            $strQuery .= " AND published='1'";
        }

        $objAd = $this->Database->prepare($strQuery)->limit(1)->execute($strAlias);
        $row = $objAd->fetchAssoc();

        // Return if there are no ad / do not index or cache
        if (!\is_array($row) || \count($row) < 1) {
            throw new PageNotFoundException('Page not found: '.Environment::get('uri'));
        }

        $this->rawAd = $row;

        // Data is imported from external APIs and must be encoded before the output
        $this->ad = VehicleDataEncoder::encodeRow($row);

        return parent::generate();
    }

    /**
     * Generate module.
     */
    protected function compile(): void
    {
        $webDir = StringUtil::stripRootDir(System::getContainer()->getParameter('contao.web_dir'));
        $assetsDir = $webDir.'/bundles/pdirmobilede';

        if (!$this->pdir_md_removeModuleJs) {
            // not used yet $GLOBALS['TL_JAVASCRIPT']['md_js_1'] = '/bundles/pdirmobilede/js/mobilede_module.js|static';
        }

        if (!$this->pdir_md_removeModuleCss) {
            $GLOBALS['TL_CSS']['md_css_1'] = $assetsDir.'/vendor/fontello/css/fontello.css||static';
            $GLOBALS['TL_CSS']['md_css_2'] = $assetsDir.'/vendor/fontello/css/animation.css||static';
            $GLOBALS['TL_CSS']['md_css_3'] = $assetsDir.'/css/mobilede_module.css||static';
        }

        // features
        $featuresArr = StringUtil::deserialize($this->ad['features']);

        if ($featuresArr) {
            $newFeatures = [];

            foreach ($featuresArr as $feature) {
                if (!$feature) {
                    continue;
                }

                $newFeatures[] = [
                    'value' => $GLOBALS['TL_LANG'][$this->strTable]['features']['options'][$feature] ?? VehicleDataEncoder::escape((string) $feature),
                    'key' => VehicleDataEncoder::escape((string) $feature),
                ];

                if ('HYBRID_PLUGIN' === $feature) {
                    $this->ad['hybrid_plugin'] = true;
                }
            }
            $this->ad['features'] = $newFeatures;
        }

        // specifics
        $specificsArr = preg_filter('/^specifics_(.*)/', '$1', array_keys($this->ad));
        $newSpecifics = [];

        foreach ($specificsArr as $specific) {
            if (!$this->ad['specifics_'.$specific] || 'metallic' === $specific) {
                // Metallic is shown in the features list, not in the specs
                continue;
            }

            if ('exhaust_inspection' !== $specific && 'general_inspection' !== $specific && 'construction_date' !== $specific && 'first_registration' !== $specific && 'delivery_date' !== $specific && 'first_models_production_date' !== $specific && 'mileage' !== $specific) {
                $rawValue = StringUtil::deserialize($this->ad['specifics_'.$specific], true);
                $options  = $GLOBALS['TL_LANG'][$this->strTable]['specifics_'.$specific]['options'] ?? null;

                // Single and multiple values (deserialize() always returns an array here)
                $labels = [];

                foreach ($rawValue as $v) {
                    if (\is_scalar($v) && isset($options[$v])) {
                        $labels[] = $options[$v];
                    } else {
                        $labels[] = VehicleDataEncoder::escape(\is_scalar($v) ? (string) $v : '');
                    }
                }

                $value      = implode(', ', $labels);
                $plainValue = VehicleDataEncoder::escape(implode(', ', array_filter($rawValue, \is_scalar(...))));

                $newSpecifics[] = [
                    'key'        => $specific,
                    'label'      => $GLOBALS['TL_LANG'][$this->strTable]['specifics_'.$specific][0],
                    'value'      => $value,
                    'plainValue' => $plainValue,
                ];
            } elseif ('mileage' === $specific) {
                $newSpecifics[] = [
                    'key' => $specific,
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['specifics_'.$specific][0],
                    'value' => $this->ad['specifics_'.$specific] ? System::getFormattedNumber($this->ad['specifics_'.$specific], 0) : 0,
                    'plainValue' => $this->ad['specifics_'.$specific],
                ];
            } else {
                $newSpecifics[] = [
                    'key' => $specific,
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['specifics_'.$specific][0],
                    'value' => isset($GLOBALS['TL_LANG'][$this->strTable]['specifics_'.$specific]['options']) ? $GLOBALS['TL_LANG'][$this->strTable]['specifics_'.$specific]['options'][$this->ad['specifics_'.$specific]] : ListingElement::formatDate($this->ad['specifics_'.$specific]),
                    'plainValue' => $this->ad['specifics_'.$specific],
                ];
            }
        }
        $this->ad['specifics'] = $newSpecifics;

        if ($this->ad['specifics_general_inspection']) {
            $this->ad['specifics_general_inspection'] = ListingElement::formatDate($this->ad['specifics_general_inspection']);
        }

        if ($this->ad['specifics_exhaust_inspection']) {
            $this->ad['specifics_exhaust_inspection'] = ListingElement::formatDate($this->ad['specifics_exhaust_inspection']);
        }

        if ($this->ad['specifics_delivery_date']) {
            $this->ad['specifics_delivery_date'] = ListingElement::formatDate($this->ad['specifics_delivery_date']);
        }

        if ($this->ad['specifics_first_registration']) {
            $this->ad['specifics_first_registration'] = ListingElement::formatDate($this->ad['specifics_first_registration']);
        }

        if ($this->ad['specifics_construction_date']) {
            $this->ad['specifics_construction_date'] = ListingElement::formatDate($this->ad['specifics_construction_date']);
        }

        if ($this->ad['specifics_first_models_production_date']) {
            $this->ad['specifics_first_models_production_date'] = ListingElement::formatDate($this->ad['specifics_first_models_production_date']);
        }

        if ($this->ad['specifics_power']) {
            $this->ad['specifics_power'] = $this->ad['specifics_power'].' kW ('.System::getFormattedNumber($this->ad['specifics_power'] * 1.35962, 0).' PS)';
        }

        $emissions = [];
        $consumptions = [];

        if (!empty($this->ad['emissions']) && \is_string($this->ad['emissions'])) {
            $emissions = VehicleDataEncoder::encodeValue(json_decode($this->ad['emissions']));

            if (isset($emissions->combined->co2)) {
                $emissions->combined->co2 = System::getFormattedNumber($emissions->combined->co2, 1);
            }
        }

        if (!empty($this->ad['consumptions']) && \is_string($this->ad['consumptions'])) {
            $consumptions = VehicleDataEncoder::encodeValue(json_decode($this->ad['consumptions']));
        }

        $this->ad['emissions'] = $emissions;
        $this->ad['consumptions'] = $consumptions;

        // emission values
        $emissionValues = [];

        if ($this->ad['emission_fuel_consumption_energy_efficiency_class']) {
            $emissionValues[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_energy_efficiency_class'][0],
                'value' => $this->ad['emission_fuel_consumption_energy_efficiency_class']
            ];
        }

        if ($this->ad['emission_co2_class']) {
            $label = $GLOBALS['TL_LANG']['pdirMobileDe']['emissions-combined-co2Class'];

            if ($this->ad['hybrid_plugin']) {
                $label = $GLOBALS['TL_LANG']['pdirMobileDe']['hybrid-emissions-combined-@co2-class'];
            }

            $emissionValues['co2_class'] = [
                'label' => $label,
                'value' => $this->ad['emission_co2_class']
            ];
        }

        if ($this->ad['emission_co2_class_discharged']) {
            $emissionValues['co2_class_discharged'] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_co2_class_discharged'][0],
                'value' => $this->ad['emission_co2_class_discharged']
            ];
        }

        if ('' !== $this->ad['emission_fuel_consumption_co2_emission']) {
            $label = $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_co2_emission'][0];

            if ($this->ad['hybrid_plugin']) {
                $label = $GLOBALS['TL_LANG']['pdirMobileDe']['hybrid-emissions-combined-@co2'];
            }

            $emissionValues[] = [
                'label' => $label . '<sup>1</sup>',
                'value' => System::getFormattedNumber($this->ad['emission_fuel_consumption_co2_emission'],1) . ' g/km'
            ];
        }

        if ($this->ad['emission_fuel_consumption_combined_power_consumption'] && !$this->ad['hybrid_plugin']) {
            $emissionValues[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_combined_power_consumption'][0] . '<sup>1</sup>',
                'value' => System::getFormattedNumber($this->ad['emission_fuel_consumption_combined_power_consumption'],1) . ' kWh/100km'
            ];
        }

        if ($this->ad['emission_fuel_consumption_petrol_type']) {
            $emissionValues[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_petrol_type'][0],
                'value' => $this->ad['emission_fuel_consumption_petrol_type']
            ];
        }

        if ($this->ad['wltp_electric_range']) {
            $emissionValues[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_electric_range'][0] . '<sup>1</sup>',
                'value' => System::getFormattedNumber($this->ad['wltp_electric_range'],1) . ' km'
            ];
        }

        if ($this->ad['wltp_consumption_fuel_combined_weighted']) {
            $emissionValues[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_consumption_fuel_combined_weighted'][0] . '<sup>1</sup>',
                'value' => System::getFormattedNumber($this->ad['wltp_consumption_fuel_combined_weighted'],1) . ' l/100km'
            ];
        }

        if ($this->ad['wltp_consumption_power_combined_weighted']) {
            $emissionValues[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_consumption_power_combined_weighted'][0] . '<sup>1</sup>',
                'value' => System::getFormattedNumber($this->ad['wltp_consumption_power_combined_weighted'],1) . ' kWh/100km'
            ];
        }

        $this->ad['emissionValues'] = $emissionValues;

        // fuel consumptions
        $fuelConsumptions = [];
        $this->ad['fuelConsumptionLabel'] =
            $GLOBALS['TL_LANG']['pdirMobileDe'][!($this->ad['hybrid_plugin'])
                ? 'consumptions-fuel'
                : 'hybrid-consumptions-fuel-consumption-@combined'
            ] . '<sup>1</sup>';

        if ($this->ad['emission_fuel_consumption_inner']) {
            $fuelConsumptions[] = [
                'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-city'],
                'value' => System::getFormattedNumber($this->ad['emission_fuel_consumption_inner'],1) . ' l/100km'
            ];
        }

        if ($this->ad['emission_fuel_consumption_outer']) {
            $fuelConsumptions[] = [
                'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-suburban'],
                'value' => System::getFormattedNumber($this->ad['emission_fuel_consumption_outer'],1) . ' l/100km'
            ];
        }

        if ($this->ad['emission_fuel_consumption_rural']) {
            $fuelConsumptions[] = [
                'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-rural'],
                'value' => System::getFormattedNumber($this->ad['emission_fuel_consumption_rural'],1) . ' l/100km'
            ];
        }

        if ($this->ad['emission_fuel_consumption_highway']) {
            $fuelConsumptions[] = [
                'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-highway'],
                'value' => System::getFormattedNumber($this->ad['emission_fuel_consumption_highway'],1) . ' l/100km'
            ];
        }

        if ($this->ad['emission_fuel_consumption_combined']) {
            $fuelConsumptions[] = [
                'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-combined'],
                'value' => System::getFormattedNumber($this->ad['emission_fuel_consumption_combined'],1) . ' l/100km'
            ];
        }

        $this->ad['fuelConsumptions'] = $fuelConsumptions;

        // power consumptions
        $powerConsumptions = [];
        $this->ad['powerConsumptionLabel'] =
            $GLOBALS['TL_LANG']['pdirMobileDe'][!($this->ad['hybrid_plugin'])
                ? 'consumptions-power'
                : 'hybrid-consumptions-power-consumption-@combined'
            ] . '<sup>1</sup>';

        if ($this->ad['emission_power_consumption_inner']) {
            $powerConsumptions[] = [
                'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-city'],
                'value' => System::getFormattedNumber($this->ad['emission_power_consumption_inner'],1) . ' kWh/100km'
            ];
        }

        if ($this->ad['emission_power_consumption_outer']) {
            $powerConsumptions[] = [
                'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-suburban'],
                'value' => System::getFormattedNumber($this->ad['emission_power_consumption_outer'],1) . ' kWh/100km'
            ];
        }

        if ($this->ad['emission_power_consumption_rural']) {
            $powerConsumptions[] = [
                'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-rural'],
                'value' => System::getFormattedNumber($this->ad['emission_power_consumption_rural'],1) . ' kWh/100km'
            ];
        }

        if ($this->ad['emission_power_consumption_highway']) {
            $powerConsumptions[] = [
                'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-highway'],
                'value' => System::getFormattedNumber($this->ad['emission_power_consumption_highway'],1) . ' kWh/100km'
            ];
        }

        if ($this->ad['emission_power_consumption_combined']) {
            $powerConsumptions[] = [
                'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-combined'],
                'value' => System::getFormattedNumber($this->ad['emission_power_consumption_combined'],1) . ' kWh/100km'
            ];
        }

        $this->ad['powerConsumptions'] = $powerConsumptions;

        // cost model
        $costModel = [];

        if ($this->ad['cost_model_consumption_costs']) {
            $costModel['consumption_costs'] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['cost_model_consumption_costs'][0],
                'value' => System::getFormattedNumber($this->ad['cost_model_consumption_costs'],0) . ' €/' . $GLOBALS['TL_LANG']['pdirMobileDe']['year']
            ];
        }

        if ($this->ad['cost_model_fuel_price']) {
            $costModel['fuel_price'] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['cost_model_fuel_price'][0],
                'value' => System::getFormattedNumber($this->ad['cost_model_fuel_price']) . ' €/l'
            ];
        }

        if ($this->ad['cost_model_power_price']) {
            $costModel['power_price'] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['cost_model_power_price'][0],
                'value' => System::getFormattedNumber($this->ad['cost_model_power_price']) . ' €/l'
            ];
        }

        if ($this->ad['cost_model_consumption_price_year']) {
            $annualAverage = ' (' . $GLOBALS['TL_LANG']['pdirMobileDe']['annual-average'] . ' ' . $this->ad['cost_model_consumption_price_year'] . ')';

            if (isset($costModel['fuel_price'])) {
                $costModel['fuel_price']['value'] .= $annualAverage;
            }

            if (isset($costModel['power_price'])) {
                $costModel['power_price']['value'] .= $annualAverage;
            }
        }

        if ($this->ad['cost_model_tax']) {
            $costModel['tax'] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['cost_model_tax'][0],
                'value' => System::getFormattedNumber($this->ad['cost_model_tax'],0) . ' €/' . $GLOBALS['TL_LANG']['pdirMobileDe']['year']
            ];
        }

        $this->ad['costModel'] = $costModel;

        // cost model co2 costs
        $co2costs = [];
        $this->ad['co2costsLabel'] = $GLOBALS['TL_LANG']['pdirMobileDe']['co2costs'] . '<sup>1</sup> <sup>2</sup>';

        if ($this->ad['cost_model_co2costs_middle_accumulated'] && $this->ad['cost_model_co2costs_middle_basePrice']) {
            $co2costs['middle'] = [
                'label' => sprintf(
                    $GLOBALS['TL_LANG']['pdirMobileDe']['co2costs_middle_basePrice'],
                    System::getFormattedNumber($this->ad['cost_model_co2costs_middle_basePrice'],0)
                ),
                'value' => System::getFormattedNumber($this->ad['cost_model_co2costs_middle_accumulated'],0) . ' €'
            ];
        }

        if ($this->ad['cost_model_co2costs_low_accumulated'] && $this->ad['cost_model_co2costs_low_basePrice']) {
            $co2costs['low'] = [
                'label' => sprintf(
                    $GLOBALS['TL_LANG']['pdirMobileDe']['co2costs_low_basePrice'],
                    System::getFormattedNumber($this->ad['cost_model_co2costs_low_basePrice'],0)
                ),
                'value' => System::getFormattedNumber($this->ad['cost_model_co2costs_low_accumulated'],0) . ' €'
            ];
        }

        if ($this->ad['cost_model_co2costs_high_accumulated'] && $this->ad['cost_model_co2costs_high_basePrice']) {
            $co2costs['high'] = [
                'label' => sprintf(
                    $GLOBALS['TL_LANG']['pdirMobileDe']['co2costs_high_basePrice'],
                    System::getFormattedNumber($this->ad['cost_model_co2costs_high_basePrice'],0)
                ),
                'value' => System::getFormattedNumber($this->ad['cost_model_co2costs_high_accumulated'],0) . ' €'
            ];
        }

        $this->ad['co2costs'] = $co2costs;

        // footnotes
        $footnotes = [];

        if ($this->ad['co2costs']) {
            $footnotes[] = $GLOBALS['TL_LANG']['pdirMobileDe']['fuel_consumption_disclaimer'];

            $footnotes[] = sprintf(
                $GLOBALS['TL_LANG']['pdirMobileDe']['co2costs_description'],
                $this->ad['cost_model_time_frame_from'],
                $this->ad['cost_model_time_frame_till']
            );
        }

        $this->ad['footnotes'] = $footnotes;

        // images
        $newGallery = [];

        if (!empty($this->ad['api_images'])) {
            $images = StringUtil::deserialize($this->ad['api_images']);

            if (isset($images['images']['image'])) {
                $images = $images['images']['image'];

                if (\is_array($images) && 0 < \count($images)) {
                    foreach ($images as $row) {
                        foreach ((array) ($row['representation'] ?? []) as $image) {
                            if ('' !== ($url = VehicleDataEncoder::safeUrl($image['@url'] ?? null))) {
                                $newGallery[VehicleDataEncoder::escape((string) ($image['@size'] ?? ''))][] = $url;
                            }
                        }
                    }
                }
            } else {
                if (\is_array($images) && 0 < \count($images)) {
                    foreach ($images as $row) {
                        foreach ((array) $row as $key => $image) {
                            if (\is_string($image) && '' !== ($url = VehicleDataEncoder::safeUrl($image))) {
                                $newGallery[strtoupper(VehicleDataEncoder::escape((string) $key))][] = $url;
                            }
                        }
                    }
                }
            }

            $this->ad['vehicle_free_text'] = isset($this->ad['vehicle_free_text']) && '' !== $this->ad['vehicle_free_text'] ? $this->ad['vehicle_free_text'] : null;
            $this->ad['htmlDescription'] = isset($this->ad['htmlDescription']) && '' !== $this->ad['htmlDescription'] ? $this->ad['htmlDescription'] : null;
        }

        if (!empty($this->ad['images'])) {
            $manImages = StringUtil::deserialize($this->ad['images'], true);

            foreach ($manImages as $uuid) {
                $objFile = FilesModel::findByUuid($uuid);

                if ($objFile) {
                    $metadata = new Metadata([
                        Metadata::VALUE_ALT => $this->ad['name']
                    ]);

                    $figure = System::getContainer()
                        ->get('contao.image.studio')
                        ->createFigureBuilder()
                        ->from($objFile->path)
                        ->setSize($this->size)
                        ->setMetadata($metadata)
                        ->enableLightbox('1' === $this->fullsize || true === $this->fullsize ? true : false)
                        ->buildIfResourceExists()
                    ;

                    if (null !== $figure) {
                        $newGallery[] = $figure->getLegacyTemplateData();
                    }
                }
            }
        }

        if (!empty($this->ad['syscara_images_layout'])) {
            $groundPlan = StringUtil::deserialize($this->ad['syscara_images_layout'], true);
            $objFile = isset($groundPlan[0]) ? FilesModel::findByUuid($groundPlan[0]) : null;
            $this->ad['groundPlan'] = $objFile?->path;
        }

        $fuelConsumption = [];

        if ($this->ad['emission_fuel_consumption_co2_emission']) {
            $fuelConsumption[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_co2_emission'][0],
                'value' => System::getFormattedNumber($this->ad['emission_fuel_consumption_co2_emission'], 1),
            ];
        }

        if ($this->ad['emission_fuel_consumption_inner']) {
            $fuelConsumption[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_inner'][0],
                'value' => System::getFormattedNumber($this->ad['emission_fuel_consumption_inner'], 1),
            ];
        }

        if ($this->ad['emission_fuel_consumption_outer']) {
            $fuelConsumption[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_outer'][0],
                'value' => System::getFormattedNumber($this->ad['emission_fuel_consumption_outer'], 1),
            ];
        }

        if ($this->ad['emission_fuel_consumption_combined']) {
            $fuelConsumption[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_combined'][0],
                'value' => System::getFormattedNumber($this->ad['emission_fuel_consumption_combined'], 1),
            ];
        }

        if ($this->ad['emission_fuel_consumption_petrol_type']) {
            $fuelConsumption[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_petrol_type'][0],
                'value' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_petrol_type_options'][$this->ad['emission_fuel_consumption_petrol_type']],
            ];
        }

        if ($this->ad['emission_fuel_consumption_combined_power_consumption']) {
            $fuelConsumption[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_combined_power_consumption'][0],
                'value' => System::getFormattedNumber($this->ad['emission_fuel_consumption_combined_power_consumption'], 1),
            ];
        }

        if ($this->ad['wltp_co2_emission_combined']) {
            $fuelConsumption[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_co2_emission_combined'][0],
                'value' => System::getFormattedNumber($this->ad['wltp_co2_emission_combined'], 1),
            ];
        }

        if ($this->ad['wltp_consumption_fuel_combined']) {
            $fuelConsumption[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_consumption_fuel_combined'][0],
                'value' => System::getFormattedNumber($this->ad['wltp_consumption_fuel_combined'], 1),
            ];
        }

        if ($this->ad['wltp_consumption_power_combined']) {
            $fuelConsumption[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_consumption_power_combined'][0],
                'value' => System::getFormattedNumber($this->ad['wltp_consumption_power_combined'], 1),
            ];
        }

        if ($this->ad['wltp_electric_range']) {
            $fuelConsumption[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_electric_range'][0],
                'value' => System::getFormattedNumber($this->ad['wltp_electric_range'], 1),
            ];
        }

        if ($this->ad['wltp_consumption_fuel_combined_weighted']) {
            $fuelConsumption[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_consumption_fuel_combined_weighted'][0],
                'value' => System::getFormattedNumber($this->ad['wltp_consumption_fuel_combined_weighted'], 1),
            ];
        }

        if ($this->ad['wltp_consumption_power_combined_weighted']) {
            $fuelConsumption[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_consumption_power_combined_weighted'][0],
                'value' => System::getFormattedNumber($this->ad['wltp_consumption_power_combined_weighted'], 1),
            ];
        }

        if ($this->ad['wltp_co2_emission_combined_weighted']) {
            $fuelConsumption[] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_co2_emission_combined_weighted'][0],
                'value' => System::getFormattedNumber($this->ad['wltp_co2_emission_combined_weighted'], 1),
            ];
        }

        $this->ad['fuelConsumption'] = $fuelConsumption;

        if (!empty($this->ad['sellerInfo']) && \is_string($this->ad['sellerInfo'])) {
            $seller = json_decode($this->ad['sellerInfo'], true);

            if (\is_array($seller)) {
                $seller = VehicleDataEncoder::encodeValue($seller);

                // Only allow http(s) URLs (no javascript: or data: URLs)
                if (isset($seller['homepage'])) {
                    $seller['homepage'] = VehicleDataEncoder::safeUrl($seller['homepage']);
                }

                if (isset($seller['dealerLogo']) && \is_array($seller['dealerLogo'])) {
                    $seller['dealerLogo'] = array_map(static fn ($url) => \is_string($url) ? VehicleDataEncoder::safeUrl($url) : '', $seller['dealerLogo']);
                }

                $this->ad['seller'] = $seller;
            }
        }

        $this->ad['bodyType'] = $this->ad['vehicle_class'];

        $this->ad['images'] = $newGallery;

        $this->Template->ad = $this->ad;
        $this->Template->form = $this->pdirVehicleReaderForm;

        // Overwrite the page metadata (see #2853, #4955 and #87)
        $responseContext = System::getContainer()->get('contao.routing.response_context_accessor')->getResponseContext();

        if ($responseContext && $responseContext->has(HtmlHeadBag::class)) {
            /** @var HtmlHeadBag $htmlHeadBag */
            $htmlHeadBag = $responseContext->get(HtmlHeadBag::class);
            $htmlDecoder = System::getContainer()->get('contao.string.html_decoder');

            // The raw values are used here, the head bag encodes them on its own
            $title = $htmlDecoder->inputEncodedToPlainText((string) ($this->rawAd['name'] ?? ''), true);

            if ('' !== $title) {
                $htmlHeadBag->setTitle($title);
            }

            $description = (string) ($this->rawAd['vehicle_free_text'] ?? '') ?: (string) ($this->rawAd['htmlDescription'] ?? '');
            $description = $htmlDecoder->htmlToPlainText(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' ', $description), true);
            $description = trim(preg_replace('/\s+/u', ' ', $description));

            if ('' !== $description) {
                $htmlHeadBag->setMetaDescription(StringUtil::substr($description, 320));
            }
        }

        // Debug mode (only visible for logged in back end users)
        if ($this->pdir_md_enableDebugMode && System::getContainer()->get('contao.security.token_checker')->hasBackendUser()) {
            $this->Template->debug = true;
            $this->Template->version = MobileDeSetup::VERSION;
            $this->Template->customer = $this->pdir_md_customer_id;
            $this->Template->rawData = $this->ad;
        }
    }
}
