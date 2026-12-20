<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_types', function (Blueprint $table): void {
            $table->integer('max_adults')->nullable();
            $table->integer('max_children')->nullable();
        });
        DB::statement('ALTER TABLE room_types ADD CONSTRAINT room_types_guest_limits_check CHECK (
            (max_adults IS NULL AND max_children IS NULL) OR
            (max_adults IS NOT NULL AND max_children IS NOT NULL
              AND max_adults BETWEEN 1 AND max_occupancy
              AND max_children BETWEEN 0 AND max_occupancy
              AND max_adults::bigint + max_children >= max_occupancy)
        )');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE room_types DROP CONSTRAINT room_types_guest_limits_check');
        Schema::table('room_types', fn (Blueprint $table) => $table->dropColumn(['max_adults', 'max_children']));
    }
};
