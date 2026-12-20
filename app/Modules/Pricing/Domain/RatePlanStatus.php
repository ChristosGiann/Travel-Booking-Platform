<?php

namespace App\Modules\Pricing\Domain;

enum RatePlanStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Archived = 'archived';
}
