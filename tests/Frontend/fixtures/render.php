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
 * Renders the real Twig templates of the bundle with test data into static HTML
 * pages (tests/Frontend/build), which are tested with Playwright.
 *
 * Contao functions that need a container (figures, insert tags, schema.org) are
 * replaced by stubs; the data is prepared by the real VehicleFormatter and
 * VehicleFilterBuilder. No database is needed.
 *
 * Usage: php tests/Frontend/fixtures/render.php
 */

use Contao\CoreBundle\String\HtmlAttributes;
use Contao\CoreBundle\Twig\ResponseContext\AddTokenParser;
use Contao\CoreBundle\Twig\ResponseContext\DocumentLocation;
use Pdir\MobileDeBundle\Vehicle\VehicleFilterBuilder;
use Pdir\MobileDeBundle\Vehicle\VehicleFormatter;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\Loader\FilesystemLoader;
use Twig\Runtime\EscaperRuntime;
use Twig\TwigFilter;
use Twig\TwigFunction;

$root = dirname(__DIR__, 3);

require $root.'/vendor/autoload.php';

/**
 * Stubs for the Contao Twig functions and filters used by the templates.
 */
final class FrontendFixtureExtension extends AbstractExtension
{
    /**
     * @var array<string, array<string, string>>
     */
    public array $documentContent = [];

    /**
     * @var list<array<string, mixed>>
     */
    public array $schema = [];

    public function getTokenParsers(): array
    {
        return [new AddTokenParser(self::class)];
    }

    public function addDocumentContent(string|null $id, string $content, DocumentLocation $location): void
    {
        $this->documentContent[$location->value][$id ?? md5($content)] = trim($content);
    }

    public function reset(): void
    {
        $this->documentContent = [];
        $this->schema = [];
    }

    public function getFunctions(): array
    {
        $empty = static fn (...$arguments) => '';

        $functions = [
            new TwigFunction('attrs', static fn ($attributes = null) => new HtmlAttributes($attributes)),
            new TwigFunction('asset', static fn (string $path, string|null $package = null) => '/public/'.$path),
            new TwigFunction('add_schema_org', function (array $data): void { $this->schema[] = $data; }),
            new TwigFunction('insert_tag', static fn (string $tag) => '<div class="insert-tag" data-insert-tag="'.htmlspecialchars($tag).'"></div>', ['is_safe' => ['html']]),
        ];

        foreach (['picture_config', 'figure', 'contao_figure', 'content_url', 'csp_nonce', 'csp_source', 'csp_hash', 'prefix_url', 'backend_icon', 'file_icon', 'slot', 'contao_section', 'contao_sections', 'frontend_module', 'content_element', 'icon'] as $name) {
            $functions[] = new TwigFunction($name, $empty, ['is_safe' => ['html']]);
        }

        return $functions;
    }

    public function getFilters(): array
    {
        $filters = [new TwigFilter('encode_email', static fn (string $email) => htmlspecialchars($email))];

        foreach (['insert_tag', 'insert_tag_raw', 'sanitize_html', 'html_to_plain_text', 'input_encoded_to_plain_text', 'deserialize', 'format_bytes', 'highlight', 'highlight_auto', 'csp_unsafe_inline_style', 'csp_inline_styles'] as $name) {
            $filters[] = new TwigFilter($name, static fn ($value) => $value);
        }

        return $filters;
    }
}

function fixture_translate(string $key, array $parameters = []): string
{
    $value = $GLOBALS['TL_LANG'];

    foreach (explode('.', $key) as $part) {
        $value = \is_array($value) ? ($value[$part] ?? null) : null;
    }

    if (!\is_string($value)) {
        throw new RuntimeException('Missing translation: '.$key);
    }

    return $parameters ? vsprintf($value, $parameters) : $value;
}

foreach (['default', 'tl_vehicle'] as $file) {
    include $root."/contao/languages/de/$file.php";
}

$GLOBALS['TL_LANG']['MSC']['decimalSeparator'] = ',';
$GLOBALS['TL_LANG']['MSC']['thousandsSeparator'] = '.';

// Bundle templates first (like the Contao template hierarchy), then the core templates
$loader = new FilesystemLoader();
$loader->addPath($root.'/contao/templates/twig', 'Contao');
$loader->addPath($root.'/vendor/contao/core-bundle/contao/templates/twig', 'Contao');

$twig = new Environment($loader, ['strict_variables' => false, 'autoescape' => 'html']);
$stub = new FrontendFixtureExtension();
$twig->addExtension($stub);
$twig->getRuntime(EscaperRuntime::class)->addSafeClass(HtmlAttributes::class, ['html']);
$twig->addExtension(new TranslationExtension(new class() implements TranslatorInterface {
    public function trans(string|null $id, array $parameters = [], string|null $domain = null, string|null $locale = null): string
    {
        return fixture_translate((string) $id, $parameters);
    }

    public function getLocale(): string
    {
        return 'de';
    }
}));

$rows = require __DIR__.'/vehicles.php';
$formatter = new VehicleFormatter();
$filterBuilder = new VehicleFilterBuilder($formatter);

$build = $root.'/tests/Frontend/build';

if (!is_dir($build)) {
    mkdir($build, 0777, true);
}

/**
 * Renders a template and wraps it into an HTML document with the added assets.
 */
$page = static function (string $file, string $template, array $context, string $title) use ($twig, $stub, $build): void {
    $stub->reset();
    $body = $twig->render($template, $context);

    $head = implode("\n", $stub->documentContent[DocumentLocation::stylesheets->value] ?? []);
    $scripts = implode("\n", $stub->documentContent[DocumentLocation::endOfBody->value] ?? []);
    $schema = $stub->schema ? '<script type="application/ld+json">'.json_encode($stub->schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).'</script>' : '';

    $html = <<<HTML
        <!DOCTYPE html>
        <html lang="de">
        <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{$title}</title>
        {$head}
        <style>body{font-family:system-ui,sans-serif;margin:0;padding:1rem;color:#222;background:#fff}main{max-width:1200px;margin:0 auto}</style>
        {$schema}
        </head>
        <body>
        <main>
        {$body}
        </main>
        {$scripts}
        </body>
        </html>
        HTML;

    file_put_contents($build.'/'.$file, $html);
};

$list = static function (array $rows, array $settings = []) use ($formatter, $filterBuilder): array {
    $vehicles = array_map(
        static fn (array $row) => $formatter->formatListItem($row) + ['url' => '/reader-'.$row['alias'].'.html', 'figure' => null, 'ground_plan' => null],
        $rows,
    );

    return [
        'type' => 'mobileDeList',
        'data' => ['id' => 42],
        'headline' => ['text' => 'Fahrzeuge', 'tag_name' => 'h2'],
        'element_css_classes' => '',
        'element_html_id' => null,
        'vehicles' => $vehicles,
        'filters' => $filterBuilder->build($vehicles),
        'settings' => $settings + [
            'show_gross_price' => true,
            'show_net_price' => true,
            'hide_filters' => false,
            'open_filters' => false,
            'combine_filters' => true,
            'shuffle' => false,
            'only_filter' => false,
            'per_page' => 0,
            'eager_images' => 0,
            'listing_url' => '/list.html',
            'ranges' => ['price', 'power', 'mileage'],
            'add_css' => true,
            'add_js' => true,
        ],
        'no_result_message' => fixture_translate('pdirMobileDe.field_keys.noResultMessage'),
        'debug' => null,
    ];
};

$reader = static function (array $row) use ($formatter): array {
    return [
        'type' => 'mobileDeReader',
        'data' => ['id' => 7],
        'headline' => ['text' => ''],
        'element_css_classes' => '',
        'element_html_id' => null,
        'vehicle' => $formatter->formatDetail($row) + ['figures' => [], 'ground_plan' => null],
        'form' => 3,
        'settings' => ['add_css' => true, 'add_js' => true],
        'debug' => null,
    ];
};

// Vehicle lists
$page('list.html', '@Contao/content_element/vehicle_list.html.twig', $list($rows), 'Liste');
$page('list-redesign.html', '@Contao/content_element/vehicle_list/redesign.html.twig', $list($rows), 'Liste Redesign');
$page('list-open.html', '@Contao/content_element/vehicle_list.html.twig', $list($rows, ['open_filters' => true]), 'Liste offen');
$page('list-independent.html', '@Contao/content_element/vehicle_list.html.twig', $list($rows, ['open_filters' => true, 'combine_filters' => false]), 'Liste unabhängige Filter');
$page('list-shuffle.html', '@Contao/content_element/vehicle_list.html.twig', $list($rows, ['shuffle' => true]), 'Liste zufällig');
$page('list-only-filter.html', '@Contao/content_element/vehicle_list.html.twig', $list($rows, ['only_filter' => true, 'open_filters' => true]), 'Nur Filter');
$page('list-paged.html', '@Contao/content_element/vehicle_list.html.twig', $list($rows, ['per_page' => 2]), 'Liste mit Seiten');
$page('list-paged-hidden-filters.html', '@Contao/content_element/vehicle_list/redesign.html.twig', $list($rows, ['per_page' => 4, 'hide_filters' => true]), 'Liste mit Seiten ohne Filter');
$page('list-eager.html', '@Contao/content_element/vehicle_list.html.twig', $list($rows, ['eager_images' => 2]), 'Liste mit sofort geladenen Bildern');
$page('list-empty.html', '@Contao/content_element/vehicle_list.html.twig', $list([]), 'Leere Liste');

// Detail pages
foreach ($rows as $row) {
    $page('reader-'.$row['alias'].'.html', '@Contao/content_element/vehicle_reader.html.twig', $reader($row), 'Detail '.$row['alias']);
    $page('reader-'.$row['alias'].'-redesign.html', '@Contao/content_element/vehicle_reader/redesign.html.twig', $reader($row), 'Detail Redesign '.$row['alias']);
}

// Back end stylesheet (Contao compiles the SCSS file with scssphp)
file_put_contents($build.'/vehicle_backend.css', (new ScssPhp\ScssPhp\Compiler())->compileString((string) file_get_contents(dirname(__DIR__, 3).'/public/css/vehicle_backend.scss'))->getCss());

echo 'Rendered '.count(glob($build.'/*.html')).' pages to '.$build.PHP_EOL;
