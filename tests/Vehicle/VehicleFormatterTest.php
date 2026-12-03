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
namespace Pdir\MobileDeBundle\Tests\Vehicle;

use Pdir\MobileDeBundle\Vehicle\VehicleFilterBuilder;
use Pdir\MobileDeBundle\Vehicle\VehicleFormatter;
use PHPUnit\Framework\TestCase;

class VehicleFormatterTest extends TestCase
{
    private array|null $backupLang = null;

    protected function setUp(): void
    {
        $this->backupLang = $GLOBALS['TL_LANG'] ?? null;

        $GLOBALS['TL_LANG']['MSC']['decimalSeparator'] = ',';
        $GLOBALS['TL_LANG']['MSC']['thousandsSeparator'] = '.';
        $GLOBALS['TL_LANG']['pdirMobileDe']['gross_price_label'] = 'inkl. %s MwSt.';
        $GLOBALS['TL_LANG']['pdirMobileDe']['net_price_label'] = 'zzgl. %s MwSt.';
        $GLOBALS['TL_LANG']['pdirMobileDe']['field_keys']['power'] = 'Leistung';
        $GLOBALS['TL_LANG']['pdirMobileDe']['field_keys']['fuel-type'] = 'Kraftstoff';
        $GLOBALS['TL_LANG']['pdirMobileDe']['fuel_consumption_disclaimer'] = '<sup>1</sup> Hinweis';
        $GLOBALS['TL_LANG']['pdirMobileDe']['co2costs_description'] = '<sup>2</sup> Zeitraum %s bis %s';
        $GLOBALS['TL_LANG']['pdirMobileDe']['co2costs_low_basePrice'] = 'niedrig %s €/t';
        $GLOBALS['TL_LANG']['tl_vehicle']['specifics_fuel'] = ['Kraftstoffart', '', 'options' => ['DIESEL' => 'Diesel']];
        $GLOBALS['TL_LANG']['tl_vehicle']['specifics_exterior_color']['options'] = ['BLACK' => 'Schwarz'];
        $GLOBALS['TL_LANG']['tl_vehicle']['features']['options'] = ['ABS' => 'ABS'];
    }

    protected function tearDown(): void
    {
        if (null === $this->backupLang) {
            unset($GLOBALS['TL_LANG']);
        } else {
            $GLOBALS['TL_LANG'] = $this->backupLang;
        }
    }

    public function testFormatsPricesWithBothVatFormats(): void
    {
        $formatter = new VehicleFormatter();

        foreach (['19', '0.19', '0,19'] as $vat) {
            $price = $formatter->formatPrice(['consumer_price_amount' => '11900', 'price_currency' => 'EUR', 'price_vat_rate' => $vat]);

            $this->assertSame('11.900,00 EUR', $price['gross']);
            $this->assertSame('10.000,00 EUR', $price['net']);
            $this->assertSame('inkl. 19 % MwSt.', $price['grossLabel']);
        }

        $price = $formatter->formatPrice(['consumer_price_amount' => '5000', 'price_currency' => '', 'price_vat_rate' => null, 'pseudo_price' => '0']);

        $this->assertSame('5.000,00 EUR', $price['gross']);
        $this->assertSame('', $price['net'], 'No net price without VAT rate');
        $this->assertSame('', $price['pseudo'], 'A pseudo price of 0 is not shown');
    }

    public function testFormatsFactsAndOptionLabels(): void
    {
        $facts = (new VehicleFormatter())->formatFacts([
            'vehicle_make' => 'BMW',
            'specifics_power' => '100',
            'specifics_mileage' => '12345',
            'specifics_fuel' => 'DIESEL',
            'specifics_first_registration' => '2019-05',
        ]);

        $this->assertSame('make', array_key_first($facts));
        $this->assertSame('100 kW (136 PS)', $facts['power']['value']);
        $this->assertSame('Leistung', $facts['power']['label']);
        $this->assertSame('12.345 km', $facts['mileage']['value']);
        $this->assertSame('Diesel', $facts['fuel']['value']);
        $this->assertSame('05/2019', $facts['firstRegistration']['value']);
    }

    public function testEncodesInsertTagsButNotHtml(): void
    {
        $item = (new VehicleFormatter())->formatListItem([
            'id' => '1',
            'alias' => 'bmw',
            'name' => 'BMW <b>{{date}}</b>',
            'vehicle_make' => '{{env::path}}',
        ]);

        // HTML is encoded by Twig, insert tags must never be executed
        $this->assertSame("BMW <b>{\u{200B}{date}\u{200B}}</b>", $item['name']);
        $this->assertSame("{\u{200B}{env::path}\u{200B}}", $item['facets']['make']);
        $this->assertSame("BMW <b>{\u{200B}{date}\u{200B}}</b>", $item['data']['name']);
        $this->assertStringNotContainsString('{{', $item['name']);
    }

    public function testSanitizesTheDescription(): void
    {
        $formatter = new VehicleFormatter();

        $this->assertSame('<p>Text</p>', $formatter->formatDescription(['htmlDescription' => '<p onclick="x()">Text</p><script>alert(1)</script>']));
        $this->assertSame("Zeile 1<br>\nZeile &lt;2&gt;", $formatter->formatDescription(['vehicle_free_text' => "Zeile 1\r\nZeile <2>"]));
    }

    public function testNormalizesApiImagesAndRejectsUnsafeUrls(): void
    {
        $formatter = new VehicleFormatter();

        $xml = serialize(['images' => ['image' => [
            ['representation' => [
                ['@size' => 'L', '@url' => 'http://img.example.com/1_L.jpg'],
                ['@size' => 'XL', '@url' => 'https://img.example.com/1$_27.JPG'],
                ['@size' => 'S', '@url' => 'javascript:alert(1)'],
            ]],
        ]]]);

        $this->assertSame([[
            'l' => 'https://img.example.com/1_L.jpg',
            'xl' => 'https://img.example.com/1$_27.JPG',
            'xxl' => 'https://img.example.com/1$_57.JPG',
        ]], $formatter->getApiImages(['api_images' => $xml]));

        $search = serialize([['S' => 'https://img.example.com/2_s.jpg', 'XL' => 'data:image/png;base64,AAA']]);

        $this->assertSame([['s' => 'https://img.example.com/2_s.jpg']], $formatter->getApiImages(['api_images' => $search]));
    }

    public function testFormatsEnvironmentValues(): void
    {
        $environment = (new VehicleFormatter())->formatEnvironment([
            'emission_fuel_consumption_co2_emission' => '120.0',
            'emission_fuel_consumption_combined' => '4.5',
            'emission_co2_class' => 'c',
            'emission_co2_class_discharged' => '',
            'cost_model_co2costs_low_accumulated' => '1200',
            'cost_model_co2costs_low_basePrice' => '50',
            'cost_model_time_frame_from' => '<b>2025</b>',
            'cost_model_time_frame_till' => '2034',
        ]);

        $this->assertFalse($environment['hybrid']);
        $this->assertSame('120', $environment['values']['co2Emission']['value']);
        $this->assertSame('C', $environment['co2Class']['value']);
        $this->assertNull($environment['co2Class']['discharged']);
        $this->assertSame('4,5', $environment['fuelConsumption']['items'][0]['value']);
        $this->assertSame('1.200 €', $environment['co2Costs']['low']['value']);
        $this->assertSame('<sup>1</sup> Hinweis', $environment['footnotes'][1]);

        // Imported values in the footnotes (which contain HTML) must be encoded
        $this->assertSame('<sup>2</sup> Zeitraum &lt;b&gt;2025&lt;/b&gt; bis 2034', $environment['footnotes'][2]);
    }

    public function testSkipsEmptyWltpValues(): void
    {
        $formatter = new VehicleFormatter();
        $environment = $formatter->formatEnvironment([
            'wltp_electric_range' => '0',
            'wltp_consumption_fuel_combined_weighted' => '0.00',
            'wltp_consumption_power_combined_weighted' => '0',
        ]);

        $this->assertSame([], $environment['values']);
        $this->assertSame([], $environment['footnotes']);

        $environment = $formatter->formatEnvironment([
            'hybrid_plugin' => '1',
            'wltp_electric_range' => '62',
            'wltp_consumption_fuel_combined_weighted' => '1.4',
            'wltp_consumption_power_combined_weighted' => '18.2',
        ]);

        $this->assertSame('62,0', $environment['values']['wltpElectricRange']['value']);
        $this->assertSame('1,4', $environment['values']['wltpConsumptionFuelCombinedWeighted']['value']);
        $this->assertSame('18,2', $environment['values']['wltpConsumptionPowerCombinedWeighted']['value']);
    }

    public function testDetectsPluginHybrids(): void
    {
        $formatter = new VehicleFormatter();

        $this->assertTrue($formatter->isPluginHybrid(['hybrid_plugin' => '1']));
        $this->assertTrue($formatter->isPluginHybrid(['features' => serialize(['ABS', 'HYBRID_PLUGIN'])]));
        $this->assertFalse($formatter->isPluginHybrid(['features' => serialize(['ABS'])]));
    }

    public function testFormatsTheSellerSafely(): void
    {
        $seller = (new VehicleFormatter())->formatSeller(['sellerInfo' => json_encode([
            'companyName' => 'Autohaus {{date}}',
            'email' => 'invalid mail',
            'homepage' => 'javascript:alert(1)',
            'dealerLogo' => ['xl' => 'https://example.com/logo.png'],
            'phones' => [['internationalPrefix' => '49', 'nationalPrefix' => '30', 'number' => '123 45"6']],
        ])]);

        $this->assertSame("Autohaus {\u{200B}{date}\u{200B}}", $seller['companyName']);
        $this->assertSame('', $seller['email']);
        $this->assertSame('', $seller['homepage']);
        $this->assertSame('https://example.com/logo.png', $seller['logo']);
        $this->assertSame('+4930123456', $seller['phones'][0]['tel']);
    }

    public function testBuildsFilters(): void
    {
        $formatter = new VehicleFormatter();
        $items = array_map($formatter->formatListItem(...), [
            ['vehicle_make' => 'VW', 'specifics_exterior_color' => 'BLACK', 'consumer_price_amount' => '10000'],
            ['vehicle_make' => 'BMW', 'specifics_exterior_color' => 'BLACK', 'consumer_price_amount' => '25000'],
            ['vehicle_make' => 'BMW', 'consumer_price_amount' => ''],
        ]);

        $filters = (new VehicleFilterBuilder($formatter))->build($items);

        $this->assertSame(['BMW', 'VW'], array_column($filters['selects']['make'], 'value'));
        $this->assertSame(2, $filters['selects']['make'][0]['count']);
        $this->assertSame([['value' => 'BLACK', 'label' => 'Schwarz', 'count' => 2]], $filters['checkboxes']['color']);
        $this->assertSame(['min' => 10000, 'max' => 25000], $filters['ranges']['price']);
        $this->assertArrayNotHasKey('power', $filters['ranges']);
    }
}
