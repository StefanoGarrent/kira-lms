<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_home_redirects_to_registration_form(): void
    {
        $this->get('/')->assertRedirect('/daftar');
    }

    public function test_application_uses_jakarta_time(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }

    public function test_mysql_tables_use_innodb_engine(): void
    {
        // Rumahweb memakai MyISAM sebagai default (batas indeks 1000 byte); migrasi utf8mb4 butuh InnoDB.
        $this->assertSame('InnoDB', config('database.connections.mysql.engine'));
        $this->assertSame('InnoDB', config('database.connections.mariadb.engine'));
    }
}
