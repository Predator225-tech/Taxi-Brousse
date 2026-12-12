<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ReservationsController;
use App\Utils\CsrfToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class ReservationsTariffTest extends TestCase
{
    public function testReservationUsesSelectedTripAndVehicleClassRate(): void
    {
        $session = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(16)),
        ]);
        $session->set('user', ['id' => 1, 'full_name' => 'Voyageur Test']);
        $csrf = new CsrfToken($session);

        $request = new Request();
        $request->data = new Collection([
            '_csrf_token' => $csrf->get(),
            'customer_name' => 'Voyageur Test',
            'customer_phone' => '0340000000',
            'customer_cin' => 'TEST-1',
            'product_id' => '1',
            'status_voiture_id' => '2',
            'quantity' => '2',
            'seat_number' => '',
            'notes' => '',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/reservations');

        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec(
            "CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                full_name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL,
                is_active INTEGER NOT NULL DEFAULT 1
            );
            INSERT INTO users (id, full_name, email, password_hash, role) VALUES
                (1, 'Voyageur Test', 'voyageur@example.test', 'hash', 'utilisateur');
            CREATE TABLE customers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                full_name TEXT NOT NULL,
                phone TEXT,
                cin_or_id TEXT,
                address TEXT,
                is_deleted INTEGER NOT NULL DEFAULT 0
            );
            CREATE TABLE categories (
                id INTEGER PRIMARY KEY,
                name TEXT NOT NULL
            );
            INSERT INTO categories (id, name) VALUES (1, 'Standard');
            CREATE TABLE status_voiture (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                prix INTEGER NOT NULL
            );
            INSERT INTO status_voiture (id, nom, prix) VALUES (2, 'Classe', 20000);
            CREATE TABLE products (
                id INTEGER PRIMARY KEY,
                category_id INTEGER NOT NULL,
                name TEXT NOT NULL,
                departure_city TEXT NOT NULL,
                arrival_city TEXT NOT NULL,
                departure_at TEXT,
                unit_price INTEGER NOT NULL,
                available_seats INTEGER NOT NULL,
                is_active INTEGER NOT NULL
            );
            INSERT INTO products (id, category_id, name, departure_city, arrival_city, unit_price, available_seats, is_active)
                VALUES (1, 1, 'Tana - Test', 'Tana', 'Test', 15000, 10, 1);
            CREATE TABLE tarifs_trajet (
                product_id INTEGER NOT NULL,
                status_voiture_id INTEGER NOT NULL,
                prix INTEGER NOT NULL,
                PRIMARY KEY (product_id, status_voiture_id)
            );
            INSERT INTO tarifs_trajet (product_id, status_voiture_id, prix) VALUES (1, 2, 42000);
            CREATE TABLE orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                customer_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                status TEXT NOT NULL,
                order_date TEXT NOT NULL DEFAULT (datetime('now')),
                total_amount INTEGER NOT NULL,
                notes TEXT,
                deleted_at TEXT,
                FOREIGN KEY (customer_id) REFERENCES customers(id),
                FOREIGN KEY (user_id) REFERENCES users(id)
            );
            CREATE TABLE order_lines (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER NOT NULL,
                product_id INTEGER NOT NULL,
                status_voiture_id INTEGER,
                seat_number TEXT,
                quantity INTEGER NOT NULL,
                unit_price INTEGER NOT NULL,
                line_total INTEGER NOT NULL,
                FOREIGN KEY (order_id) REFERENCES orders(id),
                FOREIGN KEY (product_id) REFERENCES products(id),
                FOREIGN KEY (status_voiture_id) REFERENCES status_voiture(id)
            )"
        );

        $controller = new ReservationsController($app, $db, $session, $csrf);
        $controller->store();

        $lineStatement = $db->query('SELECT status_voiture_id, unit_price, line_total FROM order_lines');
        $this->assertNotFalse($lineStatement);
        $line = $lineStatement->fetch();
        $this->assertSame(2, (int) $line['status_voiture_id']);
        $this->assertSame(42000, (int) $line['unit_price']);
        $this->assertSame(84000, (int) $line['line_total']);
        $totalStatement = $db->query('SELECT total_amount FROM orders');
        $this->assertNotFalse($totalStatement);
        $this->assertSame(84000, (int) $totalStatement->fetchColumn());
        $seatsStatement = $db->query('SELECT available_seats FROM products WHERE id = 1');
        $this->assertNotFalse($seatsStatement);
        $this->assertSame(8, (int) $seatsStatement->fetchColumn());
    }

    public function testInvalidQuantityShowsFieldErrorAndKeepsReservationValues(): void
    {
        $session = new Session([
            'test_mode' => true,
            'test_session_id' => bin2hex(random_bytes(16)),
        ]);
        $csrf = new CsrfToken($session);
        $request = new Request();
        $request->data = new Collection([
            '_csrf_token' => $csrf->get(),
            'customer_name' => 'Voyageur Test',
            'product_id' => '1',
            'status_voiture_id' => '2',
            'quantity' => '0',
            'seat_number' => 'A1',
            'notes' => 'Fenêtre',
        ]);

        $response = $this->getMockBuilder(\flight\net\Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['status'])
            ->getMock();
        $response->expects($this->once())->method('status')->with(422);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'response'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'reservations/create',
                $this->callback(static function (array $data): bool {
                    return $data['errors']['quantity'] === 'Le nombre de places doit être un entier supérieur ou égal à 1.'
                        && $data['formValues']['customer_name'] === 'Voyageur Test'
                        && $data['formValues']['seat_number'] === 'A1'
                        && $data['formValues']['notes'] === 'Fenêtre';
                })
            );

        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            "CREATE TABLE products (
                id INTEGER PRIMARY KEY,
                name TEXT NOT NULL,
                departure_city TEXT NOT NULL,
                arrival_city TEXT NOT NULL,
                departure_at TEXT,
                unit_price INTEGER NOT NULL,
                available_seats INTEGER NOT NULL,
                is_active INTEGER NOT NULL
            );
            CREATE TABLE tarifs_trajet (
                product_id INTEGER NOT NULL,
                status_voiture_id INTEGER NOT NULL,
                prix INTEGER NOT NULL
            );
            CREATE TABLE status_voiture (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                prix INTEGER NOT NULL
            );
            CREATE TABLE orders (
                id INTEGER PRIMARY KEY,
                status TEXT NOT NULL,
                deleted_at TEXT
            );
            CREATE TABLE order_lines (
                product_id INTEGER NOT NULL,
                seat_number TEXT,
                order_id INTEGER NOT NULL
            )"
        );

        $controller = new ReservationsController($app, $db, $session, $csrf);
        $controller->store();
    }
}
