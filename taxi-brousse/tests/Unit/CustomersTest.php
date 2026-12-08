<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Customers;
use PDO;
use PHPUnit\Framework\TestCase;

class CustomersTest extends TestCase
{
    private PDO $db;

    private Customers $customers;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec(
            'CREATE TABLE customers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                full_name TEXT NOT NULL,
                phone TEXT,
                cin_or_id TEXT,
                address TEXT,
                is_deleted INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );
        $this->customers = new Customers($this->db);
    }

    public function testCreateUpdateSearchPaginationAndSoftDelete(): void
    {
        $firstId = $this->customers->create([
            'full_name' => 'Rakoto Jean',
            'phone' => '034000001',
            'cin_or_id' => 'ID-001',
            'address' => 'Antananarivo',
        ]);
        $secondId = $this->customers->create([
            'full_name' => 'Rasoa Marie',
            'phone' => null,
            'cin_or_id' => null,
            'address' => 'Antsirabe',
        ]);

        $page = $this->customers->paginate('Rakoto', 'active', 1, 1);
        $this->assertSame(1, $page['total']);
        $this->assertSame('Rakoto Jean', $page['items'][0]['full_name']);

        $this->assertTrue($this->customers->update($firstId, [
            'full_name' => 'Rakoto Jean Updated',
            'phone' => '034000002',
            'cin_or_id' => 'ID-001',
            'address' => 'Toamasina',
        ]));
        $updated = $this->customers->findById($firstId);
        $this->assertNotNull($updated);
        $this->assertSame('Rakoto Jean Updated', $updated['full_name']);

        $this->assertTrue($this->customers->softDelete($firstId));
        $this->assertSame(1, $this->customers->paginate('', 'active')['total']);
        $this->assertSame(1, $this->customers->paginate('', 'deleted')['total']);
        $this->assertSame($secondId, $this->customers->paginate('', 'active')['items'][0]['id']);
    }
}
