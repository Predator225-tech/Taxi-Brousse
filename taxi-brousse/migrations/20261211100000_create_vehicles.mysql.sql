CREATE TABLE IF NOT EXISTS `status_voiture` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom` VARCHAR(50) NOT NULL CHECK (`nom` IN ('Premium', 'Classe', 'Standard')),
    `prix` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_status_voiture_nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `status_voiture` (`id`, `nom`, `prix`) VALUES
    (1, 'Premium', 0),
    (2, 'Classe', 0),
    (3, 'Standard', 0);

CREATE TABLE IF NOT EXISTS `voitures` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `numero_immatriculation` VARCHAR(32) NOT NULL,
    `modele` VARCHAR(100) NOT NULL,
    `marque` VARCHAR(100) NOT NULL,
    `places` SMALLINT UNSIGNED NOT NULL CHECK (`places` > 0),
    `id_statut` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_voitures_immatriculation` (`numero_immatriculation`),
    KEY `idx_voitures_statut` (`id_statut`),
    CONSTRAINT `fk_voitures_statut`
        FOREIGN KEY (`id_statut`) REFERENCES `status_voiture` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `disponibilite_voiture` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_voiture` INT UNSIGNED NOT NULL,
    `date_heure` DATETIME NOT NULL,
    `disponible` TINYINT(1) NOT NULL DEFAULT 1 CHECK (`disponible` IN (0, 1)),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_disponibilite_voiture_date` (`id_voiture`, `date_heure`),
    KEY `idx_disponibilite_voiture_date` (`id_voiture`, `date_heure`),
    CONSTRAINT `fk_disponibilite_voiture_voiture`
        FOREIGN KEY (`id_voiture`) REFERENCES `voitures` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
