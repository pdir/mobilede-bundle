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
use Contao\CoreBundle\Exception\PageNotFoundException;
use Contao\CoreBundle\Routing\ResponseContext\HtmlHeadBag\HtmlHeadBag;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContextAccessor;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\CoreBundle\String\HtmlDecoder;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\Input;
use Contao\StringUtil;
use Contao\System;
use Pdir\MobileDeBundle\Elements\ReaderElement;
use Pdir\MobileDeBundle\Module\MobileDeSetup;
use Pdir\MobileDeBundle\Vehicle\VehicleFinder;
use Pdir\MobileDeBundle\Vehicle\VehicleFormatter;
use Pdir\MobileDeBundle\Vehicle\VehicleImageFactory;
use Pdir\MobileDeBundle\Vehicle\VehicleRenderer;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vehicle detail page. Shows every published vehicle, unless the element is
 * restricted to an account, so one detail page can serve lists of several accounts.
 */
#[AsContentElement(VehicleReaderController::TYPE, category: 'includes', template: 'content_element/vehicle_reader')]
class VehicleReaderController extends AbstractContentElementController
{
    public const TYPE = 'mobileDeReader';

    public function __construct(
        private readonly VehicleFinder $finder,
        private readonly VehicleFormatter $formatter,
        private readonly VehicleImageFactory $imageFactory,
        private readonly TokenChecker $tokenChecker,
        private readonly ResponseContextAccessor $responseContextAccessor,
        private readonly HtmlDecoder $htmlDecoder,
    ) {
    }

    public function __invoke(Request $request, ContentModel $model, string $section, array|null $classes = null): Response
    {
        // Legacy elements and the back end wildcard are rendered by the old content element
        if (!VehicleRenderer::isTwig($model) || $this->isBackendScope($request)) {
            $this->tagResponse($model);
            $model->customTpl = VehicleRenderer::toLegacyTemplate((string) $model->customTpl, 'ce_mobilede_reader');

            return new Response((new ReaderElement($model, $section))->generate());
        }

        // Variants of the legacy reader templates cannot be used with Twig
        $model->customTpl = VehicleRenderer::toTwigTemplate((string) $model->customTpl, 'vehicle_reader');

        return parent::__invoke($request, $model, $section, $classes);
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        System::loadLanguageFile('tl_vehicle');
        System::loadLanguageFile('default');

        $input = $this->getContaoAdapter(Input::class);
        $alias = $input->get('auto_item') ?? $input->get('ad');

        if (!\is_string($alias) || '' === $alias) {
            throw new PageNotFoundException('Page not found: '.$request->getUri());
        }

        $account = (int) $model->pdirVehicleFilterByAccount;
        $row = $this->finder->findByAlias($alias, $this->tokenChecker->isPreviewMode(), $account > 0 ? [$account] : []);

        if (null === $row) {
            throw new PageNotFoundException('Page not found: '.$request->getUri());
        }

        $size = StringUtil::deserialize($model->size, true) ?: null;
        $lightbox = (bool) $model->fullsize;
        $vehicle = $this->formatter->formatDetail($row);
        $vehicle['figures'] = $this->imageFactory->createFigures($row, $size, $lightbox);
        $vehicle['ground_plan'] = $this->imageFactory->createGroundPlan($row, $size, $lightbox);

        $template->set('vehicle', $vehicle);
        $template->set('form', (int) $model->pdirVehicleReaderForm);
        $template->set('settings', [
            'add_css' => !$model->pdir_md_removeModuleCss,
            'add_js' => !$model->pdir_md_removeModuleJs,
        ]);
        $template->set('debug', $model->pdir_md_enableDebugMode && $this->tokenChecker->hasBackendUser() ? [
            'version' => MobileDeSetup::VERSION,
            'data' => $vehicle['data'],
        ] : null);

        $this->addPageMetadata($row);
        $this->tagResponse(['contao.db.tl_vehicle.'.$row['id']]);

        return $template->getResponse();
    }

    /**
     * Overwrites the page title and description with the vehicle data.
     *
     * @param array<string, mixed> $row
     */
    private function addPageMetadata(array $row): void
    {
        $responseContext = $this->responseContextAccessor->getResponseContext();

        if (!$responseContext?->has(HtmlHeadBag::class)) {
            return;
        }

        $htmlHeadBag = $responseContext->get(HtmlHeadBag::class);
        $title = $this->htmlDecoder->inputEncodedToPlainText((string) ($row['name'] ?? ''), true);

        if ('' !== $title) {
            $htmlHeadBag->setTitle($title);
        }

        $description = (string) ($row['vehicle_free_text'] ?? '') ?: (string) ($row['htmlDescription'] ?? '');
        $description = $this->htmlDecoder->htmlToPlainText(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' ', $description), true);
        $description = trim((string) preg_replace('/\s+/u', ' ', $description));

        if ('' !== $description) {
            $htmlHeadBag->setMetaDescription(StringUtil::substr($description, 320));
        }
    }
}
