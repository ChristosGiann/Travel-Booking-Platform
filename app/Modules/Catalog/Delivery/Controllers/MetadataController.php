<?php

namespace App\Modules\Catalog\Delivery\Controllers;

use App\Modules\Catalog\Delivery\Requests\AmenitiesRequest;
use App\Modules\Catalog\Delivery\Requests\ImagesRequest;
use App\Modules\Catalog\Delivery\Resources\PropertyImageResource;
use App\Modules\Catalog\Domain\Amenity;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Catalog\Domain\RoomType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class MetadataController
{
    public function amenities(): JsonResponse
    {
        return response()->json(['data' => Amenity::query()->orderBy('category')->orderBy('name')->get(['id', 'category', 'name'])]);
    }

    public function propertyAmenities(AmenitiesRequest $request, Property $property): JsonResponse
    {
        return $this->syncAmenities($request, $property);
    }

    public function roomAmenities(AmenitiesRequest $request, Property $property, RoomType $roomType): JsonResponse
    {
        return $this->syncAmenities($request, $roomType);
    }

    public function images(ImagesRequest $request, Property $property): AnonymousResourceCollection
    {
        $images = DB::transaction(function () use ($request, $property) {
            Property::query()->lockForUpdate()->findOrFail($property->getKey());
            $property->images()->delete();
            $rows = [];
            foreach ($request->validated('images') as $position => $image) {
                $rows[] = [...$image, 'position' => $position];
            }

            return $property->images()->createMany($rows);
        });

        return PropertyImageResource::collection($images);
    }

    private function syncAmenities(AmenitiesRequest $request, Property|RoomType $owner): JsonResponse
    {
        $ids = $request->validated('amenity_ids');
        DB::transaction(function () use ($owner, $ids): void {
            $owner->newQuery()->lockForUpdate()->findOrFail($owner->getKey());
            $owner->amenities()->sync($ids);
        });

        return response()->json(['data' => ['amenity_ids' => $ids]]);
    }
}
