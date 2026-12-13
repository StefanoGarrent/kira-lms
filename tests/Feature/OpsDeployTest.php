<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OpsDeployTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-uji-deploy-0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        config(['kira.deploy_token' => self::TOKEN]);
    }

    public function test_missing_token_returns_not_found(): void
    {
        $this->postJson('/_ops/deploy')->assertNotFound();
    }

    public function test_wrong_token_returns_not_found(): void
    {
        $this->postJson('/_ops/deploy', [], ['X-Deploy-Token' => 'salah'])->assertNotFound();
    }

    public function test_endpoint_is_disabled_when_token_not_configured(): void
    {
        config(['kira.deploy_token' => null]);

        $this->postJson('/_ops/deploy', [], ['X-Deploy-Token' => ''])->assertNotFound();
        $this->postJson('/_ops/deploy', [], ['X-Deploy-Token' => self::TOKEN])->assertNotFound();
    }

    public function test_get_request_is_not_allowed(): void
    {
        $this->get('/_ops/deploy', ['X-Deploy-Token' => self::TOKEN])->assertStatus(405);
    }

    public function test_correct_token_runs_migrations(): void
    {
        $this->postJson('/_ops/deploy', [], ['X-Deploy-Token' => self::TOKEN])
            ->assertOk()
            ->assertExactJson(['ok' => true]);

        $this->assertTrue(Schema::hasTable('leads'));
    }
}
