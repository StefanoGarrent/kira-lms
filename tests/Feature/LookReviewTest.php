<?php

namespace Tests\Feature;

use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Leads\Pages\CreateLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\Lead;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Livewire\Livewire;
use Tests\TestCase;

/** Perbaikan hasil tinjauan tangkapan layar semua peran (22 Des 2026). */
class LookReviewTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(UserRole $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    /** Minat kelas dan WhatsApp jadi baris kedua, supaya tombol Setujui dan Tolak tidak terpotong di laptop. */
    public function test_leads_table_is_compact_and_stacks_on_phone(): void
    {
        $this->actingAsRole(UserRole::Admin);
        $lead = Lead::factory()->create([
            'entry_class' => EntryClass::SmartLife,
            'parent_name' => 'Ibu Lestari',
            'parent_whatsapp' => '6281200001001',
        ]);

        Livewire::test(ListLeads::class)
            ->assertTableColumnDoesNotExist('parent_whatsapp')
            ->assertTableColumnDoesNotExist('entry_class')
            ->assertTableColumnHasDescription('child_name', EntryClass::SmartLife->label(), $lead)
            ->assertTableColumnHasDescription('parent_name', '6281200001001', $lead)
            ->assertSeeHtml('fi-ta-table-stacked-on-mobile');
    }

    public function test_leads_can_be_searched_by_child_parent_and_whatsapp(): void
    {
        $this->actingAsRole(UserRole::Admin);
        $match = Lead::factory()->create(['child_name' => 'Dimas Saputra', 'parent_name' => 'Ibu Lestari', 'parent_whatsapp' => '6281200001001']);
        $other = Lead::factory()->create(['child_name' => 'Bima Nugroho', 'parent_name' => 'Bapak Tono', 'parent_whatsapp' => '6285799990000']);

        foreach (['Dimas', 'Lestari', '0812-0000'] as $search) {
            Livewire::test(ListLeads::class)
                ->searchTable($search)
                ->assertCanSeeTableRecords([$match])
                ->assertCanNotSeeTableRecords([$other]);
        }
    }

    public function test_panel_validation_messages_are_indonesian(): void
    {
        $this->actingAsRole(UserRole::Admin);

        Livewire::test(CreateLead::class)
            ->call('create')
            ->assertSee('Nama lengkap anak wajib diisi.')
            ->assertSee('Bagian ini wajib dicentang.')
            ->assertDontSee('field is required')
            ->assertDontSee('must be accepted');
    }

    /** Tidak ada pesan yang jatuh kembali ke bahasa Inggris. */
    public function test_every_validation_message_has_an_indonesian_translation(): void
    {
        $english = Arr::dot(Arr::except(require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php'), ['custom', 'attributes']));
        $indonesian = Arr::dot(require lang_path('id/validation.php'));

        $this->assertSame([], array_keys(array_diff_key($english, $indonesian)));
        foreach ($english as $key => $message) {
            $this->assertNotSame($message, $indonesian[$key], $key);
        }
    }

    public function test_only_reject_and_delete_are_red_and_approve_is_the_main_button(): void
    {
        $this->actingAsRole(UserRole::Admin);
        $lead = Lead::factory()->create(['status' => LeadStatus::New]);

        Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])
            ->assertActionHasColor('approve', 'primary')
            ->assertActionHasColor('whatsapp', 'gray')
            ->assertActionHasColor('edit', 'gray')
            ->assertActionHasColor('reject', 'danger')
            ->assertActionHasColor('delete', 'danger');
        Livewire::test(ListLeads::class)
            ->assertActionHasColor(TestAction::make('approve')->table($lead), 'primary');
    }

    /** Hiasan latar dipotong di batas konten, jadi tidak menimpa sidebar siswa dan orang tua. */
    public function test_background_accents_stay_out_of_the_sidebar(): void
    {
        $this->actingAsRole(UserRole::Student);

        $this->get('/panel')->assertForbidden()->assertSee('data-page-ground class="relative isolate flex flex-1 flex-col overflow-x-clip"', false);
    }

    public function test_panel_form_and_detail_sections_have_icons(): void
    {
        $this->actingAsRole(UserRole::Admin);
        $lead = Lead::factory()->create();

        Livewire::test(CreateLead::class)
            ->assertSeeHtml('kira-section-orange')
            ->assertSee('Isi sesuai data anak yang akan belajar');
        Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])
            ->assertSeeHtml('kira-section-orange')
            ->assertSee('Profil anak yang didaftarkan');
        Livewire::test(CreateUser::class)
            ->assertSeeHtml('kira-section')
            ->assertSee(['Data akun', 'Nama, email untuk masuk, dan peran']);
    }

    public function test_status_page_uses_the_icon_field_and_keeps_the_email(): void
    {
        Lead::factory()->create(['child_name' => 'Bima Nugroho', 'child_email' => 'bima@example.com', 'status' => LeadStatus::Approved]);

        $this->get('/status')->assertSee('data-field="email"', false);
        $this->followingRedirects()->post('/status', ['email' => 'bima@example.com'])
            ->assertSee('value="bima@example.com"', false)
            ->assertSee('data-status-icon', false)
            ->assertSee('Pendaftaran Bima disetujui.');

        $this->get('/akun/buat')
            ->assertSee('data-field="password"', false)
            ->assertSee('data-field="password_confirmation"', false)
            ->assertDontSee('from-orange-soft');
    }

    /** Nama bulan berbahasa Indonesia di tabel dan detail calon siswa (28 Des 2026). */
    public function test_lead_dates_use_indonesian_months(): void
    {
        $this->travelTo('2026-12-22 14:05');
        $this->actingAsRole(UserRole::Admin);
        $lead = Lead::factory()->create();
        $lead->approve(auth()->user());

        Livewire::test(ListLeads::class)->assertSee('22 Des 2026')->assertDontSee('22 Dec 2026');
        Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])->assertSee('22 Des 2026 14:05')->assertDontSee('22 Dec 2026');
    }
}
