<?php

namespace App\Modules\Identity\Domain;

enum Role: string
{
    case Customer = 'customer';
    case Manager = 'property-manager';
    case Admin = 'administrator';
}
