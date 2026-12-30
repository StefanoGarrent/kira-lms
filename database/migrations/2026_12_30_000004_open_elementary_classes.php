<?php

use App\Support\ClassTimetable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kelas SD Semester Genap 2027: instruktur boleh menyusul, dan 16 kelas Selasa sampai Jumat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_groups', function (Blueprint $table) {
            $table->unsignedBigInteger('instructor_id')->nullable()->change();
        });

        // Tes membuat kelasnya sendiri; isi migrasi ini diuji lewat ClassTimetableTest.
        if (! app()->runningUnitTests()) {
            app(ClassTimetable::class)->fill();
        }
    }

    public function down(): void
    {
        // Kelas bisa sudah berisi siswa; tidak dihapus otomatis.
    }
};
