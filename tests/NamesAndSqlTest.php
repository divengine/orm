<?php

namespace divengine\tests;

use divengine\orm;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/fixtures.php';

/** What needs no database: names, SQL fragments, helpers */
class NamesAndSqlTest extends TestCase
{
    public function testVersionMatchesComposer(): void
    {
        $composer = json_decode((string) file_get_contents(__DIR__ . '/../composer.json'), true);
        $this->assertSame($composer['version'], orm::getVersion());
    }

    public function testUnderScoreAndCamelCaseNames(): void
    {
        $this->assertSame('order_line', orm::getUnderScoreName('OrderLine'));
        $this->assertSame('order_line_id', orm::getUnderScoreName('orderLineID'));
        $this->assertSame('orderLine', orm::getCamelCaseName('order_line'));
        $this->assertSame('OrderLine', orm::getCamelCaseName('order_line', true));
    }

    public function testMapNameComesFromTheShortClassName(): void
    {
        // a namespaced class: the table is order_line, not divengine_\tests_\order_line
        $this->assertSame('order_line', (new OrderLine())->getMapName());
        $this->assertSame('billing.invoice', (new Invoice())->getMapName());
        $this->assertSame('product', (new Products())->getMapName());
    }

    public function testPrepareFields(): void
    {
        $fields = ['id', 'label' => 'name'];
        $this->assertSame('id, name AS label', orm::prepareFields($fields));
        $star = '*';
        $this->assertSame('*', orm::prepareFields($star));
    }

    public function testPrepareFilter(): void
    {
        $filter = 'id = 1';
        $this->assertSame(' WHERE id = 1 ', orm::prepareFilter($filter));
        $empty = '';
        $this->assertSame('', orm::prepareFilter($empty));
        $array = ['a' => 1, 'or b' => 2];
        $this->assertSame(' WHERE AND a = 1 or b = 2 ', orm::prepareFilter($array));
    }

    public function testBuildQueryInsert(): void
    {
        $sql = (new Products())->buildQueryInsert('product', ['name' => 'x', 'price' => 1], 'id');
        $this->assertSame('INSERT INTO product (name,price) VALUES (:name,:price)  RETURNING id ;', $sql);
    }

    public function testStrBool(): void
    {
        $orm = new Products();
        $this->assertSame('false', $orm->strBool(null));
        $this->assertSame('false', $orm->strBool(false));
        $this->assertSame('true', $orm->strBool(0));
    }

    public function testProcessMetaQueryPrintsNothing(): void
    {
        orm::setMetaQueryProcessor(fn ($query, $args) => str_replace('{table}', $args['table'], $query));
        try {
            $this->expectOutputString('');
            $this->assertSame('SELECT * FROM product', orm::processMetaQuery('SELECT * FROM {table}', ['table' => 'product']));
        } finally {
            orm::setMetaQueryProcessor(null);
        }
    }
}
