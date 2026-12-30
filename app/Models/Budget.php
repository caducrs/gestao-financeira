<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property int $limit_cents */
class Budget extends Model
{
    use BelongsToUser;

    protected $fillable = ['category_id', 'month', 'limit_cents'];

    public $timestamps = false;

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    protected function casts(): array
    {
        return ['month' => 'date:Y-m-d'];
    }
}
