<?php

use App\Services\Advisor\TechnicalAdvisorService;
use App\Services\Currency\BcvRateService;
use App\Services\Store\CartService;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $prompt = '';
    public array $messages = [];

    public function mount(): void
    {
        $this->messages = [
            [
                'role' => 'assistant',
                'text' => "¡Hola! Soy el **Asesor Técnico de General Service Morales** en Pariaguán.\n\nCuéntame qué equipo o instalación está fallando (aire acondicionado, nevera, electricidad, bomba de agua) y te orientaré con posibles causas, costos estimados en USD/Bs (BCV) y repuestos disponibles.",
                'items' => [],
                'products' => [],
            ],
        ];
    }

    public function askQuickQuestion(string $question, TechnicalAdvisorService $advisor): void
    {
        $this->prompt = $question;
        $this->sendMessage($advisor);
    }

    public function sendMessage(TechnicalAdvisorService $advisor): void
    {
        $text = trim($this->prompt);
        if ($text === '') {
            return;
        }

        $this->messages[] = [
            'role' => 'user',
            'text' => $text,
            'items' => [],
            'products' => [],
        ];

        $this->prompt = '';

        $result = $advisor->reply($text, $this->messages);

        $this->messages[] = [
            'role' => 'assistant',
            'text' => $result['text'],
            'items' => $result['matched_items']->map(fn ($i) => [
                'id' => $i->id,
                'name' => $i->name,
                'base_fee_usd' => (float) $i->base_fee_usd,
            ])->toArray(),
            'products' => $result['matched_products']->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'price_usd' => (float) $p->price_usd,
                'stock' => $p->stock,
            ])->toArray(),
        ];
    }

    public function addRecommendedProduct(int $productId, CartService $cart): void
    {
        $cart->add($productId, 1);
        $this->dispatch('cart-updated');
        session()->flash('advisor_notice', 'Repuesto agregado al carrito.');
    }

    public function clearChat(): void
    {
        $this->mount();
    }

    #[Computed]
    public function bcvRate(): float
    {
        return app(BcvRateService::class)->getCurrentRate();
    }
};
?>

<div class="max-w-4xl mx-auto space-y-5">
    {{-- Encabezado --}}
    <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="inline-block px-3 py-1 rounded-lg bg-sky-100 text-brand-primary text-xs font-bold">
                Orientación Técnica Inteligente
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1.5">Asesor Técnico IA</h2>
            <p class="text-xs sm:text-sm text-slate-500">Consulta síntomas, precios estimados en Pariaguán y disponibilidad de repuestos.</p>
        </div>

        <button type="button" wire:click="clearChat"
                class="self-start sm:self-center px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">
            Nueva Consulta
        </button>
    </div>

    @if (session('advisor_notice'))
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between">
            <span>{{ session('advisor_notice') }}</span>
            <button type="button" wire:click="$dispatch('toggle-cart')" class="underline cursor-pointer">Ver Carrito →</button>
        </div>
    @endif

    {{-- Preguntas Rápidas Sugeridas --}}
    <div class="flex flex-wrap gap-2">
        @php
            $suggestions = [
                'Mi aire Split prende pero no enfría',
                'El aire bota agua hacia adentro',
                'Se dispara el breaker de la casa',
                'La bomba de agua prende pero no sube agua',
            ];
        @endphp

        @foreach ($suggestions as $sug)
            <button type="button" wire:click="askQuickQuestion('{{ $sug }}')"
                    class="px-3.5 py-1.5 rounded-full bg-white hover:bg-sky-50 border border-slate-200 hover:border-brand-primary text-xs font-semibold text-slate-700 transition cursor-pointer">
                {{ $sug }}
            </button>
        @endforeach
    </div>

    {{-- Área de Mensajes --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex flex-col">
        <div class="p-5 sm:p-6 space-y-5 max-h-[520px] overflow-y-auto">
            @foreach ($messages as $msg)
                <div class="flex {{ $msg['role'] === 'user' ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[88%] sm:max-w-[80%] space-y-3">
                        @php
                            $formattedText = preg_replace(
                                '/\*\*(.*?)\*\*/',
                                '<strong class="font-bold">$1</strong>',
                                e($msg['text'])
                            );
                        @endphp

                        <div class="p-4 rounded-2xl text-sm leading-relaxed whitespace-pre-line
                            {{ $msg['role'] === 'user'
                                ? 'bg-brand-primary text-white rounded-br-xs shadow-xs'
                                : 'bg-slate-100 text-slate-800 rounded-bl-xs border border-slate-200/70' }}">
                            {!! nl2br($formattedText) !!}
                        </div>

                        {{-- Tarjetas de Servicios Recomendados --}}
                        @if (! empty($msg['items']))
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach ($msg['items'] as $itm)
                                    <a href="{{ route('diagnostic.index') }}" wire:navigate
                                       class="p-3 rounded-xl bg-sky-50 border border-sky-200 hover:border-brand-primary transition flex items-center justify-between gap-2">
                                        <div>
                                            <div class="text-[11px] font-bold text-brand-primary uppercase">Agendar Diagnóstico</div>
                                            <div class="text-xs font-extrabold text-slate-900">{{ $itm['name'] }}</div>
                                        </div>
                                        <span class="text-xs font-extrabold text-brand-primary">→</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        {{-- Tarjetas de Repuestos Disponibles en Tienda --}}
                        @if (! empty($msg['products']))
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach ($msg['products'] as $prod)
                                    <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 flex items-center justify-between gap-2">
                                        <div>
                                            <div class="text-[11px] font-bold text-emerald-700">Repuesto en Tienda</div>
                                            <div class="text-xs font-extrabold text-slate-900">{{ $prod['name'] }}</div>
                                            <div class="text-[11px] text-slate-600">
                                                ${{ number_format($prod['price_usd'], 2) }} USD (Bs. {{ number_format($prod['price_usd'] * $this->bcvRate, 2, ',', '.') }})
                                            </div>
                                        </div>
                                        <button type="button" wire:click="addRecommendedProduct({{ $prod['id'] }})"
                                                class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                                            + Carrito
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach

            <div wire:loading wire:target="sendMessage, askQuickQuestion" class="text-xs font-semibold text-brand-primary animate-pulse">
                Analizando consulta técnica...
            </div>
        </div>

        {{-- Caja de Envío --}}
        <form wire:submit="sendMessage" class="p-4 bg-slate-50 border-t border-slate-200 flex items-center gap-2.5">
            <input type="text" wire:model="prompt"
                   placeholder="Escribe tu duda técnica aquí (Ej. Mi nevera no congela abajo)..."
                   class="flex-1 rounded-xl border-slate-300 text-sm focus:border-brand-primary focus:ring-brand-primary">
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-brand-primary hover:bg-sky-600 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                Consultar
            </button>
        </form>
    </div>
</div>