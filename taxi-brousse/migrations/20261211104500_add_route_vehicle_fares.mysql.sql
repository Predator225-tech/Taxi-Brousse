CREATE TABLE IF NOT EXISTS `tarifs_trajet` (
    `product_id` INT UNSIGNED NOT NULL,
    `status_voiture_id` INT UNSIGNED NOT NULL,
    `prix` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`product_id`, `status_voiture_id`),
    KEY `idx_tarifs_trajet_status` (`status_voiture_id`),
    CONSTRAINT `fk_tarifs_trajet_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_tarifs_trajet_status`
        FOREIGN KEY (`status_voiture_id`) REFERENCES `status_voiture` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `order_lines`
    ADD COLUMN `status_voiture_id` INT UNSIGNED NULL,
    ADD CONSTRAINT `fk_order_lines_status_voiture`
        FOREIGN KEY (`status_voiture_id`) REFERENCES `status_voiture` (`id`) ON DELETE RESTRICT;

UPDATE `status_voiture` SET `prix` = 25000 WHERE `nom` = 'Premium';
UPDATE `status_voiture` SET `prix` = 20000 WHERE `nom` = 'Classe';
UPDATE `status_voiture` SET `prix` = 15000 WHERE `nom` = 'Standard';

INSERT IGNORE INTO `tarifs_trajet` (`product_id`, `status_voiture_id`, `prix`)
SELECT p.`id`, s.`id`,
       CASE p.`code`
           WHEN 'TNR-ABE-01' THEN CASE s.`nom` WHEN 'Premium' THEN 25000 WHEN 'Classe' THEN 20000 ELSE 15000 END
           WHEN 'TNR-TMM-01' THEN CASE s.`nom` WHEN 'Premium' THEN 60000 WHEN 'Classe' THEN 50000 ELSE 40000 END
           WHEN 'TNR-MJN-01' THEN CASE s.`nom` WHEN 'Premium' THEN 100000 WHEN 'Classe' THEN 85000 ELSE 70000 END
           WHEN 'TNR-FIA-01' THEN CASE s.`nom` WHEN 'Premium' THEN 55000 WHEN 'Classe' THEN 45000 ELSE 35000 END
           WHEN 'ABE-TNR-01' THEN CASE s.`nom` WHEN 'Premium' THEN 25000 WHEN 'Classe' THEN 20000 ELSE 15000 END
       END
FROM `products` p
CROSS JOIN `status_voiture` s
WHERE p.`code` IN ('TNR-ABE-01', 'TNR-TMM-01', 'TNR-MJN-01', 'TNR-FIA-01', 'ABE-TNR-01');
