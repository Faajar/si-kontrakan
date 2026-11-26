<?php

namespace App\Policies;

use App\Models\Lokasi;
use App\Models\User;

class LokasiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Lokasi $lokasi): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Lokasi $lokasi): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Lokasi $lokasi): bool
    {
        return $user->isAdmin();
    }
}
