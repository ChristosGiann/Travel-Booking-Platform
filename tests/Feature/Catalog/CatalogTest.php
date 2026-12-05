<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Catalog\Domain\RoomType;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_and_seeder_create_related_valid_catalogue(): void
    {
        $this->seed(CatalogSeeder::class);
        $property = Property::firstOrFail();
        $this->assertCount(2, $property->roomTypes);
        $this->assertSame(CatalogStatus::Draft, $property->status);
        $room = $property->roomTypes->first();
        $this->assertTrue($room->property->is($property));
        $this->assertSame(2, $room->base_occupancy);
        $this->assertSame('slug', $property->getRouteKeyName());
        $this->assertSame('slug', $room->getRouteKeyName());
    }

    #[DataProvider('invalidValues')]
    public function test_postgresql_rejects_invalid_values(string $table, string $field, mixed $value): void
    {
        $model = $table === 'properties' ? Property::factory()->create() : RoomType::factory()->create();
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23514');
        DB::table($table)->where('id', $model->id)->update([$field => $value]);
    }

    public static function invalidValues(): array
    {
        return [
            ['properties', 'status', 'published'], ['properties', 'slug', 'Bad Slug'],
            ['properties', 'country_code', 'gr'], ['properties', 'latitude', 91],
            ['properties', 'longitude', -181], ['properties', 'latitude', null],
            ['room_types', 'status', 'unknown'], ['room_types', 'slug', 'Bad Slug'],
            ['room_types', 'base_occupancy', 0], ['room_types', 'base_occupancy', 4],
            ['room_types', 'max_occupancy', -1], ['room_types', 'total_inventory', -1],
        ];
    }

    public function test_property_slugs_are_unique(): void
    {
        Property::factory()->create(['slug' => 'same']);
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23505');
        Property::factory()->create(['slug' => 'same']);
    }

    public function test_room_slugs_are_scoped_to_property(): void
    {
        $first = RoomType::factory()->create(['slug' => 'double']);
        RoomType::factory()->create(['slug' => 'double']);
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23505');
        RoomType::factory()->for($first->property)->create(['slug' => 'double']);
    }

    public function test_orphan_room_types_are_rejected(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23503');
        RoomType::factory()->create(['property_id' => 999999999]);
    }

    public function test_property_deletion_is_restricted_when_room_types_exist(): void
    {
        $room = RoomType::factory()->create();
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23001');
        $room->property->delete();
    }

    public function test_zero_inventory_and_unknown_coordinates_are_allowed(): void
    {
        $property = Property::factory()->create(['latitude' => null, 'longitude' => null]);
        RoomType::factory()->for($property)->create(['total_inventory' => 0, 'base_occupancy' => 1, 'max_occupancy' => 1]);
        $this->assertDatabaseHas('room_types', ['property_id' => $property->id, 'total_inventory' => 0]);
    }
}
