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

namespace Pdir\MobileDeBundle\Controller\Backend;

use Contao\Controller;
use Contao\CoreBundle\Controller\AbstractController;
use Contao\CoreBundle\Csrf\ContaoCsrfTokenManager;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\Message;
use Contao\System;
use Pdir\MobileDeBundle\Import\VehicleImporterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\TaggedIterator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;

/**
 * Manual import in the back end: runs the importers of all installed import bundles
 * (mobile.de, Syscara, …) one after the other.
 */
#[Route('%contao.backend.route_prefix%', defaults: ['_scope' => 'backend'])]
class VehicleImportController extends AbstractController
{
    /**
     * @param iterable<VehicleImporterInterface> $importers
     */
    public function __construct(
        #[TaggedIterator(VehicleImporterInterface::TAG)]
        private readonly iterable $importers,
        private readonly ContaoCsrfTokenManager $tokenManager,
        private readonly LoggerInterface $logger,
        #[Autowire('%contao.csrf_token_name%')]
        private readonly string $tokenName,
    ) {
    }

    /**
     * Only POST requests with a valid request token of back end users with access to
     * the vehicle manager are accepted.
     */
    #[Route('/vehicle/import', name: 'pdir_vehicle_backend_import', defaults: ['_store_referrer' => false], methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        $this->initializeContaoFramework();
        $this->denyAccessUnlessGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, 'vehicle_show');

        if (!$this->tokenManager->isTokenValid(new CsrfToken($this->tokenName, (string) $request->request->get('REQUEST_TOKEN')))) {
            throw $this->createAccessDeniedException('Invalid request token.');
        }

        System::loadLanguageFile('tl_vehicle');

        // Imports with many new images can take longer than max_execution_time; the
        // import must not be aborted if the editor closes the browser tab
        if (\function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        ignore_user_abort(true);

        $messages = $GLOBALS['TL_LANG']['tl_vehicle']['messages'] ?? [];
        $count = 0;

        foreach ($this->importers as $importer) {
            ++$count;
            $label = $importer->getLabel();

            try {
                $result = $importer->importManually();
            } catch (\Throwable $e) {
                // An unexpected error of one importer must not stop the others
                $this->logger->error(\sprintf('Vehicle import %s (manual) failed: %s', $label, $e->getMessage()), ['exception' => $e]);
                Message::addError(\sprintf($messages['import-failed'] ?? '%s: %s', $label, $e->getMessage()));

                continue;
            }

            if ($result->skipped) {
                Message::addInfo(\sprintf($messages['import-skipped'] ?? '%s: skipped', $label));
            } else {
                Message::addInfo(\sprintf($messages['x-objects-of-were-imported'] ?? '%s: %s', $label, $result->vehicles));
            }

            foreach ($result->errors as $error) {
                Message::addError($label.': '.$error);
            }

            $this->logger->info(\sprintf('Vehicle import %s (manual): %d objects.', $label, $result->vehicles));
        }

        if (0 === $count) {
            Message::addError($messages['no-importer'] ?? 'No import bundle installed.');
        }

        return $this->redirect(Controller::getReferer());
    }

}
