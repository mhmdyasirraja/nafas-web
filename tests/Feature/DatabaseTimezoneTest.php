<?php

namespace Tests\Feature;

use Tests\TestCase;

class DatabaseTimezoneTest extends TestCase
{
    /**
     * ReadingAggregator memakai UNIX_TIMESTAMP() di MySQL; tanpa zona sesi UTC
     * label waktu bucket bergeser sesuai zona OS server (lihat riwayat bug).
     */
    public function test_mysql_connection_is_pinned_to_utc(): void
    {
        $this->assertSame('+00:00', config('database.connections.mysql.timezone'));
    }
}