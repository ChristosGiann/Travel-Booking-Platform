<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $table->date('stay_date');
            $table->integer('total_quantity');
            $table->integer('held_quantity')->default(0);
            $table->integer('booked_quantity')->default(0);
            $table->boolean('closed')->default(false);
            $table->timestamps();
            $table->unique(['room_type_id', 'stay_date']);
        });

        DB::statement('ALTER TABLE inventory_days ADD CONSTRAINT inventory_days_quantities_check CHECK (
            total_quantity >= 0 AND held_quantity >= 0 AND booked_quantity >= 0
            AND held_quantity::bigint + booked_quantity <= total_quantity
        )');
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_days');
    }
};
