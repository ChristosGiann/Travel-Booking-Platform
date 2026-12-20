<?php

namespace Tests\Feature\Inventory;

use App\Modules\Catalog\Domain\RoomType;
use App\Modules\Inventory\Domain\InventoryDay;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InventoryDayTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_date_and_available_quantity_are_independent_of_closure_and_catalogue_count(): void
    {
        $room = RoomType::factory()->create(['total_inventory' => 12]);
        $day = InventoryDay::factory()->for($room)->create([
            'stay_date' => '2027-03-28',
            'total_quantity' => 8,
            'held_quantity' => 2,
            'booked_quantity' => 3,
            'closed' => true,
        ])->refresh();

        $this->assertSame('2027-03-28', $day->stay_date->toDateString());
        $this->assertTrue($day->closed);
        $this->assertSame(3, $day->availableQuantity());
        $this->assertTrue($day->roomType->is($room));
        $this->assertTrue($room->inventoryDays()->firstOrFail()->is($day));
        $room->update(['total_inventory' => 5]);
        $this->assertSame(8, $day->refresh()->total_quantity);
    }

    public function test_repeated_upsert_has_one_row_for_each_room_and_date(): void
    {
        $room = RoomType::factory()->create();
        $row = ['room_type_id' => $room->id, 'stay_date' => '2027-01-01', 'total_quantity' => 10];
        InventoryDay::upsert([$row], ['room_type_id', 'stay_date'], ['total_quantity']);
        InventoryDay::upsert([[...$row, 'total_quantity' => 0]], ['room_type_id', 'stay_date'], ['total_quantity']);
        InventoryDay::factory()->for($room)->create(['stay_date' => '2027-01-02']);
        InventoryDay::factory()->create(['stay_date' => '2027-01-01']);
        $this->assertDatabaseCount('inventory_days', 3);
        $this->assertSame(0, $room->inventoryDays()->where('stay_date', '2027-01-01')->firstOrFail()->availableQuantity());

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23505');
        DB::table('inventory_days')->insert($row);
    }

    #[DataProvider('invalidQuantities')]
    public function test_postgresql_rejects_invalid_quantity_writes(array $quantities): void
    {
        $day = InventoryDay::factory()->create(['held_quantity' => 2, 'booked_quantity' => 3]);

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23514');
        DB::table('inventory_days')->where('id', $day->id)->update($quantities);
    }

    public static function invalidQuantities(): array
    {
        return [
            'negative total' => [['total_quantity' => -1]],
            'negative held' => [['held_quantity' => -1]],
            'negative booked' => [['booked_quantity' => -1]],
            'lower capacity' => [['total_quantity' => 4]],
            'over-allocated' => [['held_quantity' => 6, 'booked_quantity' => 5]],
            'overflow-safe sum' => [['held_quantity' => 2147483647, 'booked_quantity' => 2147483647]],
        ];
    }

    public function test_inventory_requires_an_existing_room_type(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23503');
        InventoryDay::factory()->create(['room_type_id' => 999999999]);
    }

    public function test_room_type_with_inventory_cannot_be_deleted(): void
    {
        $day = InventoryDay::factory()->create();
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23001');
        $day->roomType->delete();
    }
}
