<?php

namespace App\Enums;

/** Lima aspek penilaian, sama dengan rapor semester. */
enum TrialAspect: string
{
    case Understanding = 'understanding';
    case Practice = 'practice';
    case Creativity = 'creativity';
    case Project = 'project';
    case Attitude = 'attitude';

    public const GRADES = [1 => 'Tahap Awal', 2 => 'Berkembang', 3 => 'Mahir', 4 => 'Sangat Mahir'];

    public function label(): string
    {
        return match ($this) {
            self::Understanding => 'Pemahaman materi dan konsep',
            self::Practice => 'Keterampilan praktik',
            self::Creativity => 'Kreativitas dan pemecahan masalah',
            self::Project => 'Penyelesaian proyek',
            self::Attitude => 'Sikap dan kerja sama',
        };
    }

    public function column(): string
    {
        return 'score_'.$this->value;
    }
}
