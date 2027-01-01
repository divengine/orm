<?php

namespace divengine\tests;

use divengine\orm;
use PDO;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/fixtures.php';

/**
 * Loading, inserting, saving and deleting, on SQLite in memory.
 *
 * Without pdo_sqlite these tests are skipped, unless ORM_REQUIRE_SQLITE is set (CI sets it).
 */
class DatabaseTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            if (getenv('ORM_REQUIRE_SQLITE')) {
                $this->fail('pdo_sqlite is required (ORM_REQUIRE_SQLITE is set)');
            }
            $this->markTestSkipped('pdo_sqlite is not available');
        }

        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE product (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, price INTEGER)');
        $this->pdo->exec("INSERT INTO product (name, price) VALUES ('Apple', 10), ('Banana', 35), ('Orange', 6)");
        orm::connectGlobal($this->pdo);
    }

    public function testLoadATableIntoItsRowClass(): void
    {
        $products = new Products();
        $products->load();

        $this->assertSame(3, $products->count());
        $first = $products->getItem(0);
        $this->assertInstanceOf(Product::class, $first);
        $this->assertSame('Apple', $first->name);
        $this->assertEquals(10, $first->price);
    }

    public function testLoadWithFilterLimitAndOffset(): void
    {
        $products = new Products();
        $products->load(1, 1, ['name'], 'price > ?', [5]);

        $this->assertSame(1, $products->count());
        $this->assertSame('Banana', $products->getItem(0)->name);
    }

    public function testRowClassWithoutSetData(): void
    {
        // before 1.1.0 this threw a ReflectionException (getMethod('setData'))
        $products = new PlainProducts();
        $products->load();

        $this->assertInstanceOf(PlainProduct::class, $products->getItem(1));
        $this->assertSame('Banana', $products->getItem(1)->name);
    }

    public function testGetFirstItemAndExists(): void
    {
        $products = new Products();
        $this->assertSame('Orange', $products->getFirstItem('name = ?', ['Orange'])->name);
        $this->assertTrue($products->exists('price = ?', [35], $found));
        $this->assertSame('Banana', $found->name);
        // nothing found: not the row of the previous search (before 1.1.0, it was)
        $this->assertFalse($products->exists('price = ?', [1000]));
        $this->assertNull($products->getFirstItem('price = ?', [1000]));
        $this->assertSame(0, $products->count());
    }

    public function testEachStopsAtBreak(): void
    {
        $products = new Products();
        $products->load();
        $names = [];
        $products->each(function ($item) use (&$names) {
            $names[] = $item->name;
            return count($names) === 2 ? orm::BREAK : null;
        });

        $this->assertSame(['Apple', 'Banana'], $names);
    }

    public function testRawDataOfATable(): void
    {
        $products = new Products();
        $products->load();
        $raw = $products->getRawData();

        // one entry per row, each with the row's data (before 1.1.0, the table's own data each time)
        $this->assertCount(3, $raw);
        $this->assertSame('Banana', $raw[1]['name']);
    }

    public function testInsertARecord(): void
    {
        $product = new Product();
        $product->name = 'Pear';
        $product->price = 12;
        $product->insert();

        // the id comes back from the database (RETURNING *)
        $this->assertEquals(4, $product->id);
        $this->assertSame('Pear', $this->pdo->query('SELECT name FROM product WHERE id = 4')->fetchColumn());
    }

    public function testSaveARecord(): void
    {
        $product = new Product();
        $product->load(null, null, '*', 'id = ?', [2]);
        $this->assertSame('Banana', $product->name);

        // two fields: before 1.1.0 only the first changed one was saved
        $product->name = 'Plantain';
        $product->price = 40;
        $product->save();

        $row = $this->pdo->query('SELECT name, price FROM product WHERE id = 2')->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('Plantain', $row['name']);
        $this->assertEquals(40, $row['price']);
    }

    public function testDeleteARecord(): void
    {
        $product = new Product();
        $product->load(null, null, '*', 'id = ?', [3]);
        $product->delete();

        $this->assertEquals(2, $this->pdo->query('SELECT count(*) FROM product')->fetchColumn());
    }

    public function testDeleteRowsOfATable(): void
    {
        (new Products())->delete('price < ?', [20]);

        $this->assertEquals(1, $this->pdo->query('SELECT count(*) FROM product')->fetchColumn());
    }
}
