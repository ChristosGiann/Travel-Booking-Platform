<?php

namespace App\Modules\Pricing\Delivery;

use App\Modules\Catalog\Domain\Property;
use App\Modules\Catalog\Domain\RoomType;
use App\Modules\Pricing\Domain\RatePlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RatePlanController
{
    public function index(Property $property, RoomType $roomType): AnonymousResourceCollection
    {
        return RatePlanResource::collection($roomType->ratePlans()->orderBy('id')->paginate(25));
    }

    public function store(RatePlanRequest $request, Property $property, RoomType $roomType): JsonResponse
    {
        return RatePlanResource::make($roomType->ratePlans()->create($request->validated()))
            ->response()->setStatusCode(201);
    }

    public function show(Property $property, RoomType $roomType, RatePlan $ratePlan): RatePlanResource
    {
        return RatePlanResource::make($ratePlan);
    }

    public function update(RatePlanRequest $request, Property $property, RoomType $roomType, RatePlan $ratePlan): RatePlanResource
    {
        $ratePlan->update($request->validated());

        return RatePlanResource::make($ratePlan->refresh());
    }
}
