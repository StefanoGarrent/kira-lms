<?php

namespace Tests\Feature;

use App\Enums\EntryClass;
use App\Models\Module;
use App\Models\Room;
use App\Models\Semester;
use App\Models\TimeSlot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Data kurikulum terisi lewat migrasi, karena deploy hanya menjalankan migrasi. */
class CurriculumDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_curriculum_is_filled_by_migration(): void
    {
        $this->assertSame([14, 13, 14, 11], Module::orderBy('position')->get()->map(fn ($m) => $m->topics()->count())->all());

        $zoo = Module::forClass(EntryClass::FantasyZoo);
        $this->assertSame('AI Fantasy Zoo', $zoo->name);
        $this->assertSame('SD 1–3', $zoo->level);
        $this->assertSame('Cat Eyes', $zoo->topics[1]->title);
        $this->assertSame('LED: warna dan lama menyala', $zoo->topics[1]->summary);

        $this->assertSame(['13.30–15.00', '15.30–17.00', '17.30–19.00'], TimeSlot::orderBy('number')->get()->map->label()->all());
        $this->assertSame(['Ruang 1', 'Ruang 2', 'Ruang 3', 'Ruang 4'], Room::orderBy('id')->pluck('name')->all());
        $this->assertSame('2027-01-11', Semester::current()->starts_on->toDateString());
        $this->assertSame(14, Semester::current()->meetings);
    }

    public function test_undecided_has_no_module(): void
    {
        $this->assertNull(Module::forClass(EntryClass::Undecided));
        $this->assertNull(Module::forClass(null));
    }

    /** Deploy yang terputus bisa menjalankan migrasi pengisi sekali lagi. */
    public function test_filling_twice_does_not_duplicate_data(): void
    {
        (require database_path('migrations/2026_12_28_000003_fill_curriculum.php'))->up();

        $this->assertSame([4, 3, 4, 1], [Module::count(), TimeSlot::count(), Room::count(), Semester::count()]);
    }
}
