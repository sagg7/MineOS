<?php

namespace Tests\Feature;

use Tests\TestCase;

final class ExampleTest extends TestCase
{
    public function test_the_welcome_page_is_available(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/admin');
    }
}
