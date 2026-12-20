<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amenities', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 80);
            $table->string('name', 120);
            $table->unique(['category', 'name']);
            $table->timestamps();
        });
        foreach (['properties' => 'property', 'room_types' => 'room_type'] as $parent => $name) {
            Schema::create("{$name}_amenities", function (Blueprint $table) use ($parent, $name): void {
                $table->foreignId("{$name}_id")->constrained($parent)->cascadeOnDelete();
                $table->foreignId('amenity_id')->constrained()->cascadeOnDelete();
                $table->primary(["{$name}_id", 'amenity_id']);
                $table->index('amenity_id');
            });
        }
        Schema::create('property_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 120);
            $table->string('alt_text', 240);
            $table->integer('position');
            $table->unique(['property_id', 'reference']);
            $table->unique(['property_id', 'position']);
            $table->timestamps();
        });
        DB::statement("ALTER TABLE property_images ADD CONSTRAINT property_images_reference_check CHECK (reference ~ '^[a-z0-9][a-z0-9_-]*[.](jpg|jpeg|png|webp|avif)$'), ADD CONSTRAINT property_images_position_check CHECK (position >= 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('property_images');
        Schema::dropIfExists('room_type_amenities');
        Schema::dropIfExists('property_amenities');
        Schema::dropIfExists('amenities');
    }
};
