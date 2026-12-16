<?php

namespace App\Modules\Catalog\Policies;

use App\Models\User;
use App\Modules\Catalog\Models\Offer;

class OfferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function view(User $user, Offer $offer): bool
    {
        return $user->isAdministrator();
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function update(User $user, Offer $offer): bool
    {
        return $user->isAdministrator() && $offer->status !== 'archived';
    }

    public function delete(User $user, Offer $offer): bool
    {
        return $this->update($user, $offer);
    }

    public function removeMedia(User $user, Offer $offer): bool
    {
        return $user->isAdministrator();
    }
}
