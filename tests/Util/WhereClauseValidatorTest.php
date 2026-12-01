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

use Pdir\MobileDeBundle\Util\WhereClauseValidator;
use PHPUnit\Framework\TestCase;

class WhereClauseValidatorTest extends TestCase
{
    private WhereClauseValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new WhereClauseValidator(['id', 'type', 'vehicle_class', 'specifics_gearbox', 'consumer_price_amount', 'name']);
    }

    /**
     * @dataProvider validConditions
     */
    public function testAcceptsValidConditions(string $where): void
    {
        $this->assertNull($this->validator->validate($where));
    }

    public static function validConditions(): iterable
    {
        yield [''];
        yield ["specifics_gearbox='MANUAL_GEAR'"];
        yield ['vehicle_class!="Car"'];
        yield ["vehicle_class IN ('Car', 'Motorbike') AND consumer_price_amount <= 20000"];
        yield ["(type='sync' OR type='man') AND NOT name LIKE '%test%'"];
        yield ['consumer_price_amount BETWEEN 1000 AND 5000'];
        yield ['`name` IS NOT NULL'];
        yield ["name='It''s fine'"];
    }

    /**
     * @dataProvider invalidConditions
     */
    public function testRejectsInvalidConditions(string $where): void
    {
        $this->assertNotNull($this->validator->validate($where));
    }

    public static function invalidConditions(): iterable
    {
        yield 'unknown column' => ['password=1'];
        yield 'sub query' => ['id IN (SELECT id FROM tl_user)'];
        yield 'union' => ['1=1 UNION SELECT username FROM tl_user'];
        yield 'function' => ['SLEEP(5)'];
        yield 'function with space' => ['id = BENCHMARK (1000, 1)'];
        yield 'statement separator' => ['1=1; DROP TABLE tl_vehicle'];
        yield 'line comment' => ['1=1 -- comment'];
        yield 'hash comment' => ['1=1 # comment'];
        yield 'block comment' => ['1=1 /* comment */'];
        yield 'unterminated string' => ["name='abc"];
        yield 'backslash escape' => ["name='abc\\' OR 1=1 OR name='"];
        yield 'variables' => ['@@version'];
        yield 'unbalanced parentheses' => ['(id=1'];
        yield 'closing parenthesis first' => [')id=1('];
    }
}
