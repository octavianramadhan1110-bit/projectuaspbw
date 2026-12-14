<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('equipment', 'type')) {
            Schema::table('equipment', function (Blueprint $table) {
                $table->enum('type', ['sewa', 'jual'])
                    ->default('sewa')
                    ->after('category_id');
            });
        }

        if (!Schema::hasColumn('booking_items', 'type')) {
            Schema::table('booking_items', function (Blueprint $table) {
                $table->enum('type', ['sewa', 'jual'])
                    ->default('sewa')
                    ->after('equipment_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('booking_items', 'type')) {
            Schema::table('booking_items', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }

        if (Schema::hasColumn('equipment', 'type')) {
            Schema::table('equipment', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
};
