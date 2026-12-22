<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class StatusCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('status-check');
    }

    private function lead(array $attributes = []): Lead
    {
        return Lead::factory()->create(array_merge([
            'child_name' => 'Rafi Pratama',
            'child_email' => 'rafi@example.com',
            'parent_email' => 'ibu.rafi@example.com',
            'parent_whatsapp' => '6281200001111',
        ], $attributes));
    }

    public function test_choice_page_links_to_form_status_and_login(): void
    {
        $this->get('/daftar')->assertOk()
            ->assertSee(route('registration.create'), false)
            ->assertSee(route('status.show'), false)
            ->assertSee(route('login'), false);
    }

    public function test_status_page_renders(): void
    {
        $this->get('/status')->assertOk()->assertSee('name="email"', false);
    }

    public function test_pending_lead_shows_waiting(): void
    {
        $this->lead(['status' => LeadStatus::New]);

        $this->followingRedirects()->post('/status', ['email' => 'rafi@example.com'])
            ->assertSee('Rafi')
            ->assertSee('sedang diperiksa')
            ->assertDontSee('Buat Akun');
    }

    public function test_approved_lead_shows_create_account_button(): void
    {
        $this->lead(['status' => LeadStatus::Approved]);

        $this->followingRedirects()->post('/status', ['email' => 'RAFI@example.com '])
            ->assertSee('disetujui')
            ->assertSee('Buat Akun')
            ->assertSee(route('account.create'), false);
    }

    public function test_rejected_lead_shows_reason_and_reregister(): void
    {
        $this->lead(['status' => LeadStatus::Rejected, 'rejection_reason' => 'Kuota kelas sudah penuh.']);

        $this->followingRedirects()->post('/status', ['email' => 'rafi@example.com'])
            ->assertSee('ditolak')
            ->assertSee('Kuota kelas sudah penuh.')
            ->assertSee('Daftar Ulang')
            ->assertDontSee('Buat Akun');
    }

    public function test_status_page_hides_private_data(): void
    {
        $this->lead(['status' => LeadStatus::Approved]);

        $this->followingRedirects()->post('/status', ['email' => 'rafi@example.com'])
            ->assertDontSee('Pratama')
            ->assertDontSee('6281200001111')
            ->assertDontSee('ibu.rafi@example.com');
    }

    public function test_parent_email_lists_all_children(): void
    {
        $this->lead(['status' => LeadStatus::Approved]);
        $this->lead(['child_name' => 'Nadia Pratama', 'child_email' => 'nadia@example.com', 'status' => LeadStatus::New]);

        $this->followingRedirects()->post('/status', ['email' => 'ibu.rafi@example.com'])
            ->assertSee('Rafi')
            ->assertSee('Nadia')
            ->assertSee('Buat Akun');
    }

    public function test_unknown_email_shows_not_found(): void
    {
        $this->followingRedirects()->post('/status', ['email' => 'tidakada@example.com'])
            ->assertSee('Email tidak ditemukan');
    }

    public function test_deleted_lead_is_not_found(): void
    {
        $this->lead(['status' => LeadStatus::Approved])->delete();

        $this->followingRedirects()->post('/status', ['email' => 'rafi@example.com'])
            ->assertSee('Email tidak ditemukan');
    }

    public function test_email_with_existing_account_shows_login_instead(): void
    {
        $this->lead(['status' => LeadStatus::Approved]);
        User::factory()->create(['email' => 'rafi@example.com', 'role' => UserRole::Student]);

        $this->followingRedirects()->post('/status', ['email' => 'rafi@example.com'])
            ->assertSee('Masuk')
            ->assertDontSee('Buat Akun');
    }

    public function test_email_is_not_put_in_url(): void
    {
        $this->lead(['status' => LeadStatus::Approved]);

        $response = $this->post('/status', ['email' => 'rafi@example.com']);

        $response->assertRedirect(route('status.show'));
        $this->assertStringNotContainsString('rafi', $response->headers->get('Location'));
    }

    public function test_status_check_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/status', ['email' => "orang{$i}@example.com"]);
        }

        $this->post('/status', ['email' => 'rafi@example.com'])->assertStatus(429);
    }

    public function test_reregistration_after_rejection_resets_to_new(): void
    {
        RateLimiter::clear('registration');
        $lead = $this->lead(['status' => LeadStatus::Rejected, 'rejection_reason' => 'Data kurang']);

        $this->post('/daftar/formulir', [
            'child_name' => 'Rafi Pratama',
            'child_birth_date' => now()->subYears(9)->toDateString(),
            'child_school' => 'SDN 05 Kalideres', 'parent_domicile' => 'Kalideres, Jakarta Barat',
            'child_grade' => 'SD kelas 3',
            'child_email' => 'rafi@example.com',
            'entry_class' => 'ai_fantasy_zoo',
            'parent_name' => 'Ibu Rafi',
            'parent_whatsapp' => '081200001111',
            'parent_email' => 'ibu.rafi@example.com',
            'source' => 'media_sosial',
            'consent' => '1',
        ])->assertRedirect(route('registration.thanks'));

        $lead->refresh();
        $this->assertSame(1, Lead::count());
        $this->assertSame(LeadStatus::New, $lead->status);
        $this->assertNull($lead->rejection_reason);
    }

    public function test_form_and_status_pages_have_back_button_to_choice_page(): void
    {
        foreach (['/daftar/formulir', '/status'] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('data-back-link', false)
                ->assertSee('href="'.route('registration.start').'"', false)
                ->assertSee('Kembali');
        }
    }
}
