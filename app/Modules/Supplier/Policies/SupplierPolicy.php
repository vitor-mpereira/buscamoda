<?php

namespace App\Modules\Supplier\Policies;

use App\Models\User;
use App\Modules\Supplier\Models\Supplier;

class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $user->isAdministrator();
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $user->isAdministrator() && $supplier->status !== 'archived';
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $this->update($user, $supplier);
    }

    public function manageAuthorization(User $user, Supplier $supplier): bool
    {
        return $this->update($user, $supplier);
    }
}
