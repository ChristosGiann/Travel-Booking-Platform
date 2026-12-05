<?php

namespace App\Modules\Catalog\Domain;

enum CatalogStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Archived = 'archived';
}
