<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Libur per tanggal menggantikan minggu libur; jenjang yang dibuka; sesi khusus trial. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('holidays')) {
            Schema::create('holidays', function (Blueprint $table) {
                $table->id();
                $table->date('date')->unique();
                $table->string('name', 100);
                $table->timestamps();
            });
        }
        if (! Schema::hasColumn('modules', 'is_open')) {
            Schema::table('modules', fn (Blueprint $table) => $table->boolean('is_open')->default(true)->after('position'));
        }
        if (! Schema::hasColumn('time_slots', 'for_trial')) {
            Schema::table('time_slots', fn (Blueprint $table) => $table->boolean('for_trial')->default(false)->after('ends_at'));
        }

        $now = ['created_at' => now(), 'updated_at' => now()];

        DB::table('holidays')->insertOrIgnore(collect(require database_path('data/holidays_2027.php'))
            ->map(fn (string $name, string $date) => ['date' => $date, 'name' => $name, ...$now])->values()->all());

        if (Schema::hasTable('semester_holidays')) {
            // Minggu libur yang sudah ditandai staf menjadi Senin sampai Sabtu pada minggu itu.
            foreach (DB::table('semester_holidays')->get() as $week) {
                foreach (range(0, 5) as $day) {
                    DB::table('holidays')->insertOrIgnore([
                        'date' => CarbonImmutable::parse($week->week_start)->addDays($day)->toDateString(),
                        'name' => $week->note ?: 'Libur', ...$now,
                    ]);
                }
            }
            Schema::drop('semester_holidays');
        }
    }

    public function down(): void
    {
        Schema::create('semester_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['semester_id', 'week_start']);
        });
        Schema::table('time_slots', fn (Blueprint $table) => $table->dropColumn('for_trial'));
        Schema::table('modules', fn (Blueprint $table) => $table->dropColumn('is_open'));
        Schema::dropIfExists('holidays');
    }
};
