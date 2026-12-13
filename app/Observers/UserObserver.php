<?php

namespace App\Observers;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class UserObserver
{
    /**
     * Déclenché après la création ou la mise à jour de l'utilisateur.
     */
    public function saved(User $user): void
    {
        // Vider le cache des permissions que vous aviez précédemment stocké dans HandleInertiaRequests
        Cache::forget("user.{$user->id}.permissions");
    }

    /**
     * Déclenché après la suppression de l'utilisateur.
     */
    public function deleted(User $user): void
    {
        Cache::forget("user.{$user->id}.permissions");
    }
}
