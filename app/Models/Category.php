<?php

namespace App\Models;

use App\Enums\Kind;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

/** @property \App\Enums\Kind $kind */
class Category extends Model
{
    use BelongsToUser;

    protected $fillable = ['name', 'kind'];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['kind' => Kind::class];
    }
}
