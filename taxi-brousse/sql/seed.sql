-- seed.sql : données de démonstration fictives
-- À exécuter après le schéma, sur une base vide.
-- Mot de passe de tous les comptes : Demo1234!  (hash bcrypt)
PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

INSERT OR IGNORE INTO users (id, full_name, email, password_hash, role, is_active) VALUES
(1, 'Admin Démo',        'admin@demo.mg',        '$2b$12$OtSAZLZi4UoWwcems5sl3.UzuDNRugMR55cr6UdmXixXfe8OB5Vxu', 'administrateur', 1),
(2, 'Gestionnaire Démo', 'gestionnaire@demo.mg', '$2b$12$OtSAZLZi4UoWwcems5sl3.UzuDNRugMR55cr6UdmXixXfe8OB5Vxu', 'gestionnaire',   1),
(3, 'Agent Guichet',     'agent@demo.mg',        '$2b$12$OtSAZLZi4UoWwcems5sl3.UzuDNRugMR55cr6UdmXixXfe8OB5Vxu', 'utilisateur',    1),
(4, 'Ancien Agent',      'ancien@demo.mg',       '$2b$12$OtSAZLZi4UoWwcems5sl3.UzuDNRugMR55cr6UdmXixXfe8OB5Vxu', 'utilisateur',    0);

INSERT OR IGNORE INTO customers (id, full_name, phone, cin_or_id, address, is_deleted) VALUES
(1, 'Rakoto Jean',      '034 00 000 01', 'DEMO-0001', 'Analakely, Antananarivo', 0),
(2, 'Rasoa Marie',      '032 00 000 02', 'DEMO-0002', 'Antsirabe',               0),
(3, 'Randria Paul',     '033 00 000 03', 'DEMO-0003', 'Toamasina',               0),
(4, 'Razafy Hanitra',   '038 00 000 04', 'DEMO-0004', 'Fianarantsoa',            0),
(5, 'Andry Nirina',     '034 00 000 05', 'DEMO-0005', 'Mahajanga',               0),
(6, 'Client Supprimé',  NULL,            NULL,        NULL,                      1);

INSERT OR IGNORE INTO categories (id, name, description) VALUES
(1, 'Standard', 'Taxi-brousse classique'),
(2, 'Premium',  'Confort amélioré'),
(3, 'VIP',      'Sièges larges et climatisation');

INSERT OR IGNORE INTO status_voiture (id, nom, prix) VALUES
(1, 'Premium', 25000),
(2, 'Classe', 20000),
(3, 'Standard', 15000);

-- available_seats tient déjà compte des commandes non annulées ci-dessous
INSERT OR IGNORE INTO products
(id, category_id, code, name, departure_city, arrival_city, departure_at, vehicle_plate, unit_price, available_seats, is_active) VALUES
(1, 1, 'TNR-ABE-01', 'Tana - Antsirabe',    'Antananarivo', 'Antsirabe',    '2026-12-15 07:00:00', '0001 TAA', 15000, 16, 1),
(2, 2, 'TNR-TMM-01', 'Tana - Toamasina',    'Antananarivo', 'Toamasina',    '2026-12-15 08:00:00', '0002 TAB', 40000, 15, 1),
(3, 3, 'TNR-MJN-01', 'Tana - Mahajanga',    'Antananarivo', 'Mahajanga',    '2026-12-16 18:00:00', '0003 TAC', 70000, 11, 1),
(4, 1, 'TNR-FIA-01', 'Tana - Fianarantsoa', 'Antananarivo', 'Fianarantsoa', '2026-12-17 06:30:00', '0004 TAD', 35000, 18, 1),
(5, 1, 'ABE-TNR-01', 'Antsirabe - Tana',    'Antsirabe',    'Antananarivo', '2026-12-01 13:00:00', '0001 TAA', 15000,  0, 0);

INSERT OR IGNORE INTO tarifs_trajet (product_id, status_voiture_id, prix) VALUES
(1, 1, 25000), (1, 2, 20000), (1, 3, 15000),
(2, 1, 60000), (2, 2, 50000), (2, 3, 40000),
(3, 1, 100000), (3, 2, 85000), (3, 3, 70000),
(4, 1, 55000), (4, 2, 45000), (4, 3, 35000),
(5, 1, 25000), (5, 2, 20000), (5, 3, 15000);

INSERT OR IGNORE INTO orders (id, customer_id, user_id, status, order_date, notes, deleted_at) VALUES
(1, 1, 3, 'confirmee',  '2026-12-05 09:15:00', 'Deux places côte à côte', NULL),
(2, 2, 3, 'en_attente', '2026-12-06 10:30:00', NULL,                      NULL),
(3, 3, 2, 'confirmee',  '2026-12-06 14:00:00', 'Bagage volumineux',       NULL),
(4, 4, 3, 'annulee',    '2026-12-07 08:45:00', 'Annulée par le client',   NULL),
(5, 5, 2, 'embarquee',  '2026-11-30 11:00:00', NULL,                      NULL);

INSERT OR IGNORE INTO order_lines (id, order_id, product_id, status_voiture_id, seat_number, quantity, unit_price, line_total) VALUES
(1, 1, 1, 3, 'A1', 1, 15000, 15000),
(2, 1, 1, 3, 'A2', 1, 15000, 15000),
(3, 2, 2, 3, 'B1', 1, 40000, 40000),
(4, 3, 3, 3, 'A1', 1, 70000, 70000),
(5, 4, 4, 3, 'C3', 1, 35000, 35000),
(6, 5, 5, 3, 'A4', 1, 15000, 15000);

UPDATE orders
SET total_amount = (SELECT COALESCE(SUM(line_total), 0) FROM order_lines WHERE order_id = orders.id)
WHERE id BETWEEN 1 AND 5;

INSERT OR IGNORE INTO audit_logs (id, user_id, action, entity_type, entity_id, details, created_at) VALUES
(1, 3, 'creation',     'order',   1, 'Commande créée',        '2026-12-05 09:15:00'),
(2, 3, 'creation',     'order',   2, 'Commande créée',        '2026-12-06 10:30:00'),
(3, 2, 'creation',     'order',   3, 'Commande créée',        '2026-12-06 14:00:00'),
(4, 3, 'annulation',   'order',   4, 'Annulation client',     '2026-12-07 09:00:00'),
(5, 1, 'desactivation','user',    4, 'Compte désactivé',      '2026-12-07 10:00:00');

COMMIT;