<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Trajets;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

class TrajetsTariffsTest extends TestCase
{
    private PDO $db;

    private Trajets $trajets;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('PRAGMA foreign_keys = ON');
        $this->db->exec(
            "CREATE TABLE categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE,
                description TEXT
            );
            INSERT INTO categories (id, name) VALUES (1, 'Standard');
            CREATE TABLE status_voiture (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL UNIQUE,
                prix INTEGER NOT NULL CHECK (prix >= 0)
            );
            INSERT INTO status_voiture (id, nom, prix) VALUES
                (1, 'Premium', 25000),
                (2, 'Classe', 20000),
                (3, 'Standard', 15000);
            CREATE TABLE products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                category_id INTEGER NOT NULL,
                code TEXT UNIQUE,
                name TEXT NOT NULL,
                departure_city TEXT NOT NULL,
                arrival_city TEXT NOT NULL,
                departure_at TEXT,
                vehicle_plate TEXT,
                unit_price INTEGER NOT NULL CHECK (unit_price >= 0),
                available_seats INTEGER NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL DEFAULT (datetime('now')),
                FOREIGN KEY (category_id) REFERENCES categories(id)
            );
            CREATE TABLE tarifs_trajet (
                product_id INTEGER NOT NULL,
                status_voiture_id INTEGER NOT NULL,
                prix INTEGER NOT NULL CHECK (prix >= 0),
                PRIMARY KEY (product_id, status_voiture_id),
                FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                FOREIGN KEY (status_voiture_id) REFERENCES status_voiture(id)
            )"
        );
        $this->trajets = new Trajets($this->db);
    }

    public function testTripRatesAreCreatedUpdatedAndUsedAsDisplayPrice(): void
    {
        $data = [
            'category_id' => 1,
            'code' => 'TNR-TEST',
            'name' => 'Tana - Test',
            'departure_city' => 'Antananarivo',
            'arrival_city' => 'Test',
            'departure_at' => null,
            'vehicle_plate' => null,
            'unit_price' => 30000,
            'available_seats' => 12,
            'is_active' => 1,
            'tarifs' => [1 => 50000, 2 => 40000, 3 => 30000],
        ];

        $id = $this->trajets->create($data);
        $this->assertSame(3, count($this->trajets->getTariffsByProductId($id)));
        $created = $this->trajets->findById($id);
        $this->assertNotNull($created);
        $this->assertSame(30000, (int) $created['unit_price']);

        $data['tarifs'] = [1 => 60000, 2 => 45000, 3 => 35000];
        $data['unit_price'] = 35000;
        $this->assertTrue($this->trajets->update($id, $data));
        $this->assertSame(35000, (int) $this->trajets->paginate()['items'][0]['unit_price']);
        $this->assertSame(60000, (int) $this->trajets->getTariffsByProductId($id)[0]['prix']);
    }

    public function testInvalidRateRollsBackTripCreation(): void
    {
        $this->expectException(PDOException::class);
        try {
            $this->trajets->create([
                'category_id' => 1,
                'code' => 'TNR-INVALID',
                'name' => 'Invalid rate test',
                'departure_city' => 'Antananarivo',
                'arrival_city' => 'Test',
                'departure_at' => null,
                'vehicle_plate' => null,
                'unit_price' => 30000,
                'available_seats' => 12,
                'is_active' => 1,
                'tarifs' => [999 => 30000],
            ]);
        } finally {
            $stmt = $this->db->query('SELECT COUNT(*) FROM products');
            $this->assertNotFalse($stmt);
            $this->assertSame(0, (int) $stmt->fetchColumn());
        }
    }
}
