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
 * @property Carbon $due_date
 * @property ?Carbon $paid_at
 */
class Transaction extends Model
{
    use BelongsToUser;

    protected $fillable = ['account_id', 'category_id', 'recurrence_id', 'kind', 'amount_cents', 'description', 'due_date', 'paid_at', 'group_id', 'installment', 'installments', 'is_transfer', 'import_hash'];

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
        return ['kind' => Kind::class, 'due_date' => 'date', 'paid_at' => 'date', 'is_transfer' => 'boolean'];
    }
}
