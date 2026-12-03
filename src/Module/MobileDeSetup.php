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

namespace Pdir\MobileDeBundle\Module;

use Contao\BackendModule;
use Contao\BackendUser;
use Contao\Controller;
use Contao\CoreBundle\Monolog\ContaoContext;
use Contao\Dbafs;
use Contao\Environment;
use Contao\File;
use Contao\FilesModel;
use Contao\Folder;
use Contao\Input;
use Contao\Message;
use Contao\System;
use Doctrine\DBAL\Connection;
use Pdir\MobileDeBundle\Util\DemoDataSqlParser;
use Psr\Log\LogLevel;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Security\Csrf\CsrfToken;

class MobileDeSetup extends BackendModule
{
    /**
     * mobilede version.
     */
    public const VERSION = '3.10.1';

    /**
     * Extension mode.
     */
    public const MODE = 'FREE';

    /**
     * Name of the form that starts the demo data import.
     */
    public const FORM_DEMO_DOWNLOAD = 'vehicle_demo_download';

    /**
     * Allowed file types in the demo data archive.
     */
    private const ALLOWED_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    private const DEMO_SQL_FILE = 'tl_vehicle-demodata.sql';

    /**
     * API Url.
     *
     * @var string
     */
    public static $apiUrl = 'https://pdir.de/api/mobilede/';

    /**
     * Template.
     *
     * @var string
     */
    protected $strTemplate = 'be_mobilede_setup';

    /**
     * Table.
     *
     * @var string
     */
    protected $strTable = 'tl_vehicle';

    /**
     * Demo data path.
     *
     * @var string
     */
    protected $strPath = 'files/mobilede/demodata/';

    /**
     * Active Domain.
     *
     * @var string
     */
    protected $strDomain = '';

    public function generate(): string
    {
        $this->compile();

        return '';
    }

    /**
     * Generate the module.
     */
    protected function compile(): void
    {
        System::loadLanguageFile('tl_vehicle');

        $this->strDomain = (string) Environment::get('httpHost');

        if ('download' === Input::get('act')) {
            $this->handleDemoDownload();
        } else {
            Message::addInfo($GLOBALS['TL_LANG']['tl_vehicle']['importMessage']);
        }

        Controller::redirect(Controller::getReferer());
    }

    /**
     * The demo data import empties the vehicle table. Therefore it may only be
     * started by an administrator with a POST request and a valid request token.
     */
    protected function handleDemoDownload(): void
    {
        $container = System::getContainer();
        $request = $container->get('request_stack')->getCurrentRequest();

        if (null === $request || !$request->isMethod('POST') || self::FORM_DEMO_DOWNLOAD !== Input::post('FORM_SUBMIT')) {
            Message::addError($GLOBALS['TL_LANG']['tl_vehicle']['downloadPostOnly']);

            return;
        }

        $token = new CsrfToken($container->getParameter('contao.csrf_token_name'), (string) $request->request->get('REQUEST_TOKEN'));

        if (!$container->get('contao.csrf.token_manager')->isTokenValid($token)) {
            Message::addError($GLOBALS['TL_LANG']['tl_vehicle']['downloadPostOnly']);

            return;
        }

        if (!BackendUser::getInstance()->isAdmin) {
            Message::addError($GLOBALS['TL_LANG']['tl_vehicle']['downloadAdminOnly']);

            return;
        }

        try {
            $count = $this->downloadDemoData();

            Message::addConfirmation(\sprintf($GLOBALS['TL_LANG']['tl_vehicle']['downloadSuccessCount'], $count));
            $this->log(LogLevel::INFO, \sprintf('Demo data imported (%s vehicles).', $count), ContaoContext::GENERAL);
        } catch (\Throwable $e) {
            Message::addError($GLOBALS['TL_LANG']['tl_vehicle']['downloadError']);
            $this->log(LogLevel::ERROR, 'Demo data import failed: '.$e->getMessage(), ContaoContext::ERROR);
        }
    }

    /**
     * Downloads the demo data, stores the images and imports the vehicles.
     *
     * The SQL file of the archive is never executed. It is parsed and only
     * INSERT statements for tl_vehicle with literal values are imported.
     *
     * @return int number of imported vehicles
     */
    protected function downloadDemoData(): int
    {
        $container = System::getContainer();

        // The "http_client" service is private, so it cannot be fetched from the container
        $response = HttpClient::create()->request(
            'GET',
            self::$apiUrl.'demodata/'.rawurlencode(self::VERSION).'/'.rawurlencode($this->strDomain),
            ['timeout' => 30, 'max_duration' => 120],
        );

        if (200 !== $response->getStatusCode()) {
            throw new \RuntimeException('Unexpected HTTP status '.$response->getStatusCode());
        }

        $content = $response->getContent();

        if ('error' === $content || '' === $content) {
            throw new \RuntimeException('The server did not return demo data.');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'vehicle_demo_');

        if (false === $tmpFile) {
            throw new \RuntimeException('Could not create a temporary file.');
        }

        try {
            file_put_contents($tmpFile, $content);

            $zip = new \ZipArchive();

            if (true !== $zip->open($tmpFile)) {
                throw new \RuntimeException('The demo data is not a valid ZIP archive.');
            }

            [$sql, $images] = $this->extractArchive($zip);
            $zip->close();
        } finally {
            @unlink($tmpFile);
        }

        if (null === $sql) {
            throw new \RuntimeException('The demo data does not contain '.self::DEMO_SQL_FILE.'.');
        }

        /** @var Connection $connection */
        $connection = $container->get('database_connection');
        $columns = array_map(static fn ($column) => $column->getName(), $connection->createSchemaManager()->listTableColumns($this->strTable));

        $rows = (new DemoDataSqlParser($this->strTable, array_values($columns)))->parse($sql);

        if ([] === $rows) {
            throw new \RuntimeException('The demo data does not contain any vehicles.');
        }

        $connection->transactional(function (Connection $connection) use ($rows, $images): void {
            // empty table and insert demo data
            $connection->executeStatement('DELETE FROM '.$this->strTable);

            foreach ($rows as $row) {
                $data = [];

                foreach ($row as $column => $value) {
                    $data[$connection->quoteIdentifier($column)] = $value;
                }

                $connection->insert($this->strTable, $data);
            }

            // set random images
            if ([] === $images) {
                return;
            }

            $vehicleIds = $connection->fetchFirstColumn('SELECT vehicle_id FROM '.$this->strTable);

            foreach ($vehicleIds as $vehicleId) {
                $uuids = [];
                $count = random_int(1, \count($images));

                for ($i = 0; $i < $count; ++$i) {
                    $uuids[] = $images[array_rand($images)];
                }

                $serialized = serialize($uuids);

                $connection->executeStatement(
                    'UPDATE '.$this->strTable.' SET images=?, orderSRC=? WHERE vehicle_id=?',
                    [$serialized, $serialized, $vehicleId],
                );
            }
        });

        return \count($rows);
    }

    /**
     * Extracts the images of the archive and returns the SQL content.
     *
     * @return array{0: string|null, 1: array<string>}
     */
    private function extractArchive(\ZipArchive $zip): array
    {
        if (!is_dir(System::getContainer()->getParameter('kernel.project_dir').'/'.$this->strPath)) {
            new Folder($this->strPath);
        }

        $sql = null;
        $images = [];

        for ($i = 0; $i < $zip->numFiles; ++$i) {
            $name = (string) $zip->getNameIndex($i);

            // Skip folders and insecure paths
            if ('' === $name || str_ends_with($name, '/') || str_contains($name, '..') || str_contains($name, '\\') || str_starts_with($name, '/')) {
                continue;
            }

            if (self::DEMO_SQL_FILE === basename($name)) {
                $sql = (string) $zip->getFromIndex($i);
                continue;
            }

            // Only images are extracted
            if (!\in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::ALLOWED_IMAGE_EXTENSIONS, true)) {
                continue;
            }

            $data = $zip->getFromIndex($i);

            if (false === $data || false === @getimagesizefromstring($data)) {
                continue;
            }

            $path = $this->strPath.$name;

            File::putContent($path, $data);

            $model = FilesModel::findByPath($path) ?? Dbafs::addResource($path);

            if (null !== $model && str_contains($name, 'detail/')) {
                $images[] = $model->uuid;
            }
        }

        return [$sql, $images];
    }

    private function log(string $level, string $message, string $action): void
    {
        System::getContainer()
            ->get('monolog.logger.contao')
            ->log($level, $message, ['contao' => new ContaoContext(__METHOD__, $action)])
        ;
    }
}
