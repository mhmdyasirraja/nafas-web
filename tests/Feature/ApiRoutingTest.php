<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiRoutingTest extends TestCase
{
    public function test_unknown_api_routes_answer_with_json_even_without_an_accept_header(): void
    {
        $response = $this->get('/api/v1/tidak-ada')->assertNotFound();

        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
    }
}