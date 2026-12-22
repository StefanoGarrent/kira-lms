<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 2 (hasil Sprint Review 1): email siswa, keputusan Setujui/Tolak, hapus yang bisa dipulihkan,
 * dan tautan ke akun siswa & orang tua.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('child_email')->nullable()->index()->after('child_grade');
            $table->index('parent_email');
            $table->text('rejection_reason')->nullable()->after('status');
            $table->dateTime('decided_at')->nullable()->after('rejection_reason');
            $table->foreignId('decided_by')->nullable()->after('decided_at')->constrained('users')->nullOnDelete();
            $table->foreignId('student_user_id')->nullable()->after('decided_by')->constrained('users')->nullOnDelete();
            $table->foreignId('parent_user_id')->nullable()->after('student_user_id')->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropSoftDeletes();
            $table->dropConstrainedForeignId('parent_user_id');
            $table->dropConstrainedForeignId('student_user_id');
            $table->dropConstrainedForeignId('decided_by');
            $table->dropColumn(['decided_at', 'rejection_reason', 'child_email']);
            $table->dropIndex(['parent_email']);
        });
    }
};
