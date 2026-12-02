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
namespace Pdir\MobileDeBundle\Tests\Util;

use Pdir\MobileDeBundle\Util\VehicleDataEncoder;
use PHPUnit\Framework\TestCase;

class VehicleDataEncoderTest extends TestCase
{
    public function testEscapesPlainValuesAndInsertTags(): void
    {
        $this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', VehicleDataEncoder::escape('<script>alert(1)</script>'));
        $this->assertSame('&#123;&#123;env::path&#125;&#125;', VehicleDataEncoder::escape('{{env::path}}'));
        $this->assertSame('A &amp; B', VehicleDataEncoder::escape('A &amp; B'), 'Existing entities are not double encoded');
    }

    public function testSanitizesHtml(): void
    {
        $html = VehicleDataEncoder::sanitizeHtml('<p onclick="x()">Text <strong>bold</strong><script>alert(1)</script><a href="javascript:alert(1)">x</a> {{date}}</p>');

        $this->assertStringContainsString('<strong>bold</strong>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('{{', $html);
    }

    public function testSafeUrl(): void
    {
        $this->assertSame('https://example.com/?a=1&amp;b=2', VehicleDataEncoder::safeUrl('https://example.com/?a=1&b=2'));
        $this->assertSame('', VehicleDataEncoder::safeUrl('javascript:alert(1)'));
        $this->assertSame('', VehicleDataEncoder::safeUrl('data:text/html,abc'));
        $this->assertSame('', VehicleDataEncoder::safeUrl(null));
    }

    public function testSanitizeHtmlRemovesMedia(): void
    {
        $html = VehicleDataEncoder::sanitizeHtml('<p>Text<img src="https://tracker.example/pixel.gif"></p><picture><source srcset="https://example.test/a.webp"><img src="a.jpg"></picture><video src="https://example.test/v.mp4"></video>');

        $this->assertSame('<p>Text</p>', $html);
    }

    public function testEncodeRowKeepsStructuredValues(): void
    {
        $serialized = serialize(['a"b', 'c']);
        $json = json_encode(['name' => '<b>']);

        $row = VehicleDataEncoder::encodeRow([
            'name' => 'BMW <b>320d</b>',
            'features' => $serialized,
            'sellerInfo' => $json,
            'htmlDescription' => '<p>ok</p><img src=x onerror=alert(1)>',
            'id' => 5,
        ]);

        $this->assertSame('BMW &lt;b&gt;320d&lt;/b&gt;', $row['name']);
        $this->assertSame($serialized, $row['features']);
        $this->assertSame($json, $row['sellerInfo']);
        $this->assertStringNotContainsString('onerror', $row['htmlDescription']);
        $this->assertSame(5, $row['id']);
    }

    public function testEncodeValueRecursively(): void
    {
        $value = VehicleDataEncoder::encodeValue(['a' => '<i>', 'b' => ['c' => '"'], 'd' => (object) ['e' => '<']]);

        $this->assertSame('&lt;i&gt;', $value['a']);
        $this->assertSame('&quot;', $value['b']['c']);
        $this->assertSame('&lt;', $value['d']->e);
    }

    public function testFormatsPlainTextWithLineBreaks(): void
    {
        $this->assertSame(
            'Breite &lt;2,3m<br>' . "\n" . 'Zweite Zeile &amp; mehr<br>' . "\n" . '&#123;&#123;date&#125;&#125;',
            VehicleDataEncoder::formatRichText("Breite <2,3m\r\nZweite Zeile & mehr\n{{date}}"),
        );
    }

    public function testFormatsHtmlWithTheSanitizer(): void
    {
        $html = VehicleDataEncoder::formatRichText("<p>Zeile 1</p>\n<p onclick=\"x()\">Zeile 2<script>alert(1)</script></p>");

        $this->assertStringContainsString('<p>Zeile 1</p>', $html);
        $this->assertStringNotContainsString('<br', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    public function testDetectsHtml(): void
    {
        $this->assertTrue(VehicleDataEncoder::containsHtml('<p>Text</p>'));
        $this->assertTrue(VehicleDataEncoder::containsHtml('Text<br>Text'));
        $this->assertTrue(VehicleDataEncoder::containsHtml('<img src="x" />'));
        $this->assertFalse(VehicleDataEncoder::containsHtml('Breite <2,3m'));
        $this->assertFalse(VehicleDataEncoder::containsHtml('a < b > c'));
        $this->assertFalse(VehicleDataEncoder::containsHtml('Zeile 1\nZeile 2'));
    }
}
