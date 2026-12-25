<?php

namespace App\Modules\Identity\Delivery\Resources;

use App\Models\User;
use App\Modules\Catalog\Domain\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'email' => $this->email, 'can_manage' => $this->when($this->resource->can('viewAny', Property::class), true)];
    }
}
