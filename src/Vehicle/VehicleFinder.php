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

namespace Pdir\MobileDeBundle\Vehicle;

use Contao\CoreBundle\InsertTag\InsertTagParser;
use Doctrine\DBAL\Connection;
use Pdir\MobileDeBundle\Util\WhereClauseValidator;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Loads vehicles from tl_vehicle for the list and the reader.
 *
 * The finder is used by the Twig controllers and the legacy content elements,
 * so both render the same vehicles.
 */
#[Autoconfigure(public: true)]
class VehicleFinder
{
    public const TABLE = 'tl_vehicle';

    /**
     * Fields that are always loaded, because they are required to render the list.
     */
    private const REQUIRED_FIELDS = ['id', 'alias', 'published', 'type', 'account'];

    /**
     * @var array<string>|null
     */
    private array|null $columns = null;

    public function __construct(
        private readonly Connection $connection,
        private readonly InsertTagParser $insertTagParser,
        #[Autowire(service: 'monolog.logger.contao.error')]
        private readonly LoggerInterface|null $logger = null,
    ) {
    }

    /**
     * Returns the published vehicles for a list element.
     *
     * @return array<array<string, mixed>>
     */
    public function findForList(VehicleListCriteria $criteria): array
    {
        [$sql, $params] = $this->buildListQuery($criteria);

        return $this->connection->fetchAllAssociative($sql, $params);
    }

    /**
     * Builds the list query. Every user defined part is validated or bound as parameter.
     *
     * @return array{0: string, 1: array<int, mixed>}
     */
    public function buildListQuery(VehicleListCriteria $criteria): array
    {
        $columns = $this->getColumns();
        $where = ["published='1'"];
        $params = [];

        // Only use known columns, fall back to all columns
        $fields = array_values(array_intersect($criteria->fields, $columns));

        if ([] === $fields || \in_array('*', $criteria->fields, true)) {
            $select = '*';
        } else {
            $fields = array_values(array_unique([...$fields, ...array_intersect(self::REQUIRED_FIELDS, $columns)]));
            $select = implode(', ', array_map($this->quoteIdentifier(...), $fields));
        }

        $customWhere = $this->getCustomWhere($criteria);

        if (null !== $customWhere) {
            $where[] = '('.$customWhere.')';
        }

        if ('' !== $criteria->type) {
            $where[] = 'type=?';
            $params[] = $criteria->type;
        }

        if ([] !== $criteria->accounts) {
            $where[] = 'account IN ('.implode(', ', array_fill(0, \count($criteria->accounts), '?')).')';
            array_push($params, ...$criteria->accounts);
        }

        $sql = \sprintf('SELECT %s FROM %s WHERE %s', $select, self::TABLE, implode(' AND ', $where));

        // Order by (column name with an optional direction, e.g. "consumer_price_amount DESC")
        if ('' !== trim($criteria->sort)) {
            $sort = preg_split('/\s+/', trim($criteria->sort));
            $direction = isset($sort[1]) && 'DESC' === strtoupper($sort[1]) ? ' DESC' : '';

            if (\in_array($sort[0], $columns, true)) {
                $sql .= ' ORDER BY '.$this->quoteIdentifier($sort[0]).$direction;
            }
        }

        if ($criteria->limit > 0) {
            $sql .= ' LIMIT '.$criteria->limit;
        }

        return [$sql, $params];
    }

    /**
     * Returns a vehicle by its alias or null if it does not exist or is not published.
     *
     * @param array<int> $accounts restrict the vehicle to these accounts (empty = all accounts)
     *
     * @return array<string, mixed>|null
     */
    public function findByAlias(string $alias, bool $includeUnpublished = false, array $accounts = []): array|null
    {
        if ('' === $alias) {
            return null;
        }

        $sql = 'SELECT * FROM '.self::TABLE.' WHERE alias=?';
        $params = [$alias];

        if (!$includeUnpublished) {
            $sql .= " AND published='1'";
        }

        $accounts = array_values(array_filter(array_map('intval', $accounts)));

        if ([] !== $accounts) {
            $sql .= ' AND account IN ('.implode(', ', array_fill(0, \count($accounts), '?')).')';
            array_push($params, ...$accounts);
        }

        $row = $this->connection->fetchAssociative($sql.' LIMIT 1', $params);

        return false === $row ? null : $row;
    }

    /**
     * @return array<string>
     */
    public function getColumns(): array
    {
        if (null === $this->columns) {
            $this->columns = array_values(array_map(
                static fn ($column) => $column->getName(),
                $this->connection->createSchemaManager()->listTableColumns(self::TABLE),
            ));
        }

        return $this->columns;
    }

    /**
     * Returns the validated custom condition, "1=0" if it is invalid or null if there is none.
     */
    private function getCustomWhere(VehicleListCriteria $criteria): string|null
    {
        // Contao stores the back end input encoded
        $where = trim(html_entity_decode($criteria->where, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ('' === $where) {
            return null;
        }

        $where = $this->insertTagParser->replaceInline($where);
        $error = (new WhereClauseValidator($this->getColumns()))->validate($where);

        if (null === $error) {
            return $where;
        }

        $this->logger?->error(\sprintf('Invalid vehicle list condition in content element ID %s: %s', $criteria->elementId, $error));

        // Do not show any vehicles instead of ignoring the condition
        return '1=0';
    }

    /**
     * Quotes a column name (already validated against the columns of tl_vehicle).
     * quoteSingleIdentifier() exists since Doctrine DBAL 4.3, quoteIdentifier() is
     * deprecated there; Contao 5.3 may still use DBAL 3.
     */
    private function quoteIdentifier(string $identifier): string
    {
        if (method_exists($this->connection, 'quoteSingleIdentifier')) {
            return $this->connection->quoteSingleIdentifier($identifier);
        }

        return $this->connection->quoteIdentifier($identifier);
    }
}
