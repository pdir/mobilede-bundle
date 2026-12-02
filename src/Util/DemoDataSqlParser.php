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

/**
 * Parses the demo data SQL file into rows.
 *
 * The SQL file is never executed. Only "INSERT INTO tl_vehicle" statements with
 * literal values (strings, numbers, hexadecimal values, NULL) are accepted and
 * converted into rows, which are inserted with prepared statements afterwards.
 * Values of columns that do not exist in the table are skipped.
 */
final class DemoDataSqlParser
{
    /**
     * @param array<string> $allowedColumns columns of the target table in table order
     */
    public function __construct(
        private readonly string $table,
        private readonly array $allowedColumns,
    ) {
    }

    /**
     * @return array<array<string, string|null>>
     *
     * @throws \InvalidArgumentException if the SQL contains anything else than the allowed INSERT statements
     */
    public function parse(string $sql): array
    {
        $rows = [];
        $sql = str_replace(["\r\n", "\r"], "\n", $sql);

        foreach ($this->splitStatements($sql) as $statement) {
            foreach ($this->parseStatement($statement) as $row) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * Splits the SQL into statements, ignoring semicolons inside string literals and removing comments.
     *
     * @return array<string>
     */
    private function splitStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $length = \strlen($sql);
        $quote = null;

        for ($i = 0; $i < $length; ++$i) {
            $char = $sql[$i];

            if (null !== $quote) {
                $current .= $char;

                if ('\\' === $char && $i + 1 < $length) {
                    $current .= $sql[++$i];
                } elseif ($char === $quote) {
                    $quote = null;
                }

                continue;
            }

            // Line comments
            if (('-' === $char && '-' === ($sql[$i + 1] ?? '')) || '#' === $char) {
                $end = strpos($sql, "\n", $i);
                $i = false === $end ? $length : $end;
                continue;
            }

            // Block comments (e.g. /*!40101 SET … */ from mysqldump)
            if ('/' === $char && '*' === ($sql[$i + 1] ?? '')) {
                $end = strpos($sql, '*/', $i + 2);
                $i = false === $end ? $length : $end + 1;
                continue;
            }

            if ("'" === $char || '"' === $char) {
                $quote = $char;
            }

            if (';' === $char) {
                if ('' !== trim($current)) {
                    $statements[] = trim($current);
                }

                $current = '';
                continue;
            }

            $current .= $char;
        }

        if (null !== $quote) {
            throw new \InvalidArgumentException('Unterminated string literal in demo data.');
        }

        if ('' !== trim($current)) {
            $statements[] = trim($current);
        }

        return $statements;
    }

    /**
     * @return array<array<string, string|null>>
     */
    private function parseStatement(string $statement): array
    {
        $table = preg_quote($this->table, '/');

        // Statements of SQL dumps which are not needed are ignored (they are never executed)
        if (preg_match('/^(SET\s|LOCK\s+TABLES\s|UNLOCK\s+TABLES|TRUNCATE\s+(TABLE\s+)?`?'.$table.'`?$|DELETE\s+FROM\s+`?'.$table.'`?$)/i', $statement)) {
            return [];
        }

        if (!preg_match('/^INSERT\s+INTO\s+`?'.$table.'`?\s*(\((?<columns>[^)]*)\))?\s*VALUES\s*(?<values>.+)$/is', $statement, $match)) {
            throw new \InvalidArgumentException(\sprintf('Only "INSERT INTO %s" statements are allowed in the demo data.', $this->table));
        }

        if ('' !== trim($match['columns'] ?? '')) {
            $columns = array_map(static fn ($column) => trim($column, " \t\n`"), explode(',', $match['columns']));
        } else {
            $columns = $this->allowedColumns;
        }

        foreach ($columns as $column) {
            if (!preg_match('/^[A-Za-z0-9_]+$/', $column)) {
                throw new \InvalidArgumentException(\sprintf('Invalid column name "%s" in demo data.', $column));
            }
        }

        // Columns that do not exist in the table (e.g. fields of the sync bundle in
        // the free edition) are skipped; only known columns are ever inserted
        $knownColumns = array_flip(array_intersect($columns, $this->allowedColumns));

        $rows = [];

        foreach ($this->parseValueLists($match['values']) as $values) {
            if (\count($values) !== \count($columns)) {
                throw new \InvalidArgumentException('The number of values does not match the number of columns in the demo data.');
            }

            $rows[] = array_intersect_key(array_combine($columns, $values), $knownColumns);
        }

        return $rows;
    }

    /**
     * Parses "(1, 'a', NULL), (2, 'b', NULL)".
     *
     * @return array<array<string|null>>
     */
    private function parseValueLists(string $values): array
    {
        $lists = [];
        $length = \strlen($values);
        $i = 0;

        $skipWhitespace = static function () use (&$i, $length, $values): void {
            while ($i < $length && ctype_space($values[$i])) {
                ++$i;
            }
        };

        while (true) {
            $skipWhitespace();

            if ($i >= $length || '(' !== $values[$i]) {
                throw new \InvalidArgumentException('Invalid value list in demo data.');
            }

            ++$i;
            $list = [];

            while (true) {
                $skipWhitespace();
                $list[] = $this->parseLiteral($values, $i);
                $skipWhitespace();

                if ($i < $length && ',' === $values[$i]) {
                    ++$i;
                    continue;
                }

                if ($i < $length && ')' === $values[$i]) {
                    ++$i;
                    break;
                }

                throw new \InvalidArgumentException('Invalid value list in demo data.');
            }

            $lists[] = $list;
            $skipWhitespace();

            if ($i >= $length) {
                break;
            }

            if (',' !== $values[$i]) {
                throw new \InvalidArgumentException('Invalid value list in demo data.');
            }

            ++$i;
        }

        return $lists;
    }

    private function parseLiteral(string $values, int &$i): string|null
    {
        $length = \strlen($values);
        $char = $values[$i] ?? '';

        if ("'" === $char || '"' === $char) {
            $quote = $char;
            $result = '';
            ++$i;

            while ($i < $length) {
                $c = $values[$i];

                if ('\\' === $c && $i + 1 < $length) {
                    $next = $values[$i + 1];
                    $result .= match ($next) {
                        'n' => "\n",
                        'r' => "\r",
                        't' => "\t",
                        '0' => "\0",
                        'Z' => "\x1a",
                        default => $next,
                    };
                    $i += 2;
                    continue;
                }

                if ($c === $quote) {
                    if ($i + 1 < $length && $values[$i + 1] === $quote) {
                        $result .= $quote;
                        $i += 2;
                        continue;
                    }

                    ++$i;

                    return $result;
                }

                $result .= $c;
                ++$i;
            }

            throw new \InvalidArgumentException('Unterminated string literal in demo data.');
        }

        // Hexadecimal literals of binary columns (0x… or X'…', e.g. from Contao or mysqldump backups)
        if (preg_match('/\G(?:0x([0-9a-f]+)|x\'([0-9a-f]*)\')/i', $values, $match, 0, $i)) {
            $i += \strlen($match[0]);
            $hex = $match[1].($match[2] ?? '');

            return (string) hex2bin(\strlen($hex) % 2 ? '0'.$hex : $hex);
        }

        if (preg_match('/\G-?\d+(\.\d+)?(e[+-]?\d+)?/i', $values, $match, 0, $i)) {
            $i += \strlen($match[0]);

            return $match[0];
        }

        if (0 === strncasecmp(substr($values, $i, 4), 'NULL', 4)) {
            $i += 4;

            return null;
        }

        throw new \InvalidArgumentException('Only literal values (strings, numbers, NULL) are allowed in the demo data.');
    }
}
