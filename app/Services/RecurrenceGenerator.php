<?php

namespace App\Services;

use App\Models\Recurrence;
use App\Models\Transaction;
use Carbon\CarbonImmutable;

class RecurrenceGenerator
{
    /** Gera os lançamentos do mês. Pode rodar várias vezes sem duplicar. */
    public function generate(CarbonImmutable $month, ?int $userId = null): int
    {
        $created = 0;

        Recurrence::query()
            ->where('active', true)
            ->where('starts_on', '<=', $month->endOfMonth())
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->chunkById(200, function ($recurrences) use ($month, &$created) {
                foreach ($recurrences as $recurrence) {
                    $due = $month->startOfMonth()->day(min($recurrence->day_of_month, $month->daysInMonth));

                    if ($due->lt($recurrence->starts_on)) {
                        continue;
                    }

                    $created += Transaction::query()->insertOrIgnore([
                        'user_id' => $recurrence->user_id,
                        'account_id' => $recurrence->account_id,
                        'category_id' => $recurrence->category_id,
                        'recurrence_id' => $recurrence->id,
                        'kind' => $recurrence->kind->value,
                        'amount_cents' => $recurrence->amount_cents,
                        'description' => $recurrence->description,
                        // Mesmo formato que o Eloquent grava, para o índice único valer.
                        'due_date' => (new Transaction)->fromDateTime($due),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });

        return $created;
    }
}
