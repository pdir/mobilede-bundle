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

namespace Pdir\MobileDeBundle\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\PageModel;
use Contao\StringUtil;
use Contao\System;
use Pdir\MobileDeBundle\Elements\ListingElement;
use Pdir\MobileDeBundle\Module\MobileDeSetup;
use Pdir\MobileDeBundle\Vehicle\VehicleFilterBuilder;
use Pdir\MobileDeBundle\Vehicle\VehicleFinder;
use Pdir\MobileDeBundle\Vehicle\VehicleFormatter;
use Pdir\MobileDeBundle\Vehicle\VehicleImageFactory;
use Pdir\MobileDeBundle\Vehicle\VehicleListCriteria;
use Pdir\MobileDeBundle\Vehicle\VehicleRenderer;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Exception\ExceptionInterface;

/**
 * Vehicle list. Several accounts can be shown in one list; the detail page is
 * configured in the list element ("pdir_md_readerPage").
 */
#[AsContentElement(VehicleListController::TYPE, category: 'includes', template: 'content_element/vehicle_list')]
class VehicleListController extends AbstractContentElementController
{
    public const TYPE = 'mobileDeList';

    public function __construct(
        private readonly VehicleFinder $finder,
        private readonly VehicleFormatter $formatter,
        private readonly VehicleFilterBuilder $filterBuilder,
        private readonly VehicleImageFactory $imageFactory,
        private readonly ContentUrlGenerator $urlGenerator,
        private readonly TokenChecker $tokenChecker,
    ) {
    }

    public function __invoke(Request $request, ContentModel $model, string $section, array|null $classes = null): Response
    {
        // Legacy elements and the back end wildcard are rendered by the old content element
        if (!VehicleRenderer::isTwig($model) || $this->isBackendScope($request)) {
            $this->tagResponse($model);
            $model->customTpl = VehicleRenderer::toLegacyTemplate((string) $model->customTpl, 'ce_mobilede_list');

            return new Response((new ListingElement($model, $section))->generate());
        }

        // Variants of the legacy list templates cannot be used with Twig
        $model->customTpl = VehicleRenderer::toTwigTemplate((string) $model->customTpl, 'vehicle_list');

        // Keep the redesign when switching an existing element from legacy to Twig
        if ('' === $model->customTpl) {
            $model->customTpl = VehicleRenderer::toTwigTemplate((string) $model->pdir_md_listTemplate, 'vehicle_list');
        }

        return parent::__invoke($request, $model, $section, $classes);
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        System::loadLanguageFile('tl_vehicle');
        System::loadLanguageFile('default');

        $readerPage = $model->pdir_md_readerPage ? PageModel::findPublishedById((int) $model->pdir_md_readerPage) : null;
        $size = StringUtil::deserialize($model->size, true) ?: null;
        $onlyFilter = (bool) $model->pdir_md_only_filter;
        $rows = $this->finder->findForList(VehicleListCriteria::fromContentModel($model));
        $vehicles = [];

        foreach ($rows as $row) {
            $vehicle = $this->formatter->formatListItem($row);
            $vehicle['url'] = null !== $readerPage ? $this->generateDetailUrl($readerPage, (string) $row['alias']) : '';

            if (!$onlyFilter) {
                $vehicle['figure'] = $this->imageFactory->createFigures($row, $size, false, 1)[0] ?? null;
                $vehicle['ground_plan'] = $this->imageFactory->createGroundPlan($row, $size);
            }

            $vehicles[] = $vehicle;
        }

        $listingPage = $model->pdir_md_listingPage ? PageModel::findPublishedById((int) $model->pdir_md_listingPage) : null;

        $template->set('vehicles', $vehicles);
        $template->set('filters', $this->filterBuilder->build($vehicles));
        $template->set('settings', [
            'show_gross_price' => (bool) $model->pdir_md_show_gross_price,
            'show_net_price' => (bool) $model->pdir_md_show_net_price,
            'hide_filters' => (bool) $model->pdir_md_hideFilters,
            'open_filters' => (bool) $model->pdir_open_filter,
            'combine_filters' => (bool) $model->pdir_md_combine_filter,
            'shuffle' => (bool) $model->pdir_md_list_shuffle,
            'only_filter' => $onlyFilter,
            'eager_images' => (int) $model->pdirVehicleEagerImages,
            'per_page' => $onlyFilter ? 0 : (int) $model->pdirVehicleFilterPerPage,
            'listing_url' => null !== $listingPage ? $this->generatePageUrl($listingPage) : '',
            'ranges' => array_keys(array_filter([
                'price' => (bool) $model->pdir_md_priceSlider,
                'power' => (bool) $model->pdir_md_powerSlider,
                'mileage' => (bool) $model->pdir_md_mileageSlider,
            ])),
            'add_css' => !$model->pdir_md_removeModuleCss,
            'add_js' => !$model->pdir_md_removeModuleJs,
        ]);
        $template->set('no_result_message', $GLOBALS['TL_LANG']['pdirMobileDe']['field_keys']['noResultMessage'] ?? '');

        // Debug mode (only visible for logged in back end users)
        $template->set('debug', $model->pdir_md_enableDebugMode && $this->tokenChecker->hasBackendUser() ? [
            'version' => MobileDeSetup::VERSION,
            'count' => \count($vehicles),
            'sql' => $this->finder->buildListQuery(VehicleListCriteria::fromContentModel($model))[0],
        ] : null);

        $response = $template->getResponse();

        // Vehicles are changed by the imports, so the list must not be cached in the shared cache forever
        $this->tagResponse('contao.db.tl_vehicle');

        return $response;
    }

    private function generateDetailUrl(PageModel $page, string $alias): string
    {
        if ('' === $alias) {
            return '';
        }

        try {
            return $this->urlGenerator->generate($page, ['parameters' => '/'.$alias]);
        } catch (ExceptionInterface) {
            return '';
        }
    }

    private function generatePageUrl(PageModel $page): string
    {
        try {
            return $this->urlGenerator->generate($page);
        } catch (ExceptionInterface) {
            return '';
        }
    }
}
