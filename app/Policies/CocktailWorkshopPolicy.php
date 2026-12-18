<?php

declare(strict_types=1);

namespace Kami\Cocktail\Policies;

use Kami\Cocktail\Models\User;
use Kami\Cocktail\Models\CocktailWorkshop;
use Illuminate\Auth\Access\HandlesAuthorization;

class CocktailWorkshopPolicy
{
    use HandlesAuthorization;

    public function create(User $user): bool
    {
        return $user->hasBarMembership(bar()->id);
    }

    public function show(User $user, CocktailWorkshop $workshop): bool
    {
        return $user->memberships->contains('id', $workshop->bar_membership_id);
    }

    public function edit(User $user, CocktailWorkshop $workshop): bool
    {
        return $user->memberships->contains('id', $workshop->bar_membership_id);
    }

    public function delete(User $user, CocktailWorkshop $workshop): bool
    {
        return $user->memberships->contains('id', $workshop->bar_membership_id);
    }
}
