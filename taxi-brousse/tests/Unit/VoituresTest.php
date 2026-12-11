<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Voitures;
use PDO;
use PHPUnit\Framework\TestCase;

class VoituresTest extends TestCase
{
    private PDO $db;

    private Voitures $voitures;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('PRAGMA foreign_keys = ON');
        $this->db->exec(
            "CREATE TABLE status_voiture (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL UNIQUE,
                prix INTEGER NOT NULL CHECK (prix >= 0)
            );
            INSERT INTO status_voiture (id, nom, prix) VALUES (1, 'Premium', 25000);
            CREATE TABLE voitures (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                numero_immatriculation TEXT NOT NULL UNIQUE,
                modele TEXT NOT NULL,
                marque TEXT NOT NULL,
                places INTEGER NOT NULL CHECK (places > 0),
                id_statut INTEGER NOT NULL,
                created_at TEXT NOT NULL DEFAULT (datetime('now')),
                FOREIGN KEY (id_statut) REFERENCES status_voiture(id) ON DELETE RESTRICT
            );
            CREATE TABLE disponibilite_voiture (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_voiture INTEGER NOT NULL,
                date_heure TEXT NOT NULL,
                disponible INTEGER NOT NULL DEFAULT 1 CHECK (disponible IN (0, 1)),
                UNIQUE (id_voiture, date_heure),
                FOREIGN KEY (id_voiture) REFERENCES voitures(id) ON DELETE CASCADE
            )"
        );
        $this->voitures = new Voitures($this->db);
    }

    public function testVehicleCrudAndAvailabilityManagement(): void
    {
        $id = $this->voitures->create([
            'numero_immatriculation' => '1234 TAA',
            'modele' => 'Sprinter',
            'marque' => 'Mercedes',
            'places' => 18,
            'id_statut' => 1,
        ]);

        $vehicle = $this->voitures->findById($id);
        $this->assertNotNull($vehicle);
        $this->assertSame('Premium', $vehicle['statut_nom']);
        $this->assertSame(25000, (int) $vehicle['statut_prix']);
        $this->assertSame(1, count($this->voitures->all()));

        $this->assertTrue($this->voitures->update($id, [
            'numero_immatriculation' => '1234 TAA',
            'modele' => 'Sprinter Long',
            'marque' => 'Mercedes',
            'places' => 20,
            'id_statut' => 1,
        ]));

        $availabilityId = $this->voitures->createAvailability($id, [
            'date_heure' => '2026-12-15 08:00:00',
            'disponible' => 1,
        ]);
        $this->assertTrue($this->voitures->hasAvailability($id, $availabilityId));
        $this->assertTrue($this->voitures->updateAvailability($id, $availabilityId, [
            'date_heure' => '2026-12-15 08:00:00',
            'disponible' => 0,
        ]));
        $this->assertSame(0, (int) $this->voitures->getAvailability($id)[0]['disponible']);

        $this->assertTrue($this->voitures->delete($id));
        $this->assertNull($this->voitures->findById($id));
        $this->assertFalse($this->voitures->hasAvailability($id, $availabilityId));
    }
}
