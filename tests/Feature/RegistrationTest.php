<?php

namespace Tests\Feature;

use App\Actions\RegisterLead;
use App\Enums\LeadSource;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('registration');
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'child_name' => 'Budi Santoso',
            'child_birth_date' => now()->subYears(9)->toDateString(),
            'child_school' => 'SDN 05 Kalideres',
            'child_grade' => 'SD kelas 3',
            'entry_class' => 'ai_fantasy_zoo',
            'parent_name' => 'Sri Wahyuni',
            'parent_domicile' => 'Kalideres, Jakarta Barat',
            'parent_whatsapp' => '0812-9503-1000',
            'child_email' => 'budi@example.com',
            'parent_email' => 'sri@example.com',
            'source' => 'media_sosial',
            'source_note' => null,
            'consent' => '1',
            'website' => '',
        ], $overrides);
    }

    public function test_form_renders(): void
    {
        $response = $this->get('/daftar/formulir')->assertOk();

        $response->assertSee('Dari mana Anda mengetahui KIRA?');
        foreach (LeadSource::cases() as $source) {
            $response->assertSee($source->label());
        }
    }

    public function test_valid_submission_creates_lead_and_redirects(): void
    {
        $this->post('/daftar/formulir', $this->validData())->assertRedirect(route('registration.thanks'));

        $this->assertSame(1, Lead::count());
        $lead = Lead::first();
        $this->assertSame('6281295031000', $lead->parent_whatsapp);
        $this->assertSame('baru', $lead->status->value);
        $this->assertNotNull($lead->consent_at);
    }

    /** Tambahan Pak Andi, 30 Des 2026: kode dari sales, boleh kosong. */
    public function test_form_offers_an_optional_referral_code(): void
    {
        $html = $this->get('/daftar/formulir')->assertOk()->assertSee('Kode referral (opsional)')->assertDontSee('sales', false)->getContent();

        $this->assertMatchesRegularExpression('/<input[^>]*name="referral_code"[^>]*>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="referral_code"[^>]*\srequired/', $html);
    }

    public function test_referral_code_is_saved_tidily(): void
    {
        $this->post('/daftar/formulir', $this->validData(['referral_code' => ' sales 01 ']))->assertRedirect(route('registration.thanks'));

        $this->assertSame('SALES01', Lead::first()->referral_code);
    }

    public function test_referral_code_may_be_empty(): void
    {
        $this->post('/daftar/formulir', $this->validData(['referral_code' => '']))->assertRedirect(route('registration.thanks'));

        $this->assertNull(Lead::first()->referral_code);
    }

    public function test_too_long_referral_code_is_refused(): void
    {
        $this->post('/daftar/formulir', $this->validData(['referral_code' => str_repeat('A', 31)]))->assertSessionHasErrors('referral_code');
        $this->assertSame(0, Lead::count());
    }

    public function test_registering_again_without_a_code_keeps_the_first_code(): void
    {
        $this->post('/daftar/formulir', $this->validData(['referral_code' => 'SALES01']));
        $this->post('/daftar/formulir', $this->validData());

        $this->assertSame(1, Lead::count());
        $this->assertSame('SALES01', Lead::first()->referral_code);
    }

    public function test_thanks_page_shows_whatsapp_button(): void
    {
        $this->get('/daftar/terima-kasih')->assertOk()->assertSee('https://wa.me/6281295031000');
    }

    public function test_consent_is_required(): void
    {
        $this->post('/daftar/formulir', $this->validData(['consent' => null]))->assertSessionHasErrors('consent');
        $this->assertSame(0, Lead::count());
    }

    public function test_invalid_whatsapp_rejected(): void
    {
        $this->post('/daftar/formulir', $this->validData(['parent_whatsapp' => '12345']))
            ->assertSessionHasErrors(['parent_whatsapp' => 'Nomor WhatsApp tidak valid.']);
        $this->assertSame(0, Lead::count());
    }

    public function test_birth_date_out_of_range_rejected(): void
    {
        foreach ([now()->addDay(), now()->subYears(3), now()->subYears(19)] as $date) {
            $this->post('/daftar/formulir', $this->validData(['child_birth_date' => $date->toDateString()]))
                ->assertSessionHasErrors('child_birth_date');
        }
        $this->assertSame(0, Lead::count());
    }

    public function test_duplicate_submission_updates_existing_lead(): void
    {
        $this->post('/daftar/formulir', $this->validData());
        $this->post('/daftar/formulir', $this->validData([
            'parent_whatsapp' => '+62 812 9503 1000',
            'child_name' => ' budi santoso ',
            'entry_class' => 'ai_smart_life',
        ]))->assertRedirect(route('registration.thanks'));

        $this->assertSame(1, Lead::count());
        $this->assertSame('ai_smart_life', Lead::first()->entry_class->value);
    }

    public function test_concurrent_submission_for_same_child_waits_for_lock(): void
    {
        $lock = Cache::lock(RegisterLead::lockKey('6281295031000', 'Budi Santoso'), 10);
        $this->assertTrue($lock->get());

        try {
            $this->expectException(LockTimeoutException::class);
            app(RegisterLead::class)->handle($this->validData());
        } finally {
            $lock->release();
            $this->assertSame(0, Lead::count());
        }
    }

    public function test_array_inputs_get_validation_errors_not_server_error(): void
    {
        $this->post('/daftar/formulir', $this->validData(['parent_whatsapp' => ['0812'], 'source' => ['lainnya']]))
            ->assertSessionHasErrors(['parent_whatsapp', 'source']);
        $this->assertSame(0, Lead::count());
    }

    public function test_lock_timeout_still_shows_thanks_page(): void
    {
        $lock = Cache::lock(RegisterLead::lockKey('6281295031000', 'Budi Santoso'), 30);
        $this->assertTrue($lock->get());

        try {
            $this->post('/daftar/formulir', $this->validData())->assertRedirect(route('registration.thanks'));
        } finally {
            $lock->release();
        }
    }

    public function test_submit_button_is_reenabled_when_page_is_restored(): void
    {
        $this->get('/daftar/formulir')->assertSee("addEventListener('pageshow'", false);
    }

    public function test_submit_button_disables_itself_after_click(): void
    {
        $this->get('/daftar/formulir')->assertSee('data-disable-on-submit', false);
    }

    public function test_honeypot_filled_stores_nothing(): void
    {
        $this->post('/daftar/formulir', $this->validData(['website' => 'http://spam.example']))
            ->assertRedirect(route('registration.thanks'));
        $this->assertSame(0, Lead::count());
    }

    public function test_rate_limited_after_five_attempts_for_same_number(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/daftar/formulir', $this->validData());
        }
        $this->post('/daftar/formulir', $this->validData())
            ->assertStatus(429)
            ->assertSee('Terlalu banyak percobaan')
            ->assertSee('/daftar', false);
    }

    public function test_many_parents_on_same_network_are_not_blocked(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/daftar/formulir', $this->validData([
                'parent_whatsapp' => '08129503'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]))->assertRedirect(route('registration.thanks'));
        }
        $this->assertSame(10, Lead::count());
    }

    public function test_source_note_is_dropped_when_source_does_not_need_it(): void
    {
        $this->post('/daftar/formulir', $this->validData(['source' => 'media_sosial', 'source_note' => 'SDN 05 Kalideres']));

        $this->assertNull(Lead::first()->source_note);
    }

    public function test_source_note_required_for_other_and_school(): void
    {
        foreach (['lainnya', 'kerja_sama_sekolah'] as $source) {
            $this->post('/daftar/formulir', $this->validData(['source' => $source, 'source_note' => '']))
                ->assertSessionHasErrors('source_note');
        }
        $this->assertSame(0, Lead::count());
    }

    public function test_child_and_parent_email_are_required(): void
    {
        $this->post('/daftar/formulir', $this->validData(['child_email' => '', 'parent_email' => '']))
            ->assertSessionHasErrors(['child_email', 'parent_email']);
        $this->assertSame(0, Lead::count());
    }

    public function test_child_and_parent_email_must_differ(): void
    {
        $this->post('/daftar/formulir', $this->validData(['child_email' => 'SRI@example.com']))
            ->assertSessionHasErrors('child_email');
        $this->assertSame(0, Lead::count());
    }

    public function test_emails_are_stored_lowercase(): void
    {
        $this->post('/daftar/formulir', $this->validData(['child_email' => ' Budi@Example.com ']));

        $lead = Lead::first();
        $this->assertSame('budi@example.com', $lead->child_email);
        $this->assertSame('sri@example.com', $lead->parent_email);
    }

    public function test_form_shows_child_email_field(): void
    {
        $this->get('/daftar/formulir')->assertSee('name="child_email"', false)->assertSee('name="parent_email"', false);
    }

    /** Permintaan Stefano, 22 Des 2026: nama sekolah dan domisili wajib diisi. */
    public function test_school_and_domicile_are_required(): void
    {
        $this->post('/daftar/formulir', $this->validData(['child_school' => ' ', 'parent_domicile' => '']))
            ->assertSessionHasErrors([
                'child_school' => 'Nama sekolah wajib diisi.',
                'parent_domicile' => 'Domisili wajib diisi.',
            ]);
        $this->assertSame(0, Lead::count());
    }

    public function test_domicile_is_stored_tidily(): void
    {
        $this->post('/daftar/formulir', $this->validData(['parent_domicile' => '  Menteng,   Jakarta Pusat ']));

        $this->assertSame('Menteng, Jakarta Pusat', Lead::first()->parent_domicile);
    }

    public function test_form_shows_steps_and_new_fields(): void
    {
        $response = $this->get('/daftar/formulir')
            ->assertSee('data-form-steps', false)
            ->assertSeeInOrder(['id="data-anak"', 'name="child_school"', 'id="data-orang-tua"', 'name="parent_domicile"', 'id="persetujuan"'], false);

        // Hanya kode referral yang boleh kosong.
        $this->assertSame(1, substr_count($response->getContent(), '(opsional)'));
    }

    public function test_old_choices_and_errors_are_kept_after_failed_submission(): void
    {
        $this->from('/daftar/formulir')->followingRedirects()
            ->post('/daftar/formulir', $this->validData(['parent_domicile' => '', 'source' => 'lainnya', 'source_note' => 'Teman']))
            ->assertSee('Domisili wajib diisi.')
            ->assertSee('value="Budi Santoso"', false)
            ->assertSeeInOrder(['value="ai_fantasy_zoo"', 'checked', 'value="ai_smart_life"'], false)
            ->assertSee('value="Teman"', false);
    }
}
