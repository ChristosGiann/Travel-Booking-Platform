<?php

namespace App\Modules\Identity\Delivery\Controllers;

use App\Models\User;
use App\Modules\Catalog\Domain\Property;
use App\Modules\Identity\Domain\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccessController
{
    public function role(Request $request, string $user): Response
    {
        $user = User::query()->findOrFail($user);
        Gate::authorize('change-user-role', $user);
        $data = $request->validate(['role' => ['required', Rule::enum(Role::class)]]);
        DB::transaction(function () use ($user, $data): void {
            $target = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $target->role = Role::from($data['role']);
            $target->save();
            if ($target->role !== Role::Manager) {
                DB::table('property_managers')->where('user_id', $target->id)->delete();
            }
        });

        return response()->noContent();
    }

    public function assign(string $property, string $user): Response
    {
        Gate::authorize('assignManagers', Property::class);
        $property = Property::query()->where('slug', $property)->firstOrFail();
        $user = User::query()->findOrFail($user);
        DB::transaction(function () use ($property, $user): void {
            $target = User::query()->lockForUpdate()->findOrFail($user->getKey());
            if ($target->role !== Role::Manager) {
                throw ValidationException::withMessages(['user' => 'The user must be a property manager.']);
            }
            $property->managers()->syncWithoutDetaching([$target->id]);
        });

        return response()->noContent();
    }

    public function revoke(string $property, string $user): Response
    {
        Gate::authorize('assignManagers', Property::class);
        $property = Property::query()->where('slug', $property)->firstOrFail();
        $user = User::query()->findOrFail($user);
        $property->managers()->detach($user->id);

        return response()->noContent();
    }
}
