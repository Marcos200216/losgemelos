<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

class ExchangeRateService
{
    private const URL = 'https://api.hacienda.go.cr/indicadores/tc/dolar';

    /** Valor guardado actualmente. */
    public function current(): array
    {
        return [
            'rate'   => (float) Setting::get('exchange_rate_buy', 0),
            'date'   => Setting::get('exchange_rate_date'),
            'source' => Setting::get('exchange_rate_source'),
            'user'   => Setting::get('exchange_rate_user'),
        ];
    }

    /** Consulta Hacienda sin guardar. Devuelve null si falla. */
    public function fetch(): ?array
    {
        try {
            $response = Http::timeout(8)->acceptJson()->get(self::URL);

            if (! $response->successful()) {
                return null;
            }

            $rate = (float) $response->json('compra.valor');
            $date = $response->json('compra.fecha');

            if (! $this->isValid($rate) || ! $date) {
                return null;
            }

            return [
                'rate' => round($rate, 2),
                'date' => Carbon::parse($date)->toDateString(),
            ];
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    public function save(float $rate, string $date, string $source, string $user): void
    {
        Setting::set('exchange_rate_buy', round($rate, 2));
        Setting::set('exchange_rate_date', $date);
        Setting::set('exchange_rate_source', $source);
        Setting::set('exchange_rate_user', $user);
    }

    public function isValid(float $rate): bool
    {
        return $rate >= 100 && $rate <= 2000;
    }
}