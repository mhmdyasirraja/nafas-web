<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TmpLimiterTest extends TestCase
{
    use RefreshDatabase;

    public function test_tmp(): void
    {
        $rows = [];

        for ($i = 1; $i <= 22; $i++) {
            $r = $this->withToken('salah')->postJson('/api/v1/readings', []);

            $rows[] = $i.' | status='.$r->status()
                .' | limit='.$r->headers->get('x-ratelimit-limit')
                .' | remaining='.$r->headers->get('x-ratelimit-remaining');
        }

        dump($rows);

        $this->assertTrue(true);
    }
}