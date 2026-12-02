<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_la_raiz_describe_la_api(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.documentacion', url('/api/documentation'));
    }
}
