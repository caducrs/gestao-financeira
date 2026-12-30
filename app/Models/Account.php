<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

/** @property int $opening_balance_cents */
class Account extends Model
{
    use BelongsToUser;

    protected $fillable = ['name', 'opening_balance_cents'];

    /** @return HasMany<Transaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
