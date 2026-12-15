<?php

namespace App\Console\Commands;

use App\Services\Currency\BcvRateService;
use Illuminate\Console\Command;

class SyncBcvRateCommand extends Command
{
    protected $signature = 'bcv:sync';

    protected $description = 'Consulta la tasa oficial USD del BCV y actualiza la aplicación si hubo cambios';

    public function handle(BcvRateService $rateService): int
    {
        $rate = $rateService->syncFromSource();

        if ($rate === null) {
            $this->warn('No se pudo consultar la tasa BCV en este intento; se conserva la última tasa registrada.');
            return self::FAILURE;
        }

        $this->info("Tasa BCV sincronizada: Bs. {$rate} / USD");
        return self::SUCCESS;
    }
}