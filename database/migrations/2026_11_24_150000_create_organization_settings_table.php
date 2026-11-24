<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single-row table holding org-wide configuration. Today this only carries
 * the Financial Year start (month/day); the "calendar" the rest of the
 * system follows (Leave yearly credit/reset, year filters) reads it through
 * App\Models\OrganizationSetting::current().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('financial_year_start_month')->default(4);
            $table->unsignedTinyInteger('financial_year_start_day')->default(1);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        DB::table('organization_settings')->insert([
            'financial_year_start_month' => 4,
            'financial_year_start_day' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_settings');
    }
};
