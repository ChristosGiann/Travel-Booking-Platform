<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('address');
            $table->string('city')->index();
            $table->string('country_code', 2);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->string('timezone', 64)->default('UTC');
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE properties ADD CONSTRAINT properties_status_check CHECK (status IN ('draft', 'active', 'archived')),
            ADD CONSTRAINT properties_slug_check CHECK (slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$'),
            ADD CONSTRAINT properties_country_check CHECK (country_code ~ '^[A-Z]{2}$'),
            ADD CONSTRAINT properties_coordinates_check CHECK (
                (latitude IS NULL AND longitude IS NULL) OR
                (latitude IS NOT NULL AND longitude IS NOT NULL AND latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180)
            )");
        Schema::create('room_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->integer('max_occupancy');
            $table->integer('base_occupancy');
            $table->integer('total_inventory')->default(0);
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->unique(['property_id', 'slug']);
            $table->index(['property_id', 'status']);
        });
        DB::statement("ALTER TABLE room_types ADD CONSTRAINT room_types_status_check CHECK (status IN ('draft', 'active', 'archived')),
            ADD CONSTRAINT room_types_slug_check CHECK (slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$'),
            ADD CONSTRAINT room_types_occupancy_check CHECK (base_occupancy >= 1 AND max_occupancy >= base_occupancy),
            ADD CONSTRAINT room_types_inventory_check CHECK (total_inventory >= 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('room_types');
        Schema::dropIfExists('properties');
    }
};
