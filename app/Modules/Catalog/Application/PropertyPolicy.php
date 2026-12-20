<?php

namespace App\Modules\Catalog\Application;

use App\Models\User;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Identity\Domain\Role;
use Illuminate\Auth\Access\Response;

class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [Role::Manager, Role::Admin], true);
    }

    public function view(User $user, Property $property): Response
    {
        if (! $this->viewAny($user)) {
            return Response::deny();
        }

        return Property::manageableBy($user)->whereKey($property->getKey())->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Property $property): Response
    {
        return $this->view($user, $property);
    }

    public function assignManagers(User $user): bool
    {
        return $user->role === Role::Admin;
    }
}
