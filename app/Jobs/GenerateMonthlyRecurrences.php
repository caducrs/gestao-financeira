<?php

namespace App\Jobs;

use App\Services\RecurrenceGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateMonthlyRecurrences implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(public string $month) {}

    public function handle(RecurrenceGenerator $generator): void
    {
        $generator->generate(CarbonImmutable::parse($this->month));
    }
}
