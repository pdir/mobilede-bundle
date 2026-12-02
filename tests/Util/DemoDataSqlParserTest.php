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

use Pdir\MobileDeBundle\Util\DemoDataSqlParser;
use PHPUnit\Framework\TestCase;

class DemoDataSqlParserTest extends TestCase
{
    private DemoDataSqlParser $parser;

    protected function setUp(): void
    {
        $this->parser = new DemoDataSqlParser('tl_vehicle', ['id', 'name', 'price']);
    }

    public function testParsesInsertStatements(): void
    {
        $sql = <<<'SQL'
            -- dump
            /*!40101 SET NAMES utf8 */;
            SET FOREIGN_KEY_CHECKS=0;
            LOCK TABLES `tl_vehicle` WRITE;
            INSERT INTO `tl_vehicle` (`id`, `name`, `price`) VALUES (1, 'BMW; 320d', 1000.5), (2, 'It''s \'ok\'', NULL);
            INSERT INTO tl_vehicle VALUES (3, "Audi", -1);
            UNLOCK TABLES;
            SQL;

        $rows = $this->parser->parse($sql);

        $this->assertSame([
            ['id' => '1', 'name' => 'BMW; 320d', 'price' => '1000.5'],
            ['id' => '2', 'name' => "It's 'ok'", 'price' => null],
            ['id' => '3', 'name' => 'Audi', 'price' => '-1'],
        ], $rows);
    }

    public function testSkipsUnknownColumns(): void
    {
        $rows = $this->parser->parse("INSERT INTO `tl_vehicle` (`id`, `password`, `name`) VALUES (1, 'x', 'BMW');");

        $this->assertSame([['id' => '1', 'name' => 'BMW']], $rows);
    }

    public function testParsesHexadecimalValues(): void
    {
        $rows = $this->parser->parse("INSERT INTO tl_vehicle (id, name, price) VALUES (1, 0x613a313a7b7d, X'0A');");

        $this->assertSame([['id' => '1', 'name' => 'a:1:{}', 'price' => "\n"]], $rows);
    }

    /**
     * @dataProvider maliciousStatements
     */
    public function testRejectsMaliciousStatements(string $sql): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->parser->parse($sql);
    }

    public static function maliciousStatements(): iterable
    {
        yield 'other table' => ["INSERT INTO tl_user (id) VALUES (1);"];
        yield 'update' => ["UPDATE tl_user SET admin=1;"];
        yield 'drop' => ["DROP TABLE tl_user;"];
        yield 'invalid column name' => ["INSERT INTO tl_vehicle (id, `name` = 1) VALUES (1, 'x');"];
        yield 'hex function' => ["INSERT INTO tl_vehicle (id, name, price) VALUES (1, 0xZZ, 1);"];
        yield 'sub query' => ["INSERT INTO tl_vehicle (id, name, price) VALUES (1, (SELECT password FROM tl_user LIMIT 1), 1);"];
        yield 'function' => ["INSERT INTO tl_vehicle (id, name, price) VALUES (1, SLEEP(5), 1);"];
        yield 'second statement in value list' => ["INSERT INTO tl_vehicle (id, name, price) VALUES (1, 'a', 1) ON DUPLICATE KEY UPDATE name='b';"];
        yield 'column count' => ["INSERT INTO tl_vehicle (id, name) VALUES (1);"];
        yield 'unterminated' => ["INSERT INTO tl_vehicle (id, name, price) VALUES (1, 'a, 1);"];
    }
}
