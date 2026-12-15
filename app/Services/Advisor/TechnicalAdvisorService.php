<?php

namespace App\Services\Advisor;

use App\Models\Product;
use App\Models\ServiceCategory;
use App\Models\ServiceIssue;
use App\Models\ServiceItem;
use App\Services\Currency\BcvRateService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class TechnicalAdvisorService
{
    public function __construct(
        private readonly BcvRateService $bcvRateService
    ) {}

    public function reply(string $userMessage, array $history = []): array
    {
        $rate = $this->bcvRateService->getCurrentRate();
        $matches = $this->findCatalogMatches($userMessage);

        // Si existe una API Key de OpenAI configurada en .env, usamos IA generativa con contexto real del negocio
        $apiKey = config('services.openai.key') ?? env('OPENAI_API_KEY');

        if (! empty($apiKey)) {
            $aiText = $this->askOpenAi($apiKey, $userMessage, $history, $matches, $rate);
            if ($aiText !== null) {
                return [
                    'text' => $aiText,
                    'matched_items' => $matches['items'],
                    'matched_products' => $matches['products'],
                ];
            }
        }

        // Respuesta inteligente basada 100% en tu base de datos de servicios, fallas y repuestos
        return [
            'text' => $this->buildLocalDiagnosticReply($userMessage, $matches, $rate),
            'matched_items' => $matches['items'],
            'matched_products' => $matches['products'],
        ];
    }

    private function findCatalogMatches(string $query): array
    {
        $keywords = collect(preg_split('/[\s,.;:!?]+/', Str::ascii(Str::lower($query))))
            ->filter(fn ($w) => strlen($w) >= 3 && ! in_array($w, ['hola', 'buenas', 'tengo', 'para', 'con', 'que', 'una', 'unos', 'del', 'los', 'las', 'como', 'esta', 'pero', 'porque', 'sobre', 'quiero', 'necesito']))
            ->values();

        $items = ServiceItem::with(['category', 'activeIssues'])
            ->where('is_active', true)
            ->get()
            ->filter(function ($item) use ($keywords) {
                if ($keywords->isEmpty()) {
                    return false;
                }
                $haystack = Str::ascii(Str::lower(
                    $item->name . ' ' . $item->description . ' ' . ($item->category?->name ?? '') . ' ' . $item->activeIssues->pluck('name')->implode(' ')
                ));

                return $keywords->contains(fn ($kw) => str_contains($haystack, $kw));
            })
            ->take(3)
            ->values();

        $products = Product::where('is_active', true)
            ->where('stock', '>', 0)
            ->get()
            ->filter(function ($prod) use ($keywords) {
                if ($keywords->isEmpty()) {
                    return false;
                }
                $haystack = Str::ascii(Str::lower($prod->name . ' ' . $prod->brand . ' ' . $prod->description));

                return $keywords->contains(fn ($kw) => str_contains($haystack, $kw));
            })
            ->take(3)
            ->values();

        return [
            'items' => $items,
            'products' => $products,
        ];
    }

    private function buildLocalDiagnosticReply(string $query, array $matches, float $rate): string
    {
        $items = $matches['items'];
        $products = $matches['products'];

        if ($items->isEmpty() && $products->isEmpty()) {
            $categories = ServiceCategory::where('is_active', true)->pluck('name')->implode(', ');

            return "Entiendo tu consulta. En **General Service Morales (Pariaguán)** atendemos casos de **{$categories}**, además de diagnósticos personalizados.\n\n"
                 . "Para darte una orientación más exacta, cuéntame:\n"
                 . "1. ¿Qué equipo o instalación presenta la falla? (Ej. Aire Split, nevera, tablero eléctrico, bomba de agua).\n"
                 . "2. ¿Qué síntoma notas exactamente? (Ej. no enfría, bota agua, se dispara el breaker, no arranca).\n\n"
                 . "También puedes ir directo a **Diagnóstico Servicio** y seleccionar la opción *Servicio Personalizado* para agendar una revisión técnica.";
        }

        $response = "Analizando los síntomas que comentas, esto es lo que te recomendamos desde **General Service Morales**:\n\n";

        if ($items->isNotEmpty()) {
            $response .= "**Servicios Técnicos Relacionados:**\n";
            foreach ($items as $item) {
                $baseBs = number_format($item->base_fee_usd * $rate, 2, ',', '.');
                $response .= "• **{$item->name}** (Revisión desde \${$item->base_fee_usd} USD / Bs. {$baseBs})\n";

                foreach ($item->activeIssues->take(2) as $issue) {
                    $response .= "  - *Posible falla:* {$issue->name} (Est. \${$issue->estimated_min_usd} – \${$issue->estimated_max_usd} USD)\n";
                }
            }
            $response .= "\n";
        }

        if ($products->isNotEmpty()) {
            $response .= "**Repuestos / Materiales disponibles en nuestra tienda:**\n";
            foreach ($products as $prod) {
                $priceBs = number_format($prod->price_usd * $rate, 2, ',', '.');
                $response .= "• **{$prod->name}** — \${$prod->price_usd} USD (Bs. {$priceBs}) • {$prod->stock} disponibles\n";
            }
            $response .= "\n";
        }

        $response .= "**Recomendación preventiva:** Si notas olor a quemado, chispazos o recalentamiento del compresor/motor, desconecta el equipo del breaker principal antes de la visita técnica. Puedes agendar tu revisión abajo con un clic.";

        return $response;
    }

    private function askOpenAi(string $apiKey, string $userMessage, array $history, array $matches, float $rate): ?string
    {
        try {
            $catalogSummary = $matches['items']->map(fn ($i) => "{$i->name} (Base \${$i->base_fee_usd})")->implode(', ');
            $productsSummary = $matches['products']->map(fn ($p) => "{$p->name} (\${$p->price_usd}, stock {$p->stock})")->implode(', ');

            $systemPrompt = "Eres el Asesor Técnico Virtual de General Service Morales en Pariaguán, Venezuela. "
                . "Tasa BCV actual: Bs. {$rate} por USD. "
                . "Servicios coincidentes en catálogo: " . ($catalogSummary ?: 'Varios') . ". "
                . "Repuestos disponibles coincidentes: " . ($productsSummary ?: 'Consultar inventario') . ". "
                . "Responde en español, de forma clara, amable, práctica y segura, dando recomendaciones técnicas breves y precios estimados en USD y Bs.";

            $messages = [['role' => 'system', 'content' => $systemPrompt]];
            foreach (array_slice($history, -6) as $msg) {
                $messages[] = ['role' => $msg['role'], 'content' => $msg['text']];
            }
            $messages[] = ['role' => 'user', 'content' => $userMessage];

            $res = Http::withToken($apiKey)
                ->timeout(15)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o-mini',
                    'messages' => $messages,
                    'temperature' => 0.4,
                ]);

            if ($res->successful()) {
                return $res->json('choices.0.message.content');
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}