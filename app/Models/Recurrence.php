<?php

namespace App\Models;

use App\Enums\Kind;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Kind $kind
 * @property int $amount_cents
 * @property int $day_of_month
 * @property Carbon $starts_on
 */
class Recurrence extends Model
{
    use BelongsToUser;

    protected $fillable = ['account_id', 'category_id', 'kind', 'amount_cents', 'description', 'day_of_month', 'starts_on', 'active'];

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    protected function casts(): array
    {
        return ['kind' => Kind::class, 'starts_on' => 'date', 'active' => 'boolean'];
    }
}
