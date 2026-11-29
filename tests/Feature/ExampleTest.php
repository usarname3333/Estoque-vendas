<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A rota raiz redireciona para o dashboard (ou login, dependendo do estado).
     */
    public function test_the_application_root_redirects(): void
    {
        $response = $this->get('/');

        $response->assertRedirect();
    }
}
