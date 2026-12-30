<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Transaction;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Importa extrato CSV no formato data;descrição;valor (negativo = despesa). */
class StatementImporter
{
    private const MAX_LINES = 1000;

    /** @return array{imported: int, skipped: int} */
    public function import(Account $account, string $csv): array
    {
        $rows = $this->parse($csv);

        $imported = DB::transaction(function () use ($account, $rows) {
            $count = 0;

            foreach ($rows as $row) {
                // O índice único (conta, hash) descarta o que já foi importado.
                $count += Transaction::query()->insertOrIgnore($row + [
                    'user_id' => $account->getAttribute('user_id'),
                    'account_id' => $account->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $count;
        });

        return ['imported' => $imported, 'skipped' => count($rows) - $imported];
    }

    /** @return list<array<string, mixed>> */
    private function parse(string $csv): array
    {
        $lines = preg_split('/\R/', trim(preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? '')) ?: [];

        if (count($lines) > self::MAX_LINES) {
            $this->fail('O arquivo passa de '.self::MAX_LINES.' linhas.');
        }

        $rows = [];
        $seen = [];

        foreach ($lines as $number => $line) {
            if ($line === '') {
                continue;
            }

            $columns = array_map('trim', str_getcsv($line, ';', '"', ''));

            // Ignora o cabeçalho.
            if ($number === 0 && mb_strtolower($columns[0]) === 'data') {
                continue;
            }

            try {
                [$date, $description, $value] = count($columns) === 3 ? $columns : throw new InvalidArgumentException('esperado 3 colunas');
                $day = CarbonImmutable::createFromFormat('!d/m/Y', (string) $date);

                if (! $day || $day->format('d/m/Y') !== $date || $description === '') {
                    throw new InvalidArgumentException('data ou descrição inválida');
                }

                $cents = Money::parse((string) $value);
            } catch (InvalidArgumentException $e) {
                $this->fail('Linha '.($number + 1).': '.$e->getMessage().'.');
            }

            // Linhas idênticas no mesmo arquivo são compras distintas.
            $key = "{$date}|{$description}|{$cents}";
            $seen[$key] = ($seen[$key] ?? 0) + 1;
            $stored = (new Transaction)->fromDateTime($day);

            $rows[] = [
                'kind' => $cents < 0 ? 'expense' : 'income',
                'amount_cents' => abs($cents),
                'description' => mb_substr($description, 0, 120),
                'due_date' => $stored,
                'paid_at' => $stored,
                'import_hash' => sha1("{$key}|{$seen[$key]}"),
            ];
        }

        return $rows;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
