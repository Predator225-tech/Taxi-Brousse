<?php

declare(strict_types=1);

namespace App\Model;

use PDO;
use RuntimeException;

class Voitures
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $sql = 'SELECT v.id, v.numero_immatriculation, v.modele, v.marque, v.places,
                       v.id_statut, v.created_at, s.nom AS statut_nom, s.prix AS statut_prix,
                       (SELECT COUNT(*) FROM disponibilite_voiture d WHERE d.id_voiture = v.id) AS total_creneaux,
                       (SELECT COUNT(*) FROM disponibilite_voiture d WHERE d.id_voiture = v.id AND d.disponible = 1) AS creneaux_disponibles
                FROM voitures v
                JOIN status_voiture s ON s.id = v.id_statut
                ORDER BY v.numero_immatriculation ASC';

        $stmt = $this->db->query($sql);
        if ($stmt === false) {
            throw new RuntimeException('Failed to retrieve vehicles.');
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT v.id, v.numero_immatriculation, v.modele, v.marque, v.places,
                    v.id_statut, v.created_at, s.nom AS statut_nom, s.prix AS statut_prix
             FROM voitures v
             JOIN status_voiture s ON s.id = v.id_statut
             WHERE v.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $voiture = $stmt->fetch(PDO::FETCH_ASSOC);

        return $voiture !== false ? $voiture : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStatuses(): array
    {
        $stmt = $this->db->query('SELECT id, nom, prix FROM status_voiture ORDER BY id ASC');
        if ($stmt === false) {
            throw new RuntimeException('Failed to retrieve vehicle categories.');
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO voitures (numero_immatriculation, modele, marque, places, id_statut)
             VALUES (:numero_immatriculation, :modele, :marque, :places, :id_statut)'
        );
        $stmt->execute([
            ':numero_immatriculation' => trim((string) $data['numero_immatriculation']),
            ':modele' => trim((string) $data['modele']),
            ':marque' => trim((string) $data['marque']),
            ':places' => (int) $data['places'],
            ':id_statut' => (int) $data['id_statut'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE voitures
             SET numero_immatriculation = :numero_immatriculation,
                 modele = :modele,
                 marque = :marque,
                 places = :places,
                 id_statut = :id_statut
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':numero_immatriculation' => trim((string) $data['numero_immatriculation']),
            ':modele' => trim((string) $data['modele']),
            ':marque' => trim((string) $data['marque']),
            ':places' => (int) $data['places'],
            ':id_statut' => (int) $data['id_statut'],
        ]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM voitures WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAvailability(int $vehicleId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, id_voiture, date_heure, disponible
             FROM disponibilite_voiture
             WHERE id_voiture = :id_voiture
             ORDER BY date_heure ASC'
        );
        $stmt->execute([':id_voiture' => $vehicleId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array{date_heure: string, disponible: int} $data
     */
    public function createAvailability(int $vehicleId, array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO disponibilite_voiture (id_voiture, date_heure, disponible)
             VALUES (:id_voiture, :date_heure, :disponible)'
        );
        $stmt->execute([
            ':id_voiture' => $vehicleId,
            ':date_heure' => $data['date_heure'],
            ':disponible' => $data['disponible'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function hasAvailability(int $vehicleId, int $availabilityId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM disponibilite_voiture WHERE id = :id AND id_voiture = :id_voiture'
        );
        $stmt->execute([
            ':id' => $availabilityId,
            ':id_voiture' => $vehicleId,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @param array{date_heure: string, disponible: int} $data
     */
    public function updateAvailability(int $vehicleId, int $availabilityId, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE disponibilite_voiture
             SET date_heure = :date_heure, disponible = :disponible
             WHERE id = :id AND id_voiture = :id_voiture'
        );
        $stmt->execute([
            ':id' => $availabilityId,
            ':id_voiture' => $vehicleId,
            ':date_heure' => $data['date_heure'],
            ':disponible' => $data['disponible'],
        ]);

        return $stmt->rowCount() > 0;
    }

    public function deleteAvailability(int $vehicleId, int $availabilityId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM disponibilite_voiture WHERE id = :id AND id_voiture = :id_voiture'
        );
        $stmt->execute([
            ':id' => $availabilityId,
            ':id_voiture' => $vehicleId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function updateStatusPrice(int $statusId, int $price): bool
    {
        $stmt = $this->db->prepare('UPDATE status_voiture SET prix = :prix WHERE id = :id');
        $stmt->execute([':id' => $statusId, ':prix' => $price]);

        return $stmt->rowCount() > 0;
    }
}
