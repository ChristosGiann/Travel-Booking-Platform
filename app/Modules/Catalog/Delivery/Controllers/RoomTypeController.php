<?php

namespace App\Modules\Catalog\Delivery\Controllers;

use App\Modules\Catalog\Delivery\Requests\RoomTypeRequest;
use App\Modules\Catalog\Delivery\Resources\RoomTypeResource;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Catalog\Domain\RoomType;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class RoomTypeController
{
    public function index(Property $property): AnonymousResourceCollection
    {
        return RoomTypeResource::collection($property->roomTypes()->orderBy('id')->paginate(25));
    }

    public function store(RoomTypeRequest $request, Property $property): JsonResponse
    {
        try {
            $roomType = $property->roomTypes()->create($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'The slug has already been taken for this property.']);
        }

        return RoomTypeResource::make($roomType->refresh())->response()->setStatusCode(201);
    }

    public function show(Property $property, RoomType $roomType): RoomTypeResource
    {
        return RoomTypeResource::make($roomType->load('amenities'));
    }

    public function update(RoomTypeRequest $request, Property $property, RoomType $roomType): RoomTypeResource
    {
        try {
            $roomType->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'The slug has already been taken for this property.']);
        }

        return RoomTypeResource::make($roomType->refresh());
    }
}
