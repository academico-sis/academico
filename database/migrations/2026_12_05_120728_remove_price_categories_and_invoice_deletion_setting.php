<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Removes the price categories (prices B and C of courses, and the category of students), and the setting that
 * allowed deleting invoices: invoices are now always kept, and canceled instead.
 *
 * When price categories were on, the enrollments without a price of their own followed the price of their student's
 * category: that price is now stored on the enrollment, so that it does not change.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $storedSetting = DB::table('settings')->where('key', 'invoicing.price_categories_enabled')->value('value');

        if ($storedSetting !== null && json_decode($storedSetting, true)) {
            foreach (['price_b', 'price_c'] as $category) {
                DB::table('enrollments')
                    ->join('students', 'students.id', '=', 'enrollments.student_id')
                    ->join('courses', 'courses.id', '=', 'enrollments.course_id')
                    ->whereNull('enrollments.total_price')
                    ->where('students.price_category', $category)
                    ->whereNotNull("courses.{$category}")
                    ->select('enrollments.id', "courses.{$category} as category_price")
                    ->orderBy('enrollments.id')
                    ->get()
                    ->each(fn ($enrollment) => DB::table('enrollments')
                        ->where('id', $enrollment->id)
                        ->update(['total_price' => (int) round($enrollment->category_price)]));
            }
        }

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['price_b', 'price_c']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('price_category');
        });

        DB::table('settings')->whereIn('key', [
            'invoicing.price_categories_enabled',
            'settings.invoices_can_be_deleted',
        ])->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->decimal('price_b')->nullable();
            $table->decimal('price_c')->nullable();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->string('price_category')->nullable();
        });
    }
};
