# Changelog

[//]: <> (
Types of changes
    Added for new Addeds.
    Changed for changes in existing functionality.
    Deprecated for soon-to-be removed Addeds.
    Removed for now removed Addeds.
    Fixed for any bug fixes.
    Security in case of vulnerabilities.
)


### Unreleased

- [Removed] The empty previous/next vehicle navigation (`md-detail-footer`) in the legacy reader templates: `prevAd` and `nextAd` were never set (#9).

### [3.10.1](https://github.com/pdir/mobilede-bundle/tree/3.10.1) – 2026-12-03

- [Fixed] The Twig vehicle list failed with Doctrine DBAL 3 (e.g. Contao 5.3), because `Connection::quoteSingleIdentifier()` only exists since DBAL 4.3.
- [Changed] CI: the PHPUnit configuration is committed as `phpunit.xml.dist`; `composer audit` only reports abandoned packages of Contao.

### [3.10.0](https://github.com/pdir/mobilede-bundle/tree/3.10.0) – 2026-12-03

**Upgrade notes:** existing elements keep the legacy templates and the database is migrated automatically (run the database update in the Contao Manager or `contao:migrate`). Because of the security fixes, please check the following after the update:

1. **Custom SQL condition of the vehicle list:** conditions with functions, subqueries or columns of other tables are rejected now. The list then shows no vehicles and the error log contains "Invalid vehicle list condition in content element ID …". Rewrite the condition with columns of tl_vehicle, literals and comparison operators.
2. **Customized legacy templates** (`ce_mobilede_*`): imported vehicle data is HTML encoded before it reaches the template and descriptions are sanitized (no scripts, images or media). Remove own `htmlspecialchars()`/`StringUtil::specialchars()` calls on these values to avoid double encoding.
3. **Unpublished vehicles** are no longer shown in the list, the reader (except in the front end preview), the `{{mobileDe::…}}` insert tag and the sitemap.
4. **Removed:** the list option "Search" (`pdirVehicleFilterSearch`), the back end template `be_mobilede_setup` and the development files of Isotope in `public/vendor/isotope` (`dist/isotope.pkgd.min.js` is still included).
5. **Import bundles:** the manual import runs the importers of all import bundles; update `pdir/mobilede-sync-bundle` and `pdir/vehicle-syscara-import` to their versions with `VehicleImporterInterface` support.

- [Security] The demo data import empties the vehicle table only via a POST request with a valid request token and only for administrators (CSRF protection).
- [Security] The demo data SQL file is no longer executed. Only `INSERT INTO tl_vehicle` statements with literal values are parsed and inserted with prepared statements; only images are extracted from the archive.
- [Security] The custom SQL condition of the vehicle list is validated (only columns of tl_vehicle, literals, comparison operators, AND/OR/NOT, IN, LIKE, BETWEEN, IS NULL). It can only be changed by administrators. Type, account and limit are passed as parameters.
- [Security] Unpublished vehicles are no longer shown in the reader (except in the front end preview), in the list, in the `{{mobileDe::…}}` insert tag and in the sitemap.
- [Security] Images and other media are removed from imported HTML descriptions, so no content is loaded from third-party servers (privacy, tracking pixels).
- [Security] Imported vehicle data is HTML encoded, descriptions are sanitized and insert tags are encoded in the front end output (XSS, insert tag injection). Seller URLs only allow http(s).
- [Security] The debug output is only shown to logged in back end users.
- [Security] The API secret is shown as password field, not stored in the record versions and not shown in the "show" view. The credential columns were enlarged to 255 characters.
- [Security] Updated jQuery UI to 1.13.3; removed the development files of Isotope from the public folder.
- [Added] Twig templates for the vehicle list and the detail page (classic and redesign variant) as preparation for Contao 6. The content elements are fragment controllers now (`VehicleListController`, `VehicleReaderController`).
- [Added] New setting "Rendering" in the list and reader element. New elements use Twig, existing elements keep the legacy templates, so existing websites do not change after the update.
- [Added] Filters, sorting and range sliders of the Twig list work without jQuery, jQuery UI, Isotope and URI.js (`vehicle-list.js`); the filter state is stored in the URL hash. The image gallery of the detail page uses CSS scroll snap (`vehicle-reader.js`).
- [Added] The Twig detail page shows the CO₂ label (Pkw-EnVKV) incl. the class with discharged battery, adds schema.org data (`Car`) and can be restricted to an account; without a restriction one detail page serves lists of several accounts.
- [Added] New setting "Vehicles per page" in the list element: the Twig list (`vehicle-list.js`) and the legacy list (`vehicle_module.js`, Isotope) are paginated in the browser together with the filters and the sorting; the page is stored in the URL hash (`page=2`).
- [Added] New setting "Images without lazy loading" in the list element: the first 1–4 vehicle images (above the fold) are loaded immediately, the first one with `fetchpriority="high"`; all other images are lazy loaded (Twig and legacy list). The first image of the Twig detail page is always loaded immediately.
- [Added] The manual import in the back end runs the importers of all installed import bundles (mobile.de, Syscara, …) one after the other (`VehicleImportController`, route `pdir_vehicle_backend_import`). Import bundles provide an importer by implementing `Pdir\MobileDeBundle\Import\VehicleImporterInterface` (autoconfigured tag `pdir_mobilede.vehicle_importer`).
- [Added] `VehicleFinder`, `VehicleFormatter`, `VehicleFilterBuilder` and `VehicleImageFactory` as shared data layer with unit tests.
- [Added] GitHub Actions workflow (PHPUnit, PHPStan, composer audit) and unit tests.
- [Added] Frontend tests with Playwright: the Twig templates are rendered with test data and the filters, sorting, gallery, back link, layout (no horizontal scrolling), accessibility (axe-core) and the back end info box are tested in Chromium, Firefox, WebKit and on mobile devices.
- [Changed] Tests and development files are excluded from the Composer dist archive (`.gitattributes`).
- [Changed] Detail URLs of the Twig list are generated with the content URL generator instead of `PageModel::getFrontendUrl()` (removed in Contao 6).
- [Changed] The template fields are grouped in the template legend of the list and reader element.
- [Changed] The list fields "Fields", "Where" and "Sort" are stored as `text` columns to save row size in `tl_content` ("Row size too large").
- [Changed] "Maximum number" is an integer field with validation; a migration converts empty and non-numeric values (e.g. "10, 10", which was never supported) to integers before the column is changed.
- [Changed] The fields for the list and item template take up to 64 characters (before 32).
- [Changed] `VehicleModel::generateAliasByName()` ignores the record itself (`$excludeId`) and appends a counter instead of a random number.
- [Changed] The "Sponsored by" link is only added in the free edition.
- [Changed] Local images are shown in the list for all vehicle types.
- [Changed] Plain text descriptions (e.g. from the SysCara import) are encoded and their line breaks are shown; HTML descriptions are sanitized.
- [Removed] The unused field `pdirVehicleFilterSearch`. The column is only dropped when the database update is run with deletions.
- [Removed] Unused classes `AdService`, `AdDataContainer`, `VehicleRepository`, `VehicleAccountRepository`, the unused template `be_mobilede_setup` and `.travis.yml`.
- [Deprecated] The legacy content elements `ListingElement` and `ReaderElement` and the `.html5` templates will be removed in version 4.
- [Fixed] The demo data parser accepts hexadecimal values of binary columns (e.g. image UUIDs) and skips columns that do not exist in the table (e.g. fields of the sync bundle in the free edition).
- [Fixed] The module info in the vehicle list is shown again after filtering, sorting or paging (Turbo frame updates) and is placed below the pagination.
- [Changed] The links to the full version point to https://pdir.de/mobilede.html; the "Sponsored by" link of the free edition has `rel="sponsored"`.
- [Changed] The help texts of the account options "Visible" and "Enable cron" name the import command of each interface and the required crontab entry for `contao:cron`.
- [Fixed] The CO₂ classes of the Twig detail page use the colors prescribed by the Pkw-EnVKV (Anlage 1: A green to G red) instead of a purple scale; the two arrows of plug-in hybrids are separated by a vertical line.
- [Fixed] Added the missing translation of the emission sticker value `EMISSIONSSTICKER_NONE` ("1 (Keine)").
- [Fixed] The demo data download failed in Contao 5, because the private `http_client` service was fetched from the container.
- [Fixed] The legacy list no longer fails with a `RouteParametersException` if a vehicle has no alias; such vehicles are listed without a link to the detail page and are skipped in the sitemap.
- [Fixed] Values in the technical data of the detail page are hyphenated instead of being broken at any character in narrow columns.
- [Fixed] The contact form on the vehicle detail page is rendered as HTML instead of escaped text.
- [Fixed] Empty WLTP values (electric range, weighted combined consumption) are no longer shown as 0,0 with the Pkw-EnVKV footnote.
- [Fixed] Fatal error in the vehicle list if the reader page is missing or unpublished.
- [Fixed] The make filter counter started at 2.
- [Fixed] Missing local images in the reader caused a fatal error.
- [Fixed] The sitemap now considers all list elements, only published vehicles and absolute URLs.
- [Fixed] `VehicleMigration` used `Statement::execute()`, which is not public in Doctrine DBAL 4.
- [Fixed] Non-existing exception class in the alias generation; option callbacks return arrays.

### [3.9.0](https://github.com/pdir/mobilede-bundle/tree/3.9.0) – 2026-08-24

- [Added] New "Weight" field for the vehicle's curb weight.
- [Changed] Replaced `Connection::getSchemaManager()` with `Connection::createSchemaManager()` to ensure compatibility with Doctrine DBAL 4.
- [Changed] Updated the default "OffRoad" vehicle category label to "SUV/Geländewagen/Pickup".
- [Changed] Changed vehicle date formatting to display month/year (MM/YYYY) instead of the system date format.
- [Fixed] Fixed net price calculation
- [Fixed] Fixed display issues in the vehicle manager backend template, including the broken demo data import link
- [Fixed] Fixed incorrect icon display in the backend navigation
- [Fixed] Fixed minor CSS issues in the Contao backend dark mode
- [Removed] Removed the unused `price_vat_rating` field in favor of the existing `price_vat_rate` field.
- [Removed] Removed Contao 4.13 compatibility; users of Contao 4.13 must use version 3.8.x

### [3.8.1](https://github.com/pdir/mobilede-bundle/tree/3.8.1) – 2026-05-21

- [Fixed] CO₂ emissions are now correctly displayed even when the value is 0 (previously, zero values were not rendered)
- [Changed] Adjusted electric range output by removing the “EAER” label from translations to ensure a more consistent display across all vehicle types

### [3.8.0](https://github.com/pdir/mobilede-bundle/tree/3.8.0) – 2026-05-13

- [Added] Added support for mobile.de vehicle cost model data (fuel price, electricity price, energy costs, vehicle tax and CO₂ costs)
- [Changed] Updated `ce_mobilede_reader_redesign` template with cost model rendering and improved energy scale display
- [Changed] Updated energy efficiency scale rendering to include CO₂ class with discharged battery
- [Changed] Enhanced energy efficiency scale styling and visual presentation
- [Added] Added legal footnotes and references for WLTP consumption values and estimated CO₂ costs
- [Fixed] Fixed and completed English translations

### [3.7.1](https://github.com/pdir/mobilede-bundle/tree/3.7.1) – 2026-02-24

- [Changed] Adjusted emission_fuel_consumption_combined field to DECIMAL(5,2) UNSIGNED NULL
- [Fixed] Added `not-anchor` class to filter reset link to ensure compatibility with Eclipse theme
- [Fixed] Fixed mileage slider not displaying a value

### [3.7.0](https://github.com/pdir/mobilede-bundle/tree/3.7.0) – 2026-01-28

- [Changed] Refactor database to use new API endpoints
- [Changed] Improved and adapted mobile.de import (new specifics, rendering, updated mappings)
- [Changed] Updated templates, translations and reader views
- [Changed] Updated vehicle detail view styling (desktop & mobile)
- [Changed] Updated list view rendering and image handling (including manually added vehicles)
- [Changed] Updated emission and consumption data handling and rendering
- [Added] Multi-select support for radio and parking assistant fields
- [Fixed] Various styling issues (including Contao demo)
- [Changed] Cleanup: removed unused code and functions

## [3.6.0](https://github.com/pdir/mobilede-bundle/tree/3.6.0) – 2025-05-16

- [Added] Support for Contao 5.3 and higher
- [Added] New design for list and detail view
- [Removed] Support for Contao 4.4

## [3.5.2](https://github.com/pdir/mobilede-bundle/tree/3.5.2) – 2024-07-30

- [Fixed] Fix showing sorting field

## [3.5.1](https://github.com/pdir/mobilede-bundle/tree/3.5.1) – 2024-06-24

- [Fixed] Fix mobile range slider

## [3.5.0](https://github.com/pdir/mobilede-bundle/tree/3.5.0) – 2024-05-14

- [Added] Add new fields emission, consumption and hybrid_plugin

## [3.4.0](https://github.com/pdir/mobilede-bundle/tree/3.4.0) – 2024-02-08

- [Added] Add option to combine filters
- [Added] Add option to show gross and net price
- [Fixed] Fix warnings in reader template
- [Fixed] Hide pseudo price if price is null
- [Changed] Change alias to mandatory and change translations

## [3.3.10](https://github.com/pdir/mobilede-bundle/tree/3.3.10) – 2024-01-17

- [Added] Add new field for loading space height
- [Added] Add missing emission and consumption fields
- [Fixed] Fix warning when creating a vehicle

## [3.3.9](https://github.com/pdir/mobilede-bundle/tree/3.3.9) – 2023-04-18

- [Added] Add seller inventory key in template
- [Added] Add energy class A++ and A+++

## [3.3.8](https://github.com/pdir/mobilede-bundle/tree/3.3.8) – 2023-03-06

- [Fixed] display problem of the gallery in the backend

## [3.3.7](https://github.com/pdir/mobilede-bundle/tree/3.3.7) – 2023-02-28

- [Added] Add placeholder image
- [Fixed] Fix vehicle class value and label
- [Fixed] Fix vehicle model filter for models which contain `'` or `.` (e.g. Kia cee'd or VW ID.Buzz)
- [Fixed] Remove duplicate images
- [Fixed] Fix error when vehicle has no images
- [Fixed] Fix showing unpublished vehicles
- [Fixed] Remove warnings

## [3.3.6](https://github.com/pdir/mobilede-bundle/tree/3.3.6) – 2023-02-21

- [Fixed] Check permissions return error in backend vehicle list (contao 4.9)
- [Changed] load css and js sources locally

## [3.3.5](https://github.com/pdir/mobilede-bundle/tree/3.3.5) – 2023-01-31

- [Fixed] ads with no images return false on api request

## [3.3.4](https://github.com/pdir/mobilede-bundle/tree/3.3.4) – 2022-12-07

- [Added] Add fallback for images
- [Added] Add permission check in button callback
- [Changed] Sort accounts
- [Changed] Published callback for accounts and vehicles
- [Changed] Change reader template to show seller data (replace `['value']` with `['@value']` and replace `$this->ad['seller']['logo-image']` with `$this->ad['seller']['logo-image']['representation']`)

## [3.3.3](https://github.com/pdir/mobilede-bundle/tree/3.3.3) – 2022-09-23

- [Added] add support for PHP 8
- [Changed] change default value of field pdirVehicleFilterByAccount
- [Changed] use new vehicle fields in template
- [Changed] refactor dca callbacks
- [Fixed] fix assets dir (use web or public)
- [Fixed] fix sql error on create account
- [Fixed] fix filter only view
- [Fixed] fix import with multiple accounts
- [Removed] remove all corner fields in dca
- [Removed] remove unused feature tag

## [3.3.2](https://github.com/pdir/mobilede-bundle/tree/3.3.2) – 2022-08-09

- [Fixed] account creation
- [Fixed] fix enabled button

## [3.3.1](https://github.com/pdir/mobilede-bundle/tree/3.3.1) – 2022-08-02

- [Fixed] fix demo data for Contao 4.13

## [3.3.0](https://github.com/pdir/mobilede-bundle/tree/3.3.0) – 2022-07-27

- [Changed] add seller info as json
- [Added] add new WLTP data [Information on Worldwide harmonized Light Duty Test Procedure](https://de.wikipedia.org/wiki/Worldwide_harmonized_Light_vehicles_Test_Procedure)
- [Added] add xxl image in detail view
- [Fixed] fix prices in dca for database schema update
- [Fixed] formatDate error in reader element
- [Fixed] Euro6D-TEMP in selection field

## [3.2.1](https://github.com/pdir/mobilede-bundle/tree/3.2.1) – 2021-12-02

- [Changed] set php version higher than 8.0

## [3.2.0](https://github.com/pdir/mobilede-bundle/tree/3.2.0) – 2021-10-22

- [Added] add pseudo price
- [Added] add vehicles to sitemap.xml
- [Added] add vehicle_model as filter
- [Added] add checkbox to show all filters expanded by default
- [Fixed] fix date format
- [Fixed] rename syscara fields for api sync

## [3.1.0](https://github.com/pdir/mobilede-bundle/tree/3.1.0) – 2021-06-30

- [Added] add energy class label and meta data in reader template

## [3.0.0](https://github.com/pdir/mobilede-bundle/tree/3.0.0) – 2021-06-02

- [Added] add new filters
- [Added] use free version for vehicle management
- [Added] add php 8 support
- [Changed] set contao 4.9 as minimum requirement

## [2.6.6](https://github.com/pdir/mobilede-bundle/tree/2.6.6) – 2020-10-26

- [Fixed] wrong array value
- [Fixed] remove unwanted php warnings in debug mode

## [2.6.5](https://github.com/pdir/mobilede-bundle/tree/2.6.5) – 2021-10-26

- [Added] recommendations added

## [2.6.4](https://github.com/pdir/mobilede-bundle/tree/2.6.4) – 2021-07-21

- [Fixed] fix image order

## [2.6.3](https://github.com/pdir/mobilede-bundle/tree/2.6.3) – 2021-07-20

- [Added] add fields for listing template

## [2.6.2](https://github.com/pdir/mobilede-bundle/tree/2.6.2) – 2021-07-17

- [Fixed] demo import

## [2.6.1](https://github.com/pdir/mobilede-bundle/tree/2.6.1) – 2021-06-15

- [Fixed] fix date
- [Added] update css
- [Fixed] fix image import

## [2.6.0](https://github.com/pdir/mobilede-bundle/tree/2.6.0) – 2021-04-14

- [Added] add support for multiple accounts
