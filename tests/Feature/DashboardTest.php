<?php

namespace Tests\Feature;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Widgets\GreetingBanner;
use App\Filament\Widgets\LatestLeads;
use App\Filament\Widgets\LeadSources;
use App\Filament\Widgets\LeadStatsOverview;
use App\Models\Lead;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** Dasbor panel staf bergaya baru (mockup disetujui Stefano, 22 Des 2026). */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $head;

    protected function setUp(): void
    {
        parent::setUp();
        $this->head = User::factory()->create(['role' => UserRole::BranchHead, 'name' => 'Meytilien Cloudian']);
        $this->actingAs($this->head);
    }

    public function test_greeting_banner_shows_name_waiting_count_and_review_link(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 08:30', 'Asia/Jakarta'));
        Lead::factory()->count(3)->create(['status' => LeadStatus::New]);
        Lead::factory()->create(['status' => LeadStatus::Approved]);

        $this->get('/panel')
            ->assertOk()
            ->assertSee('data-dashboard-greeting', false)
            ->assertSee('Selamat pagi, Meytilien Cloudian')
            ->assertSee('Selasa, 22 Desember 2026')
            ->assertSee('3 calon siswa menunggu persetujuan')
            ->assertSee('Tinjau sekarang')
            ->assertSee(e(LeadResource::getUrl('index', ['activeTab' => 'menunggu'])), false);
    }

    public function test_greeting_when_nothing_is_waiting(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 19:00', 'Asia/Jakarta'));

        $this->get('/panel')
            ->assertOk()
            ->assertSee('Selamat malam, Meytilien Cloudian')
            ->assertSee('Tidak ada calon siswa yang menunggu persetujuan');
    }

    public function test_latest_leads_lists_five_newest(): void
    {
        foreach (range(1, 6) as $i) {
            Lead::factory()->create(['child_name' => "Anak {$i}", 'created_at' => now()->subDays(7 - $i)]);
        }

        Livewire::test(LatestLeads::class)
            ->assertSee('Pendaftar terbaru')
            ->assertSee('Anak 6')
            ->assertSee('Anak 2')
            ->assertDontSee('Anak 1');
    }

    public function test_latest_leads_show_the_referral_code_when_there_is_one(): void
    {
        Lead::factory()->create();
        Livewire::test(LatestLeads::class)->assertDontSee('Referral');

        Lead::factory()->create(['referral_code' => 'SALES01']);
        Livewire::test(LatestLeads::class)->assertSee('Referral SALES01');
    }

    public function test_lead_sources_counts_per_channel(): void
    {
        Lead::factory()->count(3)->create(['source' => LeadSource::SocialMedia]);
        Lead::factory()->create(['source' => LeadSource::Flyer]);

        Livewire::test(LeadSources::class)
            ->assertSee('Asal pendaftar')
            ->assertSeeInOrder([LeadSource::SocialMedia->label(), '3', LeadSource::Flyer->label(), '1']);
    }

    public function test_bell_lists_waiting_leads(): void
    {
        $waiting = Lead::factory()->create(['status' => LeadStatus::New, 'child_name' => 'Budi Menunggu']);
        Lead::factory()->create(['status' => LeadStatus::Approved, 'child_name' => 'Sari Disetujui']);

        // Halaman tanpa daftar calon siswa, supaya yang terbaca hanya isi lonceng di bilah atas.
        $this->get('/panel/jadwal-trial')
            ->assertOk()
            ->assertSee('data-waiting-bell', false)
            ->assertSee('Budi Menunggu')
            ->assertDontSee('Sari Disetujui')
            ->assertSee(e(LeadResource::getUrl('view', ['record' => $waiting])), false);
    }

    public function test_bell_says_nothing_waiting(): void
    {
        $this->get('/panel')->assertOk()->assertSee('Tidak ada yang menunggu persetujuan');
    }

    public function test_topbar_shows_name_and_role(): void
    {
        $this->get('/panel')
            ->assertOk()
            ->assertSee('data-topbar-profile', false)
            ->assertSee('Kepala Cabang');
    }

    /** Mockup Dasbor: avatar, nama, peran, dan panah dalam satu pil yang membuka menu profil. */
    public function test_profile_pill_is_the_user_menu_trigger(): void
    {
        $html = $this->get('/panel')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/class="fi-user-menu-trigger[^"]*"[^>]*data-topbar-profile.*?Meytilien Cloudian.*?Kepala Cabang.*?<\/button>/s',
            $html,
        );
    }

    /** Isi halaman mengikuti ruang yang ada, juga saat sidebar ditutup (permintaan Stefano, 30 Des 2026). */
    public function test_page_content_fills_the_available_width(): void
    {
        $this->get('/panel')->assertOk()->assertSee('fi-width-full')->assertDontSee('fi-width-7xl');
    }

    /** Di tablet (md) banner dan kartu ringkasan tetap selebar halaman (cek 22 Des 2026). */
    public function test_banner_and_stats_span_full_width_from_tablet(): void
    {
        foreach ([GreetingBanner::class, LeadStatsOverview::class] as $widget) {
            $span = (new $widget)->getColumnSpan();

            $this->assertSame('full', $span['md'] ?? null, $widget);
            $this->assertSame('full', $span['default'] ?? null, $widget);
        }
    }

    /** Kartu ringkasan: 1 kolom di HP, 2 di tablet, 4 di laptop (cek 22 Des 2026). */
    public function test_stat_cards_use_two_columns_on_phone_and_tablet(): void
    {
        $columns = (fn () => $this->getColumns())->call(new LeadStatsOverview);

        $this->assertSame(['default' => 2, '@3xl' => 4, '!@lg' => 4], $columns);
    }

    public function test_search_field_says_cari_calon_siswa(): void
    {
        $this->get('/panel')->assertOk()->assertSee('placeholder="Cari nama siswa"', false);
    }

    public function test_avatar_is_drawn_locally(): void
    {
        $url = Filament::getUserAvatarUrl($this->head);

        $this->assertStringStartsWith('data:image/svg+xml', $url);
        $this->assertStringNotContainsString('ui-avatars.com', $url);
    }
}
