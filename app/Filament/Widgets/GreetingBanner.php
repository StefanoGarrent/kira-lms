<?php

namespace App\Filament\Widgets;

use App\Enums\LeadStatus;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\Semester;
use Filament\Widgets\Widget;

/** Banner sapaan di Dasbor: tanggal, sapaan menurut jam, dan jumlah calon siswa yang menunggu. */
class GreetingBanner extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'md' => 'full', 'lg' => 'full'];

    protected string $view = 'filament.widgets.greeting-banner';

    public static function greetingFor(int $hour): string
    {
        return match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }

    protected function getViewData(): array
    {
        $now = now();
        $user = auth()->user();
        $seesLeads = $user->can('viewAny', Lead::class);

        return [
            'greeting' => self::greetingFor($now->hour),
            'date' => $now->locale('id')->translatedFormat('l, j F Y'),
            'name' => $user->name,
            'waiting' => $seesLeads ? Lead::query()->where('status', LeadStatus::New)->count() : 0,
            // Instruktur tidak memegang pendaftaran, jadi yang tampil adalah kelasnya.
            'classes' => $seesLeads ? null : ClassGroup::where('instructor_id', $user->id)->where('semester_id', Semester::current()?->id)->count(),
            'reviewUrl' => LeadResource::getUrl('index', ['activeTab' => 'menunggu']),
        ];
    }
}
