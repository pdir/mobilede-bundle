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
 * Validates the custom WHERE condition of the vehicle list.
 *
 * Only a small, safe subset of SQL is allowed: column names of the vehicle table,
 * literals, comparison operators, AND/OR/NOT, IN, LIKE, BETWEEN, IS [NOT] NULL
 * and parentheses. Sub queries, functions, comments and multiple statements are
 * rejected.
 */
final class WhereClauseValidator
{
    private const KEYWORDS = ['AND', 'OR', 'NOT', 'IN', 'LIKE', 'BETWEEN', 'IS', 'NULL', 'TRUE', 'FALSE'];

    private const OPERATORS = ['=', '!=', '<>', '<', '>', '<=', '>=', '(', ')', ','];

    /**
     * @param array<string> $allowedColumns
     */
    public function __construct(private readonly array $allowedColumns)
    {
    }

    /**
     * Returns null if the condition is valid, otherwise the reason why it is invalid.
     */
    public function validate(string $where): string|null
    {
        $where = trim($where);

        if ('' === $where) {
            return null;
        }

        $tokens = $this->tokenize($where);

        if (null === $tokens) {
            return 'The condition contains invalid characters or an unterminated string.';
        }

        $depth = 0;

        foreach ($tokens as [$type, $value]) {
            switch ($type) {
                case 'string':
                case 'number':
                    break;

                case 'operator':
                    if ('(' === $value) {
                        ++$depth;
                    } elseif (')' === $value) {
                        --$depth;
                    }

                    if ($depth < 0) {
                        return 'Unbalanced parentheses.';
                    }
                    break;

                case 'word':
                    $upper = strtoupper($value);

                    if (\in_array($upper, self::KEYWORDS, true)) {
                        break;
                    }

                    if (!\in_array($value, $this->allowedColumns, true)) {
                        return \sprintf('"%s" is not an allowed column or keyword.', $value);
                    }
                    break;

                default:
                    return 'Invalid token.';
            }
        }

        if (0 !== $depth) {
            return 'Unbalanced parentheses.';
        }

        return null;
    }

    public function isValid(string $where): bool
    {
        return null === $this->validate($where);
    }

    /**
     * @return array<array{0: string, 1: string}>|null
     */
    private function tokenize(string $where): array|null
    {
        $tokens = [];
        $length = \strlen($where);
        $i = 0;

        while ($i < $length) {
            $char = $where[$i];

            if (ctype_space($char)) {
                ++$i;
                continue;
            }

            // String literal with single or double quotes; quotes are escaped by doubling them
            if ("'" === $char || '"' === $char) {
                $quote = $char;
                $j = $i + 1;
                $value = '';

                while (true) {
                    if ($j >= $length) {
                        return null;
                    }

                    if ('\\' === $where[$j]) {
                        // Backslash escapes are not allowed to avoid quote confusion
                        return null;
                    }

                    if ($quote === $where[$j]) {
                        if ($j + 1 < $length && $quote === $where[$j + 1]) {
                            $value .= $quote;
                            $j += 2;
                            continue;
                        }

                        break;
                    }

                    $value .= $where[$j];
                    ++$j;
                }

                $tokens[] = ['string', $value];
                $i = $j + 1;
                continue;
            }

            // Quoted identifier
            if ('`' === $char) {
                $end = strpos($where, '`', $i + 1);

                if (false === $end) {
                    return null;
                }

                $tokens[] = ['word', substr($where, $i + 1, $end - $i - 1)];
                $i = $end + 1;
                continue;
            }

            if (preg_match('/\G-?\d+(\.\d+)?/', $where, $match, 0, $i)) {
                $tokens[] = ['number', $match[0]];
                $i += \strlen($match[0]);
                continue;
            }

            if (preg_match('/\G[A-Za-z_][A-Za-z0-9_]*/', $where, $match, 0, $i)) {
                // A word directly followed by "(" is a function call, which is not allowed
                $next = $i + \strlen($match[0]);

                while ($next < $length && ctype_space($where[$next])) {
                    ++$next;
                }

                if ($next < $length && '(' === $where[$next] && 'IN' !== strtoupper($match[0])) {
                    return null;
                }

                $tokens[] = ['word', $match[0]];
                $i += \strlen($match[0]);
                continue;
            }

            foreach (['<=', '>=', '<>', '!='] as $operator) {
                if (substr($where, $i, 2) === $operator) {
                    $tokens[] = ['operator', $operator];
                    $i += 2;
                    continue 2;
                }
            }

            if (\in_array($char, self::OPERATORS, true)) {
                $tokens[] = ['operator', $char];
                ++$i;
                continue;
            }

            // Everything else (;, #, -- comments, /* */, @, …) is not allowed
            return null;
        }

        return $tokens;
    }
}
