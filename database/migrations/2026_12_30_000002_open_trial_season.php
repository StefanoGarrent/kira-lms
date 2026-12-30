<?php

use App\Support\TrialCalendar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Trial Januari 2027: instruktur boleh menyusul, sesi 60 menit, dan jadwal 6 sampai 18 Januari. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trial_slots', function (Blueprint $table) {
            $table->unsignedBigInteger('instructor_id')->nullable()->change();
        });

        app(TrialCalendar::class)->prepareSessions();
        // Isi jadwal bergantung tanggal hari ini, jadi tes memanggilnya sendiri (TrialCalendarTest).
        if (! app()->runningUnitTests()) {
            app(TrialCalendar::class)->openSeason();
        }
    }

    public function down(): void
    {
        // Jadwal bisa sudah berisi anak; tidak dihapus otomatis.
    }
};
