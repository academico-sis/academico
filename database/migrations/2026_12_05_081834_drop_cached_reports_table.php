<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drops the cached copy of the internal report, which was built every night but read by no report:
 * the reports compute their figures from the current data when they are opened.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('cached_reports');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('cached_reports', function (Blueprint $table) {
            $table->id();
            $table->integer('year_id')->nullable();
            $table->integer('period_id')->nullable();
            $table->string('period_name');
            $table->integer('students');
            $table->integer('enrollments');
            $table->decimal('acquisition_rate')->nullable();
            $table->integer('new_students')->nullable();
            $table->decimal('taught_hours');
            $table->decimal('sold_hours');
            $table->timestamp('updated_at');
            $table->integer('order')->nullable();
        });
    }
};
