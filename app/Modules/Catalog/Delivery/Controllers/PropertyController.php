<?php

namespace App\Modules\Catalog\Delivery\Controllers;

use App\Modules\Catalog\Delivery\Requests\PropertyRequest;
use App\Modules\Catalog\Delivery\Resources\PropertyResource;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Identity\Domain\Role;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PropertyController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return PropertyResource::collection(Property::manageableBy($request->user())->orderBy('id')->paginate(25));
    }

    public function store(PropertyRequest $request): JsonResponse
    {
        try {
            $property = DB::transaction(function () use ($request): Property {
                $property = Property::create($request->validated());
                if ($request->user()->role === Role::Manager) {
                    $property->managers()->attach($request->user()->id);
                }

                return $property->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'The slug has already been taken.']);
        }

        return PropertyResource::make($property)->response()->setStatusCode(201);
    }

    public function show(Property $property): PropertyResource
    {
        return PropertyResource::make($property->load(['amenities', 'images']));
    }

    public function update(PropertyRequest $request, Property $property): PropertyResource
    {
        try {
            $property->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'The slug has already been taken.']);
        }

        return PropertyResource::make($property->refresh());
    }
}
