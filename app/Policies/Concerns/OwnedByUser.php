<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait OwnedByUser
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, $model): bool
    {
        return $model->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, $model): bool
    {
        return $model->user_id === $user->id;
    }

    public function delete(User $user, $model): bool
    {
        return $model->user_id === $user->id;
    }

    public function restore(User $user, $model): bool
    {
        return $model->user_id === $user->id;
    }

    public function forceDelete(User $user, $model): bool
    {
        return $model->user_id === $user->id;
    }
}
