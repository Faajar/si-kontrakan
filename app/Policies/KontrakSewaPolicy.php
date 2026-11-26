<?php

namespace App\Policies;

use App\Models\KontrakSewa;
use App\Models\User;

class KontrakSewaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, KontrakSewa $kontrak): bool
    {
        if ($user->isStaff()) {
            return true;
        }

        return $user->penyewa?->id === $kontrak->penyewa_id;
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, KontrakSewa $kontrak): bool
    {
        return $user->isStaff();
    }

    public function changeStatus(User $user, KontrakSewa $kontrak): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, KontrakSewa $kontrak): bool
    {
        return $user->isAdmin();
    }
}
