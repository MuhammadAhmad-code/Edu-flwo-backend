<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseIsolationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_positive_mariadb_identity_matches_eduflow_test_on_port_3306(): void
    {
        $row = DB::selectOne('SELECT DATABASE() AS db_name, @@port AS port, VERSION() AS db_version');

        $this->assertSame('eduflow_test', $row->db_name);
        $this->assertSame(3306, (int) $row->port);
        $this->assertStringContainsString('MariaDB', (string) $row->db_version);
    }
}
