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

use Contao\CoreBundle\Event\ContaoCoreEvents;
use Contao\CoreBundle\Event\SitemapEvent;
use Contao\Database;
use Contao\PageModel;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(ContaoCoreEvents::SITEMAP)]
class SitemapListener
{
    use ListenerHelperTrait;

    public function __invoke(SitemapEvent $event): void
    {
        $db = Database::getInstance();

        // All visible vehicle list elements with a reader page
        $elements = $db
            ->prepare("SELECT pdir_md_readerPage, pdirVehicleFilterByAccount FROM tl_content WHERE type='mobileDeList' AND pdir_md_readerPage>0 AND invisible!='1'")
            ->execute()
        ;

        $readerPages = [];

        while ($elements->next()) {
            $readerPageId = (int) $elements->pdir_md_readerPage;
            $account = (int) $elements->pdirVehicleFilterByAccount;

            // 0 = all accounts
            if (!isset($readerPages[$readerPageId]) || 0 === $account) {
                $readerPages[$readerPageId] = 0 === $account ? [0] : [];
            }

            if (0 !== $account && !\in_array(0, $readerPages[$readerPageId], true)) {
                $readerPages[$readerPageId][] = $account;
            }
        }

        if ([] === $readerPages) {
            return;
        }

        $rootPageIds = $event->getRootPageIds();
        $added = [];

        foreach ($readerPages as $readerPageId => $accounts) {
            $readerPage = PageModel::findPublishedById($readerPageId);

            // Skip pages which are not part of the current sitemap or must not be indexed
            if (
                null === $readerPage
                || 'noindex,nofollow' === $readerPage->robots
                || 'noindex,follow' === $readerPage->robots
                || ([] !== $rootPageIds && !\in_array((int) $readerPage->loadDetails()->rootId, array_map('intval', $rootPageIds), true))
            ) {
                continue;
            }

            $query = "SELECT alias, account FROM tl_vehicle WHERE published='1' AND alias!=''";

            if (!\in_array(0, $accounts, true)) {
                $query .= ' AND account IN ('.implode(',', array_map('intval', $accounts)).')';
            }

            $vehicles = $db->prepare($query)->execute();

            while ($vehicles->next()) {
                $url = $this->getReaderPageLink($vehicles->alias, $readerPageId, true);

                if (null === $url || isset($added[$url])) {
                    continue;
                }

                $added[$url] = true;
                $event->addUrlToDefaultUrlSet($url);
            }
        }
    }
}
