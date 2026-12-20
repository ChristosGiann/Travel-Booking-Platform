<?php

namespace App\Modules\Catalog\Domain;

use Database\Factories\AmenityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'category'])]
#[UseFactory(AmenityFactory::class)]
class Amenity extends Model
{
    /** @use HasFactory<AmenityFactory> */
    use HasFactory;
}
