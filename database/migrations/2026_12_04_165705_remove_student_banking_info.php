<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Removes the banking information of students (IBAN and BIC), inherited from the Backpack version,
 * and the setting that showed it on the student form.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['iban', 'bic']);
        });

        DB::table('settings')->where('key', 'settings.collect_student_banking_info')->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('iban')->after('institution_id')->nullable();
            $table->string('bic')->after('iban')->nullable();
        });
    }
};
