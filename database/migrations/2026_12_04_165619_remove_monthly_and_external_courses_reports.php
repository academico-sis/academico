<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Removes the monthly report and the external courses report, inherited from the Backpack version: the
 * day each partner's report was sent, and the settings that turned the reports on and gave their recipients.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropColumn('send_report_on');
        });

        DB::table('settings')->whereIn('key', [
            'settings.monthly_report',
            'settings.reports_email',
            'settings.external_courses_report',
            'settings.secretary_email',
        ])->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->integer('send_report_on')->nullable();
        });
    }
};
