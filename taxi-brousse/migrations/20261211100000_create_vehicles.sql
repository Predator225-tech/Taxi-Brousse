CREATE TABLE IF NOT EXISTS status_voiture (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE CHECK (nom IN ('Premium', 'Classe', 'Standard')),
    prix INTEGER NOT NULL DEFAULT 0 CHECK (prix >= 0)
);

INSERT OR IGNORE INTO status_voiture (id, nom, prix) VALUES
    (1, 'Premium', 0),
    (2, 'Classe', 0),
    (3, 'Standard', 0);

CREATE TABLE IF NOT EXISTS voitures (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    numero_immatriculation TEXT NOT NULL UNIQUE,
    modele TEXT NOT NULL,
    marque TEXT NOT NULL,
    places INTEGER NOT NULL CHECK (places > 0),
    id_statut INTEGER NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (id_statut) REFERENCES status_voiture(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS disponibilite_voiture (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_voiture INTEGER NOT NULL,
    date_heure TEXT NOT NULL,
    disponible INTEGER NOT NULL DEFAULT 1 CHECK (disponible IN (0, 1)),
    UNIQUE (id_voiture, date_heure),
    FOREIGN KEY (id_voiture) REFERENCES voitures(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_voitures_statut ON voitures(id_statut);
CREATE INDEX IF NOT EXISTS idx_disponibilite_voiture_date ON disponibilite_voiture(id_voiture, date_heure);
