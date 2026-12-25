<?php

namespace App\Modules\Inventory\Application;

enum StayFailure: string
{
    case InvalidInput = 'invalid_input';
    case InactiveRoom = 'inactive_room_or_property';
    case Occupancy = 'occupancy_exceeded';
    case MissingInventory = 'missing_inventory';
    case Closed = 'closed_inventory';
    case Insufficient = 'insufficient_inventory';
    case InvalidPlan = 'inactive_or_unrelated_plan';
    case MissingRate = 'missing_rate';
    case MinimumStay = 'minimum_stay';
    case Arrival = 'closed_to_arrival';
    case Departure = 'closed_to_departure';
}
