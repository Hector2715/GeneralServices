<?php

namespace App\Services\Currency;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class BcvRateService
{
    public const SETTING_KEY = 'bcv_rate_usd';
    public const LAST_SYNC_KEY = 'bcv_last_sync_at';

    public function getCurrentRate(): float
    {
        if (! Cache::has('bcv_sync_cooldown')) {
            Cache::put('bcv_sync_cooldown', true, now()->addMinutes(10));
            $this->syncFromSource(silent: true);
        }

        $rate = SystemSetting::getValue(self::SETTING_KEY);

        if ($rate === null || ! is_numeric($rate) || (float) $rate <= 0) {
            $synced = $this->syncFromSource(silent: true);
            if ($synced !== null) {
                return $synced;
            }

            return 50.00;
        }

        return round((float) $rate, 4);
    }

    public function toBolivares(float $amountUsd, ?float $rate = null, int $precision = 2): float
    {
        $effectiveRate = $rate ?? $this->getCurrentRate();

        return round($amountUsd * $effectiveRate, $precision);
    }

    public function syncFromSource(bool $silent = false): ?float
    {
        $rate = $this->fetchFromBcvWebsite();

        if ($rate === null || $rate <= 1 || $rate >= 100000) {
            return null;
        }

        $rate = round($rate, 4);
        $currentSaved = (float) SystemSetting::getValue(self::SETTING_KEY, 0);

        SystemSetting::setValue(self::LAST_SYNC_KEY, now()->toDateTimeString(), 'currency');

        if (abs($rate - $currentSaved) >= 0.0001) {
            $this->updateRate($rate);
        }

        return $rate;
    }

    public function updateRate(float $newRate): void
    {
        if ($newRate <= 0) {
            throw new \InvalidArgumentException('La tasa BCV debe ser mayor a cero.');
        }

        $rounded = round($newRate, 4);
        SystemSetting::setValue(self::SETTING_KEY, (string) $rounded, 'currency');
        Cache::put('bcv_sync_cooldown', true, now()->addMinutes(10));
    }

    public function convertUsdToBs(float $usdAmount): float
    {
        return round($usdAmount * $this->getCurrentRate(), 2);
    }

    public function formatBs(float $usdAmount): string
    {
        return 'Bs. ' . number_format($this->convertUsdToBs($usdAmount), 2, ',', '.');
    }

    private function fetchFromBcvWebsite(): ?float
    {
        try {
            $response = Http::withOptions([
                'verify' => false,
            ])->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'Accept' => 'text/html,application/xhtml+xml',
            ])->timeout(8)->get('https://www.bcv.org.ve/');

            if (! $response->successful()) {
                return null;
            }

            $html = $response->body();

            if (preg_match('/id=["\']dolar["\'].*?<strong>\s*([0-9.,]+)\s*<\/strong>/is', $html, $matches)) {
                return $this->parseVenezuelanNumber($matches[1]);
            }

            if (preg_match('/USD.*?([0-9]{2,4},[0-9]{2,8})/is', $html, $matches)) {
                return $this->parseVenezuelanNumber($matches[1]);
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    private function parseVenezuelanNumber(string $raw): ?float
    {
        $clean = trim($raw);
        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }

        return is_numeric($clean) ? (float) $clean : null;
    }
}