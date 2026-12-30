<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Regra única: cada pessoa só mexe no que é dela. */
class OwnerPolicy
{
    public function manage(User $user, Model $record): bool
    {
        return (int) $record->getAttribute('user_id') === $user->id;
    }
}
