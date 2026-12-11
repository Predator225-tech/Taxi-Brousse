CREATE TABLE IF NOT EXISTS tarifs_trajet (
    product_id INTEGER NOT NULL,
    status_voiture_id INTEGER NOT NULL,
    prix INTEGER NOT NULL CHECK (prix >= 0),
    PRIMARY KEY (product_id, status_voiture_id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (status_voiture_id) REFERENCES status_voiture(id) ON DELETE RESTRICT
);

ALTER TABLE order_lines
    ADD COLUMN status_voiture_id INTEGER REFERENCES status_voiture(id) ON DELETE RESTRICT;

CREATE INDEX IF NOT EXISTS idx_tarifs_trajet_status ON tarifs_trajet(status_voiture_id);

UPDATE status_voiture SET prix = 25000 WHERE nom = 'Premium';
UPDATE status_voiture SET prix = 20000 WHERE nom = 'Classe';
UPDATE status_voiture SET prix = 15000 WHERE nom = 'Standard';

INSERT OR IGNORE INTO tarifs_trajet (product_id, status_voiture_id, prix)
SELECT p.id, s.id,
       CASE p.code
           WHEN 'TNR-ABE-01' THEN CASE s.nom WHEN 'Premium' THEN 25000 WHEN 'Classe' THEN 20000 ELSE 15000 END
           WHEN 'TNR-TMM-01' THEN CASE s.nom WHEN 'Premium' THEN 60000 WHEN 'Classe' THEN 50000 ELSE 40000 END
           WHEN 'TNR-MJN-01' THEN CASE s.nom WHEN 'Premium' THEN 100000 WHEN 'Classe' THEN 85000 ELSE 70000 END
           WHEN 'TNR-FIA-01' THEN CASE s.nom WHEN 'Premium' THEN 55000 WHEN 'Classe' THEN 45000 ELSE 35000 END
           WHEN 'ABE-TNR-01' THEN CASE s.nom WHEN 'Premium' THEN 25000 WHEN 'Classe' THEN 20000 ELSE 15000 END
       END
FROM products p
CROSS JOIN status_voiture s
WHERE p.code IN ('TNR-ABE-01', 'TNR-TMM-01', 'TNR-MJN-01', 'TNR-FIA-01', 'ABE-TNR-01');
