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

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\Database;
use Contao\StringUtil;
use Pdir\MobileDeBundle\Util\VehicleDataEncoder;

class HooksListener
{
    /**
     * Fields that must not be exposed via the insert tag.
     */
    private const PROTECTED_FIELDS = ['dealer_price_amount'];

    #[AsHook('parseFrontendTemplate')]
    public function parseFrontendTemplate($strContent, $strTemplate)
    {
        if (!self::isFreeEdition()) {
            return $strContent;
        }

        if ('ce_mobilede_list' === $strTemplate || 'ce_mobilede_reader' === $strTemplate) {
            // Sponsored by is only used in the free edition (rel="sponsored": the link is part of the software). If you want to remove the link, you must buy the full version at https://pdir.de/mobilede.html
            $strContent .= '<div style="text-align:center;"><br>Sponsored by: <a href="https://pdir.de/mobilede.html" rel="sponsored">Contao mobile.de Erweiterung</a></div>';
        }

        return $strContent;
    }

    /**
     * Replace the insert tag {{mobileDe::<id|alias>::<field>}}.
     */
    #[AsHook('replaceInsertTags')]
    public function onReplaceInsertTags(string $tag): bool|string
    {
        if (preg_match('/^mobileDe([bsrl]?)::/', $tag)) {
            return $this->replaceMobileDeInsertTag($tag);
        }

        return false;
    }

    /**
     * The free edition is active if none of the paid import bundles is installed.
     */
    public static function isFreeEdition(): bool
    {
        return !class_exists('Pdir\MobileDeSyncBundle\PdirMobileDeSyncBundle')
            && !class_exists('Pdir\VehicleSyscaraImportBundle\PdirVehicleSyscaraImportBundle');
    }

    private function replaceMobileDeInsertTag(string $tag): string
    {
        $parts = explode('::', $tag);

        if (!isset($parts[1], $parts[2]) || '' === $parts[1] || \in_array($parts[2], self::PROTECTED_FIELDS, true)) {
            return '';
        }

        try {
            $res = Database::getInstance()
                ->prepare("SELECT * FROM tl_vehicle WHERE (id=? OR alias=?) AND published='1'")
                ->limit(1)
                ->execute(ctype_digit($parts[1]) ? (int) $parts[1] : 0, $parts[1])
            ;

            $ad = $res->fetchAssoc();

            if (!\is_array($ad) || !isset($ad[$parts[2]]) || '' === (string) $ad[$parts[2]]) {
                return '';
            }

            $value = (string) $ad[$parts[2]];

            if (\in_array($parts[2], VehicleDataEncoder::HTML_FIELDS, true)) {
                return VehicleDataEncoder::formatRichText($value);
            }

            // Return serialized values as comma separated list
            $array = StringUtil::deserialize($value);

            if (\is_array($array)) {
                return VehicleDataEncoder::escape(implode(', ', array_filter($array, \is_scalar(...))));
            }

            return VehicleDataEncoder::escape($value);
        } catch (\RuntimeException) {
            // property of ad item not found
        }

        return '';
    }
}
