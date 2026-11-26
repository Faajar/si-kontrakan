<?php

namespace App\Policies;

use App\Models\Perbaikan;
use App\Models\User;

class PerbaikanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Perbaikan $perbaikan): bool
    {
        if ($user->isStaff()) {
            return true;
        }

        return $user->penyewa !== null && $user->penyewa->id === $perbaikan->penyewa_id;
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Perbaikan $perbaikan): bool
    {
        return $user->isStaff();
    }

    public function changeStatus(User $user, Perbaikan $perbaikan): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Perbaikan $perbaikan): bool
    {
        return $user->isAdmin();
    }
}
