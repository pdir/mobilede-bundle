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
use Contao\CoreBundle\File\Metadata;
use Contao\CoreBundle\Monolog\ContaoContext;
use Contao\Database;
use Contao\Date;
use Contao\File;
use Contao\FilesModel;
use Contao\FrontendTemplate;
use Contao\Image;
use Contao\PageModel;
use Contao\StringUtil;
use Contao\System;
use Pdir\MobileDeBundle\Module\MobileDeSetup;
use Pdir\MobileDeBundle\Util\VehicleDataEncoder;
use Pdir\MobileDeBundle\Util\WhereClauseValidator;
use Psr\Log\LogLevel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingExceptionInterface;

/**
 * Provide methods to render content element "vehicle listing".
 *
 * @deprecated since 3.11, will be removed in version 4; use the Twig renderer
 *             (Pdir\MobileDeBundle\Controller\ContentElement\VehicleListController)
 *
 * @property string $pdirVehicleFilterFields
 * @property string $pdirVehicleFilterSort
 * @property string $pdirVehicleFilterWhere
 * @property string $pdirVehicleFilterByAccount
 * @property int    $pdirVehicleFilterMaxItems
 * @property int    $pdirVehicleFilterPerPage
 * @property int    $pdirVehicleEagerImages
 */
class ListingElement extends ContentElement
{
    public const PARAMETER_KEY = 'ad';

    /**
     * Template.
     *
     * @var string
     */
    protected $strTemplate = 'ce_mobilede_list';
    protected $strItemTemplate = 'ce_mobilede_item';
    protected $strTable = 'tl_vehicle';

    /**
     * @var array<string, mixed>|null
     */
    private $readerPage;

    private $ads = [];
    private $filters = [];

    /**
     * Display a wildcard in the back end.
     *
     * @return string
     */
    public function generate()
    {
        if (System::getContainer()->get('contao.routing.scope_matcher')->isBackendRequest(System::getContainer()->get('request_stack')->getCurrentRequest() ?? Request::create(''))) {
            $objTemplate = new BackendTemplate('be_wildcard');
            $objTemplate->wildcard = '### MobileDe LIST ###';
            $objTemplate->title = $this->headline;
            $objTemplate->id = $this->id;
            $objTemplate->link = $this->name;
            $objTemplate->href = System::getContainer()->get('router')->generate('contao_backend').'?do=themes&amp;table=tl_module&amp;act=edit&amp;id='.$this->id;

            return $objTemplate->parse();
        }

        // load language file
        System::loadLanguageFile($this->strTable);

        // Get reader page model
        $readerPage = PageModel::findPublishedByIdOrAlias($this->pdir_md_readerPage);
        $this->readerPage = null !== $readerPage ? $readerPage->current()->row() : null;

        // set custom list template
        if ($this->pdir_md_listTemplate && $this->strTemplate !== $this->pdir_md_listTemplate) {
            $this->strTemplate = $this->pdir_md_listTemplate;
        }

        // set custom item template
        if ($this->pdir_md_itemTemplate && $this->strItemTemplate !== $this->pdir_md_itemTemplate) {
            $this->strItemTemplate = $this->pdir_md_itemTemplate;
        }

        $allowedColumns = $this->Database->getFieldNames($this->strTable);

        // prepare data for sql
        $arrWhere = [];
        $arrValues = [];

        // Only use known columns, fall back to all columns
        $arrFields = array_values(array_intersect(StringUtil::trimsplit(',', (string) $this->pdirVehicleFilterFields), $allowedColumns));

        if ([] === $arrFields || \in_array('*', StringUtil::trimsplit(',', (string) $this->pdirVehicleFilterFields), true)) {
            $strQuery = 'SELECT *';
        } else {
            // Always load the fields that are required to render the list
            $arrFields = array_unique(array_merge($arrFields, array_intersect(['id', 'alias', 'published', 'type', 'account'], $allowedColumns)));
            $strQuery = 'SELECT '.implode(', ', array_map(Database::quoteIdentifier(...), $arrFields));
        }

        $strQuery .= ' FROM '.$this->strTable;

        // Only show published vehicles
        $arrWhere[] = "published='1'";

        // Custom condition: only a safe subset of SQL is allowed (see WhereClauseValidator)
        $customWhere = trim(html_entity_decode((string) $this->pdirVehicleFilterWhere, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ('' !== $customWhere) {
            $customWhere = System::getContainer()->get('contao.insert_tag.parser')->replaceInline($customWhere, false);
            $error = (new WhereClauseValidator($allowedColumns))->validate($customWhere);

            if (null !== $error) {
                System::getContainer()
                    ->get('monolog.logger.contao.error')
                    ->error(\sprintf('Invalid vehicle list condition in content element ID %s: %s', $this->id, $error))
                ;

                // Do not show any vehicles instead of ignoring the condition
                $customWhere = '1=0';
            }

            $arrWhere[] = '('.$customWhere.')';
        }

        if ($this->pdirVehicleFilterByType) {
            $arrWhere[] = 'type=?';
            $arrValues[] = (string) $this->pdirVehicleFilterByType;
        }

        if ((int) $this->pdirVehicleFilterByAccount > 0) {
            $arrWhere[] = 'account=?';
            $arrValues[] = (int) $this->pdirVehicleFilterByAccount;
        }

        $strQuery .= ' WHERE '.implode(' AND ', $arrWhere);

        // Order by (column name with an optional direction, e.g. "consumer_price_amount DESC")
        if ($this->pdirVehicleFilterSort) {
            $sort = preg_split('/\s+/', trim((string) $this->pdirVehicleFilterSort));
            $direction = isset($sort[1]) && 'DESC' === strtoupper($sort[1]) ? ' DESC' : '';

            if (\in_array($sort[0], $allowedColumns, true)) {
                $strQuery .= ' ORDER BY '.Database::quoteIdentifier($sort[0]).$direction;
            }
        }

        // Limit
        if ((int) $this->pdirVehicleFilterMaxItems > 0) {
            $strQuery .= ' LIMIT '.(int) $this->pdirVehicleFilterMaxItems;
        }

        $objAds = $this->Database->prepare($strQuery)->execute(...$arrValues);

        while ($objAds->next()) {
            $this->ads['searchResultItems'][] = $objAds->row();
        }

        // Return if there are no ads
        if (!\is_array($this->ads) || \count($this->ads) < 1) {
            System::getContainer()
                ->get('monolog.logger.contao')
                ->log(LogLevel::INFO, $GLOBALS['TL_LANG']['pdirMobileDe']['field_keys']['noResultMessage'], [
                    'contao' => new ContaoContext(
                        self::class.'::'.__FUNCTION__,
                        ContaoContext::GENERAL,
                    ), ])
            ;
        }

        return parent::generate();
    }

    public static function formatDate($str)
    {
        if ($str) {
            if (false !== strpos($str, '-')) {
                return Date::parse('m/Y', strtotime($str));
            }

            if (is_numeric($str)) {
                return Date::parse('m/Y', $str);
            }

            return $str;
        }

        return $GLOBALS['TL_LANG']['pdirMobileDe']['field_keys']['first-registration-no-value'];
    }

    /**
     * Generate module.
     */
    protected function compile(): void
    {
        $webDir = StringUtil::stripRootDir(System::getContainer()->getParameter('contao.web_dir'));
        $assetsDir = $webDir.'/bundles/pdirmobilede';

        if (!$this->pdir_md_removeModuleJs) {
            $GLOBALS['TL_JAVASCRIPT']['jQueryUi'] = 'bundles/pdirmobilede/js/jquery-ui.js|static';
            $GLOBALS['TL_JAVASCRIPT']['jQueryUiTouchPunch'] = 'bundles/pdirmobilede/js/jquery.ui.touch-punch.min.js|static';
            $GLOBALS['TL_JAVASCRIPT']['md_js_1'] = $assetsDir.'/js/vehicle_module.min.js|static';
            $GLOBALS['TL_JAVASCRIPT']['md_js_2'] = $assetsDir.'/vendor/isotope/dist/isotope.pkgd.min.js|static';
            $GLOBALS['TL_JAVASCRIPT']['md_js_3'] = $assetsDir.'/js/URI.min.js|static';
        }

        if (!$this->pdir_md_removeModuleCss) {
            $GLOBALS['TL_CSS']['md_css_1'] = $assetsDir.'/vendor/fontello/css/fontello.css||static';
            $GLOBALS['TL_CSS']['md_css_2'] = $assetsDir.'/vendor/fontello/css/animation.css||static';
            $GLOBALS['TL_CSS']['md_css_3'] = $assetsDir.'/css/mobilede_module.css||static';
        }

        // Shuffle
        $this->Template->listShuffle = $this->pdir_md_list_shuffle ? true : false;

        // Price Slider
        $this->Template->priceSlider = $this->pdir_md_priceSlider ? true : false;
        $this->Template->powerSlider = $this->pdir_md_powerSlider ? true : false;
        $this->Template->mileageSlider = $this->pdir_md_mileageSlider ? true : false;

        // Add ads to template
        $this->Template->ads = isset($this->ads['searchResultItems']) ? $this->renderAdItem($this->ads['searchResultItems']) : [];
        $this->Template->onlyFilter = 1 === (int) $this->pdir_md_only_filter;
        $this->Template->combineFilter = 1 === (int) $this->pdir_md_combine_filter;
        $this->Template->listingPage = $this->pdir_md_listingPage;

        // Pagination (vehicle_module.js paginates the filtered and sorted vehicles)
        $this->Template->pagination = '';

        if ((int) $this->pdirVehicleFilterPerPage > 0 && !$this->Template->onlyFilter) {
            $labels = $GLOBALS['TL_LANG']['pdirMobileDe']['twig'] ?? [];

            $this->Template->pagination = \sprintf(
                '<nav class="md-pagination" data-md-pagination data-per-page="%d" aria-label="%s" data-label-prev="%s" data-label-next="%s" data-label-page="%s" hidden></nav>',
                (int) $this->pdirVehicleFilterPerPage,
                StringUtil::specialchars($labels['pagination'] ?? 'Pagination'),
                StringUtil::specialchars($labels['pagination_prev'] ?? 'Previous page'),
                StringUtil::specialchars($labels['pagination_next'] ?? 'Next page'),
                StringUtil::specialchars($labels['pagination_page'] ?? 'Page %s'),
            );
        }

        // Filters
        $this->Template->filters = $this->filters;

        if ($this->pdir_md_hideFilters) {
            $this->Template->hideFilters = true;
        }

        if ($this->pdir_open_filter) {
            $this->Template->openFilters = true;
        }

        // Price Slider
        $this->Template->priceSlider = $this->pdir_md_priceSlider;

        // No result message
        $this->Template->noResultMessage = $GLOBALS['TL_LANG']['pdirMobileDe']['field_keys']['noResultMessage'];

        // Debug mode (only visible for logged in back end users)
        if ($this->pdir_md_enableDebugMode && System::getContainer()->get('contao.security.token_checker')->hasBackendUser()) {
            $this->Template->debug = true;
            $this->Template->version = MobileDeSetup::VERSION;
            $this->Template->customer = $this->pdir_md_customer_id;
            $this->Template->rawData = VehicleDataEncoder::encodeValue($this->ads);
        }
    }

    /**
     * Return the ads as html string.
     *
     * @param array<array<string, mixed>> $arrAds
     */
    protected function renderAdItem($arrAds): array
    {
        $arrReturn = [];
        $eagerImages = (int) $this->pdirVehicleEagerImages;

        foreach ($arrAds as $ad) {
            if (isset($ad['published']) && '1' !== (string) $ad['published']) {
                continue;
            }

            // The first images are loaded immediately (above the fold)
            $eager = \count($arrReturn) < $eagerImages;

            // Data is imported from external APIs and must be encoded before the output
            $ad = VehicleDataEncoder::encodeRow($ad);

            $objFilterTemplate = new FrontendTemplate($this->strItemTemplate);

            $objFilterTemplate->desc = $ad['name'];

            $images = null;

            if (!empty($ad['api_images'])) {
                $apiImages = VehicleDataEncoder::encodeValue(StringUtil::deserialize($ad['api_images']));

                if (isset($apiImages['images']['image'][0]['representation'])) {
                    $images = $apiImages['images']['image'][0]['representation'];
                }

                if (isset($apiImages[0])) {
                    $images = $apiImages[0];
                }

                // add fallback for images
                if (!isset($apiImages['images']['image'][0]['representation']) && isset($apiImages['images']['image']['representation'])) {
                    $images = $apiImages['images']['image']['representation'];
                }

                if (\is_array($images) && 0 < \count($images)) {
                    $objFilterTemplate->imageSrc_S = VehicleDataEncoder::safeUrl($images[0]['@url'] ?? $images['s'] ?? null);
                    $objFilterTemplate->imageSrc_XL = VehicleDataEncoder::safeUrl($images[1]['@url'] ?? $images['xl'] ?? null);
                    $objFilterTemplate->imageSrc_L = VehicleDataEncoder::safeUrl($images[3]['@url'] ?? $images['l'] ?? null);
                    $objFilterTemplate->imageSrc_M = VehicleDataEncoder::safeUrl($images[4]['@url'] ?? $images['m'] ?? null);
                    $objFilterTemplate->imageSrc_ICON = VehicleDataEncoder::safeUrl($images[2]['@url'] ?? $images['icon'] ?? null);
                    // fix for xxl image which is not included in xml response
                    $objFilterTemplate->imageSrc_XXL = VehicleDataEncoder::safeUrl(str_replace('$_27.JPG', '$_57.JPG', (string) ($images[1]['@url'] ?? $images['xxl'] ?? '')));
                    $objFilterTemplate->imageSrc_XXXL = VehicleDataEncoder::safeUrl($images['xxxl'] ?? null);
                }
            }

            // Local images (manually maintained vehicles, SysCara or locally stored mobile.de images)
            $manImages = !empty($ad['images']) ? StringUtil::deserialize($ad['images'], true) : [];

            if ([] !== $manImages) {
                $objFile = FilesModel::findByUuid($manImages[0]);

                if ($objFile) {
                    $metadata = new Metadata([
                        Metadata::VALUE_ALT => $ad['name']
                    ]);

                    $figure = System::getContainer()
                        ->get('contao.image.studio')
                        ->createFigureBuilder()
                        ->from($objFile->path)
                        ->setSize($this->size)
                        ->setMetadata($metadata)
                        ->buildIfResourceExists()
                    ;

                    $objFilterTemplate->image = true;
                    $figure?->applyLegacyTemplateData($objFilterTemplate, null, $this->floating);

                    // Overrides the lazy loading of the image size
                    if ($eager && \is_array($objFilterTemplate->picture) && isset($objFilterTemplate->picture['img'])) {
                        $picture = $objFilterTemplate->picture;
                        $picture['img']['loading'] = 'eager';
                        $objFilterTemplate->picture = $picture;
                    }
                }
            }

            // image fallback
            if (
                !$objFilterTemplate->imageSrc_S && !$objFilterTemplate->imageSrc_XL && !$objFilterTemplate->imageSrc_L &&
                !$objFilterTemplate->imageSrc_M
            ) {
                $objFilterTemplate->imageSrc_S = $objFilterTemplate->imageSrc_XL = $objFilterTemplate->imageSrc_L =
                $objFilterTemplate->imageSrc_M = isset($ad['image']['src']) ? VehicleDataEncoder::safeUrl(str_replace('http://', 'https://', $ad['image']['src'])) : null;
            }

            $objFilterTemplate->showGrossPrice = 1 === (int) $this->pdir_md_show_gross_price;
            $objFilterTemplate->showNetPrice = 1 === (int) $this->pdir_md_show_net_price;
            $objFilterTemplate->plainPrice = $ad['consumer_price_amount']; // rand(1, 20000); //
            $objFilterTemplate->plainPower = $ad['specifics_power'];
            $objFilterTemplate->plainMileage = $ad['specifics_mileage'] ? str_replace(",","", $ad['specifics_mileage']) : '';
            $objFilterTemplate->price = System::getFormattedNumber($ad['consumer_price_amount'], 2).' '.$ad['price_currency'];

            // Support VAT rates in both formats (e.g. 19 and 0.19) and normalize
            // them for gross/net price labels and net price calculation.
            if (null !== $ad['price_vat_rate']) {
                $vatRate = (float) str_replace(',', '.', $ad['price_vat_rate']);

                if ($vatRate > 1) {
                    $vatFactor = 1 + ($vatRate / 100);
                } else {
                    $vatFactor = 1 + $vatRate;
                    $vatRate *= 100;
                }

                $vatLabel = System::getFormattedNumber($vatRate, 0) . ' %';

                $objFilterTemplate->priceLabel = sprintf(
                    $GLOBALS['TL_LANG']['pdirMobileDe']['gross_price_label'],
                    $vatLabel
                );

                $objFilterTemplate->netPrice = System::getFormattedNumber(
                        $ad['consumer_price_amount'] / $vatFactor,
                        2
                    ) . ' ' . $ad['price_currency'];

                $objFilterTemplate->netPriceLabel = sprintf(
                    $GLOBALS['TL_LANG']['pdirMobileDe']['net_price_label'],
                    $vatLabel
                );
            }

            $objFilterTemplate->link = $this->getReaderPageLink($ad['alias']);
            $objFilterTemplate->fuelType = $ad['specifics_fuel'] ? $GLOBALS['TL_LANG'][$this->strTable]['specifics_fuel']['options'][$ad['specifics_fuel']] : '';
            $objFilterTemplate->transmission = $ad['specifics_gearbox'] ? $GLOBALS['TL_LANG'][$this->strTable]['specifics_gearbox']['options'][$ad['specifics_gearbox']] : '';
            $objFilterTemplate->power = $ad['specifics_power'] ? $ad['specifics_power'].' KW ('.number_format((float) ($ad['specifics_power'] * 1.35962), 0, ',', '.').' PS)' : 'Keine Angabe';
            $objFilterTemplate->bodyType = $ad['vehicle_class'];
            $objFilterTemplate->vehicleCategory = $ad['vehicle_category'];
            $objFilterTemplate->vehicle_model = $ad['vehicle_model'];
            $objFilterTemplate->specifics_licensed_weight = $ad['specifics_licensed_weight'];

            if (isset($ad['specifics_usage_type']) && '' !== $ad['specifics_usage_type']) {
                $objFilterTemplate->usageType = $GLOBALS['TL_LANG'][$this->strTable]['specifics_usage_type']['options'][$ad['specifics_usage_type']] ?: $ad['specifics_usage_type'];
            }

            if (isset($ad['specifics_condition']) && '' !== $ad['specifics_condition']) {
                $objFilterTemplate->specifics_condition = $GLOBALS['TL_LANG'][$this->strTable]['specifics_condition']['options'][strtoupper($ad['specifics_condition'])];
            }

            if (isset($ad['specifics_gearbox']) && '' !== $ad['specifics_gearbox']) {
                $objFilterTemplate->specifics_gearbox = $GLOBALS['TL_LANG'][$this->strTable]['specifics_gearbox']['options'][$ad['specifics_gearbox']];
            }

            $emissions = [];
            $consumptions = [];

            if (!empty($ad['emissions'])) {
                $emissions = VehicleDataEncoder::encodeValue(json_decode($ad['emissions']));

                if (isset($emissions->combined->co2)) {
                    $emissions->combined->co2 = System::getFormattedNumber($emissions->combined->co2, 1);
                }
            }

            if (!empty($ad['consumptions'])) {
                $consumptions = VehicleDataEncoder::encodeValue(json_decode($ad['consumptions']));
            }

            $objFilterTemplate->emissions = $emissions;
            $objFilterTemplate->consumptions = $consumptions;

            $fuelConsumption = [];

            if ($ad['emission_fuel_consumption_co2_emission']) {
                $fuelConsumption[] = [
                    'label' => &$GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_co2_emission'][0],
                    'value' => System::getFormattedNumber($ad['emission_fuel_consumption_co2_emission'], 1),
                ];
            }

            if ($ad['emission_fuel_consumption_inner']) {
                $fuelConsumption[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_inner'][0],
                    'value' => System::getFormattedNumber($ad['emission_fuel_consumption_inner'], 1),
                ];
            }

            if ($ad['emission_fuel_consumption_outer']) {
                $fuelConsumption[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_outer'][0],
                    'value' => System::getFormattedNumber($ad['emission_fuel_consumption_outer'], 1),
                ];
            }

            if ($ad['emission_fuel_consumption_combined']) {
                $fuelConsumption[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_combined'][0],
                    'value' => System::getFormattedNumber($ad['emission_fuel_consumption_combined'], 1),
                ];
            }

            if ($ad['emission_fuel_consumption_petrol_type'] && 'DIESEL' === $ad['emission_fuel_consumption_petrol_type']) {
                $fuelConsumption[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_petrol_type'][0],
                    'value' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_petrol_type_options'][$ad['emission_fuel_consumption_petrol_type']],
                ];
            }

            if ($ad['emission_fuel_consumption_combined_power_consumption']) {
                $fuelConsumption[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_combined_power_consumption'][0],
                    'value' => System::getFormattedNumber($ad['emission_fuel_consumption_combined_power_consumption'], 1),
                ];
            }

            if ($ad['wltp_co2_emission_combined']) {
                $fuelConsumption[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_co2_emission_combined'][0],
                    'value' => System::getFormattedNumber($ad['wltp_co2_emission_combined'], 1),
                ];
            }

            if ($ad['wltp_consumption_fuel_combined']) {
                $fuelConsumption[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_consumption_fuel_combined'][0],
                    'value' => System::getFormattedNumber($ad['wltp_consumption_fuel_combined'], 1),
                ];
            }

            if ($ad['wltp_consumption_power_combined']) {
                $fuelConsumption[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_consumption_power_combined'][0],
                    'value' => System::getFormattedNumber($ad['wltp_consumption_power_combined'], 1),
                ];
            }

            if ($ad['wltp_electric_range']) {
                $fuelConsumption[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_electric_range'][0],
                    'value' => System::getFormattedNumber($ad['wltp_electric_range'], 1),
                ];
            }

            if ($ad['wltp_consumption_fuel_combined_weighted']) {
                $fuelConsumption[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_consumption_fuel_combined_weighted'][0],
                    'value' => System::getFormattedNumber($ad['wltp_consumption_fuel_combined_weighted'], 1),
                ];
            }

            if ($ad['wltp_consumption_power_combined_weighted']) {
                $fuelConsumption[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_consumption_power_combined_weighted'][0],
                    'value' => System::getFormattedNumber($ad['wltp_consumption_power_combined_weighted'], 1),
                ];
            }

            if ($ad['wltp_co2_emission_combined_weighted']) {
                $fuelConsumption[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['wltp_co2_emission_combined_weighted'][0],
                    'value' => System::getFormattedNumber($ad['wltp_co2_emission_combined_weighted'], 1),
                ];
            }

            $objFilterTemplate->fuelConsumption = $fuelConsumption;
            $objFilterTemplate->onlyFilter = 1 === (int) $this->pdir_md_only_filter;
            $ad['specifics_mileage'] = $ad['specifics_mileage'] ? System::getFormattedNumber($ad['specifics_mileage'], 0) : 0;
            $objFilterTemplate->filterClasses = $this->getFilterClasses($ad);

            if ($this->featureCss) {
                $objFilterTemplate->featureCss = $this->featureCss;
            }

            // format date fields
            if ($ad['specifics_general_inspection']) {
                $ad['specifics_general_inspection'] = ListingElement::formatDate($ad['specifics_general_inspection']);
            }

            if ($ad['specifics_exhaust_inspection']) {
                $ad['specifics_exhaust_inspection'] = ListingElement::formatDate($ad['specifics_exhaust_inspection']);
            }

            if ($ad['specifics_delivery_date']) {
                $ad['specifics_delivery_date'] = ListingElement::formatDate($ad['specifics_delivery_date']);
            }

            if ($ad['specifics_first_registration']) {
                $ad['specifics_first_registration'] = ListingElement::formatDate($ad['specifics_first_registration']);
            }

            if ($ad['specifics_construction_date']) {
                $ad['specifics_construction_date'] = ListingElement::formatDate($ad['specifics_construction_date']);
            }

            if ($ad['specifics_first_models_production_date']) {
                $ad['specifics_first_models_production_date'] = ListingElement::formatDate($ad['specifics_first_models_production_date']);
            }

            // emission values
            $emissionValues = [];

            if ($ad['wltp_consumption_power_combined_weighted'] && $ad['wltp_consumption_fuel_combined_weighted']) {
                $emissionValues[] = [
                    'value' => System::getFormattedNumber($ad['wltp_consumption_power_combined_weighted'],1) . ' kWh/100km + ' . System::getFormattedNumber($ad['wltp_consumption_fuel_combined_weighted'],1) . ' l/100km',
                    'unit'  => '(' . $GLOBALS['TL_LANG']['pdirMobileDe']['weighted-combined'] . ')'
                ];
            }

            if ($ad['emission_fuel_consumption_co2_emission']) {
                $value = preg_replace('/([,.])0$/', '', System::getFormattedNumber($ad['emission_fuel_consumption_co2_emission'],1));
                $unit = $GLOBALS['TL_LANG']['pdirMobileDe']['combined'];

                if ($ad['hybrid_plugin']) {
                    $unit = $GLOBALS['TL_LANG']['pdirMobileDe']['weighted-combined'];
                }

                $emissionValues[] = [
                    'value' => $value . ' g',
                    'unit'  => 'CO₂/km (' . $unit . ')'
                ];
            }

            if ($ad['emission_co2_class']) {
                $unit = $GLOBALS['TL_LANG']['pdirMobileDe']['combined'];

                if ($ad['hybrid_plugin']) {
                    $unit = $GLOBALS['TL_LANG']['pdirMobileDe']['weighted-combined'];
                }

                $dischargedCo2Class = '';
                if ($ad['emission_co2_class_discharged']) {
                    $dischargedCo2Class = ', ' . $ad['emission_co2_class_discharged'] . ' (' . $GLOBALS['TL_LANG']['pdirMobileDe']['discharged-combined'] . ')';
                }

                $emissionValues[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_co2_class'][0],
                    'value' => $ad['emission_co2_class'],
                    'unit' => '(' . $unit . ')' . $dischargedCo2Class
                ];
            }

            if ($ad['emission_fuel_consumption_combined_power_consumption'] && !$ad['hybrid_plugin']) {
                $emissionValues[] = [
                    'label' => $GLOBALS['TL_LANG'][$this->strTable]['emission_fuel_consumption_combined_power_consumption'][0],
                    'value' => System::getFormattedNumber($ad['emission_fuel_consumption_combined_power_consumption'],1) . ' kWh/100km'
                ];
            }

            $objFilterTemplate->emissionValues = $emissionValues;

            // fuel consumptions
            $fuelConsumptions = [];
            $objFilterTemplate->fuelConsumptionLabel =
                $GLOBALS['TL_LANG']['pdirMobileDe'][!($ad['hybrid_plugin'])
                    ? 'consumptions-fuel'
                    : 'hybrid-consumptions-fuel-consumption-@combined'
                ]. ' (l/100km)';

            if ($ad['emission_fuel_consumption_inner']) {
                $fuelConsumptions[] = [
                    'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-city'],
                    'value' => System::getFormattedNumber($ad['emission_fuel_consumption_inner'],1)
                ];
            }

            if ($ad['emission_fuel_consumption_outer']) {
                $fuelConsumptions[] = [
                    'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-suburban'],
                    'value' => System::getFormattedNumber($ad['emission_fuel_consumption_outer'],1)
                ];
            }

            if ($ad['emission_fuel_consumption_rural']) {
                $fuelConsumptions[] = [
                    'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-rural'],
                    'value' => System::getFormattedNumber($ad['emission_fuel_consumption_rural'],1)
                ];
            }

            if ($ad['emission_fuel_consumption_highway']) {
                $fuelConsumptions[] = [
                    'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-highway'],
                    'value' => System::getFormattedNumber($ad['emission_fuel_consumption_highway'],1)
                ];
            }

            if ($ad['emission_fuel_consumption_combined']) {
                $fuelConsumptions[] = [
                    'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-combined'],
                    'value' => System::getFormattedNumber($ad['emission_fuel_consumption_combined'],1)
                ];
            }

            $objFilterTemplate->fuelConsumptions = $fuelConsumptions;

            // power consumptions
            $powerConsumptions = [];
            $objFilterTemplate->powerConsumptionLabel =
                $GLOBALS['TL_LANG']['pdirMobileDe'][!($ad['hybrid_plugin'])
                    ? 'consumptions-power'
                    : 'hybrid-consumptions-power-consumption-@combined'
                ] . ' (kWh/100km)';

            if ($ad['emission_power_consumption_inner']) {
                $powerConsumptions[] = [
                    'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-city'],
                    'value' => System::getFormattedNumber($ad['emission_power_consumption_inner'],1)
                ];
            }

            if ($ad['emission_power_consumption_outer']) {
                $powerConsumptions[] = [
                    'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-suburban'],
                    'value' => System::getFormattedNumber($ad['emission_power_consumption_outer'],1)
                ];
            }

            if ($ad['emission_power_consumption_rural']) {
                $powerConsumptions[] = [
                    'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-rural'],
                    'value' => System::getFormattedNumber($ad['emission_power_consumption_rural'],1)
                ];
            }

            if ($ad['emission_power_consumption_highway']) {
                $powerConsumptions[] = [
                    'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-highway'],
                    'value' => System::getFormattedNumber($ad['emission_power_consumption_highway'],1)
                ];
            }

            if ($ad['emission_power_consumption_combined']) {
                $powerConsumptions[] = [
                    'label' => $GLOBALS['TL_LANG']['pdirMobileDe']['consumptions-short-combined'],
                    'value' => System::getFormattedNumber($ad['emission_power_consumption_combined'],1)
                ];
            }

            $objFilterTemplate->powerConsumptions = $powerConsumptions;

            // add account
            $objFilterTemplate->account = $ad['account'];

            $objFilterTemplate->rawData = $ad;

            if (!empty($ad['syscara_images_layout'])) {
                $groundPlan = StringUtil::deserialize($ad['syscara_images_layout'], true);
                $objFile = isset($groundPlan[0]) ? FilesModel::findByUuid($groundPlan[0]) : null;
                $objFilterTemplate->groundPlan = $objFile?->path;
            }

            $objFilterTemplate->imageLoading = $eager ? 'eager' : 'lazy';
            $arrReturn[] = $objFilterTemplate->parse();
        }

        return $arrReturn;
    }

    protected function getReaderPageLink($pageId)
    {
        // Vehicles without alias (e.g. old imports or manually created records) have no detail URL
        if ('' === (string) $pageId) {
            return '';
        }

        $paramString = sprintf(
            '/%s/%s',
            self::PARAMETER_KEY,
            $pageId
        );

        if (Config::get('useAutoItem')) {
            $paramString = sprintf(
                '/%s',
                $pageId
            );
        }

        if (null === $this->readerPage) {
            return '';
        }

        $readerPage = PageModel::findById($this->readerPage['id']);

        if (null === $readerPage) {
            return '';
        }

        try {
            return $readerPage->getFrontendUrl($paramString);
        } catch (RoutingExceptionInterface) {
            // Do not break the whole list because of a single vehicle
            return '';
        }
    }

    protected function getFilterClasses($ad)
    {
        $filter = [];

        if (isset($ad['vehicle_make'])) {
            $filter[] = str_replace(' ', '_', $ad['vehicle_make']);
        }

        if (isset($ad['specifics_exterior_color'])) {
            $filter[] = $ad['specifics_exterior_color'];
        }

        if (isset($ad['vehicle_class'])) {
            $filter[] = $ad['vehicle_class'];
        }

        if (isset($ad['vehicle_model'])) {
            $filter[] = str_replace(' ', '_', $ad['vehicle_model']);
        }

        if (isset($ad['vehicle_category'])) {
            $filter[] = $ad['vehicle_category'];
        }

        if (isset($ad['specifics_fuel'])) {
            $filter[] = $ad['specifics_fuel'];
        }

        if (isset($ad['specifics_gearbox'])) {
            $filter[] = $ad['specifics_gearbox'];
        }

        if (isset($ad['specifics_usage_type'])) {
            $filter[] = $ad['specifics_usage_type'];
        }

        if (isset($ad['specifics_condition'])) {
            $filter[] = $ad['specifics_condition'];
        }

        if (isset($ad['consumer_price_amount'])) {
            $filter[] = $ad['consumer_price_amount'];
        }

        if (isset($ad['syscara_typeof'])) {
            $filter[] = $ad['syscara_typeof'];
        }

        if (isset($ad['specifics_num_seats'])) {
            $filter[] = $ad['specifics_num_seats'];
        }

        $filter = array_filter($filter, static fn ($value) => '' !== (string) $value); // remove empty fields

        if (isset($ad['vehicle_make'])) {
            $this->filters['make'][$ad['vehicle_make']] = [
                'label' => $ad['vehicle_make'],
                'key' => str_replace(' ', '_', $ad['vehicle_make']),
                'count' => (isset($this->filters['make'][$ad['vehicle_make']]['count']) ? $this->filters['make'][$ad['vehicle_make']]['count'] + 1 : 1),
            ];
        }

        if (isset($ad['specifics_exterior_color'])) {
            $this->filters['colors'][$ad['specifics_exterior_color']] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['specifics_exterior_color']['options'][$ad['specifics_exterior_color']],
                'key' => $ad['specifics_exterior_color'],
                'count' => (isset($this->filters['colors'][$ad['specifics_exterior_color']]['count']) ? $this->filters['colors'][$ad['specifics_exterior_color']]['count'] + 1 : 1),
            ];
        }

        if (isset($ad['vehicle_class'])) {
            $this->filters['class'][$ad['vehicle_class']] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['vehicle_class']['options'][$ad['vehicle_class']],
                'key' => $ad['vehicle_class'],
                'count' => (isset($this->filters['class'][$ad['vehicle_class']]['count']) ? $this->filters['class'][$ad['vehicle_class']]['count'] + 1 : 1),
            ];
        }

        if (isset($ad['vehicle_model'])) {
            $this->filters['vehicle_model'][$ad['vehicle_model']] = [
                'label' => $ad['vehicle_model'],
                'key' => str_replace([' ', '\'', '.'], ['_', '', ''], $ad['vehicle_model']),
                'count' => (isset($this->filters['vehicle_model'][$ad['vehicle_model']]['count']) ? $this->filters['vehicle_model'][$ad['vehicle_model']]['count'] + 1 : 1),
            ];
        }

        if (isset($ad['vehicle_category'])) {
            $this->filters['categories'][$ad['vehicle_category']] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['vehicle_category']['options'][$ad['vehicle_category']],
                'key' => $ad['vehicle_category'],
                'count' => (isset($this->filters['categories'][$ad['vehicle_category']]['count']) ? $this->filters['categories'][$ad['vehicle_category']]['count'] + 1 : 1),
            ];
        }

        if (isset($ad['specifics_fuel'])) {
            $this->filters['fuelType'][$ad['specifics_fuel']] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['specifics_fuel']['options'][$ad['specifics_fuel']],
                'key' => $ad['specifics_fuel'],
                'count' => (isset($this->filters['fuelType'][$ad['specifics_fuel']]['count']) ? $this->filters['fuelType'][$ad['specifics_fuel']]['count'] + 1 : 1),
            ];
        }

        if (isset($ad['specifics_gearbox'])) {
            $this->filters['gearbox'][$ad['specifics_gearbox']] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['specifics_gearbox']['options'][$ad['specifics_gearbox']],
                'key' => $ad['specifics_gearbox'],
                'count' => (isset($this->filters['gearbox'][$ad['specifics_gearbox']]['count']) ? $this->filters['gearbox'][$ad['specifics_gearbox']]['count'] + 1 : 1),
            ];
        }

        if (isset($ad['specifics_usage_type'])) {
            $this->filters['usageType'][$ad['specifics_usage_type']] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['specifics_usage_type']['options'][$ad['specifics_usage_type']],
                'key' => $ad['specifics_usage_type'],
                'count' => (isset($this->filters['usageType'][$ad['specifics_usage_type']]['count']) ? $this->filters['usageType'][$ad['specifics_usage_type']]['count'] + 1 : 1),
            ];
        }

        if (isset($ad['specifics_condition'])) {
            $this->filters['specifics_condition'][$ad['specifics_condition']] = [
                'label' => $GLOBALS['TL_LANG'][$this->strTable]['specifics_condition']['options'][$ad['specifics_condition']],
                'key' => $ad['specifics_condition'],
                'count' => (isset($this->filters['specifics_condition'][$ad['specifics_condition']]['count']) ? $this->filters['specifics_condition'][$ad['specifics_condition']]['count'] + 1 : 1),
            ];
        }

        if (isset($ad['consumer_price_amount'])) {
            $this->filters['consumer_price_amount'][$ad['consumer_price_amount']] = [
                'label' => $ad['consumer_price_amount'],
                'key' => $ad['consumer_price_amount'],
                'count' => (isset($this->filters['consumer_price_amount'][$ad['consumer_price_amount']]['count']) ? $this->filters['consumer_price_amount'][$ad['consumer_price_amount']]['count'] + 1 : 1),
            ];
        }

        if (isset($ad['syscara_typeof'])) {
            $this->filters['syscara_typeof'][$ad['syscara_typeof']] = [
                'label' => $ad['syscara_typeof'],
                'key' => str_replace(' ', '_', $ad['syscara_typeof']),
            ];
        }

        if (isset($ad['specifics_num_seats'])) {
            $this->filters['specifics_num_seats'][$ad['specifics_num_seats']] = [
                'label' => $ad['specifics_num_seats'],
                'key' => $ad['specifics_num_seats'],
                'count' => (isset($this->filters['specifics_num_seats'][$ad['specifics_num_seats']]['count']) ? $this->filters['specifics_num_seats'][$ad['specifics_num_seats']]['count'] + 1 : 1),
            ];
        }

        return str_replace(['\'', '.'], '', implode(' ', $filter));
    }
}
