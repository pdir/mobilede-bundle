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

namespace Pdir\MobileDeBundle\EventListener;

use Contao\BackendTemplate;
use Contao\BackendUser;
use Contao\Controller;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\Database;
use Contao\DataContainer;
use Contao\System;
use Pdir\MobileDeBundle\Controller\ContentElement\VehicleListController;
use Pdir\MobileDeBundle\Controller\ContentElement\VehicleReaderController;
use Pdir\MobileDeBundle\Import\VehicleImporterInterface;
use Pdir\MobileDeBundle\Model\VehicleAccountModel;
use Pdir\MobileDeBundle\Vehicle\VehicleRenderer;
use Pdir\MobileDeBundle\Module\MobileDeSetup;
use Pdir\MobileDeBundle\Util\WhereClauseValidator;
use Pdir\MobileDeSyncBundle\Module\Sync;
use Symfony\Component\DependencyInjection\Attribute\TaggedIterator;

class DataContainerListener
{
    /**
     * @param iterable<VehicleImporterInterface> $importers
     */
    public function __construct(
        #[TaggedIterator(VehicleImporterInterface::TAG)]
        private readonly iterable $importers = [],
    ) {
    }

    use ListenerHelperTrait;

    /**
     * builds the account options
     */
    #[AsCallback(table: 'tl_content', target: 'fields.pdirVehicleFilterByAccount.options')]
    public function getContentVehicleAccountOptions(DataContainer|null $dc = null): array
    {
        return $this->buildVehicleAccountOptions(true);
    }

    /**
     * The custom SQL condition may only be changed by administrators.
     */
    #[AsCallback(table: 'tl_content', target: 'config.onload')]
    public function restrictWhereField(DataContainer|null $dc = null): void
    {
        $user = BackendUser::getInstance();

        if (!$user->isAdmin) {
            $GLOBALS['TL_DCA']['tl_content']['fields']['pdirVehicleFilterWhere']['eval']['readonly'] = true;
        }
    }

    /**
     * Validates the custom SQL condition of the vehicle list.
     */
    #[AsCallback(table: 'tl_content', target: 'fields.pdirVehicleFilterWhere.save')]
    public function validateWhere(mixed $value, DataContainer $dc): mixed
    {
        $user = BackendUser::getInstance();

        // Non-admins must not change the condition
        if (!$user->isAdmin && (string) $value !== (string) ($dc->activeRecord->pdirVehicleFilterWhere ?? '')) {
            throw new \RuntimeException($GLOBALS['TL_LANG']['tl_content']['pdirVehicleFilterWhereAdminOnly'] ?? 'Only administrators may change this condition.');
        }

        $where = trim(html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ('' === $where) {
            return $value;
        }

        // Insert tags are replaced at runtime and validated again
        $where = preg_replace('/{{[^{}]*}}/', "''", $where);
        $validator = new WhereClauseValidator(Database::getInstance()->getFieldNames('tl_vehicle'));

        if (null !== ($error = $validator->validate($where))) {
            throw new \RuntimeException(sprintf($GLOBALS['TL_LANG']['tl_content']['pdirVehicleFilterWhereInvalid'] ?? 'Invalid condition: %s', $error));
        }

        return $value;
    }

    /**
     * Shows the template fields of the selected renderer (Twig or legacy).
     */
    #[AsCallback(table: 'tl_content', target: 'config.onload')]
    public function adjustRendererPalettes(DataContainer|null $dc = null): void
    {
        if (null === $dc || !$dc->id) {
            return;
        }

        $record = $dc->getCurrentRecord();

        if (!\is_array($record) || !\in_array($record['type'] ?? null, [VehicleListController::TYPE, VehicleReaderController::TYPE], true)) {
            return;
        }

        $palette = &$GLOBALS['TL_DCA']['tl_content']['palettes'][$record['type']];

        if (VehicleRenderer::isTwig($record)) {
            // The Twig variants are selected in the customTpl field
            $palette = str_replace(',pdir_md_listTemplate,pdir_md_itemTemplate', '', $palette);

            return;
        }

        if (VehicleListController::TYPE === $record['type']) {
            $palette = str_replace(',customTpl', '', $palette);

            return;
        }

        // Legacy reader: offer the legacy templates (ce_mobilede_reader_*)
        $GLOBALS['TL_DCA']['tl_content']['fields']['customTpl']['options_callback'] = static fn (): array => Controller::getTemplateGroup('ce_mobilede_reader_', [], 'ce_mobilede_reader');
    }

    /**
     * builds the list template options
     */
    #[AsCallback(table: 'tl_content', target: 'fields.pdir_md_listTemplate.options')]
    public function getListTemplates(DataContainer $dc): array
    {
        return $this->getElementsTemplates($dc);
    }

    /**
     * builds the item template options
     */
    #[AsCallback(table: 'tl_content', target: 'fields.pdir_md_itemTemplate.options')]
    public function getItemTemplates(DataContainer $dc): array
    {
        return $this->getElementsTemplates($dc, 'item');
    }

    /**
     * Get elements templates.
     *
     * @param string $strTmpl
     */
    public function getElementsTemplates(DataContainer $dc, $strTmpl = 'list'): array
    {
        return Controller::getTemplateGroup('ce_mobilede_'.$strTmpl);
    }

    #[AsCallback(table: 'tl_vehicle', target: 'list.global_operations.toolbar.button')]
    public function renderToolbar(): string
    {
        $template = new BackendTemplate('be_vehicle_toolbar');

        System::loadLanguageFile('modules');

        $template->strBundleName = $GLOBALS['TL_LANG']['MOD']['vehicle'][0];
        $template->strBundleGreeting = sprintf($GLOBALS['TL_LANG']['MOD']['vehicle']['greeting'], $template->strBundleName);
        $template->version = MobileDeSetup::VERSION;
        $template->arrButtons = $GLOBALS['TL_LANG']['MOD']['vehicle']['buttons'];
        $template->arrLinks = $GLOBALS['TL_LANG']['MOD']['vehicle']['setupLinks'];
        $template->extMode = MobileDeSetup::MODE;
        $template->requestToken = System::getContainer()->get('contao.csrf.token_manager')->getDefaultTokenValue();
        $template->isAdmin = BackendUser::getInstance()->isAdmin;

        if (class_exists(Sync::class)) {
            $template->extMode = Sync::MODE;
            $template->syncVersion = Sync::SYNC_VERSION;
        }

        // The manual import runs the importers of all installed import bundles (mobile.de, Syscara, …)
        $router = System::getContainer()->get('router');
        $template->importUrl = '';

        if ($this->hasImporters()) {
            $template->extMode = 'FULL';
            $template->importUrl = $router->generate('pdir_vehicle_backend_import');
        } elseif (class_exists(Sync::class)) {
            // mobile.de sync bundle without VehicleImporterInterface (before 3.10)
            $template->importUrl = $router->generate('contao_backend').'/vehicle_import';
        }

        $template->arrEditions = [
            'free' => [
                'price' => 0,
            ],
            'mobileDeSync' => [
                'price' => 199,
                'product_link' => 'https://pdir.de/mobilede.html',
            ],
            'sysCaraSync' => [
                'price' => 199,
                'product_link' => 'https://pdir.de/mobilede.html',
            ],
        ];

        $template->arrLANG = $GLOBALS['TL_LANG']['MOD']['vehicle'];

        return $template->parse();
    }

    private function hasImporters(): bool
    {
        foreach ($this->importers as $importer) {
            return true;
        }

        return false;
    }

    #[AsCallback(table: 'tl_vehicle', target: 'list.label.label')]
    public function listLabel(array $row, string $label, DataContainer $dc, array $arrLabels): array
    {
        $account = VehicleAccountModel::findById($row['account']);

        if (null !== $account) {
            $arrLabels[5] = $account->description;
        }

        return $arrLabels;
    }

    /**
     * builds the account options
     */
    #[AsCallback(table: 'tl_vehicle', target: 'fields.account.options')]
    public function getVehicleVehicleAccountOptions(DataContainer|null $dc = null): array
    {
        return $this->buildVehicleAccountOptions();
    }
}
