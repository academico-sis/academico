<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Removes settings that no longer had any effect (teachers editing results, teachers viewing room calendars,
 * takings in reports, scholarships marking enrollments as paid), the takings of the cached report, and the
 * "evaluation ready" flag of courses, which was only shown in the list of courses.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('marked');
        });

        Schema::table('cached_reports', function (Blueprint $table) {
            $table->dropColumn(['takings', 'avg_takings']);
        });

        DB::table('settings')->whereIn('key', [
            'settings.teachers_can_edit_result',
            'settings.teachers_can_view_calendars',
            'academico.include_takings_in_reports',
            'invoicing.adding_scholarship_marks_as_paid',
        ])->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('marked')->default(false);
        });

        Schema::table('cached_reports', function (Blueprint $table) {
            $table->decimal('takings')->nullable();
            $table->decimal('avg_takings')->nullable();
        });
    }
};
