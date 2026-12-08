<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use PDO;
use PHPUnit\Framework\TestCase;

class DatabaseFactoryTest extends TestCase
{
    public function testSqliteConnectionUsesPdoOptionsAndEnablesForeignKeys(): void
    {
        $db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => ':memory:',
            ],
        ]));

        $this->assertSame(PDO::ERRMODE_EXCEPTION, $db->getAttribute(PDO::ATTR_ERRMODE));
        $this->assertSame(PDO::FETCH_ASSOC, $db->getAttribute(PDO::ATTR_DEFAULT_FETCH_MODE));
        $this->assertSame(1, (int) $db->query('PRAGMA foreign_keys')->fetchColumn());
    }
}
