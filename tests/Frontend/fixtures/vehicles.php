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

/*
 * Fictitious vehicles (rows of tl_vehicle) for the frontend tests.
 *
 * Expected values in the tests (tests/Frontend/specs) depend on this data:
 * - 6 vehicles, makes BMW (2), VW (2), Audi (1), Skoda (1)
 * - prices 12.900 – 45.000 €, power 70 – 210 kW, mileage 1.000 – 160.000 km
 * - colors BLACK (3), WHITE (2), BLUE (1)
 */

$images = static fn (string $alias, int $count): string => serialize(array_map(
    static fn (int $i) => [
        'l' => "https://img.example.test/$alias-$i-l.jpg",
        'xl' => "https://img.example.test/$alias-$i-xl.jpg",
    ],
    range(1, $count),
));

return [
    [
        'id' => 1, 'alias' => 'bmw-320d', 'type' => 'sync', 'account' => 2,
        // Insert tag and HTML must be output as text (XSS / insert tag injection)
        'name' => 'BMW 320d Touring <img src=x onerror=alert(1)> {{date}}',
        'vehicle_make' => 'BMW', 'vehicle_model' => '320', 'vehicle_category' => 'EstateCar', 'vehicle_class' => 'Car',
        'specifics_fuel' => 'DIESEL', 'specifics_gearbox' => 'AUTOMATIC_GEAR', 'specifics_exterior_color' => 'BLACK',
        'specifics_usage_type' => 'USED',
        'specifics_power' => '140', 'specifics_mileage' => '45000', 'specifics_first_registration' => '2021-03',
        'consumer_price_amount' => '28900', 'price_currency' => 'EUR', 'price_vat_rate' => '19', 'pseudo_price' => '31000',
        'emission_fuel_consumption_co2_emission' => '128.0', 'emission_co2_class' => 'D', 'emission_fuel_consumption_combined' => '4.9',
        'cost_model_co2costs_low_accumulated' => '1100', 'cost_model_co2costs_low_basePrice' => '50',
        'cost_model_co2costs_high_accumulated' => '3400', 'cost_model_co2costs_high_basePrice' => '200',
        'cost_model_time_frame_from' => '2025', 'cost_model_time_frame_till' => '2034', 'cost_model_tax' => '250',
        'features' => serialize(['ABS', 'NAVIGATION_SYSTEM']),
        'htmlDescription' => '<p>Top Zustand<img src=x onerror=alert(2)></p><script>alert(3)</script>',
        'sellerInfo' => json_encode([
            'companyName' => 'Autohaus Beispiel', 'email' => 'info@example.test', 'homepage' => 'https://example.test',
            'address' => ['street' => 'Musterstr. 1', 'zipcode' => '12345', 'city' => 'Musterstadt'],
            'phones' => [['internationalPrefix' => '49', 'nationalPrefix' => '30', 'number' => '123456']],
        ]),
        'api_images' => $images('bmw-320d', 3),
    ],
    [
        'id' => 2, 'alias' => 'bmw-x1', 'type' => 'sync', 'account' => 2, 'name' => 'BMW X1 sDrive18i',
        'vehicle_make' => 'BMW', 'vehicle_model' => 'X1', 'vehicle_category' => 'OffRoad', 'vehicle_class' => 'Car',
        'specifics_fuel' => 'PETROL', 'specifics_gearbox' => 'MANUAL_GEAR', 'specifics_exterior_color' => 'WHITE',
        'specifics_usage_type' => 'USED',
        'specifics_power' => '100', 'specifics_mileage' => '80000', 'consumer_price_amount' => '19900', 'price_currency' => 'EUR',
        'emission_fuel_consumption_co2_emission' => '150.0', 'emission_co2_class' => 'E', 'emission_fuel_consumption_combined' => '6.5',
        'api_images' => $images('bmw-x1', 1),
    ],
    [
        'id' => 3, 'alias' => 'vw-id3', 'type' => 'sysc', 'account' => 3, 'name' => 'VW ID.3 Pro',
        'vehicle_make' => 'VW', 'vehicle_model' => 'ID.3', 'vehicle_category' => 'Limousine', 'vehicle_class' => 'Car',
        'specifics_fuel' => 'ELECTRICITY', 'specifics_gearbox' => 'AUTOMATIC_GEAR', 'specifics_exterior_color' => 'BLUE',
        'specifics_usage_type' => 'NEW',
        'specifics_power' => '150', 'specifics_mileage' => '1000', 'consumer_price_amount' => '35500', 'price_currency' => 'EUR',
        'emission_fuel_consumption_combined_power_consumption' => '15.6', 'emission_co2_class' => 'A', 'emission_fuel_consumption_co2_emission' => '0',
    ],
    [
        'id' => 4, 'alias' => 'vw-polo', 'type' => 'sysc', 'account' => 3, 'name' => 'VW Polo 1.0 TSI',
        'vehicle_make' => 'VW', 'vehicle_model' => 'Polo', 'vehicle_category' => 'SmallCar', 'vehicle_class' => 'Car',
        'specifics_fuel' => 'PETROL', 'specifics_gearbox' => 'MANUAL_GEAR', 'specifics_exterior_color' => 'BLACK',
        'specifics_usage_type' => 'USED',
        'specifics_power' => '70', 'specifics_mileage' => '160000', 'consumer_price_amount' => '12900', 'price_currency' => 'EUR',
        'emission_fuel_consumption_co2_emission' => '120.0', 'emission_co2_class' => 'D', 'emission_fuel_consumption_combined' => '5.2',
    ],
    [
        'id' => 5, 'alias' => 'audi-a6-phev', 'type' => 'man', 'account' => 0, 'name' => 'Audi A6 Avant 55 TFSI e',
        'vehicle_make' => 'Audi', 'vehicle_model' => 'A6', 'vehicle_category' => 'EstateCar', 'vehicle_class' => 'Car',
        'specifics_fuel' => 'HYBRID_PETROL', 'specifics_gearbox' => 'AUTOMATIC_GEAR', 'specifics_exterior_color' => 'BLACK',
        'specifics_usage_type' => 'USED', 'hybrid_plugin' => '1',
        'specifics_power' => '210', 'specifics_mileage' => '30000', 'consumer_price_amount' => '45000', 'price_currency' => 'EUR',
        'emission_co2_class' => 'B', 'emission_co2_class_discharged' => 'F', 'emission_fuel_consumption_co2_emission' => '45.0',
        'api_images' => $images('audi-a6-phev', 2),
    ],
    [
        'id' => 6, 'alias' => 'skoda-octavia', 'type' => 'man', 'account' => 0, 'name' => 'Skoda Octavia Combi',
        'vehicle_make' => 'Skoda', 'vehicle_model' => 'Octavia', 'vehicle_category' => 'EstateCar', 'vehicle_class' => 'Car',
        'specifics_fuel' => 'DIESEL', 'specifics_gearbox' => 'AUTOMATIC_GEAR', 'specifics_exterior_color' => 'WHITE',
        'specifics_usage_type' => 'USED',
        'specifics_power' => '110', 'specifics_mileage' => '95000', 'consumer_price_amount' => '21500', 'price_currency' => 'EUR',
        'emission_fuel_consumption_co2_emission' => '119.0', 'emission_co2_class' => 'C', 'emission_fuel_consumption_combined' => '4.5',
    ],
];
