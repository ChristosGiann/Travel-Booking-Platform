<?php

namespace App\Modules\Inventory\Delivery;

use App\Http\Requests\CalendarRangeRequest;
use App\Modules\Catalog\Domain\CatalogStatus;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Catalog\Domain\RoomType;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryCalendarController
{
    public function index(CalendarRangeRequest $request, Property $property, RoomType $roomType): AnonymousResourceCollection
    {
        $this->ensureEditable($roomType);

        return InventoryDayResource::collection($roomType->inventoryDays()
            ->whereBetween('stay_date', [$request->validated('from'), $request->validated('to')])
            ->orderBy('stay_date')->get());
    }

    public function update(InventoryBatchRequest $request, Property $property, RoomType $roomType): AnonymousResourceCollection
    {
        $days = collect($request->validated('days'))->sortBy('stay_date');
        $updated = DB::transaction(function () use ($roomType, $days): array {
            $room = RoomType::query()->lockForUpdate()->findOrFail($roomType->id);
            $this->ensureEditable($room);
            $updated = [];
            foreach ($days as $index => $input) {
                $day = $room->inventoryDays()->where('stay_date', $input['stay_date'])->lockForUpdate()->first()
                    ?? $room->inventoryDays()->make(['stay_date' => $input['stay_date']]);

                if ($input['total_quantity'] < $day->held_quantity + $day->booked_quantity) {
                    throw ValidationException::withMessages([
                        "days.$index.total_quantity" => 'Total quantity cannot be below held plus booked quantity.',
                    ]);
                }

                $day->fill(['total_quantity' => $input['total_quantity'], 'closed' => $input['closed']])->save();
                $updated[] = $day;
            }

            return $updated;
        });

        return InventoryDayResource::collection($updated);
    }

    private function ensureEditable(RoomType $roomType): void
    {
        abort_if($roomType->status === CatalogStatus::Archived, 409, 'Inventory is disabled for an archived room type.');
    }
}
