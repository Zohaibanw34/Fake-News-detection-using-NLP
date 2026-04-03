<?php

namespace Tests\Feature;

use Tests\TestCase;

class TestEvidencePageTest extends TestCase
{
    public function test_test_evidence_page_loads_and_shows_committed_data(): void
    {
        $response = $this->get('/test-evidence');

        $response->assertOk();
        $response->assertSee('Automated test evidence', false);
        $response->assertSee('Python tests', false);
        $response->assertSee('Verified sample inputs', false);
        $response->assertSee('python-api-synthetic-45-tokens', false);
    }
}
