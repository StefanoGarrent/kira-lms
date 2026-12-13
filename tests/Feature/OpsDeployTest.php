<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_first_deploy_works_before_session_and_cache_tables_exist(): void
    {
        config(['session.driver' => 'database', 'cache.default' => 'database']);
        Schema::drop('sessions');
        Schema::drop('cache');
        Schema::drop('cache_locks');
        DB::table('migrations')->whereIn('migration', [
            '0001_01_01_000000_create_users_table',
            '0001_01_01_000001_create_cache_table',
            '2026_12_13_035012_add_role_and_is_active_to_users_table',
        ])->delete();
        Schema::drop('password_reset_tokens');
        Schema::disableForeignKeyConstraints();
        Schema::drop('users');
        Schema::enableForeignKeyConstraints();

        $this->postJson('/_ops/deploy', [], ['X-Deploy-Token' => self::TOKEN])->assertOk();

        $this->assertTrue(Schema::hasTable('sessions'));
        $this->assertTrue(Schema::hasTable('cache'));
    }

    public function test_correct_token_runs_migrations(): void
    {
        $this->postJson('/_ops/deploy', [], ['X-Deploy-Token' => self::TOKEN])
            ->assertOk()
            ->assertExactJson(['ok' => true]);

        $this->assertTrue(Schema::hasTable('leads'));
    }
}
