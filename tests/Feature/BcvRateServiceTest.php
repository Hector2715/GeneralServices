<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Services\Currency\BcvRateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BcvRateServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_syncs_rate_from_bcv_html_and_converts_currency(): void
    {
        Cache::flush();

        Http::fake([
            'https://www.bcv.org.ve/*' => Http::response(
                '<div id="dolar"><span>USD</span><strong> 64,25500000 </strong></div>',
                200
            ),
        ]);

        $service = app(BcvRateService::class);
        $rate = $service->syncFromSource();

        $this->assertSame(64.255, $rate);
        $this->assertSame(64.255, $service->getCurrentRate());
        $this->assertSame(642.55, $service->convertUsdToBs(10.00));
    }

    public function test_it_keeps_last_saved_rate_when_bcv_fails(): void
    {
        Cache::flush();
        SystemSetting::setValue(BcvRateService::SETTING_KEY, '62.5000', 'currency');

        Http::fake([
            'https://www.bcv.org.ve/*' => Http::response('', 500),
        ]);

        $service = app(BcvRateService::class);
        $synced = $service->syncFromSource();

        $this->assertNull($synced);
        $this->assertSame(62.5, $service->getCurrentRate());
    }
}