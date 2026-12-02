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

namespace Pdir\MobileDeBundle\Util;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Encodes vehicle data for the HTML output.
 *
 * Vehicle data is imported from external APIs (mobile.de, SysCara) and therefore
 * must be treated as untrusted. Plain values are HTML encoded, rich text fields
 * are sanitized and insert tags are always encoded, so they are not executed by
 * the Contao insert tag parser.
 */
final class VehicleDataEncoder
{
    /**
     * Elements that are removed from imported descriptions incl. their content.
     */
    private const DROPPED_MEDIA_ELEMENTS = ['img', 'picture', 'source', 'video', 'audio', 'track'];

    /**
     * Fields that contain rich text (HTML).
     */
    public const HTML_FIELDS = ['htmlDescription', 'vehicle_free_text'];

    private static HtmlSanitizer|null $sanitizer = null;

    /**
     * Encodes a raw database row of tl_vehicle.
     *
     * Serialized and JSON values are left untouched, because they are decoded
     * later on. Their decoded values have to be encoded with encodeValue().
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function encodeRow(array $row): array
    {
        foreach ($row as $key => $value) {
            if (!\is_string($value) || '' === $value) {
                continue;
            }

            if (\in_array($key, self::HTML_FIELDS, true)) {
                $row[$key] = self::formatRichText($value);
                continue;
            }

            if (self::isStructured($value)) {
                continue;
            }

            $row[$key] = self::escape($value);
        }

        return $row;
    }

    /**
     * Recursively encodes all string values of arrays and objects.
     */
    public static function encodeValue(mixed $value): mixed
    {
        if (\is_string($value)) {
            return self::escape($value);
        }

        if (\is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::encodeValue($item);
            }

            return $value;
        }

        if ($value instanceof \stdClass) {
            foreach (get_object_vars($value) as $key => $item) {
                $value->{$key} = self::encodeValue($item);
            }

            return $value;
        }

        return $value;
    }

    /**
     * HTML encodes a string and encodes insert tags. Existing entities are not
     * double encoded, because Contao stores back end input already encoded.
     */
    public static function escape(string|null $value): string
    {
        if (null === $value || '' === $value) {
            return '';
        }

        return self::encodeInsertTags(htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8', false));
    }

    /**
     * Formats a rich text field: HTML is sanitized, plain text (e.g. from the
     * SysCara import) is encoded and its line breaks are converted to <br>.
     */
    public static function formatRichText(string|null $value): string
    {
        if (null === $value || '' === $value) {
            return '';
        }

        if (self::containsHtml($value)) {
            return self::sanitizeHtml($value);
        }

        $text = str_replace(["\r\n", "\r"], "\n", trim($value));

        return nl2br(self::escape($text), false);
    }

    /**
     * Returns true if the value contains HTML tags or comments. Texts like
     * "Breite <2,3m" are not considered HTML.
     */
    public static function containsHtml(string $value): bool
    {
        return 1 === preg_match('#<(/?[a-z][a-z0-9]*(\s[^<>]*)?/?|!--)>#i', $value);
    }

    /**
     * Removes dangerous markup (scripts, event handlers, javascript: URLs, …).
     */
    public static function sanitizeHtml(string|null $html): string
    {
        if (null === $html || '' === $html) {
            return '';
        }

        if (null === self::$sanitizer) {
            $config = (new HtmlSanitizerConfig())
                ->allowSafeElements()
                ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
                ->allowRelativeLinks()
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->withMaxInputLength(-1)
            ;

            // Media of imported descriptions would be loaded from third-party servers
            // (IP addresses of the visitors, tracking pixels) and have no alternative text
            foreach (self::DROPPED_MEDIA_ELEMENTS as $element) {
                $config = $config->dropElement($element);
            }

            self::$sanitizer = new HtmlSanitizer($config);
        }

        return self::encodeInsertTags(self::$sanitizer->sanitize($html));
    }

    /**
     * Returns the URL if it uses the http(s) scheme, otherwise an empty string.
     */
    public static function safeUrl(string|null $url): string
    {
        if (null === $url || '' === trim($url)) {
            return '';
        }

        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if (!preg_match('#^https?://#i', $url)) {
            return '';
        }

        return self::escape($url);
    }

    public static function encodeInsertTags(string $value): string
    {
        return str_replace(['{{', '}}'], ['&#123;&#123;', '&#125;&#125;'], $value);
    }

    private static function isStructured(string $value): bool
    {
        // Serialized PHP values (arrays, strings, booleans, integers) or JSON documents
        return 1 === preg_match('/^(a:\d+:\{|s:\d+:"|b:[01];|i:-?\d+;|N;)/', $value)
            || 1 === preg_match('/^\s*[\[{]/', $value) && null !== json_decode($value, true);
    }
}
