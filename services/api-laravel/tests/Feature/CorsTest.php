<?php

namespace Tests\Feature;

use Tests\TestCase;

class CorsTest extends TestCase
{
    public function test_browser_clients_can_preflight_user_updates(): void
    {
        config(['cors.allowed_origins' => ['https://client.example.com']]);

        $this->call('OPTIONS', '/api/users/1', [], [], [], [
            'HTTP_ORIGIN' => 'https://client.example.com',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'PATCH',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type',
        ])->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'https://client.example.com')
            ->assertHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
    }
}
